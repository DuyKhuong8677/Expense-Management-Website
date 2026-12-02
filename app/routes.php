<?php
/**
 * Danh sách đường dẫn của website. Mỗi thành viên thêm route của module mình vào đúng khối.
 * Đường dẫn tiếng Việt không dấu để thân thiện SEO và dễ nhớ.
 *
 * @var App\Core\Router $router
 */

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BudgetController;
use App\Controllers\ChatController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\FriendController;
use App\Controllers\HomeController;
use App\Controllers\NotificationController;
use App\Controllers\OAuthController;
use App\Controllers\ReportController;
use App\Controllers\TransactionController;
use App\Controllers\TripController;
use App\Controllers\WalletController;

// ---- Trang công khai (TV6) ----
$router->get('/', [HomeController::class, 'index']);
$router->get('/huong-dan', [HomeController::class, 'guide']);
$router->get('/chinh-sach-bao-mat', [HomeController::class, 'privacy']);
$router->get('/lien-he', [HomeController::class, 'contact']);
$router->post('/lien-he', [HomeController::class, 'sendContact']);
$router->get('/robots.txt', [HomeController::class, 'robots']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);

// ---- Tài khoản (TV2) ----
$router->get('/dang-nhap', [AuthController::class, 'showLogin']);
$router->post('/dang-nhap', [AuthController::class, 'login']);
$router->get('/dang-ky', [AuthController::class, 'showRegister']);
$router->post('/dang-ky', [AuthController::class, 'register']);
$router->post('/dang-xuat', [AuthController::class, 'logout']);
$router->get('/dang-nhap/google', [OAuthController::class, 'googleStart']);
$router->get('/dang-nhap/google/callback', [OAuthController::class, 'googleCallback']);
$router->get('/tai-khoan/lien-ket/google', [OAuthController::class, 'googleLink']);
$router->post('/tai-khoan/lien-ket/{id}/go', [OAuthController::class, 'unlink']);
$router->get('/tai-khoan', [AccountController::class, 'index']);
$router->post('/tai-khoan', [AccountController::class, 'update']);
$router->post('/tai-khoan/mat-khau', [AccountController::class, 'changePassword']);

// ---- Tổng quan và báo cáo (TV5) ----
$router->get('/tong-quan', [DashboardController::class, 'index']);
$router->get('/bao-cao', [ReportController::class, 'index']);

// ---- Giao dịch (TV3) ----
$router->get('/giao-dich', [TransactionController::class, 'index']);
$router->get('/giao-dich/xuat-csv', [TransactionController::class, 'export']);
$router->post('/giao-dich', [TransactionController::class, 'store']);
$router->get('/giao-dich/{id}', [TransactionController::class, 'show']);
$router->post('/giao-dich/{id}/sua', [TransactionController::class, 'update']);
$router->post('/giao-dich/{id}/xoa', [TransactionController::class, 'destroy']);

// ---- Ví, danh mục, ngân sách (TV4) ----
$router->get('/vi', [WalletController::class, 'index']);
$router->post('/vi', [WalletController::class, 'store']);
$router->post('/vi/{id}/sua', [WalletController::class, 'update']);
$router->post('/vi/{id}/an', [WalletController::class, 'hide']);
$router->post('/vi/chuyen-tien', [WalletController::class, 'transfer']);
$router->post('/vi/chuyen-tien/{id}/xoa', [WalletController::class, 'destroyTransfer']);
$router->post('/ngan-sach/sao-chep', [BudgetController::class, 'copyPrevious']);
$router->post('/vi/{id}/hien', [WalletController::class, 'unhide']);
$router->post('/vi/{id}/xoa', [WalletController::class, 'destroy']);
$router->get('/danh-muc', [CategoryController::class, 'index']);
$router->post('/danh-muc', [CategoryController::class, 'store']);
$router->post('/danh-muc/{id}/sua', [CategoryController::class, 'update']);
$router->post('/danh-muc/{id}/xoa', [CategoryController::class, 'destroy']);
$router->get('/ngan-sach', [BudgetController::class, 'index']);
$router->post('/ngan-sach', [BudgetController::class, 'store']);
$router->post('/ngan-sach/{id}/xoa', [BudgetController::class, 'destroy']);

