<?php
/** Thông báo. Biến: $friendReqs (lời mời kết bạn đến), $tripInvites (lời mời vào chuyến), $repayments (tiền trả lại chờ xác nhận). */
$empty = !$friendReqs && !$tripInvites && !$repayments;
?>
<div class="row justify-content-center">
    <div class="col-lg-8 d-grid gap-3">
        <?php if ($empty): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="empty-icon-wrap mx-auto mb-3"><i class="ph ph-bell" aria-hidden="true"></i></div>
                    <h2 class="h3">Không có thông báo mới</h2>
                    <p class="text-muted mb-0">Lời mời kết bạn, lời mời vào chuyến đi và tiền bạn bè trả lại sẽ hiện ở đây.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($repayments): ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3"><i class="ph ph-hand-coins" aria-hidden="true"></i> Tiền trả lại chờ xác nhận <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= count($repayments) ?></span></h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($repayments as $p): ?>
                            <li class="d-flex flex-wrap align-items-center gap-2 border rounded p-2">
                                <div class="flex-fill min-w-0">
                                    <div><strong><?= e($p['from_name']) ?></strong> báo đã trả bạn <strong class="money money-income"><?= e(money((int)$p['amount'])) ?></strong></div>
                                    <div class="small text-muted text-truncate">
                                        <a href="<?= url('chuyen-di/' . (int)$p['trip_id']) ?>"><?= e($p['trip_name']) ?></a>
                                        · <?= e(vn_date($p['created_at'])) ?><?= $p['note'] ? ' · ' . e($p['note']) : '' ?>
                                    </div>
                                </div>
                                <form method="post" action="<?= url('chuyen-di/tra-tien/' . (int)$p['id'] . '/xac-nhan') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="thong-bao">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-check" aria-hidden="true"></i> <span>Đã nhận</span></button>
                                </form>
                                <form method="post" action="<?= url('chuyen-di/tra-tien/' . (int)$p['id'] . '/xoa') ?>"
                                      data-confirm="Báo là bạn chưa nhận được <?= e(money((int)$p['amount'])) ?> từ <?= e($p['from_name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="thong-bao">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="ph ph-x" aria-hidden="true"></i> <span>Chưa nhận được</span></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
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
