<?php
/** Thống kê quản trị. Biến: $stats, $monthly (12 tháng), $newFeedbacks, $adminTab */
require VIEW_PATH . '/partials/admin-tabs.php';
$maxUsers = max(1, ...array_column($monthly, 'users'));
$maxTx = max(1, ...array_column($monthly, 'transactions'));
$tiles = [
    ['Người dùng', number_format((int)$stats['users'], 0, ',', '.'), 'users'],
    ['Mới trong tháng', number_format((int)$stats['new_this_month'], 0, ',', '.'), 'user-plus'],
    ['Giao dịch toàn hệ thống', number_format((int)$stats['transactions'], 0, ',', '.'), 'receipt'],
    ['Tài khoản bị khóa', number_format((int)$stats['locked'], 0, ',', '.'), 'lock-key'],
];
?>
<div class="row g-3 mb-3">
    <?php foreach ($tiles as [$label, $value, $icon]): ?>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="stat-label mb-0"><?= e($label) ?></span>
                        <i class="ph ph-<?= e($icon) ?> text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="money fs-2 fw-semibold"><?= e($value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($newFeedbacks > 0): ?>
    <div class="alert alert-info d-flex align-items-center justify-content-between gap-2">
        <span>Có <strong><?= (int)$newFeedbacks ?></strong> góp ý chưa xử lý.</span>
        <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/gop-y?tt=new') ?>">Xem góp ý</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <h2 class="h3 mb-3">12 tháng gần nhất</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Tháng</th><th>Người dùng mới</th><th>Giao dịch</th></tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($monthly) as $m): ?>
                        <tr>
                            <td class="money"><?= e(date('m/Y', strtotime($m['month'] . '-01'))) ?></td>
                            <td style="min-width: 160px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-fill" style="height: 8px;" role="progressbar" aria-label="Người dùng mới"
                                         aria-valuenow="<?= (int)$m['users'] ?>" aria-valuemin="0" aria-valuemax="<?= $maxUsers ?>">
                                        <div class="progress-bar" style="width: <?= round($m['users'] / $maxUsers * 100) ?>%"></div>
                                    </div>
                                    <span class="money small" style="min-width: 2.5em; text-align: right;"><?= (int)$m['users'] ?></span>
                                </div>
                            </td>
                            <td style="min-width: 160px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-fill" style="height: 8px;" role="progressbar" aria-label="Giao dịch"
                                         aria-valuenow="<?= (int)$m['transactions'] ?>" aria-valuemin="0" aria-valuemax="<?= $maxTx ?>">
                                        <div class="progress-bar bg-success" style="width: <?= round($m['transactions'] / $maxTx * 100) ?>%"></div>
                                    </div>
                                    <span class="money small" style="min-width: 3.5em; text-align: right;"><?= (int)$m['transactions'] ?></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
