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

    // ตัวแปรเก็บหมวดหมู่ วันที่ และคอลัมน์ที่เลือกกรอง
    let currentCategory     = $('#currentCategory').val() || 'all';
    let currentDate         = $('#logDateFilter').val() || '';
    let selectedColFilters  = []; // เก็บชื่อฟิลด์คอลัมน์ที่ต้องการค้นหา (ว่าง = ทุกคอลัมน์)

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
                // ส่งพารามิเตอร์หมวดหมู่ วันที่ และคอลัมน์ที่เลือกกรองแนบไปกับคำขอ AJAX ทุกครั้ง
                d.category        = currentCategory;
                d.date            = currentDate;
                d.columns_filter  = selectedColFilters;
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
            "<'col-sm-12'<'table-responsive'tr>>" + // กลาง: ตัวตาราง (Table)
            ">" +
            "<'row mt-3 align-items-center'" +
            "<'col-sm-12 col-md-5'i>" +        // ล่างซ้าย: ข้อมูลจำนวนแถว (Info)
            "<'col-sm-12 col-md-7 d-flex justify-content-end'p>" + // ล่างขวา: ปุ่มเปลี่ยนหน้า (Pagination)
            ">",

        initComplete: function () {
            const api = this.api();
            const $wrapper = $(api.table().container());
            $wrapper.parent('.table-responsive').css('overflow', 'visible');

            // นำตัวกรองจาก #logTableFilters ย้ายเข้ามาไว้ใน Toolbar แถวเดียวกับการ์ดตาราง
            if (window.setupSingleRowToolbar) {
                window.setupSingleRowToolbar('tableSystemLogs', 'logTableFilters');
            }

            const $filter = $wrapper.find('.dataTables_filter');
            const $tableNode = $(api.table().node());

            // [บล็อก: ปุ่ม 'กรองคอลัมน์' และกล่องตัวกรองคอลัมน์สำหรับ Server-Side Log]
            const logColumns = [
                { field: 'created_at', title: 'วันและเวลา' },
                { field: 'user_name', title: 'ผู้กระทำ' },
                { field: 'action_type', title: 'กิจกรรม' },
                { field: 'description', title: 'รายละเอียด' },
                { field: 'ip_address', title: 'IP / อุปกรณ์' },
                { field: 'status', title: 'สถานะ' }
            ];

            let $filterBox = null;
            let $btnFilter = null;

            if ($filter.find('.btn-toggle-col-filter').length === 0) {
                $btnFilter = $(`
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-toggle-col-filter" title="คลิกเพื่อเปิดกล่องเลือกคอลัมน์ที่จะค้นหา">
                        <i class="fas fa-filter me-1"></i> <span class="filter-btn-text">กรองคอลัมน์</span>
                    </button>
                `);

                let itemsHtml = '';
                logColumns.forEach(col => {
                    itemsHtml += `
                        <label class="col-check-item d-inline-flex align-items-center gap-2 mb-0">
                            <input type="checkbox" class="form-check-input filter-col-item" value="${col.field}">
                            <span class="small">${col.title}</span>
                        </label>
                    `;
                });

                $filterBox = $(`
                    <div class="column-filter-box">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom border-light-subtle">
                            <span class="small fw-bold text-secondary">
                                <i class="fas fa-sliders text-primary me-1"></i> ติ๊กเลือกคอลัมน์ที่ต้องการให้คำค้นหาทำงาน:
                            </span>
                            <label class="d-inline-flex align-items-center gap-1 mb-0 cursor-pointer small text-primary fw-semibold">
                                <input type="checkbox" class="form-check-input filter-col-all" checked>
                                <span>เลือกทุกคอลัมน์</span>
                            </label>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                            ${itemsHtml}
                        </div>
                    </div>
                `);

                $filter.append($btnFilter);

                const $tableParentRow = $tableNode.closest('.row');
                if ($tableParentRow.length > 0) {
                    $filterBox.insertBefore($tableParentRow);
                } else {
                    $filterBox.insertBefore($tableNode.parent());
                }

                const updateFilterState = () => {
                    const isAll = $filterBox.find('.filter-col-all').is(':checked');
                    selectedColFilters = [];
                    if (!isAll) {
                        $filterBox.find('.filter-col-item:checked').each(function () {
                            selectedColFilters.push($(this).val());
                        });
                    }

                    if (isAll || selectedColFilters.length === 0) {
                        $btnFilter.removeClass('has-filter');
                    } else {
                        $btnFilter.addClass('has-filter');
                    }
                };

                $btnFilter.on('click', function () {
                    $(this).toggleClass('is-open');
                    $filterBox.stop(true, true).slideToggle(200);
                });

                $filterBox.on('change', '.filter-col-all', function () {
                    const isChecked = $(this).is(':checked');
                    if (isChecked) {
                        $filterBox.find('.filter-col-item').prop('checked', false);
                        $filterBox.find('.col-check-item').removeClass('active');
                    } else {
                        if ($filterBox.find('.filter-col-item:checked').length === 0) {
                            $(this).prop('checked', true);
                        }
                    }
                    updateFilterState();
                    logDataTable.ajax.reload();
                });

                $filterBox.on('change', '.filter-col-item', function () {
                    const $item = $(this).closest('.col-check-item');
                    $item.toggleClass('active', $(this).is(':checked'));

                    const checkedCount = $filterBox.find('.filter-col-item:checked').length;
                    if (checkedCount > 0) {
                        $filterBox.find('.filter-col-all').prop('checked', false);
                    } else {
                        $filterBox.find('.filter-col-all').prop('checked', true);
                    }

                    updateFilterState();
                    logDataTable.ajax.reload();
                });
            }

            // [บล็อก: ปุ่ม 'คืนค่ารายการ' (Reset Filter) ข้างช่องค้นหา]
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
                    currentCategory = 'all';
                    $('#currentCategory').val('all');
                    $('#selectLogCategory').val('all');
                    if (window.syncCustomSelect) {
                        window.syncCustomSelect('#selectLogCategory');
                    }
                    if ($filterBox) {
                        $filterBox.find('.filter-col-all').prop('checked', true);
                        $filterBox.find('.filter-col-item').prop('checked', false);
                        $filterBox.find('.col-check-item').removeClass('active');
                        $btnFilter.removeClass('has-filter is-open');
                        $filterBox.slideUp(200);
                        selectedColFilters = [];
                    }
                    api.search('').order([[1, 'desc']]).ajax.reload();
                });
            }
        }
    });

    // 1. จัดการเลือกหมวดหมู่จาก Dropdown แบบ Real-time ผ่าน AJAX
    $(document).on('change', '#selectLogCategory', function (e) {
        currentCategory = $(this).val() || 'all';
        $('#currentCategory').val(currentCategory);
        logDataTable.ajax.reload();
    });

    // 2. จัดการเมื่อเลือกวันที่ใน Date Picker
    $(document).on('change', '#logDateFilter', function () {
        currentDate = $(this).val();
        logDataTable.ajax.reload();
    });
});

