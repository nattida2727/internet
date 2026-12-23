<nav class="navbar navbar-dark navbar-custom sticky-top">
<div class="container-fluid">

<span class="navbar-brand fw-bold">
<i class="fas fa-network-wired me-2"></i>Internet Manager
</span>

<div>
<?php if (($_SESSION['admin_role'] ?? '') === 'superadmin'): ?>
<span class="badge bg-danger me-2">SUPERADMIN</span>
<?php endif; ?>

<a href="../controllers/admin/logout.php"
class="btn btn-outline-light btn-sm rounded-pill px-3">
ออกจากระบบ
</a>
</div>

</div>
</nav>