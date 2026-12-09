{{--
    Trang danh sách tin tức (giao diện Tống Liêu Kỳ Truyện). Nhận từ NewsController@index:
      $posts, $categories, $currentCategory
--}}
@extends('layouts.jx2', ['jx2Page' => 'news'])

@section('title', 'Tin tức & sự kiện — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@section('content')
    @php $jxImg = fn (string $path) => asset('jx2-assets/images/' . $path); @endphp

    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <span>Tin tức</span>
            </div>
            <span class="eyebrow">CHUYỆN CHỐN GIANG HỒ</span>
            <h1>Tin tức &amp; sự kiện</h1>
            <p>Những câu chuyện võ lâm, thông tin và lời hẹn cùng bằng hữu.</p>
        </div>
    </section>

    <section class="news-page-section container">
        <div class="news-controls">
            <div class="section-tabs" id="news-filter" aria-label="Lọc chuyên mục">
                <a href="{{ route('news.index', request()->only('q')) }}" class="{{ empty($currentCategory) ? 'active' : '' }}" style="display:inline-flex;align-items:center;">Tất cả</a>
                @foreach ($categories as $cat)
                    <a href="{{ route('news.index', array_filter(['danh-muc' => $cat->slug, 'q' => request('q')])) }}"
                       class="{{ $currentCategory === $cat->slug ? 'active' : '' }}"
                       style="display:inline-flex;align-items:center;">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('news.index') }}" class="search-field">
                @if ($currentCategory)
                    <input type="hidden" name="danh-muc" value="{{ $currentCategory }}">
                @endif
                <span data-icon="search"></span>
                <input id="news-search" name="q" type="search" value="{{ request('q') }}" placeholder="Tìm câu chuyện của bạn..." aria-label="Tìm bài viết">
            </form>
        </div>

        <div class="news-results-line">
            <span id="search-count" aria-live="polite">{{ $posts->total() }} bài viết</span>
        </div>

        <div class="news-grid" id="news-grid" aria-live="polite">
            @forelse ($posts as $post)
                @php
                    $thumb = $post->thumbnail_url ?: $jxImg('hero.webp');
                    $catName = $post->categories->first()?->name ?? 'Tin tức';
                    $excerpt = $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->content), 140);
                @endphp
                <article class="news-card">
                    <a class="news-card-art" href="{{ route('news.show', $post->slug) }}">
                        <img src="{{ $thumb }}" alt="{{ $post->title }}" width="1200" height="675" loading="lazy">
                        <span class="article-tag">{{ $catName }}</span>
                        <span class="card-arrow"><span data-icon="arrow"></span></span>
                    </a>
                    <div class="news-card-body">
                        <span class="card-kicker">{{ $post->published_at?->format('d/m/Y') ?? '' }}@if ($post->is_pinned) <i>•</i> Ghim @endif</span>
                        <h3><a href="{{ route('news.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <p>{{ $excerpt }}</p>
                        <a href="{{ route('news.show', $post->slug) }}" class="inline-link">Đọc tiếp <span data-icon="arrow"></span></a>
                    </div>
                </article>
            @empty
                <div class="empty-state" style="grid-column:1/-1;">
                    <span data-icon="search"></span>
                    <h3>Chưa tìm thấy bài viết</h3>
                    <p>Thử một từ khóa ngắn hơn hoặc chọn chuyên mục khác.</p>
                </div>
            @endforelse
        </div>

        @if ($posts->hasPages())
            <div style="margin-top:32px;display:flex;justify-content:center;">
                {{ $posts->links('frontend.partials._pagination') }}
            </div>
        @else
            <p class="news-end-note">Bạn đã xem hết các bài viết trong chuyên mục này.</p>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var search = document.getElementById('news-search');
    if (search && search.form) {
        var initialQ = search.value;
        search.addEventListener('search', function () {
            if (search.value === '' && initialQ !== '') {
                search.form.submit();
            }
        });
    }
});
</script>
@endpush
