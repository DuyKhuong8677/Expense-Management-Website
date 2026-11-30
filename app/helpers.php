<?php
/**
 * Hàm tiện ích dùng ở mọi nơi (controller và view).
 */

use App\Core\Csrf;

/** Lấy giá trị cấu hình, ví dụ config('app.name') */
function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Mã hóa dữ liệu trước khi in ra HTML (chống XSS). LUÔN dùng khi in dữ liệu người dùng. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tạo URL trong website: url('giao-dich') -> /Expense-Management-Website/giao-dich */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_PATH . '/' . $path;
}

/** URL tới file tĩnh trong public/assets, có thêm ?v= để trình duyệt không giữ bản cũ */
function asset(string $path): string
{
    $file = ROOT_PATH . '/public/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Lưu thông báo hiện một lần ở trang kế tiếp. $type: success | danger | warning | info */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Giữ lại dữ liệu form cũ khi nhập sai */
function with_old(array $input): void
{
    unset($input['password'], $input['password_confirmation'], $input['_csrf']);
    $_SESSION['old'] = $input;
}

function old(string $key, $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function with_errors(array $errors): void
{
    $_SESSION['errors'] = $errors;
}

/** Lỗi validation của một trường (in dưới ô nhập) */
function error_for(string $field): string
{
    $message = $_SESSION['errors'][$field] ?? null;
    return $message ? '<div class="invalid-feedback d-block">' . e($message) . '</div>' : '';
}

function has_error(string $field): string
{
    return isset($_SESSION['errors'][$field]) ? ' is-invalid' : '';
}

/** Gọi ở cuối layout để xóa old input và lỗi sau khi đã hiển thị */
function clear_form_state(): void
{
    unset($_SESSION['old'], $_SESSION['errors']);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Định dạng tiền VNĐ: 1250000 -> "1.250.000 ₫" */
function money($amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' ₫';
}

/** Số tiền kèm dấu "+" hoặc "−" phía trước; bằng 0 thì không ghi dấu (tránh hiện "−0 ₫") */
function money_signed($amount, string $sign): string
{
    return ((float)$amount != 0 ? $sign : '') . money($amount);
}

/** Dòng so sánh với kỳ trước cho trang Báo cáo: "Tăng 12% so với năm 2025" */
function compare_text(?int $percent, string $label): string
{
    if ($percent === null) {
        return 'Chưa có số liệu ' . e($label) . ' để so sánh';
    }
    if ($percent === 0) {
        return 'Bằng ' . e($label);
    }
    return ($percent > 0 ? 'Tăng ' : 'Giảm ') . abs($percent) . '% so với ' . e($label);
}

/** Định dạng ngày: 2026-11-24 -> 24/11/2026 */
function vn_date(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

/** Đánh dấu menu đang chọn */
function active(string $path): string
{
    $current = trim($GLOBALS['current_path'] ?? '', '/');
    $path = trim($path, '/');
    return ($current === $path || ($path !== '' && strpos($current, $path . '/') === 0)) ? ' active' : '';
}

/** Nội dung bên trong vòng tròn avatar: ảnh đại diện nếu có, không thì chữ cái đầu của tên */
function avatar_inner(?array $user): string
{
    if (!empty($user['avatar'])) {
        return '<img src="' . e(url($user['avatar'])) . '" alt="" width="36" height="36">';
    }
    return e(mb_strtoupper(mb_substr($user['full_name'] ?? '?', 0, 1)));
}

/** Số đỏ trên chuông thông báo: lời mời kết bạn + lời mời vào chuyến đang chờ người đăng nhập trả lời */
function notification_count(): int
{
    static $count = null;
    if ($count === null) {
        $userId = \App\Core\Auth::id();
        $count = $userId === null
            ? 0
            : \App\Models\Friendship::countIncoming($userId)
                + \App\Models\Trip::countInvitations($userId)
                + \App\Models\Trip::countPendingRepayments($userId);
    }
    return $count;
}

/** Tổng số tin nhắn chưa đọc của người đang đăng nhập (số đỏ cạnh mục Tin nhắn) */
function chat_unread_count(): int
{
    static $count = null;
    if ($count === null) {
        $userId = \App\Core\Auth::id();
        $count = $userId === null ? 0 : \App\Models\Chat::unreadTotal($userId);
    }
    return $count;
}

/**
 * Địa chỉ đầy đủ (có http://tên-miền) của một trang trong website, dùng cho địa chỉ chuyển hướng OAuth.
 * Đặt 'app.url' trong config (chỉ phần tên miền, ví dụ https://lumi.example.com) nếu website nằm sau proxy.
 */
function absolute_url(string $path = ''): string
{
    $origin = rtrim((string)config('app.url', ''), '/');
    if ($origin === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $origin . url($path);
}
