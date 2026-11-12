<?php

namespace App\Http\Controllers;

use App\Models\StressTest;

class ReportController extends Controller
{
    public function index()
    {
        $tests = auth()->user()->stressTests()->whereIn('status', ['completed', 'stopped'])
            ->whereNotNull('total_requests')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $reqTotal = (int) $tests->sum('total_requests');
        $reqOk = (int) $tests->sum('successful_requests');

        $summary = [
            'count' => $tests->count(),
            'requests' => $reqTotal,
            'success_rate' => $reqTotal > 0 ? round(($reqOk / $reqTotal) * 100, 1) : null,
        ];

        return view('reports.index', compact('tests', 'summary'));
    }
}
