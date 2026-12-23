<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $current_page = basename($_SERVER['PHP_SELF']);
    $current_role = $_SESSION['admin_role'] ?? 'viewer';
    $is_superadmin = ($current_role === 'superadmin');

    if (!isset($_SESSION['admin_loggedin'])) {
        header("Location: ../login_form.php");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Admin System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>

</style>
</head>

<body>
<div class="admin-layout">

<?php include __DIR__.'/sidebar_superadmin.php'; ?>

<?php include __DIR__.'/navbar.php'; ?> 

<div class="admin-content">