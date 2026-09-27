<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Cấu hình website: form key-value theo nhóm + nút bật/tắt chế độ bảo trì.
 *
 * Bảo trì dùng cơ chế chuẩn của Laravel (artisan down/up): khách thấy trang 503,
 * admin vẫn vào được bằng link bypass /{secret} do Laravel cấp.
 */
class SettingController extends Controller
{
    /**
     * Hiện form cấu hình, gom setting theo group để render từng khối.
     */
    public function edit(): View
    {
        $settings = Setting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group');

        return view('admin.settings.edit', [
            'settings' => $settings,
            'isDown' => app()->isDownForMaintenance(),
            // Link bypass để chia sẻ cho admin khác khi web đang bảo trì.
            'maintenanceSecret' => Setting::get('maintenance_secret'),
        ]);
    }

    /**
     * Lưu toàn bộ giá trị settings từ form.
     * Chỉ nhận các key đã tồn tại trong DB — không cho tạo key lạ từ client.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $knownKeys = Setting::query()->pluck('key')->all();

        foreach ($validated['settings'] as $key => $value) {
            if (in_array($key, $knownKeys, true)) {
                Setting::set($key, $value ?? '');
            }
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Đã lưu cấu hình.');
    }

    /**
     * Bật/tắt chế độ bảo trì website.
     */
    public function toggleMaintenance(): RedirectResponse
    {
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
            Setting::set('maintenance_secret', '');

            return redirect()
                ->route('admin.settings.edit')
                ->with('status', 'Website đã mở hoạt động trở lại.');
        }

        // Secret ngẫu nhiên để admin truy cập được site khi đang bảo trì.
        // Lưu vào settings để trang cấu hình luôn hiển thị lại link bypass.
        $secret = Str::random(32);
        Setting::set('maintenance_secret', $secret);

        Artisan::call('down', [
            '--secret' => $secret,
            '--retry' => 3600,
        ]);

        // Redirect thẳng qua URL bypass: Laravel set cookie vượt bảo trì cho
        // phiên hiện tại rồi đưa về trang chủ — admin không tự khoá chính mình.
        return redirect()->to(url($secret));
    }
}
