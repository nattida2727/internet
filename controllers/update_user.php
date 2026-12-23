<?php
session_start();
require_once __DIR__ . '/../db/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $dept_input = trim($_POST['department']);
    $username = trim($_POST['username']);
    $expiry = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;
    $password = trim($_POST['value']);
    $new_statusId = isset($_POST['statusId']) ? (int)$_POST['statusId'] : 1;

    $admin_name = $_SESSION['admin_username'] ?? 'unknown';

    $depCode = "";
    $depName = "";
    $transaction_started = false;

    function write_user_log($conn, $target_username, $action, $admin_name, $details) {
        $sql = "INSERT INTO user_logs(target_username, action_type, admin_name, details)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $target_username, $action, $admin_name, $details);
        $stmt->execute();
        $stmt->close();
    }

    try {

        // ดึงข้อมูลเดิม เพื่อเปรียบเทียบและบันทึก log เพื่อความถูกต้อง
        $stmt_old = $conn->prepare("SELECT name, value, department, statusId FROM radcheck WHERE username = ?");
        $stmt_old->bind_param("s", $username);
        $stmt_old->execute();
        $old_data = $stmt_old->get_result()->fetch_assoc();
        $stmt_old->close();

        if (!$old_data) throw new Exception("ไม่พบข้อมูลผู้ใช้งานในระบบ");

        // จัดการหน่วยงาน
        if (strpos($dept_input, '|') !== false) {
            $parts = explode("|", $dept_input);
            $depCode = (int)$parts[0];
            $depName = $parts[1];
        } else {
            $depName = $dept_input;

            $stmt_dept = $conn->prepare("SELECT dep_code_id FROM department WHERE dep_code_name = ? LIMIT 1");
            $stmt_dept->bind_param("s", $depName);
            $stmt_dept->execute();
            $existing_dept = $stmt_dept->get_result()->fetch_assoc();
            $stmt_dept->close();

            if ($existing_dept) {
                $depCode = (int)$existing_dept['dep_code_id'];
            } else {
                $res_max = $conn->query("SELECT MAX(CAST(dep_code_id AS UNSIGNED)) as max_id FROM department");
                $max_id = (int)$res_max->fetch_assoc()['max_id'];
                $depCode = ($max_id <= 0) ? 1 : ($max_id + 1);

                $sql_ins_dept = "INSERT INTO department (dep_code_id, dep_code_name, is_active) VALUES (?, ?, 1)";

                $stmt_d1 = $conn->prepare($sql_ins_dept);
                $stmt_d1->bind_param("is", $depCode, $depName);
                $stmt_d1->execute();
                $stmt_d1->close();

                if (isset($conn2)) {
                    $stmt_d2 = $conn2->prepare($sql_ins_dept);
                    $stmt_d2->bind_param("is", $depCode, $depName);
                    $stmt_d2->execute();
                    $stmt_d2->close();
                }
            }
        }

        // ===== ตรวจสอบการแก้ไขข้อมูล=====
        $changes = [];
        $action_type = 'UPDATE';

        if ($old_data['name'] !== $name)
            $changes[] = "แก้ชื่อจาก '{$old_data['name']}' เป็น '$name'";

        if ($old_data['department'] !== $depName)
            $changes[] = "ย้ายแผนกจาก '{$old_data['department']}' เป็น '$depName'";

        if (!empty($password) && $old_data['value'] !== $password)
            $changes[] = "เปลี่ยนรหัสผ่าน";

        if ($old_data['statusId'] != $new_statusId) {
            if ($new_statusId == 0) {
                $changes[] = "ระงับการใช้งาน";
                $action_type = 'SUSPEND';
            } else {
                $changes[] = "เปิดใช้งานปกติ";
                $action_type = 'RESTORE';
            }
        }

        
        $conn->begin_transaction();
        if (isset($conn2)) $conn2->begin_transaction();
        $transaction_started = true;

        if (!empty($password)) {
            $sql = "UPDATE radcheck SET name=?, dep_code_id=?, department=?, expiry_date=?, value=?, statusId=? WHERE username=?";
            $types = "sisssis";
            $params = [$name, $depCode, $depName, $expiry, $password, $new_statusId, $username];
        } else {
            $sql = "UPDATE radcheck SET name=?, dep_code_id=?, department=?, expiry_date=?, statusId=? WHERE username=?";
            $types = "sissis";
            $params = [$name, $depCode, $depName, $expiry, $new_statusId, $username];
        }

        $db_list = [$conn];
        if (isset($conn2)) $db_list[] = $conn2;

        foreach ($db_list as $db) {
            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            if (!$stmt->execute()) throw new Exception("Update Fail: " . $stmt->error);
            $stmt->close();
        }

        // ===== บันทึก =====
        $conn->commit();
        if (isset($conn2)) $conn2->commit();

        // ===== บันทึก Log เพื่อดึงว่าใครทำอะไรไปแสดงบนหน้าdashboard =====
        if (!empty($changes)) {
            $log_details = implode(", ", $changes);
            write_user_log($conn, $username, $action_type, $admin_name, $log_details);
        } else {
            write_user_log($conn, $username, 'UPDATE', $admin_name, "บันทึกข้อมูลโดยไม่มีการแก้ไข");
        }

        $_SESSION['alert'] = [
            'type' => 'success',
            'title' => 'สำเร็จ',
            'text' => 'อัปเดตข้อมูลเรียบร้อยแล้ว'
        ];

    } catch (Exception $e) {

        if ($transaction_started) {
            $conn->rollback();
            if (isset($conn2)) $conn2->rollback();
        }

        write_user_log(
            $conn,
            $username ?? 'unknown',
            'UPDATE',
            $admin_name,
            "แก้ไขไม่สำเร็จ: " . $e->getMessage()
        );

        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'ผิดพลาด',
            'text' => $e->getMessage()
        ];
    }

    header("Location: ../view/user_management.php");
    exit;
}
?>