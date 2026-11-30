<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\Friendship;
use App\Models\Trip;
use App\Models\User;

/**
 * Chuyến đi nhóm: quỹ chung, ghi ai trả, chia tiền, chốt chuyến.
 *
 *   GET  /chuyen-di                           danh sách chuyến của mình + form tạo chuyến
 *   POST /chuyen-di                           tạo chuyến (người tạo là trưởng đoàn)
 *   GET  /chuyen-di/{id}                      chi tiết: tổng kết, chia tiền, khoản chi, góp quỹ, thành viên
 *   POST /chuyen-di/{id}/thanh-vien           thêm bạn bè (vào luôn) hoặc mời bằng email (chờ đồng ý)
 *   POST /chuyen-di/{id}/gop-quy              ghi một lần góp quỹ
 *   POST /chuyen-di/{id}/khoan-chi            ghi khoản chi, chia đều cho những người được tick
 *   POST /chuyen-di/{id}/chot                 chốt chuyến: ghi phần chịu vào chi tiêu cá nhân (chỉ trưởng đoàn)
 *   POST /chuyen-di/{id}/xoa                  xóa chuyến chưa chốt (chỉ trưởng đoàn)
 *   POST /chuyen-di/thanh-vien/{id}/xoa       bỏ thành viên hoặc hủy lời mời (chỉ trưởng đoàn)
 *   POST /chuyen-di/khoan-chi/{id}/xoa        xóa khoản chi (người ghi hoặc trưởng đoàn)
 *   POST /chuyen-di/gop-quy/{id}/xoa          xóa lần góp quỹ (người ghi hoặc trưởng đoàn)
 *   POST /chuyen-di/loi-moi/{id}/dong-y|tu-choi   trả lời lời mời vào chuyến (id là dòng trip_members)
 *   POST /chuyen-di/{id}/tra-tien             ghi "Tôi đã trả cho ..." (chờ xác nhận) hoặc "Tôi đã nhận từ ..."
 *   POST /chuyen-di/tra-tien/{id}/xac-nhan    người nhận xác nhận đã nhận tiền
 *   POST /chuyen-di/tra-tien/{id}/xoa         hủy / báo chưa nhận được một lần trả tiền
 *
 * Người ngoài chuyến (hoặc mới được mời, chưa đồng ý) xem chuyến sẽ nhận 404.
 * Chuyến đã chốt chỉ xem, mọi thao tác ghi đều bị chặn, trừ việc trả tiền lại cho nhau.
 */
