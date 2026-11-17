<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function open(Request $request, int $id)
    {
        $n = AppNotification::where('user_id', $request->user()->id)->findOrFail($id);

        if (! $n->read_at) {
            $n->update(['read_at' => now()]);
        }

        return $n->stress_test_id
            ? redirect()->route('stress-tests.show', $n->stress_test_id)
            : redirect()->route('dashboard');
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }
}
