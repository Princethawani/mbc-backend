<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * Trust only the local reverse proxy by default (nginx -> 127.0.0.1:5000).
     * Override with TRUSTED_PROXIES="10.0.0.1,10.0.0.2" (or "*" behind a load balancer).
     */
    protected function proxies()
    {
        return $this->proxies ?: config('mbc.trusted_proxies', '127.0.0.1,::1');
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_PREFIX | // app served under a path, e.g. /mbc-dev-backend
        Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * Laravel 8 maps any custom combination of headers to a fixed default set,
     * which silently drops X-Forwarded-Prefix. Use the bit field declared above as-is.
     */
    protected function getTrustedHeaderNames()
    {
        return $this->headers;
    }
}
