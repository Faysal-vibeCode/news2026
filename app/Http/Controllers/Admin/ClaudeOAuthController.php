<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Services\Ai\ClaudeOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ClaudeOAuthController extends Controller
{
    private const SESSION_KEY = 'ai.claude_oauth.pending';

    public function authorizeConnection(Request $request, AiProvider $provider, ClaudeOAuth $oauth): RedirectResponse
    {
        abort_unless($oauth->usesOAuth($provider), 404);
        $input = $request->validate(['confirm' => ['required', Rule::in(['yes'])], 'version' => ['required', 'integer', 'min:1']]);
        abort_if($provider->lock_version !== (int) $input['version'] || $provider->getRawOriginal('encrypted_credentials'), 409);
        abort_unless($this->sameOrigin($request, $oauth), 403);
        $request->session()->forget(self::SESSION_KEY);
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(48));
        try {
            $approval = $oauth->authorization($state, $verifier);
        } catch (AiOperationException $error) {
            return back()->withErrors(['claude_oauth' => $error->category]);
        }
        $request->session()->put(self::SESSION_KEY, [
            'state' => hash('sha256', $state), 'verifier' => $verifier, 'expires' => $approval['expires'],
            'provider' => $provider->id, 'version' => $provider->lock_version,
            'actor' => $request->user()->id, 'binding' => $oauth->binding(),
        ]);

        return redirect()->away($approval['url'])->header('Referrer-Policy', 'no-referrer');
    }

    public function callback(Request $request, ClaudeOAuth $oauth): RedirectResponse
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        $state = $request->query('state');
        if (! is_array($pending) || ! is_string($state) || ! hash_equals($pending['state'], hash('sha256', $state))
            || $pending['actor'] !== $request->user()->id || $pending['expires'] < now()->timestamp
            || $pending['binding'] !== $oauth->binding() || $request->query('iss') !== ClaudeOAuth::ISSUER
            || ! $this->sameOrigin($request, $oauth)) {
            return to_route('admin.ai.providers.index')->withErrors(['claude_oauth' => 'Claude approval expired or could not be verified.'])
                ->header('Referrer-Policy', 'no-referrer');
        }

        $request->session()->forget(self::SESSION_KEY);
        $provider = AiProvider::findOrFail($pending['provider']);
        $response = to_route('admin.ai.providers.edit', $provider)->header('Referrer-Policy', 'no-referrer');
        $code = $request->query('code');
        if ($request->query->has('error') || ! is_string($code) || $code === '' || strlen($code) > 4096 || preg_match('/[^\x21-\x7e]/', $code)) {
            return $response->withErrors(['claude_oauth' => 'Claude organization approval was not completed.']);
        }
        try {
            $oauth->link($provider, $pending['version'], $code, $pending['verifier'], $request->user());
        } catch (AiOperationException $error) {
            return $response->withErrors(['claude_oauth' => $error->category]);
        } catch (DomainConflictException $error) {
            return $response->withErrors(['claude_oauth' => $error->getMessage()]);
        }

        return $response->with('status', 'Claude organization linked. Activate and test the model before use.');
    }

    private function sameOrigin(Request $request, ClaudeOAuth $oauth): bool
    {
        $redirectUri = $oauth->redirectUri();

        return $redirectUri !== null && str_starts_with($redirectUri, $request->getSchemeAndHttpHost().'/');
    }
}
