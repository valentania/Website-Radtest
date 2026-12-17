<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

class StressTestDeleteController extends Controller
{
    public function destroy(StressTest $stressTest)
    {
        Gate::authorize('delete', $stressTest);

        $id = (int) $stressTest->id;

        // Hapus hanya kalau tidak sedang berjalan (atomik)
        $deleted = StressTest::whereKey($id)
            ->where('status', '!=', 'running')
            ->delete();

        if (! $deleted) {
            return redirect()
                ->route('stress-tests.show', $stressTest)
                ->with('error', 'A running test cannot be deleted. Stop it first with Stop Test.');
        }

        // Folder hasil, path dibentuk dari ID angka saja
        File::deleteDirectory(storage_path('app/jmeter/test-' . $id));

        return redirect()
            ->route('history')
            ->with('success', 'Test "' . $stressTest->name . '" deleted successfully.');
    }
}
