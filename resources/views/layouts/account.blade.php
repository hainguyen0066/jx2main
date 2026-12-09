{{--
    Layout riêng cho khu vực /tai-khoan/*.
    Không dùng game background — thiết kế dashboard style: sidebar trái + topbar cam.
--}}
@php
    $accUser   = auth()->user();
    $accColors = ['#7C3AED','#1D4ED8','#059669','#DC2626','#D97706','#0891B2'];
    $accChar   = strtoupper(substr($accUser->username ?? $accUser->name ?? '?', 0, 1));
    $accColor  = $accColors[ord($accChar) % count($accColors)];
    $fe = fn (string $path) => asset('frontend/assets/' . $path);
    $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';

    $accMenu = [
        ['route' => 'home',             'label' => 'Trang chủ',           'title' => 'Trang chủ',
         'icon'  => 'M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1V9.5z M9 21V12h6v9'],
        ...($depositEnabled ? [['route' => 'deposit.create', 'label' => 'Nạp', 'title' => 'Nạp xu',
         'icon'  => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z']] : []),
        ['route' => 'account.index',    'label' => 'Tài khoản',           'title' => 'Tài khoản',
         'icon'  => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ['route' => '#',                'action' => 'kick',               'label' => 'Giải kẹt acc',        'title' => 'Giải kẹt nhân vật',
         'icon'  => 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1'],
        ['route' => 'account.deposits', 'label' => 'Lịch sử nạp',         'title' => 'Lịch sử nạp',
         'icon'  => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'account.knb.history', 'label' => 'Lịch sử đổi KPoint', 'title' => 'Lịch sử đổi KPoint',
         'icon'  => 'M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5'],
        // ['route' => 'account.kick.history', 'label' => 'Lịch sử giải kẹt', 'title' => 'Lịch sử giải kẹt nhân vật',
        //  'icon'  => 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75'],
        ['route' => 'account.giftcode', 'label' => 'Nhận & đổi giftcode', 'title' => 'Giftcode',
         'icon'  => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
        ['route' => '#',                'label' => 'Hỗ trợ',              'title' => 'Hỗ trợ',
         'icon'  => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];

    // Determine topbar title from active route
    $accTopTitle = 'Tài khoản';
    foreach ($accMenu as $m) {
        if ($m['route'] !== '#' && Route::has($m['route']) && request()->routeIs($m['route'])) {
            $accTopTitle = $m['title'];
            break;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tài khoản') — {{ \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') }}</title>
    <link rel="shortcut icon" href="{{ asset('jx2-assets/images/logo.webp') }}">
    <link href="{{ asset_v('frontend/assets/css/account.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/account-edit.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/bottom-nav.css') }}" rel="stylesheet">
    <style>
        html, body.acc-body { background: #f4f1e8; }
        .acc-app__brand { background: #061e1b; border-bottom: 1px solid rgba(213, 177, 108, .28); }
        .acc-app__brand img { height: 42px; width: auto; object-fit: contain; }
        .acc-app__brand span { color: #f0d79e; }
        .acc-app__topbar {
            background: linear-gradient(90deg, #061e1b 0%, #0a2a26 60%, #103b35 100%);
            border-bottom: 2px solid rgba(213, 177, 108, .35);
        }
        .acc-nav__item.active { background: #f5efe0; color: #0a2a26; }
        .acc-nav__item.active::before { background: #d5b16c; }
        .acc-nav__item.active .acc-nav__icon { color: #10493e; }
    </style>
    @stack('styles')
</head>
<body class="acc-body">

<div class="acc-app">

    {{-- ===== Sidebar ===== --}}
    <aside class="acc-app__sidebar" id="accSidebar">

        {{-- Brand / back to game --}}
        <a href="{{ url('/') }}" class="acc-app__brand">
            <img src="{{ asset('jx2-assets/images/logo.webp') }}" alt="Logo">
            <span>{{ \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') }}</span>
        </a>

        {{-- Navigation --}}
        <nav>
            @foreach ($accMenu as $item)
                @php
                    $isKickAction = (!empty($item['action']) && $item['action'] === 'kick');
                    $href     = $isKickAction ? 'javascript:void(0)' : ($item['route'] === '#' ? '#' : (Route::has($item['route']) ? route($item['route']) : '#'));
                    $isActive = !$isKickAction && $item['route'] !== '#' && Route::has($item['route']) && request()->routeIs($item['route']);
                    $onclick  = $isKickAction ? 'accOpenKickModal();return false;' : ($item['onclick'] ?? null);
                @endphp
                <a href="{{ $href }}" @if($onclick) onclick="{{ $onclick }}" @endif class="acc-nav__item {{ $isActive ? 'active' : '' }}">
                    <svg class="acc-nav__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        @foreach (explode(' M', $item['icon']) as $i => $part)
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $i === 0 ? $part : 'M'.$part }}" />
                        @endforeach
                    </svg>
                    <span class="acc-nav__label">{{ $item['label'] }}</span>
                    <svg class="acc-nav__arrow" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @endforeach
        </nav>

        {{-- Logout at bottom --}}
        <div class="acc-app__sidebar-footer">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="acc-nav__item" style="border-top:1px solid #f5f2ee">
                    <svg class="acc-nav__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    <span class="acc-nav__label">Đăng xuất</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div class="acc-app__overlay" id="accOverlay"></div>

    {{-- ===== Main panel ===== --}}
    <div class="acc-app__main">

        {{-- Topbar --}}
        <header class="acc-app__topbar">
            <button class="acc-app__toggle" id="accToggle" aria-label="Toggle menu">
                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <span class="acc-app__topbar-title">{{ $accTopTitle }}</span>

            <div class="acc-app__topbar-right">
                <a href="{{ url('/') }}" class="acc-app__topbar-back" title="Quay về trang chủ">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                    </svg>
                    Game
                </a>
                <a href="{{ route('account.index') }}" class="acc-app__topbar-avatar" style="background:{{ $accColor }}" title="{{ $accUser->username ?? $accUser->name }}">
                    {{ $accChar }}
                </a>
                <form action="{{ route('logout') }}" method="POST" class="acc-app__topbar-logout-form">
                    @csrf
                    <button type="submit" class="acc-app__topbar-logout" title="Đăng xuất">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span class="acc-app__topbar-logout-text">Đăng xuất</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- Page content --}}
        <main class="acc-app__content">
            @yield('content')

            {{-- Popup nhắc user cũ đổi mật khẩu để đồng bộ tài khoản game --}}
            @include('frontend.partials._popup_game_update')
        </main>
    </div>

</div>{{-- /.acc-app --}}
{{-- Menu đáy màn hình (chỉ mobile ≤1000px): Tài khoản | Nạp thẻ | Hỗ trợ --}}
    @include('frontend.partials._bottom_nav')
<script>
(function(){
    var toggle  = document.getElementById('accToggle');
    var sidebar = document.getElementById('accSidebar');
    var overlay = document.getElementById('accOverlay');
    function open()  { sidebar.classList.add('open');    overlay.classList.add('show'); }
    function close() { sidebar.classList.remove('open'); overlay.classList.remove('show'); }
    toggle.addEventListener('click', function () {
        sidebar.classList.contains('open') ? close() : open();
    });
    overlay.addEventListener('click', close);
})();
</script>
<script>
window.ACC_UPDATE_URL          = '{{ route("account.profile.field.update") }}';
window.ACC_PHONE_OTP_SEND_URL  = '{{ route("account.phone.otp.send") }}';
window.ACC_PHONE_OTP_VERIFY_URL = '{{ route("account.phone.otp.verify") }}';
window.ACC_KICK_OTP_SEND_URL   = '{{ route("account.kick.otp.send") }}';
window.ACC_KICK_EXECUTE_URL    = '{{ route("account.kick.execute") }}';
</script>
<script src="{{ asset_v('frontend/assets/js/account-profile.js') }}"></script>
{{-- Modal Giải kẹt tài khoản (Kick acc) dùng chung toàn bộ layout account --}}
@include('frontend.account._modal_kick')
@stack('scripts')
</body>
</html>
