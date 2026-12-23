// --- 1. Helper Functions (ฟังก์ชันเสริม) ---

function generateRandomPassword(length = 8) {
  const charset =
    "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
  let retVal = "";
  for (let i = 0, n = charset.length; i < length; ++i) {
    retVal += charset.charAt(Math.floor(Math.random() * n));
  }
  return retVal;
}

function showToast(icon, title) {
  const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 1500,
    timerProgressBar: true,
    didOpen: (toast) => {
      toast.addEventListener("mouseenter", Swal.stopTimer);
      toast.addEventListener("mouseleave", Swal.resumeTimer);
    },
  });
  Toast.fire({ icon: icon, title: title });
}

// UI Control Functions
function showFormMode() {
  $("#formSection").removeClass("d-none");
  $("#viewSection").addClass("d-none");
  $("#defaultModalHeader").removeClass("d-none");
}

function showViewMode() {
  $("#formSection").addClass("d-none");
  $("#viewSection").removeClass("d-none");
  $("#defaultModalHeader").addClass("d-none");
}

// --- 2. Main Functions (ฟังก์ชันหลัก) ---

function openAddModal() {
  showFormMode();
  $("#userForm")[0].reset();
  $("#user_id").val("");

  $("#modalTitle").html(
    '<i class="fas fa-user-plus me-2"></i>เพิ่มผู้ใช้งานใหม่'
  );
  $("#defaultModalHeader").css("background", "#37474f");
  $("#submitBtn").css("background", "#21b51aff").text("บันทึกข้อมูล");
  $("#userForm").attr("action", "../controllers/save_user.php");

  $("#user_username").prop("readonly", false).removeClass("bg-light");
  $("#user_password")
    .prop("required", true)
    .attr("minlength", "8")
    .attr("placeholder", "รหัสผ่านอย่างน้อย 8 ตัวอักษร");
  $("#passwordHint").addClass("d-none");

  $("#userModal").modal("show");
}

function openEditModal(button) {
  showFormMode();
  let id = $(button).data("id");
  let name = $(button).data("name");
  let username = $(button).data("username");
  let dept = $(button).data("dept");
  let deptid = $(button).data("deptid");
  let department = $(button).data("department");
  let expiry = $(button).data("expiry");
  let password = $(button).data("password");

  $("#user_id").val(id);
  $("#user_name").val(name);
  $("#user_username").val(username);
  $("#user_department").val(`${deptid}|${dept}`);
  $("#user_expiry_date").val(expiry);
  $("#user_password").val(password);
  if (deptid === "") {
    $("#user_department_old").text(department);
  }

  $("#modalTitle").html(
    '<i class="fas fa-user-edit me-2"></i>แก้ไขข้อมูลผู้ใช้งาน'
  );
  $("#defaultModalHeader").css("background", "#fb8c00");
  $("#submitBtn").css("background", "#fb8c00").text("บันทึกการแก้ไข");
  $("#userForm").attr("action", "../controllers/update_user.php");

  $("#user_username").prop("readonly", true).addClass("bg-light");
  $("#user_password").prop("required", true).attr("minlength", "8");
  $("#passwordHint")
    .removeClass("d-none")
    .text("* แก้ไขรหัสผ่านที่นี่ได้เลย (ต้องมีอย่างน้อย 8 ตัวอักษร)");

  $("#userModal").modal("show");
}

