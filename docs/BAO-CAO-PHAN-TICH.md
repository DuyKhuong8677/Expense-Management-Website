# Báo cáo phân tích mã nguồn Lumi

## 1. Kết luận chung

Mã nguồn hiện thực một ứng dụng quản lý chi tiêu tương đối đầy đủ, không chỉ có các trang tài chính cơ bản mà còn gồm quản trị, bạn bè, chuyến đi nhóm, chat và OAuth. Cấu trúc MVC thuần PHP dễ lần theo luồng xử lý; dữ liệu tài chính được chia theo người dùng; các chức năng chính có controller, model, view và migration tương ứng.

Các điểm cần ưu tiên là sự không nhất quán của nút CSV trên trang báo cáo, giới hạn xuất giao dịch không được thông báo khi dữ liệu vượt giới hạn, và thiếu kiểm thử tự động. Các nhận xét dưới đây là phân tích mã nguồn, không phải kết quả kiểm thử xâm nhập hay xác nhận triển khai production.

## 2. Phạm vi rà soát

Đã lập danh mục và rà soát mã PHP trong `app/`, entry point, route và helpers; các migration và script dữ liệu; JavaScript/CSS; cấu hình mẫu; README và hướng dẫn chạy. Cây dự án có 70 file PHP trong `app/`, 12 migration SQL, 11 file JavaScript, 5 stylesheet, các script CSDL, cấu hình và tài liệu. Các hình ảnh giao diện và PDF sơ đồ được ghi nhận theo danh mục, không đánh giá chất lượng từng pixel.

## 3. Kiến trúc và luồng dữ liệu

1. `public/index.php` làm front controller; `app/bootstrap.php` nạp cấu hình, autoload, session và helper.
2. `app/routes.php` khai báo route; `Router` phân phối theo HTTP method/path và gọi kiểm tra CSRF cho POST.
3. Controller yêu cầu đăng nhập hoặc quyền admin, kiểm tra input bằng `Validator`, rồi gọi model.
4. Model thực thi prepared SQL qua `Database`, trả dữ liệu cho view hoặc controller.
5. View được render trong layout; thao tác tương tác dùng `public/assets/js/` và API JSON.

Phân chia file theo nghiệp vụ khá nhất quán:

| Phần | Tệp tiêu biểu | Nhận xét |
| --- | --- | --- |
| Nền tảng | `app/Core/{Router,Controller,Database,Auth,Csrf,Validator,OAuth}.php` | Chứa định tuyến, session, quyền, PDO và validation |
| Giao dịch | `TransactionController.php`, `Transaction.php`, `transactions/index.php`, `transactions.js` | CRUD, lọc, phân trang, cảnh báo ngân sách và CSV giao dịch |
| Ví/danh mục/ngân sách | Các controller/model cùng tên và view tương ứng | Có kiểm tra chủ sở hữu; số dư ví được tính từ sổ giao dịch/chuyển tiền |
| Tổng quan/báo cáo | `DashboardController.php`, `ReportController.php`, hai view và `dashboard.js`/`reports.js` | Tổng quan theo tháng; báo cáo có xu hướng theo 12 tháng và danh mục |
| Tài khoản/admin | `AuthController.php`, `AccountController.php`, `AdminController.php`, model `User` | Đăng nhập, hồ sơ, khóa người dùng, quản lý danh mục mặc định và góp ý |
| Cộng tác | `FriendController.php`, `TripController.php`, `ChatController.php`, các model tương ứng | Bạn bè, lời mời, chuyến đi, chia chi phí và chat |
| Giao diện công khai | `HomeController.php`, view `home/`, layouts và partials | Trang chủ, hướng dẫn, liên hệ và thành phần dùng chung |

## 4. Đánh giá

### Điểm tốt

