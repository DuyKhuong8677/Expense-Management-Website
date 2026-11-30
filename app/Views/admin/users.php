<?php
/** Quản lý người dùng. Biến: $search, $result (rows, total, page, pages), $adminTab */
require VIEW_PATH . '/partials/admin-tabs.php';
$rows = $result['rows'];
$pageUrl = fn (int $p) => url('admin/nguoi-dung?' . http_build_query(array_filter(['q' => $search]) + ['trang' => $p]));
?>
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h3 mb-0">Người dùng <span class="badge bg-light text-secondary border"><?= (int)$result['total'] ?></span></h2>
            <form class="d-flex gap-2" method="get" action="<?= url('admin/nguoi-dung') ?>" role="search">
                <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm tên hoặc email" aria-label="Tìm người dùng">
                <button class="btn btn-outline-primary" type="submit"><i class="ph ph-magnifying-glass" aria-hidden="true"></i><span class="visually-hidden">Tìm</span></button>
            </form>
        </div>

        <?php if (!$rows): ?>
            <p class="text-muted mb-0">Không có người dùng nào khớp.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Ngày tham gia</th><th>Trạng thái</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $u): $isAdmin = $u['role'] === 'admin'; $locked = (int)$u['is_locked'] === 1; ?>
                            <tr>
                                <td class="fw-medium"><?= e($u['full_name']) ?></td>
                                <td class="text-break"><?= e($u['email']) ?></td>
                                <td><?= $isAdmin ? 'Quản trị viên' : 'Thành viên' ?></td>
                                <td class="money"><?= e(vn_date($u['created_at'])) ?></td>
                                <td>
                                    <span class="badge <?= $locked ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' ?>">
                                        <?= $locked ? 'Đã khóa' : 'Hoạt động' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if (!$isAdmin): ?>
                                        <form method="post" action="<?= url('admin/nguoi-dung/' . (int)$u['id'] . '/khoa') ?>"
                                              data-confirm="<?= $locked ? 'Mở khóa tài khoản ' : 'Khóa tài khoản ' ?><?= e($u['email']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="q" value="<?= e($search) ?>">
                                            <input type="hidden" name="trang" value="<?= (int)$result['page'] ?>">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                <i class="ph ph-<?= $locked ? 'lock-key-open' : 'lock-key' ?>" aria-hidden="true"></i>
                                                <span><?= $locked ? 'Mở khóa' : 'Khóa' ?></span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($result['pages'] > 1): ?>
                <nav class="mt-4 pt-2 border-top d-flex justify-content-center" aria-label="Phân trang">
                    <ul class="pagination mb-0">
                        <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
                            <li class="page-item<?= $p === $result['page'] ? ' active' : '' ?>">
                                <a class="page-link" href="<?= $pageUrl($p) ?>"<?= $p === $result['page'] ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
