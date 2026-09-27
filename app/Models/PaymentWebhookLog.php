<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Log mọi request thanh toán theo cả hai chiều:
 *  - incoming: cổng gọi tới mình (IPN/return) — kèm response mình trả về.
 *  - outgoing: mình gửi sang cổng (tạo URL thanh toán, gọi API).
 *
 * Phục vụ debug "vì sao giao dịch không được cộng xu" và đáp ứng yêu cầu
 * lưu log đầy đủ của VNPay.
 */
class PaymentWebhookLog extends Model
{
    protected $table = 'payment_webhook_logs';

    protected $fillable = [
        'gateway', 'direction', 'event', 'transaction_id', 'deposit_id',
        'signature_valid', 'response_code', 'message', 'payload', 'response_body', 'ip',
    ];

    protected $casts = [
        'signature_valid' => 'boolean',
    ];

    /**
     * Ghi log an toàn: lỗi ghi log không được làm hỏng response trả về gateway.
     */
    public static function record(array $attributes): void
    {
        try {
            if (isset($attributes['payload']) && is_array($attributes['payload'])) {
                $attributes['payload'] = json_encode($attributes['payload'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($attributes['response_body']) && is_array($attributes['response_body'])) {
                $attributes['response_body'] = json_encode($attributes['response_body'], JSON_UNESCAPED_UNICODE);
            }
            static::query()->create($attributes);
        } catch (\Throwable $e) {
            Log::warning('PaymentWebhookLog: không ghi được log', ['error' => $e->getMessage()]);
        }
    }
}
