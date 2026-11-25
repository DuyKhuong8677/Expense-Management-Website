<?php
/** Thông báo. Biến: $friendReqs (lời mời kết bạn đến), $tripInvites (lời mời vào chuyến). */
$empty = !$friendReqs && !$tripInvites;
?>
<div class="row justify-content-center">
    <div class="col-lg-8 d-grid gap-3">
        <?php if ($empty): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="empty-icon-wrap mx-auto mb-3"><i class="ph ph-bell" aria-hidden="true"></i></div>
                    <h2 class="h3">Không có thông báo mới</h2>
                    <p class="text-muted mb-0">Lời mời kết bạn và lời mời vào chuyến đi sẽ hiện ở đây.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($friendReqs): ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3"><i class="ph ph-user-plus" aria-hidden="true"></i> Lời mời kết bạn <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= count($friendReqs) ?></span></h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($friendReqs as $r): ?>
                            <li class="d-flex flex-wrap align-items-center gap-2 border rounded p-2">
                                <div class="flex-fill min-w-0">
                                    <div><strong><?= e($r['full_name']) ?></strong> muốn kết bạn với bạn</div>
                                    <div class="small text-muted text-truncate"><?= e($r['email']) ?> · <?= e(vn_date($r['created_at'])) ?></div>
                                </div>
                                <form method="post" action="<?= url('ban-be/' . (int)$r['id'] . '/dong-y') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="thong-bao">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-check" aria-hidden="true"></i> <span>Đồng ý</span></button>
                                </form>
                                <form method="post" action="<?= url('ban-be/' . (int)$r['id'] . '/xoa') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="thong-bao">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="ph ph-x" aria-hidden="true"></i> <span>Từ chối</span></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tripInvites): ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3"><i class="ph ph-airplane-tilt" aria-hidden="true"></i> Lời mời vào chuyến đi <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= count($tripInvites) ?></span></h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($tripInvites as $i): ?>
                            <li class="d-flex flex-wrap align-items-center gap-2 border rounded p-2">
                                <div class="flex-fill min-w-0">
                                    <div><strong><?= e($i['inviter_name']) ?></strong> mời bạn vào chuyến <strong><?= e($i['name']) ?></strong></div>
                                    <div class="small text-muted">Từ <?= e(vn_date($i['start_date'])) ?><?= $i['end_date'] ? ' đến ' . e(vn_date($i['end_date'])) : '' ?></div>
                                </div>
                                <form method="post" action="<?= url('chuyen-di/loi-moi/' . (int)$i['id'] . '/dong-y') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-check" aria-hidden="true"></i> <span>Tham gia</span></button>
                                </form>
                                <form method="post" action="<?= url('chuyen-di/loi-moi/' . (int)$i['id'] . '/tu-choi') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="ph ph-x" aria-hidden="true"></i> <span>Từ chối</span></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
