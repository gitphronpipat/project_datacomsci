{{-- 
|--------------------------------------------------------------------------
| หน้าตรวจเอกสารโครงงาน Collabora Online สำหรับ Admin (Master Control Hub)
|--------------------------------------------------------------------------
| • โครงสร้างอิงตาม: resources/views/officer/page_collabora.blade.php
| • ทำงาน: แสดงเอกสาร Word แบบ Collabora Online (View-Only Mode) 
|          พร้อมแถบเครื่องมือ Super Action Bar ให้แอดมินอนุมัติขั้นตอนเหมือนเจ้าหน้าที่
|          และสามารถอนุมัติแทนอาจารย์ที่ปรึกษาทุกคน หรือกด Super Pass 100% ได้
--}}

<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร Collabora Online สำหรับ Admin (View-Only Mode)
    |--------------------------------------------------------------------------
    */
    .officer-doc-wrapper {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05), 0 1px 3px rgba(0, 0, 0, 0.03);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        margin-bottom: 1.5rem;
        transition: all 0.3s ease;
    }

    /* แถบควบคุมด้านบน (Header Bar) */
    .officer-doc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 12px;
    }

    .doc-icon-badge {
        width: 36px;
        height: 36px;
        background: #e0f2fe;
        color: #0284c7;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    /* สไตล์ปุ่มและป้ายกำกับส่วนหัว (Header Actions) */
    .header-actions .badge,
    .header-actions .btn {
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        box-sizing: border-box;
    }

    /* ปุ่มขยายเต็มจอ (Soft Tint Darken Hover) */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        height: 32px;
        box-sizing: border-box;
    }

    .btn-fullscreen:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* ปุ่มมาตรฐานระบบแบบ Muted-Classic Solid + ตัวอักษรขาว + Darken Hover สำหรับแถบหัวข้อและ Modal */
    .header-actions .btn-outline-primary:not(:disabled),
    #modalTeacherApprovals .btn-outline-primary:not(:disabled),
    #modalConfirmRevokeApproval .btn-outline-primary:not(:disabled),
    #modalShortcutApproval .btn-outline-primary:not(:disabled),
    #modalAdminProjectDecision .btn-outline-primary:not(:disabled) {
        background-color: #2b63d4 !important;
        border: 1.5px solid #2b63d4 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-primary:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-primary:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-primary:hover:not(:disabled),
    #modalTeacherApprovals .btn-outline-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-primary:hover:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-primary:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .header-actions .btn-outline-success:not(:disabled),
    #modalTeacherApprovals .btn-outline-success:not(:disabled) {
        background-color: #239460 !important;
        border: 1.5px solid #239460 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-success:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-success:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-success:hover:not(:disabled),
    #modalTeacherApprovals .btn-outline-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-success:hover:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-success:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .header-actions .btn-outline-danger:not(:disabled),
    #modalTeacherApprovals .btn-outline-danger:not(:disabled) {
        background-color: #df4b59 !important;
        border: 1.5px solid #df4b59 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-danger:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-danger:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-danger:hover:not(:disabled),
    #modalTeacherApprovals .btn-outline-danger:hover:not(:disabled) {
        background-color: #c93644 !important;
        border-color: #c93644 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-danger:hover:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-danger:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .header-actions .btn-outline-warning:not(:disabled),
    #modalTeacherApprovals .btn-outline-warning:not(:disabled) {
        background-color: #e09124 !important;
        border: 1.5px solid #e09124 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-warning:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-warning:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-warning:hover:not(:disabled),
    #modalTeacherApprovals .btn-outline-warning:hover:not(:disabled) {
        background-color: #c97d16 !important;
        border-color: #c97d16 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-warning:hover:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-warning:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .header-actions .btn-outline-secondary:not(:disabled),
    #modalTeacherApprovals .btn-outline-secondary:not(:disabled),
    #modalConfirmRevokeApproval .btn-outline-secondary:not(:disabled),
    #modalShortcutApproval .btn-outline-secondary:not(:disabled),
    #modalAdminProjectDecision .btn-outline-secondary:not(:disabled) {
        background-color: #78828e !important;
        border: 1.5px solid #78828e !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-secondary:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-secondary:not(:disabled) i,
    #modalConfirmRevokeApproval .btn-outline-secondary:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-secondary:hover:not(:disabled),
    #modalTeacherApprovals .btn-outline-secondary:hover:not(:disabled),
    #modalConfirmRevokeApproval .btn-outline-secondary:hover:not(:disabled),
    #modalShortcutApproval .btn-outline-secondary:hover:not(:disabled),
    #modalAdminProjectDecision .btn-outline-secondary:hover:not(:disabled) {
        background-color: #636d79 !important;
        border-color: #636d79 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-secondary:hover:not(:disabled) i,
    #modalTeacherApprovals .btn-outline-secondary:hover:not(:disabled) i,
    #modalConfirmRevokeApproval .btn-outline-secondary:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    /* ปุ่มยืนยันหลักภายใน Modal (โทน Muted-Classic + Darken Hover) */
    #modalTeacherApprovals .btn-primary,
    #modalShortcutApproval .btn-primary,
    #modalAdminProjectDecision .btn-primary {
        background-color: #2b63d4 !important;
        border-color: #2b63d4 !important;
        color: #ffffff !important;
    }
    #modalTeacherApprovals .btn-primary:hover:not(:disabled),
    #modalShortcutApproval .btn-primary:hover:not(:disabled),
    #modalAdminProjectDecision .btn-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
    }
    #modalTeacherApprovals .btn-success,
    #modalShortcutApproval .btn-success {
        background-color: #239460 !important;
        border-color: #239460 !important;
        color: #ffffff !important;
    }
    #modalTeacherApprovals .btn-success:hover:not(:disabled),
    #modalShortcutApproval .btn-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
    }
    #modalConfirmRevokeApproval .btn-danger,
    #modalAdminProjectDecision .btn-danger {
        background-color: #df4b59 !important;
        border-color: #df4b59 !important;
        color: #ffffff !important;
    }
    #modalConfirmRevokeApproval .btn-danger:hover:not(:disabled),
    #modalAdminProjectDecision .btn-danger:hover:not(:disabled) {
        background-color: #c93644 !important;
        border-color: #c93644 !important;
    }
    #modalShortcutApproval .btn-info {
        background-color: #2b95c9 !important;
        border-color: #2b95c9 !important;
        color: #ffffff !important;
    }
    #modalShortcutApproval .btn-info:hover:not(:disabled) {
        background-color: #1e7fae !important;
        border-color: #1e7fae !important;
    }

    /* สไตล์ Modal แสดงสถานะอนุมัติของคณะกรรมการ (Teacher Approvals Modal) */
    #modalTeacherApprovals .list-group-item:hover {
        background-color: #f8fafc !important;
    }

    /* ปรับแต่งความสวยงามของ SweetAlert2 (SweetModal) */
    .swal2-container {
        z-index: 100060 !important;
    }
    .swal2-popup {
        font-family: 'Sarabun', sans-serif !important;
        border-radius: 20px !important;
        padding: 1.5rem !important;
    }
    .swal2-title {
        font-size: 17px !important;
        font-weight: 700 !important;
        color: #1e293b !important;
    }
    .swal2-html-container {
        font-size: 13px !important;
        color: #475569 !important;
    }
    .swal2-actions {
        gap: 8px !important;
    }
    .swal2-styled {
        border-radius: 50rem !important;
        padding: 7px 22px !important;
        font-size: 13px !important;
        font-weight: 500 !important;
    }

    /* กรอบพื้นที่แสดง Collabora Iframe */
    .officer-editor-container {
        position: relative;
        width: 100%;
        height: 82vh;
        height: 82dvh;
        min-height: 650px;
        background: #f1f5f9;
        display: flex;
        flex-direction: row;
        overflow: hidden;
    }

    .officer-frame-wrapper {
        flex: 1;
        min-width: 0;
        height: 100%;
        position: relative;
    }

    .officer-collabora-frame {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    /* โหมดเต็มจอ In-Window Fullscreen */
    .officer-doc-wrapper.is-fullscreen {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        height: 100dvh !important;
        z-index: 1045 !important;
        border-radius: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: #ffffff !important;
    }

    .officer-doc-wrapper.is-fullscreen .officer-doc-header {
        padding: 5px 16px !important;
        min-height: 44px !important;
        height: auto !important;
        max-height: none !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
    }

    .officer-doc-wrapper.is-fullscreen .officer-editor-container {
        flex: 1 1 auto !important;
        height: auto !important;
        min-height: 0 !important;
    }

    /* การ์ดกรณีไม่มีไฟล์ หรือหน้าเลือกโครงงาน */
    .landing-select-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 40px 30px;
        max-width: 650px;
        margin: 40px auto;
        text-align: center;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
    }

    .landing-icon-wrapper {
        width: 70px;
        height: 70px;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 20px;
    }

    .empty-doc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 50px 30px;
        max-width: 680px;
        margin: 40px auto;
        text-align: center;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
    }

    .empty-doc-icon-wrapper {
        width: 76px;
        height: 76px;
        background: #fef2f2;
        color: #ef4444;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        margin-bottom: 20px;
    }

    /* ปุ่มย้อนกลับ */
    .btn-back-page {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .btn-back-page:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    @media (max-width: 991.98px) {
        .officer-doc-wrapper.is-fullscreen .officer-doc-header {
            flex-wrap: wrap !important;
            padding: 6px 12px !important;
        }
        .officer-doc-wrapper.is-fullscreen .header-actions {
            flex-wrap: wrap !important;
            width: 100%;
        }
    }

    @media (max-width: 768px) {
        .landing-select-card,
        .empty-doc-card {
            padding: 1.75rem 1rem;
            margin: 1rem auto;
        }
        .officer-doc-header {
            padding: 10px 12px;
            gap: 8px;
            flex-direction: column;
            align-items: stretch;
        }
        .doc-title-text {
            white-space: normal;
            word-break: break-word;
        }
        .officer-doc-header .header-actions {
            width: 100%;
            gap: 6px !important;
        }
        .officer-doc-header .header-actions .badge,
        .officer-doc-header .header-actions .btn {
            height: auto;
            min-height: 32px;
            white-space: normal;
            text-align: left;
            padding-top: 5px;
            padding-bottom: 5px;
        }
        .officer-editor-container {
            height: calc(100vh - 220px);
            height: calc(100dvh - 220px);
            min-height: 450px;
        }
    }

    @media (max-width: 575.98px) {
        #modalTeacherApprovals .modal-footer > div,
        #modalTeacherApprovals .modal-footer .btn,
        #modalConfirmRevokeApproval .modal-footer .btn {
            width: 100%;
            justify-content: center;
            white-space: normal !important;
        }
        #modalTeacherApprovals .list-group-item > .text-end {
            margin-left: 0 !important;
            width: 100%;
            justify-content: flex-start !important;
        }
        #modalShortcutApproval .card .ms-auto {
            width: 100%;
        }
        #modalShortcutApproval .card .ms-auto .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="container-fluid py-3 px-2 px-md-4">

    {{-- =========================================================================
         กรณีที่ 0: หน้า Landing State ให้เลือกโครงงานก่อน เหมือนของเจ้าหน้าที่
         ========================================================================= --}}
    @if(!empty($needsSelection))
        <div class="landing-select-card">
            <div class="landing-icon-wrapper">
                <i class="fas fa-file-signature"></i>
            </div>

            <div class="mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill" style="font-size: 12px;">
                    <i class="fas fa-tasks me-1"></i> ระบบตรวจเล่มเอกสารโครงงานส่วนกลาง (Admin)
                </span>
            </div>

            <h4 class="fw-bold text-dark mb-2">เลือกโครงงานที่ต้องการตรวจเอกสาร</h4>
            <p class="text-muted small mx-auto mb-4" style="max-width: 520px; line-height: 1.6;">
                สามารถกรองตามอาจารย์ที่ปรึกษา หรือเลือกโครงงานที่ต้องการเปิดอ่าน ตรวจเอกสาร และจัดการอนุมัติแทนได้ทันที
            </p>

            <div class="card border-0 shadow-sm p-3 p-md-4 rounded-4 mx-auto mb-4 text-start" style="max-width: 620px; background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                
                {{-- กรองตามอาจารย์สำหรับ Admin แบบ Custom Smooth Select --}}
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">
                        <i class="fas fa-chalkboard-teacher text-primary me-1"></i> กรองตามอาจารย์ที่ปรึกษา:
                    </label>
                    <select class="custom-select-smooth" onchange="window.location.href='{{ route('admin.projects.document') }}?teacher_id=' + this.value">
                        <option value="">-- แสดงโครงงานของอาจารย์ทุกคน (ทั้งหมด) --</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}" {{ ($selectedTeacher == $t->id) ? 'selected' : '' }}>
                                {{ $t->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="form-label fw-semibold text-secondary small mb-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-folder-open text-primary me-1"></i> โครงงานในระบบ ({{ $officerProjects->count() }} โครงงาน)</span>
                </label>

                {{-- กล่อง Dropdown เลือกโครงงาน แบบ Custom Smooth Select --}}
                <div class="mb-3">
                    <select id="selectLandingProject" class="custom-select-smooth" title="-- เลือกโครงงานที่ต้องการตรวจ --">
                        <option value="">-- กรุณาเลือกโครงงานที่ต้องการตรวจ --</option>
                        @foreach($officerProjects as $op)
                            @php
                                $docStatus = $op->document->status ?? 'none';
                                $statusLabel = 'ยังไม่สร้างไฟล์';
                                if ($op->status_project === 'publish') {
                                    $statusLabel = 'เผยแพร่แล้ว';
                                } elseif ($docStatus === 'forwarded_to_officer') {
                                    $statusLabel = 'ส่งต่อเจ้าหน้าที่แล้ว';
                                } elseif ($docStatus === 'waiting_exam') {
                                    $statusLabel = ($op->type === 'coop') ? 'รอสอบสหกิจศึกษา' : (($op->status_project === 'wait') ? 'รอสอบ 50%' : 'รอสอบ 100%');
                                } elseif (in_array($docStatus, ['approved', 'success_approved']) || $op->status_project === 'success') {
                                    $statusLabel = 'ผ่านโครงงานแล้ว';
                                } elseif ($docStatus === 'submitted') {
                                    $statusLabel = 'รออาจารย์ตรวจ';
                                } elseif ($docStatus === 'draft') {
                                    $statusLabel = 'กำลังยกร่าง';
                                }
                            @endphp
                            <option value="{{ $op->id }}">
                                [ปี {{ $op->project_year }} • {{ $op->type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}] {{ \Illuminate\Support\Str::limit($op->title_th ?: $op->title_en, 45) }} ({{ $statusLabel }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex align-items-center justify-content-end flex-wrap gap-2 pt-2 border-top">
                    <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-link text-decoration-none text-secondary p-0" style="font-size: 12.5px;">
                        <i class="fas fa-arrow-left me-1"></i> กลับหน้ารายละเอียดโครงงาน
                    </a>
                </div>
            </div>
        </div>

    {{-- =========================================================================
         กรณีพิเศษ: ไม่พบข้อมูลโครงงาน
         ========================================================================= --}}
    @elseif(!empty($noProjects))
        <div class="landing-select-card">
            <div class="empty-doc-icon-wrapper">
                <i class="fas fa-folder-open"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">ไม่พบข้อมูลโครงงานในระบบ</h4>
            <p class="text-muted small mx-auto mb-0" style="max-width: 500px;">
                ไม่พบโครงงานที่เปิดดำเนินการในเงื่อนไขที่เลือกขณะนี้
            </p>
        </div>

    {{-- =========================================================================
         กรณีเลือกโครงงานแล้ว: แสดงหน้าตรวจเอกสาร (เหมือนของเจ้าหน้าที่ 100%)
         ========================================================================= --}}
    @else

        {{-- กรณีเอกสารยังไม่ถูกสร้าง --}}
        @if(empty($isDocumentCreated))
            <div class="empty-doc-card">
                <div class="empty-doc-icon-wrapper">
                    <i class="fas fa-file-excel"></i>
                </div>

                <div class="mb-2">
                    <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1 rounded-pill" style="font-size: 12px;">
                        <i class="fas fa-exclamation-triangle me-1"></i> ยังไม่มีไฟล์เอกสารในระบบ
                    </span>
                </div>

                <h4 class="fw-bold text-dark mb-2">เอกสารของนักศึกษากลุ่มนี้ยังไม่ถูกสร้าง</h4>
                <p class="text-muted small mx-auto mb-4" style="max-width: 520px; line-height: 1.6;">
                    นักศึกษากลุ่มนี้ยังไม่ได้เข้าสู่ระบบเพื่อสร้างเล่มโครงงาน จึงยังไม่มีไฟล์เอกสารให้เปิดตรวจ
                </p>

                @if(isset($project))
                    <div class="card bg-light border-0 text-start p-3 p-md-4 rounded-3 mx-auto mb-4" style="max-width: 620px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-white text-secondary border">ปีการศึกษา {{ $project->project_year }}</span>
                            <span class="small text-muted">ประเภท: {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}</span>
                        </div>

                        <h6 class="fw-bold text-dark mb-1">{{ $project->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}</h6>
                        <p class="text-muted small mb-3">{{ $project->title_en ?: '-' }}</p>
                    </div>
                @endif

                <div class="d-flex align-items-center justify-content-center gap-2">
                    <a href="{{ route('admin.projects.document') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                        <i class="fas fa-arrow-left me-1"></i> เลือกโครงงานอื่น
                    </a>
                </div>
            </div>
        @else
            {{-- กล่อง Wrapper หน้าต่างตรวจเอกสาร Collabora Online --}}
            <div class="officer-doc-wrapper" id="officerDocWrapper">
                {{-- ส่วนหัวการ์ดเอกสาร (Officer Document Header) --}}
                <div class="officer-doc-header">
                    {{-- ฝั่งซ้าย: ข้อมูลโครงงาน + ป้ายกำกับโหมดดูอย่างเดียว --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="doc-icon-badge" title="เอกสาร Microsoft Word (.docx)">
                            <i class="fas fa-file-word"></i>
                        </div>

                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold text-dark doc-title-text" style="font-size: 14px;" title="{{ $project->title_th ?: $project->title_en }}">
                                    {{ \Illuminate\Support\Str::limit($project->title_th ?: $project->title_en, 40) }}
                                </span>
                                <span class="badge bg-light text-secondary border badge-mode" style="font-size: 10.5px;">
                                    <i class="fas fa-edit me-1 text-primary"></i> โหมดตรวจและแก้ไข
                                </span>
                                @if($project->type === 'coop')
                                    <span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 11px;" title="โครงงานสหกิจศึกษา">
                                        <i class="fas fa-building" style="color: #16a34a;"></i> สหกิจศึกษา
                                    </span>
                                @elseif($project->status_project === 'passed_50')
                                    <span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 11px;" title="โครงงานอยู่ในขั้นตอนรอบตรวจสอบ 100%">
                                        <i class="fas fa-layer-group"></i> รอบตรวจสอบ 100%
                                    </span>
                                @elseif($project->status_project === 'wait')
                                    <span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs" style="background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 11px;" title="โครงงานอยู่ในขั้นตอนรอบตรวจสอบ 50%">
                                        <i class="fas fa-layer-group"></i> รอบตรวจสอบ 50%
                                    </span>
                                @endif
                            </div>
                            <div class="text-muted doc-meta-info" style="font-size: 11px;">
                                ปี {{ $project->project_year }} • สมาชิก {{ $members->count() }} คน
                                @if(!empty($lastUpdatedFormatted) && $lastUpdatedFormatted !== '-')
                                    • <span title="แก้ไขเอกสารล่าสุด"><i class="fas fa-edit me-0.5"></i> แก้ไขล่าสุด: {{ $lastUpdatedFormatted }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ฝั่งขวา: Actions ของแอดมินและเจ้าหน้าที่ --}}
                    <div class="header-actions d-flex align-items-center gap-2 flex-wrap">
                        {{-- ป้ายแสดงสถานะการส่งตรวจ --}}
                        @if($project->status_project === 'publish')
                            <span class="badge text-white px-3 py-1.5 rounded-pill shadow-2xs d-inline-flex align-items-center gap-1.5" style="font-size: 12px; background: linear-gradient(135deg, #059669, #10b981);">
                                <i class="fas fa-globe"></i> เผยแพร่สู่สาธารณะแล้ว
                            </span>
                            <button type="button" 
                                    class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 shadow-2xs d-inline-flex align-items-center gap-1"
                                    style="font-size: 11px; height: 32px;"
                                    onclick="confirmUnpublishProject({{ $project->id }})"
                                    title="ยกเลิกการเผยแพร่โครงงานสู่สาธารณะ เพื่อย้อนกลับมาเป็นสถานะผ่านสมบูรณ์">
                                <i class="fas fa-undo"></i>
                                <span>ยกเลิกเผยแพร่</span>
                            </button>
                        @elseif($project->status_project === 'success')
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-award me-1"></i> ผ่านโครงงานสมบูรณ์แล้ว
                            </span>
                            <button type="button" 
                                    class="btn btn-sm text-white rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-1.5" 
                                    style="height: 32px; font-size: 12.5px; background: linear-gradient(135deg, #2563eb, #1d4ed8); border: none;"
                                    onclick="confirmPublishProject({{ $project->id }}, '{{ addslashes($project->title_th ?: $project->title_en) }}')"
                                    title="เผยแพร่โครงงานสู่สาธารณะ/คลังโครงงาน">
                                <i class="fas fa-globe"></i>
                                <span>เผยแพร่</span>
                            </button>
                        @elseif(!empty($isWaitingExam))
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-calendar-check me-1"></i> {{ $currentStageLabel ?? 'รอสอบ' }}
                            </span>
                        @elseif($isForwardedToOfficer)
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-paper-plane me-1"></i> ส่งต่อเจ้าหน้าที่แล้ว ({{ !empty($isCoop) ? 'สหกิจศึกษา' : ($project->status_project === 'wait' ? 'รอบ 50%' : 'รอบ 100%') }})
                            </span>
                        @elseif(!empty($isPassed50Drafting) || ($project->status_project === 'passed_50' && $docStatus === 'draft'))
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-check-circle me-1"></i> สอบ 50% ผ่านแล้ว
                            </span>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากำลังจัดทำเล่มรอบ 100% ยังไม่ได้ส่งตรวจให้อาจารย์">
                                <i class="fas fa-pencil-alt me-1"></i> รอนักศึกษาส่งตรวจ 100%
                            </span>
                        @elseif($docStatus === 'submitted')
                            @if($project->status_project === 'passed_50')
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจรอบ 100% แล้ว">
                                    <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่ม 100% ตรวจ
                                </span>
                            @elseif(!empty($isCoop))
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจเล่มสหกิจศึกษาแล้ว">
                                    <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่มสหกิจศึกษาตรวจ
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจรอบ 50% แล้ว">
                                    <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่ม 50% ตรวจ
                                </span>
                            @endif
                        @elseif($docStatus !== 'draft')
                            @if($isAllTeachersApproved)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="อาจารย์ที่ปรึกษาอนุมัติครบทุกคนแล้ว">
                                    <i class="fas fa-check-circle me-1"></i> อ.อนุมัติครบแล้ว ({{ $teacherApprovedCount }}/{{ $totalRequiredTeachers }})
                                </span>
                            @endif
                        @endif

                        {{-- 1. ปุ่มเปิด Modal อนุมัติตามขั้นตอน (ทรงปุ่มมาตรฐานระบบตามรูปที่ 2) --}}
                        @if(!empty($isPassed50Drafting) || ($project->status_project === 'passed_50' && $docStatus === 'draft'))
                            <button type="button" 
                                    class="btn btn-sm btn-outline-secondary text-muted border-secondary-subtle rounded-3 px-3 shadow-none opacity-60 d-inline-flex align-items-center gap-1.5" 
                                    style="height: 32px; font-size: 12.5px; cursor: not-allowed; background: #ffffff;" 
                                    disabled 
                                    title="สอบ 50% ผ่านแล้ว ระบบรีเซ็ตให้นักศึกษาจัดทำเล่มรอบ 100% กรุณารอนักศึกษาส่งตรวจให้อาจารย์ก่อน">
                                <i class="fas fa-hourglass-half text-warning me-1"></i>
                                <span>รอนักศึกษาส่งตรวจ 100%</span>
                            </button>
                        @elseif($docStatus === 'draft')
                            <button type="button" 
                                    class="btn btn-sm btn-outline-secondary text-muted border-secondary-subtle rounded-3 px-3 shadow-none opacity-60 d-inline-flex align-items-center gap-1.5" 
                                    style="height: 32px; font-size: 12.5px; cursor: not-allowed; background: #ffffff;" 
                                    disabled 
                                    title="นักศึกษายังอยู่ในขั้นตอนยกร่าง ยังไม่ได้กดยืนยันส่งเล่มตรวจ">
                                <i class="fas fa-pencil-alt text-warning me-1"></i>
                                <span>รอนักศึกษาส่งตรวจ</span>
                            </button>
                        @else
                            <button type="button" 
                                    id="btnShowTeacherApprovals"
                                    class="btn btn-sm {{ ($isForwardedToOfficer || $isAllTeachersApproved) ? 'btn-outline-primary' : 'btn-outline-secondary' }} rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                    style="height: 32px; font-size: 12.5px;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalTeacherApprovals"
                                    title="คลิกเพื่อจัดการอนุมัติตามขั้นตอน">
                                <i class="fas fa-clipboard-check me-1"></i>
                                <span>อนุมัติตามขั้นตอน</span>
                            </button>
                        @endif

                        {{-- 3. ปุ่มเปิด Modal อนุมัติทางลัด --}}
                        @if($project->status_project !== 'success')
                            <button type="button" 
                                    id="btnShowShortcutApproval"
                                    class="btn btn-sm btn-outline-success rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                    style="height: 32px; font-size: 12.5px;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalShortcutApproval"
                                    title="คลิกเพื่อจัดการอนุมัติทางลัด (สอบ 50% หรือ สอบ 100% เสร็จเลย)">
                                <i class="fas fa-bolt me-1"></i>
                                <span>อนุมัติทางลัด</span>
                            </button>
                        @endif

                        {{-- 5. ปุ่มขอยกเลิกการอนุมัติ --}}
                        @if(!empty($canRevoke))
                            <button type="button" 
                                    id="btnRevokeOfficerApproval"
                                    class="btn btn-sm btn-outline-danger rounded-3 px-3 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs"
                                    style="height: 32px; font-size: 12.5px;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalConfirmRevokeApproval"
                                    title="คลิกเพื่อยกเลิกการอนุมัตินี้ ย้อนสถานะโครงงานกลับ">
                                <i class="fas fa-undo-alt me-1"></i>
                                <span>ยกเลิกการอนุมัติ</span>
                            </button>
                        @endif

                        {{-- ปุ่มเปิดดูเอกสารเป็น PDF (แท็บใหม่) --}}
                        @if(!empty($project->id))
                            <a href="{{ route('admin.projects.pdf', ['id' => $project->id]) }}"
                               target="_blank"
                               class="btn btn-sm btn-outline-danger rounded-3 px-2.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs"
                               style="height: 32px; font-size: 12.5px;"
                               title="เปิดดูเอกสารเป็นไฟล์ PDF (แท็บใหม่)">
                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                <span class="d-none d-sm-inline">ดู PDF</span>
                            </a>
                        @endif

                        {{-- 6. ปุ่มเต็มจอ --}}
                        <button type="button" 
                                class="btn-fullscreen" 
                                id="btnToggleFullscreen"
                                onclick="toggleFullscreen()"
                                title="แสดงผลเต็มหน้าต่างเบราว์เซอร์">
                            <i class="fas fa-expand" id="iconFullscreen"></i>
                            <span id="textFullscreen">เต็มจอ</span>
                        </button>

                        {{-- 7. ปุ่มตั้งค่าจัดการสถานะโครงงาน (ล้างสถานะเริ่มใหม่ / ยกเลิกโครงงาน) อยู่หลังปุ่มเต็มจอ --}}
                        @if(!in_array($project->status_project, ['cancel', 'publish'], true) && empty($isSnapshotVersion))
                            <button type="button"
                                    id="btnAdminProjectDecision"
                                    class="btn btn-sm btn-outline-secondary rounded-3 px-2.5 d-inline-flex align-items-center justify-content-center gap-1.5 flex-shrink-0 shadow-2xs"
                                    style="height: 32px; font-size: 12.5px;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalAdminProjectDecision"
                                    title="กำหนดสถานะโครงงานต่อ (ล้างสถานะเริ่มใหม่ / ยกเลิกโครงงาน)">
                                <i class="fas fa-sliders-h"></i>
                                <span class="d-none d-sm-inline">จัดการสถานะ</span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- กรอบแสดง Collabora Online เต็มพื้นที่ --}}
                <div class="officer-editor-container" id="officerEditorViewport">
                    <div class="officer-frame-wrapper" style="width: 100%;">
                        <iframe src="{{ $actionUrl }}" class="officer-collabora-frame" id="collaboraIframe" title="Collabora Online Document Editor" allow="clipboard-read; clipboard-write"></iframe>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>

{{-- =========================================================================
     Modal อนุมัติตามขั้นตอน (#modalTeacherApprovals)
     • ก่อนหน้า: เช็คการเลือกโครงงาน ($project) และการสร้างไฟล์เอกสาร ($isDocumentCreated)
     • การทำงาน: แสดง 2 ขั้นตอน (ขั้นที่ 1 คณะกรรมการอาจารย์ / ขั้นที่ 2 เจ้าหน้าที่) เฉพาะเมื่อมีเอกสารแล้ว
     • ทำงานต่อ: ส่งคำสั่งอนุมัติ/ส่งต่อ/ส่งกลับแก้ไขไปยัง admin/Collaboracontroller
     ========================================================================= --}}
@if(isset($project) && !empty($isDocumentCreated))
@php
    $hasActiveRevision = false;
    if (!empty($docRecord->revision_requests)) {
        $revs = json_decode($docRecord->revision_requests, true);
        if (is_array($revs) && !empty($revs)) {
            foreach ($revs as $r) {
                if (empty($r['resolved'])) {
                    $hasActiveRevision = true;
                    break;
                }
            }
        }
    }
    // ตัวแปรเช็คว่าถึงขั้นตอนเจ้าหน้าที่แล้วหรือยัง (ส่งต่อแล้ว หรือผ่านสมบูรณ์แล้ว)
    $isStageOfficer = ($isForwardedToOfficer || !empty($isWaitingExam) || $project->status_project === 'success');
@endphp
<div class="modal fade" id="modalTeacherApprovals" tabindex="-1" aria-labelledby="modalTeacherApprovalsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down" style="max-width: 660px;">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            {{-- ส่วนหัว Modal (ปรับเปลี่ยนตามขั้นตอน) --}}
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    @if($isStageOfficer)
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 16px;">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0" id="modalTeacherApprovalsLabel">
                                อนุมัติตามขั้นตอน (ขั้นที่ 2: เจ้าหน้าที่)
                            </h6>
                            <small class="text-muted" style="font-size: 11px;">
                                ตรวจสอบและยืนยันการอนุมัติขั้นตอนของโครงงาน
                            </small>
                        </div>
                    @else
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 16px;">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0" id="modalTeacherApprovalsLabel">
                                อนุมัติตามขั้นตอน (ขั้นที่ 1: คณะกรรมการอาจารย์)
                            </h6>
                            <small class="text-muted" style="font-size: 11px;">
                                เมื่ออาจารย์อนุมัติครบทุกคน ระบบจะเปิดให้กดส่งต่อให้เจ้าหน้าที่
                            </small>
                        </div>
                    @endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- ส่วนเนื้อหา Modal (สลับเนื้อหาระหว่าง ขั้นอาจารย์ vs ขั้นเจ้าหน้าที่) --}}
            <div class="modal-body p-3 p-md-4">
                @if(!$isStageOfficer)
                    {{-- =========================================================
                         แบบที่ 1: ขั้นตอนการอนุมัติของคณะกรรมการอาจารย์
                         ========================================================= --}}
                    @if(!empty($isPassed50Drafting) || ($project->status_project === 'passed_50' && $docStatus === 'draft'))
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-warning-subtle text-warning-emphasis border border-warning">
                            <div class="d-flex align-items-center gap-2.5">
                                <i class="fas fa-hourglass-half fs-4 text-warning"></i>
                                <div>
                                    <div class="fw-bold small" style="font-size: 13.5px;">ผ่านสอบ 50% แล้ว — รอนักศึกษาจัดทำและส่งตรวจรอบ 100%</div>
                                    <div style="font-size: 11.5px;">ระบบรีเซ็ตกลับสู่สถานะร่างเพื่อให้นักศึกษาทำเล่มฉบับสมบูรณ์ 100% และส่งตรวจใหม่อีกครั้ง จึงจะเปิดให้อนุมัติตามขั้นตอนได้</div>
                                </div>
                            </div>
                            <span class="badge bg-warning rounded-pill px-2.5 py-1 text-dark" style="font-size: 11.5px; font-weight: 600;">
                                รอบ 100%
                            </span>
                        </div>
                    @elseif($isAllTeachersApproved)
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-success-subtle text-success border border-success">
                            <div class="d-flex align-items-center gap-2.5">
                                <i class="fas fa-check-circle fs-4 text-success"></i>
                                <div>
                                    <div class="fw-bold small" style="font-size: 13.5px;">อาจารย์อนุมัติครบทุกคนแล้ว ({{ $teacherApprovedCount }}/{{ $totalRequiredTeachers }} ท่าน)</div>
                                    <div style="font-size: 11.5px;">พร้อมกดปุ่ม "ส่งต่อให้เจ้าหน้าที่" ด้านล่างเพื่อส่งเล่มเข้าสู่ด่านเจ้าหน้าที่</div>
                                </div>
                            </div>
                            <span class="badge bg-success rounded-pill px-2.5 py-1" style="font-size: 12px; font-weight: 600;">
                                ครบ 100%
                            </span>
                        </div>
                    @elseif($hasActiveRevision && $docStatus === 'draft')
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-danger-subtle text-danger border border-danger">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fas fa-undo-alt fs-4 text-danger"></i>
                                <div>
                                    <div class="fw-bold small" style="font-size: 13.5px;">ส่งกลับไปแก้ไข (รอนักศึกษาแก้เล่ม)</div>
                                    <div style="font-size: 11.5px;">อนุมัติแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $totalRequiredTeachers ?? 0 }} ท่าน</div>
                                </div>
                            </div>
                            <span class="badge bg-danger rounded-pill px-2.5 py-1" style="font-size: 12px; font-weight: 600;">
                                {{ $teacherApprovedCount ?? 0 }}/{{ $totalRequiredTeachers ?? 0 }}
                            </span>
                        </div>
                    @else
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border" style="background-color: #fffbeb !important; border-color: #fde68a !important;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #fef3c7; color: #d97706; font-size: 16px;">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small" style="font-size: 13.5px;">กำลังรอการอนุมัติจากอาจารย์</div>
                                    <div class="text-muted" style="font-size: 11.5px;">อนุมัติแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $totalRequiredTeachers ?? 0 }} ท่าน</div>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-2.5 py-1 flex-shrink-0" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 12px; font-weight: 600;">
                                {{ $teacherApprovedCount ?? 0 }}/{{ $totalRequiredTeachers ?? 0 }}
                            </span>
                        </div>
                    @endif

                    {{-- รายชื่อประธานและกรรมการ --}}
                    <label class="form-label small fw-semibold text-secondary mb-2" style="font-size: 13px;">รายชื่ออาจารย์ผู้รับผิดชอบโครงงานนี้:</label>
                    <div class="list-group rounded-3 border mb-2 overflow-hidden" style="border-color: #e2e8f0 !important;">
                        @if(isset($teacherApprovalList) && is_array($teacherApprovalList))
                            @foreach($teacherApprovalList as $adv)
                                @php
                                    $advObj = null;
                                    if ($adv['role'] === 'president' || $adv['role'] === 'advisor_president') {
                                        $advObj = $advisors['president'] ?? null;
                                    } elseif ($adv['role'] === 'committee_1') {
                                        $advObj = $advisors['committee_1'] ?? null;
                                    } elseif ($adv['role'] === 'committee_2') {
                                        $advObj = $advisors['committee_2'] ?? null;
                                    }
                                    $advPic = !empty($advObj->profile_picture) ? asset($advObj->profile_picture) : null;
                                @endphp
                                <div class="list-group-item d-flex align-items-center justify-content-between flex-wrap gap-2 p-3 bg-white {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #f1f5f9 !important;">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        @if(!empty($advPic))
                                            <img src="{{ $advPic }}" alt="{{ $adv['name'] }}" class="rounded-circle border flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover;">
                                        @else
                                            <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; font-size: 13px;">
                                                {{ mb_substr($adv['name'], 0, 1) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center gap-1 mb-0.5">
                                                <strong class="text-dark small text-truncate" style="font-size: 12.5px;" title="{{ $adv['name'] }}">{{ $adv['name'] }}</strong>
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                @if($adv['role'] === 'president' || $adv['role'] === 'advisor_president')
                                                    <span class="text-dark fw-medium"><i class="fas fa-crown me-1 text-dark"></i>{{ $adv['role_label'] }}</span>
                                                @else
                                                    <span class="text-primary fw-medium"><i class="fas fa-user-check me-1 text-primary"></i>{{ $adv['role_label'] }}</span>
                                                @endif
                                                @if($adv['is_approved'])
                                                    <span class="text-success ms-1 small">• {{ $adv['approved_at'] ?? 'อนุมัติแล้ว' }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0 d-flex align-items-center gap-2 ms-3 flex-wrap justify-content-end">
                                        @if($adv['is_approved'])
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                <i class="fas fa-check-circle me-1"></i>อนุมัติแล้ว
                                            </span>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs" 
                                                    style="font-size: 11px; height: 28px;"
                                                    onclick="executeTeacherAction('revoke', '{{ $adv['id'] }}', '{{ $adv['name'] }}', '{{ $adv['role_label'] }}')"
                                                    title="คลิกเพื่อยกเลิกการอนุมัติ">
                                                <i class="fas fa-undo-alt" style="font-size: 9.5px;"></i>
                                                <span>ยกเลิก</span>
                                            </button>
                                        @elseif(!empty($adv['is_revision_requested']))
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                <i class="fas fa-undo-alt me-1"></i>ส่งกลับไปแก้ไข
                                            </span>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-secondary rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs" 
                                                    style="font-size: 11px; height: 28px;"
                                                    onclick="executeTeacherAction('cancel_revision', '{{ $adv['id'] }}', '{{ $adv['name'] }}', '{{ $adv['role_label'] }}')"
                                                    title="คลิกเพื่อยกเลิกคำสั่งส่งกลับไปแก้ไขของอาจารย์ท่านนี้">
                                                <i class="fas fa-undo" style="font-size: 9.5px;"></i>
                                                <span>ยกเลิก</span>
                                            </button>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                <i class="fas fa-clock me-1"></i>รออนุมัติ
                                            </span>
                                            @if(!empty($isPassed50Drafting) || $docStatus === 'draft')
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-secondary rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 opacity-50" 
                                                        style="font-size: 11px; height: 28px; cursor: not-allowed;" 
                                                        disabled
                                                        title="นักศึกษายังอยู่ในขั้นตอนจัดทำเล่ม ยังไม่ได้กดยืนยันส่งตรวจ">
                                                    <i class="fas fa-ban" style="font-size: 9.5px;"></i>
                                                    <span>ยังไม่ส่งตรวจ</span>
                                                </button>
                                            @else
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-primary rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-medium" 
                                                        style="font-size: 11px; height: 28px;"
                                                        onclick="executeTeacherAction('approve', '{{ $adv['id'] }}', '{{ $adv['name'] }}', '{{ $adv['role_label'] }}')"
                                                        title="คลิกเพื่ออนุมัติแทน">
                                                    <i class="fas fa-check" style="font-size: 9.5px;"></i>
                                                    <span>อนุมัติแทน</span>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-medium" 
                                                        style="font-size: 11px; height: 28px;"
                                                        onclick="executeTeacherAction('request_revision', '{{ $adv['id'] }}', '{{ $adv['name'] }}', '{{ $adv['role_label'] }}')"
                                                        title="ส่งกลับไปแก้ไขในนามอาจารย์ท่านนี้">
                                                    <i class="fas fa-undo-alt" style="font-size: 9.5px;"></i>
                                                    <span>ส่งกลับไปแก้</span>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                @else
                    {{-- =========================================================
                         แบบที่ 2: ขั้นตอนการตรวจรับและอนุมัติของเจ้าหน้าที่
                         ========================================================= --}}
                    @if($project->status_project === 'success')
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-success-subtle text-success border border-success">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-award fs-4 text-success"></i>
                                <div>
                                    <div class="fw-bold small">ผ่านโครงงานสมบูรณ์แล้ว (100%)</div>
                                    <div style="font-size: 11px;">โครงงานเสร็จสิ้นกระบวนการทั้งหมดเรียบร้อยแล้ว</div>
                                </div>
                            </div>
                            <span class="badge bg-success rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                                สำเร็จแล้ว
                            </span>
                        </div>
                    @else
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background: #dbeafe; color: #2563eb; font-size: 15px;">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small" style="font-size: 13px;">ขั้นตอนปัจจุบัน: <span style="color: #1d4ed8;">{{ $currentStageLabel ?? '-' }}</span></div>
                                    <div class="text-muted" style="font-size: 11px;">อาจารย์อนุมัติครบแล้ว พร้อมให้เจ้าหน้าที่หรือแอดมินอนุมัติ</div>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-2.5 py-1" style="background: #ffffff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 11.5px; font-weight: 600;">
                                {{ !empty($isCoop) ? 'สหกิจศึกษา' : ($project->status_project === 'wait' ? 'รอบ 50%' : 'รอบ 100%') }}
                            </span>
                        </div>
                    @endif

                    {{-- สรุปข้อมูลโครงงานและสถานะกรรมการอาจารย์ --}}
                    <div class="card bg-light border p-3 rounded-3 mb-3 text-start">
                        <div class="small text-secondary mb-1.5">
                            <strong class="text-dark">โครงงาน:</strong> {{ $project->title_th ?: $project->title_en }}
                        </div>
                        <div class="small text-secondary mb-1.5">
                            <strong class="text-dark">ประเภท:</strong> {{ !empty($isCoop) ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }} • ปี {{ $project->project_year }}
                        </div>
                        <div class="small text-secondary d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-1">
                                <strong class="text-dark">คณะกรรมการอาจารย์:</strong> 
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 ms-1">
                                    <i class="fas fa-check-circle me-1"></i>อนุมัติครบ {{ $teacherApprovedCount }}/{{ $totalRequiredTeachers }} ท่าน
                                </span>
                            </div>
                            <a class="btn btn-sm btn-link text-decoration-none p-0 small text-primary" data-bs-toggle="collapse" href="#collapseOfficerTeacherList" role="button" aria-expanded="false" style="font-size: 11.5px;">
                                <i class="fas fa-chevron-down me-1"></i>ดูรายชื่ออาจารย์
                            </a>
                        </div>

                        {{-- รายชื่ออาจารย์แบบย่อ (เปิดดูได้เผื่อต้องการย้อนสถานะ) --}}
                        <div class="collapse mt-2 pt-2 border-top" id="collapseOfficerTeacherList">
                            <div class="list-group list-group-flush rounded-2 overflow-hidden border">
                                @if(isset($teacherApprovalList) && is_array($teacherApprovalList))
                                    @foreach($teacherApprovalList as $adv)
                                        <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-2.5 bg-white small">
                                            <div>
                                                <strong class="text-dark" style="font-size: 12px;">{{ $adv['name'] }}</strong>
                                                <span class="text-muted" style="font-size: 10.5px;">({{ $adv['role_label'] }})</span>
                                            </div>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0 d-inline-flex align-items-center gap-1 shadow-2xs" 
                                                    style="font-size: 10.5px; height: 24px;"
                                                    onclick="executeTeacherAction('revoke', '{{ $adv['id'] }}', '{{ $adv['name'] }}', '{{ $adv['role_label'] }}')"
                                                    title="คลิกเพื่อยกเลิกการอนุมัติของอาจารย์ท่านนี้">
                                                <i class="fas fa-undo-alt" style="font-size: 9px;"></i>
                                                <span>ยกเลิก</span>
                                            </button>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- [บล็อกระบุเจ้าหน้าที่ผู้รับผิดชอบ (กระชับ ไม่มีป้ายซ้ำซ้อน)] --}}
                    <div class="mb-3 text-start">
                        <label class="form-label small fw-bold text-dark mb-1.5">
                            <i class="fas fa-user-shield text-primary me-1"></i> เจ้าหน้าที่ผู้รับผิดชอบการตรวจรับ:
                        </label>
                        
                        @php
                            $dispDuty = !empty($isCoop) ? 'coop' : 'project';
                            $dispOfficer = $responsibleOfficer ?? $officers->firstWhere('officer_duty', $dispDuty) ?? $officers->first();
                            $dispDutyLabel = !empty($isCoop) ? 'เจ้าหน้าที่ดูแลสหกิจศึกษา' : 'เจ้าหน้าที่ดูแลการเรียนรู้อิสระ';
                        @endphp
                        <div class="d-flex align-items-center justify-content-between p-2.5 px-3 bg-white rounded-3 border flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 14px;">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div>
                                    <strong class="text-dark small d-block" style="font-size: 12.5px;">{{ $dispOfficer->name ?? $dispDutyLabel }}</strong>
                                    <span class="text-muted" style="font-size: 11px;">
                                        {{ $dispDutyLabel }}@if(!empty($dispOfficer->email)) • {{ $dispOfficer->email }}@endif
                                    </span>
                                </div>
                            </div>
                            <input type="hidden" id="selectAdminOfficer" value="{{ $dispOfficer->id ?? '' }}">
                        </div>
                    </div>

                    {{-- รายชื่อสมาชิกในกลุ่ม --}}
                    <label class="form-label small fw-bold text-dark mb-1.5">
                        <i class="fas fa-users text-primary me-1"></i> นักศึกษาในกลุ่ม ({{ $members->count() }} คน):
                    </label>
                    <div class="list-group rounded-3 border mb-1">
                        @forelse($members as $m)
                            @php
                                $cleanMName = preg_replace('/^(นาย|นางสาว|นาง|ด\.ช\.|ด\.ญ\.)\s*/u', '', $m->name ?? '');
                                $mInitial = mb_substr($cleanMName ?: ($m->name ?? 'น'), 0, 1);
                            @endphp
                            <div class="list-group-item d-flex align-items-center gap-2 p-2 px-3 bg-white {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 26px; height: 26px; font-size: 11px; background: #f1f5f9; color: #475569;">
                                    {{ $mInitial }}
                                </div>
                                <div class="small">
                                    <span class="text-dark fw-medium">{{ $m->name }}</span>
                                    <span class="text-muted">({{ $m->student_id }})</span>
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item small text-muted text-center py-2">ไม่มีข้อมูลสมาชิก</div>
                        @endforelse
                    </div>
                @endif
            </div>

            {{-- ส่วนท้าย Modal (ปุ่ม Actions สลับตามขั้นตอน) --}}
            <div class="modal-footer bg-light border-top py-2.5 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                {{-- [ฝั่งซ้ายล่าง: แสดงสถานะหรือปุ่มตามขั้นตอน (ใช้ปุ่ม X ด้านบนปิด Modal)] --}}
                <div>
                    @if(!$isStageOfficer)
                        @if($hasActiveRevision && $docStatus === 'draft')
                            <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                                <i class="fas fa-undo-alt me-1"></i> เล่มอยู่ในสถานะส่งกลับไปแก้ไข
                            </span>
                        @endif
                    @else
                        {{-- ด่านเจ้าหน้าที่: แสดงปุ่มส่งกลับไปแก้เฉพาะเมื่อยังไม่อนุมัติขั้นตอน หากอนุมัติแล้วต้องกดยกเลิกอนุมัติก่อน --}}
                        @if($hasActiveRevision && $docStatus === 'draft')
                            <button type="button" 
                                    id="btnToggleTeacherRevision"
                                    class="btn btn-sm btn-outline-warning rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                    style="font-size: 12.5px;"
                                    onclick="executeTeacherRevision('cancel')"
                                    title="คลิกเพื่อยกเลิกคำสั่งส่งกลับไปแก้ไข">
                                <i class="fas fa-undo me-1"></i>
                                <span>ยกเลิกส่งกลับไปแก้</span>
                            </button>
                        @elseif(empty($canRevoke) && ($project->status_project ?? '') !== 'success' && ($docStatus ?? '') !== 'approved')
                            <button type="button" 
                                    id="btnToggleTeacherRevision"
                                    class="btn btn-sm btn-outline-danger rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                    style="font-size: 12.5px;"
                                    onclick="executeTeacherRevision('request')"
                                    title="ส่งเล่มโครงงานกลับไปให้นักศึกษาแก้ไข">
                                <i class="fas fa-undo-alt me-1"></i>
                                <span>ส่งกลับไปแก้ไข</span>
                            </button>
                        @endif
                    @endif
                </div>

                {{-- [ฝั่งขวาล่าง: สลับตามขั้นตอน] --}}
                @if(!$isStageOfficer)
                    {{-- ขั้นอาจารย์: ปุ่มส่งต่อให้เจ้าหน้าที่ (จะกดได้ก็ต่อเมื่อกดอนุมัติครบทุกคนแล้วเท่านั้น) --}}
                    @if($isAllTeachersApproved)
                        <button type="button" 
                                id="btnForwardToOfficer"
                                class="btn btn-sm btn-success rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5" 
                                style="font-size: 13px;"
                                onclick="executeForwardOfficer()"
                                title="ส่งต่อเล่มโครงงานไปยังเจ้าหน้าที่">
                            <i class="fas fa-paper-plane me-1"></i>
                            <span>ส่งต่อให้เจ้าหน้าที่</span>
                        </button>
                    @else
                        <button type="button" 
                                id="btnForwardToOfficer"
                                class="btn btn-sm btn-secondary rounded-3 px-4 shadow-none d-inline-flex align-items-center gap-1.5 opacity-50" 
                                style="font-size: 13px; cursor: not-allowed;" 
                                disabled
                                title="จะกดส่งต่อได้เมื่อกดอนุมัติแทนอาจารย์ครบทุกคนแล้วเท่านั้น (ปัจจุบัน {{ $teacherApprovedCount }}/{{ $totalRequiredTeachers }})">
                            <i class="fas fa-paper-plane me-1"></i>
                            <span>ส่งต่อให้เจ้าหน้าที่</span>
                        </button>
                    @endif
                @else
                    {{-- ขั้นเจ้าหน้าที่: ปุ่มยืนยันอนุมัติตามขั้นตอน --}}
                    @if($project->status_project !== 'success')
                        <button type="button" 
                                id="btnConfirmApproveStage"
                                class="btn btn-sm btn-success rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                style="font-size: 13px;"
                                onclick="executeApproveStage()"
                                title="คลิกเพื่อยืนยันอนุมัติขั้นตอน">
                            <i class="fas fa-check-circle"></i>
                            <span>ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

{{-- =========================================================================
     ก้อน: Modal อนุมัติทางลัดสำหรับ Admin (#modalShortcutApproval)
     =========================================================================
     • ทำงานก่อน: แอดมินคลิกปุ่ม "อนุมัติทางลัด" บนแถบ Header (#btnShowShortcutApproval)
     • ทำงาน: แสดงตัวเลือกให้แอดมินอนุมัติผ่านสอบ 50% หรือสอบ 100% เสร็จเลยได้ทันที
     • ทำงานต่อ: เรียกฟังก์ชัน executeApproveFromShortcutModal() ส่ง AJAX ไปยัง approveStage
--}}
@if($project->status_project !== 'success')
<div class="modal fade" id="modalShortcutApproval" tabindex="-1" aria-labelledby="modalShortcutApprovalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down" style="max-width: 600px;">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            {{-- ส่วนหัว Modal --}}
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 17px;">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="modalShortcutApprovalLabel">
                            อนุมัติทางลัด (Admin Shortcut)
                        </h6>
                        <small class="text-muted" style="font-size: 11px;">
                            อนุมัติผ่านขั้นตอนโครงงานโดยตรงโดยไม่ต้องรอขั้นตอนปกติ
                        </small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- ส่วนเนื้อหา Modal --}}
            <div class="modal-body p-3 p-md-4">
                {{-- กล่องสรุปโครงงาน --}}
                <div class="p-3 rounded-3 mb-3 border bg-light">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="badge bg-white text-secondary border">ปี {{ $project->project_year }} • {{ !empty($isCoop) ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}</span>
                        <span class="badge {{ $project->status_project === 'passed_50' ? 'bg-success-subtle text-success border border-success' : 'bg-warning-subtle text-warning-emphasis border border-warning' }}" style="font-size: 11px;">
                            สถานะปัจจุบัน: {{ $project->status_project === 'passed_50' ? 'ผ่าน 50% แล้ว' : ($project->status_project === 'wait' ? 'รอสอบ 50%' : $project->status_project) }}
                        </span>
                    </div>
                    <div class="fw-bold text-dark small" style="font-size: 13.5px;">{{ $project->title_th ?: $project->title_en }}</div>
                </div>

                {{-- ข้อมูลเจ้าหน้าที่ผู้รับผิดชอบโครงงานนี้โดยตรงตามสายงาน (สหกิจ vs โครงงานทั่วไป) --}}
                @php
                    $dispDuty = !empty($isCoop) ? 'coop' : 'project';
                    $dispOfficer = $responsibleOfficer ?? $officers->firstWhere('officer_duty', $dispDuty) ?? $officers->first();
                    $dispDutyLabel = !empty($isCoop) ? 'เจ้าหน้าที่ดูแลสหกิจศึกษา' : 'เจ้าหน้าที่ดูแลการเรียนรู้อิสระ';
                @endphp
                <div class="p-2.5 px-3 rounded-3 border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="fw-bold text-dark small" style="font-size: 13px;">{{ $dispOfficer->name ?? $dispDutyLabel }}</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10.5px;">
                                    {{ $dispDutyLabel }}
                                </span>
                            </div>
                            <div class="text-muted" style="font-size: 11px;">
                                อนุมัติในนามเจ้าหน้าที่ผู้รับผิดชอบโครงงานนี้โดยตรง ({{ $dispOfficer->email ?? '-' }})
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="selectShortcutOfficer" value="{{ $dispOfficer->id ?? '' }}">
                </div>

                {{-- ตัวเลือกที่ 1: สอบ 50% (เฉพาะโครงงานทั่วไป) --}}
                @if(!$isCoop)
                    <div class="card border rounded-3 p-3 mb-3 shadow-2xs {{ $project->status_project === 'passed_50' ? 'border-success-subtle bg-success-subtle bg-opacity-25' : 'border-info-subtle' }}">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-start gap-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #e0f2fe; color: #0284c7; font-size: 15px;">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small" style="font-size: 13.5px;">
                                        สอบ 50% (การสอบก้าวหน้า 50%)
                                    </div>
                                    <div class="text-muted" style="font-size: 11.5px; line-height: 1.4;">
                                        อนุมัติผ่านการสอบก้าวหน้า 50% ทันที ระบบจะรีเซ็ตเล่มเป็นสถานะยกร่างเพื่อให้นักศึกษาจัดทำรอบ 100% ต่อไป
                                    </div>
                                </div>
                            </div>
                            <div class="ms-auto">
                                @if($project->status_project === 'passed_50')
                                    <span class="badge bg-success text-white rounded-pill px-3 py-1.5 shadow-2xs" style="font-size: 11.5px;">
                                        <i class="fas fa-check-circle me-1"></i> ผ่าน 50% แล้ว
                                    </span>
                                @else
                                    <button type="button" 
                                            class="btn btn-sm btn-info text-white rounded-pill px-3 shadow-2xs d-inline-flex align-items-center gap-1.5" 
                                            onclick="executeApproveFromShortcutModal('passed_50')"
                                            style="font-size: 12.5px;">
                                        <i class="fas fa-check"></i>
                                        <span>อนุมัติผ่าน 50%</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ตัวเลือกที่ 2: สอบ 100% (ผ่านเล่มสมบูรณ์ 100% เสร็จเลย) --}}
                <div class="card border border-success-subtle rounded-3 p-3 mb-2 shadow-2xs">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #dcfce7; color: #16a34a; font-size: 15px;">
                                <i class="fas fa-check-double"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small" style="font-size: 13.5px;">
                                    สอบ 100% (ผ่านเล่มสมบูรณ์เสร็จเลย)
                                </div>
                                <div class="text-muted" style="font-size: 11.5px; line-height: 1.4;">
                                    อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ทันที โครงงานสำเร็จการศึกษาเสร็จสิ้นทุกกระบวนการ
                                </div>
                            </div>
                        </div>
                        <div class="ms-auto">
                            <button type="button" 
                                    class="btn btn-sm btn-success rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5" 
                                    onclick="executeApproveFromShortcutModal('success')"
                                    style="font-size: 12.5px;">
                                <i class="fas fa-check-double"></i>
                                <span>อนุมัติผ่าน 100% เสร็จเลย</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endif



