<?php

namespace App\Policies;

use App\Models\StressTest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Satu-satunya tempat aturan "siapa boleh melakukan apa" pada StressTest.
 *
 * Saat ini aturannya: hanya pemilik. Bila ditolak, dijawab 404 (bukan 403)
 * supaya keberadaan test milik akun lain tidak terbongkar.
 * Untuk RBAC di masa depan, ubah aturan di sini saja, tanpa menyentuh controller.
 *
 * Policy ditemukan otomatis oleh Laravel (App\Models\StressTest -> App\Policies\StressTestPolicy).
 */
class StressTestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function run(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function stop(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function delete(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function export(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function clone(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    public function baseline(User $user, StressTest $test): Response
    {
        return $this->owner($user, $test);
    }

    private function owner(User $user, StressTest $test): Response
    {
        return (int) $user->id === (int) $test->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