function openViewModal(button) {
  showViewMode();

  let name = $(button).data("name");
  let username = $(button).data("username");
  let dept = $(button).data("dept");
  let expiry = $(button).data("expiry");
  let status = $(button).data("status");
  let currentPass = $(button).data("password");
  let oldPass = $(button).data("oldpass");
  let userType = $(button).data("usertype"); // รับค่าประเภทจาก Data Attribute

  $("#view_name").text(name);
  $("#view_dept").text(dept || "-");
  $("#view_username").text(username);

  // แปลงรหัสสถานะเป็นข้อความ
  let userTypeText = "ผู้ใช้งานทั่วไป";
  if (userType == 2) userTypeText = "แพทย์ Intern";
  else if (userType == 3) userTypeText = "พยาบาลฝึกงาน";
  else if (userType == 0) userTypeText = "ถูกระงับสิทธิ์";

  $("#view_account_status").text(userTypeText);

  let badgeHtml =
    status == 1
      ? '<span class="badge rounded-pill bg-success px-3 py-2">สถานะ: ปกติ</span>'
      : '<span class="badge rounded-pill bg-danger px-3 py-2">สถานะ: ระงับการใช้งาน</span>';
  $("#view_status_badge").html(badgeHtml);

  // Password Logic
  $("#view_password").text(currentPass);
  const oldPassContainer = document.getElementById("view_old_pass_container");
  const oldPassSpan = document.getElementById("view_old_password");

  if (oldPass && oldPass.toString().trim() !== "") {
    oldPassSpan.textContent = oldPass; // ใส่ค่ารหัสเก่า
    oldPassContainer.classList.remove("d-none");
  } else {
    oldPassContainer.classList.add("d-none");
  }

  if (expiry && expiry !== "0000-00-00") {
    let dateObj = new Date(expiry);
    let dateStr = dateObj.toLocaleDateString("th-TH", {
      day: "numeric",
      month: "long",
      year: "numeric",
    });
    $("#view_expiry").text(dateStr);
  } else {
    $("#view_expiry").html('<span class="text-success">ตลอดชีพ</span>');
  }

  $("#userModal").modal("show");
}
$(document).on("click", "#genPassword", function () {
  const input = document.getElementById("user_password");

  let pass;
  do {
    pass = generateRandomPassword(8);
    input.value = pass;
    validatePasswordPolicy(input);
  } while (!input.checkValidity());

});
function confirmAction(action, id, username) {
  let actionText = action === "suspend" ? "ระงับการใช้งาน" : "คืนค่าการใช้งาน";
  let btnColor = action === "suspend" ? "#d33" : "#28a745";
  let subText =
    action === "suspend"
      ? "<br><small class='text-muted'>ระบบจะสุ่มรหัสผ่านใหม่ให้อัตโนมัติ</small>"
      : "<br><small class='text-muted'>รหัสผ่านเดิมจะถูกนำกลับมาใช้</small>";

  Swal.fire({
    title: "ยืนยันการทำรายการ?",
    html: `คุณต้องการ${actionText}ผู้ใช้ <b>"${username}"</b> ใช่หรือไม่?${subText}`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: btnColor,
    cancelButtonColor: "#6c757d",
    confirmButtonText: "ยืนยัน",
    cancelButtonText: "ยกเลิก",
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({
        title: "กำลังประมวลผล...",
        didOpen: () => {
          Swal.showLoading();
        },
      });

      fetch("../controllers/UserStatusController.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `id=${id}&action=${action}`,
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.status === "success") {
            Swal.fire({
              icon: "success",
              title: "สำเร็จ!",
              text: data.message,
              timer: 1500,
              showConfirmButton: false,
            }).then(() => {
              window.location.reload();
            });
          } else {
            Swal.fire("เกิดข้อผิดพลาด", data.message, "error");
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          Swal.fire(
            "Error",
            "ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (ตรวจสอบ Path Controller)",
            "error"
          );
        });
    }
  });
}

function validatePasswordPolicy(input) {
  const password = input.value;
  const username = $("#user_username").val(); // ดึงค่า username มาเช็ค
  const errorDiv = document.getElementById("passwordPolicyError");
  const errorSpan = errorDiv.querySelector("span");
  let errorMessage = "";

  // 1. ตรวจสอบตัวซ้ำ 3 ตัว (เช่น 111, aaa)
  const repeatPattern = /(.)\1{2}/;
  
  let isFirstThreeSequential = false;
  if (password.length >= 3) {
    const char1 = password.charCodeAt(0);
    const char2 = password.charCodeAt(1);
    const char3 = password.charCodeAt(2);
    
    // ตรวจสอบการเรียงขึ้น (123) หรือเรียงลง (321)
    if ((char1 + 1 === char2 && char2 + 1 === char3) || 
        (char1 - 1 === char2 && char2 - 1 === char3)) {
      isFirstThreeSequential = true;
    }
  }

  // --- ตรวจสอบเงื่อนไขตามลำดับความสำคัญ ---
  if (password === username && password !== "") {
    errorMessage = "รหัสผ่านห้ามเหมือนกับชื่อผู้ใช้งาน";
  } else if (repeatPattern.test(password)) {
    errorMessage = "ห้ามใช้ตัวอักษรหรือตัวเลขซ้ำกันเกิน 2 ตัว (เช่น 111)";
  } else if (isFirstThreeSequential) {
    errorMessage = "ห้ามใช้ตัวเลขหรืออักษร 3 ตัวแรกเรียงกัน (เช่น 123, abc)";
  }

  // --- ส่วนการแสดงผล UI ---
  if (errorMessage) {
    input.setCustomValidity(errorMessage);
    input.classList.add("is-invalid");
    input.classList.remove("is-valid"); 
    errorDiv.style.display = "block";
    errorSpan.textContent = errorMessage;
  } else {
    input.setCustomValidity("");
    input.classList.remove("is-invalid");
    if (password !== "") {
        input.classList.add("is-valid");
    }
    errorDiv.style.display = "none";
  }
}

$(document).ready(function () {

  $('#user_department').select2({
    placeholder: "-- เลือกหรือพิมพ์หน่วยงาน --",
    allowClear: true,
    width: '100%',
    dropdownParent: $('#userModal'),

    tags: true,                
    tokenSeparators: [','],     

    createTag: function (params) {
      let term = $.trim(params.term);

      if (term === '') return null;

      return {
        id: "NEW|" + term,     
        text: term,
        newTag: true
      };
    }
  });

});