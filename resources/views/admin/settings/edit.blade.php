<x-admin-layout>
    <x-slot name="header">Cấu hình hệ thống</x-slot>

    @php
        $groupLabels = [
            'general' => 'Thông tin chung',
            'contact' => 'Liên hệ',
            'social'  => 'Mạng xã hội',
        ];
        $keyLabels = [
            'site_name'        => 'Tên website',
            'site_description' => 'Mô tả website',
            'logo'             => 'Logo (đường dẫn ảnh)',
            'contact_phone'    => 'Số điện thoại',
            'contact_email'    => 'Email liên hệ',
            'contact_address'  => 'Địa chỉ',
            'social_fanpage'   => 'Fanpage Facebook',
            'social_youtube'   => 'Kênh YouTube',
            'social_zalo'      => 'Zalo OA',
        ];
    @endphp

    {{-- Khối bảo trì website --}}
    <div class="bg-white shadow-sm rounded-lg p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-gray-800">Chế độ bảo trì</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Trạng thái hiện tại:
                    @if ($isDown)
                        <span class="font-semibold text-red-600">ĐANG BẢO TRÌ (khách thấy trang 503)</span>
                    @else
                        <span class="font-semibold text-green-600">Đang hoạt động bình thường</span>
                    @endif
                </p>
                @if ($isDown && $maintenanceSecret)
                    <p class="text-sm text-gray-500 mt-2">
                        Link vượt bảo trì (gửi cho admin khác nếu cần):
                        <a href="{{ url($maintenanceSecret) }}" class="text-indigo-600 hover:underline break-all">{{ url($maintenanceSecret) }}</a>
                    </p>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.settings.maintenance') }}"
                  onsubmit="return confirm('Bạn chắc chắn muốn {{ $isDown ? 'MỞ website hoạt động lại' : 'BẬT chế độ bảo trì' }}?');">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-md text-sm font-medium text-white {{ $isDown ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
                    {{ $isDown ? 'Mở website' : 'Bật bảo trì' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Form settings --}}
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        @foreach ($settings as $group => $rows)
            <div class="bg-white shadow-sm rounded-lg p-6 mb-6">
                <h2 class="font-semibold text-gray-800 mb-4">{{ $groupLabels[$group] ?? ucfirst($group) }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($rows as $setting)
                        <div>
                            <label for="setting-{{ $setting->key }}" class="block text-sm font-medium text-gray-700 mb-1">
                                {{ $keyLabels[$setting->key] ?? $setting->key }}
                            </label>
                            <input type="text"
                                   id="setting-{{ $setting->key }}"
                                   name="settings[{{ $setting->key }}]"
                                   value="{{ old('settings.'.$setting->key, $setting->value) }}"
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @error('settings.'.$setting->key)
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <button type="submit"
                class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-md">
            Lưu cấu hình
        </button>
    </form>
</x-admin-layout>
