<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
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
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class UserAccountController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        return view('frontend.account.index', [
            'user'       => $user,
            'completion' => $this->calcCompletion($user),
        ]);
    }

    public function editProfile(): View
    {
        return view('frontend.account.profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'birthday' => ['nullable', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'gender'   => ['nullable', 'integer', 'in:1,2'],
            'address'  => ['nullable', 'string', 'max:255'],
        ], [
            'name.required'            => 'Vui lòng nhập họ tên.',
            'birthday.before_or_equal' => 'Ngày sinh phải từ 18 tuổi trở lên.',
        ]);

        Auth::user()->update($validated);
        return back()->with('status', 'Cập nhật thông tin thành công.');
    }

    /** AJAX — cập nhật một trường profile đơn lẻ (name/birthday/gender/email). */
    public function updateField(Request $request): JsonResponse
    {
        $field   = $request->input('field');
        $value   = $request->input('value');
        $userId  = Auth::id();

        $ruleMap = [
            'name'     => ['required', 'string', 'max:100'],
            'birthday' => ['nullable', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'gender'   => ['nullable', 'integer', 'in:1,2'],
            'email'    => ['required', 'email', 'unique:users,email,' . $userId],
        ];

        if (!array_key_exists($field, $ruleMap)) {
            return response()->json(['success' => false, 'message' => 'Trường không hợp lệ.'], 422);
        }

        $messages = [
            'name.required'            => 'Vui lòng nhập họ tên.',
            'birthday.before_or_equal' => 'Ngày sinh phải từ 18 tuổi trở lên.',
            'gender.in'                => 'Giới tính không hợp lệ.',
            'email.required'           => 'Vui lòng nhập email.',
            'email.email'              => 'Email không đúng định dạng.',
            'email.unique'             => 'Email đã được sử dụng.',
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
            'phone.regex'    => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first('phone')], 422);
        }

        if (!empty($user->phone) && $request->phone === $user->phone) {
            return response()->json(['success' => false, 'message' => 'Số điện thoại mới phải khác số điện thoại hiện tại.'], 422);
        }

        // Kiểm tra giới hạn số tài khoản trên mỗi số điện thoại
        if ($limitError = $this->checkPhoneAccountLimit($request->phone, $user->id)) {
            return response()->json(['success' => false, 'message' => $limitError], 422);
        }

        // Kiểm tra cooldown trên số điện thoại cũ hoặc mới
        $checkCooldownPhone = !empty($user->phone) ? $user->phone : $request->phone;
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
        if (!empty($user->phone)) {
            $oldPhone = $user->phone;

            // Bước 1: Kiểm tra xem số MỚI có Zalo hay không bằng cách bắn thử 1 mã kiểm tra sang số MỚI
            // (Mã này chỉ để test xem Zalo có báo lỗi -118 chưa đăng ký Zalo hay không)
            $testCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            try {
                $sentNew = $zalo->sendOTP($newPhone, $testCode);
            } catch (\Throwable $e) {
                Log::error('sendPhoneOtp test new phone failed: ' . $e->getMessage());
                $sentNew = false;
            }

            if (! $sentNew) {
                if ($zalo->getLastErrorCode() === -118) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Số điện thoại mới chưa có Zalo. Vui lòng đăng ký Zalo để hoàn tất thay đổi qua số điện thoại này.',
                    ], 422);
                }

                $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi tin nhắn tới số điện thoại mới qua Zalo.';
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            // Bước 2: Số mới ĐÃ CÓ Zalo hợp lệ -> Sinh mã OTP THẬT và gửi DUY NHẤT về số HIỆN TẠI (số cũ)
            $realOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            try {
                $sentOld = $zalo->sendOTP($oldPhone, $realOtp);
            } catch (\Throwable $e) {
                Log::error('sendPhoneOtp send old phone failed: ' . $e->getMessage());
                $sentOld = false;
            }

            if (! $sentOld) {
                if ($zalo->getLastErrorCode() === -118) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Số điện thoại hiện tại của bạn chưa đăng ký Zalo. Vui lòng liên hệ BQT để được hỗ trợ!',
                    ], 422);
                }

                $errorMsg = $zalo->getLastErrorMessage() ?: 'Không thể gửi mã OTP về số điện thoại hiện tại.';
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            // Xóa OTP cũ và CHỈ LƯU OTP CỦA SỐ HIỆN TẠI (Bắt buộc phải lấy OTP từ số hiện tại mới đổi được)
            PhoneVerification::whereIn('phone', [$oldPhone, $newPhone])->delete();

            PhoneVerification::create([
                'phone'      => $oldPhone,
                'otp'        => $realOtp,
                'verified'   => false,
                'attempts'   => 0,
                'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
            ]);

            $targetMasked = self::maskPhone($oldPhone);
            return response()->json([
                'success'      => true,
                'message'      => "Mã OTP xác nhận đã được gửi về số hiện tại ({$targetMasked}) qua Zalo.",
                'target_phone' => $targetMasked,
            ]);
        }

        // Trường hợp 2: Tài khoản CHƯA CÓ số điện thoại (liên kết lần đầu)
        try {
            $sent = $zalo->sendOTP($newPhone, $otp);
        } catch (\Throwable $e) {
            Log::error('sendPhoneOtp first link failed: ' . $e->getMessage());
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
            'phone'      => $newPhone,
            'otp'        => $otp,
            'verified'   => false,
            'attempts'   => 0,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        $targetMasked = self::maskPhone($newPhone);
        return response()->json([
            'success'      => true,
            'message'      => "Mã OTP đã được gửi tới số {$targetMasked} qua Zalo.",
            'target_phone' => $targetMasked,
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
            'otp'   => ['required', 'string', 'size:6'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại mới.',
            'phone.regex'    => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
            'otp.required'   => 'Vui lòng nhập mã OTP.',
            'otp.size'       => 'Mã OTP phải gồm 6 chữ số.',
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        if (!empty($user->phone) && $request->phone === $user->phone) {
            return response()->json(['success' => false, 'message' => 'Số điện thoại mới phải khác số điện thoại hiện tại.'], 422);
        }

        // Kiểm tra lại giới hạn số tài khoản trên mỗi số điện thoại trước khi lưu
        if ($limitError = $this->checkPhoneAccountLimit($request->phone, $user->id)) {
            return response()->json(['success' => false, 'message' => $limitError], 422);
        }

        // Số đã nhận OTP
        $targetPhone = !empty($user->phone) ? $user->phone : $request->phone;

        $record = PhoneVerification::findLatestByPhone($targetPhone);

        if (!$record || $record->expired_at < time()) {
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
            'success'      => true,
            'message'      => 'Cập nhật số điện thoại thành công.',
            'phone_masked' => self::maskPhone($newPhone),
        ]);
    }

    public function security(): View
    {
        return view('frontend.account.security');
    }

    public function changePassword(Request $request, GameApiService $gameApi): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password'         => ['required', 'string', 'min:6', 'max:32', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required'         => 'Vui lòng nhập mật khẩu mới.',
            'password.min'              => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'              => 'Mật khẩu tối đa 32 ký tự.',
            'password.confirmed'        => 'Xác nhận mật khẩu không khớp.',
        ]);

        $user = Auth::user();

        // API game không kiểm mật khẩu cũ — việc xác minh danh tính là của phía web.
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        // 1. Xử lý phía game TRƯỚC — thất bại thì không đụng tới mật khẩu web,
        //    tránh cảnh web một mật khẩu còn game một mật khẩu khác.
        //    User cũ (đăng ký trước khi có API) có thể chưa có tài khoản game:
        //    kiểm tra rồi TẠO MỚI bằng mật khẩu mới thay vì đổi.
        $check = $gameApi->checkExists($user->username);
        if (!$check['ok']) {
            return back()->withErrors(['password' => $check['message']]);
        }

        $createdInGame = false;
        if ($check['exists']) {
            $result = $gameApi->changePassword($user->username, $request->password);
        } else {
            $result = $gameApi->createAccount($user->username, $request->password);
            $createdInGame = $result['ok'];
        }
        if (!$result['ok']) {
            return back()->withErrors(['password' => $result['message']]);
        }

        // 2. Game xong thì mới ghi mật khẩu mới xuống web + lưu mật khẩu rõ + đánh dấu đã có TK game.
        try {
            $user->forceFill([
                'password'       => Hash::make($request->password),
                'plain_password' => $request->password,
                'game_synced_at' => $user->game_synced_at ?? now(),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('changePassword: đã xử lý trong game nhưng lỗi khi lưu web — ' . $e->getMessage());

            return back()->withErrors([
                'password' => 'Xảy ra lỗi, vui lòng liên hệ quản trị.',
            ]);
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
            !empty($user->username),
            !empty($user->name),
            !empty($user->birthday),
            !empty($user->phone),
            !empty($user->email),
            !empty($user->gender),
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
        if (!$phone || strlen($phone) < 10) return $phone ?? '';
        return substr($phone, 0, 3) . '*****' . substr($phone, -3);
    }

    public static function rankLabel(int $xu): string
    {
        return match (true) {
            $xu >= 100_000 => 'Kim Cương',
            $xu >= 10_000  => 'Vàng',
            $xu >= 1_000   => 'Bạc',
            default        => 'Thành viên',
        };
    }
}
