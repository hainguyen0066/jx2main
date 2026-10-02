{{--
    Trang chi tiết tin tức (chitiet-tintuc.html). Nhận từ NewsController@show:
      $post, $categories, $currentCategory
--}}
@extends('layouts.frontend')

@section('title', ($post->meta_title ?: $post->title) . ' - ' . \App\Models\Setting::get('site_name', ''))
@section('meta_description', $post->meta_description ?: $post->excerpt)
@if ($post->thumbnail_url)
    @section('meta_image', $post->thumbnail_url)
@endif
@section('body-class', 'bg-detail')

@push('styles')
    <link href="{{ asset_v('frontend/assets/vendor/ckeditor5/ckeditor5-content-43.3.1.css') }}" rel="stylesheet">
    <link href="{{ asset_v('frontend/assets/css/post-content.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="logo-mb pc"><img src="{{ asset('frontend/assets/images/logo-large.png') }}"></div>
    <div class="label18"><img src="{{ asset('frontend/assets/images/label18.png') }}"></div>

    <div class="">
        <div class="title">
            <h3>CHI TIẾT TIN TỨC</h3>
        </div>
        <div class="tintuc">
            <div class="">
                @include('frontend.partials._news_nav')

                <main class="content">
                    <h3 class="main-title">@if ($post->is_pinned || $post->is_featured)<svg class="pinned-star" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l3.2 6.5 7.2 1-5.2 5.1 1.2 7.1-6.4-3.4-6.4 3.4 1.2-7.1-5.2-5.1 7.2-1z"/></svg>@endif{{ $post->title }}</h3>

                    {{-- Nội dung HTML soạn bằng CKEditor 5 trong admin. .ck-content = class CKEditor dùng cho
                         style nội dung (ảnh, bảng, cỡ chữ...); .post-content trả lại kiểu chữ mà CSS game reset. --}}
                    <section class="section game-description">
                        <div class="ck-content post-content">
                            {!! $post->content !!}
                        </div>
                    </section>

                    <p style="opacity:.6; font-size:13px; margin-top:2em;">
                        Đăng ngày {{ $post->published_at?->format('d/m/Y') }}
                        @if ($post->categories->isNotEmpty())
                            — chuyên mục:
                            @foreach ($post->categories as $category)
                                <a href="{{ route('news.index', ['danh-muc' => $category->slug]) }}">{{ $category->name }}</a>@if(!$loop->last), @endif
                            @endforeach
                        @endif
                    </p>
					<br/>
					<div style="text-align:center"><img src="https://cdnimg.tinhtrongthienha.vn/files/2026/09/6a97dc4f4d6e61.22383440.png"></div>
                </main>
            </div>
        </div>
    </div>

    <div class="footer-detail"></div>
@endsection
{{-- fix hiển thị youtube bài viết --}}
@push('scripts')
<script>
    // fix hiển thị youtube bài viết
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.game-description oembed[url]').forEach(function (el) {
            var url = el.getAttribute('url');
            if (!url) return;
            var ytMatch = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i);
            if (ytMatch && ytMatch[1]) {
                var wrapper = document.createElement('div');
                wrapper.className = 'video-embed-wrapper';
                wrapper.innerHTML = '<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(ytMatch[1]) + '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>';
                var figure = el.closest('figure.media');
                if (figure) {
                    figure.replaceWith(wrapper);
                } else {
                    el.replaceWith(wrapper);
                }
            }
        });
    });
</script>
@endpush