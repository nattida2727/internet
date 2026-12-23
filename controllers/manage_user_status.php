<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: กรุณาเข้าสู่ระบบก่อนทำรายการ']);
    exit;
}
require_once __DIR__ . '/../db/db_connect.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request Method: รองรับเฉพาะ PUT']);
    exit;
}

$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);
if (!isset($input['id']) || !isset($input['action'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Input: ข้อมูลไม่ครบถ้วน']);
    exit;
}

$id = (int)$input['id'];
$action = $input['action'];

try {
    $sql = "";
    $params = [];
    $types = "";
    $success_msg = "";

    //  Logic การจัดการ Status
    if ($action === 'suspend') {
        $sql = "UPDATE radcheck 
                SET statusId = 0, 
                    old_value = value, 
                    value = ? 
                WHERE id = ?";
        
        $types = "si";
        $params = [$revoked_pass, $id];
        $success_msg = "ระงับการใช้งานเรียบร้อยแล้ว";

    } elseif ($action === 'active') {
        
        $sql = "UPDATE radcheck 
                SET statusId = 1, 
                    value = CASE WHEN old_value IS NOT NULL AND old_value != '' THEN old_value ELSE value END,
                    old_value = NULL
                WHERE id = ?";
        
        $types = "i";
        $params = [$id];
        $success_msg = "คืนค่าการใช้งานเรียบร้อยแล้ว";

    } else {
        throw new Exception("Unknown Action: การกระทำไม่ถูกต้อง ($action)");
    }

    // Execute Database (DB1 - Main)
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception("DB Prepare Error: " . $conn->error);
    
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        
        // Execute Database (DB2 - Secondary )
        if (isset($conn2) && $conn2) {
            $stmt2 = $conn2->prepare($sql);
            if ($stmt2) {
                $stmt2->bind_param($types, ...$params);
                $stmt2->execute();
                $stmt2->close();
            }
        }

        echo json_encode([
            'status' => 'success', 
            'message' => $success_msg
        ]);

    } else {
        throw new Exception("DB Execute Failed: " . $stmt->error);
    }
    $stmt->close();

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage()
    ]);
}
?>