<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class GeneralSettingsController extends Controller
{
    public static function confirmRun($user): bool
    {
        $s = SettingsController::read($user);

        return (bool) ($s['confirm_run'] ?? true);
    }

    public function show(Request $request)
    {
        $user = $request->user();

        return view('settings.general', [
            'defaults' => SettingsController::defaultsFor($user),
            'confirmRun' => self::confirmRun($user),
            'maxUsers' => (int) config('jmeter.max_virtual_users'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'def_users' => ['required', 'integer', 'min:1', 'max:' . (int) config('jmeter.max_virtual_users')],
            'def_duration' => ['required', 'in:30,60,120,300'],
            'def_ramp' => ['required', 'in:0,5,10,30,60'],
            'def_method' => ['required', 'in:GET,POST'],
        ]);

        $user = $request->user();
        $s = SettingsController::read($user);

        $s['defaults'] = [
            'users' => (int) $data['def_users'],
            'duration' => (int) $data['def_duration'],
            'ramp' => (int) $data['def_ramp'],
            'method' => $data['def_method'],
        ];
        $s['confirm_run'] = $request->boolean('confirm_run');

        $user->settings = json_encode($s);
        $user->save();

        return redirect()->route('settings.general')->with('success', 'General settings saved.');
    }

    public function testConnection()
    {
        $path = config('jmeter.path');

        if (! is_executable($path)) {
            return back()->with('engine', ['ok' => false, 'message' => 'JMeter was not found or cannot be executed.']);
        }

        try {
            $result = Process::timeout(40)->run([$path, '--version']);
        } catch (\Throwable $e) {
            return back()->with('engine', ['ok' => false, 'message' => 'Pengecekan gagal atau melewati batas waktu.']);
        }

        $version = null;
        if (preg_match('/(\d+\.\d+\.\d+)\s*$/m', $result->output(), $m)) {
            $version = $m[1];
        }

        if (! $result->successful() || ! $version) {
            return back()->with('engine', ['ok' => false, 'message' => 'JMeter exists, but its version could not be read. Check the Java installation.']);
        }

        return back()->with('engine', ['ok' => true, 'version' => $version]);
    }
}
