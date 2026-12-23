<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// หน้านี้มีข้อมูลบัญชีผู้ใช้ ห้ามให้เบราว์เซอร์ cache
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

if (!isset($_SESSION['admin_loggedin'])) {
    header('Location: /interner_V2/view/admin/login_form.php');
    exit;
}

require_once __DIR__ . '/../db/db_connect.php';
require_once __DIR__ . '/../controllers/UserController.php';
include __DIR__ . '/layout/layout_main.php';

// helper สำหรับ escape ค่าก่อนแสดงผลใน HTML (รองรับ null)
if (!function_exists('um_h')) {
    function um_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// ---------- สิทธิ์ ----------
// เก็บ $current_role เดิมไว้ เผื่อ layout ใช้งาน แต่เทียบสิทธิ์ด้วยค่า lowercase
$current_role = $_SESSION['admin_role'] ?? 'viewer';
$role_key     = strtolower(trim((string)$current_role));

$can_manage        = in_array($role_key, ['employee', 'admin', 'superadmin'], true);
$can_suspend       = in_array($role_key, ['admin', 'superadmin'], true);
$can_view_password = $can_manage; // ถ้าต้องการจำกัดเฉพาะแอดมิน ให้เปลี่ยนเป็น $can_suspend
// หมายเหตุ: ตัวแปรเหล่านี้ซ่อนแค่ UI ฝั่ง server (controller) ต้องตรวจสิทธิ์ซ้ำทุก action

// ---------- CSRF token ----------
if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'] ?? '';

// ---------- ค่า default ของตัวแปรจาก controller ----------
$users       = is_array($users ?? null) ? $users : [];
$departments = is_array($departments ?? null) ? $departments : [];
$page        = max(1, (int)($page ?? 1));
$offset      = (int)($offset ?? 0);
$total_pages = max(1, (int)($total_pages ?? 1));
$search_name = (string)($search_name ?? '');
$search_dept = (string)($search_dept ?? '');

// ---------- ตัวเลขสรุป ----------
$counts_from_controller = isset($total_active, $total_suspended);
$total_records = isset($total_records) ? (int)$total_records : count($users);

if (!$counts_from_controller) {
    $total_active    = 0;
    $total_suspended = 0;
    foreach ($users as $u) {
        $s = (int)($u['statusId'] ?? 1);
        if ($s === 1) $total_active++;
        elseif ($s === 0) $total_suspended++;
    }
}
$counts_page_only = !$counts_from_controller && $total_pages > 1;

// ---------- สร้าง URL ของ pagination ----------
$page_url = function (int $p) use ($search_name, $search_dept): string {
    $params = ['page' => $p];
    if ($search_name !== '') $params['q'] = $search_name;
    if ($search_dept !== '') $params['dept'] = $search_dept;
    return '?' . http_build_query($params);
};
?>

<meta name="csrf-token" content="<?php echo um_h($csrf_token); ?>">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="/interner_V2/assets/css/user_style.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">

<div class="main-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-secondary fw-bold"><i class="fas fa-users-cog me-2"></i>จัดการผู้ใช้งาน</h3>

        <?php if ($can_manage): ?>
            <button type="button" class="btn text-white rounded-pill px-4 shadow-sm js-add-user" style="background-color: #21b51aff; border: none;" onclick="openAddModal()">
                <i class="fas fa-user-plus me-2"></i> เพิ่มผู้ใช้งาน
            </button>
        <?php endif; ?>
    </div>

    <div class="card border-0 mb-4" style="border-radius: 12px; background-color: #e0e6e9;">
        <div class="card-body p-4">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label fw-bold text-muted small">ค้นหา</label>
                        <input
                            type="text"
                            name="q"
                            class="form-control border-0 shadow-none"
                            placeholder="พิมพ์ชื่อ หรือ Username..."
                            value="<?php echo um_h($search_name); ?>">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                            <i class="fas fa-search me-2"></i>
                        </button>

                        <?php if (!empty($_GET['q'])): ?>
                            <button
                                type="button"
                                class="btn btn-light w-100 fw-bold shadow-sm ms-2"
                                onclick="window.location.href='/interner_V2/view/user_management.php'">
                                <i class="fas fa-sync-alt me-2"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h6 class="mb-1 text-muted">รายชื่อผู้ใช้งานทั้งหมด
                    <span class="badge bg-secondary ms-1"><?php echo number_format($total_records ?? 0); ?> คน</span>
                </h6>
                <div class="d-inline-block small">
                    <span class="badge bg-success bg-opacity-75 text-white" title="สถานะปกติ">
                        <i class="fas fa-check-circle me-1"></i>ปกติ <?php echo number_format($total_active ?? 0); ?>
                    </span>
                    <span class="badge bg-danger bg-opacity-75 text-white ms-1" title="ถูกระงับการใช้งาน">
                        <i class="fas fa-ban me-1"></i>ระงับ <?php echo number_format($total_suspended ?? 0); ?>
                    </span>
                    <?php if ($counts_page_only): ?>
                        <span class="text-muted ms-1" style="font-size: 0.75rem;">(นับเฉพาะหน้านี้)</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="text-muted small text-end">
                แสดงผลหน้า <?php echo $page; ?> จากทั้งหมด <?php echo $total_pages; ?> หน้า
            </div>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo um_h($error_message); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>Username</th>
                        <th>หน่วยงาน</th>
                        <th>สถานะ</th>
                        <th width="20%" class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users) && count($users) > 0): ?>
                        <?php $i = $offset + 1;
                        foreach ($users as $user):
                            $status = (int)($user['statusId'] ?? 1);
                            $uid    = (int)($user['id'] ?? 0);
                            $pw_now = $can_view_password ? um_h($user['value'] ?? '') : '';
                            $pw_old = $can_view_password ? um_h($user['old_value'] ?? '') : '';
                        ?>
                            <tr class="<?php echo ($status === 0) ? 'suspended-row' : ''; ?>">
                                <td class="text-muted small"><?php echo $i++; ?></td>
                                <td class="fw-bold text-dark"><?php echo um_h($user['name'] ?? ''); ?></td>
                                <td><?php echo um_h($user['username'] ?? ''); ?></td>
                                <td class="text-secondary small"><?php echo um_h($user['dep_code_name'] ?? '-'); ?></td>
                                <td>
                                    <?php
                                    if ($status === 1) echo '<span class="badge bg-success bg-opacity-75"><i class="fas fa-check-circle me-1"></i>ปกติ</span>';
                                    elseif ($status === 0) echo '<span class="badge bg-secondary"><i class="fas fa-ban me-1"></i>ระงับ</span>';
                                    else echo '<span class="badge bg-light text-dark border">อื่นๆ</span>';
                                    ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-info text-white shadow-sm" title="ดูข้อมูล" aria-label="ดูข้อมูล"
                                            data-name="<?php echo um_h($user['name'] ?? ''); ?>"
                                            data-username="<?php echo um_h($user['username'] ?? ''); ?>"
                                            data-deptid="<?php echo um_h($user['dep_code_id'] ?? ''); ?>"
                                            data-dept="<?php echo um_h($user['dep_code_name'] ?? ''); ?>"
                                            data-department="<?php echo um_h($user['department'] ?? ''); ?>"
                                            data-expiry="<?php echo um_h($user['expiry_date'] ?? ''); ?>"
                                            data-password="<?php echo $pw_now; ?>"
                                            data-oldpass="<?php echo $pw_old; ?>"
                                            data-status="<?php echo $status; ?>"
                                            data-usertype="<?php echo $status; ?>"
                                            onclick="openViewModal(this)">
                                            <i class="fas fa-eye"></i>
                                        </button>

                                        <?php if ($can_manage): ?>
                                            <button type="button" class="btn btn-sm btn-warning text-white shadow-sm js-edit-user" title="แก้ไข" aria-label="แก้ไข"
                                                data-id="<?php echo $uid; ?>"
                                                data-name="<?php echo um_h($user['name'] ?? ''); ?>"
                                                data-username="<?php echo um_h($user['username'] ?? ''); ?>"
                                                data-deptid="<?php echo um_h($user['dep_code_id'] ?? ''); ?>"
                                                data-dept="<?php echo um_h($user['dep_code_name'] ?? ''); ?>"
                                                data-department="<?php echo um_h($user['department'] ?? ''); ?>"
                                                data-expiry="<?php echo um_h($user['expiry_date'] ?? ''); ?>"
                                                data-password="<?php echo $pw_now; ?>"
                                                data-status="<?php echo $status; ?>"
                                                onclick="openEditModal(this)">
                                                <i class="fas fa-edit"></i>
                                            </button>

                                            <?php if ($can_suspend): ?>
                                                <?php if ($status !== 0): ?>
                                                    <button type="button" class="btn btn-sm btn-danger text-white shadow-sm js-confirm" title="ระงับ" aria-label="ระงับ"
                                                        data-action="suspend"
                                                        data-id="<?php echo $uid; ?>"
                                                        data-username="<?php echo um_h($user['username'] ?? ''); ?>"><i class="fas fa-user-slash"></i></button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-success text-white shadow-sm js-confirm" title="คืนค่า" aria-label="คืนค่า"
                                                        data-action="restore"
                                                        data-id="<?php echo $uid; ?>"
                                                        data-username="<?php echo um_h($user['username'] ?? ''); ?>"><i class="fas fa-user-check"></i></button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลผู้ใช้งาน</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" aria-label="หน้าก่อนหน้า"
                            href="<?php echo ($page > 1) ? um_h($page_url($page - 1)) : '#'; ?>"><i class="fas fa-chevron-left"></i></a>
                    </li>
                    <?php
                    $start = max(1, $page - 2);
                    $end   = min($total_pages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                        <li class="page-item <?php echo ($page === $p) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo um_h($page_url($p)); ?>"><?php echo $p; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" aria-label="หน้าถัดไป"
                            href="<?php echo ($page < $total_pages) ? um_h($page_url($page + 1)) : '#'; ?>"><i class="fas fa-chevron-right"></i></a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div id="defaultModalHeader" class="modal-header text-white" style="background: #37474f;">
                <h5 class="modal-title fw-bold" id="modalTitle"><i class="fas fa-user-plus me-2"></i>จัดการข้อมูล</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div id="formSection">
                <form id="userForm" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="id" id="user_id">
                        <input type="hidden" name="csrf_token" value="<?php echo um_h($csrf_token); ?>">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-muted small">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                                <input type="text" class="form-control rounded-3" name="name" id="user_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control rounded-3" name="username" id="user_username" autocomplete="off" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Password <span class="text-danger">*</span></label>
                                <input type="text"
                                    class="form-control rounded-3"
                                    name="value"
                                    id="user_password"
                                    autocomplete="new-password"
                                    placeholder="กำหนดรหัสผ่าน (ขั้นต่ำ 8 ตัวอักษร)"
                                    required
                                    minlength="8"
                                    oninput="validatePasswordPolicy(this)">
                                <div class="mt-1">
                                    <button type="button" class="btn btn-warning btn-sm rounded-pill px-4" id="genPassword">
                                        Gen Password
                                    </button>
                                </div>
                                <div id="passwordPolicyError" class="text-danger small mt-1" style="display: none;">
                                    <i class="fas fa-exclamation-circle me-1"></i> <span></span>
                                </div>
                                <small class="text-muted d-none" id="passwordHint">* เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">หน่วยงาน <span class="text-danger">*</span></label>
                                <select class="form-select rounded-3" name="department" id="user_department" required>
                                    <option value="" disabled selected>-- เลือกหน่วยงาน --</option>
                                    <?php foreach ($departments as $dept_name): ?>
                                        <option value="<?php echo um_h(($dept_name['dep_code_id'] ?? '') . "|" . ($dept_name['dep_code_name'] ?? '')); ?>">
                                            <?php echo um_h($dept_name['dep_code_name'] ?? ''); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted" id="user_department_old"></small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold d-block mb-2 required">สถานะการใช้งาน</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user-shield"></i></span>
                                    <select class="form-select" name="statusId" id="user_status" required>
                                        <option value="1" selected>เปิดใช้งาน</option>
                                        <option value="0">ระงับ</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">วันหมดอายุ</label>
                                <input type="date" class="form-control rounded-3" name="expiry_date" id="user_expiry_date">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 pe-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" id="submitBtn" class="btn btn-primary rounded-pill px-4" style="border: none;">บันทึกข้อมูล</button>
                    </div>
                </form>
            </div>

            <div id="viewSection" class="d-none">
                <div class="modal-profile-cover"></div>
                <div class="modal-avatar-container">
                    <div class="modal-avatar-circle">
                        <i class="fas fa-user text-secondary" style="font-size: 4rem;"></i>
                    </div>
                    <div class="mt-3 text-center px-4">
                        <h4 id="view_name" class="fw-bold mb-1 text-dark"></h4>
                        <div id="view_status_badge" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-body p-5 pt-4">
                    <div class="border-bottom pb-2 mb-4">
                        <h6 class="text-uppercase text-muted fw-bold small m-0"><i class="fas fa-info-circle me-2"></i>รายละเอียดบัญชี</h6>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 rounded-3 bg-light bg-opacity-50">
                                <div class="view-icon-box bg-white text-info shadow-sm"><i class="fas fa-user"></i></div>
                                <div>
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Username</small>
                                    <span id="view_username" class="fw-bold text-dark font-monospace fs-5"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 rounded-3 bg-light bg-opacity-50">
                                <div class="view-icon-box bg-white text-primary shadow-sm"><i class="fas fa-building"></i></div>
                                <div>
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">หน่วยงาน</small>
                                    <span id="view_dept" class="fw-bold text-dark fs-6"></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 rounded-3 bg-light bg-opacity-50">
                                <div class="view-icon-box bg-white text-danger shadow-sm"><i class="fas fa-user-tag"></i></div>
                                <div>
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">สถานะการใช้งาน</small>
                                    <span id="view_account_status" class="fw-bold text-dark fs-6"></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 rounded-3 bg-light bg-opacity-50">
                                <div class="view-icon-box bg-white text-warning shadow-sm"><i class="fas fa-calendar-alt"></i></div>
                                <div>
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">วันหมดอายุการใช้งาน</small>
                                    <span id="view_expiry" class="fw-bold text-dark fs-6"></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            <div class="d-flex align-items-center p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25 mb-2 <?php echo $can_view_password ? '' : 'd-none'; ?>">
                                <div class="view-icon-box bg-white text-success shadow-sm"><i class="fas fa-key"></i></div>
                                <div>
                                    <small class="text-success d-block text-uppercase fw-bold" style="font-size: 0.7rem;">รหัสผ่านปัจจุบัน</small>
                                    <span id="view_password" class="fw-bold text-dark font-monospace fs-5"></span>
                                </div>
                            </div>

                            <div id="view_old_pass_container" class="d-none">
                                <div class="d-flex align-items-center p-3 rounded-3 bg-secondary bg-opacity-10 border border-secondary border-opacity-25">
                                    <div class="view-icon-box bg-white text-secondary shadow-sm"><i class="fas fa-history"></i></div>
                                    <div>
                                        <small class="text-secondary d-block text-uppercase fw-bold" style="font-size: 0.7rem;">รหัสผ่านก่อนหน้า</small>
                                        <span id="view_old_password" class="fw-bold text-secondary font-monospace fs-5 text-decoration-line-through"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 pe-4 justify-content-center">
                    <button type="button" class="btn btn-light rounded-pill px-5 shadow-sm border" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<?php
$js_file = __DIR__ . '/../assets/js/user_script.js';
$js_ver  = is_file($js_file) ? filemtime($js_file) : 1;
?>
<script src="/interner_V2/assets/js/user_script.js?v=<?php echo (int)$js_ver; ?>"></script>

<script>
    window.CSRF_TOKEN = <?php echo json_encode($csrf_token, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    if (window.jQuery) {
        jQuery.ajaxSetup({
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            }
        });
    }

    document.addEventListener('click', function(e) {
        var confirmBtn = e.target.closest('.js-confirm');
        if (confirmBtn) {
            confirmAction(confirmBtn.dataset.action, parseInt(confirmBtn.dataset.id, 10), confirmBtn.dataset.username);
            return;
        }

        var statusSel = document.getElementById('user_status');
        if (!statusSel) return;
        var editBtn = e.target.closest('.js-edit-user');
        if (editBtn) {
            statusSel.value = editBtn.dataset.status;
        } else if (e.target.closest('.js-add-user')) {
            statusSel.value = '1';
        }
    });
</script>

<?php if (isset($_SESSION['alert'])):
    $alert = $_SESSION['alert'];
    unset($_SESSION['alert']);
    $json_flags  = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
    $alert_type  = in_array($alert['type'] ?? '', ['success', 'error', 'warning', 'info', 'question'], true) ? $alert['type'] : 'info';
?>
    <script>
        Swal.fire({
            icon: <?php echo json_encode($alert_type, $json_flags); ?>,
            title: <?php echo json_encode((string)($alert['title'] ?? ''), $json_flags); ?>,
            text: <?php echo json_encode((string)($alert['text'] ?? ''), $json_flags); ?>,
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'ตกลง'
        });
    </script>
<?php endif; ?>

</div> <!-- ปิด .admin-content จาก layout_main.php -->
</div> <!-- ปิด .admin-main จาก layout_main.php -->
</div> <!-- ปิด .admin-layout จาก layout_main.php -->
</body>
</html>
