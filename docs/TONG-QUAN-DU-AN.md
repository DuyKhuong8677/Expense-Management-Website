# Tổng quan dự án Lumi

## 1. Giới thiệu

Lumi là website quản lý thu chi cá nhân, được xây dựng cho đồ án môn Lập trình website tại Đại học Giao thông vận tải TP.HCM. Ứng dụng giúp người dùng ghi nhận thu nhập và chi tiêu, quản lý nhiều ví, lập ngân sách theo tháng và theo dõi tình hình tài chính qua dashboard và biểu đồ.

Ngoài phần tài chính cá nhân, dự án còn có tài khoản quản trị, kết bạn, thông báo, chuyến đi nhóm, trò chuyện và đăng nhập bằng Google/Facebook.

## 2. Công nghệ

| Thành phần | Công nghệ |
| --- | --- |
| Máy chủ | PHP 8.2+, PHP thuần, tổ chức theo MVC |
| Cơ sở dữ liệu | MySQL 8 hoặc MariaDB 10.4+, truy cập qua PDO |
| Giao diện | HTML, Bootstrap 5.3, CSS và JavaScript thuần |
| Biểu đồ | Chart.js |
| Font và biểu tượng | Be Vietnam Pro trong CSS, Phosphor Icons |
| Máy chủ web | Apache với `.htaccess`; có thể chạy thử bằng PHP built-in server |

## 3. Cấu trúc và luồng xử lý

Request đi qua `public/index.php`, nạp `app/bootstrap.php`, đăng ký route từ `app/routes.php`, rồi được `App\Core\Router` chuyển đến controller. Controller kiểm tra đăng nhập/quyền, gọi model để đọc hoặc cập nhật dữ liệu, sau đó render view trong layout hoặc trả JSON cho JavaScript.

| Thư mục/tệp | Vai trò |
| --- | --- |
| `app/Core/` | Router, kết nối PDO, xác thực, CSRF, OAuth và kiểm tra dữ liệu |
| `app/Controllers/` | Điều phối request theo từng tính năng |
| `app/Models/` | Truy vấn và quy tắc dữ liệu cho từng nhóm bảng |
| `app/Views/` | Trang HTML, layout và thành phần giao diện dùng chung |
| `app/routes.php` | Khai báo URL và controller/action |
| `app/helpers.php` | Hàm dùng chung như escape HTML, URL, tiền, ngày và flash message |
| `config/` | Cấu hình ứng dụng, MySQL và thông tin OAuth; file cấu hình thật không được commit |
| `database/migrations/` | 11 migration SQL được chạy theo thứ tự |
| `database/migrate.php` | Tạo CSDL, chạy migration, xem trạng thái hoặc tạo lại CSDL |
| `database/demo_seed.php` | Tạo dữ liệu mẫu để chạy thử |
| `public/assets/` | CSS, JavaScript và hình ảnh tĩnh |
| `docs/` | Hướng dẫn cài đặt, sơ đồ CSDL và ảnh chụp giao diện |
| `storage/logs/` | Log lỗi PHP |

## 4. Tính năng chính

### Tài chính cá nhân

- Đăng ký, đăng nhập, đăng xuất; giới hạn thử mật khẩu sai và tạm khóa sau nhiều lần sai.
- Hồ sơ cá nhân, ảnh đại diện, đổi mật khẩu và liên kết tài khoản Google/Facebook.
- Ghi, sửa, xóa, lọc và sắp xếp giao dịch thu/chi; danh sách có phân trang.
- Quản lý nhiều ví, số dư ban đầu, ẩn/hiện ví và chuyển tiền giữa các ví.
- Danh mục thu/chi mặc định và danh mục riêng; danh mục đã được sử dụng được giữ lại bằng cách ẩn thay vì xóa.
- Ngân sách theo danh mục/tháng, sao chép ngân sách từ tháng trước và cảnh báo khi mức chi đạt ngưỡng.

### Tổng quan và báo cáo

- **Tổng quan:** số dư các ví, tổng thu/chi tháng hiện tại, chênh lệch, giao dịch gần đây, chi theo danh mục và tiến độ ngân sách.
- **Báo cáo:** tổng thu/chi theo 12 tháng trong một năm, biểu đồ chi theo danh mục cho năm hoặc tháng chọn, bảng số liệu theo tháng.
- **CSV giao dịch:** xuất danh sách giao dịch theo các bộ lọc của trang giao dịch.

### Cộng tác và quản trị

- Gửi/chấp nhận lời mời kết bạn và xem thông báo liên quan.
- Tạo chuyến đi nhóm, thêm thành viên, ghi góp quỹ/khoản chi, phân bổ phần chi và chốt chuyến để ghi nhận phần chi cá nhân.
- Chat đôi với bạn bè và chat nhóm; tải tin nhắn mới theo cơ chế polling.
- Admin quản lý người dùng, trạng thái khóa, danh mục mặc định và góp ý; trang thống kê không hiển thị giao dịch chi tiết của người dùng.
- Trang công khai gồm trang chủ, hướng dẫn và liên hệ/góp ý.

## 5. Mô hình dữ liệu

Các migration tạo nhóm bảng sau:

| Nhóm | Bảng |
| --- | --- |
| Tài khoản và tài chính | `users`, `wallets`, `categories`, `transactions`, `transfers`, `budgets` |
| Góp ý | `feedbacks` |
| Bạn bè và chuyến đi | `friendships`, `trips`, `trip_members`, `trip_contributions`, `trip_expenses`, `trip_expense_shares` |
| Nhắn tin | `conversations`, `conversation_members`, `messages` |
| Đăng nhập xã hội | `social_accounts` |

Số dư ví được tính từ số dư ban đầu, giao dịch và chuyển tiền, không lưu thành một số dư tổng độc lập. Tiền lưu bằng số nguyên VNĐ; ngày giao dịch là căn cứ thống kê. Các khóa ngoại, chỉ mục và ràng buộc được định nghĩa trong migration.

## 6. Nguyên tắc bảo vệ dữ liệu

- Các model giao dịch/ví/ngân sách truy vấn theo `user_id` để phân tách dữ liệu người dùng.
- SQL sử dụng prepared statements qua PDO.
- Router kiểm tra CSRF trên mọi request POST; API JavaScript gửi token qua header.
- Dữ liệu đưa ra HTML được escape bằng helper `e()`.
- Session dùng cookie `HttpOnly`, `SameSite=Lax`, tái tạo session ID khi đăng nhập và có thời hạn không hoạt động.
- Mật khẩu lưu bằng `password_hash`; OAuth dùng `state` ngẫu nhiên có thời hạn.
- Ảnh đại diện giới hạn kích thước, kiểm tra MIME thực và chỉ chấp nhận JPEG/PNG/WebP.

## 7. Chạy dự án

1. Cài PHP và MySQL/MariaDB, tạo `config/config.php` từ `config/config.example.php`.
2. Chạy `php database/migrate.php` để tạo CSDL và chạy migration.
3. Có thể chạy `php database/demo_seed.php` để nạp tài khoản và dữ liệu thử.
4. Chạy qua Apache/XAMPP hoặc `php -S localhost:8000 -t public public/index.php`.

Hướng dẫn Windows, XAMPP, thông tin đăng nhập demo và cấu hình OAuth nằm trong [HUONG-DAN-CHAY.md](./HUONG-DAN-CHAY.md).

