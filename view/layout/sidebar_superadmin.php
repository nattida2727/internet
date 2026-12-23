<?php
$baseUrl = $baseUrl ?? '/interner_V2';
$isSuperAdmin = !empty($is_superadmin) || (($_SESSION['admin_role'] ?? '') === 'superadmin');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$menuItems = [
    [
        'href' => $baseUrl . '/view/dashboard.php',
        'icon' => 'fas fa-chart-line',
        'label' => 'Dashboard',
        'active' => str_ends_with($currentPath, '/view/dashboard.php') || $currentPage === 'dashboard.php',
    ],
    [
        'href' => $baseUrl . '/view/user_management.php',
        'icon' => 'fas fa-users',
        'label' => 'จัดการผู้ใช้งาน',
        'active' => str_ends_with($currentPath, '/view/user_management.php') || $currentPage === 'user_management.php',
    ],
    [
        'href' => $baseUrl . '/view/admin/user_employees.php',
        'icon' => 'fas fa-user-cog',
        'label' => 'จัดการพนักงาน',
        'active' => str_ends_with($currentPath, '/view/admin/user_employees.php') || $currentPage === 'user_employees.php',
    ],
];
?>

<?php if ($isSuperAdmin): ?>
<aside class="admin-sidebar shadow-lg">
    <div class="sidebar-header text-center">
        <div class="logo-circle mb-2">
            <i class="fas fa-shield-alt" aria-hidden="true"></i>
        </div>
        <div class="fw-bold">SUPER ADMIN</div>
        <small class="text-light opacity-75">Control Panel</small>
    </div>

    <nav class="sidebar-menu py-5" aria-label="เมนูผู้ดูแลระบบสูงสุด">
        <?php foreach ($menuItems as $item): ?>
            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
               class="sidebar-link<?= $item['active'] ? ' active' : '' ?>"
               <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                <i class="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
<?php endif; ?>
