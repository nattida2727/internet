<?php
session_start();
require_once '../db/db_connect.php';
if (!isset($_SESSION['admin_loggedin'])) { 
    exit("<div class='alert alert-danger'>Access Denied</div>"); 
}

$statusReq = isset($_GET['status']) ? intval($_GET['status']) : 0;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;

$limit = 10; 
$offset = ($page - 1) * $limit;

$whereClause = "";
$params = [];
$types = "";

if ($statusReq === 3) {
    $whereClause = "";
} else if ($statusReq === 2) {
    // เพิ่มวันนี้
    $whereClause = "WHERE DATE(created_at) = CURDATE()";
} else {
    
    $whereClause = "WHERE statusId = ?";
    $params[] = $statusReq;
    $types .= "i";
}

// --- นับจำนวนแถวทั้งหมดเพื่อทำ Pagination ---
$countSql = "SELECT COUNT(*) as total FROM radcheck $whereClause";
$stmtCount = $conn->prepare($countSql);
if (!empty($params)) {
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$total_rows = $stmtCount->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);


$sql = "SELECT username, name, department, expiry_date, statusId 
        FROM radcheck 
        $whereClause 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $finalTypes = $types . "ii";
    $finalParams = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($finalTypes, ...$finalParams);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();

// --- แสดงผลตาราง ---
if ($result && $result->num_rows > 0) {
    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle" style="font-size: 0.85rem;">';
    echo '<thead class="table-light">
            <tr>
                <th>Username</th>
                <th>ชื่อ-นามสกุล</th>
                <th>หน่วยงาน</th>
                <th class="text-center">สถานะ</th>
                <th class="text-center">วันหมดอายุ</th>
            </tr>
          </thead><tbody>';
    
    while($row = $result->fetch_assoc()) {
        $expiry = ($row['expiry_date']) ? date('d/m/Y', strtotime($row['expiry_date'])) : '-';
        $statusBadge = ($row['statusId'] == 0) 
            ? '<span class="badge bg-danger">ระงับ</span>' 
            : '<span class="badge bg-success">ปกติ</span>';

        echo '<tr>';
        echo '<td class="fw-bold text-dark">'.htmlspecialchars($row['username']).'</td>';
        echo '<td>'.htmlspecialchars($row['name']).'</td>';
        echo '<td>'.htmlspecialchars($row['department'] ?: '-').'</td>';
        echo '<td class="text-center">'.$statusBadge.'</td>';
        echo '<td class="text-center">'.$expiry.'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';

    if ($total_pages > 1) {
        echo '<nav class="mt-3">';
        echo '<ul class="pagination pagination-sm justify-content-center">';

   
        $prevDisabled = ($page <= 1) ? 'disabled' : '';
        echo "<li class='page-item $prevDisabled'>
                <button class='page-link' onclick='loadUserData($statusReq, ".($page-1).")'>&laquo;</button>
              </li>";

        
        $adjacents = 2;
        $start_page = max(1, $page - $adjacents);
        $end_page = min($total_pages, $page + $adjacents);

        if ($start_page > 1) {
            echo "<li class='page-item'><button class='page-link' onclick='loadUserData($statusReq, 1)'>1</button></li>";
            if ($start_page > 2) {
                echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
            }
        }

        // ลูปแสดงหมายเลขหน้า
        for ($p = $start_page; $p <= $end_page; $p++) {
            $active = ($page == $p) ? 'active' : '';
            echo "<li class='page-item $active'>
                    <button class='page-link' onclick='loadUserData($statusReq, $p)'>$p</button>
                  </li>";
        }

        // แสดงหน้าสุดท้าย และ ... ถ้าห่างเกินไป
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
            }
            echo "<li class='page-item'><button class='page-link' onclick='loadUserData($statusReq, $total_pages)'>$total_pages</button></li>";
        }

        $nextDisabled = ($page >= $total_pages) ? 'disabled' : '';
        echo "<li class='page-item $nextDisabled'>
                <button class='page-link' onclick='loadUserData($statusReq, ".($page+1).")'>&raquo;</button>
              </li>";

        echo '</ul>';
        echo '</nav>';
    }
} else {
    echo '<div class="text-center py-4 text-muted">ไม่พบข้อมูลในหมวดนี้</div>';
}

$stmt->close();
if (isset($stmtCount)) $stmtCount->close(); // ปิด statement count ด้วย
$conn->close();
?>