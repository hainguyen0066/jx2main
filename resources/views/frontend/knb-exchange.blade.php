{{--
    Trang riêng "Đổi KNB" (thay cho popup cũ — popup bị lỗi vì @push('styles') từ
    partial include trong layout body không kịp lên @stack('styles') ở <head>,
    trang riêng thì không dính lỗi này vì @push chạy trước khi layout render).
    Nhận từ Frontend\KnbExchangeController@show:
      $user     : user hiện tại
      $packages : Deposit::packages() — mức Point theo gói nạp, đổi 10 point = 1 KNB
--}}
@extends('layouts.jx2', ['jx2Page' => 'payment'])

@section('title', 'Đổi KNB — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))

@push('styles')
<style>
    /* Cùng cách làm rộng/responsive như napthe.blade.php: cap theo px thay vì
       vw thuần (56vw chỉ còn ~210px trên điện thoại — quá chật để bấm). */
    .knb-panel { max-width: 900px; width: 94%; margin: 2vw auto 0; box-sizing: border-box; text-align: left; }

    .knb-row { font-size: clamp(14px, .95vw, 18px); color: #4a1e00; margin: .5rem 0; }

    .knb-tier-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: clamp(10px, .8vw, 16px);
        margin: 1.2rem 0;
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

    .knb-custom-box {
        background: #FFFCED;
        border: 1.5px solid #E9B164;
        border-radius: 12px;
        padding: clamp(12px, 1vw, 18px);
        margin: 1.2rem 0;
    }
    .knb-custom-title {
        font-weight: 700;
        font-size: clamp(13px, .95vw, 16px);
        color: #4a1e00;
        margin-bottom: .6rem;
    }
    .knb-custom-input-wrap {
        display: flex;
        gap: .5rem;
        align-items: center;
        flex-wrap: wrap;
    }
    .knb-custom-input {
        flex: 1;
        min-width: 180px;
        padding: clamp(10px, .8vw, 14px);
        border: 1.5px solid #E9B164;
        border-radius: 8px;
        background: #fff;
        font-size: clamp(14px, 1vw, 18px);
        font-weight: 700;
        color: #4a1e00;
        box-sizing: border-box;
    }
    .knb-custom-input:focus {
        outline: none;
        border-color: #c8913a;
        box-shadow: 0 0 0 2px rgba(200, 145, 58, 0.25);
    }
    .knb-max-btn {
        padding: clamp(10px, .8vw, 14px) clamp(14px, 1vw, 20px);
        background: linear-gradient(180deg, #e8b04a, #c07820);
        color: #fff;
        font-weight: 700;
        font-size: clamp(13px, .9vw, 16px);
        border: none;
        border-radius: 8px;
        cursor: pointer;
        white-space: nowrap;
        transition: opacity .2s;
    }
    .knb-max-btn:hover {
        opacity: .9;
    }
    .knb-custom-calc {
        margin-top: .6rem;
        font-size: clamp(13px, .9vw, 16px);
        color: #703D00;
        display: flex;
        align-items: center;
        gap: .5rem;
        flex-wrap: wrap;
    }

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

    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <a href="{{ route('account.index') }}">Tài khoản</a>
                <span data-icon="chevron"></span>
                <span>Đổi KNB</span>
            </div>
            <span class="eyebrow">TRUNG TÂM GIAO DỊCH</span>
            <h1>Đổi KPoint sang KNB</h1>
            <p>Tỉ giá: 10 KPoint = 1 KNB</p>
        </div>
    </section>

    <section class="payment-section container">
        <div class="nap-the-box knb-panel">
            <div class="knb-row">Tài khoản game: <strong>{{ $user->username }}</strong></div>
            <div class="knb-row">Số dư hiện tại: <strong id="knb-balance">{{ number_format($user->xu_balance) }}</strong> KPoint</div>
            <div class="knb-row"><a href="{{ route('account.knb.history') }}" style="color:#703D00; text-decoration:underline;">Xem lịch sử đổi KPoint</a></div>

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

            {{-- Ô nhập số KPoint tuỳ chỉnh --}}
            <div class="knb-custom-box">
                <div class="knb-custom-title">
                    Hoặc tự nhập số KPoint muốn đổi: <span style="font-weight:normal; font-size:.9em; color:#703D00;">(Bội số của 10, tối thiểu 10)</span>
                </div>
                <div class="knb-custom-input-wrap">
                    <input type="number" id="knb-custom-point" class="knb-custom-input"
                           min="10" step="10"
                           placeholder="Nhập số KPoint (VD: 50, 100, 2500, 500000...)">
                    <button type="button" id="knb-btn-all" class="knb-max-btn" title="Đổi toàn bộ số dư KPoint">
                        Đổi tối đa
                    </button>
                </div>
                <div class="knb-custom-calc">
                    <span>Quy đổi nhận được:</span>
                    <strong id="custom-knb-value" style="color: #c0392b; font-size: 1.25em;">0</strong>
                    <span style="font-weight: 700; color: #4a1e00;">KNB</span>
                    <span style="color: #888; font-size: .85em;">(10 KPoint = 1 KNB)</span>
                </div>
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
    </section>
@endsection

@push('scripts')
<script src="{{ asset_v('frontend/assets/js/jquery.min.js') }}"></script>
<script>
(function ($) {
    var userBalance = {{ (int) $user->xu_balance }};
    var selectedPoint = null;

    function errorMessage(xhr, fallback) {
        var json = xhr && xhr.responseJSON;
        if (json && json.errors) {
            var first = Object.keys(json.errors)[0];
            if (first && json.errors[first][0]) return json.errors[first][0];
        }
        return (json && json.message) || fallback;
    }

    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function updateSubmitState() {
        var $msg = $('#knb-exchange-message');
        $msg.text('').css('color', '');

        if (!selectedPoint || selectedPoint < 10) {
            $('#knb-submit-btn').prop('disabled', true);
            $('#custom-knb-value').text('0');
            return;
        }

        if (selectedPoint % 10 !== 0) {
            $msg.css('color', '#c00').text('Số KPoint đổi phải là bội số của 10 (10 KPoint = 1 KNB).');
            $('#knb-submit-btn').prop('disabled', true);
            $('#custom-knb-value').text('0');
            return;
        }

        var knb = Math.floor(selectedPoint / 10);
        $('#custom-knb-value').text(formatNumber(knb));

        if (selectedPoint > userBalance) {
            $msg.css('color', '#c00').text('Số dư không đủ! Bạn hiện có ' + formatNumber(userBalance) + ' KPoint.');
            $('#knb-submit-btn').prop('disabled', true);
            return;
        }

        $('#knb-submit-btn').prop('disabled', false);
    }

    // Khi bấm vào một trong các gói có sẵn
    $(document).on('click', '.knb-tier-btn', function () {
        $('.knb-tier-btn').removeClass('selected');
        $(this).addClass('selected');
        selectedPoint = parseInt($(this).data('point'), 10);
        $('#knb-custom-point').val(selectedPoint);
        updateSubmitState();
    });

    // Khi gõ vào ô nhập tuỳ chỉnh
    $('#knb-custom-point').on('input change', function () {
        var rawVal = $(this).val();
        var val = parseInt(rawVal, 10);
        $('.knb-tier-btn').removeClass('selected');

        if (!isNaN(val)) {
            $('.knb-tier-btn').each(function () {
                if (parseInt($(this).data('point'), 10) === val) {
                    $(this).addClass('selected');
                }
            });
            selectedPoint = val;
        } else {
            selectedPoint = null;
        }

        updateSubmitState();
    });

    // Bấm nút "Đổi tối đa"
    $('#knb-btn-all').on('click', function () {
        var maxPoint = Math.floor(userBalance / 10) * 10;
        if (maxPoint < 10) {
            $('#knb-exchange-message').css('color', '#c00').text('Số dư của bạn không đủ tối thiểu 10 KPoint.');
            return;
        }
        $('#knb-custom-point').val(maxPoint).trigger('input');
    });

    // Namespace ".knb" + off() trước: dù script bị nạp 2 lần cũng chỉ còn 1 handler.
    // Cờ window.__knbSubmitting chặn gửi request thứ 2 khi request đầu chưa xong.
    $(document).off('click.knb', '#knb-submit-btn').on('click.knb', '#knb-submit-btn', function (e) {
        e.stopImmediatePropagation();
        if (!selectedPoint || selectedPoint < 10 || selectedPoint % 10 !== 0 || window.__knbSubmitting) return;

        if (selectedPoint > userBalance) {
            $('#knb-exchange-message').css('color', '#c00').text('Số dư KPoint không đủ.');
            return;
        }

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
