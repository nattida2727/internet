<?php 
session_start();

require_once('../../db/db_connect.php'); 

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../view/admin/login_form.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: ../../view/admin/login_form.php?error=" . urlencode("กรุณากรอกข้อมูลให้ครบ"));
    exit;
}

$sql = "SELECT employee_id, User_name, Password, role, admin_name, admin_position FROM admin WHERE User_name = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    header("Location: ../../view/admin/login_form.php?error=" . urlencode("Database Error"));
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();

    if (password_verify($password, $row['Password'])) {
        session_regenerate_id(true);

        $_SESSION['admin_loggedin'] = true;
        $_SESSION['admin_id']       = $row['employee_id'];
        $_SESSION['admin_username'] = $row['User_name'];
        $_SESSION['admin_role']     = $row['role']; 
        $_SESSION['admin_name']     = $row['admin_name'];
        $_SESSION['admin_position'] = $row['admin_position'];

        $stmt->close();
        $conn->close();

        if ($row['role'] == 'superadmin') {
            header("Location: ../../view/dashboard.php");
        } else {
            header("Location: ../../view/user_management.php");
        }
        
        exit;
    }
}

$stmt->close();
$conn->close();

header("Location: ../../view/admin/login_form.php?error=" . urlencode("ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"));
exit;
?>