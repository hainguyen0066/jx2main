{{--
    Trang đăng nhập (/dang-nhap) — phong cách id.funtap.vn:
    card trắng, tiêu đề trái, input gạch chân, nút cam full-width,
    link điều khoản, hàng dưới "Đăng ký mới | Quên mật khẩu?".
    Submit AJAX tới route login.popup → thành công redirect /tai-khoan.
--}}
@extends('layouts.auth')

@section('title', 'Đăng Nhập - ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@push('styles')
    @include('frontend.auth._styles')
@endpush

@section('content')
    <div class="fp-wrap">
        <div class="fp-box">
            <h2 class="fp-title">Đăng nhập</h2>

            <form id="lg-form" novalidate>
                <div class="fp-field">
                    <input type="text" id="lg-username" placeholder="Email/Số điện thoại/Tên đăng nhập" autocomplete="username" autocapitalize="none" autofocus>
                </div>
                <div class="fp-field">
                    <input type="password" id="lg-password" class="has-eye" placeholder="Mật khẩu" autocomplete="current-password">
                    <button type="button" class="fp-eye" data-eye="lg-password" tabindex="-1" aria-label="Hiện mật khẩu">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </button>
                </div>

                <div class="fp-policy">
                    <div class="fp-policy-item">
                        <label><a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener noreferrer">Điều khoản sử dụng</a></label>
                    </div>
                    <div class="fp-policy-item">
                        <label><a href="{{ url('/user-privacy-choices') }}" target="_blank" rel="noopener noreferrer">Chính sách bảo vệ và xử lý dữ liệu cá nhân</a></label>
                    </div>
                </div>

                <button type="submit" class="fp-btn" id="lg-btn">Đăng nhập</button>
                <p class="fp-msg" id="lg-msg"></p>
            </form>

            <div class="fp-bot">
                <a href="{{ route('register.page') }}" class="accent">Đăng ký mới</a>
                <a href="{{ route('username.forgot') }}">Quên tài khoản?</a>
                <a href="{{ route('password.forgot') }}">Quên mật khẩu?</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };

    // Hiện/ẩn mật khẩu
    document.querySelectorAll('.fp-eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = $(btn.getAttribute('data-eye'));
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.style.color = input.type === 'text' ? 'var(--auth-accent)' : '';
        });
    });

    function show(text, ok) { var el = $('lg-msg'); el.textContent = text || ''; el.className = 'fp-msg' + (text ? (ok ? ' ok' : ' err') : ''); }
    function msgOf(json) {
        if (json && json.errors) { for (var k in json.errors) { if (json.errors[k] && json.errors[k].length) return json.errors[k][0]; } }
        return (json && json.message) || 'Có lỗi xảy ra, vui lòng thử lại.';
    }

    $('lg-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var u = ($('lg-username').value || '').trim(), p = $('lg-password').value || '';
        if (!u || !p) { show('Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.'); return; }
        var btn = $('lg-btn'); btn.disabled = true; btn.textContent = 'Đang xử lý...'; show('');
        fetch('{{ route('login.popup') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ username: u, password: p })
        }).then(function (r) { return r.json(); }).then(function (json) {
            btn.disabled = false; btn.textContent = 'Đăng nhập';
            if (!json.success) { show(msgOf(json)); return; }
            show(json.message || 'Đăng nhập thành công.', true);
            window.location.href = json.redirect || '{{ route('account.index') }}';
        }).catch(function () { btn.disabled = false; btn.textContent = 'Đăng nhập'; show('Không kết nối được máy chủ, vui lòng thử lại.'); });
    });
})();
</script>
@endpush
