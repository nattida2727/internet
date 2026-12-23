
function confirmLogout(event, logoutUrl) {
    event.preventDefault(); 

    Swal.fire({
        title: 'ต้องการออกจากระบบ?',
        text: 'คุณแน่ใจหรือไม่ว่าต้องการออกจากระบบในตอนนี้?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33', 
        cancelButtonColor: '#6c757d', 
        confirmButtonText: '<i class="fas fa-sign-out-alt me-1"></i> ใช่, ออกจากระบบ',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true, 
        customClass: {
            title: 'fs-4 fw-bold',
            popup: 'rounded-4'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = logoutUrl;
        }
    });
}