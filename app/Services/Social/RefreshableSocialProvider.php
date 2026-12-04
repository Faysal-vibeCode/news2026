<?php

namespace App\Services\Social;

interface RefreshableSocialProvider extends SocialProvider
{
    public function canRefresh(array $credentials): bool;

    public function refresh(array $credentials): array;
}