- **Phân tách dữ liệu:** model giao dịch, ví và ngân sách nhận ID người dùng và giới hạn truy vấn theo chủ sở hữu; chuyến đi/chat kiểm tra tư cách thành viên.
- **SQL có tham số:** `Database` dùng PDO prepared statements và bật exception khi truy vấn lỗi.
- **Validation phía máy chủ:** `Validator` được dùng cho tiền, ngày, email, loại giao dịch và độ dài trường; kiểm tra sở hữu ví/danh mục cũng được thực hiện ở controller.
- **Bảo vệ request:** POST được kiểm tra CSRF tập trung tại Router; session ID được tái tạo khi đăng nhập; lỗi chi tiết chỉ hiển thị theo cờ debug.
- **Ràng buộc dữ liệu:** migration thiết lập khóa ngoại, unique key, giới hạn tiền, tháng ngân sách và ngày chuyến đi.
- **Nghiệp vụ nhất quán:** số dư được tính thay vì duy trì bản sao; thao tác chốt chuyến chạy trong transaction/khóa trạng thái mở.
- **Trải nghiệm dùng:** giao diện có trạng thái rỗng, thông báo lỗi/flash, theme sáng/tối, chart và hỗ trợ màn hình nhỏ.

### Phát hiện và đề xuất

| Mức độ | Phát hiện | Tác động | Đề xuất |
| --- | --- | --- | --- |
| Trung bình | Nút CSV ở `app/Views/reports/index.php` gọi endpoint xuất giao dịch. Khi báo cáo xem cả năm, liên kết không truyền năm/tháng; `TransactionController::filtersFromQuery()` mặc định về tháng hiện tại. | Người dùng có thể tưởng tải dữ liệu báo cáo năm nhưng chỉ nhận giao dịch tháng hiện tại. | Tạo endpoint xuất báo cáo theo `nam`/`thang`, hoặc đổi nhãn/link để phản ánh rõ đây là CSV giao dịch tháng. |
| Trung bình | `Transaction::allFor()` giới hạn kết quả CSV ở 10.000 dòng; giao diện không báo việc dữ liệu bị cắt. | File xuất có thể thiếu giao dịch mà người dùng không nhận ra. | Phân trang/stream dữ liệu hoặc thông báo và yêu cầu thu hẹp bộ lọc khi vượt giới hạn. |
| Trung bình | `ReportController` chỉ hỗ trợ năm và chọn tháng cho biểu đồ danh mục; comment trong controller còn ghi khoảng ngày tùy ý và so sánh cùng kỳ năm trước là phần chưa làm. | Người dùng chưa thể xem khoảng ngày tùy chỉnh hoặc xu hướng so sánh năm. | Nếu đây là yêu cầu sản phẩm, thêm bộ chọn khoảng ngày và bộ số liệu so sánh; nếu không, cập nhật comment/tài liệu phạm vi. |
| Thấp | Ghi chú trong CSV giao dịch được xử lý dấu đầu dòng công thức, nhưng tên danh mục và ví cũng là dữ liệu có thể do người dùng đặt và được ghi trực tiếp. | Dữ liệu văn bản chưa được xử lý đồng nhất khi mở CSV bằng bảng tính. | Áp dụng cùng quy tắc bảo vệ CSV cho mọi trường văn bản lấy từ dữ liệu người dùng. |
| Thấp | README nói mỗi module còn có “trang chờ” và ghi font Inter, trong khi nhiều module đã có nghiệp vụ thực tế; `public/assets/css/variables.css` đặt font Be Vietnam Pro. | Tài liệu giới thiệu không khớp tình trạng và cấu hình giao diện hiện tại. | Cập nhật README sau khi chốt font thực tế và danh sách tính năng đã hoàn thiện. |
| Thấp | Không thấy thư mục hoặc cấu hình test tự động trong danh mục mã nguồn. | Thay đổi nghiệp vụ quan trọng chưa có bộ kiểm tra hồi quy chạy tự động. | Bổ sung kiểm thử cho tính số dư, tổng hợp báo cáo, phân quyền dữ liệu và chia tiền chuyến đi. |
| Theo dõi triển khai | `config/config.example.php` bật `debug` mặc định; README nhắc cần tắt trước khi đưa lên hosting. | Nếu sao chép cấu hình mẫu lên môi trường thật mà quên đổi, lỗi có thể hiển thị quá chi tiết. | Có checklist triển khai để đặt `debug=false`, cấu hình thông tin DB riêng và thay mật khẩu admin mẫu. |

