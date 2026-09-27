{{-- Sidebar tài khoản user — dùng chung cho tất cả trang /tai-khoan/* --}}
@push('styles')
<link href="{{ asset('frontend/assets/css/account.css') }}" rel="stylesheet">
@endpush
@php
    $accountMenu = [
        ['route' => 'home',             'label' => 'Trang chủ',           'icon' => 'M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1V9.5z M9 21V12h6v9'],
        ['route' => 'deposit.create',   'label' => 'Nạp',                 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ['route' => 'account.deposits', 'label' => 'Lịch sử nạp',         'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'account.knb.history', 'label' => 'Lịch sử đổi KPoint', 'icon' => 'M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5'],
        ['route' => 'account.giftcode', 'label' => 'Nhận & đổi giftcode', 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
        ['route' => '#',                'label' => 'Hỗ trợ',              'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp

<nav class="acc-nav">
    @foreach ($accountMenu as $item)
        @php
            $href     = $item['route'] === '#' ? '#' : (Route::has($item['route']) ? route($item['route']) : '#');
            $isActive = $item['route'] !== '#' && Route::has($item['route']) && request()->routeIs($item['route']);
        @endphp
        <a href="{{ $href }}" class="acc-nav__item {{ $isActive ? 'active' : '' }}">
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
