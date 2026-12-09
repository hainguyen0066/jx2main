{{--
    Kết quả thanh toán VNPay. Nhận từ PaymentCallbackController::vnpayReturn:
      $valid   : bool — chữ ký hợp lệ
      $success : bool — giao dịch thành công (theo mã phản hồi của cổng)
      $deposit : ?Deposit
    KPoint chỉ được cộng bởi IPN; trang này có thể hiện trước khi IPN tới → khi cổng báo
    thành công mà deposit chưa "completed" thì hiện trạng thái "đang xác nhận".
--}}
@extends('layouts.jx2', ['jx2Page' => 'payment'])

@section('title', 'Kết quả nạp KPoint — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@section('content')
    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <a href="{{ route('deposit.create') }}">Nạp thẻ</a>
                <span data-icon="chevron"></span>
                <span>Kết quả nạp KPoint</span>
            </div>
            <span class="eyebrow">TRUNG TÂM GIAO DỊCH</span>
            <h1>Kết quả nạp KPoint</h1>
        </div>
    </section>
    <section class="payment-section container">

    @php
        $credited = $deposit && $deposit->status === 'completed';
        $state = ! $valid || ! $success ? 'failed' : ($credited ? 'success' : 'pending');

        $rows = [];
        if ($deposit) {
            $rows['Số tiền đã nạp'] = number_format($deposit->amount, 0, ',', '.') . ' đ';
            if ($state !== 'failed') {
                $rows['KPoint nhận được'] = number_format($deposit->amount_received, 0, ',', '.') . ' KPoint';
            }
            if ($state === 'success' && $deposit->user) {
                $rows['Số dư hiện tại'] = number_format($deposit->user->xu_balance, 0, ',', '.') . ' KPoint';
            }
            $rows['Mã giao dịch'] = 'mono:' . ($deposit->gateway_transaction_id ?: ('#' . $deposit->id));
            $rows['Thời gian'] = ($deposit->updated_at ?? $deposit->created_at)?->format('d/m/Y H:i');
        }
    @endphp

    @include('frontend.partials._result_card', match ($state) {
        'success' => [
            'state'    => 'success',
            'title'    => 'Nạp KPoint thành công!',
            'subtitle' => 'Giao dịch đã được xác nhận, KPoint đã cộng vào tài khoản của bạn.',
            'amount'   => $deposit?->amount_received,
            'unit'     => 'KPoint',
            'icon'     => 'images/icon_kpoint.png',
            'rows'     => $rows,
            'note'     => 'Dùng KPoint để đổi KNB trong game ngay: ' . \App\Models\KnbExchange::POINT_PER_KNB . ' KPoint = 1 KNB.',
            'primary'  => 'knb',
        ],
        'pending' => [
            'state'    => 'pending',
            'title'    => 'Đang xác nhận giao dịch',
            'subtitle' => 'Cổng thanh toán đã báo thành công, hệ thống đang chờ xác nhận để cộng KPoint.',
            'amount'   => $deposit?->amount_received,
            'unit'     => 'KPoint',
            'icon'     => 'images/icon_kpoint.png',
            'rows'     => $rows,
            'note'     => 'KPoint thường được cộng trong vài giây, trang sẽ tự cập nhật. Nếu sau vài phút chưa thấy, xem "Lịch sử nạp" trong tài khoản hoặc liên hệ hỗ trợ kèm mã giao dịch.',
            'primary'  => 'deposit',
        ],
        default => [
            'state'    => 'failed',
            'title'    => $valid ? 'Thanh toán không thành công' : 'Dữ liệu thanh toán không hợp lệ',
            'subtitle' => $valid ? 'Giao dịch bị huỷ hoặc bị từ chối.' : 'Chữ ký thanh toán không đúng, giao dịch không được ghi nhận.',
            'amount'   => null,
            'unit'     => 'KPoint',
            'icon'     => 'images/icon_kpoint.png',
            'rows'     => $rows,
            'note'     => $valid
                ? 'Không có KPoint nào được cộng. Nếu tài khoản ngân hàng đã bị trừ tiền, hãy liên hệ hỗ trợ kèm mã giao dịch để được kiểm tra.'
                : 'Vui lòng liên hệ hỗ trợ nếu bạn đã thanh toán.',
            'primary'  => 'deposit',
        ],
    })

    @if ($state === 'success')
        {{-- Popup: Nạp KPoint thành công, hỏi đổi sang KNB --}}
        <div id="pop-deposit-success" role="dialog" aria-modal="true"
             style="position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.65);display:flex;align-items:center;justify-content:center;padding:16px;">
            <div style="background:linear-gradient(180deg, #FFFCED 0%, #fbf1d6 100%);border:2px solid #E9B164;border-radius:18px;max-width:460px;width:100%;padding:28px 24px 24px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.4);position:relative;">
                <div style="width:64px;height:64px;margin:0 auto 14px;border-radius:50%;background:radial-gradient(circle at 35% 30%, #6ee7a8 0%, #22a860 55%, #127a41 100%);display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 6px rgba(34,168,96,.15);">
                    <svg width="34" height="34" fill="none" viewBox="0 0 24 24" stroke="#fff" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"/>
                    </svg>
                </div>
                <h3 style="margin:0 0 10px;font-size:20px;font-weight:800;color:#1c7a43;">Nạp KPoint Thành Công!</h3>
                <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#4a1e00;">
                    Đã nạp KPoint thành công, bạn có muốn đổi thành KNB không?
                </p>
                <div style="display:flex;gap:12px;justify-content:center;">
                    <button type="button" onclick="document.getElementById('pop-deposit-success').style.display='none'"
                            style="padding:10px 18px;border-radius:10px;background:#f3f4f6;color:#4b5563;font-weight:700;font-size:14px;border:1px solid #d1d5db;cursor:pointer;">
                        Để sau
                    </button>
                    <a href="{{ route('account.knb.page') }}"
                       style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;border-radius:10px;background:linear-gradient(180deg,#f0bb55 0%,#c07820 100%);color:#fff;font-weight:800;font-size:14px;text-decoration:none;border:none;box-shadow:0 4px 12px rgba(192,120,32,.35);">
                        <img src="{{ asset('frontend/assets/images/knb-icon.png') }}" style="width:20px;height:20px;object-fit:contain;" alt="">
                        Đổi KNB ngay
                    </a>
                </div>
            </div>
        </div>
    @endif

    </section>
@endsection

@if ($state === 'pending' && $deposit?->gateway_transaction_id && auth()->check() && (int) auth()->id() === (int) $deposit->user_id)
    @push('scripts')
        <script>
            // Return URL thường tới trước IPN vài giây: hỏi lại trạng thái đơn,
            // khi IPN đã xử lý xong thì tải lại trang để hiện kết quả cuối.
            (function () {
                var url = @json(route('payments.vnpay.status', $deposit->gateway_transaction_id));
                var tries = 0;
                var timer = setInterval(function () {
                    if (++tries > 20) { clearInterval(timer); return; }
                    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (data) {
                            if (data && data.status !== 'pending') {
                                clearInterval(timer);
                                window.location.reload();
                            }
                        })
                        .catch(function () {});
                }, 3000);
            })();
        </script>
    @endpush
@endif
