{{--
    Trang Nạp Thẻ (napthe.html). Nhận từ Frontend\DepositController@create:
      $packages      : Deposit::packages() — gói nạp cấu hình trong admin (setting deposit_packages) [amount => VND, point => K Point]
      $balance       : số dư KPoint (users.xu_balance) của người đang đăng nhập, 0 nếu là khách
      $exchangeable  : DepositAdvisor::exchangeable($balance) — KNB đổi được ngay (ghép các mốc)
      $largestTier   : mốc đổi lớn nhất đang đủ (null nếu chưa đủ mốc nhỏ nhất)
      $suggestion    : gói nhỏ nhất đưa số dư tới mốc đổi kế tiếp (null nếu đã đủ mốc lớn nhất / khách)
      $tiers         : các mốc đổi KNB (= KPoint của các gói), dùng cho phần xem trước bằng JS
      $popularAmount : gói có nhiều giao dịch thành công nhất 90 ngày (nhãn "Phổ biến nhất"), null nếu chưa đủ dữ liệu
--}}
@extends('layouts.frontend')

@section('title', 'Nạp Thẻ - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))
@section('body-class', 'bg-detail')

@push('styles')
<style>
    /* Khung nạp: max-width theo px thay vì vw thuần — 56vw co lại còn ~210px trên
       điện thoại 375px, quá chật để bấm. width:75% + cap px vừa rộng vừa co giãn tốt. */
    .napthe-panel { max-width: 900px; width: 75%; margin: 2vw auto 0; box-sizing: border-box; }
    /* Desktop: khung giấy (bg-detail-ct.jpg giãn 100% ngang) chỉ rộng ~60vw => không cho khung nạp rộng hơn
       khung hướng dẫn phía trên (56vw), tránh tràn ra ngoài viền giấy ở màn hình ~1000-1400px. */
    @media (min-width: 1001px) {
        .napthe-panel { width: 56vw; }
    }

    .napthe-panel-header {
        font-weight: 700; color: #703D00; margin-bottom: 1rem;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem;
        font-size: clamp(16px, 1.1vw, 20px);
    }

    .btn-knb-link {
        padding: .55rem 1.2rem; background: linear-gradient(180deg,#f6d47a,#c8913a);
        border: 1.5px solid #a66d1e; border-radius: 20px; cursor: pointer;
        font-size: clamp(13px, .85vw, 16px); color: #4a1e00; font-weight: 700;
        text-decoration: none; white-space: nowrap;
    }

    .pkg-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: clamp(10px, .8vw, 16px);
    }
    .pkg-btn {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .4rem;
        min-height: 112px;
        padding: clamp(12px, 1vw, 18px) clamp(8px, .6vw, 14px);
        background: #FFFCED; border: 1.5px solid #E9B164; border-radius: 12px;
        cursor: pointer; text-align: center;
    }
    .pkg-btn:hover { border-color: #c8913a; }
    .pkg-btn .pkg-icon { width: clamp(32px, 2.6vw, 46px); height: clamp(32px, 2.6vw, 46px); }
    .pkg-btn .pkg-point { font-weight: 700; font-size: clamp(13px, .95vw, 17px); color: #4a1e00; }
    .pkg-btn .pkg-price { font-size: clamp(11px, .8vw, 14px); color: #703D00; }
    .pkg-btn.selected { background: #f6d47a; border-color: #a66d1e; box-shadow: 0 0 0 2px #c8913a inset; }

    #vnpay-submit { font-size: clamp(14px, 1vw, 18px) !important; padding: clamp(12px, .8vw, 16px) !important; }

    @media (max-width: 480px) {
        .pkg-grid { grid-template-columns: repeat(2, 1fr); }
    }

    /* ---- Ví KPoint + gợi ý nạp (chỉ khi đã đăng nhập) ---- */
    .nt-wallet { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin: 0 0 14px; padding: 14px 16px;
        background: linear-gradient(135deg, #fff8ec 0%, #fcebc8 100%); border: 1.5px solid #e2b765; border-left: 5px solid #c8913a;
        border-radius: 12px; text-align: left; }
    .nt-wallet__icon { width: 46px; height: 46px; flex-shrink: 0; object-fit: contain; filter: drop-shadow(0 2px 3px rgba(0,0,0,.25)); }
    .nt-wallet__info { flex: 1; min-width: 180px; }
    .nt-wallet__label { font-size: 12px; font-weight: 700; color: #8a5a1f; text-transform: uppercase; letter-spacing: .05em; }
    .nt-wallet__amount { font-size: 26px; font-weight: 800; color: #703D00; line-height: 1.15; }
    .nt-wallet__amount small { font-size: 13px; color: #9a6a2a; margin-left: 4px; }
    .nt-wallet__hint { font-size: 13px; color: #7a5226; margin-top: 2px; line-height: 1.5; }
    .nt-wallet__hint b { color: #4a1e00; }
    .nt-wallet__knb { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 20px;
        background: linear-gradient(180deg, #f6d47a, #c8913a); border: 1.5px solid #a66d1e; color: #4a1e00; font-weight: 700;
        font-size: 14px; text-decoration: none; white-space: nowrap; }
    .nt-wallet__knb img { width: 22px; height: 22px; }

    .nt-tip { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0 0 16px; padding: 12px 14px; border-radius: 12px;
        text-align: left; background: rgba(34,168,96,.08); border: 1.5px dashed rgba(34,168,96,.45); }
    .nt-tip__icon { font-size: 22px; line-height: 1; }
    .nt-tip__text { flex: 1; min-width: 220px; font-size: 14px; color: #1f5a35; line-height: 1.5; }
    .nt-tip__text b { color: #14532d; }
    .nt-tip__btn { padding: 8px 14px; border-radius: 8px; background: #1f8a4c; color: #fff; font-weight: 700; font-size: 13px;
        border: 0; cursor: pointer; white-space: nowrap; text-decoration: none; }

    .pkg-btn { position: relative; }
    .pkg-tag { position: absolute; top: -9px; left: 50%; transform: translateX(-50%); padding: 2px 9px; border-radius: 999px;
        font-size: 11px; font-weight: 800; white-space: nowrap; letter-spacing: .02em; box-shadow: 0 2px 5px rgba(0,0,0,.15); }
    .pkg-tag--tip { background: #1f8a4c; color: #fff; }
    .pkg-tag--hot { background: linear-gradient(90deg, #d9541d, #9a3118); color: #fff; }
    .pkg-btn .pkg-knb { font-size: clamp(11px, .75vw, 13px); color: #8a5a1f; margin-top: -2px; }

    .nt-preview { margin-top: 14px; padding: 12px 14px; border-radius: 10px; background: #fffcf0; border: 1.5px solid #e9b164;
        text-align: left; font-size: 14px; color: #4a1e00; display: flex; flex-wrap: wrap; gap: 6px 18px; align-items: center; }
    .nt-preview[hidden] { display: none; }
    .nt-preview__row { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .nt-preview__row img { width: 20px; height: 20px; }
    .nt-preview strong { color: #703D00; font-size: 15px; }
    .nt-preview .nt-arrow { color: #c8913a; font-weight: 800; }

    .napthe-guest-msg {
        font-size: .95vw;
        color: #703D00;
        text-align: center;
        padding: 1vw 0;
    }

    @media (max-width: 1000px) {
        .napthe-guest-msg {
            font-size: 3vw;
            padding: 2vw 0;
        }
    }

    @media (max-width: 480px) {
        .nt-wallet__amount { font-size: 22px; }
        .nt-wallet__knb { width: 100%; justify-content: center; }
        .nt-tip__btn { width: 100%; text-align: center; }
    }
</style>
@endpush

@section('content')
    @php $fe = fn (string $path) => asset('frontend/assets/' . $path); @endphp

    <div class="logo-mb pc"><img src="{{ $fe('images/logo-large.png') }}"></div>
    <div class="label18"><img src="{{ $fe('images/label18.png') }}"></div>

    <div class="">
        <div class="title">
            <h3>THÔNG TIN NẠP THẺ</h3>
           
        </div>
		<div class="subtitle"><h4>Hướng dẫn Nạp Thẻ Tự Động</h4></div>
        {{-- VNPay payment form --}}
		
		<div class="nap-the-box" style="text-align:left">
			<x-block name="block_napthe_huongdan" />
		</div>
		
        <div class="nap-the-box napthe-panel">
            <p class="napthe-panel-header">
                <span>💳 Thanh Toán Qua VNPay</span>
            </p>

            @if (session('error'))
                <p style="color:#c00; font-size:.9vw; margin-bottom:.8vw;">{{ session('error') }}</p>
            @endif

            @auth
                @php
                    $vn = fn (int $n) => number_format($n, 0, ',', '.');
                    $knb = fn (int $points) => \App\Support\DepositAdvisor::knbFor($points);
                    $suggestedAmount = $suggestion['package']['amount'] ?? null;
                @endphp

                {{-- Ví KPoint --}}
                <div class="nt-wallet">
                    <img class="nt-wallet__icon" src="{{ $fe('images/icon_kpoint.png') }}" alt="">
                    <div class="nt-wallet__info">
                        <div class="nt-wallet__label">Số dư KPoint của bạn</div>
                        <div class="nt-wallet__amount">{{ $vn($balance) }}<small>KPoint</small></div>
                        <div class="nt-wallet__hint">
                            @if ($exchangeable['knb'] > 0)
                                Đổi được ngay <b>{{ $vn($exchangeable['knb']) }} KNB</b>
                                @if (count($exchangeable['tiers']) === 1)
                                    (mốc {{ $vn($largestTier) }} KPoint)
                                @endif
                            @else
                                Chưa đủ mốc đổi nhỏ nhất ({{ $vn($tiers[0] ?? 0) }} KPoint)
                            @endif
                            · tỉ giá {{ \App\Models\KnbExchange::POINT_PER_KNB }} KPoint = 1 KNB
                        </div>
                    </div>
                    <a class="nt-wallet__knb" href="{{ route('account.knb.page') }}"><img src="{{ $fe('images/knb-icon.png') }}" alt="">Đổi KNB ngay</a>
                </div>

                {{-- Gợi ý: gói nhỏ nhất đưa số dư tới mốc đổi kế tiếp --}}
                @if ($suggestion)
                    <div class="nt-tip">
                        <span class="nt-tip__icon" aria-hidden="true">💡</span>
                        <div class="nt-tip__text">
                            @if ($balance <= 0)
                                Bạn chưa có KPoint. Nạp gói <b>{{ $vn($suggestion['package']['point']) }} KPoint ({{ $vn($suggestion['package']['amount']) }}đ)</b>
                                để đổi mốc <b>{{ $vn($suggestion['target']) }} KPoint → {{ $vn($knb($suggestion['target'])) }} KNB</b> vào game.
                            @else
                                Nạp thêm gói <b>{{ $vn($suggestion['package']['point']) }} KPoint ({{ $vn($suggestion['package']['amount']) }}đ)</b>
                                để có <b>{{ $vn($suggestion['new_balance']) }} KPoint</b> — đủ đổi mốc
                                <b>{{ $vn($suggestion['target']) }} KPoint → {{ $vn($knb($suggestion['target'])) }} KNB</b> vào game.
                            @endif
                        </div>
                        <button type="button" class="nt-tip__btn" data-select-amount="{{ $suggestedAmount }}">Chọn gói này</button>
                    </div>
                @elseif ($exchangeable['knb'] > 0)
                    <div class="nt-tip">
                        <span class="nt-tip__icon" aria-hidden="true">💡</span>
                        <div class="nt-tip__text">Bạn đang đủ đổi <b>{{ $vn($exchangeable['knb']) }} KNB</b> vào game.</div>
                        <a class="nt-tip__btn" href="{{ route('account.knb.page') }}">Đổi KNB ngay</a>
                    </div>
                @endif

                <form method="POST" action="{{ route('deposit.store') }}" id="vnpay-form"
                      data-balance="{{ $balance }}" data-tiers="{{ json_encode($tiers) }}" data-point-per-knb="{{ \App\Models\KnbExchange::POINT_PER_KNB }}">
                    @csrf

                    {{-- Gói nạp cố định --}}
                    <div class="pkg-grid">
                        @foreach ($packages as $pkg)
                            <button type="button"
                                class="pkg-btn {{ $pkg['amount'] === $suggestedAmount ? 'selected' : '' }}"
                                data-amount="{{ $pkg['amount'] }}"
                                data-point="{{ $pkg['point'] }}">
                                @if ($pkg['amount'] === $suggestedAmount)
                                    <span class="pkg-tag pkg-tag--tip">Gợi ý cho bạn</span>
                                @elseif ($pkg['amount'] === $popularAmount)
                                    <span class="pkg-tag pkg-tag--hot">Phổ biến nhất</span>
                                @endif
                                <img class="knb-icon" src="{{ $fe('images/icon_kpoint.png') }}" alt="">
                                <div class="pkg-point">{{ $vn($pkg['point']) }} KPoint</div>
                                <div class="pkg-price">{{ $vn($pkg['amount']) }} VND</div>
                                <div class="pkg-knb">≈ {{ $vn($knb($pkg['point'])) }} KNB</div>
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="amount" id="selected-amount" required value="{{ $suggestedAmount }}">

                    {{-- Xem trước sau khi nạp (script cuối trang điền theo gói đang chọn) --}}
                    <div class="nt-preview" id="nt-preview" hidden>
                        <div class="nt-preview__row"><img src="{{ $fe('images/icon_kpoint.png') }}" alt="">Sau khi nạp: <span id="nt-preview-sum"></span> <span class="nt-arrow">→</span> <strong id="nt-preview-balance"></strong></div>
                        <div class="nt-preview__row"><img src="{{ $fe('images/knb-icon.png') }}" alt="">Đổi được <strong id="nt-preview-knb"></strong> <span id="nt-preview-tiers"></span></div>
                    </div>

                    @error('amount')
                        <p style="color:#c00; font-size:.85vw; margin:.8vw 0 0;">{{ $message }}</p>
                    @enderror

                    <button type="submit" id="vnpay-submit" {{ $suggestedAmount ? '' : 'disabled' }}
                            style="width:100%; margin-top:1vw; padding:.6vw; background:linear-gradient(180deg,#e8b04a,#c07820); border:none; border-radius:8px; color:#fff; font-weight:700; font-size:1vw; cursor:pointer; letter-spacing:.05em; opacity:{{ $suggestedAmount ? '1' : '.5' }};">
                        🔐 Thanh Toán VNPay
                    </button>
                </form>
            @else
                <p class="napthe-guest-msg">
                    Vui lòng <a href="{{ route('login.page') }}" style="font-weight:700;">đăng nhập</a> để nạp Point qua VNPay.
                </p>
            @endauth
        </div>
		
		<!--
        {{-- Bank transfer info (from napthe.html) --}}
        <div class="nap-the-box" style="max-width:56vw; margin:1.5vw auto 0;">
            <p style="font-weight:700; font-size:1.05vw; color:#703D00;">🏦 Nạp Thẻ Qua Chuyển Khoản Ngân Hàng</p>
            <p>Mỗi tài khoản có <strong>1 mã QR riêng biệt</strong>. Vui lòng đăng nhập vào game trước, vào mục Nạp Thẻ để lấy QR của mình. Có thể lưu lại để nạp tự động sau này.</p>
            <p>BQT không chịu trách nhiệm nếu quét sai QR.</p>
            <p>Ngân hàng: <strong>TK 1631888888 – ACB – Phạm Thị Lan Anh</strong></p>
            <p>Cú pháp chuyển khoản thủ công: <strong>NAP VOLAMCTC &lt;tài khoản&gt;</strong></p>
            @auth
                <p>Tài khoản của bạn: <strong style="color:#c0392b;">NAP VOLAMCTC {{ auth()->user()->name }}</strong></p>
            @endauth
            <p>Liên hệ hỗ trợ: <a href="{{ \App\Models\Setting::get('social_fanpage') ?: '#' }}" target="_blank" rel="noopener">Fanpage</a> hoặc hotline <strong>0907918388</strong></p>
        </div>

        {{-- QR + Discount table --}}
        <div class="nap-the-card" style="max-width:56vw; margin:1.5vw auto 0; display:grid; grid-template-columns:1fr 1fr; gap:2vw; padding:1.5vw; background:#FFFCED; border:2px solid #E9B164; border-radius:12px; position:relative; box-sizing:border-box;">
            {{-- Left: QR --}}
            <div style="text-align:center;">
                <p style="font-weight:700; color:#703D00; margin-bottom:.8vw;">Mã QR Ngân Hàng</p>
                <img src="{{ $fe('images/qr.png') }}" alt="QR Nạp Thẻ" style="max-width:12vw; border-radius:8px; border:1px solid #E9B164;">
                <div style="margin-top:.8vw; font-size:.8vw; color:#4a1e00; line-height:1.6;">
                    <p><strong>Ngân hàng:</strong> ACB</p>
                    <p><strong>Số TK:</strong> 1631888888</p>
                    <p><strong>Tên:</strong> PHẠM THỊ LAN ANH</p>
                    <p style="color:#c0392b;"><strong>Nội dung:</strong>
                        @auth
                            NAP VOLAMCTC {{ auth()->user()->name }}
                        @else
                            NAP VOLAMCTC &lt;tài khoản của bạn&gt;
                        @endauth
                    </p>
                </div>
            </div>

            {{-- Divider --}}
            <div style="position:absolute; left:50%; top:5%; height:90%; width:2px; background:#E9B164; transform:translateX(-50%);"></div>

            {{-- Right: Discount table --}}
            <div>
                <p style="font-weight:700; color:#703D00; margin-bottom:.8vw;">Bảng Ưu Đãi Nạp Thẻ</p>
                <table style="width:100%; font-size:.8vw; border-collapse:collapse; color:#4a1e00;">
                    <thead>
                        <tr style="background:#E9B164;">
                            <th style="padding:.4vw; border:1px solid #c8913a;">Số tiền nạp</th>
                            <th style="padding:.4vw; border:1px solid #c8913a;">Ưu đãi</th>
                            <th style="padding:.4vw; border:1px solid #c8913a;">Ví dụ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding:.4vw; border:1px solid #E9B164;">Dưới 1 triệu</td>
                            <td style="padding:.4vw; border:1px solid #E9B164; text-align:center;">0%</td>
                            <td style="padding:.4vw; border:1px solid #E9B164;">100k = 100 xu</td>
                        </tr>
                        <tr style="background:#FFFCE8;">
                            <td style="padding:.4vw; border:1px solid #E9B164;">1tr – 9.999.000đ</td>
                            <td style="padding:.4vw; border:1px solid #E9B164; text-align:center; color:#27ae60; font-weight:700;">+5%</td>
                            <td style="padding:.4vw; border:1px solid #E9B164;">1tr = 1.050 xu</td>
                        </tr>
                        <tr>
                            <td style="padding:.4vw; border:1px solid #E9B164;">10tr – 99.999.000đ</td>
                            <td style="padding:.4vw; border:1px solid #E9B164; text-align:center; color:#e67e22; font-weight:700;">+10%</td>
                            <td style="padding:.4vw; border:1px solid #E9B164;">10tr = 11.000 xu</td>
                        </tr>
                        <tr style="background:#FFFCE8;">
                            <td style="padding:.4vw; border:1px solid #E9B164;">Từ 100 triệu trở lên</td>
                            <td style="padding:.4vw; border:1px solid #E9B164; text-align:center; color:#c0392b; font-weight:700;">+20%</td>
                            <td style="padding:.4vw; border:1px solid #E9B164;">100tr = 120.000 xu</td>
                        </tr>
                    </tbody>
                </table>
                <p style="font-size:.75vw; color:#703D00; margin-top:.8vw; font-style:italic;">
                    ⚠ Không tự sửa nội dung QR. Sau 1–2 phút nhận xu tại "Võ Lâm Kim Bài" trong game.
                </p>
            </div>
        </div>
		
		-->
    </div>

    <div class="footer-detail"></div>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        var selectedAmount = document.getElementById('selected-amount');
        var submitBtn = document.getElementById('vnpay-submit');
        var form = document.getElementById('vnpay-form');
        var balance = form ? parseInt(form.getAttribute('data-balance') || '0', 10) : 0;
        var tiers = form ? JSON.parse(form.getAttribute('data-tiers') || '[]') : [];
        var perKnb = form ? parseInt(form.getAttribute('data-point-per-knb') || '10', 10) : 10;
        var vn = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

        // Ghép mốc từ lớn tới nhỏ — cùng cách tính với App\Support\DepositAdvisor::exchangeable().
        function exchangeable(points) {
            var left = points, used = [];
            tiers.slice().sort(function (a, b) { return b - a; }).forEach(function (t) {
                while (left >= t) { used.push(t); left -= t; }
            });
            return { knb: Math.floor((points - left) / perKnb), used: used, remainder: left };
        }

        function select(btn) {
            document.querySelectorAll('.pkg-btn').forEach(function (b) { b.classList.remove('selected'); });
            btn.classList.add('selected');

            var amount = parseInt(btn.getAttribute('data-amount'), 10);
            var point = parseInt(btn.getAttribute('data-point'), 10);
            if (selectedAmount) selectedAmount.value = amount;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.textContent = '🔐 Thanh toán ' + vn(amount) + 'đ qua VNPay';
            }

            var preview = document.getElementById('nt-preview');
            if (!preview) return;
            var total = balance + point;
            var ex = exchangeable(total);
            document.getElementById('nt-preview-sum').textContent = vn(balance) + ' + ' + vn(point);
            document.getElementById('nt-preview-balance').textContent = vn(total) + ' KPoint';
            document.getElementById('nt-preview-knb').textContent = vn(ex.knb) + ' KNB';
            var counts = {};
            ex.used.forEach(function (t) { counts[t] = (counts[t] || 0) + 1; });
            var parts = Object.keys(counts).sort(function (a, b) { return b - a; }).map(function (t) {
                return (counts[t] > 1 ? counts[t] + '×' : '') + vn(t);
            });
            document.getElementById('nt-preview-tiers').textContent = parts.length
                ? '(mốc ' + parts.join(' + ') + (ex.remainder > 0 ? ', dư ' + vn(ex.remainder) + ' KPoint' : '') + ')'
                : '';
            preview.hidden = false;
        }

        document.querySelectorAll('.pkg-btn').forEach(function (btn) {
            btn.addEventListener('click', function () { select(btn); });
        });

        document.querySelectorAll('[data-select-amount]').forEach(function (tip) {
            tip.addEventListener('click', function () {
                var btn = document.querySelector('.pkg-btn[data-amount="' + tip.getAttribute('data-select-amount') + '"]');
                if (btn) { select(btn); btn.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            });
        });

        // Gói gợi ý đã được chọn sẵn khi tải trang: điền luôn phần xem trước.
        var preselected = document.querySelector('.pkg-btn.selected');
        if (preselected) select(preselected);
    });
})();
</script>
@endpush
