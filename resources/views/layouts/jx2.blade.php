@php
    $siteName = \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện');
    $siteDesc = \App\Models\Setting::get('site_description', 'Tống Liêu Kỳ Truyện — Không gian kiếm hiệp, bằng hữu hội ngộ.');
    $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';

    $validUrl = fn (string $u): string => ($u !== '' && $u !== '#' && preg_match('#^(https?://|/)#i', $u)) ? $u : '';

    $socialFanpage = $validUrl(trim((string) \App\Models\Setting::get('social_fanpage', '')));
    $socialZalo = $validUrl(trim((string) \App\Models\Setting::get('social_zalo', '')));
    $socialYoutube = $validUrl(trim((string) \App\Models\Setting::get('social_youtube', '')));

    $communityLinks = [];
    foreach (preg_split('/\R/', (string) \App\Models\Setting::get('community_links', '')) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) === 2 && $parts[0] !== '' && preg_match('#^https?://#i', $parts[1])) {
            $communityLinks[] = ['label' => $parts[0], 'url' => $parts[1]];
        }
    }
    if ($communityLinks === []) {
        foreach (['Fanpage' => $socialFanpage, 'Nhóm Zalo' => $socialZalo, 'YouTube' => $socialYoutube] as $label => $url) {
            if ($url !== '') {
                $communityLinks[] = ['label' => $label, 'url' => $url];
            }
        }
    }
    if ($communityLinks === []) {
        $communityLinks = [
            ['label' => 'Fanpage Tống Liêu', 'url' => '#'],
            ['label' => 'Nhóm Zalo Cộng Đồng', 'url' => '#'],
            ['label' => 'Group Võ Lâm 2', 'url' => '#'],
        ];
    }

    $dlAppstore = $validUrl(trim((string) \App\Models\Setting::get('download_appstore', '')));
    $dlGgplay   = $validUrl(trim((string) \App\Models\Setting::get('download_ggplay', '')));
    $rawApk     = trim((string) \App\Models\Setting::get('download_apk', ''));
    $dlApk      = ($rawApk !== '' && preg_match('#^https?://#i', $rawApk)) ? route('apk.download') : '';
    $dlGialap   = $validUrl(trim((string) \App\Models\Setting::get('download_emulator', '')));

    $jx2Page = $jx2Page ?? 'home';
    $jx2Config = [
        'sectImageBase' => asset('jx2-assets/images/sects') . '/',
        'links' => [
            'news' => route('news.index'),
            'support' => $socialFanpage ?: $socialZalo,
            'fanpage' => $socialFanpage,
        ],
        'downloadLinks' => [
            'appstore' => $dlAppstore,
            'ggplay' => $dlGgplay,
            'apk' => $dlApk,
            'emulator' => $dlGialap,
        ],
        'communityLinks' => $communityLinks,
    ];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0a2a26">
    <meta name="description" content="@yield('meta_description', $siteDesc)">
    @hasSection('meta_image')
        <meta property="og:image" content="@yield('meta_image')">
    @endif
    <meta property="og:title" content="@yield('title', $siteName)">
    <title>@yield('title', $siteName)</title>
    <link rel="icon" href="{{ asset('jx2-assets/images/logo.webp') }}" type="image/webp">
    <link rel="stylesheet" href="{{ asset_v('jx2-assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset_v('jx2-assets/css/readability.css') }}">
    @stack('styles')
