{{--
    Kết quả thanh toán VNPay. Nhận từ PaymentCallbackController::vnpayReturn:
      $valid   : bool — chữ ký hợp lệ
      $success : bool — giao dịch thành công (theo mã phản hồi của cổng)
      $deposit : ?Deposit
    KPoint chỉ được cộng bởi IPN; trang này có thể hiện trước khi IPN tới → khi cổng báo
    thành công mà deposit chưa "completed" thì hiện trạng thái "đang xác nhận".
--}}
@extends('layouts.frontend')

@section('title', 'Kết quả nạp KPoint - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))
@section('body-class', 'bg-detail')

@section('content')
    <div class="logo-mb pc"><img src="{{ asset('frontend/assets/images/logo-large.png') }}"></div>
    <div class="label18"><img src="{{ asset('frontend/assets/images/label18.png') }}"></div>

    <div class="title"><h3>KẾT QUẢ NẠP KPOINT</h3></div>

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
            'note'     => 'KPoint thường được cộng trong vài giây. Tải lại trang hoặc xem "Lịch sử nạp" trong tài khoản; nếu sau vài phút chưa thấy, hãy liên hệ hỗ trợ kèm mã giao dịch.',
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

    <div class="footer-detail"></div>
@endsection
