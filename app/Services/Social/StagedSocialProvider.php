<?php

namespace App\Services\Social;

use App\Models\SocialAccount;

interface StagedSocialProvider extends SocialProvider
{
    public function needsPreparation(array $payload): bool;

    /** @return array{id:string,ready:bool,expires_at?:int,check_after_secs?:int} */
    public function prepare(SocialAccount $account, array $payload, ?string $existingId): array;
}
