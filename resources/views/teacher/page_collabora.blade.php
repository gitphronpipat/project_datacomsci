<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร Collabora Online สำหรับอาจารย์ (Teacher View-Only Mode)
    |--------------------------------------------------------------------------
    */
    .teacher-doc-wrapper {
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
    .teacher-doc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 12px;
    }

    /* โหมดเต็มจอ In-Window Fullscreen */
    .teacher-doc-wrapper.is-fullscreen {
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

    .teacher-doc-wrapper.is-fullscreen .teacher-doc-header {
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

    .teacher-doc-wrapper.is-fullscreen .editor-viewport {
        flex: 1 1 auto !important;
        height: auto !important;
        min-height: 0 !important;
    }

    /* ฝั่งซ้ายในโหมดเต็มจอ */
    .teacher-doc-wrapper.is-fullscreen .doc-icon-badge {
        width: 30px !important;
        height: 30px !important;
        border-radius: 6px !important;
        font-size: 14px !important;
    }

    .teacher-doc-wrapper.is-fullscreen .doc-title-text {
        font-size: 13.5px !important;
        font-weight: 600 !important;
        line-height: 1.2 !important;
    }

    .teacher-doc-wrapper.is-fullscreen .doc-meta-info {
        display: block !important;
        font-size: 11px !important;
        line-height: 1.2 !important;
        margin-top: 2px !important;
    }

    .teacher-doc-wrapper.is-fullscreen .badge-mode {
        font-size: 10px !important;
        padding: 2px 7px !important;
    }

    /* ฝั่งขวาในโหมดเต็มจอ: ความสูงเท่ากันเป๊ะ 28px แต่คงทรงเดิมของแต่ละปุ่มไว้ */
    .teacher-doc-wrapper.is-fullscreen .header-actions {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        flex-wrap: nowrap !important;
    }

    .teacher-doc-wrapper.is-fullscreen .header-actions .badge,
    .teacher-doc-wrapper.is-fullscreen .header-actions .btn {
        height: 28px !important;
        line-height: 26px !important;
        padding: 0 12px !important;
        font-size: 11.5px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        box-sizing: border-box !important;
        margin: 0 !important;
    }

    /* ปุ่มเต็มจอ/ย่อขนาด */
    .teacher-doc-wrapper.is-fullscreen .btn-fullscreen {
        height: 28px !important;
        line-height: 26px !important;
        padding: 0 11px !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        background: #ffffff !important;
        color: #334155 !important;
        border: 1px solid #cbd5e1 !important;
        font-weight: 500 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        box-sizing: border-box !important;
        margin: 0 !important;
    }

    .teacher-doc-wrapper.is-fullscreen .btn-fullscreen:hover {
        background: #e2e8f0 !important;
        border-color: #94a3b8 !important;
        color: #0f172a !important;
    }

    /* คอนเทนเนอร์ Iframe และแถบเครื่องมือฝั่งขวา */
    .editor-viewport {
        position: relative;
        width: 100%;
        height: calc(100vh - 190px);
        height: calc(100dvh - 190px);
        min-height: 580px;
        background: #f1f5f9;
        display: flex;
        flex-direction: row;
        overflow: hidden;
    }

    .editor-frame-wrapper {
        flex: 1;
        min-width: 0;
        height: 100%;
        position: relative;
    }

    .editor-frame-wrapper iframe {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }



    /* ป้ายและสไตล์การ์ด */
    .doc-icon-badge {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #e0f2fe;
        color: #0284c7;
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
    .header-actions .btn-outline-primary:not(:disabled) {
        background-color: #2b63d4 !important;
        border: 1.5px solid #2b63d4 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-primary:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-primary:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .header-actions .btn-outline-success:not(:disabled) {
        background-color: #239460 !important;
        border: 1.5px solid #239460 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-success:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-success:hover:not(:disabled) i {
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

    .header-actions .btn-outline-secondary:not(:disabled) {
        background-color: #78828e !important;
        border: 1.5px solid #78828e !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .header-actions .btn-outline-secondary:not(:disabled) i {
        color: #ffffff !important;
    }
    .header-actions .btn-outline-secondary:hover:not(:disabled) {
        background-color: #636d79 !important;
        border-color: #636d79 !important;
        color: #ffffff !important;
    }
    .header-actions .btn-outline-secondary:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    #modalTeacherApprovals .btn-outline-warning:not(:disabled) {
        background-color: #e09124 !important;
        border: 1.5px solid #e09124 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    #modalTeacherApprovals .btn-outline-warning:not(:disabled) i {
        color: #ffffff !important;
    }
    #modalTeacherApprovals .btn-outline-warning:hover:not(:disabled) {
        background-color: #c97d16 !important;
        border-color: #c97d16 !important;
        color: #ffffff !important;
    }
    #modalTeacherApprovals .btn-outline-warning:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    /* ปุ่มยืนยันหลักภายใน Modal (โทน Muted-Classic + Darken Hover) */
    #modalTeacherApprovals .btn-success {
        background-color: #239460 !important;
        border-color: #239460 !important;
        color: #ffffff !important;
    }
    #modalTeacherApprovals .btn-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
    }

    .student-avatar-mini {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ffffff;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .student-avatar-fallback {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
    }

    /* กล่องหน้าแรกสำหรับเลือกโครงงาน (Landing Select Card) */
    .landing-select-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
        padding: 3rem 1.5rem;
        text-align: center;
        max-width: 740px;
        margin: 1.75rem auto;
    }

    .landing-icon-wrapper {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #eff6ff;
        color: #2563eb;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        margin-bottom: 1.25rem;
        border: 1px solid #bfdbfe;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.12);
    }

    /* กล่องแจ้งเตือนเมื่อเอกสารยังไม่ถูกสร้าง */
    .empty-doc-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        padding: 2.5rem 1.5rem;
        text-align: center;
        max-width: 760px;
        margin: 1.5rem auto;
    }

    .empty-doc-icon-wrapper {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: #fffbeb;
        color: #d97706;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        margin-bottom: 1.25rem;
        border: 1px solid #fde68a;
    }

    @media (max-width: 991.98px) {
        .teacher-doc-wrapper.is-fullscreen .teacher-doc-header {
            flex-wrap: wrap !important;
            padding: 6px 12px !important;
        }
        .teacher-doc-wrapper.is-fullscreen .header-actions {
            flex-wrap: wrap !important;
            width: 100%;
        }
    }

    @media (max-width: 768px) {
        .landing-select-card {
            padding: 2rem 1rem;
            margin: 1rem auto;
        }
        .teacher-doc-header {
            padding: 10px 12px;
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }
        .teacher-doc-header .doc-title-text {
            white-space: normal;
            word-break: break-word;
        }
        .teacher-doc-header .header-actions {
            width: 100%;
            gap: 6px !important;
        }
        .teacher-doc-header .header-actions .badge,
        .teacher-doc-header .header-actions .btn {
            height: auto;
            min-height: 32px;
            white-space: normal;
            text-align: left;
            padding-top: 5px;
            padding-bottom: 5px;
        }
        .editor-viewport {
            height: calc(100vh - 220px);
            height: calc(100dvh - 220px);
            min-height: 450px;
        }
    }

    @media (max-width: 575.98px) {
        #modalTeacherApprovals .modal-footer > div,
        #modalTeacherApprovals .modal-footer .btn {
            width: 100%;
            justify-content: center;
        }
    }

