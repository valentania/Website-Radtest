<?php

namespace Tests\Feature;

use App\Jobs\RunStressTestJob;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Tests\StressTestCase;

/**
 * Alur utama: buat, jalankan, hentikan, hapus.
 * Mesin uji sebenarnya TIDAK dijalankan (antrean dan proses dipalsukan).
 */
class StressTestLifecycleTest extends StressTestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Uji Create',
            'target_url' => 'http://127.0.0.1:8000/dashboard',
            'method' => 'GET',
            'virtual_users' => 5,
            'ramp_up_seconds' => 2,
            'duration_seconds' => 20,
        ], $over);
    }

    public function test_membuat_test_yang_valid(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('stress-tests.store'), $this->payload())->assertRedirect();

        $this->assertDatabaseHas('stress_tests', [
            'user_id' => $user->id,
            'name' => 'Uji Create',
            'status' => 'pending',
        ]);
    }

    public function test_validasi_menolak_input_tidak_valid(): void
    {
        $user = $this->makeUser();

        $cases = [
            'virtual_users' => ['virtual_users' => 0],
            'target_url' => ['target_url' => 'abc'],
            'duration_seconds' => ['duration_seconds' => 0],
            'name' => ['name' => ''],
            'method' => ['method' => 'DELETE'],
        ];

        foreach ($cases as $field => $bad) {
            $this->actingAs($user)->post(route('stress-tests.store'), $this->payload($bad))->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('stress_tests', 0);
    }

    public function test_run_mengubah_status_dan_memasukkan_job(): void
    {
        Queue::fake();
        $user = $this->makeUser();
        $t = $this->makeTest($user);

        $this->actingAs($user)->post(route('stress-tests.run', $t));

        $this->assertSame('running', $t->refresh()->status);
        Queue::assertPushed(RunStressTestJob::class);
    }

    public function test_run_ditolak_bila_ada_test_lain_berjalan(): void
    {
        Queue::fake();
        $user = $this->makeUser();
        $this->makeTest($user, ['name' => 'Sedang berjalan', 'status' => 'running']);
        $pending = $this->makeTest($user, ['name' => 'Menunggu']);

        $this->actingAs($user)->post(route('stress-tests.run', $pending));

        $this->assertSame('pending', $pending->refresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_run_ditolak_untuk_host_yang_tidak_diizinkan(): void
    {
        Queue::fake();
        $user = $this->makeUser();
        $t = $this->makeTest($user, ['target_url' => 'http://example.com']);

        $this->actingAs($user)->post(route('stress-tests.run', $t));

        $this->assertSame('pending', $t->refresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_stop_mengubah_status_menjadi_stopped(): void
    {
        Process::fake();
        $user = $this->makeUser();
        $t = $this->makeTest($user, ['status' => 'running', 'started_at' => now()]);

        $this->callRoute($user, 'stress-tests.stop', $t);

        $this->assertSame('stopped', $t->refresh()->status);
    }

    public function test_delete_menghapus_test_dan_folder_hasilnya(): void
    {
        $user = $this->makeUser();
        $t = $this->completedTest($user);
        $dir = storage_path('app/jmeter/test-' . $t->id);
        $this->assertDirectoryExists($dir);

        $this->callRoute($user, 'stress-tests.destroy', $t);

        $this->assertDatabaseMissing('stress_tests', ['id' => $t->id]);
        $this->assertDirectoryDoesNotExist($dir);
    }

    public function test_delete_ditolak_saat_test_berjalan(): void
    {
        $user = $this->makeUser();
        $t = $this->makeTest($user, ['status' => 'running']);

        $this->callRoute($user, 'stress-tests.destroy', $t);

        $this->assertDatabaseHas('stress_tests', ['id' => $t->id]);
    }
}
