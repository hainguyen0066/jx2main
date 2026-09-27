@extends('layouts.account')
@section('title', 'Lịch Sử Đổi KPoint')

@section('content')
<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
        </svg>
        Lịch sử đổi KPoint sang KNB
    </div>

    @if ($exchanges->isEmpty())
        <div class="acc-empty">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
            </svg>
            Chưa có giao dịch đổi KPoint nào.
            <div style="margin-top:10px">
                <a href="{{ route('account.knb.page') }}" style="color:#703D00; font-weight:600;">Đổi KPoint ngay</a>
            </div>
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Mã GD</th>
                        <th>Thời gian</th>
                        <th>Tài khoản game</th>
                        <th>KPoint</th>
                        <th>KNB nhận</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($exchanges as $ex)
                        <tr>
                            <td style="color:#999;font-size:11px">{{ $ex->txnid ?? $ex->id }}</td>
                            <td>{{ $ex->created_at->format('H:i d/m/Y') }}</td>
                            <td>{{ $ex->username }}</td>
                            <td>-{{ number_format($ex->point_amount) }}</td>
                            <td style="color:#703D00;font-weight:600">{{ number_format($ex->knb_amount) }} KNB</td>
                            <td>
                                @if ($ex->status === 'completed')
                                    <span class="acc-badge acc-badge--ok">Thành công</span>
                                @elseif ($ex->status === 'pending')
                                    <span class="acc-badge acc-badge--pending" title="KPoint đang được giữ, hệ thống sẽ xử lý lại">Đang xử lý</span>
                                @else
                                    <span class="acc-badge acc-badge--fail" title="KPoint đã được hoàn lại vào tài khoản">Thất bại · đã hoàn KPoint</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($exchanges->hasPages())
            <div class="acc-pagination">
                {{ $exchanges->links('vendor.pagination.acc') }}
            </div>
        @endif
    @endif
</div>
@endsection
