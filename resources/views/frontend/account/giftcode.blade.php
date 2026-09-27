@extends('layouts.account')
@section('title', 'Nhận & Đổi Giftcode')

@section('content')
@if (session('status'))
    <div class="acc-alert acc-alert--ok">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        {{ session('status') }}
    </div>
@endif
@if (session('error'))
    <div class="acc-alert acc-alert--err">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('error') }}
    </div>
@endif

<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        Đổi Giftcode
    </div>
    <div class="acc-card__body">
        <p style="font-size:13px;color:#555;margin:0 0 16px;">Nhập mã giftcode để nhận xu thưởng vào tài khoản.</p>
        <form method="POST" action="{{ route('account.giftcode.redeem') }}">
            @csrf
            <div class="acc-giftcode-form">
                <input type="text" name="code"
                       value="{{ old('code') }}"
                       placeholder="Nhập mã giftcode..."
                       maxlength="50"
                       autocomplete="off">
                <button type="submit" class="acc-btn">Đổi ngay</button>
            </div>
            @error('code')<div class="acc-err" style="margin-top:8px">{{ $message }}</div>@enderror
        </form>
    </div>
</div>

@if (isset($history) && $history->isNotEmpty())
    <div class="acc-card">
        <div class="acc-card__head">Lịch sử đổi giftcode</div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Mã code</th>
                        <th>Xu nhận</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $h)
                        <tr>
                            <td style="font-family:monospace;letter-spacing:1px">{{ strtoupper($h->code) }}</td>
                            <td style="color:#703D00;font-weight:600">+{{ number_format($h->xu_amount) }} xu</td>
                            <td>{{ $h->created_at->format('H:i d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
