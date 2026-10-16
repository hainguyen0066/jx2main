{{--
    Modal Giải kẹt nhân vật (Kick acc GameServer v2)
    Xử lý: "Tài khoản đang sử dụng", "Đang đăng nhập ở nơi khác"
    Miễn phí (0 KPoint). 1-Click trực tiếp.
    - Cooldown 5 phút (300s) giữa mỗi lần
    - Tối đa 10 lượt/ngày theo tài khoản
--}}
<div id="modalKickAccount" class="acc-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="modalKickTitle"
     data-initial-cooldown="{{ $kickCooldownRemaining ?? 0 }}"
     data-today-count="{{ $kickTodayCount ?? 0 }}"
     data-daily-limit="{{ $kickDailyLimit ?? 10 }}"
     data-ip-banned="{{ $kickIpBannedRemaining ?? 0 }}"
     data-ip-cooldown="{{ $kickIpCooldownRemaining ?? 0 }}">
    <div class="acc-modal-card">
        {{-- Header --}}
        <div class="acc-modal-header">
            <div class="acc-modal-header__title">
                <div class="acc-modal-header__icon">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </div>
                <div>
                    <h3 id="modalKickTitle">Giải kẹt nhân vật</h3>
                    <p>Xử lý "Tài khoản đang sử dụng", "Đang đăng nhập ở nơi khác"</p>
                </div>
            </div>
            <button type="button" class="acc-modal-close" onclick="accCloseKickModal()" aria-label="Đóng">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="acc-modal-body">
            {{-- Account info summary --}}
            <div class="acc-kick-info-card">
                <div class="acc-kick-info-row">
                    <span class="acc-kick-info-label">Tài khoản game:</span>
                    <strong class="acc-kick-info-val">{{ ($user ?? auth()->user())?->username }}</strong>
                </div>
                <div class="acc-kick-info-row">
                    <span class="acc-kick-info-label">Chi phí thực hiện:</span>
                    <span class="acc-kick-badge acc-kick-badge--free">0 KPoint · Miễn phí</span>
                </div>
                <div class="acc-kick-info-row">
                    <span class="acc-kick-info-label">Lượt giải kẹt hôm nay:</span>
                    <span class="acc-kick-info-val">
                        <strong id="accKickTodayCountVal" style="color:#c2410c;">{{ $kickTodayCount ?? 0 }}</strong> / {{ $kickDailyLimit ?? 10 }} lượt
                    </span>
                </div>
            </div>

            {{-- Thông báo hướng dẫn --}}
            <div id="accKickNotice" class="acc-kick-notice">
                <div style="font-weight:600;color:#9a3412;margin-bottom:6px;display:flex;align-items:center;gap:6px;font-size:13.5px;">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Khi nào cần dùng tính năng này?
                </div>
                <p style="margin:0;line-height:1.55;font-size:13px;color:#475569;">
                    Dành riêng khi vào game bị thông báo lỗi: <strong style="color:#b91c1c;">"Tài khoản đang sử dụng"</strong> hoặc <strong style="color:#b91c1c;">"Đang đăng nhập ở nơi khác"</strong> do nhân vật bị treo kết nối trên máy chủ game. Hệ thống sẽ gửi lệnh ngắt kết nối an toàn để bạn đăng nhập lại game bình thường.
                </p>
                <div style="margin-top:8px;font-size:12px;color:#78350f;background:#fffbeb;padding:6px 10px;border-radius:6px;border:1px solid #fef3c7;display:flex;align-items:center;gap:6px;">
                    <span>⏱</span>
                    <span>Bạn có thể giải kẹt tối đa <strong>10 lượt / ngày</strong> (thời gian chờ giữa 2 lần giải kẹt là <strong>5 phút</strong>).</span>
                </div>
            </div>

            {{-- Banner cảnh báo tạm dừng thao tác mạng --}}
            <div id="accKickIpBannedBanner" class="acc-kick-alert acc-kick-alert--danger" style="{{ ($kickIpBannedRemaining ?? 0) > 0 ? '' : 'display:none;' }}margin-top:12px;text-align:center;">
                <span>⛔ Thao tác từ địa chỉ mạng của bạn đang tạm dừng trong <strong><span id="accKickIpBannedMinsVal">{{ max(1, (int) ceil(($kickIpBannedRemaining ?? 3600) / 60)) }}</span> phút</strong> do gửi yêu cầu quá nhanh. Vui lòng liên hệ BQT nếu bạn cần hỗ trợ gấp.</span>
            </div>

            {{-- Banner hết lượt giải kẹt trong ngày --}}
            <div id="accKickDailyLimitBanner" class="acc-kick-alert acc-kick-alert--danger" style="{{ ($kickTodayCount ?? 0) >= ($kickDailyLimit ?? 10) && ($kickIpBannedRemaining ?? 0) <= 0 ? '' : 'display:none;' }}margin-top:12px;text-align:center;">
                <span>⚠️ Bạn đã sử dụng hết <strong>{{ $kickDailyLimit ?? 10 }}/{{ $kickDailyLimit ?? 10 }} lượt</strong> giải kẹt trong ngày. Vui lòng thử lại vào ngày mai hoặc liên hệ BQT nếu vẫn gặp sự cố.</span>
            </div>

            {{-- Popup Cooldown: chỉ hiển thị khi người chơi bấm nút Giải kẹt tiếp trong thời gian chờ 5 phút --}}
            <div id="accKickCooldownDialog" style="display:none;position:absolute;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);z-index:90;border-radius:16px;align-items:center;justify-content:center;padding:20px;">
                <div style="background:#ffffff;border-radius:14px;padding:22px 20px;text-align:center;box-shadow:0 15px 35px rgba(0,0,0,0.25);max-width:340px;width:100%;border:1px solid #fed7aa;">
                    <div style="width:48px;height:48px;background:#fff7ed;color:#ea580c;border:2px solid #fed7aa;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:24px;">⏳</div>
                    <h4 style="margin:0 0 8px;font-size:16px;font-weight:700;color:#9a3412;">Chưa thể giải kẹt tiếp</h4>
                    <p style="margin:0 0 10px;font-size:13.5px;color:#475569;line-height:1.5;">
                        Vui lòng đợi thêm <strong id="accKickCooldownDialogTime" style="color:#c2410c;font-size:15px;font-family:monospace;letter-spacing:1px;">05:00</strong> trước khi bấm giải kẹt lần tiếp theo.
                    </p>
                    <div style="margin:0 0 16px;font-size:12px;color:#15803d;background:#f0fdf4;padding:8px 10px;border-radius:6px;border:1px solid #bbf7d0;line-height:1.45;">
                        ✔ Bạn đã có thể đăng nhập lại vào game sau 1 phút kể từ lần giải kẹt trước.
                    </div>
                    <button type="button" class="acc-btn acc-btn--kick-confirm" style="width:100%;padding:9px 16px;font-size:13.5px;" onclick="accCloseCooldownDialog()">Đã hiểu</button>
                </div>
            </div>

            {{-- Nút bấm hành động --}}
            <div id="accKickActionArea" class="acc-modal-actions" style="margin-top:18px;">
                <button type="button" id="btnKickSubmit" class="acc-btn acc-btn--kick-confirm" onclick="accSubmitKick()"
                        {{ ($kickTodayCount ?? 0) >= ($kickDailyLimit ?? 10) || ($kickIpBannedRemaining ?? 0) > 0 ? 'disabled' : '' }}>
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="margin-right:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Xác nhận giải kẹt ngay
                </button>
                <button type="button" class="acc-btn acc-btn--ghost" onclick="accCloseKickModal()">Đóng</button>
            </div>
            <div id="accKickErrArea" class="acc-kick-err" style="display:none;margin-top:12px;"></div>

            {{-- Trạng thái loading --}}
            <div id="accKickLoading" class="acc-kick-loading" style="display:none;">
                <div class="acc-kick-spinner"></div>
                <p id="accKickLoadingMsg">Đang gửi lệnh ngắt kết nối tới GameServer...</p>
            </div>

            {{-- Kết quả cuối cùng --}}
            <div id="accKickResult" class="acc-kick-result" style="display:none;">
                <div id="accKickResultIcon" class="acc-kick-result__icon"></div>
                <h4 id="accKickResultTitle" class="acc-kick-result__title"></h4>
                <p id="accKickResultDesc" class="acc-kick-result__desc"></p>
                <div style="margin-top:18px;display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                    <button type="button" class="acc-btn acc-btn--ghost" onclick="accCloseKickModal()">Đóng</button>
                    <a href="{{ route('account.kick.history') }}" class="acc-btn acc-btn--sm" style="display:inline-flex;align-items:center;text-decoration:none;">Xem lịch sử &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* CSS cho Modal Giải kẹt tài khoản */
