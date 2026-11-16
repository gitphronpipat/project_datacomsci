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
        z-index: 99999 !important;
        border-radius: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: #ffffff !important;
    }

    .teacher-doc-wrapper.is-fullscreen .teacher-doc-header {
        padding: 5px 16px !important;
        height: 48px !important;
        min-height: 48px !important;
        max-height: 48px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
    }

    .teacher-doc-wrapper.is-fullscreen .editor-viewport {
        height: calc(100vh - 48px) !important;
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

    /* คืนทรงเดิมของปุ่มเต็มจอ/ย่อขนาด: ทรงสี่เหลี่ยมขอบมน 6px แบบเดิม */
    .teacher-doc-wrapper.is-fullscreen .btn-fullscreen {
        height: 28px !important;
        line-height: 26px !important;
        padding: 0 11px !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        background: #f8fafc !important;
        color: #475569 !important;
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
        color: #0f172a !important;
    }

    /* คอนเทนเนอร์ Iframe และแถบเครื่องมือฝั่งขวา */
    .editor-viewport {
        position: relative;
        width: 100%;
        height: calc(100vh - 190px);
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

    /* แถบเครื่องมือติชมฝั่งขวา (Right Workspace Sidebar แบบเดียวกับหน้าของนักศึกษา) */
    .custom-teacher-sidebar {
        width: 360px;
        max-width: 100%;
        height: 100%;
        background: #ffffff;
        border-left: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: width 0.25s ease;
        position: relative;
        z-index: 25;
    }

    .custom-teacher-sidebar.is-collapsed {
        display: none !important;
    }

    .sidebar-header-unified {
        padding: 8px 12px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-shrink: 0;
    }

    .sidebar-close-btn {
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 20px;
        line-height: 1;
        padding: 2px 6px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .sidebar-close-btn:hover {
        background: #fee2e2;
        color: #ef4444;
    }

    /* แถบฟิลเตอร์แบบ Chips */
    .comments-filter-bar {
        padding: 8px 12px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        flex-shrink: 0;
    }

    .filter-chip {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        padding: 3px 9px;
        border-radius: 16px;
        font-size: 11px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .filter-chip:hover {
        background: #f1f5f9;
        color: #1e293b;
        border-color: #cbd5e1;
    }
    .filter-chip.active {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
        font-weight: 600;
    }
    .filter-chip.chip-pending.active {
        background: #dc2626;
        border-color: #dc2626;
    }
    .filter-chip.chip-resolved.active {
        background: #16a34a;
        border-color: #16a34a;
    }
    .filter-chip.chip-feedback.active {
        background: #4f46e5;
        border-color: #4f46e5;
    }
    .chip-count {
        font-size: 10px;
        opacity: 0.9;
    }
    .chip-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }
    .dot-pending { background: #ef4444; }
    .dot-resolved { background: #10b981; }

    .sidebar-chat-footer {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 10px 12px;
        flex-shrink: 0;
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

    /* ปุ่มขยายเต็มจอ (ทรงเดิมแบบหน้าของนักศึกษา: ขอบมน 8px) */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        color: #475569;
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
        color: #0f172a;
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

    @media (max-width: 768px) {
        .landing-select-card {
            padding: 2rem 1rem;
            margin: 1rem auto;
        }
        .teacher-doc-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .editor-viewport {
            height: calc(100vh - 240px);
            min-height: 450px;
        }
    }
    .comment-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.03);
        transition: all 0.2s ease;
    }
    .comment-card.is-resolved {
        background: #f8fafc;
        border-color: #cbd5e1;
        opacity: 0.92;
    }
    .comment-reply-item {
        background: #f1f5f9;
        border-radius: 8px;
        padding: 8px 10px;
        margin-top: 6px;
        font-size: 12px;
    }
    .comment-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        object-fit: cover;
    }
    .comment-avatar-fallback {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
                กรุณาเลือกโครงงานที่ท่านรับผิดชอบเป็นอาจารย์ที่ปรึกษาหรือกรรมการสอบ เพื่อเปิดอ่านและตรวจเล่มเอกสาร Word แบบเรียลไทม์
            </p>

            <div class="card border-0 shadow-sm p-3 p-md-4 rounded-4 mx-auto mb-4 text-start" style="max-width: 620px; background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                <label class="form-label fw-semibold text-secondary small mb-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-folder-open text-primary me-1"></i> โครงงานที่ท่านดูแล ({{ $teacherProjects->count() }} โครงงาน)</span>
                    <span class="text-muted small" style="font-size: 11px;">คลิกเพื่อเลือก</span>
                </label>

                {{-- กล่อง Dropdown แบบ Smooth Select (custom-select-smooth) --}}
                <div class="mb-3">
                    <select id="selectLandingProject" class="custom-select-smooth" title="-- เลือกโครงงานที่ต้องการตรวจ --">
                        <option value="">-- กรุณาเลือกโครงงานที่ต้องการตรวจ --</option>
                        @foreach($teacherProjects as $tp)
                            @php
                                $docStatus = $tp->document->status ?? 'none';
                                $statusLabel = 'ยังไม่สร้างไฟล์';
                                if ($docStatus === 'submitted') {
                                    $statusLabel = 'นักศึกษาส่งตรวจแล้ว';
                                } elseif ($docStatus === 'forwarded_to_officer') {
                                    $statusLabel = 'ส่งต่อเจ้าหน้าที่แล้ว';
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

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                    <span class="text-muted small" style="font-size: 11.5px;">
                        <i class="fas fa-mouse-pointer text-primary me-1"></i> เลือกโครงงานเพื่อเข้าสู่หน้าตรวจทันที
                    </span>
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
            <p class="text-muted small mx-auto mb-4" style="max-width: 500px;">
                ท่านยังไม่ได้เป็นประธานที่ปรึกษาหรือกรรมการสอบในโครงงานที่กำลังดำเนินการ (Ongoing) ใดๆ ในระบบ
            </p>
            <a href="{{ url('/teacher') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้าหลัก Dashboard
            </a>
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
                    นักศึกษากลุ่มนี้ยังไม่ได้เข้าสู่ระบบเพื่อสร้างเล่มโครงงาน จึงยังไม่มีไฟล์เอกสาร Word ให้เปิดตรวจ 
                    กรุณารอให้นักศึกษาเข้าสู่ระบบเพื่อเริ่มจัดทำเล่มโครงงาน
                </p>

                @if(isset($project))
                    <div class="card bg-light border-0 text-start p-3 p-md-4 rounded-3 mx-auto mb-4" style="max-width: 620px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-white text-secondary border">ปีการศึกษา {{ $project->project_year }}</span>
                            <span class="small text-muted">ประเภท: {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}</span>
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
                // ตรวจสอบว่าโครงงานหรือเล่มเอกสารได้รับการอนุมัติสมบูรณ์แล้วหรือไม่
                $isDocApproved = ($docStatus === 'approved') || in_array($project->status_project ?? '', ['success', 'completed']);
            @endphp

            <div class="mb-3">
                <a href="{{ $isDocApproved ? url('/teacher/projects') : url('/teacher/document') }}" 
                   class="btn btn-back-page btn-sm px-3 shadow-sm rounded-pill d-inline-flex align-items-center justify-content-center"
                   title="{{ $isDocApproved ? 'ย้อนกลับไปยังคลังโครงงาน' : 'ย้อนกลับไปยังรายการเอกสาร' }}">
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
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark doc-title-text" style="font-size: 14px;">
                                    {{ \Illuminate\Support\Str::limit($project->title_th ?: $project->title_en, 40) }}
                                </span>
                                <span class="badge bg-light text-secondary border badge-mode" style="font-size: 10.5px;">
                                    <i class="fas fa-eye me-1 text-primary"></i> โหมดดูอย่างเดียว
                                </span>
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
                            {{-- แสดงป้ายสถานะเล่มเอกสาร (สำหรับโครงงานที่ยังไม่เสร็จสิ้น) --}}
                            @if(!empty($isSnapshotVersion))
                                <span class="badge bg-warning text-dark border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                    <i class="fas fa-history text-danger me-1"></i> ประวัติเวอร์ชัน {{ $viewVersion }} (ดูย้อนหลัง)
                                </span>
                                <a href="{{ route('teacher.collabora', ['id' => $project->id ?? null]) }}" class="btn btn-sm btn-primary rounded-pill px-2.5 py-1 text-decoration-none shadow-2xs" style="font-size: 11px;">
                                    <i class="fas fa-arrow-left me-1"></i> กลับสู่เวอร์ชันล่าสุด (v{{ $currentVersion ?? 1 }})
                                </a>
                            @elseif($docStatus === 'submitted')
                                @if(($currentVersion ?? 1) > 1)
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษาส่งตรวจเอกสารที่แก้ไขแล้วเมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งเอกสารที่แก้ไขแล้ว (v{{ $currentVersion ?? 1 }})
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจเมื่อ {{ $submittedFormatted ?? '-' }}">
                                        <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งตรวจแล้ว
                                    </span>
                                @endif
                            @elseif($docStatus === 'forwarded_to_officer')
                                <span class="badge bg-info-subtle text-info border border-info px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="ส่งต่อไปยังเจ้าหน้าที่แล้ว">
                                    <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                                </span>
                            @elseif(!empty($isReturnedByOfficer))
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="เจ้าหน้าที่ส่งกลับไปให้นักศึกษาแก้ไขเล่ม (อาจารย์ไม่ต้องตรวจซ้ำ)">
                                    <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ไข
                                </span>
                            @elseif(!empty($hasAnyRevisionRequest))
                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="อาจารย์ส่งกลับไปให้นักศึกษาแก้ไข">
                                    <i class="fas fa-undo-alt me-1"></i> ส่งกลับไปแก้ไข
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษายังอยู่ในขั้นตอนร่างเอกสาร">
                                    <i class="fas fa-pencil-alt me-1"></i> กำลังยกร่าง (ยังไม่ส่ง)
                                </span>
                            @endif

                            {{-- ปุ่มรวม: แสดงสถานะและกดอนุมัติเล่มของคณะกรรมการ (ประธานและกรรมการ) --}}
                            <button type="button" 
                                    id="btnShowTeacherApprovals"
                                    class="btn btn-sm {{ (!empty($isAllTeachersApproved) || $docStatus === 'forwarded_to_officer') ? 'btn-outline-success text-success border-success' : (!empty($hasCurrentTeacherApproved) ? 'btn-outline-success text-success border-success' : (!empty($hasCurrentTeacherRequestedRevision) && $docStatus === 'draft' ? 'btn-outline-danger text-danger border-danger' : 'btn-outline-primary text-primary border-primary')) }} rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5"
                                    style="height: 32px; font-size: 12.5px; background: #ffffff;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalTeacherApprovals"
                                    title="คลิกเพื่อดูสถานะและอนุมัติเล่มโครงงาน">
                                @if(!empty($isAllTeachersApproved) || $docStatus === 'forwarded_to_officer')
                                    <i class="fas fa-check-double text-success me-1"></i>
                                    <span>กรรมการอนุมัติครบแล้ว (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @elseif(!empty($isReturnedByOfficer))
                                    <i class="fas fa-user-shield text-warning me-1"></i>
                                    <span>คุณตรวจผ่านแล้ว (เจ้าหน้าที่ส่งกลับไปแก้)</span>
                                @elseif(!empty($hasCurrentTeacherApproved))
                                    <i class="fas fa-check-circle text-success me-1"></i>
                                    <span>คุณตรวจผ่านแล้ว (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @elseif(!empty($hasCurrentTeacherRequestedRevision) && $docStatus === 'draft')
                                    <i class="fas fa-undo-alt text-danger me-1"></i>
                                    <span>คุณส่งกลับไปแก้ไข (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @else
                                    <i class="fas fa-user-check text-primary me-1"></i>
                                    <span>อนุมัติเล่ม (<strong id="textTeacherApprovedCount">{{ $teacherApprovedCount ?? 0 }}</strong>/{{ $teacherTotalRequired ?? 0 }})</span>
                                @endif
                            </button>
                        @endif

                        {{-- ปุ่มเปิดแผงข้อเสนอแนะและการตรวจเล่ม (Right Workspace Sidebar แบบเดียวกับหน้าของนักศึกษา: อาจารย์ไม่มีป้ายแจ้งเตือนสีแดง) --}}
                        <button type="button" 
                                id="btnTeacherComments"
                                class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5" 
                                style="height: 32px; font-size: 12.5px; border-color: #cbd5e1; background: #ffffff;"
                                onclick="toggleTeacherCommentsSidebar()"
                                title="เปิด/ปิด แผงติชมและข้อเสนอแนะ">
                            <i class="fas fa-comment-dots text-primary"></i>
                            <span>ติชม & แก้ไข</span>
                        </button>

                        {{-- ปุ่มเปิดเต็มจอ (สไตล์เดียวกับหน้าของนักศึกษา) --}}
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

                    @if(isset($project))
                    <!-- แถบเครื่องมือรวมฝั่งขวา: ติชม & แก้ไขเล่มโครงงาน (Right Workspace Sidebar แบบเดียวกับนักศึกษา) -->
                    <aside id="customTeacherSidebar" class="custom-teacher-sidebar is-collapsed">
                        <!-- ส่วนหัวแถบด้านขวา -->
                        <div class="sidebar-header-unified">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-comment-dots text-primary"></i>
                                <span class="fw-bold text-dark" style="font-size: 13.5px;">ติชม & แก้ไขเล่มโครงงาน</span>
                            </div>
                            <button type="button" class="sidebar-close-btn" onclick="toggleTeacherCommentsSidebar(false)" title="ปิดแถบด้านข้าง">&times;</button>
                        </div>

                        <!-- แถบฟิลเตอร์แบบ Chips สไตล์มินิมอล -->
                        <div class="comments-filter-bar">
                            <button type="button" class="filter-chip active" id="btnFilterAll" onclick="window.CommentDoc.setFilter('all', this)">
                                <span>ทั้งหมด</span>
                                <span class="chip-count" id="tabCountAll">0</span>
                            </button>
                            <button type="button" class="filter-chip chip-pending" id="btnFilterPending" onclick="window.CommentDoc.setFilter('pending', this)">
                                <span class="chip-dot dot-pending"></span>
                                <span>รอแก้ไข</span>
                                <span class="chip-count" id="tabCountPending">0</span>
                            </button>
                            <button type="button" class="filter-chip chip-resolved" id="btnFilterResolved" onclick="window.CommentDoc.setFilter('resolved', this)">
                                <span class="chip-dot dot-resolved"></span>
                                <span>แก้แล้ว</span>
                                <span class="chip-count" id="tabCountResolved">0</span>
                            </button>
                            <button type="button" class="filter-chip chip-feedback" id="btnFilterFeedback" onclick="window.CommentDoc.setFilter('feedback', this)">
                                <span>ความเห็น</span>
                                <span class="chip-count" id="tabCountFeedback">0</span>
                            </button>
                        </div>

                        <!-- ส่วนเนื้อหารายการคอมเมนต์ (Comments Stream) -->
                        <div class="sidebar-body p-2.5 overflow-y-auto flex-grow-1" id="commentsStreamContainer" style="overflow-y: auto;">
                            <div class="text-center py-5 text-muted" id="commentsLoadingState">
                                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                <div class="small">กำลังโหลดข้อมูล...</div>
                            </div>
                        </div>

                        <!-- ส่วนท้าย: กล่องพิมพ์ข้อเสนอแนะใหม่ (ตัดปุ่มตัวเลือก 'ส่งให้กลับไปแก้' สีแดงออกตามสั่ง) -->
                        <div class="sidebar-chat-footer bg-white border-top p-2.5 shadow-sm">
                            <form id="formAddMainComment" onsubmit="return false;">
                                <input type="hidden" name="commentType" id="typeFeedback" value="feedback">
                                <label class="form-label small fw-semibold text-dark mb-1 d-flex align-items-center justify-content-between">
                                    <span><i class="fas fa-pen text-primary me-1"></i>เพิ่มความคิดเห็น / ติชม</span>
                                    <span class="text-muted" style="font-size: 11px;">เห็นร่วมกันในกลุ่ม</span>
                                </label>
                                <div class="mb-2">
                                    <textarea class="form-control" id="inputNewCommentMessage" rows="3" placeholder="พิมพ์ข้อความติชม หรือบันทึกข้อเสนอแนะ..." style="font-size: 12.5px; border-radius: 8px; resize: none;" required></textarea>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small" style="font-size: 10.5px;">  
                                        <i class="fas fa-info-circle me-0.5"></i> บันทึกข้อเสนอแนะร่วมกัน
                                    </span>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" id="btnSubmitNewComment" style="font-size: 12px;">
                                        <i class="fas fa-paper-plane me-1"></i> ส่งข้อความ
                                    </button>
                                </div>
                            </form>
                        </div>
                    </aside>
                    @endif
                </div>

            </div>
        @endif

    @endif

</div>

@if(isset($project))
<!-- Modal แสดงรายละเอียดการอนุมัติของประธานและกรรมการ (Teacher Approvals Modal) -->
<div class="modal fade" id="modalTeacherApprovals" tabindex="-1" aria-labelledby="modalTeacherApprovalsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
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
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-success-subtle text-success border border-success">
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
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-warning-subtle text-warning-emphasis border border-warning">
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
                @elseif(!empty($hasAnyRevisionRequest) && $docStatus === 'draft')
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-danger-subtle text-danger border border-danger">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-undo-alt fs-4 text-danger"></i>
                            <div>
                                <div class="fw-bold small">ส่งกลับไปแก้ไข (มีอาจารย์สั่งให้แก้ไขเล่ม)</div>
                                <div style="font-size: 11px;">ตรวจผ่านแล้ว {{ $teacherApprovedCount ?? 0 }} จากทั้งหมด {{ $teacherTotalRequired ?? 0 }} ท่าน (รอส่งตรวจใหม่หลังแก้ไข)</div>
                            </div>
                        </div>
                        <span class="badge bg-danger rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ $teacherApprovedCount ?? 0 }}/{{ $teacherTotalRequired ?? 0 }}
                        </span>
                    </div>
                @else
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-warning-subtle text-warning-emphasis border border-warning">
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
                            <div class="list-group-item d-flex align-items-center justify-content-between p-2.5 px-3 bg-white border-bottom">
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

            <div class="modal-footer bg-light border-top py-2.5 px-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">
                    ปิดหน้าต่าง
                </button>

                {{-- ปุ่มอนุมัติเล่มของอาจารย์คนปัจจุบันใน Modal --}}
                @if($docStatus === 'submitted' && empty($isAllTeachersApproved))
                    @php
                        $isAdvisorInProject = false;
                        if (isset($teacherApprovalList) && is_array($teacherApprovalList)) {
                            foreach ($teacherApprovalList as $advItem) {
                                if (!empty($advItem['is_me'])) {
                                    $isAdvisorInProject = true;
                                    break;
                                }
                            }
                        }
                    @endphp

                    @if($isAdvisorInProject)
                        <button type="button" 
                                id="btnToggleTeacherApproval"
                                class="btn btn-sm {{ !empty($hasCurrentTeacherApproved) ? 'btn-outline-danger' : 'btn-success' }} rounded-pill px-4 shadow-sm"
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
                @elseif($docStatus === 'forwarded_to_officer' || !empty($isAllTeachersApproved))
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 shadow-sm" disabled>
                        <i class="fas fa-lock me-1"></i> ส่งต่อเจ้าหน้าที่แล้ว (ไม่สามารถยกเลิกได้)
                    </button>
                @elseif(!empty($isReturnedByOfficer))
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ไข (รอนักศึกษาแก้เล่ม)
                    </span>
                @elseif(!empty($hasAnyRevisionRequest))
                    <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-undo-alt me-1"></i> ส่งกลับไปแก้ไข (รอนักศึกษาแก้และส่งตรวจใหม่)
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
    | บล็อก: สลับการเปิด/ปิด แถบติชมและข้อเสนอแนะฝั่งขวา (Right Workspace Sidebar)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "ติชม & แก้ไข" หรือคลิกปุ่มกากบาทปิดแถบ
    | • ทำงาน: สลับคลาส is-collapsed บนแถบ aside #customTeacherSidebar แสดงผลเคียงข้างกรอบ Collabora
    |          พร้อมเรียก CommentDoc.fetchComments() เพื่อดึงรายการข้อความล่าสุด
    | • ทำงานต่อ: ทริกเกอร์ window.resize เพื่อปรับขนาดกรอบ Collabora ให้พอดีหน้าจอ
    */
    function toggleTeacherCommentsSidebar(forceOpen = null) {
        const sidebar = document.getElementById('customTeacherSidebar');
        const btn = document.getElementById('btnTeacherComments');
        if (!sidebar) return;

        const isCurrentlyOpen = !sidebar.classList.contains('is-collapsed');
        let shouldOpen = forceOpen !== null ? forceOpen : !isCurrentlyOpen;

        if (shouldOpen) {
            sidebar.classList.remove('is-collapsed');
            if (btn) {
                btn.classList.add('btn-primary', 'text-white');
                btn.classList.remove('btn-outline-secondary');
            }
            if (window.CommentDoc && typeof window.CommentDoc.fetchComments === 'function') {
                window.CommentDoc.fetchComments();
            }
        } else {
            sidebar.classList.add('is-collapsed');
            if (btn) {
                btn.classList.remove('btn-primary', 'text-white');
                btn.classList.add('btn-outline-secondary');
            }
        }

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
    }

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
    function toggleTeacherApproval() {
        const btn = $('#btnToggleTeacherApproval');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...');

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
    }
</script>

{{-- โหลดโมดูลระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (BackToEdit & Comment Module) --}}
<script src="{{ asset('js/backtoedit_and_commentdoc.js') }}?v={{ time() }}"></script>
<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 4: เชื่อมต่อระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (CommentDoc Module)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บและ commentdoc.js โหลดเสร็จสมบูรณ์
    | • ทำงาน: กำหนดค่า projectId, endpoint และ token ให้ CommentDoc เริ่มต้นทำงาน
    | • ทำงานต่อ: ผูก Event ของ Offcanvas และ Form พร้อมเรนเดอร์คอมเมนต์แบบ AJAX
    */
    $(document).ready(function() {
        if (window.CommentDoc && {{ isset($project) ? 'true' : 'false' }}) {
            window.CommentDoc.init({
                projectId: {{ isset($project) ? $project->id : 'null' }},
                endpoint: '{{ url("/collabora/comments") }}',
                csrfToken: '{{ csrf_token() }}',
                badgeSelector: null // ฝั่งอาจารย์ไม่ต้องมีป้ายแจ้งเตือนตัวเลขสีแดงบนปุ่ม เหมือนของนักศึกษา
            });
        }
    });
</script>
