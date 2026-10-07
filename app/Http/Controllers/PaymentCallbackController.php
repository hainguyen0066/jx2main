<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\PaymentWebhookLog;
use App\Models\Setting;
use App\Services\VnpayService;
use App\Services\VnptPayService;
use App\Support\IpWhitelist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Nhận callback từ cổng thanh toán. Các route này public (cổng không đăng
 * nhập được) và được miễn CSRF — bảo vệ bằng xác thực chữ ký của từng cổng
 * và (tùy chọn) whitelist IP cấu hình trong admin.
 *
 * Luồng chung: chặn IP lạ -> verify chữ ký -> tìm deposit theo
 * gateway_transaction_id -> markCompleted()/markFailed() (idempotent, cộng xu
 * trong DB transaction).
 *
 * Mọi lần gọi đều được ghi vào payment_webhook_logs kèm nguyên văn response
 * mình trả về, để admin tra cứu và đối chiếu với cổng.
 *
 * Toàn bộ thân handler IPN được bọc try/catch: theo đặc tả VNPay, mọi lỗi
 * không xử lý được phải trả RspCode = 99 chứ không được để văng HTML 500.
 */
class PaymentCallbackController extends Controller
{
    /**
     * Gộp tham số callback từ cả query string lẫn body.
     *
     * VNPay đặc tả gọi bằng GET, nhưng không có gì đảm bảo phía họ không đổi
     * sang POST (endpoint API của chính VNPay cũng chỉ nhận POST). Đọc cả hai
     * nguồn thì method nào cũng xử lý được; toán tử `+` giữ giá trị query khi
     * trùng key, đúng với thứ tự ưu tiên trong đặc tả.
     *
     * @return array<string, mixed>
     */
    private function callbackParams(Request $request): array
    {
        return $request->query() + $request->post();
    }

    /**
     * IPN VNPay (server-to-server). Phải trả JSON RspCode theo đặc tả để
     * VNPay biết mình đã nhận; trả sai mã họ sẽ retry liên tục.
     */
    public function vnpayIpn(Request $request, VnpayService $vnpay): JsonResponse
    {
        $params = $this->callbackParams($request);
        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');

        // Trả response + ghi log trong một bước, để log luôn khớp với thứ
        // thực sự gửi cho VNPay.
        $respond = function (bool $sigOk, ?int $depositId, string $code, string $rspMessage, string $note)
            use ($params, $txnRef, $request): JsonResponse {
            $body = ['RspCode' => $code, 'Message' => $rspMessage];

            PaymentWebhookLog::record([
                'gateway'         => 'vnpay',
                'direction'       => 'incoming',
                'event'           => 'ipn',
                'transaction_id'  => $txnRef ?: null,
                'deposit_id'      => $depositId,
                'signature_valid' => $sigOk,
                'response_code'   => $code,
                'message'         => $note,
                'payload'         => $params,
                'response_body'   => $body,
                'ip'              => $request->ip(),
            ]);

            return response()->json($body);
        };

        try {
            $clientIp = (string) $request->ip();
            $whitelist = (string) (Setting::get('vnpay_ipn_whitelist') ?? '');

            if (! IpWhitelist::matches($clientIp, $whitelist)) {
                Log::warning('VNPay IPN từ IP không nằm trong whitelist', ['ip' => $clientIp]);

                return $respond(false, null, '97', 'Invalid IP', "IP {$clientIp} không nằm trong whitelist");
            }

            if (! $vnpay->verifySignature($params)) {
                Log::warning('VNPay IPN sai chữ ký', $params);

                return $respond(false, null, '97', 'Invalid signature', 'Sai chữ ký');
            }

            $deposit = Deposit::query()
                ->where('gateway_transaction_id', $txnRef)
                ->first();

            if ($deposit === null) {
                return $respond(true, null, '01', 'Order not found', 'Không tìm thấy đơn nạp');
            }

            // Đối chiếu số tiền (VNPay gửi amount * 100) chống sửa giá trị.
            if ((int) ($params['vnp_Amount'] ?? 0) !== $deposit->amount * 100) {
                return $respond(true, $deposit->id, '04', 'Invalid amount', 'Số tiền không khớp');
            }

            if ($deposit->status !== 'pending') {
                return $respond(true, $deposit->id, '02', 'Order already confirmed', 'Đơn đã được xử lý trước đó');
            }

            $applied = $vnpay->isSuccessResponse($params)
                ? $deposit->markCompleted($params)
                : $deposit->markFailed($params);

            // Request song song (IPN retry, lệnh reconcile) đã xử lý đơn ngay
            // trước đó — markCompleted() không cộng lần nữa.
            if (! $applied) {
                return $respond(true, $deposit->id, '02', 'Order already confirmed', 'Đơn đã được xử lý bởi request song song');
            }

            $note = $deposit->status === 'completed'
                ? 'Thanh toán thành công — đã cộng xu'
                : 'Gateway báo thất bại — đơn chuyển failed';

            return $respond(true, $deposit->id, '00', 'Confirm success', $note);
        } catch (\Throwable $e) {
            // Đặc tả VNPay: lỗi ngoại lệ không xử lý được -> RspCode 99.
            Log::error('VNPay IPN lỗi ngoại lệ', [
                'txn_ref' => $txnRef,
                'error'   => $e->getMessage(),
                'file'    => $e->getFile() . ':' . $e->getLine(),
            ]);

            return $respond(false, null, '99', 'Unknown error', 'Lỗi ngoại lệ: ' . $e->getMessage());
        }
    }