{{-- Modal ยืนยันการยกเลิกการอนุมัติ (#modalConfirmRevokeApproval) --}}
@if(!empty($canRevoke))
<div class="modal fade" id="modalConfirmRevokeApproval" tabindex="-1" aria-labelledby="modalConfirmRevokeApprovalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 480px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-danger-subtle border-bottom border-danger-subtle py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-size: 15px;">
                        <i class="fas fa-undo-alt"></i>
                    </div>
                    <h6 class="modal-title fw-bold text-danger mb-0" id="modalConfirmRevokeApprovalLabel">
                        ยืนยันการยกเลิกการอนุมัติ
                    </h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="text-center mb-3">
                    <div class="display-6 text-danger mb-2">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">ต้องการยกเลิกการอนุมัติใช่หรือไม่?</h5>
                    <p class="text-muted small mb-0">
                        คุณกำลังจะยกเลิก <strong>{{ $revokeStageLabel ?? 'การอนุมัติ' }}</strong> สำหรับโครงงานนี้
                    </p>
                </div>

                <div class="card bg-light border p-3 rounded-3 mb-3 text-start">
                    <div class="small text-secondary mb-1">
                        <strong>โครงงาน:</strong> {{ $project->title_th ?: $project->title_en }}
                    </div>
                    @php
                        $adminIsWaitExam = (($docStatus ?? '') === 'waiting_exam') || in_array($project->status_project ?? '', ['waiting_exam_50', 'waiting_exam_100']);
                        $adminIsCoop = (($project->type ?? '') === 'coop');
                        $adminRevokeBadgeClass = $project->status_project === 'success'
                            ? 'bg-success'
                            : ($adminIsWaitExam ? 'bg-warning text-dark' : 'bg-info');
                        $adminRevokeStatusText = match(true) {
                            $project->status_project === 'success' => 'ผ่านโครงงานแล้ว',
                            $adminIsWaitExam && $adminIsCoop => 'รอสอบสหกิจศึกษา',
                            $adminIsWaitExam && in_array($project->status_project, ['wait', 'waiting_exam_50']) => 'รอสอบก้าวหน้า 50%',
                            $adminIsWaitExam => 'รอสอบเล่มสมบูรณ์ 100%',
                            $project->status_project === 'passed_50' => 'ผ่านสอบ 50% แล้ว',
                            default => $currentStageLabel ?? 'รอตรวจ',
                        };
                    @endphp
                    <div class="small text-secondary mb-1">
                        <strong>สถานะปัจจุบัน:</strong> 
                        <span class="badge {{ $adminRevokeBadgeClass }} rounded-pill">
                            {{ $adminRevokeStatusText }}
                        </span>
                    </div>
                    <div class="small text-secondary">
                        <strong>ผลที่จะเกิดขึ้น:</strong> 
                        <span class="text-danger fw-semibold">
                            สถานะจะถูกย้อนกลับไปขั้นตอนก่อนหน้า
                        </span>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">
                    ไม่ยกเลิก
                </button>
                <button type="button" 
                        id="btnConfirmRevokeStage" 
                        class="btn btn-sm btn-danger rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                        onclick="executeRevokeStage()">
                    <i class="fas fa-undo-alt"></i>
                    <span>ยืนยันยกเลิกการอนุมัติ</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endif

{{-- สคริปต์จัดการหน้าตรวจเล่มแอดมิน (ใช้ Modal มาตรฐานระบบ window.showConfirmActionModal + iziToast) --}}
<script>
    // 0. ผูก Event เลือกโครงงานหน้า Landing
    $(document).ready(function () {
        $('#selectLandingProject').on('change', function () {
            const pId = $(this).val();
            if (pId) {
                window.location.href = '{{ route("admin.projects.document") }}?id=' + pId;
            }
        });
    });

    // 1. สลับโหมดเต็มหน้าจอ (Fullscreen)
    function toggleFullscreen() {
        const wrapper = document.getElementById('officerDocWrapper');
        const icon = document.getElementById('iconFullscreen');
        const text = document.getElementById('textFullscreen');
        if (!wrapper) return;

        wrapper.classList.toggle('is-fullscreen');
        const isFull = wrapper.classList.contains('is-fullscreen');

        if (icon) {
            icon.className = isFull ? 'fas fa-compress' : 'fas fa-expand';
        }
        if (text) {
            text.innerText = isFull ? 'ย่อขนาด' : 'เต็มจอ';
        }
        document.body.style.overflow = isFull ? 'hidden' : '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const wrapper = document.getElementById('officerDocWrapper');
            if (wrapper && wrapper.classList.contains('is-fullscreen')) {
                toggleFullscreen();
            }
        }
    });

    // 2. อนุมัติขั้นตอนโครงงาน (ระบุระยะ 50% หรือ 100%) ผ่าน SweetAlert2
    function executeApproveStageDirect(stage, officerId = null) {
        let titleText = 'ยืนยันการอนุมัติขั้นตอน?';
        let descHtml = '';
        if (stage === 'passed_50') {
            titleText = 'อนุมัติผ่านการสอบก้าวหน้า 50%?';
            descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          ระบบจะปรับสถานะโครงงานเป็น <strong>"ผ่าน 50%"</strong><br>
                          และเปิดให้นักศึกษาจัดทำเล่มโครงงานฉบับสมบูรณ์ 100% ต่อไป
                        </div>`;
        } else if (stage === 'success') {
            titleText = 'อนุมัติผ่านสมบูรณ์ 100% ทันที?';
            descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          ระบบจะปรับสถานะโครงงานเป็น <strong>"ผ่านสมบูรณ์ 100% (สำเร็จการศึกษา)"</strong><br>
                          และสิ้นสุดกระบวนการตรวจรับเล่มโครงงานทั้งหมด
                        </div>`;
        } else {
            descHtml = 'คุณต้องการอนุมัติโครงงานนี้ใช่หรือไม่?';
        }

        if (!officerId) {
            const offSelect = document.getElementById('selectShortcutOfficer') || document.getElementById('selectAdminOfficer');
            if (offSelect) officerId = offSelect.value;
        }

        const doApproveDirect = function() {
            fetch('{{ route("admin.projects.approve.stage") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    project_id: '{{ $project->id ?? "" }}',
                    stage: stage,
                    officer_id: officerId
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
                return data;
            })
            .then(data => {
                if (data.success) {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({ title: 'สำเร็จ!', message: data.message || '', position: 'topRight' });
                    }
                    setTimeout(() => window.location.reload(), 800);
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาดในการอนุมัติ', position: 'topRight' });
                }
            })
            .catch(err => {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: titleText,
                message: descHtml,
                btnText: '<i class="fas fa-check me-1"></i> ยืนยันอนุมัติ',
                btnClass: 'btn-primary',
                iconClass: 'fas fa-check-circle',
                iconBoxClass: 'bg-primary-subtle text-primary',
                onConfirm: doApproveDirect
            });
        } else if (confirm(titleText)) {
            doApproveDirect();
        }
    }

    // 2.0 ฟังก์ชันเรียกอนุมัติจากใน Modal อนุมัติทางลัด (#modalShortcutApproval)
    function executeApproveFromShortcutModal(stage) {
        const modalEl = document.getElementById('modalShortcutApproval');
        if (modalEl && typeof bootstrap !== 'undefined') {
            const m = bootstrap.Modal.getInstance(modalEl);
            if (m) m.hide();
        }
        const offSelect = document.getElementById('selectShortcutOfficer');
        const officerId = offSelect ? offSelect.value : null;
        executeApproveStageDirect(stage, officerId);
    }

    // 2.1 อนุมัติขั้นตอนผ่าน Modal (Approve Stage)
    function executeApproveStage() {
        const btn = document.getElementById('btnConfirmApproveStage');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...';
        }

        const officerSelectEl = document.getElementById('selectAdminOfficer');
        const officerIdVal = officerSelectEl ? officerSelectEl.value : null;

        fetch('{{ route("admin.projects.approve.stage") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                project_id: '{{ $project->id ?? "" }}',
                officer_id: officerIdVal
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const modalEl = document.getElementById('modalTeacherApprovals') || document.getElementById('modalOfficerApproval');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const m = bootstrap.Modal.getInstance(modalEl);
                    if (m) m.hide();
                }
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({ title: 'สำเร็จ!', message: data.message || '', position: 'topRight' });
                }
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาดในการอนุมัติ', position: 'topRight' });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}';
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'ขัดข้อง', message: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', position: 'topRight' });
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}';
            }
        });
    }

    // 3. ขอยกเลิกการอนุมัติ (Revoke Stage)
    function executeRevokeStage() {
        const btn = document.getElementById('btnConfirmRevokeStage');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังยกเลิก...';
        }

        fetch('{{ route("admin.projects.revoke.stage") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                project_id: '{{ $project->id ?? "" }}'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const modalEl = document.getElementById('modalConfirmRevokeApproval');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const m = bootstrap.Modal.getInstance(modalEl);
                    if (m) m.hide();
                }
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({ title: 'ยกเลิกเรียบร้อย!', message: data.message || '', position: 'topRight' });
                }
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาดในการยกเลิก', position: 'topRight' });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-undo-alt me-1"></i> ยืนยันยกเลิกการอนุมัติ';
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'ขัดข้อง', message: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', position: 'topRight' });
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-undo-alt me-1"></i> ยืนยันยกเลิกการอนุมัติ';
            }
        });
    }

    // 4. จัดการอนุมัติ, ยกเลิก หรือส่งกลับไปแก้ไขแทนอาจารย์ (เปิด Modal ยืนยัน โดยซ่อน Modal หลักก่อนเพื่อไม่ให้ทับกัน)
    function executeTeacherAction(action, advisorId, advisorName, roleLabel) {
        const modalEl = document.getElementById('modalTeacherApprovals');
        const teacherModal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;

        // ซ่อน Modal หลักก่อนเปิด Modal ยืนยัน เพื่อไม่ให้ซ้อนทับกัน
        if (teacherModal) {
            teacherModal.hide();
        }

        let titleText = 'ยืนยันการอนุมัติแทนอาจารย์?';
        let descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          คุณต้องการอนุมัติเล่มแทนอาจารย์:<br>
                          <strong class="text-primary fs-6">${advisorName || 'อาจารย์'}</strong>${roleLabel ? ` <span class="badge bg-light text-muted border">${roleLabel}</span>` : ''}<br>
                          ใช่หรือไม่?
                        </div>`;
        let confirmText = '<i class="fas fa-check me-1"></i> ยืนยันอนุมัติ';
        let confirmColor = '#2563eb';
        let iconType = 'question';

        if (action === 'request_revision') {
            titleText = 'ส่งกลับไปแก้ไขในนามอาจารย์?';
            descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          คุณต้องการส่งเล่มโครงงานกลับไปให้นักศึกษาแก้ไขในนามของ:<br>
                          <strong class="text-danger fs-6">${advisorName || 'อาจารย์'}</strong>${roleLabel ? ` <span class="badge bg-light text-muted border">${roleLabel}</span>` : ''}<br>
                          <span class="text-danger small">(ระบบจะปลดล็อกเอกสารให้นักศึกษาแก้ไขเล่มได้)</span>
                        </div>`;
            confirmText = '<i class="fas fa-undo-alt me-1"></i> ยืนยันส่งกลับไปแก้';
            confirmColor = '#dc2626';
            iconType = 'warning';
        } else if (action === 'cancel_revision') {
            titleText = 'ยกเลิกคำสั่งส่งกลับไปแก้ไข?';
            descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          คุณต้องการยกเลิกคำสั่งส่งกลับไปแก้ไขของ:<br>
                          <strong class="text-dark fs-6">${advisorName || 'อาจารย์'}</strong>${roleLabel ? ` <span class="badge bg-light text-muted border">${roleLabel}</span>` : ''}<br>
                          ใช่หรือไม่?
                        </div>`;
            confirmText = '<i class="fas fa-undo me-1"></i> ยืนยันยกเลิก';
            confirmColor = '#2563eb';
            iconType = 'question';
        } else if (action === 'revoke') {
            titleText = 'ยืนยันยกเลิกการอนุมัติ?';
            descHtml = `<div class="text-secondary small mt-1" style="font-size: 13px; line-height: 1.6;">
                          คุณต้องการยกเลิกการอนุมัติของ:<br>
                          <strong class="text-danger fs-6">${advisorName || 'อาจารย์'}</strong>${roleLabel ? ` <span class="badge bg-light text-muted border">${roleLabel}</span>` : ''}<br>
                          และปรับสถานะกลับเป็น <strong>"ยังไม่อนุมัติ"</strong> ใช่หรือไม่?
                        </div>`;
            confirmText = '<i class="fas fa-undo-alt me-1"></i> ยืนยันยกเลิก';
            confirmColor = '#dc2626';
            iconType = 'warning';
        }

        const doTeacherAction = function() {
            fetch('{{ route("admin.projects.approve.teacher") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    project_id: '{{ $project->id ?? "" }}',
                    advisor_id: advisorId,
                    action: action
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
                return data;
            })
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'ไม่สามารถดำเนินการได้', position: 'topRight' });
                }
            })
            .catch(err => {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: titleText,
                message: descHtml,
                btnText: confirmText,
                btnClass: (action === 'revoke' || action === 'request_revision') ? 'btn-danger' : 'btn-success',
                iconClass: (action === 'revoke' || action === 'request_revision') ? 'fas fa-exclamation-triangle' : 'fas fa-check-circle',
                iconBoxClass: (action === 'revoke' || action === 'request_revision') ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success',
                onConfirm: doTeacherAction
            });
            if (teacherModal) {
                $('#modalConfirmAction').one('hidden.bs.modal', function() {
                    // เปิด Modal หลักกลับถ้าผู้ใช้กดยกเลิก (ไม่ได้กดยืนยัน)
                });
            }
        } else if (confirm(titleText)) {
            doTeacherAction();
        }
    }

    // สำหรับรองรับฟังก์ชันเดิม (Wrapper)
    function executeApproveTeacher(advisorId, advisorName) {
        executeTeacherAction('approve', advisorId, advisorName, '');
    }

    // 4.1 ส่งเล่มกลับไปแก้ไข หรือ ยกเลิกส่งกลับไปแก้ไข (ซ่อน Modal ก่อนเปิดระบุเหตุผลเพื่อไม่ให้ซ้อนทับกัน)
    function executeTeacherRevision(actionType) {
        const isCancel = (actionType === 'cancel');
        const modalEl = document.getElementById('modalTeacherApprovals');
        const teacherModal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;

        // ซ่อน Modal แสดงสถานะก่อนเพื่อไม่ให้ Backdrop และหน้าต่างซ้อนทับกัน
        if (teacherModal) {
            teacherModal.hide();
        }

        const doRevision = function() {
            fetch('{{ url("/collabora/comments") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(isCancel ? {
                    action: 'cancel_revision',
                    project_id: '{{ $project->id ?? "" }}'
                } : {
                    action: 'request_revision',
                    project_id: '{{ $project->id ?? "" }}',
                    reason: 'ส่งเล่มโครงงานกลับไปแก้ไข'
                })
            })
            .then(res => {
                if (!res.ok) throw new Error('เครือข่ายขัดข้อง');
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'ข้อผิดพลาด', message: data.message || 'ไม่สามารถดำเนินการได้', position: 'topRight' });
                }
            })
            .catch(err => {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: isCancel ? 'ยกเลิกคำสั่งส่งกลับไปแก้ไข?' : 'ยืนยันส่งให้นักศึกษาแก้ไขเอกสาร?',
                message: isCancel
                    ? 'คุณต้องการยกเลิกคำสั่งส่งกลับไปแก้ไขของโครงงานนี้ใช่หรือไม่?'
                    : 'คุณต้องการส่งเล่มโครงงานนี้ให้นักศึกษาแก้ไขเอกสารใช่หรือไม่?<br><span class="text-danger small mt-1 d-inline-block">(ระบบจะปลดล็อกเอกสารให้นักศึกษาเข้าไปแก้ไขเล่มได้)</span>',
                btnText: isCancel ? '<i class="fas fa-undo me-1"></i> ยืนยันยกเลิกคำสั่ง' : '<i class="fas fa-undo-alt me-1"></i> ส่งให้นักศึกษาแก้ไข',
                btnClass: isCancel ? 'btn-primary' : 'btn-danger',
                iconClass: isCancel ? 'fas fa-undo' : 'fas fa-undo-alt',
                iconBoxClass: isCancel ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger',
                onConfirm: doRevision
            });
        } else if (confirm(isCancel ? 'ต้องการยกเลิกคำสั่งส่งกลับไปแก้ไขใช่หรือไม่?' : 'ต้องการส่งเล่มโครงงานนี้ให้นักศึกษาแก้ไขเอกสารใช่หรือไม่?'))   {
            doRevision();
        }
    }

    // 5. ส่งต่อเจ้าหน้าที่ทันทีผ่าน Modal มาตรฐานระบบ (ซ่อน Modal หลักก่อนเพื่อไม่ให้ทับกัน)
    function executeForwardOfficer() {
        const modalEl = document.getElementById('modalTeacherApprovals');
        const teacherModal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
        if (teacherModal) {
            teacherModal.hide();
        }

        const doForward = function() {
            fetch('{{ route("admin.projects.forward.officer") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ project_id: '{{ $project->id ?? "" }}' })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
                return data;
            })
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาด', position: 'topRight' });
                }
            })
            .catch(err => {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันส่งต่อให้เจ้าหน้าที่?',
                message: 'อาจารย์อนุมัติครบทุกคนแล้ว คุณต้องการส่งต่อเล่มเอกสารไปยังขั้นตอน <strong>"เจ้าหน้าที่ตรวจรับ"</strong> ใช่หรือไม่?',
                btnText: '<i class="fas fa-paper-plane me-1"></i> ยืนยันส่งต่อ',
                btnClass: 'btn-success',
                iconClass: 'fas fa-paper-plane',
                iconBoxClass: 'bg-success-subtle text-success',
                onConfirm: doForward
            });
        } else if (confirm('ยืนยันส่งต่อเล่มเอกสารไปยังขั้นตอนเจ้าหน้าที่ตรวจรับใช่หรือไม่?')) {
            doForward();
        }
    }

    // 6. Super Pass 100% ผ่าน Modal มาตรฐานระบบ
    function executeSuperApprove() {
        const doSuper = function() {
            fetch('{{ route("admin.projects.super.approve") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ project_id: '{{ $project->id ?? "" }}' })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
                return data;
            })
            .then(data => {
                if (data.success) {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({ title: 'Super Pass สำเร็จ!', message: data.message || '', position: 'topRight' });
                    }
                    setTimeout(() => location.reload(), 800);
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาด', position: 'topRight' });
                }
            })
            .catch(err => {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'คำเตือน: ยืนยัน Super Pass 100%?',
                message: '<span class="text-danger">ระบบจะ <strong>ข้ามขั้นตอนทั้งหมด</strong> และปรับสถานะโครงงานนี้เป็น <strong>"ผ่านสมบูรณ์ 100% สำเร็จการศึกษา"</strong> ทันทีในคลิกเดียว!<br><br>คุณแน่ใจว่าต้องการทำรายการนี้ใช่หรือไม่?</span>',
                btnText: '<i class="fas fa-bolt me-1"></i> ยืนยัน Super Pass',
                btnClass: 'btn-danger',
                iconClass: 'fas fa-bolt',
                iconBoxClass: 'bg-danger-subtle text-danger',
                onConfirm: doSuper
            });
        } else if (confirm('ยืนยัน Super Pass 100% ข้ามขั้นตอนทั้งหมดใช่หรือไม่?')) {
            doSuper();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ระบบเผยแพร่ / ยกเลิกเผยแพร่โครงงานสู่สาธารณะ (Admin) ใช้ Modal มาตรฐานระบบ
    |--------------------------------------------------------------------------
    */
    function runAdminPublishFetch(url, projectId, successTitle) {
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ project_id: projectId })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
            return data;
        })
        .then(data => {
            if (data.success) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({ title: successTitle, message: data.message || '', position: 'topRight' });
                }
                setTimeout(() => location.reload(), 800);
            } else if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'เกิดข้อผิดพลาด', position: 'topRight' });
            }
        })
        .catch(err => {
            if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: err.message, position: 'topRight' });
            }
        });
    }

    function confirmPublishProject(projectId, projectTitle) {
        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันการเผยแพร่โครงงาน?',
                message: 'คุณต้องการเผยแพร่โครงงาน <b class="text-dark">"' + projectTitle + '"</b> สู่สาธารณะ/คลังโครงงาน ใช่หรือไม่?<br><span class="text-primary small mt-2 d-inline-block"><i class="fas fa-info-circle me-1"></i>เมื่อเผยแพร่แล้ว สถานะโครงงานจะเปลี่ยนเป็น <b>publish</b></span>',
                btnText: '<i class="fas fa-globe me-1"></i> ยืนยันเผยแพร่',
                btnClass: 'btn-primary',
                iconClass: 'fas fa-globe',
                iconBoxClass: 'bg-primary-subtle text-primary',
                onConfirm: function() {
                    runAdminPublishFetch('{{ route("admin.projects.publish") }}', projectId, 'เผยแพร่สำเร็จ!');
                }
            });
        } else if (confirm('ต้องการเผยแพร่โครงงาน "' + projectTitle + '" สู่สาธารณะใช่หรือไม่?')) {
            runAdminPublishFetch('{{ route("admin.projects.publish") }}', projectId, 'เผยแพร่สำเร็จ!');
        }
    }

    function confirmUnpublishProject(projectId) {
        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยกเลิกการเผยแพร่โครงงาน?',
                message: 'คุณต้องการยกเลิกการเผยแพร่โครงงานนี้ใช่หรือไม่?<br><span class="text-danger small mt-2 d-inline-block">สถานะโครงงานจะถูกย้อนกลับมาเป็น <b>ผ่านสมบูรณ์ (success)</b></span>',
                btnText: '<i class="fas fa-undo me-1"></i> ยืนยันยกเลิกเผยแพร่',
                btnClass: 'btn-danger',
                iconClass: 'fas fa-undo',
                iconBoxClass: 'bg-danger-subtle text-danger',
                onConfirm: function() {
                    runAdminPublishFetch('{{ route("admin.projects.unpublish") }}', projectId, 'ยกเลิกเผยแพร่สำเร็จ!');
                }
            });
        } else if (confirm('ต้องการยกเลิกการเผยแพร่โครงงานนี้ใช่หรือไม่?')) {
            runAdminPublishFetch('{{ route("admin.projects.unpublish") }}', projectId, 'ยกเลิกเผยแพร่สำเร็จ!');
        }
    }

    function confirmAdminResetOrCancelProject(mode) {
        const decisionModalEl = document.getElementById('modalAdminProjectDecision');
        if (decisionModalEl && (decisionModalEl.classList.contains('show') || $(decisionModalEl).is(':visible'))) {
            const inst = bootstrap.Modal.getInstance(decisionModalEl);
            if (inst) inst.hide();
        }
        const isReset = (mode === 'reset');
        const projectTitle = @json($project->title_th ?? ($project->title_en ?? 'โครงงาน'));
        const title = isReset ? 'ยืนยันล้างสถานะโครงงานเพื่อเริ่มใหม่?' : 'ยืนยันยกเลิกโครงงานนี้?';
        const message = isReset
            ? 'คุณต้องการล้างสถานะโครงงาน <b class="text-dark">"' + projectTitle + '"</b> กลับไปเริ่มต้นใหม่ใช่หรือไม่?<br><span class="text-warning-emphasis small mt-2 d-inline-block"><i class="fas fa-info-circle me-1"></i>ระบบจะรีเซ็ตกลับเป็นรอส่งตรวจให้อาจารย์และสอบใหม่ตั้งแต่ต้น <b>แต่ไฟล์เอกสารเดิมจะยังคงอยู่ครบ</b></span>'
            : 'คุณต้องการยกเลิกโครงงาน <b class="text-dark">"' + projectTitle + '"</b> ใช่หรือไม่?<br><span class="text-danger small mt-2 d-inline-block"><i class="fas fa-exclamation-triangle me-1"></i>โครงงานนี้จะถูกปรับสถานะเป็น <b>ยกเลิก (cancel)</b> ทันที</span>';

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: title,
                message: message,
                btnText: isReset ? '<i class="fas fa-sync-alt me-1"></i> ยืนยันล้างสถานะเริ่มใหม่' : '<i class="fas fa-ban me-1"></i> ยืนยันยกเลิกโครงงาน',
                btnClass: isReset ? 'btn-warning text-dark' : 'btn-danger',
                iconClass: isReset ? 'fas fa-sync-alt' : 'fas fa-ban',
                iconBoxClass: isReset ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger',
                onConfirm: function() {
                    executeAdminResetOrCancelProject(mode);
                }
            });
        } else if (confirm(title)) {
            executeAdminResetOrCancelProject(mode);
        }
    }

    function executeAdminResetOrCancelProject(mode) {
        fetch('{{ route("admin.projects.reset_or_cancel") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                project_id: {{ isset($project) ? $project->id : 'null' }},
                mode: mode
            })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'เครือข่ายขัดข้อง (' + res.status + ')');
            return data;
        })
        .then(data => {
            if (data.success) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({ title: 'สำเร็จ', message: data.message || '', position: 'topRight' });
                }
                setTimeout(() => window.location.reload(), 800);
            } else if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'เกิดข้อผิดพลาด', message: data.message || 'ไม่สามารถดำเนินการได้', position: 'topRight' });
            }
        })
        .catch(err => {
            if (typeof iziToast !== 'undefined') {
                iziToast.error({ title: 'ขัดข้อง', message: err.message || 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', position: 'topRight' });
            }
        });
    }
</script>

@if(isset($project) && !in_array($project->status_project, ['cancel', 'publish'], true) && empty($isSnapshotVersion))
<div class="modal fade" id="modalAdminProjectDecision" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 500px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #f1f5f9; color: #475569;">
                        <i class="fas fa-sliders-h"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">จัดการการดำเนินโครงงานต่อ (แอดมิน)</h6>
                        <small class="text-muted" style="font-size: 11.5px;">เลือกรูปแบบการดำเนินการสำหรับโครงงานนี้</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4 d-flex flex-column gap-3">
                <div class="p-3 rounded-3 border bg-white shadow-2xs">
                    <div class="fw-bold text-dark mb-1" style="font-size: 13.5px;">
                        <i class="fas fa-sync-alt text-warning me-1.5"></i>1. ล้างสถานะโครงงานนี้ (ทำต่อ / เริ่มใหม่)
                    </div>
                    <p class="text-muted small mb-2.5" style="font-size: 12px; line-height: 1.55;">
                        นักศึกษายังใช้หัวข้อโครงงานเดิม แต่ต้องกลับไปเริ่มขั้นตอนใหม่ตั้งแต่ส่งเล่มให้อาจารย์ตรวจและสอบใหม่ (ระบบจะไม่ลบไฟล์เอกสารเดิม)
                    </p>
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold rounded-3 px-3 w-100" onclick="confirmAdminResetOrCancelProject('reset')">
                        <i class="fas fa-sync-alt me-1"></i> ล้างสถานะโครงงานนี้
                    </button>
                </div>

                <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-10">
                    <div class="fw-bold text-danger mb-1" style="font-size: 13.5px;">
                        <i class="fas fa-ban me-1.5"></i>2. ยกเลิกโครงงานนี้
                    </div>
                    <p class="text-muted small mb-2.5" style="font-size: 12px; line-height: 1.55;">
                        โครงงานนี้จะถูกยกเลิกถาวร (`cancel`) และสมาชิกในกลุ่มจะถูกปรับสถานะเป็นยกเลิกโครงงาน
                    </p>
                    <button type="button" class="btn btn-sm btn-danger fw-semibold rounded-3 px-3 w-100" onclick="confirmAdminResetOrCancelProject('cancel')">
                        <i class="fas fa-ban me-1"></i> ยกเลิกโครงงานนี้
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

