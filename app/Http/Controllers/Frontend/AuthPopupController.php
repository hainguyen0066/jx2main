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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Popup đăng ký/đăng nhập frontend (AJAX JSON):
 *  - sendOtp/verifyOtp: xác thực số điện thoại qua Zalo OA ZNS.
 *  - register: đăng ký MỚI — bắt buộc phone đã verify OTP.
 *  - loginPopup: đăng nhập bằng username hoặc email.
 *  - zaloAuthorize/zaloOauthCallback: bootstrap token Zalo OA (1 lần, admin).
 */
class AuthPopupController extends Controller
{
    private const PHONE_REGEX = '/^(09|03|05|07|08)[0-9]{8}$/';

    /**
     * Có bắt buộc xác thực OTP khi đăng ký không.
     * Tắt qua cấu hình admin để test local; mặc định luôn BẬT nếu chưa có setting.
     */
    private function otpRequired(): bool
    {
        return (string) (Setting::get('otp_required', '1') ?? '1') !== '0';
    }

    /**
     * Kiểm tra tên đăng nhập còn khả dụng (chưa tồn tại).
     * Gọi từ step 1 trước khi chuyển sang step 2.
     */
    public function checkUsername(Request $request): JsonResponse
    {
        // Username luôn lưu chữ thường (game không phân biệt hoa/thường).
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:8', 'max:16', 'regex:/^[a-zA-Z0-9]+$/'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.min'      => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.max'      => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.regex'    => 'Tên đăng nhập chỉ gồm chữ cái và số, không dùng ký tự đặc biệt.',
        ]);

        // Trùng trên WEB
        if (User::query()->where('username', $validated['username'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Tài khoản đã tồn tại.']);
        }

        // Trùng trong GAME (user cũ tạo thẳng ingame, chưa có trên web).
        // API check lỗi/không kết nối được thì bỏ qua — bước tạo tài khoản game sẽ chặn sau.
        $check = app(\App\Services\GameApiService::class)->checkExists($validated['username']);
        if ($check['ok'] && $check['exists']) {
            return response()->json(['success' => false, 'message' => 'Tài khoản đã tồn tại.']);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Kiểm tra số điện thoại còn khả dụng (chưa đạt giới hạn tài khoản).
     * Gọi từ step 2 trước khi chuyển sang step 3 gửi OTP.
     */
    public function checkPhone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex'    => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
        ]);

        $phone = $validated['phone'];
        $max = max(1, (int) (Setting::get('max_accounts_per_phone', 4) ?: 4));

        if (User::query()->where('phone', $phone)->where('status', '!=', 'locked')->count() >= $max) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại này đã đạt giới hạn ' . $max . ' tài khoản đăng ký.',
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Kiểm tra email còn khả dụng (chưa đạt giới hạn tài khoản).
     * Gọi từ step 2 trước khi chuyển sang step 3 gửi OTP.
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
        ]);

        $email = $validated['email'];
        $max = max(1, (int) (Setting::get('max_accounts_per_email', 10) ?: 10));

        if (User::query()->where('email', $email)->where('status', '!=', 'locked')->count() >= $max) {
            return response()->json([
                'success' => false,
                'message' => 'Email này đã đạt giới hạn ' . $max . ' tài khoản đăng ký.',
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Gửi mã OTP qua Zalo ZNS cho số điện thoại đăng ký.
     */
    public function sendOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
        ]);

        // OTP đang tắt thì không gửi ZNS — tránh tốn quota khi test local.
        if (! $this->otpRequired()) {
            return response()->json(['success' => false, 'message' => 'Xác thực OTP đang được tắt.']);
        }

        $phone = $validated['phone'];

        // Kiểm tra giới hạn số tài khoản trên mỗi số điện thoại (tối đa 4 tài khoản hoạt động, tài khoản bị khoá không tính)
        $max = max(1, (int) (Setting::get('max_accounts_per_phone', 4) ?: 4));
        if (User::query()->where('phone', $phone)->where('status', '!=', 'locked')->count() >= $max) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại này đã đạt giới hạn ' . $max . ' tài khoản đăng ký.',
            ]);
        }

        // Throttle: tối thiểu 60 giây giữa 2 lần gửi cho cùng 1 số.
        $last = PhoneVerification::findLatestByPhone($phone);
        if ($last !== null) {
            $secondsPassed = time() - $last->created_at->getTimestamp();
            if ($secondsPassed < PhoneVerification::OTP_RESEND_INTERVAL) {
                $wait = PhoneVerification::OTP_RESEND_INTERVAL - $secondsPassed;

                return response()->json([
                    'success' => false,
                    'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại mã OTP.",
                ]);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = PhoneVerification::query()->create([
            'phone' => $phone,
            'otp' => $otp,
            'verified' => false,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        try {
            $sent = $zalo->sendOTP($phone, $otp);
        } catch (\Throwable $e) {
            Log::error('sendOtp: ' . $e->getMessage());
            $sent = false;
        }

        if (! $sent) {
            // Gửi thất bại thì xoá luôn mã vừa sinh, tránh để lại OTP "ảo" mà
            // người dùng không nhận được, chặn oan lần gửi kế bởi throttle.
            $record->delete();

            $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi OTP qua Zalo, vui lòng thử lại sau.';
            return response()->json([
                'success' => false,
                'message' => $errorMsg,
            ]);
        }

        $message = config('services.zalo_oa.fake_otp')
            ? "Đã gửi OTP qua Zalo. (Mã test: {$otp})"
            : 'Đã gửi OTP qua Zalo.';

        return response()->json(['success' => true, 'message' => $message]);
    }

    /**
     * Xác thực mã OTP theo số điện thoại.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
            'otp' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.regex' => 'Mã OTP gồm 6 chữ số.',
        ]);

        $record = PhoneVerification::findLatestByPhone($validated['phone']);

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

        return response()->json(['success' => true, 'message' => 'Xác thực số điện thoại thành công.']);
    }

    /**
     * Đăng ký tài khoản mới — chỉ khi phone đã verify OTP (trong 30 phút).
     */
    public function register(Request $request): JsonResponse
    {
        // Username luôn lưu chữ thường (game không phân biệt hoa/thường).
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:100'],
            'birthday' => ['required', 'date', 'before_or_equal:' . Carbon::now()->subYears(18)->toDateString()],
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
            'email' => ['required', 'string', 'email', 'max:255'],
            'username' => ['required', 'string', 'min:8', 'max:16', 'regex:/^[a-zA-Z0-9]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'gender' => ['required', 'integer', 'in:1,2'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'fullname.required' => 'Vui lòng nhập họ tên.',
            'fullname.required' => 'Vui lòng nhập họ tên.',
            'birthday.required' => 'Vui lòng nhập ngày sinh.',
            'birthday.before_or_equal' => 'Người chơi đăng ký phải đủ 18 tuổi trở lên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
            'phone.unique' => 'Số điện thoại đã được sử dụng.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email đã được sử dụng.',
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.min' => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.max' => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.regex' => 'Tên đăng nhập chỉ gồm chữ cái và số, không dùng ký tự đặc biệt.',
            'username.unique' => 'Tên đăng nhập đã tồn tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max' => 'Mật khẩu tối đa 32 ký tự.',
            'gender.required' => 'Vui lòng chọn giới tính.',
            'gender.in' => 'Vui lòng chọn giới tính.',
        ]);

        // Điểm mấu chốt: số điện thoại BẮT BUỘC đã xác thực OTP.
        // Chỉ bỏ qua khi admin tắt otp_required (dùng cho test local).
        if ($this->otpRequired() && ! PhoneVerification::isPhoneVerified($validated['phone'])) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại chưa được xác thực OTP.',
            ]);
        }

        // Kiểm tra giới hạn số tài khoản trên mỗi số điện thoại (tối đa 4 tài khoản hoạt động, tài khoản bị khoá không tính)
        $max = max(1, (int) (Setting::get('max_accounts_per_phone', 4) ?: 4));
        if (User::query()->where('phone', $validated['phone'])->where('status', '!=', 'locked')->count() >= $max) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại này đã đạt giới hạn ' . $max . ' tài khoản đăng ký.',
            ]);
        }

        // Kiểm tra giới hạn số tài khoản trên mỗi email
        $maxEmail = max(1, (int) (Setting::get('max_accounts_per_email', 10) ?: 10));
        if (User::query()->where('email', $validated['email'])->count() >= $maxEmail) {
            return response()->json([
                'success' => false,
                'message' => 'Email này đã đạt giới hạn ' . $maxEmail . ' tài khoản đăng ký.',
            ]);
        }

        try {
            // 1. Tạo tài khoản game TRƯỚC — nếu thất bại không tạo web account
            $gameApi = app(\App\Services\GameApiService::class);
            $gameResult = $gameApi->createAccount($validated['username'], $validated['password']);
            if (! $gameResult['ok']) {
                return response()->json(['success' => false, 'message' => $gameResult['message']]);
            }

            // 2. Tạo web account + xoá OTP
            $user = DB::transaction(function () use ($validated) {
                $user = User::query()->create([
                    'name'     => $validated['fullname'],
                    'username' => $validated['username'],
                    'email'    => $validated['email'],
                    'phone'    => $validated['phone'],
                    'birthday' => $validated['birthday'],
                    'gender'   => $validated['gender'],
                    'address'  => $validated['address'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'plain_password' => $validated['password'],
                ]);

                // register.php đã OK ở bước 1 → chắc chắn có tài khoản game.
                $user->forceFill(['game_synced_at' => now()])->save();

                // OTP đã dùng xong, xoá để không tái sử dụng.
                PhoneVerification::query()->where('phone', $validated['phone'])->delete();

                return $user;
            });
        } catch (\Throwable $e) {
            Log::error('register popup: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Đăng ký thất bại, vui lòng thử lại.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Đăng ký thành công.',
            'redirect' => route('account.index'),
        ]);
    }

    /**
     * Đăng nhập từ popup bằng username hoặc email.
     */
    public function loginPopup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập hoặc email.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $rawLogin = trim((string) $validated['username']);
        $isEmail = (bool) filter_var($rawLogin, FILTER_VALIDATE_EMAIL);

        // 1. Kiểm tra tài khoản tồn tại theo username, email hoặc số điện thoại
        $targetUser = User::query()
            ->where(function ($q) use ($rawLogin, $isEmail) {
                if ($isEmail) {
                    $q->where('email', $rawLogin);
                } else {
                    $q->where('username', strtolower($rawLogin))
                      ->orWhere('username', $rawLogin)
                      ->orWhere('email', $rawLogin)
                      ->orWhere('phone', $rawLogin);
                }
            })
            ->first();

        // 2. NẾU TÀI KHOẢN ĐANG BỊ KHOÁ -> BÁO NGAY TRƯỚC KHI KIỂM TRA MẬT KHẨU
        if ($targetUser && $targetUser->status === 'locked') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản của bạn đã bị khoá. Vui lòng liên hệ Admin để được hỗ trợ.',
            ]);
        }

        // Nếu người chơi nhập số điện thoại mà số này có tài khoản bị khoá
        if (! $isEmail && preg_match('/^[0-9]{9,12}$/', $rawLogin)) {
            $lockedWithPhone = User::query()->where('phone', $rawLogin)->where('status', 'locked')->exists();
            if ($lockedWithPhone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản của bạn đã bị khoá. Vui lòng liên hệ Admin để được hỗ trợ.',
                ]);
            }
        }

        // 3. Chỉ khi tài khoản KHÔNG bị khoá mới kiểm tra mật khẩu
        if (! $targetUser || ! Hash::check($validated['password'], $targetUser->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
            ]);
        }

        Auth::login($targetUser, $request->boolean('remember'));

        $request->session()->regenerate();

        // Đăng nhập đúng = mật khẩu rõ chắc chắn đúng → lưu lại cho user cũ chưa có.
        Auth::user()->rememberPlainPassword($validated['password']);

        return response()->json([
            'success' => true,
            'message' => 'Đăng nhập thành công.',
            'redirect' => route('account.index'),
        ]);
    }

    /**
     * Bootstrap 1 lần: redirect sang trang cấp quyền của Zalo.
     * Truy cập: /zalo-authorize?key=<setup_key trong .env>
     */
    public function zaloAuthorize(Request $request, ZaloOAService $zalo): RedirectResponse
    {
        $setupKey = Setting::get('zalo_setup_key') ?: (string) config('services.zalo_oa.setup_key', '');

        if ($setupKey === '' || $request->query('key') !== $setupKey) {
            abort(403, 'Không có quyền truy cập.');
        }

        return redirect()->away($zalo->getAuthorizeUrl($setupKey));
    }

    /**
     * Zalo redirect về đây sau khi admin cấp quyền, kèm "code".
     * "state" phải khớp setup_key.
     */
    public function zaloOauthCallback(Request $request, ZaloOAService $zalo)
    {
        $setupKey = Setting::get('zalo_setup_key') ?: (string) config('services.zalo_oa.setup_key', '');
        $code = (string) $request->query('code');

        // Zalo OA v4 đôi khi không trả state trong callback — chỉ reject nếu state có mặt nhưng sai.
        $state = $request->query('state');
        if ($code === '' || $setupKey === '' || ($state !== null && $state !== $setupKey)) {
            abort(403, 'Yêu cầu không hợp lệ.');
        }

        try {
            $zalo->exchangeCodeForToken($code);
            $message = 'Kết nối Zalo OA thành công. Bạn có thể đóng trang này.';
        } catch (\Throwable $e) {
            Log::error('zaloOauthCallback: ' . $e->getMessage());
            $message = 'Kết nối Zalo OA thất bại: ' . $e->getMessage();
        }

        return response('<h3>' . e($message) . '</h3>');
    }
}
