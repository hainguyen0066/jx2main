@extends('layouts.jx2', ['jx2Page' => 'legal'])
@section('title', 'Chính Sách Quyền Riêng Tư — ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện'))
@section('meta_description', 'Chính Sách Quyền Riêng Tư của game ' . \App\Models\Setting::get('site_name', 'Tống Liêu Kỳ Truyện') . ' (Võ Lâm Truyền Kỳ 2).')

@section('content')
    <section class="page-masthead">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span data-icon="chevron"></span>
                <span>Chính Sách Quyền Riêng Tư</span>
            </div>
            <span class="eyebrow">PHÁP LÝ & BẢO MẬT</span>
            <h1>Chính Sách Quyền Riêng Tư</h1>
        </div>
    </section>

    <div class="article-shell">
        <div class="container">
            <article class="article-body" style="max-width:900px;margin:0 auto;">
                <section class="section">
                    <p><em>Ngày hiệu lực: 01/08/2026 &nbsp;|&nbsp; Cập nhật lần cuối: 17/08/2026</em></p>

                    <p>LOHIGAME CO., LTD ("chúng tôi", "công ty") trân trọng quyền riêng tư của bạn. Chính sách này mô tả cách chúng tôi thu thập, sử dụng, lưu trữ và bảo vệ thông tin cá nhân của bạn khi bạn sử dụng game <strong>Tống Liêu Kỳ Truyện</strong> (bao gồm ứng dụng di động, website <strong>{{ request()->getHost() }}</strong> và các dịch vụ liên quan, gọi chung là "Dịch vụ").</p>

                    <p>Bằng việc đăng ký tài khoản hoặc sử dụng Dịch vụ, bạn đồng ý với các điều khoản trong Chính sách này. Nếu bạn không đồng ý, vui lòng ngừng sử dụng Dịch vụ.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>1. THÔNG TIN CHÚNG TÔI THU THẬP</h2>

                    <h3>1.1 Thông tin bạn cung cấp trực tiếp</h3>
                    <ul>
                        <li><strong>Thông tin tài khoản:</strong> tên đăng nhập (username), địa chỉ email, số điện thoại, mật khẩu (được mã hóa).</li>
                        <li><strong>Thông tin hồ sơ:</strong> họ và tên, ngày sinh, giới tính, địa chỉ.</li>
                        <li><strong>Thông tin giao dịch:</strong> lịch sử nạp tiền và mua vật phẩm trong game. Chúng tôi <strong>không lưu trữ</strong> số thẻ ngân hàng hoặc thông tin thẻ tín dụng — các giao dịch được xử lý bởi cổng thanh toán bên thứ ba (VNPay, VNPT Pay).</li>
                        <li><strong>Thông tin liên lạc:</strong> nội dung bạn gửi cho bộ phận hỗ trợ khách hàng.</li>
                    </ul>

                    <h3>1.2 Thông tin thu thập tự động</h3>
                    <ul>
                        <li><strong>Dữ liệu thiết bị:</strong> loại thiết bị, hệ điều hành (iOS/Android/PC), phiên bản ứng dụng, định danh thiết bị (Device ID), địa chỉ IP.</li>
                        <li><strong>Dữ liệu sử dụng:</strong> hoạt động trong game (cấp độ nhân vật, quá trình chơi, thời gian trực tuyến), tính năng được sử dụng, thống kê phiên đăng nhập.</li>
                        <li><strong>Dữ liệu nhật ký (Log):</strong> thời gian truy cập, trang xem, lỗi ứng dụng, địa chỉ IP.</li>
                        <li><strong>Cookie và công nghệ theo dõi tương tự:</strong> dùng để duy trì phiên đăng nhập và phân tích hành vi người dùng.</li>
                    </ul>

                    <h3>1.3 Thông tin từ bên thứ ba</h3>
                    <ul>
                        <li>Thông tin xác thực số điện thoại qua <strong>Zalo OA</strong> (khi bạn xác minh số điện thoại để đăng ký).</li>
                        <li>Thông tin thanh toán từ <strong>VNPay</strong> và <strong>VNPT Pay</strong> (chỉ bao gồm trạng thái giao dịch, không bao gồm thông tin thẻ).</li>
                    </ul>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>2. MỤC ĐÍCH SỬ DỤNG THÔNG TIN</h2>
                    <p>Chúng tôi sử dụng thông tin thu thập được để:</p>
                    <ul>
                        <li><strong>Cung cấp và duy trì Dịch vụ:</strong> tạo và quản lý tài khoản, xử lý giao dịch nạp tiền, cung cấp hỗ trợ kỹ thuật.</li>
                        <li><strong>Xác thực và bảo mật:</strong> xác minh danh tính, phát hiện và ngăn chặn gian lận, hack, vi phạm điều khoản dịch vụ.</li>
                        <li><strong>Cải thiện Dịch vụ:</strong> phân tích hành vi người dùng để tối ưu trải nghiệm game, sửa lỗi, phát triển tính năng mới.</li>
                        <li><strong>Liên lạc:</strong> gửi thông báo hệ thống, cập nhật game, thông tin khuyến mãi và sự kiện (bạn có thể hủy đăng ký bất kỳ lúc nào).</li>
                        <li><strong>Tuân thủ pháp luật:</strong> đáp ứng yêu cầu của cơ quan nhà nước có thẩm quyền theo quy định của pháp luật Việt Nam.</li>
                        <li><strong>Xử lý khiếu nại:</strong> giải quyết tranh chấp, xử lý phản ánh của người dùng.</li>
                    </ul>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>3. CHIA SẺ THÔNG TIN VỚI BÊN THỨ BA</h2>
                    <p>Chúng tôi <strong>không bán</strong> thông tin cá nhân của bạn. Thông tin chỉ được chia sẻ trong các trường hợp sau:</p>
                    <ul>
                        <li><strong>Đối tác thanh toán:</strong> VNPay, VNPT Pay — để xử lý giao dịch nạp tiền theo yêu cầu của bạn.</li>
                        <li><strong>Dịch vụ xác thực:</strong> Zalo OA — để gửi mã OTP xác minh số điện thoại.</li>
                        <li><strong>Dịch vụ phân tích (Analytics):</strong> công cụ thống kê ẩn danh để cải thiện hiệu năng ứng dụng.</li>
                        <li><strong>Cơ quan nhà nước:</strong> khi có yêu cầu hợp pháp từ cơ quan có thẩm quyền theo quy định pháp luật.</li>
                        <li><strong>Chuyển nhượng kinh doanh:</strong> trong trường hợp sáp nhập, mua lại hoặc bán tài sản công ty — thông tin người dùng sẽ được chuyển giao theo điều kiện bảo mật tương đương.</li>
                    </ul>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>4. LƯU TRỮ DỮ LIỆU</h2>
                    <ul>
                        <li><strong>Thông tin tài khoản</strong> được lưu trữ trong suốt thời gian tài khoản còn hoạt động.</li>
                        <li>Sau khi tài khoản bị xóa, dữ liệu cá nhân sẽ được xóa hoặc ẩn danh hóa trong vòng <strong>30 ngày</strong>.</li>
                        <li><strong>Dữ liệu giao dịch</strong> được lưu trữ tối thiểu <strong>5 năm</strong> để tuân thủ quy định kế toán và tài chính của Việt Nam.</li>
                        <li><strong>Nhật ký hệ thống</strong> được lưu trữ tối đa <strong>12 tháng</strong>.</li>
                    </ul>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>5. BẢO MẬT THÔNG TIN</h2>
                    <p>Chúng tôi áp dụng các biện pháp kỹ thuật và tổ chức phù hợp để bảo vệ thông tin của bạn:</p>
                    <ul>
                        <li>Truyền dữ liệu được mã hóa bằng <strong>HTTPS/TLS</strong>.</li>
                        <li>Mật khẩu được mã hóa bằng thuật toán <strong>bcrypt</strong> — không ai trong công ty có thể đọc mật khẩu thật của bạn.</li>
                        <li>Quyền truy cập dữ liệu nội bộ được giới hạn theo nguyên tắc <em>tối thiểu quyền hạn</em> (least privilege).</li>
                        <li>Hệ thống được kiểm tra bảo mật định kỳ.</li>
                    </ul>
                    <p>Tuy nhiên, không có hệ thống nào đảm bảo bảo mật tuyệt đối 100%. Nếu bạn nghi ngờ tài khoản bị xâm phạm, hãy đổi mật khẩu ngay và liên hệ chúng tôi.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>6. QUYỀN CỦA NGƯỜI DÙNG</h2>
                    <p>Tùy thuộc vào pháp luật áp dụng, bạn có quyền:</p>
                    <ul>
                        <li><strong>Quyền truy cập:</strong> yêu cầu bản sao dữ liệu cá nhân chúng tôi lưu trữ về bạn.</li>
                        <li><strong>Quyền chỉnh sửa:</strong> cập nhật thông tin không chính xác hoặc không đầy đủ trong phần cài đặt tài khoản.</li>
                        <li><strong>Quyền xóa:</strong> yêu cầu xóa tài khoản và dữ liệu liên quan (một số dữ liệu giao dịch có thể được giữ lại theo quy định pháp luật).</li>
                        <li><strong>Quyền từ chối:</strong> hủy đăng ký nhận email/thông báo marketing bất kỳ lúc nào.</li>
                        <li><strong>Quyền di chuyển dữ liệu:</strong> nhận dữ liệu của bạn dưới định dạng có thể đọc được.</li>
                    </ul>
                    <p>Để thực hiện các quyền trên, vui lòng liên hệ qua email: <strong>{{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</strong> hoặc xem trang <a href="{{ url('/user-privacy-choices') }}" style="color:inherit;text-decoration:underline;">Lựa Chọn Quyền Riêng Tư</a>.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>7. NGƯỜI DÙNG DƯỚI 18 TUỔI</h2>
                    <p>Dịch vụ của chúng tôi <strong>không dành cho trẻ em dưới 13 tuổi</strong>. Chúng tôi không cố ý thu thập thông tin cá nhân của trẻ em dưới 13 tuổi. Nếu bạn là phụ huynh và phát hiện con bạn dưới 13 tuổi đã cung cấp thông tin cho chúng tôi, vui lòng liên hệ ngay để chúng tôi xóa thông tin đó.</p>
                    <p>Người dùng từ 13–18 tuổi cần có sự đồng ý của cha/mẹ hoặc người giám hộ hợp pháp khi đăng ký và sử dụng Dịch vụ.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>8. COOKIE VÀ CÔNG NGHỆ THEO DÕI</h2>
                    <p>Chúng tôi sử dụng cookie và các công nghệ tương tự để:</p>
                    <ul>
                        <li>Duy trì phiên đăng nhập của bạn.</li>
                        <li>Ghi nhớ tùy chọn của bạn.</li>
                        <li>Phân tích lưu lượng truy cập website.</li>
                    </ul>
                    <p>Bạn có thể tắt cookie trong cài đặt trình duyệt, tuy nhiên một số tính năng có thể không hoạt động bình thường.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>9. LIÊN KẾT BÊN THỨ BA</h2>
                    <p>Dịch vụ có thể chứa liên kết đến các website hoặc ứng dụng bên thứ ba. Chính sách này không áp dụng cho các dịch vụ đó. Chúng tôi khuyến khích bạn đọc chính sách quyền riêng tư của từng bên thứ ba.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>10. THAY ĐỔI CHÍNH SÁCH</h2>
                    <p>Chúng tôi có thể cập nhật Chính sách này theo thời gian. Khi có thay đổi quan trọng, chúng tôi sẽ thông báo qua email đăng ký hoặc thông báo nổi bật trong ứng dụng. Tiếp tục sử dụng Dịch vụ sau ngày thay đổi có hiệu lực đồng nghĩa với việc bạn chấp nhận Chính sách mới.</p>

                    <hr style="margin:1.5em 0; opacity:.3;">

                    <h2>11. LIÊN HỆ</h2>
                    <p>Mọi thắc mắc về Chính sách Quyền Riêng Tư, vui lòng liên hệ:</p>
                    <ul>
                        <li><strong>Công ty:</strong> LOHIGAME CO., LTD</li>
                        <li><strong>Địa chỉ:</strong> 139/9 Năm Châu, Phường Bảy Hiền, TP. Hồ Chí Minh, Việt Nam</li>
                        <li><strong>Email:</strong> {{ \App\Models\Setting::get('contact_email') ?: ('support@' . request()->getHost()) }}</li>
                        <li><strong>Website:</strong> <a href="{{ url("/") }}" style="color:inherit;text-decoration:underline;">{{ request()->getHost() }}</a></li>
                    </ul>

                    <p style="margin-top:2em; opacity:.6; font-size:13px;">© 2026 LOHIGAME CO., LTD. Bảo lưu mọi quyền.</p>
                </section>
            </article>
        </div>
    </div>
@endsection
