<?php

namespace App\Services;

/**
 * Verifies "Sign in with Apple" identity tokens: signature (Apple's JWKS), iss,
 * aud (APPLE_CLIENT_IDS: the iOS bundle ID, plus the Services ID for Android / web) and exp.
 */
class AppleIdTokenVerifier extends IdTokenVerifier
{
    const JWKS_URL = 'https://appleid.apple.com/auth/keys';
    const ISSUERS = ['https://appleid.apple.com'];
    const CACHE_KEY = 'apple_oauth_jwks';

    protected function jwksUrl(): string { return self::JWKS_URL; }

    protected function issuers(): array { return self::ISSUERS; }

    protected function clientIds(): array { return config('services.apple.client_ids', []); }

    protected function cacheKey(): string { return self::CACHE_KEY; }

    protected function label(): string { return 'Apple (APPLE_CLIENT_IDS)'; }
}
