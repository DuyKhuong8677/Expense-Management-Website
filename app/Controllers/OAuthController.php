<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\OAuth;
use App\Models\SocialAccount;
use App\Models\User;

/**
 * Đăng nhập nhanh bằng Google / Facebook (OAuth 2.0).
 *
 *   GET  /dang-nhap/google | /dang-nhap/facebook                  chuyển sang trang đồng ý của nhà cung cấp
 *   GET  /dang-nhap/google/callback | /dang-nhap/facebook/callback  nhà cung cấp chuyển người dùng về đây
 *   GET  /tai-khoan/lien-ket/google | facebook                    (đã đăng nhập) liên kết thêm tài khoản Google/Facebook
 *   POST /tai-khoan/lien-ket/{id}/go                              hủy một liên kết
 *
 * Quy tắc gộp tài khoản (để không ai chiếm được tài khoản của người khác bằng email):
 *   - Đã liên kết rồi: đăng nhập vào tài khoản đó.
 *   - Chưa liên kết, email trùng tài khoản có sẵn: chỉ tự gộp khi Google báo email đã xác minh.
 *     Facebook không báo xác minh nên người dùng phải đăng nhập bằng mật khẩu rồi liên kết ở trang Tài khoản.
 *   - Email chưa có trong hệ thống: tạo tài khoản mới (chưa có mật khẩu) kèm ví "Tiền mặt".
 * Tham số state ngẫu nhiên lưu trong session, dùng một lần, hết hạn sau 10 phút (chống giả mạo yêu cầu).
 */
class OAuthController extends Controller
{
    private const STATE_TTL = 600;

    public function googleStart(): void { $this->start('google', false); }
    public function facebookStart(): void { $this->start('facebook', false); }
    public function googleLink(): void { $this->requireLogin(); $this->start('google', true); }
    public function facebookLink(): void { $this->requireLogin(); $this->start('facebook', true); }
    public function googleCallback(): void { $this->callback('google'); }
    public function facebookCallback(): void { $this->callback('facebook'); }

    private function start(string $provider, bool $link): void
    {
        $back = $link ? 'tai-khoan' : 'dang-nhap';
        if (!OAuth::isConfigured($provider)) {
            flash('warning', 'Đăng nhập bằng ' . OAuth::PROVIDERS[$provider] . ' chưa được cấu hình. Xem hướng dẫn trong docs/HUONG-DAN-CHAY.md (mục Đăng nhập bằng Google, Facebook).');
            redirect($back);
        }

        $state = bin2hex(random_bytes(24));
        $_SESSION['oauth'] = ['provider' => $provider, 'state' => $state, 'link' => $link, 'expires' => time() + self::STATE_TTL];
        header('Location: ' . OAuth::authorizeUrl($provider, $state));
        exit;
    }

