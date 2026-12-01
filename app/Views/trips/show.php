<?php
/**
 * Chi tiết chuyến đi.
 * Biến: $trip, $userId, $isOwner, $members, $contributions, $expenses, $repayments, $summary, $addable.
 * Bốn form (member, expense, contribution, repayment) dùng _form trong old input để hiện lỗi đúng form.
 */
$open = $trip['status'] === 'open';
$oldForm = $_SESSION['old']['_form'] ?? '';
$val = fn ($form, $k, $d = '') => $oldForm === $form ? old($k, $d) : e($d);
$err = fn ($form, $k) => $oldForm === $form ? error_for($k) : '';
$bad = fn ($form, $k) => $oldForm === $form ? has_error($k) : '';

$names = [];
$joined = [];
foreach ($members as $m) {
    $names[(int)$m['user_id']] = $m['full_name'];
    if ($m['status'] === 'joined') {
        $joined[] = $m;
    }
}
$rows = $summary['rows'];
$fundRemaining = $summary['fundRemaining'];
$canDelete = fn ($createdBy) => $open && ((int)$createdBy === $userId || $isOwner);
$signed = function (int $n): string {
    return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . money(abs($n));
};
$checkedShares = $oldForm === 'expense' ? array_map('intval', (array)($_SESSION['old']['shares'] ?? [])) : null;
$others = array_values(array_filter($joined, fn ($m) => (int)$m['user_id'] !== $userId));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small">
        <a class="btn btn-sm btn-outline-secondary" href="<?= url('chuyen-di') ?>"><i class="ph ph-arrow-left" aria-hidden="true"></i> <span>Các chuyến đi</span></a>
        <span><i class="ph ph-calendar-blank" aria-hidden="true"></i> <?= e(vn_date($trip['start_date'])) ?><?= $trip['end_date'] ? ' - ' . e(vn_date($trip['end_date'])) : '' ?></span>
        <span><i class="ph ph-crown-simple" aria-hidden="true"></i> Trưởng đoàn: <?= e($trip['owner_name']) ?></span>
        <span class="badge <?= $open ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' ?>"><?= $open ? 'Đang diễn ra' : 'Đã chốt' ?></span>
    </div>
    <?php if ($isOwner && $open): ?>
        <div class="d-flex gap-2">
            <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/chot') ?>"
                  data-confirm="Chốt chuyến này? Sau khi chốt sẽ không sửa được, và phần chi của từng người được ghi vào Giao dịch cá nhân (danh mục Du lịch).">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit"<?= $expenses ? '' : ' disabled title="Cần ít nhất một khoản chi"' ?>>
                    <i class="ph ph-seal-check" aria-hidden="true"></i> <span>Chốt chuyến</span>
                </button>
            </form>
            <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/xoa') ?>"
                  data-confirm="Xóa chuyến này cùng mọi khoản chi và góp quỹ? Không thể hoàn tác.">
                <?= csrf_field() ?>
                <button class="btn btn-outline-secondary" type="submit" aria-label="Xóa chuyến" title="Xóa chuyến"><i class="ph ph-trash" aria-hidden="true"></i></button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if (!$open): ?>
    <div class="alert alert-success d-flex align-items-center gap-2">
        <i class="ph ph-seal-check fs-4" aria-hidden="true"></i>
        <span>Chuyến đã chốt<?= $trip['settled_at'] ? ' ngày ' . e(vn_date($trip['settled_at'])) : '' ?>. Phần chi của mỗi người đã được ghi vào Giao dịch (danh mục Du lịch). Chuyến chỉ còn để xem, nhưng mọi người vẫn ghi được việc trả tiền lại cho nhau.</span>
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php
    $tiles = [
        ['Quỹ đã góp', $summary['totalContributed'], 'piggy-bank', ''],
        ['Đã chi từ quỹ', $summary['fundSpent'], 'hand-coins', ''],
        [$fundRemaining < 0 ? 'Quỹ đang thiếu' : 'Quỹ còn lại', abs($fundRemaining), 'wallet', $fundRemaining < 0 ? 'money-expense' : ''],
        ['Tổng chi', $summary['totalExpense'], 'receipt', ''],
    ];
    foreach ($tiles as [$label, $amount, $icon, $cls]): ?>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="stat-label mb-0"><?= e($label) ?></span>
                        <i class="ph ph-<?= e($icon) ?> text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="money fs-4 fw-bold <?= $cls ?>"><?= e(money($amount)) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8 d-grid gap-3 align-content-start">
        <!-- Chia tiền -->
        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-3">Chia tiền</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Thành viên</th>
                                <th class="text-end">Góp quỹ</th>
                                <th class="text-end">Tự trả</th>
                                <th class="text-end">Phải chịu</th>
                                <th class="text-end">Trả/nhận lại</th>
                                <th class="text-end">Chênh lệch</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td class="fw-medium"><?= e($r['name']) ?><?= $r['is_owner'] ? ' <i class="ph ph-crown-simple text-muted" title="Trưởng đoàn" aria-label="Trưởng đoàn"></i>' : '' ?></td>
                                    <td class="money"><?= e(money($r['contributed'])) ?></td>
                                    <td class="money"><?= e(money($r['paid'])) ?></td>
                                    <td class="money"><?= e(money($r['owed'])) ?></td>
                                    <td class="money text-muted"><?= $r['repaid'] || $r['received'] ? e($signed($r['repaid'] - $r['received'])) : e(money(0)) ?></td>
                                    <td class="money fw-semibold <?= $r['balance'] > 0 ? 'money-income' : ($r['balance'] < 0 ? 'money-expense' : '') ?>"><?= e($signed($r['balance'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small mt-3 mb-0">
                    Chênh lệch = góp quỹ + tự trả − phải chịu + đã trả lại − đã nhận lại. Số dương là được nhận lại, số âm là phải đưa thêm.
                    Tiền trả lại chỉ được tính khi người nhận đã xác nhận.
                    <?php if ($fundRemaining !== 0): ?>
                        Quỹ <?= $fundRemaining > 0 ? 'còn dư' : 'đang thiếu' ?> <strong><?= e(money(abs($fundRemaining))) ?></strong> đang ở trưởng đoàn nên đã được tính vào chênh lệch của
                        <?= e($trip['owner_name']) ?>.
                    <?php endif; ?>
                </p>

                <h3 class="h4 mt-4 mb-2">Ai còn phải đưa ai</h3>
                <?php if (!$summary['transfers']): ?>
                    <p class="text-muted mb-0"><?= $expenses ? ($repayments ? 'Mọi người đã trả đủ cho nhau. Xong!' : 'Mọi người đã hòa, không ai phải đưa thêm.') : 'Chưa có khoản chi nào để chia.' ?></p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($summary['transfers'] as $t):
                            $fromName = $names[$t['from']] ?? '';
                            $toName = $names[$t['to']] ?? '';
                            $left = max(0, $t['amount'] - $t['pending']); // còn lại sau khi trừ phần đã báo trả, chờ xác nhận
                            ?>
                            <li class="border rounded p-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <strong><?= $t['from'] === $userId ? 'Bạn' : e($fromName) ?></strong>
                                    <i class="ph ph-arrow-right text-muted" aria-hidden="true"></i>
                                    <strong><?= $t['to'] === $userId ? 'Bạn' : e($toName) ?></strong>
                                    <span class="money money-expense ms-auto fw-semibold"><?= e(money($t['amount'])) ?></span>
                                </div>
                                <?php if ($t['pending'] > 0): ?>
                                    <div class="small text-muted mt-1"><i class="ph ph-hourglass-medium" aria-hidden="true"></i> Đã báo trả <?= e(money($t['pending'])) ?>, chờ <?= $t['to'] === $userId ? 'bạn' : e($toName) ?> xác nhận</div>
                                <?php endif; ?>
                                <?php if ($t['from'] === $userId && $left > 0): ?>
                                    <form class="mt-2" method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/tra-tien') ?>"
                                          data-confirm="Ghi là bạn đã trả <?= e(money($left)) ?> cho <?= e($toName) ?>? <?= e($toName) ?> sẽ được báo để xác nhận.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="huong" value="tra">
                                        <input type="hidden" name="partner_id" value="<?= (int)$t['to'] ?>">
                                        <input type="hidden" name="amount" value="<?= (int)$left ?>">
                                        <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-paper-plane-tilt" aria-hidden="true"></i> <span>Tôi đã trả <?= e(money($left)) ?></span></button>
                                    </form>
                                <?php elseif ($t['to'] === $userId && $left > 0): ?>
                                    <form class="mt-2" method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/tra-tien') ?>"
                                          data-confirm="Ghi là bạn đã nhận <?= e(money($left)) ?> từ <?= e($fromName) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="huong" value="nhan">
                                        <input type="hidden" name="partner_id" value="<?= (int)$t['from'] ?>">
                                        <input type="hidden" name="amount" value="<?= (int)$left ?>">
                                        <button class="btn btn-sm btn-outline-primary" type="submit"><i class="ph ph-hand-coins" aria-hidden="true"></i> <span>Đã nhận <?= e(money($left)) ?></span></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="text-muted small mt-2 mb-0">Trả một phần hoặc số khác? Dùng mục <strong>Trả tiền lại</strong> bên dưới.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Trả tiền lại -->
        <?php if ($repayments || ($expenses && $others)): ?>
            <div class="card" id="tra-tien">
                <div class="card-body">
                    <h2 class="h3 mb-3">Trả tiền lại <span class="badge bg-light text-secondary border"><?= count($repayments) ?></span></h2>
                    <?php if (!$repayments): ?>
                        <p class="text-muted">Chưa ai trả tiền lại. Ai đã chuyển khoản hoặc đưa tiền mặt cho nhau thì ghi ở đây để số nợ giảm xuống.</p>
                    <?php else: ?>
                        <ul class="list-unstyled d-grid gap-2">
                            <?php foreach ($repayments as $p):
                                $pending = $p['status'] === 'pending';
                                $iAmTo = (int)$p['to_user'] === $userId;
                                $iAmFrom = (int)$p['from_user'] === $userId;
                                ?>
                                <li class="d-flex flex-wrap align-items-center gap-2 border rounded p-2">
                                    <div class="flex-fill min-w-0">
                                        <div>
                                            <strong><?= $iAmFrom ? 'Bạn' : e($p['from_name']) ?></strong>
                                            <i class="ph ph-arrow-right text-muted" aria-hidden="true"></i>
                                            <strong><?= $iAmTo ? 'Bạn' : e($p['to_name']) ?></strong>
                                            <?php if ($pending): ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1">Chờ xác nhận</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Đã nhận</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted text-truncate"><?= e(vn_date($pending ? $p['created_at'] : ($p['confirmed_at'] ?? $p['created_at']))) ?><?= $p['note'] ? ' · ' . e($p['note']) : '' ?></div>
                                    </div>
                                    <div class="money fw-semibold text-nowrap<?= $pending ? ' text-muted' : '' ?>"><?= e(money((int)$p['amount'])) ?></div>
                                    <?php if ($pending && $iAmTo): ?>
                                        <form method="post" action="<?= url('chuyen-di/tra-tien/' . (int)$p['id'] . '/xac-nhan') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-check" aria-hidden="true"></i> <span>Xác nhận</span></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (($pending && ($iAmTo || $iAmFrom)) || (!$pending && $iAmTo)):
                                        $label = $pending ? ($iAmTo ? 'Chưa nhận được' : 'Hủy') : 'Hủy xác nhận';
                                        $question = $pending
                                            ? ($iAmTo ? 'Báo là bạn chưa nhận được khoản này?' : 'Hủy khoản bạn đã báo trả?')
                                            : 'Hủy xác nhận? Số tiền này sẽ được tính lại là chưa trả.';
                                        ?>
                                        <form method="post" action="<?= url('chuyen-di/tra-tien/' . (int)$p['id'] . '/xoa') ?>" data-confirm="<?= e($question) ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= e($label) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($others): ?>
                        <hr>
                        <h3 class="h4 mb-2">Ghi trả tiền</h3>
                        <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/tra-tien') ?>" novalidate data-validate>
                            <?= csrf_field() ?>
                            <?php $dirOld = $oldForm === 'repayment' ? (string)($_SESSION['old']['huong'] ?? 'tra') : 'tra'; ?>
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <label class="form-label small" for="repDir">Loại</label>
                                    <select class="form-select<?= $bad('repayment', 'huong') ?>" id="repDir" name="huong">
                                        <option value="tra"<?= $dirOld === 'tra' ? ' selected' : '' ?>>Tôi đã trả cho</option>
                                        <option value="nhan"<?= $dirOld === 'nhan' ? ' selected' : '' ?>>Tôi đã nhận từ</option>
                                    </select>
                                    <?= $err('repayment', 'huong') ?>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label small" for="repPartner">Người</label>
                                    <?php $partnerOld = $oldForm === 'repayment' ? (int)($_SESSION['old']['partner_id'] ?? 0) : 0; ?>
                                    <select class="form-select<?= $bad('repayment', 'partner_id') ?>" id="repPartner" name="partner_id">
                                        <?php foreach ($others as $m): ?>
                                            <option value="<?= (int)$m['user_id'] ?>"<?= $partnerOld === (int)$m['user_id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?= $err('repayment', 'partner_id') ?>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label small" for="repAmount">Số tiền (₫)</label>
                                    <input class="form-control js-money<?= $bad('repayment', 'amount') ?>" id="repAmount" data-rules="required|money" data-label="Số tiền" name="amount" inputmode="numeric" autocomplete="off" value="<?= $val('repayment', 'amount') ?>" placeholder="0" required>
                                    <?= $err('repayment', 'amount') ?>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small" for="repNote">Ghi chú <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                                    <input class="form-control<?= $bad('repayment', 'note') ?>" id="repNote" data-rules="max:150" data-label="Ghi chú" name="note" maxlength="150" value="<?= $val('repayment', 'note') ?>" placeholder="VD: Chuyển khoản Momo">
                                    <?= $err('repayment', 'note') ?>
                                </div>
                            </div>
                            <div class="form-text mb-3">"Tôi đã trả cho" cần người nhận bấm Xác nhận mới được tính. "Tôi đã nhận từ" được tính ngay.</div>
                            <button class="btn btn-outline-primary w-100" type="submit"><i class="ph ph-hand-coins" aria-hidden="true"></i> <span>Ghi trả tiền</span></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Khoản chi -->
        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-3">Khoản chi <span class="badge bg-light text-secondary border"><?= count($expenses) ?></span></h2>
                <?php if (!$expenses): ?>
                    <p class="text-muted mb-0">Chưa có khoản chi nào.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($expenses as $x):
                            $everyone = count($x['shares']) === count($joined);
                            ?>
                            <li class="border rounded p-3">
                                <div class="d-flex align-items-start gap-2">
                                    <div class="flex-fill min-w-0">
                                        <div class="fw-semibold"><?= e($x['note']) ?></div>
                                        <div class="small text-muted">
                                            <?= e(vn_date($x['spent_date'])) ?> ·
                                            <?= $x['paid_by'] === null ? 'Trả từ quỹ chung' : 'Trả: ' . e($x['payer_name']) ?>
                                        </div>
                                    </div>
                                    <div class="money fw-bold text-nowrap"><?= e(money($x['amount'])) ?></div>
                                    <?php if ($canDelete($x['created_by'])): ?>
                                        <form method="post" action="<?= url('chuyen-di/khoan-chi/' . (int)$x['id'] . '/xoa') ?>"
                                              data-confirm="Xóa khoản chi <?= e($x['note']) ?>?">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-secondary btn-icon-sm" type="submit" aria-label="Xóa khoản chi <?= e($x['note']) ?>" title="Xóa"><i class="ph ph-trash" aria-hidden="true"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mt-2">
                                    Chia cho
                                    <?php if ($everyone): ?>
                                        cả nhóm (<?= count($x['shares']) ?> người)
                                    <?php else: ?>
                                        <?= count($x['shares']) ?> người:
                                        <?= e(implode(', ', array_map(fn ($s) => $s['full_name'], $x['shares']))) ?>
                                    <?php endif; ?>
                                    <?php if ($x['shares']): ?>
                                        · mỗi người khoảng <?= e(money(intdiv((int)$x['amount'], count($x['shares'])))) ?>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Góp quỹ -->
        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-3">Góp quỹ <span class="badge bg-light text-secondary border"><?= count($contributions) ?></span></h2>
                <?php if (!$contributions): ?>
                    <p class="text-muted mb-0">Chưa có ai góp quỹ.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($contributions as $c): ?>
                            <li class="d-flex align-items-center gap-2 border rounded p-2">
                                <div class="flex-fill min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($c['full_name']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e(vn_date($c['created_at'])) ?><?= $c['note'] ? ' · ' . e($c['note']) : '' ?></div>
                                </div>
                                <div class="money money-income fw-semibold text-nowrap">+<?= e(money($c['amount'])) ?></div>
                                <?php if ($canDelete($c['created_by'])): ?>
                                    <form method="post" action="<?= url('chuyen-di/gop-quy/' . (int)$c['id'] . '/xoa') ?>"
                                          data-confirm="Xóa khoản góp quỹ của <?= e($c['full_name']) ?>?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-secondary btn-icon-sm" type="submit" aria-label="Xóa khoản góp của <?= e($c['full_name']) ?>" title="Xóa"><i class="ph ph-trash" aria-hidden="true"></i></button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-grid gap-3 align-content-start">
        <!-- Thành viên -->
        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-3">Thành viên <span class="badge bg-light text-secondary border"><?= count($joined) ?></span></h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <?php foreach ($members as $m):
                        $r = $rows[(int)$m['user_id']] ?? null;
                        $hasMoney = $r && ($r['contributed'] || $r['paid'] || $r['owed'] || $r['repaid'] || $r['received']);
                        $removable = $isOwner && $open && !$m['is_owner'] && !$hasMoney;
                        ?>
                        <li class="d-flex align-items-center gap-2 border rounded p-2">
                            <div class="flex-fill min-w-0">
                                <div class="fw-semibold text-truncate"><?= e($m['full_name']) ?></div>
                                <div class="small text-muted text-truncate"><?= e($m['email']) ?></div>
                            </div>
                            <?php if ($m['is_owner']): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Trưởng đoàn</span>
                            <?php elseif ($m['status'] === 'invited'): ?>
                                <span class="badge bg-light text-secondary border">Chờ đồng ý</span>
                            <?php endif; ?>
                            <?php if ($removable): ?>
                                <form method="post" action="<?= url('chuyen-di/thanh-vien/' . (int)$m['member_id'] . '/xoa') ?>"
                                      data-confirm="<?= $m['status'] === 'joined' ? 'Bỏ ' : 'Hủy lời mời với ' ?><?= e($m['full_name']) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-secondary btn-icon-sm" type="submit" aria-label="Bỏ <?= e($m['full_name']) ?> khỏi chuyến" title="<?= $m['status'] === 'joined' ? 'Bỏ khỏi chuyến' : 'Hủy lời mời' ?>"><i class="ph ph-user-minus" aria-hidden="true"></i></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($open): ?>
                    <hr>
                    <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/thanh-vien') ?>" novalidate data-validate>
                        <?= csrf_field() ?>
                        <h3 class="h4 mb-2">Thêm người</h3>
                        <?php if ($addable): ?>
                            <div class="mb-2">
                                <label class="form-label small" for="memberFriend">Chọn từ bạn bè (vào chuyến ngay)</label>
                                <select class="form-select<?= $bad('member', 'friend_id') ?>" id="memberFriend" name="friend_id">
                                    <option value="">Chọn bạn bè</option>
                                    <?php foreach ($addable as $f): ?>
                                        <option value="<?= (int)$f['id'] ?>"<?= $oldForm === 'member' && (int)($_SESSION['old']['friend_id'] ?? 0) === (int)$f['id'] ? ' selected' : '' ?>><?= e($f['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= $err('member', 'friend_id') ?>
                            </div>
                            <div class="text-center text-muted small mb-2">hoặc</div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label small" for="memberEmail">Nhập email (người chưa là bạn phải đồng ý ở Thông báo)</label>
                            <input class="form-control<?= $bad('member', 'email') ?>" id="memberEmail" data-rules="email|max:191" data-label="Email" name="email" type="email" maxlength="191" value="<?= $val('member', 'email') ?>" placeholder="ban@example.com">
                            <?= $err('member', 'email') ?>
                        </div>
                        <button class="btn btn-outline-primary w-100" type="submit"><i class="ph ph-user-plus" aria-hidden="true"></i> <span>Thêm vào chuyến</span></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($open): ?>
            <!-- Ghi khoản chi -->
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3">Ghi khoản chi</h2>
                    <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/khoan-chi') ?>" id="expenseForm" novalidate data-validate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="expNote">Nội dung</label>
                            <input class="form-control<?= $bad('expense', 'note') ?>" id="expNote" data-rules="required|max:150" data-label="Nội dung" name="note" maxlength="150" value="<?= $val('expense', 'note') ?>" placeholder="VD: Ăn tối, thuê xe" required>
                            <?= $err('expense', 'note') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="expAmount">Số tiền (₫)</label>
                            <input class="form-control js-money<?= $bad('expense', 'amount') ?>" id="expAmount" data-rules="required|money" data-label="Số tiền" name="amount" inputmode="numeric" autocomplete="off" value="<?= $val('expense', 'amount') ?>" placeholder="0" required>
                            <?= $err('expense', 'amount') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="expDate">Ngày</label>
                            <input class="form-control<?= $bad('expense', 'spent_date') ?>" id="expDate" data-rules="required|date|not_future" data-label="Ngày" name="spent_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= $val('expense', 'spent_date', date('Y-m-d')) ?>" required>
                            <?= $err('expense', 'spent_date') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="expPaidBy">Ai trả</label>
                            <?php $paidOld = $oldForm === 'expense' ? (string)($_SESSION['old']['paid_by'] ?? 'fund') : 'fund'; ?>
                            <select class="form-select<?= $bad('expense', 'paid_by') ?>" id="expPaidBy" name="paid_by">
                                <option value="fund"<?= $paidOld === 'fund' ? ' selected' : '' ?>>Quỹ chung</option>
                                <?php foreach ($joined as $m): ?>
                                    <option value="<?= (int)$m['user_id'] ?>"<?= $paidOld === (string)$m['user_id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?> tự trả</option>
                                <?php endforeach; ?>
                            </select>
                            <?= $err('expense', 'paid_by') ?>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="form-label mb-0">Cùng chịu</span>
                                <span class="small">
                                    <button class="btn btn-link btn-sm p-0" type="button" data-shares-all>Chọn hết</button> ·
                                    <button class="btn btn-link btn-sm p-0" type="button" data-shares-none>Bỏ hết</button>
                                </span>
                            </div>
                            <div class="d-grid gap-1">
                                <?php foreach ($joined as $m):
                                    $checked = $checkedShares === null ? true : in_array((int)$m['user_id'], $checkedShares, true);
                                    ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="shares[]" id="share<?= (int)$m['user_id'] ?>" value="<?= (int)$m['user_id'] ?>"<?= $checked ? ' checked' : '' ?>>
                                        <label class="form-check-label" for="share<?= (int)$m['user_id'] ?>"><?= e($m['full_name']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-text">Chia đều theo đồng, phần lẻ cộng cho người đầu tiên. Khoản "mời": chọn người đó ở ô Ai trả và chỉ tick những người được mời.</div>
                            <?= $err('expense', 'shares') ?>
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="ph ph-plus" aria-hidden="true"></i> <span>Ghi khoản chi</span></button>
                    </form>
                </div>
            </div>

            <!-- Ghi góp quỹ -->
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3">Ghi góp quỹ</h2>
                    <form method="post" action="<?= url('chuyen-di/' . (int)$trip['id'] . '/gop-quy') ?>" novalidate data-validate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="conUser">Người góp</label>
                            <?php $conOld = $oldForm === 'contribution' ? (int)($_SESSION['old']['user_id'] ?? $userId) : $userId; ?>
                            <select class="form-select<?= $bad('contribution', 'user_id') ?>" id="conUser" name="user_id">
                                <?php foreach ($joined as $m): ?>
                                    <option value="<?= (int)$m['user_id'] ?>"<?= $conOld === (int)$m['user_id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $err('contribution', 'user_id') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="conAmount">Số tiền (₫)</label>
                            <input class="form-control js-money<?= $bad('contribution', 'amount') ?>" id="conAmount" data-rules="required|money" data-label="Số tiền" name="amount" inputmode="numeric" autocomplete="off" value="<?= $val('contribution', 'amount') ?>" placeholder="0" required>
                            <?= $err('contribution', 'amount') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="conNote">Ghi chú <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                            <input class="form-control<?= $bad('contribution', 'note') ?>" id="conNote" data-rules="max:150" data-label="Ghi chú" name="note" maxlength="150" value="<?= $val('contribution', 'note') ?>">
                            <?= $err('contribution', 'note') ?>
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="ph ph-piggy-bank" aria-hidden="true"></i> <span>Ghi góp quỹ</span></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
