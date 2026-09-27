{{--
    Popup "Cập nhật thông tin tài khoản" — hiện sau khi đăng nhập web cho user cũ
    chưa xác nhận có tài khoản game (game_synced_at = NULL, đăng ký trước khi có API game).
    (Không dùng plain_password làm điều kiện vì đăng nhập thành công đã lưu plain_password.)
    Bấm "Cập nhật ngay" → trang Bảo mật (đổi mật khẩu): luồng đổi mật khẩu sẽ tự
    tạo tài khoản game nếu chưa có và lưu mật khẩu. BẮT BUỘC: không có nút đóng/để sau,
    popup che toàn trang cho tới khi user đổi mật khẩu xong (game_synced_at được set).
    Được include ở layouts/account.blade.php (khu /tai-khoan) và layouts/frontend.blade.php (trang chủ, tin tức...).
    Nút dùng style inline để hiển thị giống nhau trên cả hai layout.
--}}
@php
    $gu = auth()->user();
    $showGameUpdate = $gu
        && $gu->game_synced_at === null
        && ! request()->routeIs('account.security');
@endphp
@if ($showGameUpdate)
<div id="pop-game-update" role="dialog" aria-modal="true"
     style="position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#fff;border-radius:14px;max-width:440px;width:100%;padding:28px 24px 22px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.35);font-family:inherit;">
        <div style="width:56px;height:56px;margin:0 auto 14px;border-radius:50%;background:#FFF4E5;display:flex;align-items:center;justify-content:center;">
            <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="#F59E0B" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
        </div>
        <h3 style="margin:0 0 8px;font-size:18px;font-weight:700;color:#1f2937;">Cập nhật thông tin tài khoản</h3>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
            Tài khoản của bạn cần <strong>đổi mật khẩu</strong> một lần để đồng bộ với máy chủ game.
            Sau khi đổi, bạn dùng mật khẩu mới để đăng nhập cả web và trong game.<br>
            <span style="color:#b45309;">Vui lòng cập nhật để tiếp tục sử dụng.</span>
        </p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
            <a href="{{ route('account.security') }}"
               style="display:inline-block;min-width:150px;padding:10px 18px;border-radius:8px;background:#F97316;color:#fff;font-weight:600;font-size:14px;line-height:1.3;text-decoration:none;border:1px solid #EA580C;">Cập nhật ngay</a>
        </div>
    </div>
</div>
@endif
