<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Friendship;
use App\Models\Trip;

/**
 * Thông báo: lời mời kết bạn, lời mời vào chuyến và khoản trả tiền chờ xác nhận đang chờ người này trả lời.
 *
 *   GET /thong-bao    các nút gửi tới FriendController và TripController
 * Số đỏ trên chuông ở header là tổng ba loại này (hàm notification_count() trong helpers.php).
 */
class NotificationController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $userId = (int)$user['id'];
        $this->view('notifications/index', [
            'pageTitle'   => 'Thông báo',
            'friendReqs'  => Friendship::incoming($userId),
            'tripInvites' => Trip::invitationsFor($userId),
            'repayments'  => Trip::pendingRepaymentsFor($userId),
        ]);
    }
}
