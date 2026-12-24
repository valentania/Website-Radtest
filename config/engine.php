<?php

return [
    'path' => env('ENGINE_PATH', base_path('bin/radload')),
    'work_dir' => storage_path('app/jmeter'),
    'allowed_hosts' => array_values(array_unique(array_filter(array_map('strtolower', array_map('trim', explode(',', (string) env('ENGINE_ALLOWED_HOSTS', '127.0.0.1,localhost'))))))),
    'max_virtual_users' => 10000,
    'max_duration_seconds' => 300,
    'timeout_grace_seconds' => 30,
];
