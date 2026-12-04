<?php

namespace App\Enums;

/**
 * Editable page publication lifecycle states.
 */
enum PageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
