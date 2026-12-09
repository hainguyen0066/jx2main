{{--
    Trang Nạp Thẻ (giao diện Tống Liêu Kỳ Truyện). Nhận từ Frontend\DepositController@create:
      $packages, $balance, $exchangeable, $largestTier, $suggestion, $tiers, $popularAmount
--}}
@extends('layouts.jx2', ['jx2Page' => 'payment'])

@section('title', 'Nạp thẻ — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@push('styles')
<style>
    .nt-wallet { display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin:0 0 18px; padding:16px 18px; background:linear-gradient(135deg,#fff8ec,#fcebc8); border:1.5px solid #e2b765; border-left:5px solid #c8913a; border-radius:12px; }
    .nt-wallet__icon { width:44px; height:44px; object-fit:contain; flex-shrink:0; }
    .nt-wallet__info { flex:1; min-width:180px; }
    .nt-wallet__label { font-size:12px; font-weight:700; color:#8a5a1f; text-transform:uppercase; letter-spacing:.05em; }
    .nt-wallet__amount { font-size:24px; font-weight:800; color:#703D00; line-height:1.2; }
    .nt-wallet__amount small { font-size:13px; color:#9a6a2a; margin-left:4px; }
    .nt-wallet__hint { font-size:13px; color:#7a5226; margin-top:2px; }
    .nt-tip { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin:0 0 18px; padding:12px 16px; border-radius:12px; background:rgba(34,168,96,.08); border:1.5px dashed rgba(34,168,96,.45); }
    .nt-tip__text { flex:1; min-width:220px; font-size:14px; color:#1f5a35; }
    .nt-preview { margin-top:16px; padding:12px 14px; border-radius:10px; background:#fffcf0; border:1.5px solid #e9b164; font-size:14px; color:#4a1e00; display:flex; flex-wrap:wrap; gap:8px 18px; align-items:center; }
    .nt-preview[hidden] { display:none; }
    .pkg-tag { display:inline-block; margin-top:4px; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
    .pkg-tag--tip { background:#1f8a4c; color:#fff; }
    .pkg-tag--hot { background:#c0392b; color:#fff; }
</style>
@endpush

@section('content')
    @php
        $fe = fn (string $path) => asset('frontend/assets/' . $path);
        $vn = fn (int $n) => number_format($n, 0, ',', '.');
        $knb = fn (int $pt) => intdiv($pt, max(1, \App\Models\KnbExchange::POINT_PER_KNB));
        $suggestedAmount = $suggestion ? $suggestion['package']['amount'] : ($packages[0]['amount'] ?? '');
        $defaultPkg = collect($packages)->firstWhere('amount', $suggestedAmount) ?? ($packages[0] ?? null);
    @endphp

    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <span>Nạp thẻ</span>
            </div>
            <span class="eyebrow">TRUNG TÂM GIAO DỊCH</span>
            <h1>Nạp thẻ</h1>
            <p>Mọi bước rõ ràng, thuận tiện ngay trong một giao diện.</p>
        </div>
    </section>

    <section class="payment-section container">
        @if (session('error'))
            <div class="payment-intro" style="border-color:#c0392b;background:#fff5f5;margin-bottom:20px;">
                <span data-icon="shield"></span>
                <div>
                    <strong style="color:#c0392b;">Giao dịch chưa thành công</strong>
                    <p>{{ session('error') }}</p>
                </div>
            </div>
        @endif

        <div class="payment-layout">
            <div class="payment-main">
                <section class="form-step">
                    <div class="step-heading">
                        <span class="step-number">01</span>
                        <h2>Thông tin tài khoản<small>Kiểm tra tài khoản nhận KPoint trước khi thanh toán</small></h2>
                    </div>

                    @auth
                        <div class="nt-wallet">
                            <img class="nt-wallet__icon" src="{{ $fe('images/icon_kpoint.png') }}" alt="">
                            <div class="nt-wallet__info">
                                <div class="nt-wallet__label">Tài khoản: {{ auth()->user()->username ?? auth()->user()->name }}</div>
                                <div class="nt-wallet__amount">{{ $vn($balance) }}<small>KPoint</small></div>
                                <div class="nt-wallet__hint">
                                    @if ($exchangeable['knb'] > 0)
                                        Đổi được ngay <b>{{ $vn($exchangeable['knb']) }} KNB</b>
                                    @else
                                        Chưa đủ mốc đổi nhỏ nhất ({{ $vn($tiers[0] ?? 0) }} KPoint)
                                    @endif
                                    · tỉ giá {{ \App\Models\KnbExchange::POINT_PER_KNB }} KPoint = 1 KNB
                                </div>
                            </div>
                            <a class="button button-gold" href="{{ route('account.knb.page') }}">Đổi KNB ngay</a>
                        </div>

                        @if ($suggestion)
                            <div class="nt-tip">
                                <div class="nt-tip__text">
                                    Gợi ý: Nạp gói <b>{{ $vn($suggestion['package']['point']) }} KPoint ({{ $vn($suggestion['package']['amount']) }}đ)</b>
                                    để đổi mốc <b>{{ $vn($suggestion['target']) }} KPoint → {{ $vn($knb($suggestion['target'])) }} KNB</b> vào game.
                                </div>
                                <button type="button" class="button button-jade" data-select-amount="{{ $suggestedAmount }}">Chọn gói này</button>
                            </div>
                        @endif
                    @else
                        <div class="field-row">
                            <label class="field">Tài khoản<input type="text" placeholder="Chưa đăng nhập" disabled autocomplete="off"></label>
                        </div>
                        <a class="inline-link" href="{{ route('login.page') }}">Đến trang đăng nhập <span data-icon="arrow"></span></a>
                    @endauth
                </section>

                <section class="form-step">
                    <div class="step-heading">
                        <span class="step-number">02</span>
                        <h2>Phương thức thanh toán<small>Thanh toán trực tuyến qua cổng VNPay</small></h2>
                    </div>
                    <div id="payment-methods" class="payment-methods">
                        <button type="button" class="payment-method selected" data-label="VNPay" aria-pressed="true">
                            <span data-icon="card"></span>
                            <span>VNPay<small>Thẻ ATM / QR / Ví</small></span>
                            <i class="selected-mark"></i>
                        </button>
                    </div>
                </section>

                <section class="form-step">
                    <div class="step-heading">
                        <span class="step-number">03</span>
                        <h2>Chọn mệnh giá<small>Tỉ giá quy đổi {{ \App\Models\KnbExchange::POINT_PER_KNB }} KPoint = 1 KNB</small></h2>
                    </div>

                    <div class="amount-options">
                        @foreach ($packages as $pkg)
                            <button type="button"
                                class="amount-option pkg-btn {{ $pkg['amount'] === $suggestedAmount ? 'selected' : '' }}"
                                aria-pressed="{{ $pkg['amount'] === $suggestedAmount ? 'true' : 'false' }}"
                                data-amount="{{ $pkg['amount'] }}"
                                data-point="{{ $pkg['point'] }}"
                                data-label="{{ $vn($pkg['amount']) }}đ">
                                <div>{{ $vn($pkg['amount']) }}đ</div>
                                <small style="display:block;opacity:.8;">{{ $vn($pkg['point']) }} KPoint (≈ {{ $vn($knb($pkg['point'])) }} KNB)</small>
                                @if ($pkg['amount'] === $suggestedAmount)
                                    <span class="pkg-tag pkg-tag--tip">Gợi ý</span>
                                @elseif ($pkg['amount'] === $popularAmount)
                                    <span class="pkg-tag pkg-tag--hot">Phổ biến</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    @auth
                        <div class="nt-preview" id="nt-preview" hidden>
                            <div>Sau khi nạp: <span id="nt-preview-sum"></span> → <strong id="nt-preview-balance"></strong></div>
                            <div>Đổi được <strong id="nt-preview-knb"></strong> <span id="nt-preview-tiers"></span></div>
                        </div>
                    @endauth
                </section>
            </div>

            <aside class="payment-summary">
                <span class="eyebrow">THÔNG TIN LỰA CHỌN</span>
                <h2>Tóm tắt giao dịch</h2>
                <div class="summary-divider"></div>
                <div class="summary-row">
                    <span>Tài khoản</span>
                    <strong>@auth {{ auth()->user()->username ?? auth()->user()->name }} @else Chưa đăng nhập @endauth</strong>
                </div>
                <div class="summary-row">
                    <span>Phương thức</span>
                    <strong id="payment-selected">VNPay</strong>
                </div>
                <div class="summary-row">
                    <span>Nhận KPoint</span>
                    <strong id="point-selected">{{ $defaultPkg ? $vn($defaultPkg['point']) . ' KPoint' : '—' }}</strong>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row total">
                    <span>Mệnh giá</span>
                    <strong id="amount-selected">{{ $defaultPkg ? $vn($defaultPkg['amount']) . 'đ' : '—' }}</strong>
                </div>
                <div class="summary-divider"></div>

                @auth
                    <form method="POST" action="{{ route('deposit.store') }}" id="vnpay-form"
                          data-balance="{{ $balance }}" data-tiers="{{ json_encode($tiers) }}" data-point-per-knb="{{ \App\Models\KnbExchange::POINT_PER_KNB }}">
                        @csrf
                        <input type="hidden" name="amount" id="selected-amount" required value="{{ $suggestedAmount }}">
                        @error('amount')
                            <p style="color:#c0392b;font-size:13px;margin:0 0 10px;">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="button button-gold full-width" id="vnpay-submit" {{ $suggestedAmount ? '' : 'disabled' }}>
                            Thanh toán VNPay
                        </button>
                    </form>
                @else
                    <a class="button button-gold full-width" href="{{ route('login.page') }}">Đăng nhập để nạp thẻ</a>
                @endauth

                <div class="summary-secure"><span data-icon="lock"></span>Giao dịch được bảo mật qua cổng thanh toán</div>
                <div class="payment-help">
                    <p>Bạn cần thêm thông tin?</p>
                    <button type="button" class="text-button" data-action="support">Liên hệ hỗ trợ <span data-icon="arrow"></span></button>
                </div>
            </aside>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var selectedAmount = document.getElementById('selected-amount');
    var submitBtn = document.getElementById('vnpay-submit');
    var form = document.getElementById('vnpay-form');
    var balance = form ? parseInt(form.getAttribute('data-balance') || '0', 10) : 0;
    var tiers = form ? JSON.parse(form.getAttribute('data-tiers') || '[]') : [];
    var perKnb = form ? parseInt(form.getAttribute('data-point-per-knb') || '10', 10) : 10;
    var vn = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

    function exchangeable(points) {
        var left = points, used = [];
        tiers.slice().sort(function (a, b) { return b - a; }).forEach(function (t) {
            if (t <= 0) return;
            while (left >= t) { left -= t; used.push(t); }
        });
        return { knb: Math.floor((points - left) / Math.max(1, perKnb)), tiers: used };
    }

    function selectPkg(btn) {
        if (!btn) return;
        document.querySelectorAll('.pkg-btn').forEach(function (b) {
            b.classList.remove('selected');
            b.setAttribute('aria-pressed', 'false');
        });
        btn.classList.add('selected');
        btn.setAttribute('aria-pressed', 'true');

        var amt = parseInt(btn.getAttribute('data-amount') || '0', 10);
        var pt = parseInt(btn.getAttribute('data-point') || '0', 10);

        var amtEl = document.getElementById('amount-selected');
        var ptEl = document.getElementById('point-selected');
        if (amtEl) amtEl.textContent = vn(amt) + 'đ';
        if (ptEl) ptEl.textContent = vn(pt) + ' KPoint';

        if (selectedAmount) selectedAmount.value = amt;
        if (submitBtn) submitBtn.disabled = !amt;

        var preview = document.getElementById('nt-preview');
        if (preview && pt > 0) {
            var after = balance + pt;
            var ex = exchangeable(after);
            document.getElementById('nt-preview-sum').textContent = vn(balance) + ' + ' + vn(pt);
            document.getElementById('nt-preview-balance').textContent = vn(after) + ' KPoint';
            document.getElementById('nt-preview-knb').textContent = ex.knb > 0 ? vn(ex.knb) + ' KNB' : '0 KNB';
            document.getElementById('nt-preview-tiers').textContent = ex.tiers.length
                ? '(mốc ' + ex.tiers.map(vn).join(' + ') + ')'
                : '(chưa đủ mốc ' + vn(tiers[0] || 0) + ')';
            preview.hidden = false;
        }
    }

    document.querySelectorAll('.pkg-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { selectPkg(btn); });
    });

    document.querySelectorAll('[data-select-amount]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector('.pkg-btn[data-amount="' + btn.getAttribute('data-select-amount') + '"]');
            if (target) {
                selectPkg(target);
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    var initial = document.querySelector('.pkg-btn.selected');
    if (initial) selectPkg(initial);
});
</script>
@endpush
