<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Advertising\AdDelivery;
use App\Services\Advertising\AdSettings;
use Illuminate\Http\Request;

final class AdvertisingController extends Controller
{
    public function preferences(Request $request, AdDelivery $ads)
    {
        $cookie = $request->cookie(AdDelivery::COOKIE);
        $choice = $ads->validChoice($cookie, 'allow') ? 'allow' : ($ads->validChoice($cookie, 'deny') ? 'deny' : null);

        return view('frontend.advertising.preferences', ['choice' => $choice]);
    }

    public function save(Request $request)
    {
        $choice = $request->validate(['choice' => ['required', 'in:allow,deny']])['choice'];
        $minutes = 60 * 24 * 180;
        $value = $choice.'.'.now()->addMinutes($minutes)->timestamp;

        return to_route('ads.preferences')->withCookie(
            cookie(AdDelivery::COOKIE, $value, $minutes, '/', null, ! app()->environment(['local', 'testing']) || $request->isSecure(), true, false, 'lax'),
        )->with('advertising_preference_saved', true);
    }

    public function sellers(AdSettings $ads)
    {
        $controls = $ads->permitted('seller_publication') ? $ads->read() : AdSettings::DEFAULTS;
        $publisher = $ads->publisher($controls);
        if ($publisher === null || $controls['seller_authorized'] !== true) {
            return response('', 404)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response('google.com, '.substr($publisher, 3).", DIRECT, f08c47fec0942fa0\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
