<?php

namespace Tests;

use App\Models\StressTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Kelas dasar tes fitur stress test.
 *
 * Dua pengaman penting:
 * 1. Tes MENOLAK berjalan bila database bukan database khusus tes. RefreshDatabase menghapus
 *    seluruh tabel, jadi tanpa pengaman ini tes bisa menghapus data aplikasi yang asli.
 * 2. Semua file hasil test ditulis ke folder sementara, bukan ke storage/app/jmeter milik project.
 */
abstract class StressTestCase extends TestCase
{
    use RefreshDatabase;

    protected string $tmpStorage = '';

    protected function beforeRefreshingDatabase(): void
    {
        $conn = (string) config('database.default');
        $db = (string) config("database.connections.{$conn}.database");

        $safe = ($conn === 'sqlite' && $db === ':memory:') || str_contains(strtolower($db), 'test');

        if (! $safe) {
            throw new \RuntimeException(
                "PENGAMAN: tes menolak berjalan pada database '{$db}' ({$conn}). "
                . "Gunakan sqlite ':memory:' (lihat phpunit.xml) atau database yang namanya mengandung 'test'. "
                . 'Tes ini memakai RefreshDatabase yang MENGHAPUS semua tabel.'
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpStorage = sys_get_temp_dir() . '/radtest-tests-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app/jmeter', 0775, true);
        $this->app->useStoragePath($this->tmpStorage);

        // Agar tes tidak bergantung pada binary dan pengaturan mesin pengembang.
        config([
            'engine.path' => '/bin/true',
            'engine.verify_domains' => false,
            'engine.allow_private' => true,
            'engine.daily_tests' => 0,
            'engine.allowed_hosts' => ['127.0.0.1', 'localhost'],
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if ($this->tmpStorage !== '' && str_starts_with($this->tmpStorage, sys_get_temp_dir())) {
            File::deleteDirectory($this->tmpStorage);
        }
    }

    protected function makeUser(array $attrs = []): User
    {
        return User::factory()->create($attrs);
    }

    /** Membuat StressTest; kolom yang belum ada di database ini dilewati. */
    protected function makeTest(User $user, array $over = []): StressTest
    {
        $row = array_merge([
            'user_id' => $user->id,
            'name' => 'Tes ' . Str::random(6),
            'target_url' => 'http://127.0.0.1:8000/dashboard',
            'method' => 'GET',
            'virtual_users' => 5,
            'ramp_up_seconds' => 2,
            'duration_seconds' => 20,
            'status' => 'pending',
        ], $over);

        $model = new StressTest();
        $data = [];

        foreach ($row as $col => $val) {
            if (! Schema::hasColumn($model->getTable(), $col)) {
                continue;
            }
            $data[$col] = (is_array($val) && ! $model->hasCast($col)) ? json_encode($val) : $val;
        }

        $t = new StressTest();
        $t->forceFill($data)->save();

        return $t->refresh();
    }

    /** Isi file hasil dengan 5 request: elapsed 10, 20, 30, 40, 50 ms; satu di antaranya kode 500. */
    protected function jtlContent(): string
    {
        $head = 'timeStamp,elapsed,label,responseCode,responseMessage,threadName,dataType,success,failureMessage,bytes,sentBytes,grpThreads,allThreads,URL,Latency,IdleTime,Connect';
        $base = 1700000000000;
        $rows = [];
        $elapsed = [10, 20, 30, 40, 50];

        foreach ($elapsed as $i => $e) {
            $ok = $i !== 4;
            $rows[] = implode(',', [
                $base + $i * 1000, $e, 'HTTP Request', $ok ? '200' : '500', $ok ? 'OK' : 'Server Error',
                'Thread Group 1-1', 'text', $ok ? 'true' : 'false', $ok ? '' : 'HTTP 500', 100, 0, 1, 1,
                'http://127.0.0.1:8000/dashboard', $e, 0, 0,
            ]);
        }

        return $head . "\n" . implode("\n", $rows) . "\n";
    }

    /** Test Completed lengkap dengan file hasilnya di folder sementara. */
    protected function completedTest(User $user, array $over = []): StressTest
    {
        $t = $this->makeTest($user, array_merge([
            'status' => 'completed',
            'total_requests' => 5,
            'successful_requests' => 4,
            'failed_requests' => 1,
            'avg_response_time_ms' => 30,
            'max_response_time_ms' => 50,
            'throughput' => 1.25,
            'error_rate' => 20,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ], $over));

        $dir = storage_path('app/jmeter/test-' . $t->id);
        File::makeDirectory($dir, 0775, true, true);
        file_put_contents($dir . '/result.jtl', $this->jtlContent());

        return $t;
    }

    /** Memanggil route bernama dengan method aslinya; dilewati bila route tidak ada. */
    protected function callRoute(User $user, string $name, $param): TestResponse
    {
        $route = Route::getRoutes()->getByName($name);

        if (! $route) {
            $this->markTestSkipped("Route '{$name}' tidak ada. Sesuaikan nama route dengan `php artisan route:list --except-vendor`.");
        }

        $method = collect($route->methods())->first(fn ($m) => ! in_array($m, ['HEAD', 'OPTIONS'], true));

        return $this->actingAs($user)->call($method, route($name, $param));
    }

    protected function assertStatusIs(int $expected, TestResponse $res, string $label): void
    {
        $this->assertSame($expected, $res->getStatusCode(), "{$label}: harus {$expected}, tetapi {$res->getStatusCode()}");
    }
}
