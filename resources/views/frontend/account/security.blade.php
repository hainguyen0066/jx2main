@extends('layouts.account')
@section('title', 'Bảo Mật Tài Khoản')

@section('content')
@if (session('status'))
    <div class="acc-alert acc-alert--ok">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        {{ session('status') }}
    </div>
@endif

<div class="acc-card">
    <div class="acc-card__head">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        Đổi mật khẩu
    </div>
    <div class="acc-card__body">
        <form method="POST" action="{{ route('account.password.change') }}">
            @csrf

            <div class="acc-form-group">
                <label>Mật khẩu hiện tại <span class="req">*</span></label>
                <input type="password" name="current_password" autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại">
                @error('current_password')<div class="acc-err">{{ $message }}</div>@enderror
            </div>

            <div class="acc-form-group">
                <label>Mật khẩu mới <span class="req">*</span></label>
                <input type="password" name="password" autocomplete="new-password" placeholder="6-32 ký tự">
                @error('password')<div class="acc-err">{{ $message }}</div>@enderror
            </div>

            <div class="acc-form-group">
                <label>Xác nhận mật khẩu mới <span class="req">*</span></label>
                <input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
            </div>

            <div class="acc-form-actions">
                <button type="submit" class="acc-btn">Đổi mật khẩu</button>
                <a href="{{ route('account.index') }}" class="acc-btn acc-btn--ghost">Quay lại</a>
            </div>
        </form>
    </div>
</div>
@endsection
