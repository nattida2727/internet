// ไฟล์: assets/js/dashboard.js

// ประกาศตัวแปร Modal ไว้ด้านนอกเพื่อให้เรียกใช้ซ้ำได้ ไม่สร้างซ้ำ
let userModal;

$(document).ready(function() {
    // กำหนด Modal
    const modalEl = document.getElementById('suspendedModal');
    if (modalEl) {
        userModal = new bootstrap.Modal(modalEl);
    }

    // กรองปี
    $('#filterYear').on('change', function() {
        window.location.href = window.location.pathname + '?filter_year=' + $(this).val();
    });

    // --- กราฟ ---
    // ตรวจสอบว่ามีข้อมูลถูกส่งมาจาก PHP หรือไม่ก่อนสร้างกราฟ
    if (typeof dashboardChartData !== 'undefined') {
        renderCharts(dashboardChartData);
    }

    // --- Event ปุ่ม Card ---
    $('#btnActive').click(() => loadUserData(1));
    $('#btnSuspended').click(() => loadUserData(0));
    $('#btnToday').click(() => loadUserData(2));
    $('#btnAll').click(() => loadUserData(3));
});

function loadUserData(statusType, page = 1) {
    // 1. แสดง Loading ใน Container
    $('#suspendedDataContainer').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
    
    // 2. เปิด Modal (ถ้ายังไม่เปิด)
    if (userModal) userModal.show();

    // 3. ดึงข้อมูล AJAX
    $.get('show_dashboard.php', { status: statusType, page: page }, function(res) {
        $('#suspendedDataContainer').html(res);
    }).fail(function() {
        $('#suspendedDataContainer').html('<p class="text-center text-danger">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>');
    });
}

function renderCharts(data) {
    // กราฟรายเดือน
    const ctxMonthly = document.getElementById('monthlyComparisonChart');
    if (ctxMonthly) {
        new Chart(ctxMonthly.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.yearlyLabels,
                datasets: [
                    { label: 'ผู้ใช้ Internet', data: data.yearlyInternet, backgroundColor: '#0d6efd', borderRadius: 5 },
                    { label: 'เจ้าหน้าที่', data: data.yearlyStaff, backgroundColor: '#ffc107', borderRadius: 5 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // กราฟ 7 วัน
    const ctx7d = document.getElementById('sevenDaysChart');
    if (ctx7d) {
        new Chart(ctx7d.getContext('2d'), {
            type: 'line',
            data: {
                labels: data.sevenDaysLabels,
                datasets: [{
                    label: 'ผู้ใช้ใหม่',
                    data: data.sevenDaysValues,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
}

// ระบบค้นหาแบบ Delay (Debounce)
let searchTimer;

$('input[name="log_username"], input[name="log_date_from"], input[name="log_date_to"]').on('input change', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadLogsAjax, 400);
});

function loadLogsAjax() {
    const username = $('input[name="log_username"]').val();
    const dateFrom = $('input[name="log_date_from"]').val();
    const dateTo   = $('input[name="log_date_to"]').val();
    const table    = $('#logTableBody');

    table.addClass('fade-loading');

    $.ajax({
        url: 'ajax/search_logs.php',
        type: 'GET',
        data: {
            log_username: username,
            log_date_from: dateFrom,
            log_date_to: dateTo
        },
        success: function(res) {
            table.html(res);
            table.removeClass('fade-loading').addClass('fade-show');
        },
        error: function() {
            table.html('<tr><td colspan="4" class="text-center text-danger">โหลดข้อมูลไม่สำเร็จ</td></tr>');
            table.removeClass('fade-loading');
        }
    });
}