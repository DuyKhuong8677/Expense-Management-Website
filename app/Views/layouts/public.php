<?php
/**
 * Khung trang công khai: trang chủ, đăng nhập, đăng ký, hướng dẫn, liên hệ, trang lỗi.
 */
use App\Core\Auth;

$loggedIn = Auth::check();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php require VIEW_PATH . '/partials/head.php'; ?>
</head>
<body class="d-flex flex-column min-vh-100">
<header class="public-header">
    <nav class="container d-flex align-items-center gap-2 gap-sm-3 py-3" aria-label="Menu">
        <a class="brand me-auto" href="<?= url($loggedIn ? 'tong-quan' : '') ?>">
            <i class="ph ph-lightbulb" aria-hidden="true"></i>
            <span>Lumi</span><small class="brand-slogan d-none d-sm-inline">Soi rõ từng khoản chi</small>
        </a>
        <a class="d-none d-md-inline text-muted me-2" href="<?= url('huong-dan') ?>">Hướng dẫn</a>

        <!-- Công tắc bầu trời Ngày / Đêm Compact -->
        <button class="tsw-header-sw theme-toggle-btn me-1" id="themeToggleBtn" type="button" role="switch" aria-checked="false" aria-label="Chuyển chế độ Ngày / Đêm" title="Đổi giao diện Ngày / Đêm">
            <span class="tsw-h-stars" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="tsw-h-clouds" aria-hidden="true"><i></i><i></i></span>
            <span class="tsw-h-knob" aria-hidden="true">
                <span class="tsw-h-moon"><i></i><i></i></span>
            </span>
        </button>

        <?php if ($loggedIn): ?>
            <a class="btn btn-primary" href="<?= url('tong-quan') ?>"><i class="ph ph-squares-four" aria-hidden="true"></i> <span>Vào trang tổng quan</span></a>
        <?php else: ?>
            <a class="btn btn-outline-primary btn-sm btn-sm-md" href="<?= url('dang-nhap') ?>">Đăng nhập</a>
            <a class="btn btn-primary btn-sm btn-sm-md" href="<?= url('dang-ky') ?>">Đăng ký</a>
        <?php endif; ?>
    </nav>
</header>

<main class="flex-grow-1">
    <?php if (empty($hideFlash)): ?>
        <div class="container pt-3"><?php require VIEW_PATH . '/partials/flash.php'; ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="public-footer mt-auto">
    <div class="container d-flex flex-column flex-sm-row gap-3 justify-content-between align-items-center text-center text-sm-start">
        <span>© <?= date('Y') ?> Lumi, soi rõ từng khoản chi · UTH</span>
        <div class="d-flex gap-3">
            <a href="<?= url('huong-dan') ?>" class="text-muted">Hướng dẫn</a>
            <span class="text-muted opacity-50">·</span>
            <a href="<?= url('lien-he') ?>" class="text-muted">Liên hệ, góp ý</a>
            <span class="text-muted opacity-50">·</span>
            <a href="<?= url('chinh-sach-bao-mat') ?>" class="text-muted">Bảo mật</a>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/form-validate.js') ?>" defer></script>
<script src="<?= asset('js/motion.js') ?>" defer></script>
<script src="<?= asset('js/lumi.js') ?>" defer></script>
</body>
</html>
<?php clear_form_state(); ?>