.acc-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 10000;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    animation: accFadeIn 0.2s ease;
}
@keyframes accFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.acc-modal-card {
    background: #ffffff;
    border-radius: 16px;
    max-width: 480px;
    width: 100%;
    box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35);
    border: 1px solid rgba(229, 231, 235, 0.8);
    overflow: hidden;
    position: relative;
    animation: accSlideUp 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes accSlideUp {
    from { opacity: 0; transform: translateY(16px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.acc-modal-header {
    background: linear-gradient(135deg, #fff7ed 0%, #fef3c7 100%);
    border-bottom: 1px solid #fed7aa;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.acc-modal-header__title {
    display: flex;
    align-items: center;
    gap: 12px;
}
.acc-modal-header__icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f97316;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(249, 115, 22, 0.3);
}
.acc-modal-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #7c2d12;
    line-height: 1.3;
}
.acc-modal-header p {
    margin: 2px 0 0;
    font-size: 12px;
    color: #9a3412;
}
.acc-modal-close {
    background: transparent;
    border: none;
    cursor: pointer;
    color: #9a3412;
    padding: 6px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease;
}
.acc-modal-close:hover {
    background: rgba(234, 88, 12, 0.15);
}
.acc-modal-body {
    padding: 22px 24px;
}
.acc-kick-info-card {
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.acc-kick-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13.5px;
}
.acc-kick-info-label {
    color: #6b7280;
    font-weight: 500;
}
.acc-kick-info-val {
    color: #111827;
}
.acc-kick-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
}
.acc-kick-badge--free {
    background: #dcfce7;
    color: #15803d;
}
.acc-kick-notice {
    background: #fff7ed;
    border: 1px solid #ffedd5;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 14px;
}
.acc-kick-alert {
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 13px;
    line-height: 1.5;
}
.acc-kick-alert--warn {
    background: #fffbeb;
    border: 1px solid #fef3c7;
    color: #92400e;
}
.acc-kick-alert--danger {
    background: #fef2f2;
    border: 1px solid #fee2e2;
    color: #991b1b;
}
.acc-kick-err {
    margin-top: 10px;
    color: #dc2626;
    font-size: 12.5px;
    font-weight: 500;
    text-align: center;
    padding: 6px 10px;
    background: #fef2f2;
    border-radius: 6px;
    border: 1px solid #fee2e2;
}
.acc-modal-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
}
.acc-btn--kick-confirm {
    background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600 !important;
    padding: 10px 24px !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(234, 88, 12, 0.35) !important;
    display: inline-flex !important;
    align-items: center !important;
    cursor: pointer !important;
}
.acc-btn--kick-confirm:hover {
    opacity: 0.92;
}
.acc-btn--kick-confirm:disabled {
    opacity: 0.6;
    cursor: not-allowed !important;
}
.acc-kick-loading {
    text-align: center;
    padding: 30px 16px;
}
.acc-kick-spinner {
    width: 38px;
    height: 38px;
    border: 3.5px solid #fed7aa;
    border-top-color: #ea580c;
    border-radius: 50%;
    margin: 0 auto 14px;
    animation: accSpin 0.8s linear infinite;
}
@keyframes accSpin {
    to { transform: rotate(360deg); }
}
.acc-kick-loading p {
    margin: 0;
    color: #4b5563;
    font-size: 14px;
    font-weight: 500;
}
.acc-kick-result {
    text-align: center;
    padding: 16px 8px;
    animation: accFadeIn 0.25s ease;
}
.acc-kick-result__icon {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    margin: 0 auto 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.acc-kick-result__title {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 700;
    color: #111827;
}
.acc-kick-result__desc {
    margin: 0;
    font-size: 13.5px;
    color: #4b5563;
    line-height: 1.5;
}
</style>

<script>
(function() {
    var kickCooldownInterval = null;
    var kickCooldownRemainingSeconds = 0;
    var kickTodayCount = 0;
    var kickDailyLimit = 5;
    var kickIpBannedRemaining = 0;

    var modalRoot = document.getElementById('modalKickAccount');
    if (modalRoot) {
        var initCooldown = parseInt(modalRoot.getAttribute('data-initial-cooldown') || '0', 10);
        var ipCooldown = parseInt(modalRoot.getAttribute('data-ip-cooldown') || '0', 10);
        kickCooldownRemainingSeconds = Math.max(initCooldown, ipCooldown);

        kickTodayCount = parseInt(modalRoot.getAttribute('data-today-count') || '0', 10);
        kickDailyLimit = parseInt(modalRoot.getAttribute('data-daily-limit') || '5', 10);
        kickIpBannedRemaining = parseInt(modalRoot.getAttribute('data-ip-banned') || '0', 10);
    }

    function formatTime(seconds) {
        var m = Math.floor(seconds / 60);
        var s = seconds % 60;
        return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }

    function startKickCooldown(seconds) {
        if (!seconds || seconds <= 0) return;
        kickCooldownRemainingSeconds = seconds;

        if (kickCooldownInterval) clearInterval(kickCooldownInterval);
        kickCooldownInterval = setInterval(function() {
            kickCooldownRemainingSeconds--;
            var dialogTime = document.getElementById('accKickCooldownDialogTime');
            if (dialogTime) dialogTime.textContent = formatTime(Math.max(0, kickCooldownRemainingSeconds));

            if (kickCooldownRemainingSeconds <= 0) {
                clearInterval(kickCooldownInterval);
                kickCooldownInterval = null;
                accCloseCooldownDialog();
            }
        }, 1000);
    }

    window.accShowCooldownDialog = function(seconds) {
        var dialog = document.getElementById('accKickCooldownDialog');
        var dialogTime = document.getElementById('accKickCooldownDialogTime');
        if (dialogTime) dialogTime.textContent = formatTime(seconds);
        if (dialog) dialog.style.display = 'flex';
    };

    window.accCloseCooldownDialog = function() {
        var dialog = document.getElementById('accKickCooldownDialog');
        if (dialog) dialog.style.display = 'none';
    };

    window.accOpenKickModal = function() {
        var modal = document.getElementById('modalKickAccount');
        if (!modal) return;

        var sidebar = document.getElementById('accSidebar');
        var overlay = document.getElementById('accOverlay');
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');

        modal.style.display = 'flex';
        accResetKickState();

        if (kickIpBannedRemaining > 0) {
            var ipBanBanner = document.getElementById('accKickIpBannedBanner');
            var btnSubmit = document.getElementById('btnKickSubmit');
            if (ipBanBanner) ipBanBanner.style.display = 'block';
            if (btnSubmit) btnSubmit.disabled = true;
            return;
        }

        if (kickCooldownRemainingSeconds > 0) {
            startKickCooldown(kickCooldownRemainingSeconds);
        }
    };

    window.accCloseKickModal = function() {
        var modal = document.getElementById('modalKickAccount');
        if (!modal) return;
        accCloseCooldownDialog();
        modal.style.display = 'none';
    };

    // Đóng khi click ngoài card
    document.addEventListener('click', function(e) {
        var modal = document.getElementById('modalKickAccount');
        if (modal && e.target === modal) {
            accCloseKickModal();
        }
    });

    // Đóng khi bấm Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            accCloseKickModal();
        }
    });

    function accResetKickState() {
        var actionArea = document.getElementById('accKickActionArea');
        var loading = document.getElementById('accKickLoading');
        var result = document.getElementById('accKickResult');
        var errArea = document.getElementById('accKickErrArea');
        var notice = document.getElementById('accKickNotice');
        var btnSubmit = document.getElementById('btnKickSubmit');
        var dailyLimitBanner = document.getElementById('accKickDailyLimitBanner');
        var ipBanBanner = document.getElementById('accKickIpBannedBanner');

        accCloseCooldownDialog();

        if (actionArea) actionArea.style.display = 'flex';
        if (notice) notice.style.display = 'block';
        if (loading) loading.style.display = 'none';
        if (result) result.style.display = 'none';
        if (errArea) { errArea.style.display = 'none'; errArea.textContent = ''; }

        if (kickIpBannedRemaining > 0) {
            if (ipBanBanner) ipBanBanner.style.display = 'block';
            if (btnSubmit) btnSubmit.disabled = true;
            return;
        } else if (ipBanBanner) {
            ipBanBanner.style.display = 'none';
        }

        if (kickTodayCount >= kickDailyLimit) {
            if (dailyLimitBanner) dailyLimitBanner.style.display = 'block';
            if (btnSubmit) btnSubmit.disabled = true;
        } else {
            if (dailyLimitBanner) dailyLimitBanner.style.display = 'none';
            if (btnSubmit) {
                btnSubmit.disabled = false;
            }
        }
    }

    window.accSubmitKick = function() {
        var btnSubmit = document.getElementById('btnKickSubmit');
        var actionArea = document.getElementById('accKickActionArea');
        var loading = document.getElementById('accKickLoading');
        var resultBox = document.getElementById('accKickResult');
        var resultIcon = document.getElementById('accKickResultIcon');
        var resultTitle = document.getElementById('accKickResultTitle');
        var resultDesc = document.getElementById('accKickResultDesc');
        var errArea = document.getElementById('accKickErrArea');
        var notice = document.getElementById('accKickNotice');
        var dailyLimitBanner = document.getElementById('accKickDailyLimitBanner');
        var ipBanBanner = document.getElementById('accKickIpBannedBanner');
        var todayCountEl = document.getElementById('accKickTodayCountVal');

        if (kickIpBannedRemaining > 0) {
            if (errArea) {
                errArea.textContent = 'Thao tác tạm thời bị giới hạn. Vui lòng liên hệ BQT để được hỗ trợ.';
                errArea.style.display = 'block';
            }
            return;
        }

        if (kickTodayCount >= kickDailyLimit) {
            if (errArea) {
                errArea.textContent = 'Bạn đã đạt giới hạn ' + kickDailyLimit + ' lần giải kẹt trong ngày. Vui lòng thử lại vào ngày mai.';
                errArea.style.display = 'block';
            }
            return;
        }

        // Nếu đang trong thời gian chờ 5 phút giữa 2 lần kick -> hiển thị popup thông báo
        if (kickCooldownRemainingSeconds > 0) {
            accShowCooldownDialog(kickCooldownRemainingSeconds);
            return;
        }

        if (btnSubmit) btnSubmit.disabled = true;
        if (actionArea) actionArea.style.display = 'none';
        if (errArea) { errArea.style.display = 'none'; errArea.textContent = ''; }
        if (loading) loading.style.display = 'block';

        var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var url = window.ACC_KICK_EXECUTE_URL || '{{ route("account.kick.execute") }}';

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({})
        })
        .then(function(res) {
            return res.json().then(function(data) {
                return { status: res.status, data: data };
            });
        })
        .then(function(res) {
            if (loading) loading.style.display = 'none';

            if (res.data.today_count !== undefined) {
                kickTodayCount = res.data.today_count;
                if (todayCountEl) todayCountEl.textContent = kickTodayCount;
            }

            // Kích hoạt cooldown 10 phút chống spam
            if (res.data.cooldown) {
                startKickCooldown(res.data.cooldown);
            }

            if (res.data.success) {
                if (notice) notice.style.display = 'none';
                if (resultBox) resultBox.style.display = 'block';
                if (resultIcon) {
                    resultIcon.innerHTML = '<svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="#16a34a" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
                    resultIcon.style.background = '#dcfce7';
                }
                if (resultTitle) {
                    resultTitle.textContent = 'Giải kẹt thành công!';
                    resultTitle.style.color = '#15803d';
                }
                if (resultDesc) {
                    resultDesc.textContent = res.data.message || 'Đã kick acc thành công, vui lòng đợi 1 phút rồi login lại.';
                }
            } else {
                // IP bị Auto-Ban
                if (res.data.ip_banned) {
                    kickIpBannedRemaining = res.data.remaining || 3600;
                    if (actionArea) actionArea.style.display = 'flex';
                    if (ipBanBanner) ipBanBanner.style.display = 'block';
                    var minsValEl = document.getElementById('accKickIpBannedMinsVal');
                    if (minsValEl) minsValEl.textContent = Math.max(1, Math.ceil(kickIpBannedRemaining / 60));
                    if (btnSubmit) btnSubmit.disabled = true;
                    if (errArea) {
                        errArea.textContent = res.data.message;
                        errArea.style.display = 'block';
                    }
                    return;
                }

                // Đạt giới hạn ngày
                if (res.data.daily_limit) {
                    if (actionArea) actionArea.style.display = 'flex';
                    if (dailyLimitBanner) dailyLimitBanner.style.display = 'block';
                    if (btnSubmit) btnSubmit.disabled = true;
                    if (errArea) {
                        errArea.textContent = res.data.message;
                        errArea.style.display = 'block';
                    }
                    return;
                }

                // Dính cooldown từ server
                if (res.status === 429 && res.data.remaining) {
                    startKickCooldown(res.data.remaining);
                    if (actionArea) actionArea.style.display = 'flex';
                    accShowCooldownDialog(res.data.remaining);
                    return;
                }

                // Kết quả từ GameServer (not_online, server_error...)
                if (notice) notice.style.display = 'none';
                if (resultBox) resultBox.style.display = 'block';
                if (resultIcon) {
                    resultIcon.innerHTML = '<svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="#dc2626" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
                    resultIcon.style.background = '#fee2e2';
                }
                if (resultTitle) {
                    resultTitle.textContent = 'Thông báo máy chủ game';
                    resultTitle.style.color = '#b91c1c';
                }
                if (resultDesc) {
                    resultDesc.textContent = res.data.message || 'Không thể thực hiện giải kẹt lúc này.';
                }
            }
        })
        .catch(function(err) {
            if (loading) loading.style.display = 'none';
            if (actionArea) actionArea.style.display = 'flex';
            if (btnSubmit) btnSubmit.disabled = false;
            if (errArea) {
                errArea.textContent = 'Lỗi kết nối khi gửi yêu cầu tới máy chủ, vui lòng thử lại.';
                errArea.style.display = 'block';
            }
        });
    };
})();
</script>
