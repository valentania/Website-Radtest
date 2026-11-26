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

        return $cmd;
    }
}
