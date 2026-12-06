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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Quên tên tài khoản (ID) bằng OTP Zalo — 2 bước trên 1 trang (/quen-tai-khoan):
 *   1. Nhập SĐT đã đăng ký → gửi OTP qua Zalo tới SĐT đó
 *   2. Nhập OTP            → đúng thì trả về danh sách tên tài khoản hiển thị 1 lần
 *                            (không lưu session/localStorage, F5 sẽ mất, OTP bị xoá ngay).
 */
class ForgotUsernameController extends Controller
{
    private const PHONE_REGEX = '/^(09|03|05|07|08)[0-9]{8}$/';

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('account.index');
        }

        return view('frontend.auth.forgot-username');
    }

    /**
     * Bước 1: kiểm tra SĐT có tài khoản, gửi OTP qua Zalo.
     */
    public function sendOtp(Request $request, ZaloOAService $zalo): JsonResponse
    {
        $phone = $this->normalizePhone((string) $request->input('phone'));
        $request->merge(['phone' => $phone]);

        $request->validate([
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex'    => 'Số điện thoại không đúng định dạng (10 số, đầu số 03/05/07/08/09).',
        ]);

        $accounts = $this->findAccountsByPhone($phone);
        if ($accounts->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Số điện thoại này chưa đăng ký tài khoản nào.']);
        }

        $masked = UserAccountController::maskPhone($phone);

        // OTP đang tắt (test local): trả luôn danh sách 1 lần để kiểm tra.
        if (! $this->otpRequired()) {
            return response()->json([
                'success'     => true,
                'otp_skipped' => true,
                'phone'       => $masked,
                'accounts'    => $this->formatAccounts($accounts),
                'message'     => 'Xác thực OTP đang tắt — hiển thị danh sách tài khoản.',
            ]);
        }

        // Throttle: tối thiểu 60 giây giữa 2 lần gửi cho cùng 1 số.
        $last = PhoneVerification::findLatestByPhone($phone);
        if ($last !== null) {
            $wait = PhoneVerification::OTP_RESEND_INTERVAL - (time() - $last->created_at->getTimestamp());
            if ($wait > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Vui lòng đợi {$wait} giây trước khi gửi lại mã OTP.",
                    'wait'    => $wait,
                ]);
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
            Log::error('forgot-username sendOtp: ' . $e->getMessage());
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
     * Bước 2: xác minh OTP → trả danh sách tài khoản 1 lần và xoá OTP ngay lập tức.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $phone = $this->normalizePhone((string) $request->input('phone'));
        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
            'otp'   => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex'    => 'Số điện thoại không hợp lệ.',
            'otp.required'   => 'Vui lòng nhập mã OTP.',
            'otp.regex'      => 'Mã OTP gồm 6 chữ số.',
        ]);

        $record = PhoneVerification::findLatestByPhone($phone);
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

        $accounts = $this->findAccountsByPhone($phone);

        // Xoá OTP ngay sau khi dùng để đảm bảo chỉ xem được 1 lần, không thể gửi lại OTP cũ.
        PhoneVerification::query()->where('phone', $phone)->delete();

        if ($accounts->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản nào gắn với số điện thoại này.']);
        }

        return response()->json([
            'success'  => true,
            'phone'    => UserAccountController::maskPhone($phone),
            'accounts' => $this->formatAccounts($accounts),
        ]);
    }

    private function normalizePhone(string $raw): string
    {
        $phone = preg_replace('/[\s.\-()]+/', '', trim($raw)) ?? '';
        if (str_starts_with($phone, '+84')) {
            $phone = '0' . substr($phone, 3);
        } elseif (str_starts_with($phone, '84') && strlen($phone) === 11) {
            $phone = '0' . substr($phone, 2);
        }

        return $phone;
    }

    private function findAccountsByPhone(string $phone): Collection
    {
        return User::query()
            ->where('phone', $phone)
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->orderBy('id')
            ->get(['username', 'status']);
    }

    private function formatAccounts(Collection $accounts): array
    {
        return $accounts->values()->map(fn (User $u) => [
            'username' => $u->username,
            'locked'   => $u->status === 'locked',
        ])->all();
    }

    private function otpRequired(): bool
    {
        return (string) (Setting::get('otp_required', '1') ?? '1') !== '0';
    }
}

