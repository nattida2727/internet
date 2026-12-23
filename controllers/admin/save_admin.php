<?php
session_start();
require_once '../../db/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] == 'viewer') {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'ผิดพลาด', 'text' => 'ไม่มีสิทธิ์'];
        header("Location: ../../view/admin/user_employees.php"); 
        exit;
    }

    $name = $_POST['name'];
    $position = $_POST['position'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = $_POST['role'];

    try {
        if ($password !== $confirm) throw new Exception("รหัสผ่านไม่ตรงกัน");

        $check = $conn->prepare("SELECT employee_id FROM admin WHERE User_name = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) throw new Exception("Username นี้มีแล้ว");

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO admin (admin_name, admin_position, User_name, Password, role, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $name, $position, $username, $hash, $role);

        if ($stmt->execute()) {
            $_SESSION['alert'] = ['type' => 'success', 'title' => 'สำเร็จ', 'text' => 'เพิ่มพนักงานเรียบร้อย'];
        }

    } catch (Exception $e) {
        $_SESSION['alert'] = ['type' => 'warning', 'title' => 'แจ้งเตือน', 'text' => $e->getMessage()];
    }

    header("Location: ../../view/admin/user_employees.php");
    exit;
}
?>