<?php

namespace Tests\Feature;

use Tests\StressTestCase;

/**
 * Pemisahan data antar akun: akun lain tidak boleh melihat atau mengubah test milik pemilik.
 * Semua penolakan harus 404 (bukan 403) agar keberadaan test tidak terbongkar.
 */
class StressTestAccessTest extends StressTestCase
{
    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $owner = $this->makeUser();
        $t = $this->makeTest($owner);

        foreach ([route('dashboard'), route('history'), route('stress-tests.create'), route('stress-tests.show', $t)] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_pemilik_bisa_membuka_testnya(): void
    {
        $owner = $this->makeUser();
        $t = $this->makeTest($owner);

        $this->actingAs($owner)->get(route('stress-tests.show', $t))->assertOk()->assertSee($t->name);
    }

    public function test_akun_lain_mendapat_404_pada_halaman_baca(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $t = $this->completedTest($owner);

        $urls = [
            'detail' => route('stress-tests.show', $t),
            'progress' => route('stress-tests.progress', $t),
            'clone' => route('stress-tests.clone', $t),
            'export csv' => route('stress-tests.export.csv', $t),
            'export pdf' => route('stress-tests.export.pdf', $t),
        ];

        foreach ($urls as $label => $url) {
            $this->assertStatusIs(404, $this->actingAs($other)->get($url), "GET {$label} oleh akun lain");
        }
    }

    public function test_akun_lain_tidak_bisa_menjalankan_atau_menandai_baseline(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $t = $this->makeTest($owner);

        $this->assertStatusIs(404, $this->callRoute($other, 'stress-tests.run', $t), 'Run oleh akun lain');
        $this->assertStatusIs(404, $this->callRoute($other, 'stress-tests.baseline', $t), 'Baseline oleh akun lain');
        $this->assertSame('pending', $t->refresh()->status, 'Status test tidak boleh berubah');
    }

    public function test_akun_lain_tidak_bisa_stop_atau_menghapus(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $t = $this->makeTest($owner, ['status' => 'running']);

        $this->assertStatusIs(404, $this->callRoute($other, 'stress-tests.stop', $t), 'Stop oleh akun lain');
        $this->assertStatusIs(404, $this->callRoute($other, 'stress-tests.destroy', $t), 'Delete oleh akun lain');

        $t->refresh();
        $this->assertSame('running', $t->status);
        $this->assertDatabaseHas('stress_tests', ['id' => $t->id]);
    }

    public function test_daftar_history_hanya_berisi_test_milik_sendiri(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $mine = $this->makeTest($owner, ['name' => 'Milik Pemilik Satu']);
        $theirs = $this->makeTest($other, ['name' => 'Milik Orang Lain Dua']);

        $this->actingAs($owner)->get(route('history'))
            ->assertOk()
            ->assertSee('Milik Pemilik Satu')
            ->assertDontSee('Milik Orang Lain Dua');
    }
}
