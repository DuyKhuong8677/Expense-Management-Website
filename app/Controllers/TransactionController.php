<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;

/**
 * Giao dịch — phụ trách: TV3 (feature/giao-dich)
 *
 *   GET  /giao-dich             danh sách + lọc (tham số GET trên URL)          -> HTML
 *   GET  /giao-dich/{id}        lấy 1 giao dịch để điền vào hộp thoại sửa       -> JSON
 *   POST /giao-dich             thêm (gửi bằng fetch từ hộp thoại)              -> JSON
 *   POST /giao-dich/{id}/sua    sửa  (gửi bằng fetch từ hộp thoại)              -> JSON
 *   POST /giao-dich/{id}/xoa    xóa  (form HTML thường, có xác nhận)            -> chuyển trang
 *   GET  /giao-dich/xuat-csv    xuất danh sách đang lọc ra file CSV (FR-23)     -> tải file
 *
 * Khi lưu một khoản chi làm ngân sách chạm 80% hoặc vượt 100%, hiện thêm cảnh báo (UC-02, bước 5a).
 * Sắp xếp (FR-07): tham số ?sx=cu|tien_giam|tien_tang, mặc định mới nhất trước.
 * Sửa giao dịch cũ thuộc ví hoặc danh mục đã ẩn: được giữ nguyên ví/danh mục đó (hiện kèm chữ "đã ẩn").
 */
class TransactionController extends Controller
{
    /** Đọc bộ lọc từ URL (dùng chung cho danh sách và xuất CSV). Trả về [tháng, bộ lọc] */
    private function filtersFromQuery(): array
    {
        // Tháng đang xem: ?thang=2026-11, mặc định tháng hiện tại
        $sortKey = (string)($_GET['sx'] ?? '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['thang'] ?? '') ? $_GET['thang'] : date('Y-m');
        return [$month, [
            'from'        => $month . '-01',
            'to'          => date('Y-m-t', strtotime($month . '-01')),
            'type'        => in_array($_GET['loai'] ?? '', ['income', 'expense'], true) ? $_GET['loai'] : '',
            'category_id' => (int)($_GET['danh_muc'] ?? 0),
            'wallet_id'   => (int)($_GET['vi'] ?? 0),
            'q'           => mb_substr(trim($_GET['q'] ?? ''), 0, 100),
            'sort'        => array_key_exists($sortKey, Transaction::SORTS) ? $sortKey : '',
        ]];
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $userId = (int)$user['id'];
        [$month, $filters] = $this->filtersFromQuery();

        $this->view('transactions/index', [
            'pageTitle'  => 'Giao dịch',
            'month'      => $month,
            'filters'    => $filters,
            'result'     => Transaction::paginate($userId, $filters, (int)($_GET['trang'] ?? 1)),
            'totals'     => Transaction::totals($userId, $filters),
            'categories' => Category::forUser($userId),
            'wallets'    => Wallet::forUser($userId),
            'scripts'    => ['js/transactions.js'],
        ]);
    }

    /**
     * Xuất giao dịch đang lọc ra CSV (FR-23). Có BOM UTF-8 để Excel hiện đúng tiếng Việt.
     * Số tiền ghi dạng số nguyên, chi là số âm, để cộng trừ được ngay trong Excel.
     */
    public function export(): void
    {
        $user = $this->requireLogin();
        [$period, $filters] = $this->filtersFromQuery();
        // Trang Báo cáo xem cả năm thì gửi ?nam=2026 (không có ?thang): xuất giao dịch của cả năm đó
        $year = (int)($_GET['nam'] ?? 0);
        if (!isset($_GET['thang']) && $year >= 2000 && $year <= (int)date('Y') + 1) {
            $period = (string)$year;
            $filters['from'] = "$year-01-01";
            $filters['to'] = "$year-12-31";
        }
        $rows = Transaction::cursorFor((int)$user['id'], $filters);
        // Chặn công thức Excel chèn qua dữ liệu người dùng tự đặt (CSV injection): thêm ' trước ký tự = + - @
        $safe = fn ($text) => preg_replace('/^([=+\-@])/', "'$1", (string)$text);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="giao-dich-' . $period . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Ngày', 'Loại', 'Danh mục', 'Ví', 'Số tiền (VNĐ)', 'Ghi chú']);
        // Đọc từng dòng thay vì nạp hết vào bộ nhớ, nên xuất được toàn bộ giao dịch, không giới hạn số dòng
        while ($r = $rows->fetch()) {
            $income = $r['type'] === 'income';
            fputcsv($out, [
                vn_date($r['trans_date']),
                $income ? 'Thu' : 'Chi',
                $safe($r['category_name']),
                $safe($r['wallet_name']),
                ($income ? '' : '-') . $r['amount'],
                $safe($r['note']),
            ]);
        }
        fclose($out);
        exit;
    }

    public function show(int $id): void
    {
        $user = $this->requireLogin();
        $row = Transaction::findForUser($id, (int)$user['id']);
        if (!$row) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy giao dịch.'], 404);
        }
        $this->json(['success' => true, 'data' => $row]);
    }

