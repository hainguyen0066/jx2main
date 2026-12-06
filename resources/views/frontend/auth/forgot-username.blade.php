{{--
    Quên tài khoản (ID) bằng OTP Zalo — 2 bước trên 1 trang, xử lý AJAX bởi
    Frontend\ForgotUsernameController (routes: username.forgot.*).
      Bước 1: SĐT → gửi OTP qua Zalo tới SĐT đã đăng ký
      Bước 2: nhập OTP → hiển thị danh sách tài khoản 1 lần (refresh trang sẽ mất)
--}}
@extends('layouts.auth')

@section('title', 'Quên Tài Khoản - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))

@push('styles')
    @include('frontend.auth._styles')
    <style>
        .fu-notice {
            background: #fff8e1;
            border: 1px solid #ffe082;
            color: #795548;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 12.5px;
            line-height: 1.5;
            margin: 10px 0 14px;
            text-align: left;
        }
        .fu-list {
            list-style: none;
            padding: 0;
            margin: 0 0 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .fu-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            background: #fafafa;
            border: 1px solid #e5e5e5;
            border-radius: 6px;
        }
        .fu-item-left {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        .fu-idx {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #fdf0e9;
            color: var(--auth-accent-dark);
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .fu-name {
            font-size: 15px;
            font-weight: 700;
            color: #212121;
            word-break: break-all;
            user-select: all;
        }
        .fu-badge-locked {
            font-size: 11px;
            font-weight: 600;
            color: #c62828;
            background: #ffebee;
            padding: 2px 6px;
            border-radius: 4px;
            flex-shrink: 0;
        }
        .fu-copy {
            border: 1px solid #d7ccc8;
            background: #fff;
            color: #5d4037;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            flex-shrink: 0;
            transition: background .15s, border-color .15s;
        }
        .fu-copy:hover { background: #fff6f2; border-color: var(--auth-accent); color: var(--auth-accent-dark); }
        .fu-copy.copied { background: #e8f5e9; border-color: #66bb6a; color: #2e7d32; }
    </style>
@endpush

@section('content')
    <div class="fp-wrap">
        <div class="fp-box fp-center">
            <div class="fp-steps">
                <div class="fp-step active" data-step="1">1</div>
                <div class="fp-line"></div>
                <div class="fp-step" data-step="2">2</div>
            </div>

            {{-- BƯỚC 1: nhập SĐT --}}
            <div id="fu-step-1">
                <h4>Quên tài khoản</h4>
                <p class="fp-hint">Nhập số điện thoại đã đăng ký. Hệ thống sẽ gửi mã OTP qua Zalo để xác minh và hiển thị danh sách tài khoản của bạn.</p>
                <div class="fp-field">
                    <input type="tel" id="fu-phone" placeholder="Số điện thoại (10 số)" maxlength="15" inputmode="tel" autocomplete="tel">
                </div>
                <button type="button" class="fp-btn" id="fu-btn-send">Gửi mã OTP</button>
                <p class="fp-msg" id="fu-msg-1"></p>
            </div>

            {{-- BƯỚC 2: nhập OTP --}}
            <div id="fu-step-2" style="display:none;">
                <h4>Xác thực OTP</h4>
                <p class="fp-hint">Mã OTP 6 số đã được gửi qua Zalo tới số <strong id="fu-masked-phone"></strong>. Mã có hiệu lực 5 phút.</p>
                <div class="fp-field">
                    <input type="text" id="fu-otp" class="fp-otp" placeholder="••••••" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                </div>
                <div class="fp-actions">
                    <button type="button" class="fp-btn fp-btn--ghost" id="fu-btn-back-1">Quay lại</button>
                    <button type="button" class="fp-btn" id="fu-btn-verify">Xác nhận</button>
                </div>
                <p class="fp-msg" id="fu-msg-2"></p>
                <p class="fp-resend">Không nhận được mã? <a id="fu-resend" class="disabled">Gửi lại (<span id="fu-countdown">60</span>s)</a></p>
            </div>

            {{-- KẾT QUẢ HIỂN THỊ 1 LẦN --}}
            <div id="fu-done" style="display:none;">
                <div class="fp-success">Danh sách tài khoản của bạn</div>
                <p class="fp-hint" style="margin-bottom:8px;">Tìm thấy <strong id="fu-count">0</strong> tài khoản đăng ký với số <strong id="fu-done-phone"></strong>:</p>
                <div class="fu-notice">
                    <strong>Lưu ý:</strong> Danh sách này chỉ hiển thị <strong>1 lần duy nhất</strong> để bảo mật. Khi bạn tải lại trang, thông tin sẽ tự động ẩn.
                </div>
                <ul class="fu-list" id="fu-list"></ul>
                <a href="{{ route('login.page') }}" class="fp-btn">Đăng nhập ngay</a>
                <div class="fp-bot" style="justify-content:center; margin-top:14px;">
                    <a href="{{ route('password.forgot') }}">Quên mật khẩu?</a>
                </div>
            </div>

            <div class="fp-links" style="margin-top:18px;">
                <a href="{{ route('login.page') }}">← Đăng nhập</a>
                <a href="{{ route('password.forgot') }}">Quên mật khẩu?</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var cfg = {
        sendUrl:   '{{ route('username.forgot.send') }}',
        verifyUrl: '{{ route('username.forgot.verify') }}',
        csrf:      '{{ csrf_token() }}'
    };
    var $ = function (id) { return document.getElementById(id); };
    var phone = '', countdownTimer = null;

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        }).then(function (r) { return r.json(); });
    }
    function msgOf(json) {
        if (json && json.errors) {
            for (var k in json.errors) {
                if (json.errors[k] && json.errors[k].length) return json.errors[k][0];
            }
        }
        return (json && json.message) || 'Có lỗi xảy ra, vui lòng thử lại.';
    }
    function show(id, text, ok) {
        var el = $(id);
        el.textContent = text || '';
        el.className = 'fp-msg' + (text ? (ok ? ' ok' : ' err') : '');
    }
    function busy(btn, on, label) {
        btn.disabled = on;
        if (label) btn.textContent = on ? 'Đang xử lý...' : label;
    }
    function goStep(n) {
        [1, 2].forEach(function (i) { $('fu-step-' + i).style.display = i === n ? '' : 'none'; });
        $('fu-done').style.display = 'none';
        document.querySelectorAll('.fp-step').forEach(function (el) {
            var s = +el.getAttribute('data-step');
            el.className = 'fp-step' + (s < n ? ' done' : s === n ? ' active' : '');
        });
    }
    function startCountdown(sec) {
        var a = $('fu-resend'), left = sec || 60;
        clearInterval(countdownTimer);
        a.className = 'disabled';
        a.innerHTML = 'Gửi lại (<span id="fu-countdown">' + left + '</span>s)';
        countdownTimer = setInterval(function () {
            left--;
            var c2 = $('fu-countdown');
            if (c2) c2.textContent = left;
            if (left <= 0) {
                clearInterval(countdownTimer);
                a.className = '';
                a.textContent = 'Gửi lại mã';
            }
        }, 1000);
    }

    function copyText(text, btn) {
        var done = function () {
            btn.textContent = 'Đã chép';
            btn.classList.add('copied');
            setTimeout(function () {
                btn.textContent = 'Sao chép';
                btn.classList.remove('copied');
            }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(function () {});
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        }
    }

    function renderAccounts(maskedPhone, accounts) {
        clearInterval(countdownTimer);
        $('fu-step-1').style.display = 'none';
        $('fu-step-2').style.display = 'none';
        document.querySelectorAll('.fp-step').forEach(function (el) { el.className = 'fp-step done'; });

        $('fu-done-phone').textContent = maskedPhone || '';
        $('fu-count').textContent = String((accounts || []).length);

        var list = $('fu-list');
        list.innerHTML = '';
        (accounts || []).forEach(function (acc, idx) {
            var li = document.createElement('li');
            li.className = 'fu-item';

            var left = document.createElement('div');
            left.className = 'fu-item-left';

            var num = document.createElement('span');
            num.className = 'fu-idx';
            num.textContent = String(idx + 1);
            left.appendChild(num);

            var name = document.createElement('span');
            name.className = 'fu-name';
            name.textContent = acc.username || '';
            left.appendChild(name);

            if (acc.locked) {
                var badge = document.createElement('span');
                badge.className = 'fu-badge-locked';
                badge.textContent = 'Đã khóa';
                left.appendChild(badge);
            }

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fu-copy';
            btn.textContent = 'Sao chép';
            btn.addEventListener('click', function () { copyText(acc.username || '', btn); });

            li.appendChild(left);
            li.appendChild(btn);
            list.appendChild(li);
        });

        $('fu-done').style.display = '';
    }

    function sendOtp(isResend) {
        phone = ($('fu-phone').value || '').replace(/[\s.\-()]+/g, '');
        $('fu-phone').value = phone;
        if (!phone) { show('fu-msg-1', 'Vui lòng nhập số điện thoại.'); return; }
        var btn = $('fu-btn-send');
        busy(btn, true, 'Gửi mã OTP');
        show(isResend ? 'fu-msg-2' : 'fu-msg-1', '');
        post(cfg.sendUrl, { phone: phone }).then(function (json) {
            busy(btn, false, 'Gửi mã OTP');
            if (!json.success) {
                show(isResend ? 'fu-msg-2' : 'fu-msg-1', msgOf(json));
                if (json.wait) startCountdown(json.wait);
                return;
            }
            if (json.otp_skipped && json.accounts) {
                renderAccounts(json.phone, json.accounts);
                return;
            }
            $('fu-masked-phone').textContent = json.phone || '';
            goStep(2);
            $('fu-otp').value = '';
            $('fu-otp').focus();
            show('fu-msg-2', json.message, true);
            startCountdown(json.resend || 60);
        }).catch(function () {
            busy(btn, false, 'Gửi mã OTP');
            show(isResend ? 'fu-msg-2' : 'fu-msg-1', 'Không kết nối được máy chủ, vui lòng thử lại.');
        });
    }

    $('fu-btn-send').addEventListener('click', function () { sendOtp(false); });
    $('fu-phone').addEventListener('keydown', function (e) { if (e.key === 'Enter') sendOtp(false); });
    $('fu-resend').addEventListener('click', function () { if (this.className !== 'disabled') sendOtp(true); });
    $('fu-btn-back-1').addEventListener('click', function () { clearInterval(countdownTimer); goStep(1); show('fu-msg-1', ''); });

    function verify() {
        var otp = ($('fu-otp').value || '').trim();
        if (!/^[0-9]{6}$/.test(otp)) { show('fu-msg-2', 'Mã OTP gồm 6 chữ số.'); return; }
        var btn = $('fu-btn-verify');
        busy(btn, true, 'Xác nhận');
        show('fu-msg-2', '');
        post(cfg.verifyUrl, { phone: phone, otp: otp }).then(function (json) {
            busy(btn, false, 'Xác nhận');
            if (!json.success) { show('fu-msg-2', msgOf(json)); return; }
            renderAccounts(json.phone, json.accounts);
        }).catch(function () {
            busy(btn, false, 'Xác nhận');
            show('fu-msg-2', 'Không kết nối được máy chủ, vui lòng thử lại.');
        });
    }
    $('fu-btn-verify').addEventListener('click', verify);
    $('fu-otp').addEventListener('keydown', function (e) { if (e.key === 'Enter') verify(); });
})();
</script>
@endpush