</style>

<div class="container-fluid px-3 px-md-4 py-3">

    {{-- =========================================================================
         กรณีที่ 0: หน้า Landing State ให้เลือกโครงงานก่อน (พร้อม Custom Smooth Select)
         ========================================================================= --}}
    @if(!empty($needsSelection))
        <div class="landing-select-card">
            <div class="landing-icon-wrapper">
                <i class="fas fa-file-signature"></i>
            </div>

            <div class="mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill" style="font-size: 12px;">
                    <i class="fas fa-tasks me-1"></i> ระบบตรวจเล่มเอกสารโครงงาน
                </span>
            </div>

            <h4 class="fw-bold text-dark mb-2">เลือกโครงงานที่ต้องการตรวจเอกสาร</h4>
            <p class="text-muted small mx-auto mb-4" style="max-width: 520px; line-height: 1.6;">
                กรุณาเลือกโครงงานที่ท่านรับผิดชอบเป็นอาจารย์ที่ปรึกษาหรือกรรมการสอบ เพื่อเปิดอ่านและตรวจเล่มเอกสารแบบเรียลไทม์
            </p>

            <div class="card border-0 shadow-sm p-3 p-md-4 rounded-4 mx-auto mb-4 text-start" style="max-width: 620px; background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                <label class="form-label fw-semibold text-secondary small mb-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-folder-open text-primary me-1"></i> โครงงานที่ท่านดูแล ({{ $teacherProjects->count() }} โครงงาน)</span>
                </label>

                {{-- กล่อง Dropdown แบบ Smooth Select (custom-select-smooth) --}}
                <div class="mb-3">
                    <select id="selectLandingProject" class="custom-select-smooth" title="-- เลือกโครงงานที่ต้องการตรวจ --">
                        <option value="">-- กรุณาเลือกโครงงานที่ต้องการตรวจ --</option>
                        @foreach($teacherProjects as $tp)
                            @php
                                $docStatus = $tp->document->status ?? 'none';
                                $statusLabel = 'ยังไม่สร้างไฟล์';
                                if ($tp->status_project === 'publish') {
                                    $statusLabel = 'เผยแพร่แล้ว';
                                } elseif (in_array($docStatus, ['approved', 'success_approved']) || $tp->status_project === 'success') {
                                    $statusLabel = 'ผ่านโครงงานแล้ว';
                                } elseif ($docStatus === 'submitted') {
                                    $statusLabel = 'นักศึกษาส่งตรวจแล้ว';
                                } elseif ($docStatus === 'forwarded_to_officer') {
                                    $statusLabel = 'ส่งต่อเจ้าหน้าที่แล้ว';
                                } elseif ($docStatus === 'waiting_exam') {
                                    $statusLabel = ($tp->type === 'coop') ? 'รอสอบสหกิจศึกษา' : (($tp->status_project === 'wait') ? 'รอสอบ 50%' : 'รอสอบ 100%');
                                } elseif ($docStatus === 'draft') {
                                    $tpRev = !empty($tp->document->revision_requests) ? json_decode($tp->document->revision_requests, true) : [];
                                    $tpIsOfficerRev = (is_array($tpRev) && !empty($tpRev['officer']) && empty($tpRev['officer']['resolved']));
                                    if ($tpIsOfficerRev) {
                                        $statusLabel = 'เจ้าหน้าที่ส่งกลับไปแก้ไข';
                                    } else {
                                        $statusLabel = 'กำลังยกร่าง';
                                    }
                                }
                            @endphp
                            <option value="{{ $tp->id }}">
                                ปี {{ $tp->project_year }} • {{ \Illuminate\Support\Str::limit($tp->title_th ?: $tp->title_en, 45) }} ({{ $statusLabel }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex align-items-center justify-content-end flex-wrap gap-2 pt-2 border-top">
                    <a href="{{ url('/teacher') }}" class="btn btn-sm btn-link text-decoration-none text-secondary p-0" style="font-size: 12.5px;">
                        <i class="fas fa-arrow-left me-1"></i> กลับหน้าหลัก Dashboard
                    </a>
                </div>
            </div>
        </div>

    {{-- =========================================================================
         กรณีพิเศษ: อาจารย์ยังไม่มีโครงงานที่รับผิดชอบในระบบ
         ========================================================================= --}}
    @elseif(!empty($noProjects))
        <div class="landing-select-card">
            <div class="empty-doc-icon-wrapper">
                <i class="fas fa-folder-open"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">ไม่พบข้อมูลโครงงานที่ท่านรับผิดชอบ</h4>
            <p class="text-muted small mx-auto mb-0" style="max-width: 500px;">
                ท่านยังไม่ได้เป็นประธานที่ปรึกษาหรือกรรมการสอบในโครงงานที่กำลังดำเนินการ (Ongoing) ใดๆ ในระบบ
            </p>
        </div>

    {{-- =========================================================================
         กรณีเลือกโครงงานแล้ว: แสดงหน้าตรวจเอกสาร (หรือแจ้งเตือนกรณีเอกสารยังไม่สร้าง)
         ========================================================================= --}}
    @else

        {{-- ปุ่มย้อนกลับไปเลือกโครงงานอื่นด้านบน --}}


        {{-- กรณีที่ 1: เอกสารของกลุ่มนี้ยังไม่ถูกสร้างในระบบ --}}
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
                    กรุณารอให้นักศึกษาเข้าสู่ระบบเพื่อเริ่มจัดทำเล่มโครงงาน
                </p>

                @if(isset($project))
                    <div class="card bg-light border-0 text-start p-3 p-md-4 rounded-3 mx-auto mb-4" style="max-width: 620px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-white text-secondary border">ปีการศึกษา {{ $project->project_year }}</span>
                            <span class="small text-muted">ประเภท: {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}</span>
                        </div>

                        <h6 class="fw-bold text-dark mb-1">{{ $project->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}</h6>
                        <p class="text-muted small mb-3">{{ $project->title_en ?: '-' }}</p>

                        <hr class="my-2 border-secondary opacity-10">

                        <div class="small fw-semibold text-secondary mb-2">สมาชิกในกลุ่ม:</div>
                        <div class="d-flex flex-column gap-2">
                            @forelse($members as $m)
                                <div class="d-flex align-items-center gap-2">
                                    @if(!empty($m->profile_picture))
                                        <img src="{{ asset($m->profile_picture) }}" class="student-avatar-mini" alt="avatar">
                                    @else
                                        <div class="student-avatar-fallback">{{ mb_substr($m->name, 0, 1) }}</div>
                                    @endif
                                    <div class="small">
                                        <span class="text-dark fw-medium">{{ $m->name }}</span>
                                        <span class="text-muted">({{ $m->student_id }})</span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted small">ยังไม่มีข้อมูลสมาชิกในกลุ่ม</div>
                            @endforelse
                        </div>
                    </div>
                @endif

                <div class="d-flex align-items-center justify-content-center gap-2">
                    <a href="{{ url('/teacher/document') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                        <i class="fas fa-arrow-left me-1"></i> เลือกโครงงานอื่น
                    </a>
                </div>
            </div>

        {{-- กรณีที่ 2: เอกสารสร้างแล้ว -> แสดงหน้าจอ Collabora Online ในโหมด View-Only --}}
        @else
            @php
                $docStatus = $docStatus ?? ($docRecord->status ?? 'none');
                // ตรวจสอบว่าโครงงานหรือเล่มเอกสารได้รับการอนุมัติสมบูรณ์แล้วหรือไม่
                $isDocApproved = ($docStatus === 'approved') || in_array($project->status_project ?? '', ['success', 'completed']);
            @endphp

            <div class="mb-3">
                <a href="{{ $isDocApproved ? url('/teacher') : url('/teacher/document') }}" 
                   class="btn btn-back-page btn-sm px-3 shadow-sm rounded-pill d-inline-flex align-items-center justify-content-center"
                   title="{{ $isDocApproved ? 'ย้อนกลับไปยังหน้าหลัก' : 'ย้อนกลับไปยังรายการเอกสาร' }}">
                    <i class="fas fa-arrow-left me-1"></i> ย้อนกลับ
                </a>
            </div>

            <div class="teacher-doc-wrapper" id="teacherDocWrapper">
                
                {{-- แถบ Header ควบคุมเอกสาร --}}
                <div class="teacher-doc-header">
                    {{-- ฝั่งซ้าย: ข้อมูลโครงงาน + ป้ายกำกับโหมด View Only --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="doc-icon-badge" title="เอกสาร Microsoft Word (.docx)">
                            <i class="fas fa-file-word"></i>
                        </div>

                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold text-dark doc-title-text" style="font-size: 14px;">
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
                    

                    {{-- ฝั่งขวา: สถานะการส่งตรวจ + ปุ่มส่งต่อเจ้าหน้าที่ + ปุ่มเต็มจอ --}}
                    <div class="header-actions d-flex align-items-center gap-2 flex-wrap">
                        
                        @if($isDocApproved)
                            {{-- [บล็อกสถานะ: เล่มสมบูรณ์] --}}
                            {{-- • ก่อนหน้า: โครงงานได้รับการอนุมัติสมบูรณ์แล้ว ($isDocApproved เป็นจริง) --}}
                            {{-- • การทำงาน: แสดงป้าย "เล่มสมบูรณ์" สีเขียวเพียงป้ายเดียว ซ่อนป้ายกำลังยกร่างและปุ่มกรรมการอนุมัติออกทั้งหมด --}}
                            {{-- • ถัดไป: แสดงปุ่มติชมและปุ่มเต็มจอสำหรับการอ่านเนื้อหาเล่ม --}}
                            <span class="badge bg-success text-white px-3 py-1.5 rounded-pill shadow-2xs" style="font-size: 12.5px;" title="โครงงานและเล่มเอกสารผ่านการอนุมัติสมบูรณ์แล้ว">
                                <i class="fas fa-check-circle me-1"></i> เล่มสมบูรณ์
                            </span>
                        @else
                            @php
                                /* =========================================================
                                 * ก้อนเปิดสิทธิ์ตรวจต่อสำหรับอาจารย์ท่านอื่นเมื่อมีอาจารย์คนหนึ่งสั่งแก้
                                 * • ก่อนหน้า: รับ $docStatus, $hasAnyRevisionRequest, $isReturnedByOfficer
                                 * • การทำงาน: อนุญาตให้อาจารย์ที่ยังไม่ได้สั่งแก้เองยังคงเห็นปุ่มตรวจ/อนุมัติ/ตีกลับได้
                                 * • ทำงานต่อ: ส่งตัวแปร $canTeacherReviewDraft ไปคุมป้าย Header และปุ่มใน Modal
                                 * ========================================================= */
                                $canTeacherReviewDraft = ($docStatus === 'draft'
                                    && !empty($hasAnyRevisionRequest)
                                    && empty($isReturnedByOfficer)
                                    && empty($hasCurrentTeacherRequestedRevision));
                            @endphp
                            {{-- แสดงป้ายสถานะเล่มเอกสาร (สำหรับโครงงานที่ยังไม่เสร็จสิ้น) --}}
                            @if(!empty($isSnapshotVersion))
                                <span class="badge bg-warning text-dark border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                    <i class="fas fa-history text-danger me-1"></i> ประวัติเวอร์ชัน {{ $viewVersion }} (ดูย้อนหลัง)
                                </span>
                                <a href="{{ route('teacher.collabora', ['id' => $project->id ?? null]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 text-decoration-none shadow-2xs" style="font-size: 11px;">
                                    <i class="fas fa-arrow-left me-1"></i> กลับสู่เวอร์ชันล่าสุด (v{{ $currentVersion ?? 1 }})
                                </a>
                            @elseif($docStatus === 'submitted' || (!empty($canTeacherReviewDraft) && empty($hasCurrentTeacherApproved)))
                                @if($project->status_project === 'passed_50')
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษาส่งตรวจรอบ 100% เมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่ม 100% ตรวจ
                                    </span>
                                @elseif($project->type === 'coop')
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษาส่งตรวจเล่มสหกิจศึกษาเมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่มสหกิจศึกษาตรวจ
                                    </span>
                                @elseif(($currentVersion ?? 1) > 1)
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษาส่งตรวจเอกสารที่แก้ไขแล้วเมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเอกสารที่แก้ไขแล้ว (v{{ $currentVersion ?? 1 }})
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจรอบ 50% เมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเล่ม 50% ตรวจ
                                    </span>
                                @endif
                            @elseif($docStatus === 'waiting_exam')
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                    <i class="fas fa-calendar-check me-1"></i> {{ (!empty($project->type) && $project->type === 'coop') ? 'รอสอบสหกิจศึกษา' : ($project->status_project === 'wait' ? 'รอสอบ 50%' : 'รอสอบ 100%') }}
                                </span>
                            @elseif($docStatus === 'forwarded_to_officer')
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="ส่งต่อไปยังเจ้าหน้าที่แล้ว">
                                    <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                                </span>
                            @elseif(!empty($isReturnedByOfficer))
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="เจ้าหน้าที่ส่งกลับไปให้นักศึกษาแก้ไขเล่ม (อาจารย์ไม่ต้องตรวจซ้ำ)">
                                    <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ไข
                                </span>
                            @elseif(!empty($hasCurrentTeacherRequestedRevision))
                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="คุณสั่งส่งกลับไปให้นักศึกษาแก้ไข">
                                    <i class="fas fa-undo-alt me-1"></i> คุณส่งกลับไปแก้ไข
                                </span>
                            @elseif(!empty($hasCurrentTeacherApproved))
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="คุณตรวจผ่านแล้ว">
                                    <i class="fas fa-check-circle me-1"></i> ตรวจผ่านแล้ว
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษายังอยู่ในขั้นตอนร่างเอกสาร">
                                    <i class="fas fa-pencil-alt me-1"></i> รอนักศึกษาส่งตรวจ
                                </span>
                            @endif

                            @php
                                /* =========================================================
                                 * ก้อนตรวจสอบสิทธิ์อาจารย์ในโครงงานปัจจุบัน (ใช้ร่วมกันทั้ง Header และ Modal)
                                 * • ก่อนหน้า: รับ $teacherApprovalList จาก teacher/Collaboracontroller
                                 * • การทำงาน: หาว่าผู้ใช้ปัจจุบันเป็นกรรมการ/ที่ปรึกษาในโครงงานนี้หรือไม่
                                 * • ทำงานต่อ: ใช้คุมการแสดงปุ่ม "ตีกลับไปหานศ." ทั้งบนแถบ Header และใน Modal
                                 * ========================================================= */
                                $isAdvisorInProject = false;
                                if (isset($teacherApprovalList) && is_array($teacherApprovalList)) {
                                    foreach ($teacherApprovalList as $advItem) {
                                        if (!empty($advItem['is_me'])) {
                                            $isAdvisorInProject = true;
                                            break;
                                        }
                                    }
                                }
                                $canTeacherReturnRevision = $isAdvisorInProject
                                    && (($docStatus ?? 'none') === 'submitted' || !empty($canTeacherReviewDraft))
                                    && empty($isAllTeachersApproved)
                                    && empty($hasCurrentTeacherApproved)
                                    && empty($hasCurrentTeacherRequestedRevision);
                            @endphp

                            {{-- ปุ่มรวม: แสดงสถานะและกดอนุมัติเล่มของคณะกรรมการ (ประธานและกรรมการ) --}}
                            <button type="button" 
                                    id="btnShowTeacherApprovals"
                                    class="btn btn-sm {{ (!empty($isAllTeachersApproved) || in_array($docStatus, ['forwarded_to_officer', 'waiting_exam'])) ? 'btn-outline-success' : (!empty($hasCurrentTeacherApproved) ? 'btn-outline-success' : (!empty($hasCurrentTeacherRequestedRevision) && $docStatus === 'draft' ? 'btn-outline-danger' : 'btn-outline-primary')) }} rounded-3 px-3 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs"
                                    style="height: 32px; font-size: 12.5px;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalTeacherApprovals"
                                    title="คลิกเพื่อดูสถานะและอนุมัติเล่มโครงงาน">
                                @if(!empty($isAllTeachersApproved) || in_array($docStatus, ['forwarded_to_officer', 'waiting_exam']))
                                    <i class="fas fa-check-double me-1"></i>
                                    <span>กรรมการอนุมัติครบแล้ว (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @elseif(!empty($isReturnedByOfficer))
                                    <i class="fas fa-user-shield me-1"></i>
                                    <span>คุณตรวจผ่านแล้ว (เจ้าหน้าที่ส่งกลับไปแก้)</span>
                                @elseif(!empty($hasCurrentTeacherApproved))
                                    <i class="fas fa-check-circle me-1"></i>
                                    <span>คุณตรวจผ่านแล้ว (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @elseif(!empty($hasCurrentTeacherRequestedRevision) && $docStatus === 'draft')
                                    <i class="fas fa-undo-alt me-1"></i>
                                    <span>คุณส่งกลับไปแก้ไข (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @else
                                    <i class="fas fa-user-check me-1"></i>
                                    <span>อนุมัติเล่ม (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @endif
                            </button>
                        @endif



                        {{-- ปุ่มเปิดดูเอกสารเป็น PDF (แท็บใหม่) --}}
                        @if(!empty($project->id))
                            <a href="{{ route('teacher.document.pdf', ['id' => $project->id]) }}"
                               target="_blank"
                               class="btn btn-sm btn-outline-danger rounded-3 px-2.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs"
                               style="height: 32px; font-size: 12.5px;"
                               title="เปิดดูเอกสารเป็นไฟล์ PDF (แท็บใหม่)">
                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                <span class="d-none d-sm-inline">ดู PDF</span>
                            </a>
                        @endif

                        <button type="button" 
                                class="btn-fullscreen" 
                                id="btnToggleFullscreen"
                                onclick="toggleFullscreen()"
                                title="แสดงผลเต็มหน้าต่างเบราว์เซอร์">
                            <i class="fas fa-expand" id="iconFullscreen"></i>
                            <span id="textFullscreen">เต็มจอ</span>
                        </button>
                    </div>
                </div>
                

                {{-- คอนเทนเนอร์แสดงผล Collabora Online Iframe (Read-only) และแผงติชมฝั่งขวา --}}
                <div class="editor-viewport" id="editorViewport">
                    <div class="editor-frame-wrapper">
                        <iframe id="collaboraIframe" 
                                src="{{ $actionUrl }}" 
                                allow="clipboard-read; clipboard-write"
                                title="Collabora Online Document View">
                        </iframe>
                    </div>


                </div>

            </div>
        @endif

    @endif

</div>

@if(!empty($isDocumentCreated) && isset($project))
<!-- Modal แสดงรายละเอียดการอนุมัติของประธานและกรรมการ (Teacher Approvals Modal) -->
<div class="modal fade" id="modalTeacherApprovals" tabindex="-1" aria-labelledby="modalTeacherApprovalsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 480px;">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 16px;">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="modalTeacherApprovalsLabel">
                            สถานะการอนุมัติของคณะกรรมการ
                        </h6>
                        <small class="text-muted" style="font-size: 11px;">
                            เมื่อได้รับอนุมัติครบทุกคน ระบบจะส่งต่อให้เจ้าหน้าที่อัตโนมัติ
                        </small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
                <!-- สรุปสถานะด้านบน -->
                @if(!empty($isAllTeachersApproved))
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-success-subtle text-success border border-success">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-check-circle fs-4 text-success"></i>
                            <div>
                                <div class="fw-bold small">อนุมัติครบทุกคนแล้ว (ส่งต่อเจ้าหน้าที่อัตโนมัติแล้ว)</div>
                                <div style="font-size: 11px;">อนุมัติแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $teacherTotalRequired ?? 0 }} ท่าน</div>
                            </div>
                        </div>
                        <span class="badge bg-success rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ $teacherApprovedCount ?? 0 }}/{{ $teacherTotalRequired ?? 0 }}
                        </span>
                    </div>
                @elseif(!empty($isReturnedByOfficer))
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-warning-subtle text-warning-emphasis border border-warning">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-user-shield fs-4 text-primary"></i>
                            <div>
                                <div class="fw-bold small">เจ้าหน้าที่ส่งกลับไปแก้ไข (รอนักศึกษาแก้เล่ม)</div>
                                <div style="font-size: 11px;">คณะกรรมการตรวจผ่านแล้ว เมื่อนักศึกษาแก้เสร็จจะส่งกลับไปให้เจ้าหน้าที่โดยตรง</div>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ $teacherApprovedCount ?? 0 }}/{{ $teacherTotalRequired ?? 0 }}
                        </span>
                    </div>
                @elseif(!empty($hasCurrentTeacherRequestedRevision) && ($docStatus ?? 'none') === 'draft')
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-danger-subtle text-danger border border-danger">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-undo-alt fs-4 text-danger"></i>
                            <div>
                                <div class="fw-bold small">คุณส่งกลับไปแก้ไข (รอนักศึกษาแก้เล่ม)</div>
                                <div style="font-size: 11px;">ตรวจผ่านแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $teacherTotalRequired ?? 0 }} ท่าน (รอส่งตรวจใหม่หลังแก้ไข)</div>
                            </div>
                        </div>
                        <span class="badge bg-danger rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ $teacherApprovedCount ?? 0 }}/{{ $teacherTotalRequired ?? 0 }}
                        </span>
                    </div>
                @else
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 bg-warning-subtle text-warning-emphasis border border-warning">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-clock fs-4 text-warning"></i>
                            <div>
                                <div class="fw-bold small">กำลังรอการอนุมัติจากอาจารย์</div>
                                <div style="font-size: 11px;">อนุมัติแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $teacherTotalRequired ?? 0 }} ท่าน</div>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ $teacherApprovedCount ?? 0 }}/{{ $teacherTotalRequired ?? 0 }}
                        </span>
                    </div>
                @endif

                <!-- รายชื่อประธานและกรรมการ -->
                <label class="form-label small fw-semibold text-secondary mb-2">รายชื่ออาจารย์ผู้รับผิดชอบโครงงานนี้:</label>
                <div class="list-group rounded-3 border mb-2">
                    @if(isset($teacherApprovalList) && is_array($teacherApprovalList))
                        @foreach($teacherApprovalList as $adv)
                            <div class="list-group-item d-flex align-items-center justify-content-between flex-wrap gap-2 p-2.5 px-3 bg-white border-bottom">
                                <div class="d-flex align-items-center gap-2.5">
                                    @if(!empty($adv['avatar']))
                                        <img src="{{ $adv['avatar'] }}" alt="{{ $adv['name'] }}" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">
                                    @else
                                        <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 13px;">
                                            {{ mb_substr($adv['name'], 0, 1) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="d-flex align-items-center gap-1">
                                            <strong class="text-dark small" style="font-size: 12.5px;">{{ $adv['name'] }}</strong>
                                            @if(!empty($adv['is_me']))
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5 rounded-pill" style="font-size: 9.5px;">คุณ</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            @if($adv['role'] === 'president')
                                                <span class="text-primary fw-medium"><i class="fas fa-crown me-0.5"></i>{{ $adv['role_label'] }}</span>
                                            @else
                                                <span><i class="fas fa-user-check me-0.5"></i>{{ $adv['role_label'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    @if($adv['is_approved'])
                                        <span class="badge bg-success-subtle text-success border border-success px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                            <i class="fas fa-check-circle me-1"></i>ตรวจผ่านแล้ว
                                        </span>
                                    @elseif(!empty($adv['is_revision_requested']))
                                        <span class="badge bg-danger-subtle text-danger border border-danger px-2.5 py-1 rounded-pill" style="font-size: 11px;" title="{{ $adv['revision_reason'] ?? '' }}">
                                            <i class="fas fa-undo-alt me-1"></i>ส่งกลับไปแก้ไข
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                            <i class="fas fa-clock me-1"></i>รออนุมัติ
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2.5 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                {{-- [ฝั่งซ้ายล่าง: ใช้เงื่อนไข $canTeacherReturnRevision ชุดเดียวกับปุ่มบน Header (ใช้ X ด้านบนปิดแทนปุ่มปิดหน้าต่าง)] --}}
                <div>
                    @if(!empty($canTeacherReturnRevision))
                        <button type="button" 
                                id="btnToggleTeacherRevision"
                                class="btn btn-sm btn-outline-danger rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                style="font-size: 12.5px;"
                                onclick="confirmTeacherRevision()"
                                title="ส่งเล่มโครงงานให้นักศึกษาแก้ไขเอกสาร">
                            <i class="fas fa-undo-alt me-1"></i>
                            <span>ส่งให้นักศึกษาแก้ไขเอกสาร</span>
                        </button>
                    @elseif($isAdvisorInProject && !empty($hasCurrentTeacherRequestedRevision) && ($docStatus ?? 'none') === 'draft')
                        <button type="button"
                                id="btnCancelTeacherRevision"
                                class="btn btn-sm btn-outline-warning rounded-3 px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                style="font-size: 12.5px;"
                                onclick="confirmCancelTeacherRevision()"
                                title="ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเอกสาร">
                            <i class="fas fa-times-circle me-1"></i>
                            <span>ยกเลิกส่งแก้ไขเอกสาร</span>
                        </button>
                    @endif
                </div>

                {{-- ปุ่มอนุมัติเล่มของอาจารย์คนปัจจุบันใน Modal --}}
                @if((($docStatus ?? 'none') === 'submitted' || !empty($canTeacherReviewDraft)) && empty($isAllTeachersApproved))
                    @if($isAdvisorInProject)
                        <button type="button" 
                                id="btnToggleTeacherApproval"
                                class="btn btn-sm {{ !empty($hasCurrentTeacherApproved) ? 'btn-outline-danger' : 'btn-success' }} rounded-3 px-4 shadow-sm"
                                style="font-size: 13px;"
                                onclick="toggleTeacherApproval()"
                                title="{{ !empty($hasCurrentTeacherApproved) ? 'คลิกเพื่อยกเลิกการอนุมัติของคุณ' : 'คลิกเพื่อยืนยันอนุมัติเล่มโครงงานนี้' }}">
                            @if(!empty($hasCurrentTeacherApproved))
                                <i class="fas fa-undo me-1"></i> ยกเลิกการอนุมัติ ({{ $currentTeacherRoleLabel ?? 'ที่ปรึกษา' }})
                            @else
                                <i class="fas fa-check-circle me-1"></i> อนุมัติเล่ม ({{ $currentTeacherRoleLabel ?? 'ที่ปรึกษา' }})
                            @endif
                        </button>
                    @endif
                @elseif(in_array(($docStatus ?? 'none'), ['forwarded_to_officer', 'waiting_exam']) || !empty($isAllTeachersApproved))
                    <button type="button" class="btn btn-sm btn-secondary rounded-3 px-4 shadow-sm" disabled>
                        <i class="fas fa-lock me-1"></i> ส่งต่อเจ้าหน้าที่แล้ว (ไม่สามารถยกเลิกได้)
                    </button>
                @elseif(!empty($isReturnedByOfficer))
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ไข (รอนักศึกษาแก้เล่ม)
                    </span>
                @elseif(!empty($hasAnyRevisionRequest))
                    <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        (รอนักศึกษาแก้และส่งตรวจใหม่)
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-pencil-alt me-1"></i> อยู่ระหว่างการยกร่าง (รอนักศึกษาส่งตรวจ)
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>

@endif

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูก Event เลือกโครงงานจาก Custom Smooth Select หน้า Landing
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จ และ custom_select.js สร้าง UI เรียบร้อย
    | • ทำงาน: ดักจับ Event change จาก Select หน้า Landing
    | • ทำงานต่อ: นำทางไปยัง URL /teacher/document?project_id=... เพื่อโหลดเอกสาร
    */
    $(document).ready(function () {
        $('#selectLandingProject').on('change', function () {
            const pId = $(this).val();
            if (pId) {
                window.location.href = '{{ url("/teacher/document") }}?project_id=' + pId;
            }
        });
    });

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: สลับโหมดเต็มหน้าจอ (In-Window Fullscreen)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่มสลับเต็มหน้าจอ (ไอคอนขยาย/ย่อ) หรือกดปุ่ม ESC
    | • ทำงาน: สลับคลาส is-fullscreen ที่ teacherDocWrapper และสลับข้อความ "เต็มจอ" / "ย่อขนาด"
    | • ทำงานต่อ: ซ่อน/แสดง Scrollbar ของ body เพื่อความลื่นไหลในการตรวจงาน
    */
    function toggleFullscreen() {
        const wrapper = document.getElementById('teacherDocWrapper');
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

    // รองรับการกดปุ่ม ESC เพื่อออกจากโหมดเต็มจอ
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const wrapper = document.getElementById('teacherDocWrapper');
            if (wrapper && wrapper.classList.contains('is-fullscreen')) {
                toggleFullscreen();
            }
        }
    });

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 3: สลับสถานะการอนุมัติของอาจารย์ที่ปรึกษา/กรรมการ (Teacher Toggle Approval)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "อนุมัติเล่ม" หรือ "ยกเลิกการอนุมัติ"
    | • ทำงาน: ยิง POST ไปที่ /teacher/document/toggle-approval เพื่อบันทึกการอนุมัติ
    |          หากอนุมัติครบทุกคนแล้ว ระบบจะส่งต่อเล่มให้เจ้าหน้าที่อัตโนมัติทันที
    | • ทำงานต่อ: แจ้งเตือน iziToast และรีโหลดหน้าจอเพื่ออัปเดตสถานะใหม่
    */
    /*
    |--------------------------------------------------------------------------
    | บล็อกเสริม: บังคับบันทึก Collabora เบื้องหลังแบบเงียบๆ ก่อนส่งอนุมัติหรือส่งกลับแก้ไข
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์กดปุ่มอนุมัติหรือปุ่มส่งกลับแก้ไข
    | • การทำงาน: ส่ง Action_Save ไปที่ Collabora Iframe และรอ Action_Save_Resp (สูงสุด 650ms)
    | • ทำงานต่อ: เรียก callback() เพื่ออัปเดตสถานะใน Laravel โดยไม่ให้คอมเมนต์ล่าสุดตกหล่น
    */
    function flushCollaboraSaveBeforeAction(callback) {
        const frame = document.getElementById('collaboraIframe');
        if (!frame || !frame.contentWindow) {
            callback();
            return;
        }

        let done = false;
        const finish = () => {
            if (done) return;
            done = true;
            window.removeEventListener('message', onSaveResp);
            callback();
        };

        const onSaveResp = (event) => {
            try {
                const msg = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                if (msg && msg.MessageId === 'Action_Save_Resp') {
                    setTimeout(finish, 120);
                }
            } catch (e) {}
        };

        window.addEventListener('message', onSaveResp);

        try {
            frame.contentWindow.postMessage(JSON.stringify({
                MessageId: 'Action_Save',
                Values: {
                    DontTerminateEdit: true,
                    DontSaveIfUnmodified: true,
                    Notify: true
                }
            }), '*');
        } catch (e) {
            finish();
            return;
        }

        // Fallback ป้องกันค้างหาก Collabora ไม่ได้เปิดหรือไม่ได้ตอบกลับภายใน 650ms
        setTimeout(finish, 650);
    }

    function toggleTeacherApproval() {
        const btn = $('#btnToggleTeacherApproval');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...');

        flushCollaboraSaveBeforeAction(function() {
            $.ajax({
                url: '{{ route("teacher.document.toggle.approval") }}',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                data: {
                    project_id: {{ isset($project) ? $project->id : 'null' }}
                },
                success: function(res) {
                    if (res.success) {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.success({
                                title: 'สำเร็จ',
                                message: res.message,
                                position: 'topRight'
                            });
                        }
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        btn.prop('disabled', false);
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({
                                title: 'เกิดข้อผิดพลาด',
                                message: res.message,
                                position: 'topRight'
                            });
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({
                            title: 'เชื่อมต่อไม่สำเร็จ',
                            message: msg,
                            position: 'topRight'
                        });
                    }
                }
            });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 4: กล่องยืนยันก่อนส่งเล่มกลับไปแก้ไข (Confirm & Execute Teacher Revision)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "ส่งกลับไปแก้ไข" ที่มุมซ้ายล่างของ Modal ตรวจเล่ม
    | • การทำงาน: 
    |     1. สั่งปิด Modal ตรวจเล่ม (modalTeacherApprovals) ให้สนิทจนจอด้านหลังโล่ง
    |     2. รอให้ Modal เดิมปิดสนิทก่อน จึงเปิด Modal แจ้งเตือนยืนยัน (modalConfirmAction) ขึ้นมา
    |     3. หากกดยกเลิกใน Modal ยืนยัน จะเปิด Modal ตรวจเล่มเดิมกลับขึ้นมาตามเดิม
    |     4. หากกดยืนยัน จะยิง AJAX POST ไปยัง /collabora/comments เพื่อส่งเล่มกลับให้นักศึกษาแก้ไข
    | • ส่งผลต่อไปยัง: ปรับสถานะเป็น draft/revision, ยิงแจ้งเตือน/อีเมลไปยังนักศึกษาในกลุ่ม และรีโหลดหน้าจอ
    */
    window.isExecutingRevision = false;

    function confirmTeacherRevision() {
        const approvalsModalEl = document.getElementById('modalTeacherApprovals');
        const getApprovalsModal = function() {
            if (!approvalsModalEl) return null;
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                return bootstrap.Modal.getInstance(approvalsModalEl) || bootstrap.Modal.getOrCreateInstance(approvalsModalEl);
            }
            return null;
        };

        const projectTitle = @json($project->title_th ?? ($project->title_en ?? 'โครงงาน'));

        window.isExecutingRevision = false;
        let wasApprovalsModalOpen = false;

        const triggerConfirm = function() {
            window.showConfirmActionModal({
                title: 'ยืนยันการส่งให้นักศึกษาแก้ไขเอกสาร?',
                message: 'คุณต้องการส่งโครงงาน <b class="text-dark" style="font-size: 14.5px;">"' + projectTitle + '"</b> ให้นักศึกษาแก้ไขเอกสารใช่หรือไม่?<br><span class="text-muted small mt-2 d-inline-block"><i class="fas fa-info-circle me-1"></i>หากกดส่งผิด สามารถกดปุ่ม "ยกเลิกส่งแก้ไขเอกสาร" เพื่อดึงสถานะกลับมาตรวจต่อได้</span>',
                btnText: '<i class="fas fa-undo-alt me-1"></i> ส่งรออาจารย์ส่งต่อให้นักศึกษาแก้ไข',
                btnClass: 'btn-danger',
                iconClass: 'fas fa-undo-alt',
                iconBoxClass: 'bg-danger-subtle text-danger',
                onConfirm: function() {
                    window.isExecutingRevision = true;
                    executeTeacherRevision();
                }
            });
        };

        // [บล็อก: ปิด modalTeacherApprovals ให้สนิทก่อนเปิด modal ยืนยัน เพื่อป้องกัน Modal ซ้อนทับกัน]
        // • ก่อนหน้า: มี Modal แสดงสถานะอนุมัติของคณะกรรมการเปิดค้างอยู่
        // • การทำงาน: สั่งปิด Modal คณะกรรมการ และรอให้จางหายสนิท (hidden.bs.modal) จึงเปิด Modal ยืนยัน
        // • ถัดไป: หากกดยกเลิกใน Modal ยืนยัน ให้เปิด Modal คณะกรรมการกลับขึ้นมาใหม่
        if (approvalsModalEl && (approvalsModalEl.classList.contains('show') || $(approvalsModalEl).is(':visible'))) {
            wasApprovalsModalOpen = true;
            let hasTriggered = false;
            $(approvalsModalEl).one('hidden.bs.modal', function() {
                if (!hasTriggered) {
                    hasTriggered = true;
                    triggerConfirm();
                }
            });

            const inst = getApprovalsModal();
            if (inst) {
                inst.hide();
            } else {
                $(approvalsModalEl).modal('hide');
            }

            // Fallback เผื่อ event ไม่ fire ในบางเบราว์เซอร์
            setTimeout(function() {
                if (!hasTriggered) {
                    hasTriggered = true;
                    triggerConfirm();
                }
            }, 350);
        } else {
            triggerConfirm();
        }

        // หากผู้ใช้กดยกเลิกหรือปิด Modal ยืนยัน ให้เปิด modalTeacherApprovals กลับขึ้นมาเฉพาะกรณีที่เปิดอยู่ก่อนหน้า
        $('#modalConfirmAction').one('hidden.bs.modal', function() {
            if (!window.isExecutingRevision && wasApprovalsModalOpen && approvalsModalEl) {
                const inst = getApprovalsModal();
                if (inst) {
                    inst.show();
                } else {
                    $(approvalsModalEl).modal('show');
                }
            }
        });
    }

    function executeTeacherRevision() {
        const btn = $('#btnToggleTeacherRevision, #btnHeaderTeacherRevision');
        btn.each(function() {
            $(this).data('orig-html', $(this).html());
        });

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังส่งกลับ...');

        flushCollaboraSaveBeforeAction(function() {
            $.ajax({
                url: '{{ url("/collabora/comments") }}',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                data: {
                action: 'request_revision',
                project_id: {{ isset($project) ? $project->id : 'null' }},
                reason: 'อาจารย์ส่งกลับไปให้นักศึกษาแก้ไข'
            },
            success: function(res) {
                if (res.success) {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({
                            title: 'สำเร็จ',
                            message: res.message || 'ส่งเล่มโครงงานกลับไปแก้ไขเรียบร้อยแล้ว',
                            position: 'topRight'
                        });
                    }
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    btn.each(function() { $(this).prop('disabled', false).html($(this).data('orig-html')); });
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({
                            title: 'เกิดข้อผิดพลาด',
                            message: res.message,
                            position: 'topRight'
                        });
                    }
                }
            },
            error: function(xhr) {
                btn.each(function() { $(this).prop('disabled', false).html($(this).data('orig-html')); });
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'เชื่อมต่อไม่สำเร็จ',
                        message: msg,
                        position: 'topRight'
                    });
                }
            }
            });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อก: ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเอกสาร (Cancel Teacher Revision)
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: อาจารย์คลิกปุ่ม "ยกเลิกส่งแก้ไขเอกสาร" บน Header หรือใน Modal
    | • การทำงาน: เปิด Modal ยืนยัน แล้วส่ง action: 'cancel_revision' ไปที่ /collabora/comments
    | • ทำงานต่อ: รีโหลดหน้าเพื่อคืนปุ่มตรวจ/อนุมัติของอาจารย์กลับมาเป็นปกติ
    */
    function confirmCancelTeacherRevision() {
        const projectTitle = @json($project->title_th ?? ($project->title_en ?? 'โครงงาน'));
        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันยกเลิกการส่งให้นักศึกษาแก้ไข?',
                message: 'คุณต้องการยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขสำหรับโครงงาน <b class="text-dark" style="font-size: 14.5px;">"' + projectTitle + '"</b> ใช่หรือไม่?',
                btnText: '<i class="fas fa-times-circle me-1"></i> ยืนยันยกเลิกแก้ไข',
                btnClass: 'btn-warning text-dark',
                iconClass: 'fas fa-times-circle',
                iconBoxClass: 'bg-warning-subtle text-warning',
                onConfirm: function() {
                    executeCancelTeacherRevision();
                }
            });
        } else if (confirm('ต้องการยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขใช่หรือไม่?')) {
            executeCancelTeacherRevision();
        }
    }

    function executeCancelTeacherRevision() {
        const btn = $('#btnCancelTeacherRevision, #btnHeaderCancelRevision');
        btn.each(function() {
            $(this).data('orig-html', $(this).html());
        });
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังยกเลิก...');

        $.ajax({
            url: '{{ url("/collabora/comments") }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            data: {
                action: 'cancel_revision',
                project_id: {{ isset($project) ? $project->id : 'null' }}
            },
            success: function(res) {
                if (res.success) {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({
                            title: 'สำเร็จ',
                            message: res.message || 'ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเรียบร้อยแล้ว',
                            position: 'topRight'
                        });
                    }
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    btn.each(function() { $(this).prop('disabled', false).html($(this).data('orig-html')); });
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({
                            title: 'เกิดข้อผิดพลาด',
                            message: res.message || 'ไม่สามารถยกเลิกคำสั่งแก้ไขได้',
                            position: 'topRight'
                        });
                    }
                }
            },
            error: function(xhr) {
                btn.each(function() { $(this).prop('disabled', false).html($(this).data('orig-html')); });
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'เชื่อมต่อไม่สำเร็จ',
                        message: msg,
                        position: 'topRight'
                    });
                }
            }
        });
    }
</script>
