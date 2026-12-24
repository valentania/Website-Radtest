<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StressTest extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'target_url',
	'targets',
	'target_results',
        'method',
        'virtual_users',
        'ramp_up_seconds',
        'duration_seconds',
        'warmup_seconds',
        'mode',
        'think_min_ms',
        'think_max_ms',
        'stages',
        'headers',
        'auth_type',
        'auth_type_token',
        'cookie_value',
        'test_type',
        'threshold_p95_ms',
        'threshold_error_pct',
        'request_params',
        'body_type',
        'request_body',
        'request_rate',
        'status',
        'total_requests',
        'successful_requests',
        'failed_requests',
        'avg_response_time_ms',
        'max_response_time_ms',
        'throughput',
        'error_rate',
        'jmx_path',
        'jtl_path',
        'process_id',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'request_params' => 'array',
	    'targets' => 'encrypted:array',
	    'target_results' => 'array',
            'stages' => 'array',
            'headers' => 'encrypted:array',
            'auth_type_token' => 'encrypted',
            'cookie_value' => 'encrypted',
            'started_at' => \App\Casts\UserTimezone::class,
            'created_at' => \App\Casts\UserTimezone::class,
            'updated_at' => \App\Casts\UserTimezone::class,
            'completed_at' => \App\Casts\UserTimezone::class,
            'avg_response_time_ms' => 'decimal:2',
            'max_response_time_ms' => 'decimal:2',
            'throughput' => 'decimal:2',
            'error_rate' => 'decimal:2',
        ];
    }
}
