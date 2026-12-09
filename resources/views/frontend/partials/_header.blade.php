{{--
    Header dùng chung: menu dọc bên phải (PC), menu ngang trên cùng (PC),
    menu mobile. Link social đọc từ Settings để admin đổi không cần sửa code.
    Nút Đăng ký/Đăng nhập trỏ thẳng về trang auth của hệ thống.
--}}
@php
    $socialFanpage = \App\Models\Setting::get('social_fanpage') ?: '#';
    $socialYoutube = \App\Models\Setting::get('social_youtube') ?: '#';
    $socialZalo = \App\Models\Setting::get('social_zalo') ?: '#';

    // Menu "Cộng đồng": setting community_links, mỗi dòng "Tên | https://link" (admin > Cấu hình > Mạng xã hội).
    // Trống => dùng Fanpage + Zalo OA. Chỉ nhận link http(s).
    $communityLinks = [];
    foreach (preg_split('/\R/', (string) \App\Models\Setting::get('community_links', '')) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) === 2 && $parts[0] !== '' && preg_match('#^https?://#i', $parts[1])) {
            $communityLinks[] = ['label' => $parts[0], 'url' => $parts[1]];
        }
    }
    if ($communityLinks === []) {
        foreach (['Fanpage' => $socialFanpage, 'Nhóm Zalo' => $socialZalo] as $label => $url) {
            if ($url !== '#') {
                $communityLinks[] = ['label' => $label, 'url' => $url];
            }
        }
    }
    $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';
    $fe = fn (string $path) => asset('frontend/assets/' . $path);
@endphp
@php
	// Link tải game cấu hình trong admin (Cấu hình hệ thống > Chung > Link tải game).
	// Chưa cấu hình => href javascript:void(0) + class btn-updating => popup "Đang cập nhật".
	$dlAppstore = trim((string) \App\Models\Setting::get('download_appstore', ''));
	$dlGgplay   = trim((string) \App\Models\Setting::get('download_ggplay', ''));
	$dlApk      = trim((string) \App\Models\Setting::get('download_apk', ''));
	$dlGialap   = trim((string) \App\Models\Setting::get('download_emulator', ''));
@endphp
{{-- Menu dọc bên phải (PC) --}}
<div class="menuright pc">
    <div class="menuright-bg">
        <div class="menuright--icon">
            <ul>
                <li><a href="{{ $socialFanpage }}" target="_blank" rel="noopener"><img src="{{ $fe('images/mr-fb.png') }}"></a></li>
                <li><a href="{{ $socialZalo }}" target="_blank" rel="noopener"><img src="{{ $fe('images/mr-group.png') }}"></a></li>
                <li><a href="{{ $socialYoutube }}" target="_blank" rel="noopener"><img src="{{ $fe('images/mr-utube.png') }}"></a></li>
            </ul>
        </div>

        <div class="menuright--apps">
            <ul>
                <li>
					<a href="{{ $dlAppstore ?: 'javascript:void(0);' }}" @if ($dlAppstore) target="_blank" rel="noopener" @else class="btn-updating" @endif>
						<img src="{{ $fe('images/mr-apps.png') }}">
					</a>
				</li>
                <li>
					<a href="{{ $dlGgplay ?: 'javascript:void(0);' }}" @if ($dlGgplay) target="_blank" rel="noopener" @else class="btn-updating" @endif>
						<img src="{{ $fe('images/mr-ggplay.png') }}">
					</a>
				</li>
                <li>
					<a href="{{ $dlApk ?: 'javascript:void(0);' }}" @if ($dlApk) target="_blank" rel="noopener" @else class="btn-updating" @endif>
						<img src="{{ $fe('images/mr-apk.png') }}">
					</a>
				</li>
                <li>
					<a href="{{ $dlGialap ?: 'javascript:void(0);' }}" @if ($dlGialap) target="_blank" rel="noopener" @else class="btn-updating" @endif>
						<img src="{{ $fe('images/mr-gialap.png') }}">
					</a>
				</li>
            </ul>
        </div>
        <div class="menuright--nap">
            <ul>
                @auth
                    <li>
                        <div style="padding: 8px 6px; text-align: center; line-height: 1.5;">
                            <a href="{{ route('account.index') }}"
                               style="color: #f5d07a; font-size: 12px; font-weight: bold; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 80px; text-decoration: none;">
                                {{ auth()->user()->username ?? auth()->user()->name }}
                            </a>
                            <a href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('mr-logout-form').submit();"
                               style="color: #e8c060; font-size: 11px; text-decoration: none;">
                                Thoát
                            </a>
                        </div>
                        <form id="mr-logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                    </li>
                @else
                    <li class="cpointer"><a href="{{ route('login.page') }}"><img src="{{ $fe('images/mr-dk.png') }}"></a></li>
                @endauth
                    @if ($depositEnabled)
                    <li><a href="{{ route('deposit.create') }}"><img src="{{ $fe('images/mr-napthe.png') }}"></a></li>
                    @endif
            </ul>
        </div>
        <div class="top" id="return-to-top">
            <img src="{{ $fe('images/arrow.png') }}">
        </div>
        <div class="r-close-menu"><a href="javascript:void(0);"><img src="{{ $fe('images/mr-hide.png') }}" alt=""></a>
        </div>
    </div>
