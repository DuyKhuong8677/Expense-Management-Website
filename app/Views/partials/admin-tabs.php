<?php
/** Thanh chuyển giữa các trang quản trị. Biến: $adminTab */
$tabs = [
    'tong-quan'  => ['admin', 'Thống kê', 'chart-bar'],
    'nguoi-dung' => ['admin/nguoi-dung', 'Người dùng', 'users'],
    'danh-muc'   => ['admin/danh-muc', 'Danh mục mặc định', 'tag'],
    'gop-y'      => ['admin/gop-y', 'Góp ý', 'chat-circle-text'],
];
?>
<ul class="nav nav-pills admin-tabs mb-3 gap-2" aria-label="Trang quản trị">
    <?php foreach ($tabs as $key => [$path, $label, $icon]): ?>
        <li class="nav-item">
            <a class="nav-link<?= $adminTab === $key ? ' active' : '' ?>" href="<?= url($path) ?>"<?= $adminTab === $key ? ' aria-current="page"' : '' ?>>
                <i class="ph ph-<?= e($icon) ?>" aria-hidden="true"></i> <span><?= e($label) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
