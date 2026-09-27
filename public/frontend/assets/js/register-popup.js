/**
 * Popup đăng ký/đăng nhập — 3 bước:
 *  Bước 1: tên đăng nhập + mật khẩu + xác nhận mật khẩu.
 *  Bước 2: thông tin cá nhân + xác thực OTP (phone → Zalo ZNS).
 *  Bước 3: xác nhận điều khoản → POST đăng ký.
 *  Đăng nhập: POST /dang-nhap-popup {username, password}.
 * Config nạp từ biến AUTH_POPUP_CONFIG (in trong _popups.blade.php).
 * Validation rules giữ nguyên theo server (AuthPopupController).
 */
(function () {
    'use strict';

    if (typeof AUTH_POPUP_CONFIG === 'undefined') return;

    var cfg = AUTH_POPUP_CONFIG;
    var isPhoneVerified = false;
    var resendTimer = null;

    function $id(id) { return document.getElementById(id); }

    function postJson(url, data) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        }).then(function (res) { return res.json(); });
    }

    // Laravel validate lỗi 422 trả {message, errors:{field:[msg]}} — lấy msg đầu tiên.
    function extractMessage(json) {
        if (json.errors) {
            for (var key in json.errors) {
                if (json.errors[key] && json.errors[key].length) return json.errors[key][0];
            }
        }
        return json.message || 'Có lỗi xảy ra, vui lòng thử lại.';
    }

    function showMessage(elId, text, isSuccess) {
        var el = $id(elId);
        if (!el) return;
        el.textContent = text;
        el.style.display = 'block';
        el.style.color = isSuccess ? '#1a7a3a' : '#c0392b';
    }

    function clearMessage(elId) {
        var el = $id(elId);
        if (!el) return;
        el.textContent = '';
        el.style.display = 'none';
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function isValidPhone(phone) {
        return /^(09|03|05|07|08)[0-9]{8}$/.test(phone);
    }

    function calcAge(birthday) {
        if (!birthday) return null;
        var diff = Date.now() - new Date(birthday).getTime();
        return Math.floor(diff / 31557600000);
    }

    // Ghép 3 select ngày/tháng/năm thành YYYY-MM-DD, trả '' nếu chưa đủ.
    function getBirthday() {
        var d = $id('reg-birthday-day');
        var m = $id('reg-birthday-month');
        var y = $id('reg-birthday-year');
        if (!d || !m || !y || !d.value || !m.value || !y.value) return '';
        var dd = d.value.length < 2 ? '0' + d.value : d.value;
        var mm = m.value.length < 2 ? '0' + m.value : m.value;
        return y.value + '-' + mm + '-' + dd;
    }

    function getGender() {
        var checked = document.querySelector('.pop-register input[name="reg-gender-radio"]:checked');
        return checked ? checked.value : '';
    }

    function maskPhone(phone) {
        phone = (phone || '').trim();
        if (phone.length < 7) return phone;
        return phone.slice(0, 3) + '****' + phone.slice(-3);
    }

    // ---------- Step navigation ----------
    function showStep(n) {
        var popup = document.querySelector('.pop-register');
        if (popup) {
            popup.classList.remove('register-step1', 'register-step2', 'register-step3', 'signup-modal');
            popup.classList.add('register-step' + n, 'signup-modal');
        }
        [1, 2, 3].forEach(function (i) {
            var el = $id('reg-step-' + i);
            if (el) el.style.display = (i === n) ? '' : 'none';
        });
        // Bước 3: hiện thông báo + tự gửi OTP
        if (n === 3) {
            var phone = ($id('reg-phone').value || '').trim();
            var infoMsg = $id('otp-info-msg');
            var otpBlock = $id('otp-block');

            if (cfg.otpRequired === false) {
                // Admin đã tắt xác thực OTP (chế độ test): ẩn ô OTP, mở thẳng nút Đăng ký.
                if (otpBlock) otpBlock.style.display = 'none';
                if (infoMsg) {
                    infoMsg.innerHTML = 'Xác thực OTP đang được tắt, bạn có thể đăng ký ngay.';
                    infoMsg.style.display = '';
                }
                isPhoneVerified = true;
                var submitWrapOff = $id('submit-register-wrap');
                if (submitWrapOff) { submitWrapOff.style.opacity = '1'; submitWrapOff.style.pointerEvents = 'auto'; submitWrapOff.style.filter = 'none'; }
            } else {
                if (otpBlock) otpBlock.style.display = '';
                if (infoMsg) {
                    infoMsg.innerHTML = 'Hệ thống đã gửi mã xác thực tới số điện thoại <strong>' + maskPhone(phone) + '</strong>. Nếu chưa nhận được vui lòng chờ trong giây lát hoặc bấm gửi lại mã.';
                    infoMsg.style.display = '';
                }
                autoSendOtp(phone);
            }
        }
        clearMessage('register-message');
    }

    function autoSendOtp(phone) {
        if (!phone || !isValidPhone(phone)) {
            showMessage('register-message', 'Số điện thoại không hợp lệ.', false);
            return;
        }
        // Start countdown immediately — button stays disabled for 60s regardless of result
        startResendCountdown();

        postJson(cfg.sendOtpUrl, { phone: phone }).then(function (json) {
            if (!json.success) {
                showMessage('register-message', extractMessage(json), false);
            }
        }).catch(function () {
            showMessage('register-message', 'Không thể gửi OTP. Bấm Gửi lại mã để thử lại.', false);
        });
    }

    function resetRegisterPopup() {
        isPhoneVerified = false;
        if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
        showStep(1);
        var badge = $id('otp-verified-badge');
        if (badge) badge.style.display = 'none';
        var btnSend = $id('btn-send-otp');
        if (btnSend) { btnSend.disabled = true; btnSend.style.opacity = '.5'; btnSend.textContent = 'Gửi lại mã'; }
        var otpInput = $id('reg-otp');
        if (otpInput) { otpInput.value = ''; otpInput.readOnly = false; }
        var submitWrap = $id('submit-register-wrap');
        if (submitWrap) { submitWrap.style.opacity = '0.4'; submitWrap.style.pointerEvents = 'none'; submitWrap.style.filter = 'grayscale(0.4)'; }
        var successDiv = $id('reg-success');
        if (successDiv) successDiv.style.display = 'none';
        var infoMsg = $id('otp-info-msg');
        if (infoMsg) { infoMsg.innerHTML = ''; infoMsg.style.display = 'none'; }
        var phoneInput = $id('reg-phone');
        if (phoneInput) phoneInput.readOnly = false;
    }

    function startResendCountdown() {
        var btn = $id('btn-send-otp');
        var remaining = cfg.otpResendSeconds;
        btn.disabled = true;
        btn.style.opacity = '.6';
        btn.textContent = 'Gửi lại mã (' + remaining + 's)';

        resendTimer = setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                clearInterval(resendTimer);
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.textContent = 'Gửi lại mã';
                return;
            }
            btn.textContent = 'Gửi lại mã (' + remaining + 's)';
        }, 1000);
    }

    document.addEventListener('DOMContentLoaded', function () {

        // Init register popup with step 1 classes so CSS applies correctly
        var regPopup = document.querySelector('.pop-register');
        if (regPopup) {
            regPopup.classList.add('register-step1', 'signup-modal');
        }

        // Reset popup về bước 1 khi đóng
        var popClose = document.querySelectorAll('.pop-register .pop-close');
        popClose.forEach(function (el) {
            el.addEventListener('click', resetRegisterPopup);
        });

        // Reset popup về bước 1 khi mở lại (click .btn-register)
        document.addEventListener('click', function (e) {
            if (e.target && (e.target.classList.contains('btn-register') || e.target.closest && e.target.closest('.btn-register'))) {
                resetRegisterPopup();
            }
        });

        // ---------- Validate birthday khi chọn bất kỳ select ngày/tháng/năm ----------
        function onBirthdayChange() {
            var bday = getBirthday();
            if (!bday) return;
            var age = calcAge(bday);
            if (age !== null && age < cfg.minAge) {
                showMessage('register-message', 'Người chơi đăng ký phải đủ 18 tuổi trở lên.', false);
            } else {
                clearMessage('register-message');
            }
        }
        ['reg-birthday-day', 'reg-birthday-month', 'reg-birthday-year'].forEach(function (id) {
            var el = $id(id);
            if (el) el.addEventListener('change', onBirthdayChange);
        });

        // ---------- BƯỚC 1 — Tiếp Theo ----------
        var btnStep1Next = $id('btn-step1-next');
        if (btnStep1Next) {
            btnStep1Next.addEventListener('click', function () {
                var username = ($id('reg-username').value || '').trim().toLowerCase(); // username luôn chữ thường
                var password = $id('reg-password').value;
                var confirm  = $id('reg-password-confirm').value;

                if (!username) {
                    showMessage('register-message', 'Vui lòng nhập tên đăng nhập.', false); return;
                }
                if (!/^[a-zA-Z0-9]{8,16}$/.test(username)) {
                    showMessage('register-message', 'Tên đăng nhập 8-16 ký tự, chỉ gồm chữ cái và số, không dùng ký tự đặc biệt.', false); return;
                }
                if (!password) {
                    showMessage('register-message', 'Vui lòng nhập mật khẩu.', false); return;
                }
                if (password.length < 6) {
                    showMessage('register-message', 'Mật khẩu tối thiểu 6 ký tự.', false); return;
                }
                if (password.length > 32) {
                    showMessage('register-message', 'Mật khẩu tối đa 32 ký tự.', false); return;
                }
                if (!confirm) {
                    showMessage('register-message', 'Vui lòng nhập lại mật khẩu.', false); return;
                }
                if (password !== confirm) {
                    showMessage('register-message', 'Mật khẩu nhập lại không khớp.', false); return;
                }

                // Kiểm tra username tồn tại trước khi qua bước 2
                btnStep1Next.disabled = true;
                postJson(cfg.checkUsernameUrl, { username: username }).then(function (json) {
                    btnStep1Next.disabled = false;
                    if (json.success) {
                        showStep(2);
                    } else {
                        showMessage('register-message', extractMessage(json), false);
                    }
                }).catch(function () {
                    btnStep1Next.disabled = false;
                    showMessage('register-message', 'Không thể kiểm tra tên đăng nhập, vui lòng thử lại.', false);
                });
            });
        }

        // ---------- BƯỚC 2 — Quay lại ----------
        var btnStep2Back = $id('btn-step2-back');
        if (btnStep2Back) {
            btnStep2Back.addEventListener('click', function () { showStep(1); });
        }

        // ---------- Gửi lại mã OTP ----------
        var btnSendOtp = $id('btn-send-otp');
        if (btnSendOtp) {
            btnSendOtp.addEventListener('click', function () {
                if (btnSendOtp.disabled) return;
                var phone = ($id('reg-phone').value || '').trim();
                autoSendOtp(phone);
            });
        }

        // ---------- Auto-xác thực khi nhập đủ 6 số ----------
        var regOtpInput = $id('reg-otp');
        if (regOtpInput) {
            regOtpInput.addEventListener('input', function () {
                var otp = (regOtpInput.value || '').replace(/\D/g, '');
                regOtpInput.value = otp;
                if (otp.length !== 6 || isPhoneVerified) return;

                var phone = ($id('reg-phone').value || '').trim();
                regOtpInput.readOnly = true;

                postJson(cfg.verifyOtpUrl, { phone: phone, otp: otp }).then(function (json) {
                    if (json.success) {
                        isPhoneVerified = true;
                        clearMessage('register-message');
                        regOtpInput.readOnly = true;
                        var badge = $id('otp-verified-badge');
                        if (badge) badge.style.display = 'inline';
                        if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
                        var btnSend = $id('btn-send-otp');
                        if (btnSend) { btnSend.disabled = true; btnSend.style.opacity = '.5'; }
                        var submitWrap = $id('submit-register-wrap');
                        if (submitWrap) { submitWrap.style.opacity = '1'; submitWrap.style.pointerEvents = 'auto'; submitWrap.style.filter = 'none'; }
                    } else {
                        regOtpInput.readOnly = false;
                        showMessage('register-message', extractMessage(json), false);
                    }
                }).catch(function () {
                    regOtpInput.readOnly = false;
                    showMessage('register-message', 'Không thể kết nối máy chủ, vui lòng thử lại.', false);
                });
            });
        }

        // ---------- BƯỚC 2 — Tiếp Theo ----------
        var btnStep2Next = $id('btn-step2-next');
        if (btnStep2Next) {
            btnStep2Next.addEventListener('click', function () {
                var fullname = ($id('reg-fullname').value || '').trim();
                var birthday = getBirthday();
                var phone    = ($id('reg-phone').value || '').trim();
                var email    = ($id('reg-email').value || '').trim();
                var gender   = getGender();

                if (!fullname) {
                    showMessage('register-message', 'Vui lòng nhập họ tên.', false); return;
                }
                if (!birthday) {
                    showMessage('register-message', 'Vui lòng nhập ngày sinh.', false); return;
                }
                var age = calcAge(birthday);
                if (age === null || age < cfg.minAge) {
                    showMessage('register-message', 'Người chơi đăng ký phải đủ 18 tuổi trở lên.', false); return;
                }
                if (!gender) {
                    showMessage('register-message', 'Vui lòng chọn giới tính.', false); return;
                }
                if (!phone) {
                    showMessage('register-message', 'Vui lòng nhập số điện thoại.', false); return;
                }
                if (!isValidPhone(phone)) {
                    showMessage('register-message', 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).', false); return;
                }
                if (!email) {
                    showMessage('register-message', 'Vui lòng nhập email.', false); return;
                }
                if (!isValidEmail(email)) {
                    showMessage('register-message', 'Email không đúng định dạng.', false); return;
                }

                // Kiểm tra phone rồi email trước khi qua bước 3 (tránh lãng phí OTP)
                btnStep2Next.disabled = true;
                postJson(cfg.checkPhoneUrl, { phone: phone }).then(function (json) {
                    if (!json.success) {
                        btnStep2Next.disabled = false;
                        showMessage('register-message', extractMessage(json), false);
                        return;
                    }
                    return postJson(cfg.checkEmailUrl, { email: email });
                }).then(function (json) {
                    if (!json) return; // already handled phone error above
                    btnStep2Next.disabled = false;
                    if (json.success) {
                        showStep(3);
                    } else {
                        showMessage('register-message', extractMessage(json), false);
                    }
                }).catch(function () {
                    btnStep2Next.disabled = false;
                    showMessage('register-message', 'Không thể kiểm tra thông tin, vui lòng thử lại.', false);
                });
            });
        }

        // ---------- BƯỚC 3 — Quay lại ----------
        var btnStep3Back = $id('btn-step3-back');
        if (btnStep3Back) {
            btnStep3Back.addEventListener('click', function () { showStep(2); });
        }

        // ---------- 3. Đăng ký (bước 3) ----------
        var btnRegister = $id('btn-register-submit');
        if (btnRegister) {
            btnRegister.addEventListener('click', function () {
                var fullname = ($id('reg-fullname').value || '').trim();
                var birthday = getBirthday();
                var phone    = ($id('reg-phone').value || '').trim();
                var email    = ($id('reg-email').value || '').trim();
                var username = ($id('reg-username').value || '').trim().toLowerCase(); // username luôn chữ thường
                var password = $id('reg-password').value;
                var gender   = getGender();

                // Guard — kiểm tra lại toàn bộ trước khi submit
                if (!fullname || !birthday || !phone || !email || !username || !password || !gender) {
                    showMessage('register-message', 'Vui lòng điền đầy đủ thông tin ở các bước trước.', false); return;
                }
                if (cfg.otpRequired !== false && !isPhoneVerified) {
                    showMessage('register-message', 'Số điện thoại chưa được xác thực OTP.', false); return;
                }

                btnRegister.style.pointerEvents = 'none';

                postJson(cfg.registerUrl, {
                    fullname: fullname,
                    birthday: birthday,
                    phone:    phone,
                    email:    email,
                    username: username,
                    password: password,
                    gender:   gender,
                    address:  ($id('reg-address').value || '').trim()
                }).then(function (json) {
                    if (json.success) {
                        // Ẩn bước 3, hiện màn hình thành công
                        var step3 = $id('reg-step-3');
                        if (step3) step3.style.display = 'none';
                        var successDiv = $id('reg-success');
                        if (successDiv) successDiv.style.display = '';
                        var msgEl = $id('reg-success-msg');
                        if (msgEl) msgEl.textContent = json.message || 'Chào mừng ' + username + '! Tài khoản của bạn đã được tạo thành công.';
                        clearMessage('register-message');
                        setTimeout(function () {
                            window.location.href = json.redirect || '/';
                        }, 2000);
                    } else {
                        showMessage('register-message', extractMessage(json), false);
                        btnRegister.style.pointerEvents = 'auto';
                    }
                }).catch(function () {
                    showMessage('register-message', 'Không thể kết nối máy chủ, vui lòng thử lại.', false);
                    btnRegister.style.pointerEvents = 'auto';
                });
            });
        }

        // ---------- 4. Đăng nhập ----------
        var btnLogin = $id('btn-login-submit');
        if (btnLogin) {
            btnLogin.addEventListener('click', function () {
                var username = ($id('login-username').value || '').trim();
                var password = $id('login-password').value;

                if (!username) {
                    showMessage('login-message', 'Vui lòng nhập tên đăng nhập hoặc email.', false); return;
                }
                if (!password) {
                    showMessage('login-message', 'Vui lòng nhập mật khẩu.', false); return;
                }

                btnLogin.style.pointerEvents = 'none';

                postJson(cfg.loginUrl, { username: username, password: password }).then(function (json) {
                    if (json.success) {
                        showMessage('login-message', json.message + ' Đang chuyển hướng...', true);
                        window.location.href = json.redirect || '/';
                    } else {
                        showMessage('login-message', extractMessage(json), false);
                        btnLogin.style.pointerEvents = 'auto';
                    }
                }).catch(function () {
                    showMessage('login-message', 'Không thể kết nối máy chủ, vui lòng thử lại.', false);
                    btnLogin.style.pointerEvents = 'auto';
                });
            });

            $id('login-password').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') btnLogin.click();
            });
        }
    });
})();
