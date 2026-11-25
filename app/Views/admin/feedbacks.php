<?php
/** Góp ý của người dùng. Biến: $status ('' | new | done), $result, $adminTab */
require VIEW_PATH . '/partials/admin-tabs.php';
$rows = $result['rows'];
$pageUrl = fn (int $p) => url('admin/gop-y?' . http_build_query(array_filter(['tt' => $status]) + ['trang' => $p]));
$filters = ['' => 'Tất cả', 'new' => 'Chưa xử lý', 'done' => 'Đã xử lý'];
?>
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h3 mb-0">Góp ý <span class="badge bg-light text-secondary border"><?= (int)$result['total'] ?></span></h2>
            <div class="btn-group" role="group" aria-label="Lọc theo trạng thái">
                <?php foreach ($filters as $key => $label): ?>
                    <a class="btn btn-sm btn-outline-primary<?= $status === $key ? ' active' : '' ?>"
                       href="<?= url('admin/gop-y' . ($key ? '?tt=' . $key : '')) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!$rows): ?>
            <p class="text-muted mb-0">Chưa có góp ý nào.</p>
        <?php endif; ?>
        <div class="d-grid gap-3">
            <?php foreach ($rows as $f): $done = $f['status'] === 'done'; ?>
                <article class="border rounded p-3<?= $done ? ' opacity-75' : '' ?>">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                        <div>
                            <div class="fw-semibold"><?= e($f['name']) ?></div>
                            <div class="small text-muted"><a href="mailto:<?= e($f['email']) ?>"><?= e($f['email']) ?></a> · <?= e(date('d/m/Y H:i', strtotime($f['created_at']))) ?></div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($f['rating']): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle" title="Đánh giá"><?= (int)$f['rating'] ?>/5 sao</span>
                            <?php endif; ?>
                            <span class="badge <?= $done ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' ?>">
                                <?= $done ? 'Đã xử lý' : 'Chưa xử lý' ?>
                            </span>
                        </div>
                    </div>
                    <p class="mb-3" style="white-space: pre-line; max-width: none;"><?= e($f['content']) ?></p>
                    <form method="post" action="<?= url('admin/gop-y/' . (int)$f['id'] . '/trang-thai') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $done ? 'new' : 'done' ?>">
                        <input type="hidden" name="tt" value="<?= e($status) ?>">
                        <input type="hidden" name="trang" value="<?= (int)$result['page'] ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                            <i class="ph ph-<?= $done ? 'arrow-counter-clockwise' : 'check' ?>" aria-hidden="true"></i>
                            <span><?= $done ? 'Đánh dấu chưa xử lý' : 'Đánh dấu đã xử lý' ?></span>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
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
    </div>
</div>
