# Đưa Lumi lên hosting InfinityFree

Làm theo thứ tự, mỗi bước có dòng **Đúng khi** để tự kiểm tra. Cả quá trình khoảng 45 phút, phần lớn là chờ tên miền và chứng chỉ HTTPS.

Trong hướng dẫn, `lumi-nhom4.infinityfreeapp.com` là tên miền ví dụ, thay bằng tên miền thật của nhóm.

---

## 1. Tạo tài khoản hosting

1. Vào https://www.infinityfree.com → **Register**, đăng ký và xác nhận email.
2. **Create Account** → chọn **Subdomain** → gõ `lumi-nhom4`, chọn đuôi `infinityfreeapp.com` → tạo.
3. Mở tài khoản hosting vừa tạo, mục **Account Details**, ghi lại:
   - **Username** (dạng `if0_12345678`)
   - **Password** (bấm **Show**): dùng cho FTP và MySQL
   - **FTP Hostname** (thường là `ftpupload.net`)

**Đúng khi:** mở `http://lumi-nhom4.infinityfreeapp.com` thấy trang mặc định của InfinityFree (tên miền mới có thể mất vài phút tới vài giờ mới chạy).

## 2. Bật HTTPS (bắt buộc cho đăng nhập Google)

Trong trang quản lý: **Free SSL Certificates** → chọn tên miền → làm theo các bước trên màn hình (InfinityFree tự thêm bản ghi xác minh nếu dùng tên miền miễn phí của họ) → chờ chứng chỉ được cấp → **Install**.

**Đúng khi:** mở `https://lumi-nhom4.infinityfreeapp.com` có ổ khóa trên thanh địa chỉ.

## 3. Tạo CSDL và nhập dữ liệu

1. **MySQL Databases** → ô tên gõ `lumi` → **Create Database**. Ghi lại ở bảng bên dưới:
   - **MySQL Hostname** (dạng `sql123.infinityfree.com`, KHÔNG phải localhost)
   - **MySQL DB Name** (dạng `if0_12345678_lumi`)
   - **MySQL Username** (= Username ở bước 1), mật khẩu = Password ở bước 1
2. Bấm **phpMyAdmin** cạnh CSDL vừa tạo → tab **Import** → **Choose File** → chọn `database/lumi.sql` trong thư mục dự án → **Import**.

**Đúng khi:** cột trái có 19 bảng (`budgets` … `wallets`, cả `migrations`), bảng `users` có 6 dòng.

> `lumi.sql` không có lệnh `CREATE DATABASE` vì InfinityFree không cho tạo CSDL bằng SQL. Nếu sửa CSDL ở máy mình thì xuất lại bằng `C:\xampp\php\php.exe database/export_sql.php --fresh`.

## 4. Chuẩn bị file cấu hình cho hosting

Trên máy mình, copy `config/config.example.php` thành một file tạm tên `config.php` (để riêng, ví dụ ở Desktop, KHÔNG ghi đè file của máy mình) rồi sửa:

```php
'app' => [
    'name'                    => 'Lumi',
    'debug'                   => false,                                   // trên mạng luôn để false
    'url'                     => 'https://lumi-nhom4.infinityfreeapp.com', // không có / ở cuối
    'timezone'                => 'Asia/Ho_Chi_Minh',
    'session_timeout_minutes' => 30,
],
'database' => [
    'host' => 'sql123.infinityfree.com',   // MySQL Hostname
    'port' => 3306,
    'name' => 'if0_12345678_lumi',         // MySQL DB Name
    'user' => 'if0_12345678',              // MySQL Username
    'pass' => 'mat-khau-hosting',          // Password ở bước 1
],
'oauth' => [
    'google' => ['client_id' => 'xxxx.apps.googleusercontent.com', 'client_secret' => 'xxxx'], // lấy ở bước 6
],
```

`'url'` giúp địa chỉ chuyển hướng gửi cho Google luôn là `https://...` đúng tên miền.

## 5. Upload code bằng FileZilla

