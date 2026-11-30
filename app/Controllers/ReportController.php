<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Transaction;

/**
 * Báo cáo — phụ trách: TV5 (feature/bao-cao)
 *
 *   GET /bao-cao?nam=2026            biểu đồ cột thu/chi 12 tháng (FR-22) + bảng tổng hợp
 *   GET /bao-cao?nam=2026&thang=11   chọn thêm tháng thì biểu đồ tròn chỉ tính tháng đó (FR-21)
 *
 * Thẻ tổng thu, tổng chi có so sánh với năm trước (cùng các tháng đã qua nếu đang xem năm hiện tại).
 */
class ReportController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $userId = (int)$user['id'];

        $year = (int)($_GET['nam'] ?? date('Y'));
        if ($year < 2000 || $year > (int)date('Y') + 1) {
            $year = (int)date('Y');
        }
        $month = (int)($_GET['thang'] ?? 0);
        $month = ($month >= 1 && $month <= 12) ? $month : 0;

        $from = $month ? sprintf('%04d-%02d-01', $year, $month) : "$year-01-01";
        $to = $month ? date('Y-m-t', strtotime($from)) : "$year-12-31";

        $monthly = Transaction::monthlyTotals($userId, $year);
        $byCategory = Transaction::expenseByCategory($userId, $from, $to);
        $totalIncome = array_sum(array_column($monthly, 'income'));
        $totalExpense = array_sum(array_column($monthly, 'expense'));
        $activeMonths = count(array_filter($monthly, fn ($m) => $m['income'] || $m['expense']));

        // So sánh cùng kỳ năm trước: năm hiện tại thì chỉ so các tháng đã qua (tháng 1 tới tháng này)
        $upTo = $year === (int)date('Y') ? (int)date('n') : 12;
        $prev = array_slice(Transaction::monthlyTotals($userId, $year - 1), 0, $upTo);
        $prevIncome = array_sum(array_column($prev, 'income'));
        $prevExpense = array_sum(array_column($prev, 'expense'));

        $this->view('reports/index', [
            'pageTitle'    => 'Báo cáo',
            'year'         => $year,
            'month'        => $month,
            'monthly'      => $monthly,
            'byCategory'   => $byCategory,
            'periodTotal'  => array_sum(array_map(fn ($r) => (int)$r['total'], $byCategory)),
            'totalIncome'  => $totalIncome,
            'totalExpense' => $totalExpense,
            'avgExpense'   => $activeMonths ? intdiv($totalExpense, $activeMonths) : 0,
            'compare'      => [
                'label'   => $upTo === 12 ? 'năm ' . ($year - 1) : 'T1–T' . $upTo . '/' . ($year - 1),
                'income'  => self::percentChange($totalIncome, $prevIncome),
                'expense' => self::percentChange($totalExpense, $prevExpense),
            ],
            'scripts'      => ['js/reports.js'],
            'chartJs'      => true,
        ]);
    }

    /** Phần trăm thay đổi so với kỳ trước; kỳ trước bằng 0 thì không so được, trả về null */
    private static function percentChange(int $now, int $before): ?int
    {
        return $before > 0 ? (int)round(($now - $before) * 100 / $before) : null;
    }
}
