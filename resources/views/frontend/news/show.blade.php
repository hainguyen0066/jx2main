{{--
    Trang chi tiết tin tức (giao diện Tống Liêu Kỳ Truyện). Nhận từ NewsController@show:
      $post, $categories, $currentCategory
--}}
@extends('layouts.jx2', ['jx2Page' => 'article'])

@section('title', ($post->meta_title ?: $post->title) . ' — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))
@section('meta_description', $post->meta_description ?: $post->excerpt)
@if ($post->thumbnail_url)
    @section('meta_image', $post->thumbnail_url)
@endif

@push('styles')
    <link href="{{ asset_v('frontend/assets/vendor/ckeditor5/ckeditor5-content-43.3.1.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/post-content.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $jxImg = fn (string $path) => asset('jx2-assets/images/' . $path);
        $catName = $post->categories->first()?->name ?? 'Tin tức';
        $relatedPosts = \App\Models\Post::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->limit(3)
            ->get();
    @endphp

    <div class="article-shell">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <a href="{{ route('news.index') }}">Tin tức</a>
                <span data-icon="chevron"></span>
                <span id="article-crumb">{{ $catName }}</span>
            </div>

            <div class="article-layout">
                <article class="article-body" id="article-content">
                    <div class="article-heading">
                        <span class="eyebrow">{{ $catName }}</span>
                        <h1>{{ $post->title }}</h1>
                        <div class="article-meta">
                            <span>Ban biên tập LohiGame</span>
                            <i>•</i>
                            <span>{{ $post->published_at?->format('d/m/Y') ?? '' }}</span>
                        </div>
                        @if ($post->excerpt)
                            <p class="article-lead">{{ $post->excerpt }}</p>
                        @endif
                    </div>

                    @if ($post->thumbnail_url)
                        <figure class="article-figure">
                            <img src="{{ $post->thumbnail_url }}" alt="{{ $post->title }}" width="1600" height="900">
                        </figure>
                    @endif

                    <div class="tintuc">
                        <div class="ck-content post-content">
                            {!! \App\Models\Post::parseMediaEmbeds($post->content) !!}
                        </div>
                    </div>

                    <div class="article-end">
                        <span>LOHIGAME <i>•</i> TỐNG LIÊU KỲ TRUYỆN</span>
                        <button type="button" class="text-button" id="copy-article">Sao chép liên kết <span data-icon="arrow"></span></button>
                    </div>
                </article>

                <aside class="article-sidebar">
                    <div class="sidebar-sticky">
                        <span class="eyebrow">CHUYÊN MỤC</span>
                        <nav class="article-toc" aria-label="Chuyên mục tin tức">
                            <a href="{{ route('news.index') }}">Tất cả tin tức</a>
                            @foreach ($categories as $cat)
                                <a href="{{ route('news.index', ['danh-muc' => $cat->slug]) }}">{{ $cat->name }}</a>
                            @endforeach
                        </nav>
                        <div class="sidebar-promo">
                            <span data-icon="compass"></span>
                            <h3>Một chốn võ lâm.<br>Muôn điều để nhớ.</h3>
                            <p>Trở về trang chủ, khám phá tạo hình nhân vật và những câu chuyện của Tống Liêu.</p>
                            <a class="button button-gold" href="{{ route('home') }}#mon-phai">Khám phá môn phái</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    @if ($relatedPosts->isNotEmpty())
        <section class="related-section container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">VIẾT TIẾP CÂU CHUYỆN</span>
                    <h2>Có thể bạn quan tâm</h2>
                </div>
                <a class="inline-link" href="{{ route('news.index') }}">Tất cả tin tức <span data-icon="arrow"></span></a>
            </div>
            <div class="news-grid" id="related-news">
                @foreach ($relatedPosts as $rel)
                    @php
                        $relThumb = $rel->thumbnail_url ?: $jxImg('hero.webp');
                        $relCat = $rel->categories->first()?->name ?? 'Tin tức';
                        $relExcerpt = $rel->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $rel->content), 120);
                    @endphp
                    <article class="news-card">
                        <a class="news-card-art" href="{{ route('news.show', $rel->slug) }}">
                            <img src="{{ $relThumb }}" alt="{{ $rel->title }}" width="1200" height="675" loading="lazy">
                            <span class="article-tag">{{ $relCat }}</span>
                            <span class="card-arrow"><span data-icon="arrow"></span></span>
                        </a>
                        <div class="news-card-body">
                            <span class="card-kicker">{{ $rel->published_at?->format('d/m/Y') ?? '' }}</span>
                            <h3><a href="{{ route('news.show', $rel->slug) }}">{{ $rel->title }}</a></h3>
                            <p>{{ $relExcerpt }}</p>
                            <a href="{{ route('news.show', $rel->slug) }}" class="inline-link">Đọc tiếp <span data-icon="arrow"></span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
