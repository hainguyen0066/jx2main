@extends('layouts.account')
@section('title', 'Tài khoản')

@section('content')
@php
    $colors   = ['#7C3AED','#1D4ED8','#059669','#DC2626','#D97706','#0891B2'];
    $char     = strtoupper(substr($user->username ?? $user->name ?? '?', 0, 1));
    $color    = $colors[ord($char) % count($colors)];
    $rank     = \App\Http\Controllers\Frontend\UserAccountController::rankLabel($user->xu_balance ?? 0);
    $phoneMasked = \App\Http\Controllers\Frontend\UserAccountController::maskPhone($user->phone);
    $r        = 36;
    $circ     = round(2 * M_PI * $r, 2);
    $offset   = round($circ - ($circ * $completion / 100), 2);
    $pctColor = $completion >= 80 ? '#22c55e' : ($completion >= 50 ? '#f59e0b' : '#ef4444');
    $genderLabel = match((int)$user->gender){ 1=>'Nam', 2=>'Nữ', default=>'Chưa cập nhật' };
    $kpoint         = (int) ($user->xu_balance ?? 0);
    $pointPerKnb    = \App\Models\KnbExchange::POINT_PER_KNB;
    $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';
@endphp

{{-- User header + completion ring --}}
<div class="acc-card">
    <div class="acc-card__body">
        <div class="acc-user-header">
            <div class="acc-avatar" style="background:{{ $color }}">{{ $char }}</div>
            <div class="acc-userinfo">
                <h3>{{ $user->username ?? $user->name }}</h3>
                <p>Hạng: <strong style="color:#703D00">{{ $rank }}</strong></p>
                <p>Đăng ký: {{ $user->created_at->format('d/m/Y') }}</p>
            </div>
            <div class="acc-rank-badge">
                <svg width="46" height="56" viewBox="0 0 50 60" fill="none">
                    <path d="M25 4L6 14v16c0 10.5 8.1 20.3 19 22.9C36 50.3 44 40.5 44 30V14L25 4z" fill="#C5A028" stroke="#8B6914" stroke-width="1.5"/>
                    <path d="M25 8L9 17v13c0 8.8 6.8 17 16 19.3C34.2 47 41 38.8 41 30V17L25 8z" fill="#D4AF37"/>
                    <path d="M18 26l5 5 9-9" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ $rank }}</span>
            </div>
        </div>
    </div>
    {{-- Ví KPoint: số dư + Nạp KPoint (chỉ khi admin bật nạp) + Đổi KNB --}}
    <div class="acc-wallet">
        <div class="acc-wallet__coin" aria-hidden="true">KP</div>
        <div class="acc-wallet__info">
            <div class="acc-wallet__label">Số dư KPoint</div>
            <div class="acc-wallet__amount">{{ number_format($kpoint, 0, ',', '.') }}<small>KPoint</small></div>
            <div class="acc-wallet__hint">≈ {{ number_format(intdiv($kpoint, $pointPerKnb), 0, ',', '.') }} KNB · tỉ giá {{ $pointPerKnb }} KPoint = 1 KNB</div>
        </div>
        <div class="acc-wallet__actions {{ $depositEnabled ? '' : 'acc-wallet__actions--single' }}">
            @if ($depositEnabled)
                <a href="{{ route('deposit.create') }}" class="acc-wbtn acc-wbtn--primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Nạp KPoint
                </a>
            @endif
            <a href="{{ route('account.knb.page') }}" class="acc-wbtn acc-wbtn--gold">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                Đổi KNB
            </a>
        </div>
    </div>
    <div class="acc-completion">
        <div class="acc-completion__ring">
            <svg width="86" height="86" viewBox="0 0 90 90">
                <circle cx="45" cy="45" r="{{ $r }}" stroke="#e5e7eb" stroke-width="8" fill="none"/>
                <circle id="acc-pct-circle" cx="45" cy="45" r="{{ $r }}" stroke="{{ $pctColor }}" stroke-width="8" fill="none"
                        stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $offset }}"
                        stroke-linecap="round" transform="rotate(-90 45 45)"/>
                <text id="acc-pct-text" x="45" y="50" text-anchor="middle" font-size="14" font-weight="700" fill="{{ $pctColor }}">{{ $completion }}%</text>
            </svg>
        </div>
        <div class="acc-completion__text">
            <h4>Mức độ hoàn thiện thông tin cá nhân</h4>
            <p>Vui lòng cung cấp thông tin cá nhân để hoàn tất xác minh tài khoản theo Nghị Định 147/2024/NĐ-CP.</p>
        </div>
    </div>
