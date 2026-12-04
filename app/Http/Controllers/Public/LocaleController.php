<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureLocaleContext;
use App\Services\LocaleResolverService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Stores the reader's active public locale for later requests.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, LocaleResolverService $locales): RedirectResponse
    {
        $code = InputSanitizer::normalizeLocaleCode($request->input('locale'));

        if ($code === null || ! $locales->isActiveLocale($code)) {
            abort(404);
        }

        $request->session()->put(EnsureLocaleContext::SESSION_KEY, $code);

        return redirect()->to($this->safeReturnUrl());
    }

    private function safeReturnUrl(): string
    {
        $previous = url()->previous();
        $parts = parse_url($previous);
        if ($parts === false) {
            return route('home');
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $host = $parts['host'] ?? null;
        $path = $parts['path'] ?? '/';

        if (is_string($host) && is_string($appHost) && strcasecmp($host, $appHost) !== 0) {
            return route('home');
        }

        if (
            str_starts_with($path, '//')
            || str_starts_with($path, '/admin')
            || str_starts_with($path, '/api')
            || str_starts_with($path, '/locale')
        ) {
            return route('home');
        }

        return $previous;
    }
}
