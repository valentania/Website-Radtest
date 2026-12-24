<?php

namespace App\Services;

use App\Models\StressTest;
use InvalidArgumentException;
use RuntimeException;

class LoadEngineService
{
    public function validate(StressTest $test): void
    {
        $targets = $test->targets;

        if (is_array($targets) && count($targets) > 0) {
            if (count($targets) > 5) {
                throw new InvalidArgumentException('Maximum 5 targets are allowed.');
            }

            foreach ($targets as $index => $target) {
                $this->validateUrl($target['url'] ?? '');

                if (! in_array($target['method'] ?? '', ['GET', 'POST'], true)) {
                    throw new InvalidArgumentException(
                        'Invalid HTTP method for target ' . ($index + 1) . '.'
                    );
                }
            }
        } else {
            $this->validateUrl($test->target_url);
        }

        if (
            $test->virtual_users < 1
            || $test->virtual_users > config('engine.max_virtual_users')
        ) {
            throw new InvalidArgumentException(
                'Virtual users maximum is ' . config('engine.max_virtual_users') . '.'
            );
        }

        if (
            $test->duration_seconds < 1
            || $test->duration_seconds > config('engine.max_duration_seconds')
        ) {
            throw new InvalidArgumentException(
                'Duration maximum is ' . config('engine.max_duration_seconds') . ' seconds.'
            );
        }

        if (! is_executable(config('engine.path'))) {
            throw new RuntimeException(
                'Load engine not found at ' . config('engine.path')
            );
        }
    }



private function validateUrl(string $url): void
{
    $parts = parse_url($url);

    if (
        ! $parts
        || empty($parts['host'])
        || empty($parts['scheme'])
    ) {
        throw new InvalidArgumentException('Invalid target URL.');
    }

    if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        throw new InvalidArgumentException('Only http and https are allowed.');
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        throw new InvalidArgumentException('URL credentials are not allowed.');
    }

    $host = strtolower(trim($parts['host'], '[]'));

    // Tolak hostname lokal.
    if (
        $host === 'localhost'
        || str_ends_with($host, '.localhost')
        || str_ends_with($host, '.local')
        || str_ends_with($host, '.internal')
    ) {
        throw new InvalidArgumentException('Local and internal hosts are not allowed.');
    }