    /**
     * Return URL VNPay (trình duyệt người dùng quay về sau khi thanh toán).
     *
     * Production: CHỈ hiển thị kết quả, không đổi trạng thái đơn — việc cộng
     * xu thuộc về IPN (đúng đặc tả VNPay). Return và IPN thường tới cùng một
     * giây; trước đây cả hai cùng cộng nên một số đơn bị cộng 2 lần. Đơn còn
     * pending thì trang kết quả hiện "đang xác nhận" và tự hỏi vnpayStatus().
     *
     * Local/sandbox (services.vnpay.credit_on_return): VNPay không gọi được
     * IPN vào máy nên vẫn xử lý tại đây — markCompleted() chống cộng trùng.
     */
    public function vnpayReturn(Request $request, VnpayService $vnpay): View
    {
        $params = $this->callbackParams($request);
        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');
        $valid = false;
        $deposit = null;
        $message = '';

        try {
            $valid = $vnpay->verifySignature($params);
            $message = $valid ? 'Chỉ hiển thị kết quả' : 'Sai chữ ký';

            if ($valid) {
                $deposit = Deposit::query()
                    ->where('gateway_transaction_id', $txnRef)
                    ->first();

                if ($deposit !== null && $deposit->status === 'pending' && config('services.vnpay.credit_on_return')) {
                    if ($vnpay->isSuccessResponse($params) && (int) ($params['vnp_Amount'] ?? 0) === $deposit->amount * 100) {
                        $message = $deposit->markCompleted($params)
                            ? 'Thanh toán thành công — đã cộng xu (xử lý tại return)'
                            : 'Đơn đã được IPN xử lý song song';
                    } else {
                        $message = $deposit->markFailed($params)
                            ? 'Gateway báo thất bại — đơn chuyển failed (xử lý tại return)'
                            : 'Đơn đã được IPN xử lý song song';
                    }
                }
            }
        } catch (\Throwable $e) {
            // Return URL là trang cho người dùng xem — lỗi ở đây không được
            // hiện stack trace, chỉ báo thất bại và ghi log để admin tra.
            Log::error('VNPay return URL lỗi ngoại lệ', [
                'txn_ref' => $txnRef,
                'error'   => $e->getMessage(),
                'file'    => $e->getFile() . ':' . $e->getLine(),
            ]);
            $message = 'Lỗi ngoại lệ: ' . $e->getMessage();
            $valid = false;
        }

        PaymentWebhookLog::record([
            'gateway'         => 'vnpay',
            'direction'       => 'incoming',
            'event'           => 'return',
            'transaction_id'  => $txnRef ?: null,
            'deposit_id'      => $deposit?->id,
            'signature_valid' => $valid,
            'response_code'   => (string) ($params['vnp_ResponseCode'] ?? ''),
            'message'         => $message,
            'payload'         => $params,
            'response_body'   => 'HTML: payments.result',
            'ip'              => $request->ip(),
        ]);

        return view('payments.result', [
            'valid' => $valid,
            'success' => $valid && $vnpay->isSuccessResponse($params),
            'deposit' => $deposit?->fresh(),
        ]);
    }