// ---- Quản trị (TV2) ----
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/nguoi-dung', [AdminController::class, 'users']);
$router->post('/admin/nguoi-dung/{id}/khoa', [AdminController::class, 'toggleLock']);
$router->get('/admin/danh-muc', [AdminController::class, 'categories']);
$router->post('/admin/danh-muc', [AdminController::class, 'storeCategory']);
$router->post('/admin/danh-muc/{id}/sua', [AdminController::class, 'updateCategory']);
$router->post('/admin/danh-muc/{id}/an', [AdminController::class, 'toggleCategory']);
$router->get('/admin/gop-y', [AdminController::class, 'feedbacks']);
$router->post('/admin/gop-y/{id}/trang-thai', [AdminController::class, 'setFeedbackStatus']);

// ---- Bạn bè, thông báo, chuyến đi nhóm ----
$router->get('/ban-be', [FriendController::class, 'index']);
$router->post('/ban-be', [FriendController::class, 'invite']);
$router->post('/ban-be/{id}/dong-y', [FriendController::class, 'accept']);
$router->post('/ban-be/{id}/xoa', [FriendController::class, 'remove']);
$router->get('/thong-bao', [NotificationController::class, 'index']);
$router->get('/chuyen-di', [TripController::class, 'index']);
$router->post('/chuyen-di', [TripController::class, 'store']);
$router->get('/chuyen-di/{id}', [TripController::class, 'show']);
$router->post('/chuyen-di/{id}/thanh-vien', [TripController::class, 'addMember']);
$router->post('/chuyen-di/{id}/gop-quy', [TripController::class, 'addContribution']);
$router->post('/chuyen-di/{id}/khoan-chi', [TripController::class, 'addExpense']);
$router->post('/chuyen-di/{id}/chot', [TripController::class, 'settle']);
$router->post('/chuyen-di/{id}/xoa', [TripController::class, 'destroy']);
$router->post('/chuyen-di/thanh-vien/{id}/xoa', [TripController::class, 'removeMember']);
$router->post('/chuyen-di/khoan-chi/{id}/xoa', [TripController::class, 'deleteExpense']);
$router->post('/chuyen-di/gop-quy/{id}/xoa', [TripController::class, 'deleteContribution']);
$router->post('/chuyen-di/loi-moi/{id}/dong-y', [TripController::class, 'acceptInvite']);
$router->post('/chuyen-di/loi-moi/{id}/tu-choi', [TripController::class, 'declineInvite']);
$router->post('/chuyen-di/{id}/tra-tien', [TripController::class, 'addRepayment']);
$router->post('/chuyen-di/tra-tien/{id}/xac-nhan', [TripController::class, 'confirmRepayment']);
$router->post('/chuyen-di/tra-tien/{id}/xoa', [TripController::class, 'deleteRepayment']);

// ---- Nhắn tin: chat đôi và nhóm chat ----
$router->get('/tin-nhan', [ChatController::class, 'index']);
$router->get('/tin-nhan/chua-doc', [ChatController::class, 'unread']);
$router->post('/tin-nhan/bat-dau', [ChatController::class, 'start']);
$router->post('/tin-nhan/nhom', [ChatController::class, 'createGroup']);
$router->get('/tin-nhan/{id}', [ChatController::class, 'show']);
$router->post('/tin-nhan/{id}/gui', [ChatController::class, 'send']);
$router->get('/tin-nhan/{id}/tin', [ChatController::class, 'messages']);
$router->post('/tin-nhan/{id}/thanh-vien', [ChatController::class, 'addMembers']);
$router->post('/tin-nhan/{id}/thanh-vien/{uid}/xoa', [ChatController::class, 'removeMember']);
$router->post('/tin-nhan/{id}/roi', [ChatController::class, 'leave']);
$router->post('/tin-nhan/{id}/doi-ten', [ChatController::class, 'rename']);