class TripController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $this->view('trips/index', [
            'pageTitle' => 'Chuyến đi',
            'trips'     => Trip::forUser((int)$user['id']),
        ]);
    }

    public function store(): void
    {
        $user = $this->requireLogin();

        $v = Validator::make($_POST, [
            'name'       => 'required|max:150',
            'start_date' => 'required|date',
            'end_date'   => 'date',
        ], ['name' => 'Tên chuyến đi', 'start_date' => 'Ngày đi', 'end_date' => 'Ngày về']);
        $errors = $v->errors();

        $end = trim($_POST['end_date'] ?? '');
        if (!$errors && $end !== '' && $end < $_POST['start_date']) {
            $errors['end_date'] = 'Ngày về phải bằng hoặc sau ngày đi.';
        }
        if ($errors) {
            with_old($_POST + ['_form' => 'trip']);
            with_errors($errors);
            redirect('chuyen-di');
        }

        $tripId = Trip::create((int)$user['id'], $_POST['name'], $_POST['start_date'], $end !== '' ? $end : null);
        flash('success', 'Đã tạo chuyến "' . trim($_POST['name']) . '". Hãy thêm bạn bè vào chuyến.');
        redirect('chuyen-di/' . $tripId);
    }

    public function show(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);

        $members = Trip::members($id);
        $contributions = Trip::contributions($id);
        $expenses = Trip::expenses($id);
        $repayments = Trip::repayments($id);
        $summary = Trip::summary($trip, $members, $contributions, $expenses, $repayments);

        // Bạn bè chưa có trong chuyến (kể cả đang chờ đồng ý) để chọn thêm
        $memberIds = array_map('intval', array_column($members, 'user_id'));
        $addable = array_values(array_filter(
            Friendship::friends($userId),
            fn ($f) => !in_array((int)$f['id'], $memberIds, true)
        ));

        $this->view('trips/show', [
            'pageTitle'     => $trip['name'],
            'trip'          => $trip,
            'userId'        => $userId,
            'isOwner'       => (int)$trip['owner_id'] === $userId,
            'members'       => $members,
            'contributions' => $contributions,
            'expenses'      => $expenses,
            'repayments'    => $repayments,
            'summary'       => $summary,
            'addable'       => $addable,
            'scripts'       => ['js/trips.js'],
        ]);
    }

    // ---- Thành viên ----

    public function addMember(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);
        $this->requireOpen($trip);

        $email = trim($_POST['email'] ?? '');
        $friendId = (int)($_POST['friend_id'] ?? 0);
        if ($email === '' && $friendId === 0) {
            $this->fail($id, 'member', ['email' => 'Hãy chọn một người bạn hoặc nhập email.']);
        }

        // Chọn từ danh sách bạn bè: vào chuyến ngay
        if ($email === '') {
            if (!Friendship::areFriends($userId, $friendId) || Trip::memberOf($id, $friendId)) {
                $this->fail($id, 'member', ['friend_id' => 'Người này không thể thêm vào chuyến.']);
            }
            Trip::addMember($id, $friendId, 'joined', $userId);
            flash('success', 'Đã thêm bạn vào chuyến.');
            redirect('chuyen-di/' . $id);
        }

        // Nhập email: bạn bè vào luôn, người lạ nhận lời mời và phải đồng ý ở Thông báo
        $v = Validator::make($_POST, ['email' => 'email|max:191'], ['email' => 'Email']);
        if ($v->fails()) {
            $this->fail($id, 'member', $v->errors());
        }
        $target = User::findByEmail($email);
        if (!$target || (int)$target['is_locked'] === 1) {
            $this->fail($id, 'member', ['email' => 'Không tìm thấy tài khoản nào với email này.']);
        }
        $targetId = (int)$target['id'];
        $existing = Trip::memberOf($id, $targetId);
        if ($existing) {
            $this->fail($id, 'member', ['email' => $existing['status'] === 'joined'
                ? 'Người này đã ở trong chuyến.'
                : 'Người này đã được mời, đang chờ đồng ý.']);
        }

        if (Friendship::areFriends($userId, $targetId)) {
            Trip::addMember($id, $targetId, 'joined', $userId);
            flash('success', $target['full_name'] . ' đã được thêm vào chuyến.');
        } else {
            Trip::addMember($id, $targetId, 'invited', $userId);
            flash('success', 'Đã gửi lời mời tới ' . $target['full_name'] . '. Họ cần đồng ý ở trang Thông báo để vào chuyến.');
        }
        redirect('chuyen-di/' . $id);
    }

    public function removeMember(int $memberId): void
    {
        $member = Trip::findMember($memberId);
        if ($member === null) {
            $this->requireLogin();
            $this->notFound();
            exit;
        }
        [$userId, $trip] = $this->loadTrip((int)$member['trip_id']);
        $this->requireOwner($trip, $userId);
        $this->requireOpen($trip);

        if ((int)$member['user_id'] === (int)$trip['owner_id']) {
            flash('danger', 'Không thể bỏ trưởng đoàn khỏi chuyến.');
        } elseif ($member['status'] === 'joined' && Trip::hasMoney((int)$trip['id'], (int)$member['user_id'])) {
            flash('danger', 'Người này đã có góp quỹ hoặc khoản chi liên quan nên không bỏ được. Hãy xóa các khoản đó trước.');
        } else {
            Trip::removeMember($memberId);
            flash('success', $member['status'] === 'joined' ? 'Đã bỏ thành viên khỏi chuyến.' : 'Đã hủy lời mời.');
        }
        redirect('chuyen-di/' . $trip['id']);
    }

    // ---- Lời mời vào chuyến ----

    public function acceptInvite(int $memberId): void
    {
        $user = $this->requireLogin();
        $tripId = Trip::acceptInvitation($memberId, (int)$user['id']);
        if ($tripId === null) {
            flash('danger', 'Lời mời không còn hiệu lực.');
            redirect('thong-bao');
        }
        flash('success', 'Bạn đã tham gia chuyến đi.');
        redirect('chuyen-di/' . $tripId);
    }

    public function declineInvite(int $memberId): void
    {
        $user = $this->requireLogin();
        if (Trip::declineInvitation($memberId, (int)$user['id'])) {
            flash('success', 'Đã từ chối lời mời.');
        } else {
            flash('danger', 'Lời mời không còn hiệu lực.');
        }
        redirect('thong-bao');
    }

    // ---- Góp quỹ ----

    public function addContribution(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);
        $this->requireOpen($trip);
        $joined = $this->joinedIds($id);

        $v = Validator::make($_POST, [
            'user_id' => 'required|int',
            'amount'  => 'required|money',
            'note'    => 'max:150',
        ], ['user_id' => 'Người góp', 'amount' => 'Số tiền', 'note' => 'Ghi chú']);
        $errors = $v->errors();
        if (!isset($errors['user_id']) && !in_array((int)$_POST['user_id'], $joined, true)) {
            $errors['user_id'] = 'Người góp phải là thành viên của chuyến.';
        }
        if ($errors) {
            $this->fail($id, 'contribution', $errors);
        }

        if (!Trip::addContribution($id, (int)$_POST['user_id'], Validator::toMoney($_POST['amount']), $_POST['note'] ?? null, $userId)) {
            $this->closedMessage($id);
        }
        flash('success', 'Đã ghi khoản góp quỹ ' . money(Validator::toMoney($_POST['amount'])) . '.');
        redirect('chuyen-di/' . $id);
    }

    public function deleteContribution(int $contributionId): void
    {
        $row = Trip::findContribution($contributionId);
        if ($row === null) {
            $this->requireLogin();
            $this->notFound();
            exit;
        }
        [$userId, $trip] = $this->loadTrip((int)$row['trip_id']);
        $this->requireOpen($trip);
        if ((int)$row['created_by'] !== $userId && (int)$trip['owner_id'] !== $userId) {
            $this->forbidden();
            exit;
        }
        Trip::deleteContribution($contributionId);
        flash('success', 'Đã xóa khoản góp quỹ.');
        redirect('chuyen-di/' . $trip['id']);
    }

    // ---- Khoản chi ----

    public function addExpense(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);
        $this->requireOpen($trip);
        $joined = $this->joinedIds($id); // theo thứ tự thành viên: người đầu tiên nhận phần lẻ

        $v = Validator::make($_POST, [
            'note'       => 'required|max:150',
            'amount'     => 'required|money',
            'spent_date' => 'required|date|not_future',
        ], ['note' => 'Nội dung', 'amount' => 'Số tiền', 'spent_date' => 'Ngày']);
        $errors = $v->errors();

        // Ai trả: "fund" = quỹ chung, hoặc id một thành viên tự trả
        $paidRaw = (string)($_POST['paid_by'] ?? '');
        $paidBy = null;
        if ($paidRaw === 'fund') {
            $paidBy = null;
        } elseif (ctype_digit($paidRaw) && in_array((int)$paidRaw, $joined, true)) {
            $paidBy = (int)$paidRaw;
        } else {
            $errors['paid_by'] = 'Hãy chọn người trả.';
        }

        // Những người cùng chịu: chỉ nhận thành viên đã tham gia, giữ thứ tự thành viên
        $picked = array_map('intval', (array)($_POST['shares'] ?? []));
        $shareIds = array_values(array_filter($joined, fn ($uid) => in_array($uid, $picked, true)));
        if (!$shareIds) {
            $errors['shares'] = 'Hãy chọn ít nhất một người cùng chịu.';
        }
        if ($errors) {
            $this->fail($id, 'expense', $errors);
        }

        $amount = Validator::toMoney($_POST['amount']);
        if (!Trip::addExpense($id, $paidBy, $amount, $_POST['note'], $_POST['spent_date'], $userId, $shareIds)) {
            $this->closedMessage($id);
        }
        flash('success', 'Đã ghi khoản chi ' . money($amount) . ', chia cho ' . count($shareIds) . ' người.');
        redirect('chuyen-di/' . $id);
    }

    public function deleteExpense(int $expenseId): void
    {
        $row = Trip::findExpense($expenseId);
        if ($row === null) {
            $this->requireLogin();
            $this->notFound();
            exit;
        }
        [$userId, $trip] = $this->loadTrip((int)$row['trip_id']);
        $this->requireOpen($trip);
        if ((int)$row['created_by'] !== $userId && (int)$trip['owner_id'] !== $userId) {
            $this->forbidden();
            exit;
        }
        Trip::deleteExpense($expenseId);
        flash('success', 'Đã xóa khoản chi.');
        redirect('chuyen-di/' . $trip['id']);
    }

    // ---- Trả tiền lại ----

    /**
     * Ghi một lần trả tiền lại giữa mình và một thành viên khác. Vẫn ghi được sau khi chuyến đã chốt.
     *   huong = tra   "Tôi đã trả cho ..."  → chờ người nhận xác nhận
     *   huong = nhan  "Tôi đã nhận từ ..."  → tính ngay (chính người nhận ghi)
     */
    public function addRepayment(int $id): void
    {
        [$userId] = $this->loadTrip($id);
        $joined = $this->joinedIds($id);

        $v = Validator::make($_POST, [
            'huong'      => 'required|in:tra,nhan',
            'partner_id' => 'required|int',
            'amount'     => 'required|money',
            'note'       => 'max:150',
        ], ['huong' => 'Loại', 'partner_id' => 'Người', 'amount' => 'Số tiền', 'note' => 'Ghi chú']);
        $errors = $v->errors();
        $partnerId = (int)($_POST['partner_id'] ?? 0);
        if (!isset($errors['partner_id']) && ($partnerId === $userId || !in_array($partnerId, $joined, true))) {
            $errors['partner_id'] = 'Hãy chọn một thành viên khác trong chuyến.';
        }
        if ($errors) {
            $this->fail($id, 'repayment', $errors);
        }

        $amount = Validator::toMoney($_POST['amount']);
        $iPaid = $_POST['huong'] === 'tra';
        Trip::addRepayment(
            $id,
            $iPaid ? $userId : $partnerId,
            $iPaid ? $partnerId : $userId,
            $amount,
            $_POST['note'] ?? null,
            $userId,
            !$iPaid
        );
        flash('success', $iPaid
            ? 'Đã ghi bạn trả ' . money($amount) . '. Khoản này được tính khi người nhận bấm Xác nhận.'
            : 'Đã ghi bạn nhận ' . money($amount) . '.');
        redirect('chuyen-di/' . $id);
    }

    /** Người nhận xác nhận đã nhận tiền (từ trang chuyến hoặc trang Thông báo) */
    public function confirmRepayment(int $repaymentId): void
    {
        [$userId, $trip, $row] = $this->loadRepayment($repaymentId);
        if ((int)$row['to_user'] !== $userId) {
            $this->forbidden();
            exit;
        }
        if (Trip::confirmRepayment($repaymentId, $userId)) {
            flash('success', 'Đã xác nhận nhận ' . money((int)$row['amount']) . '.');
        } else {
            flash('info', 'Khoản này đã được xác nhận rồi.');
        }
        $this->backFromRepayment((int)$trip['id']);
    }

    /**
     * Xóa một lần trả tiền lại.
     *   Đang chờ:      người trả hủy, hoặc người nhận từ chối ("Chưa nhận được").
     *   Đã xác nhận:   chỉ người nhận được hủy (vì người nhận là người đã xác nhận).
     */
    public function deleteRepayment(int $repaymentId): void
    {
        [$userId, $trip, $row] = $this->loadRepayment($repaymentId);
        $isReceiver = (int)$row['to_user'] === $userId;
        $isPayer = (int)$row['from_user'] === $userId;
        $allowed = $row['status'] === 'pending' ? ($isReceiver || $isPayer) : $isReceiver;
        if (!$allowed) {
            $this->forbidden();
            exit;
        }
        Trip::deleteRepayment($repaymentId);
        flash('success', $row['status'] === 'pending' && $isReceiver && !$isPayer
            ? 'Đã báo chưa nhận được khoản ' . money((int)$row['amount']) . '.'
            : 'Đã xóa khoản trả tiền.');
        $this->backFromRepayment((int)$trip['id']);
    }

    /** Lấy dòng trả tiền và chuyến của nó (người xem phải là thành viên), không có thì 404 */
    private function loadRepayment(int $repaymentId): array
    {
        $row = Trip::findRepayment($repaymentId);
        if ($row === null) {
            $this->requireLogin();
            $this->notFound();
            exit;
        }
        [$userId, $trip] = $this->loadTrip((int)$row['trip_id']);
        return [$userId, $trip, $row];
    }

    /** Bấm từ trang Thông báo thì quay lại Thông báo, còn lại về trang chuyến */
    private function backFromRepayment(int $tripId): void
    {
        redirect(($_POST['back'] ?? '') === 'thong-bao' ? 'thong-bao' : 'chuyen-di/' . $tripId);
    }

    // ---- Chốt và xóa chuyến ----

    public function settle(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);
        $this->requireOwner($trip, $userId);
        $this->requireOpen($trip);

        $result = Trip::settle($id);
        if ($result === 'no_expense') {
            flash('danger', 'Chuyến cần có ít nhất một khoản chi mới chốt được.');
        } elseif ($result === 'settled') {
            flash('danger', 'Chuyến này đã được chốt.');
        } else {
            flash('success', 'Đã chốt chuyến. Phần chi của từng người đã được ghi vào Giao dịch (danh mục Du lịch): ' . $result . ' giao dịch.');
        }
        redirect('chuyen-di/' . $id);
    }

    public function destroy(int $id): void
    {
        [$userId, $trip] = $this->loadTrip($id);
        $this->requireOwner($trip, $userId);
        $this->requireOpen($trip);

        Trip::delete($id);
        flash('success', 'Đã xóa chuyến "' . $trip['name'] . '".');
        redirect('chuyen-di');
    }

    // ---- Hàm dùng chung ----

    /** Lấy chuyến mà người đang đăng nhập là thành viên; không phải thì trả 404 và dừng */
    private function loadTrip(int $id): array
    {
        $user = $this->requireLogin();
        $trip = Trip::findForMember($id, (int)$user['id']);
        if ($trip === null) {
            $this->notFound();
            exit;
        }
        return [(int)$user['id'], $trip];
    }

    private function requireOpen(array $trip): void
    {
        if ($trip['status'] !== 'open') {
            flash('danger', 'Chuyến đã chốt, chỉ xem được.');
            redirect('chuyen-di/' . $trip['id']);
        }
    }

    private function requireOwner(array $trip, int $userId): void
    {
        if ((int)$trip['owner_id'] !== $userId) {
            $this->forbidden();
            exit;
        }
    }

    /** Hàm ghi trả false khi chuyến vừa được chốt ở nơi khác */
    private function closedMessage(int $tripId): void
    {
        flash('danger', 'Chuyến đã chốt, chỉ xem được.');
        redirect('chuyen-di/' . $tripId);
    }

    /** id các thành viên đã tham gia, theo thứ tự trong chuyến */
    private function joinedIds(int $tripId): array
    {
        $ids = [];
        foreach (Trip::members($tripId) as $m) {
            if ($m['status'] === 'joined') {
                $ids[] = (int)$m['user_id'];
            }
        }
        return $ids;
    }

    /** Lưu lỗi và dữ liệu vừa nhập (kèm _form để hiện lỗi đúng form) rồi quay lại trang chuyến */
    private function fail(int $tripId, string $form, array $errors): void
    {
        with_old($_POST + ['_form' => $form]);
        with_errors($errors);
        redirect('chuyen-di/' . $tripId);
    }
}
