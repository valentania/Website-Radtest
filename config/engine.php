<?php

return [
    'path' => env('ENGINE_PATH', base_path('bin/radload')),
    'work_dir' => storage_path('app/jmeter'),
    'allowed_hosts' => ['127.0.0.1', 'localhost'],
    'max_virtual_users' => 100,
    'max_duration_seconds' => 300,
    'timeout_grace_seconds' => 30,
];
