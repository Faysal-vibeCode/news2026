<?php

namespace App\Services\Advertising;

use Illuminate\Http\Request;

class AdSenseConsent
{
    public function granted(Request $request, string $publisher): bool
    {
        // A selected, reviewed CMP adapter must supply this decision.
        return false;
    }
}
