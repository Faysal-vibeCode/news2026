<?php

return [
    'skip' => 'Skip to content',
    'menu' => 'Menu',
    'primary' => 'Primary',
    'home' => 'Home',
    'search' => 'Search',
    'language' => 'Language',
    'categories' => 'Categories',
    'all' => 'All',
    'corrected' => 'Corrected',
    'sources' => 'Sources',
    'ai_disclosure' => 'This article was prepared with AI assistance.',
    'related' => 'Related',
    'errors' => [
        400 => ['title' => 'Bad Request', 'message' => 'The request is invalid. Check the address and try again.'],
        403 => ['title' => 'Forbidden', 'message' => 'You do not have permission to view this page.'],
        404 => ['title' => 'Not Found', 'message' => 'The page you requested is not available.'],
        419 => ['title' => 'Session Expired', 'message' => 'Open the form again and retry your request.'],
        429 => ['title' => 'Too Many Requests', 'message' => 'Too many requests. Please wait and try again.'],
        500 => ['title' => 'Error', 'message' => 'The site is temporarily unable to complete this request.'],
        503 => ['title' => 'Unavailable', 'message' => 'The site is temporarily unavailable. Please try again shortly.'],
    ],
];