    // Tolak IP private, loopback, dan reserved.
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        if (
            filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) === false
        ) {
            throw new InvalidArgumentException('Private or reserved IP addresses are not allowed.');
        }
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

    /**
     * Command untuk Single URL.
     * Tetap menggunakan kolom lama agar kompatibel.
     */
    public function command(StressTest $test, string $out): array
    {
        return $this->buildCommand(
            $test,
            $test->target_url,
            $test->method,
            (array) $test->request_params,
            $test->request_body,
            $test->body_type,
            $test->auth_type,
            $test->auth_type_token,
            $test->cookie_value,
            (array) $test->headers,
            $out
        );
    }

    /**
     * Command khusus setiap target Multi-URL.
     */
    public function commandForTarget(
        StressTest $test,
        array $target,
        string $out
    ): array {
        return $this->buildCommand(
            $test,
            (string) $target['url'],
            (string) $target['method'],
            (array) ($target['params'] ?? []),
            $target['request_body'] ?? null,
            $target['body_type'] ?? null,
            $target['auth_type'] ?? 'none',
            $target['auth_token'] ?? null,
            $target['cookie'] ?? null,
            (array) ($target['headers'] ?? []),
            $out
        );
    }

    /**
     * Membuat command radload.
     * Konfigurasi global berasal dari StressTest.
     * Konfigurasi request berasal dari masing-masing target.
     */
    private function buildCommand(
        StressTest $test,
        string $url,
        string $method,
        array $params,
        ?string $body,
        ?string $bodyType,
        ?string $authType,
        ?string $authToken,
        ?string $cookie,
        array $headers,
        string $out
    ): array {
        $this->validateUrl($url);

        $cmd = [
            config('engine.path'),
            '-url', $url,
            '-method', $method,
            '-users', (string) (int) $test->virtual_users,
            '-ramp', (string) (int) $test->ramp_up_seconds,
            '-duration', (string) (int) $test->duration_seconds,
            '-out', $out,
            '-progress', dirname($out) . '/progress.json',
            '-events', dirname($out) . '/events.txt',
        ];

        // Request Rate berlaku penuh untuk setiap target.
        if ($test->request_rate) {
            array_push(
                $cmd,
                '-rate',
                (string) (int) $test->request_rate
            );
        }

        // POST body.
        if ($method === 'POST' && trim((string) $body) !== '') {
            array_push(
                $cmd,
                '-body',
                (string) $body,
                '-content-type',
                $bodyType === 'text'
                    ? 'text/plain'
                    : 'application/json'
            );
        }

        // Request parameters.
        foreach ($params as $param) {
            $name = (string) ($param['name'] ?? '');

            if ($name !== '') {
                array_push(
                    $cmd,
                    '-param',
                    $name . '=' . (string) ($param['value'] ?? '')
                );
            }
        }

        // Stages.
        if (! empty($test->stages)) {
            $parts = [];

            foreach ((array) $test->stages as $stage) {
                $parts[] = (int) $stage['duration']
                    . ':'
                    . (int) $stage['target'];
            }

            array_push($cmd, '-stages', implode(',', $parts));
        }

        // Authentication, cookie, dan custom headers.
        $headerLines = [];

        if ($authType === 'bearer' && ! empty($authToken)) {
            $headerLines[] = 'Authorization: Bearer ' . $authToken;
        }

        if (! empty($cookie)) {
            $headerLines[] = 'Cookie: ' . $cookie;
        }

        foreach ($headers as $header) {
            $name = trim((string) ($header['name'] ?? ''));

            if ($name !== '') {
                $value = str_replace(
                    ["\r", "\n"],
                    '',
                    (string) ($header['value'] ?? '')
                );

                $headerLines[] = $name . ': ' . $value;
            }
        }

        // File headers dibuat terpisah untuk setiap target.
        $headerFile = dirname($out) . '/headers.txt';

        if (! is_dir(dirname($out))) {
            throw new RuntimeException(
                'Target output directory does not exist: ' . dirname($out)
            );
        }

        if (! empty($headerLines)) {
            $written = file_put_contents(
                $headerFile,
                implode("\n", $headerLines) . "\n"
            );

            if ($written === false) {
                throw new RuntimeException('Failed to write headers file.');
            }

            chmod($headerFile, 0600);

            array_push($cmd, '-headers-file', $headerFile);
        } elseif (is_file($headerFile)) {
            unlink($headerFile);
        }

        // Think time.
        if ($test->think_max_ms) {
            array_push(
                $cmd,
                '-think-min',
                (string) (int) $test->think_min_ms,
                '-think-max',
                (string) (int) $test->think_max_ms
            );
        }

        // Arrival-rate mode.
        if (($test->mode ?? 'vu') === 'rate' && empty($test->stages)) {
            array_push(
                $cmd,
                '-mode',
                'rate',
                '-maxvus',
                (string) (int) $test->virtual_users
            );
        }

        // Warm-up.
        if ($test->warmup_seconds && empty($test->stages)) {
            array_push(
                $cmd,
                '-warmup',
                (string) (int) $test->warmup_seconds
            );
        }

        return $cmd;
    }

    public function parseJtl(string $jtlPath): array
    {
        if (! is_file($jtlPath)) {
            throw new RuntimeException('Result file not found: ' . $jtlPath);
        }

        $fh = fopen($jtlPath, 'r');

        if ($fh === false) {
            throw new RuntimeException('Failed to open result file.');
        }

        $header = fgetcsv($fh, 0, ',', '"', '\\');

        if (! $header) {
            fclose($fh);
            throw new RuntimeException('Result file is empty.');
        }

        $col = array_flip($header);

        foreach (['timeStamp', 'elapsed', 'success'] as $needed) {
            if (! isset($col[$needed])) {
                fclose($fh);
                throw new RuntimeException(
                    "Column {$needed} is missing from the result file."
                );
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
            $maxEnd = $maxEnd === null
                ? $ts + $elapsed
                : max($maxEnd, $ts + $elapsed);
        }

        fclose($fh);

        if ($total === 0) {
            throw new RuntimeException(
                'No requests were recorded in the result file.'
            );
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
