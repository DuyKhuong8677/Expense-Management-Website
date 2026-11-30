<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\SocialAccount;
use App\Models\User;

/**
 * Tài khoản cá nhân — phụ trách: TV2 (feature/tai-khoan)
 *
 *   GET  /tai-khoan              xem hồ sơ
 *   POST /tai-khoan              sửa họ tên, đổi hoặc xóa ảnh đại diện (FR-24)
 *   POST /tai-khoan/mat-khau     đổi mật khẩu, phải nhập đúng mật khẩu cũ (FR-25)
 */
class AccountController extends Controller
{
    private const AVATAR_DIR = 'uploads/avatars';
    private const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
    private const AVATAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function index(): void
    {
        $user = $this->requireLogin();
        $profile = User::findById((int)$user['id']);
        $this->view('account/index', [
            'pageTitle'   => 'Tài khoản',
            'profile'     => $profile,
            'hasPassword' => User::hasPassword($profile),
            'social'      => SocialAccount::forUser((int)$user['id']),
        ]);
    }

    public function update(): void
    {
        $user = $this->requireLogin();
        $id = (int)$user['id'];

        $v = Validator::make($_POST, ['full_name' => 'required|max:100'], ['full_name' => 'Họ tên']);
        $errors = $v->errors();

        $avatar = $user['avatar'];
        if (!empty($_POST['remove_avatar'])) {
            self::deleteAvatarFile($avatar);
            $avatar = null;
        }

        $upload = $_FILES['avatar'] ?? null;
        $newFile = null;
        if (!$errors && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            [$newFile, $uploadError] = $this->saveAvatar($upload, $id);
            if ($uploadError) {
                $errors['avatar'] = $uploadError;
            }
        }

        if ($errors) {
            with_old($_POST + ['_form' => 'profile']);
            with_errors($errors);
            redirect('tai-khoan');
        }

        if ($newFile !== null) {
            self::deleteAvatarFile($user['avatar']);
            $avatar = $newFile;
        }
        User::updateProfile($id, $_POST['full_name'], $avatar);
        flash('success', 'Đã cập nhật hồ sơ.');
        redirect('tai-khoan');
    }

    public function changePassword(): void
    {
        $user = $this->requireLogin();
        $profile = User::findById((int)$user['id']);

        // Tài khoản tạo bằng Google/Facebook chưa có mật khẩu: cho đặt luôn, không đòi mật khẩu cũ
        $hasPassword = User::hasPassword($profile);

        $rules = [
            'new_password'          => 'required|min:8|password',
            'password_confirmation' => 'required|same:new_password',
        ];
        if ($hasPassword) {
            $rules = ['current_password' => 'required'] + $rules;
        }
        $v = Validator::make($_POST, $rules, [
            'current_password'      => 'Mật khẩu hiện tại',
            'new_password'          => 'Mật khẩu mới',
            'password_confirmation' => 'Mật khẩu nhập lại',
        ]);
        $errors = $v->errors();

        if ($hasPassword && !isset($errors['current_password']) && !password_verify($_POST['current_password'], $profile['password_hash'])) {
            $errors['current_password'] = 'Mật khẩu hiện tại không đúng.';
        }
        if ($hasPassword && !$errors && $_POST['new_password'] === $_POST['current_password']) {
            $errors['new_password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($errors) {
            with_old(['_form' => 'password']);
            with_errors($errors);
            redirect('tai-khoan');
        }

        User::changePassword((int)$user['id'], $_POST['new_password']);
        flash('success', $hasPassword ? 'Đã đổi mật khẩu.' : 'Đã đặt mật khẩu. Từ nay bạn cũng đăng nhập được bằng email và mật khẩu.');
        redirect('tai-khoan');
    }

    /** Kiểm tra và lưu ảnh đại diện. Trả về [đường dẫn tương đối | null, thông báo lỗi | null] */
    private function saveAvatar(array $file, int $userId): array
    {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'Ảnh quá lớn, tối đa 2 MB.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return [null, 'Không tải được ảnh lên, vui lòng thử lại.'];
        }
        if ($file['size'] > self::AVATAR_MAX_BYTES) {
            return [null, 'Ảnh quá lớn, tối đa 2 MB.'];
        }
        // Đọc loại thật của file, không tin phần đuôi tên file người dùng gửi lên
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::AVATAR_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return [null, 'Chỉ nhận ảnh JPG, PNG hoặc WebP.'];
        }

        $dir = ROOT_PATH . '/public/' . self::AVATAR_DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return [null, 'Không lưu được ảnh trên máy chủ.'];
        }
        $name = $userId . '-' . bin2hex(random_bytes(6)) . '.' . self::AVATAR_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return [null, 'Không lưu được ảnh trên máy chủ.'];
        }
        return [self::AVATAR_DIR . '/' . $name, null];
    }

    private static function deleteAvatarFile(?string $path): void
    {
        // Chỉ xóa file nằm trong thư mục ảnh đại diện
        if ($path && strpos($path, self::AVATAR_DIR . '/') === 0 && basename($path) === substr($path, strlen(self::AVATAR_DIR) + 1)) {
            $file = ROOT_PATH . '/public/' . $path;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
