<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Khởi tạo các dòng cấu hình mặc định cho website.
 * Chạy lại an toàn (updateOrCreate) — không tạo trùng.
 */
class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            // group general
            ['key' => 'site_name',        'value' => 'Võ Lâm',                'type' => 'text',  'group' => 'general'],
            ['key' => 'site_description', 'value' => 'Game Võ Lâm Truyền Kỳ', 'type' => 'text',  'group' => 'general'],
            ['key' => 'logo',             'value' => '',                      'type' => 'image', 'group' => 'general'],

            // group contact
            ['key' => 'contact_phone',   'value' => '', 'type' => 'text', 'group' => 'contact'],
            ['key' => 'contact_email',   'value' => '', 'type' => 'text', 'group' => 'contact'],
            ['key' => 'contact_address', 'value' => '', 'type' => 'text', 'group' => 'contact'],

            // group social
            ['key' => 'social_fanpage', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_youtube', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_zalo',    'value' => '', 'type' => 'text', 'group' => 'social'],

            // group download (link tải game: trống => frontend hiện popup "Đang cập nhật")
            ['key' => 'download_appstore', 'value' => '', 'type' => 'text', 'group' => 'download'],
            ['key' => 'download_ggplay',   'value' => '', 'type' => 'text', 'group' => 'download'],
            ['key' => 'download_apk',      'value' => '', 'type' => 'text', 'group' => 'download'],
            ['key' => 'download_emulator', 'value' => '', 'type' => 'text', 'group' => 'download'],

            // group security — tắt OTP chỉ dùng khi test local, production phải bật.
            ['key' => 'otp_required', 'value' => '1', 'type' => 'bool', 'group' => 'security'],
        ];

        foreach ($defaults as $row) {
            Setting::query()->updateOrCreate(
                ['key' => $row['key']],
                ['value' => $row['value'], 'type' => $row['type'], 'group' => $row['group']]
            );
        }
    }
}