</div>

{{-- Profile fields — inline editable --}}
<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Thông tin tài khoản
    </div>

    {{-- USERNAME (read-only) --}}
    <div class="acc-field">
        <div class="acc-field__dot acc-field__dot--ok"></div>
        <div class="acc-field__info">
            <h5>Username</h5>
            <p id="acc-val-username">{{ $user->username }}</p>
        </div>
    </div>

    {{-- HỌ TÊN --}}
    <div class="acc-field acc-field--editable" data-field="name" onclick="accToggleField('name')">
        <div class="acc-field__dot {{ !empty($user->name) ? 'acc-field__dot--ok' : 'acc-field__dot--bad' }}"></div>
        <div class="acc-field__info">
            <h5>Họ Tên</h5>
            <p id="acc-val-name">{{ $user->name ?: 'Chưa có họ tên' }}</p>
        </div>
        <svg class="acc-field__chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
    <div class="acc-field__panel" id="acc-panel-name" style="display:none">
        <div class="acc-inline-panel">
            <div class="acc-inline-label">Nhập họ và tên đầy đủ</div>
            <div class="acc-inline-row">
                <input type="text" id="acc-input-name" class="acc-inline-input"
                       value="{{ $user->name }}" placeholder="Họ và tên" maxlength="100">
            </div>
            <div class="acc-inline-error" id="acc-err-name"></div>
            <div class="acc-inline-actions">
                <button id="acc-save-name" class="acc-btn acc-btn--sm" onclick="accSaveField('name')">Lưu</button>
                <button class="acc-btn acc-btn--ghost acc-btn--sm" onclick="accClosePanel('name')">Hủy</button>
            </div>
        </div>
    </div>

    {{-- NGÀY SINH --}}
    <div class="acc-field acc-field--editable" data-field="birthday" onclick="accToggleField('birthday')">
        <div class="acc-field__dot {{ !empty($user->birthday) ? 'acc-field__dot--ok' : 'acc-field__dot--bad' }}"></div>
        <div class="acc-field__info">
            <h5>Ngày Sinh</h5>
            <p id="acc-val-birthday">{{ $user->birthday ? $user->birthday->format('d/m/Y') : 'Chưa có ngày sinh' }}</p>
        </div>
        <svg class="acc-field__chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
    <div class="acc-field__panel" id="acc-panel-birthday" style="display:none">
        <div class="acc-inline-panel">
            <div class="acc-inline-label">Ngày sinh (phải đủ 18 tuổi trở lên)</div>
            <div class="acc-inline-row">
                <input type="date" id="acc-input-birthday" class="acc-inline-input"
                       value="{{ $user->birthday?->format('Y-m-d') }}"
                       max="{{ now()->subYears(18)->format('Y-m-d') }}">
            </div>
            <div class="acc-inline-error" id="acc-err-birthday"></div>
            <div class="acc-inline-actions">
                <button id="acc-save-birthday" class="acc-btn acc-btn--sm" onclick="accSaveField('birthday')">Lưu</button>
                <button class="acc-btn acc-btn--ghost acc-btn--sm" onclick="accClosePanel('birthday')">Hủy</button>
            </div>
        </div>
    </div>

    {{-- SỐ ĐIỆN THOẠI (OTP flow) --}}
    <div class="acc-field acc-field--editable" data-field="phone" onclick="accToggleField('phone')">
        <div class="acc-field__dot {{ !empty($user->phone) ? 'acc-field__dot--ok' : 'acc-field__dot--bad' }}"></div>
        <div class="acc-field__info">
            <h5>Số điện thoại xác minh</h5>
            <p id="acc-val-phone">{{ $phoneMasked ?: 'Chưa có số điện thoại' }}</p>
        </div>
        <svg class="acc-field__chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
    <div class="acc-field__panel" id="acc-panel-phone" style="display:none">
        <div class="acc-inline-panel">
            {{-- Bước 1: Nhập số mới & bấm gửi OTP --}}
            <div id="acc-phone-s1">
                <div class="acc-inline-label" id="acc-phone-label">
                    {{ !empty($user->phone) ? 'Nhập số điện thoại mới' : 'Nhập số điện thoại để xác minh qua OTP' }}
                </div>
                <p id="acc-phone-hint" style="font-size:13px;color:#6b7280;margin:0 0 8px 0;line-height:1.4;{{ !empty($user->phone) ? '' : 'display:none' }}">
                    Mã OTP xác nhận sẽ được gửi về số hiện tại (<strong id="acc-phone-hint-num">{{ $phoneMasked }}</strong>) qua Zalo.
                </p>
                <div class="acc-inline-row">
                    <input type="tel" id="acc-input-phone" class="acc-inline-input"
                           placeholder="0xxxxxxxxx" maxlength="11">
                    <button id="acc-btn-sendotp" class="acc-btn acc-btn--sm" onclick="accSendPhoneOtp()">Gửi OTP</button>
                </div>
                <div class="acc-inline-error" id="acc-err-phone"></div>
            </div>

            {{-- Bước 2: Nhập mã OTP đã gửi về số cũ để xác nhận đổi sang số mới --}}
            <div id="acc-phone-s2" style="display:none">
                <p class="acc-otp-msg">
                    Mã OTP đã gửi đến <strong id="acc-phone-target">{{ !empty($user->phone) ? $phoneMasked : '' }}</strong> qua Zalo.
                </p>
                <p id="acc-phone-new-preview" style="font-size:13px;color:#4b5563;margin:0 0 10px 0;line-height:1.4;">
                    SĐT mới sẽ đổi: <strong id="acc-phone-new-num" style="color:#c2410c;font-weight:700;"></strong>
                    <button type="button" onclick="accResendOtp()" style="background:none;border:none;padding:0;margin-left:6px;font-size:12px;color:#2563eb;text-decoration:underline;cursor:pointer;">(Đổi số khác)</button>
                </p>
                <div class="acc-inline-row">
                    <input type="text" id="acc-input-otp" class="acc-inline-input"
                           placeholder="Mã OTP 6 số" maxlength="6"
                           style="letter-spacing:4px;text-align:center;max-width:160px"
                           inputmode="numeric">
                    <button id="acc-btn-verify" class="acc-btn acc-btn--sm" onclick="accVerifyPhoneOtp()">
                        {{ !empty($user->phone) ? 'Xác nhận đổi số' : 'Xác minh' }}
                    </button>
                </div>
                <div style="margin-top:8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                    <span id="acc-otp-timer" class="acc-otp-timer"></span>
                    <button id="acc-btn-resend" class="acc-btn acc-btn--ghost acc-btn--sm"
                            style="display:none" onclick="accResendOtp()">Gửi lại</button>
                </div>
                <div class="acc-inline-error" id="acc-err-otp"></div>
            </div>

            <div class="acc-inline-actions" style="margin-top:12px">
                <button class="acc-btn acc-btn--ghost acc-btn--sm" onclick="accClosePanel('phone')">Hủy</button>
            </div>
        </div>
    </div>

    {{-- EMAIL --}}
    <div class="acc-field acc-field--editable" data-field="email" onclick="accToggleField('email')">
        <div class="acc-field__dot {{ !empty($user->email) ? 'acc-field__dot--ok' : 'acc-field__dot--bad' }}"></div>
        <div class="acc-field__info">
            <h5>Email</h5>
            <p id="acc-val-email">{{ $user->email ?: 'Chưa cập nhật' }}</p>
        </div>
        <svg class="acc-field__chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
    <div class="acc-field__panel" id="acc-panel-email" style="display:none">
        <div class="acc-inline-panel">
            <div class="acc-inline-label">Địa chỉ email</div>
            <div class="acc-inline-row">
                <input type="email" id="acc-input-email" class="acc-inline-input"
                       value="{{ $user->email }}" placeholder="example@email.com">
            </div>
            <div class="acc-inline-error" id="acc-err-email"></div>
            <div class="acc-inline-actions">
                <button id="acc-save-email" class="acc-btn acc-btn--sm" onclick="accSaveField('email')">Lưu</button>
                <button class="acc-btn acc-btn--ghost acc-btn--sm" onclick="accClosePanel('email')">Hủy</button>
            </div>
        </div>
    </div>

    {{-- GIỚI TÍNH --}}
    <div class="acc-field acc-field--editable" data-field="gender" onclick="accToggleField('gender')">
        <div class="acc-field__dot {{ !empty($user->gender) ? 'acc-field__dot--ok' : 'acc-field__dot--bad' }}"></div>
        <div class="acc-field__info">
            <h5>Giới tính</h5>
            <p id="acc-val-gender">{{ $genderLabel }}</p>
        </div>
        <svg class="acc-field__chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
    <div class="acc-field__panel" id="acc-panel-gender" style="display:none">
        <div class="acc-inline-panel">
            <div class="acc-inline-label">Chọn giới tính</div>
            <div class="acc-inline-row">
                <select id="acc-input-gender" class="acc-inline-input" style="max-width:200px">
                    <option value="">-- Chọn --</option>
                    <option value="1" {{ $user->gender == 1 ? 'selected' : '' }}>Nam</option>
                    <option value="2" {{ $user->gender == 2 ? 'selected' : '' }}>Nữ</option>
                </select>
            </div>
            <div class="acc-inline-error" id="acc-err-gender"></div>
            <div class="acc-inline-actions">
                <button id="acc-save-gender" class="acc-btn acc-btn--sm" onclick="accSaveField('gender')">Lưu</button>
                <button class="acc-btn acc-btn--ghost acc-btn--sm" onclick="accClosePanel('gender')">Hủy</button>
            </div>
        </div>
    </div>
