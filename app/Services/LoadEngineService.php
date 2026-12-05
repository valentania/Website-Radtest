<?php

namespace App\Services;

use App\Models\StressTest;
use InvalidArgumentException;
use RuntimeException;

class LoadEngineService
{
    public function validate(StressTest $test): void
    {
        $parts = parse_url($test->target_url);

        if (! $parts || empty($parts['host']) || empty($parts['scheme'])) {
            throw new InvalidArgumentException('Invalid target URL.');
        }
        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only http and https are allowed.');
        }
        if (! in_array(strtolower($parts['host']), config('engine.allowed_hosts'), true)) {
            throw new InvalidArgumentException('Target not allowed. For now only: ' . implode(', ', config('engine.allowed_hosts')) . '.');
        }
        if ($test->virtual_users < 1 || $test->virtual_users > config('engine.max_virtual_users')) {
            throw new InvalidArgumentException('Virtual users maximum is ' . config('engine.max_virtual_users') . '.');
        }
        if ($test->duration_seconds < 1 || $test->duration_seconds > config('engine.max_duration_seconds')) {
            throw new InvalidArgumentException('Duration maximum is ' . config('engine.max_duration_seconds') . ' seconds.');
        }
        if (! is_executable(config('engine.path'))) {
            throw new RuntimeException('Load engine not found at ' . config('engine.path'));
        }
    }

    public function workDir(StressTest $test): string
    {
        $dir = config('engine.work_dir') . '/test-' . (int) $test->id;

        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Failed to create work folder: ' . $dir);
        }

        return $dir;
    }

    /** Perintah sebagai array: tanpa shell, aman dari command injection. */
    public function command(StressTest $test, string $out): array
    {
        $cmd = [
            config('engine.path'),
            '-url', $test->target_url,
            '-method', $test->method,
            '-users', (string) (int) $test->virtual_users,
            '-ramp', (string) (int) $test->ramp_up_seconds,
            '-duration', (string) (int) $test->duration_seconds,
            '-out', $out,
            '-progress', dirname($out) . '/progress.json',
            '-events', dirname($out) . '/events.txt',
        ];

        if ($test->request_rate) {
            array_push($cmd, '-rate', (string) (int) $test->request_rate);
        }

        if ($test->method === 'POST' && trim((string) $test->request_body) !== '') {
            array_push($cmd, '-body', (string) $test->request_body,
                '-content-type', $test->body_type === 'text' ? 'text/plain' : 'application/json');
        }

        foreach ((array) $test->request_params as $p) {
            $name = (string) ($p['name'] ?? '');
            if ($name !== '') {
                array_push($cmd, '-param', $name . '=' . (string) ($p['value'] ?? ''));
            }
        }

        if (! empty($test->stages)) {
            $parts = [];
            foreach ((array) $test->stages as $s) {
                $parts[] = (int) $s['duration'] . ':' . (int) $s['target'];
            }
            array_push($cmd, '-stages', implode(',', $parts));
        }

        $hdrLines = [];
        if ($test->auth_type === 'bearer' && $test->auth_type_token) {
            $hdrLines[] = 'Authorization: Bearer ' . $test->auth_type_token;
        }
        if ($test->cookie_value) {
            $hdrLines[] = 'Cookie: ' . $test->cookie_value;
        }
        foreach ((array) $test->headers as $h) {
            $hdrLines[] = $h['name'] . ': ' . $h['value'];
        }
        $hf = dirname($out) . '/headers.txt';
        if ($hdrLines) {
            file_put_contents($hf, implode("\n", $hdrLines) . "\n");
            chmod($hf, 0600);
            array_push($cmd, '-headers-file', $hf);
        } elseif (is_file($hf)) {
            unlink($hf);
        }

        if ($test->think_max_ms) {
            array_push($cmd, '-think-min', (string) (int) $test->think_min_ms, '-think-max', (string) (int) $test->think_max_ms);
        }

        if (($test->mode ?? 'vu') === 'rate' && empty($test->stages)) {
            array_push($cmd, '-mode', 'rate', '-maxvus', (string) (int) $test->virtual_users);
        }

        if ($test->warmup_seconds && empty($test->stages)) {
            array_push($cmd, '-warmup', (string) (int) $test->warmup_seconds);
        }

        return $cmd;
    }

        public function parseJtl(string $jtlPath): array
    {
        if (! is_file($jtlPath)) {
            throw new RuntimeException('Result file not found: ' . $jtlPath);
        }

        $fh = fopen($jtlPath, 'r');
        $header = fgetcsv($fh, 0, ',', '"', '\\');

        if (! $header) {
            fclose($fh);
            throw new RuntimeException('Result file is empty.');
        }

        $col = array_flip($header);
        foreach (['timeStamp', 'elapsed', 'success'] as $needed) {
            if (! isset($col[$needed])) {
                fclose($fh);
                throw new RuntimeException("Column {$needed} is missing from the result file.");
            }
        }

        $total = 0;
        $ok = 0;
        $sumElapsed = 0;
        $maxElapsed = 0;
        $minTs = null;
        $maxEnd = null;

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $elapsed = (int) $row[$col['elapsed']];
            $ts = (int) $row[$col['timeStamp']];

            $total++;
            $sumElapsed += $elapsed;
            $maxElapsed = max($maxElapsed, $elapsed);
            if (strtolower($row[$col['success']]) === 'true') {
                $ok++;
            }

            $minTs = $minTs === null ? $ts : min($minTs, $ts);
            $maxEnd = $maxEnd === null ? $ts + $elapsed : max($maxEnd, $ts + $elapsed);
        }

        fclose($fh);

        if ($total === 0) {
            throw new RuntimeException('No requests were recorded in the result file.');
        }

        $seconds = max(($maxEnd - $minTs) / 1000, 0.001);
        $failed = $total - $ok;

        return [
            'total_requests' => $total,
            'successful_requests' => $ok,
            'failed_requests' => $failed,
            'avg_response_time_ms' => round($sumElapsed / $total, 2),
            'max_response_time_ms' => $maxElapsed,
            'throughput' => round($total / $seconds, 2),
            'error_rate' => round(($failed / $total) * 100, 2),
        ];
    }
}
