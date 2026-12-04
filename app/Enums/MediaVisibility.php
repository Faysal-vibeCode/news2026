<?php

namespace App\Enums;

/**
 * Storage visibility levels for uploaded media records.
 */
enum MediaVisibility: string
{
    case Private = 'private';
    case Public = 'public';
}
