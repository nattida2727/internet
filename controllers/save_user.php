<?php
session_start();
require_once __DIR__ . '/../db/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

if (!function_exists('write_log')) {
    function write_log($conn, $target_username, $action_type, $details = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $admin_name = $_SESSION['admin_username'] ?? 'System';

        $sql = "INSERT INTO user_logs 
                (target_username, action_type, admin_name, details) 
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;

        $stmt->bind_param("ssss", $target_username, $action_type, $admin_name, $details);
        $stmt->execute();
        $stmt->close();

        return true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = htmlspecialchars(trim($_POST['name']));
    $dept_input = trim($_POST['department']);
    $username = htmlspecialchars(trim($_POST['username']));
    $password = trim($_POST['value']);
    $expiry = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;

    $depCode = null;
    $depName = null;
    $transaction_started = false;

    // ตรวจสอบว่ามีฐานข้อมูลที่ 2 หรือไม่
    $has_conn2 = (isset($conn2) && $conn2);

    try {
        if (!empty($dept_input)) {
            // สร้างหน่วยงานใหม่
            if (strpos($dept_input, 'NEW|') === 0) {
                $depName = trim(str_replace('NEW|', '', $dept_input));

                // เช็คว่ามีอยู่แล้วไหม
                $stmt = $conn->prepare("SELECT dep_code_id FROM department WHERE dep_code_name = ? LIMIT 1");
                $stmt->bind_param("s", $depName);
                $stmt->execute();
                $found = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($found) {
                    $depCode = $found['dep_code_id'];
                } else {
                    $res_max = $conn->query("SELECT MAX(dep_code_id) as max_id FROM department");
                    $max_id = (int)$res_max->fetch_assoc()['max_id'];
                    $depCode = $max_id + 1;

                    $sql = "INSERT INTO department (dep_code_id, dep_code_name, is_active) VALUES (?, ?, 1)";
                    
                    $stmt1 = $conn->prepare($sql);
                    $stmt1->bind_param("is", $depCode, $depName);
                    $stmt1->execute();
                    $stmt1->close();

                    if ($has_conn2) {
                        $stmt2 = $conn2->prepare($sql);
                        $stmt2->bind_param("is", $depCode, $depName);
                        $stmt2->execute();
                        $stmt2->close();
                    }
                }
            }
            else if (strpos($dept_input, '|') !== false) {
                list($depCode, $depName) = explode("|", $dept_input);
            }
            else {
                $depName = $dept_input;

                $stmt = $conn->prepare("SELECT dep_code_id FROM department WHERE dep_code_name = ? LIMIT 1");
                $stmt->bind_param("s", $depName);
                $stmt->execute();
                $found = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($found) {
                    $depCode = $found['dep_code_id'];
                } else {
                    $res_max = $conn->query("SELECT MAX(dep_code_id) as max_id FROM department");
                    $max_id = (int)$res_max->fetch_assoc()['max_id'];
                    $depCode = $max_id + 1;

                    $sql = "INSERT INTO department (dep_code_id, dep_code_name, is_active) VALUES (?, ?, 1)";
                    
                    $stmt1 = $conn->prepare($sql);
                    $stmt1->bind_param("is", $depCode, $depName);
                    $stmt1->execute();
                    $stmt1->close();

                    if ($has_conn2) {
                        $stmt2 = $conn2->prepare($sql);
                        $stmt2->bind_param("is", $depCode, $depName);
                        $stmt2->execute();
                        $stmt2->close();
                    }
                }
            }
        }

        // เริ่ม Transaction
        $conn->begin_transaction();
        if ($has_conn2) $conn2->begin_transaction();
        $transaction_started = true;

        // เช็ค username ซ้ำในทุกฐานข้อมูลที่มี
        $dbs_to_check = [$conn];
        if ($has_conn2) $dbs_to_check[] = $conn2;

        foreach ($dbs_to_check as $db) {
            $stmt = $db->prepare("SELECT username FROM radcheck WHERE username=?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $stmt->close();
                throw new Exception("ชื่อผู้ใช้งาน ($username) มีในระบบแล้ว");
            }
            $stmt->close();
        }

        // เพิ่มผู้ใช้งาน internet ใหม่
        $sql_user = "INSERT INTO radcheck(username, value, name, dep_code_id, department, expiry_date, created_at)
                     VALUES(?, ?, ?, ?, ?, ?, NOW())";

        $stmt1 = $conn->prepare($sql_user);
        $stmt1->bind_param("ssssss", $username, $password, $name, $depCode, $depName, $expiry);
        $stmt1->execute();
        $stmt1->close();

        if ($has_conn2) {
            $stmt2 = $conn2->prepare($sql_user);
            $stmt2->bind_param("ssssss", $username, $password, $name, $depCode, $depName, $expiry);
            $stmt2->execute();
            $stmt2->close();
        }

        // ยืนยันข้อมูล
        $conn->commit();
        if ($has_conn2) $conn2->commit();

        write_log($conn, $username, 'INSERT', 'เพิ่มผู้ใช้งาน Internet');

        $_SESSION['alert'] = ['type'=>'success','title'=>'สำเร็จ','text'=>'เพิ่มผู้ใช้งานเรียบร้อย'];

    } catch (Exception $e) {

        // ยกเลิกข้อมูลเมื่อเกิดข้อผิดพลาด
        if ($transaction_started) {
            $conn->rollback();
            if ($has_conn2) $conn2->rollback();
        }

        $_SESSION['alert'] = ['type'=>'error','title'=>'ผิดพลาด','text'=>$e->getMessage()];
    }

    header("Location: ../view/user_management.php");
    exit;
}
?>