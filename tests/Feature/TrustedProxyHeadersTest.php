<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyHeadersTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    public function test_trusted_proxy_honors_only_forwarded_proto_and_for(): void
    {
        TrustProxies::at(['127.0.0.1']);
        $this->registerProbeRoute();

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'attacker.test',
            'X-Forwarded-Port' => '4444',
            'X-Forwarded-For' => '203.0.113.50',
        ])->get('http://cmms.test/_proxy-probe');

        $response->assertOk();
        $this->assertSame('https', $response->json('scheme'));
        $this->assertNotSame('attacker.test', $response->json('host'));
        $this->assertNotSame(4444, $response->json('port'));
        $this->assertSame('203.0.113.50', $response->json('ip'));
    }

    public function test_untrusted_request_ignores_all_forwarded_headers(): void
    {
        TrustProxies::at(['203.0.113.1']);
        $this->registerProbeRoute();

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'attacker.test',
            'X-Forwarded-Port' => '4444',
            'X-Forwarded-For' => '203.0.113.50',
        ])->get('http://cmms.test/_proxy-probe');

        $response->assertOk();
        $this->assertSame('http', $response->json('scheme'));
        $this->assertNotSame('attacker.test', $response->json('host'));
        $this->assertNotSame(4444, $response->json('port'));
        $this->assertSame('127.0.0.1', $response->json('ip'));
    }

    private function registerProbeRoute(): void
    {
        Route::get('/_proxy-probe', fn (Request $request) => response()->json([
            'scheme' => $request->getScheme(),
            'host' => $request->getHost(),
            'port' => $request->getPort(),
            'ip' => $request->ip(),
        ]));
    }
}
