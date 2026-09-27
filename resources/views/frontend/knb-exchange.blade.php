{{--
    Trang riêng "Đổi KNB" (thay cho popup cũ — popup bị lỗi vì @push('styles') từ
    partial include trong layout body không kịp lên @stack('styles') ở <head>,
    trang riêng thì không dính lỗi này vì @push chạy trước khi layout render).
    Nhận từ Frontend\KnbExchangeController@show:
      $user     : user hiện tại
      $packages : Deposit::packages() — mức Point theo gói nạp, đổi 10 point = 1 KNB
--}}
@extends('layouts.frontend')

@section('title', 'Đổi KNB - ' . \App\Models\Setting::get('site_name', 'Tình Trong Thiên Hạ'))
@section('body-class', 'bg-detail')

@push('styles')
<style>
    /* Cùng cách làm rộng/responsive như napthe.blade.php: cap theo px thay vì
       vw thuần (56vw chỉ còn ~210px trên điện thoại — quá chật để bấm). */
    .knb-panel { max-width: 900px; width: 94%; margin: 2vw auto 0; box-sizing: border-box; text-align: left; }

    .knb-row { font-size: clamp(14px, .95vw, 18px); color: #4a1e00; margin: .5rem 0; }
    .knb-check-btn {
        margin: 1rem 0; padding: clamp(10px, .55vw, 14px) clamp(18px, 1.4vw, 26px);
        background: #E9B164; border: 1.5px solid #c8913a;
        border-radius: 8px; cursor: pointer; font-size: clamp(14px, .9vw, 17px); color: #4a1e00; font-weight: 600;
    }
    .knb-check-result { font-size: clamp(13px, .85vw, 16px); min-height: 1.2em; margin-bottom: 1rem; }

    .knb-tier-grid {
        display: none;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: clamp(10px, .8vw, 16px);
        margin-bottom: 1.2rem;
    }
    .knb-tier-btn {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .4rem;
        min-height: 118px;
        padding: clamp(12px, 1vw, 18px) clamp(8px, .6vw, 14px);
        background: #FFFCED; border: 1.5px solid #E9B164; border-radius: 12px;
        cursor: pointer; text-align: center;
    }
    .knb-tier-btn:hover { border-color: #c8913a; }
    .knb-tier-btn .knb-icon { width: clamp(34px, 2.8vw, 48px); height: clamp(34px, 2.8vw, 48px); object-fit: contain; }
    .knb-tier-btn .knb-tier-point { font-weight: 700; font-size: clamp(13px, .95vw, 17px); color: #4a1e00; }
    .knb-tier-btn .knb-tier-arrow { font-size: clamp(11px, .8vw, 14px); color: #703D00; }
    .knb-tier-btn.selected { background: #f6d47a; border-color: #a66d1e; box-shadow: 0 0 0 2px #c8913a inset; }

    .knb-exchange-message { font-size: clamp(13px, .85vw, 16px); min-height: 1.2em; margin: 1rem 0; }
    #knb-submit-btn { font-size: clamp(14px, 1vw, 18px) !important; padding: clamp(12px, .8vw, 16px) !important; }
    #knb-submit-btn:disabled { opacity: .5; cursor: not-allowed; }

    @media (max-width: 480px) {
        .knb-tier-grid { grid-template-columns: repeat(2, 1fr); }
    }
</style>
@endpush

@section('content')
    @php $fe = fn (string $path) => asset('frontend/assets/' . $path); @endphp

    <div class="logo-mb pc"><img src="{{ $fe('images/logo-large.png') }}"></div>
    <div class="label18"><img src="{{ $fe('images/label18.png') }}"></div>

    <div class="">
        <div class="title">
            <h3>ĐỔI KPOINT SANG KNB</h3>
        </div>
        <div class="subtitle"><h4>Tỉ giá: 10 KPoint = 1 KNB</h4></div>

        <div class="nap-the-box knb-panel">
            <div class="knb-row">Tài khoản game: <strong>{{ $user->username }}</strong></div>
            <div class="knb-row">Số dư hiện tại: <strong id="knb-balance">{{ number_format($user->xu_balance) }}</strong> KPoint</div>
            <div class="knb-row"><a href="{{ route('account.knb.history') }}" style="color:#703D00; text-decoration:underline;">Xem lịch sử đổi KPoint</a></div>

            <button type="button" id="knb-check-btn" class="knb-check-btn">Kiểm tra tài khoản</button>
            <p id="knb-check-result" class="knb-check-result"></p>

            <div class="knb-tier-grid" id="knb-tier-grid">
                @foreach ($packages as $pkg)
                    <button type="button" class="knb-tier-btn"
                        data-point="{{ $pkg['point'] }}"
                        data-knb="{{ intdiv($pkg['point'], \App\Models\KnbExchange::POINT_PER_KNB) }}">
                        <img class="knb-icon" src="{{ $fe('images/knb-icon.png') }}" alt="">
                        <div class="knb-tier-point">{{ number_format($pkg['point']) }} KPoint</div>
                        <div class="knb-tier-arrow">→ {{ number_format(intdiv($pkg['point'], \App\Models\KnbExchange::POINT_PER_KNB)) }} KNB</div>
                    </button>
                @endforeach
            </div>

            <p id="knb-exchange-message" class="knb-exchange-message"></p>

            <button type="button" id="knb-submit-btn" disabled
                    style="width:100%; padding:.6vw; background:linear-gradient(180deg,#e8b04a,#c07820); border:none; border-radius:8px; color:#fff; font-weight:700; font-size:1vw; cursor:pointer; letter-spacing:.05em;">
                Xác nhận đổi
            </button>

            <p style="text-align:center; margin-top:1vw;">
                <a href="{{ route('deposit.create') }}" style="font-size:.85vw; color:#703D00;">&larr; Quay lại trang nạp thẻ</a>
            </p>
        </div>
    </div>

    <div class="footer-detail"></div>
@endsection

@push('scripts')
<script>
(function ($) {
    var checkPassed = false;
    var selectedPoint = null;

    function errorMessage(xhr, fallback) {
        var json = xhr && xhr.responseJSON;
        if (json && json.errors) {
            var first = Object.keys(json.errors)[0];
            if (first && json.errors[first][0]) return json.errors[first][0];
        }
        return (json && json.message) || fallback;
    }

    $(document).on('click', '#knb-check-btn', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Đang kiểm tra...');

        $.post('{{ route('account.knb.check') }}', { _token: '{{ csrf_token() }}' })
            .done(function (res) {
                if (res.success) {
                    checkPassed = true;
                    $('#knb-check-result').css('color', '#27ae60').text('Tài khoản hợp lệ, chọn mức đổi bên dưới.');
                    $('#knb-tier-grid').css('display', 'grid');
                } else {
                    checkPassed = false;
                    $('#knb-check-result').css('color', '#c00').text(res.message || 'Không kiểm tra được tài khoản.');
                }
            })
            .fail(function (xhr) {
                $('#knb-check-result').css('color', '#c00').text(errorMessage(xhr, 'Lỗi kết nối, vui lòng thử lại.'));
            })
            .always(function () {
                $btn.prop('disabled', false).text('Kiểm tra tài khoản');
            });
    });

    $(document).on('click', '.knb-tier-btn', function () {
        $('.knb-tier-btn').removeClass('selected');
        $(this).addClass('selected');
        selectedPoint = $(this).data('point');
        $('#knb-submit-btn').prop('disabled', !checkPassed);
    });

    // Namespace ".knb" + off() trước: dù script bị nạp 2 lần cũng chỉ còn 1 handler.
    // Cờ window.__knbSubmitting chặn gửi request thứ 2 khi request đầu chưa xong.
    $(document).off('click.knb', '#knb-submit-btn').on('click.knb', '#knb-submit-btn', function (e) {
        e.stopImmediatePropagation();
        if (!selectedPoint || !checkPassed || window.__knbSubmitting) return;
        window.__knbSubmitting = true;

        var $btn = $(this);
        $btn.prop('disabled', true).text('Đang xử lý...');
        $('#knb-exchange-message').text('');

        $.post('{{ route('account.knb.exchange') }}', { _token: '{{ csrf_token() }}', point: selectedPoint })
            .always(function () { window.__knbSubmitting = false; })
            .done(function (res) {
                $('#knb-exchange-message').css('color', res.success ? '#27ae60' : '#c00').text(res.message || '');
                if (res.result_url) {
                    // Giao dịch đã được ghi (thành công / đang xử lý / thất bại): sang trang kết quả riêng.
                    window.location.href = res.result_url;
                } else if (res.success) {
                    setTimeout(function () { window.location.reload(); }, 1200);
                } else {
                    $btn.prop('disabled', false).text('Xác nhận đổi');
                }
            })
            .fail(function (xhr) {
                $('#knb-exchange-message').css('color', '#c00').text(errorMessage(xhr, 'Lỗi kết nối, vui lòng thử lại.'));
                $btn.prop('disabled', false).text('Xác nhận đổi');
            });
    });
})(jQuery);
</script>
@endpush
