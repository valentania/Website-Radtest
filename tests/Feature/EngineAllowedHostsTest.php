<?php

namespace Tests\Feature;

use App\Models\StressTest;
use App\Services\LoadEngineService;
use Tests\StressTestCase;

/**
 * Daftar host yang boleh diuji (config engine.allowed_hosts, diatur lewat ENGINE_ALLOWED_HOSTS).
 */
class EngineAllowedHostsTest extends StressTestCase
{
    private function testFor(string $url): StressTest
    {
        return (new StressTest())->forceFill([
            'user_id' => 1,
            'target_url' => $url,
            'method' => 'GET',
            'virtual_users' => 5,
            'ramp_up_seconds' => 0,
            'duration_seconds' => 20,
        ]);
    }

    public function test_host_yang_didaftarkan_diizinkan(): void
    {
        config(['engine.allowed_hosts' => ['example.org', 'api.example.org']]);

        app(LoadEngineService::class)->validate($this->testFor('http://api.example.org/health'));

        $this->assertTrue(true);
    }

    public function test_host_lain_ditolak_dengan_pesan_jelas(): void
    {
        config(['engine.allowed_hosts' => ['example.org']]);

        try {
            app(LoadEngineService::class)->validate($this->testFor('http://example.com/'));
            $this->fail('Host yang tidak terdaftar seharusnya ditolak.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Target not allowed', $e->getMessage());
            $this->assertStringContainsString('example.org', $e->getMessage());
        }
    }

    public function test_subdomain_tidak_ikut_diizinkan_otomatis(): void
    {
        config(['engine.allowed_hosts' => ['example.org']]);

        $this->expectException(\InvalidArgumentException::class);

        app(LoadEngineService::class)->validate($this->testFor('http://evil.example.org/'));
    }

    public function test_huruf_besar_pada_url_tidak_mengelabui_pengecekan(): void
    {
        config(['engine.allowed_hosts' => ['example.org']]);

        app(LoadEngineService::class)->validate($this->testFor('http://EXAMPLE.org/'));

        $this->assertTrue(true);
    }
}
