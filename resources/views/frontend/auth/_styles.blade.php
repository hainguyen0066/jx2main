{{--
    CSS dùng chung cho các trang auth trên layouts/auth.blade.php.
    Phong cách id.funtap.vn: card trắng hẹp, tiêu đề trái, input GẠCH CHÂN (MUI),
    nút cam full-width chữ hoa, checkbox điều khoản, nút phụ nền tối.
    Màu nhấn: var(--auth-accent) khai báo ở layout. Prefix class: .fp-*
--}}
<style>
    .fp-wrap { width: 100%; max-width: 400px; }
    .fp-wrap--wide { max-width: 420px; }
    .fp-box {
        background: #fffdf8;
        border: 1px solid rgba(213, 177, 108, .38);
        border-radius: 8px;
        box-shadow: 0 12px 32px rgba(6, 30, 27, .12);
        padding: 26px 28px 24px;
        color: #1f2a24;
        text-align: left;
    }
    .fp-title {
        font-size: 20px; font-weight: 700; color: #0a2a26;
        margin: 2px 0 24px;
        text-align: center;
    }
    .fp-box h4 { font-size: 18px; font-weight: 700; color: #222; margin: 0 0 8px; }
    .fp-box p.fp-hint { font-size: 13px; line-height: 1.6; margin: 0 0 14px; color: #666; }

    {{-- Input kiểu MUI: chỉ gạch chân, placeholder làm nhãn --}}
    .fp-field { position: relative; margin: 0 0 18px; }
    .fp-field input, .fp-field select {
        width: 100%;
        padding: 10px 2px;
        font-size: 15px; color: #333;
        font-family: inherit;
        background: transparent;
        border: none; border-bottom: 1px solid #ccc; border-radius: 0;
        outline: none;
        transition: border-color .15s, box-shadow .15s;
    }
    .fp-field input::placeholder { color: #9e9e9e; }
    .fp-field input:focus, .fp-field select:focus {
        border-bottom: 2px solid var(--auth-accent);
        margin-bottom: -1px;
    }
    .fp-field input.has-eye { padding-right: 34px; }
    .fp-field select { color: #333; }
    .fp-field select.placeholder { color: #9e9e9e; }
    .fp-err { display: none; font-size: 12px; color: #d32f2f; margin-top: 4px; }
    .fp-err.show { display: block; }

    {{-- Nút hiện/ẩn mật khẩu (icon mắt) --}}
    .fp-eye {
        position: absolute; right: 2px; top: 50%; transform: translateY(-50%);
        width: 28px; height: 28px; border: none; background: transparent; cursor: pointer;
        display: flex; align-items: center; justify-content: center; padding: 0;
        color: #9e9e9e;
    }
    .fp-eye:hover { color: #555; }
    .fp-eye svg { width: 20px; height: 20px; }

    {{-- Input ngày sinh: mobile (iOS/Android) không vẽ icon lịch native → ẩn icon native ở mọi nơi, dùng nút .fp-cal --}}
    .fp-field input[type="date"] {
        -webkit-appearance: none; appearance: none;
        display: block; width: 100%; min-width: 0; max-width: 100%;
        height: 41px; line-height: 21px; text-align: left; overflow: hidden;
    }
    .fp-field input[type="date"]::-webkit-calendar-picker-indicator { display: none; -webkit-appearance: none; }
    .fp-field input[type="date"]::-webkit-date-and-time-value { text-align: left; margin: 0; min-height: 21px; }
    {{-- iOS không hiện dd/mm/yyyy khi trống → dùng nhãn giả .fp-date-ph; desktop ẩn chữ native khi trống & chưa focus --}}
    .fp-field input[type="date"].is-empty:not(:focus) { color: transparent; }
    .fp-date-ph {
        position: absolute; left: 2px; top: 10px; line-height: 21px;
        font-size: 15px; color: #9e9e9e; pointer-events: none;
    }
    .fp-field input[type="date"]:focus ~ .fp-date-ph,
    .fp-field input[type="date"]:not(.is-empty) ~ .fp-date-ph { display: none; }
    .fp-cal {
        position: absolute; right: 2px; top: 50%; transform: translateY(-50%);
        width: 28px; height: 28px; border: none; background: transparent; cursor: pointer;
        display: flex; align-items: center; justify-content: center; padding: 0;
        color: #9e9e9e;
    }
    .fp-cal:hover { color: #555; }
    .fp-cal svg { width: 20px; height: 20px; }

    .fp-row { display: flex; gap: 14px; }
    .fp-row > * { flex: 1; }

    .fp-radio-row { display: flex; align-items: center; gap: 22px; padding: 8px 0 10px; font-size: 14px; color: #666; }
    .fp-radio-row label.fp-radio { display: flex; align-items: center; gap: 6px; cursor: pointer; color: #333; }
    .fp-radio input { accent-color: var(--auth-accent); width: 16px; height: 16px; }

    {{-- Nhóm checkbox điều khoản (giống policy-group funtap) --}}
    .fp-policy { margin: 4px 0 14px; display: flex; flex-direction: column; gap: 10px; }
    .fp-policy-item { display: flex; align-items: flex-start; }
    .fp-policy-item input[type="checkbox"] {
        margin: 3px 8px 0 0; width: 16px; height: 16px; flex-shrink: 0;
        accent-color: var(--auth-accent); cursor: pointer;
    }
    .fp-policy-item label { line-height: 1.5; font-size: 13px; color: #666; cursor: pointer; font-weight: 600; }
    .fp-policy-item a { color: var(--auth-accent); font-weight: 600; text-decoration: none; }
    .fp-policy-item a:hover { text-decoration: underline; }

    {{-- Nút vàng cổ đồng bộ .button-gold trang chủ --}}
    .fp-btn {
        display: inline-flex; align-items: center; justify-content: center; width: 100%;
        height: 44px; padding: 0 16px; margin-top: 4px;
        background: linear-gradient(180deg, #e5c687 0%, #c89d4e 100%);
        border: 1px solid #b5893a; border-radius: 4px;
        color: #061e1b !important; font-weight: 700; font-size: 14px; letter-spacing: .06em; text-transform: uppercase;
        font-family: inherit;
        text-decoration: none; cursor: pointer;
        transition: background .15s, filter .15s;
    }
    .fp-btn:hover { background: linear-gradient(180deg, #efd59e 0%, #d5ad60 100%); }
    .fp-btn[disabled] { opacity: .6; cursor: not-allowed; pointer-events: none; }
    .fp-btn.locked { background: #dfd4b8; border-color: #cbbd99; color: #676d65 !important; cursor: not-allowed; pointer-events: none; }
    .fp-btn--dark {
        background: #0d3832; border-color: #0a2a26; color: #f4efe2 !important;
    }
    .fp-btn--dark:hover { background: #144b43; }
    .fp-btn--ghost { background: transparent; color: var(--auth-accent-dark) !important; border: 1.5px solid var(--auth-accent-dark); }
    .fp-btn--ghost:hover { background: #fff6f2; opacity: 1; }
    .fp-actions { display: flex; gap: 10px; }

    .fp-msg { display: none; margin: 10px 0 0; font-size: 13px; font-weight: 500; line-height: 1.5; }
    .fp-msg.err { display: block; color: #d32f2f; }
    .fp-msg.ok  { display: block; color: #2e7d32; }

    {{-- Hàng link dưới nút (Đăng ký mới | Quên mật khẩu?) --}}
    .fp-bot { display: flex; justify-content: space-between; align-items: center; margin-top: 18px; font-size: 14px; }
    .fp-bot a { color: #212121; text-decoration: none; }
    .fp-bot a:hover { color: var(--auth-accent); text-decoration: underline; }
    .fp-bot a.accent { color: #212121; font-weight: 400; }

    {{-- Khối "Bạn đã có tài khoản" --}}
    .fp-sep { border: none; margin: 22px 0 0; }
    .fp-have-title { font-size: 14px; font-weight: 500; color: #212121; margin: 0 0 12px; text-align: center; }

    .fp-resend { font-size: 13px; margin-top: 12px; color: #666; text-align: center; }
    .fp-resend a { color: var(--auth-accent); font-weight: 700; text-decoration: underline; cursor: pointer; }
    .fp-resend a.disabled { color: #aaa; text-decoration: none; pointer-events: none; }
    .fp-links { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; font-size: 13px; flex-wrap: wrap; gap: 6px; }
    .fp-links a { color: #555; text-decoration: none; }
    .fp-links a:hover { color: var(--auth-accent); text-decoration: underline; }
    .fp-success { font-size: 16px; color: #2e7d32; font-weight: 700; padding: 12px 0 6px; text-align: center; }
    .fp-terms { font-size: 12px; color: #888; margin-top: 12px; line-height: 1.6; }
    .fp-terms a { color: var(--auth-accent); text-decoration: none; font-weight: 600; }
    .fp-label-note { font-style: normal; font-weight: 400; color: #999; font-size: 12px; }

    {{-- Stepper 1-2-3 (trang quên mật khẩu) + ẩn icon cũ trong fp-field --}}
    .fp-field > img { display: none; }
    .fp-steps { display: flex; justify-content: center; gap: 8px; margin-bottom: 20px; }
    .fp-step {
        width: 30px; height: 30px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 13px; font-weight: 700;
        background: #f1ece8; color: #a58f83; border: 2px solid #e3d7cf;
    }
    .fp-step.active { background: linear-gradient(to bottom, var(--auth-accent), var(--auth-accent-dark)); color: #fff; border-color: var(--auth-accent-dark); }
    .fp-step.done { background: #2e7d32; color: #fff; border-color: #1b5e20; }
    .fp-line { width: 34px; height: 2px; background: #e3d7cf; align-self: center; }
    .fp-field input.fp-otp { letter-spacing: 10px; text-align: center; font-weight: 700; font-size: 20px; }
    .fp-actions .fp-btn { margin-top: 4px; }

    {{-- Ô OTP 6 số tách rời (trang /verify-phone) --}}
    .fp-otp-boxes { display: flex; justify-content: center; gap: 10px; margin: 18px 0 14px; }
    .fp-otp-box {
        width: 46px; height: 54px;
        text-align: center;
        font-size: 24px; font-weight: 700; color: #333;
        font-family: inherit;
        background: #fafafa; border: 1.5px solid #ddd; border-radius: 10px; outline: none;
        transition: border-color .15s, box-shadow .15s, transform .1s;
        caret-color: var(--auth-accent);
    }
    .fp-otp-box:focus { background: #fff; border-color: var(--auth-accent); box-shadow: 0 0 0 3px rgba(200, 75, 26, .15); transform: translateY(-2px); }
    .fp-otp-box.filled { border-color: var(--auth-accent); background: #fff; }
    .fp-otp-box.ok { border-color: #2e7d32; color: #2e7d32; }
    .vp-icon {
        width: 58px; height: 58px; margin: 0 auto 12px;
        border-radius: 50%; background: #fdf0e9;
        display: flex; align-items: center; justify-content: center;
    }
    .vp-phone { font-size: 17px; color: var(--auth-accent-dark); letter-spacing: 1px; }
    .fp-center { text-align: center; }

    @media (max-width: 640px) {
        .fp-wrap, .fp-wrap--wide { max-width: 100%; }
        .fp-box { padding: 18px 16px 16px; }
        .fp-sep { margin-left: -16px; margin-right: -16px; }
        .fp-row { flex-wrap: wrap; }
        .fp-row > .fp-field { flex: 1 1 100%; }
        .fp-otp-boxes { gap: 7px; }
        .fp-otp-box { width: 42px; height: 50px; font-size: 21px; border-radius: 8px; }
    }
</style>
