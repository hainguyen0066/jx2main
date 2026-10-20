<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $rawInput = trim((string) $this->input('email'));
        $isEmail = (bool) filter_var($rawInput, FILTER_VALIDATE_EMAIL);

        // 1. Ưu tiên tìm theo username trước
        $targetUser = \App\Models\User::query()
            ->where('username', strtolower($rawInput))
            ->orWhere('username', $rawInput)
            ->first();

        // 2. Không tìm thấy username -> tìm theo email
        if (! $targetUser && $isEmail) {
            $targetUser = \App\Models\User::query()->where('email', $rawInput)->first();
        }

        // 3. Không tìm thấy username/email -> tìm theo số điện thoại
        if (! $targetUser && ! $isEmail && preg_match('/^[0-9]{9,12}$/', $rawInput)) {
            // Khi đăng nhập bằng SĐT: nếu SĐT này có tài khoản bị khoá thì chặn
            $lockedWithPhone = \App\Models\User::query()->where('phone', $rawInput)->where('status', 'locked')->exists();
            if ($lockedWithPhone) {
                throw ValidationException::withMessages([
                    'email' => 'Tài khoản của bạn đã bị khoá. Vui lòng liên hệ Admin để được hỗ trợ.',
                ]);
            }

            $targetUser = \App\Models\User::query()->where('phone', $rawInput)->first();
        }

        if ($targetUser && $targetUser->status === 'locked') {
            throw ValidationException::withMessages([
                'email' => 'Tài khoản của bạn đã bị khoá. Vui lòng liên hệ Admin để được hỗ trợ.',
            ]);
        }

        if (! $targetUser || ! \Illuminate\Support\Facades\Hash::check((string) $this->input('password'), $targetUser->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        Auth::login($targetUser, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());

        // Đăng nhập đúng = mật khẩu rõ chắc chắn đúng → lưu lại cho user cũ chưa có.
        Auth::user()->rememberPlainPassword((string) $this->input('password'));
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