</div>

{{-- Menu ngang trên cùng (PC) --}}
<div class="menutop pc">
    <div class="logo"><a href="{{ url('/') }}"><img src="{{ asset('jx2-assets/images/logo.webp') }}"></a></div>
    <div class="menu-bg">
        <ul>
            <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ url('/') }}">
                    <img src="{{ $fe('images/menu-trangchu.png') }}" style="transform: translateX(-2.145vw);">
                </a></li>
            <li class="{{ request()->routeIs('news.*') ? 'active' : '' }}"><a href="/tin-tuc?danh-muc=su-kien">
                    <img src="{{ $fe('images/menu-sukien.png') }}" style="transform: translateX(-0.5vw);">
                </a></li>
            <li><a href="/tin-tuc?danh-muc=cam-nang">
                    <img src="{{ $fe('images/menu-camnang.png') }}" style="transform: translateX(0);">
                </a></li>
            @if ($depositEnabled)
            <li><a href="{{ route('deposit.create') }}">
                    <img src="{{ $fe('images/menu-napthe.png') }}" style="transform: translateX(0.75vw);">
                </a></li>
            @endif
            <li class="menutop-has-dd">
                <a href="{{ $communityLinks[0]['url'] ?? $socialZalo }}" target="_blank" rel="noopener" aria-haspopup="true">
                    <img src="{{ $fe('images/menu-congdong.png') }}" style="transform: translateX(1vw);">
                </a>
                @if (count($communityLinks) > 0)
                    {{-- Dropdown hiện khi hover/focus (CSS .menutop-dd trong style.css) --}}
                    <ul class="menutop-dd" role="menu">
                        @foreach ($communityLinks as $link)
                            <li role="none"><a role="menuitem" href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['label'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
            <li><a href="{{ $socialFanpage }}" target="_blank" rel="noopener">
                    <img src="{{ $fe('images/menu-hotro.png') }}" style="transform: translateX(2.15vw);">
                </a></li>
        </ul>
    </div>
	<!--
    <div class="logo-cty">
        <img src="{{ asset('jx2-assets/images/logo.webp') }}">
    </div>
	-->
</div>

{{-- Menu mobile --}}
<div class="mbmenutop mb">
    <div>
        <div class="mainmenu--icon">
            <ul>
                <li><a href="{{ $socialFanpage }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-iconfb.png') }}"></a></li>
                <li><a href="{{ $socialZalo }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-icongroup.png') }}"></a></li>
                <li><a href="{{ $socialYoutube }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-iconutube.png') }}"></a></li>
            </ul>
        </div>
        <div class="iconmenu main-header-right"><a><img src="{{ $fe('images/icon-menu.png') }}"></a></div>
        <div class="menuclose"><a><img src="{{ $fe('images/close.png') }}"></a></div>
        <div class="menu-right mobile">
            {{-- Menu mobile dạng TEXT + icon SVG (bỏ ảnh menu-*.png) — style: .menu-right ul li a trong style.css --}}
            @php
                $mbIcon = fn (string $d) => '<svg class="mb-menu-ico" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="' . $d . '"/></svg>';
            @endphp
            <ul>
                <li class="{{ request()->routeIs('home') ? 'active' : '' }}">
                    <a href="{{ url('/') }}">{!! $mbIcon('M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1V9.5z') !!}<span>Trang chủ</span></a>
                </li>
                <li class="{{ request()->routeIs('news.*') ? 'active' : '' }}">
                    <a href="/tin-tuc?danh-muc=su-kien">{!! $mbIcon('M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5') !!}<span>Sự kiện</span></a>
                </li>
                <li>
                    <a href="/tin-tuc?danh-muc=cam-nang">{!! $mbIcon('M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25') !!}<span>Cẩm nang</span></a>
                </li>
                @if ($depositEnabled)
                <li>
                    <a href="{{ route('deposit.create') }}">{!! $mbIcon('M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z') !!}<span>Nạp thẻ</span></a>
                </li>
                @endif
                <li class="mb-has-sub">
                    @if (count($communityLinks) > 1)
                        {{-- Chạm để mở danh sách con (script cuối file) --}}
                        <a href="javascript:void(0);" class="mb-sub-toggle" aria-expanded="false">{!! $mbIcon('M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z') !!}<span>Cộng đồng</span><svg class="mb-sub-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg></a>
                        <ul class="mb-sub">
                            @foreach ($communityLinks as $link)
                                <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @else
                        <a href="{{ $communityLinks[0]['url'] ?? $socialFanpage }}" target="_blank" rel="noopener">{!! $mbIcon('M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z') !!}<span>Cộng đồng</span></a>
                    @endif
                </li>
                <li>
                    <a href="{{ $socialFanpage }}" target="_blank" rel="noopener">{!! $mbIcon('M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z') !!}<span>Hỗ trợ</span></a>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
// Menu mobile: chạm "Cộng đồng" để mở/đóng danh sách con.
document.querySelectorAll('.mb-sub-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        var li = btn.closest('.mb-has-sub');
        var open = li.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        var panel = btn.closest('.menu-right');
        if (panel) panel.classList.toggle('sub-open', open); // khung menu cao cố định: cho giãn khi mở
    });
});
</script>
