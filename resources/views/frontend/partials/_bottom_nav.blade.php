{{--
    Menu cố định đáy màn hình cho MOBILE (≤ 1000px) — kiểu .box-cnhd của web tan3qmax.
    Mục: Tài khoản | Nạp thẻ (ẩn khi admin tắt deposit_enabled) | Hỗ trợ (fanpage).
    Khách bấm "Tài khoản" sẽ sang trang đăng nhập /dang-nhap.
    CSS: public/frontend/assets/css/bottom-nav.css — nạp ở layouts/frontend và layouts/account
    (không @push từ đây: partial nằm cuối <body>, sau @stack('styles') trong <head>).
--}}
@php
    // Đọc DB trực tiếp (không qua cache 60s) giống _header, để admin bật/tắt nạp thẻ là thấy ngay.
    $bnDeposit  = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';
    $bnSupport  = \App\Models\Setting::get('social_fanpage') ?: '#';
@endphp
{{-- KHÔNG dùng class .mb: nó ép display:block!important sẽ phá layout flex ngang --}}
<nav class="bottom-nav" aria-label="Menu nhanh">
    @auth
        <a href="{{ route('account.index') }}" class="bottom-nav__item {{ request()->routeIs('account.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <span>Tài khoản</span>
        </a>
    @else
        <a href="{{ route('login.page') }}" class="bottom-nav__item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <span>Tài khoản</span>
        </a>
    @endauth

    @if ($bnDeposit)
        <a href="{{ route('deposit.create') }}" class="bottom-nav__item bottom-nav__item--hot {{ request()->routeIs('deposit.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            <span>Nạp thẻ</span>
        </a>
    @endif

    <a href="{{ $bnSupport }}" target="_blank" rel="noopener" class="bottom-nav__item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>Hỗ trợ</span>
    </a>
</nav>
