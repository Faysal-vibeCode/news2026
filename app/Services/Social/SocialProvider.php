<?php

namespace App\Services\Social;

use App\Models\SocialAccount;

interface SocialProvider
{
    public function key(): string;

    /** @return array{name:string,remote_key:string,credentials:array,permissions:array,expires_at:mixed} */
    public function verify(array $credentials, string $destination): array;

    /** @return array{id:string,url:?string,status:int} */
    public function publish(SocialAccount $account, array $payload): array;
}
