<?php
/**
 * Tạo tài khoản demo có sẵn dữ liệu để quay video, chụp màn hình, thử giao diện.
 * KHÔNG phải migration: chỉ chạy trên máy mình khi cần.
 *
 *   php database/demo_seed.php        (XAMPP: C:\xampp\php\php.exe database/demo_seed.php)
 *
 * Tài khoản: demo@chitieu.local / Demo@123, thêm binh@, chi@, dung@, mai@chitieu.local (cùng mật khẩu Demo@123).
 * Chạy lại sẽ xóa và tạo lại toàn bộ các tài khoản này cùng bạn bè, chuyến đi của họ.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Chỉ chạy được từ dòng lệnh.');
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Chat;
use App\Models\Trip;
use App\Models\User;

$email = 'demo@chitieu.local';

// Xóa sạch tài khoản demo và 4 bạn demo (kéo theo bạn bè, chuyến đi, góp quỹ, khoản chi nhờ ON DELETE CASCADE)
$demoEmails = [$email, 'binh@chitieu.local', 'chi@chitieu.local', 'dung@chitieu.local', 'mai@chitieu.local'];
$in = implode(',', array_fill(0, count($demoEmails), '?'));
Database::query("DELETE FROM transactions WHERE user_id IN (SELECT id FROM users WHERE email IN ($in))", $demoEmails);
Database::query("DELETE FROM transfers WHERE user_id IN (SELECT id FROM users WHERE email IN ($in))", $demoEmails);
Database::query("DELETE FROM users WHERE email IN ($in)", $demoEmails);

$userId = User::register('Nguyễn Minh An', $email, 'Demo@123');
$cash = (int)Database::fetch('SELECT id FROM wallets WHERE user_id = ?', [$userId])['id'];
Database::query('UPDATE wallets SET initial_balance = 4000000 WHERE id = ?', [$cash]);
$bank = Database::insert(
    "INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (?, 'Vietcombank', 'bank', 2000000)",
    [$userId]
);
$momo = Database::insert(
    "INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (?, 'MoMo', 'ewallet', 1000000)",
    [$userId]
);

$cat = [];
foreach (Database::fetchAll('SELECT id, name FROM categories WHERE user_id IS NULL') as $c) {
    $cat[$c['name']] = (int)$c['id'];
}

// [số ngày trước hôm nay, danh mục, ví, số tiền, ghi chú]  — thu là "Lương", "Làm thêm", "Thưởng"
$rows = [
    [1,  'Ăn uống',  $cash, 45000,   'Cơm trưa'],
    [1,  'Đi lại',   $momo, 32000,   'Grab đi học'],
    [2,  'Ăn uống',  $momo, 65000,   'Trà sữa với nhóm'],
    [3,  'Học tập',  $bank, 180000,  'Giáo trình Lập trình web'],
    [4,  'Làm thêm', $bank, 1500000, 'Gia sư tuần này'],
    [5,  'Ăn uống',  $cash, 40000,   'Bánh mì, cà phê'],
    [6,  'Giải trí', $momo, 120000,  'Xem phim'],
    [7,  'Hóa đơn',  $bank, 250000,  'Tiền điện'],
    [8,  'Mua sắm',  $bank, 390000,  'Áo khoác'],
    [9,  'Ăn uống',  $cash, 55000,   'Bún bò'],
    [10, 'Đi lại',   $cash, 100000,  'Đổ xăng'],
    [12, 'Lương',    $bank, 4000000, 'Lương part-time tháng'],
    [14, 'Nhà ở',    $bank, 1800000, 'Tiền phòng trọ'],
    [16, 'Sức khỏe', $cash, 85000,   'Thuốc cảm'],
    [20, 'Ăn uống',  $cash, 50000,   'Cơm tối'],
    [26, 'Thưởng',   $bank, 500000,  'Học bổng khuyến khích'],
    [33, 'Ăn uống',  $cash, 47000,   'Cơm trưa'],
    [38, 'Mua sắm',  $momo, 210000,  'Dụng cụ học tập'],
    // Các tháng trước, để trang Báo cáo có dữ liệu so sánh
    [42, 'Lương',    $bank, 4000000, 'Lương part-time'],
    [44, 'Nhà ở',    $bank, 1800000, 'Tiền phòng trọ'],
    [47, 'Ăn uống',  $cash, 650000,  'Ăn uống cả tuần'],
    [55, 'Giải trí', $momo, 250000,  'Đi chơi cuối tuần'],
    [72, 'Lương',    $bank, 3500000, 'Lương part-time'],
    [74, 'Nhà ở',    $bank, 1800000, 'Tiền phòng trọ'],
    [78, 'Ăn uống',  $cash, 900000,  'Ăn uống cả tháng'],
    [82, 'Học tập',  $bank, 1200000, 'Học phí khóa tiếng Anh'],
    [103, 'Lương',   $bank, 3500000, 'Lương part-time'],
    [105, 'Nhà ở',   $bank, 1800000, 'Tiền phòng trọ'],
    [110, 'Ăn uống', $cash, 1100000, 'Ăn uống cả tháng'],
];
$income = ['Lương', 'Làm thêm', 'Thưởng'];

foreach ($rows as [$daysAgo, $name, $wallet, $amount, $note]) {
    Database::insert(
        'INSERT INTO transactions (user_id, wallet_id, category_id, type, amount, trans_date, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$userId, $wallet, $cat[$name], in_array($name, $income, true) ? 'income' : 'expense', $amount, date('Y-m-d', strtotime("-$daysAgo days")), $note]
    );
}

// Ngân sách tháng này: Ăn uống gần chạm 80%, Mua sắm đã vượt, Đi lại còn nhiều
foreach (['Ăn uống' => 400000, 'Mua sắm' => 300000, 'Đi lại' => 500000, 'Giải trí' => 300000] as $name => $limit) {
    Database::insert(
        'INSERT INTO budgets (user_id, category_id, limit_amount, year, month) VALUES (?, ?, ?, ?, ?)',
        [$userId, $cat[$name], $limit, (int)date('Y'), (int)date('n')]
    );
}

// ---- Bạn bè và chuyến đi nhóm ----
$friendIds = [];
foreach ([
    'binh' => 'Trần Văn Bình',
    'chi'  => 'Lê Thị Chi',
    'dung' => 'Phạm Anh Dũng',
    'mai'  => 'Hoàng Thu Mai',
] as $key => $fullName) {
    $friendIds[$key] = User::register($fullName, "$key@chitieu.local", 'Demo@123');
}

// An đã là bạn của Bình, Chi, Dũng; Mai gửi lời mời kết bạn cho An (đang chờ)
foreach (['binh', 'chi', 'dung'] as $key) {
    Database::insert(
        "INSERT INTO friendships (requester_id, addressee_id, status, responded_at) VALUES (?, ?, 'accepted', NOW())",
        [$userId, $friendIds[$key]]
    );
}
Database::insert('INSERT INTO friendships (requester_id, addressee_id) VALUES (?, ?)', [$friendIds['mai'], $userId]);

// Chuyến "Đà Lạt 3 ngày 2 đêm": An trưởng đoàn, 4 người, chưa chốt
$ids = ['an' => $userId] + $friendIds;
$dalat = Trip::create($userId, 'Đà Lạt 3 ngày 2 đêm', date('Y-m-d', strtotime('-6 days')), date('Y-m-d', strtotime('-4 days')));
foreach (['binh', 'chi', 'dung'] as $key) {
    Trip::addMember($dalat, $ids[$key], 'joined', $userId);
}
foreach (['an', 'binh', 'chi', 'dung'] as $key) {
    Trip::addContribution($dalat, $ids[$key], 1000000, 'Góp quỹ đầu chuyến', $ids[$key]);
}
$everyone = [$ids['an'], $ids['binh'], $ids['chi'], $ids['dung']];
$day = fn (int $ago) => date('Y-m-d', strtotime("-$ago days"));
// [ai trả (null = quỹ chung), số tiền, nội dung, số ngày trước, danh sách người cùng chịu]
$tripExpenses = [
    [null,           600000, 'Thuê xe máy 3 ngày',          6, $everyone],
    [null,           480000, 'Vé tham quan Thung lũng Tình yêu', 5, $everyone],
    [null,           520000, 'Ăn tối chợ đêm',               5, $everyone],
    [$ids['binh'],   240000, 'Cà phê view đồi (Bình trả)',   5, $everyone],
    [$ids['chi'],    450000, 'Lẩu gà lá é (Chi trả, 3 người)', 4, [$ids['an'], $ids['chi'], $ids['dung']]],
    [$ids['an'],     300000, 'An mời cả nhóm ăn sáng',       4, [$ids['binh'], $ids['chi'], $ids['dung']]],
];
foreach ($tripExpenses as [$paidBy, $amount, $note, $ago, $shareIds]) {
    Trip::addExpense($dalat, $paidBy, $amount, $note, $day($ago), $paidBy ?? $userId, $shareIds);
}
// Trả tiền lại: An (giữ quỹ dư) đã trả đủ cho Dũng (Dũng xác nhận), còn khoản trả Bình đang chờ Bình xác nhận
Trip::addRepayment($dalat, $userId, $ids['dung'], 290000, 'Chuyển khoản', $ids['dung'], true);
Trip::addRepayment($dalat, $userId, $ids['binh'], 680000, 'Chuyển khoản Momo', $userId, false);

// Chuyến "Vũng Tàu cuối tuần" do Mai tạo, mời An. An chưa là bạn của Mai nên phải đồng ý ở Thông báo
$vungtau = Trip::create(
    $friendIds['mai'],
    'Vũng Tàu cuối tuần',
    date('Y-m-d', strtotime('next saturday')),
    date('Y-m-d', strtotime('next sunday'))
);
Trip::addMember($vungtau, $userId, 'invited', $friendIds['mai']);

// ---- Tin nhắn: chat đôi An - Bình (An còn 1 tin chưa đọc) và nhóm "Hội đi Đà Lạt" ----
$direct = Chat::startDirect($userId, $friendIds['binh']);
Chat::send($direct, $friendIds['binh'], 'Chiều nay đi cà phê không An?');
Chat::send($direct, $userId, 'Ok, 4 giờ nhé!');
Chat::send($direct, $friendIds['binh'], "Nhớ mang laptop, mình làm bài nhóm luôn.\nTối còn đi ăn lẩu nữa.");

$group = Chat::createGroup($userId, 'Hội đi Đà Lạt', [$friendIds['binh'], $friendIds['chi'], $friendIds['dung']]);
Chat::send($group, $friendIds['chi'], 'Mọi người nhớ góp quỹ nha!');
Chat::send($group, $userId, 'Mình ghi hết trong mục Chuyến đi rồi, mọi người xem nhé.');
Chat::send($group, $friendIds['dung'], 'Cho mình xin lại bảng chia tiền với!');
Chat::markRead($group, $userId);

echo "Đã tạo tài khoản demo: $email / Demo@123 với " . count($rows) . " giao dịch.\n";
echo "Đã tạo 2 cuộc trò chuyện (chat đôi An - Bình, nhóm Hội đi Đà Lạt).\n";
echo "Đã tạo 4 bạn demo (binh, chi, dung, mai @chitieu.local / Demo@123), 2 chuyến đi và 1 lời mời kết bạn.\n";
