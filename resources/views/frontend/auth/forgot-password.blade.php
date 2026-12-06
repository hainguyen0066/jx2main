{{--
    Quên mật khẩu bằng OTP Zalo — 3 bước trên 1 trang, xử lý AJAX bởi
    Frontend\ForgotPasswordController (routes: password.forgot.*).
      Bước 1: username → gửi OTP tới SĐT đã đăng ký
      Bước 2: nhập OTP
      Bước 3: mật khẩu mới (đổi trong game trước, web sau)
--}}
@extends('layouts.auth')

@section('title', 'Quên Mật Khẩu - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))

@push('styles')
    @include('frontend.auth._styles')
@endpush

@section('content')
    @php $fe = fn (string $path) => asset('frontend/assets/' . $path); @endphp

    <div class="fp-wrap">
            <div class="fp-box fp-center">
                <div class="fp-steps">
                    <div class="fp-step active" data-step="1">1</div>
                    <div class="fp-line"></div>
                    <div class="fp-step" data-step="2">2</div>
                    <div class="fp-line"></div>
                    <div class="fp-step" data-step="3">3</div>
                </div>

                {{-- BƯỚC 1: username --}}
                <div id="fp-step-1">
                    <h4>Tài khoản</h4>
                    <p class="fp-hint">Nhập tên đăng nhập. Mã OTP sẽ được gửi qua Zalo tới số điện thoại đã đăng ký của tài khoản.</p>
                    <div class="fp-field">
                        <img src="{{ $fe('images/icon-user.png') }}" alt="">
                        <input type="text" id="fp-username" placeholder="Tên đăng nhập" maxlength="50" autocomplete="username" autocapitalize="none">
                    </div>
                    <button type="button" class="fp-btn" id="fp-btn-send">Lấy lại mật khẩu</button>
                    <p class="fp-msg" id="fp-msg-1"></p>
                </div>

                {{-- BƯỚC 2: OTP --}}
                <div id="fp-step-2" style="display:none;">
                    <h4>Xác thực OTP</h4>
                    <p class="fp-hint">Mã OTP 6 số đã được gửi qua Zalo tới số <strong id="fp-phone"></strong>. Mã có hiệu lực 5 phút.</p>
                    <div class="fp-field">
                        <input type="text" id="fp-otp" class="fp-otp" placeholder="••••••" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                    </div>
                    <div class="fp-actions">
                        <button type="button" class="fp-btn fp-btn--ghost" id="fp-btn-back-1">Quay lại</button>
                        <button type="button" class="fp-btn" id="fp-btn-verify">Xác nhận</button>
                    </div>
                    <p class="fp-msg" id="fp-msg-2"></p>
                    <p class="fp-resend">Không nhận được mã? <a id="fp-resend" class="disabled">Gửi lại (<span id="fp-countdown">60</span>s)</a></p>
                </div>

                {{-- BƯỚC 3: mật khẩu mới --}}
                <div id="fp-step-3" style="display:none;">
                    <h4>Mật khẩu mới</h4>
                    <p class="fp-hint">Đặt mật khẩu mới cho tài khoản <strong id="fp-username-3"></strong>. Mật khẩu này dùng để đăng nhập cả web và trong game.</p>
                    <div class="fp-field">
                        <img src="{{ $fe('images/icon-pw.png') }}" alt="">
                        <input type="password" id="fp-password" placeholder="Mật khẩu mới (6-32 ký tự)" maxlength="32" autocomplete="new-password">
                    </div>
                    <div class="fp-field">
                        <img src="{{ $fe('images/icon-pw.png') }}" alt="">
                        <input type="password" id="fp-password-confirm" placeholder="Nhập lại mật khẩu mới" maxlength="32" autocomplete="new-password">
                    </div>
                    <button type="button" class="fp-btn" id="fp-btn-reset">Đổi mật khẩu</button>
                    <p class="fp-msg" id="fp-msg-3"></p>
                </div>

                {{-- THÀNH CÔNG --}}
                <div id="fp-done" style="display:none;">
                    <div class="fp-success">🎉 Đặt lại mật khẩu thành công!</div>
                    <p class="fp-hint" id="fp-done-msg"></p>
                    <p class="fp-hint">Đang chuyển hướng...</p>
                </div>

                <div class="fp-links" style="margin-top:18px;">
                    <a href="{{ url('/') }}">← Về trang chủ</a>
                    <a href="{{ route('username.forgot') }}">Quên tài khoản?</a>
                </div>
            </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var cfg = {
        sendUrl:   '{{ route('password.forgot.send') }}',
        verifyUrl: '{{ route('password.forgot.verify') }}',
        resetUrl:  '{{ route('password.forgot.reset') }}',
        csrf:      '{{ csrf_token() }}'
    };
    var $ = function (id) { return document.getElementById(id); };
    var username = '', countdownTimer = null;

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data)
        }).then(function (r) { return r.json(); });
    }
    function msgOf(json) {
        if (json && json.errors) { for (var k in json.errors) { if (json.errors[k] && json.errors[k].length) return json.errors[k][0]; } }
        return (json && json.message) || 'Có lỗi xảy ra, vui lòng thử lại.';
    }
    function show(id, text, ok) { var el = $(id); el.textContent = text || ''; el.className = 'fp-msg' + (text ? (ok ? ' ok' : ' err') : ''); }
    function busy(btn, on, label) { btn.disabled = on; if (label) btn.textContent = on ? 'Đang xử lý...' : label; }
    function goStep(n) {
        [1, 2, 3].forEach(function (i) { $('fp-step-' + i).style.display = i === n ? '' : 'none'; });
        $('fp-done').style.display = 'none';
        document.querySelectorAll('.fp-step').forEach(function (el) {
            var s = +el.getAttribute('data-step');
            el.className = 'fp-step' + (s < n ? ' done' : s === n ? ' active' : '');
        });
    }
    function startCountdown(sec) {
        var a = $('fp-resend'), c = $('fp-countdown'), left = sec || 60;
        clearInterval(countdownTimer);
        a.className = 'disabled'; a.innerHTML = 'Gửi lại (<span id="fp-countdown">' + left + '</span>s)';
        countdownTimer = setInterval(function () {
            left--; var c2 = $('fp-countdown'); if (c2) c2.textContent = left;
            if (left <= 0) { clearInterval(countdownTimer); a.className = ''; a.textContent = 'Gửi lại mã'; }
        }, 1000);
    }

    function sendOtp(isResend) {
        username = ($('fp-username').value || '').trim().toLowerCase();
        $('fp-username').value = username;
        if (!username) { show('fp-msg-1', 'Vui lòng nhập tên đăng nhập.'); return; }
        var btn = $('fp-btn-send'); busy(btn, true, 'Lấy lại mật khẩu'); show(isResend ? 'fp-msg-2' : 'fp-msg-1', '');
        post(cfg.sendUrl, { username: username }).then(function (json) {
            busy(btn, false, 'Lấy lại mật khẩu');
            if (!json.success) { show(isResend ? 'fp-msg-2' : 'fp-msg-1', msgOf(json)); if (json.wait) startCountdown(json.wait); return; }
            $('fp-username-3').textContent = username;
            if (json.otp_skipped) { goStep(3); show('fp-msg-3', json.message, true); return; }
            $('fp-phone').textContent = json.phone || '';
            goStep(2); $('fp-otp').value = ''; $('fp-otp').focus();
            show('fp-msg-2', json.message, true);
            startCountdown(json.resend || 60);
        }).catch(function () { busy(btn, false, 'Lấy lại mật khẩu'); show('fp-msg-1', 'Không kết nối được máy chủ, vui lòng thử lại.'); });
    }

    $('fp-btn-send').addEventListener('click', function () { sendOtp(false); });
    $('fp-username').addEventListener('keydown', function (e) { if (e.key === 'Enter') sendOtp(false); });
    $('fp-resend').addEventListener('click', function () { if (this.className !== 'disabled') sendOtp(true); });
    $('fp-btn-back-1').addEventListener('click', function () { clearInterval(countdownTimer); goStep(1); show('fp-msg-1', ''); });

    function verify() {
        var otp = ($('fp-otp').value || '').trim();
        if (!/^[0-9]{6}$/.test(otp)) { show('fp-msg-2', 'Mã OTP gồm 6 chữ số.'); return; }
        var btn = $('fp-btn-verify'); busy(btn, true, 'Xác nhận'); show('fp-msg-2', '');
        post(cfg.verifyUrl, { username: username, otp: otp }).then(function (json) {
            busy(btn, false, 'Xác nhận');
            if (!json.success) { show('fp-msg-2', msgOf(json)); return; }
            clearInterval(countdownTimer);
            goStep(3); $('fp-password').focus(); show('fp-msg-3', '');
        }).catch(function () { busy(btn, false, 'Xác nhận'); show('fp-msg-2', 'Không kết nối được máy chủ, vui lòng thử lại.'); });
    }
    $('fp-btn-verify').addEventListener('click', verify);
    $('fp-otp').addEventListener('keydown', function (e) { if (e.key === 'Enter') verify(); });

    function reset() {
        var p = $('fp-password').value || '', c = $('fp-password-confirm').value || '';
        if (p.length < 6 || p.length > 32) { show('fp-msg-3', 'Mật khẩu từ 6-32 ký tự.'); return; }
        if (p !== c) { show('fp-msg-3', 'Xác nhận mật khẩu không khớp.'); return; }
        var btn = $('fp-btn-reset'); busy(btn, true, 'Đổi mật khẩu'); show('fp-msg-3', '');
        post(cfg.resetUrl, { password: p, password_confirmation: c }).then(function (json) {
            busy(btn, false, 'Đổi mật khẩu');
            if (!json.success) { show('fp-msg-3', msgOf(json)); if (json.restart) setTimeout(function () { goStep(1); }, 1500); return; }
            [1, 2, 3].forEach(function (i) { $('fp-step-' + i).style.display = 'none'; });
            document.querySelectorAll('.fp-step').forEach(function (el) { el.className = 'fp-step done'; });
            $('fp-done-msg').textContent = json.message || '';
            $('fp-done').style.display = '';
            setTimeout(function () { window.location.href = json.redirect || '/'; }, 1800);
        }).catch(function () { busy(btn, false, 'Đổi mật khẩu'); show('fp-msg-3', 'Không kết nối được máy chủ, vui lòng thử lại.'); });
    }
    $('fp-btn-reset').addEventListener('click', reset);
    $('fp-password-confirm').addEventListener('keydown', function (e) { if (e.key === 'Enter') reset(); });
})();
</script>
@endpush