## 5. Phân tích riêng Tổng quan, Báo cáo và CSV

### Tổng quan

`DashboardController` tổng hợp tháng hiện tại, số dư tất cả ví đang dùng, chi theo danh mục, 5 giao dịch gần đây và ngân sách tháng. View có các KPI, biểu đồ danh mục, danh sách gần đây và trạng thái rỗng khi chưa có dữ liệu. Trang này không có bộ lọc khoảng thời gian.

### Báo cáo

`ReportController` kiểm tra năm trong khoảng hợp lệ, lấy dữ liệu đủ 12 tháng và tính chi theo danh mục cho cả năm hoặc tháng được chọn. Bốn KPI thu/chi/chênh lệch/chi trung bình là số liệu của cả năm; chọn tháng chỉ đổi biểu đồ và bảng danh mục. Nhãn giao diện nói rõ tháng được chọn dùng cho biểu đồ tròn.

### CSV

`TransactionController::export()` xuất CSV giao dịch tháng đang lọc, có BOM UTF-8 và số tiền chi âm để thuận tiện cộng trừ. Đây là chức năng riêng với báo cáo: link trên trang báo cáo hiện trỏ sang endpoint giao dịch, tạo ra chênh lệch giữa kỳ báo cáo và kỳ dữ liệu thực xuất như mô tả ở mục 4. Cần xác định rõ người dùng muốn CSV giao dịch chi tiết hay CSV tổng hợp báo cáo trước khi mở rộng.

## 6. Danh mục nguồn và tài liệu

- `app/`: 70 file PHP gồm 7 core classes, 15 controllers, 11 models, 34 views và 3 file nền tảng (`bootstrap.php`, `helpers.php`, `routes.php`).
- `database/`: 12 migration SQL, `migrate.php` và `demo_seed.php`; migration 009 tạo nhóm bảng bạn bè/chuyến đi, migration 010 tạo chat, migration 011 bổ sung OAuth, migration 012 thêm trả tiền lại trong chuyến đi.
- `public/`: front controller, 11 JS module, 5 CSS, hình ảnh tĩnh, `.htaccess` và `robots.txt`.
- `config/`: chỉ có cấu hình mẫu; cấu hình thật cần được tạo cục bộ.
- `docs/`: hướng dẫn chạy, sơ đồ quan hệ CSDL dạng PDF và ảnh chụp màn hình báo cáo.
- Thư mục gốc: README, `.gitignore` và `.htaccess`.

## 7. Kết luận

Dự án có nền tảng MVC rõ ràng và đã triển khai phần lớn nghiệp vụ được mô tả trong README. Trước khi phát hành nên làm rõ luồng xuất CSV trên báo cáo, xử lý giới hạn 10.000 dòng, đồng bộ tài liệu và thêm kiểm thử tự động cho các phép tính tài chính. Báo cáo này chỉ tạo tài liệu phân tích; không thay đổi mã ứng dụng hay dữ liệu CSDL.

## 8. Đã xử lý sau rà soát

| Phát hiện ở mục 4 | Cách xử lý |
| --- | --- |
| Nút CSV trên trang Báo cáo không theo kỳ đang xem | Xem cả năm thì nút ghi "Xuất CSV năm 2026" và gửi `?nam=2026`; chọn tháng thì gửi `?thang=2026-11`. `TransactionController::export()` nhận thêm tham số `nam`. |
| CSV giới hạn 10.000 dòng không báo | Bỏ giới hạn. `Transaction::cursorFor()` trả về `PDOStatement`, controller đọc và ghi từng dòng nên không tốn bộ nhớ dù nhiều giao dịch. |
| Báo cáo chưa so sánh với năm trước | Thẻ Tổng thu, Tổng chi có dòng "Tăng/Giảm x% so với ..."; nếu đang xem năm hiện tại thì so cùng các tháng đã qua của năm trước. |
| CSV chỉ chặn công thức ở cột ghi chú | Áp dụng cho cả tên danh mục và tên ví. |
| README ghi "trang chờ" và font Inter | Đã cập nhật. |
