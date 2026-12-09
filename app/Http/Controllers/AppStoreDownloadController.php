<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

/**
 * Trang trung gian kiểu AppsFlyer OneLink: mobile Safari cố mở app qua
 * "link mở app" (thường là scheme tuỳ ý như itms-beta://), nếu không mở
 * được (không cài TestFlight/app) thì người dùng bấm badge để rơi về
 * "link web dự phòng". Cả 2 link cấu hình bên admin > Cấu hình hệ thống.
 */
class AppStoreDownloadController extends Controller
{
    public function show(): View
    {
        return view('app-store-download', [
            'storeLink'    => Setting::get('appstore_redirect_store_link', ''),
            'webStoreLink' => Setting::get('appstore_redirect_web_link', ''),
            'appName'      => \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'),
        ]);
    }
}
