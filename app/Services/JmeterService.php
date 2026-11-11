<?php

namespace App\Services;

use App\Models\StressTest;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use RuntimeException;

class JmeterService
{
    /**
     * Pastikan konfigurasi test aman dijalankan.
     */
    public function validate(StressTest $test): void
    {
        $parts = parse_url($test->target_url);

        if (! $parts || empty($parts['host']) || empty($parts['scheme'])) {
            throw new InvalidArgumentException('Target URL tidak valid.');
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('Hanya http dan https yang diizinkan.');
        }

        if (! in_array(strtolower($parts['host']), config('jmeter.allowed_hosts'), true)) {
            throw new InvalidArgumentException(
                'Target belum diizinkan. Untuk saat ini hanya: ' . implode(', ', config('jmeter.allowed_hosts')) . '.'
            );
        }

        if ($test->virtual_users < 1 || $test->virtual_users > config('jmeter.max_virtual_users')) {
            throw new InvalidArgumentException('Virtual users maksimal ' . config('jmeter.max_virtual_users') . '.');
        }

        if ($test->duration_seconds < 1 || $test->duration_seconds > config('jmeter.max_duration_seconds')) {
            throw new InvalidArgumentException('Durasi maksimal ' . config('jmeter.max_duration_seconds') . ' detik.');
        }

        if (! is_executable(config('jmeter.path'))) {
            throw new RuntimeException('JMeter tidak ditemukan di ' . config('jmeter.path'));
        }
    }

    /**
     * Folder kerja khusus untuk satu test.
     */
    public function workDir(StressTest $test): string
    {
        $dir = config('jmeter.work_dir') . '/test-' . (int) $test->id;

        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Gagal membuat folder kerja: ' . $dir);
        }

        return $dir;
    }

    /**
     * Membuat file .jmx dan mengembalikan path-nya.
     */
    public function buildJmx(StressTest $test): string
    {
        $this->validate($test);

        $parts = parse_url($test->target_url);
        $scheme = strtolower($parts['scheme']);
        $host = $parts['host'];
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $path = ($parts['path'] ?? '') !== '' ? $parts['path'] : '/';

        // Query string dari URL + parameter dari form
        $args = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $urlQuery);
            foreach ($urlQuery as $k => $v) {
                $args[] = [(string) $k, is_array($v) ? '' : (string) $v];
            }
        }
        foreach ((array) $test->request_params as $p) {
            $args[] = [(string) ($p['name'] ?? ''), (string) ($p['value'] ?? '')];
        }

        $isPost = $test->method === 'POST';
        $hasBody = $isPost && trim((string) $test->request_body) !== '';

        $e = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        // Argumen HTTP
        $argXml = '';
        if ($hasBody) {
            // Body mentah: parameter form tetap dikirim lewat query string di path
            if ($args) {
                $path .= '?' . http_build_query(array_column($args, 1, 0));
            }
            $argXml .= '<elementProp name="" elementType="HTTPArgument">'
                . '<boolProp name="HTTPArgument.always_encode">false</boolProp>'
                . '<stringProp name="Argument.value">' . $e($test->request_body) . '</stringProp>'
                . '<stringProp name="Argument.metadata">=</stringProp>'
                . '</elementProp>';
        } else {
            foreach ($args as [$name, $value]) {
                $argXml .= '<elementProp name="' . $e($name) . '" elementType="HTTPArgument">'
                    . '<boolProp name="HTTPArgument.always_encode">true</boolProp>'
                    . '<stringProp name="Argument.value">' . $e($value) . '</stringProp>'
                    . '<stringProp name="Argument.metadata">=</stringProp>'
                    . '<boolProp name="HTTPArgument.use_equals">true</boolProp>'
                    . '<stringProp name="Argument.name">' . $e($name) . '</stringProp>'
                    . '</elementProp>';
            }
        }

        $postBodyRaw = $hasBody ? 'true' : 'false';

        // Header Content-Type untuk body
        $headerXml = '';
        if ($hasBody) {
            $contentType = $test->body_type === 'text' ? 'text/plain' : 'application/json';
            $headerXml = '<HeaderManager guiclass="HeaderPanel" testclass="HeaderManager" testname="Headers" enabled="true">'
                . '<collectionProp name="HeaderManager.headers">'
                . '<elementProp name="" elementType="Header">'
                . '<stringProp name="Header.name">Content-Type</stringProp>'
                . '<stringProp name="Header.value">' . $e($contentType) . '</stringProp>'
                . '</elementProp></collectionProp></HeaderManager><hashTree/>';
        }

        // Pembatas request rate (opsional): JMeter memakai request per MENIT
        $timerXml = '';
        if ($test->request_rate) {
            $perMinute = (int) $test->request_rate * 60;
            $timerXml = '<ConstantThroughputTimer guiclass="TestBeanGUI" testclass="ConstantThroughputTimer" testname="Rate Limit" enabled="true">'
                . '<intProp name="calcMode">2</intProp>'
                . '<doubleProp><name>throughput</name><value>' . $perMinute . '.0</value><savedValue>0.0</savedValue></doubleProp>'
                . '</ConstantThroughputTimer><hashTree/>';
        }

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<jmeterTestPlan version="1.2" properties="5.0" jmeter="5.6.3">
  <hashTree>
    <TestPlan guiclass="TestPlanGui" testclass="TestPlan" testname="RADTEST Test {$test->id}" enabled="true">
      <boolProp name="TestPlan.functional_mode">false</boolProp>
      <boolProp name="TestPlan.serialize_threadgroups">false</boolProp>
      <elementProp name="TestPlan.user_defined_variables" elementType="Arguments" guiclass="ArgumentsPanel" testclass="Arguments" testname="User Defined Variables" enabled="true">
        <collectionProp name="Arguments.arguments"/>
      </elementProp>
    </TestPlan>
    <hashTree>
      <ThreadGroup guiclass="ThreadGroupGui" testclass="ThreadGroup" testname="Thread Group" enabled="true">
        <stringProp name="ThreadGroup.on_sample_error">continue</stringProp>
        <elementProp name="ThreadGroup.main_controller" elementType="LoopController" guiclass="LoopControlPanel" testclass="LoopController" testname="Loop Controller" enabled="true">
          <boolProp name="LoopController.continue_forever">false</boolProp>
          <intProp name="LoopController.loops">-1</intProp>
        </elementProp>
        <stringProp name="ThreadGroup.num_threads">{$test->virtual_users}</stringProp>
        <stringProp name="ThreadGroup.ramp_time">{$test->ramp_up_seconds}</stringProp>
        <boolProp name="ThreadGroup.scheduler">true</boolProp>
        <stringProp name="ThreadGroup.duration">{$test->duration_seconds}</stringProp>
        <stringProp name="ThreadGroup.delay"></stringProp>
        <boolProp name="ThreadGroup.same_user_on_next_iteration">true</boolProp>
      </ThreadGroup>
      <hashTree>
        <HTTPSamplerProxy guiclass="HttpTestSampleGui" testclass="HTTPSamplerProxy" testname="HTTP Request" enabled="true">
          <boolProp name="HTTPSampler.postBodyRaw">{$postBodyRaw}</boolProp>
          <elementProp name="HTTPsampler.Arguments" elementType="Arguments" guiclass="HTTPArgumentsPanel" testclass="Arguments" testname="User Defined Variables" enabled="true">
            <collectionProp name="Arguments.arguments">{$argXml}</collectionProp>
          </elementProp>
          <stringProp name="HTTPSampler.domain">{$e($host)}</stringProp>
          <stringProp name="HTTPSampler.port">{$port}</stringProp>
          <stringProp name="HTTPSampler.protocol">{$scheme}</stringProp>
          <stringProp name="HTTPSampler.path">{$e($path)}</stringProp>
          <stringProp name="HTTPSampler.method">{$test->method}</stringProp>
          <boolProp name="HTTPSampler.follow_redirects">true</boolProp>
          <boolProp name="HTTPSampler.use_keepalive">true</boolProp>
        </HTTPSamplerProxy>
        <hashTree>{$headerXml}{$timerXml}</hashTree>
      </hashTree>
    </hashTree>
  </hashTree>
