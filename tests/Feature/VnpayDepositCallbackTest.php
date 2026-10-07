<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Chống cộng KPoint 2 lần khi IPN và return URL của VNPay tới cùng lúc
 * (sự cố 10/2026: 11 tài khoản bị cộng dư một gói).
 */
class VnpayDepositCallbackTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.vnpay.tmn_code' => 'TESTTMN',
            'services.vnpay.hash_secret' => self::SECRET,
            'services.vnpay.url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'services.vnpay.credit_on_return' => false,
        ]);
    }

    private function makeDeposit(User $user, array $overrides = []): Deposit
    {
        return Deposit::create(array_merge([
            'user_id' => $user->id,
            'account' => $user->email,
            'type' => 'xu',
            'method' => 'vnpay',
            'amount' => 100_000,
            'promotion_percent' => 0,
            'amount_received' => 900,
            'status' => 'pending',
            'source' => 'gateway',
            'gateway_transaction_id' => 'VNPAY-TEST-' . uniqid(),
        ], $overrides));
    }

    /** Tham số callback VNPay đã ký như VNPay gửi về. */
    private function signedParams(Deposit $deposit, string $code = '00'): array
    {
        $params = [
            'vnp_Amount' => (string) ($deposit->amount * 100),
            'vnp_ResponseCode' => $code,
            'vnp_TransactionStatus' => $code,
            'vnp_TmnCode' => 'TESTTMN',
            'vnp_TxnRef' => $deposit->gateway_transaction_id,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params, '', '&', PHP_QUERY_RFC1738), self::SECRET);

        return $params;
    }

    public function test_mark_completed_credits_once_even_with_stale_instances(): void
    {
        $user = User::factory()->create();
        $deposit = $this->makeDeposit($user);

        // Hai request song song: mỗi bên đã đọc đơn khi còn pending.
        $ipnCopy = Deposit::find($deposit->id);
        $returnCopy = Deposit::find($deposit->id);

        $this->assertTrue($ipnCopy->markCompleted(['from' => 'ipn']));
        $this->assertFalse($returnCopy->markCompleted(['from' => 'return']));

        $this->assertSame(900, $user->fresh()->xu_balance);
        $this->assertSame('completed', $deposit->fresh()->status);
    }

    public function test_mark_failed_cannot_override_completed_deposit(): void
    {
        $user = User::factory()->create();
        $deposit = $this->makeDeposit($user);
        $stale = Deposit::find($deposit->id);

        $deposit->markCompleted();

        $this->assertFalse($stale->markFailed(['code' => '24']));
        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertSame(900, $user->fresh()->xu_balance);
    }

    public function test_return_url_only_displays_and_ipn_credits_once(): void
    {
        $user = User::factory()->create();
        $deposit = $this->makeDeposit($user);
        $params = $this->signedParams($deposit);

        $this->actingAs($user)->get(route('payments.vnpay.return', $params))->assertOk();
        $this->assertSame('pending', $deposit->fresh()->status);
        $this->assertSame(0, $user->fresh()->xu_balance);

        $this->getJson(route('payments.vnpay.ipn', $params))->assertJson(['RspCode' => '00']);
        $this->getJson(route('payments.vnpay.ipn', $params))->assertJson(['RspCode' => '02']);
        $this->actingAs($user)->get(route('payments.vnpay.return', $params))->assertOk();

        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertSame(900, $user->fresh()->xu_balance);
    }

    public function test_return_url_still_credits_when_enabled_for_local(): void
    {
        config(['services.vnpay.credit_on_return' => true]);
        $user = User::factory()->create();
        $deposit = $this->makeDeposit($user);
        $params = $this->signedParams($deposit);

        $this->actingAs($user)->get(route('payments.vnpay.return', $params))->assertOk();
        $this->getJson(route('payments.vnpay.ipn', $params))->assertJson(['RspCode' => '02']);

        $this->assertSame(900, $user->fresh()->xu_balance);
    }

    public function test_status_endpoint_is_owner_only(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $deposit = $this->makeDeposit($owner);
        $url = route('payments.vnpay.status', $deposit->gateway_transaction_id);

        $this->actingAs($owner)->getJson($url)->assertOk()->assertExactJson(['status' => 'pending']);
        $this->actingAs($other)->getJson($url)->assertNotFound();
    }

    /** Phản hồi querydr đã ký như VNPay trả về. */
    private function queryResponse(Deposit $deposit, string $status): array
    {
        $data = [
            'vnp_ResponseId' => 'R1', 'vnp_Command' => 'querydr', 'vnp_ResponseCode' => '00',
            'vnp_Message' => 'OK', 'vnp_TmnCode' => 'TESTTMN', 'vnp_TxnRef' => $deposit->gateway_transaction_id,
            'vnp_Amount' => (string) ($deposit->amount * 100), 'vnp_BankCode' => 'NCB', 'vnp_PayDate' => '20261007120000',
            'vnp_TransactionNo' => '1', 'vnp_TransactionType' => '01', 'vnp_TransactionStatus' => $status,
            'vnp_OrderInfo' => 'x', 'vnp_PromotionCode' => '', 'vnp_PromotionAmount' => '',
        ];
        $data['vnp_SecureHash'] = hash_hmac('sha512', implode('|', array_values($data)), self::SECRET);

        return $data;
    }

    public function test_reconcile_credits_only_paid_deposits_and_keeps_others_pending(): void
    {
        $user = User::factory()->create();
        $paid = $this->makeDeposit($user);
        $unpaid = $this->makeDeposit($user);
        $tooNew = $this->makeDeposit($user);
        Deposit::whereKey([$paid->id, $unpaid->id])->update(['created_at' => now()->subMinutes(60)]);

        Http::fake(fn ($request) => Http::response($this->queryResponse(
            $request['vnp_TxnRef'] === $paid->gateway_transaction_id ? $paid : $unpaid,
            $request['vnp_TxnRef'] === $paid->gateway_transaction_id ? '00' : '02',
        )));

        $this->artisan('vnpay:reconcile-pending')->assertSuccessful();
        $this->artisan('vnpay:reconcile-pending')->assertSuccessful();

        $this->assertSame('completed', $paid->fresh()->status);
        $this->assertSame('pending', $unpaid->fresh()->status);
        $this->assertSame('pending', $tooNew->fresh()->status);
        $this->assertSame(900, $user->fresh()->xu_balance);
        Http::assertSentCount(3); // lần 2 chỉ còn đơn chưa thanh toán
    }
}
