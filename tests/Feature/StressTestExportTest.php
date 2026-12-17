<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\StressTestCase;

class StressTestExportTest extends StressTestCase
{
    public function test_csv_memuat_ringkasan_dan_persentil(): void
    {
        $user = $this->makeUser();
        $t = $this->completedTest($user, ['name' => 'Uji Export']);

        $res = $this->actingAs($user)->get(route('stress-tests.export.csv', $t));

        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Uji Export', $csv);
        $rows = array_map(
            fn ($line) => str_getcsv($line, ',', '"', '\\'),
            preg_split('/\r\n|\r|\n/', trim($csv))
        );

        $this->assertContains(['Total requests', '5'], $rows);
        $this->assertContains(['p95 response (ms)', '50'], $rows);
    }

    public function test_csv_menetralkan_rumus_pada_nama_test(): void
    {
        $user = $this->makeUser();
        $t = $this->completedTest($user, ['name' => '=1+1']);

        $csv = $this->actingAs($user)->get(route('stress-tests.export.csv', $t))->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_export_test_tanpa_hasil_ditolak(): void
    {
        $user = $this->makeUser();
        $t = $this->makeTest($user);

        $this->assertStatusIs(404, $this->actingAs($user)->get(route('stress-tests.export.csv', $t)), 'CSV tanpa hasil');
        $this->assertStatusIs(404, $this->actingAs($user)->get(route('stress-tests.export.pdf', $t)), 'PDF tanpa hasil');
    }

    public function test_pdf_berhasil_dibuat(): void
    {
        $user = $this->makeUser();
        $t = $this->completedTest($user);

        $res = $this->actingAs($user)->get(route('stress-tests.export.pdf', $t));

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_json_memuat_hasil_dan_persentil(): void
    {
        if (! Route::has('stress-tests.export.json')) {
            $this->markTestSkipped('Ekspor JSON belum ada di project ini.');
        }

        $user = $this->makeUser();
        $t = $this->completedTest($user);

        $res = $this->actingAs($user)->get(route('stress-tests.export.json', $t));
        $data = json_decode($res->streamedContent(), true);

        $this->assertSame(5, $data['result']['total_requests']);
        $this->assertSame(30, $data['percentiles_ms']['p50']);
        $this->assertSame(50, $data['percentiles_ms']['p95']);
    }

    public function test_token_tidak_pernah_muncul_utuh(): void
    {
        if (! Schema::hasColumn('stress_tests', 'auth_type_token')) {
            $this->markTestSkipped('Fitur token belum ada di project ini.');
        }

        $user = $this->makeUser();
        $t = $this->completedTest($user, ['auth_type' => 'bearer', 'auth_type_token' => 'DUMMYTOKEN123']);

        // 1. tersimpan terenkripsi di database
        $raw = (string) DB::table('stress_tests')->where('id', $t->id)->value('auth_type_token');
        $this->assertStringNotContainsString('DUMMYTOKEN123', $raw);

        // 2. tidak tampil utuh di halaman Detail dan ekspor
        $this->actingAs($user)->get(route('stress-tests.show', $t))->assertOk()->assertDontSee('DUMMYTOKEN123');
        $csv = $this->actingAs($user)->get(route('stress-tests.export.csv', $t))->streamedContent();
        $this->assertStringNotContainsString('DUMMYTOKEN123', $csv);
    }
}
