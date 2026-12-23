<?php
session_start();

if (!isset($_SESSION['admin_loggedin'])) {
    header("Location: login_form.php");
    exit;
}

require_once '../db/db_connect.php';
require_once '../controllers/DashboardController.php';
include __DIR__ . '/layout/layout_main.php';

$selected_year = isset($_GET['filter_year']) ? (int)$_GET['filter_year'] : (int)date('Y');
$employees_res = $conn->query("SELECT admin_name, user_name, role FROM admin ORDER BY admin_name ASC");
$admin_role = $_SESSION['admin_role'] ?? 'viewer';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ระบบบริหารจัดการเครือข่าย</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="wrapper">
    <div id="content">
        <div class="navbar-top d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold text-dark" id="main-title">ภาพรวมระบบ</h4>
            <div class="d-flex align-items-center">
                <div class="text-end me-3 d-none d-md-block">
                    <div class="fw-bold" style="font-size: 0.9rem;">ยินดีต้อนรับ, <?= htmlspecialchars($admin_role) ?></div>
                    <small class="text-muted"><?= date('d F Y') ?></small>
                </div>
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fas fa-user"></i>
                </div>
            </div>
        </div>

        <div id="dashboard-view" class="fade-in">
            <div class="row g-3 mb-4 text-center">
                <?php
                $cards = [
                    ['ทั้งหมด', number_format((int)($stats['total'] ?? 0)), 'dark', 'btnAll'],
                    ['ใช้งานปกติ', number_format((int)($stats['active'] ?? 0)), 'success', 'btnActive'],
                    ['ระงับสิทธิ์', number_format((int)($stats['suspended'] ?? 0)), 'danger', 'btnSuspended'],
                    ['เพิ่มวันนี้', '+' . number_format((int)($stats['today'] ?? 0)), 'primary', 'btnToday'],
                    ['เพิ่มเดือนนี้', number_format((int)($stats['month'] ?? 0)), 'warning', '']
                ];
                foreach ($cards as $c): ?>
                <div class="col-md" <?= !empty($c[3]) ? 'id="' . htmlspecialchars($c[3]) . '"' : '' ?> style="cursor:pointer;">
                    <div class="card stat-card p-3 border-start border-<?= $c[2] ?> border-5 h-100 shadow-sm">
                        <small class="text-muted d-block mb-1"><?= $c[0] ?></small>
                        <h3 class="fw-bold mb-0 text-<?= $c[2] ?>"><?= $c[1] ?></h3>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="card stat-card p-4 shadow-sm h-100">
                        <h5 class="fw-bold mb-4"><i class="fas fa-history me-2 text-warning"></i>ประวัติล่าสุด</h5>
                        <form method="GET" class="row g-2 mb-3">
                            <div class="col-md-4">
                                <input type="text" name="log_username" class="form-control form-control-sm"
                                    placeholder="ค้นหา username"
                                    value="<?= htmlspecialchars($_GET['log_username'] ?? '') ?>">
                            </div>

                            <div class="col-md-3">
                                <input type="date" name="log_date_from" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($_GET['log_date_from'] ?? '') ?>">
                            </div>

                            <div class="col-md-3">
                                <input type="date" name="log_date_to" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($_GET['log_date_to'] ?? '') ?>">
                            </div>

                            <div class="col-md-2 d-flex gap-1">
                                <button class="btn btn-warning btn-sm w-100" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>

                                <?php if (!empty($_GET['log_username']) || !empty($_GET['log_date_from']) || !empty($_GET['log_date_to'])): ?>
                                    <a href="<?= htmlspecialchars(strtok($_SERVER["REQUEST_URI"], '?')) ?>" class="btn btn-light btn-sm w-100">
                                        <i class="fas fa-sync-alt"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>

                        <div style="max-height: 350px; overflow-y: auto;">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>วัน/เวลา</th>
                                            <th>เจ้าหน้าที่</th>
                                            <th>รายละเอียด</th>
                                            <th class="text-danger">username</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (isset($logs_res) && $logs_res instanceof mysqli_result && $logs_res->num_rows > 0): ?>
                                        <?php while ($row = $logs_res->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                                <td><?= htmlspecialchars($row['admin_name']) ?></td>
                                                <td style="font-size:0.85rem;"><?= htmlspecialchars($row['details']) ?></td>
                                                <td class="text-danger"><?= htmlspecialchars($row['target_username']) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center text-muted">ไม่พบประวัติ</td></tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card stat-card p-4 shadow-sm h-100">
                        <h5 class="fw-bold mb-3"><i class="fas fa-user-tie me-2 text-primary"></i>เจ้าหน้าที่</h5>
                        <div style="max-height: 350px; overflow-y: auto;">
                            <ul class="list-group list-group-flush">
                                <?php if ($employees_res instanceof mysqli_result && $employees_res->num_rows > 0): ?>
                                    <?php while ($emp = $employees_res->fetch_assoc()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span><?= htmlspecialchars($emp['admin_name']) ?></span>
                                            <span><?= htmlspecialchars($emp['user_name']) ?></span>
                                        </li>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <li class="list-group-item px-0 text-center text-muted">ไม่พบข้อมูลเจ้าหน้าที่</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <div class="card stat-card p-4 border-0 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0"><i class="fas fa-chart-bar me-2 text-primary"></i>สถิติรายเดือน</h5>
                            <select class="form-select form-select-sm" id="filterYear" style="width: 130px;">
                                <?php
                                $curr = (int)date('Y');
                                for ($y = $curr; $y >= $curr - 3; $y--): ?>
                                    <option value="<?= $y ?>" <?= ($y === $selected_year) ? 'selected' : '' ?>>ปี พ.ศ. <?= $y + 543 ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div style="height: 300px;"><canvas id="monthlyComparisonChart"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card stat-card p-4 border-0 shadow-sm">
                        <h5 class="fw-bold mb-4"><i class="fas fa-calendar-day me-2 text-success"></i>7 วันล่าสุด</h5>
                        <div style="height: 300px;"><canvas id="sevenDaysChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="suspendedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px;">
            <div class="modal-header border-0 p-4">
                <h5 class="modal-title fw-bold">ข้อมูลพนักงาน/ผู้ใช้</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 pt-0">
                <div id="suspendedDataContainer"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const dashboardChartData = {
        yearlyLabels: <?= json_encode($yearly_labels ?? [], JSON_UNESCAPED_UNICODE) ?>,
        yearlyInternet: <?= json_encode($yearly_internet ?? []) ?>,
        yearlyStaff: <?= json_encode($yearly_staff ?? []) ?>,
        sevenDaysLabels: <?= json_encode($chart_data['labels'] ?? [], JSON_UNESCAPED_UNICODE) ?>,
        sevenDaysValues: <?= json_encode($chart_data['values'] ?? []) ?>
    };
</script>

<script src="../assets/js/dashboard.js"></script>
</body>
</html>

<?php

// session_start();
require_once '../db/db_connect.php';

if (!isset($_SESSION['admin_loggedin'])) {
    http_response_code(403);
    exit("<div class='alert alert-danger'>Access Denied</div>");
}

$statusReq = isset($_GET['status']) ? (int)$_GET['status'] : 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$limit = 10;
$offset = ($page - 1) * $limit;

$whereClause = "";
$params = [];
$types = "";

if ($statusReq === 3) {
    $whereClause = "";
} elseif ($statusReq === 2) {
    $whereClause = "WHERE DATE(created_at) = CURDATE()";
} elseif ($statusReq === 0 || $statusReq === 1) {
    $whereClause = "WHERE statusId = ?";
    $params[] = $statusReq;
    $types .= "i";
} else {
    exit("<div class='text-center py-4 text-muted'>ไม่พบข้อมูลในหมวดนี้</div>");
}

// --- นับจำนวนแถวทั้งหมดเพื่อทำ Pagination ---
$countSql = "SELECT COUNT(*) AS total FROM radcheck $whereClause";
$stmtCount = $conn->prepare($countSql);
if (!$stmtCount) {
    http_response_code(500);
    exit("<div class='alert alert-danger'>เกิดข้อผิดพลาดในการเตรียมคำสั่งฐานข้อมูล</div>");
}
if (!empty($params)) {
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$total_rows = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
$stmtCount->close();

$total_pages = ($total_rows > 0) ? (int)ceil($total_rows / $limit) : 0;
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

// --- ดึงข้อมูลจริง ---
$sql = "SELECT username, name, department, expiry_date, statusId
        FROM radcheck
        $whereClause
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    exit("<div class='alert alert-danger'>เกิดข้อผิดพลาดในการเตรียมคำสั่งฐานข้อมูล</div>");
}

if (!empty($params)) {
    $finalTypes = $types . "ii";
    $finalParams = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($finalTypes, ...$finalParams);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();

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

    while ($row = $result->fetch_assoc()) {
        $expiry = !empty($row['expiry_date']) ? date('d/m/Y', strtotime($row['expiry_date'])) : '-';
        $statusBadge = ((int)$row['statusId'] === 0)
            ? '<span class="badge bg-danger">ระงับ</span>'
            : '<span class="badge bg-success">ปกติ</span>';

        echo '<tr>';
        echo '<td class="fw-bold text-dark">' . htmlspecialchars($row['username']) . '</td>';
        echo '<td>' . htmlspecialchars($row['name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['department'] ?: '-') . '</td>';
        echo '<td class="text-center">' . $statusBadge . '</td>';
        echo '<td class="text-center">' . $expiry . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';

    if ($total_pages > 1) {
        $window = 2;
        $start = max(1, $page - $window);
        $end = min($total_pages, $page + $window);

        echo '<nav class="mt-3">';
        echo '<ul class="pagination pagination-sm justify-content-center">';

        $prevDisabled = ($page <= 1) ? 'disabled' : '';
        echo "<li class='page-item $prevDisabled'><button type='button' class='page-link' onclick='loadUserData($statusReq, " . ($page - 1) . ")'>&laquo;</button></li>";

        if ($start > 1) {
            echo "<li class='page-item'><button type='button' class='page-link' onclick='loadUserData($statusReq, 1)'>1</button></li>";
            if ($start > 2) {
                echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
            }
        }

        for ($p = $start; $p <= $end; $p++) {
            $active = ($page === $p) ? 'active' : '';
            echo "<li class='page-item $active'>
                    <button type='button' class='page-link' onclick='loadUserData($statusReq, $p)'>$p</button>
                  </li>";
        }

        if ($end < $total_pages) {
            if ($end < $total_pages - 1) {
                echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
            }
            echo "<li class='page-item'><button type='button' class='page-link' onclick='loadUserData($statusReq, $total_pages)'>$total_pages</button></li>";
        }

        $nextDisabled = ($page >= $total_pages) ? 'disabled' : '';
        echo "<li class='page-item $nextDisabled'><button type='button' class='page-link' onclick='loadUserData($statusReq, " . ($page + 1) . ")'>&raquo;</button></li>";

        echo '</ul>';
        echo '</nav>';
    }
} else {
    echo '<div class="text-center py-4 text-muted">ไม่พบข้อมูลในหมวดนี้</div>';
}

$stmt->close();
$conn->close();
?>


