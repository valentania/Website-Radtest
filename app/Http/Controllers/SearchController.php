<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $results = collect();

        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

            $results = $request->user()->stressTests()
                ->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)->orWhere('target_url', 'like', $like);
                })
                ->latest()
                ->limit(50)
                ->get();
        }

        return view('search', ['q' => $q, 'results' => $results]);
    }
}
