<?php

use App\Http\Controllers\ApkDownloadController;
use App\Http\Controllers\AppStoreDownloadController;
use App\Http\Controllers\CacheClearController;
use App\Http\Controllers\Frontend\AuthPopupController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\NewsController;
use App\Http\Controllers\Frontend\DepositController as FrontendDepositController;
use App\Http\Controllers\Frontend\ForgotPasswordController;
use App\Http\Controllers\Frontend\ForgotUsernameController;
use App\Http\Controllers\Frontend\KnbExchangeController;
use App\Http\Controllers\Frontend\RegisterController;
use App\Http\Controllers\Frontend\UserAccountController;
use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Frontend công khai
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tin-tuc', [NewsController::class, 'index'])->name('news.index');
Route::get('/tin-tuc/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/nap-the', [FrontendDepositController::class, 'create'])->name('deposit.create');
Route::post('/nap-the', [FrontendDepositController::class, 'store'])->middleware('auth')->name('deposit.store');

// Trang đăng nhập / đăng ký đứng riêng (thay popup cũ).
// KHÔNG đặt trong group guest: user đã đăng nhập phải về /tai-khoan, không phải /dashboard.
Route::get('/dang-nhap', fn () => auth()->check() ? redirect()->route('account.index') : view('frontend.auth.login'))->name('login.page');
Route::get('/dang-ky',   fn () => auth()->check() ? redirect()->route('account.index') : view('frontend.auth.register'))->name('register.page');
Route::post('/dang-ky', [RegisterController::class, 'submit'])->middleware('throttle:10,1')->name('register.page.submit');

// Xác thực SĐT sau khi đăng ký (OTP 6 ô tách rời)
Route::get('/verify-phone',         [RegisterController::class, 'showVerify'])->name('verify.phone');
Route::post('/verify-phone',        [RegisterController::class, 'verify'])->middleware('throttle:20,1')->name('verify.phone.submit');
Route::post('/verify-phone/resend', [RegisterController::class, 'resend'])->middleware('throttle:5,1')->name('verify.phone.resend');

