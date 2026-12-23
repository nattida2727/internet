<?php
require_once __DIR__ . '/../db/db_connect.php';

if (!isset($_SESSION['admin_loggedin'])) {
    header("Location: ../auth/login_form.php");
    exit;
}

date_default_timezone_set('Asia/Bangkok');
// แสดงค่าแบบปี
$selected_year = isset($_GET['filter_year']) ? (int)$_GET['filter_year'] : (int)date('Y');

// แสดงรายชื่อผู้ใช้ทั้งหมด แสดดงสถานะการใช้งาน 
$stats = [
    'total'     => $conn->query("SELECT COUNT(*) FROM radcheck")->fetch_row()[0],
    'active'    => $conn->query("SELECT COUNT(*) FROM radcheck WHERE statusId = 1")->fetch_row()[0],
    'suspended' => $conn->query("SELECT COUNT(*) FROM radcheck WHERE statusId = 0")->fetch_row()[0],
    'today'     => $conn->query("SELECT COUNT(*) FROM radcheck WHERE DATE(created_at) = CURDATE()")->fetch_row()[0],
    'month'     => $conn->query("SELECT COUNT(*) FROM radcheck WHERE MONTH(created_at)=MONTH(CURRENT_DATE()) AND YEAR(created_at)=YEAR(CURRENT_DATE())")->fetch_row()[0]
];

$admins_sql = "SELECT admin_name, admin_position AS user_name, role, created_at 
               FROM admin 
               ORDER BY created_at DESC LIMIT 5";

$admins_res = $conn->query($admins_sql);

if (!$admins_res) {
    die("SQL Error: " . $conn->error);
}
// เปรีรยนเทียบการเพิ่มข้อมูลผู้ใช้งานในแต่ละอาทิตย์
$chart_data = ['labels' => [], 'values' => []];

$stmt_7d = $conn->prepare("SELECT COUNT(*) FROM radcheck WHERE DATE(created_at) = ?");
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $display = date('d M', strtotime($date));

    $stmt_7d->bind_param("s", $date);
    $stmt_7d->execute();
    $count = $stmt_7d->get_result()->fetch_row()[0];

    $chart_data['labels'][] = $display;
    $chart_data['values'][] = $count;
}
$stmt_7d->close();

// แสดงรายชื่อผู้ใช้ที่ถูกเพิ่มในแต่ละเดือนว่าเพิ่มเท่าไหร่ในแต่ละเดือนของปีที่เลือก
$yearly_labels = ["ม.ค.","ก.พ.","มี.ค.","เม.ย.","พ.ค.","มิ.ย.","ก.ค.","ส.ค.","ก.ย.","ต.ค.","พ.ย.","ธ.ค."];
$yearly_internet = array_fill(0, 12, 0);
$yearly_staff = array_fill(0, 12, 0);

/* Internet */
$stmt_i = $conn->prepare("SELECT MONTH(created_at), COUNT(*) 
                          FROM radcheck 
                          WHERE YEAR(created_at)=?
                          GROUP BY MONTH(created_at)");
$stmt_i->bind_param("i", $selected_year);
$stmt_i->execute();
$res_i = $stmt_i->get_result();

while($r = $res_i->fetch_row()){
    $yearly_internet[$r[0]-1] = (int)$r[1];
}


$stmt_s = $conn->prepare("SELECT MONTH(created_at), COUNT(*) 
                          FROM admin 
                          WHERE YEAR(created_at)=?
                          GROUP BY MONTH(created_at)");
$stmt_s->bind_param("i", $selected_year);
$stmt_s->execute();
$res_s = $stmt_s->get_result();

while($r = $res_s->fetch_row()){
    $yearly_staff[$r[0]-1] = (int)$r[1];
}

$log_limit = 50;

/* รับค่าค้นหา */
$log_username  = $_GET['log_username'] ?? '';
$log_date_from = $_GET['log_date_from'] ?? '';
$log_date_to   = $_GET['log_date_to'] ?? '';

$where = [];
$params = [];
$types = "";

/* ค้นหา username */
if (!empty($log_username)) {
    $where[] = "l.target_username LIKE ?";
    $params[] = "%{$log_username}%";
    $types .= "s";
}

/* วันที่เริ่ม */
if (!empty($log_date_from)) {
    $where[] = "DATE(l.created_at) >= ?";
    $params[] = $log_date_from;
    $types .= "s";
}

/* วันที่สิ้นสุด */
if (!empty($log_date_to)) {
    $where[] = "DATE(l.created_at) <= ?";
    $params[] = $log_date_to;
    $types .= "s";
}

$whereClause = "";
if (!empty($where)) {
    $whereClause = "WHERE " . implode(" AND ", $where);
}

$logs_sql = "SELECT l.*, r.name as target_real_name 
             FROM user_logs l 
             LEFT JOIN radcheck r ON l.target_username = r.username 
             $whereClause
             ORDER BY l.created_at DESC
             LIMIT ?";

$stmt_l = $conn->prepare($logs_sql);

$params[] = $log_limit;
$types .= "i";

$stmt_l->bind_param($types, ...$params);
$stmt_l->execute();
$logs_res = $stmt_l->get_result();