<?php

namespace App\Services\Advertising\Reporting;

use App\Models\AdSenseConnection;
use App\Services\AuditLogService;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class AdSenseReporting
{
    public function __construct(private AdSenseTransport $transport, private AuditLogService $audit, private AdSenseReport $report) {}

    public function begin(int $owner, string $session): string
    {
        return $this->locked($owner, function () use ($owner, $session) {
            $this->requireEnabled();
            $this->requireDisconnected($owner);
            $state = bin2hex(random_bytes(32));
            $verifier = config('advertising.reporting.pkce') ? bin2hex(random_bytes(32)) : null;
            $url = $this->transport->authorizationUrl($state, $verifier);
            DB::table('adsense_oauth_attempts')->where('owner_id', $owner)->delete();
            DB::table('adsense_oauth_attempts')->insert([
                'owner_id' => $owner, 'state_hash' => hash('sha256', $state), 'session_hash' => hash('sha256', $session),
                'verifier' => $verifier === null ? null : Crypt::encryptString($verifier), 'expires_at' => now()->addMinutes(10),
            ]);

            return $url;
        });
    }

    public function callback(int $owner, string $session, string $state, ?string $code): void
    {
        $this->locked($owner, function () use ($owner, $session, $state, $code): void {
            $this->requireEnabled();
            $this->requireDisconnected($owner);
            $verifier = DB::transaction(function () use ($owner, $session, $state) {
                $query = DB::table('adsense_oauth_attempts')->where('owner_id', $owner)
                    ->where('state_hash', hash('sha256', $state))->where('expires_at', '>', now());
                $attempt = $query->lockForUpdate()->first();
                if (! $attempt || ! hash_equals($attempt->session_hash, hash('sha256', $session))) {
                    throw new ReportingFailure('invalid_state');
                }
                $query->delete();

                return $attempt->verifier === null ? null : Crypt::decryptString($attempt->verifier);
            });
            if ($code === null) {
                throw new ReportingFailure('grant_denied');
            }
            $grant = $this->grant($this->transport->exchange($code, $verifier));
            $accounts = $this->discover($grant['credentials']['access_token']);
            $connection = AdSenseConnection::updateOrCreate(['owner_id' => $owner], $grant + [
                'state' => 'select_account', 'choices' => $accounts, 'account' => null, 'retry_at' => null,
                'reporting_timezone' => null, 'last_synced_at' => null,
            ]);
            $this->audit->record('adsense.authorization_completed', 'adsense_connection', $connection->id, ['account_count' => count($accounts)], $owner);
        });
    }

    public function select(int $owner, string $account): void
    {
        $this->locked($owner, function () use ($owner, $account): void {
            $this->requireEnabled();
            $connection = $this->connection($owner, 'select_account');
            $choice = collect($connection->choices)->firstWhere('name', $account);
            if ($choice === null) {
                throw new ReportingFailure('account_not_authorized');
            }
            DB::transaction(function () use ($connection, $owner, $choice): void {
                $connection->update([
                    'state' => 'connected', 'account' => $choice['name'],
                    'reporting_timezone' => $choice['timezone'], 'choices' => null,
                    'last_synced_at' => DB::table('adsense_report_runs')->where('connection_id', $connection->id)
                        ->where('account', $choice['name'])->where('status', 'completed')->max('finished_at'),
                ]);
                $this->audit->record('adsense.account_selected', 'adsense_connection', $connection->id, [], $owner);
            });
        });
    }

    public function sync(int $owner, string $start, string $end): int
    {
        return $this->locked($owner, function () use ($owner, $start, $end) {
            $this->requireEnabled();
            $connection = $this->connection($owner, 'connected');
            if ($connection->retry_at?->isFuture()) {
                throw new ReportingFailure('retry_later');
            }
            DB::table('adsense_report_runs')->where('connection_id', $connection->id)->where('status', 'running')
                ->where('created_at', '<=', now()->subMinutes(3))->update([
                    'status' => 'failed', 'failure_code' => 'previous_run_interrupted', 'finished_at' => now(), 'updated_at' => now(),
                ]);
            $run = DB::table('adsense_report_runs')->insertGetId([
                'connection_id' => $connection->id, 'account' => $connection->account,
                'start_date' => $start, 'end_date' => $end, 'status' => 'running', 'created_at' => now(), 'updated_at' => now(),
            ]);
            try {
                $token = $this->token($connection);
                $account = $this->providerAccount($this->transport->account($connection->account, $token));
                if ($account['name'] !== $connection->account || $account['timezone'] !== $connection->reporting_timezone) {
                    throw new ReportingFailure('account_changed');
                }
                $rows = $this->report->validatedRows($this->transport->report($account['name'], $token, $start, $end), $start, $end);
                DB::transaction(function () use ($connection, $rows, $run, $owner): void {
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table('adsense_report_rows')->upsert(array_map(fn ($row) => $row + [
                            'connection_id' => $connection->id, 'account' => $connection->account,
                            'reporting_timezone' => $connection->reporting_timezone, 'created_at' => now(), 'updated_at' => now(),
                        ], $chunk), ['connection_id', 'account', 'report_date', 'unit', 'currency', 'reporting_timezone'], [
                            'impressions', 'clicks', 'estimated_earnings', 'updated_at',
                        ]);
                    }
                    $connection->update(['last_synced_at' => now(), 'retry_at' => null]);
                    $this->finish($run, ['status' => 'completed', 'row_count' => count($rows)]);
                    $this->audit->record('adsense.report_synced', 'adsense_connection', $connection->id, ['rows' => count($rows)], $owner);
                }, 3);
            } catch (ReportingFailure $error) {
                if ($error->retrySeconds > 0) {
                    $connection->update(['retry_at' => now()->addSeconds($error->retrySeconds)]);
                }
                if ($error->reason === 'grant_invalid') {
                    $connection->update(['state' => 'reconnect_required', 'credentials' => null, 'expires_at' => null]);
                }
                $this->finish($run, ['status' => 'failed', 'failure_code' => $error->reason]);
                throw $error;
            } catch (\Throwable $error) {
                $this->finish($run, ['status' => 'failed', 'failure_code' => 'internal_error']);
                throw $error;
            }

            return count($rows);
        });
    }

    public function disconnect(int $owner, bool $revoke): void
    {
        $this->locked($owner, function () use ($owner, $revoke): void {
            $connection = AdSenseConnection::where('owner_id', $owner)->first();
            $token = $connection?->credentials['refresh_token'] ?? null;
            if ($revoke && $token !== null) {
                $this->requireEnabled();
                $this->transport->revoke($token);
            }
            DB::transaction(function () use ($connection, $owner, $revoke, $token): void {
                DB::table('adsense_oauth_attempts')->where('owner_id', $owner)->delete();
                if ($connection !== null) {
                    $connection->update([
                        'state' => 'disconnected', 'credentials' => null, 'choices' => null,
                        'expires_at' => null, 'retry_at' => null,
                    ]);
                    $this->audit->record('adsense.disconnected', 'adsense_connection', $connection->id,
                        ['revoked' => $revoke && $token !== null], $owner);
                }
            });
        });
    }

    private function locked(int $owner, callable $operation): mixed
    {
        $lock = Cache::lock('adsense-reporting-owner:'.$owner, 120);
        if (! $lock->get()) {
            throw new ReportingFailure('operation_in_progress');
        }
        try {
            return $operation();
        } finally {
            $lock->release();
        }
    }

    private function requireEnabled(): void
    {
        if (! $this->transport->enabled()) {
            throw new ReportingFailure('reporting_disabled');
        }
    }

    private function requireDisconnected(int $owner): void
    {
        if (AdSenseConnection::where('owner_id', $owner)->whereIn('state', ['connected', 'select_account'])->exists()) {
            throw new ReportingFailure('already_authorized');
        }
    }

    private function connection(int $owner, string $state): AdSenseConnection
    {
        return AdSenseConnection::where('owner_id', $owner)->where('state', $state)->first()
            ?? throw new ReportingFailure('account_not_authorized');
    }

    private function grant(array $data, ?string $previousRefresh = null): array
    {
        $scope = $data['scope'] ?? ($previousRefresh !== null ? AdSenseTransport::SCOPE : '');
        $access = $data['access_token'] ?? null;
        $refresh = $data['refresh_token'] ?? $previousRefresh;
        $seconds = $data['expires_in'] ?? null;
        if (! is_string($scope) || trim($scope) !== AdSenseTransport::SCOPE || ($data['token_type'] ?? null) !== 'Bearer'
            || ! is_int($seconds) || $seconds < 60 || $seconds > 86400
            || ! $this->validToken($access) || ! $this->validToken($refresh)) {
            throw new ReportingFailure('invalid_grant_contract');
        }

        return ['credentials' => ['access_token' => $access, 'refresh_token' => $refresh], 'expires_at' => now()->addSeconds($seconds)];
    }

    private function validToken(mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[\x21-\x7e]{1,4096}\z/', $token) === 1;
    }

    private function token(AdSenseConnection $connection): string
    {
        $credentials = $connection->credentials;
        if (! is_array($credentials) || ! $this->validToken($credentials['refresh_token'] ?? null)
            || ! $this->validToken($credentials['access_token'] ?? null)) {
            throw new ReportingFailure('grant_invalid');
        }
        if (! $connection->expires_at || $connection->expires_at->lessThanOrEqualTo(now()->addMinute())) {
            $connection->update($this->grant($this->transport->refresh($credentials['refresh_token']), $credentials['refresh_token']));
        }

        return $connection->credentials['access_token'];
    }

    private function discover(string $token): array
    {
        $accounts = [];
        $next = null;
        for ($page = 0; $page < 3; $page++) {
            $result = $this->transport->accounts($token, $next);
            $entries = $result['accounts'] ?? [];
            if (! is_array($entries) || ! array_is_list($entries) || count($entries) > 50) {
                throw new ReportingFailure('invalid_account_list');
            }
            foreach ($entries as $row) {
                $account = $this->providerAccount($row);
                $accounts[$account['name']] = $account;
            }
            $next = $result['nextPageToken'] ?? null;
            if ($next === null || $next === '') {
                return array_values($accounts);
            }
            if (! is_string($next) || strlen($next) > 1024) {
                break;
            }
        }

        throw new ReportingFailure('account_list_incomplete');
    }

    private function providerAccount(mixed $data): array
    {
        if (! is_array($data)) {
            throw new ReportingFailure('invalid_account');
        }
        $name = $data['name'] ?? null;
        $zone = $data['timeZone']['id'] ?? null;
        if (! is_string($name) || ! preg_match('/\Aaccounts\/pub-[0-9]{1,24}\z/', $name)
            || ! is_string($zone) || ! in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            throw new ReportingFailure('invalid_account');
        }

        return ['name' => $name, 'timezone' => $zone];
    }

    private function finish(int $run, array $data): void
    {
        DB::table('adsense_report_runs')->where('id', $run)->update($data + ['finished_at' => now(), 'updated_at' => now()]);
    }
}