</head>
<body data-page="{{ $jx2Page }}" class="@yield('body-class')">
    <a class="skip-link" href="#main">Đến nội dung chính</a>

    <header id="site-header">
        <div class="nav-shell">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ $siteName }} — Trang chủ">
                <img src="{{ asset('jx2-assets/images/logo.webp') }}" alt="{{ $siteName }}" width="1536" height="1024">
                <span><b>TỐNG LIÊU</b><small>KỲ TRUYỆN</small></span>
            </a>

            <nav class="desktop-nav" aria-label="Điều hướng chính">
                <a href="{{ route('home') }}" data-nav="home" class="{{ request()->routeIs('home') ? 'active' : '' }}">Trang chủ</a>
                <a href="{{ route('news.index') }}" class="{{ request()->routeIs('news.*') ? 'active' : '' }}">Tin tức</a>
                <a href="{{ route('home') }}#mon-phai" data-nav="sects">Môn phái</a>
                @if ($depositEnabled)
                    <a href="{{ route('deposit.create') }}" class="{{ request()->routeIs('deposit.*') ? 'active' : '' }}">Nạp thẻ</a>
                @endif
                <div class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle" aria-haspopup="true" aria-expanded="false">
                        Cộng đồng <span class="nav-caret" aria-hidden="true">▾</span>
                    </button>
                    <ul class="nav-dropdown-menu" role="menu">
                        @foreach ($communityLinks as $link)
                            <li role="none">
                                <a role="menuitem" href="{{ $link['url'] }}" @if($link['url'] !== '#') target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </nav>

            <div class="nav-actions">
                @auth
                    <a class="button button-outline nav-account-btn" href="{{ route('account.index') }}" aria-label="Tài khoản ({{ auth()->user()->username ?? auth()->user()->name }})" title="Tài khoản: {{ auth()->user()->username ?? auth()->user()->name }}">
                        <span data-icon="user"></span><span class="nav-account-label">{{ auth()->user()->username ?? auth()->user()->name }}</span>
                    </a>
                @else
                    <a class="button button-outline nav-account-btn" href="{{ route('login.page') }}" aria-label="Đăng nhập" title="Đăng nhập">
                        <span data-icon="user"></span><span class="nav-account-label">Đăng nhập</span>
                    </a>
                @endauth
                <button type="button" class="button button-gold nav-download" data-action="download">
                    <span data-icon="download"></span><span>Tải game</span>
                </button>
                <button type="button" class="icon-button menu-toggle" aria-label="Mở menu" aria-controls="mobile-nav" aria-expanded="false">
                    <span data-icon="menu"></span>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" class="mobile-nav" aria-label="Điều hướng trên điện thoại" hidden>
            <a href="{{ route('home') }}">Trang chủ</a>
            <a href="{{ route('news.index') }}">Tin tức</a>
            <a href="{{ route('home') }}#mon-phai">Môn phái</a>
            @if ($depositEnabled)
                <a href="{{ route('deposit.create') }}">Nạp thẻ</a>
            @endif
            @auth
                <a href="{{ route('account.index') }}">Tài khoản ({{ auth()->user()->username ?? auth()->user()->name }})</a>
            @else
                <a href="{{ route('login.page') }}">Đăng nhập</a>
                <a href="{{ route('register.page') }}">Đăng ký</a>
            @endauth
            <div class="mobile-nav-group">
                <button type="button" class="mobile-nav-group-toggle" aria-expanded="false">
                    <span>Cộng đồng</span><span aria-hidden="true">▾</span>
                </button>
                <div class="mobile-nav-submenu" hidden>
                    @foreach ($communityLinks as $link)
                        <a href="{{ $link['url'] }}" @if($link['url'] !== '#') target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </div>
            <button type="button" data-action="support">Hỗ trợ</button>
        </nav>
    </header>

    <div class="jx2-age-badge" aria-hidden="true">
        <img src="{{ asset('jx2-assets/images/label18.png') }}" alt="18+ Chơi quá 180 phút một ngày sẽ ảnh hưởng xấu đến sức khỏe">
    </div>

    <main id="main">
        @yield('content')
    </main>

    <footer id="site-footer">
        <div class="container footer-main">
            <a class="footer-brand" href="{{ route('home') }}">
                <img src="{{ asset('jx2-assets/images/logo.webp') }}" alt="{{ $siteName }}" width="1536" height="1024">
            </a>
            <div class="footer-message">
                <span class="eyebrow">TỐNG LIÊU KỲ TRUYỆN</span>
                <h2>Giang hồ có hẹn.<br>Bằng hữu có nhau.</h2>
            </div>
            <div class="footer-links">
                <a href="{{ route('news.index') }}">Tin tức <span data-icon="arrow"></span></a>
                @if ($depositEnabled)
                    <a href="{{ route('deposit.create') }}">Nạp thẻ <span data-icon="arrow"></span></a>
                @endif
                <a href="{{ route('privacy.policy') }}">Chính sách bảo mật <span data-icon="arrow"></span></a>
                <button type="button" data-action="support">Trung tâm hỗ trợ <span data-icon="arrow"></span></button>
            </div>
        </div>
        <div class="container footer-legal">
            <div class="footer-specs">
                <div><span>Tên sản phẩm:</span> <strong>{{ $siteName }}</strong></div>
                <div><span>Thiết bị tương thích:</span> Điện thoại thông minh, máy tính bảng và PC</div>
                <div><span>Cấu hình:</span> Android 5.1, RAM 4GB trở lên · iOS 9.0, iPhone 6 trở lên</div>
                <div><span>Dung lượng yêu cầu:</span> 2.5GB</div>
            </div>
            <div class="footer-license">
                <p>Giấy phép cung cấp dịch vụ trò chơi điện tử G1 trên mạng số: 117/GP-PTTH&amp;TTĐT do Bộ Thông tin và Truyền thông cấp ngày 17/06/2026</p>
                <p>Quyết định phát hành trò chơi số: 491/QĐ-PTTH&amp;TTĐT bởi LOHIGAME CO,.LTD ngày 10/08/2026</p>
                <p>Trụ sở chính: 139/9 Năm Châu, Phường Bảy Hiền, TP. Hồ Chí Minh, Việt Nam</p>
                <p class="footer-legal-links">
                    <a href="{{ route('privacy.policy') }}">Privacy Policy</a>
                    <span aria-hidden="true">|</span>
                    <a href="{{ route('privacy.choices') }}">User Privacy Choices</a>
                </p>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>LOHIGAME <i>•</i> {{ mb_strtoupper($siteName) }}</span>
            <span>{{ date('Y') }}</span>
        </div>
    </footer>

    <button id="back-to-top" class="icon-button back-top" aria-label="Về đầu trang"><span data-icon="up"></span></button>

    <script>window.JX2_SITE_CONFIG = @json($jx2Config);</script>
    <script src="{{ asset_v('jx2-assets/js/config.js') }}"></script>
    <script src="{{ asset_v('jx2-assets/js/laravel-app.js') }}"></script>
    @stack('scripts')
</body>
</html>