</div>

{{-- Account menu --}}
<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        Quản lý tài khoản
    </div>
    @php
        $accountLinks = [
            ['route'=>'account.security', 'label'=>'Đăng nhập, mật khẩu và bảo mật',
             'desc'=>'Cài đặt mật khẩu và bảo mật tài khoản', 'color'=>'#fef3c7', 'icolor'=>'#d97706',
             'svg'=>'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
            ['route'=>'account.profile', 'label'=>'Thông tin chi tiết',
             'desc'=>'Cập nhật địa chỉ và thông tin bổ sung', 'color'=>'#e0f2fe', 'icolor'=>'#0284c7',
             'svg'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ['action'=>'kick', 'label'=>'Giải kẹt acc',
             'desc'=>'Xử lý lỗi "Tài khoản đang sử dụng", "Đang đăng nhập ở nơi khác" (Miễn phí)', 'color'=>'#fee2e2', 'icolor'=>'#dc2626',
             'svg'=>'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1'],
            ['route'=>'account.deposits', 'label'=>'Lịch sử nạp',
             'desc'=>'Kiểm tra lịch sử giao dịch nạp xu', 'color'=>'#fce7f3', 'icolor'=>'#db2777',
             'svg'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['route'=>'account.knb.history', 'label'=>'Lịch sử đổi KPoint',
             'desc'=>'Xem các lần đổi KPoint sang KNB trong game', 'color'=>'#fef9c3', 'icolor'=>'#ca8a04',
             'svg'=>'M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5'],
            ['route'=>'account.changes', 'label'=>'Lịch sử thay đổi thông tin',
             'desc'=>'Xem các thay đổi tên, email, số điện thoại, mật khẩu...', 'color'=>'#ede9fe', 'icolor'=>'#7c3aed',
             'svg'=>'M12 6v6l4 2m4-2a8 8 0 11-16 0 8 8 0 0116 0z'],
            ['route'=>'account.giftcode', 'label'=>'Nhận & đổi giftcode',
             'desc'=>'Nhập mã giftcode để nhận phần thưởng', 'color'=>'#dcfce7', 'icolor'=>'#16a34a',
             'svg'=>'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
        ];
    @endphp
    @foreach ($accountLinks as $lnk)
        @if (!empty($lnk['action']) && $lnk['action'] === 'kick')
            <a href="javascript:void(0)" onclick="accOpenKickModal()" class="acc-menu-link">
        @else
            <a href="{{ route($lnk['route']) }}" class="acc-menu-link">
        @endif
            <div class="acc-menu-link__icon" style="background:{{ $lnk['color'] }}">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="{{ $lnk['icolor'] }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $lnk['svg'] }}"/>
                </svg>
            </div>
            <div class="acc-menu-link__info">
                <h5>{{ $lnk['label'] }}</h5>
                <p>{{ $lnk['desc'] }}</p>
            </div>
            <svg class="acc-menu-link__arrow" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    @endforeach
</div>

{{-- Modal Xác nhận đổi số điện thoại --}}
@include('frontend.account._modal_confirm_phone')
@endsection
