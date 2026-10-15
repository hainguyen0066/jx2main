<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /tai-apk redirect tới setting download_apk (admin > Cấu hình hệ thống > Link tải game).
 */
class ApkDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_to_configured_apk_link(): void
    {
        Setting::set('download_apk', 'https://cdn.example.com/game.apk');

        $this->get('/tai-apk')
            ->assertStatus(302)
            ->assertRedirect('https://cdn.example.com/game.apk')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_falls_back_to_home_when_not_configured(): void
    {
        $this->get('/tai-apk')->assertRedirect(route('home'));
    }

    public function test_ignores_non_http_link(): void
    {
        Setting::set('download_apk', 'javascript:alert(1)');

        $this->get('/tai-apk')->assertRedirect(route('home'));
    }
}
