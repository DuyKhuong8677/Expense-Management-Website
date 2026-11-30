<?php
/**
 * Nút đăng nhập nhanh bằng Google / Facebook, dùng ở trang Đăng nhập và Đăng ký.
 * Chỉ hiện nhà cung cấp đã cấu hình (hoặc tất cả khi bật debug, để thấy nút lúc demo).
 */
$socialProviders = \App\Core\OAuth::visibleProviders();
$socialIcons = ['google' => 'google-logo', 'facebook' => 'facebook-logo'];
if ($socialProviders): ?>
    <div class="social-divider" role="separator"><span>hoặc tiếp tục với</span></div>
    <div class="d-grid gap-2">
        <?php foreach ($socialProviders as $key => $label): ?>
            <a class="btn btn-social btn-social-<?= e($key) ?>" href="<?= url('dang-nhap/' . $key) ?>">
                <i class="ph ph-<?= e($socialIcons[$key]) ?>" aria-hidden="true"></i>
                <span>Tiếp tục với <?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
