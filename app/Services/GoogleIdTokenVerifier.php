<?php

namespace App\Services;

use Exception;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Verifies Google ID tokens locally:
 * signature (Google's published JWKS), iss, aud (our client IDs) and exp.
 */
class GoogleIdTokenVerifier
{
    const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];
    const CACHE_KEY = 'google_oauth_jwks';

    /**
     * @return object Verified token claims (sub, email, email_verified, name, ...)
     * @throws Exception when the token is invalid for any reason
     */
    public function verify(string $idToken): object
    {
        $clientIds = config('services.google.client_ids', []);
        if (empty($clientIds)) {
            throw new Exception('Google client IDs are not configured (GOOGLE_CLIENT_IDS).');
        }

        JWT::$leeway = 60; // tolerate small clock skew

        try {
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys(), 'RS256'));
        } catch (\UnexpectedValueException $e) {
            // Key ID not found: Google may have rotated keys; refresh once and retry
            if (stripos($e->getMessage(), '"kid"') === false) {
                throw $e;
            }
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys(true), 'RS256'));
        }

        if (!in_array($claims->iss ?? null, self::ISSUERS, true)) {
            throw new Exception('Invalid token issuer');
        }

        $audiences = (array) ($claims->aud ?? []);
        if (!array_intersect($audiences, $clientIds)) {
            throw new Exception('Invalid token audience');
        }

        if (empty($claims->sub)) {
            throw new Exception('Token has no subject');
        }

        return $claims;
    }

    private function keys(bool $refresh = false): array
    {
        if (!$refresh && ($cached = Cache::get(self::CACHE_KEY))) {
            return $cached;
        }

        $response = Http::timeout(10)->get(self::JWKS_URL);
        if (!$response->successful() || empty($response->json('keys'))) {
            throw new Exception('Unable to fetch Google signing keys');
        }

        // Respect Google's Cache-Control max-age (keys rotate roughly daily)
        $ttl = 3600;
        if (preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $m)) {
            $ttl = max(60, (int) $m[1]);
        }

        $keys = $response->json();
        Cache::put(self::CACHE_KEY, $keys, $ttl);

        return $keys;
    }
}
