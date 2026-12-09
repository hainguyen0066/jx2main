{{--
    Trang chủ Tống Liêu Kỳ Truyện. Nhận từ HomeController:
      $newsTabs : Collection Category (kèm posts mới nhất) cho khối tab tin tức
      $sliders  : Collection Slider zone home_hero
      $newsBanners : Collection Slider zone home_news
--}}
@extends('layouts.jx2', ['jx2Page' => 'home'])

@section('content')
    @php
        $jxImg = fn (string $path) => asset('jx2-assets/images/' . $path);
        $depositEnabled = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'deposit_enabled')->value('value') === '1';

        $allPosts = $newsTabs->flatMap(fn ($cat) => $cat->posts)
            ->unique('id')
            ->sortByDesc(fn ($p) => ($p->is_pinned ? '1' : '0') . ($p->published_at?->format('YmdHis') ?? '00000000000000'))
            ->values();
    @endphp

    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-art" role="img" aria-label="Kiếm khách đứng trước núi non và thành cổ trong làn sương xanh ngọc"></div>
        <div class="container hero-inner">
            <div class="hero-content">
                <div class="hero-kicker">GIANG HỒ MỘT THUỞ</div>
                <img class="hero-logo" src="{{ $jxImg('logo.webp') }}" alt="Tống Liêu Kỳ Truyện — LohiGame" width="1536" height="1024" fetchpriority="high">
                <h1 id="hero-title">Tái ngộ giang hồ</h1>
                <p class="hero-copy">Một lời hẹn giữa chốn võ lâm.<br>Cùng bằng hữu viết tiếp câu chuyện năm xưa.</p>
                <div class="hero-actions">
                    <button type="button" class="button button-gold" data-action="download">
                        <span data-icon="download"></span>Tải game
                    </button>
                    <a class="button button-outline" href="#kham-pha">
                        Khám phá<span data-icon="arrow"></span>
                    </a>
                </div>
                <a href="#kham-pha" class="hero-scroll"><span class="scroll-line"></span>CUỘN ĐỂ KHÁM PHÁ</a>
            </div>
        </div>
        <div class="hero-caption"><span>SƠN THỦY HỮU TÌNH</span><strong>Tri kỷ giữa võ lâm</strong></div>
        <div class="hero-corner-label" aria-hidden="true">LOHIGAME / TỐNG LIÊU KỲ TRUYỆN</div>
        <div class="hero-rail">
            <div class="container">
                <div class="hero-rail-inner">
                    <div class="hero-rail-item"><span>01</span><p>Phong vị kiếm hiệp</p></div>
                    <div class="hero-rail-item"><span>02</span><p>Tình nghĩa bằng hữu</p></div>
                    <div class="hero-rail-item"><span>03</span><p>Hào khí Tống Liêu</p></div>
                </div>
            </div>
        </div>
    </section>

    <div class="paper-section">
        <div class="container quick-access-wrap" id="kham-pha">
            <div class="quick-access">
                <button type="button" data-action="download">
                    <span data-icon="download"></span>
                    <span><strong>Tải game</strong><small>Hẹn ngày hội ngộ</small></span>
                </button>
                @auth
                    <a href="{{ route('account.index') }}">
                        <span data-icon="user"></span>
                        <span><strong>Tài khoản</strong><small>{{ auth()->user()->username ?? auth()->user()->name }}</small></span>
                    </a>
                @else
                    <a href="{{ route('register.page') }}">
                        <span data-icon="user"></span>
                        <span><strong>Đăng ký</strong><small>Khởi đầu hành trình</small></span>
                    </a>
                @endauth
                @if ($depositEnabled)
                    <a href="{{ route('deposit.create') }}">
                        <span data-icon="wallet"></span>
                        <span><strong>Nạp thẻ</strong><small>Trung tâm giao dịch</small></span>
                    </a>
                @else
                    <a href="{{ route('login.page') }}">
                        <span data-icon="wallet"></span>
                        <span><strong>Đăng nhập</strong><small>Quản lý tài khoản</small></span>
                    </a>
                @endif
                <button type="button" data-action="support">
                    <span data-icon="help"></span>
                    <span><strong>Hỗ trợ</strong><small>Đồng hành cùng bạn</small></span>
                </button>
            </div>
        </div>

        <section class="news-section container reveal" aria-labelledby="news-title">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">TIN TỨC &amp; SỰ KIỆN</span>
                    <h2 id="news-title">Chuyện chốn <em>giang hồ</em></h2>
                </div>
                <div class="section-aside">
                    <p>Theo dấu những câu chuyện, những cuộc hội ngộ và phong vị võ lâm.</p>
                </div>
            </div>

            <div class="section-topline">
                <div class="section-tabs" id="home-news-tabs" aria-label="Lọc tin trang chủ">
                    <button type="button" data-category="all" class="active" aria-pressed="true">Tất cả</button>
                    @foreach ($newsTabs as $tab)
                        <button type="button" data-category="{{ $tab->slug }}" aria-pressed="false">{{ $tab->name }}</button>
                    @endforeach
                </div>
                <a href="{{ route('news.index') }}" class="inline-link">Tất cả tin tức <span data-icon="arrow"></span></a>
            </div>

            @php
                $renderPanel = function ($posts, $catSlug, $isHidden) {
                    $items = $posts->take(5);
                    $moreUrl = $catSlug === 'all' ? route('news.index') : route('news.index', ['danh-muc' => $catSlug]);
                    return compact('items', 'moreUrl', 'catSlug', 'isHidden');
                };
                $panels = collect([$renderPanel($allPosts, 'all', false)])
                    ->merge($newsTabs->map(fn ($tab) => $renderPanel($tab->posts, $tab->slug, true)));

                $slides = ($newsBanners ?? collect())->isNotEmpty()
                    ? $newsBanners->map(fn ($b) => ['img' => $b->image_url, 'url' => $b->url, 'title' => $b->title ?: 'Tống Liêu Kỳ Truyện'])
                    : collect([
                        ['img' => $jxImg('hero.webp'), 'url' => route('news.index'), 'title' => 'Tái ngộ giang hồ — Tống Liêu Kỳ Truyện'],
                        ['img' => $jxImg('siege.webp'), 'url' => route('news.index', ['danh-muc' => 'su-kien']), 'title' => 'Hào khí Tống Liêu — Hội quân dưới một màu cờ'],
                        ['img' => $jxImg('duel.webp'), 'url' => route('news.index', ['danh-muc' => 'tinh-nang']), 'title' => 'Kiếm ý giang hồ — Khám phá 7 môn phái'],
                    ]);
            @endphp

            <div class="home-news home-news-with-slider">
                <div class="news-slider" id="home-news-slider" aria-roledescription="carousel" aria-label="Banner tin tức">
                    <div class="news-slider-track">
                        @foreach ($slides as $idx => $s)
                            <div class="news-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                                @if (!empty($s['url']))
                                    <a href="{{ $s['url'] }}" @if(str_starts_with($s['url'], 'http') && !str_contains($s['url'], request()->getHost())) target="_blank" rel="noopener" @endif>
                                        <img src="{{ $s['img'] }}" alt="{{ $s['title'] }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                                    </a>
                                @else
                                    <img src="{{ $s['img'] }}" alt="{{ $s['title'] }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($slides->count() > 1)
                        <button type="button" class="news-slider-btn prev" aria-label="Banner trước"><span data-icon="chevron"></span></button>
                        <button type="button" class="news-slider-btn next" aria-label="Banner tiếp theo"><span data-icon="chevron"></span></button>
                        <div class="news-slider-dots" role="tablist" aria-label="Chọn banner">
                            @foreach ($slides as $idx => $s)
                                <button type="button" class="news-slider-dot {{ $idx === 0 ? 'is-active' : '' }}" data-slide-to="{{ $idx }}" aria-label="Banner {{ $idx + 1 }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="home-news-panels">
                    @foreach ($panels as $panel)
                        <div class="news-list home-news-panel" data-category="{{ $panel['catSlug'] }}" @if($panel['isHidden']) hidden @endif>
                            @forelse ($panel['items'] as $post)
                                @php $postCat = $post->categories->first()?->name ?? 'Tin tức'; @endphp
                                <a class="news-list-item" href="{{ route('news.show', $post->slug) }}">
                                    <span class="news-index">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                                    <div>
                                        <span class="card-kicker">{{ $postCat }} <i>•</i> {{ $post->published_at?->format('d/m/Y') ?? '' }}</span>
                                        <h3>{{ $post->title }}</h3>
                                    </div>
                                    <span data-icon="arrow"></span>
                                </a>
                            @empty
                                <div class="empty-state">
                                    <span data-icon="book"></span>
                                    <h3>Chưa có bài viết</h3>
                                    <p>Các tin tức và sự kiện mới nhất sẽ sớm được cập nhật.</p>
                                </div>
                            @endforelse
                            <a class="news-list-more" href="{{ $panel['moreUrl'] }}">Xem tất cả bài viết <span data-icon="arrow"></span></a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <section class="sects-section" id="mon-phai" aria-labelledby="sects-title">
        <div class="container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">MÔN PHÁI VÕ LÂM</span>
                    <h2 id="sects-title">Muôn lối võ học.<br>Một chốn <em>giang hồ.</em></h2>
                </div>
                <div class="sect-controls">
                    <span>KHÁM PHÁ TẠO HÌNH</span>
                    <button type="button" id="sect-prev" class="icon-button previous" aria-label="Môn phái trước"><span data-icon="arrow"></span></button>
                    <button type="button" id="sect-next" class="icon-button" aria-label="Môn phái tiếp theo"><span data-icon="arrow"></span></button>
                </div>
            </div>
            <div id="sect-stage" class="sect-stage" role="tabpanel" tabindex="0"></div>
            <div id="sect-tabs" class="sect-tabs" role="tablist" aria-label="Tạo hình môn phái"></div>
            <p class="sect-note">Tạo hình và nội dung minh họa. Thông tin môn phái chính thức sẽ được nhà phát hành cập nhật.</p>
        </div>
    </section>

    <section class="world-section paper-section">
        <div class="container">
            <div class="section-heading reveal">
                <div>
                    <span class="eyebrow">PHONG VỊ VÕ LÂM</span>
                    <h2>Hào khí còn <em>vang mãi</em></h2>
                </div>
                <div class="section-aside">
                    <p>Giữa đao kiếm và phong trần,<br>vẫn còn đó một chữ tình.</p>
                </div>
            </div>
            <div class="world-grid">
                <a class="world-card reveal" href="{{ route('news.index') }}">
                    <img src="{{ $jxImg('siege.webp') }}" alt="Hai đoàn quân hội tụ trước thành cổ" width="1672" height="941" loading="lazy">
                    <div class="world-card-content">
                        <span class="eyebrow">HÀO KHÍ CHIẾN TRƯỜNG</span>
                        <h3>Cờ dựng. Trống vang.</h3>
                        <p>Hội quân dưới một màu cờ.<br>Cùng bằng hữu bước vào câu chuyện Tống Liêu.</p>
                        <span class="world-card-arrow" data-icon="arrow"></span>
                    </div>
                </a>
                <a class="world-card reveal" href="{{ route('news.index') }}">
                    <img src="{{ $jxImg('duel.webp') }}" alt="Hai kiếm khách giao đấu giữa rừng trúc" width="1672" height="941" loading="lazy">
                    <div class="world-card-content">
                        <span class="eyebrow">KIẾM Ý GIANG HỒ</span>
                        <h3>Một nét kiếm. Một đời.</h3>
                        <p>Thanh kiếm trong tay, khí phách trong tim.<br>Gặp lại tinh thần võ hiệp giữa núi rừng.</p>
                        <span class="world-card-arrow" data-icon="arrow"></span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <section class="community-section paper-section">
        <div class="container">
            <div class="community-panel reveal">
                <div class="community-copy">
                    <span class="eyebrow">BẰNG HỮU TỨ PHƯƠNG</span>
                    <h2>Hẹn nhau một chén.<br>Nhớ nhau một đời.</h2>
                    <p>Giang hồ rộng lớn, có bạn đồng hành mới thành câu chuyện. Cùng gặp lại những người tri kỷ.</p>
                </div>
                <button type="button" class="button button-jade" data-action="community">
                    <span data-icon="group"></span>Kết nối cộng đồng<span data-icon="arrow"></span>
                </button>
            </div>
        </div>
    </section>
@endsection
