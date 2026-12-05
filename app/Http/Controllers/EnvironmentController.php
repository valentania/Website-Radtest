<?php

namespace App\Http\Controllers;

use App\Models\Environment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnvironmentController extends Controller
{
    public function index(Request $request)
    {
        $envs = Environment::where('user_id', $request->user()->id)->orderBy('name')->get();

        return view('environments', compact('envs'));
    }

    public function store(Request $request)
    {
        $uid = $request->user()->id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('environments', 'name')->where('user_id', $uid)],
            'base_url' => ['required', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'token' => ['nullable', 'string', 'max:2000'],
        ]);

        if (Environment::where('user_id', $uid)->count() >= 10) {
            return back()->withErrors(['name' => 'You can keep at most 10 presets.'])->withInput($request->except('token'));
        }

        $token = trim((string) ($data['token'] ?? ''));

        Environment::create([
            'user_id' => $uid,
            'name' => $data['name'],
            'base_url' => $data['base_url'],
            'token' => $token !== '' ? str_replace(["\r", "\n"], '', $token) : null,
        ]);

        return redirect()->route('environments')->with('success', 'Preset saved.');
    }

    public function destroy(Request $request, int $id)
    {
        Environment::where('user_id', $request->user()->id)->where('id', $id)->delete();

        return redirect()->route('environments')->with('success', 'Preset deleted.');
    }
}
