{{--
    Trang Nạp Thẻ (napthe.html). Nhận từ Frontend\DepositController@create:
      $packages : Deposit::packages() — gói nạp cấu hình trong admin (setting deposit_packages) [amount => VND, point => K Point]
--}}
@extends('layouts.frontend')

@section('title', 'Nạp Thẻ - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))
@section('body-class', 'bg-detail')

@push('styles')
<style>
    /* Khung nạp: max-width theo px thay vì vw thuần — 56vw co lại còn ~210px trên
       điện thoại 375px, quá chật để bấm. width:94% + cap px vừa rộng vừa co giãn tốt. */
    .napthe-panel { max-width: 900px; width: 94%; margin: 2vw auto 0; box-sizing: border-box; }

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
                @auth
                    <a href="{{ route('account.knb.page') }}" class="btn-knb-link">🪙 Đổi KNB</a>
                @endauth
            </p>

            @if (session('error'))
                <p style="color:#c00; font-size:.9vw; margin-bottom:.8vw;">{{ session('error') }}</p>
            @endif

            @auth
                <form method="POST" action="{{ route('deposit.store') }}" id="vnpay-form">
                    @csrf

                    {{-- Gói nạp cố định --}}
                    <div class="pkg-grid">
                        @foreach ($packages as $pkg)
                            <button type="button"
                                class="pkg-btn"
                                data-amount="{{ $pkg['amount'] }}"
                                data-point="{{ $pkg['point'] }}">
                                <img class="knb-icon" src="{{ $fe('images/icon_kpoint.png') }}" alt="">
                                <div class="pkg-point">{{ number_format($pkg['point']) }} KPoint</div>
                                <div class="pkg-price">{{ number_format($pkg['amount']) }} VND</div>
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="amount" id="selected-amount" required>

                    @error('amount')
                        <p style="color:#c00; font-size:.85vw; margin:.8vw 0 0;">{{ $message }}</p>
                    @enderror

                    <button type="submit" id="vnpay-submit" disabled
                            style="width:100%; margin-top:1vw; padding:.6vw; background:linear-gradient(180deg,#e8b04a,#c07820); border:none; border-radius:8px; color:#fff; font-weight:700; font-size:1vw; cursor:pointer; letter-spacing:.05em; opacity:.5;">
                        🔐 Thanh Toán VNPay
                    </button>
                </form>
            @else
                <p style="font-size:.95vw; color:#703D00; text-align:center; padding:1vw 0;">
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

        document.querySelectorAll('.pkg-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.pkg-btn').forEach(function (b) {
                    b.classList.remove('selected');
                });
                btn.classList.add('selected');

                if (selectedAmount) selectedAmount.value = btn.getAttribute('data-amount');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '1';
                }
            });
        });
    });
})();
</script>
@endpush
