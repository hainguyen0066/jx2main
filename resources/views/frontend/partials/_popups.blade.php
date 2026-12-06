{{--
    Popup Đăng Nhập / Đăng Ký — giao diện 3 bước (stepper).
    Mở popup bằng class .btn-register / .btn-login (handler có sẵn trong main.js).
    Luồng đăng ký: Bước 1 (tài khoản) → Bước 2 (thông tin cá nhân + OTP) → Bước 3 (xác nhận).
    Server chặn đăng ký nếu phone chưa verified.
    JS xử lý AJAX: public/frontend/assets/js/register-popup.js
--}}
@php $fe = fn (string $path) => asset('frontend/assets/' . $path); @endphp

{{-- ============ POPUP ĐĂNG KÝ (3 bước) ============ --}}
<div class="pop-register custom-popup">
    <div class="pop-close cpointer">
        <div class="img_hv">
            <img src="{{ $fe('images/close.png') }}">
            <img src="{{ $fe('images/close-active.png') }}">
        </div>
    </div>
    <ul class="register-menu">
        <li class="cta-dangnhap btn-login"><a href="javascript:void(0);">Đăng Nhập</a></li>
        <li class="cta-dangky btn-register"><a href="javascript:void(0);">Đăng Ký</a></li>
    </ul>

    {{-- Thông báo lỗi/thành công dùng chung cho tất cả các bước --}}
    <p id="register-message" style="display:none; margin:.4vw 1.5vw 0; font-size:.85vw; font-weight:600;"></p>

    {{-- ===== BƯỚC 1: Tài khoản ===== --}}
    <div id="reg-step-1">
        <div class="stepper-container">
            <div class="stepper">
                <div class="stepper-line"></div>
                <div class="step active step1">
                    <div class="step-circle"><span class="step-number">1</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step step2">
                    <div class="step-circle"><span class="step-number">2</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step step3">
                    <div class="step-circle"><span class="step-number">3</span></div>
                    <div class="step-label"></div>
                </div>
            </div>
        </div>
        <div class="register-box">
            <h5>Tài khoản</h5>
            <div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-user.png') }}" alt="" class="popup-icon">
                    <input type="text" id="reg-username" placeholder="Tên đăng nhập (8-16 ký tự)" maxlength="16" autocomplete="new-username">
                </div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-pw.png') }}" alt="" class="popup-icon">
                    <input type="password" id="reg-password" placeholder="Mật khẩu (tối thiểu 6 ký tự)" autocomplete="new-password">
                </div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-pw.png') }}" alt="" class="popup-icon">
                    <input type="password" id="reg-password-confirm" placeholder="Nhập lại mật khẩu" autocomplete="new-password">
                </div>
				<a href="javascript:void(0);" id="btn-step1-next" class="cusor bright-12">
					<div class="submit">
						TIẾP THEO
					</div>
				</a>
            </div>
        </div>
    </div>

    {{-- ===== BƯỚC 2: Thông tin cá nhân ===== --}}
    <div id="reg-step-2" style="display:none;">
        <div class="stepper-container">
            <div class="stepper">
                <div class="stepper-line"></div>
                <div class="step completed step1">
                    <div class="step-circle"><span class="step-number">1</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step active step2">
                    <div class="step-circle"><span class="step-number">2</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step step3">
                    <div class="step-circle"><span class="step-number">3</span></div>
                    <div class="step-label"></div>
                </div>
            </div>
        </div>
        <div class="register-box">
            <div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-user.png') }}" alt="" class="popup-icon">
                    <input type="text" id="reg-fullname" placeholder="Họ tên người chơi" maxlength="100" autocomplete="off">
                </div>
                <div class="regis-gender-form-row">
                    <label class="regis-gender-form-label">Giới tính:</label>
                    <div class="regis-gender-radio-group">
                        <label class="radio-item">
                            <span class="regis-gender-radio-text">Nam</span>
                            <input type="radio" name="reg-gender-radio" value="1">
                            <span class="regis-gender-radio-circle"></span>
                        </label>
                        <label class="radio-item">
                            <span class="regis-gender-radio-text">Nữ</span>
                            <input type="radio" name="reg-gender-radio" value="2">
                            <span class="regis-gender-radio-circle"></span>
                        </label>
                    </div>
                </div>
                <div class="regis-birthday-form-row">
                    @php
                        $maxYear = (int) date('Y') - 18;
                        $minYear = (int) date('Y') - 100;
                    @endphp
                    <div class="regis-birthday-select-group">
                        <div class="regis-birthday-select-wrapper">
                            <select class="regis-birthday-select" id="reg-birthday-day" name="day">
                                <option value="" disabled selected>Ngày</option>
                                @for ($d = 1; $d <= 31; $d++)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="regis-birthday-select-wrapper">
                            <select class="regis-birthday-select" id="reg-birthday-month" name="month">
                                <option value="" disabled selected>Tháng</option>
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}">Tháng {{ $m }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="regis-birthday-select-wrapper">
                            <select class="regis-birthday-select" id="reg-birthday-year" name="year">
                                <option value="" disabled selected>Năm</option>
                                @for ($y = $maxYear; $y >= $minYear; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="regis-birthday-warning"><span>Cảnh báo:</span> Game dành cho người 18 tuổi trở lên. Bạn cần đủ 18 tuổi để đăng ký</div>
                </div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-phone.png') }}" alt="" class="popup-icon">
                    <input type="text" id="reg-phone" placeholder="Số điện thoại" maxlength="10" autocomplete="off">
                </div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-mail.png') }}" alt="" class="popup-icon icon-mail">
                    <input type="email" id="reg-email" placeholder="Email" maxlength="255" autocomplete="off">
                </div>
                <div class="register--layout">
                    <img src="{{ $fe('images/icon-map.png') }}" alt="" class="popup-icon">
                    <input type="text" id="reg-address" placeholder="Địa chỉ liên lạc (nếu có)" maxlength="255" autocomplete="off">
                </div>
                <div class="layout-flex">
                    <div class="back">
                        <a href="javascript:void(0);" id="btn-step2-back" class="cusor bright-12">Quay Lại</a>
                    </div>
					<a href="javascript:void(0);" id="btn-step2-next" class="cusor bright-12">
                    <div class="submit">
                        TIẾP THEO
                    </div>
					</a>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== BƯỚC 3: Xác thực OTP & Đăng ký ===== --}}
    <div id="reg-step-3" style="display:none;">
        <div class="stepper-container">
            <div class="stepper">
                <div class="stepper-line"></div>
                <div class="step completed step1">
                    <div class="step-circle"><span class="step-number">1</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step completed step2">
                    <div class="step-circle"><span class="step-number">2</span></div>
                    <div class="step-label"></div>
                </div>
                <div class="step active step3">
                    <div class="step-circle"><span class="step-number">3</span></div>
                    <div class="step-label"></div>
                </div>
            </div>
        </div>
        <div class="register-box">
            <div>
                {{-- Thông báo OTP đã gửi (JS fill vào khi vào bước 3) --}}
                <div id="otp-info-msg" class="otp-info-msg" style="display:none;"></div>

                {{-- OTP input + nút Gửi lại mã --}}
                <div class="OTP-layout" id="otp-block" style="margin-top:.5vw;">
                    <div class="register--layout">
                        <img src="{{ $fe('images/icon-pw.png') }}" alt="" class="popup-icon">
                        <input type="text" id="reg-otp" placeholder="Nhập mã OTP 6 số" maxlength="6" autocomplete="one-time-code" inputmode="numeric" style="flex:1;">
                    </div>
                    <button type="button" id="btn-send-otp" class="register--otp" disabled style="opacity:.5;">Gửi lại mã</button>
                </div>

                {{-- Badge xác thực thành công --}}
                <span id="otp-verified-badge" style="display:none; color:#1a7a3a; font-weight:700; font-size:.8vw; margin-top:.3vw; display:none;">✓ Xác thực thành công </span>

                {{-- Điều khoản --}}
                <p style="font-size:.85vw; line-height:1.6; margin:.8vw 0;">
                    Khi nhấn nút Đăng ký đồng nghĩa với việc bạn đã chấp nhận
                    <a href="#" style="color:rgba(163,0,0,1); text-decoration:underline;">Điều khoản dịch vụ.</a>
                </p>
                <div class="layout-flex">
                    <div class="back">
                        <a href="javascript:void(0);" id="btn-step3-back" class="cusor bright-12">Quay Lại</a>
                    </div>
                    <div class="submit" id="submit-register-wrap" style="opacity:0.4; pointer-events:none; filter:grayscale(0.4);">
                        <a href="javascript:void(0);" id="btn-register-submit" class="cusor bright-12">ĐĂNG KÝ</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== THÀNH CÔNG ===== --}}
    <div id="reg-success" style="display:none;" class="register-box">
        <div style="text-align:center; padding:3vw 0 2vw;">
            <p style="font-size:1.3vw; font-weight:700; color:#7E5D2F; margin-bottom:.8vw;">🎉 Đăng Ký Thành Công!</p>
            <p id="reg-success-msg" style="font-size:.85vw; color:#5a3e1e; margin-bottom:1vw;"></p>
            <p style="font-size:.8vw; color:#999;">Đang chuyển hướng...</p>
        </div>
    </div>
