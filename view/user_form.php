<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: ../auth/login_form.php");
    exit;
}

// 2. Database Connection
require_once __DIR__ . '/../db/db_connect.php'; 

// 3. Helper Function (สำหรับ Navbar)
if (!function_exists('current_admin_username')) {
    function current_admin_username() { 
        return isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin'; 
    }
}

// 4. Initialize Variables
$alert = null;
$mode = 'add'; 
$user_data = [
    'id' => '', 'username' => '', 'value' => '', 
    'name' => '', 'dep_code_id' => '', 
    'statusId' => 1, 'expiry_date' => ''
];

// ------------------------------------------------------------------
// PART 1: Controller Logic
// ------------------------------------------------------------------

// Switch to Edit Mode via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && !isset($_POST['save_form'])) {
    $_SESSION['current_edit_id'] = $_POST['id'];
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit;
}

// Switch to New Mode via GET
if (isset($_GET['action']) && $_GET['action'] == 'new') {
    unset($_SESSION['current_edit_id']);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Load Data for Edit
if (isset($_SESSION['current_edit_id'])) {
    $mode = 'edit';
    $id = $_SESSION['current_edit_id'];
    
    $stmt = $conn->prepare("SELECT * FROM radcheck WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    } else {
        unset($_SESSION['current_edit_id']);
        $mode = 'add'; 
    }
    $stmt->close();
}

// ------------------------------------------------------------------
// PART 2: Load Departments
// ------------------------------------------------------------------
$departments = [];
$sql_dept = "SELECT dep_code_id, dep_code_name FROM department WHERE is_active = 1 ORDER BY dep_code_name ASC";
$res_dept = $conn->query($sql_dept);
if ($res_dept) {
    while($row = $res_dept->fetch_assoc()) { 
        $departments[] = $row; 
    }
}

// ------------------------------------------------------------------
// PART 3: Save Logic
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_form'])) {
    
    $is_put_request = (isset($_POST['_method']) && $_POST['_method'] === 'PUT');

    $id          = $_POST['id'] ?? null;
    $username    = trim($_POST['username']);
    $password    = $_POST['value'];
    $name        = trim($_POST['name']);
    $dep_code_id = $_POST['department'];
    $statusId    = $_POST['statusId']; 
    $expiry      = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;

    try {
        if (strlen($username) < 4) throw new Exception("Username ต้องมี 4 ตัวอักษรขึ้นไป");
        if (empty($dep_code_id)) throw new Exception("กรุณาเลือกหน่วยงาน");

        $sql_main = "";
        $types = "";
        $params = [];
        $check_stmt = null;

        if (!$is_put_request) {
            // INSERT
            $check_stmt = $conn->prepare("SELECT id FROM radcheck WHERE username = ?");
            $check_stmt->bind_param("s", $username);
            
            $sql_main = "INSERT INTO radcheck (username, attribute, op, value, name, dep_code_id, statusId, expiry_date, created_at) VALUES (?, 'Cleartext-Password', ':=', ?, ?, ?, ?, ?, NOW())";
            $types = "sssiis";
            $params = [$username, $password, $name, $dep_code_id, $statusId, $expiry];
        } else {
            // UPDATE
            $check_stmt = $conn->prepare("SELECT id FROM radcheck WHERE username = ? AND id != ?");
            $check_stmt->bind_param("si", $username, $id);

            // ถ้ามีรหัสผ่านส่งมา (หรือในหน้า Edit มันมีค่าเดิมอยู่แล้ว) ก็ให้อัปเดต
            if (!empty($password)) {
                $sql_main = "UPDATE radcheck SET username=?, value=?, name=?, dep_code_id=?, statusId=?, expiry_date=? WHERE id=?";
                $types = "sssiisi";
                $params = [$username, $password, $name, $dep_code_id, $statusId, $expiry, $id];
            } else {
                $sql_main = "UPDATE radcheck SET username=?, name=?, dep_code_id=?, statusId=?, expiry_date=? WHERE id=?";
                $types = "ssiisi";
                $params = [$username, $name, $dep_code_id, $statusId, $expiry, $id];
            }
        }

        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) throw new Exception("DUPLICATE_USER");
        $check_stmt->close();

        $stmt1 = $conn->prepare($sql_main);
        $stmt1->bind_param($types, ...$params);
        $res1 = $stmt1->execute();
        $stmt1->close();
        
        $res2 = true;
        if (isset($conn2) && $conn2) {
            $stmt2 = $conn2->prepare($sql_main);
            $stmt2->bind_param($types, ...$params);
            $res2 = $stmt2->execute();
            $stmt2->close();
        }

        if ($res1 && $res2) {
            $alert = ['type' => 'success', 'title' => 'บันทึกสำเร็จ', 'text' => 'ดำเนินการเรียบร้อยแล้ว'];
            if ($is_put_request) { unset($_SESSION['current_edit_id']); }
        } else {
            throw new Exception("บันทึกไม่สำเร็จ");
        }

    } catch (Exception $e) {
        if ($e->getMessage() == "DUPLICATE_USER") {
            $alert = ['type' => 'warning', 'title' => 'ข้อมูลซ้ำ', 'text' => 'Username นี้มีผู้อื่นใช้งานแล้ว'];
        } else {
            $alert = ['type' => 'error', 'title' => 'เกิดข้อผิดพลาด', 'text' => $e->getMessage()];
        }
        
        // Restore values on error
        $user_data['username'] = $username;
        $user_data['name'] = $name;
        $user_data['dep_code_id'] = $dep_code_id;
        $user_data['statusId'] = $statusId;
        $user_data['expiry_date'] = $expiry;
        $user_data['value'] = $password; // คืนค่ารหัสผ่านด้วย
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($mode == 'edit') ? 'แก้ไข' : 'เพิ่ม'; ?>ผู้ใช้งาน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="../assets/css/user_form.css">
    <link rel="stylesheet" href="../assets/css/user_style.css">
    
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold" style="color: #eceff1;">
            <i class="fas fa-network-wired me-2"></i>Internet
        </span>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-medium text-white-50 d-none d-md-block">
                <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars(current_admin_username()); ?>
            </span>
            <a href="../../admin/logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3" onclick="return confirm('ยืนยันออกจากระบบ?');">
                <i class="fas fa-sign-out-alt me-1"></i> ออกจากระบบ
            </a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="form-container">
        
        <div class="text-center mb-5">
            <h2 class="page-title fw-bold text-secondary">
                <?php if ($mode == 'edit'): ?>
                    <i class="fas fa-edit text-warning me-2"></i>แก้ไขข้อมูลผู้ใช้งาน
                <?php else: ?>
                    <i class="fas fa-user-plus text-primary me-2"></i>ลงทะเบียนผู้ใช้งานใหม่
                <?php endif; ?>
            </h2>
            <p class="text-muted">กรอกข้อมูลรายละเอียดให้ครบถ้วนเพื่อบันทึกในระบบ</p>
        </div>

        <div class="card form-card">
            <form method="POST" action="" onsubmit="return validateForm(this)">
                
                <?php if ($mode === 'edit'): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
                <input type="hidden" name="mode" value="<?php echo $mode; ?>">
                <input type="hidden" name="save_form" value="1">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($user_data['id']); ?>">

                <h5 class="text-primary mb-4 fw-bold"><i class="fas fa-address-card me-2"></i>ข้อมูลทั่วไป</h5>
                <div class="row g-4 mb-5">
                    <div class="col-md-12">
                        <div class="form-floating">
                            <input type="text" class="form-control" name="name" id="name" placeholder="ชื่อ-นามสกุล" required value="<?php echo htmlspecialchars($user_data['name']); ?>">
                            <label for="name" class="required">ชื่อ-นามสกุล</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <select class="form-select" name="department" id="department" required>
                                <option value="" disabled selected>-- เลือกหน่วยงาน --</option>
                                <?php if (!empty($departments)): ?>
                                    <?php foreach($departments as $dept): ?>
                                        <option value="<?php echo $dept['dep_code_id']; ?>" <?php echo ($user_data['dep_code_id'] == $dept['dep_code_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['dep_code_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <label for="department" class="required">หน่วยงาน</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="date" class="form-control" name="expiry_date" id="expiry_date" placeholder="วันหมดอายุ" value="<?php echo htmlspecialchars($user_data['expiry_date'] ?? ''); ?>">
                            <label for="expiry_date">วันหมดอายุ (ถ้ามี)</label>
                        </div>
                    </div>
                </div>

                <h5 class="text-primary mb-4 fw-bold"><i class="fas fa-shield-alt me-2"></i>ข้อมูลบัญชี</h5>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" name="username" id="username" placeholder="Username" pattern="[A-Za-z0-9_]+" minlength="4" required value="<?php echo htmlspecialchars($user_data['username']); ?>">
                            <label for="username" class="required">Username</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group" style="height: 58px;"> 
                            <div class="form-floating flex-grow-1">
                                <input type="password" class="form-control" name="value" id="password" placeholder="Password" 
                                       value="<?php echo htmlspecialchars($user_data['value']); ?>"
                                       <?php echo ($mode == 'add') ? 'required' : ''; ?> 
                                       oninput="validatePasswordInput(this)" 
                                       style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                <label for="password" class="<?php echo ($mode == 'add') ? 'required' : ''; ?>">Password</label>
                            </div>
                            <span class="input-group-text bg-white border-start-0 ps-3 pe-3 btn-eye" onclick="togglePassword()" style="border-top-right-radius: 10px; border-bottom-right-radius: 10px;">
                                <i class="fas fa-eye text-muted"></i>
                            </span>
                        </div>
                    </div>
                    
                    <div class="col-md-12 mt-4">
                        <label class="form-label text-muted small fw-bold d-block mb-2 required">สถานะการใช้งาน</label>
                        <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user-shield"></i></span>
                                <select class="form-select" name="statusId" required>
                                    <option value="1" selected>ผู้ใช้งานทั่วไป</option>
                                    <option value="1">แพทย์ Intern</option>
                                    <option value="1">พยาบาลฝึกงาน</option>
                                </select>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-3 mt-5 pt-3 border-top">
                    <a href="user_management.php" class="btn btn-secondary px-4 rounded-pill"><i class="fas fa-times me-2"></i>ยกเลิก</a>
                    <button type="submit" class="btn btn-primary px-4 rounded-pill"><i class="fas fa-save me-2"></i>บันทึกข้อมูล</button>
                </div>

            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/user_form_script.js"></script> 

<?php if ($alert): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        triggerAlert(
            '<?php echo $alert['type']; ?>', 
            '<?php echo $alert['title']; ?>', 
            '<?php echo $alert['text']; ?>',
            <?php echo ($alert['type'] == 'success') ? "'user_management.php'" : "null"; ?>
        );
    });
</script>
<?php endif; ?>

</body>
</html>