<?php
session_start();
require_once '../../db/db_connect.php';

if (!isset($_SESSION['admin_loggedin'])) {
    exit('<tr><td colspan="4" class="text-center text-danger">Access denied</td></tr>');
}

$username  = $_GET['log_username'] ?? '';
$date_from = $_GET['log_date_from'] ?? '';
$date_to   = $_GET['log_date_to'] ?? '';

$where = [];
$params = [];
$types = "";

if ($username !== "") {
    $where[] = "l.target_username LIKE ?";
    $params[] = "%$username%";
    $types .= "s";
}

if ($date_from !== "") {
    $where[] = "DATE(l.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to !== "") {
    $where[] = "DATE(l.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT l.*, r.name as target_real_name
        FROM user_logs l
        LEFT JOIN radcheck r ON l.target_username = r.username
        $whereSQL
        ORDER BY l.created_at DESC
        LIMIT 50";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        echo "<tr>";
        echo "<td>".date('d/m/Y H:i', strtotime($row['created_at']))."</td>";
        echo "<td>".htmlspecialchars($row['admin_name'])."</td>";
        echo "<td style='font-size:0.85rem;'>".htmlspecialchars($row['details'])."</td>";
        echo "<td class='text-danger'>".htmlspecialchars($row['target_username'])."</td>";
        echo "</tr>";
    }
} else {
    echo '<tr><td colspan="4" class="text-center text-muted">ไม่พบข้อมูล</td></tr>';
}