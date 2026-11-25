<?php
/**
 * Bạn bè. Biến: $friends, $incoming, $outgoing.
 * Form gửi lời mời dùng _form = 'friend' trong old input để hiện lỗi đúng chỗ.
 */
$oldForm = $_SESSION['old']['_form'] ?? '';
$emailOld = $oldForm === 'friend' ? old('email') : '';
$emailInvalid = $oldForm === 'friend' ? has_error('email') : '';
$emailError = $oldForm === 'friend' ? error_for('email') : '';
?>
<div class="row g-3">
    <div class="col-lg-7 d-grid gap-3 align-content-start">
        <?php if ($incoming): ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3">Lời mời gửi đến bạn <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= count($incoming) ?></span></h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($incoming as $r): ?>
                            <li class="d-flex flex-wrap align-items-center gap-2 border rounded p-2">
                                <span class="avatar"><?= e(mb_strtoupper(mb_substr($r['full_name'], 0, 1))) ?></span>
                                <div class="flex-fill min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($r['full_name']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e($r['email']) ?></div>
                                </div>
                                <form method="post" action="<?= url('ban-be/' . (int)$r['id'] . '/dong-y') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="ban-be">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="ph ph-check" aria-hidden="true"></i> <span>Chấp nhận</span></button>
                                </form>
                                <form method="post" action="<?= url('ban-be/' . (int)$r['id'] . '/xoa') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="ban-be">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="ph ph-x" aria-hidden="true"></i> <span>Từ chối</span></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-3">Danh sách bạn bè <span class="badge bg-light text-secondary border"><?= count($friends) ?></span></h2>
                <?php if (!$friends): ?>
                    <p class="text-muted mb-0">Bạn chưa có bạn bè nào. Gửi lời mời bằng email ở khung bên cạnh để cùng lập chuyến đi nhé.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($friends as $f): ?>
                            <li class="d-flex align-items-center gap-2 border rounded p-2">
                                <span class="avatar"><?= avatar_inner($f) ?></span>
                                <div class="flex-fill min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($f['full_name']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e($f['email']) ?></div>
                                </div>
                                <form method="post" action="<?= url('tin-nhan/bat-dau') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="friend_id" value="<?= (int)$f['id'] ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Nhắn tin cho <?= e($f['full_name']) ?>" title="Nhắn tin">
                                        <i class="ph ph-chat-circle-dots" aria-hidden="true"></i> <span class="d-none d-sm-inline">Nhắn tin</span>
                                    </button>
                                </form>
                                <form method="post" action="<?= url('ban-be/' . (int)$f['friendship_id'] . '/xoa') ?>"
                                      data-confirm="Hủy kết bạn với <?= e($f['full_name']) ?>? Các chuyến đi chung vẫn giữ nguyên.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="ban-be">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Hủy kết bạn với <?= e($f['full_name']) ?>" title="Hủy kết bạn">
                                        <i class="ph ph-user-minus" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5 d-grid gap-3 align-content-start">
        <div class="card">
            <div class="card-body">
                <h2 class="h3 mb-1">Kết bạn bằng email</h2>
                <p class="text-muted small mb-3">Người kia sẽ thấy lời mời ở trang Thông báo. Nếu họ đã mời bạn trước, hai bạn thành bạn bè luôn.</p>
                <form method="post" action="<?= url('ban-be') ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="friendEmail">Email của bạn bè</label>
                        <input class="form-control<?= $emailInvalid ?>" id="friendEmail" name="email" type="email" maxlength="191"
                               value="<?= $emailOld ?>" placeholder="ban@example.com" required>
                        <?= $emailError ?>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="ph ph-user-plus" aria-hidden="true"></i> <span>Gửi lời mời</span></button>
                </form>
            </div>
        </div>

        <?php if ($outgoing): ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3">Lời mời đã gửi</h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($outgoing as $r): ?>
                            <li class="d-flex align-items-center gap-2 border rounded p-2">
                                <div class="flex-fill min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($r['full_name']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e($r['email']) ?> · đang chờ</div>
                                </div>
                                <form method="post" action="<?= url('ban-be/' . (int)$r['id'] . '/xoa') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="back" value="ban-be">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="ph ph-x" aria-hidden="true"></i> <span>Hủy</span></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
