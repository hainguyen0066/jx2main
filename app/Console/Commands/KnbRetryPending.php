<?php

namespace App\Console\Commands;

use App\Models\KnbExchange;
use App\Services\GameApiService;
use App\Services\KnbExchangeSettlementService;
use Illuminate\Console\Command;

/**
 * Gọi lại recharge.php cho các giao dịch đổi KNB đang "pending" (lỗi mơ hồ/tạm
 * thời lúc gọi lần đầu — xem KnbExchangeSettlementService). An toàn để chạy
 * nhiều lần: txnid của mỗi giao dịch không đổi, server game tự chống cộng trùng.
 *
 *   php artisan knb:retry-pending
 *   php artisan knb:retry-pending --id=42
 */
class KnbRetryPending extends Command
{
    protected $signature = 'knb:retry-pending {--id= : Chỉ retry 1 giao dịch theo id}';

    protected $description = 'Gọi lại recharge.php cho các giao dịch đổi KNB đang pending';

    public function handle(GameApiService $gameApi, KnbExchangeSettlementService $settlement): int
    {
        $query = KnbExchange::query()->where('status', 'pending');

        if ($id = $this->option('id')) {
            $query->where('id', $id);
        }

        $exchanges = $query->get();

        if ($exchanges->isEmpty()) {
            $this->info('Không có giao dịch pending nào.');

            return self::SUCCESS;
        }

        foreach ($exchanges as $exchange) {
            $result = $gameApi->rechargeKnb($exchange->username, $exchange->knb_amount, $exchange->txnid);
            $outcome = $settlement->settle($exchange, $result);

            $this->line("#{$exchange->id} txnid={$exchange->txnid}: " . ($outcome['success'] ? '<fg=green>OK</>' : $outcome['message']));
        }

        return self::SUCCESS;
    }
}
