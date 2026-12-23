<?php
session_start();
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: ../auth/login_form.php"); 
    exit;
}

require_once __DIR__ . '/../db/db_connect.php'; 

$alert = null;
$mode = 'add'; 
$user_data = [
    'id' => '', 'username' => '', 'value' => '', 
    'name' => '', 'dep_code_id' => '', 
    'statusId' => 1, 'expiry_date' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && !isset($_POST['username'])) {
    $_SESSION['current_edit_id'] = $_POST['id'];
    header("Location: user_form.php"); 
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'new') {
    unset($_SESSION['current_edit_id']);
    header("Location: user_form.php");
    exit;
}

if (isset($_SESSION['current_edit_id'])) {
    $mode = 'edit';
    $id = $_SESSION['current_edit_id'];
    
    $stmt = $conn->prepare("SELECT * FROM radcheck WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    } else {
        unset($_SESSION['current_edit_id']);
        $mode = 'add'; 
    }
    $stmt->close();
}

$departments = [];
$res_dept = $conn->query("SELECT dep_code_id, dep_code_name FROM department WHERE is_active = 1 ORDER BY dep_code_name ASC");
while($row = $res_dept->fetch_assoc()) { $departments[] = $row; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_form'])) {
    
    $is_put_request = (isset($_POST['_method']) && $_POST['_method'] === 'PUT');

    $id          = $_POST['id'] ?? null;
    $username    = trim($_POST['username']);
    $password    = $_POST['value'];
    $name        = trim($_POST['name']);
    $dep_code_id = $_POST['department'];
    $statusId    = $_POST['statusId']; 
    $expiry      = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;

    try {
        if (strlen($username) < 4) throw new Exception("Username ต้องมี 4 ตัวอักษรขึ้นไป");
        if (empty($dep_code_id)) throw new Exception("กรุณาเลือกหน่วยงาน");

        $sql_main = "";
        $types = "";
        $params = [];
        $check_sql = "";
        $check_stmt = null;
        if (!$is_put_request) {

            $check_sql = "SELECT id FROM radcheck WHERE username = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $username);
            
            $sql_main = "INSERT INTO radcheck (username, attribute, op, value, name, dep_code_id, statusId, expiry_date, created_at) VALUES (?, 'Cleartext-Password', ':=', ?, ?, ?, ?, ?, NOW())";
            $types = "sssiis";
            $params = [$username, $password, $name, $dep_code_id, $statusId, $expiry];

        } else {

            // ตรวจสอบ Username ซ้ำกับคนอื่นที่ไม่ใช่ตัวเอง
            $check_sql = "SELECT id FROM radcheck WHERE username = ? AND id != ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("si", $username, $id);

            if (!empty($password)) {
                $sql_main = "UPDATE radcheck SET username=?, value=?, name=?, dep_code_id=?, statusId=?, expiry_date=? WHERE id=?";
                $types = "sssiisi";
                $params = [$username, $password, $name, $dep_code_id, $statusId, $expiry, $id];
            } else {
                $sql_main = "UPDATE radcheck SET username=?, name=?, dep_code_id=?, statusId=?, expiry_date=? WHERE id=?";
                $types = "ssiisi";
                $params = [$username, $name, $dep_code_id, $statusId, $expiry, $id];
            }
        }

        // เช็คซ้ำ
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) throw new Exception("DUPLICATE_USER");
        $check_stmt->close();

        // บันทึก DB1
        $stmt1 = $conn->prepare($sql_main);
        $stmt1->bind_param($types, ...$params);
        $res1 = $stmt1->execute();
        $stmt1->close();
        
        // บันทึก DB2 (ถ้ามี)
        $res2 = true;
        if (isset($conn2) && $conn2) {
            $stmt2 = $conn2->prepare($sql_main);
            $stmt2->bind_param($types, ...$params);
            $res2 = $stmt2->execute();
            $stmt2->close();
        }

        if ($res1 && $res2) {
            $alert = ['type' => 'success', 'title' => 'บันทึกสำเร็จ', 'text' => 'ดำเนินการเรียบร้อยแล้ว'];
            
            // ล้าง Session ID เมื่อบันทึกเสร็จ (เฉพาะกรณีแก้ไข)
            if ($is_put_request) {
                 unset($_SESSION['current_edit_id']);
            }

            echo "<script>setTimeout(function(){ window.location.href = 'user_management.php'; }, 2000);</script>";
        } else {
            throw new Exception("บันทึกไม่สำเร็จ");
        }

    } catch (Exception $e) {
        if ($e->getMessage() == "DUPLICATE_USER") {
            $alert = ['type' => 'warning', 'title' => 'ข้อมูลซ้ำ', 'text' => 'Username นี้มีผู้อื่นใช้งานแล้ว'];
        } else {
            $alert = ['type' => 'error', 'title' => 'เกิดข้อผิดพลาด', 'text' => $e->getMessage()];
        }
        
        $user_data['username'] = $username;
        $user_data['name'] = $name;
        $user_data['dep_code_id'] = $dep_code_id;
        $user_data['statusId'] = $statusId;
        $user_data['expiry_date'] = $expiry;
    }
}
?>