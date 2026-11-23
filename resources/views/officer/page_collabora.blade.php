<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร Collabora Online สำหรับเจ้าหน้าที่ (Officer View-Only Mode)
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

    /* ปุ่มขยายเต็มจอ (ทรงเดียวกับหน้าของอาจารย์: ขอบมน 8px) */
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

    /* กรอบพื้นที่แสดง Collabora Iframe */
    /* คอนเทนเนอร์ Iframe และแถบเครื่องมือติชมฝั่งขวา */
    .officer-editor-container {
        position: relative;
        width: 100%;
        height: 82vh;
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

    /* แถบเครื่องมือติชมฝั่งขวา (Right Workspace Sidebar แบบเดียวกับหน้าของอาจารย์และนักศึกษา) */
    .custom-officer-sidebar {
        width: 380px;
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

    .custom-officer-sidebar.is-collapsed {
        display: none !important;
    }

    .sidebar-header-unified {
        padding: 8px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .sidebar-close-btn {
        background: none;
        border: none;
        font-size: 18px;
        color: #94a3b8;
        cursor: pointer;
        padding: 0 4px;
        line-height: 1;
    }
    .sidebar-close-btn:hover {
        color: #0f172a;
    }

    /* แถบ Filter แบบ Minimal Chips */
    .comments-filter-bar {
        display: flex;
        gap: 6px;
        padding: 8px 12px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        overflow-x: auto;
    }

    .filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .filter-chip:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .filter-chip.active {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }

    .filter-chip .chip-count {
        font-size: 10px;
        opacity: 0.85;
    }

    .chip-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }

    .dot-pending { background-color: #ef4444; }
    .dot-resolved { background-color: #10b981; }

    .sidebar-footer-form {
        padding: 10px 12px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }

    @media (max-width: 768px) {
        .custom-officer-sidebar {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            z-index: 100;
        }
    }

    /* โหมดเต็มจอ (In-Window Fullscreen) */
    .officer-doc-wrapper.is-fullscreen {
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
        box-shadow: none !important;
    }

    .officer-doc-wrapper.is-fullscreen .officer-doc-header {
        padding: 5px 16px !important;
        height: 48px !important;
        min-height: 48px !important;
        max-height: 48px !important;
        background: #ffffff !important;
        border-bottom: 1px solid #cbd5e1 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
    }

    .officer-doc-wrapper.is-fullscreen .officer-editor-container {
        height: calc(100vh - 48px) !important;
        min-height: 0 !important;
    }

    /* ฝั่งซ้ายในโหมดเต็มจอ */
    .officer-doc-wrapper.is-fullscreen .doc-icon-badge {
        width: 30px !important;
        height: 30px !important;
        border-radius: 6px !important;
        font-size: 14px !important;
    }

    .officer-doc-wrapper.is-fullscreen .doc-title-text {
        font-size: 13.5px !important;
        font-weight: 600 !important;
        line-height: 1.2 !important;
    }

    .officer-doc-wrapper.is-fullscreen .doc-meta-info {
        display: block !important;
        font-size: 11px !important;
        line-height: 1.2 !important;
        margin-top: 2px !important;
    }

    .officer-doc-wrapper.is-fullscreen .badge-mode {
        font-size: 10px !important;
        padding: 2px 7px !important;
    }

    /* ฝั่งขวาในโหมดเต็มจอ */
    .officer-doc-wrapper.is-fullscreen .header-actions {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        flex-wrap: nowrap !important;
    }

    .officer-doc-wrapper.is-fullscreen .header-actions .badge,
    .officer-doc-wrapper.is-fullscreen .header-actions .btn {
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

    .officer-doc-wrapper.is-fullscreen .btn-fullscreen {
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

    .officer-doc-wrapper.is-fullscreen .btn-fullscreen:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }

    /* สไตล์การ์ดข้อคิดเห็นและติชม (Comment & Revisions Cards) */
    .comment-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        padding: 12px 14px;
        margin-bottom: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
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

    /* กล่องหน้าแรกสำหรับเลือกโครงงาน (Landing Select Card) เหมือนของอาจารย์ */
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

    /* Responsive ปรับแต่งสำหรับ Mobile & iPad */
    @media (max-width: 768px) {
        .landing-select-card {
            padding: 2rem 1rem;
            margin: 1rem auto;
        }
        .officer-doc-header {
            padding: 10px 12px;
            gap: 8px;
        }
        .officer-editor-container {
            height: 70vh;
            min-height: 500px;
        }
        .doc-title-text {
            max-width: 180px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    }
</style>

<div class="container-fluid py-3 px-2 px-md-4">

    {{-- =========================================================================
         กรณีที่ 0: หน้า Landing State ให้เลือกโครงงานก่อน (พร้อม Custom Smooth Select) เหมือนของอาจารย์
         ========================================================================= --}}
    @if(!empty($needsSelection))
        <div class="landing-select-card">
            <div class="landing-icon-wrapper">
                <i class="fas fa-file-signature"></i>
            </div>

            <div class="mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill" style="font-size: 12px;">
                    <i class="fas fa-tasks me-1"></i> ระบบตรวจเล่มเอกสารโครงงาน (เจ้าหน้าที่)
                </span>
            </div>

            <h4 class="fw-bold text-dark mb-2">เลือกโครงงานที่ต้องการตรวจเอกสาร</h4>
            <p class="text-muted small mx-auto mb-4" style="max-width: 520px; line-height: 1.6;">
                กรุณาเลือกโครงงานประเภท{{ $dutyLabel ?? 'โครงงาน' }}ในความรับผิดชอบของท่าน เพื่อเปิดอ่านและตรวจเล่มเอกสาร Word แบบเรียลไทม์
            </p>

            <div class="card border-0 shadow-sm p-3 p-md-4 rounded-4 mx-auto mb-4 text-start" style="max-width: 620px; background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                <label class="form-label fw-semibold text-secondary small mb-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-folder-open text-primary me-1"></i> โครงงานในความรับผิดชอบ ({{ $officerProjects->count() }} โครงงาน)</span>
                    <span class="text-muted small" style="font-size: 11px;">คลิกเพื่อเลือก</span>
                </label>

                {{-- กล่อง Dropdown แบบ Smooth Select (custom-select-smooth) --}}
                <div class="mb-3">
                    <select id="selectLandingProject" class="custom-select-smooth" title="-- เลือกโครงงานที่ต้องการตรวจ --">
                        <option value="">-- กรุณาเลือกโครงงานที่ต้องการตรวจ --</option>
                        @foreach($officerProjects as $op)
                            @php
                                $docStatus = $op->document->status ?? 'none';
                                $statusLabel = 'ยังไม่สร้างไฟล์';
                                if ($docStatus === 'forwarded_to_officer') {
                                    $statusLabel = 'ส่งต่อให้ตรวจแล้ว';
                                } elseif ($docStatus === 'approved' || $op->status_project === 'success') {
                                    $statusLabel = 'ผ่านโครงงานแล้ว';
                                } elseif ($docStatus === 'submitted') {
                                    $statusLabel = 'รออาจารย์ตรวจ';
                                } elseif ($docStatus === 'draft') {
                                    $opRev = !empty($op->document->revision_requests) ? json_decode($op->document->revision_requests, true) : [];
                                    $opIsOfficerRev = (is_array($opRev) && !empty($opRev['officer']) && empty($opRev['officer']['resolved']));
                                    if ($opIsOfficerRev) {
                                        $statusLabel = 'เจ้าหน้าที่ส่งกลับไปแก้ไข';
                                    } else {
                                        $statusLabel = 'กำลังยกร่าง';
                                    }
                                }
                            @endphp
                            <option value="{{ $op->id }}">
                                ปี {{ $op->project_year }} • {{ \Illuminate\Support\Str::limit($op->title_th ?: $op->title_en, 45) }} ({{ $statusLabel }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                    <span class="text-muted small" style="font-size: 11.5px;">
                        <i class="fas fa-mouse-pointer text-primary me-1"></i> เลือกโครงงานเพื่อเข้าสู่หน้าตรวจทันที
                    </span>
                    <a href="{{ route('officer.index') }}" class="btn btn-sm btn-link text-decoration-none text-secondary p-0" style="font-size: 12.5px;">
                        <i class="fas fa-arrow-left me-1"></i> กลับหน้าหลัก Dashboard
                    </a>
                </div>
            </div>
        </div>

    {{-- =========================================================================
         กรณีพิเศษ: เจ้าหน้าที่ยังไม่มีโครงงานที่รับผิดชอบในระบบ
         ========================================================================= --}}
    @elseif(!empty($noProjects))
        <div class="landing-select-card">
            <div class="empty-doc-icon-wrapper">
                <i class="fas fa-folder-open"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">ไม่พบข้อมูลโครงงานในความรับผิดชอบ</h4>
            <p class="text-muted small mx-auto mb-4" style="max-width: 500px;">
                ไม่พบโครงงานประเภท{{ $dutyLabel ?? 'โครงงาน' }}ที่เปิดดำเนินการในระบบขณะนี้
            </p>
            <a href="{{ route('officer.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้าหลัก Dashboard
            </a>
        </div>

    {{-- =========================================================================
         กรณีเลือกโครงงานแล้ว: แสดงหน้าตรวจเอกสาร (หรือแจ้งเตือนกรณีเอกสารยังไม่สร้าง)
         ========================================================================= --}}
    @else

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
                    <a href="{{ url('/officer/document') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                        <i class="fas fa-arrow-left me-1"></i> เลือกโครงงานอื่น
                    </a>
                </div>
            </div>
        @else
            {{-- ส่วนแถบนำทางด้านบน (Top Navigation Bar) --}}
            <div class="mb-3">
                <a href="{{ url('/officer/document') }}" 
                   class="btn btn-back-page btn-sm px-3 shadow-sm rounded-pill d-inline-flex align-items-center justify-content-center">
                    <i class="fas fa-arrow-left me-1"></i> เลือกโครงงานอื่น
                </a>
            </div>

        {{-- กล่อง Wrapper หน้าต่างตรวจเอกสาร Collabora Online --}}
        <div class="officer-doc-wrapper" id="officerDocWrapper">
            {{--
            |--------------------------------------------------------------------------
            | ส่วนหัวการ์ดเอกสาร (Officer Document Header)
            |--------------------------------------------------------------------------
            | • ทำงานก่อน: แถบนำทางด้านบนแสดงผลเสร็จ
            | • ทำงาน: แสดงชื่อโครงงาน, โหมดดูอย่างเดียว, วันที่แก้ไขล่าสุด และปุ่มคำสั่งหลัก
            | • ทำงานต่อ: ควบคุม iframe และแสดงผล Collabora Online ด้านล่าง
            --}}
            <div class="officer-doc-header">
                {{-- ฝั่งซ้าย: ข้อมูลโครงงาน + ป้ายกำกับโหมดดูอย่างเดียว (รูปแบบเดียวกับฝั่งอาจารย์) --}}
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
                                <span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs" style="background-color: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; font-size: 11px;" title="โครงงานสหกิจศึกษา">
                                    <i class="fas fa-building"></i> สหกิจศึกษา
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

                {{-- ฝั่งขวา: สถานะเล่ม + ปุ่มอนุมัติผ่านรอบ + ปุ่มติชม & แก้ไข + ปุ่มเต็มจอ --}}
                <div class="header-actions d-flex align-items-center gap-2 flex-wrap">
                    @if(!empty($isSnapshotVersion))
                        <span class="badge bg-warning text-dark border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                            <i class="fas fa-history text-danger me-1"></i> ประวัติเวอร์ชัน {{ $viewVersion }} (ดูย้อนหลัง)
                        </span>
                        <a href="{{ route('officer.collabora', ['id' => $project->id]) }}" class="btn btn-sm btn-primary rounded-pill px-2.5 py-1 text-decoration-none shadow-2xs" style="font-size: 11px;">
                            <i class="fas fa-arrow-left me-1"></i> กลับสู่เวอร์ชันล่าสุด (v{{ $currentVersion ?? 1 }})
                        </a>
                    @else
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
                        @elseif($isForwardedToOfficer)
                            <span class="badge bg-info-subtle text-info border border-info px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-paper-plane me-1"></i> อาจารย์ส่งต่อให้ตรวจ ({{ !empty($isCoop) ? 'สหกิจ' : ($project->status_project === 'wait' ? 'รอบ 50%' : 'รอบ 100%') }})
                            </span>
                        @elseif($project->status_project === 'passed_50' && $docStatus === 'draft')
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 12px;">
                                <i class="fas fa-check-circle me-1"></i> สอบ 50% ผ่านแล้ว
                            </span>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="นักศึกษากำลังจัดทำเล่มรอบ 100% ยังไม่ได้ส่งตรวจ">
                                <i class="fas fa-pencil-alt me-1"></i> รอนักศึกษาส่งตรวจ 100%
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 12px;" title="อาจารย์ที่ปรึกษายังไม่ได้กดส่งต่อเล่มมายังเจ้าหน้าที่">
                                <i class="fas fa-hourglass-start me-1"></i> รออาจารย์ส่งต่อ
                            </span>
                        @endif

                        {{-- ป้าย/ปุ่มแสดงสถานะและอนุมัติ หรือยกเลิกการอนุมัติสำหรับเจ้าหน้าที่ --}}
                        @if($canApprove)
                            {{-- ปุ่มอนุมัติขั้นตอนโครงงานสำหรับเจ้าหน้าที่ (เมื่อมีเล่มส่งต่อมาให้ตรวจ) --}}
                            <button type="button" 
                                    id="btnShowOfficerApproval"
                                    class="btn btn-sm btn-outline-primary text-primary border-primary rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5"
                                    style="height: 32px; font-size: 12.5px; background: #ffffff;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalOfficerApproval"
                                    title="คลิกเพื่อตรวจสอบรายละเอียดและอนุมัติโครงงาน">
                                <i class="fas fa-user-check text-primary me-1"></i>
                                <span>{{ $approveBtnLabel }}</span>
                            </button>
                        @elseif(!empty($canRevoke))
                            {{-- ปุ่มขอยกเลิกการอนุมัติ (เมื่ออนุมัติเสร็จแล้วและต้องการยกเลิกกรณีกดผิดพลาด) --}}
                            <button type="button" 
                                    id="btnRevokeOfficerApproval"
                                    class="btn btn-sm btn-outline-danger rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5"
                                    style="height: 32px; font-size: 12.5px; background: #ffffff;"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#modalConfirmRevokeApproval"
                                    title="คลิกเพื่อยกเลิกการอนุมัตินี้ (กรณีกดผิดพลาด)">
                                <i class="fas fa-undo-alt text-danger me-1"></i>
                                <span>ยกเลิกการอนุมัติ</span>
                            </button>
                        @else
                            {{-- ปุ่มดูสถานะขั้นตอน (กรณีรอส่งต่อ หรือยังไม่ถึงขั้นตอน) - ซ่อนหากผ่านโครงงานสมบูรณ์แล้วเพื่อไม่ให้ป้ายสถานะและปุ่มซ้ำซ้อนกัน --}}
                            @if($project->status_project !== 'success')
                                <button type="button" 
                                        id="btnShowOfficerApproval"
                                        class="btn btn-sm btn-outline-secondary text-secondary border-secondary rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5"
                                        style="height: 32px; font-size: 12.5px; background: #ffffff;"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalOfficerApproval"
                                        title="คลิกเพื่อดูรายละเอียดสถานะขั้นตอน">
                                    <i class="fas fa-clipboard-check text-secondary me-1"></i>
                                    <span>สถานะขั้นตอน ({{ $currentStageLabel }})</span>
                                </button>
                            @endif
                        @endif

                        {{-- ปุ่มเปิดแผงติชมและข้อเสนอแนะการตรวจเล่ม (Right Workspace Sidebar แบบเดียวกับอาจารย์และนักศึกษา) --}}
                        <button type="button" 
                                id="btnOfficerComments"
                                class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center justify-content-center gap-1.5"
                                style="height: 32px; font-size: 12.5px; border-color: #cbd5e1; background: #ffffff;"
                                onclick="toggleOfficerCommentsSidebar()"
                                title="เปิด/ปิด แผงติชมและข้อเสนอแนะ">
                            <i class="fas fa-comment-dots text-primary"></i>
                            <span>ติชม & แก้ไข</span>
                        </button>

                        {{-- ปุ่มสลับโหมดเต็มหน้าจอ (สไตล์เดียวกับฝั่งอาจารย์) --}}
                        <button type="button" 
                                class="btn-fullscreen" 
                                id="btnToggleFullscreen"
                                onclick="toggleFullscreen()"
                                title="แสดงผลเต็มหน้าต่างเบราว์เซอร์">
                            <i class="fas fa-expand" id="iconFullscreen"></i>
                            <span id="textFullscreen">เต็มจอ</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- กรอบแสดงเนื้อหาเอกสาร Collabora Online พร้อมแผงติชมฝั่งขวา (Right Workspace Sidebar) --}}
            <div class="officer-editor-container" id="officerEditorViewport">
                <div class="officer-frame-wrapper">
                    <iframe src="{{ $actionUrl }}" class="officer-collabora-frame" id="collaboraIframe" title="Collabora Online Document Editor" allow="clipboard-read; clipboard-write"></iframe>
                </div>

                @if(isset($project))
                <!-- แถบเครื่องมือรวมฝั่งขวา: ติชม & แก้ไขเล่มโครงงาน (Right Workspace Sidebar แบบเดียวกับอาจารย์และนักศึกษา) -->
                <aside id="customOfficerSidebar" class="custom-officer-sidebar is-collapsed">
                    <!-- ส่วนหัวแถบด้านขวา -->
                    <div class="sidebar-header-unified">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-comment-dots text-primary"></i>
                            <span class="fw-bold text-dark" style="font-size: 13.5px;">ติชม & แก้ไขเล่มโครงงาน</span>
                        </div>
                        <button type="button" class="sidebar-close-btn" onclick="toggleOfficerCommentsSidebar(false)" title="ปิดแถบด้านข้าง">&times;</button>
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

                    <!-- ส่วนท้าย: กล่องพิมพ์ข้อเสนอแนะใหม่สำหรับเจ้าหน้าที่ -->
                    <div class="sidebar-footer-form">
                        <form id="formAddMainComment" onsubmit="return false;">
                            <label class="form-label small fw-semibold text-dark mb-1 d-flex align-items-center justify-content-between" style="font-size: 11.5px;">
                                <span><i class="fas fa-pen text-primary me-1"></i>เพิ่มรายการติชม / สั่งแก้ไข</span>
                                <span class="text-muted" style="font-size: 10.5px;">ส่งให้นักศึกษาแก้ไข</span>
                            </label>

                            @php
                                $isStageApprovedByOfficer = (!empty($canRevoke) || (isset($project) && $project->status_project === 'success') || ($docStatus ?? '') === 'approved');
                            @endphp
                            <!-- ตัวเลือกประเภท: 1) ส่งให้กลับไปแก้ 2) ความคิดเห็น/ติชม -->
                            <div class="mb-1.5 p-1.5 rounded-3 bg-light border d-flex gap-2.5 align-items-center flex-wrap" style="font-size: 11px;">
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="radio" name="commentType" id="typeRevisionRequest" value="revision_request" {{ $isStageApprovedByOfficer ? 'disabled' : 'checked' }} style="cursor: {{ $isStageApprovedByOfficer ? 'not-allowed' : 'pointer' }};" title="{{ $isStageApprovedByOfficer ? 'ท่านได้อนุมัติขั้นตอนนี้แล้ว ต้องกดยกเลิกการอนุมัติก่อน จึงจะสั่งส่งกลับไปแก้ได้' : '' }}">
                                    <label class="form-check-label small fw-semibold {{ $isStageApprovedByOfficer ? 'text-muted opacity-50' : 'text-danger' }} user-select-none" for="typeRevisionRequest" style="cursor: {{ $isStageApprovedByOfficer ? 'not-allowed' : 'pointer' }}; font-size: 11px;">
                                        <i class="fas fa-exclamation-circle me-0.5"></i>ส่งให้กลับไปแก้
                                    </label>
                                </div>
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="radio" name="commentType" id="typeFeedback" value="feedback" {{ $isStageApprovedByOfficer ? 'checked' : '' }} style="cursor: pointer;">
                                    <label class="form-check-label small fw-semibold text-secondary user-select-none" for="typeFeedback" style="cursor: pointer; font-size: 11px;">
                                        <i class="fas fa-comment-dots me-0.5"></i>ความคิดเห็น / ติชม
                                    </label>
                                </div>
                                @if($isStageApprovedByOfficer)
                                    <div class="w-100 text-danger" style="font-size: 10px;">
                                        <i class="fas fa-lock me-1"></i>อนุมัติขั้นตอนนี้แล้ว (ต้องกดยกเลิกการอนุมัติก่อน จึงจะสั่งส่งกลับไปแก้ได้)
                                    </div>
                                @endif
                            </div>

                            <div class="mb-1.5">
                                <textarea class="form-control" id="inputNewCommentMessage" rows="3" placeholder="พิมพ์ข้อความติชม หรือระบุจุดที่ต้องปรับแก้ในเล่ม..." style="font-size: 12px; border-radius: 8px; resize: none;" required></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small" style="font-size: 10.5px;">  
                                    <i class="fas fa-info-circle me-0.5"></i> แก้ไข/ลบย้อนหลังได้
                                </span>
                                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" id="btnSubmitNewComment" style="font-size: 12px; height: 30px;">
                                    <i class="fas fa-paper-plane me-1"></i> บันทึกข้อความ
                                </button>
                            </div>
                        </form>
                    </div>
                </aside>
                @endif
            </div>
        </div>
    @endif
</div>

{{--
|--------------------------------------------------------------------------
| Modal แสดงรายละเอียดและอนุมัติขั้นตอนโครงงานสำหรับเจ้าหน้าที่ (Officer Approval Modal)
|--------------------------------------------------------------------------
| • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่ม "อนุมัติขั้นตอน" หรือ "สถานะขั้นตอน" บน Header Bar
| • ทำงาน: แสดงป็อปอัปยืนยัน สรุปข้อมูลโครงงาน สมาชิก และคณะกรรมการที่ปรึกษา
| • ทำงานต่อ: เมื่อคลิกยืนยัน จะเรียกใช้ฟังก์ชัน executeApproveStage() ส่ง AJAX บันทึกผล
--}}
<div class="modal fade" id="modalOfficerApproval" tabindex="-1" aria-labelledby="modalOfficerApprovalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            {{-- ส่วนหัว Modal --}}
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 16px;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="modalOfficerApprovalLabel">
                            อนุมัติขั้นตอนโครงงาน (เจ้าหน้าที่)
                        </h6>
                        <small class="text-muted" style="font-size: 11px;">
                            ตรวจสอบความถูกต้องและยืนยันการอนุมัติขั้นตอนของโครงงาน
                        </small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- เนื้อหาภายใน Modal --}}
            <div class="modal-body p-3 p-md-4">
                {{-- กล่องสรุปสถานะการส่งตรวจ --}}
                @if($project->status_project === 'success')
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-success-subtle text-success border border-success">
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
                @elseif(!empty($canApprove))
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-primary-subtle text-primary border border-primary-subtle">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-clipboard-check fs-4 text-primary"></i>
                            <div>
                                <div class="fw-bold small">อาจารย์ส่งต่อมายังเจ้าหน้าที่แล้ว (พร้อมอนุมัติ)</div>
                                <div style="font-size: 11px;">ขั้นตอนปัจจุบัน: <strong>{{ $currentStageLabel ?? '-' }}</strong></div>
                            </div>
                        </div>
                        <span class="badge bg-primary rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            {{ !empty($isCoop) ? 'รอบสหกิจศึกษา' : ($project->status_project === 'wait' ? 'รอบ 50%' : 'รอบ 100%') }}
                        </span>
                    </div>
                @else
                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between bg-warning-subtle text-warning-emphasis border border-warning">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-hourglass-half fs-4 text-warning"></i>
                            <div>
                                <div class="fw-bold small">รออาจารย์ส่งต่อเล่มเอกสาร</div>
                                <div style="font-size: 11px;">คณะกรรมการที่ปรึกษายังไม่ได้อนุมัติครบหรือยังไม่ได้ส่งต่อ</div>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1" style="font-size: 11.5px;">
                            รอส่งต่อ
                        </span>
                    </div>
                @endif

                {{-- กล่องสรุปรายละเอียดโครงงาน --}}
                <div class="card bg-light border-0 rounded-3 p-3 mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <span class="badge bg-white text-secondary border" style="font-size: 10.5px;">
                            ปีการศึกษา {{ $project->project_year }}
                        </span>
                        <span class="badge bg-white text-primary border" style="font-size: 10.5px;">
                            {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                        </span>
                    </div>
                    <div class="fw-bold text-dark small mb-1" style="line-height: 1.4;">
                        {{ $project->title_th ?: $project->title_en }}
                    </div>
                    @if($project->title_en && $project->title_th)
                        <div class="text-muted" style="font-size: 11px;">{{ $project->title_en }}</div>
                    @endif
                </div>

                {{-- รายชื่อสมาชิกในกลุ่ม --}}
                <label class="form-label small fw-semibold text-secondary mb-1.5 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-users text-primary me-1"></i> สมาชิกในกลุ่ม ({{ $members->count() }} คน)</span>
                    <span class="text-muted" style="font-size: 11px;">กลุ่ม: {{ $groupFolder ?? '-' }}</span>
                </label>
                <div class="list-group rounded-3 border mb-3">
                    @forelse($members as $m)
                        <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-3 bg-white border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                @if(!empty($m->profile_picture))
                                    <img src="{{ asset($m->profile_picture) }}" alt="{{ $m->name }}" class="rounded-circle border" style="width: 28px; height: 28px; object-fit: cover;">
                                @else
                                    <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 11px;">
                                        {{ mb_substr($m->name, 0, 1) }}
                                    </div>
                                @endif
                                <div>
                                    <span class="text-dark fw-medium small" style="font-size: 12px;">{{ $m->name }}</span>
                                    <span class="text-muted ms-1" style="font-size: 11px;">({{ $m->student_id }})</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small p-2 px-3">ยังไม่มีข้อมูลสมาชิก</div>
                    @endforelse
                </div>

                {{-- คณะกรรมการที่ปรึกษา --}}
                @if(isset($advisors))
                    <label class="form-label small fw-semibold text-secondary mb-1.5">
                        <i class="fas fa-chalkboard-teacher text-primary me-1"></i> คณะกรรมการที่ปรึกษา:
                    </label>
                    <div class="list-group rounded-3 border mb-3">
                        @if(!empty($advisors['president']))
                            <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-3 bg-white border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary-subtle text-primary border fw-bold d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 10px;">
                                        <i class="fas fa-crown"></i>
                                    </div>
                                    <span class="text-dark small" style="font-size: 12px;">{{ $advisors['president']->name }}</span>
                                </div>
                                <span class="badge bg-light text-primary border" style="font-size: 10px;">ประธานที่ปรึกษา</span>
                            </div>
                        @endif
                        @if(!empty($advisors['committee_1']))
                            <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-3 bg-white border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 10px;">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <span class="text-dark small" style="font-size: 12px;">{{ $advisors['committee_1']->name }}</span>
                                </div>
                                <span class="badge bg-light text-secondary border" style="font-size: 10px;">กรรมการ</span>
                            </div>
                        @endif
                        @if(!empty($advisors['committee_2']))
                            <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-3 bg-white border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 10px;">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <span class="text-dark small" style="font-size: 12px;">{{ $advisors['committee_2']->name }}</span>
                                </div>
                                <span class="badge bg-light text-secondary border" style="font-size: 10px;">กรรมการ</span>
                            </div>
                        @endif
                        @if(!empty($project->advisor_special))
                            <div class="list-group-item d-flex align-items-center justify-content-between p-2 px-3 bg-white">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light text-secondary border fw-bold d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 10px;">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <span class="text-dark small" style="font-size: 12px;">{{ $project->advisor_special }}</span>
                                </div>
                                <span class="badge bg-light text-secondary border" style="font-size: 10px;">ที่ปรึกษาพิเศษ</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- ข้อความคำอธิบายการอนุมัติ --}}
                @if(!empty($canApprove))
                    <div class="alert alert-light border rounded-3 p-2.5 mb-0 d-flex align-items-start gap-2" style="font-size: 11.5px; background: #f8fafc;">
                        <i class="fas fa-info-circle text-primary mt-0.5"></i>
                        <div class="text-muted" style="line-height: 1.45;">
                            เมื่อกดปุ่ม <strong>"ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}"</strong> ระบบจะปรับสถานะโครงงานเป็น 
                            @if(!empty($isCoop))
                                <strong class="text-dark">ผ่านโครงงานแล้ว (success)</strong>
                            @elseif($project->status_project === 'wait')
                                <strong class="text-dark">ผ่านการสอบก้าวหน้า 50% (passed_50)</strong> เพื่อให้นักศึกษาจัดทำรอบ 100% ต่อไป
                            @else
                                <strong class="text-dark">ผ่านโครงงานสมบูรณ์แล้ว (success)</strong>
                            @endif
                            และบันทึกประวัติการอนุมัติโดยเจ้าหน้าที่ทันที
                        </div>
                    </div>
                @endif
            </div>

            {{-- ส่วนท้าย Modal --}}
            <div class="modal-footer bg-light border-top py-2.5 px-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">
                    ปิดหน้าต่าง
                </button>

                @if(!empty($canApprove))
                    <button type="button" 
                            id="btnConfirmApproveStage"
                            class="btn btn-sm btn-success rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                            style="font-size: 13px;"
                            onclick="executeApproveStage()"
                            title="คลิกเพื่อยืนยันอนุมัติขั้นตอน">
                        <i class="fas fa-check-circle"></i>
                        <span>ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}</span>
                    </button>
                @elseif(!empty($canRevoke))
                    <button type="button" 
                            class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-2xs d-inline-flex align-items-center gap-1.5"
                            data-bs-dismiss="modal"
                            data-bs-toggle="modal"
                            data-bs-target="#modalConfirmRevokeApproval"
                            title="คลิกเพื่อยกเลิกการอนุมัตินี้ (กรณีกดผิดพลาด)">
                        <i class="fas fa-undo-alt me-1"></i>
                        <span>ยกเลิกการอนุมัติ</span>
                    </button>
                @elseif(!empty($project) && $project->status_project === 'success')
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-award me-1"></i> ผ่านโครงงานสมบูรณ์แล้ว
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1.5 rounded-pill" style="font-size: 11.5px;">
                        <i class="fas fa-hourglass-start me-1"></i> รออาจารย์ส่งต่อ
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>

        {{-- =========================================================================
             Modal ยืนยันการยกเลิกการอนุมัติสำหรับเจ้าหน้าที่ (#modalConfirmRevokeApproval)
             ========================================================================= --}}
        @if(!empty($canRevoke))
        <div class="modal fade" id="modalConfirmRevokeApproval" tabindex="-1" aria-labelledby="modalConfirmRevokeApprovalLabel" aria-hidden="true" style="z-index: 100050;">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    {{-- Modal Header --}}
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

                    {{-- Modal Body --}}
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
                            <div class="small text-secondary mb-1">
                                <strong>สถานะปัจจุบัน:</strong> 
                                <span class="badge {{ $project->status_project === 'success' ? 'bg-success' : 'bg-info' }} rounded-pill">
                                    {{ $project->status_project === 'success' ? 'ผ่านโครงงานแล้ว' : 'ผ่านสอบ 50 แล้ว' }}
                                </span>
                            </div>
                            <div class="small text-secondary">
                                <strong>ผลที่จะเกิดขึ้น:</strong> 
                                <span class="text-danger fw-semibold">
                                    สถานะจะถูกย้อนกลับไปเป็น "รอเจ้าหน้าที่อนุมัติ" เพื่อให้สามารถตรวจสอบหรือส่งกลับไปแก้ไขใหม่ได้
                                </span>
                            </div>
                        </div>

                        <div class="alert alert-warning border-warning-subtle d-flex align-items-start gap-2 py-2 px-3 mb-0" style="font-size: 12px;">
                            <i class="fas fa-info-circle text-warning mt-0.5"></i>
                            <div>
                                หากกดยืนยัน ระบบจะบันทึกประวัติการยกเลิกโดยเจ้าหน้าที่ และเปิดให้ท่านสามารถดำเนินการอนุมัติใหม่ได้ทันที
                            </div>
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                            ไม่ยกเลิก (ปิดหน้าต่าง)
                        </button>
                        <button type="button" 
                                id="btnConfirmRevokeStage" 
                                class="btn btn-sm btn-danger rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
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
</div>

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 0: ผูก Event เลือกโครงงานจาก Custom Smooth Select หน้า Landing
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จ และ custom_select.js สร้าง UI เรียบร้อย
    | • ทำงาน: ดักจับ Event change จาก Select หน้า Landing ของเจ้าหน้าที่
    | • ทำงานต่อ: นำทางไปยัง URL /officer/document?id=... เพื่อโหลดเอกสาร
    */
    $(document).ready(function () {
        $('#selectLandingProject').on('change', function () {
            const pId = $(this).val();
            if (pId) {
                window.location.href = '{{ url("/officer/document") }}?id=' + pId;
            }
        });
    });
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 0.5: เปิด/ปิดแผงติชมและข้อเสนอแนะด้านขวา (Right Workspace Sidebar)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่ม "ติชม & แก้ไข" หรือคลิกปุ่มกากบาทปิดแถบ
    | • ทำงาน: สลับคลาส is-collapsed บนแถบ aside #customOfficerSidebar แสดงผลเคียงข้างกรอบ Collabora
    |          พร้อมเรียก CommentDoc.fetchComments() เพื่อดึงรายการข้อความล่าสุด
    | • ทำงานต่อ: ทริกเกอร์ window.resize เพื่อปรับขนาดกรอบ Collabora ให้พอดีหน้าจอ
    */
    function toggleOfficerCommentsSidebar(forceOpen = null) {
        const sidebar = document.getElementById('customOfficerSidebar');
        const btn = document.getElementById('btnOfficerComments');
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
    | ก้อนที่ 1: สลับโหมดเต็มหน้าจอ (In-Window Fullscreen)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่มเต็มจอ หรือกดปุ่ม ESC
    | • ทำงาน: สลับคลาส is-fullscreen เพื่อยืดกรอบเอกสารเต็มขนาดความกว้างและความสูงหน้าจอ
    | • ทำงานต่อ: ล็อค Scrollbar ของ body เพื่อไม่ให้หน้าเลื่อนขณะตรวจงาน
    */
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

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดอนุมัติรอบขั้นตอนสำหรับเจ้าหน้าที่ (Approve Stage)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่เปิด Modal #modalOfficerApproval และคลิกปุ่มยืนยันอนุมัติ
    | • ทำงาน: เปลี่ยนสถานะปุ่มเป็นกำลังบันทึก ยิง POST AJAX ไปยัง route('officer.document.approve.stage')
    | • ทำงานต่อ: ปิด Modal แจ้งเตือนความสำเร็จผ่าน iziToast แล้วรีเฟรชหน้าจอเพื่ออัปเดตสถานะใหม่
    */
    function executeApproveStage() {
        const btn = document.getElementById('btnConfirmApproveStage') || document.getElementById('btnApproveStage');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...';
        }

        fetch('{{ route("officer.document.approve.stage") }}', {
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
                const modalEl = document.getElementById('modalOfficerApproval');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const m = bootstrap.Modal.getInstance(modalEl);
                    if (m) m.hide();
                }
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({
                        title: 'สำเร็จ',
                        message: data.message || 'อนุมัติเรียบร้อยแล้ว',
                        position: 'topRight'
                    });
                }
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'ไม่สามารถอนุมัติได้',
                        message: data.message || 'เกิดข้อผิดพลาดในการอนุมัติ',
                        position: 'topRight'
                    });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}';
                }
            }
        })
        .catch(err => {
            console.error('Error approving stage:', err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'เชื่อมต่อไม่สำเร็จ',
                    message: 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์ กรุณาลองใหม่อีกครั้ง',
                    position: 'topRight'
                });
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยัน{{ $approveBtnLabel ?? 'อนุมัติผ่านโครงงาน' }}';
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2.1: เมธอดยกเลิกการอนุมัติสำหรับเจ้าหน้าที่ (Revoke Stage)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่เปิด Modal #modalConfirmRevokeApproval และคลิกปุ่มยืนยันยกเลิก
    | • ทำงาน: เปลี่ยนสถานะปุ่มเป็นกำลังยกเลิก ยิง POST AJAX ไปยัง route('officer.document.revoke.stage')
    | • ทำงานต่อ: ปิด Modal แจ้งเตือนผ่าน iziToast แล้วรีเฟรชหน้าจอเพื่ออัปเดตสถานะกลับไปรอตรวจใหม่
    */
    function executeRevokeStage() {
        const btn = document.getElementById('btnConfirmRevokeStage') || document.getElementById('btnRevokeOfficerApproval');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังยกเลิก...';
        }

        fetch('{{ route("officer.document.revoke.stage") }}', {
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
                    iziToast.success({
                        title: 'สำเร็จ',
                        message: data.message || 'ยกเลิกการอนุมัติเรียบร้อยแล้ว',
                        position: 'topRight'
                    });
                }
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'ไม่สามารถยกเลิกได้',
                        message: data.message || 'เกิดข้อผิดพลาดในการยกเลิก',
                        position: 'topRight'
                    });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-undo-alt me-1"></i> ยืนยันยกเลิกการอนุมัติ';
                }
            }
        })
        .catch(err => {
            console.error('Error revoking stage:', err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'เชื่อมต่อไม่สำเร็จ',
                    message: 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์ กรุณาลองใหม่อีกครั้ง',
                    position: 'topRight'
                });
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-undo-alt me-1"></i> ยืนยันยกเลิกการอนุมัติ';
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ระบบเผยแพร่โครงงานสู่สาธารณะ (Publish Project) สำหรับ เจ้าหน้าที่
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่ม "เผยแพร่" บน Header Bar
    | • ทำงาน: แสดง SweetAlert2 ยืนยัน และส่ง AJAX POST ไปยัง route officer.document.publish
    | • ทำงานต่อ: แจ้งเตือนสำเร็จและรีโหลดหน้าจอเพื่อเปลี่ยนสถานะเป็น publish
    */
    function confirmPublishProject(projectId, projectTitle) {
        Swal.fire({
            title: 'ยืนยันการเผยแพร่โครงงาน?',
            html: `<div class="text-secondary small mt-2" style="font-size: 13.5px; line-height: 1.6;">
                    คุณต้องการเผยแพร่โครงงาน <b>"${projectTitle}"</b> สู่สาธารณะ/คลังโครงงาน ใช่หรือไม่?<br>
                    <span class="text-primary mt-1 d-inline-block"><i class="fas fa-info-circle me-1"></i> เมื่อเผยแพร่แล้ว สถานะโครงงานจะเปลี่ยนเป็น <b>publish</b></span>
                   </div>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-globe me-1"></i> ยืนยันเผยแพร่',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#94a3b8',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('{{ route("officer.document.publish") }}', {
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
                .catch(err => {
                    Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + err.message);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                const data = result.value;
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'เผยแพร่สำเร็จ!',
                        text: data.message,
                        timer: 1200,
                        showConfirmButton: false,
                        timerProgressBar: true
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'เกิดข้อผิดพลาด'
                    });
                }
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ระบบยกเลิกการเผยแพร่โครงงาน (Unpublish Project) สำหรับ เจ้าหน้าที่
    |--------------------------------------------------------------------------
    */
    function confirmUnpublishProject(projectId) {
        Swal.fire({
            title: 'ยกเลิกการเผยแพร่โครงงาน?',
            html: `<div class="text-secondary small mt-2" style="font-size: 13.5px; line-height: 1.6;">
                    คุณต้องการยกเลิกการเผยแพร่โครงงานนี้ใช่หรือไม่?<br>
                    สถานะโครงงานจะถูกย้อนกลับมาเป็น <b>ผ่านสมบูรณ์ (success)</b>
                   </div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-undo me-1"></i> ยืนยันยกเลิกเผยแพร่',
            cancelButtonText: 'ปิด',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#94a3b8',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('{{ route("officer.document.unpublish") }}', {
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
                .catch(err => {
                    Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + err.message);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                const data = result.value;
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ยกเลิกเผยแพร่สำเร็จ!',
                        text: data.message,
                        timer: 1200,
                        showConfirmButton: false,
                        timerProgressBar: true
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'เกิดข้อผิดพลาด'
                    });
                }
            }
        });
    }
</script>
{{-- โหลด SweetAlert2 สำหรับเจ้าหน้าที่ --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- โหลดโมดูลระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (BackToEdit & Comment Module) --}}
<script src="{{ asset('js/backtoedit_and_commentdoc.js') }}?v={{ time() }}"></script>
<script>
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: เชื่อมต่อระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (CommentDoc Module)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บและ commentdoc.js โหลดเสร็จสมบูรณ์
    | • ทำงาน: กำหนดค่า projectId, endpoint และ token ให้ CommentDoc เริ่มต้นทำงานสำหรับเจ้าหน้าที่
    | • ทำงานต่อ: ผูก Event ของ Offcanvas เพื่อให้เจ้าหน้าที่พิมพ์คอมเมนต์และกด "ส่งกลับไปแก้ไข" ได้
    */
    $(document).ready(function() {
        if (window.CommentDoc && {{ isset($project) ? 'true' : 'false' }}) {
            window.CommentDoc.init({
                projectId: {{ isset($project) ? $project->id : 'null' }},
                endpoint: '{{ url("/collabora/comments") }}',
                csrfToken: '{{ csrf_token() }}'
            });
        }
    });
</script>
