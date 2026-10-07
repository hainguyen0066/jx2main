<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PhoneVerification;
use App\Models\Setting;
use App\Models\User;
use App\Services\ZaloOAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Đăng ký 1 trang (/dang-ky) + xác thực SĐT tách riêng (/verify-phone):
 *   1. POST /dang-ky      : validate TOÀN BỘ thông tin, lưu tạm vào session,
 *                            gửi OTP → redirect /verify-phone.
 *                            (otp_required = 0 → đăng ký luôn, bỏ qua verify)
 *   2. GET  /verify-phone : trang nhập OTP 6 ô tách rời (cần session đăng ký).
 *   3. POST /verify-phone : đúng OTP → completeRegistration(): tạo game trước,
 *                            web sau (email NULL, user bổ sung sau) → chuyển về trang đăng nhập.
 *
 * Mật khẩu nằm tạm trong session (mã hoá bằng APP_KEY qua session driver),
 * hết hạn sau 15 phút hoặc khi đăng ký xong.
 */
class RegisterController extends Controller
{
    private const SESSION_KEY = 'pending_registration';
    private const PENDING_TTL = 900; // 15 phút

    private const PHONE_REGEX = '/^(09|03|05|07|08)[0-9]{8}$/';

    /**
     * Bước 1: nhận toàn bộ form đăng ký, validate, gửi OTP, chuyển sang verify.
     */
    public function submit(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        // Form đăng ký đã lược bỏ email / giới tính / địa chỉ (theo yêu cầu vận hành).
        // users.email nullable — user tự bổ sung sau trong trang hồ sơ.
        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:100'],
            'birthday' => ['required', 'date', 'before_or_equal:' . Carbon::now()->subYears(18)->toDateString()],
            'phone'    => ['required', 'string', 'regex:' . self::PHONE_REGEX],
            'username' => ['required', 'string', 'min:8', 'max:16', 'regex:/^[a-zA-Z0-9]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:32', 'confirmed'],
        ], [
            'fullname.required'        => 'Vui lòng nhập họ tên.',
            'birthday.required'        => 'Vui lòng chọn ngày sinh.',
            'birthday.before_or_equal' => 'Người chơi đăng ký phải đủ 18 tuổi trở lên.',
            'phone.required'           => 'Vui lòng nhập số điện thoại.',
            'phone.regex'              => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
            'username.required'        => 'Vui lòng nhập tên đăng nhập.',
            'username.min'             => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.max'             => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.regex'           => 'Tên đăng nhập chỉ gồm chữ cái và số, không dùng ký tự đặc biệt.',
            'username.unique'          => 'Tài khoản đã tồn tại.',
            'password.required'        => 'Vui lòng nhập mật khẩu.',
            'password.min'             => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'             => 'Mật khẩu tối đa 32 ký tự.',
            'password.confirmed'      => 'Xác nhận mật khẩu không khớp.',
        ]);

        // Username trùng trong GAME (unique:users chỉ bắt được trùng trên web).
        // API check lỗi thì bỏ qua — createAccount ở bước cuối vẫn chặn được.
        $check = app(\App\Services\GameApiService::class)->checkExists($validated['username']);
        if ($check['ok'] && $check['exists']) {
            return response()->json(['success' => false, 'message' => 'Tài khoản đã tồn tại.']);
        }

        // Chặn nếu số điện thoại đã có tài khoản bị khoá
        if (User::hasLockedAccountWithPhone($validated['phone'])) {
            return response()->json(['success' => false, 'message' => 'Bạn có tài khoản bị khoá, không thể đăng ký mới.']);
        }

        // Giới hạn số tài khoản trên mỗi SĐT / email — chặn sớm trước khi gửi OTP.
        $maxPhone = max(1, (int) (Setting::get('max_accounts_per_phone', 10) ?: 10));
        if (User::query()->where('phone', $validated['phone'])->count() >= $maxPhone) {
            return response()->json(['success' => false, 'message' => "Số điện thoại này đã đạt giới hạn {$maxPhone} tài khoản đăng ký."]);
        }
        unset($validated['password_confirmation']);
        $request->session()->put(self::SESSION_KEY, ['data' => $validated, 'expires' => time() + self::PENDING_TTL]);

        // OTP tắt (test local) → đăng ký thẳng, không cần verify.
        if (! $this->otpRequired()) {
            return $this->completeRegistration($request);
        }

        $send = $this->sendOtp($validated['phone'], $zalo);
        if (! $send['ok']) {
            return response()->json(['success' => false, 'message' => $send['message']]);
        }

        return response()->json(['success' => true, 'redirect' => route('verify.phone')]);
    }

    /** Bước 2: trang nhập OTP 6 ô. Không có session đăng ký → quay về /dang-ky. */
    public function showVerify(Request $request): View|RedirectResponse
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            return redirect()->route('register.page');
        }

        $devOtp = null;
        if (config('services.zalo_oa.fake_otp')) {
            $devOtp = PhoneVerification::findLatestByPhone($pending['phone'])?->otp;
        }

        return view('frontend.auth.verify-phone', [
            'maskedPhone' => UserAccountController::maskPhone($pending['phone']),
            'devOtp'      => $devOtp,
        ]);
    }

    /** Bước 3: xác thực OTP → tạo tài khoản (game trước, web sau) → đăng nhập. */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.regex'    => 'Mã OTP gồm 6 chữ số.',
        ]);

        $pending = $this->pending($request);
        if ($pending === null) {
            return response()->json(['success' => false, 'message' => 'Phiên đăng ký đã hết hạn, vui lòng đăng ký lại.', 'restart' => route('register.page')]);
        }

        $record = PhoneVerification::findLatestByPhone($pending['phone']);
        if ($record === null) {
            return response()->json(['success' => false, 'message' => 'Vui lòng gửi mã OTP trước.']);
        }
        if ($record->expired_at < time()) {
            return response()->json(['success' => false, 'message' => 'OTP đã hết hạn, vui lòng bấm gửi lại mã.']);
        }
        if ($record->attempts >= PhoneVerification::MAX_ATTEMPTS) {
            return response()->json(['success' => false, 'message' => 'Nhập sai quá nhiều lần, vui lòng bấm gửi lại mã.']);
        }
        if (! hash_equals($record->otp, $request->input('otp'))) {
            $record->increment('attempts');

            return response()->json(['success' => false, 'message' => 'Mã OTP không đúng, vui lòng kiểm tra lại.']);
        }

        $record->update(['verified' => true]);

        return $this->completeRegistration($request);
    }

    /** Gửi lại OTP cho SĐT trong phiên đăng ký (tôn trọng throttle 60s). */
    public function resend(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            return response()->json(['success' => false, 'message' => 'Phiên đăng ký đã hết hạn, vui lòng đăng ký lại.', 'restart' => route('register.page')]);
        }

        if (User::hasLockedAccountWithPhone($pending['phone'])) {
            return response()->json(['success' => false, 'message' => 'Bạn có tài khoản bị khoá, không thể đăng ký mới.', 'restart' => route('register.page')]);
        }

        $send = $this->sendOtp($pending['phone'], $zalo);

        return response()->json([
            'success' => $send['ok'],
            'message' => $send['ok'] ? 'Đã gửi lại mã OTP qua Zalo.' : $send['message'],
            'wait'    => $send['wait'] ?? null,
        ]);
    }

    /**
     * Tạo tài khoản từ dữ liệu trong session — GAME TRƯỚC, WEB SAU.
     * KHÔNG tự đăng nhập: chuyển về trang đăng nhập để user tự đăng nhập.
     * Email không thu thập ở form → để NULL, user tự bổ sung sau trong hồ sơ.
     */
    private function completeRegistration(Request $request): JsonResponse
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            return response()->json(['success' => false, 'message' => 'Phiên đăng ký đã hết hạn, vui lòng đăng ký lại.', 'restart' => route('register.page')]);
        }

        if (User::hasLockedAccountWithPhone($pending['phone'])) {
            return response()->json(['success' => false, 'message' => 'Bạn có tài khoản bị khoá, không thể đăng ký mới.', 'restart' => route('register.page')]);
        }

        // 1. Tạo tài khoản game TRƯỚC — thất bại thì không tạo web account.
        $gameApi = app(\App\Services\GameApiService::class);
        $result  = $gameApi->createAccount($pending['username'], $pending['password']);
        if (! $result['ok']) {
            return response()->json(['success' => false, 'message' => $result['message']]);
        }

        // 2. Game xong mới ghi user xuống web.
        try {
            $user = \Illuminate\Support\Facades\DB::transaction(function () use ($pending) {
                $user = User::query()->create([
                    'name'           => $pending['fullname'],
                    'username'       => $pending['username'],
                    'email'          => null,
                    'phone'          => $pending['phone'],
                    'birthday'       => $pending['birthday'],
                    'password'       => \Illuminate\Support\Facades\Hash::make($pending['password']),
                    'plain_password' => $pending['password'],
                ]);
                $user->forceFill(['game_synced_at' => now()])->save();

                // OTP đã dùng xong, xoá để không tái sử dụng.
                PhoneVerification::query()->where('phone', $pending['phone'])->delete();

                return $user;
            });
        } catch (\Throwable $e) {
            Log::error('register complete: đã tạo trong game nhưng lỗi khi lưu web — ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Đăng ký thất bại, vui lòng thử lại.']);
        }

        $request->session()->forget(self::SESSION_KEY);

        return response()->json([
            'success'  => true,
            'message'  => 'Đăng ký thành công! Vui lòng đăng nhập.',
            'redirect' => route('login.page'),
        ]);
    }

    /** @return array<string, mixed>|null Dữ liệu đăng ký đang chờ, null nếu hết hạn. */
    private function pending(Request $request): ?array
    {
        $s = $request->session()->get(self::SESSION_KEY);
        if (! is_array($s) || ($s['expires'] ?? 0) < time()) {
            return null;
        }

        return $s['data'] ?? null;
    }

    private function otpRequired(): bool
    {
        return (string) (Setting::get('otp_required', '1') ?? '1') !== '0';
    }

    /**
     * Sinh + gửi OTP qua Zalo, tôn trọng khoảng cách 60s giữa 2 lần gửi.
     *
     * @return array{ok: bool, message?: string, wait?: int}
     */
    private function sendOtp(string $phone, ZaloOAService $zalo): array
    {
        $last = PhoneVerification::findLatestByPhone($phone);
        if ($last !== null) {
            $wait = PhoneVerification::OTP_RESEND_INTERVAL - (time() - $last->created_at->getTimestamp());
            if ($wait > 0) {
                return ['ok' => false, 'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại mã OTP.", 'wait' => $wait];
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
            Log::error('register submit sendOtp: ' . $e->getMessage());
            $sent = false;
        }

        if (! $sent) {
            $record->delete();

            $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi OTP qua Zalo, vui lòng thử lại sau.';
            return ['ok' => false, 'message' => $errorMsg];
        }

        return ['ok' => true];
    }
}
