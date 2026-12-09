{{--
    Layout riêng cho các trang auth: /dang-nhap, /dang-ky, /verify-phone, /quen-mat-khau.
    Cấu trúc theo id.funtap.vn: header bar trắng có logo, card trắng ở giữa nền xám,
    footer nhỏ. Màu nhấn qua biến --auth-accent (mặc định đồng bộ khu /tai-khoan;
    muốn đúng cam funtap thì đổi thành #f04406).
    CSS form dùng chung: resources/views/frontend/auth/_styles.blade.php (class .fp-*).
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tài khoản') — {{ \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') }}</title>
    <link rel="shortcut icon" href="{{ asset('jx2-assets/images/logo.webp') }}">
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,500,700&display=swap&subset=vietnamese" rel="stylesheet">
    <style>
        :root {
            --auth-accent: #10493e;       /* ngọc bích chủ đạo */
            --auth-accent-dark: #0a2a26;  /* ngọc bích đậm */
            --auth-gold: #d5b16c;         /* vàng cổ */
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body.auth-body {
            margin: 0; padding: 0;
            background: #f4f1e8;
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #1f2a24;
        }
        /* Hero ngọc bích trên cùng đồng bộ trang chủ Tống Liêu Kỳ Truyện */
        .auth-header {
            background: radial-gradient(circle at 50% 25%, rgba(213, 177, 108, .14), transparent 60%),
                        linear-gradient(160deg, #061e1b 0%, #0a2a26 60%, #103b35 100%);
            border-bottom: 2px solid rgba(213, 177, 108, .35);
            height: 252px;
            padding: 32px 16px 0;
        }
        .auth-header__inner { max-width: 420px; margin: 0 auto; text-align: center; }
        .auth-header__inner img { height: 84px; width: auto; max-width: 65%; display: inline-block; object-fit: contain; }
        .auth-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 16px 40px;
            margin-top: -110px;
            min-height: calc(100vh - 180px);
        }
        .auth-footer { margin-top: 22px; font-size: 13px; color: #5b6760; text-align: center; }
        .auth-footer a { color: var(--auth-accent); font-weight: 500; text-decoration: none; }
        .auth-footer a:hover { color: var(--auth-accent-dark); text-decoration: underline; }
        @media (max-width: 640px) {
            .auth-header { height: 200px; padding-top: 24px; }
            .auth-header__inner img { height: 60px; }
            .auth-page { padding: 0 12px 28px; margin-top: -96px; }
        }
    </style>
    @stack('styles')
</head>
<body class="auth-body">
    <div class="auth-header">
        <div class="auth-header__inner">
            <a href="{{ url('/') }}"><img src="{{ asset('jx2-assets/images/logo.webp') }}" alt="{{ \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') }}"></a>
        </div>
    </div>

    <div class="auth-page">
        @yield('content')

        <div class="auth-footer">
            <a href="{{ url('/') }}">← Về trang chủ</a>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
