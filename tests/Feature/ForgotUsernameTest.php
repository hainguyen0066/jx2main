<?php

namespace Tests\Feature;

use App\Models\PhoneVerification;
use App\Models\Setting;
use App\Models\User;
use App\Services\ZaloOAService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ForgotUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_forgot_username_page(): void
    {
        $this->get('/quen-tai-khoan')
            ->assertOk()
            ->assertSee('Quên tài khoản');
    }

    public function test_authenticated_user_is_redirected_to_account_page(): void
    {
        $user = User::factory()->create(['username' => 'player001']);

        $this->actingAs($user)
            ->get('/quen-tai-khoan')
            ->assertRedirect(route('dashboard'));
    }

    public function test_send_otp_rejects_unregistered_phone(): void
    {
        Setting::set('otp_required', '1');

        $this->postJson('/quen-tai-khoan/gui-otp', ['phone' => '0912345678'])
            ->assertOk()
            ->assertJson([
                'success' => false,
                'message' => 'Số điện thoại này chưa đăng ký tài khoản nào.',
            ]);
    }

    public function test_full_otp_flow_returns_all_accounts_once_and_invalidates_otp(): void
    {
        Setting::set('otp_required', '1');

        foreach (['acc1test', 'acc2test', 'acc3test', 'acc4test'] as $i => $uname) {
            User::factory()->create([
                'username' => $uname,
                'phone'    => '0987654321',
                'status'   => $i === 3 ? 'locked' : 'active',
            ]);
        }

        // Tài khoản khác SĐT không được trả về.
        User::factory()->create([
            'username' => 'otheracc',
            'phone'    => '0901111222',
        ]);

        $capturedOtp = null;
        $zaloMock = Mockery::mock(ZaloOAService::class);
        $zaloMock->shouldReceive('sendOTP')
            ->once()
            ->withArgs(function (string $phone, string $otp) use (&$capturedOtp) {
                $capturedOtp = $otp;
                return $phone === '0987654321' && strlen($otp) === 6;
            })
            ->andReturnTrue();
        $this->app->instance(ZaloOAService::class, $zaloMock);

        // Bước 1: gửi OTP (hỗ trợ chuẩn hóa +84).
        $this->postJson('/quen-tai-khoan/gui-otp', ['phone' => '+84 987 654 321'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNotNull($capturedOtp);

        // Nhập sai OTP -> báo lỗi và tăng attempts.
        $this->postJson('/quen-tai-khoan/xac-minh', [
            'phone' => '0987654321',
            'otp'   => '000000' === $capturedOtp ? '111111' : '000000',
        ])->assertOk()->assertJson([
            'success' => false,
            'message' => 'OTP không đúng.',
        ]);

        // Nhập đúng OTP -> trả về đủ 4 tài khoản thuộc SĐT đó.
        $res = $this->postJson('/quen-tai-khoan/xac-minh', [
            'phone' => '0987654321',
            'otp'   => $capturedOtp,
        ])->assertOk();

        $res->assertJson([
            'success'  => true,
            'accounts' => [
                ['username' => 'acc1test', 'locked' => false],
                ['username' => 'acc2test', 'locked' => false],
                ['username' => 'acc3test', 'locked' => false],
                ['username' => 'acc4test', 'locked' => true],
            ],
        ]);
        $this->assertCount(4, $res->json('accounts'));

        // OTP đã bị xoá ngay sau lần xác minh thành công -> dùng lại phải bị từ chối.
        $this->assertSame(0, PhoneVerification::query()->where('phone', '0987654321')->count());

        $this->postJson('/quen-tai-khoan/xac-minh', [
            'phone' => '0987654321',
            'otp'   => $capturedOtp,
        ])->assertOk()->assertJson([
            'success' => false,
            'message' => 'Vui lòng gửi mã OTP trước.',
        ]);
    }
}
