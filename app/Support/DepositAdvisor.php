<?php

namespace App\Support;

use App\Models\KnbExchange;

/**
 * Tính toán cho khối "Ví KPoint + gợi ý" trên trang Nạp Thẻ.
 *
 * KNB chỉ đổi được theo các MỐC cố định — chính là số KPoint của các gói nạp (Deposit::packages(),
 * KnbExchangeController chỉ nhận đúng các mức đó), tỉ giá KnbExchange::POINT_PER_KNB. Vì vậy số KNB đổi
 * được từ một số dư là tổng các mốc ghép lại (tham lam từ mốc lớn nhất), không phải số dư / 10.
 * Không có khuyến mãi nào ở đây: mọi con số lấy từ số dư thật và gói nạp thật.
 */
final class DepositAdvisor
{
    /** @var list<int> mốc đổi KNB (KPoint), tăng dần */
    private array $tiers;

    /**
     * @param  array<int, array{amount: int, point: int}>  $packages
     */
    public function __construct(private array $packages)
    {
        $tiers = array_values(array_unique(array_filter(array_map(fn ($p) => (int) $p['point'], $packages), fn ($p) => $p > 0)));
        sort($tiers);
        $this->tiers = $tiers;

        usort($this->packages, fn ($a, $b) => $a['point'] <=> $b['point']);
    }

    public static function knbFor(int $points): int
    {
        return intdiv(max(0, $points), KnbExchange::POINT_PER_KNB);
    }

    /**
     * Ghép các mốc từ lớn tới nhỏ để dùng được nhiều KPoint nhất từ $balance.
     *
     * @return array{points: int, knb: int, remainder: int, tiers: list<int>}
     */
    public function exchangeable(int $balance): array
    {
        $left = max(0, $balance);
        $used = [];

        foreach (array_reverse($this->tiers) as $tier) {
            while ($left >= $tier) {
                $used[] = $tier;
                $left -= $tier;
            }
        }

        $points = max(0, $balance) - $left;

        return ['points' => $points, 'knb' => self::knbFor($points), 'remainder' => $left, 'tiers' => $used];
    }

    /** Mốc lớn nhất đổi được bằng một lần với $balance, null nếu chưa đủ mốc nhỏ nhất. */
    public function largestTier(int $balance): ?int
    {
        $best = null;
        foreach ($this->tiers as $tier) {
            if ($tier <= $balance) {
                $best = $tier;
            }
        }

        return $best;
    }

    /**
     * Gói nạp nhỏ nhất đưa số dư tới mốc đổi KNB kế tiếp (mốc nhỏ nhất lớn hơn mốc đang đủ).
     * null khi đã đủ mốc lớn nhất hoặc không có gói nào.
     *
     * @return array{package: array{amount: int, point: int}, target: int, new_balance: int}|null
     */
    public function suggestion(int $balance): ?array
    {
        $balance = max(0, $balance);
        $current = $this->largestTier($balance) ?? 0;
        $target = null;

        foreach ($this->tiers as $tier) {
            if ($tier > $current) {
                $target = $tier;
                break;
            }
        }

        if ($target === null) {
            return null;
        }

        $need = $target - $balance;

        foreach ($this->packages as $package) {
            if ($package['point'] >= $need) {
                return ['package' => $package, 'target' => $target, 'new_balance' => $balance + $package['point']];
            }
        }

        return null;
    }

    /** @return list<int> */
    public function tiers(): array
    {
        return $this->tiers;
    }
}
