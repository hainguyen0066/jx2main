@extends('layouts.account')
@section('title', 'Lịch Sử Thay Đổi Thông Tin')

@section('content')
<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m4-2a8 8 0 11-16 0 8 8 0 0116 0z"/>
        </svg>
        Lịch sử thay đổi thông tin
    </div>

    @if ($logs->isEmpty())
        <div class="acc-empty">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m4-2a8 8 0 11-16 0 8 8 0 0116 0z"/>
            </svg>
            Chưa có thay đổi nào được ghi nhận.
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Ngày giờ</th>
                        <th>Thay đổi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td style="white-space:nowrap">{{ $log->created_at->format('Y/m/d H:i') }}</td>
                            <td style="font-weight:600;color:#703D00">{{ $log->action }}</td>
                            
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="acc-pagination">
                {{ $logs->links('vendor.pagination.acc') }}
            </div>
        @endif
    @endif
</div>
@endsection
