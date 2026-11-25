<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\Chat;
use App\Models\Friendship;

/**
 * Nhắn tin giữa bạn bè: chat đôi và nhóm chat. Trình duyệt hỏi tin mới mỗi vài giây (không dùng WebSocket).
 *
 *   GET  /tin-nhan                          danh sách cuộc trò chuyện + chọn bạn để nhắn / tạo nhóm
 *   GET  /tin-nhan/{id}                     mở một cuộc trò chuyện (đánh dấu đã đọc)
 *   POST /tin-nhan/bat-dau                  mở chat đôi với một người bạn (có rồi thì dùng lại)
 *   POST /tin-nhan/nhom                     tạo nhóm chat từ bạn bè (tối thiểu 2 người bạn)
 *   POST /tin-nhan/{id}/gui                 gửi tin (JSON khi gọi bằng fetch, chuyển trang khi gửi form thường)
 *   GET  /tin-nhan/{id}/tin?sau=ID|truoc=ID lấy tin mới hơn hoặc trang tin cũ hơn (JSON)
 *   GET  /tin-nhan/chua-doc                 tổng số tin chưa đọc (JSON, cho số đỏ ở menu)
 *   POST /tin-nhan/{id}/thanh-vien          thêm bạn của mình vào nhóm (thành viên nào cũng thêm được)
 *   POST /tin-nhan/{id}/thanh-vien/{uid}/xoa  mời một người ra khỏi nhóm (chỉ trưởng nhóm)
 *   POST /tin-nhan/{id}/roi                 rời nhóm
 *   POST /tin-nhan/{id}/doi-ten             đổi tên nhóm (chỉ trưởng nhóm)
 * Người ngoài cuộc trò chuyện nhận 404. Chat đôi chỉ gửi được khi hai người còn là bạn bè.
 */
class ChatController extends Controller
{
    private const MAX_PER_MINUTE = 30;

    public function index(): void
    {
        $user = $this->requireLogin();
        $this->renderChat((int)$user['id'], null);
    }

    public function show(int $id): void
    {
        $user = $this->requireLogin();
        $conversation = Chat::findForMember($id, (int)$user['id']);
        if ($conversation === null) {
            $this->notFound();
            exit;
        }
        $this->renderChat((int)$user['id'], $conversation);
    }

    private function renderChat(int $userId, ?array $conversation): void
    {
        $data = [
            'pageTitle'     => 'Tin nhắn',
            'conversations' => Chat::conversationsFor($userId),
            'friends'       => Friendship::friends($userId),
            'userId'        => $userId,
            'active'        => $conversation,
            'scripts'       => ['js/chat.js'],
        ];

        if ($conversation !== null) {
            $messages = Chat::messages((int)$conversation['id']);
            Chat::markRead((int)$conversation['id'], $userId);
            // Danh sách ở cột trái lấy trước khi đánh dấu đã đọc, nên cuộc trò chuyện đang mở vẫn hiện số chưa đọc; xóa số đó đi
            foreach ($data['conversations'] as &$c) {
                if ((int)$c['id'] === (int)$conversation['id']) {
                    $c['unread'] = 0;
                }
            }
            unset($c);

            $members = Chat::members((int)$conversation['id']);
            $memberIds = array_map(fn ($m) => (int)$m['id'], $members);
            $data += [
                'messages' => $messages,
                'hasOlder' => $messages && Chat::hasOlder((int)$conversation['id'], (int)$messages[0]['id']),
                'members'  => $members,
                'addable'  => array_values(array_filter($data['friends'], fn ($f) => !in_array((int)$f['id'], $memberIds, true))),
                'isOwner'  => (int)$conversation['created_by'] === $userId,
                'canSend'  => $this->canSend($conversation, $userId),
            ];
        }
        $this->view('chat/index', $data);
    }

    // ---- Tạo cuộc trò chuyện ----

    public function start(): void
    {
        $user = $this->requireLogin();
        $friendId = (int)($_POST['friend_id'] ?? 0);
        if ($friendId === 0 || !Friendship::areFriends((int)$user['id'], $friendId)) {
            flash('danger', 'Chỉ nhắn tin được với người đã là bạn bè của bạn.');
            redirect('tin-nhan');
        }
        redirect('tin-nhan/' . Chat::startDirect((int)$user['id'], $friendId));
    }

    public function createGroup(): void
    {
        $user = $this->requireLogin();
        $userId = (int)$user['id'];

        $v = Validator::make($_POST, ['name' => 'required|max:100'], ['name' => 'Tên nhóm']);
        $errors = $v->errors();

        $picked = array_values(array_unique(array_map('intval', (array)($_POST['member_ids'] ?? []))));
        $friendIds = array_map(fn ($f) => (int)$f['id'], Friendship::friends($userId));
        $members = array_values(array_intersect($picked, $friendIds)); // chỉ nhận người đang là bạn
        if (count($members) < 2) {
            $errors['member_ids'] = 'Hãy chọn ít nhất 2 người bạn để lập nhóm.';
        }
        if ($errors) {
            with_old($_POST + ['_form' => 'group']);
            with_errors($errors);
            redirect('tin-nhan');
        }

        $id = Chat::createGroup($userId, $_POST['name'], $members);
        flash('success', 'Đã tạo nhóm "' . trim($_POST['name']) . '".');
        redirect('tin-nhan/' . $id);
    }

    // ---- Gửi và nhận tin ----

