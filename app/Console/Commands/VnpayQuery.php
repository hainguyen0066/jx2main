<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Services\VnpayService;
use Illuminate\Console\Command;

/**
 * Hỏi thẳng VNPay kết quả một giao dịch, thay vì suy đoán từ URL trình duyệt
 * hay chờ IPN. Dùng khi người dùng báo đã trả tiền nhưng đơn vẫn "pending":
 *
 *   php artisan vnpay:query DEP-xxxxx
 *   php artisan vnpay:query DEP-xxxxx --date=20260828143000
 *
 * Lệnh chỉ đọc, không tự cộng xu — trừ khi truyền --apply.
 */
class VnpayQuery extends Command
{
    protected $signature = 'vnpay:query
                            {txnRef : Mã giao dịch (deposits.gateway_transaction_id)}
                            {--date= : Thời điểm tạo giao dịch YmdHis giờ VN, mặc định lấy từ đơn nạp}
                            {--apply : Cập nhật đơn nạp theo kết quả trả về}';

    protected $description = 'Truy vấn kết quả giao dịch tại VNPay (querydr)';

    public function handle(VnpayService $vnpay): int
    {
        $txnRef  = (string) $this->argument('txnRef');
        $deposit = Deposit::query()->where('gateway_transaction_id', $txnRef)->first();

        $date = (string) ($this->option('date') ?: '');
        if ($date === '') {
            if ($deposit === null) {
                $this->error("Không tìm thấy đơn nạp {$txnRef} — phải truyền --date=YmdHis.");

                return self::FAILURE;
            }
            $date = $deposit->created_at->timezone('Asia/Ho_Chi_Minh')->format('YmdHis');
        }

        $this->line("Endpoint : {$vnpay->apiUrl()}");
        $this->line("TxnRef   : {$txnRef}");
        $this->line("Ngày GD  : {$date}");
        $this->newLine();

        $result = $vnpay->queryTransaction($txnRef, $date);

        if ($result['error'] !== null) {
            $this->error('Lỗi gọi API: ' . $result['error']);

            return self::FAILURE;
        }

        $data = $result['data'];

        $this->table(['Trường', 'Giá trị'], collect($data)
            ->except('vnp_SecureHash')
            ->map(fn ($v, $k) => [$k, is_scalar($v) ? (string) $v : json_encode($v)])
            ->values()
            ->all());

        if (! $result['signature_valid']) {
            $this->warn('Chữ ký phản hồi KHÔNG hợp lệ — không tin kết quả này.');

            return self::FAILURE;
        }

        $success = $vnpay->isSuccessResponse($data);
        $this->newLine();
        $this->line($success
            ? '<fg=green>Giao dịch THÀNH CÔNG tại VNPay.</>'
            : '<fg=yellow>Giao dịch KHÔNG thành công (vnp_TransactionStatus = '
                . ($data['vnp_TransactionStatus'] ?? '?') . ').</>');

        if (! $this->option('apply')) {
            $this->comment('Chạy lại kèm --apply để cập nhật đơn nạp theo kết quả này.');

            return self::SUCCESS;
        }

        if ($deposit === null) {
            $this->error('Không có đơn nạp tương ứng để cập nhật.');

            return self::FAILURE;
        }

        if ($deposit->status !== 'pending') {
            $this->comment("Đơn đã ở trạng thái '{$deposit->status}', không đổi gì.");

            return self::SUCCESS;
        }

        // Đối chiếu số tiền trước khi cộng xu — VNPay gửi amount * 100.
        if ($success && (int) ($data['vnp_Amount'] ?? 0) !== $deposit->amount * 100) {
            $this->error('Số tiền không khớp, từ chối cập nhật.');

            return self::FAILURE;
        }

        $success ? $deposit->markCompleted($data) : $deposit->markFailed($data);
        $this->info('Đã cập nhật đơn nạp → ' . $deposit->fresh()->status);

        return self::SUCCESS;
    }
}
