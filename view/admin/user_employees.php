<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = '/interner_V2';

if (!isset($_SESSION['admin_loggedin'])) {
    header("Location: {$baseUrl}/view/admin/login_form.php");
    exit;
}

require_once __DIR__ . '/../../db/db_connect.php';
include __DIR__ . '/../layout/layout_main.php';

function ue_h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$current_role = $_SESSION['admin_role'] ?? 'viewer';
$role_key     = strtolower(trim((string)$current_role));
$current_id   = $_SESSION['admin_id'] ?? null;

// ดึงข้อมูลพนักงานทั้งหมด
$admins = [];
$sql = "SELECT * FROM admin ORDER BY created_at DESC";
$result = $conn->query($sql);
if ($result) {
    $admins = $result->fetch_all(MYSQLI_ASSOC);
}

$can_edit   = ($role_key !== 'viewer');
$can_delete = in_array($role_key, ['admin', 'superadmin'], true);
$json_flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;
?>

<link rel="stylesheet" href="<?= ue_h($baseUrl) ?>/assets/css/user_employees.css">
<link rel="stylesheet" href="<?= ue_h($baseUrl) ?>/assets/css/dashboard.css">

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="text-primary fw-bold mb-0">
                <i class="fas fa-users-cog me-2"></i>รายชื่อพนักงานในระบบ
            </h3>
            <p class="text-muted small mb-0 mt-1">จัดการข้อมูลและสิทธิ์การใช้งานของผู้ดูแลระบบ</p>
        </div>

        <?php if ($can_edit): ?>
            <button type="button" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus me-2"></i>เพิ่มพนักงาน
            </button>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-3 fw-semibold border-0" style="font-size: 0.82rem; letter-spacing: 0.025em;">ชื่อ-นามสกุล</th>
                            <th class="py-3 fw-semibold border-0" style="font-size: 0.82rem; letter-spacing: 0.025em;">ตำแหน่ง</th>
                            <th class="py-3 fw-semibold border-0" style="font-size: 0.82rem; letter-spacing: 0.025em;">USERNAME</th>
                            <th class="py-3 fw-semibold border-0" style="font-size: 0.82rem; letter-spacing: 0.025em;">สิทธิ์การใช้งาน</th>
                            <th class="text-center py-3 fw-semibold border-0" width="160" style="font-size: 0.82rem; letter-spacing: 0.025em;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        <?php foreach ($admins as $admin):
                            $admin_role_key = strtolower(trim((string)($admin['role'] ?? 'viewer')));
                            $username_val   = $admin['User_name'] ?? $admin['user_name'] ?? '';
                            $status_val     = strtolower(trim((string)($admin['status'] ?? 'active')));
                            $emp_id         = (int)($admin['employee_id'] ?? $admin['id'] ?? 0);
                            $admin_json     = json_encode($admin, $json_flags);
                        ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <?php
                                        $avatarColor = 'primary';
                                        if ($admin_role_key === 'superadmin') $avatarColor = 'danger';
                                        elseif ($admin_role_key === 'employee') $avatarColor = 'success';
                                    ?>
                                    <div class="bg-<?= $avatarColor ?> bg-opacity-10 text-<?= $avatarColor ?> rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px;">
                                        <i class="fas fa-user-shield fs-6"></i>
                                    </div>
                                    <span class="fw-bold text-dark" style="font-size: 0.95rem;"><?= ue_h($admin['admin_name'] ?? '') ?></span>
                                </div>
                            </td>

                            <td class="py-3">
                                <span class="text-secondary opacity-75" style="font-size: 0.9rem;">
                                    <?= ue_h($admin['admin_position'] ?? '') ?>
                                </span>
                            </td>

                            <td class="py-3">
                                <span class="badge text-primary px-2 fw-normal" style="font-size: 0.85rem;">
                                    <?= ue_h($username_val) ?>
                                </span>
                            </td>

                            <td class="py-3">
                                <?php
                                    if ($admin_role_key === 'superadmin')
                                        echo '<span class="status-pill text-danger"><i class="fas fa-crown me-1 small"></i>Super Admin</span>';
                                    elseif ($admin_role_key === 'admin')
                                        echo '<span class="status-pill text-primary"><i class="fas fa-user-cog me-1 small"></i>Admin</span>';
                                    elseif ($admin_role_key === 'employee')
                                        echo '<span class="status-pill text-success"><i class="fas fa-user me-1 small"></i>Employee</span>';
                                    else
                                        echo '<span class="status-pill text-secondary">Viewer</span>';
                                ?>
                            </td>

                            <td class="text-center py-3 pe-3">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button" class="btn btn-icon-action text-info" onclick='viewUser(<?= $admin_json ?>)'>
                                        <i class="far fa-eye"></i>
                                    </button>

                                    <?php if ($can_edit): ?>
                                        <button type="button" class="btn btn-icon-action text-warning" onclick='editUser(<?= $admin_json ?>)'>
                                            <i class="far fa-edit"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($can_delete): ?>
                                        <?php if ($status_val === 'active'): ?>
                                            <button type="button" class="btn btn-icon-action text-danger" onclick="toggleStatus(<?= $emp_id ?>, 'active')">
                                                <i class="fas fa-user-slash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-icon-action text-success" onclick="toggleStatus(<?= $emp_id ?>, 'inactive')">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>เพิ่มพนักงานใหม่</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= ue_h($baseUrl) ?>/controllers/admin/save_admin.php" method="POST">
                <div class="modal-body p-4 bg-light">
                    <div class="card border-0 shadow-sm p-3 mb-3">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" class="form-control form-control-lg fs-6" placeholder="กรอกชื่อ-นามสกุล" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label text-muted fw-bold small">ตำแหน่ง</label>
                            <input type="text" name="position" class="form-control form-control-lg fs-6" placeholder="ระบุตำแหน่ง">
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-3">
                        <div class="mb-3">
                            <label class="form-label text-primary fw-bold small"><i class="fas fa-user-circle me-1"></i> Username</label>
                            <input type="text" name="username" class="form-control form-control-lg fs-6" placeholder="กำหนดชื่อผู้ใช้งาน" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label text-muted fw-bold small">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="รหัสผ่าน" required minlength="4">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label text-muted fw-bold small">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="ยืนยันรหัส" required minlength="4">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label text-muted fw-bold small">ระดับสิทธิ์การใช้งาน</label>
                            <select name="role" class="form-select">
                                <option value="viewer">Viewer (ผู้เข้าชมระบบ)</option>
                                <option value="Employee">Employee (เจ้าหน้าที่ปฏิบัติงาน)</option>
                                <option value="admin" selected>Admin (ผู้ดูแลระบบ)</option>
                                <?php if ($role_key === 'superadmin'): ?>
                                <option value="superadmin">Super Admin (ผู้ดูแลระบบสูงสุด)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light pt-0">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4 rounded-pill shadow-sm">บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center">
            <div class="modal-header border-0 pb-0 justify-content-end">
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 pb-4 pt-0">
                <div class="mb-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-user-tie fa-3x"></i>
                    </div>
                    <h5 id="view_name" class="fw-bold text-dark mb-1"></h5>
                    <span id="view_role" class="badge bg-secondary rounded-pill px-3 py-2 mt-2"></span>
                </div>

                <div class="card border-0 bg-light text-start p-3 mt-4">
                    <div class="mb-2">
                        <small class="text-muted d-block">ตำแหน่ง</small>
                        <span id="view_position" class="fw-medium text-dark"></span>
                    </div>
                    <hr class="my-2 text-muted">
                    <div class="mb-2">
                        <small class="text-muted d-block">Username</small>
                        <span id="view_username" class="fw-bold text-primary"></span>
                    </div>
                    <hr class="my-2 text-muted">
                    <div class="mb-0">
                        <small class="text-muted d-block">วันที่เพิ่มเข้าระบบ</small>
                        <span id="view_date" class="fw-medium text-dark"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>แก้ไขข้อมูลพนักงาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= ue_h($baseUrl) ?>/controllers/admin/update_admin.php" method="POST">
                <input type="hidden" name="id" id="edit_id">

                <div class="modal-body p-4 bg-light">
                    <div class="card border-0 shadow-sm p-3 mb-3">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label text-muted fw-bold small">ตำแหน่ง</label>
                            <input type="text" name="position" id="edit_position" class="form-control">
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-3">
                        <div class="mb-3">
                            <label class="form-label text-primary fw-bold small">Username</label>
                            <input type="text" name="username" id="edit_username" class="form-control bg-light" readonly>
                            <small class="text-muted"><i class="fas fa-info-circle me-1"></i>ไม่สามารถแก้ไข Username ได้</small>
                        </div>

                        <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-opacity-25 mb-3">
                            <label class="form-label fw-bold text-dark small"><i class="fas fa-key me-1"></i> รีเซ็ตรหัสผ่านใหม่</label>
                            <div class="input-group mb-2">
                                <input type="password" name="password" id="edit_password" class="form-control" placeholder="ระบุรหัสผ่านใหม่ (ปล่อยว่างถ้าไม่เปลี่ยน)">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('edit_password', 'eyeIcon1')">
                                    <i class="fas fa-eye" id="eyeIcon1"></i>
                                </button>
                            </div>

                            <div class="input-group">
                                <input type="password" name="confirm_password" id="edit_confirm_password" class="form-control" placeholder="ยืนยันรหัสผ่านใหม่">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('edit_confirm_password', 'eyeIcon2')">
                                    <i class="fas fa-eye" id="eyeIcon2"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label text-muted fw-bold small">ระดับสิทธิ์การใช้งาน</label>
                            <select name="role" id="edit_role" class="form-select">
                                <option value="viewer">ผู้เข้าชมระบบ (Viewer)</option>
                                <option value="Employee">เจ้าหน้าที่ปฏิบัติงาน (Employee)</option>
                                <option value="admin">ผู้ดูแลระบบ (Admin)</option>
                                <?php if ($role_key === 'superadmin'): ?>
                                <option value="superadmin">ผู้ดูแลระบบสูงสุด (Super Admin)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light pt-0">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-warning px-4 rounded-pill shadow-sm fw-bold">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= ue_h($baseUrl) ?>/assets/js/user_employees.js"></script>

<?php if (isset($_SESSION['alert'])):
    $alert = $_SESSION['alert'];
    unset($_SESSION['alert']);
    $alert_type = in_array($alert['type'] ?? '', ['success', 'error', 'warning', 'info', 'question'], true) ? $alert['type'] : 'info';
?>
<script>
    Swal.fire({
        icon: <?= json_encode($alert_type, $json_flags) ?>,
        title: <?= json_encode((string)($alert['title'] ?? ''), $json_flags) ?>,
        text: <?= json_encode((string)($alert['text'] ?? ''), $json_flags) ?>,
        confirmButtonText: 'ตกลง'
    });
</script>
<?php endif; ?>

</div>
</div>
</div>
</body>
</html>
