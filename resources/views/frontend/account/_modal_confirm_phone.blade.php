{{--
    Modal Xác nhận đổi số điện thoại (Popup cảnh báo trước khi đổi SĐT)
    Hiển thị thông báo to, rõ ràng về SĐT mới và cảnh báo không thể đổi lại nếu nhập sai.
--}}
<div id="modalConfirmPhone" class="acc-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="modalConfirmPhoneTitle">
    <div class="acc-modal-card" style="max-width: 480px;">
        {{-- Header --}}
        <div class="acc-modal-header" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border-bottom: 1px solid #fed7aa; padding: 16px 20px;">
            <div class="acc-modal-header__title" style="display:flex; align-items:center; gap:12px;">
                <div class="acc-modal-header__icon" style="background:#ea580c; width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#fff; box-shadow:0 4px 10px rgba(234,88,12,0.3);">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalConfirmPhoneTitle" style="margin:0; font-size:16.5px; font-weight:700; color:#7c2d12;">Xác nhận đổi số điện thoại</h3>
                    <p style="margin:2px 0 0; font-size:12.5px; color:#9a3412;">Vui lòng kiểm tra thật kỹ trước khi xác nhận</p>
                </div>
            </div>
            <button type="button" class="acc-modal-close" onclick="accClosePhoneConfirmModal(false)" aria-label="Đóng" style="color:#9a3412;">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="acc-modal-body" style="padding: 20px 22px;">
            {{-- Account info summary --}}
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 14px; margin-bottom:14px; font-size:13px; display:flex; justify-content:space-between; align-items:center;">
                <span style="color:#64748b;">Tài khoản game:</span>
                <strong style="color:#0f172a; font-size:14px;">{{ ($user ?? auth()->user())?->username }}</strong>
            </div>

            {{-- Big prominent highlight for new phone number --}}
            <div style="background:#fffbeb; border:2px dashed #f59e0b; border-radius:12px; padding:14px 16px; margin-bottom:14px; text-align:center;">
                <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#92400e; margin-bottom:4px;">
                    Số điện thoại mới sẽ đổi sang:
                </div>
                <div id="accConfirmModalPhone" style="font-size:26px; font-weight:800; color:#c2410c; letter-spacing:3px; font-family:monospace, ui-monospace, sans-serif; line-height:1.2;">
                    09xx xxx xxx
                </div>
                <div style="font-size:11.5px; color:#b45309; margin-top:4px;">
                    Hãy đối chiếu từng chữ số để chắc chắn không bị gõ nhầm
                </div>
            </div>

            {{-- Strong Warning Banner --}}
            <div style="background:#fef2f2; border:1.5px solid #fecaca; border-radius:10px; padding:12px 14px; margin-bottom:16px; display:flex; gap:10px; align-items:flex-start;">
                <div style="font-size:20px; line-height:1; flex-shrink:0;">⚠️</div>
                <div style="font-size:13px; color:#991b1b; line-height:1.5;">
                    <strong style="color:#7f1d1d; display:block; margin-bottom:3px; font-size:13.5px;">CẢNH BÁO QUAN TRỌNG:</strong>
                    Bạn có chắc chắn muốn đổi SĐT tài khoản <strong>{{ ($user ?? auth()->user())?->username }}</strong> sang số <strong id="accConfirmModalPhoneInline" style="color:#b91c1c; text-decoration:underline;">09xxxxxxxx</strong>?
                    <div style="margin-top:5px; font-weight:600; color:#b91c1c;">
                        Sau khi đổi, nếu sai số điện thoại bạn sẽ không thể nhận mã OTP và không thể đổi lại được!
                    </div>
                </div>
            </div>

            {{-- Modal Error Banner --}}
            <div id="accPhoneConfirmModalErr" style="display:none; background:#fee2e2; border:1px solid #f87171; border-radius:8px; padding:10px 12px; margin-bottom:14px; font-size:13px; color:#991b1b;"></div>

            {{-- Action Buttons --}}
            <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;">
                <button type="button" class="acc-btn acc-btn--ghost" onclick="accClosePhoneConfirmModal(true)" style="padding:9px 18px; font-size:13.5px;">
                    Kiểm tra lại / Đổi số khác
                </button>
                <button type="button" id="accBtnDoConfirmPhone" class="acc-btn" onclick="accDoVerifyPhoneOtp()" style="padding:9px 20px; font-size:13.5px; background:linear-gradient(135deg, #ea580c 0%, #c2410c 100%); border:none; box-shadow:0 4px 12px rgba(234,88,12,0.35);">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Xác nhận đổi ngay
                </button>
            </div>
        </div>
    </div>
</div>
