<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\User;

/**
 * Đăng ký, đăng nhập, đăng xuất — phụ trách: TV2 (feature/tai-khoan)
 * Nhập sai mật khẩu 5 lần thì tạm khóa đăng nhập 15 phút (FR-03, cột failed_attempts và locked_until).
 */
class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('tong-quan');
        }
        $this->view('auth/login', ['pageTitle' => 'Đăng nhập'], 'public');
    }

    public function login(): void
    {
        $v = Validator::make($_POST, [
            'email'    => 'required|email',
            'password' => 'required',
        ], ['email' => 'Email', 'password' => 'Mật khẩu']);

        if ($v->fails()) {
            with_old($_POST);
            with_errors($v->errors());
            redirect('dang-nhap');
        }

        $user = User::findByEmail($_POST['email']);

        // Đang bị tạm khóa vì nhập sai nhiều lần: không kiểm tra mật khẩu nữa (FR-03)
        if ($user && ($minutes = User::minutesLocked($user)) > 0) {
            with_old($_POST);
            flash('danger', "Bạn đã nhập sai mật khẩu quá nhiều lần. Vui lòng thử lại sau $minutes phút.");
            redirect('dang-nhap');
        }

        // Không nói rõ sai email hay sai mật khẩu, để kẻ gian không dò được email nào tồn tại
        // Tài khoản tạo bằng Google/Facebook chưa có mật khẩu (password_hash NULL) nên không thể đăng nhập bằng mật khẩu
        if (!$user || !User::hasPassword($user) || !password_verify($_POST['password'], $user['password_hash'])) {
            $message = 'Email hoặc mật khẩu không đúng. Nếu bạn đăng ký bằng Google hoặc Facebook, hãy dùng nút đăng nhập nhanh bên dưới.';
            if ($user) {
                $left = User::recordFailedLogin($user);
                $message = $left === 0
                    ? 'Bạn đã nhập sai ' . User::MAX_FAILED_ATTEMPTS . ' lần. Đăng nhập bị tạm khóa ' . User::LOCK_MINUTES . ' phút.'
                    : $message . " Bạn còn $left lần thử.";
            }
            with_old($_POST);
            flash('danger', $message);
            redirect('dang-nhap');
        }
        if ((int)$user['is_locked'] === 1) {
            flash('danger', 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            redirect('dang-nhap');
        }
        User::clearFailedLogins((int)$user['id']);

        Auth::login($user);
        flash('success', 'Chào ' . $user['full_name'] . '!');
        redirect($user['role'] === 'admin' ? 'admin' : 'tong-quan');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect('tong-quan');
        }
        $this->view('auth/register', ['pageTitle' => 'Đăng ký'], 'public');
    }

    public function register(): void
    {
        $v = Validator::make($_POST, [
            'full_name'             => 'required|max:100',
            'email'                 => 'required|email|max:191',
            'password'              => 'required|min:8|password',
            'password_confirmation' => 'required|same:password',
        ], [
            'full_name'             => 'Họ tên',
            'email'                 => 'Email',
            'password'              => 'Mật khẩu',
            'password_confirmation' => 'Mật khẩu nhập lại',
        ]);

        $errors = $v->errors();
        if (!isset($errors['email']) && User::emailExists($_POST['email'])) {
            $errors['email'] = 'Email này đã được đăng ký.';
        }
        if ($errors) {
            with_old($_POST);
            with_errors($errors);
            redirect('dang-ky');
        }

        $userId = User::register($_POST['full_name'], $_POST['email'], $_POST['password']);
        Auth::login(['id' => $userId]);
        flash('success', 'Tạo tài khoản thành công. Ví "Tiền mặt" đã được tạo sẵn cho bạn.');
        redirect('tong-quan');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'Bạn đã đăng xuất.');
        redirect('');
    }
}
