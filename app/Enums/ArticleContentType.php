<?php

namespace App\Enums;

/**
 * Approved editorial content types within the unified articles table.
 */
enum ArticleContentType: string
{
    case News = 'news';
    case Blog = 'blog';
}
