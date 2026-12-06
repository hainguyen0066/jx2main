{{--
    Trang chủ. Nhận từ HomeController:
      $newsTabs : Collection Category (kèm posts mới nhất) cho khối tab tin tức
      $sliders  : Collection Slider zone home_hero cho khối "tính năng đặc sắc"
--}}
@extends('layouts.frontend')

@section('content')
    @php
        $fe = fn (string $path) => asset('frontend/assets/' . $path);
        $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';

        // Link tải game cấu hình trong admin (Cấu hình hệ thống > Chung > Link tải game).
        // Chưa cấu hình => href javascript:void(0) + class btn-updating => popup "Đang cập nhật".
        $dlAppstore = trim((string) \App\Models\Setting::get('download_appstore', ''));
        $dlGgplay   = trim((string) \App\Models\Setting::get('download_ggplay', ''));
        $dlApk      = trim((string) \App\Models\Setting::get('download_apk', ''));
        $dlGialap   = trim((string) \App\Models\Setting::get('download_emulator', ''));
    @endphp
	<!--
    <div class="figuretop"><img src="{{ $fe('images/mainfigure.png') }}" alt=""></div>
	-->

	 <div class="figuretop home-hero-media" data-home-hero>
        <img class="home-hero-fallback" src="{{ $fe('images/mainfigure.png') }}" alt="">
        <img class="home-hero-webview-img" src="{{ asset_v('frontend/assets/images/hero-webview.jpg') }}" alt="">
        <video class="home-hero-video" autoplay muted loop playsinline webkit-playsinline preload="auto" aria-hidden="true">
            <source data-src="{{ asset_v('frontend/assets/video/video_home.mp4') }}" data-mobile-src="{{ asset_v('frontend/assets/video/video_home_mobile.mp4') }}" type="video/mp4">
            <source data-src="{{ asset_v('frontend/assets/video/video_home.webm') }}" type="video/webm">
        </video>
    </div>	
		
    <div class="slogan home-hero-slogan"><img src="{{ asset_v('frontend/assets/images/slogan.png') }}" alt=""></div>

    {{-- Cụm nút Đăng ký / Nạp thẻ / tải game --}}
    <div class="main-menu">
        <div class="menu-bg">
            <div class="layout-flex">
                <div class="menu--dky cpointer pc">
                    <a href="{{ auth()->guest() ? route('login.page') : route('account.index') }}"><img src="{{ $fe('images/menutop-dk.png') }}"></a>
                </div>
                <div class="menu--napthe cpointer pc">
                    @if ($depositEnabled)
                    <a href="{{ route('deposit.create') }}"><img src="{{ $fe('images/menutop-napthe.png') }}"></a>
                    @endif
                </div>
                <div class="menu--icon">
                    <ul>
                        <li>
							<a href="{{ $dlAppstore ?: 'javascript:void(0);' }}" @if ($dlAppstore) target="_blank" rel="noopener" @else class="btn-updating" @endif>
								<img src="{{ $fe('images/menutop-apps.png') }}">
							</a>
						</li>
                        <li>
							<a href="{{ $dlGgplay ?: 'javascript:void(0);' }}" @if ($dlGgplay) target="_blank" rel="noopener" @else class="btn-updating" @endif>
								<img src="{{ $fe('images/menutop-ggplay.png') }}">
							</a>
						</li>
                        <li>
							<a href="/tai-apk"  target="_blank" rel="noopener">
								<img src="{{ $fe('images/menutop-apk.png') }}" alt="">
							</a>
						</li>
                        <li>
							<a href="{{ $dlGialap ?: 'javascript:void(0);' }}" @if ($dlGialap) target="_blank" rel="noopener" @else class="btn-updating" @endif>
								<img src="{{ $fe('images/menutop-gialap.png') }}">
							</a>
						</li>
                    </ul>
                </div>
                <div class="menu--dkymb">
                    <ul class="mb">
                        @auth
                            {{-- Đã đăng nhập (mobile): thay nút Đăng ký bằng lời chào + Thoát. Form logout dùng chung #mr-logout-form ở _header --}}
                            <li class="mb-hello">
                                <div class="mb-hello__box">
                                    <a href="{{ route('account.index') }}" class="mb-hello__user">
                                        <span class="mb-hello__label">Xin chào:</span>
                                        <span class="mb-hello__name">{{ auth()->user()->username ?? auth()->user()->name }}</span>
                                    </a>
                                    <span class="mb-hello__sep">|</span>
                                    <a href="{{ route('logout') }}" class="mb-hello__logout"
                                       onclick="event.preventDefault(); document.getElementById('mr-logout-form').submit();">Thoát</a>
                                </div>
                            </li>
                        @else
                            <li>
                                <a href="{{ route('login.page') }}">
                                    <img src="{{ $fe('images/menutop-dkmb.png') }}">
                                </a>
                            </li>
							@if ($depositEnabled)
							<li><a href="{{ route('deposit.create') }}"><img src="{{ $fe('images/menutop-napthemb.png') }}"></a></li>
							@endif
                        @endauth
                        
                    </ul>
                </div>
            </div>
        </div>
        <div class="menu-social pc">
            <div class="label18--home"><img src="{{ $fe('images/label18.png') }}"></div>
            <div class="mainmenu--icon">
                <ul>
                    <li><a href="{{ \App\Models\Setting::get('social_fanpage') ?: '#' }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-iconfb.png') }}"></a></li>
                    <li><a href="{{ \App\Models\Setting::get('social_zalo') ?: '#' }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-icongroup.png') }}"></a></li>
                    <li><a href="{{ \App\Models\Setting::get('social_youtube') ?: '#' }}" target="_blank" rel="noopener"><img src="{{ $fe('images/menutop-iconutube.png') }}"></a></li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Bảng tin: tab theo danh mục, bài viết lấy từ DB --}}
    <div class="news">
        <div class="news-bg">
            <div class="newslayout">
                {{-- Banner cạnh bảng tin: slider slick, quản lý ở admin (zone home_news).
                     Mỗi slide phải là 1 thẻ con trực tiếp của .new--img thì slick mới
                     nhận đúng. Chưa cấu hình banner nào thì rơi về 3 ảnh mặc định. --}}
                <div class="new--img">
                    @forelse ($newsBanners as $banner)
                        <div>
                            @if ($banner->url)
                                <a href="{{ $banner->url }}"><img src="{{ $banner->image_url }}" alt="{{ $banner->title }}"></a>
                            @else
                                <a><img src="{{ $banner->image_url }}" alt="{{ $banner->title }}"></a>
                            @endif
                        </div>
                    @empty
                        @foreach (['bangtt-khunghinh1.png', 'bangtt-khunghinh2.png', 'bangtt-khunghinh3.png'] as $default)
                            <div><a><img src="{{ $fe('images/' . $default) }}" alt=""></a></div>
                        @endforeach
                    @endforelse
                </div>
                <div class="news--content">
                    <div class='content-daily'>
                        <div class='daily-detail'>
                            <ul class='menu-tab'>
                                @foreach ($newsTabs as $tab)
                                    <li class="{{ $loop->first ? 'active' : '' }}">
                                        <a href="javascript:void(0);">
                                            <span>{{ $tab->name }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class='content-tab'>
                                @foreach ($newsTabs as $tab)
                                    @php
                                        $hasPinned = $tab->posts->contains(fn ($p) => (bool) $p->is_pinned);
                                    @endphp
                                    <div class="tab {{ $loop->first ? 'active' : '' }}">
                                        <div class='row'>
                                            <div class='daily-right'>
                                                <div class='content-detail'>
                                                    <div>
                                                        @forelse ($tab->posts as $post)
                                                            <div class='daily-content-text'>
                                                                <a href="{{ route('news.show', $post->slug) }}">
                                                                    <p class="post-title-wrap {{ $hasPinned ? 'with-pinned-align' : '' }}">
                                                                        @if ($post->is_pinned)
                                                                            <svg class="pinned-star" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l3.2 6.5 7.2 1-5.2 5.1 1.2 7.1-6.4-3.4-6.4 3.4 1.2-7.1-5.2-5.1 7.2-1z"/></svg>
                                                                        @elseif ($hasPinned)
                                                                            <span class="pinned-star-spacer" aria-hidden="true"></span>
                                                                        @endif
                                                                        <span class="post-title-text">{{ $post->title }}</span>
                                                                    </p>
                                                                    <span>{{ $post->published_at?->format('d/m/Y') }}</span>
                                                                </a>
                                                            </div>
                                                        @empty
                                                            <div class='daily-content-text'>
                                                                <a><p>Chưa có bài viết nào.</p><span></span></a>
                                                            </div>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="daily-seemore">
                            <a href="{{ route('news.index') }}">Xem toàn bộ</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Giới thiệu nhân vật (dữ liệu tĩnh, sửa trong partial _characters) --}}
    @include('frontend.partials._characters')

    {{-- Tính năng đặc sắc: slider quản lý từ admin (zone home_hero).
         Cần tối thiểu 5 slide để CSS sprev/snext/sprev2/snext2 hoạt động đúng.
         Nếu admin chưa đủ slide, pad thêm bằng ảnh demo. --}}
    @php
        $sliderPad = max(0, 5 - $sliders->count());
    @endphp
    <div class="tinhnang">
        <div>
            <div class="title"><img src="{{ $fe('images/title-tinhnang.png') }}"></div>
            <div class="rev_slider">
                @foreach ($sliders as $slider)
                    <div class="rev_slide">
                        <div class="slide-img">
                            @if ($slider->url)
                                <a href="{{ $slider->url }}"><img src="{{ $slider->image_url }}" alt="{{ $slider->title }}"></a>
                            @else
                                <img src="{{ $slider->image_url }}" alt="{{ $slider->title }}">
                            @endif
                        </div>
                    </div>
                @endforeach
              
            </div>
        </div>
    </div>

    {{-- Kích hoạt video hero: gán src từ data-src rồi phát, thêm class
         is-video-ready để CSS fade video đè lên ảnh fallback (xem style.css). --}}
    @push('scripts')
    <script>
    (function () {
        var hero = document.querySelector('[data-home-hero]');
        if (!hero) return;

        // Trong các trình duyệt in-app (Zalo, Facebook, Messenger, TikTok, WebView...),
        // dùng ảnh hero tĩnh chuẩn khung hình thay cho video để tránh bị chặn autoplay.
        var ua = navigator.userAgent || '';
        var isInAppWebView = /Zalo|FBAN|FBAV|FB_IAB|Messenger|Instagram|BytedanceWebview|Musical_ly|TikTok|Line\/|MicroMessenger|\bwv\b/i.test(ua)
            || (/iPhone|iPad|iPod/i.test(ua) && /AppleWebKit/i.test(ua) && !/Safari/i.test(ua));

        if (isInAppWebView) {
            document.body.classList.add('home-hero-webview');
            return;
        }

        var video = hero.querySelector('.home-hero-video');
        if (!video) return;

        var isMobile = window.innerWidth <= 1000;
        video.muted = true;
        video.defaultMuted = true;
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');

        video.querySelectorAll('source[data-src]').forEach(function (source) {
            source.src = (isMobile && source.dataset.mobileSrc) ? source.dataset.mobileSrc : source.dataset.src;
        });

        var ready = false;
        function markReady() {
            if (ready || video.paused) return;
            ready = true;
            hero.classList.add('is-video-ready');
            document.body.classList.add('home-hero-video-ready');
        }

        // Chỉ hiện video khi thực sự đang phát để tránh hiện nút Play/timeline mặc định của iOS khi bị chặn autoplay.
        video.addEventListener('playing', markReady);

        video.load();
        if (!video.paused && video.readyState >= 2) markReady();

        function tryPlay() {
            var playPromise = video.play();
            if (playPromise && typeof playPromise.then === 'function') {
                playPromise.then(markReady).catch(function () {
                    // Autoplay bị chặn (vd: Zalo WebView / Low Power Mode) — giữ ảnh tĩnh, thử phát lại khi người dùng chạm màn hình.
                    var unlock = function () {
                        video.muted = true;
                        video.play().then(markReady).catch(function () {});
                    };
                    window.addEventListener('touchstart', unlock, { once: true, passive: true });
                    window.addEventListener('pointerdown', unlock, { once: true, passive: true });
                    window.addEventListener('click', unlock, { once: true, passive: true });
                });
            }
        }

        tryPlay();
    })();
    </script>
    @endpush
@endsection
