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
    <title>@yield('title', 'Tài khoản') — {{ \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ') }}</title>
    <link rel="shortcut icon" href="{{ asset('frontend/assets/images/avt.png') }}">
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,500,700&display=swap&subset=vietnamese" rel="stylesheet">
    <style>
        :root {
            --auth-accent: #f04406;       /* cam funtap (theo thiết kế) */
            --auth-accent-dark: #d13a04;  /* đậm hơn cho hover */
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body.auth-body {
            margin: 0; padding: 0;
            background: #f0f0f0;
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #333;
        }
        /* Hero cam trên cùng (theo thiết kế funtap): logo giữa, card đè lên hero */
        .auth-header {
            background: #943018;
            height: 252px;
            padding: 36px 16px 0;
        }
        .auth-header__inner { max-width: 420px; margin: 0 auto; text-align: center; }
        .auth-header__inner img { height: 76px; width: auto; max-width: 60%; display: inline-block; }
        .auth-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 16px 40px;
            margin-top: -110px; /* card nổi lên đè phần hero cam */
            min-height: calc(100vh - 180px);
        }
        .auth-footer { margin-top: 22px; font-size: 12px; color: #999; text-align: center; }
        .auth-footer a { color: var(--auth-accent); text-decoration: none; }
        .auth-footer a:hover { text-decoration: underline; }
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
            <a href="{{ url('/') }}"><img src="{{ asset('frontend/assets/images/logo.png') }}" alt="{{ \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ') }}"></a>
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
