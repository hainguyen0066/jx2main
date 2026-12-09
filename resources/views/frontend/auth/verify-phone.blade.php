{{--
    Trang xác thực số điện thoại (/verify-phone) sau khi đăng ký.
    Ô nhập OTP 6 số tách rời: tự nhảy ô, backspace lùi, hỗ trợ dán cả mã,
    đủ 6 số tự submit. Nhận $maskedPhone từ RegisterController@showVerify.
--}}
@extends('layouts.auth')

@section('title', 'Xác Thực Số Điện Thoại - ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@push('styles')
    @include('frontend.auth._styles')
@endpush

@section('content')
    <div class="fp-wrap">
        <div class="fp-box fp-center">
            <div class="vp-icon">
                <svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="#C84B1A" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
                </svg>
            </div>
            <h4>Xác thực số điện thoại</h4>
            <p class="fp-hint">
                Mã xác thực 6 số đã được gửi qua <strong>Zalo</strong> tới số<br>
                <strong class="vp-phone">{{ $maskedPhone }}</strong><br>
                Mã có hiệu lực trong 5 phút.
            </p>

            <div class="fp-otp-boxes" id="vp-boxes">
                @for ($i = 0; $i < 6; $i++)
                    <input type="text" class="fp-otp-box" maxlength="1" inputmode="numeric" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Số thứ {{ $i + 1 }}">
                @endfor
            </div>

            <button type="button" class="fp-btn" id="vp-btn">Xác nhận</button>
            <p class="fp-msg" id="vp-msg"></p>

            <p class="fp-resend">Không nhận được mã? <a id="vp-resend" class="disabled">Gửi lại (<span id="vp-countdown">60</span>s)</a></p>

            <div class="fp-links" style="justify-content:center;">
                <a href="{{ route('register.page') }}">← Sửa thông tin đăng ký</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var cfg = {
        verify: '{{ route('verify.phone.submit') }}',
        resend: '{{ route('verify.phone.resend') }}',
        csrf:   '{{ csrf_token() }}'
    };
    var $ = function (id) { return document.getElementById(id); };
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.fp-otp-box'));
    var countdownTimer = null, submitting = false;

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
    function show(text, ok) { var el = $('vp-msg'); el.textContent = text || ''; el.className = 'fp-msg' + (text ? (ok ? ' ok' : ' err') : ''); }
    function code() { return boxes.map(function (b) { return b.value; }).join(''); }
    function clearBoxes() { boxes.forEach(function (b) { b.value = ''; b.classList.remove('filled'); }); boxes[0].focus(); }

    // ===== 6 ô tách rời: gõ tự nhảy, backspace lùi, dán cả mã =====
    boxes.forEach(function (box, i) {
        box.addEventListener('input', function () {
            var v = box.value.replace(/[^0-9]/g, '');
            box.value = v.slice(-1);
            box.classList.toggle('filled', box.value !== '');
            if (box.value && i < 5) boxes[i + 1].focus();
            if (code().length === 6) submit();
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i - 1].focus(); boxes[i - 1].value = ''; boxes[i - 1].classList.remove('filled'); e.preventDefault(); }
            if (e.key === 'ArrowLeft' && i > 0) boxes[i - 1].focus();
            if (e.key === 'ArrowRight' && i < 5) boxes[i + 1].focus();
            if (e.key === 'Enter') submit();
        });
        box.addEventListener('paste', function (e) {
            e.preventDefault();
            var text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
            if (!text) return;
            boxes.forEach(function (b, j) { b.value = text[j] || ''; b.classList.toggle('filled', !!text[j]); });
            boxes[Math.min(text.length, 5)].focus();
            if (text.length === 6) submit();
        });
        box.addEventListener('focus', function () { box.select(); });
    });
    boxes[0].focus();

    function submit() {
        if (submitting) return;
        var otp = code();
        if (!/^[0-9]{6}$/.test(otp)) { show('Vui lòng nhập đủ 6 chữ số.'); return; }
        submitting = true;
        var btn = $('vp-btn'); btn.disabled = true; btn.textContent = 'Đang xác thực...'; show('');
        post(cfg.verify, { otp: otp }).then(function (json) {
            submitting = false; btn.disabled = false; btn.textContent = 'Xác nhận';
            if (!json.success) {
                show(msgOf(json));
                if (json.restart) { setTimeout(function () { window.location.href = json.restart; }, 1800); return; }
                clearBoxes();
                return;
            }
            show(json.message || 'Đăng ký thành công!', true);
            boxes.forEach(function (b) { b.classList.add('ok'); });
            window.location.href = json.redirect || '{{ route('account.index') }}';
        }).catch(function () { submitting = false; btn.disabled = false; btn.textContent = 'Xác nhận'; show('Không kết nối được máy chủ, vui lòng thử lại.'); });
    }
    $('vp-btn').addEventListener('click', submit);

    // ===== Gửi lại mã + đếm ngược =====
    function startCountdown(sec) {
        var a = $('vp-resend'), left = sec || 60;
        clearInterval(countdownTimer);
        a.className = 'disabled'; a.innerHTML = 'Gửi lại (<span id="vp-countdown">' + left + '</span>s)';
        countdownTimer = setInterval(function () {
            left--; var c = $('vp-countdown'); if (c) c.textContent = left;
            if (left <= 0) { clearInterval(countdownTimer); a.className = ''; a.textContent = 'Gửi lại mã'; }
        }, 1000);
    }
    startCountdown(60);
    $('vp-resend').addEventListener('click', function () {
        if (this.className === 'disabled') return;
        post(cfg.resend, {}).then(function (json) {
            show(msgOf(json), !!json.success);
            if (json.restart) { setTimeout(function () { window.location.href = json.restart; }, 1800); return; }
            startCountdown(json.wait || 60);
            if (json.success) clearBoxes();
        });
    });
})();
</script>
@endpush
