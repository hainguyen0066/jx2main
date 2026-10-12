<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang xoá cache /_cache: nhập mật khẩu (CACHE_CLEAR_SECRET) để mở khoá trong
 * UNLOCK_MINUTES phút, sau đó mới thấy và dùng được các nút xoá cache.
 * Trả 404 khi chưa đặt mật khẩu; mọi phản hồi đều noindex, nofollow, no-store.
 */
class CacheClearController extends Controller
{
    private const SESSION_KEY = 'cache_clear_unlocked_until';
    private const UNLOCK_MINUTES = 15;

    /** Giá trị mẫu trong .env cũ — coi như chưa đặt mật khẩu. */
    private const PLACEHOLDER = 'changeme_strong_password_here';

    /** Loại cache → [lệnh artisan, nhãn]. */
    private const TARGETS = [
        'cache'  => ['cache:clear', 'Application Cache'],
        'view'   => ['view:clear', 'View Cache'],
        'config' => ['config:clear', 'Config Cache'],
        'route'  => ['route:clear', 'Route Cache'],
        'event'  => ['event:clear', 'Event Cache'],
    ];

    public function show(Request $request): Response
    {
        $this->ensureEnabled();

        return $this->private(response()->view('cache-clear', [
            'unlocked'     => $this->unlocked($request),
            'unlockedUntil' => $request->session()->get(self::SESSION_KEY),
            'targets'      => array_map(fn ($t) => $t[1], self::TARGETS),
        ]));
    }

    public function unlock(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        $input = $request->validate(['password' => ['required', 'string', 'max:255']], [
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if (! hash_equals($this->secret(), $input['password'])) {
            Log::warning('CacheClear: sai mật khẩu', ['ip' => $request->ip()]);

            return $this->private(back()->withErrors(['password' => 'Mật khẩu không đúng.']));
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(self::UNLOCK_MINUTES)->getTimestamp());

        return $this->private(redirect()->route('cache-clear.show'));
    }

    public function handle(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        if (! $this->unlocked($request)) {
            return $this->private(redirect()->route('cache-clear.show')->withErrors(['password' => 'Phiên đã hết hạn, nhập lại mật khẩu.']));
        }

        $ran = [];
        foreach (self::TARGETS as $key => [$command, $label]) {
            if ($request->boolean($key)) {
                Artisan::call($command);
                $ran[] = $label;
            }
        }

        if ($ran === []) {
            return $this->private(back()->withErrors(['targets' => 'Chưa chọn loại cache nào.']));
        }

        Log::info('CacheClear: đã xoá ' . implode(', ', $ran), ['ip' => $request->ip()]);

        return $this->private(redirect()->route('cache-clear.show')->with('success', 'Đã xóa: ' . implode(', ', $ran) . '.'));
    }

    public function lock(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return $this->private(redirect()->route('cache-clear.show'));
    }

    private function secret(): string
    {
        return (string) config('app.cache_clear_secret');
    }

    private function ensureEnabled(): void
    {
        abort_if($this->secret() === '' || $this->secret() === self::PLACEHOLDER, 404);
    }

    private function unlocked(Request $request): bool
    {
        return (int) $request->session()->get(self::SESSION_KEY, 0) > now()->getTimestamp();
    }

    /** Không cho bot index / theo link, không cho trình duyệt hay proxy lưu lại. */
    private function private(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
