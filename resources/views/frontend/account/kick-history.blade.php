@extends('layouts.account')
@section('title', 'Lịch Sử Giải Kẹt Nhân Vật')

@section('content')
<div class="acc-card">
    <div class="acc-card__head" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="display:flex;align-items:center;gap:8px;font-weight:700;font-size:15px;color:#111827;">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="color:#ea580c;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                </svg>
                Lịch sử giải kẹt nhân vật
            </div>
            <p style="margin:2px 0 0 26px;font-size:12px;color:#6b7280;">Dành cho trường hợp báo "Tài khoản đang sử dụng" hoặc "Đang đăng nhập ở nơi khác"</p>
        </div>
        <button type="button" class="acc-btn acc-btn--sm" onclick="accOpenKickModal()" style="padding:6px 14px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:6px;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Giải kẹt nhân vật ngay
        </button>
    </div>

    @if ($logs->isEmpty())
        <div class="acc-empty">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
            </svg>
            Bạn chưa thực hiện lệnh giải kẹt nhân vật nào.
            <div style="margin-top:14px;">
                <button type="button" class="acc-btn acc-btn--sm" onclick="accOpenKickModal()">
                    Thực hiện giải kẹt nhân vật
                </button>
            </div>
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Thời gian</th>
                        <th>Tài khoản</th>
                        <th>Nhân vật / GS</th>
                        <th>Trạng thái</th>
                        <th>Kết quả từ máy chủ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td style="color:#999;font-size:11px">{{ $log->id }}</td>
                            <td style="white-space:nowrap">{{ $log->created_at->format('H:i d/m/Y') }}</td>
                            <td style="font-weight:600;color:#111827">{{ $log->name }}</td>
                            <td>
                                @if ($log->role_name)
                                    <span style="font-weight:600;color:#703D00">{{ $log->role_name }}</span>
                                @endif
                                @if ($log->gs_id)
                                    <small style="color:#6b7280;display:block;">Máy chủ GS #{{ $log->gs_id }}</small>
                                @elseif (!$log->role_name)
                                    <span style="color:#9ca3af;">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($log->code === '1')
                                    <span class="acc-badge acc-badge--ok">Đã ngắt kết nối</span>
                                @elseif ($log->code === '0')
                                    <span class="acc-badge acc-badge--pending">Đang xử lý</span>
                                @else
                                    <span class="acc-badge acc-badge--fail">Không thành công</span>
                                @endif
                            </td>
                            <td style="font-size:12px;color:#4b5563;">
                                {{ $log->msg ?: ($log->result ?? '—') }}
                            </td>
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

{{-- Modal Giải kẹt tài khoản --}}
@include('frontend.account._modal_kick')

@endsection