    public function store(): void
    {
        $user = $this->requireLogin();
        $data = $this->validated((int)$user['id']);
        $id = Transaction::create((int)$user['id'], $data);

        flash('success', 'Đã thêm giao dịch ' . money($data['amount']) . '.');
        $this->budgetAlert((int)$user['id'], $data);
        $this->json(['success' => true, 'message' => 'Đã thêm giao dịch.', 'id' => $id], 201);
    }

    public function update(int $id): void
    {
        $user = $this->requireLogin();
        $current = Transaction::findForUser($id, (int)$user['id']);
        if (!$current) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy giao dịch.'], 404);
        }
        $data = $this->validated((int)$user['id'], $current);
        Transaction::update($id, (int)$user['id'], $data);

        flash('success', 'Đã cập nhật giao dịch.');
        $this->budgetAlert((int)$user['id'], $data);
        $this->json(['success' => true, 'message' => 'Đã cập nhật giao dịch.']);
    }

    public function destroy(int $id): void
    {
        $user = $this->requireLogin();
        if (Transaction::delete($id, (int)$user['id'])) {
            flash('success', 'Đã xóa giao dịch.');
        } else {
            flash('danger', 'Không tìm thấy giao dịch để xóa.');
        }
        $back = $_POST['back'] ?? '';
        redirect(str_starts_with($back, 'giao-dich') ? $back : 'giao-dich');
    }

    /** Sau khi lưu một khoản chi: nếu ngân sách của danh mục đó đạt 80% hoặc vượt thì thêm thông báo cảnh báo */
    private function budgetAlert(int $userId, array $data): void
    {
        if ($data['type'] !== 'expense') {
            return;
        }
        $b = Budget::forCategoryOn($userId, $data['category_id'], $data['trans_date']);
        if ($b && $b['status'] === 'exceeded') {
            flash('danger', 'Ngân sách ' . $b['category_name'] . ' đã vượt ' . money(-$b['remaining']) . ' (' . $b['percent'] . '% hạn mức).');
        } elseif ($b && $b['status'] === 'warning') {
            flash('warning', 'Ngân sách ' . $b['category_name'] . ' đã dùng ' . $b['percent'] . '%, còn ' . money($b['remaining']) . '.');
        }
    }

    /**
     * Kiểm tra dữ liệu gửi lên. Sai thì trả JSON 422 kèm lỗi từng ô, đúng thì trả về mảng đã làm sạch.
     */
    /**
     * Khi sửa ($current = giao dịch đang sửa) cho phép giữ nguyên ví hoặc danh mục cũ dù đã bị ẩn,
     * để giao dịch cũ vẫn sửa được số tiền, ngày, ghi chú.
     */
    private function validated(int $userId, ?array $current = null): array
    {
        $v = Validator::make($_POST, [
            'type'        => 'required|in:income,expense',
            'amount'      => 'required|money',
            'category_id' => 'required|int',
            'wallet_id'   => 'required|int',
            'trans_date'  => 'required|date|not_future',
            'note'        => 'max:255',
        ], [
            'type'        => 'Loại giao dịch',
            'amount'      => 'Số tiền',
            'category_id' => 'Danh mục',
            'wallet_id'   => 'Ví',
            'trans_date'  => 'Ngày',
            'note'        => 'Ghi chú',
        ]);
        $errors = $v->errors();

        // Ví và danh mục phải thuộc về người dùng này; loại danh mục phải trùng loại giao dịch (BR-03)
        $keepWallet = $current && (int)$current['wallet_id'] === (int)($_POST['wallet_id'] ?? 0);
        if (!isset($errors['wallet_id']) && !Wallet::findForUser((int)$_POST['wallet_id'], $userId, $keepWallet)) {
            $errors['wallet_id'] = 'Ví không hợp lệ.';
        }
        if (!isset($errors['category_id'])) {
            $keepCategory = $current && (int)$current['category_id'] === (int)$_POST['category_id'];
            $category = Category::findForUser((int)$_POST['category_id'], $userId, $keepCategory);
            if (!$category) {
                $errors['category_id'] = 'Danh mục không hợp lệ.';
            } elseif (!isset($errors['type']) && $category['type'] !== $_POST['type']) {
                $errors['category_id'] = 'Danh mục này không thuộc loại ' . ($_POST['type'] === 'income' ? 'thu' : 'chi') . '.';
            }
        }

        if ($errors) {
            $this->json(['success' => false, 'message' => 'Vui lòng kiểm tra lại các ô được đánh dấu.', 'errors' => $errors], 422);
        }

        $note = trim($_POST['note'] ?? '');
        return [
            'type'        => $_POST['type'],
            'amount'      => Validator::toMoney($_POST['amount']),
            'category_id' => (int)$_POST['category_id'],
            'wallet_id'   => (int)$_POST['wallet_id'],
            'trans_date'  => $_POST['trans_date'],
            'note'        => $note === '' ? null : $note,
        ];
    }
}