1. Cài FileZilla Client (https://filezilla-project.org), mở lên, điền: Host `ftpupload.net`, Username `if0_12345678`, Password (bước 1), Port `21` → **Quickconnect**.
2. Khung bên phải mở thư mục **htdocs**. Xóa file mặc định trong đó (ví dụ `index2.html`).
3. Khung bên trái mở thư mục dự án. Chọn và kéo sang `htdocs` đúng các mục sau:

   | Upload | Không upload |
   | --- | --- |
   | `.htaccess` (file ở thư mục gốc) | `.git`, `docs`, `database` |
   | `app` | `config/config.php` của máy mình |
   | `config` (chỉ cần `config.example.php`) | `README.md` |
   | `public` | |
   | `storage` | |

4. Kéo file `config.php` đã sửa ở bước 4 vào `htdocs/config/`.

**Đúng khi:** `htdocs` có `.htaccess`, `app`, `config` (trong có `config.php`), `public`, `storage`. Mở `https://lumi-nhom4.infinityfreeapp.com` thấy trang chủ Lumi; đăng nhập `demo@chitieu.local` / `Demo@123` vào được Tổng quan.

> File `.htaccess` ở gốc chuyển mọi truy cập vào thư mục `public`, nên người ngoài không mở được `app`, `config`, `storage`.
> Không thấy file `.htaccess` trong FileZilla: menu **Server** → **Force showing hidden files**.

## 6. Đổi mật khẩu admin ngay

Mật khẩu `Admin@123` có trong tài liệu và file `.sql`, ai cũng biết. Đăng nhập `admin@chitieu.local` → **Tài khoản** → **Đổi mật khẩu** → đặt mật khẩu mới, chỉ trưởng nhóm giữ.

## 7. Cho mọi tài khoản Gmail đăng nhập bằng Google

Vào https://console.cloud.google.com, chọn đúng Project của nhóm → **Google Auth Platform**:

1. **Clients** → bấm vào OAuth client đang dùng → **Authorized redirect URIs** → **Add URI** → dán
   `https://lumi-nhom4.infinityfreeapp.com/dang-nhap/google/callback`
   (giữ nguyên địa chỉ localhost cũ để máy mình vẫn chạy được) → **Save**.
   Copy **Client ID** và **Client secret** vào `config.php` trên hosting (bước 4) nếu chưa điền.
2. **Branding**: điền **App name** `Lumi`, **User support email**, **Developer contact**. Nếu có ô **Authorized domains** và Google yêu cầu, thêm tên miền của web.
3. **Audience** → **Publish app** → **Confirm**. Trạng thái chuyển từ *Testing* sang *In production*.

Lumi chỉ xin quyền cơ bản (`openid email profile`), nên Google không bắt xác minh ứng dụng và người dùng không gặp màn hình cảnh báo. Khi còn ở *Testing*, chỉ email trong danh sách *Test users* đăng nhập được, người khác bị báo `Error 403: access_denied`.

**Đúng khi:** nhờ một bạn chưa từng được thêm vào *Test users* bấm **Tiếp tục với Google** trên web hosting và vào được Tổng quan.

## 8. Lỗi thường gặp trên hosting

| Hiện tượng | Cách sửa |
| --- | --- |
| Trang trắng hoặc "Lỗi hệ thống" | Tạm đổi `'debug' => true` trong `config.php` trên hosting để xem lỗi, sửa xong đổi lại `false`. Lỗi cũng được ghi trong `storage/logs/php-error.log` (tải về bằng FileZilla). |
| `Không kết nối được CSDL` | Sai `host` (phải là `sqlXXX.infinityfree.com`, không phải localhost), tên CSDL hoặc mật khẩu. |
| Trang chủ mở được, bấm link khác ra 404 | Chưa upload file `.htaccess` ở gốc, hoặc upload nhầm vào `htdocs/public`. |
| `Error 400: redirect_uri_mismatch` | Địa chỉ ở bước 7.1 sai một ký tự (http/https, có `/` ở cuối...). Bấm "chi tiết lỗi" trên trang Google, copy đúng `redirect_uri` vào Google Console. |
| `Error 403: access_denied` | App chưa **Publish** (bước 7.3). |
| "Không kết nối được với Google" | Xem dòng `[OAuth google]` trong `storage/logs/php-error.log`. InfinityFree chỉ cho kết nối ra ngoài qua cổng 80, 443 và 587; Google dùng 443 nên bình thường chạy được. |
| Sửa CSS/JS mà không thấy đổi | InfinityFree và trình duyệt lưu đệm. Bấm Ctrl + F5. |
