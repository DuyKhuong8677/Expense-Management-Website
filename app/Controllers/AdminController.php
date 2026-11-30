<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\User;

/**
 * Quản trị — phụ trách: TV2 (feature/tai-khoan). Mọi hàm đều kiểm tra quyền admin ở phía server.
 * Admin không xem được giao dịch của người dùng (chỉ thấy tên, email, trạng thái).
 *
 *   GET  /admin                          thống kê người dùng và giao dịch theo tháng (FR-29)
 *   GET  /admin/nguoi-dung               danh sách, tìm theo tên hoặc email (FR-26, FR-08)
 *   POST /admin/nguoi-dung/{id}/khoa     khóa hoặc mở khóa tài khoản (FR-27)
 *   GET  /admin/danh-muc                 danh mục mặc định (FR-28)
 *   POST /admin/danh-muc                 thêm
 *   POST /admin/danh-muc/{id}/sua        sửa tên, biểu tượng
 *   POST /admin/danh-muc/{id}/an         ẩn hoặc hiện lại
 *   GET  /admin/gop-y                    góp ý của người dùng (FR-31)
 *   POST /admin/gop-y/{id}/trang-thai    đánh dấu đã xử lý hoặc chưa
 */
class AdminController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->view('admin/index', [
            'pageTitle'    => 'Quản trị',
            'adminTab'     => 'tong-quan',
            'stats'        => User::stats(),
            'monthly'      => User::monthlyStats(),
            'newFeedbacks' => Feedback::countNew(),
        ]);
    }

    // ---- Người dùng ----

    public function users(): void
    {
        $this->requireAdmin();
        $search = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
        $this->view('admin/users', [
            'pageTitle' => 'Quản lý người dùng',
            'adminTab'  => 'nguoi-dung',
            'search'    => $search,
            'result'    => User::paginate($search, (int)($_GET['trang'] ?? 1)),
        ]);
    }

    public function toggleLock(int $id): void
    {
        $admin = $this->requireAdmin();
        $target = User::findById($id);
        $back = 'admin/nguoi-dung?' . http_build_query(array_filter(['q' => $_POST['q'] ?? '', 'trang' => $_POST['trang'] ?? '']));

        if (!$target) {
            flash('danger', 'Không tìm thấy người dùng.');
        } elseif ($target['role'] === 'admin' || (int)$target['id'] === (int)$admin['id']) {
            flash('danger', 'Không thể khóa tài khoản quản trị viên.');
        } else {
            $lock = (int)$target['is_locked'] === 0;
            User::setLocked($id, $lock);
            flash('success', ($lock ? 'Đã khóa' : 'Đã mở khóa') . ' tài khoản ' . $target['email'] . '.');
        }
        redirect($back);
    }

    // ---- Danh mục mặc định ----

    public function categories(): void
    {
        $this->requireAdmin();
        $this->view('admin/categories', [
            'pageTitle' => 'Danh mục mặc định',
            'adminTab'  => 'danh-muc',
            'list'      => Category::defaults(),
            'icons'     => Category::ICONS,
        ]);
    }

    public function storeCategory(): void
    {
        $this->requireAdmin();
        $this->validateCategory(0, true);
        Category::createDefault($_POST['name'], $_POST['type'], $_POST['icon']);
        flash('success', 'Đã thêm danh mục mặc định "' . trim($_POST['name']) . '".');
        redirect('admin/danh-muc');
    }

    public function updateCategory(int $id): void
    {
        $this->requireAdmin();
        $category = Category::findDefault($id);
        if (!$category) {
            flash('danger', 'Không tìm thấy danh mục mặc định.');
            redirect('admin/danh-muc');
        }
        // Loại thu/chi giữ nguyên: nhiều người đã ghi giao dịch vào danh mục này
        $_POST['type'] = $category['type'];
        $this->validateCategory($id, false);
        Category::updateDefault($id, $_POST['name'], $_POST['icon']);
        flash('success', 'Đã cập nhật danh mục "' . trim($_POST['name']) . '".');
        redirect('admin/danh-muc');
    }

    public function toggleCategory(int $id): void
    {
        $this->requireAdmin();
        $category = Category::findDefault($id);
        if (!$category) {
            flash('danger', 'Không tìm thấy danh mục mặc định.');
            redirect('admin/danh-muc');
        }
        $hide = (int)$category['is_hidden'] === 0;
        Category::setDefaultHidden($id, $hide);
        flash('success', ($hide ? 'Đã ẩn' : 'Đã hiện lại') . ' danh mục "' . $category['name'] . '". Giao dịch cũ không bị ảnh hưởng.');
        redirect('admin/danh-muc');
    }

    private function validateCategory(int $exceptId, bool $isNew): void
    {
        $v = Validator::make($_POST, [
            'name' => 'required|max:50',
            'type' => 'required|in:income,expense',
            'icon' => 'required|in:' . implode(',', Category::ICONS),
        ], ['name' => 'Tên danh mục', 'type' => 'Loại', 'icon' => 'Biểu tượng']);
        $errors = $v->errors();

        if (!$errors && Category::defaultNameTaken($_POST['name'], $_POST['type'], $exceptId)) {
            $errors['name'] = 'Đã có danh mục mặc định ' . ($_POST['type'] === 'income' ? 'thu' : 'chi') . ' tên này.';
        }
        if ($errors) {
            with_old($_POST + ['_form' => $isNew ? 'add' : 'edit', '_id' => $exceptId]);
            with_errors($errors);
            redirect('admin/danh-muc');
        }
    }

    // ---- Góp ý ----

    public function feedbacks(): void
    {
        $this->requireAdmin();
        $status = in_array($_GET['tt'] ?? '', ['new', 'done'], true) ? $_GET['tt'] : '';
        $this->view('admin/feedbacks', [
            'pageTitle' => 'Góp ý của người dùng',
            'adminTab'  => 'gop-y',
            'status'    => $status,
            'result'    => Feedback::paginate($status, (int)($_GET['trang'] ?? 1)),
        ]);
    }

    public function setFeedbackStatus(int $id): void
    {
        $this->requireAdmin();
        Feedback::setStatus($id, ($_POST['status'] ?? '') === 'done' ? 'done' : 'new');
        redirect('admin/gop-y?' . http_build_query(array_filter(['tt' => $_POST['tt'] ?? '', 'trang' => $_POST['trang'] ?? ''])));
    }
}
