<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PhoneVerification;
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

    /** AJAX — gửi OTP tới số điện thoại mới (cho user đang đăng nhập). */
    public function sendPhoneOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'phone' => ['required', 'regex:/^(09|03|05|07|08)[0-9]{8}$/', 'unique:users,phone,' . Auth::id()],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex'    => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
            'phone.unique'   => 'Số điện thoại đã được sử dụng bởi tài khoản khác.',
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first('phone')], 422);
        }

        $phone = $request->phone;

        // Kiểm tra cooldown
        $latest = PhoneVerification::findLatestByPhone($phone);
        if ($latest) {
            $elapsed = time() - $latest->created_at->getTimestamp();
            if ($elapsed < PhoneVerification::OTP_RESEND_INTERVAL) {
                $wait = PhoneVerification::OTP_RESEND_INTERVAL - $elapsed;
                return response()->json(['success' => false, 'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại."]);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = PhoneVerification::create([
            'phone'      => $phone,
            'otp'        => $otp,
            'verified'   => false,
            'attempts'   => 0,
            'expired_at' => time() + PhoneVerification::OTP_EXPIRE_SECONDS,
        ]);

        try {
            $sent = $zalo->sendOTP($phone, $otp);
        } catch (\Throwable $e) {
            Log::error('sendPhoneOtp: ' . $e->getMessage());
            $sent = false;
        }

        if (! $sent) {
            $record->delete();
            return response()->json(['success' => false, 'message' => 'Không thể gửi mã OTP qua Zalo. Vui lòng thử lại sau ít phút.']);
        }

        return response()->json(['success' => true, 'message' => 'Mã OTP đã được gửi tới Zalo của bạn.']);
    }

    /** AJAX — xác minh OTP và lưu số điện thoại mới. */
    public function verifyPhoneOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'otp'   => ['required', 'string', 'size:6'],
        ]);

        $record = PhoneVerification::findLatestByPhone($request->phone);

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

        Auth::user()->update(['phone' => $request->phone]);
        PhoneVerification::where('phone', $request->phone)->delete();

        return response()->json(['success' => true, 'message' => 'Cập nhật số điện thoại thành công.']);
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
