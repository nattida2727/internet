<?php
session_start();
require_once '../../db/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] == 'viewer') {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'ผิดพลาด', 'text' => 'ไม่มีสิทธิ์แก้ไขข้อมูล'];
        header("Location: ../../view/admin/user_employees.php"); 
        exit;
    }

    $emp_id   = $_POST['id'] ?? null; 
    $name     = $_POST['name'] ?? '';
    $position = $_POST['position'] ?? '-';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? ''; 
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'viewer';

    try {
        if (empty($emp_id)) {
            throw new Exception("ไม่พบรหัสอ้างอิงของพนักงาน (ID)");
        }

        // ตรวจสอบ Username ซ้ำ (ต้องไม่ซ้ำกับคนอื่น ยกเว้น ID ตัวเอง)
        $check = $conn->prepare("SELECT employee_id FROM admin WHERE User_name = ? AND employee_id != ?");
        $check->bind_param("si", $username, $emp_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            throw new Exception("Username นี้ถูกใช้งานโดยผู้อื่นแล้ว");
        }

        //  แก้ไขรหัสผ่าน 
        if (!empty($password)) {
            // กรณีมีการกรอกรหัสผ่านใหม่
            if ($password !== $confirm) {
                throw new Exception("รหัสผ่านใหม่ไม่ตรงกัน");
            }
            
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE admin SET admin_name = ?, admin_position = ?, User_name = ?, Password = ?, role = ? WHERE employee_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $name, $position, $username, $hash, $role, $emp_id);
        } else {
            $sql = "UPDATE admin SET admin_name = ?, admin_position = ?, User_name = ?, role = ? WHERE employee_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $name, $position, $username, $role, $emp_id);
        }

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['alert'] = ['type' => 'success', 'title' => 'สำเร็จ', 'text' => 'แก้ไขข้อมูลพนักงานเรียบร้อย'];
            } else {
                $_SESSION['alert'] = ['type' => 'info', 'title' => 'แจ้งเตือน', 'text' => 'ไม่มีการเปลี่ยนแปลงข้อมูลใดๆ'];
            }
        } else {
            throw new Exception("ไม่สามารถบันทึกข้อมูลได้: " . $stmt->error);
        }

    } catch (Exception $e) {
        $_SESSION['alert'] = ['type' => 'warning', 'title' => 'แจ้งเตือน', 'text' => $e->getMessage()];
    }

    header("Location: ../../view/admin/user_employees.php");
    exit;
}
?>