<?php

namespace Tests\Unit;

use App\Support\DepositAdvisor;
use PHPUnit\Framework\TestCase;

/**
 * Ví KPoint + gợi ý trên trang Nạp Thẻ: KNB chỉ đổi theo các mốc (= KPoint của gói nạp), 10 KPoint = 1 KNB.
 */
class DepositAdvisorTest extends TestCase
{
    private function advisor(): DepositAdvisor
    {
        // Gói mặc định của hệ thống (Deposit::PACKAGES), cố ý đưa vào không theo thứ tự.
        return new DepositAdvisor([
            ['amount' => 100000, 'point' => 900],
            ['amount' => 10000, 'point' => 90],
            ['amount' => 50000, 'point' => 450],
            ['amount' => 200000, 'point' => 1800],
            ['amount' => 300000, 'point' => 2700],
            ['amount' => 500000, 'point' => 4500],
            ['amount' => 1000000, 'point' => 9000],
            ['amount' => 10000000, 'point' => 90000],
        ]);
    }

    public function test_exchangeable_uses_whole_tiers_not_balance_divided_by_ten(): void
    {
        $a = $this->advisor();

        $this->assertSame(['points' => 0, 'knb' => 0, 'remainder' => 0, 'tiers' => []], $a->exchangeable(0));
        $this->assertSame(['points' => 0, 'knb' => 0, 'remainder' => 50, 'tiers' => []], $a->exchangeable(50));
        $this->assertSame(['points' => 90, 'knb' => 9, 'remainder' => 30, 'tiers' => [90]], $a->exchangeable(120));
        $this->assertSame(['points' => 540, 'knb' => 54, 'remainder' => 30, 'tiers' => [450, 90]], $a->exchangeable(570), 'not 57 KNB');
        $this->assertSame(4950, $a->exchangeable(5000)['points']);
        $this->assertSame(9495, $a->exchangeable(95000)['knb']);
    }

    public function test_largest_tier(): void
    {
        $a = $this->advisor();

        $this->assertNull($a->largestTier(89));
        $this->assertSame(90, $a->largestTier(120));
        $this->assertSame(4500, $a->largestTier(5000));
        $this->assertSame(90000, $a->largestTier(95000));
    }

    public function test_suggestion_is_the_smallest_package_reaching_the_next_tier(): void
    {
        $a = $this->advisor();

        $zero = $a->suggestion(0);
        $this->assertSame([10000, 90, 90], [$zero['package']['amount'], $zero['target'], $zero['new_balance']]);

        $s = $a->suggestion(120);   // đủ mốc 90 -> mốc kế 450, thiếu 330 -> gói 450
        $this->assertSame([50000, 450, 570], [$s['package']['amount'], $s['target'], $s['new_balance']]);

        $s = $a->suggestion(5000);  // đủ mốc 4500 -> mốc kế 9000, thiếu 4000 -> gói 4500
        $this->assertSame([500000, 9000, 9500], [$s['package']['amount'], $s['target'], $s['new_balance']]);

        $s = $a->suggestion(89);    // chưa đủ mốc nào -> mốc 90, thiếu 1 -> gói nhỏ nhất
        $this->assertSame([10000, 90], [$s['package']['amount'], $s['target']]);

        $this->assertNull($a->suggestion(90000), 'đã đủ mốc lớn nhất: không gợi ý nạp');
        $this->assertNull((new DepositAdvisor([]))->suggestion(0));
    }
}
