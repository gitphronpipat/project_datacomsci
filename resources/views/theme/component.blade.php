    @php
        $isMinimal = !empty($minimal);
        $loadBootstrapJs = !$isMinimal || !empty($needBootstrapJs);
        $loadBootstrapIcons = !$isMinimal || !empty($needBootstrapIcons);
        $loadCustomSelect = !$isMinimal || !empty($needCustomSelect);
        $loadEyepass = !$isMinimal || ($needEyepass ?? true);
    @endphp

    {{-- Preconnect ไปยัง CDN หลักเพื่อลดความหน่วงบนเครือข่ายมือถือ --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    {{-- ฟอนต์ Sarabun --}}
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    {{-- Font Awesome 6 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @if ($loadBootstrapIcons)
        {{-- Bootstrap Icons --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    @endif
    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    {{-- iziToast CSS สำหรับแจ้งเตือนมุมจอ (notify.blade.php) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/izitoast@1.4.0/dist/css/iziToast.min.css">

    @if (!$isMinimal)
        {{-- DataTables + Bootstrap5 CSS --}}
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

        {{-- jQuery (ต้องมาก่อน Bootstrap JS และ DataTables) --}}
        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        {{-- Bootstrap 5 JS --}}
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
        {{-- DataTables JS --}}
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        {{-- DataTables + Bootstrap5 JS --}}
        <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

        {{-- Cropper.js สำหรับตัดรูปโปรไฟล์ (Image Crop) --}}
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>

        {{-- iziToast JS --}}
        <script src="https://cdn.jsdelivr.net/npm/izitoast@1.4.0/dist/js/iziToast.min.js"></script>

        {{-- Script ของระบบ (แยกตามโมดูลอย่างเป็นระเบียบ) --}}
        <script src="{{ asset('js/table.js') }}"></script>
        <script src="{{ asset('js/deleteinfotable.js') }}"></script>
        <script src="{{ asset('js/cropper.js') }}"></script>
        <script src="{{ asset('js/custom_select.js') }}"></script>
        <script src="{{ asset('js/eyepass.js') }}"></script>
        <script src="{{ asset('js/steppage.js') }}"></script>
    @else
        {{-- โหมดเบาสำหรับหน้า Auth และหน้าแรก (Guest) เพื่อลดสคริปต์บล็อกการแสดงผลบนมือถือ --}}
        @if ($loadCustomSelect)
            <script src="https://code.jquery.com/jquery-3.7.0.min.js" defer></script>
            <script src="{{ asset('js/custom_select.js') }}" defer></script>
        @endif
        @if ($loadBootstrapJs)
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" defer></script>
        @endif
        <script src="https://cdn.jsdelivr.net/npm/izitoast@1.4.0/dist/js/iziToast.min.js" defer></script>
        @if ($loadEyepass)
            <script src="{{ asset('js/eyepass.js') }}" defer></script>
        @endif
    @endif


    <style>
        /* =========================================================
           ระบบสลับ Step / Tabs (steppage.js) - สไตล์ Underline ตามภาพตัวอย่าง
           ========================================================= */
        .step-tabs {
            display: flex;
            align-items: center;
            border-bottom: 1.5px solid #e2e8f0;
            gap: 0.25rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0;
            overflow-x: auto;
            overflow-y: hidden !important;
            white-space: nowrap;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .step-tabs::-webkit-scrollbar {
            display: none;
        }

        .step-tabs .step-btn {
            position: relative;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 15px;
            font-weight: 500;
            padding: 0.5rem 0.85rem 0.75rem 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border-bottom: 3px solid transparent;
            margin-bottom: -1.5px;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
            white-space: nowrap;
            text-decoration: none;
        }

        .step-tabs .step-btn:hover {
            color: #1e293b;
        }

        .step-tabs .step-btn.active {
            color: #1a56db;
            font-weight: 600;
            border-bottom: 3px solid #1a56db;
            background: transparent;
            box-shadow: none;
        }

        .step-tabs .tab-divider {
            color: #cbd5e1;
            font-size: 16px;
            user-select: none;
            margin: 0 0.5rem 0.4rem 0.5rem;
        }

        .step-pane {
            display: none;
        }

        .step-pane.active {
            display: block;
        }

        /* =========================================================
           1. โครงสร้างพื้นฐานของหน้าเว็บ (Base Layout & Typography)
           ========================================================= */
        /* ป้องกันหน้าเว็บเลื่อนแนวนอนโดยไม่ทำลาย sticky-top บน Navbar */
        html, body {
            overflow-x: clip;
        }

        /* ตัวครอบหลักของทั้งเว็บ: ฟอนต์ Sarabun, สีตัวหนังสือหลัก, สีพื้นหลังเว็บ และระยะห่างบรรทัด */
        body {
            font-family: 'Sarabun', sans-serif;
            color: #05173f;
            background-color: #f7fafc;
            font-size: 16px;
            line-height: 1.5;
            letter-spacing: 0.3px;
        }

        /* ขนาดและความหนาของหัวข้อระดับต่างๆ (H1 - H6) */
        h1 {
            font-size: 2rem;
            font-weight: 700;
        }

        h2 {
            font-size: 1.75rem;
            font-weight: 600;
        }

        h3 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        h4 {
            font-size: 1.25rem;
            font-weight: 500;
        }

        h5 {
            font-size: 1rem;
            font-weight: 500;
        }

        h6 {
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* =========================================================
           2. พื้นที่เนื้อหาหลัก (Main Content Area) & Responsive
           ========================================================= */
        /* ขยับพื้นที่เนื้อหาหลักไปทางขวา 240px เพื่อหลบแถบเมนูด้านซ้าย (Sidebar) */
        #main {
            margin-left: 240px;
            padding: 1.5rem;
            transition: margin-left 0.25s ease;
        }

        @media (min-width: 992px) {
            body.sidebar-collapsed #main {
                margin-left: 65px;
            }
        }

        /* =========================================================
           3. กล่องการ์ดเนื้อหา (Card Container)
           ========================================================= */
        /* กล่องการ์ดสีขาวสำหรับครอบส่วนเนื้อหา: มุมโค้งมน 12px, มีเงาตกกระทบจางๆ */
        .page-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.07);
            padding: 1.5rem 2rem;
        }

        /* ปรับแต่งสำหรับหน้าจอมือถือและแท็บเล็ต (กว้างไม่เกิน 991.98px) */
        @media (max-width: 991.98px) {
            #main {
                margin-left: 0 !important;
                padding: 1rem;
            }

            .page-card {
                padding: 1rem;
                border-radius: 10px;
            }
        }

        @media (max-width: 768px) {
            body {
                font-size: 15px;
            }
        }

        @media (max-width: 575.98px) {
            #main {
                padding: 0.75rem;
            }

            .page-card {
                padding: 0.85rem;
            }
        }

        /* =========================================================
           4. ส่วนประกอบของฟอร์มกรอกข้อมูล (Form Controls)
           ========================================================= */
        /* ป้ายชื่อหัวข้อช่องกรอก (Label เช่น ชื่อ-นามสกุล, อีเมล, รหัสผ่าน) */
        .form-label {
            color: #000000 !important;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 0.4rem;
        }

        /* =========================================================
           5. คลาสสีข้อความพิเศษ (Color Utilities)
           ========================================================= */
        /* สีข้อความเน้นสำคัญหลัก (เช่น หัวข้อย่อยข้อมูลส่วนตัว, บัญชีผู้ใช้) */
        .text-primary {
            color: #000000 !important;
        }

        /* สีข้อความรอง / ข้อความจาง (เช่น คำอธิบายย่อยใต้หัวข้อหน้า) */
        .text-muted {
            color: #16248c !important;
        }

        /* หน่วยตัวเลขบนการ์ดสรุปสถิติ (คน / กลุ่ม / เล่ม / ปี พ.ศ.) สีเทาตามธีม #64748b */
        .stat-card-unit {
            color: #64748b !important;
            font-weight: 400 !important;
            letter-spacing: 0;
        }

        /* ข้อความตัวอย่างในช่องพิมพ์ (Placeholder) ทุกช่อง */
        .form-control::placeholder {
            color: #b6ccd0 !important;
            /* 👈 ใส่โค้ดสีที่ต้องการ เช่น เทานวลสบายตา */
            opacity: 1 !important;
            /* 👈 สำคัญมาก: ต้องใส่ 1 เพื่อไม่ให้เบราว์เซอร์ปรับสีจางลงเอง */
        }


        .btn-link {
            color: #f8d6e4;
        }

        .navbar-brand {
            color: #b8b6a3;
            /* เปลี่ยนสีชื่อแบรนด์ */
            font-weight: 700;
            /* ปรับให้หนาขึ้น */
        }

        .navbar-brand:hover {
            color: #4a5d23;
            /* สีตอนเอาเมาส์ชี้ */
        }

        /* =========================================================
           6. ปุ่มกดรูปแบบต่างๆ (Buttons)
           ========================================================= */
        /* ปุ่มหลัก (Primary Button เช่น ปุ่ม 'เพิ่มข้อมูล' สีเขียวเข้ม) */
        .btn-primary {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #fff;
            border-radius: 8px;
        }

        /* สีปุ่มหลักเมื่อเอาเมาส์ไปชี้ (Hover) */
        .btn-primary:hover {
            background-color: #1f55c9 !important;
            border-color: #1f55c9 !important;
            color: #fff;
        }

        /* ปุ่มบันทึกข้อมูลสำเร็จ (Success Button เช่น ปุ่ม 'บันทึกข้อมูล') */
        .btn-success {
            background-color: #198754;
            border-color: #198754;
            border-radius: 8px;
        }

        /* สีปุ่มสำเร็จเมื่อเอาเมาส์ไปชี้ (Hover) */
        .btn-success:hover {
            background-color: #136840;
            border-color: #136840;

        }

        /* ปุ่มสีสว่าง (Light Button เช่น ปุ่ม 'ยกเลิก') */
        /* .btn-light {
            border-color: #f30505;
            border-radius: 8px;
        } */

        /* ปุ่มขอบบางสีเทา (Outline Button เช่น ปุ่ม 'กลับหน้ารายการ', ปุ่มรูปลูกตาดูรหัสผ่าน) */
        .btn-outline-secondary {
            color: #475569;
            border-color: #cbd5e1;
        }

        /* สีปุ่มขอบบางเมื่อเอาเมาส์ไปชี้ (Hover) */
        .btn-outline-secondary:hover {
            color: #fff;
        }

        /* ปุ่มแก้ไขสีส้ม/เหลืองเฉพาะในตาราง (พื้นขาว ขอบส้ม ไอคอนส้ม แบบเดียวกับปุ่มลบสีแดง) */
        .table .btn-warning {
            background-color: #ffffff !important;        /* พื้นหลังสีขาว */
            width: 32px !important;                      /* กำหนดขนาดปุ่มเท่ากับปุ่มแดง */
            height: 32px !important;
            padding: 0 !important;
            border-radius: 6px !important;               /* ขอบมน 6px */
            border: 1.5px solid #f59e0b !important;      /* เส้นขอบสีส้ม */
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transition: all 0.2s ease !important;
        }

        /* สีของไอคอนดินสอด้านในเป็นสีส้มเฉพาะในตาราง */
        .table .btn-warning i {
            color: #f59e0b !important;
            font-size: 13.5px !important;
            margin: 0 !important;
            transition: color 0.2s ease !important;
        }

        /* เมื่อเอาเมาส์ชี้ (Hover) จะเปลี่ยนเป็นพื้นส้ม ไอคอนขาว */
        .table .btn-warning:hover {
            background-color: #f59e0b !important;
            border-color: #f59e0b !important;
        }

        .table .btn-warning:hover i {
            color: #ffffff !important;
        }

        /*
        |--------------------------------------------------------------------------
        | [บล็อกสไตล์: ปุ่มสวมสิทธิ์/เข้าสู่ระบบสีฟ้าเฉพาะในตาราง]
        |--------------------------------------------------------------------------
        | • ทำงาน: สไตล์แบบ Minimalist พื้นหลังขาว ขอบฟ้า ไอคอนฟ้า ขนาด 32x32px
        |         ให้มีสไตล์เข้าชุดกับปุ่มแก้ไขสีส้ม (.btn-warning) และปุ่มลบสีแดง (.btn-danger)
        | • Hover: เมื่อชี้เมาส์ จะเปลี่ยนเป็นพื้นฟ้า ไอคอนขาว สวยงามกลมกลืนกัน
        */
        .table .btn-tranfrom,
        .table .btn-transform,
        .table .btn-info {
            background-color: #ffffff !important;        /* พื้นหลังสีขาว */
            width: 32px !important;                      /* กำหนดขนาดปุ่มเท่ากับปุ่มส้ม/แดง */
            height: 32px !important;
            padding: 0 !important;
            border-radius: 6px !important;               /* ขอบมน 6px */
            border: 1.5px solid #0284c7 !important;      /* เส้นขอบสีฟ้าเข้ม Sky Blue */
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transition: all 0.2s ease !important;
        }

        /* สีของไอคอนด้านในเป็นสีฟ้าเฉพาะในตาราง */
        .table .btn-tranfrom i,
        .table .btn-transform i,
        .table .btn-info i {
            color: #0284c7 !important;
            font-size: 13.5px !important;
            margin: 0 !important;
            transition: color 0.2s ease !important;
        }

        /* เมื่อเอาเมาส์ชี้ (Hover) จะเปลี่ยนเป็นพื้นฟ้า ไอคอนขาว */
        .table .btn-tranfrom:hover,
        .table .btn-transform:hover,
        .table .btn-info:hover {
            background-color: #0284c7 !important;
            border-color: #0284c7 !important;
        }

        .table .btn-tranfrom:hover i,
        .table .btn-transform:hover i,
        .table .btn-info:hover i {
            color: #ffffff !important;
        }


        /* .btn-danger {
           
        }

        .btn-danger i {

        }

        .btn-danger:hover {

        }

        .btn-danger:hover i {

        } */

        .table .btn-danger {
            background-color: #ffffff !important;
            width: 32px !important;
            height: 32px !important;
            padding: 0 !important;
            border-radius: 6px !important;
            border: 1.5px solid #ef4444 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transition: all 0.2s ease !important;
        }

        /* สีปุ่มลบเมื่อเอาเมาส์ไปชี้ (Hover เปลี่ยนเป็นพื้นแดงตัวหนังสือขาว) */

        .table .btn-danger i {
            color: #ef4444 !important;
            font-size: 13.5px !important;
            margin: 0 !important;
            transition: color 0.2s ease !important;
        }

        .table .btn-danger:hover {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
        }

        .table .btn-danger:hover i {
            color: #ffffff !important;
        }


        .bg-primary {
            color: black !important;
            background-color: #08f376 !important;
            min-height: 25px !important;
            font-size: 12px;
        }

        .btn-group {
            display: inline-flex !important;
            gap: 6px !important;
            box-shadow: none !important;
        }

        .btn-outline-danger {
            background-color: #ffffff !important;
            border: 1.5px solid #ef4444 !important;
            color: #dc2626 !important;
            font-weight: 500 !important;
            font-size: 13px !important;
            border-radius: 6px !important;
            padding: 0.28rem 0.75rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 5px !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transform: none !important;
            transition: background-color 0.15s ease, color 0.15s ease !important;
        }

        .btn-outline-danger i {
            color: #ef4444 !important;
            transition: color 0.15s ease !important;
        }

        .btn-outline-danger:hover {
            background-color: #ef4444 !important;
            border: 1.5px solid #ef4444 !important;
            color: #ffffff !important;
            transform: none !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
        }

        .btn-outline-danger:hover i {
            color: #ffffff !important;
        }

        .btn-outline-success {
            background-color: #ffffff !important;
            border: 1.5px solid #10b981 !important;
            color: #059669 !important;
            font-weight: 500 !important;
            font-size: 13px !important;
            border-radius: 6px !important;
            padding: 0.28rem 0.75rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 5px !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transform: none !important;
            transition: background-color 0.15s ease, color 0.15s ease !important;
        }

        .btn-outline-success i {
            color: #10b981 !important;
            transition: color 0.15s ease !important;
        }


        .btn-outline-success:hover {
            background-color: #10b981 !important;
            border: 1.5px solid #10b981 !important;
            color: #ffffff !important;
            transform: none !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
        }

        .btn-outline-success:hover i {
            color: #ffffff !important;
        }


        .btn-back-page {
            color: #ffffff !important;
            background: #5b6e75 !important;
            border-color: #5b6e75 !important;
            text-align: center !important;
            min-width: 110px;
            width: auto !important;
            padding: 8px 14px !important;
            min-height: 40px !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-back-page:hover {
            color: #ffffff !important;
            background: #425156 !important;
            border-color: #425156 !important;

        }

        
        /* แถวตารางที่ปิดใช้งาน (Inactive Row) ปรับสีจางลง พร้อมเอฟเฟกต์ชี้เมาส์ */
        .table-row-inactive {
            opacity: 0.55;
            background-color: #f8fafc !important;
            transition: all 0.2s ease;
        }

        .table-row-inactive:hover {
            opacity: 0.9;
            background-color: #f1f5f9 !important;
        }

        .table-row-inactive td {
            color: #64748b !important;
        }
        /* 1. หัวข้อหลักและคำอธิบายใต้หัวข้อหน้า (.page-heading h3 / p) ใช้เป็นมาตรฐานทุกหน้า */
        .page-heading h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #0f172a;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }
        .page-heading p {
            color: #71717a !important;
            font-size: 13.5px !important;
        }

        /* 2. หัวข้อหมวดหมู่ในฟอร์ม: ตัวหนังสือดำเข้ม ไอคอนสีเทา เส้นคั่นสีเทาอ่อน */
        h5.text-primary {
            color: #18181b !important;
            border-bottom: 1.5px solid #e4e4e7 !important;
        }
        h5.text-primary i {
            color: #71717a !important;
        }

        /* 3. ป้ายชื่อช่องกรอก (Label): สีดำคมชัด คลีนตา */
        .form-label {
            color: #18181b !important;
        }

        /* 4. ข้อความแนะนำใต้ช่อง และตัวเลขนับตัวอักษร: สีเทา Zinc นุ่มตา */
        .form-text,
        .form-text.text-muted {
            color: #71717a !important;
        }

        /* 5. ขอบปุ่มลูกตา: สีเทาอ่อนเดียวกับกล่อง Input (#dee2e6) */
        .input-group .btn-outline-secondary {
            border-color: #dee2e6 !important;
            color: #71717a !important;
        }
        .input-group .btn-outline-secondary:hover {
            background-color: #f8fafc !important;
            border-color: #dee2e6 !important;
            color: #18181b !important;
        }

        /* 6. ปุ่มกล้องถ่ายรูป: สีเทาเข้ม Charcoal พร้อมขอบขาวตัดกับวงกลม */
        #btnTriggerUpload {
            background-color: #18181b !important;
            border: 2px solid #ffffff !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15) !important;
            transition: all 0.2s ease !important;
        }
        #btnTriggerUpload:hover {
            background-color: #27272a !important;
            transform: none !important;
        }
        /* 7. แถบท้ายการ์ด: ปรับเป็นสีขาวล้วน กลืนเป็นเนื้อเดียวกับการ์ดทุกหน้า */
        .card-footer,
        .card-footer.bg-light {
            background-color: #ffffff !important;
            border-top: none !important; /* ตัดเส้นขอบเทาบางๆ ด้านบนออก ให้เนียนสนิท */
        }


    </style>

    <style>
        tbody td strong {
            color: #09090b !important;
            font-weight: 600 !important;
            font-size: 14px !important;
        }

        table code {
            background-color: transparent !important;
            color: #18181b !important;
            font-family: inherit !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            padding: 0 !important;
        }

        table .text-muted {
            color: #18181b !important;
        }
        table td .fa-envelope,
        table td .fa-phone {
            color: #71717a !important;
            width: 14px !important;
        }

        /* 5. โครงสร้างและสีตาราง: Pure White Minimalist */
        table.table-bordered th,
        table.table-bordered td,
        table.table-bordered {
            border-color: #e4e4e7 !important;
        }
        table thead.table-light,
        table thead.table-light tr,
        table thead.table-light th {
            background-color: #f9fafb !important;
            box-shadow: inset 0 0 0 9999px #f9fafb !important;
            border-color: #e4e4e7 !important;
            color: #374151 !important;
            font-size: 13px !important;
            font-weight: 600 !important;
        }
        table.table-striped > tbody > tr > *,
        table tbody tr > * {
            background-color: #ffffff !important;
            box-shadow: inset 0 0 0 9999px #ffffff !important;
        }
        table.table-hover > tbody > tr:hover > * {
            background-color: #f4f4f5 !important;
            box-shadow: inset 0 0 0 9999px #f4f4f5 !important;
            transition: background-color 0.15s ease !important;
        }
    </style>

    <style>
        /* =========================================================
           แนวทางที่ 2: Modern Smooth Custom Select Dropdown
           ========================================================= */
        .custom-select-wrapper {
            position: relative;
            user-select: none;
            width: 100%;
        }

        /* กล่องปุ่มกดเลือกภายนอก (Trigger) */
        .custom-select-trigger {
            background-color: #ffffff;
            border: 1.5px solid #dee2e6;
            border-radius: 8px;
            padding: 0.55rem 0.95rem;
            cursor: pointer;
            font-size: 15px;
            color: #212529;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* เอฟเฟกต์ตอนนำเมาส์ไปชี้กล่อง (Hover) */
        .custom-select-trigger:hover {
            border-color: #a1a1aa;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        /* เมื่อเปิดเมนูกางออกมา หรือตอนคลิกเลือก: ขอบสีเทาเข้มสุภาพสไตล์มินิมอลคุมโทน */
        .custom-select-wrapper.open .custom-select-trigger,
        .custom-select-trigger:focus {
            border-color: #71717a;
            box-shadow: 0 0 0 3px rgba(113, 113, 122, 0.16);
            outline: 0;
        }

        /* ลูกศรชี้ลง หมุนกลับด้าน 180 องศาแบบสมูท */
        .custom-select-arrow {
            font-size: 12px;
            color: #71717a;
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .custom-select-wrapper.open .custom-select-arrow {
            transform: rotate(180deg);
            color: #18181b;
        }

        /* แผงตัวเลือกที่เลื่อนสไลด์ลงมา (Slide Down + Fade-in) */
        .custom-select-menu {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 10px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            z-index: 1060;
            overflow: hidden;
            padding: 4px;

            /* สถานะซ่อน: เลื่อนขึ้นเล็กน้อยและจางหาย */
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.98);
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            pointer-events: none;
        }

        /* รองรับการแสดงผลแผงตัวเลือกภายใน Modal ไม่ให้ถูกบดบัง */
        .modal .custom-select-menu {
            z-index: 100060 !important;
        }

        /* สถานะเปิด: สไลด์ลงมาพร้อมปรากฏอย่างนุ่มนวล สมูท 100% */
        .custom-select-wrapper.open .custom-select-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        /* แถบตัวเลือกแต่ละรายการ */
        .custom-select-option {
            padding: 8.5px 12px;
            font-size: 14.5px;
            color: #3f3f46;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        /* เมื่อนำเมาส์ชี้: ไฮไลต์สีเทาแท้ตระกูลเดียวกับตัวเลือก ไม่ติดฟ้า */
        .custom-select-option:hover {
            background-color: #f4f4f5;
            color: #09090b;
        }

        /* ตัวเลือกที่กำลังถูกเลือกอยู่ในปัจจุบัน (มินิมอลเทาแท้คุมโทนเดียวกัน 100%) */
        .custom-select-option.active {
            background-color: #ececed;
            color: #09090b;
            font-weight: 600;
        }

        /*
        |--------------------------------------------------------------------------
        | มาตรฐานชุดตัวกรอง Dropdown พร้อมไอคอนนำหน้า (.filter-input-group)
        |--------------------------------------------------------------------------
        | • สไตล์: กรอบมน 8px พื้นหลังขาว เส้นขอบเทาสุภาพ ไอคอนซ้ายและดรอปดาวน์เชื่อมต่อกันเนียนตา
        | • รองรับ: Desktop, iPad, มือถือ ทุกขนาดหน้าจอ
        */
        .filter-input-group {
            width: auto;
            min-width: max-content;
            display: inline-flex !important;
            align-items: stretch !important;
            vertical-align: middle;
            border-radius: 8px !important;
            transition: all 0.2s ease;
        }
        /* รองรับกรณีใช้งานแบบเต็มความกว้าง เช่น ภายใน Modal หรือ Form */
        .filter-input-group.w-100 {
            display: flex !important;
            width: 100% !important;
            min-width: 0 !important;
        }
        .filter-input-group.w-100 .custom-select-wrapper {
            flex: 1 1 auto !important;
            width: 100% !important;
        }
        .filter-input-group.w-100 .custom-select-trigger {
            width: 100% !important;
        }
        .filter-input-group.w-100 .custom-select-menu {
            width: 100% !important;
            min-width: 100% !important;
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
            background-color: #ffffff !important;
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
        @media (max-width: 768px) {
            .filter-input-group {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
            }
            .filter-input-group .custom-select-wrapper {
                width: auto !important;
                flex: 1 1 auto !important;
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
                max-width: 100% !important;
            }
        }

        /* เส้นแบ่งแนวตั้งสำหรับจอเดสก์ท็อป (Desktop vertical divider) */
        @media (min-width: 992px) {
            .border-end-lg {
                border-right: 1px solid #e4e4e7 !important;
            }
        }

        /* รายชื่อสมาชิกในกลุ่มโครงงาน (Unified Clean List) */
        .project-members-card {
            border: 1px solid #e4e4e7 !important;
            border-radius: 10px !important;
            background: #ffffff !important;
            overflow: hidden !important;
        }

        .project-members-card .project-member-row {
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.15s ease;
            padding: 0.55rem 0.85rem;
            background-color: #ffffff;
        }

        .project-members-card .project-member-row:last-child {
            border-bottom: none !important;
        }

        .project-members-card .project-member-row:hover {
            background-color: #f8fafc !important;
        }

        .btn-member-remove {
            background-color: #ffffff !important;
            border: 1.2px solid #ef4444 !important;
            color: #dc2626 !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            padding: 2px 8px !important;
            border-radius: 6px !important;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            cursor: pointer !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
        }

        .btn-member-remove i {
            color: #ef4444 !important;
            transition: color 0.15s ease !important;
        }

        .btn-member-remove:hover {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #ffffff !important;
        }

        .btn-member-remove:hover i {
            color: #ffffff !important;
        }

        /* ป้ายนับจำนวนสไตล์ Soft Pill มินิมอล ไร้ขอบ */
        .badge-soft-neutral {
            background-color: #f4f4f5 !important;
            color: #71717a !important;
            font-size: 11.5px !important;
            font-weight: 500 !important;
            padding: 3px 9px !important;
            border-radius: 9999px !important;
            border: none !important;
        }

        /* =========================================================
           สไตล์การ์ดสถิติคลีนระดับสากล (Minimalist Stat Cards)
           ========================================================= */
        .stat-card-clean {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03) !important;
            cursor: default;
        }
        .stat-card-clean .card-body {
            padding: 1rem 1.15rem !important;
        }
        .stat-card-title {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b !important;
            letter-spacing: 0.01em;
        }
        /* กล่องไอคอนมนสีพาสเทลอ่อน */
        .stat-icon-box {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .stat-icon-blue { background-color: #eff6ff; color: #2563eb; }
        .stat-icon-emerald { background-color: #f0fdf4; color: #16a34a; }
        .stat-icon-amber { background-color: #fffbeb; color: #d97706; }
        .stat-icon-sky { background-color: #f0f9ff; color: #0284c7; }

        /* ตัวเลขสถิติสีเข้มทรงพลัง คมชัด */
        .stat-metric-value {
            font-size: 1.55rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
            line-height: 1.25;
            margin-top: 0.35rem;
            margin-bottom: 0.15rem;
        }
        .stat-metric-subtext {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 0.65rem;
            line-height: 1.4;
        }
        .stat-footer-bar {
            padding-top: 0.65rem;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 5px;
        }
        .stat-footer-bar .badge,
        .badge[class*="stat-pill-"] {
            font-size: 0.72rem;
            font-weight: 500;
            padding: 0.35rem 0.55rem;
            border-radius: 6px;
            color: #334155 !important;
        }

        /* กริดป้ายสถานะมาตรฐานในการ์ดสถิติทุกหน้า (2 คอลัมน์เท่ากัน ชิดบน ชื่อซ้าย-เลขขวา ไม่ตัดคำชนตัวเลข) */
        .stat-badge-grid,
        .ov-badge-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
            width: 100%;
            padding-top: 0.65rem;
            margin-top: 0.5rem;
            border-top: 1px solid #f1f5f9;
        }
        .stat-badge-grid-1col {
            grid-template-columns: 1fr;
        }
        .stat-badge-grid-compact {
            padding-top: 0;
            margin-top: 0;
            border-top: 0;
        }
        .stat-badge-grid .badge,
        .ov-badge-grid .badge {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            width: 100%;
            padding: 5px 7px;
            font-size: 11px;
            font-weight: 500;
            line-height: 1.3;
            border-radius: 8px;
            text-align: left;
            white-space: normal;
            overflow: visible;
            color: #334155 !important;
        }
        .stat-badge-label,
        .ov-badge-label {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-width: 0;
            white-space: normal;
            word-break: break-word;
            line-height: 1.3;
        }
        .stat-badge-label i,
        .ov-badge-label i {
            flex-shrink: 0;
        }
        .stat-badge-val,
        .ov-badge-val {
            font-weight: 700;
            flex-shrink: 0;
            margin-left: auto;
        }
        .stat-badge-span-2,
        .ov-badge-span-2 {
            grid-column: 1 / -1;
        }

        /* =========================================================
           ธีมพื้นหลัง + ขอบบาง + สีไอคอนส่วนกลางสำหรับ .badge (.stat-pill-*)
           =========================================================
           • ก่อนหน้า: ใช้คู่กับคลาส .badge เดิมของระบบ (ตัวหนังสือคงสี #334155 เหมือนเดิมทุกหน้า)
           • การทำงาน: กำหนดเฉพาะสีพื้นหลังพาสเทล, เส้นขอบ 1px และสีไอคอน <i>
           • ถัดไป: เรียกใช้ได้ทุกหน้า เช่น <span class="badge stat-pill-danger"><i class="..."></i> ...</span>
        */
        .stat-pill-danger      { background-color: #fff1f2 !important; border: 1px solid #fecdd3 !important; }
        .stat-pill-danger i    { color: #e11d48 !important; }
        .stat-pill-warning     { background-color: #fffbeb !important; border: 1px solid #fde68a !important; }
        .stat-pill-warning i   { color: #d97706 !important; }
        .stat-pill-success     { background-color: #f0fdf4 !important; border: 1px solid #bbf7d0 !important; }
        .stat-pill-success i   { color: #16a34a !important; }
        .stat-pill-info        { background-color: #f0f9ff !important; border: 1px solid #bae6fd !important; }
        .stat-pill-info i      { color: #0284c7 !important; }
        .stat-pill-primary     { background-color: #eff6ff !important; border: 1px solid #dbeafe !important; }
        .stat-pill-primary i   { color: #2563eb !important; }
        .stat-pill-secondary   { background-color: #f8fafc !important; border: 1px solid #cbd5e1 !important; }
        .stat-pill-secondary i { color: #64748b !important; }
        .stat-pill-purple      { background-color: #faf5ff !important; border: 1px solid #e9d5ff !important; }
        .stat-pill-purple i    { color: #a855f7 !important; }
        .stat-pill-teal        { background-color: #f0fdfa !important; border: 1px solid #99f6e4 !important; }
        .stat-pill-teal i      { color: #14b8a6 !important; }

        /* =========================================================
           ปุ่มตัวกรองสไตล์ Pill / Capsule ส่วนกลาง (Filter Pill Buttons)
           =========================================================
           • ทำงานก่อน: วางในคอนเทนเนอร์ .filter-btn-group หรือ div flex ทั่วไป
           • การทำงาน: 
               1. สถานะปกติ: ทรงมน Pill ขอบสีเทานวล พื้นหลังขาว ตัวหนังสือสี Slate นุ่มตา
               2. สถานะ Hover: ยกตัวขึ้นเล็กน้อย เปลี่ยนสีขอบและตัวหนังสือเข้มขึ้น
               3. สถานะ .active: พื้นหลังสีเข้ม (#0f172a) ตัวหนังสือสีขาวคมชัด
           • ทำงานต่อ: ใช้สลับกรองการ์ด ข้อมูลตาราง หรือแท็บสถานะในทุกหน้าของระบบ
        */
        .filter-btn {
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            padding: 5px 14px;
            border-radius: 9999px; /* ทรงมน Pill สมบูรณ์ */
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            user-select: none;
            line-height: 1.5;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        .filter-btn:hover {
            background: #f8fafc;
            color: #0f172a;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        .filter-btn:focus-visible {
            outline: 2px solid #0f172a;
            outline-offset: 2px;
        }

        .filter-btn:active {
            transform: translateY(0);
        }

        /* สถานะเมื่อปุ่มถูกเลือก (Active Pill) */
        .filter-btn.active {
            background: #0f172a !important;
            color: #ffffff !important;
            border-color: #0f172a !important;
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.18);
        }

        .filter-btn.active .badge {
            background: rgba(255, 255, 255, 0.2) !important;
            color: #ffffff !important;
        }

        /* ภาชนะบรรจุแถบปุ่มตัวกรอง (Filter Button Group / Bar) */
        .filter-btn-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* คลาสระยะห่างเสริมให้รองรับทศนิยม (.5) ที่ใช้ใน Bootstrap 5.3 เพื่อไม่ให้ไอคอน/ป้าย/ข้อความชิดติดกัน */
        .gap-1\.5 { gap: 0.375rem !important; }
        .gap-2\.5 { gap: 0.625rem !important; }
        .me-0\.5 { margin-right: 0.25rem !important; }
        .me-1\.5 { margin-right: 0.375rem !important; }
        .mt-0\.5 { margin-top: 0.125rem !important; }
        .mt-1\.5 { margin-top: 0.375rem !important; }
        .mb-0\.5 { margin-bottom: 0.125rem !important; }
        .mb-2\.5 { margin-bottom: 0.625rem !important; }
        .p-2\.5 { padding: 0.625rem !important; }
        .px-1\.5 { padding-left: 0.375rem !important; padding-right: 0.375rem !important; }
        .px-2\.5 { padding-left: 0.625rem !important; padding-right: 0.625rem !important; }
        .px-3\.5 { padding-left: 0.875rem !important; padding-right: 0.875rem !important; }
        .py-0\.5 { padding-top: 0.125rem !important; padding-bottom: 0.125rem !important; }
        .py-1\.5 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }
        .py-2\.5 { padding-top: 0.625rem !important; padding-bottom: 0.625rem !important; }

        /* ป้องกันข้อความใน custom-select-trigger ทั่วไปล้นกรอบ */
        .custom-select-trigger .current-text {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ป้องกัน .table-responsive ที่ครอบ DataTables wrapper ไว้ด้านนอกตัด Dropdown และเลื่อน Toolbar หนี */
        .table-responsive:has(> .dataTables_wrapper) {
            overflow: visible !important;
        }

        @media (max-width: 768px) {
            .table .btn-warning,
            .table .btn-danger,
            .table .btn-info,
            .table .btn-tranfrom,
            .table .btn-transform {
                width: 38px !important;
                height: 38px !important;
            }
            .table .btn-group {
                gap: 8px !important;
            }
            .filter-btn {
                min-height: 36px;
            }
            .step-tabs .step-btn {
                min-height: 42px;
            }
        }

        @media (max-width: 767.98px) {
            input.form-control,
            textarea.form-control,
            select.form-select {
                font-size: 16px;
            }
        }

        @media (max-width: 575.98px) {
            .page-heading h3 {
                font-size: 1.2rem;
                gap: 6px;
            }
            .stat-card-clean .card-body {
                padding: 0.85rem !important;
            }
            .col-6 .stat-badge-grid {
                grid-template-columns: 1fr;
            }
            .modal-dialog {
                margin-left: auto;
                margin-right: auto;
                width: calc(100% - 1rem);
            }
        }
    </style>


    @stack('styles')
