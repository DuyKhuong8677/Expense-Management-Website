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
            'heroPreload'     => true, // tải trước ảnh nền phần đầu trang (phần tử LCP)
        ], 'public');
    }

    public function guide(): void
    {
        $this->view('home/guide', [
            'pageTitle'       => 'Hướng dẫn sử dụng',
            'metaDescription' => 'Hướng dẫn ghi giao dịch, tạo ví, đặt ngân sách và xem báo cáo trên Lumi.',
        ], 'public');
    }

    public function privacy(): void
    {
        $this->view('home/privacy', [
            'pageTitle'       => 'Chính sách bảo mật',
            'metaDescription' => 'Lumi thu thập những thông tin gì, dùng vào việc gì và bảo vệ ra sao.',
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
            'name'    => 'required|max:100|name',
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

    /**
     * robots.txt tạo động để đường dẫn và tên miền luôn đúng dù web chạy ở thư mục con (XAMPP) hay tên miền thật.
     * Chặn máy tìm kiếm vào các trang cần đăng nhập.
     */
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $lines = ['User-agent: *', 'Allow: /'];
        $private = ['tong-quan', 'giao-dich', 'vi', 'danh-muc', 'ngan-sach', 'bao-cao', 'tai-khoan',
                    'ban-be', 'thong-bao', 'chuyen-di', 'tin-nhan', 'admin'];
        foreach ($private as $path) {
            $lines[] = 'Disallow: ' . url($path);
        }
        $lines[] = 'Sitemap: ' . absolute_url('sitemap.xml');
        echo implode("\n", $lines) . "\n";
    }

    /** Sơ đồ trang công khai cho máy tìm kiếm */
    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (['' => '1.0', 'huong-dan' => '0.8', 'lien-he' => '0.5', 'chinh-sach-bao-mat' => '0.3', 'dang-ky' => '0.6', 'dang-nhap' => '0.4'] as $path => $priority) {
            echo '  <url><loc>' . e(absolute_url($path)) . '</loc><priority>' . $priority . '</priority></url>' . "\n";
        }
        echo '</urlset>' . "\n";
    }
}
