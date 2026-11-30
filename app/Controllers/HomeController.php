<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Feedback;

/**
 * Trang công khai — phụ trách: TV6 (feature/giao-dien)
 * Form liên hệ lưu vào bảng feedbacks cho admin xem (FR-30, FR-31).
 */
class HomeController extends Controller
{
    public function index(): void
    {
        if (Auth::check()) {
            redirect('tong-quan');
        }
        $this->view('home/index', [
            'pageTitle'       => 'Lumi: soi rõ từng khoản chi',
            'metaDescription' => 'Ghi chép thu chi hằng ngày, đặt ngân sách theo tháng và xem biểu đồ chi tiêu. Miễn phí, dùng tốt trên điện thoại.',
        ], 'public');
    }

    public function guide(): void
    {
        $this->view('home/guide', [
            'pageTitle'       => 'Hướng dẫn sử dụng',
            'metaDescription' => 'Hướng dẫn ghi giao dịch, tạo ví, đặt ngân sách và xem báo cáo trên Lumi.',
        ], 'public');
    }

    public function contact(): void
    {
        $this->view('home/contact', [
            'pageTitle'       => 'Liên hệ và góp ý',
            'metaDescription' => 'Gửi góp ý hoặc liên hệ với nhóm phát triển Lumi.',
        ], 'public');
    }

    public function sendContact(): void
    {
        $v = Validator::make($_POST, [
            'name'    => 'required|max:100',
            'email'   => 'required|email|max:191',
            'rating'  => 'in:1,2,3,4,5',
            'content' => 'required|min:10|max:2000',
        ], ['name' => 'Họ tên', 'email' => 'Email', 'rating' => 'Đánh giá', 'content' => 'Nội dung góp ý']);

        if ($v->fails()) {
            with_old($_POST);
            with_errors($v->errors());
            redirect('lien-he');
        }

        $rating = ($_POST['rating'] ?? '') !== '' ? (int)$_POST['rating'] : null;
        Feedback::create(Auth::id(), $_POST['name'], $_POST['email'], $rating, $_POST['content']);
        flash('success', 'Cảm ơn bạn đã góp ý! Nhóm sẽ xem và phản hồi sớm.');
        redirect('lien-he');
    }
}