    public function send(int $id): void
    {
        [$userId, $conversation] = $this->loadConversation($id);

        if (!$this->canSend($conversation, $userId)) {
            $this->sendError($id, 'Hai bạn không còn là bạn bè nên không thể nhắn thêm.', 403);
        }

        $body = trim(str_replace("\r\n", "\n", (string)($_POST['body'] ?? '')));
        if ($body === '') {
            $this->sendError($id, 'Hãy nhập nội dung tin nhắn.', 422);
        }
        if (mb_strlen($body) > Chat::MAX_BODY) {
            $this->sendError($id, 'Tin nhắn tối đa ' . Chat::MAX_BODY . ' ký tự.', 422);
        }
        if (Chat::sentLastMinute($userId) >= self::MAX_PER_MINUTE) {
            $this->sendError($id, 'Bạn gửi quá nhanh, hãy đợi một lát rồi gửi tiếp.', 429);
        }

        $message = Chat::send($id, $userId, $body);
        if (self::wantsJson()) {
            $this->json(['success' => true, 'message' => Chat::toJson($message)], 201);
        }
        redirect('tin-nhan/' . $id);
    }

    /** Tin mới hơn (?sau=ID) hoặc trang tin cũ hơn (?truoc=ID), dạng JSON. Hỏi tin mới cũng đánh dấu đã đọc. */
    public function messages(int $id): void
    {
        [$userId] = $this->loadConversation($id);

        $after = (int)($_GET['sau'] ?? 0);
        $before = (int)($_GET['truoc'] ?? 0);
        $rows = Chat::messages($id, $after, $before);
        if ($after > 0 || ($before === 0 && $after === 0)) {
            Chat::markRead($id, $userId);
        }

        $this->json([
            'success'  => true,
            'messages' => array_map([Chat::class, 'toJson'], $rows),
            'hasOlder' => $before > 0 && $rows && Chat::hasOlder($id, (int)$rows[0]['id']),
        ]);
    }

    public function unread(): void
    {
        $user = $this->requireLogin();
        $this->json(['success' => true, 'count' => Chat::unreadTotal((int)$user['id'])]);
    }

    // ---- Quản lý nhóm ----

    public function addMembers(int $id): void
    {
        [$userId, $conversation] = $this->loadGroup($id);

        $picked = array_map('intval', (array)($_POST['member_ids'] ?? []));
        $friendIds = array_map(fn ($f) => (int)$f['id'], Friendship::friends($userId));
        $add = array_values(array_filter(
            array_intersect($picked, $friendIds),
            fn ($uid) => !Chat::isMember($id, $uid)
        ));
        if (!$add) {
            flash('danger', 'Hãy chọn ít nhất một người bạn chưa có trong nhóm.');
            redirect('tin-nhan/' . $id);
        }

        Chat::addMembers($id, $add);
        flash('success', 'Đã thêm ' . count($add) . ' người vào nhóm.');
        redirect('tin-nhan/' . $id);
    }

    public function removeMember(int $id, int $memberId): void
    {
        [$userId, $conversation] = $this->loadGroup($id);
        $this->requireGroupOwner($conversation, $userId);

        if ($memberId === $userId) {
            flash('danger', 'Muốn ra khỏi nhóm, hãy dùng nút Rời nhóm.');
        } elseif (!Chat::isMember($id, $memberId)) {
            flash('danger', 'Người này không có trong nhóm.');
        } else {
            Chat::removeMember($id, $memberId);
            flash('success', 'Đã mời người này ra khỏi nhóm.');
        }
        redirect('tin-nhan/' . $id);
    }

    public function leave(int $id): void
    {
        [$userId] = $this->loadGroup($id);
        Chat::leave($id, $userId);
        flash('success', 'Bạn đã rời nhóm.');
        redirect('tin-nhan');
    }

    public function rename(int $id): void
    {
        [$userId, $conversation] = $this->loadGroup($id);
        $this->requireGroupOwner($conversation, $userId);

        $v = Validator::make($_POST, ['name' => 'required|max:100'], ['name' => 'Tên nhóm']);
        if ($v->fails()) {
            flash('danger', $v->errors()['name']);
        } else {
            Chat::rename($id, $_POST['name']);
            flash('success', 'Đã đổi tên nhóm.');
        }
        redirect('tin-nhan/' . $id);
    }

    // ---- Hàm dùng chung ----

    /** Lấy cuộc trò chuyện mà người đang đăng nhập là thành viên; không phải thì 404 và dừng */
    private function loadConversation(int $id): array
    {
        $user = $this->requireLogin();
        $conversation = Chat::findForMember($id, (int)$user['id']);
        if ($conversation === null) {
            $this->notFound();
            exit;
        }
        return [(int)$user['id'], $conversation];
    }

    /** Như loadConversation() nhưng bắt buộc là nhóm (chat đôi không có thành viên để quản lý) */
    private function loadGroup(int $id): array
    {
        [$userId, $conversation] = $this->loadConversation($id);
        if ($conversation['type'] !== 'group') {
            $this->notFound();
            exit;
        }
        return [$userId, $conversation];
    }

    private function requireGroupOwner(array $conversation, int $userId): void
    {
        if ((int)$conversation['created_by'] !== $userId) {
            $this->forbidden();
            exit;
        }
    }

    /** Chat đôi: chỉ gửi được khi còn là bạn bè. Nhóm: thành viên nào cũng gửi được. */
    private function canSend(array $conversation, int $userId): bool
    {
        return $conversation['type'] === 'group'
            || ($conversation['other_id'] !== null && Friendship::areFriends($userId, (int)$conversation['other_id']));
    }

    /** Báo lỗi khi gửi tin: JSON cho fetch, thông báo + chuyển trang cho form thường */
    private function sendError(int $id, string $message, int $status): void
    {
        if (self::wantsJson()) {
            $this->json(['success' => false, 'message' => $message], $status);
        }
        flash('danger', $message);
        redirect('tin-nhan/' . $id);
    }
}
