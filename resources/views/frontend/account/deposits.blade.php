@extends('layouts.account')
@section('title', 'Lịch Sử Nạp')

@section('content')
<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Lịch sử nạp xu
    </div>

    @if ($deposits->isEmpty())
        <div class="acc-empty">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            Chưa có giao dịch nào.
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Thời gian</th>
                        <th>Mệnh giá</th>
                        <th>KPoint nhận</th>
                        <th>Phương thức</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deposits as $d)
                        <tr>
                            <td style="color:#999;font-size:11px">{{ $d->id }}</td>
                            <td>{{ $d->created_at->format('H:i d/m/Y') }}</td>
                            <td>{{ number_format($d->amount) }} đ</td>
                            <td style="color:#703D00;font-weight:600">{{ number_format($d->amount_received) }} KPoint</td>
                            <td>{{ $d->method ?? 'VNPay' }}</td>
                            <td>
                                @if ($d->status === 'success' || $d->status === 'completed')
                                    <span class="acc-badge acc-badge--ok">Thành công</span>
                                @elseif ($d->status === 'pending')
                                    <span class="acc-badge acc-badge--pending">Chờ xử lý</span>
                                @else
                                    <span class="acc-badge acc-badge--fail">Thất bại</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($deposits->hasPages())
            <div class="acc-pagination">
                {{ $deposits->links('vendor.pagination.acc') }}
            </div>
        @endif
    @endif
</div>
@endsection
