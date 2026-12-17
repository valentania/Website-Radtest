<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use App\Services\JtlTimeSeries;
use App\Services\SvgChart;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;

class PdfExportController extends Controller
{
    public function pdf(StressTest $stressTest)
    {
        Gate::authorize('export', $stressTest);
        abort_unless($stressTest->total_requests !== null, 404);

        $series = null;

        try {
            $series = JtlTimeSeries::fromFile(storage_path('app/jmeter/test-' . (int) $stressTest->id . '/result.jtl'));
        } catch (\Throwable $e) {
            $series = null;
        }

        $data = ['t' => $stressTest, 'series' => $series, 'chartRt' => null, 'chartTp' => null];

        if ($series) {
            $data['chartRt'] = SvgChart::line($series['labels'], $series['avg'], '#3B82F6', 'Avg response time (ms)');
            $data['chartTp'] = SvgChart::line($series['labels'], $series['throughput'], '#22C55E', 'Throughput (req/s)');
        }

        return Pdf::loadView('exports.report', $data)
            ->download('radtest-test-' . (int) $stressTest->id . '.pdf');
    }
}