</jmeterTestPlan>
XML;

        $file = $this->workDir($test) . '/plan.jmx';
        file_put_contents($file, $xml);

        return $file;
    }

    /**
     * Menjalankan JMeter (blocking) dan mengembalikan path file JTL.
     * Dipakai untuk uji lewat tinker. Versi background menyusul di Bagian B.
     */
    public function run(StressTest $test): string
    {
        $jmx = $this->buildJmx($test);
        $dir = $this->workDir($test);
        $jtl = $dir . '/result.jtl';
        $log = $dir . '/jmeter.log';

        $timeout = $test->duration_seconds + $test->ramp_up_seconds + config('jmeter.timeout_grace_seconds');

        // Array argumen: tidak lewat shell, jadi tidak ada command injection
        $result = Process::timeout($timeout)->run([
            config('jmeter.path'),
            '-n',
            '-f',
            '-t', $jmx,
            '-l', $jtl,
            '-j', $log,
        ]);

        $test->update(['jmx_path' => $jmx, 'jtl_path' => $jtl]);

        if (! $result->successful() || ! is_file($jtl)) {
            throw new RuntimeException('JMeter gagal dijalankan (kode ' . $result->exitCode() . '). Lihat ' . $log);
        }

        return $jtl;
    }

    /**
     * Membaca JTL (CSV) dan menghitung statistik.
     * Kolom yang dipakai dicari lewat nama header, bukan nomor urut.
     */
    public function parseJtl(string $jtlPath): array
    {
        if (! is_file($jtlPath)) {
            throw new RuntimeException('File hasil tidak ditemukan: ' . $jtlPath);
        }

        $fh = fopen($jtlPath, 'r');
        $header = fgetcsv($fh, 0, ',', '"', '\\');

        if (! $header) {
            fclose($fh);
            throw new RuntimeException('File hasil kosong.');
        }

        $col = array_flip($header);
        foreach (['timeStamp', 'elapsed', 'success'] as $needed) {
            if (! isset($col[$needed])) {
                fclose($fh);
                throw new RuntimeException("Kolom {$needed} tidak ada di file hasil.");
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
            throw new RuntimeException('Tidak ada request yang tercatat di file hasil.');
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
