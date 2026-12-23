function viewUser(data) {
    const modalEl = document.getElementById('viewModal');

    document.getElementById('view_name').innerText = data.admin_name || '-';
    document.getElementById('view_position').innerText = data.admin_position || '-';
    document.getElementById('view_username').innerText = data.User_name || '-';

    if (data.created_at) {
        const d = new Date(data.created_at);
        document.getElementById('view_date').innerText =
            d.toLocaleDateString('th-TH', { year: 'numeric', month: 'long', day: 'numeric' });
    } else {
        document.getElementById('view_date').innerText = '-';
    }

    const roleBadge = document.getElementById('view_role');
    roleBadge.className = 'badge rounded-pill px-3 py-2 mt-2';

    const role = (data.role || '').toLowerCase();
    if (role === 'superadmin') {
        roleBadge.innerText = 'Super Admin';
        roleBadge.classList.add('bg-danger');
    } else if (role === 'admin') {
        roleBadge.innerText = 'Admin';
        roleBadge.classList.add('bg-primary');
    } else if (role === 'employee') {
        roleBadge.innerText = 'Employee';
        roleBadge.classList.add('bg-success');
    } else {
        roleBadge.innerText = 'Viewer';
        roleBadge.classList.add('bg-secondary');
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}


function togglePasswordVisibility(inputId, iconId) {
    const passInput = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
    if (passInput.type === 'password') {
        passInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// แก้ไขข้อมูลและรหัสผ่าน
function editUser(data) {
    const modalEl = document.getElementById('editModal');

    document.getElementById('edit_id').value = data.employee_id || '';
    document.getElementById('edit_name').value = data.admin_name || '';
    document.getElementById('edit_position').value = data.admin_position || '';
    document.getElementById('edit_username').value = data.User_name || '';
    document.getElementById('edit_role').value = data.role || 'viewer';

    const passFields = ['edit_password', 'edit_confirm_password'];
    const iconIds = ['eyeIcon1', 'eyeIcon2'];

    passFields.forEach((id, index) => {
        const input = document.getElementById(id);
        const icon = document.getElementById(iconIds[index]);
        if (input) {
            input.value = '';
            input.type = 'password'; 
        }
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}
function validateEditForm() {
    const pass = document.getElementById('edit_password').value;
    const confirm = document.getElementById('edit_confirm_password').value;

    // ถ้าไม่มีการกรอกรหัสผ่านใหม่ ให้ข้ามการตรวจสอบไปเลย
    if (pass === '') {
        return true; 
    }

    //  ถ้ามีการกรอกรหัสผ่าน ต้องยาว 4 ตัวขึ้นไป
    if (pass.length < 4) {
        Swal.fire({
            icon: 'warning',
            title: 'รหัสผ่านสั้นเกินไป',
            text: 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 4 ตัวอักษร',
            confirmButtonText: 'ตกลง'
        });
        return false;
    }


    if (pass !== confirm) {
        Swal.fire({
            icon: 'error',
            title: 'ยืนยันรหัสผ่านไม่ตรงกัน',
            text: 'กรุณาตรวจสอบการกรอกรหัสผ่านใหม่อีกครั้งให้ตรงกันทั้งสองช่อง',
            confirmButtonText: 'ตกลง'
        });
        return false;
    }

    return true; 
}

// สถานะระงับการใช้งานพนักงาน
function toggleStatus(id, currentStatus) {
    const action = currentStatus === 'active' ? 'suspend' : 'restore';

    Swal.fire({
        title: action === 'suspend' ? 'ยืนยันการระงับบัญชี?' : 'ยืนยันการปลดระงับบัญชี?',
        text: action === 'suspend'
            ? 'ผู้ใช้งานรายนี้จะไม่สามารถเข้าสู่ระบบได้จนกว่าจะถูกปลดระงับ'
            : 'ผู้ใช้งานรายนี้จะสามารถกลับมาเข้าสู่ระบบได้ตามปกติ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: action === 'suspend' ? '#d33' : '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: action === 'suspend' ? 'ใช่, ระงับบัญชี' : 'ใช่, ปลดระงับ',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href =
                '../../controllers/admin/status_admin.php?id=' + id + '&action=' + action;
        }
    });
}