// Popup đăng ký/đăng nhập (AJAX) + xác thực OTP qua Zalo OA
Route::middleware('guest')->group(function () {
    Route::post('/otp/send', [AuthPopupController::class, 'sendOtp'])->middleware('throttle:10,1')->name('otp.send');
    Route::post('/otp/verify', [AuthPopupController::class, 'verifyOtp'])->middleware('throttle:20,1')->name('otp.verify');
    Route::post('/check-username', [AuthPopupController::class, 'checkUsername'])->middleware('throttle:20,1')->name('check.username');
    Route::post('/check-phone', [AuthPopupController::class, 'checkPhone'])->middleware('throttle:20,1')->name('check.phone');
    Route::post('/check-email', [AuthPopupController::class, 'checkEmail'])->middleware('throttle:20,1')->name('check.email');
    Route::post('/dang-ky-popup', [AuthPopupController::class, 'register'])->name('register.popup');
    Route::post('/dang-nhap-popup', [AuthPopupController::class, 'loginPopup'])->middleware('throttle:10,1')->name('login.popup');

    // Quên mật khẩu bằng OTP Zalo (3 bước trên 1 trang, AJAX)
    Route::get('/quen-mat-khau',            [ForgotPasswordController::class, 'show'])->name('password.forgot');
    Route::post('/quen-mat-khau/gui-otp',   [ForgotPasswordController::class, 'sendOtp'])->middleware('throttle:5,1')->name('password.forgot.send');
    Route::post('/quen-mat-khau/xac-minh',  [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('password.forgot.verify');
    Route::post('/quen-mat-khau/dat-lai',   [ForgotPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.forgot.reset');

    // Quên tài khoản (ID) bằng OTP Zalo (2 bước trên 1 trang, hiển thị 1 lần)
    Route::get('/quen-tai-khoan',           [ForgotUsernameController::class, 'show'])->name('username.forgot');
    Route::post('/quen-tai-khoan/gui-otp',  [ForgotUsernameController::class, 'sendOtp'])->middleware('throttle:5,1')->name('username.forgot.send');
    Route::post('/quen-tai-khoan/xac-minh', [ForgotUsernameController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('username.forgot.verify');
});

// Bootstrap token Zalo OA (1 lần duy nhất, bảo vệ bằng setup_key)
Route::get('/zalo-authorize', [AuthPopupController::class, 'zaloAuthorize']);
Route::get('/zalo-oauth-callback', [AuthPopupController::class, 'zaloOauthCallback']);

// Sau đăng nhập: user về tài khoản
Route::get('/dashboard', function () {
    return redirect()->route('account.index');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Khu vực tài khoản người dùng
|--------------------------------------------------------------------------
*/
Route::prefix('tai-khoan')->name('account.')->middleware('auth')->group(function () {
    Route::get('/',          [UserAccountController::class, 'index'])->name('index');
    Route::get('/thong-tin', [UserAccountController::class, 'editProfile'])->name('profile');
    Route::patch('/thong-tin', [UserAccountController::class, 'updateProfile'])->name('profile.update');
    Route::patch('/cap-nhat-thong-tin', [UserAccountController::class, 'updateField'])->name('profile.field.update');
    Route::get('/bao-mat',   [UserAccountController::class, 'security'])->name('security');
    Route::post('/doi-mat-khau', [UserAccountController::class, 'changePassword'])->name('password.change');
    Route::get('/lich-su-nap',   [UserAccountController::class, 'deposits'])->name('deposits');
    Route::get('/lich-su-thay-doi', [UserAccountController::class, 'changes'])->name('changes');
    Route::get('/giftcode',      [UserAccountController::class, 'giftcode'])->name('giftcode');
    Route::post('/giftcode',     [UserAccountController::class, 'redeemGiftcode'])->name('giftcode.redeem');
    Route::post('/dien-thoai/gui-otp',  [UserAccountController::class, 'sendPhoneOtp'])->middleware('throttle:5,1')->name('phone.otp.send');
    Route::post('/dien-thoai/xac-minh', [UserAccountController::class, 'verifyPhoneOtp'])->name('phone.otp.verify');

    // Giải kẹt nhân vật (Kick acc khỏi game) - Chống spam tối đa 3 lần/phút
    Route::post('/giai-ket/gui-otp',  [UserAccountController::class, 'sendKickOtp'])->middleware('throttle:3,1')->name('kick.otp.send');
    Route::post('/giai-ket/xac-nhan', [UserAccountController::class, 'executeKick'])->middleware('throttle:3,1')->name('kick.execute');
    Route::get('/lich-su-kick',       [UserAccountController::class, 'kickHistory'])->name('kick.history');

    // Đổi K Point sang KNB trong game — trang riêng (không dùng popup, xem lịch sử sửa lỗi @push('styles') không lên head khi include từ layout).
    Route::get('/doi-knb', [KnbExchangeController::class, 'show'])->name('knb.page');
    Route::post('/doi-knb/kiem-tra', [KnbExchangeController::class, 'check'])->middleware('throttle:20,1')->name('knb.check');
    Route::post('/doi-knb', [KnbExchangeController::class, 'exchange'])->middleware('throttle:10,1')->name('knb.exchange');
    Route::get('/lich-su-doi-knb', [KnbExchangeController::class, 'history'])->name('knb.history');
    Route::get('/doi-knb/ket-qua/{exchange}', [KnbExchangeController::class, 'result'])->whereNumber('exchange')->name('knb.result');
});

/*
|--------------------------------------------------------------------------
| Callback cổng thanh toán — public, xác thực bằng chữ ký (miễn CSRF
| cho 2 route IPN trong bootstrap/app.php)
|--------------------------------------------------------------------------
*/
Route::prefix('payments')->name('payments.')->group(function () {
    // Nhận cả GET lẫn POST. Đặc tả VNPay v2.1.0 dùng GET, nhưng route chỉ khai
    // GET thì một lần gọi POST sẽ thành 405 — VNPay không đọc được RspCode,
    // họ retry rồi bỏ cuộc và đơn nạp không bao giờ được cộng xu. Controller
    // đọc tham số từ cả query lẫn body nên nhận method nào cũng xử lý đúng.
    Route::match(['get', 'post'], 'vnpay/ipn', [PaymentCallbackController::class, 'vnpayIpn'])->name('vnpay.ipn');
    Route::match(['get', 'post'], 'vnpay/return', [PaymentCallbackController::class, 'vnpayReturn'])->name('vnpay.return');
    // Trang kết quả hỏi lại trạng thái đơn trong lúc chờ IPN cộng xu.
    Route::get('vnpay/status/{txnRef}', [PaymentCallbackController::class, 'vnpayStatus'])
        ->middleware(['auth', 'throttle:30,1'])->name('vnpay.status');
    Route::match(['get', 'post'], 'vnptpay/ipn', [PaymentCallbackController::class, 'vnptpayIpn'])->name('vnptpay.ipn');
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Trang tĩnh (App Store review)
|--------------------------------------------------------------------------
*/
Route::get('/privacy-policy', fn () => view('frontend.legal.privacy-policy'))->name('privacy.policy');
Route::get('/user-privacy-choices', fn () => view('frontend.legal.user-privacy-choices'))->name('privacy.choices');

// Trang trung gian redirect TestFlight/App Store — icon "App Store (iOS)" trỏ vào đây,
// 2 link redirect cấu hình bên admin > Cấu hình hệ thống.
Route::get('/app-store-download', [AppStoreDownloadController::class, 'show'])->name('app-store-download');

// Link tải APK cố định: redirect tới setting download_apk (admin > Cấu hình hệ thống > Link tải game).
Route::get('/tai-apk', ApkDownloadController::class)->name('apk.download');

// Fallback route: khi không có route nào khớp, web middleware group (gồm CheckMaintenance)
// vẫn chạy — cho phép bypass URL bảo trì hoạt động.
/*
|--------------------------------------------------------------------------
| Cache Clear Tool — nhập mật khẩu (CACHE_CLEAR_SECRET) mới vào được trang,
| 404 khi chưa đặt mật khẩu, noindex/nofollow. Nhập mật khẩu giới hạn 5 lần/phút.
|--------------------------------------------------------------------------
*/
Route::post('/_cache/unlock', [CacheClearController::class, 'unlock'])->middleware('throttle:cache-clear-unlock')->name('cache-clear.unlock');
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/_cache', [CacheClearController::class, 'show'])->name('cache-clear.show');
    Route::post('/_cache', [CacheClearController::class, 'handle'])->name('cache-clear.handle');
    Route::post('/_cache/lock', [CacheClearController::class, 'lock'])->name('cache-clear.lock');
});

Route::fallback(fn () => abort(404));
