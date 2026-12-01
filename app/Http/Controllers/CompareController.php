<?php

namespace App\Http\Controllers;

use App\Services\JtlStats;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public function index(Request $request)
    {
        $tests = $request->user()->stressTests()
            ->whereIn('status', ['completed', 'stopped'])
            ->whereNotNull('total_requests')
            ->latest()
            ->get();

        $a = $tests->firstWhere('id', (int) $request->query('a'));
        $b = $tests->firstWhere('id', (int) $request->query('b'));

        return view('compare', [
            'tests' => $tests,
            'a' => $a,
            'b' => $b,
            'sa' => $a ? JtlStats::forTest($a) : null,
            'sb' => $b ? JtlStats::forTest($b) : null,
        ]);
    }
}
