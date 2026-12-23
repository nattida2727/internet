 function openViewModal(button) {
            showViewMode();

            let name = $(button).data('name');
            let username = $(button).data('username');
            let dept = $(button).data('dept');
            let expiry = $(button).data('expiry');
            let status = $(button).data('status');
            let currentPass = $(button).data('password');
            let oldPass = $(button).data('oldpass');
            let userType = $(button).data('usertype'); 

           
            $('#view_name').text(name);
            $('#view_dept').text(dept || '-');
            $('#view_username').text(username);

            let userTypeText = "ผู้ใช้งานทั่วไป";
            if (userType == 1) userTypeText = "ผู้ใช้งานทั่วไป";
            else if (userType == 2) userTypeText = "แพทย์ Intern";
            else if (userType == 3) userTypeText = "พยาบาลฝึกงาน";
            else if (userType == 0) userTypeText = "ถูกระงับสิทธิ์";

            $('#view_account_status').text(userTypeText);

            //  สถานะ
            let badgeHtml = (status != 0) ?
                '<span class="badge rounded-pill bg-success px-3 py-2">สถานะ: ปกติ</span>' :
                '<span class="badge rounded-pill bg-danger px-3 py-2">สถานะ: ระงับการใช้งาน</span>';
            $('#view_status_badge').html(badgeHtml);

            // Password
            $('#view_password').text(currentPass);
            if (oldPass && oldPass.toString().trim() !== "") {
                $('#view_old_password').text(oldPass);
                $('#view_old_pass_container').removeClass('d-none');
            } else {
                $('#view_old_pass_container').addClass('d-none');
            }

           
            if (expiry && expiry !== "0000-00-00") {
                let dateObj = new Date(expiry);
                let dateStr = dateObj.toLocaleDateString('th-TH', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
                $('#view_expiry').text(dateStr);
            } else {
                $('#view_expiry').html('<span class="text-success">ตลอดชีพ</span>');
            }

            $('#userModal').modal('show');
        }
        
        $(document).ready(function () {
            $('#user_department').select2({
                placeholder: "-- เลือกหน่วยงาน --",
                allowClear: true,
                width: '100%',
                dropdownParent: $('#userModal') 
            });
        });
