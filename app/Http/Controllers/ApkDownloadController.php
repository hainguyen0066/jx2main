<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

/**
 * Link cố định /tai-apk để chia sẻ: redirect tới file APK cấu hình bên
 * admin > Cấu hình hệ thống > Link tải game > "Tải APK (link redirect)"
 * (setting download_apk). Đổi file APK chỉ cần sửa setting, link chia sẻ giữ nguyên.
 */
class ApkDownloadController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $url = trim((string) Setting::get('download_apk', ''));

        // Chưa cấu hình (hoặc link không phải http/https) => về trang chủ thay vì 404.
        if (! preg_match('#^https?://#i', $url)) {
            return redirect()->route('home');
        }

        // 302 (không dùng 301): trình duyệt cache 301 vĩnh viễn, đổi link APK sẽ không ăn.
        return redirect()->away($url)->header('Cache-Control', 'no-store, max-age=0');
    }
}
