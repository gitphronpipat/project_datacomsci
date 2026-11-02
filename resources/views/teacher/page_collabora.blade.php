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
        padding: 6px 14px !important;
        height: 40px !important;
    }

    .teacher-doc-wrapper.is-fullscreen .editor-viewport {
        height: calc(100vh - 40px) !important;
    }

    /* คอนเทนเนอร์ Iframe */
    .editor-viewport {
        position: relative;
        width: 100%;
        height: calc(100vh - 190px);
        min-height: 580px;
        background: #f1f5f9;
    }

    .editor-viewport iframe {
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

    /* ปุ่มขยายเต็มจอ (สไตล์เดียวกับหน้าของนักศึกษา) */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-fullscreen:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .teacher-doc-wrapper.is-fullscreen .btn-fullscreen {
        padding: 3px 10px !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        gap: 5px !important;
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

    .quick-pick-item {
        transition: all 0.2s ease;
    }

    .quick-pick-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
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
                                    $statusLabel = 'กำลังยกร่าง';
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

            {{-- ทางลัด: รายการโครงงานที่นักศึกษากดส่งตรวจแล้ว (รอตรวจ) --}}
            @php
                $submittedProjects = $teacherProjects->filter(function($tp) {
                    return isset($tp->document) && $tp->document->status === 'submitted';
                });
            @endphp

            @if($submittedProjects->isNotEmpty())
                <div class="mx-auto text-start" style="max-width: 620px;">
                    <div class="small fw-semibold text-success mb-2 d-flex align-items-center gap-1">
                        <i class="fas fa-bell"></i> โครงงานที่นักศึกษาส่งเล่มตรวจแล้ว ({{ $submittedProjects->count() }}):
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach($submittedProjects as $sp)
                            <a href="{{ url('/teacher/document?project_id=' . $sp->id) }}" class="text-decoration-none">
                                <div class="p-2 px-3 rounded-3 bg-white border border-success-subtle d-flex align-items-center justify-content-between quick-pick-item" style="border-left: 4px solid #198754 !important;">
                                    <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                        <i class="fas fa-file-word text-primary"></i>
                                        <span class="small fw-medium text-dark text-truncate">
                                            {{ $sp->title_th ?: $sp->title_en }}
                                        </span>
                                    </div>
                                    <span class="badge bg-success-subtle text-success border border-success flex-shrink-0" style="font-size: 10.5px;">
                                        ตรวจเลย <i class="fas fa-chevron-right ms-1"></i>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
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
        <div class="mb-3">
            <a href="{{ url('/teacher/document') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-medium d-inline-flex align-items-center gap-2" style="font-size: 13px; background: #ffffff;">
                <i class="fas fa-arrow-left"></i> ย้อนกลับไปเลือกโครงงานอื่น
            </a>
        </div>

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
                                <span class="fw-bold text-dark" style="font-size: 14px;">
                                    {{ \Illuminate\Support\Str::limit($project->title_th ?: $project->title_en, 40) }}
                                </span>
                                <span class="badge bg-light text-secondary border" style="font-size: 10.5px;">
                                    <i class="fas fa-eye me-1 text-primary"></i> โหมดดูอย่างเดียว
                                </span>
                            </div>
                            <div class="text-muted" style="font-size: 11px;">
                                ปี {{ $project->project_year }} • สมาชิก {{ $members->count() }} คน
                            </div>
                        </div>
                    </div>

                    {{-- ฝั่งขวา: สถานะการส่งตรวจ + ปุ่มส่งต่อเจ้าหน้าที่ + ปุ่มเต็มจอ --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        
                        {{-- แสดงป้ายสถานะเล่มเอกสาร --}}
                        @if($docStatus === 'submitted')
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-2 rounded-pill" style="font-size: 12px;" title="นักศึกษากดส่งตรวจแล้ว">
                                <i class="fas fa-check-circle me-1"></i> นักศึกษาส่งตรวจแล้ว
                            </span>
                        @elseif($docStatus === 'forwarded_to_officer')
                            <span class="badge bg-info-subtle text-info border border-info px-3 py-2 rounded-pill" style="font-size: 12px;" title="ส่งต่อไปยังเจ้าหน้าที่แล้ว">
                                <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-2 rounded-pill" style="font-size: 12px;" title="นักศึกษายังอยู่ในขั้นตอนร่างเอกสาร">
                                <i class="fas fa-pencil-alt me-1"></i> กำลังยกร่าง (ยังไม่ส่ง)
                            </span>
                        @endif

                        {{-- ปุ่มส่งต่อให้เจ้าหน้าที่: เงื่อนไขถ้าส่งตรวจแล้ว (canForwardToOfficer) จึงจะกดได้ --}}
                        @if($canForwardToOfficer)
                            <button type="button" 
                                    class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm"
                                    style="font-size: 12.5px;"
                                    onclick="submitForwardToOfficer({{ $project->id }})">
                                <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่
                            </button>
                        @elseif($docStatus === 'forwarded_to_officer')
                            <button type="button" 
                                    class="btn btn-sm btn-outline-info rounded-pill px-3"
                                    style="font-size: 12.5px;"
                                    disabled>
                                <i class="fas fa-check me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                            </button>
                        @else
                            {{-- ถ้านักศึกษายังไม่ส่งตรวจ: ปุ่มจะ Disabled และแจ้งเตือนชัดเจน --}}
                            <button type="button" 
                                    class="btn btn-sm btn-secondary rounded-pill px-3 opacity-60"
                                    style="font-size: 12.5px; cursor: not-allowed;"
                                    disabled
                                    title="นักศึกษายังไม่ได้กดส่งเล่มเพื่อตรวจ จึงยังไม่สามารถส่งต่อไปยังเจ้าหน้าที่ได้">
                                <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่ (ยังส่งไม่ได้)
                            </button>
                        @endif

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

                {{-- คอนเทนเนอร์แสดงผล Collabora Online Iframe (Read-only) --}}
                <div class="editor-viewport">
                    <iframe id="collaboraIframe" 
                            src="{{ $actionUrl }}" 
                            allow="clipboard-read; clipboard-write"
                            title="Collabora Online Document View">
                    </iframe>
                </div>

            </div>
        @endif

    @endif

</div>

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
    | บล็อกที่ 3: ฟังก์ชันส่งต่อเล่มเอกสารให้เจ้าหน้าที่ (Forward to Officer)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "ส่งต่อให้เจ้าหน้าที่"
    | • ทำงาน: 1. แสดงกล่องยืนยันก่อนส่ง
    |          2. ส่งคำขอ AJAX POST ไปยัง /teacher/document/forward-officer
    | • ทำงานต่อ: แจ้งเตือนผลลัพธ์ผ่าน iziToast และรีโหลดหน้าจอเพื่ออัปเดตสถานะใหม่
    */
    function submitForwardToOfficer(projectId) {
        if (!confirm('ยืนยันการส่งต่อเล่มเอกสารนี้ไปยังเจ้าหน้าที่ภาควิชาหรือไม่?')) {
            return;
        }

        fetch('{{ url("/teacher/document/forward-officer") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ project_id: projectId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({
                        title: 'สำเร็จ',
                        message: data.message,
                        position: 'topRight'
                    });
                } else {
                    alert(data.message);
                }
                setTimeout(() => window.location.reload(), 1200);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'เกิดข้อผิดพลาด',
                        message: data.message,
                        position: 'topRight'
                    });
                } else {
                    alert(data.message);
                }
            }
        })
        .catch(err => {
            console.error('Forward to officer error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        });
    }
</script>
