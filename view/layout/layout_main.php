<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_loggedin'])) {
    header("Location: /inter/login_form.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_role = $_SESSION['admin_role'] ?? 'viewer';
$is_superadmin = ($current_role === 'superadmin');

/* ===== 3. บังคับสิทธิ์เข้าเฉพาะหน้า ===== */
if (isset($require_superadmin) && $require_superadmin === true && !$is_superadmin) {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าหน้านี้');history.back();</script>";
    exit;
}

if (isset($allow_roles) && is_array($allow_roles)) {
    if (!in_array($current_role, $allow_roles)) {
        echo "<script>alert('คุณไม่มีสิทธิ์เข้าหน้านี้');history.back();</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Admin System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/internet_V2/assets/css/layout.css">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>

<body>
<div class="admin-layout">

<?php if ($is_superadmin): ?>
    <?php include __DIR__.'/sidebar_superadmin.php'; ?>
<?php endif; ?>

<div class="admin-main" style="margin-left:<?= $is_superadmin ? '240px' : '0' ?>">

<?php if ($is_superadmin): ?>

<nav class="navbar navbar-dark navbar-custom sticky-top shadow-sm px-4">
    <span class="navbar-brand fw-bold">
        <i class="fas fa-network-wired me-2"></i>Internet Manager
    </span>

    <div>
        <span class="badge bg-danger">SUPERADMIN</span>
        <a href="../controllers/admin/logout.php"
           class="btn btn-outline-light btn-sm rounded-pill px-3"
           onclick="confirmLogout(event, this.href)">
           <i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ
        </a>
    </div>
</nav>

<?php else: ?>

<nav class="navbar navbar-dark bg-dark mb-4 px-4 py-3" style="min-height: 72px;">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold" style="color: #eceff1;">
            <i class="fas fa-network-wired me-2"></i>Internet Manager
        </span>

        <div class="d-flex align-items-center gap-3">
            <span class="fw-medium text-white-50 d-none d-md-block">
                <i class="fas fa-user-circle me-1"></i>
                <?= htmlspecialchars(current_admin_username()); ?>
                <span class="badge bg-warning text-dark ms-1">
                    <?= ucfirst($current_role); ?>
                </span>
            </span>

            <a href="../controllers/admin/logout.php"
               class="btn btn-outline-light btn-sm rounded-pill px-3"
               onclick="confirmLogout(event, this.href)">
               <i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ   
            </a>
        </div>
       
    </div>
</nav>

<?php endif; ?>

<script src="/internet_V2/assets/js/layout.js"></script>

<div class="admin-content">