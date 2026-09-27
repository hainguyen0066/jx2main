<?php

namespace App\Services;

use App\Models\PaymentWebhookLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Tích hợp VNPay theo đặc tả chính thức (pay v2.1.0):
 *  - buildPaymentUrl(): dựng URL redirect sang trang thanh toán, ký HMAC-SHA512.
 *  - verifySignature(): xác thực chữ ký của return URL / IPN callback.
 *  - queryTransaction(): hỏi thẳng VNPay kết quả một giao dịch (querydr).
 *
 * Cấu hình .env: VNPAY_TMN_CODE, VNPAY_HASH_SECRET (đăng ký sandbox miễn phí
 * tại https://sandbox.vnpayment.vn), VNPAY_URL, VNPAY_RETURN_URL.
 */
class VnpayService
{
    private string $tmnCode;
    private string $hashSecret;
    private string $paymentUrl;
    private string $returnUrl;

    public function __construct()
    {
        $this->tmnCode    = Setting::get('vnpay_tmn_code')    ?: (string) config('services.vnpay.tmn_code', '');
        $this->hashSecret = Setting::get('vnpay_hash_secret') ?: (string) config('services.vnpay.hash_secret', '');
        $this->paymentUrl = Setting::get('vnpay_url')         ?: (string) config('services.vnpay.url', '');
        $this->returnUrl  = Setting::get('vnpay_return_url')  ?: (string) config('services.vnpay.return_url', '');
    }

    /**
     * Đã đủ cấu hình để gọi VNPay chưa (dùng để hiện cảnh báo trong admin).
     */
    public function isConfigured(): bool
    {
        return $this->tmnCode !== '' && $this->hashSecret !== '';
    }

    /**
     * Dựng URL thanh toán VNPay cho một giao dịch nạp.
     *
     * @param string $txnRef mã giao dịch phía mình (deposits.gateway_transaction_id)
     * @param int $amount số tiền VND
     * @param string $orderInfo mô tả đơn hàng (không dấu, không ký tự đặc biệt)
     * @param string $clientIp IP người thanh toán
     * @return string URL để redirect người dùng sang VNPay
     * @throws \RuntimeException khi chưa cấu hình credentials
     */
    public function buildPaymentUrl(string $txnRef, int $amount, string $orderInfo, string $clientIp): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException(
                'Chưa cấu hình VNPAY_TMN_CODE / VNPAY_HASH_SECRET trong .env. '
                . 'Đăng ký sandbox miễn phí tại https://sandbox.vnpayment.vn để lấy.'
            );
        }

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->tmnCode,
            // VNPay quy định amount nhân 100 (đơn vị: xu VND)
            'vnp_Amount' => $amount * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $txnRef,
            'vnp_OrderInfo' => $orderInfo,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $this->returnUrl,
            'vnp_IpAddr' => $clientIp,
            // VNPay yêu cầu giờ Việt Nam (GMT+7) — chỉ định rõ để không phụ
            // thuộc vào app timezone.
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ExpireDate' => now('Asia/Ho_Chi_Minh')->addMinutes(30)->format('YmdHis'),
        ];

        // Đặc tả VNPay: sort key tăng dần, urlencode từng phần tử (RFC1738,
        // space thành dấu +), nối bằng &, rồi HMAC-SHA512 trên chính chuỗi đó.
        // Dùng RFC3986 (space thành %20) sẽ bị VNPay báo sai chữ ký.
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $secureHash = hash_hmac('sha512', $query, $this->hashSecret);

        $url = $this->paymentUrl . '?' . $query . '&vnp_SecureHash=' . $secureHash;

        // VNPay yêu cầu lưu log cả request mình gửi sang, không chỉ IPN nhận về.
        // Không ghi hash_secret; vnp_SecureHash là giá trị dẫn xuất nên lưu được.
        PaymentWebhookLog::record([
            'gateway'         => 'vnpay',
            'direction'       => 'outgoing',
            'event'           => 'payment_url',
            'transaction_id'  => $txnRef,
            'signature_valid' => true,
            'response_code'   => null,
            'message'         => 'Tạo URL thanh toán — ' . number_format($amount) . 'đ',
            'payload'         => $params + ['vnp_SecureHash' => $secureHash],
            'response_body'   => $url,
            'ip'              => $clientIp,
        ]);

        return $url;
    }

    /**
     * Xác thực chữ ký của dữ liệu VNPay gửi về (return URL hoặc IPN).
     *
     * @param array $params toàn bộ query params VNPay gửi về
     * @return bool true nếu chữ ký hợp lệ
     */
    public function verifySignature(array $params): bool
    {
        if (! $this->isConfigured() || empty($params['vnp_SecureHash'])) {
            return false;
        }

        $receivedHash = (string) $params['vnp_SecureHash'];

        // Loại các field không tham gia ký, chỉ giữ vnp_* rồi ký lại y hệt lúc gửi.
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);

        $params = array_filter(
            $params,
            fn ($key) => str_starts_with($key, 'vnp_'),
            ARRAY_FILTER_USE_KEY
        );

        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $expectedHash = hash_hmac('sha512', $query, $this->hashSecret);

        // So sánh thời gian không đổi, chống timing attack.
        return hash_equals($expectedHash, $receivedHash);
    }

    /**
     * Giao dịch VNPay thành công khi ResponseCode và TransactionStatus đều '00'.
     */
    public function isSuccessResponse(array $params): bool
    {
        return ($params['vnp_ResponseCode'] ?? null) === '00'
            && ($params['vnp_TransactionStatus'] ?? null) === '00';
    }

    /**
     * Endpoint API truy vấn / hoàn tiền của VNPay (`merchant_webapi`).
     *
     * Khác hoàn toàn với URL thanh toán: đây là API server-to-server, chỉ nhận
     * POST + JSON. Mở bằng trình duyệt (GET) sẽ nhận XML báo
     * "does not support http method 'GET'". Suy ra từ host của URL thanh toán
     * để không phải thêm một setting nữa dễ lệch môi trường.
     */
    public function apiUrl(): string
    {
        $host = (string) parse_url($this->paymentUrl, PHP_URL_HOST);

        return str_contains($host, 'sandbox')
            ? 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction'
            : 'https://merchant.vnpay.vn/merchant_webapi/api/transaction';
    }

    /**
     * Truy vấn kết quả một giao dịch tại VNPay (vnp_Command = querydr).
     *
     * Dùng để đối chiếu khi IPN không tới hoặc người dùng bị đẩy về sai trang:
     * VNPay là nguồn sự thật, không đoán theo URL trình duyệt.
     *
     * @param string $txnRef mã giao dịch phía mình (deposits.gateway_transaction_id)
     * @param string $transactionDate thời điểm tạo giao dịch, định dạng YmdHis giờ VN
     * @return array{ok: bool, signature_valid: bool, data: array, error: ?string}
     * @throws \RuntimeException khi chưa cấu hình credentials
     */
    public function queryTransaction(
        string $txnRef,
        string $transactionDate,
        string $orderInfo = 'Truy van giao dich',
        string $clientIp = '127.0.0.1',
    ): array {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Chưa cấu hình VNPAY_TMN_CODE / VNPAY_HASH_SECRET.');
        }

        $createDate = now('Asia/Ho_Chi_Minh')->format('YmdHis');
        $requestId  = Str::upper(Str::random(16));

        $body = [
            'vnp_RequestId'       => $requestId,
            'vnp_Version'         => '2.1.0',
            'vnp_Command'         => 'querydr',
            'vnp_TmnCode'         => $this->tmnCode,
            'vnp_TxnRef'          => $txnRef,
            'vnp_OrderInfo'       => $orderInfo,
            'vnp_TransactionDate' => $transactionDate,
            'vnp_CreateDate'      => $createDate,
            'vnp_IpAddr'          => $clientIp,
        ];

        // API này ký khác luồng thanh toán: nối giá trị bằng dấu "|" theo đúng
        // thứ tự đặc tả, KHÔNG sort key và KHÔNG urlencode.
        $body['vnp_SecureHash'] = hash_hmac('sha512', implode('|', [
            $requestId,
            '2.1.0',
            'querydr',
            $this->tmnCode,
            $txnRef,
            $transactionDate,
            $createDate,
            $clientIp,
            $orderInfo,
        ]), $this->hashSecret);

        $error   = null;
        $data    = [];
        $ok      = false;
        $sigOk   = false;

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->post($this->apiUrl(), $body);

            $data  = $response->json() ?? [];
            $ok    = $response->successful() && ($data['vnp_ResponseCode'] ?? null) === '00';
            $sigOk = $this->verifyQueryResponse($data);

            if (! $response->successful()) {
                $error = 'HTTP ' . $response->status();
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            Log::error('VNPay querydr lỗi', ['txn_ref' => $txnRef, 'error' => $error]);
        }

        PaymentWebhookLog::record([
            'gateway'         => 'vnpay',
            'direction'       => 'outgoing',
            'event'           => 'querydr',
            'transaction_id'  => $txnRef,
            'signature_valid' => $sigOk,
            'response_code'   => (string) ($data['vnp_ResponseCode'] ?? ''),
            'message'         => $error !== null
                ? 'Truy vấn thất bại: ' . $error
                : 'Truy vấn giao dịch — ' . ($data['vnp_Message'] ?? 'không có message'),
            'payload'         => $body,
            'response_body'   => $data,
            'ip'              => $clientIp,
        ]);

        return [
            'ok'              => $ok,
            'signature_valid' => $sigOk,
            'data'            => $data,
            'error'           => $error,
        ];
    }

    /**
     * Xác thực chữ ký phần phản hồi của querydr — thứ tự field do đặc tả quy
     * định, khác với chiều request.
     */
    private function verifyQueryResponse(array $data): bool
    {
        if (empty($data['vnp_SecureHash'])) {
            return false;
        }

        $fields = [
            'vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message',
            'vnp_TmnCode', 'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode',
            'vnp_PayDate', 'vnp_TransactionNo', 'vnp_TransactionType',
            'vnp_TransactionStatus', 'vnp_OrderInfo', 'vnp_PromotionCode',
            'vnp_PromotionAmount',
        ];

        $raw = implode('|', array_map(fn ($f) => (string) ($data[$f] ?? ''), $fields));

        return hash_equals(
            hash_hmac('sha512', $raw, $this->hashSecret),
            (string) $data['vnp_SecureHash']
        );
    }
}
