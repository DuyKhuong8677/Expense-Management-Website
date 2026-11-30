<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\Friendship;

/**
 * Bạn bè — kết bạn bằng email.
 *
 *   GET  /ban-be                 danh sách bạn, lời mời đến, lời mời đã gửi
 *   POST /ban-be                 gửi lời mời theo email (người kia đã mời mình trước thì kết bạn luôn)
 *   POST /ban-be/{id}/dong-y     chấp nhận lời mời gửi đến mình
 *   POST /ban-be/{id}/xoa        từ chối lời mời đến, hủy lời mời đã gửi hoặc hủy kết bạn
 * Trường ẩn "back" (ban-be hoặc thong-bao) cho biết sau khi xử lý thì quay về trang nào.
 */
class FriendController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $userId = (int)$user['id'];
        $this->view('friends/index', [
            'pageTitle' => 'Bạn bè',
            'friends'   => Friendship::friends($userId),
            'incoming'  => Friendship::incoming($userId),
            'outgoing'  => Friendship::outgoing($userId),
        ]);
    }

    public function invite(): void
    {
        $user = $this->requireLogin();

        $v = Validator::make($_POST, ['email' => 'required|email|max:191'], ['email' => 'Email']);
        if ($v->fails()) {
            with_old($_POST + ['_form' => 'friend']);
            with_errors($v->errors());
            redirect('ban-be');
        }

        $result = Friendship::invite((int)$user['id'], $_POST['email']);
        $errors = [
            'not_found' => 'Không tìm thấy tài khoản nào với email này.',
            'self'      => 'Bạn không thể kết bạn với chính mình.',
            'already'   => 'Hai bạn đã là bạn bè rồi.',
            'pending'   => 'Bạn đã gửi lời mời cho người này, đang chờ họ trả lời.',
        ];
        if (isset($errors[$result])) {
            with_old($_POST + ['_form' => 'friend']);
            with_errors(['email' => $errors[$result]]);
            redirect('ban-be');
        }

        flash('success', $result === 'accepted'
            ? 'Người này đã mời bạn từ trước nên hai bạn trở thành bạn bè luôn.'
            : 'Đã gửi lời mời kết bạn.');
        redirect('ban-be');
    }

    public function accept(int $id): void
    {
        $user = $this->requireLogin();
        if (Friendship::accept($id, (int)$user['id'])) {
            flash('success', 'Hai bạn đã trở thành bạn bè.');
        } else {
            flash('danger', 'Lời mời không còn hiệu lực.');
        }
        redirect($this->backPath());
    }

    public function remove(int $id): void
    {
        $user = $this->requireLogin();
        if (Friendship::remove($id, (int)$user['id'])) {
            flash('success', 'Đã cập nhật danh sách bạn bè.');
        } else {
            flash('danger', 'Không tìm thấy lời mời hoặc quan hệ bạn bè này.');
        }
        redirect($this->backPath());
    }

    /** Trang quay về sau khi xử lý, chỉ nhận hai giá trị hợp lệ để tránh chuyển hướng tùy ý */
    private function backPath(): string
    {
        return ($_POST['back'] ?? '') === 'thong-bao' ? 'thong-bao' : 'ban-be';
    }
}