    private function callback(string $provider): void
    {
        $saved = $_SESSION['oauth'] ?? null;
        unset($_SESSION['oauth']); // state chỉ dùng một lần
        $link = !empty($saved['link']);
        $back = $link ? 'tai-khoan' : 'dang-nhap';

        // Người dùng bấm "Hủy" hoặc từ chối ở trang của Google/Facebook
        if (isset($_GET['error'])) {
            flash('info', 'Bạn đã hủy đăng nhập bằng ' . OAuth::PROVIDERS[$provider] . '.');
            redirect($back);
        }

        $state = (string)($_GET['state'] ?? '');
        $valid = is_array($saved)
            && ($saved['provider'] ?? '') === $provider
            && $state !== ''
            && hash_equals((string)$saved['state'], $state)
            && time() <= (int)$saved['expires'];
        $code = (string)($_GET['code'] ?? '');
        if (!$valid || $code === '') {
            flash('danger', 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect($back);
        }

        try {
            $profile = OAuth::fetchProfile($provider, $code);
        } catch (\Throwable $e) {
            error_log('[OAuth ' . $provider . '] ' . $e->getMessage());
            flash('danger', 'Không kết nối được với ' . OAuth::PROVIDERS[$provider] . '. Vui lòng thử lại sau.');
            redirect($back);
        }

        $link ? $this->linkToCurrentUser($provider, $profile) : $this->loginWith($provider, $profile);
    }

    /** Liên kết tài khoản Google/Facebook vào người đang đăng nhập */
    private function linkToCurrentUser(string $provider, array $profile): void
    {
        $user = $this->requireLogin();
        $existing = SocialAccount::find($provider, $profile['id']);
        if ($existing && (int)$existing['user_id'] !== (int)$user['id']) {
            flash('danger', 'Tài khoản ' . OAuth::PROVIDERS[$provider] . ' này đã được liên kết với một tài khoản Lumi khác.');
        } elseif ($existing) {
            flash('info', 'Tài khoản ' . OAuth::PROVIDERS[$provider] . ' này đã được liên kết với bạn rồi.');
        } elseif ($this->hasLinkFor((int)$user['id'], $provider)) {
            flash('danger', 'Bạn đã liên kết một tài khoản ' . OAuth::PROVIDERS[$provider] . ' khác. Hãy hủy liên kết cũ trước.');
        } else {
            SocialAccount::link((int)$user['id'], $provider, $profile['id'], $profile['email']);
            flash('success', 'Đã liên kết tài khoản ' . OAuth::PROVIDERS[$provider] . '. Từ nay bạn có thể đăng nhập bằng nút ' . OAuth::PROVIDERS[$provider] . '.');
        }
        redirect('tai-khoan');
    }

    private function hasLinkFor(int $userId, string $provider): bool
    {
        foreach (SocialAccount::forUser($userId) as $s) {
            if ($s['provider'] === $provider) {
                return true;
            }
        }
        return false;
    }

    /** Đăng nhập (hoặc tạo tài khoản) từ thông tin Google/Facebook */
    private function loginWith(string $provider, array $profile): void
    {
        $label = OAuth::PROVIDERS[$provider];
        $linked = SocialAccount::find($provider, $profile['id']);

        if ($linked) {
            $user = User::findById((int)$linked['user_id']);
            $isNew = false;
        } else {
            if ($profile['email'] === null) {
                flash('danger', $label . ' không cung cấp email cho Lumi. Hãy cho phép chia sẻ email, hoặc đăng ký bằng email thường.');
                redirect('dang-nhap');
            }
            $user = User::findByEmail($profile['email']);
            if ($user) {
                // Email đã có tài khoản: chỉ tự gộp khi nhà cung cấp xác nhận email thuộc về người đăng nhập
                if (!$profile['email_verified']) {
                    flash('warning', 'Email ' . $profile['email'] . ' đã có tài khoản Lumi. Hãy đăng nhập bằng mật khẩu, rồi liên kết ' . $label . ' ở trang Tài khoản để lần sau đăng nhập nhanh.');
                    redirect('dang-nhap');
                }
                SocialAccount::link((int)$user['id'], $provider, $profile['id'], $profile['email']);
                $isNew = false;
            } else {
                $userId = User::registerSocial($profile['name'], $profile['email']);
                SocialAccount::link($userId, $provider, $profile['id'], $profile['email']);
                $user = User::findById($userId);
                $isNew = true;
            }
        }

        if ($user === null) {
            flash('danger', 'Không tìm thấy tài khoản. Vui lòng thử lại.');
            redirect('dang-nhap');
        }
        if ((int)$user['is_locked'] === 1) {
            flash('danger', 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            redirect('dang-nhap');
        }

        User::clearFailedLogins((int)$user['id']);
        Auth::login($user);
        flash('success', $isNew
            ? 'Chào ' . $user['full_name'] . '! Tài khoản đã được tạo bằng ' . $label . ', ví "Tiền mặt" có sẵn cho bạn.'
            : 'Chào ' . $user['full_name'] . '!');
        redirect($user['role'] === 'admin' ? 'admin' : 'tong-quan');
    }

    public function unlink(int $id): void
    {
        $user = $this->requireLogin();
        $profile = User::findById((int)$user['id']);
        $links = SocialAccount::forUser((int)$user['id']);

        // Không để người dùng tự khóa mình ngoài tài khoản: phải còn mật khẩu hoặc một liên kết khác
        if (!User::hasPassword($profile) && count($links) <= 1) {
            flash('danger', 'Hãy đặt mật khẩu trước khi hủy liên kết cuối cùng, nếu không bạn sẽ không đăng nhập lại được.');
        } elseif (SocialAccount::unlink($id, (int)$user['id'])) {
            flash('success', 'Đã hủy liên kết.');
        } else {
            flash('danger', 'Không tìm thấy liên kết này.');
        }
        redirect('tai-khoan');
    }
}
