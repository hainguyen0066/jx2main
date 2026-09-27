{{--
    Trang đăng ký 1 TRANG (/dang-ky) — phong cách id.funtap.vn:
    input gạch chân đặt placeholder, ngày sinh dùng date-picker (max = đủ 18 tuổi),
    2 checkbox điều khoản KHOÁ nút Đăng ký cho tới khi form hợp lệ,
    dưới cùng "Bạn đã có tài khoản → Đăng nhập ngay".
    Submit AJAX tới register.page.submit → hợp lệ chuyển /verify-phone (OTP Zalo).
--}}
@extends('layouts.auth')

@section('title', 'Đăng Ký - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))

@push('styles')
    @include('frontend.auth._styles')
@endpush

@section('content')
    @php $maxBirthday = now()->subYears(18)->toDateString(); @endphp

    <div class="fp-wrap fp-wrap--wide">
        <div class="fp-box">
            <h2 class="fp-title">Đăng ký</h2>

            <form id="rg-form" novalidate>
                <div class="fp-field">
                    <input type="text" id="rg-fullname" placeholder="Họ và tên" maxlength="100" autocomplete="name" autofocus>
                </div>

                <div class="fp-field">
                    <input type="tel" id="rg-phone" placeholder="Số điện thoại" maxlength="10" inputmode="numeric" autocomplete="tel">
                    <div class="fp-err" id="rg-phone-err">Số điện thoại không hợp lệ (10 số, đầu số 03/05/07/08/09)</div>
                </div>

                <div class="fp-field">
                    <input type="date" id="rg-birthday" class="has-eye is-empty" max="{{ $maxBirthday }}" aria-label="Ngày sinh">
                    <button type="button" class="fp-cal" data-cal="rg-birthday" tabindex="-1" aria-label="Chọn ngày sinh">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M8 3v4M16 3v4M3 10h18"/></svg>
                    </button>
                    <span class="fp-date-ph" aria-hidden="true">Ngày sinh</span>
                    <div class="fp-err" id="rg-birthday-err">Bạn phải đủ 18 tuổi để đăng ký.</div>
                </div>

                <div class="fp-field">
                    <input type="text" id="rg-username" placeholder="Tên đăng nhập (8-16 ký tự, chữ và số)" maxlength="16" autocomplete="new-username" autocapitalize="none">
                    <div class="fp-err" id="rg-username-err">Tên đăng nhập 8-16 ký tự, chỉ gồm chữ và số</div>
                    <div class="fp-err" id="rg-username-taken">Tài khoản đã tồn tại.</div>
                </div>

                <div class="fp-field">
                    <input type="password" id="rg-password" class="has-eye" placeholder="Mật khẩu (6-32 ký tự)" maxlength="32" autocomplete="new-password">
                    <button type="button" class="fp-eye" data-eye="rg-password" tabindex="-1" aria-label="Hiện mật khẩu">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </button>
                </div>

                <div class="fp-field">
                    <input type="password" id="rg-password-confirm" class="has-eye" placeholder="Xác nhận mật khẩu" maxlength="32" autocomplete="new-password">
                    <button type="button" class="fp-eye" data-eye="rg-password-confirm" tabindex="-1" aria-label="Hiện mật khẩu">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </button>
                    <div class="fp-err" id="rg-confirm-err">Xác nhận mật khẩu không khớp</div>
                </div>

                <div class="fp-policy">
                    <div class="fp-policy-item">
                        <input type="checkbox" id="rg-policy-1">
                        <label for="rg-policy-1">
                            Tôi đồng ý với <a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener noreferrer">Điều khoản sử dụng</a>
                        </label>
                    </div>
                    <div class="fp-policy-item">
                        <input type="checkbox" id="rg-policy-2">
                        <label for="rg-policy-2">
                            Tôi đồng ý với <a href="{{ url('/user-privacy-choices') }}" target="_blank" rel="noopener noreferrer">Chính sách bảo vệ và xử lý dữ liệu cá nhân</a>
                        </label>
                    </div>
                </div>

                <button type="submit" class="fp-btn locked" id="rg-btn">Đăng ký</button>
                <p class="fp-msg" id="rg-msg"></p>
            </form>

            <hr class="fp-sep">
            <h3 class="fp-have-title">Bạn đã có tài khoản</h3>
            <a class="fp-btn fp-btn--dark" href="{{ route('login.page') }}">Đăng nhập ngay</a>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var cfg = { submit: '{{ route('register.page.submit') }}', check: '{{ route('check.username') }}', csrf: '{{ csrf_token() }}' };
    var $ = function (id) { return document.getElementById(id); };

    // Hiện/ẩn mật khẩu
    document.querySelectorAll('.fp-eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = $(btn.getAttribute('data-eye'));
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.style.color = input.type === 'text' ? 'var(--auth-accent)' : '';
        });
    });

    // Icon lịch: mobile không có icon native → bấm nút để mở date-picker (showPicker cần user gesture, fallback focus)
    document.querySelectorAll('.fp-cal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = $(btn.getAttribute('data-cal'));
            try { if (input.showPicker) { input.showPicker(); return; } } catch (e) {}
            input.focus(); input.click();
        });
    });
    // Ngày sinh: có giá trị → bỏ .is-empty để ẩn nhãn giả
    var bd = $('rg-birthday');
    function syncBirthday() { bd.classList.toggle('is-empty', !bd.value); }
    bd.addEventListener('input', syncBirthday); bd.addEventListener('change', syncBirthday); syncBirthday();

    function err(id, on) { $(id).className = 'fp-err' + (on ? ' show' : ''); }
    function show(text, ok) { var el = $('rg-msg'); el.textContent = text || ''; el.className = 'fp-msg' + (text ? (ok ? ' ok' : ' err') : ''); }
    function msgOf(json) {
        if (json && json.errors) { for (var k in json.errors) { if (json.errors[k] && json.errors[k].length) return json.errors[k][0]; } }
        return (json && json.message) || 'Có lỗi xảy ra, vui lòng thử lại.';
    }

    function isAdult(ymd) {
        if (!ymd) return false;
        var p = ymd.split('-'), bd = new Date(+p[0] + 18, +p[1] - 1, +p[2]);
        return new Date() >= bd;
    }
    function fields() {
        return {
            fullname: ($('rg-fullname').value || '').trim(),
            phone:    ($('rg-phone').value || '').trim(),
            birthday: $('rg-birthday').value || '',
            username: ($('rg-username').value || '').trim().toLowerCase(),
            password: $('rg-password').value || '',
            password_confirmation: $('rg-password-confirm').value || ''
        };
    }

    // Khoá nút Đăng ký (kiểu funtap): đủ thông tin + 2 checkbox + đủ 18 tuổi mới mở
    function canSubmit(f) {
        return f.fullname !== '' && f.phone !== '' && f.birthday !== ''
            && f.username !== '' && f.password !== '' && f.password_confirmation !== ''
            && isAdult(f.birthday) && !usernameTaken
            && $('rg-policy-1').checked && $('rg-policy-2').checked;
    }
    function refresh() {
        var f = fields();
        err('rg-phone-err',    f.phone !== ''    && !/^(09|03|05|07|08)[0-9]{8}$/.test(f.phone));
        err('rg-birthday-err', f.birthday !== '' && !isAdult(f.birthday));
        err('rg-username-err', f.username !== '' && !/^[a-zA-Z0-9]{8,16}$/.test(f.username));
        err('rg-username-taken', usernameTaken);
        err('rg-confirm-err',  f.password_confirmation !== '' && f.password !== f.password_confirmation);
        $('rg-btn').className = 'fp-btn' + (canSubmit(f) ? '' : ' locked');
    }
    // Check trùng tài khoản (web + ingame) NGAY khi rời ô username
    var usernameTaken = false, lastChecked = '';
    function checkUsername() {
        var u = ($('rg-username').value || '').trim().toLowerCase();
        if (!/^[a-zA-Z0-9]{8,16}$/.test(u) || u === lastChecked) return;
        lastChecked = u;
        fetch(cfg.check, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ username: u })
        }).then(function (r) { return r.json(); }).then(function (json) {
            if (($('rg-username').value || '').trim().toLowerCase() !== u) return; // user đã sửa tiếp
            usernameTaken = json.success === false;
            var el = $('rg-username-taken');
            el.textContent = usernameTaken ? (json.message || 'Tài khoản đã tồn tại.') : '';
            refresh();
        }).catch(function () { /* mạng lỗi: bỏ qua, server sẽ chặn lúc submit */ });
    }
    $('rg-username').addEventListener('blur', checkUsername);
    $('rg-username').addEventListener('input', function () { usernameTaken = false; lastChecked = ''; $('rg-username-taken').textContent = ''; });

    var form = $('rg-form');
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var f = fields();
        if (!canSubmit(f)) return;
        if (!/^[a-zA-Z0-9]{8,16}$/.test(f.username)) { show('Tên đăng nhập 8-16 ký tự, chỉ gồm chữ và số.'); return; }
        if (f.password.length < 6 || f.password.length > 32) { show('Mật khẩu từ 6-32 ký tự.'); return; }
        if (f.password !== f.password_confirmation) { show('Xác nhận mật khẩu không khớp.'); return; }
        if (!/^(09|03|05|07|08)[0-9]{8}$/.test(f.phone)) { show('Số điện thoại không đúng định dạng.'); return; }
        $('rg-username').value = f.username;

        var btn = $('rg-btn'); btn.disabled = true; btn.textContent = 'Đang xử lý...'; show('');
        fetch(cfg.submit, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(f)
        }).then(function (r) { return r.json(); }).then(function (json) {
            btn.disabled = false; btn.textContent = 'Đăng ký';
            if (!json.success) { show(msgOf(json)); return; }
            show('Thông tin hợp lệ, đang chuyển sang bước xác thực...', true);
            window.location.href = json.redirect || '{{ route('verify.phone') }}';
        }).catch(function () { btn.disabled = false; btn.textContent = 'Đăng ký'; show('Không kết nối được máy chủ, vui lòng thử lại.'); });
    });
})();
</script>
@endpush
