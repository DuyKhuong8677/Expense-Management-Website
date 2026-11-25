<?php
/**
 * File cấu hình mẫu. Copy thành config/config.php rồi sửa cho máy của mình.
 * config/config.php KHÔNG được commit (đã có trong .gitignore) vì chứa mật khẩu.
 */
return [
    'app' => [
        'name'                    => 'Lumi',
        'debug'                   => true,              // false khi đưa lên hosting
        'timezone'                => 'Asia/Ho_Chi_Minh',
        'session_timeout_minutes' => 30,                // NFR-10
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'expense_management',
        'user' => 'root',
        'pass' => '',                                   // XAMPP/Laragon mặc định để trống
    ],
    // Đăng nhập bằng Google / Facebook (để trống thì nút chỉ hiện khi debug = true và bấm vào sẽ báo chưa cấu hình).
    // Cách lấy mã: xem docs/HUONG-DAN-CHAY.md, mục "Đăng nhập bằng Google, Facebook".
    'oauth' => [
        'google'   => ['client_id' => '', 'client_secret' => ''],
        'facebook' => ['app_id' => '', 'app_secret' => ''],
    ],
];
