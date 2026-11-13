<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public const KEYS = [
        'in_app' => true,
        'email' => false,
        'jmeter' => true,
        'system' => true,
        'report' => true,
        'completed' => true,
        'failed' => true,
        'stopped' => true,
        'started' => false,
    ];

    public function show(Request $request)
    {
        $s = SettingsController::read($request->user());

        return view('settings.notifications', [
            'user' => $request->user(),
            'notify' => array_merge(self::KEYS, $s['notify'] ?? []),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $s = SettingsController::read($user);

        $notify = [];
        foreach (array_keys(self::KEYS) as $key) {
            $notify[$key] = $request->boolean("notify.$key");
        }

        $s['notify'] = $notify;
        $user->settings = json_encode($s);
        $user->save();

        return redirect()->route('settings.notifications')->with('success', 'Pengaturan notifikasi disimpan.');
    }
}
