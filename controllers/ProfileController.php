<?php

session_start();

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: ../auth/login_form.php");
    exit;
}

if (!isset($_SESSION['current_profile_id'])) {
    header("Location: ../user_management.php"); 
    exit;
}

require_once __DIR__ . '/../db/db_connect.php'; 

$id = $_SESSION['current_profile_id'];
$user = null;
$firstChar = 'U';

try {
    $sql = "SELECT radcheck.*, department.dep_code_name 
            FROM radcheck 
            LEFT JOIN department ON radcheck.dep_code_id = department.dep_code_id 
            WHERE radcheck.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Helper: สร้างตัวอักษรแรกสำหรับ Avatar
        $firstChar = mb_substr($user['name'] ?? 'U', 0, 1);
    } else {
        echo "<script>
                alert('ไม่พบข้อมูลผู้ใช้งาน (อาจถูกลบไปแล้ว)'); 
                window.location.href = '../user_management.php'; 
              </script>";
        exit;
    }
    $stmt->close();
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>