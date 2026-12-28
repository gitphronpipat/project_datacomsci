// ==========================================================
// สคริปต์จัดการและตกแต่ง DataTables
// ที่ตั้งไฟล์: public/js/table.js
// ==========================================================

$(document).ready(function () {

// 1. ฝัง CSS ตกแต่งตารางลงใน <head> ผ่าน JavaScript โดยตรง (ไม่ต้องไปแก้ใน component)
    const datatableCustomStyles = `
        /* ปรับระยะห่างความสูงของแต่ละแถว (Padding) และจัดกึ่งกลาง */
        table.dataTable tbody td, 
        table.dataTable thead th {
            padding: 10px 12px !important;
            vertical-align: middle !important;
            font-family: inherit !important;
            color: #505050ff !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            white-space: nowrap;
        }

        /* เปลี่ยนลูกศรจัดเรียงเป็น Font Awesome เส้นโค้งมน (Chevron) */
        table.dataTable thead .sorting::before,
        table.dataTable thead .sorting_asc::before,
        table.dataTable thead .sorting_desc::before,
        table.dataTable thead .sorting::after,
        table.dataTable thead .sorting_asc::after,
        table.dataTable thead .sorting_desc::after {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900 !important;
            font-size: 9.5px !important;
            right: 8px !important;
            color: #cbd5e1 !important;
            opacity: 0.6 !important;
        }

        /* ลูกศรชี้ขึ้น */
        table.dataTable thead .sorting::before,
        table.dataTable thead .sorting_asc::before,
        table.dataTable thead .sorting_desc::before {
            content: "\\f077" !important;
            top: 28% !important;
        }

        /* ลูกศรชี้ลง */
        table.dataTable thead .sorting::after,
        table.dataTable thead .sorting_asc::after,
        table.dataTable thead .sorting_desc::after {
            content: "\\f078" !important;
            bottom: 28% !important;
        }

        /* เมื่อคลิกเรียงคอลัมน์: ไฮไลต์ลูกศรที่กำลังทำงานเป็นสีน้ำเงินเข้มเด่นชัด */
        table.dataTable thead .sorting_asc::before ,
        table.dataTable thead .sorting_desc::after {
             color: #0f172a !important;
            opacity: 1 !important;
        }

        /* เผื่อระยะขอบขวาของหัวตาราง ไม่ให้ตัวหนังสือทับลูกศร */
        table.dataTable thead th.sorting {
            padding-right: 24px !important;
        }


        /* สลับสีแถวให้อ่านง่าย สบายตา (Zebra stripes) */
        table.dataTable tbody tr:nth-of-type(odd) {
            background-color: #fcfdfe;
        }

        /* เอฟเฟกต์สีเวลาชี้เมาส์ที่แถว (Hover) */
        table.dataTable tbody tr:hover {
            background-color: #f1f5f9 !important;
            transition: background-color 0.15s ease-in-out;
        }

        /* กล่องค้นหา (Modern Floating Search Box) */
        .dataTables_filter {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
        }

        .dataTables_filter label {
            position: relative !important;
            margin: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            font-size: 0 !important; /* ซ่อนข้อความ 'ค้นหา:' */
        }

        .dataTables_filter label::before {
            content: "\\f002";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 13px;
            font-size: 13px;
            color: #505d70ff;
            pointer-events: none;
            z-index: 5;
        }

        .dataTables_filter input {
            width: 300px !important;
            height: 38px !important;
            padding: 6px 14px 6px 36px !important;
            font-size: 13.5px !important;
            border-radius: 8px !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            outline: none !important;
            transition: all 0.15s ease;
            margin-left:-3px !important;
        }

        .dataTables_filter input:focus {
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.06) !important;
        }   

        .dataTables_length select {
            border-radius: 8px !important;
            border: 1px solid #cbd5e1 !important;
            outline: none !important;
            font-family: inherit !important;
            color: inherit !important;
            font-size: inherit !important;
            background-color: #fff !important;
            transition: all 0.2s ease;
        }        
        .dataTables_length label,
        .dataTables_length .dataTables_length_label {
            display: inline-flex !important;
            align-items: center !important;
            font-size: 13.5px !important;
            color: #505d70ff !important;
            font-weight: 400 !important;
            margin: 0 !important;
        }

        /* เฉพาะกล่องเลือกจำนวนแถว (Length Select) */
        .dataTables_length select {
            cursor: pointer;
            padding: 6px 32px 6px 12px !important;   /* เผื่อที่ให้ลูกศร */
            margin: 4px 6px !important;              /* เว้นที่บนล่างไม่ให้แสงแหว่ง */
            background-position: right 10px center !important;
            background-size: 14px 14px !important;
        }

        /* แสงเรืองสีฟ้าตอนคลิกเลือก (:focus) ของทั้งสองกล่องให้เหมือนกันเป๊ะ */
        .dataTables_length select:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
            outline: none !important;
        }

        /* ตกแต่ง custom-select-smooth สำหรับกล่องเลือกจำนวนแถว (Length Menu) */
        .dataTables_length .custom-select-wrapper {
            width: auto !important;
            display: inline-flex !important;
            margin: 0 6px !important;
            user-select: none;
            position: relative;
        }
        .dataTables_length .custom-select-trigger {
            height: 38px !important;
            padding: 0 10px !important;
            min-width: 68px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            color: #334155 !important;
            background-color: #ffffff !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 6px !important;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .dataTables_length .custom-select-trigger:hover {
            border-color: #94a3b8 !important;
        }
        .dataTables_length .custom-select-wrapper.open .custom-select-trigger,
        .dataTables_length .custom-select-trigger:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
            outline: none !important;
        }
        .dataTables_length .custom-select-arrow {
            font-size: 10px !important;
            color: #64748b !important;
            transition: transform 0.2s ease;
        }
        .dataTables_length .custom-select-wrapper.open .custom-select-arrow {
            transform: rotate(180deg);
            color: #3b82f6 !important;
        }
        .dataTables_length .custom-select-menu {
            min-width: 75px !important;
            width: 100% !important;
            z-index: 1060 !important;
        }
        .dataTables_length .custom-select-option {
            padding: 6px 10px !important;
            font-size: 13px !important;
            justify-content: space-between !important;
            cursor: pointer;
        }


        /* ปรับแต่งข้อความแสดงจำนวนแถว (Info) */
        .dataTables_info {
            font-family: inherit !important;
            color: #64748b !important;
            font-size: 14px !important;
            padding-top: 8px !important;
        }

        /* ปรับแต่งปุ่มแบ่งหน้า (Pagination) ให้โค้งมน เป็นกล่องสวยงาม */
        .dataTables_wrapper .pagination .page-item .page-link {
            font-family: inherit !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            border-radius: 8px !important;
            margin: 0 3px !important;
            padding: 6px 14px !important;
            border: 1px solid #e2e8f0 !important;
            color: #475569 !important;
            background-color: #fff !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }
        .dataTables_wrapper .pagination .page-item:not(.disabled) .page-link:hover {
            background-color: #eff6ff !important;
            color: #2563eb !important;
            border-color: #bfdbfe !important;
        }
        .dataTables_wrapper .pagination .page-item.active .page-link {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #fff !important;
        }
        .dataTables_wrapper .pagination .page-item.disabled .page-link {
            background-color: #f8fafc !important;
            color: #cbd5e1 !important;
            border-color: #f1f5f9 !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
        }

        /* ปุ่ม 'คืนค่ารายการ' */
        .btn-reset-filter {
            width: 38px !important;
            height: 38px !important;
            border-radius: 8px !important;
            padding: 0 !important;
            margin: 0 0 0 8px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            border: 1px solid #cdd5dfff !important;
            color: #64748b !important;
            background-color: #ffffff !important;
            box-shadow: none !important;
            transition: all 0.15s ease;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer;
        }

        .btn-reset-filter:hover {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }
        .btn-reset-filter:active {
            transform: scale(0.98);
        }

        /* ปุ่ม 'กรองคอลัมน์' (Column Filter Toggle Button) */
        .btn-toggle-col-filter {
            height: 38px !important;
            border-radius: 8px !important;
            padding: 6px 13px !important;
            margin: 0 0 0 8px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            border: 1px solid #cdd5dfff !important;
            color: #64748b !important;
            background-color: #ffffff !important;
            box-shadow: none !important;
            transition: all 0.15s ease;
            display: inline-flex !important;
            align-items: center !important;
            cursor: pointer;
        }
        .btn-toggle-col-filter:hover {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }
        .btn-toggle-col-filter.is-open {
            border-color: #3b82f6 !important;
            background-color: #eff6ff !important;
            color: #2563eb !important;
        }
        .btn-toggle-col-filter.has-filter {
            border-color: #93c5fd !important;
            background-color: #eff6ff !important;
            color: #1d4ed8 !important;
        }

        /* กล่องตัวกรองคอลัมน์ด้านล่าง (Column Filter Panel Box) */
        .column-filter-box {
            display: none;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 14px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
        }
        .column-filter-box .form-check-input {
            cursor: pointer;
            width: 16px;
            height: 16px;
            margin-top: 0 !important;
        }
        .column-filter-box .col-check-item {
            padding: 5px 12px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .column-filter-box .col-check-item:hover {
            border-color: #3b82f6;
            background-color: #f0f7ff;
        }
        .column-filter-box .col-check-item.active {
            border-color: #3b82f6;
            background-color: #eff6ff;
            color: #1d4ed8;
            font-weight: 500;
        }

        /* สไตล์สำหรับจัดแถบเครื่องมือตัวกรองและตารางให้อยู่ในแถวเดียวกัน (Single-Row Unified Toolbar) */
        .table-custom-toolbar {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 10px !important;
            margin-bottom: 1rem !important;
        }
        .table-custom-toolbar > .toolbar-left {
            display: flex !important;
            align-items: center !important;
            flex: 0 0 auto !important;
        }
        .table-custom-toolbar > .toolbar-right {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 8px !important;
            flex: 1 1 auto !important;
            margin-left: auto !important;
        }

        /* ชุดตัวกรอง: ขนาดพอดีตัวหนังสือ (Auto-fit) แถวเดียวไม่ตัดบรรทัด (nowrap) */
        .filter-input-group {
            width: auto !important;
            min-width: max-content !important;
            display: inline-flex !important;
            align-items: stretch !important;
            vertical-align: middle;
            border-radius: 8px !important;
            transition: all 0.2s ease;
        }
        .filter-input-group .input-group-text {
            border: 1px solid #cbd5e1 !important;
            border-right: none !important;
            border-radius: 8px 0 0 8px !important;
            font-size: 13px !important;
            background-color: #f8fafc !important;
            padding: 0 11px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex: 0 0 auto !important;
        }
        .filter-input-group .custom-select-wrapper {
            width: auto !important;
            flex: 0 0 auto !important;
        }
        .filter-input-group .custom-select-trigger {
            height: 38px !important;
            width: auto !important;
            min-width: max-content !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            border: 1px solid #cbd5e1 !important;
            border-left: none !important;
            border-radius: 0 8px 8px 0 !important;
            color: #334155 !important;
            padding: 0 12px 0 8px !important;
            gap: 8px !important;
        }
        .filter-input-group:hover .input-group-text,
        .filter-input-group:hover .custom-select-trigger {
            border-color: #94a3b8 !important;
        }
        .filter-input-group:focus-within,
        .filter-input-group:has(.custom-select-wrapper.open) {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18) !important;
        }
        .filter-input-group:focus-within .input-group-text,
        .filter-input-group:has(.custom-select-wrapper.open) .input-group-text,
        .filter-input-group:focus-within .custom-select-trigger,
        .filter-input-group:has(.custom-select-wrapper.open) .custom-select-trigger {
            border-color: #3b82f6 !important;
        }
        .filter-input-group:focus-within .input-group-text,
        .filter-input-group:has(.custom-select-wrapper.open) .input-group-text {
            background-color: #eff6ff !important;
        }
        /* ตัดเงาสีฟ้าของตัวลูกด้านในออก เพื่อไม่ให้ล้นทะลุรอยต่อใต้ไอคอนปฏิทิน */
        .filter-input-group .custom-select-trigger,
        .filter-input-group .custom-select-wrapper.open .custom-select-trigger,
        .filter-input-group .custom-select-trigger:focus {
            box-shadow: none !important;
            outline: none !important;
        }
        .filter-input-group .custom-select-trigger .current-text {
            overflow: visible !important;
            text-overflow: clip !important;
            white-space: nowrap !important;
        }
        .filter-input-group .custom-select-arrow {
            flex-shrink: 0 !important;
        }
        .filter-input-group .custom-select-menu {
            z-index: 1060 !important;
            min-width: 100% !important;
            width: max-content !important;
        }

        /* Responsive สำหรับหน้าจออุปกรณ์มือถือ (< 768px) และแท็บเล็ต (< 992px) */
        @media (max-width: 991.98px) {
            .dataTables_wrapper .dataTables_filter input {
                width: 220px !important;
                max-width: 100% !important;
            }
        }

        @media (max-width: 767.98px) {
            .table-custom-toolbar {
                flex-direction: column !important;
                align-items: stretch !important;
            }
            .table-custom-toolbar > .toolbar-left,
            .table-custom-toolbar > .toolbar-right {
                width: 100% !important;
                flex-direction: column !important;
                align-items: stretch !important;
            }
            .filter-input-group {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
            }
            .filter-input-group .custom-select-wrapper {
                flex: 1 1 auto !important;
                width: auto !important;
                min-width: 0 !important;
            }
            .filter-input-group .custom-select-trigger {
                width: 100% !important;
                min-width: 0 !important;
            }
            .filter-input-group .custom-select-trigger .current-text {
                min-width: 0 !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }
            .filter-input-group .custom-select-menu {
                width: 100% !important;
                min-width: 100% !important;
                max-width: calc(100vw - 24px) !important;
            }
            .dataTables_wrapper .dataTables_filter,
            .table-custom-toolbar .dataTables_filter {
                width: 100% !important;
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
                justify-content: flex-start !important;
                gap: 6px !important;
                text-align: left !important;
            }
            .dataTables_wrapper .dataTables_filter label,
            .table-custom-toolbar .dataTables_filter label {
                flex: 1 1 180px !important;
                width: auto !important;
                min-width: 0 !important;
                display: flex !important;
                align-items: center !important;
                margin: 0 !important;
            }
            .dataTables_wrapper .dataTables_filter input,
            .table-custom-toolbar .dataTables_filter input {
                width: 100% !important;
                margin-left: 0 !important;
                font-size: 16px !important;
            }
            .dataTables_wrapper .btn-toggle-col-filter,
            .dataTables_wrapper .btn-reset-filter {
                margin-left: 0 !important;
                flex-shrink: 0 !important;
                white-space: nowrap !important;
            }
            .dataTables_wrapper .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
                gap: 4px !important;
            }
            .dataTables_wrapper .paginate_button .page-link {
                padding: 6px 10px !important;
                margin: 0 !important;
            }
        }
    `;

    // ทำการแทรก Style เข้าไปในหน้าเว็บอัตโนมัติ
    $('<style>').text(datatableCustomStyles).appendTo('head');

    // 2. ระบบกรองคำค้นหาตามคอลัมน์ที่เลือกในกล่องตัวกรองสำหรับทุกตาราง
    $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex, rowData, counter) {
        const $wrapper = $(settings.nTable).closest('.dataTables_wrapper');
        const $filterBox = $wrapper.find('.column-filter-box');

        // ถ้าตารางนี้ไม่มีกล่องตัวกรองคอลัมน์ ให้ผ่านไปตามปกติ
        if ($filterBox.length === 0) return true;

        // รับค่าคำค้นหาจากช่องพิมพ์ค้นหา
        const $searchInput = $wrapper.find('.dataTables_filter input');
        const searchTerm = ($searchInput.val() || '').trim().toLowerCase();
        if (!searchTerm) return true; // หากไม่มีคำค้นหา ให้แสดงข้อมูลทุกแถว

        // ตรวจสอบว่าเลือก "เลือกทุกคอลัมน์" หรือไม่
        const isAll = $filterBox.find('.filter-col-all').is(':checked');
        if (isAll) return true;

        // อ่านรายการ Index ของคอลัมน์ที่ถูกติ๊กเลือกไว้
        const checkedCols = [];
        $filterBox.find('.filter-col-item:checked').each(function () {
            checkedCols.push(parseInt($(this).val()));
        });

        // หากผู้ใช้ไม่ได้ติ๊กเลือกคอลัมน์ใดเลย ให้ซ่อนแถว
        if (checkedCols.length === 0) return false;

        // ตรวจสอบว่าคำค้นหาปรากฏในคอลัมน์ใดคอลัมน์หนึ่งที่เลือกหรือไม่
        for (let i = 0; i < checkedCols.length; i++) {
            const colIdx = checkedCols[i];
            const cellValue = (searchData[colIdx] || '').toLowerCase();
            if (cellValue.includes(searchTerm)) {
                return true;
            }
        }

        return false;
    });

    // 3. เรียกใช้งานและตั้งค่า DataTable
    $('#Table, .dataTable').DataTable({

        // ภาษาไทย (กำหนดเอง ไม่ดึง CDN เพื่อแก้ปัญหาคำว่า to/of ปนมา)
        language: {
            info: "แสดงทั้งหมด _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "แสดงทั้งหมด 0 ถึง 0 จาก 0 รายการ",
            infoFiltered: "(ค้นหาจากทั้งหมด _MAX_ รายการ)",
            emptyTable: `
                <div class="empty-state-container">
                    <div class="empty-state-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="fw-semibold" style="color: #334155; font-size: 14.5px;">ยังไม่มีข้อมูลในตาราง</div>

                </div>
            `,
            zeroRecords: `
                <div class="empty-state-container">
                    <div class="empty-state-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="fw-semibold" style="color: #334155; font-size: 14.5px;">ไม่พบข้อมูลที่ตรงกับการค้นหา</div>
                    <div class="text-muted small mt-1">ลองตรวจสอบคำสะกด หรือกดปุ่ม "คืนค่ารายการ" เพื่อล้างการค้นหา</div>
                </div>
            `,
            lengthMenu: "แสดง _MENU_ แถว",
            search: "ค้นหา:",
            searchPlaceholder: "พิมพ์เพื่อค้นหา...",
            paginate: {
                previous: '<i class="fas fa-chevron-left me-1"></i> ก่อนหน้า',
                next: 'ถัดไป <i class="fas fa-chevron-right ms-1"></i>',
                first: "หน้าแรก",
                last: "หน้าสุดท้าย"
            }
        },

        // จัดแจงตำแหน่งแต่ละส่วนด้วยระบบ Grid ของ Bootstrap
        dom:
            "<'row mb-3 gy-2 align-items-center'" +
            "<'col-sm-12 col-md-6'l>" +        // บนซ้าย: ตัวเลือกจำนวนแถว (Length)
            "<'col-sm-12 col-md-6 text-md-end'f>" + // บนขวา: ช่องค้นหา (Filter/Search)
            ">" +
            "<'row'" +
            "<'col-sm-12 table-responsive'tr>" + // กลาง: ตัวตาราง (Table เลื่อนแนวนอนเฉพาะตัวตาราง)
            ">" +
            "<'row mt-3 gy-2 align-items-center'" +
            "<'col-sm-12 col-md-5 text-center text-md-start'i>" + // ล่างซ้าย: ข้อความข้อมูลจำนวนแถว (Info)
            "<'col-sm-12 col-md-7 d-flex justify-content-center justify-content-md-end'p>" + // ล่างขวา: ปุ่มเปลี่ยนหน้า (Pagination)
            ">",

        pageLength: 20,                 // จำนวนแถวเริ่มต้นต่อหน้า
        lengthMenu: [20, 25, 30, 50, 75, 100, 150],   // ตัวเลือก dropdown จำนวนแถว
        searching: true,                // ✅ เปิดระบบค้นหา
        ordering: true,                 // ✅ เปิดระบบเรียงลำดับ
        order: [[0, 'asc']],            // เรียงคอลัมน์แรก (ลำดับ) จากน้อยไปมาก
        paging: true,                   // แบ่งหน้า (Pagination)
        info: true,                     // แสดงข้อความ "แสดง 1 ถึง 10 จากทั้งหมด 50 รายการ"
        responsive: true,               // รองรับหน้าจอมือถือ
        autoWidth: false,               // ปิดคำนวณความกว้างอัตโนมัติ

        columnDefs: [
            // ปิดการเรียงลำดับที่คอลัมน์สุดท้าย (ปุ่มแก้ไข/ลบ)
            { targets: -1, orderable: false },
        ],

        // สร้างปุ่ม 'กรองคอลัมน์' กล่องตัวกรอง และปุ่ม 'คืนค่ารายการ'
        initComplete: function () {
            const api = this.api();
            const $wrapper = $(api.table().container());
            $wrapper.parent('.table-responsive').css('overflow', 'visible');
            const $filter = $wrapper.find('.dataTables_filter');
            const $tableNode = $(api.table().node());

            // 1. ดึงรายชื่อคอลัมน์ในตาราง
            const columnsList = [];
            api.columns().every(function (idx) {
                const headerText = $(this.header()).text().trim();
                // ข้ามคอลัมน์ที่ไม่มีข้อความ หรือเป็นคอลัมน์ปุ่มจัดการ/แก้ไข/ลบ
                if (!headerText || headerText === '#' || headerText === 'จัดการ' || headerText.includes('แก้ไข') || headerText.includes('ลบ') || $(this.header()).hasClass('no-filter')) {
                    return;
                }
                columnsList.push({ index: idx, title: headerText });
            });

            // 2. สร้างปุ่ม 'กรองคอลัมน์' และกล่องตัวกรองด้านล่างให้กดติ๊ก
            let $filterBox = null;
            let $btnFilter = null;
            if (columnsList.length > 0 && $filter.find('.btn-toggle-col-filter').length === 0) {
                // สร้างปุ่มกรองคอลัมน์
                $btnFilter = $(`
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-toggle-col-filter" title="คลิกเพื่อเปิดกล่องเลือกคอลัมน์ที่จะค้นหา">
                        <i class="fas fa-filter me-1"></i> <span class="filter-btn-text">กรองคอลัมน์</span>
                    </button>
                `);

                // สร้างกล่องตัวกรองด้านล่างพร้อม Checkbox สำหรับกดติ๊ก (เริ่มต้นติ๊กเฉพาะ 'เลือกทุกคอลัมน์' ส่วนคอลัมน์ย่อยไม่ต้องติ๊ก)
                let itemsHtml = '';
                columnsList.forEach(col => {
                    itemsHtml += `
                        <label class="col-check-item d-inline-flex align-items-center gap-2 mb-0">
                            <input type="checkbox" class="form-check-input filter-col-item" value="${col.index}">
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

                // วางปุ่มในแถบเครื่องมือ
                $filter.append($btnFilter);

                // วางกล่องตัวกรองไว้ใต้แถวค้นหา (ก่อนตาราง)
                const $tableParentRow = $tableNode.closest('.row');
                if ($tableParentRow.length > 0) {
                    $filterBox.insertBefore($tableParentRow);
                } else {
                    $filterBox.insertBefore($tableNode.parent());
                }

                // ฟังก์ชันอัปเดตสถานะปุ่มกรอง (ไม่แสดงตัวเลขนับจำนวน ตามที่ต้องการ)
                const updateButtonStatus = () => {
                    const isAll = $filterBox.find('.filter-col-all').is(':checked');
                    const checkedCount = $filterBox.find('.filter-col-item:checked').length;

                    if (isAll || checkedCount === 0) {
                        $btnFilter.removeClass('has-filter');
                    } else {
                        $btnFilter.addClass('has-filter');
                    }
                };

                // เมื่อคลิกปุ่ม 'กรองคอลัมน์' ให้เปิด/ปิดกล่องด้านล่าง
                $btnFilter.on('click', function () {
                    $(this).toggleClass('is-open');
                    $filterBox.stop(true, true).slideToggle(200);
                });

                // เมื่อติ๊ก 'เลือกทุกคอลัมน์'
                $filterBox.on('change', '.filter-col-all', function () {
                    const isChecked = $(this).is(':checked');
                    if (isChecked) {
                        // ปลดติ๊กคอลัมน์ย่อยทั้งหมดออก
                        $filterBox.find('.filter-col-item').prop('checked', false);
                        $filterBox.find('.col-check-item').removeClass('active');
                    } else {
                        // ถ้าผู้ใช้ปลดเลือกทุกคอลัมน์ ให้ติ๊กกลับมาถ้ายังไม่มีอันไหนถูกเลือก
                        if ($filterBox.find('.filter-col-item:checked').length === 0) {
                            $(this).prop('checked', true);
                        }
                    }
                    updateButtonStatus();
                    api.draw();
                });

                // เมื่อติ๊กเลือกคอลัมน์ใดๆ
                $filterBox.on('change', '.filter-col-item', function () {
                    const $item = $(this).closest('.col-check-item');
                    $item.toggleClass('active', $(this).is(':checked'));

                    const checkedCount = $filterBox.find('.filter-col-item:checked').length;
                    if (checkedCount > 0) {
                        // เมื่อมีคอลัมน์ใดคอลัมน์หนึ่งถูกเลือก ให้ปลด 'เลือกทุกคอลัมน์' ออก
                        $filterBox.find('.filter-col-all').prop('checked', false);
                    } else {
                        // ถ้าผู้ใช้ปลดติ๊กออกหมด ให้กลับมาติ๊ก 'เลือกทุกคอลัมน์' อัตโนมัติ
                        $filterBox.find('.filter-col-all').prop('checked', true);
                    }

                    updateButtonStatus();
                    api.draw();
                });
            }

            // 3. ตรวจสอบและสร้างปุ่ม 'คืนค่ารายการ'
            if ($filter.find('.btn-reset-filter').length === 0) {
                const $resetBtn = $(
                    '<button type="button" class="btn btn-outline-secondary btn-sm btn-reset-filter" title="ล้างการค้นหาและคืนค่าตารางเดิม">' +
                        '<i class="fas fa-rotate-left"></i>' +
                    '</button>'
                );

                $filter.append($resetBtn);

                // เมื่อคลิกปุ่ม ให้ล้างคำค้นหาและคืนค่าตารางกลับสู่สภาพเดิม
                $resetBtn.on('click', function () {
                    $filter.find('input').val(''); // ล้างข้อความในช่องพิมพ์
                    if ($filterBox) {
                        $filterBox.find('.filter-col-all').prop('checked', true);
                        $filterBox.find('.filter-col-item').prop('checked', false);
                        $filterBox.find('.col-check-item').removeClass('active');
                        $btnFilter.removeClass('has-filter is-open');
                        $filterBox.slideUp(200);
                    }
                    api.search('').order([[0, 'asc']]).draw(); // คืนค่าการค้นหาและเรียงลำดับ
                });
            }

            // 4. แปลงตัวเลือกแสดงจำนวนแถว (Length Menu) ให้เป็น custom-select-smooth
            const $length = $wrapper.find('.dataTables_length');
            const $label = $length.find('label');
            if ($label.length > 0) {
                // แทนที่ <label> ด้วย <div> เพื่อป้องกันไม่ให้เบราว์เซอร์ส่ง Click Event ซ้ำซ้อนไปยัง document จนทำให้ Dropdown ปิดตัวเองทันที
                const $divLabel = $('<div class="dataTables_length_label d-inline-flex align-items-center"></div>');
                $divLabel.append($label.contents());
                $label.replaceWith($divLabel);
            }

            const $lengthSelect = $length.find('select');
            if ($lengthSelect.length > 0) {
                $lengthSelect.addClass('custom-select-smooth');
                const applyLengthCustomSelect = function () {
                    if (window.initCustomSelectSmooth) {
                        window.initCustomSelectSmooth($length);
                    } else {
                        setTimeout(applyLengthCustomSelect, 50);
                    }
                };
                applyLengthCustomSelect();
            }
        }

    });

    // ==========================================================
    // ฟังก์ชันสากลสำหรับจัด Toolbar ของ DataTables ให้อยู่ในแถวเดียว (Single-Row Unified Toolbar)
    // สามารถเรียกใช้จากหน้าใดก็ได้: window.setupSingleRowToolbar('tableId', 'filtersContainerId')
    // ==========================================================
    window.setupSingleRowToolbar = function (tableId, filterContainerId) {
        const $wrapper = $('#' + tableId + '_wrapper');
        if ($wrapper.length === 0) return false;

        const $topRow = $wrapper.find('> .row:first-child');
        if ($topRow.length === 0 || $topRow.hasClass('table-custom-toolbar')) return true;

        const $colLeft = $topRow.find('> div:first-child');
        const $colRight = $topRow.find('> div:last-child');
        const $filters = $('#' + filterContainerId);

        if ($colLeft.length === 0 || $colRight.length === 0 || $filters.length === 0) return false;

        // แปลง topRow ให้เป็น Flex Toolbar แถวเดียว
        $topRow.removeClass('row mb-3 align-items-center').addClass('table-custom-toolbar');
        $colLeft.removeClass('col-sm-12 col-md-6').addClass('toolbar-left');
        $colRight.removeClass('col-sm-12 col-md-6 text-end').addClass('toolbar-right');

        // นำตัวกรอง ย้ายไปไว้ฝั่งขวา (toolbar-right) อยู่หน้าช่องค้นหา
        $filters.children().insertBefore($colRight.find('.dataTables_filter'));
        $filters.remove();

        // ให้ custom-select-smooth เริ่มต้นทำงานกับตัวกรองบนหัวตาราง
        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth('#' + tableId + '_wrapper');
        }

        return true;
    };
});