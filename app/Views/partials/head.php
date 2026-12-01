<?php
/** Phần <head> dùng chung cho mọi layout. Biến: $pageTitle, $metaDescription (tùy chọn), $noindex */
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(str_starts_with($pageTitle, config('app.name')) ? $pageTitle : $pageTitle . ' | ' . config('app.name')) ?></title>
<meta name="description" content="<?= e($metaDescription ?? 'Lumi: soi rõ từng khoản chi. Ghi thu chi, đặt ngân sách, xem báo cáo theo tháng.') ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<?php $canonical = absolute_url(ltrim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(BASE_PATH)), '/')); ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="vi_VN">
<meta property="og:site_name" content="<?= e(config('app.name')) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription ?? 'Lumi: soi rõ từng khoản chi. Ghi thu chi, đặt ngân sách, xem báo cáo theo tháng.') ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<meta name="theme-color" content="#151E1A">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<?php if (!empty($heroPreload)): ?>
<!-- Ảnh nền trang chủ là phần tử lớn nhất (LCP): báo trình duyệt tải ngay, không đợi đọc xong CSS -->
<link rel="preload" as="image" type="image/webp" href="<?= url('assets/img/home-bg.webp') ?>" media="(min-width: 576px)" fetchpriority="high">
<link rel="preload" as="image" type="image/webp" href="<?= url('assets/img/home-bg-900.webp') ?>" media="(max-width: 575.98px)" fetchpriority="high">
<?php endif; ?>

<!-- Ngăn chặn hiện tượng nhấp nháy giao diện (FOUC) khi tải trang -->
<script>
    (function () {
        const saved = localStorage.getItem('theme');
        const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
        document.documentElement.setAttribute('data-theme', theme);

        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.setAttribute('content', theme === 'dark' ? '#151E1A' : '#F2F9F5');
        }

        if (localStorage.getItem('sidebar_collapsed') === 'true' && window.innerWidth >= 992) {
            document.documentElement.classList.add('sidebar-is-collapsed');
        }
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" rel="stylesheet">
<link href="<?= asset('css/variables.css') ?>" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
<link href="<?= asset('css/identity.css') ?>" rel="stylesheet">
<link href="<?= asset('css/lumi.css') ?>" rel="stylesheet">
<link href="<?= asset('css/chat.css') ?>" rel="stylesheet">

<script>
    window.APP = {
        basePath: <?= json_encode(BASE_PATH) ?>,
        csrf: <?= json_encode(App\Core\Csrf::token()) ?>
    };
</script>
