<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Services\VnpayService;
use Illuminate\Console\Command;

/**
 * Đường dự phòng khi IPN không tới (server sập, Cloudflare chặn, deploy đúng
 * lúc VNPay gọi...): hỏi VNPay (querydr) kết quả các đơn VNPay còn pending và
 * cộng xu cho đơn VNPay xác nhận THÀNH CÔNG. Chạy theo lịch trong
 * routes/console.php, hoặc tay:
 *
 *   php artisan vnpay:reconcile-pending
 *   php artisan vnpay:reconcile-pending --dry-run
 *
 * Chỉ xét đơn đã quá hạn thanh toán (URL VNPay hết hạn sau 30 phút) để kết
 * quả là cuối cùng. Chỉ CỘNG khi chắc chắn thành công; mọi kết quả khác (thất
 * bại, không tìm thấy, lỗi mạng, sai chữ ký) đều để nguyên pending — đánh dấu
 * failed nhầm sẽ khiến IPN tới muộn bị trả "already confirmed" và người chơi
 * mất tiền. Cộng xu qua markCompleted() nên chạy song song với IPN vẫn an toàn.
 */
class VnpayReconcilePending extends Command
{
    protected $signature = 'vnpay:reconcile-pending
                            {--min-age=35 : Chỉ xét đơn tạo cách đây ít nhất N phút}
                            {--max-age=180 : Bỏ qua đơn tạo cách đây quá N phút}
                            {--dry-run : Chỉ truy vấn và in kết quả, không cập nhật đơn}';

    protected $description = 'Đối soát các đơn VNPay pending với VNPay (querydr), cộng xu cho đơn đã thanh toán';

    public function handle(VnpayService $vnpay): int
    {
        if (! $vnpay->isConfigured()) {
            $this->error('Chưa cấu hình VNPay.');

            return self::FAILURE;
        }

        $deposits = Deposit::query()
            ->where('method', 'vnpay')
            ->where('source', 'gateway')
            ->where('status', 'pending')
            ->whereNotNull('gateway_transaction_id')
            ->whereBetween('created_at', [
                now()->subMinutes((int) $this->option('max-age')),
                now()->subMinutes((int) $this->option('min-age')),
            ])
            ->orderBy('id')
            ->get();

        if ($deposits->isEmpty()) {
            $this->info('Không có đơn VNPay pending cần đối soát.');

            return self::SUCCESS;
        }

        foreach ($deposits as $deposit) {
            $txnRef = $deposit->gateway_transaction_id;
            $date   = $deposit->created_at->timezone('Asia/Ho_Chi_Minh')->format('YmdHis');
            $result = $vnpay->queryTransaction($txnRef, $date);
            $data   = $result['data'];

            if ($result['error'] !== null || ! $result['signature_valid']) {
                $this->line("#{$deposit->id} {$txnRef}: <fg=yellow>bỏ qua</> — "
                    . ($result['error'] ?? 'chữ ký phản hồi không hợp lệ'));

                continue;
            }

            $paid = ($data['vnp_ResponseCode'] ?? null) === '00'
                && ($data['vnp_TxnRef'] ?? null) === $txnRef
                && (int) ($data['vnp_Amount'] ?? 0) === $deposit->amount * 100
                && $vnpay->isSuccessResponse($data);

            if (! $paid) {
                $this->line("#{$deposit->id} {$txnRef}: chưa thanh toán (ResponseCode="
                    . ($data['vnp_ResponseCode'] ?? '?') . ', TransactionStatus='
                    . ($data['vnp_TransactionStatus'] ?? '?') . ') — giữ pending');

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("#{$deposit->id} {$txnRef}: <fg=green>ĐÃ THANH TOÁN</> — dry-run, không cập nhật");

                continue;
            }

            $this->line("#{$deposit->id} {$txnRef}: " . ($deposit->markCompleted($data)
                ? '<fg=green>đã cộng ' . $deposit->amount_received . ' xu</>'
                : 'đơn đã được xử lý song song, không cộng'));
        }

        return self::SUCCESS;
    }
}
