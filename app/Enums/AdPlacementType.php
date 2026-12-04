<?php

namespace App\Enums;

/**
 * Supported advertisement placement formats.
 */
enum AdPlacementType: string
{
    case Banner = 'banner';
    case Interstitial = 'interstitial';
}
