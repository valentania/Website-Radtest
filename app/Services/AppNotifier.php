<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\StressTest;
use App\Models\User;

class AppNotifier
{
    private const TITLES = [
        'started' => 'Test Started',
        'completed' => 'Test Completed',
        'failed' => 'Test Failed',
        'stopped' => 'Test Stopped',
    ];

    private const DEFAULTS = ['in_app' => true, 'started' => false, 'completed' => true, 'failed' => true, 'stopped' => true];

    public static function push(StressTest $test, string $kind, ?string $detail = null): void
    {
        if (! isset(self::TITLES[$kind]) || ! $test->user_id) {
            return;
        }

        try {
            $user = User::find($test->user_id);
            if (! $user) {
                return;
            }

            $s = json_decode((string) $user->getRawOriginal('settings'), true);
            $notify = array_merge(self::DEFAULTS, is_array($s) ? ($s['notify'] ?? []) : []);

            if (empty($notify['in_app']) || empty($notify[$kind])) {
                return;
            }

            AppNotification::create([
                'user_id' => $user->id,
                'stress_test_id' => $test->id,
                'kind' => $kind,
                'title' => self::TITLES[$kind],
                'message' => mb_substr($test->name . ($detail ? ': ' . $detail : ''), 0, 500),
            ]);
        } catch (\Throwable $e) {
            // Notifikasi tidak boleh membuat test gagal
        }
    }
}
