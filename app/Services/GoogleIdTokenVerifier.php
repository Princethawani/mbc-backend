<?php

namespace App\Services;

/**
 * Verifies Google ID tokens: signature (Google's JWKS), iss, aud (GOOGLE_CLIENT_IDS) and exp.
 */
class GoogleIdTokenVerifier extends IdTokenVerifier
{
    const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];
    const CACHE_KEY = 'google_oauth_jwks';

    protected function jwksUrl(): string { return self::JWKS_URL; }

    protected function issuers(): array { return self::ISSUERS; }

    protected function clientIds(): array { return config('services.google.client_ids', []); }

    protected function cacheKey(): string { return self::CACHE_KEY; }

    protected function label(): string { return 'Google (GOOGLE_CLIENT_IDS)'; }
}
