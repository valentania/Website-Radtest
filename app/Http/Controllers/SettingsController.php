<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public const DEFAULTS = ['users' => 10, 'duration' => 60, 'ramp' => 10, 'method' => 'GET'];
    public const NOTIFY = ['completed' => true, 'failed' => true, 'stopped' => true, 'system' => true];

    public static function read($user): array
    {
        $s = json_decode((string) $user->getRawOriginal('settings'), true);

        return is_array($s) ? $s : [];
    }

    public static function defaultsFor($user): array
    {
        $s = self::read($user);

        return array_merge(self::DEFAULTS, $s['defaults'] ?? []);
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $s = self::read($user);

        return view('settings.index', [
            'user' => $user,
            'defaults' => self::defaultsFor($user),
            'notify' => array_merge(self::NOTIFY, $s['notify'] ?? []),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($request->user()->id)],
            'current_password' => [\Illuminate\Validation\Rule::requiredIf(fn () => strtolower((string) $request->input('email')) !== strtolower($request->user()->email)), 'nullable', 'current_password'],
            'def_users' => ['required', 'integer', 'min:1', 'max:1000'],
            'def_duration' => ['required', 'in:30,60,120,300,600,1800,3600'],
            'def_ramp' => ['required', 'in:0,5,10,30,60'],
            'def_method' => ['required', 'in:GET,POST'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'notify' => ['nullable', 'array'],
        ]);

        $notify = [];
        foreach (array_keys(self::NOTIFY) as $key) {
            $notify[$key] = (bool) ($data['notify'][$key] ?? false);
        }

        $user = $request->user();
        $s = self::read($user);

        $s['defaults'] = [
            'users' => (int) $data['def_users'],
            'duration' => (int) $data['def_duration'],
            'ramp' => (int) $data['def_ramp'],
            'method' => $data['def_method'],
        ];
        $s['notify'] = $notify;
        $s['timezone'] = $data['timezone'];

        $user->name = $data['name'];
        $user->email = strtolower($data['email']);
        $user->settings = json_encode($s);
        $user->save();

        return redirect()->route('settings')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
