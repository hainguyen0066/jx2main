{{--
    Thẻ kết quả dùng chung cho "Nạp KPoint" (payments/result) và "Đổi KNB" (frontend/knb-result).
    Phải @include từ @section('content') của trang (không phải từ layout) để @push('styles') kịp lên <head>.

    Tham số:
      $state    : 'success' | 'pending' | 'failed'
      $title    : tiêu đề trong thẻ
      $subtitle : dòng mô tả dưới tiêu đề
      $amount   : ?int  — số nổi bật (+90 KPoint / +45 KNB); null = ẩn
      $unit     : 'KPoint' | 'KNB'
      $icon     : ảnh trong frontend/assets (images/icon_kpoint.png | images/knb-icon.png)
      $rows     : [nhãn => giá trị]; giá trị bắt đầu bằng mono: hiển thị font mã
      $note     : ?string ghi chú cuối thẻ
      $primary  : 'knb' | 'deposit' — nút nào đứng trước (nút chính)
    Nút "Nạp KPoint" chỉ hiện khi admin bật nạp (settings.deposit_enabled), giống header/sidebar.
--}}
@php
    $fe = fn (string $path) => asset('frontend/assets/' . $path);
    $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';

    $buttons = [
        'knb'     => ['label' => 'Đổi KNB',    'icon' => 'images/knb-icon.png',    'href' => route('account.knb.page')],
        'deposit' => ['label' => 'Nạp KPoint', 'icon' => 'images/icon_kpoint.png', 'href' => route('deposit.create')],
    ];
    if (! $depositEnabled) {
        unset($buttons['deposit']);
    }
    $order = ($primary ?? 'knb') === 'deposit' ? ['deposit', 'knb'] : ['knb', 'deposit'];
    $buttons = array_values(array_filter(array_map(fn ($k) => $buttons[$k] ?? null, $order)));

    $badgePath = match ($state) {
        'success' => 'M5 12.5l4.5 4.5L19 7.5',
        'pending' => 'M12 7v5l3 3',
        default   => 'M7 7l10 10M17 7L7 17',
    };
@endphp

@push('styles')
    <link href="{{ asset_v('frontend/assets/css/result-card.css') }}" rel="stylesheet">
@endpush

<div class="rs-wrap">
    <div class="rs-card rs-card--{{ $state }}">
        <div class="rs-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $badgePath }}"/></svg>
        </div>
        <h2 class="rs-title">{{ $title }}</h2>
        @if (! empty($subtitle))
            <p class="rs-sub">{{ $subtitle }}</p>
        @endif

        @if (isset($amount) && $amount !== null)
            <div class="rs-amount">
                <img src="{{ $fe($icon) }}" alt="">
                <strong>{{ $state === 'failed' ? '' : '+' }}{{ number_format($amount, 0, ',', '.') }}</strong>
                <span>{{ $unit }}</span>
            </div>
        @endif

        @if (! empty($rows))
            <dl class="rs-rows">
                @foreach ($rows as $label => $value)
                    @php $mono = str_starts_with((string) $value, 'mono:'); @endphp
                    <div class="rs-row"><dt>{{ $label }}</dt><dd class="{{ $mono ? 'rs-mono' : '' }}">{{ $mono ? substr($value, 5) : $value }}</dd></div>
                @endforeach
            </dl>
        @endif

        @if (! empty($note))
            <p class="rs-note rs-note--{{ $state }}">{{ $note }}</p>
        @endif

        <div class="rs-actions {{ count($buttons) === 1 ? 'rs-actions--single' : '' }}">
            @foreach ($buttons as $i => $btn)
                <a href="{{ $btn['href'] }}" class="rs-btn {{ $i === 0 ? 'rs-btn--primary' : 'rs-btn--secondary' }}">
                    <img src="{{ $fe($btn['icon']) }}" alt="">{{ $btn['label'] }}
                </a>
            @endforeach
        </div>

        <div class="rs-links">
            <a href="{{ url('/') }}">Về trang chủ</a>
            @auth · <a href="{{ route('account.index') }}">Tài khoản của tôi</a>@endauth
        </div>
    </div>
</div>
