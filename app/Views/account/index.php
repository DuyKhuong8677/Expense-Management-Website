<?php
/**
 * Tài khoản cá nhân. Biến: $profile (hàng trong bảng users).
 * Hai form tách riêng: hồ sơ (họ tên, ảnh) và đổi mật khẩu. $oldForm cho biết form nào vừa bị lỗi.
 */
$oldForm = $_SESSION['old']['_form'] ?? '';
$profileOld = fn ($k, $d = '') => $oldForm === 'profile' ? old($k, $d) : e($d);
$profileErr = fn ($k) => $oldForm === 'profile' ? error_for($k) : '';
$profileInvalid = fn ($k) => $oldForm === 'profile' ? has_error($k) : '';
$pwErr = fn ($k) => $oldForm === 'password' ? error_for($k) : '';
$pwInvalid = fn ($k) => $oldForm === 'password' ? has_error($k) : '';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h3 mb-1">Hồ sơ</h2>
                <p class="text-muted small mb-4">Tham gia từ <?= e(vn_date($profile['created_at'])) ?></p>
                <form method="post" action="<?= url('tai-khoan') ?>" enctype="multipart/form-data" novalidate data-validate>
                    <?= csrf_field() ?>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="avatar avatar-lg"><?= avatar_inner($profile) ?></span>
                        <div class="flex-fill">
                            <label class="form-label" for="avatar">Ảnh đại diện</label>
                            <input class="form-control<?= $profileInvalid('avatar') ?>" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG hoặc WebP, tối đa 2 MB.</div>
                            <?= $profileErr('avatar') ?>
                            <?php if (!empty($profile['avatar'])): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="removeAvatar" name="remove_avatar" value="1">
                                    <label class="form-check-label small" for="removeAvatar">Xóa ảnh hiện tại</label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="full_name">Họ và tên</label>
                        <input class="form-control<?= $profileInvalid('full_name') ?>" id="full_name" data-rules="required|max:100|name" data-label="Họ tên" name="full_name" maxlength="100" value="<?= $profileOld('full_name', $profile['full_name']) ?>" required>
                        <?= $profileErr('full_name') ?>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" value="<?= e($profile['email']) ?>" disabled>
                        <div class="form-text">Email dùng để đăng nhập nên không đổi được.</div>
                    </div>
                    <button class="btn btn-primary px-4" type="submit">Lưu thay đổi</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h3 mb-3"><?= $hasPassword ? "Đổi mật khẩu" : "Đặt mật khẩu" ?></h2>
                <form method="post" action="<?= url('tai-khoan/mat-khau') ?>" novalidate data-validate>
                    <?= csrf_field() ?>
                    <?php if ($hasPassword): ?>
                        <div class="mb-3">
                            <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                            <input class="form-control<?= $pwInvalid('current_password') ?>" type="password" id="current_password" data-rules="required" data-label="Mật khẩu hiện tại" name="current_password" autocomplete="current-password" required>
                            <?= $pwErr('current_password') ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small">Tài khoản của bạn đăng nhập bằng Google nên chưa có mật khẩu. Đặt mật khẩu để có thể đăng nhập bằng email.</p>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="new_password">Mật khẩu mới</label>
                        <input class="form-control<?= $pwInvalid('new_password') ?>" type="password" id="new_password" data-rules="required|min:8|password" data-label="Mật khẩu mới" name="new_password" autocomplete="new-password" minlength="8" required>
                        <div class="form-text">Ít nhất 8 ký tự, có cả chữ và số.</div>
                        <?= $pwErr('new_password') ?>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Nhập lại mật khẩu mới</label>
                        <input class="form-control<?= $pwInvalid('password_confirmation') ?>" type="password" id="password_confirmation" data-rules="required|same:new_password" data-label="Mật khẩu nhập lại" name="password_confirmation" autocomplete="new-password" required>
                        <?= $pwErr('password_confirmation') ?>
                    </div>
                    <button class="btn btn-primary px-4" type="submit"><?= $hasPassword ? 'Đổi mật khẩu' : 'Đặt mật khẩu' ?></button>
                </form>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body p-4">
                <h2 class="h3 mb-1">Đăng nhập nhanh</h2>
                <p class="text-muted small mb-3">Liên kết Google để lần sau đăng nhập bằng một cú bấm.</p>
                <?php
                $linkedBy = [];
                foreach ($social as $s) {
                    $linkedBy[$s['provider']] = $s;
                }
                $socialIcons = ['google' => 'google-logo'];
                ?>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <?php foreach (\App\Core\OAuth::PROVIDERS as $key => $label): $link = $linkedBy[$key] ?? null; ?>
                        <li class="d-flex align-items-center gap-2 border rounded p-2">
                            <i class="ph ph-<?= e($socialIcons[$key]) ?> fs-4" aria-hidden="true"></i>
                            <div class="flex-fill min-w-0">
                                <div class="fw-semibold"><?= e($label) ?></div>
                                <div class="small text-muted text-truncate"><?= $link ? 'Đã liên kết' . ($link['email'] ? ' · ' . e($link['email']) : '') : 'Chưa liên kết' ?></div>
                            </div>
                            <?php if ($link): ?>
                                <form method="post" action="<?= url('tai-khoan/lien-ket/' . (int)$link['id'] . '/go') ?>" data-confirm="Hủy liên kết với <?= e($label) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Hủy liên kết</button>
                                </form>
                            <?php else: ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('tai-khoan/lien-ket/' . $key) ?>">Liên kết</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
