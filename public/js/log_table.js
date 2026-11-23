// ==========================================================
// สคริปต์จัดการตารางประวัติกิจกรรมระบบ (Server-Side DataTables)
// ที่ตั้งไฟล์: public/js/log_table.js
// ==========================================================
// • ทำงานก่อน: resources/views/admin/page_log_info.blade.php โหลดเสร็จ
// • การทำงาน: เชื่อมต่อ DataTables แบบ Server-Side AJAX กับ /pc-csmju/admin/logs/data
//   รองรับการค้นหาแบบส่งลงฐานข้อมูลจริง, กรองหมวดหมู่แบบ Real-time, กรองวันที่, และแบ่งหน้า
// • ทำงานต่อ: เรนเดอร์ข้อมูลและสถานะ Badge ให้ตาราง #tableSystemLogs โดยไม่กระทบตารางอื่น
// ==========================================================

$(document).ready(function () {
    const $logTable = $('#tableSystemLogs');
    if ($logTable.length === 0) return;

    // ตัวแปรเก็บหมวดหมู่และวันที่ปัจจุบัน
    let currentCategory = $('#currentCategory').val() || 'all';
    let currentDate     = $('#logDateFilter').val() || '';

    // [บล็อก: แสดงข้อความและไอคอนหมุนโหลดภายใน <tbody> ของตารางโดยตรง ไม่ใช้กล่องลอย]
    // • ทำงานก่อน: มีการยิงคำขอ AJAX เพื่อดึงข้อมูล (ทั้งตอนเปิดหน้าจอครั้งแรก, ค้นหา, หรือเปลี่ยนหน้า)
    // • การทำงาน: วางแถว Spinner พร้อมข้อความ 'กำลังดึงข้อมูล...' ตรงกลางเนื้อหาตาราง
    // • ทำงานต่อ: เมื่อข้อมูลมาถึง DataTables จะนำแถวข้อมูลจริงมาวางแทนที่อัตโนมัติ
    $logTable.on('preXhr.dt', function () {
        $logTable.find('tbody').html(`
            <tr class="log-loading-row">
                <td colspan="7" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                        <div class="spinner-border text-primary mb-2" role="status" style="width: 2.2rem; height: 2.2rem;">
                            <span class="visually-hidden">กำลังโหลด...</span>
                        </div>
                        <div class="fw-semibold text-secondary" style="font-size: 14.5px;">กำลังดึงข้อมูลประวัติกิจกรรม...</div>
                        <div class="small text-muted mt-1">กรุณารอสักครู่ ระบบกำลังค้นหาจากฐานข้อมูล</div>
                    </div>
                </td>
            </tr>
        `);
    });

    // เริ่มต้นใช้งาน DataTables แบบ Server-Side
    const logDataTable = $logTable.DataTable({
        processing: false, // ปิดกล่องลอยกลางจอ แล้วให้แสดงผลใน <tbody> ผ่าน preXhr.dt ด้านบนแทน
        serverSide: true,
        autoWidth: false,
        responsive: true,
        pageLength: 20,
        lengthMenu: [20, 25, 30, 50, 75, 100, 150],
        order: [[1, 'desc']], // คอลัมน์ที่ 1 (วันและเวลา) เรียงล่าสุดก่อนเสมอ
        
        ajax: {
            url: $logTable.data('url'),
            type: 'GET',
            data: function (d) {
                // ส่งพารามิเตอร์หมวดหมู่และวันที่แนบไปกับคำขอ AJAX ทุกครั้ง
                d.category = currentCategory;
                d.date     = currentDate;
            }
        },

        columns: [
            { data: 'index', orderable: false, className: 'text-center', width: '50px' },
            { data: 'created_at', name: 'created_at', width: '160px' },
            { data: 'user', name: 'user_name', width: '170px' },
            { data: 'action', name: 'action_type', width: '130px' },
            { data: 'description', name: 'description' },
            { data: 'ip_agent', name: 'ip_address', width: '160px' },
            { data: 'status', name: 'status', orderable: false, className: 'text-center', width: '80px' }
        ],

        language: {
            info: "แสดงทั้งหมด _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "แสดงทั้งหมด 0 ถึง 0 จาก 0 รายการ",
            infoFiltered: "(ค้นหาจากทั้งหมด _MAX_ รายการ)",
            emptyTable: `
                <div class="empty-state-container py-4 text-center">
                    <div class="empty-state-icon mb-2">
                        <i class="fas fa-folder-open fa-2x text-secondary opacity-50"></i>
                    </div>
                    <div class="fw-semibold text-secondary" style="font-size: 14.5px;">ยังไม่มีข้อมูลบันทึกประวัติกิจกรรม</div>
                    <div class="text-muted small mt-1">ยังไม่มีกิจกรรมที่ตรงกับเงื่อนไขที่คุณเลือกในขณะนี้</div>
                </div>
            `,
            zeroRecords: `
                <div class="empty-state-container py-4 text-center">
                    <div class="empty-state-icon mb-2">
                        <i class="fas fa-search fa-2x text-secondary opacity-50"></i>
                    </div>
                    <div class="fw-semibold text-secondary" style="font-size: 14.5px;">ไม่พบข้อมูลกิจกรรมที่ตรงกับคำค้นหา</div>
                    <div class="text-muted small mt-1">ลองเปลี่ยนคำสะกด หรือกดปุ่ม "คืนค่ารายการ" เพื่อล้างการค้นหา</div>
                </div>
            `,
            lengthMenu: "แสดง _MENU_ แถว",
            search: "ค้นหา:",
            searchPlaceholder: "พิมพ์ชื่อ, กิจกรรม, IP...",
            paginate: {
                previous: '<i class="fas fa-chevron-left me-1"></i> ก่อนหน้า',
                next: 'ถัดไป <i class="fas fa-chevron-right ms-1"></i>',
                first: "หน้าแรก",
                last: "หน้าสุดท้าย"
            }
        },

        // จัดแจงตำแหน่งแต่ละส่วนด้วยระบบ Grid ของ Bootstrap (ตรงตามดีไซน์ table.js)
        dom:
            "<'row mb-3 align-items-center'" +
            "<'col-sm-12 col-md-6'l>" +        // บนซ้าย: ตัวเลือกจำนวนแถว (Length)
            "<'col-sm-12 col-md-6 text-end'f>" + // บนขวา: ช่องค้นหา (Search)
            ">" +
            "<'row'" +
            "<'col-sm-12'tr>" +                 // กลาง: ตัวตาราง (Table)
            ">" +
            "<'row mt-3 align-items-center'" +
            "<'col-sm-12 col-md-5'i>" +        // ล่างซ้าย: ข้อมูลจำนวนแถว (Info)
            "<'col-sm-12 col-md-7 d-flex justify-content-end'p>" + // ล่างขวา: ปุ่มเปลี่ยนหน้า (Pagination)
            ">",

        initComplete: function () {
            const api = this.api();
            const $wrapper = $(api.table().container());
            const $filter = $wrapper.find('.dataTables_filter');

            // เพิ่มปุ่ม 'คืนค่ารายการ' (Reset Filter) ข้างช่องค้นหา
            if ($filter.find('.btn-reset-filter').length === 0) {
                const $resetBtn = $(
                    '<button type="button" class="btn btn-outline-secondary btn-sm btn-reset-filter ms-2" title="ล้างการค้นหาและคืนค่าตารางเดิม">' +
                        '<i class="fas fa-rotate-left"></i>' +
                    '</button>'
                );

                $filter.append($resetBtn);

                // เมื่อคลิกปุ่มคืนค่า
                $resetBtn.on('click', function () {
                    $filter.find('input').val('');
                    $('#logDateFilter').val('');
                    currentDate = '';
                    $('.log-filter-btn').removeClass('active');
                    $('.log-filter-btn[data-category="all"]').addClass('active');
                    currentCategory = 'all';
                    $('#currentCategory').val('all');
                    api.search('').order([[1, 'desc']]).ajax.reload();
                });
            }
        }
    });

    // 1. จัดการคลิกปุ่มกรองหมวดหมู่ (Category Pills) แบบ Real-time ผ่าน AJAX
    $(document).on('click', '.log-filter-btn', function (e) {
        e.preventDefault();
        $('.log-filter-btn').removeClass('active');
        $(this).addClass('active');
        currentCategory = $(this).data('category') || 'all';
        $('#currentCategory').val(currentCategory);
        logDataTable.ajax.reload();
    });

    // 2. จัดการเมื่อเลือกวันที่ใน Date Picker
    $(document).on('change', '#logDateFilter', function () {
        currentDate = $(this).val();
        logDataTable.ajax.reload();
    });

    // 3. ปุ่มล้างตัวเลือกวันที่
    $(document).on('click', '#btnClearDate', function (e) {
        e.preventDefault();
        $('#logDateFilter').val('');
        currentDate = '';
        logDataTable.ajax.reload();
    });
});

