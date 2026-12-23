<?php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: กรุณาเข้าสู่ระบบก่อนทำรายการ']);
    exit;
}

require_once __DIR__ . '/../db/db_connect.php'; 
$id = null;
$action = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $id = $_POST['id'] ?? null;
    $action = $_POST['action'] ?? null;
    
    if (empty($id) || empty($action)) {
        $inputJSON = file_get_contents('php://input');
        $input = json_decode($inputJSON, true);
        if ($input) {
            $id = $input['id'] ?? null;
            $action = $input['action'] ?? null;
        }
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request Method: ต้องใช้ POST เท่านั้น']);
    exit;
}

if (empty($id) || empty($action)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Input: ข้อมูลไม่ครบถ้วน']);
    exit;
}

$id = (int)$id;

try {
    $sql = "";
    $params = [];
    $types = "";
    $success_msg = "";

    if ($action === 'suspend') {
        $revoked_pass = "REVOKED_" . date("YmdHis") . "_" . rand(100, 999);
        
        //อัปเดต: เก็บสถานะ=0, ย้ายรหัสปัจจุบันไป old_value, ใส่รหัสล็อกใหม่
        $sql = "UPDATE radcheck 
                SET statusId = 0, 
                    old_value = value, 
                    value = ? 
                WHERE id = ?";
        $types = "si";
        $params = [$revoked_pass, $id];
        $success_msg = "ระงับการใช้งานเรียบร้อยแล้ว";

    } elseif ($action === 'active' || $action === 'restore') { 
        // [กรณีคืนค่า]
        
        // ตรวจสอบก่อนว่าตารางรองรับ NULL หรือไม่? 
        // Logic: ถ้า old_value มีค่า ให้เอากลับมาใส่ value แล้วเคลียร์ old_value
        // ถ้า old_value ว่าง (ไม่มีประวัติ) ให้คงค่า value เดิมไว้ แค่ปลดล็อกสถานะ
        $sql = "UPDATE radcheck 
                SET statusId = 1, 
                    value = CASE WHEN old_value IS NOT NULL AND old_value != '' THEN old_value ELSE value END,
                    old_value = NULL 
                WHERE id = ?";
        
        $types = "i";
        $params = [$id];
        $success_msg = "คืนค่าการใช้งานเรียบร้อยแล้ว";

    } else {
        throw new Exception("Unknown Action: ไม่รู้จักคำสั่ง '$action'");
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception("DB Prepare Error: " . $conn->error);
    
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        
        if (isset($conn2) && $conn2) {
            $stmt2 = $conn2->prepare($sql);
            if ($stmt2) {
                $stmt2->bind_param($types, ...$params);
                $stmt2->execute();
                $stmt2->close();
            }
        }
        
        echo json_encode(['status' => 'success', 'message' => $success_msg]);
    } else {
        // ดักจับ Error กรณี old_value ไม่รองรับ NULL
        if (strpos($stmt->error, "cannot be null") !== false) {
             throw new Exception("Database Error: คอลัมน์ old_value ไม่รองรับค่าว่าง (NULL) กรุณาแก้ Structure ใน Database");
        }
        throw new Exception("DB Execute Failed: " . $stmt->error);
    }
    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>