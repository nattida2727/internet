<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = $baseUrl ?? '/interner_V2';

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: {$baseUrl}/view/admin/login_form.php");
    exit;
}

require_once __DIR__ . '/../db/db_connect.php';

$current_role = $_SESSION['admin_role'] ?? 'viewer';
$role_key     = strtolower(trim((string)$current_role));

$is_viewer   = ($role_key === 'viewer');
$can_manage  = in_array($role_key, ['employee', 'admin', 'superadmin'], true);
$can_suspend = in_array($role_key, ['admin', 'superadmin'], true);

$search_name = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$search_dept = isset($_GET['dept']) ? trim((string)$_GET['dept']) : '';

$limit  = 15;
$page   = (isset($_GET['page']) && is_numeric($_GET['page'])) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$condition = " WHERE 1=1 ";
$params    = [];
$types     = "";

if ($search_name !== '') {
    $condition .= " AND (radcheck.name LIKE ? OR radcheck.username LIKE ?)";
    $types .= "ss";
    $search_term = "%" . $search_name . "%";
    $params[] = $search_term;
    $params[] = $search_term;
}
if ($search_dept !== '' && $search_dept !== 'ทั้งหมด') {
    $condition .= " AND department.dep_code_name = ?";
    $types .= "s";
    $params[] = $search_dept;
}

// นับยอดรวม และแยกสถานะ (1 = ปกติ, 0 = ระงับ ให้ตรงกับ user_management.php)
$sql_count = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN radcheck.statusId = 1 THEN 1 ELSE 0 END) AS total_active,
                SUM(CASE WHEN radcheck.statusId = 0 THEN 1 ELSE 0 END) AS total_suspended
              FROM radcheck
              LEFT JOIN department ON radcheck.dep_code_id = department.dep_code_id" . $condition;

$stmt_count = $conn->prepare($sql_count);
if ($stmt_count) {
    if (!empty($params)) {
        $stmt_count->bind_param($types, ...$params);
    }
    $stmt_count->execute();
    $row_count = $stmt_count->get_result()->fetch_assoc() ?? [];
    $stmt_count->close();
} else {
    $row_count = [];
}

$total_records   = (int)($row_count['total'] ?? 0);
$total_active    = (int)($row_count['total_active'] ?? 0);
$total_suspended = (int)($row_count['total_suspended'] ?? 0);
$total_pages     = max(1, (int)ceil($total_records / $limit));

$sql = "SELECT radcheck.*, department.dep_code_name
        FROM radcheck
        LEFT JOIN department ON radcheck.dep_code_id = department.dep_code_id"
        . $condition . " ORDER BY radcheck.id DESC LIMIT ?, ?";

$query_types  = $types . "ii";
$query_params = array_merge($params, [$offset, $limit]);

$users = [];
try {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('ไม่สามารถเตรียมคำสั่งดึงข้อมูลผู้ใช้ได้');
    }
    $stmt->bind_param($query_types, ...$query_params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
} catch (Throwable $e) {
    $error_message = "Error: " . $e->getMessage();
}

// แสดงข้อมูลแผนกทั้งหมด
$departments = [];
$res_dept = $conn->query("SELECT dep_code_id, dep_code_name FROM department WHERE is_active = 1 ORDER BY dep_code_name ASC");
if ($res_dept) {
    while ($row = $res_dept->fetch_assoc()) {
        $departments[] = [
            'dep_code_id'   => $row['dep_code_id'],
            'dep_code_name' => $row['dep_code_name'],
        ];
    }
}

if (!function_exists('current_admin_username')) {
    function current_admin_username()
    {
        return $_SESSION['admin_username'] ?? $_SESSION['admin_name'] ?? 'Admin';
    }
}
