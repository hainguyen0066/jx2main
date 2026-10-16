<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PhoneVerification;
use App\Models\Setting;
use App\Models\User;
use App\Services\GameApiService;
use App\Services\ZaloOAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Quên mật khẩu bằng OTP Zalo — 3 bước trên 1 trang (/quen-mat-khau):
 *   1. Nhập username  → gửi OTP tới SĐT đã đăng ký của tài khoản đó
 *   2. Nhập OTP       → đúng thì mở "phiên đặt lại" trong session (15 phút)
 *   3. Nhập mật khẩu mới → đổi trong GAME trước (tạo mới nếu chưa có), rồi web
 *
 * Không dùng luồng reset qua email của Breeze (người chơi chủ yếu dùng SĐT/Zalo).
 */
class ForgotPasswordController extends Controller
{
    private const SESSION_KEY   = 'pw_reset';
    private const RESET_TTL     = 900; // giây: sau khi xác minh OTP có 15 phút để đặt mật khẩu

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('account.index');
        }

        return view('frontend.auth.forgot-password');
    }

    /**
     * Bước 1: tìm tài khoản theo username, gửi OTP tới SĐT của tài khoản.
     * Trả về SĐT đã che (09****789) để người dùng biết mã gửi đi đâu.
     */
    public function sendOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9]+$/'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.regex'    => 'Tên đăng nhập chỉ gồm chữ cái và số.',
        ]);

        $user = User::query()->where('username', $validated['username'])->first();
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Tài khoản không tồn tại.']);
        }
        if ($user->status === 'locked') {
            return response()->json(['success' => false, 'message' => 'Tài khoản đang bị khoá, vui lòng liên hệ hỗ trợ.']);
        }
        if (empty($user->phone)) {
            return response()->json(['success' => false, 'message' => 'Tài khoản chưa có số điện thoại, vui lòng liên hệ hỗ trợ để lấy lại mật khẩu.']);
        }

        $phone  = $user->phone;
        $masked = UserAccountController::maskPhone($phone);

        // OTP đang tắt (test local): bỏ qua bước OTP, mở phiên đặt lại luôn.
        if (! $this->otpRequired()) {
            $this->openResetSession($request, $user);

            return response()->json(['success' => true, 'otp_skipped' => true, 'phone' => $masked, 'message' => 'Xác thực OTP đang tắt — nhập mật khẩu mới.']);
        }

        // Throttle: tối thiểu 60 giây giữa 2 lần gửi cho cùng 1 số.
        $last = PhoneVerification::findLatestByPhone($phone);
        if ($last !== null) {
            $wait = PhoneVerification::OTP_RESEND_INTERVAL - (time() - $last->created_at->getTimestamp());
            if ($wait > 0) {
                return response()->json(['success' => false, 'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại mã OTP.", 'wait' => $wait]);
            }
        }

        $otp    = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $record = PhoneVerification::query()->create([
            'phone'      => $phone,
            'otp'        => $otp,
            'verified'   => false,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        try {
            $sent = $zalo->sendOTP($phone, $otp);
        } catch (\Throwable $e) {
            Log::error('forgot sendOtp: ' . $e->getMessage());
            $sent = false;
        }

        if (! $sent) {
            $record->delete();

            $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi OTP qua Zalo, vui lòng thử lại sau.';
            return response()->json(['success' => false, 'message' => $errorMsg]);
        }

        return response()->json([
            'success' => true,
            'phone'   => $masked,
            'message' => "Đã gửi mã OTP qua Zalo tới số {$masked}.",
            'resend'  => PhoneVerification::OTP_RESEND_INTERVAL,
        ]);
    }

    /**
     * Bước 2: xác minh OTP cho username → mở phiên đặt lại mật khẩu.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'otp'      => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.regex'    => 'Mã OTP gồm 6 chữ số.',
        ]);

        $user = User::query()->where('username', $validated['username'])->first();
        if ($user === null || empty($user->phone)) {
            return response()->json(['success' => false, 'message' => 'Tài khoản không hợp lệ, vui lòng làm lại từ đầu.']);
        }
        if ($user->status === 'locked') {
            return response()->json(['success' => false, 'message' => 'Tài khoản đang bị khoá, vui lòng liên hệ hỗ trợ.']);
        }

        $record = PhoneVerification::findLatestByPhone($user->phone);
        if ($record === null) {
            return response()->json(['success' => false, 'message' => 'Vui lòng gửi mã OTP trước.']);
        }
        if ($record->expired_at < time()) {
            return response()->json(['success' => false, 'message' => 'OTP đã hết hạn, vui lòng gửi lại mã mới.']);
        }
        if ($record->attempts >= PhoneVerification::MAX_ATTEMPTS) {
            return response()->json(['success' => false, 'message' => 'Nhập sai quá nhiều lần, vui lòng gửi lại mã mới.']);
        }
        if (! hash_equals($record->otp, $validated['otp'])) {
            $record->increment('attempts');

            return response()->json(['success' => false, 'message' => 'OTP không đúng.']);
        }

        $record->update(['verified' => true]);
        $this->openResetSession($request, $user);

        return response()->json(['success' => true, 'message' => 'Xác thực thành công, hãy nhập mật khẩu mới.']);
    }

    /**
     * Bước 3: đặt mật khẩu mới cho tài khoản đã xác minh OTP.
     * GAME TRƯỚC, WEB SAU: chưa có tài khoản game thì tạo mới bằng mật khẩu này.
     */
    public function reset(Request $request, GameApiService $gameApi): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:32', 'confirmed'],
        ], [
            'password.required'  => 'Vui lòng nhập mật khẩu mới.',
            'password.min'       => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'       => 'Mật khẩu tối đa 32 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        $user = $this->userFromResetSession($request);
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Phiên đặt lại mật khẩu đã hết hạn, vui lòng làm lại từ đầu.', 'restart' => true]);
        }

        $oldPlainPassword = $user->plain_password;
        $password = $request->input('password');

        if (! empty($user->username)) {
            $check = $gameApi->checkExists($user->username);
            if (! $check['ok']) {
                return response()->json(['success' => false, 'message' => $check['message']]);
            }
            $result = $check['exists']
                ? $gameApi->changePassword($user->username, $password)
                : $gameApi->createAccount($user->username, $password);
            if (! $result['ok']) {
                return response()->json(['success' => false, 'message' => $result['message']]);
            }
        }

        // Đăng nhập trước khi lưu để lịch sử thay đổi ghi "Người dùng" thay vì "Hệ thống".
        Auth::login($user);

        try {
            $user->forceFill([
                'password'       => Hash::make($password),
                'plain_password' => $password,
                'game_synced_at' => empty($user->username) ? $user->game_synced_at : ($user->game_synced_at ?? now()),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('forgot reset: đã xử lý trong game nhưng lỗi khi lưu web — ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Xảy ra lỗi, vui lòng liên hệ quản trị.']);
        }

        // Ghi lịch sử đổi mật khẩu
        try {
            \App\Models\UserPasswordHistory::create([
                'user_id'       => $user->id,
                'action'        => \App\Models\UserPasswordHistory::ACTION_USER_CHANGE,
                'old_password'  => $oldPlainPassword,
                'new_password'  => $password,
                'actor_type'    => 'user',
                'actor_id'      => $user->id,
                'actor_name'    => $user->name ?? $user->username,
                'ip'            => $request->ip(),
                'user_agent'    => mb_substr((string) $request->userAgent(), 0, 512),
                'game_synced'   => true,
                'game_response' => 'Đặt lại mật khẩu qua OTP Zalo thành công',
                'note'          => 'Người chơi tự đặt lại mật khẩu qua Quên mật khẩu OTP Zalo',
            ]);
        } catch (\Throwable $e) {
            Log::warning('ForgotPasswordController@reset: Không ghi được lịch sử mật khẩu: ' . $e->getMessage());
        }

        // OTP đã dùng xong, đóng phiên, đăng nhập luôn cho tiện.
        if (! empty($user->phone)) {
            PhoneVerification::query()->where('phone', $user->phone)->delete();
        }
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate();

        return response()->json([
            'success'  => true,
            'message'  => 'Đặt lại mật khẩu thành công. Dùng mật khẩu mới để đăng nhập cả web và trong game.',
            'redirect' => route('account.index'),
        ]);
    }

    private function otpRequired(): bool
    {
        return (string) (Setting::get('otp_required', '1') ?? '1') !== '0';
    }

    private function openResetSession(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, ['user_id' => $user->id, 'expires' => time() + self::RESET_TTL]);
    }

    private function userFromResetSession(Request $request): ?User
    {
        $s = $request->session()->get(self::SESSION_KEY);
        if (! is_array($s) || ($s['expires'] ?? 0) < time()) {
            return null;
        }

        $user = User::query()->find($s['user_id'] ?? 0);
        if ($user && $user->status === 'locked') {
            return null;
        }

        return $user;
    }
}
