<?php 
session_start();
if (isset($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true) {
    header('Location: ../user_management.php');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>เข้าสู่ระบบ Admin</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/user_form.css">


</head>

<body>

<div class="login-wrapper">
    <div class="login-card">

        <div class="logo-container">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <div class="login-title">Admin Login</div>
        <div class="login-subtitle">ระบบบริหารจัดการโรงพยาบาล</div>

        <form method="POST" action="../../controllers/admin/login_check.php" autocomplete="off">

            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger text-center">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="passwordInput" class="form-control" required>
                    <span class="input-group-text" onclick="togglePassword()">
                        <i class="bi bi-eye-slash" id="toggleIcon"></i>
                    </span>
                </div>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-login px-4">
                    เข้าสู่ระบบ 
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('toggleIcon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye-slash','bi-eye');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye','bi-eye-slash');
    }
}
</script>

</body>
</html>