</div>

{{-- ============ POPUP ĐĂNG NHẬP ============ --}}
<div class="pop-login custom-popup">
    <div class="pop-close cpointer">
        <div class="img_hv">
            <img src="{{ $fe('images/close.png') }}">
            <img src="{{ $fe('images/close-active.png') }}">
        </div>
    </div>
    <ul class="register-menu">
        <li class="cta-dangnhap btn-login"><a href="javascript:void(0);">Đăng Nhập</a></li>
        <li class="cta-dangky btn-register"><a href="javascript:void(0);">Đăng Ký</a></li>
    </ul>
    <div class="register-box">
        <div>
            <div class="register--layout">
                <img src="{{ $fe('images/icon-user.png') }}" alt="" class="popup-icon">
                <input type="text" id="login-username" placeholder="Tên đăng nhập hoặc email">
            </div>
            <div class="register--layout">
                <img src="{{ $fe('images/icon-pw.png') }}" alt="" class="popup-icon">
                <input type="password" id="login-password" placeholder="Mật khẩu">
            </div>
            <div class="forgotpass"><a href="{{ route('username.forgot') }}">Quên tài khoản?</a> · <a href="{{ route('password.forgot') }}">Bạn quên mật khẩu?</a></div>
            <p id="login-message" style="display:none; margin:.5vw 0 0; font-size:.85vw; font-weight:600;"></p>
            <div class="submit">
                <a href="javascript:void(0);" id="btn-login-submit" class="cusor bright-12">ĐĂNG NHẬP</a>
            </div>
        </div>
    </div>
</div>

<script>
    var AUTH_POPUP_CONFIG = {
        sendOtpUrl: '{{ route('otp.send') }}',
        verifyOtpUrl: '{{ route('otp.verify') }}',
        checkUsernameUrl: '{{ route('check.username') }}',
        checkPhoneUrl: '{{ route('check.phone') }}',
        checkEmailUrl: '{{ route('check.email') }}',
        registerUrl: '{{ route('register.popup') }}',
        loginUrl: '{{ route('login.popup') }}',
        csrfToken: '{{ csrf_token() }}',
        otpResendSeconds: 60,
        minAge: 18,
        otpRequired: {{ (string) (\App\Models\Setting::get('otp_required', '1') ?? '1') !== '0' ? 'true' : 'false' }}
    };
</script>
