<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        // Payment IPN callbacks are server-to-server — never block them
        if ($request->is('payments/*')) {
            return $next($request);
        }

        // Cache clear tool — always accessible (protected by its own password)
        if ($request->is('_cache', '_cache/*')) {
            return $next($request);
        }

        // Read directly from DB — bypasses cache so admin changes take effect immediately
        $settings = DB::table('settings')
            ->whereIn('key', ['maintenance_mode', 'maintenance_secret', 'maintenance_whitelist'])
            ->pluck('value', 'key');

        if (($settings['maintenance_mode'] ?? '0') !== '1') {
            return $next($request);
        }

        // IP whitelist: bypass bảo trì cho các IP được phép
        $whitelist = trim($settings['maintenance_whitelist'] ?? '');
        if ($whitelist !== '') {
            $clientIp = $request->ip();
            $allowed  = array_filter(array_map('trim', explode("\n", $whitelist)));
            foreach ($allowed as $entry) {
                if ($entry === $clientIp || fnmatch($entry, $clientIp)) {
                    return $next($request);
                }
            }
        }

        $secret = $settings['maintenance_secret'] ?? '';

        // Bypass via secret URL: visiting /{secret} sets a cookie then redirects home
        if ($secret && $request->path() === $secret) {
            return redirect('/')->withCookie(
                cookie('volam_bypass', hash('sha256', $secret), 60 * 24 * 7, '/', null, false, true)
            );
        }

        // Bypass via cookie (already visited the bypass URL once)
        if ($secret && $request->cookie('volam_bypass') === hash('sha256', $secret)) {
            return $next($request);
        }

        abort(503);
    }
}
