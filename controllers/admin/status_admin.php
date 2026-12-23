<?php
session_start();
require_once '../../db/db_connect.php';

if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] == 'viewer') {
    $_SESSION['alert'] = [
        'type' => 'error',
        'title' => 'ผิดพลาด',
        'text' => 'ไม่มีสิทธิ์ดำเนินการ'
    ];
    header("Location: ../../view/admin/user_employees.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

if ($id <= 0) {
    $_SESSION['alert'] = [
        'type' => 'error',
        'title' => 'ผิดพลาด',
        'text' => 'ไม่พบผู้ใช้งาน'
    ];
    header("Location: ../../view/admin/user_employees.php");
    exit;
}

// ❌ ห้ามระงับตัวเอง
if ($id == $_SESSION['admin_id']) {
    $_SESSION['alert'] = [
        'type' => 'error',
        'title' => 'ผิดพลาด',
        'text' => 'ไม่สามารถระงับบัญชีตัวเองได้'
    ];
    header("Location: ../../view/admin/user_employees.php");
    exit;
}



if ($action === 'suspend') {
    $stmt = $conn->prepare("UPDATE admin SET status='inactive' WHERE employee_id=?");
    $msg = 'ระงับพนักงานเรียบร้อย';

} elseif ($action === 'restore') {
    $stmt = $conn->prepare("UPDATE admin SET status='active' WHERE employee_id=?");
    $msg = 'ปลดระงับพนักงานเรียบร้อย';

} else {
    $_SESSION['alert'] = [
        'type' => 'error',
        'title' => 'ผิดพลาด',
        'text' => 'คำสั่งไม่ถูกต้อง'
    ];
    header("Location: ../../view/admin/user_employees.php");
    exit;
}

if (!$stmt) {
    $_SESSION['alert'] = [
        'type' => 'error',
        'title' => 'ผิดพลาด',
        'text' => $conn->error
    ];
} else {

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['alert'] = [
            'type' => 'success',
            'title' => 'สำเร็จ',
            'text' => $msg
        ];
    } else {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'ผิดพลาด',
            'text' => $stmt->error
        ];
    }

    $stmt->close();
}

header("Location: ../../view/admin/user_employees.php");
exit;
?>                                                                                                   