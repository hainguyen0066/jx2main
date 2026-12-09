@extends('layouts.jx2', ['jx2Page' => 'legal'])
@section('title', 'Lựa Chọn Quyền Riêng Tư — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))
@section('meta_description', 'Lựa Chọn Quyền Riêng Tư của game ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') . ' (Võ Lâm Truyền Kỳ 2).')

@section('content')
    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <span>Lựa Chọn Quyền Riêng Tư</span>
            </div>
            <span class="eyebrow">PHÁP LÝ & BẢO MẬT</span>
            <h1>Lựa Chọn Quyền Riêng Tư Của Bạn</h1>
        </div>
    </section>

    <div class="article-shell">
        <div class="container">
            <article class="article-body" style="max-width:900px;margin:0 auto;">
                <section class="section">
                    <p><em>Ngày hiệu lực: 01/08/2026 &nbsp;|&nbsp; Cập nhật lần cuối: 17/08/2026</em></p>

                    <p>Trang này giải thích các quyền riêng tư bạn có và cách thực hiện chúng khi sử dụng game <strong>Tống Liêu Kỳ Truyện</strong> do <strong>LOHIGAME CO., LTD</strong> vận hành. Xem thêm <a href="{{ url('/privacy-policy') }}" style="color:inherit;text-decoration:underline;">Chính Sách Quyền Riêng Tư</a> để biết thông tin đầy đủ về cách chúng tôi xử lý dữ liệu của bạn.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>1. TRUY CẬP DỮ LIỆU CÁ NHÂN CỦA BẠN</h2>
                    <p>Bạn có quyền biết chúng tôi đang lưu trữ thông tin gì về bạn.</p>
                    <p><strong>Thông tin có thể xem trực tiếp trong ứng dụng:</strong></p>
                    <ul>
                        <li>Tên đăng nhập, số điện thoại, email — trong phần <em>Quản lý tài khoản</em>.</li>
                        <li>Lịch sử giao dịch nạp tiền — trong phần <em>Lịch sử nạp thẻ</em>.</li>
                    </ul>
                    <p><strong>Để yêu cầu bản sao toàn bộ dữ liệu:</strong> gửi email đến <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong> với tiêu đề <em>"Yêu cầu truy cập dữ liệu cá nhân"</em>. Chúng tôi sẽ phản hồi trong vòng <strong>30 ngày làm việc</strong>.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>2. CHỈNH SỬA THÔNG TIN CÁ NHÂN</h2>
                    <p>Bạn có thể cập nhật thông tin tài khoản bất kỳ lúc nào:</p>
                    <ul>
                        <li>Đăng nhập vào tài khoản → chọn <em>Thông tin tài khoản</em>.</li>
                        <li>Chỉnh sửa họ tên, email, mật khẩu, thông tin cá nhân.</li>
                        <li>Lưu thay đổi.</li>
                    </ul>
                    <p>Nếu bạn không thể tự chỉnh sửa hoặc cần hỗ trợ, liên hệ: <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong>.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>3. XÓA TÀI KHOẢN VÀ DỮ LIỆU CÁ NHÂN</h2>
                    <p>Bạn có quyền yêu cầu xóa tài khoản và dữ liệu liên quan. Lưu ý:</p>
                    <ul>
                        <li>Xóa tài khoản là <strong>không thể hoàn tác</strong> — nhân vật, vật phẩm, số dư trong game sẽ mất vĩnh viễn.</li>
                        <li>Dữ liệu giao dịch tài chính có thể được giữ lại tối đa <strong>5 năm</strong> theo quy định pháp luật Việt Nam về kế toán.</li>
                        <li>Sau khi xóa, thông tin cá nhân nhận dạng được sẽ bị xóa hoặc ẩn danh hóa trong vòng <strong>30 ngày</strong>.</li>
                    </ul>
                    <p><strong>Để xóa tài khoản:</strong></p>
                    <ol>
                        <li>Đăng nhập vào tài khoản.</li>
                        <li>Vào <em>Quản lý tài khoản → Xóa tài khoản</em> (nếu có).</li>
                        <li>Hoặc gửi email đến <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong> với tiêu đề <em>"Yêu cầu xóa tài khoản"</em>, kèm theo username và số điện thoại đã đăng ký để xác minh danh tính.</li>
                    </ol>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>4. HỦY ĐĂNG KÝ THÔNG BÁO MARKETING</h2>
                    <p>Bạn có thể từ chối nhận thông tin quảng cáo, khuyến mãi và thông báo sự kiện:</p>
                    <ul>
                        <li><strong>Thông báo đẩy (Push Notification):</strong> vào <em>Cài đặt điện thoại → Ứng dụng → Tống Liêu Kỳ Truyện → Thông báo</em> → tắt thông báo.</li>
                        <li><strong>Email marketing:</strong> nhấn liên kết <em>"Hủy đăng ký"</em> ở cuối mỗi email, hoặc gửi yêu cầu đến <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong>.</li>
                        <li><strong>Tin nhắn Zalo:</strong> chặn hoặc hủy theo dõi trang Zalo OA của Tống Liêu Kỳ Truyện.</li>
                    </ul>
                    <p>Lưu ý: Hủy đăng ký marketing <strong>không ảnh hưởng</strong> đến thông báo hệ thống quan trọng (bảo trì server, thay đổi tài khoản, xác minh giao dịch).</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>5. TỪ CHỐI PHÂN TÍCH DỮ LIỆU (ANALYTICS OPT-OUT)</h2>
                    <p>Chúng tôi sử dụng dữ liệu sử dụng ẩn danh để cải thiện trải nghiệm game. Nếu bạn không muốn tham gia:</p>
                    <ul>
                        <li>Gửi email đến <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong> với tiêu đề <em>"Từ chối phân tích dữ liệu"</em>.</li>
                        <li>Bao gồm username và lý do để chúng tôi xử lý chính xác.</li>
                    </ul>
                    <p>Chúng tôi sẽ đánh dấu tài khoản của bạn để loại trừ khỏi các báo cáo phân tích trong vòng <strong>15 ngày làm việc</strong>.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>6. QUYỀN DI CHUYỂN DỮ LIỆU (DATA PORTABILITY)</h2>
                    <p>Bạn có thể yêu cầu nhận bản sao dữ liệu của mình dưới định dạng có thể đọc được (JSON/CSV) bao gồm:</p>
                    <ul>
                        <li>Thông tin tài khoản cơ bản.</li>
                        <li>Lịch sử giao dịch.</li>
                        <li>Dữ liệu nhân vật trong game (nếu có thể xuất).</li>
                    </ul>
                    <p>Gửi yêu cầu đến <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong> với tiêu đề <em>"Yêu cầu xuất dữ liệu"</em>. Thời gian xử lý: tối đa <strong>30 ngày làm việc</strong>.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>7. QUYỀN KHIẾU NẠI</h2>
                    <p>Nếu bạn cho rằng chúng tôi đã xử lý dữ liệu của bạn không đúng cách, bạn có quyền:</p>
                    <ul>
                        <li>Liên hệ trực tiếp với chúng tôi để giải quyết khiếu nại.</li>
                        <li>Gửi khiếu nại đến <strong>Cục An toàn thông tin</strong> hoặc cơ quan bảo vệ dữ liệu có thẩm quyền tại Việt Nam.</li>
                    </ul>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>8. THỜI GIAN XỬ LÝ YÊU CẦU</h2>
                    <table style="width:100%; border-collapse:collapse; font-size:14px; margin:1em 0;">
                        <thead>
                            <tr style="border-bottom:2px solid rgba(255,255,255,.2);">
                                <th style="text-align:left; padding:8px 12px;">Loại yêu cầu</th>
                                <th style="text-align:left; padding:8px 12px;">Thời gian xử lý</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom:1px solid rgba(255,255,255,.1);">
                                <td style="padding:8px 12px;">Truy cập / xuất dữ liệu</td>
                                <td style="padding:8px 12px;">Tối đa 30 ngày làm việc</td>
                            </tr>
                            <tr style="border-bottom:1px solid rgba(255,255,255,.1);">
                                <td style="padding:8px 12px;">Xóa tài khoản</td>
                                <td style="padding:8px 12px;">1–3 ngày làm việc (xóa tài khoản) + 30 ngày (xóa dữ liệu)</td>
                            </tr>
                            <tr style="border-bottom:1px solid rgba(255,255,255,.1);">
                                <td style="padding:8px 12px;">Chỉnh sửa thông tin</td>
                                <td style="padding:8px 12px;">Ngay lập tức (tự chỉnh sửa) hoặc 3–5 ngày làm việc (qua hỗ trợ)</td>
                            </tr>
                            <tr style="border-bottom:1px solid rgba(255,255,255,.1);">
                                <td style="padding:8px 12px;">Hủy đăng ký marketing</td>
                                <td style="padding:8px 12px;">Tối đa 10 ngày làm việc</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 12px;">Từ chối phân tích dữ liệu</td>
                                <td style="padding:8px 12px;">Tối đa 15 ngày làm việc</td>
                            </tr>
                        </tbody>
                    </table>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>9. LIÊN HỆ HỖ TRỢ QUYỀN RIÊNG TƯ</h2>
                    <p>Mọi yêu cầu liên quan đến quyền riêng tư, vui lòng liên hệ:</p>
                    <ul>
                        <li><strong>Email:</strong> {{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</li>
                        <li><strong>Tiêu đề email:</strong> Ghi rõ loại yêu cầu (ví dụ: "Yêu cầu xóa tài khoản" / "Yêu cầu truy cập dữ liệu")</li>
                        <li><strong>Thông tin cần cung cấp:</strong> Username trong game, số điện thoại đã đăng ký (để xác minh danh tính)</li>
                        <li><strong>Địa chỉ công ty:</strong> LOHIGAME CO., LTD — 139/9 Năm Châu, Phường Bảy Hiền, TP. Hồ Chí Minh, Việt Nam</li>
                    </ul>
                    <p>Chúng tôi cam kết xử lý mọi yêu cầu một cách nghiêm túc và trong thời gian quy định.</p>

                    <p style="margin-top:2em; opacity:.6; font-size:13px;">© 2026 LOHIGAME CO., LTD. Bảo lưu mọi quyền. &nbsp;|&nbsp; Xem thêm: <a href="{{ url('/privacy-policy') }}" style="color:inherit;text-decoration:underline;">Chính Sách Quyền Riêng Tư</a></p>
                </section>
            </article>
        </div>
    </div>
@endsection
