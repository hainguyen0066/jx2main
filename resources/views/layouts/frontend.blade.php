{{--
    Layout chung cho toàn bộ trang frontend (giao diện game Tống Liêu Kỳ Truyện).

    Cách dùng trong trang con:
        @extends('layouts.frontend')
        @section('title', 'Tiêu đề trang')
        @section('body-class', 'bg-detail')   <- trang trong; trang chủ bỏ trống
        @section('content') ... @endsection

    Phần dùng lại nhiều lần tách thành partial trong resources/views/frontend/partials:
        _header.blade.php  - menu phải + menu top PC + menu mobile
        _footer.blade.php  - footer (thông tin sản phẩm, social, pháp lý)
--}}
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', \App\Models\Setting::get('site_description', ''))">
    @hasSection('meta_image')
        <meta property="og:image" content="@yield('meta_image')">
    @endif
    <meta property="og:title" content="@yield('title', \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))">
    <link rel="shortcut icon" id="favicon" href="{{ asset('frontend/assets/images/avt.png') }}">
    <title>@yield('title', \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))</title>

    <!-- Framework core CSS -->
    <link href="{{ asset_v('frontend/assets/css/animate.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/slick.css') }}" rel="stylesheet">

    <!-- Custom CSS -->
    <link href="{{ asset_v('frontend/assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/bottom-nav.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/responsive.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body class="@yield('body-class') home-page">
    <div id="mask"></div>

    @include('frontend.partials._header')

    <div class="wrapper">
        <div class="background">
            <div class="container">

                @yield('content')

                @include('frontend.partials._footer')
            </div>
        </div>
    </div>

    {{-- Popup đăng nhập/đăng ký cũ đã bỏ — dùng trang riêng /dang-nhap, /dang-ky --}}

    {{-- Menu đáy màn hình (chỉ mobile ≤1000px): Tài khoản | Nạp thẻ | Hỗ trợ --}}
    @include('frontend.partials._bottom_nav')

    {{-- Popup "Đang cập nhật" — cho các nút chưa cấu hình link (mở bằng .btn-updating) --}}
    @include('frontend.partials._popup_updating')

    {{-- Đổi KNB: trang riêng /tai-khoan/doi-knb (route account.knb.page), không dùng popup --}}

    {{-- Popup nhắc user cũ (chưa xác nhận có tài khoản game) đổi mật khẩu để đồng bộ --}}
    @auth
        @include('frontend.partials._popup_game_update')
    @endauth

    <!-- ============================ -->
    <!-- script -->
    <script type="text/javascript" src="{{ asset_v('frontend/assets/js/wow.min.js') }}"></script>
    <script src="{{ asset_v('frontend/assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset_v('frontend/assets/js/slick.min.js') }}"></script>
    <script src="{{ asset_v('frontend/assets/js/main.js') }}"></script>
    @stack('scripts')
</body>

</html>
