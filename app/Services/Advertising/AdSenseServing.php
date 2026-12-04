<?php

namespace App\Services\Advertising;

use Illuminate\Http\Request;

final class AdSenseServing
{
    public function __construct(private AdSenseConsent $consent, private AdRegistry $registry) {}

    public function configured(Request $request): bool
    {
        $origin = config('advertising.adsense_origin');

        return ! app()->environment(['local', 'testing'])
            && $request->isSecure()
            && config('advertising.adsense_serving') === true
            && config('advertising.adsense_csp_reviewed') === true
            && is_string($origin) && $origin === $request->getSchemeAndHttpHost()
            && $this->registry->safeDestination($origin);
    }

    public function allowed(Request $request, string $publisher): bool
    {
        return $this->configured($request)
            && $publisher === config('advertising.adsense_publisher')
            && $this->origins() !== null
            && $this->consent->granted($request, $publisher);
    }

    public function preparePolicy(Request $request): bool
    {
        $origins = $this->origins();
        if ($origins === null) {
            return false;
        }
        if (! $request->attributes->has('advertising.csp_nonce')) {
            $nonce = base64_encode(random_bytes(24));
            $request->attributes->set('advertising.csp_nonce', $nonce);
            $request->attributes->set('advertising.csp', implode('; ', [
                "default-src 'self'",
                "script-src 'nonce-".$nonce."' 'strict-dynamic' 'self' https://pagead2.googlesyndication.com",
                "style-src 'self' 'unsafe-inline'",
                "frame-src 'self' ".$origins['frame'],
                "img-src 'self' data: ".$origins['img'],
                "connect-src 'self' ".$origins['connect'],
                "object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'",
            ]));
        }

        return true;
    }

    private function origins(): ?array
    {
        $resources = config('advertising.adsense_resource_origins', []);
        $validated = [];
        foreach (['frame', 'img', 'connect'] as $directive) {
            $values = $resources[$directive] ?? null;
            if (! is_array($values) || $values === []) {
                return null;
            }
            foreach ($values as $origin) {
                if (! $this->registry->safeDestination($origin) || ! preg_match('/\Ahttps:\/\/[a-z0-9.-]+\z/', $origin)) {
                    return null;
                }
            }
            $validated[$directive] = implode(' ', array_unique($values));
        }

        return $validated;
    }
}
