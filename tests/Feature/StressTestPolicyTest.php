<?php

namespace Tests\Feature;

use App\Models\StressTest;
use App\Policies\StressTestPolicy;
use Illuminate\Support\Facades\Gate;
use Tests\StressTestCase;

class StressTestPolicyTest extends StressTestCase
{
    private const ABILITIES = ['view', 'run', 'stop', 'delete', 'export', 'clone', 'baseline'];

    public function test_policy_terdaftar_otomatis(): void
    {
        $this->assertInstanceOf(StressTestPolicy::class, Gate::getPolicyFor(StressTest::class));
    }

    public function test_pemilik_diizinkan_untuk_semua_ability(): void
    {
        $owner = $this->makeUser();
        $t = $this->makeTest($owner);

        foreach (self::ABILITIES as $ability) {
            $this->assertTrue(Gate::forUser($owner)->allows($ability, $t), "pemilik harus boleh: {$ability}");
        }
    }

    public function test_bukan_pemilik_ditolak_dengan_status_404(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $t = $this->makeTest($owner);

        foreach (self::ABILITIES as $ability) {
            $res = Gate::forUser($other)->inspect($ability, $t);
            $this->assertFalse($res->allowed(), "bukan pemilik harus ditolak: {$ability}");
            $this->assertSame(404, $res->status(), "penolakan {$ability} harus berstatus 404");
        }
    }
}
