{{--
    Popup "Đang cập nhật" — dùng cho các nút chưa cấu hình link (App Store,
    Google Play, APK, Giả lập...). Mở bằng class .btn-updating trên thẻ <a>;
    có thể đổi nội dung bằng data-updating-title / data-updating-text.
    Include 1 lần trong layouts/frontend.blade.php (cả guest lẫn đã đăng nhập).
    CSS: cuối file public/frontend/assets/css/style.css (mục "Popup Đang cập nhật").
--}}
@php $fe = fn (string $path) => asset('frontend/assets/' . $path); @endphp

<div class="pop-updating custom-popup" role="dialog" aria-modal="true" aria-labelledby="pop-updating-title">
    <div class="pop-close pop-updating-close cpointer">
        <div class="img_hv">
            <img src="{{ $fe('images/close.png') }}" alt="">
            <img src="{{ $fe('images/close-active.png') }}" alt="">
        </div>
    </div>
    <div class="pop-updating-box">
        <div class="pop-updating-icon">⏳</div>
        <h5 id="pop-updating-title">Đang cập nhật</h5>
        <p class="pop-updating-text">Tính năng này đang được cập nhật.<br>Vui lòng quay lại sau!</p>
        <a href="javascript:void(0);" class="pop-updating-ok bright-12">ĐÓNG</a>
    </div>
</div>

@push('scripts')
<script>
    (function ($) {
        var $pop = $('.pop-updating');
        var defaultTitle = $pop.find('h5').text();
        var defaultText  = $pop.find('.pop-updating-text').html();

        function closeUpdating() {
            $pop.fadeOut(150);
            $('#mask').fadeOut(150).off('click.updating');
        }

        // Nút chưa cấu hình link: mở popup thay vì redirect
        $(document).on('click', '.btn-updating', function (e) {
            e.preventDefault();
            var title = $(this).data('updating-title');
            var text  = $(this).data('updating-text');
            $pop.find('h5').text(title || defaultTitle);
            $pop.find('.pop-updating-text').html(text || defaultText);

            $('.pop-register, .pop-login').hide();
            $pop.fadeIn(150);
            $('#mask').fadeIn(150).one('click.updating', closeUpdating);
        });

        $(document).on('click', '.pop-updating-close, .pop-updating-ok', closeUpdating);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $pop.is(':visible')) closeUpdating();
        });
    })(jQuery);
</script>
@endpush
