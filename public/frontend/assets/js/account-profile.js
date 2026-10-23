/* account-profile.js — inline edit + phone OTP for /tai-khoan */
(function () {
    'use strict';

    /* ---- helpers ---- */
    function csrf() {
        return document.querySelector('meta[name="csrf-token"]').content;
    }
    function showErr(id, msg) {
        var el = document.getElementById(id);
        if (!el) return;
        el.textContent = msg;
        el.style.display = 'block';
    }
    function hideErr(id) {
        var el = document.getElementById(id);
        if (el) { el.textContent = ''; el.style.display = 'none'; }
    }
    function show(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = '';
    }
    function hide(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }

    /* ---- toggle panel ---- */
    window.accToggleField = function (field) {
        var panel = document.getElementById('acc-panel-' + field);
        var row   = document.querySelector('[data-field="' + field + '"]');
        if (!panel || !row) return;
        var isOpen = (panel.style.display !== 'none' && panel.style.display !== '');

        // close all panels first
        document.querySelectorAll('.acc-field__panel').forEach(function (p) {
            p.style.display = 'none';
        });
        document.querySelectorAll('.acc-field--editable').forEach(function (r) {
            r.classList.remove('open');
        });

        if (!isOpen) {
            panel.style.display = 'block';
            row.classList.add('open');
        }
    };

    window.accClosePanel = function (field) {
        var panel = document.getElementById('acc-panel-' + field);
        var row   = document.querySelector('[data-field="' + field + '"]');
        if (panel) panel.style.display = 'none';
        if (row) row.classList.remove('open');
    };

    /* ---- save a simple field (name/birthday/gender/email) ---- */
    window.accSaveField = function (field) {
        var input = document.getElementById('acc-input-' + field);
        if (!input) return;
        var value = input.value;
        hideErr('acc-err-' + field);

        var btn = document.getElementById('acc-save-' + field);
        if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu...'; }

        fetch(window.ACC_UPDATE_URL, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ field: field, value: value }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (btn) { btn.disabled = false; btn.textContent = 'Lưu'; }
            if (data.success) {
                var valEl = document.getElementById('acc-val-' + field);
                if (valEl) {
                    if (field === 'gender') {
                        valEl.textContent = value === '1' ? 'Nam' : (value === '2' ? 'Nữ' : 'Chưa cập nhật');
                    } else if (field === 'birthday' && value) {
                        var parts = value.split('-');
                        valEl.textContent = parts[2] + '/' + parts[1] + '/' + parts[0];
                    } else {
                        valEl.textContent = value || 'Chưa cập nhật';
                    }
                }
                // update dot to green if value set
                var dotEl = document.querySelector('[data-field="' + field + '"] .acc-field__dot');
                if (dotEl && value) {
                    dotEl.className = 'acc-field__dot acc-field__dot--ok';
                } else if (dotEl && !value) {
                    dotEl.className = 'acc-field__dot acc-field__dot--bad';
                }
                window.accClosePanel(field);
                accUpdateCompletion();
            } else {
                showErr('acc-err-' + field, data.message || 'Có lỗi xảy ra.');
            }
        })
        .catch(function () {
            if (btn) { btn.disabled = false; btn.textContent = 'Lưu'; }
            showErr('acc-err-' + field, 'Có lỗi xảy ra. Vui lòng thử lại.');
        });
    };

    /* ---- phone OTP flow ---- */
    var _phoneOtpTimer = null;

    window.accSendPhoneOtp = function () {
        var phone = document.getElementById('acc-input-phone').value.trim();
        hideErr('acc-err-phone');

        if (!phone) {
            showErr('acc-err-phone', 'Vui lòng nhập số điện thoại mới.');
            return;
        }

        if (!/^(09|03|05|07|08)[0-9]{8}$/.test(phone)) {
            showErr('acc-err-phone', 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).');
            return;
        }

        var btn = document.getElementById('acc-btn-sendotp');
        if (btn) { btn.disabled = true; btn.textContent = 'Đang gửi...'; }

        fetch(window.ACC_PHONE_OTP_SEND_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ phone: phone }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (btn) { btn.disabled = false; btn.textContent = 'Gửi OTP'; }
            if (data.success) {
                hide('acc-phone-s1');
                show('acc-phone-s2');
                var targetEl = document.getElementById('acc-phone-target');
                if (targetEl) targetEl.textContent = data.target_phone || phone;
                var newNumEl = document.getElementById('acc-phone-new-num');
                if (newNumEl) newNumEl.textContent = phone;
                if (data.dev_otp) {
                    var otpInput = document.getElementById('acc-input-otp');
                    if (otpInput) otpInput.value = data.dev_otp;
                }
                accOtpCountdown();
            } else {
                showErr('acc-err-phone', data.message || 'Không thể gửi OTP.');
            }
        })
        .catch(function () {
            if (btn) { btn.disabled = false; btn.textContent = 'Gửi OTP'; }
            showErr('acc-err-phone', 'Có lỗi xảy ra. Vui lòng thử lại.');
        });
    };

    window.accResendOtp = function () {
        show('acc-phone-s1');
        hide('acc-phone-s2');
        hide('acc-btn-resend');
        hideErr('acc-err-otp');
        if (_phoneOtpTimer) clearInterval(_phoneOtpTimer);
        var inp = document.getElementById('acc-input-phone');
        if (inp) {
            inp.focus();
            inp.select();
        }
    };

    function accOtpCountdown() {
        var secs = 300;
        var timerEl   = document.getElementById('acc-otp-timer');
        var resendBtn = document.getElementById('acc-btn-resend');
        if (resendBtn) resendBtn.style.display = 'none';
        if (_phoneOtpTimer) clearInterval(_phoneOtpTimer);

        function tick() {
            secs--;
            if (!timerEl) return;
            if (secs <= 0) {
                clearInterval(_phoneOtpTimer);
                timerEl.textContent = 'OTP đã hết hạn.';
                if (resendBtn) resendBtn.style.display = 'inline-flex';
                return;
            }
            var m = Math.floor(secs / 60), s = secs % 60;
            timerEl.textContent = 'OTP hết hạn sau ' + (m > 0 ? m + ':' : '') + (s < 10 ? '0' : '') + s;
            if (secs <= 60 && resendBtn) resendBtn.style.display = 'inline-flex';
        }
        tick();
        _phoneOtpTimer = setInterval(tick, 1000);
    }

    /* ---- phone OTP confirmation modal flow ---- */
    window.accOpenPhoneConfirmModal = function (phone) {
        var modal = document.getElementById('modalConfirmPhone');
        if (!modal) {
            accDoVerifyPhoneOtp();
            return;
        }

        // Format: 0913 627 616
        var formatted = phone.replace(/(\d{4})(\d{3})(\d{3})/, '$1 $2 $3');
        var phoneEl = document.getElementById('accConfirmModalPhone');
        if (phoneEl) phoneEl.textContent = formatted;

        var phoneInlineEl = document.getElementById('accConfirmModalPhoneInline');
        if (phoneInlineEl) phoneInlineEl.textContent = phone;

        var errEl = document.getElementById('accPhoneConfirmModalErr');
        if (errEl) {
            errEl.textContent = '';
            errEl.style.display = 'none';
        }

        var btn = document.getElementById('accBtnDoConfirmPhone');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Xác nhận đổi ngay';
        }

        modal.style.display = 'flex';
    };

    window.accClosePhoneConfirmModal = function (goBackToEdit) {
        var modal = document.getElementById('modalConfirmPhone');
        if (modal) modal.style.display = 'none';

        if (goBackToEdit) {
            accResendOtp();
        }
    };

    // Khi người dùng bấm "Xác nhận đổi số": kiểm tra hợp lệ và MỞ POPUP XÁC NHẬN
    window.accVerifyOtp = window.accVerifyPhoneOtp = function () {
        var phone = document.getElementById('acc-input-phone').value.trim();
        var otp   = document.getElementById('acc-input-otp').value.trim();
        hideErr('acc-err-otp');

        if (!phone) {
            showErr('acc-err-otp', 'Vui lòng nhập số điện thoại mới.');
            return;
        }

        if (!/^(09|03|05|07|08)[0-9]{8}$/.test(phone)) {
            showErr('acc-err-otp', 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).');
            return;
        }

        if (!otp) {
            showErr('acc-err-otp', 'Vui lòng nhập mã OTP.');
            return;
        }

        if (!/^[0-9]{6}$/.test(otp)) {
            showErr('acc-err-otp', 'Mã OTP phải gồm đủ 6 chữ số.');
            return;
        }

        // Mở popup xác nhận để người dùng đối chiếu kỹ số mới
        accOpenPhoneConfirmModal(phone);
    };

    // Khi bấm "Xác nhận đổi ngay" trong popup xác nhận
    window.accDoVerifyPhoneOtp = function () {
        var phone = document.getElementById('acc-input-phone').value.trim();
        var otp   = document.getElementById('acc-input-otp').value.trim();
        hideErr('acc-err-otp');

        var modalErrEl = document.getElementById('accPhoneConfirmModalErr');
        if (modalErrEl) {
            modalErrEl.textContent = '';
            modalErrEl.style.display = 'none';
        }

        var btn = document.getElementById('accBtnDoConfirmPhone');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang xử lý...';
        }

        var verifyBtn = document.getElementById('acc-btn-verify');
        if (verifyBtn) {
            verifyBtn.disabled = true;
            verifyBtn.textContent = 'Đang xác minh...';
        }

        fetch(window.ACC_PHONE_OTP_VERIFY_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ phone: phone, otp: otp }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Xác nhận đổi ngay';
            }
            if (verifyBtn) {
                verifyBtn.disabled = false;
                verifyBtn.textContent = document.getElementById('acc-val-phone')?.textContent?.indexOf('Chưa có') === -1 ? 'Xác nhận đổi số' : 'Xác minh';
            }

            if (data.success) {
                accClosePhoneConfirmModal(false);
                if (_phoneOtpTimer) clearInterval(_phoneOtpTimer);
                var masked = data.phone_masked || (phone.slice(0, 3) + '*****' + phone.slice(-3));
                var valEl = document.getElementById('acc-val-phone');
                if (valEl) valEl.textContent = masked;
                var dotEl = document.querySelector('[data-field="phone"] .acc-field__dot');
                if (dotEl) dotEl.className = 'acc-field__dot acc-field__dot--ok';

                // Cập nhật số điện thoại hiện tại trong dòng hướng dẫn ở Bước 1
                var hintNum = document.getElementById('acc-phone-hint-num');
                if (hintNum) hintNum.textContent = masked;
                var hintEl = document.getElementById('acc-phone-hint');
                if (hintEl) hintEl.style.display = '';
                var labelEl = document.getElementById('acc-phone-label');
                if (labelEl) labelEl.textContent = 'Nhập số điện thoại mới';

                var targetEl = document.getElementById('acc-phone-target');
                if (targetEl) targetEl.textContent = masked;

                window.accClosePanel('phone');
                accUpdateCompletion();

                // Reset steps for next open
                show('acc-phone-s1');
                hide('acc-phone-s2');
                var inpPhone = document.getElementById('acc-input-phone');
                var inpOtp = document.getElementById('acc-input-otp');
                if (inpPhone) inpPhone.value = '';
                if (inpOtp) inpOtp.value = '';

                alert('Cập nhật số điện thoại thành công sang số ' + phone + '!');
            } else {
                var errMsg = data.message || 'OTP không đúng.';
                if (modalErrEl) {
                    modalErrEl.textContent = errMsg;
                    modalErrEl.style.display = 'block';
                }
                showErr('acc-err-otp', errMsg);
            }
        })
        .catch(function () {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Xác nhận đổi ngay';
            }
            if (verifyBtn) {
                verifyBtn.disabled = false;
                verifyBtn.textContent = 'Xác nhận';
            }
            var errNetwork = 'Có lỗi xảy ra. Vui lòng thử lại.';
            if (modalErrEl) {
                modalErrEl.textContent = errNetwork;
                modalErrEl.style.display = 'block';
            }
            showErr('acc-err-otp', errNetwork);
        });
    };

    // Xử lý đóng modal khi click ra ngoài overlay hoặc ấn ESC
    document.addEventListener('click', function (e) {
        var modal = document.getElementById('modalConfirmPhone');
        if (modal && e.target === modal) {
            accClosePhoneConfirmModal(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var modal = document.getElementById('modalConfirmPhone');
            if (modal && modal.style.display !== 'none') {
                accClosePhoneConfirmModal(false);
            }
        }
    });

    // Bắt phím Enter trong ô OTP và Phone
    function setupPhoneKeybindings() {
        var otpInp = document.getElementById('acc-input-otp');
        if (otpInp) {
            otpInp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    accVerifyPhoneOtp();
                }
            });
        }
        var phoneInp = document.getElementById('acc-input-phone');
        if (phoneInp) {
            phoneInp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    accSendPhoneOtp();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupPhoneKeybindings);
    } else {
        setupPhoneKeybindings();
    }

    /* ---- recalculate completion % on the fly ---- */
    function accUpdateCompletion() {
        var fields   = ['username', 'name', 'birthday', 'phone', 'email', 'gender'];
        var filled   = 0;
        fields.forEach(function (f) {
            var el = document.getElementById('acc-val-' + f);
            if (el) {
                var txt = el.textContent.trim();
                var empty = ['Chưa có họ tên', 'Chưa có ngày sinh', 'Chưa có số điện thoại', 'Chưa cập nhật', ''];
                if (txt && empty.indexOf(txt) === -1) filled++;
            }
        });
        var pct = Math.round(filled / fields.length * 100);
        var textEl  = document.getElementById('acc-pct-text');
        var circleEl = document.getElementById('acc-pct-circle');
        var circ = 226.19; // 2*PI*36
        if (textEl) textEl.textContent = pct + '%';
        if (circleEl) {
            var offset = circ - (circ * pct / 100);
            circleEl.setAttribute('stroke-dashoffset', offset.toFixed(2));
            var color = pct >= 80 ? '#22c55e' : (pct >= 50 ? '#f59e0b' : '#ef4444');
            circleEl.setAttribute('stroke', color);
            if (textEl) textEl.setAttribute('fill', color);
        }
    }
})();
