{{--
    Kết quả một lần đổi KPoint → KNB. Nhận từ Frontend\KnbExchangeController@result:
      $exchange : KnbExchange của chính user (completed | pending | failed)
      $balance  : số dư KPoint hiện tại của user
--}}
@extends('layouts.jx2', ['jx2Page' => 'payment'])

@section('title', 'Kết quả đổi KNB — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@section('content')
    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <a href="{{ route('account.knb.page') }}">Đổi KNB</a>
                <span data-icon="chevron"></span>
                <span>Kết quả đổi KNB</span>
            </div>
            <span class="eyebrow">TRUNG TÂM GIAO DỊCH</span>
            <h1>Kết quả đổi KNB</h1>
        </div>
    </section>
    <section class="payment-section container">

    @php
        $state = match ($exchange->status) { 'completed' => 'success', 'failed' => 'failed', default => 'pending' };
        $fmt = fn (int $n) => number_format($n, 0, ',', '.');
        $rows = [
            'Tài khoản game' => $exchange->username,
            'KPoint đã dùng' => $fmt($exchange->point_amount) . ' KPoint' . ($state === 'failed' ? ' (đã hoàn lại)' : ''),
            'KNB nhận được'  => $state === 'success' ? $fmt($exchange->knb_amount) . ' KNB' : ($state === 'pending' ? 'Đang xử lý' : '0 KNB'),
            'Số dư KPoint'   => $fmt($balance) . ' KPoint',
            'Mã giao dịch'   => 'mono:' . ($exchange->txnid ?: ('#' . $exchange->id)),
            'Thời gian'      => $exchange->created_at?->format('d/m/Y H:i'),
        ];
    @endphp

    @include('frontend.partials._result_card', match ($state) {
        'success' => [
            'state'    => 'success',
            'title'    => 'Đã nạp KNB thành công!',
            'subtitle' => 'Vui lòng thoát game và đăng nhập lại. Rút KNB tại Võ Lâm Kim Bài -> chọn Tiền Trang để rút.',
            'amount'   => $exchange->knb_amount,
            'unit'     => 'KNB',
            'icon'     => 'images/knb-icon.png',
            'rows'     => $rows,
            'note'     => 'Hướng dẫn: Thoát game và đăng nhập lại. Rút KNB tại Võ Lâm Kim Bài -> chọn Tiền Trang để rút.',
            'primary'  => 'knb',
        ],
        'pending' => [
            'state'    => 'pending',
            'title'    => 'Đang xử lý đổi KNB',
            'subtitle' => 'Máy chủ game chưa xác nhận kết quả. KPoint của bạn đang được giữ cho giao dịch này.',
            'amount'   => $exchange->knb_amount,
            'unit'     => 'KNB',
            'icon'     => 'images/knb-icon.png',
            'rows'     => $rows,
            'note'     => 'Hệ thống sẽ tự thử lại với cùng mã giao dịch, không trừ KPoint thêm lần nào. Xem trạng thái trong "Lịch sử đổi KPoint"; nếu lâu chưa xong, hãy liên hệ hỗ trợ.',
            'primary'  => 'knb',
        ],
        default => [
            'state'    => 'failed',
            'title'    => 'Đổi KNB không thành công',
            'subtitle' => 'Máy chủ game từ chối giao dịch.',
            'amount'   => $exchange->knb_amount,
            'unit'     => 'KNB',
            'icon'     => 'images/knb-icon.png',
            'rows'     => $rows,
            'note'     => 'KPoint đã được hoàn lại đầy đủ vào tài khoản. Bạn có thể thử đổi lại.',
            'primary'  => 'knb',
        ],
    })

    </section>
@endsection
