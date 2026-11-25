<?php
/**
 * Danh mục mặc định (admin). Biến: $list, $icons, $adminTab.
 * Sửa bằng ô mở rộng ngay dưới từng dòng (Bootstrap collapse), không cần JavaScript riêng.
 */
require VIEW_PATH . '/partials/admin-tabs.php';
$oldForm = $_SESSION['old']['_form'] ?? '';
$oldId = (int)($_SESSION['old']['_id'] ?? 0);
$iconSelect = function (string $name, string $selected, string $id) use ($icons) {
    $html = '<select class="form-select" id="' . e($id) . '" name="' . e($name) . '">';
    foreach ($icons as $icon) {
        $html .= '<option value="' . e($icon) . '"' . ($icon === $selected ? ' selected' : '') . '>' . e($icon) . '</option>';
    }
    return $html . '</select>';
};
$groups = ['expense' => 'Danh mục chi', 'income' => 'Danh mục thu'];
?>
<div class="row g-3">
    <div class="col-lg-8 d-grid gap-3 align-content-start">
        <?php foreach ($groups as $type => $title): $items = array_filter($list, fn ($c) => $c['type'] === $type); ?>
            <div class="card">
                <div class="card-body">
                    <h2 class="h3 mb-3"><?= e($title) ?> <span class="badge bg-light text-secondary border"><?= count($items) ?></span></h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($items as $c): $hidden = (int)$c['is_hidden'] === 1; $editing = $oldForm === 'edit' && $oldId === (int)$c['id']; ?>
                            <li class="border rounded p-2<?= $hidden ? ' opacity-75' : '' ?>">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="cat-icon"><i class="ph ph-<?= e($c['icon']) ?>" aria-hidden="true"></i></span>
                                    <div class="flex-fill min-w-0">
                                        <div class="fw-semibold text-truncate"><?= e($c['name']) ?></div>
                                        <div class="small text-muted"><?= (int)$c['used'] ?> giao dịch<?= $hidden ? ' · đang ẩn' : '' ?></div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#edit<?= (int)$c['id'] ?>" aria-expanded="<?= $editing ? 'true' : 'false' ?>" aria-controls="edit<?= (int)$c['id'] ?>">
                                        <i class="ph ph-pencil-simple" aria-hidden="true"></i> <span>Sửa</span>
                                    </button>
                                    <form method="post" action="<?= url('admin/danh-muc/' . (int)$c['id'] . '/an') ?>"
                                          data-confirm="<?= $hidden ? 'Hiện lại' : 'Ẩn' ?> danh mục <?= e($c['name']) ?>? Giao dịch cũ không bị ảnh hưởng.">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            <i class="ph ph-<?= $hidden ? 'eye' : 'eye-slash' ?>" aria-hidden="true"></i>
                                            <span><?= $hidden ? 'Hiện' : 'Ẩn' ?></span>
                                        </button>
                                    </form>
                                </div>
                                <div class="collapse<?= $editing ? ' show' : '' ?>" id="edit<?= (int)$c['id'] ?>">
                                    <form class="row g-2 align-items-end pt-3" method="post" action="<?= url('admin/danh-muc/' . (int)$c['id'] . '/sua') ?>" novalidate>
                                        <?= csrf_field() ?>
                                        <div class="col-sm-6">
                                            <label class="form-label small" for="name<?= (int)$c['id'] ?>">Tên</label>
                                            <input class="form-control<?= $editing ? has_error('name') : '' ?>" id="name<?= (int)$c['id'] ?>" name="name" maxlength="50"
                                                   value="<?= $editing ? old('name') : e($c['name']) ?>" required>
                                            <?= $editing ? error_for('name') : '' ?>
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label small" for="icon<?= (int)$c['id'] ?>">Biểu tượng</label>
                                            <?= $iconSelect('icon', $editing ? ($_SESSION['old']['icon'] ?? $c['icon']) : $c['icon'], 'icon' . (int)$c['id']) ?>
                                        </div>
                                        <div class="col-sm-2"><button class="btn btn-primary w-100" type="submit">Lưu</button></div>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
        <div class="card sticky-lg-top" style="top: calc(var(--header-h) + 16px);">
            <div class="card-body">
                <h2 class="h3 mb-1">Thêm danh mục mặc định</h2>
                <p class="text-muted small mb-3">Mọi người dùng đều thấy danh mục này. Loại thu/chi không đổi được sau khi tạo.</p>
                <form method="post" action="<?= url('admin/danh-muc') ?>" novalidate>
                    <?= csrf_field() ?>
                    <?php $t = $oldForm === 'add' ? ($_SESSION['old']['type'] ?? 'expense') : 'expense'; ?>
                    <div class="btn-group w-100 mb-3" role="group" aria-label="Loại danh mục">
                        <input type="radio" class="btn-check" name="type" id="addTypeExpense" value="expense"<?= $t === 'expense' ? ' checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="addTypeExpense">Chi</label>
                        <input type="radio" class="btn-check" name="type" id="addTypeIncome" value="income"<?= $t === 'income' ? ' checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="addTypeIncome">Thu</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addName">Tên danh mục</label>
                        <input class="form-control<?= $oldForm === 'add' ? has_error('name') : '' ?>" id="addName" name="name" maxlength="50" value="<?= $oldForm === 'add' ? old('name') : '' ?>" required>
                        <?= $oldForm === 'add' ? error_for('name') : '' ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addIcon">Biểu tượng</label>
                        <?= $iconSelect('icon', $oldForm === 'add' ? ($_SESSION['old']['icon'] ?? 'tag') : 'tag', 'addIcon') ?>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Thêm danh mục</button>
                </form>
            </div>
        </div>
    </div>
</div>
