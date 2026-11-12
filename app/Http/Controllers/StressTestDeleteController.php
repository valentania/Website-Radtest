<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\File;

class StressTestDeleteController extends Controller
{
    public function destroy(StressTest $stressTest)
    {
        abort_unless($stressTest->user_id === auth()->id(), 404);

        $id = (int) $stressTest->id;

        // Hapus hanya kalau tidak sedang berjalan (atomik)
        $deleted = StressTest::whereKey($id)
            ->where('status', '!=', 'running')
            ->delete();

        if (! $deleted) {
            return redirect()
                ->route('stress-tests.show', $stressTest)
                ->with('error', 'Test yang sedang berjalan tidak bisa dihapus. Hentikan dulu dengan Stop Test.');
        }

        // Folder hasil, path dibentuk dari ID angka saja
        File::deleteDirectory(storage_path('app/jmeter/test-' . $id));

        return redirect()
            ->route('history')
            ->with('success', 'Test "' . $stressTest->name . '" berhasil dihapus.');
    }
}
