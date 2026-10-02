<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Slider;
use Illuminate\View\View;

/**
 * Trang chủ frontend.
 */
class HomeController extends Controller
{
    /**
     * Trang chủ: khối tab tin tức (các danh mục hiển thị trang chủ, mỗi tab 5 bài mới nhất)
     * + slider "tính năng đặc sắc" quản lý từ admin (zone home_hero).
     */
    public function index(): View
    {
        $newsTabs = Category::query()
            ->where('status', 'active')
            ->where('show_on_homepage', true)
            ->orderBy('sort')
            ->with(['posts' => function ($query) {
                $query->published()
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('is_featured')
                    ->latest('published_at')
                    ->latest('id')
                    ->limit(5);
            }])
            ->get();

        return view('frontend.home', [
            'newsTabs' => $newsTabs,
            'sliders' => Slider::forZone('home_hero')->get(),
            // Banner cạnh bảng tin. Chưa cấu hình trong admin thì view tự dùng
            // 3 ảnh mặc định bangtt-khunghinh1..3.png để slider vẫn chạy.
            'newsBanners' => Slider::forZone('home_news')->get(),
        ]);
    }
}
