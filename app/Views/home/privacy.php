<?php /* Trang chính sách bảo mật (cần cho màn hình đồng ý đăng nhập Google) */ ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="mb-2">Chính sách bảo mật</h1>
            <p class="text-muted mb-4">Cập nhật ngày 02/12/2026. Lumi là đồ án học phần Lập trình website của Nhóm 04, Trường Đại học Giao thông vận tải TP.HCM.</p>

            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5">1. Thông tin chúng tôi thu thập</h2>
                    <ul>
                        <li>Họ tên, email và mật khẩu (mật khẩu được mã hóa bằng bcrypt, không ai đọc được) khi bạn đăng ký.</li>
                        <li>Khi đăng nhập bằng Google: tên, email và mã định danh tài khoản Google. Lumi không đọc Gmail, Drive hay bất kỳ dữ liệu nào khác.</li>
                        <li>Dữ liệu bạn tự nhập: ví, giao dịch, danh mục, ngân sách, chuyến đi, tin nhắn và góp ý.</li>
                    </ul>

                    <h2 class="h5">2. Mục đích sử dụng</h2>
                    <p>Dữ liệu chỉ dùng để đăng nhập và hiển thị các chức năng quản lý chi tiêu cho chính bạn và những người bạn cùng tham gia chuyến đi. Lumi không bán, không chia sẻ dữ liệu cho bên thứ ba và không dùng cho quảng cáo.</p>

                    <h2 class="h5">3. Cookie</h2>
                    <p>Lumi chỉ dùng cookie phiên đăng nhập (session) và mã chống giả mạo biểu mẫu (CSRF). Không dùng cookie theo dõi hay quảng cáo.</p>

                    <h2 class="h5">4. Lưu trữ và bảo vệ</h2>
                    <p>Dữ liệu lưu trong cơ sở dữ liệu MySQL trên máy chủ hosting, truyền qua HTTPS. Truy vấn dùng câu lệnh chuẩn bị sẵn (prepared statement) để chống SQL injection; đăng nhập sai nhiều lần sẽ bị khóa tạm thời.</p>

                    <h2 class="h5">5. Quyền của bạn</h2>
                    <p>Bạn có thể xem, sửa thông tin cá nhân trong trang Tài khoản. Để xóa tài khoản và toàn bộ dữ liệu, hãy gửi yêu cầu qua trang <a href="<?= url('lien-he') ?>">Liên hệ, góp ý</a>.</p>

                    <h2 class="h5">6. Liên hệ</h2>
                    <p class="mb-0">Mọi thắc mắc về quyền riêng tư, vui lòng gửi qua trang <a href="<?= url('lien-he') ?>">Liên hệ, góp ý</a>.</p>
                </div>
            </div>
        </div>
    </div>
</div>
