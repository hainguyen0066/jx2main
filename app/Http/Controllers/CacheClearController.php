<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class CacheClearController extends Controller
{
    public function show(): View
    {
        return view('cache-clear');
    }

    public function handle(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $secret = env('CACHE_CLEAR_SECRET', '');

        if ($secret === '' || !hash_equals($secret, $request->input('password'))) {
            return back()->withErrors(['password' => 'Mật khẩu không đúng.'])->withInput();
        }

        $ran = [];

        if ($request->boolean('cache', true)) {
            Artisan::call('cache:clear');
            $ran[] = 'Application Cache';
        }
        if ($request->boolean('view', true)) {
            Artisan::call('view:clear');
            $ran[] = 'View Cache';
        }
        if ($request->boolean('config', true)) {
            Artisan::call('config:clear');
            $ran[] = 'Config Cache';
        }
        if ($request->boolean('route', true)) {
            Artisan::call('route:clear');
            $ran[] = 'Route Cache';
        }

        return back()->with('success', 'Đã xóa: ' . implode(', ', $ran) . '.');
    }
}
