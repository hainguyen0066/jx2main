<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $gameError = null;
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request, &$gameError) {
                // Game TRƯỚC, web SAU: user cũ chưa có tài khoản game thì tạo mới
                // bằng mật khẩu này, đã có thì đổi. Lỗi game → không đổi web.
                if (! empty($user->username)) {
                    $gameApi = app(\App\Services\GameApiService::class);
                    $check   = $gameApi->checkExists($user->username);
                    if (! $check['ok']) {
                        $gameError = $check['message'];
                        return;
                    }
                    $result = $check['exists']
                        ? $gameApi->changePassword($user->username, $request->password)
                        : $gameApi->createAccount($user->username, $request->password);
                    if (! $result['ok']) {
                        $gameError = $result['message'];
                        return;
                    }
                }

                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'plain_password' => $request->password,
                    'game_synced_at' => empty($user->username) ? $user->game_synced_at : ($user->game_synced_at ?? now()),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($gameError !== null) {
            return back()->withInput($request->only('email'))
                ->withErrors(['password' => $gameError]);
        }

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
