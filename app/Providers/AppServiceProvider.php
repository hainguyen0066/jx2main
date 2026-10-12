<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Giới hạn độ dài mặc định của string() còn 191 ký tự để unique index
        // trên cột utf8mb4 (191 * 4 = 764 byte) không vượt giới hạn khoá của MySQL.
        Schema::defaultStringLength(191);

        // Trang xoá cache /_cache: nhập mật khẩu tối đa 5 lần/phút mỗi IP, khoá riêng
        // để lượt mở trang không bị tính vào.
        RateLimiter::for('cache-clear-unlock', fn (Request $request) => Limit::perMinute(5)->by('cache-clear-unlock:' . $request->ip()));
    }
}
