<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSenseConnection;
use App\Services\Advertising\Reporting\AdSenseReporting;
use App\Services\Advertising\Reporting\AdSenseTransport;
use App\Services\Advertising\Reporting\ReportingFailure;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class AdSenseReportingController extends Controller
{
    public function __construct(private AdSenseReporting $reporting, private AdSenseTransport $transport) {}

    public function index(Request $request)
    {
        $filters = $request->validate($this->rangeRules(false) + ['unit' => ['nullable', 'regex:/\A[A-Za-z0-9:_-]{1,64}\z/']]);
        $connection = Schema::hasTable('adsense_connections')
            ? AdSenseConnection::where('owner_id', $request->user()->id)->first()
            : null;
        $rows = $runs = null;
        if ($connection?->account !== null) {
            $rows = DB::table('adsense_report_rows')->where('connection_id', $connection->id)->where('account', $connection->account)
                ->when($filters['start'] ?? null, fn ($query, $date) => $query->where('report_date', '>=', $date))
                ->when($filters['end'] ?? null, fn ($query, $date) => $query->where('report_date', '<=', $date))
                ->when($filters['unit'] ?? null, fn ($query, $unit) => $query->where('unit', $unit))
                ->orderByDesc('report_date')->orderBy('id')->paginate(20)->withQueryString();
            $runs = DB::table('adsense_report_runs')->where('connection_id', $connection->id)->where('account', $connection->account)
                ->orderByDesc('id')->limit(10)->get();
        }

        return view('admin.advertising.adsense-reporting', [
            'connection' => $connection, 'rows' => $rows, 'runs' => $runs, 'filters' => $filters,
            'enabled' => $this->transport->enabled() && Schema::hasTable('adsense_connections'),
            'isolated' => app()->environment(['testing', 'local']) && $this->transport->enabled(),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);

        return $this->operation(function () use ($request) {
            $url = $this->reporting->begin($request->user()->id, $request->session()->getId());
            $request->session()->flash('adsense_authorization_url', $url);

            return to_route('admin.ads.reporting.authorize');
        });
    }

    public function authorize(Request $request)
    {
        $url = $request->session()->pull('adsense_authorization_url');
        if (! $this->transport->enabled() || ! is_string($url)) {
            return $this->error('invalid_state');
        }

        return view('admin.advertising.adsense-authorize', ['authorizationUrl' => $url]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->query('state');
        $code = $request->query('code');
        if (! is_string($state) || ! preg_match('/\A[a-f0-9]{64}\z/', $state)) {
            return $this->error('invalid_state');
        }
        if (! is_string($code) || ! preg_match('/\A[\x21-\x7e]{1,4096}\z/', $code) || $request->query('error') !== null) {
            $code = null;
        }

        return $this->operation(function () use ($request, $state, $code) {
            $this->reporting->callback($request->user()->id, $request->session()->getId(), $state, $code);

            return $this->success('Select the AdSense reporting account.');
        });
    }

    public function select(Request $request): RedirectResponse
    {
        $data = $request->validate(['account' => ['required', 'regex:/\Aaccounts\/pub-[0-9]{1,24}\z/']]);

        return $this->operation(function () use ($request, $data) {
            $this->reporting->select($request->user()->id, $data['account']);

            return $this->success('Reporting account selected.');
        });
    }

    public function sync(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rangeRules(true));
        $start = CarbonImmutable::parse($data['start']);
        $end = CarbonImmutable::parse($data['end']);
        if ($start->diffInDays($end) > 30) {
            throw ValidationException::withMessages(['end' => 'Select up to 31 calendar days.']);
        }

        return $this->operation(function () use ($request, $data) {
            $count = $this->reporting->sync($request->user()->id, $data['start'], $data['end']);

            return $this->success("Report synchronized. {$count} rows returned by the provider.");
        });
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $data = $request->validate(['confirm' => ['accepted'], 'revoke' => ['sometimes', 'boolean']]);

        return $this->operation(function () use ($request, $data) {
            $this->reporting->disconnect($request->user()->id, (bool) ($data['revoke'] ?? false));

            return $this->success('Reporting access disconnected.');
        });
    }

    private function rangeRules(bool $required): array
    {
        $rules = [$required ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'];

        return ['start' => $rules, 'end' => $required ? [...$rules, 'after_or_equal:start'] : $rules];
    }

    private function operation(callable $action): RedirectResponse
    {
        try {
            if (! Schema::hasTable('adsense_connections')) {
                return $this->error('reporting_disabled');
            }

            return $action();
        } catch (ReportingFailure $error) {
            return $this->error($error->reason);
        }
    }

    private function success(string $message): RedirectResponse
    {
        return to_route('admin.ads.reporting.index')->with('status', $message);
    }

    private function error(string $reason): RedirectResponse
    {
        $message = match ($reason) {
            'reporting_disabled' => 'AdSense reporting access is disabled.',
            'invalid_state' => 'The authorization attempt expired, was already used or belongs to another session.',
            'rate_limited', 'retry_later' => 'The provider rate limit is active. Try again after the recorded retry time.',
            'invalid_grant_contract', 'grant_invalid', 'grant_denied' => 'The read-only authorization could not be verified. Reconnect if authorized.',
            'account_not_authorized' => 'Select an account returned by the verified authorization.',
            'operation_in_progress' => 'A reporting operation is already in progress.',
            'already_authorized' => 'Disconnect the existing grant before starting another authorization.',
            default => 'AdSense rejected the operation or returned unavailable data. Stored reports remain available.',
        };

        return to_route('admin.ads.reporting.index')->withErrors(['adsense' => $message]);
    }
}
