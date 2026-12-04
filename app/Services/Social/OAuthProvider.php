<?php

namespace App\Services\Social;

interface OAuthProvider extends SocialProvider
{
    public function authorizationUrl(string $state, string $redirect, string $verifier): string;

    public function exchange(string $code, string $redirect, string $verifier): array;
}
