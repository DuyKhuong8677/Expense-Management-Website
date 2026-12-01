<?php
/** Danh sách chuyến đi + form tạo chuyến. Biến: $trips. Form tạo dùng _form = 'trip'. */
$oldForm = $_SESSION['old']['_form'] ?? '';
$o = fn ($k, $d = '') => $oldForm === 'trip' ? old($k, $d) : e($d);
$err = fn ($k) => $oldForm === 'trip' ? error_for($k) : '';
$bad = fn ($k) => $oldForm === 'trip' ? has_error($k) : '';
?>
<div class="row g-3">
    <div class="col-lg-8 d-grid gap-3 align-content-start">
        <?php if (!$trips): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="empty-icon-wrap mx-auto mb-3"><i class="ph ph-airplane-tilt" aria-hidden="true"></i></div>
                    <h2 class="h3">Chưa có chuyến đi nào</h2>
                    <p class="text-muted mb-0">Tạo chuyến ở khung bên cạnh, rồi thêm bạn bè để cùng góp quỹ và chia tiền.</p>
                </div>
            </div>
        <?php endif; ?>
        <?php foreach ($trips as $t): $settled = $t['status'] === 'settled'; ?>
            <a class="card text-reset text-decoration-none" href="<?= url('chuyen-di/' . (int)$t['id']) ?>">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                        <h2 class="h3 mb-0"><?= e($t['name']) ?></h2>
                        <span class="badge <?= $settled ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' ?>">
                            <?= $settled ? 'Đã chốt' : 'Đang diễn ra' ?>
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <span><i class="ph ph-calendar-blank" aria-hidden="true"></i> <?= e(vn_date($t['start_date'])) ?><?= $t['end_date'] ? ' - ' . e(vn_date($t['end_date'])) : '' ?></span>
                        <span><i class="ph ph-users-three" aria-hidden="true"></i> <?= (int)$t['member_count'] ?> người</span>
                        <span><i class="ph ph-crown-simple" aria-hidden="true"></i> Trưởng đoàn: <?= e($t['owner_name']) ?></span>
                    </div>
                    <div class="money fs-4 fw-semibold mt-2"><?= e(money($t['total_expense'])) ?> <span class="fs-6 text-muted fw-normal">tổng chi</span></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
        <div class="card sticky-lg-top" style="top: calc(var(--header-h) + 16px);">
            <div class="card-body">
                <h2 class="h3 mb-1">Tạo chuyến đi</h2>
                <p class="text-muted small mb-3">Bạn sẽ là trưởng đoàn và giữ quỹ chung của chuyến.</p>
                <form method="post" action="<?= url('chuyen-di') ?>" novalidate data-validate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="tripName">Tên chuyến đi</label>
                        <input class="form-control<?= $bad('name') ?>" id="tripName" data-rules="required|max:150" data-label="Tên chuyến đi" name="name" maxlength="150" value="<?= $o('name') ?>" placeholder="VD: Đà Lạt 3 ngày 2 đêm" required>
                        <?= $err('name') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tripStart">Ngày đi</label>
                        <input class="form-control<?= $bad('start_date') ?>" id="tripStart" data-after-message="Ngày về phải bằng hoặc sau ngày đi." data-rules="required|date" data-label="Ngày đi" name="start_date" type="date" value="<?= $o('start_date', date('Y-m-d')) ?>" required>
                        <?= $err('start_date') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tripEnd">Ngày về <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                        <input class="form-control<?= $bad('end_date') ?>" id="tripEnd" data-rules="date|after_or_equal:start_date" data-label="Ngày về" name="end_date" type="date" value="<?= $o('end_date') ?>">
                        <?= $err('end_date') ?>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="ph ph-plus" aria-hidden="true"></i> <span>Tạo chuyến</span></button>
                </form>
            </div>
        </div>
    </div>
</div>
