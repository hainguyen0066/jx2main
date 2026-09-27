<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\CheckMaintenance;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        // Maintenance check trong web group — Route::fallback() đảm bảo middleware
        // luôn chạy kể cả khi không có route match.
        $middleware->web(append: [CheckMaintenance::class]);

        // Unauthenticated users go to homepage where the login popup lives
        $middleware->redirectGuestsTo(fn (Request $request) => route('home'));

        // Callback của cổng thanh toán không thể gửi CSRF token: IPN là
        // server-to-server, còn return URL là redirect từ ngoài miền về.
        // Các route này được bảo vệ bằng xác thực chữ ký HMAC trong
        // PaymentCallbackController.
        $middleware->validateCsrfTokens(except: [
            'payments/vnpay/ipn',
            'payments/vnpay/return',
            'payments/vnptpay/ipn',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Session hết hạn (user để lâu không thao tác rồi F5/submit form) →
        // CSRF token không khớp → 419 Page Expired. Thay vì hiện trang lỗi,
        // đưa user về trang chủ. Request AJAX/JSON vẫn nhận 419 để JS tự xử lý.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return redirect()->route('home');
        });

        // VNPay yêu cầu: mọi lỗi không xử lý được ở đầu IPN phải trả về
        // RspCode = 99, tuyệt đối không trả trang HTML 500.
        // PaymentCallbackController đã tự bắt \Throwable; lớp này chỉ đỡ những
        // lỗi xảy ra TRƯỚC khi vào controller (middleware, bootstrap, DB down...).
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('payments/*/ipn')) {
                return null;
            }

            Log::error('IPN lỗi ngoại lệ ngoài controller', [
                'path'  => $request->path(),
                'error' => $e->getMessage(),
                'file'  => $e->getFile() . ':' . $e->getLine(),
            ]);

            if ($request->is('payments/vnptpay/ipn')) {
                return response()->json(['RESPONSE_CODE' => '99', 'MESSAGE' => 'Unknown error']);
            }

            return response()->json(['RspCode' => '99', 'Message' => 'Unknown error']);
        });
    })->create();
