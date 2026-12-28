{{-- 
    ==============================================================================
    หน้าบันทึกประวัติการใช้งานและกิจกรรมระบบ (System Activity Logs - Server-Side)
    ==============================================================================
    • ทำงานก่อน: แอดมินเข้าเมนู /pc-csmju/admin/logs (Logcontroller::index)
    • การทำงาน: 1. แสดงการ์ดสรุปสถิติ 4 ใบ และตัวกรองหมวดหมู่ / วันที่
                2. แสดงตาราง #tableSystemLogs ขับเคลื่อนด้วย public/js/log_table.js
                3. ดึงข้อมูลผ่าน Server-Side AJAX (/pc-csmju/admin/logs/data) ทีละหน้า
                   ค้นหาลึกถึงฐานข้อมูล ค้นหาไว ไม่ค้าง ไม่กระตุก ไม่กิน RAM
    • ทำงานต่อ: รองรับการล้างประวัติ Log เก่าผ่าน Modal
--}}

<style>
    /* สไตล์การ์ดสถิติ 4 ใบด้านบน - แสดงข้อมูลอย่างเดียว ไม่ยกหรือเปลี่ยนสีเมื่อชี้ */
    .log-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .log-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    /* =====================================================================
     * บล็อกที่ 1: การ์ดหลักของตาราง Log ใช้ .card.shadow-sm มาตรฐานของระบบ
     * • ก่อนหน้า: เคยใช้ .log-container-card แยกต่างหาก
     * • การทำงาน: ปล่อยให้ theme/component.blade.php และ Bootstrap จัดการกรอบ/เงาให้เหมือนหน้าตารางอื่น
     * ===================================================================== */

    /* แถบตัวกรองหมวดหมู่ (Category Pills) */
    .log-filter-btn {
        border-radius: 50px;
        padding: 6px 16px;
        font-size: 13.5px;
        font-weight: 500;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .log-filter-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .log-filter-btn.active {
        background: #0A2540;
        color: #ffffff;
        border-color: #0A2540;
        box-shadow: 0 4px 12px rgba(10, 37, 64, 0.2);
    }

    /* สไตล์ Badge สำหรับบทบาทผู้ใช้งาน */
    .badge-role-admin { background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
    .badge-role-teacher { background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .badge-role-officer { background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .badge-role-student { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .badge-role-system { background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

    /* สไตล์ Badge สำหรับประเภทกิจกรรม */
    .badge-act-login { background-color: #dbeafe; color: #1d4ed8; }
    .badge-act-logout { background-color: #f1f5f9; color: #64748b; }
    .badge-act-failed { background-color: #fee2e2; color: #b91c1c; }
    .badge-act-mail { background-color: #f3e8ff; color: #7e22ce; }
    .badge-act-doc { background-color: #d1fae5; color: #047857; }
    .badge-act-sec { background-color: #ffedd5; color: #c2410c; }
    .badge-act-sys { background-color: #e2e8f0; color: #334155; }

    /* =====================================================================
     * บล็อกที่ 2: เสริมการจัดข้อความตาราง #tableSystemLogs ต่อจาก theme/component.blade.php และ table.js
     * • ก่อนหน้า: ทำงานต่อจากสไตล์ตารางกลาง (.table-bordered, .table-striped, .table-light)
     * • การทำงาน: อนุญาตให้คอลัมน์ "รายละเอียด" (คอลัมน์ที่ 5) ตัดบรรทัดได้เมื่อข้อความยาว
     * • ทำงานต่อ: DataTables ใน public/js/log_table.js และ .table-responsive จะเลื่อนบนมือถือ/ไอแพดอัตโนมัติ
     * ===================================================================== */
    #tableSystemLogs tbody td:nth-child(5) {
        white-space: normal !important;
        min-width: 240px;
    }

    /* ซ่อนกล่องประมวลผลลอยกลางจอของ DataTables (เพราะเราให้แสดงเป็นแถวด้านใน <tbody> แทนแล้ว) */
    div.dataTables_processing {
        display: none !important;
    }

    /* ปรับแต่งสำหรับหน้าจอมือถือและไอแพด (Responsive) */
    @media (max-width: 768px) {
        .log-stat-card {
            padding: 1rem;
        }
        #logDateFilter {
            width: 100% !important;
            flex: 1 1 auto;
        }
    }
</style>

<div class="container-fluid">

    {{-- ========================================== --}}
    {{-- ส่วนที่ 1: หัวเรื่องหน้าจอและปุ่มดำเนินการหลัก --}}
    {{-- ========================================== --}}
    <div class="page-heading mb-3 py-2">
        <div class="row align-items-center gy-2">
            <div class="col-12 col-md-8">
                <h3 class="m-0">
                    <i class="fas fa-history me-2"></i>บันทึกประวัติการใช้งานและกิจกรรมระบบ
                </h3>
                <p class="m-0 mt-1">
                    ตรวจสอบบันทึกความปลอดภัย การเข้าสู่ระบบ การส่งอีเมล และกิจกรรมที่เกิดขึ้นทั้งหมดในระบบ CS-DocProject
                </p>
            </div>
            <div class="col-12 col-md-4 text-md-end text-start">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-3 px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalClearLogs">
                    <i class="fas fa-trash-alt me-1"></i> ล้างประวัติเก่า
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- ส่วนที่ 2: สถิติภาพรวม (4 Stat Cards) --}}
    {{-- ========================================== --}}
    <div class="row g-3 mb-4">
        <!-- การ์ด 1: รายการบันทึกทั้งหมด -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="log-stat-card">
                <div>
                    <div class="stat-card-title mb-1">กิจกรรมทั้งหมด</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalLogs) }}</h3>
                    <div class="text-muted" style="font-size: 11px; margin-top: 2px;">บันทึกสะสมทั้งหมดในระบบ</div>
                </div>
                <div class="log-stat-icon" style="background: #eff6ff; color: #2563eb;">
                    <i class="fas fa-clipboard-list"></i>
                </div>
            </div>
        </div>

        <!-- การ์ด 2: เข้าสู่ระบบวันนี้ -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="log-stat-card">
                <div>
                    <div class="stat-card-title mb-1">เข้าสู่ระบบวันนี้</div>
                    <h3 class="fw-bold mb-0 text-success">{{ number_format($todayLogins) }}</h3>
                    <div class="text-success" style="font-size: 11px; margin-top: 2px;">
                        <i class="fas fa-arrow-up me-1"></i>ผู้ใช้งานประจำวัน
                    </div>
                </div>
                <div class="log-stat-icon" style="background: #ecfdf5; color: #059669;">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
            </div>
        </div>

        <!-- การ์ด 3: ส่งอีเมล/แจ้งเตือนวันนี้ -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="log-stat-card">
                <div>
                    <div class="stat-card-title mb-1">ส่งอีเมลวันนี้</div>
                    <h3 class="fw-bold mb-0 text-primary">{{ number_format($todayMails) }}</h3>
                    <div class="text-muted" style="font-size: 11px; margin-top: 2px;">รีเซ็ตรหัส & แจ้งตรวจเล่ม</div>
                </div>
                <div class="log-stat-icon" style="background: #f5f3ff; color: #7c3aed;">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>
        </div>

        <!-- การ์ด 4: ล้มเหลว/ความปลอดภัย -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="log-stat-card">
                <div>
                    <div class="stat-card-title mb-1">ความปลอดภัย/แจ้งเตือน</div>
                    <h3 class="fw-bold mb-0 {{ $totalFailed > 0 ? 'text-danger' : 'text-secondary' }}">{{ number_format($totalFailed) }}</h3>
                    <div class="{{ $totalFailed > 0 ? 'text-danger' : 'text-muted' }}" style="font-size: 11px; margin-top: 2px;">
                        <i class="fas fa-shield-alt me-1"></i>เข้าสู่ระบบไม่ผ่าน/ผิดปกติ
                    </div>
                </div>
                <div class="log-stat-icon" style="background: {{ $totalFailed > 0 ? '#fef2f2' : '#f8fafc' }}; color: {{ $totalFailed > 0 ? '#dc2626' : '#94a3b8' }};">
                    <i class="fas fa-shield-alt"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- ส่วนที่ 4: ตาราง Log แบบ Server-Side DataTables ในการ์ดมาตรฐานเดียวกับหน้าอื่น --}}
    {{-- • ก่อนหน้า: แสดงการ์ดสถิติและแผงตัวกรอง #logTableFilters --}}
    {{-- • การทำงาน: ใช้ .card.shadow-sm + .table-bordered.table-striped + thead.table-light (อิง theme/component.blade.php) --}}
    {{-- • ทำงานต่อ: public/js/log_table.js เรียก DataTables Server-Side (ไม่ใส่คลาส dataTable ล่วงหน้าเพื่อกันชน table.js) --}}
    {{-- ========================================== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body px-3 px-md-4">
        <!-- ตัวแปรซ่อนเก็บสถานะหมวดหมู่ปัจจุบัน -->
        <input type="hidden" id="currentCategory" value="{{ $category ?? 'all' }}">

        <!-- แผงเครื่องมือตัวกรองสำหรับ Toolbar หัวตาราง Single-Row (จะถูกดึงเข้า Toolbar DataTables ในการ์ดอัตโนมัติ) -->
        <div id="logTableFilters" class="d-none">
            <!-- 1. ดรอปดาวน์กรองหมวดหมู่กิจกรรม สไตล์มาตรฐานระบบ -->
            <div class="filter-input-group">
                <span class="input-group-text bg-light border-end-0 text-info" title="หมวดหมู่กิจกรรม">
                    <i class="fas fa-th-large"></i>
                </span>
                <select id="selectLogCategory" class="custom-select-smooth" title="เลือกหมวดหมู่กิจกรรม">
                    <option value="all" {{ ($category ?? 'all') === 'all' ? 'selected' : '' }}>ทุกหมวดหมู่กิจกรรม</option>
                    <option value="login" {{ ($category ?? '') === 'login' ? 'selected' : '' }}>การเข้าสู่ระบบ</option>
                    <option value="document" {{ ($category ?? '') === 'document' ? 'selected' : '' }}>เอกสารและโครงงาน</option>
                    <option value="mail" {{ ($category ?? '') === 'mail' ? 'selected' : '' }}>การส่งอีเมล</option>
                    <option value="security" {{ ($category ?? '') === 'security' ? 'selected' : '' }}>ความปลอดภัย</option>
                </select>
            </div>

            <!-- 2. ตัวเลือกวันที่จากปฏิทิน (สไตล์คลีน ไร้ปุ่มกากบาทแยก) -->
            <div class="filter-input-group">
                <span class="input-group-text bg-light border-end-0 text-primary" title="เลือกวันที่">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <input type="date" id="logDateFilter" class="form-control" style="height: 38px; border-radius: 0 8px 8px 0; font-size: 13px; border-color: #dee2e6; width: 145px;" title="เลือกวันที่เพื่อดูประวัติของวันนั้น">
            </div>
        </div>

        <div class="table-responsive">
            <!-- 
                กำหนด id="tableSystemLogs" และ data-url="{{ route('admin.logs.data') }}"
                ขับเคลื่อนด้วย public/js/log_table.js โดยไม่ชนกับ table.js เดิม 
            -->
            <table class="table table-bordered table-striped table-hover align-middle w-100" id="tableSystemLogs" data-url="{{ route('admin.logs.data') }}">
                <thead class="table-light text-nowrap">
                    <tr>
                        <th style="width: 50px;" class="text-center">#</th>
                        <th style="width: 160px;">วันและเวลา</th>
                        <th style="width: 170px;">ผู้กระทำ</th>
                        <th style="width: 130px;">กิจกรรม</th>
                        <th>รายละเอียด</th>
                        <th style="width: 160px;">IP / อุปกรณ์</th>
                        <th style="width: 80px;" class="text-center">สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- DataTables Server-Side AJAX จะเป็นคนเติมข้อมูลใน <tbody> อัตโนมัติ -->
                </tbody>
            </table>
        </div>
        </div>
    </div>

</div>

{{-- ============================================================================== --}}
{{-- โมดอลที่ 1: เลือกเงื่อนไขการล้างประวัติ Log (Modal Options) --}}
{{-- ============================================================================== --}}
<div class="modal fade" id="modalClearLogs" tabindex="-1" aria-labelledby="modalClearLogsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="formClearLogs" action="{{ route('admin.logs.clear') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="modalClearLogsLabel">
                        <i class="fas fa-trash-alt text-danger me-2"></i>ล้างประวัติบันทึกการใช้งาน
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-3">
                    <div class="alert alert-warning border-0 d-flex align-items-start gap-2 mb-3" style="border-radius: 10px;">
                        <i class="fas fa-exclamation-triangle mt-1 text-warning"></i>
                        <div style="font-size: 13px;">
                            การล้างประวัติจะลบข้อมูลออกจากฐานข้อมูลอย่างถาวร เพื่อช่วยลดขนาดพื้นที่จัดเก็บข้อมูล กรุณาเลือกเงื่อนไขที่ต้องการลบ
                        </div>
                    </div>

                    <!-- 1. เลือกว่าจะลบส่วนไหน (หมวดหมู่กิจกรรม) -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark d-flex align-items-center gap-1 mb-1">
                            <i class="fas fa-filter text-primary"></i> 1. เลือกส่วน/หมวดหมู่ที่ต้องการลบ:
                        </label>
                        <div class="filter-input-group w-100">
                            <span class="input-group-text bg-light border-end-0 text-primary" title="หมวดหมู่กิจกรรม">
                                <i class="fas fa-filter"></i>
                            </span>
                            <select name="target_category" id="targetCategorySelect" class="custom-select-smooth w-100">
                                <option value="all" selected>ทั้งหมดทุกหมวดหมู่ (ล้างทุกประเภทกิจกรรม)</option>
                                <option value="login">เฉพาะประวัติการเข้าสู่ระบบ (Login / Logout / รหัสผิด)</option>
                                <option value="document">เฉพาะประวัติเอกสารและโครงงาน (ส่งเล่ม / ตรวจอนุมัติ)</option>
                                <option value="mail">เฉพาะประวัติการส่งอีเมลและการขอรีเซ็ตรหัสผ่าน</option>
                                <option value="security">เฉพาะประวัติความปลอดภัยและการจัดการระบบ</option>
                            </select>
                        </div>
                    </div>

                    <!-- 2. เลือกว่าจะลบช่วงเวลาไหน (เดือนนี้, ปีนี้, เก่ากว่า X วัน, หรือระบุเอง) -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark d-flex align-items-center gap-1 mb-1">
                            <i class="fas fa-calendar-alt text-danger"></i> 2. เลือกระยะเวลาที่ต้องการลบข้อมูล:
                        </label>
                        <div class="filter-input-group w-100">
                            <span class="input-group-text bg-light border-end-0 text-danger" title="ช่วงเวลา">
                                <i class="fas fa-calendar-alt"></i>
                            </span>
                            <select name="time_range" id="clearTimeRangeSelect" class="custom-select-smooth w-100" onchange="toggleCustomDateInputs(this.value)">
                                <optgroup label="ช่วงเวลาประจำรอบ (เดือน / ปี)">
                                    <option value="current_month">เฉพาะข้อมูลในเดือนนี้ ({{ now()->locale('th')->translatedFormat('F Y') }})</option>
                                    <option value="current_year">เฉพาะข้อมูลในปีนี้ (ปี พ.ศ. {{ now()->year + 543 }})</option>
                                </optgroup>
                                <optgroup label="ข้อมูลเก่าสะสมตามระยะเวลา">
                                    <option value="older_30">เก่ากว่า 30 วัน (1 เดือนขึ้นไป)</option>
                                    <option value="older_60">เก่ากว่า 60 วัน (2 เดือนขึ้นไป)</option>
                                    <option value="older_90" selected>เก่ากว่า 90 วัน (3 เดือนขึ้นไป - แนะนำ)</option>
                                    <option value="older_180">เก่ากว่า 180 วัน (ครึ่งปีขึ้นไป)</option>
                                    <option value="older_365">เก่ากว่า 1 ปีขึ้นไป</option>
                                </optgroup>
                                <optgroup label="กำหนดเอง / ลบทั้งหมด">
                                    <option value="custom">กำหนดช่วงวันที่เอง (จากวันที่ - ถึงวันที่)</option>
                                    <option value="all">ลบทั้งหมดทุกช่วงเวลา (ล้างเกลี้ยง)</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>

                    <!-- ช่องกำหนดวันที่เอง (แสดงเฉพาะเมื่อเลือก 'กำหนดช่วงวันที่เอง') -->
                    <div id="customDateRangeBox" class="p-3 bg-light rounded-3 mb-3 border border-light-subtle" style="display: none;">
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small text-muted mb-1">ตั้งแต่วันที่:</label>
                                <input type="date" name="from_date" id="clearFromDate" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small text-muted mb-1">ถึงวันที่:</label>
                                <input type="date" name="to_date" id="clearToDate" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 flex-wrap gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="button" class="btn btn-danger rounded-3 px-4" onclick="openConfirmClearModal()">
                        <i class="fas fa-arrow-right me-1"></i> ดำเนินการล้างประวัติ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ============================================================================== --}}
{{-- โมดอลที่ 2: หน้าต่างแจ้งเตือนยืนยันก่อนลบ (Confirmation Alert Modal) --}}
{{-- ออกแบบตามสไตล์ Alert Modal กลางของระบบ (theme/alertmodal.blade.php) --}}
{{-- ============================================================================== --}}
<div class="modal fade" id="modalConfirmClearLogs" tabindex="-1" aria-labelledby="modalConfirmClearLogsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 430px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-body text-center p-4 pt-4 pb-5">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle shadow-sm"
                         style="width: 76px; height: 76px; font-size: 32px;">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-2 fs-5" id="modalConfirmClearLogsLabel">
                    ยืนยันการล้างประวัติข้อมูล?
                </h4>
                <p class="text-muted small mb-3">
                    คุณกำลังจะลบข้อมูลประวัติกิจกรรมออกจากฐานข้อมูลอย่างถาวร ข้อมูลที่ลบแล้วจะไม่สามารถกู้คืนได้
                </p>

                <!-- สรุปเงื่อนไขที่เลือกจะลบ -->
                <div class="text-start bg-light rounded-3 p-3 mb-4 border border-light-subtle small">
                    <div class="mb-1 text-secondary">
                        <i class="fas fa-filter text-primary me-1"></i><strong>หมวดหมู่:</strong> 
                        <span id="summaryCategoryText" class="text-dark fw-medium">ทั้งหมด</span>
                    </div>
                    <div class="text-secondary">
                        <i class="fas fa-calendar-alt text-danger me-1"></i><strong>ช่วงเวลา:</strong> 
                        <span id="summaryTimeText" class="text-dark fw-medium">เก่ากว่า 90 วัน</span>
                    </div>
                </div>

                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2" onclick="backToOptionsModal()">
                        <i class="fas fa-arrow-left me-1"></i> ย้อนกลับ
                    </button>
                    <button type="button" class="btn btn-danger rounded-3 px-4 py-2 shadow-sm" onclick="submitClearLogsForm()">
                        <i class="fas fa-trash-alt me-1"></i> ยืนยันลบข้อมูล
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // สลับเปิด/ปิดกล่องระบุช่วงวันที่เองตามตัวเลือก
    function toggleCustomDateInputs(value) {
        const box = document.getElementById('customDateRangeBox');
        if (box) {
            box.style.display = (value === 'custom') ? 'block' : 'none';
        }
    }

    // เปิดหน้าต่าง Modal แจ้งเตือนยืนยันการลบ พร้อมสรุปเงื่อนไขที่เลือก
    function openConfirmClearModal() {
        const catSelect = document.getElementById('targetCategorySelect');
        const catText = catSelect ? catSelect.options[catSelect.selectedIndex].text : 'ทั้งหมด';

        const timeSelect = document.getElementById('clearTimeRangeSelect');
        let timeText = timeSelect ? timeSelect.options[timeSelect.selectedIndex].text : 'เก่ากว่า 90 วัน';

        if (timeSelect && timeSelect.value === 'custom') {
            const fromDate = document.getElementById('clearFromDate').value;
            const toDate = document.getElementById('clearToDate').value;
            if (!fromDate || !toDate) {
                if (typeof window.showNotify === 'function') {
                    window.showNotify('warning', 'ข้อมูลไม่ครบถ้วน', 'กรุณาระบุทั้งวันที่เริ่มต้นและวันที่สิ้นสุดให้ครบถ้วน');
                } else {
                    alert('กรุณาระบุทั้งวันที่เริ่มต้นและวันที่สิ้นสุดให้ครบถ้วน');
                }
                return;
            }
            timeText = `ช่วงวันที่ ${fromDate} ถึง ${toDate}`;
        }

        document.getElementById('summaryCategoryText').innerText = catText;
        document.getElementById('summaryTimeText').innerText = timeText;

        // ซ่อน Modal ตัวเลือก แล้วเปิด Modal ยืนยันแจ้งเตือน
        const modalOptions = bootstrap.Modal.getInstance(document.getElementById('modalClearLogs'));
        if (modalOptions) modalOptions.hide();

        const modalConfirm = new bootstrap.Modal(document.getElementById('modalConfirmClearLogs'));
        modalConfirm.show();
    }

    // ย้อนกลับไปยังหน้าต่างเลือกเงื่อนไข
    function backToOptionsModal() {
        const modalConfirm = bootstrap.Modal.getInstance(document.getElementById('modalConfirmClearLogs'));
        if (modalConfirm) modalConfirm.hide();

        const modalOptions = new bootstrap.Modal(document.getElementById('modalClearLogs'));
        modalOptions.show();
    }

    // ส่งฟอร์มเพื่อดำเนินการลบข้อมูลจริง
    function submitClearLogsForm() {
        document.getElementById('formClearLogs').submit();
    }
</script>

{{-- โหลดสคริปต์ Server-Side DataTables สำหรับหน้า Log โดยเฉพาะ --}}
<script src="{{ asset('js/log_table.js') }}"></script>
