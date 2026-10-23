<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\GameKickLog;
use App\Models\PhoneVerification;
use App\Models\Setting;
use App\Models\User;
use App\Services\GameApiService;
use App\Services\GameKickService;
use App\Services\ZaloOAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class UserAccountController extends Controller
{
    /** Thời gian cooldown tối thiểu (giây) giữa 2 lần giải kẹt của cùng 1 tài khoản (5 phút = 300s). */
    public const KICK_COOLDOWN_SECONDS = 300;

    /** Số lần giải kẹt tối đa trong 1 ngày cho mỗi tài khoản (10 lần/ngày). */
    public const KICK_DAILY_LIMIT = 10;

    /** Thời gian khóa IP nếu phát hiện hành vi spam dồn dập (60 phút = 3600s). */
    public const KICK_IP_BAN_DURATION_SECONDS = 3600;

    /** Số lần yêu cầu tối đa từ 1 địa chỉ IP trong 10 phút trước khi áp dụng IP Cooldown (tối đa 10 lần/10 phút). */
    public const KICK_IP_MAX_ATTEMPTS = 10;

    /** Thời gian cửa sổ IP Cooldown và theo dõi spam (10 phút = 600s). */
    public const KICK_IP_COOLDOWN_SECONDS = 600;

    /** Ngưỡng spam dồn dập khi đang bị chặn để kích hoạt KHÓA LUÔN IP (10 lần vi phạm liên tiếp). */
    public const KICK_IP_VIOLATION_THRESHOLD = 10;

    /**
     * Kiểm tra xem địa chỉ IP có đang bị khóa (banned) vì spam hay không.
     * @return int Số giây còn lại bị khóa, 0 nếu không bị khóa
     */
    protected function getKickIpBanRemaining(string $ip): int
    {
        if (!Cache::has("kick_ip_banned_{$ip}")) {
            return 0;
        }

        $bannedUntil = (int) Cache::get("kick_ip_banned_until_{$ip}", 0);

        return max(0, $bannedUntil - time());
    }

    /**
     * Lấy số giây cooldown còn lại của địa chỉ IP trong cửa sổ 10 phút (nếu đã dùng >= 3 lần).
     */
    protected function getKickIpCooldownRemaining(string $ip): int
    {
        $attempts = (int) Cache::get("kick_ip_count_{$ip}", 0);
        if ($attempts < self::KICK_IP_MAX_ATTEMPTS) {
            return 0;
        }

        $resetAt = (int) Cache::get("kick_ip_reset_at_{$ip}", 0);

        return max(0, $resetAt - time());
    }

    /**
     * Ghi nhận 1 lần vi phạm spam từ IP. Nếu vượt quá ngưỡng KICK_IP_VIOLATION_THRESHOLD (5 lần),
     * tự động KHÓA LUÔN IP trong KICK_IP_BAN_DURATION_SECONDS (60 phút = 3600s).
     *
     * @return bool True nếu IP vừa bị khóa hoặc đã bị khóa
     */
    protected function recordIpViolationAndCheckBan(string $ip, string $username): bool
    {
        $violationKey = "kick_ip_violations_{$ip}";

        if (!Cache::has($violationKey)) {
            Cache::put($violationKey, 1, self::KICK_IP_COOLDOWN_SECONDS);
            $violations = 1;
        } else {
            $violations = (int) Cache::increment($violationKey);
        }

        if ($violations >= self::KICK_IP_VIOLATION_THRESHOLD) {
            Cache::put("kick_ip_banned_{$ip}", true, self::KICK_IP_BAN_DURATION_SECONDS);
            Cache::put("kick_ip_banned_until_{$ip}", time() + self::KICK_IP_BAN_DURATION_SECONDS, self::KICK_IP_BAN_DURATION_SECONDS);
            Log::warning("GameKick: IP {$ip} đã bị TỰ ĐỘNG KHÓA 60 phút do phát hiện hành vi spam liên tục ({$violations} lần vi phạm, account: {$username})");
            return true;
        }

        return false;
    }

    /**
     * Phản hồi JSON khi IP bị khóa do spam.
     */
    protected function buildIpBannedResponse(string $ip, int $remaining = self::KICK_IP_BAN_DURATION_SECONDS): JsonResponse
    {
        $mins = max(1, ceil($remaining / 60));
        return response()->json([
            'success'   => false,
            'ip_banned' => true,
            'remaining' => $remaining,
            'message'   => "Địa chỉ IP ({$ip}) của bạn đã bị KHÓA {$mins} phút do phát hiện hành vi spam liên tục. Vui lòng liên hệ BQT nếu bạn nghĩ đây là sự nhầm lẫn.",
        ], 403);
    }

    /**
     * Lấy số giây cooldown còn lại trước khi tài khoản có thể giải kẹt tiếp.
     */
    protected function getKickCooldownRemaining(string $username): int
    {
        $lastKick = GameKickLog::where('name', $username)->latest('id')->first();
        if (!$lastKick) {
            return 0;
        }

        $elapsed = time() - $lastKick->created_at->getTimestamp();

        return max(0, self::KICK_COOLDOWN_SECONDS - $elapsed);
    }

    /**
     * Đếm số lần giải kẹt trong ngày hôm nay của tài khoản.
     */
    protected function getKickTodayCount(string $username): int
    {
        return GameKickLog::where('name', $username)
            ->whereDate('created_at', today())
            ->count();
    }

    public function index(): View
    {
        $user = Auth::user();
        $ip = (string) request()->ip();

        return view('frontend.account.index', [
            'user'                    => $user,
            'completion'              => $this->calcCompletion($user),
            'kickCooldownRemaining'   => $this->getKickCooldownRemaining($user->username),
            'kickTodayCount'          => $this->getKickTodayCount($user->username),
            'kickDailyLimit'          => self::KICK_DAILY_LIMIT,
            'kickIpBannedRemaining'   => $this->getKickIpBanRemaining($ip),
            'kickIpCooldownRemaining' => $this->getKickIpCooldownRemaining($ip),
        ]);
    }

    public function editProfile(): View
    {
        return view('frontend.account.profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'birthday' => ['nullable', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'gender' => ['nullable', 'integer', 'in:1,2'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'birthday.before_or_equal' => 'Ngày sinh phải từ 18 tuổi trở lên.',
        ]);

        Auth::user()->update($validated);

        return back()->with('status', 'Cập nhật thông tin thành công.');
    }

    /** AJAX — cập nhật một trường profile đơn lẻ (name/birthday/gender/email). */
    public function updateField(Request $request): JsonResponse
    {
        $field = $request->input('field');
        $value = $request->input('value');
        $userId = Auth::id();

        $ruleMap = [
            'name' => ['required', 'string', 'max:100'],
            'birthday' => ['nullable', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'gender' => ['nullable', 'integer', 'in:1,2'],
            'email' => ['required', 'email', 'unique:users,email,'.$userId],
        ];

        if (! array_key_exists($field, $ruleMap)) {
            return response()->json(['success' => false, 'message' => 'Trường không hợp lệ.'], 422);
        }

        $messages = [
            'name.required' => 'Vui lòng nhập họ tên.',
            'birthday.before_or_equal' => 'Ngày sinh phải từ 18 tuổi trở lên.',
            'gender.in' => 'Giới tính không hợp lệ.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email đã được sử dụng.',
        ];

        $v = Validator::make([$field => $value], [$field => $ruleMap[$field]], $messages);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first($field)], 422);
        }

        Auth::user()->update([$field => $value ?: null]);

        return response()->json(['success' => true, 'message' => 'Cập nhật thành công.']);
    }

    /** AJAX — Gửi OTP đổi/liên kết số điện thoại:
     * - Nếu tài khoản ĐÃ CÓ số điện thoại: gửi OTP về số HIỆN TẠI để xác thực chính chủ.
     * - Nếu tài khoản CHƯA CÓ số điện thoại: gửi OTP về số MỚI vừa nhập để xác minh.
     */
    public function sendPhoneOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $user = Auth::user();

        $v = Validator::make($request->all(), [
            'phone' => ['required', 'regex:/^(09|03|05|07|08)[0-9]{8}$/'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại mới.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first('phone')], 422);
        }

        if (! empty($user->phone) && $request->phone === $user->phone) {
            return response()->json(['success' => false, 'message' => 'Số điện thoại mới phải khác số điện thoại hiện tại.'], 422);
        }

        // Kiểm tra giới hạn số tài khoản trên mỗi số điện thoại
        if ($limitError = $this->checkPhoneAccountLimit($request->phone, $user->id)) {
            return response()->json(['success' => false, 'message' => $limitError], 422);
        }

        // Kiểm tra cooldown trên số điện thoại cũ hoặc mới
        $checkCooldownPhone = ! empty($user->phone) ? $user->phone : $request->phone;
        $latest = PhoneVerification::findLatestByPhone($checkCooldownPhone);
        if ($latest) {
            $elapsed = time() - $latest->created_at->getTimestamp();
            if ($elapsed < PhoneVerification::OTP_RESEND_INTERVAL) {
                $wait = PhoneVerification::OTP_RESEND_INTERVAL - $elapsed;

                return response()->json(['success' => false, 'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại."]);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $newPhone = $request->phone;

        // Trường hợp 1: Tài khoản ĐÃ CÓ số điện thoại (đang thực hiện đổi sang số mới)
        if (! empty($user->phone)) {
            $oldPhone = $user->phone;

            // Sinh mã OTP và gửi DUY NHẤT về số HIỆN TẠI (số cũ) để xác thực chính chủ
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            try {
                $sentOld = $zalo->sendOTP($oldPhone, $otp);
            } catch (\Throwable $e) {
                Log::error('sendPhoneOtp send old phone failed: '.$e->getMessage());
                $sentOld = false;
            }

            if (! $sentOld) {
                if ($zalo->getLastErrorCode() === -118) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Số điện thoại hiện tại của bạn chưa đăng ký Zalo. Vui lòng liên hệ BQT để được hỗ trợ!',
                    ], 422);
                }

                $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi mã OTP về số điện thoại hiện tại. Vui lòng thử lại sau ít phút.';

                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            // Xóa OTP cũ và CHỈ LƯU OTP CỦA SỐ HIỆN TẠI (Bắt buộc phải lấy OTP từ số hiện tại mới đổi được)
            PhoneVerification::whereIn('phone', [$oldPhone, $newPhone])->delete();

            PhoneVerification::create([
                'phone' => $oldPhone,
                'otp' => $otp,
                'verified' => false,
                'attempts' => 0,
                'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
            ]);

            $targetMasked = self::maskPhone($oldPhone);
            $isFakeOtp = (bool) config('services.zalo_oa.fake_otp');

            return response()->json([
                'success'      => true,
                'message'      => $isFakeOtp
                    ? "Mã OTP xác nhận đã được gửi về số hiện tại ({$targetMasked}) qua Zalo. (Mã test: {$otp})"
                    : "Mã OTP xác nhận đã được gửi về số hiện tại ({$targetMasked}) qua Zalo.",
                'target_phone' => $targetMasked,
                'dev_otp'      => $isFakeOtp ? $otp : null,
            ]);
        }

        // Trường hợp 2: Tài khoản CHƯA CÓ số điện thoại (liên kết lần đầu)
        try {
            $sent = $zalo->sendOTP($newPhone, $otp);
        } catch (\Throwable $e) {
            Log::error('sendPhoneOtp first link failed: '.$e->getMessage());
            $sent = false;
        }

        if (! $sent) {
            if ($zalo->getLastErrorCode() === -118) {
                return response()->json([
                    'success' => false,
                    'message' => 'Số điện thoại này chưa đăng ký Zalo. Vui lòng đăng ký Zalo để hoàn tất liên kết số điện thoại này.',
                ], 422);
            }

            $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi mã OTP qua Zalo. Vui lòng thử lại sau ít phút.';

            return response()->json(['success' => false, 'message' => $errorMsg], 422);
        }

        PhoneVerification::where('phone', $newPhone)->delete();

        PhoneVerification::create([
            'phone' => $newPhone,
            'otp' => $otp,
            'verified' => false,
            'attempts' => 0,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        $targetMasked = self::maskPhone($newPhone);
        $isFakeOtp = (bool) config('services.zalo_oa.fake_otp');

        return response()->json([
            'success'      => true,
            'message'      => $isFakeOtp
                ? "Mã OTP đã được gửi tới số {$targetMasked} qua Zalo. (Mã test: {$otp})"
                : "Mã OTP đã được gửi tới số {$targetMasked} qua Zalo.",
            'target_phone' => $targetMasked,
            'dev_otp'      => $isFakeOtp ? $otp : null,
        ]);
    }

    /** AJAX — Xác minh OTP và lưu số điện thoại mới:
     * - Nếu tài khoản ĐÃ CÓ số điện thoại: kiểm tra OTP của số HIỆN TẠI.
     * - Nếu tài khoản CHƯA CÓ số điện thoại: kiểm tra OTP của số MỚI.
     */
    public function verifyPhoneOtp(Request $request): JsonResponse
    {
        $user = Auth::user();

        $v = Validator::make($request->all(), [
            'phone' => ['required', 'regex:/^(09|03|05|07|08)[0-9]{8}$/'],
            'otp' => ['required', 'string', 'size:6'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại mới.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.size' => 'Mã OTP phải gồm 6 chữ số.',
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        if (! empty($user->phone) && $request->phone === $user->phone) {
            return response()->json(['success' => false, 'message' => 'Số điện thoại mới phải khác số điện thoại hiện tại.'], 422);
        }

        // Kiểm tra lại giới hạn số tài khoản trên mỗi số điện thoại trước khi lưu
        if ($limitError = $this->checkPhoneAccountLimit($request->phone, $user->id)) {
            return response()->json(['success' => false, 'message' => $limitError], 422);
        }

        // Số đã nhận OTP
        $targetPhone = ! empty($user->phone) ? $user->phone : $request->phone;

        $record = PhoneVerification::findLatestByPhone($targetPhone);

        if (! $record || $record->expired_at < time()) {
            return response()->json(['success' => false, 'message' => 'OTP đã hết hạn. Vui lòng gửi lại.'], 422);
        }
        if ($record->attempts >= PhoneVerification::MAX_ATTEMPTS) {
            return response()->json(['success' => false, 'message' => 'Quá số lần thử. Vui lòng gửi OTP mới.'], 422);
        }
        if ($record->otp !== $request->otp) {
            $record->increment('attempts');
            $remaining = PhoneVerification::MAX_ATTEMPTS - $record->attempts;

            return response()->json(['success' => false, 'message' => "OTP không đúng. Còn {$remaining} lần thử."], 422);
        }

        // Cập nhật số điện thoại mới cho user
        $newPhone = $request->phone;
        $user->update(['phone' => $newPhone]);

        // Dọn dẹp bản ghi OTP
        PhoneVerification::whereIn('phone', array_filter([$targetPhone, $newPhone]))->delete();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật số điện thoại thành công.',
            'phone_masked' => self::maskPhone($newPhone),
        ]);
    }

    /**
     * AJAX — Gửi mã OTP để giải kẹt tài khoản (Kick acc khỏi game).
     * Gửi về số điện thoại đã xác minh của tài khoản qua Zalo ZNS.
     */
    public function sendKickOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $user = Auth::user();

        if ($user->status === 'locked') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản của bạn đang bị khoá. Vui lòng liên hệ Admin.',
            ], 403);
        }

        if (empty($user->phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản chưa liên kết số điện thoại. Vui lòng cập nhật số điện thoại trước khi thực hiện giải kẹt.',
            ], 422);
        }

        $phone = $user->phone;
        $targetMasked = self::maskPhone($phone);

        // Kiểm tra cooldown giải kẹt của tài khoản (tránh spam gửi OTP khi đang cooldown)
        $cooldownWait = $this->getKickCooldownRemaining($user->username);
        if ($cooldownWait > 0) {
            return response()->json([
                'success'   => false,
                'cooldown'  => true,
                'remaining' => $cooldownWait,
                'message'   => "Tài khoản vừa thực hiện lệnh giải kẹt. Vui lòng đợi {$cooldownWait} giây nữa trước khi gửi yêu cầu tiếp theo để tránh spam máy chủ.",
            ], 429);
        }

        // Kiểm tra cooldown gửi lại OTP (tối thiểu 60s)
        $latest = PhoneVerification::findLatestByPhone($phone);
        if ($latest) {
            $elapsed = time() - $latest->created_at->getTimestamp();
            if ($elapsed < PhoneVerification::OTP_RESEND_INTERVAL) {
                $wait = PhoneVerification::OTP_RESEND_INTERVAL - $elapsed;

                return response()->json([
                    'success' => false,
                    'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại mã OTP.",
                    'wait'    => $wait,
                ], 422);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $sent = $zalo->sendOTP($phone, $otp);
        } catch (\Throwable $e) {
            Log::error('sendKickOtp failed: ' . $e->getMessage());
            $sent = false;
        }

        if (!$sent) {
            if ($zalo->getLastErrorCode() === -118) {
                return response()->json([
                    'success' => false,
                    'message' => 'Số điện thoại của bạn chưa đăng ký Zalo. Vui lòng liên hệ BQT để được hỗ trợ!',
                ], 422);
            }

            $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi mã OTP qua Zalo. Vui lòng thử lại sau ít phút.';

            return response()->json(['success' => false, 'message' => $errorMsg], 422);
        }

        PhoneVerification::where('phone', $phone)->delete();

        PhoneVerification::create([
            'phone'      => $phone,
            'otp'        => $otp,
            'verified'   => false,
            'attempts'   => 0,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        $isFakeOtp = (bool) config('services.zalo_oa.fake_otp');

        return response()->json([
            'success'      => true,
            'message'      => $isFakeOtp
                ? "Mã OTP xác thực đã được gửi về số {$targetMasked} qua Zalo. (Mã test: {$otp})"
                : "Mã OTP xác thực đã được gửi về số {$targetMasked} qua Zalo.",
            'target_phone' => $targetMasked,
            'resend'       => PhoneVerification::OTP_RESEND_INTERVAL,
            'dev_otp'      => $isFakeOtp ? $otp : null,
        ]);
    }

    /**
     * AJAX — Thực hiện giải kẹt nhân vật (Kick acc khỏi GameServer).
     * Bảo vệ bằng:
     * - Khóa IP (Auto-Ban 60 phút nếu spam dồn dập)
     * - IP Cooldown (tối đa 3 lần/10 phút từ cùng 1 IP)
     * - Giới hạn 3 lần/ngày theo tài khoản
     * - Cooldown 10 phút (600s) theo tài khoản
     * - Cache Lock chống race condition
     */
    public function executeKick(Request $request, GameKickService $kickService): JsonResponse
    {
        $user = Auth::user();
        $ip = (string) $request->ip();

        if ($user->status === 'locked') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản của bạn đang bị khoá. Vui lòng liên hệ Admin.',
            ], 403);
        }

        // 1. Kiểm tra nếu IP đang bị KHÓA do spam dồn dập trước đó
        $ipBanRemaining = $this->getKickIpBanRemaining($ip);
        if ($ipBanRemaining > 0) {
            return $this->buildIpBannedResponse($ip, $ipBanRemaining);
        }

        // 2. Kiểm tra hạn mức giải kẹt trong ngày (tối đa 3 lần/ngày)
        $todayCount = $this->getKickTodayCount($user->username);
        if ($todayCount >= self::KICK_DAILY_LIMIT) {
            // Cố tình spam khi đã hết lượt trong ngày -> tính vi phạm IP, nếu spam nhiều quá sẽ khóa luôn IP!
            if ($this->recordIpViolationAndCheckBan($ip, $user->username)) {
                return $this->buildIpBannedResponse($ip);
            }

            return response()->json([
                'success'     => false,
                'daily_limit' => true,
                'today_count' => $todayCount,
                'max_limit'   => self::KICK_DAILY_LIMIT,
                'message'     => 'Tài khoản của bạn đã sử dụng hết ' . self::KICK_DAILY_LIMIT . ' lượt giải kẹt trong ngày. Vui lòng thử lại vào ngày mai hoặc liên hệ BQT để được hỗ trợ.',
            ], 429);
        }

        // 3. Kiểm tra IP Cooldown (tối đa 3 lần / 10 phút từ cùng 1 IP)
        $ipCooldown = $this->getKickIpCooldownRemaining($ip);
        if ($ipCooldown > 0) {
            // Cố tình spam khi IP đang cooldown -> tính vi phạm IP, nếu spam nhiều quá sẽ khóa luôn IP!
            if ($this->recordIpViolationAndCheckBan($ip, $user->username)) {
                return $this->buildIpBannedResponse($ip);
            }

            $mins = max(1, ceil($ipCooldown / 60));
            return response()->json([
                'success'     => false,
                'cooldown'    => true,
                'remaining'   => $ipCooldown,
                'today_count' => $todayCount,
                'max_limit'   => self::KICK_DAILY_LIMIT,
                'message'     => "Địa chỉ IP của bạn đang trong thời gian chờ (đã dùng tối đa " . self::KICK_IP_MAX_ATTEMPTS . " lần/10 phút). Vui lòng đợi {$mins} phút nữa.",
            ], 429);
        }

        // 4. Chống race condition / spam đồng thời bằng Cache Lock
        $lock = Cache::lock("kick_lock_{$user->username}", 15);
        if (!$lock->get()) {
            return response()->json([
                'success' => false,
                'message' => 'Hệ thống đang xử lý một yêu cầu giải kẹt khác của bạn, vui lòng đợi trong giây lát.',
            ], 429);
        }

        try {
            // 5. Chống spam liên tục: Cooldown 5 phút (300s) giữa 2 lần giải kẹt theo tài khoản
            $cooldownWait = $this->getKickCooldownRemaining($user->username);
            if ($cooldownWait > 0) {
                // Cố tình spam khi tài khoản đang trong thời gian chờ 5 phút -> tính vi phạm IP, nếu spam nhiều quá sẽ khóa luôn IP!
                if ($this->recordIpViolationAndCheckBan($ip, $user->username)) {
                    return $this->buildIpBannedResponse($ip);
                }

                $mins = ceil($cooldownWait / 60);
                return response()->json([
                    'success'     => false,
                    'cooldown'    => true,
                    'remaining'   => $cooldownWait,
                    'today_count' => $todayCount,
                    'max_limit'   => self::KICK_DAILY_LIMIT,
                    'message'     => "Tài khoản vừa thực hiện lệnh giải kẹt. Vui lòng đợi {$cooldownWait} giây (khoảng {$mins} phút) trước khi gửi yêu cầu tiếp theo.",
                ], 429);
            }

            // Ghi nhận lượt sử dụng cho IP trong cửa sổ 10 phút
            $ipAttemptKey = "kick_ip_count_{$ip}";
            $currentAttempts = (int) Cache::get($ipAttemptKey, 0);
            if ($currentAttempts === 0) {
                Cache::put($ipAttemptKey, 1, self::KICK_IP_COOLDOWN_SECONDS);
                Cache::put("kick_ip_reset_at_{$ip}", time() + self::KICK_IP_COOLDOWN_SECONDS, self::KICK_IP_COOLDOWN_SECONDS);
            } else {
                Cache::increment($ipAttemptKey);
            }

            // Gọi API Kick GameServer v2
            $result = $kickService->kick(
                type: 'account',
                name: $user->username,
                by: $user->username,
                reason: 'Tự giải kẹt nhân vật',
                userId: $user->id
            );

            try {
                \App\Models\UserChangeLog::create([
                    'user_id'        => $user->id,
                    'action'         => 'Giải kẹt tài khoản: ' . ($result['ok'] ? 'Thành công' : ($result['msg'] ?: 'Không thành công')),
                    'changed_fields' => [
                        'kick' => [null, $result['ok'] ? 'Thành công (đã ngắt kết nối game)' : ($result['msg'] ?: 'Thất bại')],
                    ],
                    'actor_type'     => 'user',
                    'actor_id'       => $user->id,
                    'actor_name'     => $user->username ?? $user->name,
                    'ip'             => $request->ip(),
                    'user_agent'     => $request->userAgent(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('executeKick log UserChangeLog failed: ' . $e->getMessage());
            }

            if ($result['ok']) {
                Cache::forget("kick_ip_violations_{$ip}");

                return response()->json([
                    'success'     => true,
                    'code'        => '1',
                    'result'      => 'kicked',
                    'cooldown'    => self::KICK_COOLDOWN_SECONDS,
                    'today_count' => $todayCount + 1,
                    'max_limit'   => self::KICK_DAILY_LIMIT,
                    'message'     => $result['msg'] ?: 'Đã kick acc thành công, vui lòng đợi 1 phút rồi login lại.',
                ]);
            }

            if ($result['code'] === '0') {
                return response()->json([
                    'success'     => true,
                    'code'        => '0',
                    'result'      => 'pending',
                    'cooldown'    => self::KICK_COOLDOWN_SECONDS,
                    'today_count' => $todayCount + 1,
                    'max_limit'   => self::KICK_DAILY_LIMIT,
                    'message'     => 'Yêu cầu đang được GameServer xử lý. Vui lòng đợi trong giây lát rồi đăng nhập lại vào game.',
                ]);
            }

            return response()->json([
                'success'     => false,
                'code'        => $result['code'],
                'result'      => $result['result'],
                'cooldown'    => self::KICK_COOLDOWN_SECONDS,
                'today_count' => $todayCount + 1,
                'max_limit'   => self::KICK_DAILY_LIMIT,
                'message'     => $result['msg'] ?: 'Không thể giải kẹt tài khoản lúc này, vui lòng thử lại sau.',
            ], 422);
        } finally {
            $lock->release();
        }
    }

    public function security(): View
    {
        return view('frontend.account.security');
    }

    public function changePassword(Request $request, GameApiService $gameApi): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:6', 'max:32', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max' => 'Mật khẩu tối đa 32 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        $user = Auth::user();

        if ($user->status === 'locked') {
            return back()->with('error', 'Tài khoản của bạn đã bị khoá. Vui lòng liên hệ Admin để được hỗ trợ.');
        }

        // API game không kiểm mật khẩu cũ — việc xác minh danh tính là của phía web.
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        // 1. Xử lý phía game TRƯỚC — thất bại thì không đụng tới mật khẩu web,
        //    tránh cảnh web một mật khẩu còn game một mật khẩu khác.
        //    User cũ (đăng ký trước khi có API) có thể chưa có tài khoản game:
        //    kiểm tra rồi TẠO MỚI bằng mật khẩu mới thay vì đổi.
        $check = $gameApi->checkExists($user->username);
        if (! $check['ok']) {
            return back()->withErrors(['password' => $check['message']]);
        }

        $createdInGame = false;
        if ($check['exists']) {
            $result = $gameApi->changePassword($user->username, $request->password);
        } else {
            $result = $gameApi->createAccount($user->username, $request->password);
            $createdInGame = $result['ok'];
        }
        if (! $result['ok']) {
            return back()->withErrors(['password' => $result['message']]);
        }

        // 2. Game xong thì mới ghi mật khẩu mới xuống web + lưu mật khẩu rõ + đánh dấu đã có TK game.
        $oldPlainPassword = $user->plain_password;
        try {
            $user->forceFill([
                'password' => Hash::make($request->password),
                'plain_password' => $request->password,
                'game_synced_at' => $user->game_synced_at ?? now(),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('changePassword: đã xử lý trong game nhưng lỗi khi lưu web — '.$e->getMessage());

            return back()->withErrors([
                'password' => 'Xảy ra lỗi, vui lòng liên hệ quản trị.',
            ]);
        }

        // Ghi lịch sử đổi mật khẩu
        try {
            \App\Models\UserPasswordHistory::create([
                'user_id'       => $user->id,
                'action'        => \App\Models\UserPasswordHistory::ACTION_USER_CHANGE,
                'old_password'  => $oldPlainPassword,
                'new_password'  => $request->password,
                'actor_type'    => 'user',
                'actor_id'      => $user->id,
                'actor_name'    => $user->name ?? $user->username,
                'ip'            => $request->ip(),
                'user_agent'    => mb_substr((string) $request->userAgent(), 0, 512),
                'game_synced'   => true,
                'game_response' => $result['message'] ?? 'Thành công',
                'note'          => 'Người chơi đổi mật khẩu trong trang quản lý tài khoản',
            ]);
        } catch (\Throwable $e) {
            Log::warning('UserAccountController@changePassword: Không ghi được lịch sử mật khẩu: ' . $e->getMessage());
        }

        return back()->with('status', $createdInGame
            ? 'Đổi mật khẩu thành công. Tài khoản game của bạn đã được tạo, đăng nhập game bằng mật khẩu mới này.'
            : 'Đổi mật khẩu thành công.');
    }

    /** Lịch sử thay đổi thông tin của chính mình (ghi bởi UserObserver). */
    public function changes(): View
    {
        $logs = Auth::user()->changeLogs()->paginate(20);

        return view('frontend.account.changes', compact('logs'));
    }

    public function deposits(): View
    {
        $deposits = Deposit::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(15);

        return view('frontend.account.deposits', compact('deposits'));
    }

    /** Lịch sử giải kẹt / kick tài khoản khỏi game của chính user. */
    public function kickHistory(): View
    {
        $user = Auth::user();
        $logs = GameKickLog::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('name', $user->username);
            })
            ->latest('id')
            ->paginate(15);

        $phoneMasked = self::maskPhone($user->phone);
        $kickCooldownRemaining = $this->getKickCooldownRemaining($user->username);
        $kickTodayCount = $this->getKickTodayCount($user->username);
        $kickDailyLimit = self::KICK_DAILY_LIMIT;
        $ip = (string) request()->ip();

        return view('frontend.account.kick-history', [
            'user'                    => $user,
            'logs'                    => $logs,
            'phoneMasked'             => $phoneMasked,
            'kickCooldownRemaining'   => $kickCooldownRemaining,
            'kickTodayCount'          => $kickTodayCount,
            'kickDailyLimit'          => $kickDailyLimit,
            'kickIpBannedRemaining'   => $this->getKickIpBanRemaining($ip),
            'kickIpCooldownRemaining' => $this->getKickIpCooldownRemaining($ip),
        ]);
    }

    public function giftcode(): View
    {
        return view('frontend.account.giftcode');
    }

    public function redeemGiftcode(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:50']],
            ['code.required' => 'Vui lòng nhập mã giftcode.']);

        return back()->with('error', 'Mã giftcode không hợp lệ hoặc đã được sử dụng.');
    }

    private function calcCompletion($user): int
    {
        $checks = [
            ! empty($user->username),
            ! empty($user->name),
            ! empty($user->birthday),
            ! empty($user->phone),
            ! empty($user->email),
            ! empty($user->gender),
        ];

        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    }

    /**
     * Kiểm tra giới hạn số tài khoản liên kết trên mỗi số điện thoại.
     * Trả về chuỗi thông báo lỗi nếu vượt quá giới hạn, hoặc null nếu hợp lệ.
     */
    private function checkPhoneAccountLimit(string $phone, int $currentUserId): ?string
    {
        $maxPhone = max(1, (int) (Setting::get('max_accounts_per_phone', 4) ?: 4));
        $usedCount = User::query()
            ->where('phone', $phone)
            ->where('id', '!=', $currentUserId)
            ->count();

        if ($usedCount >= $maxPhone) {
            return "Số điện thoại này đã đạt giới hạn tối đa {$maxPhone} tài khoản liên kết.";
        }

        return null;
    }

    public static function maskPhone(?string $phone): string
    {
        if (! $phone || strlen($phone) < 10) {
            return $phone ?? '';
        }

        return substr($phone, 0, 3).'*****'.substr($phone, -3);
    }

    public static function rankLabel(int $xu): string
    {
        return match (true) {
            $xu >= 100_000 => 'Kim Cương',
            $xu >= 10_000 => 'Vàng',
            $xu >= 1_000 => 'Bạc',
            default => 'Thành viên',
        };
    }
}
