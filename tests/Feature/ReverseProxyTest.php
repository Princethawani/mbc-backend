<?php

namespace Tests\Feature;

use Tests\TestCase;

/** App served behind nginx under /mbc-dev-backend (deploy/nginx/mbc-dev.conf). */
class ReverseProxyTest extends TestCase
{
    private function proxied(string $uri, string $ip = '127.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'dev.example.com',
            'X-Forwarded-Port' => '443',
            'X-Forwarded-Prefix' => '/mbc-dev-backend',
        ])->get($uri);
    }

    public function test_redirects_keep_prefix_and_https_behind_local_proxy()
    {
        // "/" redirects to the dashboard; the Location must include the public prefix
        $this->proxied('/')->assertRedirect('https://dev.example.com/mbc-dev-backend/dashboard');
    }

    public function test_untrusted_clients_cannot_spoof_forwarded_headers()
    {
        $location = $this->proxied('/', '203.0.113.9')->headers->get('Location');
        $this->assertStringNotContainsString('dev.example.com', $location);
        $this->assertStringNotContainsString('/mbc-dev-backend', $location);
    }
}
