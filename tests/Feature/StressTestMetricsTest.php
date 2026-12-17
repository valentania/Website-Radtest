<?php

namespace Tests\Feature;

use App\Services\JtlStats;
use Illuminate\Support\Facades\Schema;
use Tests\StressTestCase;

/**
 * Menguji perhitungan dengan angka yang bisa dihitung tangan.
 * Data: elapsed 10, 20, 30, 40, 50 ms; empat kode 200 dan satu kode 500.
 */
class StressTestMetricsTest extends StressTestCase
{
    private function jtlPath(): string
    {
        $path = $this->tmpStorage . '/contoh.jtl';
        file_put_contents($path, $this->jtlContent());

        return $path;
    }

    public function test_persentil_dan_kode_status_sesuai_hitungan_manual(): void
    {
        $st = JtlStats::compute($this->jtlPath());

        $this->assertSame(5, $st['total']);
        $this->assertSame(10, $st['min']);
        // nearest rank: p50 = urutan ke-ceil(0,5 x 5) = 3 -> 30; p90, p95, p99 = urutan ke-5 -> 50
        $this->assertSame(30, $st['p'][50]);
        $this->assertSame(50, $st['p'][90]);
        $this->assertSame(50, $st['p'][95]);
        $this->assertSame(50, $st['p'][99]);
        $this->assertSame(4, $st['codes'][200]);
        $this->assertSame(1, $st['codes'][500]);
    }

    public function test_urutan_persentil_selalu_menaik(): void
    {
        $st = JtlStats::compute($this->jtlPath());

        // min <= p50 <= p90 <= p95 <= p99
        $this->assertLessThanOrEqual($st['p'][50], $st['min']);
        $this->assertLessThanOrEqual($st['p'][90], $st['p'][50]);
        $this->assertLessThanOrEqual($st['p'][95], $st['p'][90]);
        $this->assertLessThanOrEqual($st['p'][99], $st['p'][95]);
    }

    public function test_threshold_lulus_dan_gagal(): void
    {
        if (! class_exists(\App\Services\Thresholds::class) || ! Schema::hasColumn('stress_tests', 'threshold_p95_ms')) {
            $this->markTestSkipped('Fitur threshold belum ada di project ini.');
        }

        $user = $this->makeUser();

        $pass = $this->completedTest($user, ['threshold_p95_ms' => 100, 'threshold_error_pct' => 50]);
        $res = \App\Services\Thresholds::evaluate($pass, JtlStats::forTest($pass));
        $this->assertTrue($res['passed']);

        $failP95 = $this->completedTest($user, ['threshold_p95_ms' => 10]);
        $res = \App\Services\Thresholds::evaluate($failP95, JtlStats::forTest($failP95));
        $this->assertFalse($res['passed']);

        $failErr = $this->completedTest($user, ['threshold_error_pct' => 5]);
        $res = \App\Services\Thresholds::evaluate($failErr, JtlStats::forTest($failErr));
        $this->assertFalse($res['passed']);
    }

    public function test_threshold_tidak_menilai_test_yang_bukan_completed(): void
    {
        if (! class_exists(\App\Services\Thresholds::class) || ! Schema::hasColumn('stress_tests', 'threshold_p95_ms')) {
            $this->markTestSkipped('Fitur threshold belum ada di project ini.');
        }

        $user = $this->makeUser();
        $t = $this->completedTest($user, ['status' => 'stopped', 'threshold_p95_ms' => 100]);

        $this->assertNull(\App\Services\Thresholds::evaluate($t, JtlStats::forTest($t)));
    }

    public function test_baseline_membedakan_regresi_normal_dan_pengaturan_berbeda(): void
    {
        if (! class_exists(\App\Services\BaselineCheck::class)) {
            $this->markTestSkipped('Fitur baseline belum ada di project ini.');
        }

        $base = ['avg' => 50, 'p95' => 80, 'tp' => 100, 'err' => 0];

        $this->assertSame('regression', \App\Services\BaselineCheck::judge($base, ['avg' => 70, 'p95' => 120, 'tp' => 70, 'err' => 3], true)['verdict']);
        $this->assertSame('ok', \App\Services\BaselineCheck::judge($base, ['avg' => 51, 'p95' => 82, 'tp' => 99, 'err' => 0.5], true)['verdict']);
        $this->assertSame('unknown', \App\Services\BaselineCheck::judge($base, ['avg' => 70, 'p95' => 120, 'tp' => 70, 'err' => 3], false)['verdict']);
    }

    public function test_penyamaran_rahasia(): void
    {
        if (! class_exists(\App\Services\Mask::class)) {
            $this->markTestSkipped('Mask belum ada di project ini.');
        }

        $this->assertSame('****N123', \App\Services\Mask::secret('DUMMYTOKEN123'));
        $this->assertSame('-', \App\Services\Mask::secret(null));
        $this->assertSame('-', \App\Services\Mask::secret(''));
    }
}
