@extends('layouts.account')
@section('title', 'Thông Tin Cá Nhân')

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
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        Thông tin cá nhân
    </div>
    <div class="acc-card__body">
        <form method="POST" action="{{ route('account.profile.update') }}">
            @csrf @method('PATCH')

            <div class="acc-form-group">
                <label>Username</label>
                <input type="text" value="{{ $user->username }}" readonly>
                <div class="acc-hint">Tên đăng nhập không thể thay đổi.</div>
            </div>

            <div class="acc-form-group">
                <label>Email</label>
                <input type="text" value="{{ $user->email }}" readonly>
                <div class="acc-hint">Email không thể thay đổi tại đây.</div>
            </div>

            <div class="acc-form-group">
                <label>Họ tên <span class="req">*</span></label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" placeholder="Nhập họ và tên">
                @error('name')<div class="acc-err">{{ $message }}</div>@enderror
            </div>

            <div class="acc-form-group">
                <label>Ngày sinh</label>
                <input type="date" name="birthday"
                       value="{{ old('birthday', $user->birthday?->format('Y-m-d')) }}"
                       max="{{ now()->subYears(18)->format('Y-m-d') }}">
                @error('birthday')<div class="acc-err">{{ $message }}</div>@enderror
                <div class="acc-hint">Phải đủ 18 tuổi trở lên.</div>
            </div>

            <div class="acc-form-group">
                <label>Giới tính</label>
                <select name="gender">
                    <option value="">-- Chọn --</option>
                    <option value="1" {{ old('gender', $user->gender) == 1 ? 'selected' : '' }}>Nam</option>
                    <option value="2" {{ old('gender', $user->gender) == 2 ? 'selected' : '' }}>Nữ</option>
                </select>
            </div>

            <div class="acc-form-group">
                <label>Địa chỉ</label>
                <input type="text" name="address" value="{{ old('address', $user->address) }}" maxlength="255" placeholder="Địa chỉ liên lạc (không bắt buộc)">
            </div>

            <div class="acc-form-actions">
                <button type="submit" class="acc-btn">Lưu thay đổi</button>
                <a href="{{ route('account.index') }}" class="acc-btn acc-btn--ghost">Quay lại</a>
            </div>
        </form>
    </div>
</div>
@endsection
