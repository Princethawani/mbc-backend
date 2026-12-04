<?php

namespace App\Services;

use Exception;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Verifies an OpenID Connect ID token locally:
 * signature (the provider's published JWKS), iss, aud (our client IDs) and exp.
 * Subclasses name the provider's keys URL, issuers and client IDs.
 */
abstract class IdTokenVerifier
{
    abstract protected function jwksUrl(): string;

    abstract protected function issuers(): array;

    abstract protected function clientIds(): array;

    abstract protected function cacheKey(): string;

    /** Provider name for error messages, e.g. "Google" */
    abstract protected function label(): string;

    /**
     * @return object Verified token claims (sub, email, email_verified, ...)
     * @throws Exception when the token is invalid for any reason
     */
    public function verify(string $idToken): object
    {
        $clientIds = $this->clientIds();
        if (empty($clientIds)) {
            throw new Exception($this->label() . ' client IDs are not configured.');
        }

        JWT::$leeway = 60; // tolerate small clock skew

        try {
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys(), 'RS256'));
        } catch (\UnexpectedValueException $e) {
            // Key ID not found: the provider may have rotated keys; refresh once and retry
            if (stripos($e->getMessage(), '"kid"') === false) {
                throw $e;
            }
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys(true), 'RS256'));
        }

        if (!in_array($claims->iss ?? null, $this->issuers(), true)) {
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
        if (!$refresh && ($cached = Cache::get($this->cacheKey()))) {
            return $cached;
        }

        $response = Http::timeout(10)->get($this->jwksUrl());
        if (!$response->successful() || empty($response->json('keys'))) {
            throw new Exception('Unable to fetch ' . $this->label() . ' signing keys');
        }

        // Respect the provider's Cache-Control max-age when it sends one
        $ttl = 3600;
        if (preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $m)) {
            $ttl = max(60, (int) $m[1]);
        }

        $keys = $response->json();
        Cache::put($this->cacheKey(), $keys, $ttl);

        return $keys;
    }
}