    /**
     * Trạng thái đơn nạp cho trang kết quả tự hỏi lại khi đang chờ IPN.
     * Chỉ chủ đơn xem được; chỉ trả status, không lộ dữ liệu cổng.
     */
    public function vnpayStatus(Request $request, string $txnRef): JsonResponse
    {
        $deposit = Deposit::query()
            ->where('gateway_transaction_id', $txnRef)
            ->where('user_id', $request->user()->id)
            ->first(['id', 'status']);

        abort_if($deposit === null, 404);

        return response()->json(['status' => $deposit->status]);
    }

    /**
     * IPN VNPT Pay (server-to-server), body JSON, response phải kèm chữ ký.
     */
    public function vnptpayIpn(Request $request, VnptPayService $vnptpay): JsonResponse
    {
        $post = $request->all();
        $orderId = (string) ($post['MERCHANT_ORDER_ID'] ?? '');

        $respond = function (bool $sigOk, ?int $depositId, string $code, string $note, array $body)
            use ($post, $orderId, $request): JsonResponse {
            PaymentWebhookLog::record([
                'gateway'         => 'vnptpay',
                'direction'       => 'incoming',
                'event'           => 'ipn',
                'transaction_id'  => $orderId ?: null,
                'deposit_id'      => $depositId,
                'signature_valid' => $sigOk,
                'response_code'   => $code,
                'message'         => $note,
                'payload'         => $post,
                'response_body'   => $body,
                'ip'              => $request->ip(),
            ]);

            return response()->json($body);
        };

        try {
            if (! $vnptpay->verifyIpn($post)) {
                Log::warning('VNPT Pay IPN sai chữ ký', $post);

                return $respond(false, null, '97', 'Sai chữ ký', $vnptpay->buildIpnResponse('97', 'Invalid signature', $orderId));
            }

            $deposit = Deposit::query()
                ->where('gateway_transaction_id', $orderId)
                ->first();

            if ($deposit === null) {
                return $respond(true, null, '01', 'Không tìm thấy đơn nạp', $vnptpay->buildIpnResponse('01', 'Order not found', $orderId));
            }

            if ((int) ($post['AMOUNT'] ?? 0) !== $deposit->amount) {
                return $respond(true, $deposit->id, '04', 'Số tiền không khớp', $vnptpay->buildIpnResponse('04', 'Invalid amount', $orderId));
            }

            if ($deposit->status === 'pending') {
                if ($vnptpay->isSuccessResponse($post)) {
                    $deposit->markCompleted($post);
                    $note = 'Thanh toán thành công — đã cộng xu';
                } else {
                    $deposit->markFailed($post);
                    $note = 'Gateway báo thất bại — đơn chuyển failed';
                }
            } else {
                $note = 'Đơn đã được xử lý trước đó';
            }

            return $respond(true, $deposit->id, '00', $note, $vnptpay->buildIpnResponse('00', 'Confirm success', $orderId));
        } catch (\Throwable $e) {
            Log::error('VNPT Pay IPN lỗi ngoại lệ', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
                'file'     => $e->getFile() . ':' . $e->getLine(),
            ]);

            // buildIpnResponse() cần chữ ký — nếu chính nó là thứ ném lỗi thì
            // vẫn phải trả được JSON, nên có fallback thô ở đây.
            try {
                $body = $vnptpay->buildIpnResponse('99', 'Unknown error', $orderId);
            } catch (\Throwable) {
                $body = ['RESPONSE_CODE' => '99', 'MESSAGE' => 'Unknown error'];
            }

            return $respond(false, null, '99', 'Lỗi ngoại lệ: ' . $e->getMessage(), $body);
        }
    }
}
