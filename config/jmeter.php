<?php

return [
    // Lokasi executable JMeter
    'path' => env('JMETER_PATH', '/opt/jmeter/bin/jmeter'),

    // Folder kerja (jmx, jtl, log) per test
    'work_dir' => storage_path('app/jmeter'),

    // Host yang diizinkan selama tahap pengembangan
    'allowed_hosts' => ['127.0.0.1', 'localhost'],

    // Batas keamanan
    'max_virtual_users' => 100,
    'max_duration_seconds' => 300,

    // Tambahan waktu (detik) di atas durasi sebelum proses dipaksa berhenti
    'timeout_grace_seconds' => 60,
];
