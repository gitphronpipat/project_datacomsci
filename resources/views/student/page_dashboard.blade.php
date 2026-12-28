{{-- 
    หน้าหลัก Dashboard นักศึกษา (Student Dashboard)
    แบ่งเลย์เอาต์ 2 ฝั่ง: 
    - ด้านซ้าย: ตัวอย่างหน้าเอกสาร A4 ล่าสุด (docx-preview.js)
    - ด้านขวา: ข้อมูลรายละเอียดโครงงาน, สมาชิกกลุ่ม, อาจารย์ที่ปรึกษา และปุ่มทางลัดเข้าพิมพ์งาน
--}}

<style>
    /* [บล็อกสไตล์โครงสร้างการ์ดใน Dashboard นักศึกษา] */
    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        margin-bottom: 0.85rem;
        transition: all 0.2s ease;
        overflow: hidden;
    }

    .dash-card-header {
        padding: 0.75rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        background: #ffffff;
    }

    .dash-card-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dash-card-body {
        padding: 1rem 1.15rem;
    }

    /* [บล็อกกรอบแสดงตัวอย่างเอกสาร A4 (Collabora Engine)] */
    .pdf-preview-viewport {
        position: relative;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        min-height: 480px;
        height: 100%;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.03);
    }

    .pdf-preview-iframe {
        width: 100%;
        height: 100%;
        min-height: 480px;
        border: none;
        background: #ffffff;
    }

    /* [บล็อกจัดระยะความสูงเต็มหน้าจอ สำหรับ Desktop ไม่ให้ข้างล่างโล่ง] */
    @media (min-width: 992px) {
        .student-dashboard-wrapper {
            min-height: calc(100vh - 115px);
            display: flex;
            flex-direction: column;
        }

        .main-dashboard-row {
            flex: 1;
            display: flex;
            align-items: stretch;
        }

        .student-dashboard-left {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .student-dashboard-left .dash-card {
            margin-bottom: 0;
        }

        .student-dashboard-right {
            display: flex;
            flex-direction: column;
        }

        .student-dashboard-right .dash-card {
            flex: 1;
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }

        .student-dashboard-right .dash-card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .pdf-preview-viewport {
            flex: 1;
            min-height: 560px;
            height: 100% !important;
        }

        .pdf-preview-iframe {
            height: 100% !important;
            min-height: 560px;
        }
    }

    /* [บล็อกข้อมูลชื่อและประเภทโครงงาน] */
    .project-header-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        background: #e0f2fe;
        color: #0369a1;
        margin-bottom: 6px;
    }

    .project-title-th {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.4;
        margin-bottom: 3px;
    }

    .project-title-en {
        font-size: 13px;
        color: #64748b;
        line-height: 1.35;
        margin-bottom: 12px;
    }



    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .status-draft { background: #e0f2fe; color: #0284c7; }
    .status-submitted { background: #fef3c7; color: #d97706; }
    .status-approved { background: #dcfce7; color: #16a34a; }
    .status-returned { background: #fee2e2; color: #dc2626; }

    /* ข้อความแสดงเวอร์ชันปัจจุบันของเอกสารที่กำลังใช้งาน (มีจุดสีเขียวข้างหน้า ไม่มีกรอบวง) */
    .current-version-text {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
    }

    /* [บล็อกรายการสมาชิกกลุ่มและอาจารย์ กะทัดรัดพอดี รองรับทุกขนาดหน้าจอ/มือถือ] */
    .member-list-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 8px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
    }
    .member-list-item:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }

    .member-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: #0284c7;
        font-size: 11.5px;
        flex-shrink: 0;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }

    .member-info-name {
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
        line-height: 1.25;
        word-break: break-word;
    }

    .member-info-id {
        font-size: 10.5px;
        color: #64748b;
        margin: 0;
        line-height: 1.15;
    }

    .advisor-item {
        padding: 5px 9px;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        font-size: 11.5px;
        transition: all 0.15s ease;
    }
    .advisor-item:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }

    /* [บล็อกเส้นแบ่งระหว่างสมาชิกกลุ่มกับอาจารย์: แนวตั้งบน Desktop/iPad และแนวนอนบนมือถือ] */
    @media (min-width: 768px) {
        .border-md-end {
            border-right: 1px solid #e2e8f0 !important;
        }
    }
    @media (max-width: 767.98px) {
        .border-md-end {
            border-bottom: 1px solid #e2e8f0 !important;
            padding-bottom: 0.85rem !important;
            margin-bottom: 0.85rem !important;
        }
    }

    /* [บล็อกคลาสเว้นระยะห่างเล็กน้อยพอดี ไม่ติดกันเกินไป] */
    .gap-1\.5, .gap-1-5 {
        gap: 6px !important;
    }

    /* [บล็อกสไลเดอร์ประวัติเวอร์ชันที่เคยถูกส่งคืน แถวละ 3 กล่อง] */
    .revision-slider-track {
        display: flex;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        gap: 10px;
        padding: 2px 2px 6px 2px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .revision-slider-track::-webkit-scrollbar {
        height: 4px;
    }
    .revision-slider-track::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    /* กล่องการ์ดเวอร์ชันย่อย (ปรับขนาดพอดี ไม่เทอะทะและไม่ชิดติดกันเกินไป) */
    .revision-card-item {
        flex: 0 0 calc((100% - 20px) / 3);
        min-width: 165px;
        scroll-snap-align: start;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 9px 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease;
    }
    .revision-card-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
    }

    /* ปุ่มเปิดดูรายละเอียดสั่งแก้ไขในกล่องการ์ดเวอร์ชัน */
    .btn-rev-detail {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 4px 10px;
        font-size: 11px;
        color: #334155;
        transition: all 0.15s ease;
    }
    .btn-rev-detail:hover {
        background: #fffbeb;
        border-color: #fde68a !important;
        color: #92400e;
    }

    .revision-card-reasons {
        max-height: 56px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #fcd34d transparent;
    }
    .revision-card-reasons::-webkit-scrollbar {
        width: 3px;
    }
    .revision-card-reasons::-webkit-scrollbar-thumb {
        background: #fcd34d;
        border-radius: 9999px;
    }

    /* ปุ่มเลื่อนสไลเดอร์ซ้าย-ขวา */
    .btn-nav-slider {
        width: 24px;
        height: 24px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 10px;
        transition: all 0.15s ease;
    }
    .btn-nav-slider:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    @media (max-width: 991px) {
        .revision-card-item {
            flex: 0 0 calc((100% - 10px) / 2);
            min-width: 180px;
        }
        .pdf-preview-viewport,
        .pdf-preview-iframe {
            min-height: 440px;
            height: 440px;
        }
    }
    @media (max-width: 576px) {
        .revision-card-item {
            flex: 0 0 85%;
            min-width: 180px;
        }
        .stepper-bar-container .d-flex.align-items-center.justify-content-between > div {
            flex: 1 1 0;
            min-width: 0;
            width: auto !important;
            padding: 0 2px;
        }
        .stepper-bar-container .d-flex.align-items-center.justify-content-between span.mt-1 {
            font-size: 8.5px !important;
            white-space: normal !important;
            line-height: 1.15 !important;
        }
    }
</style>

<section class="student-dashboard-wrapper">
    {{-- แถบหัวเรื่องต้อนรับ (สไตล์กะทัดรัด ไม่ดันหน้าจอล้น) --}}


    @if(empty($project))
        {{-- กรณีนักศึกษายังไม่มีกลุ่มโครงงาน --}}
        <div class="dash-card text-center py-4">
            <div class="dash-card-body">
                <i class="fas fa-folder-open text-muted mb-2" style="font-size: 42px;"></i>
                <h6 class="fw-bold text-dark">ยังไม่พบข้อมูลโครงงาน</h6>
                <p class="text-muted small mb-2">คุณยังไม่ได้สังกัดกลุ่มโครงงานใดๆ ในระบบ กรุณาติดต่ออาจารย์ที่ปรึกษาหรือเจ้าหน้าที่</p>
            </div>
        </div>
    @else

        {{-- เลย์เอาต์ 2 ฝั่ง (ซ้าย: ข้อมูลกลุ่ม/อาจารย์ / ขวา: Preview กระดาษ A4) --}}
        <div class="row g-3 main-dashboard-row align-items-stretch">
            {{-- ฝั่งซ้าย: ข้อมูลโครงงาน, ประวัติการส่งคืนแก้ไข และ บุคลากรประจำโครงงาน --}}
            <div class="col-lg-6 col-xl-6 student-dashboard-left d-flex flex-column justify-content-between">
                {{-- การ์ดที่ 1: สรุปข้อมูลโครงงาน, สถานะเล่ม และปุ่มทางลัดเข้าพิมพ์งาน --}}
                <div class="dash-card">
                    <div class="dash-card-body">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <span class="project-header-badge mb-0">
                                <i class="fas fa-layer-group"></i> 
                                ปีการศึกษา {{ $project->project_year ?? '-' }} • {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}
                            </span>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                @php
                                    $canImportOdt = !in_array($docRecord->status ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish'], true)
                                        && !in_array($project->status_project ?? '', ['publish', 'success', 'completed', 'cancelled'], true);
                                @endphp
                                @if($canImportOdt)
                                    <input type="file" id="inputDashImportOdt" accept=".odt" class="d-none">
                                    <button type="button"
                                            id="btnDashImportOdt"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                            style="font-size: 11.5px; height: 30px;"
                                            onclick="document.getElementById('inputDashImportOdt').click()"
                                            title="นำเข้าไฟล์ .odt จากเครื่อง (ระบบจะสำรองไฟล์เดิมเป็นเวอร์ชันก่อนนำไฟล์เข้าให้อัตโนมัติ)">
                                        <i class="fas fa-file-import"></i>
                                        <span>นำเข้า .odt</span>
                                    </button>
                                @endif
                                @if($hasDocFile)
                                    <a href="{{ route('collabora.download.word', ['id' => null]) }}" 
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 shadow-2xs d-inline-flex align-items-center gap-1.5" 
                                       style="font-size: 11.5px; height: 30px;"
                                       title="ดาวน์โหลดไฟล์เอกสารหลัก .docx">
                                        <i class="fas fa-download"></i>
                                        <span>ดาวน์โหลด .docx</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <h5 class="project-title-th">{{ $project->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}</h5>
                        <p class="project-title-en">{{ $project->title_en ?: '-' }}</p>

                        {{--
                        |--------------------------------------------------------------------------
                        | [บล็อก: เส้นสถานะการดำเนินงานรูปเต่า 🐢 (Turtle Progress Stepper)]
                        |--------------------------------------------------------------------------
                        | • ทำงานก่อน: มีข้อมูลโครงงาน ($project) และเอกสาร ($docRecord)
                        | • ทำงาน: คำนวณความคืบหน้าระหว่าง เริ่มร่าง -> สอบ 50% -> สอบ 100% -> ผ่านสมบูรณ์ -> เผยแพร่
                        | • ทำงานต่อ: แสดงแถบ Stepper พร้อมน้องเต่า 🐢 เกาะอยู่ที่หมุดขั้นตอนปัจจุบัน
                        --}}
                        @php
                            $isCoop = ($project->type === 'coop');
                            $stProject = $project->status_project ?? 'wait';
                            $doc = $docRecord;
                            $docStatus = $doc->status ?? 'none';
                            $isDocSub = in_array($docStatus, ['submitted', 'forwarded_to_officer', 'waiting_exam']);
                            $hasDoc = !empty($doc) && ($docStatus !== 'none');
                            
                            if ($isCoop) {
                                $maxSteps = 4;
                                if ($stProject === 'publish' || $docStatus === 'publish') {
                                    $currentStepIndex = 4;
                                    $stepProgressPercent = 100;
                                } elseif (in_array($stProject, ['success', 'completed']) || in_array($docStatus, ['approved', 'success_approved'])) {
                                    $currentStepIndex = 3;
                                    $stepProgressPercent = 67;
                                } elseif ($isDocSub) {
                                    $currentStepIndex = 2;
                                    $stepProgressPercent = 34;
                                } else {
                                    $currentStepIndex = 1;
                                    $stepProgressPercent = 0;
                                }
                                $stepsList = [
                                    1 => ['label' => 'เริ่มร่าง', 'icon' => 'fa-pencil-alt'],
                                    2 => ['label' => 'สอบ 100%', 'icon' => 'fa-file-alt'],
                                    3 => ['label' => 'ผ่านสมบูรณ์', 'icon' => 'fa-award'],
                                    4 => ['label' => 'เผยแพร่', 'icon' => 'fa-globe'],
                                ];
                            } else {
                                $maxSteps = 5;
                                if ($stProject === 'publish' || $docStatus === 'publish') {
                                    $currentStepIndex = 5;
                                    $stepProgressPercent = 100;
                                } elseif (in_array($stProject, ['success', 'completed']) || in_array($docStatus, ['approved', 'success_approved'])) {
                                    $currentStepIndex = 4;
                                    $stepProgressPercent = 75;
                                } elseif (in_array($stProject, ['passed_50', 'waiting_exam_100'])) {
                                    $currentStepIndex = 3;
                                    $stepProgressPercent = 50;
                                } elseif ($isDocSub) {
                                    $currentStepIndex = 2;
                                    $stepProgressPercent = 25;
                                } else {
                                    $currentStepIndex = 1;
                                    $stepProgressPercent = 0;
                                }
                                $stepsList = [
                                    1 => ['label' => 'เริ่มร่าง', 'icon' => 'fa-pencil-alt'],
                                    2 => ['label' => 'สอบ 50%', 'icon' => 'fa-tasks'],
                                    3 => ['label' => 'สอบ 100%', 'icon' => 'fa-file-signature'],
                                    4 => ['label' => 'ผ่านสมบูรณ์', 'icon' => 'fa-award'],
                                    5 => ['label' => 'เผยแพร่', 'icon' => 'fa-globe'],
                                ];
                            }
                        @endphp

                        @if($stProject === 'cancel')
                            <div class="alert alert-danger border-0 rounded-3 p-3 mb-3 d-flex align-items-center gap-3 shadow-sm" style="background-color: #fee2e2; color: #991b1b;">
                                <i class="fas fa-ban fa-2x text-danger flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold fs-6">โครงงานนี้ถูกยกเลิกแล้ว (Cancelled)</div>
                                    <div class="small" style="color: #7f1d1d; line-height: 1.5;">
                                        โครงงานของคุณถูกปรับสถานะเป็นยกเลิกแล้ว ทำให้ไม่สามารถเข้าใช้งานระบบพิมพ์เอกสาร (Collabora) หรือส่งตรวจเอกสารต่อได้ หากต้องการดำเนินการต่อ กรุณาติดต่ออาจารย์ที่ปรึกษาหรือแอดมินสาขาวิชาเพื่อจัดตั้งกลุ่มใหม่
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="turtle-track-wrapper mb-3 p-2.5 rounded-3 bg-white border shadow-sm position-relative" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-2 px-1">
                                <span class="small fw-semibold text-secondary d-flex align-items-center gap-1" style="font-size: 11.5px;">
                                    <i class="fas fa-route text-primary"></i> เส้นทางการดำเนินงานโครงงาน:
                                </span>
                                @php
                                    $isWaitExam50Pill = ($stProject === 'waiting_exam_50') || ($docStatus === 'waiting_exam' && !$isCoop && $stProject === 'wait');
                                    $isWaitExam100Pill = ($stProject === 'waiting_exam_100') || ($docStatus === 'waiting_exam' && ($isCoop || $stProject === 'passed_50'));
                                @endphp
                                <span class="badge rounded-pill px-2.5 py-0.5 {{ $isWaitExam50Pill ? 'stat-pill-purple' : ($isWaitExam100Pill ? 'stat-pill-teal' : '') }}" style="font-size: 10.5px; font-weight: 600; {{ !$isWaitExam50Pill && !$isWaitExam100Pill ? 'background-color: ' . (!$hasDoc ? '#f8fafc' : ($currentStepIndex >= $maxSteps ? '#ecfdf5' : ($currentStepIndex >= ($maxSteps - 1) ? '#eff6ff' : '#fffbeb'))) . '; color: ' . (!$hasDoc ? '#64748b' : ($currentStepIndex >= $maxSteps ? '#059669' : ($currentStepIndex >= ($maxSteps - 1) ? '#2563eb' : '#d97706'))) . '; border: 1px solid ' . (!$hasDoc ? '#cbd5e1' : ($currentStepIndex >= $maxSteps ? '#a7f3d0' : ($currentStepIndex >= ($maxSteps - 1) ? '#bfdbfe' : '#fde68a'))) . ';' : '' }}">
                                    @if($isWaitExam50Pill)
                                        📅 รอสอบ 50%
                                    @elseif($isWaitExam100Pill)
                                        📅 {{ $isCoop ? 'รอสอบสหกิจศึกษา' : 'รอสอบ 100%' }}
                                    @elseif(!$hasDoc)
                                        <span style="filter: grayscale(100%);">🐢</span> ยังไม่เริ่มร่าง
                                    @elseif($currentStepIndex === 1)
                                        🐢 กำลังยกร่างเล่ม
                                    @elseif($currentStepIndex === 2)
                                        🐢 {{ $isCoop ? 'ส่งตรวจเล่ม' : 'ส่งตรวจรอบ 50%' }}
                                    @elseif($currentStepIndex === 3)
                                        @if($isCoop)
                                            🏆 ผ่านสมบูรณ์แล้ว
                                        @elseif($stProject === 'passed_50' && !$isDocSub)
                                            🐢 ผ่าน 50% (จัดทำรอบ 100%)
                                        @else
                                            🐢 ส่งตรวจรอบ 100%
                                        @endif
                                    @elseif($currentStepIndex === 4)
                                        @if($isCoop)
                                            🌐 เผยแพร่แล้ว
                                        @else
                                            🏆 ผ่านสมบูรณ์แล้ว
                                        @endif
                                    @elseif($currentStepIndex === 5)
                                        🌐 เผยแพร่แล้ว
                                    @endif
                                </span>
                            </div>

                            {{-- เส้น Stepper และหมุด --}}
                            <div class="stepper-bar-container position-relative px-2 pt-1 pb-1">
                                <div class="stepper-line-bg" style="position: absolute; top: 13px; left: 20px; right: 20px; height: 3px; background: #e2e8f0; z-index: 1; border-radius: 2px;"></div>
                                <div class="stepper-line-fill" style="position: absolute; top: 13px; left: 20px; width: calc({{ $stepProgressPercent }}% * (100% - 40px) / 100); height: 3px; background: linear-gradient(90deg, #3b82f6, #10b981); z-index: 2; border-radius: 2px; transition: width 0.4s ease;"></div>

                                <div class="d-flex align-items-center justify-content-between position-relative" style="z-index: 3;">
                                    @foreach($stepsList as $idx => $step)
                                        @php
                                            $isPassed = ($idx < $currentStepIndex);
                                            $isCurrent = ($idx === $currentStepIndex);
                                            $isWaitingStart = (!$hasDoc && $idx === 1);
                                        @endphp
                                        <div class="d-flex flex-column align-items-center position-relative" style="width: 32px;">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" 
                                                 style="width: 24px; height: 24px; font-size: 10.5px; font-weight: bold; transition: all 0.2s ease;
                                                        background-color: {{ $isWaitingStart ? '#f1f5f9' : ($isPassed ? '#10b981' : ($isCurrent ? '#2563eb' : '#ffffff')) }};
                                                        color: {{ $isWaitingStart ? '#475569' : (($isPassed || $isCurrent) ? '#ffffff' : '#94a3b8') }};
                                                        border: 2px {{ $isWaitingStart ? 'dashed #94a3b8' : 'solid' }} {{ $isWaitingStart ? '#94a3b8' : ($isPassed ? '#10b981' : ($isCurrent ? '#3b82f6' : '#cbd5e1')) }};
                                                        {{ ($isCurrent && !$isWaitingStart) ? 'box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);' : '' }}">
                                                @if($isWaitingStart)
                                                    <span style="font-size: 11px; line-height: 1; filter: grayscale(100%) contrast(150%);">🐢</span>
                                                @elseif($isPassed)
                                                    <i class="fas fa-check" style="font-size: 9.5px;"></i>
                                                @elseif($isCurrent && $idx < ($maxSteps - 1))
                                                    <span style="font-size: 11px; line-height: 1;">🐢</span>
                                                @elseif($isCurrent && $idx === ($maxSteps - 1) && in_array($stProject, ['success', 'completed']))
                                                    <i class="fas fa-trophy" style="font-size: 10px; color: #fef08a;"></i>
                                                @elseif($isCurrent && $idx === $maxSteps)
                                                    <i class="fas fa-globe" style="font-size: 10px; color: #ffffff;"></i>
                                                @else
                                                    <i class="fas {{ $step['icon'] }}" style="font-size: 9.5px;"></i>
                                                @endif
                                            </div>
                                            <span class="mt-1 text-center" style="font-size: 9.5px; white-space: nowrap; line-height: 1.2;
                                                  color: {{ $isWaitingStart ? '#94a3b8;' : ($isCurrent ? '#1e40af; font-weight: 700;' : ($isPassed ? '#059669; font-weight: 600;' : '#94a3b8;')) }}">
                                                {{ $step['label'] }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{--
                |--------------------------------------------------------------------------
                | การ์ดที่ 2: กล่องประวัติเวอร์ชันเอกสาร (Document Version History Slider)
                |--------------------------------------------------------------------------
                | • ทำงานก่อน: มีข้อมูลโครงงานและเอกสารเล่มปัจจุบัน
                | • การทำงาน: แสดงแถบการ์ดสไลด์ทุกเวอร์ชัน (เวอร์ชันปัจจุบัน และเวอร์ชันย้อนหลังที่เคยบันทึก/ส่งคืน)
                |             แสดงผลตลอดเวลา ไม่ต้องรอให้มีเวอร์ชันอื่นก่อน
                | • ทำงานต่อ: ผู้ใช้สามารถกด ดูเนื้อหา (eye), ดาวน์โหลด (download) หรือเปิดดูรายละเอียด (modal)
                --}}
                @php
                    $rawList = !empty($versionHistory) && is_array($versionHistory) ? $versionHistory : [];
                    $displayVersions = [];
                    $seenVersions = [];

                    // คัดกรองให้แสดงเพียง 1 การ์ดต่อ 1 หมายเลขเวอร์ชัน (ป้องกันการขึ้นการ์ดซ้ำ)
                    foreach ($rawList as $vhItem) {
                        $v = (int)($vhItem['version'] ?? 0);
                        if ($v > 0 && !isset($seenVersions[$v])) {
                            $seenVersions[$v] = true;
                            $displayVersions[] = $vhItem;
                        }
                    }

                    // เรียงลำดับจากเวอร์ชันล่าสุดลงไปเวอร์ชันแรก (เช่น v2, v1)
                    usort($displayVersions, function($a, $b) {
                        return ($b['version'] ?? 0) <=> ($a['version'] ?? 0);
                    });
                @endphp

                @if($hasDocFile)
                <div class="dash-card">
                    <div class="dash-card-header py-2 px-3">
                        <div class="dash-card-title fs-6" style="font-size: 13.5px !important;">
                            <i class="fas fa-history text-primary"></i>
                            <span>ประวัติส่งตรวจและการเปลี่ยนแปลงเอกสาร</span>
                            <small class="text-muted fw-normal ms-1" style="font-size: 11px;">(สำรองอัตโนมัติเมื่อส่งตรวจ, นำเข้าไฟล์ และรีเซ็ตแม่แบบ)</small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if(!empty($returnedRevisions) && count($returnedRevisions) > 0)
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning" style="font-size: 10.5px;">
                                    เคยแก้ไข {{ count($returnedRevisions) }} ครั้ง
                                </span>
                            @elseif(!empty($displayVersions))
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10.5px;">
                                    บันทึกประวัติ {{ count($displayVersions) }} รายการ
                                </span>
                            @endif
                            @if(count($displayVersions) > 3)
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn-nav-slider" onclick="scrollRevisionCards(-1)" title="เลื่อนดูเวอร์ชันก่อนหน้า">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <button type="button" class="btn-nav-slider" onclick="scrollRevisionCards(1)" title="เลื่อนดูเวอร์ชันถัดไป">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="dash-card-body p-2.5">
                        @if(!empty($displayVersions))
                        {{-- แทร็กสไลด์การ์ดเวอร์ชันแนวนอน แถวละ 3 กล่อง --}}
                        <div class="revision-slider-track" id="revisionCardsTrack">
                            @foreach($displayVersions as $vh)
                                @php
                                    $vNum = (int)($vh['version'] ?? 1);
                                    $vDate = $vh['submitted_at'] ?? ($vh['created_at'] ?? (!empty($vh['revisions'][0]['at']) ? $vh['revisions'][0]['at'] : ($vh['at'] ?? '')));
                                    $vStatus = $vh['status'] ?? '';
                                    $vStatusLabel = $vh['status_label'] ?? '';
                                    if ($vStatus === 'backup_before_import') {
                                        $vTitle = "สำรองข้อมูล ครั้งที่ {$vNum}";
                                        $vTargetLabel = $vStatusLabel ?: 'เอกสารก่อนนำเข้าไฟล์';
                                        $vLabelClass = 'text-info-emphasis';
                                    } elseif ($vStatus === 'backup_before_reset') {
                                        $vTitle = "สำรองข้อมูล ครั้งที่ {$vNum}";
                                        $vTargetLabel = $vStatusLabel ?: 'เอกสารก่อนกดรีเซ็ตแม่แบบ';
                                        $vLabelClass = 'text-danger';
                                    } else {
                                        $vTitle = "ส่งตรวจเอกสาร ครั้งที่ {$vNum}";
                                        $vTargetLabel = ($vStatus === 'forwarded_to_officer' || str_contains($vStatusLabel, 'เจ้าหน้าที่'))
                                            ? 'ส่งให้เจ้าหน้าที่'
                                            : 'ส่งให้อาจารย์';
                                        $vLabelClass = 'text-primary';
                                    }
                                @endphp
                                {{--
                                |--------------------------------------------------------------------------
                                | กล่องการ์ดประวัติส่งตรวจและการเปลี่ยนแปลงเอกสาร (History Card Item)
                                |--------------------------------------------------------------------------
                                | • ก่อนหน้า: วนลูปประวัติ $displayVersions (รองรับทั้งส่งตรวจ, นำเข้าไฟล์, และรีเซ็ตแม่แบบ)
                                | • การทำงาน: แสดงประเภท/ครั้งที่ + ผู้ดำเนินการ/ผู้รับตรวจ ปุ่มดู/โหลด และปุ่มโคลนเอกสาร
                                | • ทำงานต่อ: กด "โคลนเอกสาร" เพื่อเปิด Modal ยืนยันเขียนทับฉบับปัจจุบัน
                                --}}
                                <div class="revision-card-item">
                                    {{-- ส่วนหัวการ์ด: แสดงหัวข้อและสถานะ (ซ้าย) + ปุ่มดูและโหลด (ขวา) --}}
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold text-dark" style="font-size: 12.5px; line-height: 1.35;">
                                                {{ $vTitle }}
                                            </span>
                                            <span class="{{ $vLabelClass }} fw-medium" style="font-size: 11px;">
                                                ({{ $vTargetLabel }})
                                            </span>
                                            @if(!empty($vDate))
                                                <span class="text-muted mt-0.5" style="font-size: 10.5px;">
                                                    <i class="far fa-clock me-1"></i>{{ $vDate }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ route('collabora.index', ['version' => $vNum]) }}" 
                                               class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                               style="width: 25px; height: 25px; padding: 0; font-size: 11px;"
                                               title="เปิดดูเนื้อหาเอกสารครั้งที่ {{ $vNum }} (โหมดดูอย่างเดียว)">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('collabora.download.word', ['id' => null, 'version' => $vNum]) }}" 
                                               class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                               style="width: 25px; height: 25px; padding: 0; font-size: 11px;"
                                               title="ดาวน์โหลดไฟล์ .docx (ครั้งที่ {{ $vNum }})">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </div>



                                    {{-- ปุ่มด้านล่างการ์ด: โคลนเอกสาร หรือ แสดงสถานะล็อก --}}
                                    @php
                                        $isDocLocked = in_array($docRecord->status ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved']);
                                        $lockedLabel = (($docRecord->status ?? '') === 'approved' || ($docRecord->status ?? '') === 'success_approved') 
                                            ? 'อนุมัติผ่านแล้ว' 
                                            : (($docRecord->status ?? '') === 'waiting_exam'
                                                ? 'รอสอบ (ล็อก)'
                                                : ((($docRecord->status ?? '') === 'submitted' || ($docRecord->status ?? '') === 'forwarded_to_officer') ? 'อยู่ระหว่างส่งตรวจ' : 'ล็อก'));
                                    @endphp
                                    <div class="pt-2 border-top mt-auto">
                                        @if(!$isDocLocked)
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-primary rounded-pill py-1 px-2 w-100 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs fw-medium"
                                                    style="font-size: 11px;" 
                                                    title="โคลนเอกสารจากครั้งที่ {{ $vNum }} ({{ $vTargetLabel }}) มาทับฉบับที่กำลังแก้ไข"
                                                    onclick="confirmRestoreToMain('{{ $vNum }}', '{{ $vTargetLabel }}')">
                                                <i class="far fa-clone"></i>
                                                <span>โคลนเอกสาร</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-2 w-100 d-inline-flex align-items-center justify-content-center gap-1 opacity-75"
                                                    style="font-size: 10.5px;" 
                                                    onclick="alertDocLocked('{{ $docRecord->status ?? 'approved' }}')">
                                                <i class="fas fa-lock text-warning"></i>
                                                <span>ล็อก ({{ $lockedLabel }})</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                {{--
                                |--------------------------------------------------------------------------
                                | Modal แสดงรายละเอียดข้อเสนอแนะสั่งแก้ไขประจำเวอร์ชัน (#revisionModal_{vNum})
                                |--------------------------------------------------------------------------
                                | • ทำงานก่อน: ผู้ใช้คลิกปุ่ม "รายละเอียด" บนการ์ดประวัติเวอร์ชัน
                                | • ทำงาน: แสดงสถานะเอกสาร หรือรายการข้อคิดเห็นจากอาจารย์/เจ้าหน้าที่
                                | • ทำงานต่อ: มีปุ่มทางลัดเปิดดูเนื้อหาเอกสารหรือดาวน์โหลดไฟล์ของเวอร์ชันนั้น
                                --}}
                                <div class="modal fade" id="revisionModal_{{ $vNum }}" tabindex="-1" aria-labelledby="revisionModalLabel_{{ $vNum }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 520px;">
                                        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                            @php
                                                $revisionsList = !empty($vh['revisions']) && is_array($vh['revisions']) ? $vh['revisions'] : [];
                                                $hasRevs = !empty($revisionsList);
                                            @endphp
                                            {{-- ส่วนหัว Modal สไตล์โมเดิร์น --}}
                                            <div class="modal-header bg-white border-bottom py-3 px-3 px-md-4 d-flex align-items-center justify-content-between" style="border-color: #f1f5f9 !important;">
                                                <div class="d-flex align-items-center gap-2.5">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-2xs" 
                                                         style="width: 38px; height: 38px; font-size: 15px; background: {{ $hasRevs ? '#fef3c7' : '#eff6ff' }}; color: {{ $hasRevs ? '#b45309' : '#2563eb' }};">
                                                        <i class="fas {{ $hasRevs ? 'fa-clipboard-list' : 'fa-file-alt' }}"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="modal-title fw-bold text-dark mb-0" id="revisionModalLabel_{{ $vNum }}" style="font-size: 15px;">
                                                            {{ $hasRevs ? 'รายละเอียดการสั่งแก้ไข' : 'รายละเอียดเอกสารเวอร์ชัน ' . $vNum }}
                                                        </h6>
                                                        <div class="text-muted small" style="font-size: 11.5px;">
                                                            เอกสาร <strong class="text-dark">เวอร์ชัน {{ $vNum }}</strong>
                                                            @if(!empty($vDate))
                                                                • <span>{{ $vDate }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            
                                            {{-- เนื้อหาข้อเสนอแนะ --}}
                                            <div class="modal-body p-3 p-md-4" style="background: #f8fafc;">
                                                @if(empty($revisionsList))
                                                    <div class="card border-0 shadow-2xs rounded-3 p-3 bg-white text-center">
                                                        <div class="text-primary mb-2" style="font-size: 32px;">
                                                             <i class="fas fa-info-circle text-muted"></i>
                                                        </div>
                                                        <h6 class="fw-bold text-dark mb-1" style="font-size: 14px;">
                                                            บันทึกประวัติเอกสารเวอร์ชัน {{ $vNum }}
                                                        </h6>
                                                        <p class="text-muted small mb-3" style="font-size: 12px;">
                                                            ไม่มีรายการส่งกลับแก้ไขในเวอร์ชันนี้
                                                        </p>
                                                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                                            <a href="{{ route('collabora.index', ['version' => $vNum]) }}" 
                                                               class="btn btn-sm btn-primary rounded-pill px-3 py-1.5" style="font-size: 12px;">
                                                                <i class="fas fa-eye me-1"></i>เปิดดูเนื้อหา
                                                            </a>
                                                            <a href="{{ route('collabora.download.word', ['id' => null, 'version' => $vNum]) }}" 
                                                               class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5" style="font-size: 12px;">
                                                                <i class="fas fa-download me-1"></i>ดาวน์โหลด .docx
                                                            </a>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="d-flex flex-column gap-2.5">
                                                        @foreach($revisionsList as $rev)
                                                            @php
                                                                $revRole = $rev['role_label'] ?? 'ผู้ตรวจประเมิน';
                                                                $isOfficer = str_contains($revRole, 'เจ้าหน้าที่');
                                                                $revName = $rev['teacher_name'] ?? ($vh['teacher_name'] ?? 'อาจารย์ผู้ตรวจ');
                                                                $revTime = $rev['at'] ?? ($vh['at'] ?? '');
                                                                $revMsg = $rev['reason'] ?? ($vh['reason'] ?? '-');
                                                            @endphp
                                                            <div class="card border-0 shadow-2xs rounded-3 overflow-hidden" style="border: 1px solid #e2e8f0 !important;">
                                                                {{-- แถบระบุผู้ตรวจและวันเวลา --}}
                                                                <div class="bg-white border-bottom px-3 py-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-color: #f1f5f9 !important;">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <div class="rounded-circle d-flex align-items-center justify-content-center border" 
                                                                             style="width: 28px; height: 28px; font-size: 11px; background: {{ $isOfficer ? '#eff6ff' : '#f1f5f9' }}; color: {{ $isOfficer ? '#2563eb' : '#475569' }}; border-color: #e2e8f0 !important;">
                                                                            <i class="fas {{ $isOfficer ? 'fa-user-shield' : 'fa-chalkboard-teacher' }}"></i>
                                                                        </div>
                                                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                                            <span class="fw-bold text-dark" style="font-size: 12.5px;">{{ $revName }}</span>
                                                                            <span class="badge {{ $isOfficer ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-light text-secondary border' }} px-2 py-0.5 rounded-pill" style="font-size: 10px; font-weight: 500;">
                                                                                {{ $revRole }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                    @if(!empty($revTime))
                                                                        <span class="text-muted d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                                                            <i class="far fa-clock"></i>
                                                                            <span>{{ $revTime }}</span>
                                                                        </span>
                                                                    @endif
                                                                </div>

                                                                {{-- กล่องข้อความสั่งแก้ไข --}}
                                                                <div class="p-3 bg-white">
                                                                    <div class="d-flex align-items-start gap-2">
                                                                        <i class="fas fa-comment-dots text-warning mt-1" style="font-size: 13px;"></i>
                                                                        <div class="text-dark text-break flex-grow-1" style="font-size: 12.5px; line-height: 1.6; white-space: pre-line;">
                                                                            {{ $revMsg }}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- แถบปุ่มด้านล่าง Modal: ดาวน์โหลด และปุ่มเลือกใช้งานเวอร์ชันนี้ --}}
                                            @php
                                                $isDocLocked = in_array($docRecord->status ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved']);
                                            @endphp
                                            <div class="modal-footer bg-light border-top py-2.5 px-3 px-md-4 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-color: #f1f5f9 !important;">
                                                <div class="d-flex align-items-center gap-1.5">
                                                    <a href="{{ route('collabora.index', ['version' => $vNum]) }}" 
                                                       class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 shadow-2xs" style="font-size: 11.5px;">
                                                        <i class="fas fa-eye me-1"></i>เปิดดูเนื้อหา
                                                    </a>
                                                    <a href="{{ route('collabora.download.word', ['id' => null, 'version' => $vNum]) }}" 
                                                       class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1 shadow-2xs" style="font-size: 11.5px;">
                                                        <i class="fas fa-download me-1"></i>ดาวน์โหลด
                                                    </a>
                                                </div>

                                                @if(!$isDocLocked)
                                                    <button type="button" 
                                                            class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-medium"
                                                            style="font-size: 12px;"
                                                            onclick="confirmRestoreToMain('{{ $vNum }}', '{{ $vTargetLabel }}')">
                                                        <i class="far fa-clone"></i>
                                                        <span>โคลนเอกสาร</span>
                                                    </button>
                                                @else
                                                    <button type="button" 
                                                            class="btn btn-sm btn-light border text-muted rounded-pill px-2.5 py-1.5 opacity-75"
                                                            style="font-size: 11.5px;" disabled
                                                            title="ไม่สามารถโคลนเอกสารได้ในขณะที่ส่งตรวจหรืออนุมัติแล้ว">
                                                        <i class="fas fa-lock text-warning me-1"></i>ล็อก ({{ $lockedLabel }})
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @else
                            {{-- กรณีร่างเอกสารและยังไม่เคยส่งตรวจ: แสดงข้อความแจ้งเตือนชัดเจน --}}
                            <div class="text-center py-3 text-muted" style="font-size: 12.5px;">
                                <i class="fas fa-file-alt fa-2x mb-2 text-black-50 d-block"></i>
                                <span>ยังไม่มีประวัติการส่งเล่มเอกสาร (ประวัติจะเริ่มบันทึกเป็นเวอร์ชันที่ 1 เมื่อสมาชิกในกลุ่มกดยืนยันส่งตรวจครบ 100%)</span>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- การ์ดที่ 3: ข้อมูลสมาชิกกลุ่ม และ อาจารย์ที่ปรึกษา (จัดรวมกันในการ์ดเดียว สมดุล สวยงาม ไม่โหว่ด้านล่าง) --}}
                <div class="dash-card flex-grow-1 d-flex flex-column mb-0">
                    <div class="dash-card-header py-2 px-3">
                        <div class="dash-card-title fs-6" style="font-size: 13.5px !important;">
                            <i class="fas fa-users-cog text-primary"></i> 
                            <span>ข้อมูลกลุ่มโครงงานและอาจารย์ที่ปรึกษา</span>
                        </div>
                        <span class="badge bg-light text-muted border" style="font-size: 10.5px;">
                            สมาชิก {{ count($members) }} คน
                        </span>
                    </div>

                    {{--
                    |--------------------------------------------------------------------------
                    | กล่องแสดงสมาชิกกลุ่มและอาจารย์ที่ปรึกษา (Balanced 2-Column Responsive)
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: ดึงข้อมูลสมาชิก $members และอาจารย์ที่ปรึกษาของโครงงาน
                    | • ทำงาน: แบ่ง 2 ฝั่ง ซ้าย (สมาชิกกลุ่ม) และ ขวา (อาจารย์ที่ปรึกษา) บน Desktop/iPad
                    |          และสลับเป็นแนวตั้ง 1 คอลัมน์เต็มบนหน้าจอมือถืออัตโนมัติ
                    | • ส่งต่อ: แสดงผลเป็นระเบียบ สวยงาม ไม่ยืดกว้างเกินไป และชื่อไม่ถูกตัดทอนทุกอุปกรณ์
                    --}}
                    <div class="dash-card-body p-3 flex-grow-1">
                        <div class="row g-3 h-100">
                            {{-- ฝั่งซ้าย: สมาชิกกลุ่ม --}}
                            <div class="col-12 col-md-6 d-flex flex-column border-md-end pe-md-3">
                                <div class="fw-bold text-dark small mb-2 d-flex align-items-center justify-content-between" style="font-size: 12px;">
                                    <span class="d-flex align-items-center gap-1.5">
                                        <i class="fas fa-user-friends text-primary"></i>
                                        <span>สมาชิกกลุ่ม ({{ count($members) }})</span>
                                    </span>
                                </div>
                                <div class="d-flex flex-column flex-grow-1" style="gap: 6px;">
                                    @forelse($members as $m)
                                        @php
                                            $picPath = $m->profile_picture ?? '';
                                            if ($picPath && !str_contains($picPath, 'student')) {
                                                $picPath = str_replace('profile_image/', 'profile_image/student/', $picPath);
                                            }
                                            $hasPic = !empty($picPath) && file_exists(public_path($picPath));
                                            $initial = mb_substr(trim($m->name ?? 'น'), 0, 1);
                                        @endphp
                                        <div class="member-list-item">
                                            @if($hasPic)
                                                <img src="{{ asset($picPath) }}" alt="{{ $m->name }}" class="member-avatar">
                                            @else
                                                <div class="member-avatar">{{ $initial }}</div>
                                            @endif
                                            <div class="min-w-0 flex-grow-1">
                                                <p class="member-info-name" title="{{ $m->name }}">{{ $m->name ?? '-' }}</p>
                                                <p class="member-info-id">{{ $m->student_id }}</p>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-muted small mb-0 text-center py-2">ไม่มีข้อมูลสมาชิกในกลุ่ม</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- ฝั่งขวา: อาจารย์ที่ปรึกษา --}}
                            <div class="col-12 col-md-6 d-flex flex-column ps-md-3">
                                <div class="fw-bold text-dark small mb-2 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                                    <i class="fas fa-user-tie text-secondary"></i>
                                    <span>อาจารย์ที่ปรึกษา</span>
                                </div>
                                <div class="d-flex flex-column flex-grow-1" style="gap: 6px;">
                                    @php
                                        $hasAdvisor = false;

                                        // ดึงรายชื่อที่ปรึกษาพิเศษจากตาราง project_special_advisors (ตรงตามหน้าจัดการโครงงานของ Admin)
                                        $specialAdvisors = [];
                                        if (!empty($project->id)) {
                                            if (\Illuminate\Support\Facades\Schema::hasTable('project_special_advisors')) {
                                                $specialAdvisors = \Illuminate\Support\Facades\DB::table('project_special_advisors')
                                                    ->where('project_id', $project->id)
                                                    ->pluck('name')
                                                    ->toArray();
                                            }

                                            // กรณีสำรอง: หากไม่มีในตารางแยก แต่มีในคอลัมน์ projects.advisor_special
                                            if (empty($specialAdvisors) && !empty($project->advisor_special)) {
                                                if (is_numeric($project->advisor_special)) {
                                                    // หากเป็นตัวเลข ID ให้ดึงชื่อจริงจากตาราง admins
                                                    $admName = \Illuminate\Support\Facades\DB::table('admins')
                                                        ->where('id', $project->advisor_special)
                                                        ->value('name');
                                                    if ($admName) {
                                                        $specialAdvisors[] = $admName;
                                                    }
                                                } else {
                                                    $specialAdvisors[] = $project->advisor_special;
                                                }
                                            }
                                        }
                                    @endphp

                                    {{-- ประธานที่ปรึกษา --}}
                                    @if(!empty($project->advisor_president_name))
                                        @php $hasAdvisor = true; @endphp
                                        <div class="advisor-item d-flex justify-content-between align-items-center">
                                            <span class="fw-medium text-dark me-2" style="font-size: 11.5px; word-break: break-word;">{{ $project->advisor_president_name }}</span>
                                            <span class="badge bg-primary-subtle text-primary flex-shrink-0" style="font-size: 9.5px; padding: 2.5px 6px;">ประธาน</span>
                                        </div>
                                    @endif

                                    {{-- กรรมการที่ปรึกษา 1 --}}
                                    @if(!empty($project->advisor_committee_1_name))
                                        @php $hasAdvisor = true; @endphp
                                        <div class="advisor-item d-flex justify-content-between align-items-center">
                                            <span class="fw-medium text-dark me-2" style="font-size: 11.5px; word-break: break-word;">{{ $project->advisor_committee_1_name }}</span>
                                            <span class="badge bg-secondary-subtle text-secondary flex-shrink-0" style="font-size: 9.5px; padding: 2.5px 6px;">กรรมการ</span>
                                        </div>
                                    @endif

                                    {{-- กรรมการที่ปรึกษา 2 --}}
                                    @if(!empty($project->advisor_committee_2_name))
                                        @php $hasAdvisor = true; @endphp
                                        <div class="advisor-item d-flex justify-content-between align-items-center">
                                            <span class="fw-medium text-dark me-2" style="font-size: 11.5px; word-break: break-word;">{{ $project->advisor_committee_2_name }}</span>
                                            <span class="badge bg-secondary-subtle text-secondary flex-shrink-0" style="font-size: 9.5px; padding: 2.5px 6px;">กรรมการ</span>
                                        </div>
                                    @endif

                                    {{-- ที่ปรึกษาพิเศษ (รองรับหลายคนตามตาราง project_special_advisors) --}}
                                    @if(!empty($specialAdvisors))
                                        @foreach($specialAdvisors as $sa)
                                            @php $hasAdvisor = true; @endphp
                                            <div class="advisor-item d-flex justify-content-between align-items-center">
                                                <span class="fw-medium text-dark me-2" style="font-size: 11.5px; word-break: break-word;">{{ $sa }}</span>
                                                <span class="badge bg-warning-subtle text-warning-emphasis flex-shrink-0" style="font-size: 9.5px; padding: 2.5px 6px;">พิเศษ</span>
                                            </div>
                                        @endforeach
                                    @endif

                                    @if(!$hasAdvisor)
                                        <p class="text-muted small mb-0 text-center py-2" style="font-size: 11px;">ยังไม่มีข้อมูลอาจารย์ที่ปรึกษา</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ฝั่งขวา: ตัวอย่างหน้าเอกสาร A4 (Collabora PDF Preview) --}}
            <div class="col-lg-6 col-xl-6 student-dashboard-right d-flex flex-column">
                <div class="dash-card mb-0 h-100 d-flex flex-column flex-grow-1">
                    <div class="dash-card-header py-1.5 px-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <div class="dash-card-title fs-6" style="font-size: 13.5px !important;">
                            <i class="fas fa-file-alt text-primary"></i>
                            <span>ตัวอย่างหน้าเอกสารล่าสุด (A4 Preview)</span>
                        </div>
                        @if($hasDocFile)
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <a href="{{ url('/student/preview-pdf') }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 shadow-2xs d-none d-md-inline-flex align-items-center gap-1.5"
                                   style="font-size: 11.5px; height: 28px;"
                                   title="เปิดดูเอกสาร PDF เต็มหน้าจอ (แท็บใหม่)">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                    <span>เปิด PDF</span>
                                </a>
                                @if($canImportOdt)
                                    <button type="button"
                                            id="btnDashResetTemplate"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                            style="font-size: 11.5px; height: 28px;"
                                            onclick="resetDocumentToTemplate()"
                                            title="รีเซ็ตเอกสารหลักกลับเป็นแม่แบบเริ่มต้น (สำรองไฟล์เดิมไว้ในประวัติให้อัตโนมัติ)">
                                        <i class="fas fa-undo-alt"></i>
                                        <span>รีเซ็ตแม่แบบ</span>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="dash-card-body p-2 flex-grow-1 d-flex flex-column">
                        @if($hasDocFile)
                            {{-- กรอบแสดงตัวอย่างเอกสาร A4: ขยายเต็มความสูงของการ์ดบนแท็บเล็ต/คอม และแสดงการ์ดเปิดเต็มหน้าจอบนมือถือ --}}
                            <div class="pdf-preview-viewport flex-grow-1 w-100 d-none d-md-block">
                                <iframe id="pdfPreviewIframe"
                                        src="{{ url('/student/preview-pdf') }}#view=FitH&navpanes=0"
                                        class="pdf-preview-iframe"
                                        title="ตัวอย่างเอกสาร A4">
                                </iframe>
                            </div>
                            {{-- ตัวแสดงตัวอย่าง PDF สดสำหรับมือถือ (< 768px) ด้วย PDF.js (Lazy-load) --}}
                            <div id="mobilePdfViewer"
                                 class="d-flex d-md-none flex-column w-100"
                                 data-mobile-pdf-viewer
                                 data-pdf-url="{{ url('/student/preview-pdf') }}">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2 px-1">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="เปลี่ยนหน้าเอกสาร">
                                        <button type="button" class="btn btn-outline-secondary px-2.5" data-pdf-prev disabled title="หน้าก่อนหน้า">
                                            <i class="bi bi-chevron-left"></i>
                                        </button>
                                        <span class="btn btn-light border disabled text-dark fw-semibold px-2.5" style="font-size: 11.5px; opacity: 1;" data-pdf-page-info>
                                            หน้า - / -
                                        </span>
                                        <button type="button" class="btn btn-outline-secondary px-2.5" data-pdf-next disabled title="หน้าถัดไป">
                                            <i class="bi bi-chevron-right"></i>
                                        </button>
                                    </div>
                                    <a href="{{ url('/student/preview-pdf') }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1"
                                       style="font-size: 11.5px;">
                                        <i class="bi bi-arrows-fullscreen"></i>
                                        <span>เปิดเต็มจอ</span>
                                    </a>
                                </div>

                                <div class="d-flex flex-column align-items-center justify-content-center py-5 rounded-3 border bg-light-subtle text-muted" data-pdf-loading>
                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" aria-hidden="true"></div>
                                    <span class="small">กำลังโหลดตัวอย่างเอกสาร...</span>
                                </div>

                                <div class="d-none p-2 rounded-3 border overflow-auto" style="background: #f1f5f9; max-height: 70vh;" data-pdf-canvas-wrap>
                                    <canvas class="w-100 d-block rounded-2 shadow-sm bg-white" data-pdf-canvas></canvas>
                                </div>

                                <div class="d-none flex-column align-items-center justify-content-center text-center p-4 rounded-3 border bg-light-subtle" data-pdf-error>
                                    <i class="bi bi-file-earmark-pdf-fill text-danger mb-2" style="font-size: 2rem;"></i>
                                    <div class="fw-bold text-dark mb-1" style="font-size: 13.5px;">ไม่สามารถแสดงตัวอย่างในหน้านี้ได้</div>
                                    <p class="text-muted small mb-3">กรุณากดปุ่มด้านล่างเพื่อเปิดอ่านไฟล์ PDF แบบเต็มหน้าจอ</p>
                                    <a href="{{ url('/student/preview-pdf') }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-primary w-100 rounded-3 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                        <span>เปิดดูเอกสาร PDF เต็มหน้าจอ</span>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="preview-loading text-center py-5">
                                <i class="fas fa-file-word text-secondary mb-3" style="font-size: 48px;"></i>
                                <h6 class="fw-bold text-dark">ยังไม่มีไฟล์เอกสารที่บันทึก</h6>
                                <p class="text-muted small mb-3">เมื่อคุณเริ่มพิมพ์งานในระบบ เอกสารจะแสดงตัวอย่างที่นี่โดยอัตโนมัติ</p>
                                @if($stProject !== 'cancel')
                                    <a href="{{ route('collabora.index') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5" style="font-size: 12.5px;">
                                        <i class="fas fa-pen-nib"></i>
                                        <span>เริ่มสร้างและพิมพ์เอกสาร</span>
                                    </a>
                                @else
                                    <div class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill fw-semibold">
                                        <i class="fas fa-ban me-1"></i> ปิดการพิมพ์เอกสารเนื่องจากโครงงานถูกยกเลิก
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>


        {{-- แถบแจ้งเตือนรูปภาพขนาดใหญ่ (>5MB) ภายในเล่มโครงงาน --}}
        <div id="dash-image-warning-banner" class="alert alert-warning border-0 shadow-sm d-none mb-3" style="background: #fffbeb; border-left: 4px solid #f59e0b !important; border-radius: 12px; padding: 12px 18px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 36px; height: 36px; background: rgba(245, 158, 11, 0.15); color: #d97706; flex-shrink: 0;">
                        <i class="fas fa-exclamation-triangle fs-5"></i>
                    </span>
                    <div>
                        <strong class="text-dark d-block" style="font-size: 13.5px;">พบรูปภาพขนาดใหญ่ในเอกสารโครงงาน (เกิน 5 MB)</strong>
                        <span id="dash-image-warning-desc" class="text-muted small"></span>
                    </div>
                </div>

            </div>
        </div>

        {{-- Modal ยืนยันการโคลนเอกสาร (Clone Document Confirmation Modal) --}}
        <div class="modal fade" id="modalCreateFromVersion" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 470px;">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-body p-4 text-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm"
                             style="width: 58px; height: 58px; background: #fef3c7; color: #d97706; font-size: 24px;">
                            <i class="far fa-clone"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" id="createVersionModalTitle">ต้องการที่จะโคลนเอกสารฉบับนี้จริงใช่ไหม?</h5>
                        <p class="text-secondary small mb-3" style="line-height: 1.6;" id="createVersionModalDesc">
                            หากกดโคลนเอกสาร เอกสารฉบับที่กำลังแก้ไขอยู่จะถูกทับด้วยเนื้อหาของเอกสารที่ต้องการจะโคลน
                        </p>

                        <div class="alert alert-warning border-warning-subtle small text-start mb-3 py-2 px-3 rounded-3" style="font-size: 11.5px;">
                            <div class="d-flex align-items-center gap-1.5 text-warning-emphasis fw-semibold mb-1">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span>คำเตือนการเขียนทับเอกสาร:</span>
                            </div>
                            <span>เนื้อหาที่กำลังแก้ไขอยู่ในเอกสารปัจจุบันจะถูกเขียนทับทันที (ประวัติการส่งตรวจเดิมยังคงอยู่)</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-light rounded-3 px-3 py-1.5 border" data-bs-dismiss="modal" style="font-size: 12.5px;">
                                ยกเลิก
                            </button>
                            <button type="button" class="btn btn-primary rounded-3 px-4 py-1.5 shadow-sm fw-medium d-inline-flex align-items-center gap-1.5" 
                                    id="btnConfirmDoCreate" onclick="submitCreateFromVersion()" style="font-size: 12.5px;">
                                <i class="far fa-clone"></i>
                                <span>ยืนยันโคลนเอกสาร</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<script>
    let pendingBaseVersion = null;

    /*
    |--------------------------------------------------------------------------
    | บล็อก: ยืนยันการโคลนเอกสารมาทับฉบับที่กำลังแก้ไขอยู่
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: นักศึกษากดปุ่ม "โคลนเอกสาร" บนการ์ดประวัติการส่งตรวจหรือใน Modal รายละเอียด
    | • การทำงาน: เปิด Modal ยืนยัน #modalCreateFromVersion พร้อมระบุครั้งที่ส่งตรวจและคำเตือนเขียนทับ
    | • ทำงานต่อ: รอนักศึกษากดปุ่ม "ยืนยันโคลนเอกสาร" เพื่อส่งคำขอไปยังเซิร์ฟเวอร์
    */
    function confirmRestoreToMain(version, targetLabel = '') {
        pendingBaseVersion = version;
        const titleEl = document.getElementById('createVersionModalTitle');
        const descEl = document.getElementById('createVersionModalDesc');
        const labelSuffix = targetLabel ? ` (${targetLabel})` : '';
        if (titleEl) {
            titleEl.textContent = 'ต้องการที่จะโคลนเอกสารฉบับนี้จริงใช่ไหม?';
        }
        if (descEl) {
            descEl.innerHTML = `หากกดโคลน <strong>ส่งตรวจเอกสาร ครั้งที่ ${version}${labelSuffix}</strong> เนื้อหาในเอกสารฉบับที่กำลังแก้ไขอยู่จะถูกทับด้วยเนื้อหาของเอกสารที่ต้องการจะโคลน`;
        }
        
        // ปิด modal รายละเอียดเดิมถ้าเปิดอยู่
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(m => {
            const bsModal = bootstrap.Modal.getInstance(m);
            if (bsModal) bsModal.hide();
        });

        const createModal = new bootstrap.Modal(document.getElementById('modalCreateFromVersion'));
        createModal.show();
    }

    // ฟังก์ชัน alias เพื่อความเข้ากันได้
    function confirmCreateFromVersion(version) {
        confirmRestoreToMain(version);
    }
    function confirmRestoreStudentVersion(version) {
        confirmRestoreToMain(version);
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อก: ส่งคำขอกู้คืนเนื้อหาเวอร์ชันไปยังเซิร์ฟเวอร์
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษากดยืนยันใน #modalCreateFromVersion
    | • การทำงาน: ส่ง HTTP POST ผ่าน fetch ไปที่ route /collabora/restore-version/{version}
    | • ทำงานต่อ: คัดลอกไฟล์ Snapshot มาทับเอกสารหลัก และพาเข้า Collabora เพื่อเริ่มแก้ไขต่อ
    */
    function submitCreateFromVersion() {
        if (!pendingBaseVersion) return;
        
        const btn = document.getElementById('btnConfirmDoCreate');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> กำลังโคลนเอกสาร...';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
            || '{{ csrf_token() }}';

        fetch(`{{ url('/collabora/restore-version') }}/${pendingBaseVersion}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // ก่อนหน้า: ได้รับผลลัพธ์โคลนเอกสารสำเร็จจากเซิร์ฟเวอร์
                // ทำงาน: ปิด Modal ยืนยันและแสดงแจ้งเตือน iziToast กลางของระบบแทน alert() ของเบราว์เซอร์
                // ถัดไป: หน่วงเวลาสั้นๆ ให้ผู้ใช้เห็นการแจ้งเตือนแล้วจึงพาไปหน้าแก้ไขเอกสารหรือรีเฟรชหน้า
                const createModalEl = document.getElementById('modalCreateFromVersion');
                const createModalInst = createModalEl ? bootstrap.Modal.getInstance(createModalEl) : null;
                if (createModalInst) createModalInst.hide();

                if (typeof window.showNotify === 'function') {
                    window.showNotify('true', data.message || 'โคลนเอกสารสำเร็จ!');
                }
                setTimeout(() => {
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        window.location.reload();
                    }
                }, 900);
            } else {
                if (typeof window.showNotify === 'function') {
                    window.showNotify('false', data.message || 'เกิดข้อผิดพลาดในการโคลนเอกสาร');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="far fa-clone"></i> ยืนยันโคลนเอกสาร';
                }
            }
        })
        .catch(err => {
            if (typeof window.showNotify === 'function') {
                window.showNotify('false', 'เกิดข้อผิดพลาดในการเชื่อมต่อ: ' + err.message);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="far fa-clone"></i> ยืนยันโคลนเอกสาร';
            }
        });
    }

    function submitRestoreStudentVersion() {
        submitCreateFromVersion();
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อก: แจ้งเตือนเมื่อเอกสารถูกล็อกไม่ให้เปลี่ยนเวอร์ชัน
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษากดปุ่ม "ล็อก" บนการ์ดเวอร์ชัน
    | • การทำงาน: อธิบายเหตุผลว่าทำไมถึงเปลี่ยนเวอร์ชันไม่ได้ (เพราะอยู่ระหว่างส่งตรวจ หรืออนุมัติแล้ว)
    */
    function alertDocLocked(status) {
        let msg = 'เอกสารฉบับนี้อยู่ในสถานะ ';
        if (status === 'approved' || status === 'success_approved') {
            msg += '“อนุมัติผ่านเล่มโครงงานสมบูรณ์แล้ว”';
        } else if (status === 'submitted') {
            msg += '“อยู่ระหว่างส่งให้อาจารย์ตรวจประเมิน”';
        } else if (status === 'forwarded_to_officer') {
            msg += '“ส่งต่อให้เจ้าหน้าที่ตรวจสอบ”';
        } else if (status === 'waiting_exam') {
            msg += '“เอกสารผ่านแล้ว — อยู่ระหว่างรอสอบ”';
        } else {
            msg += '“' + status + '”';
        }
        msg += '\n\nระบบล็อกการเปลี่ยนเวอร์ชันไว้ เพื่อป้องกันไม่ให้กระทบกับการตรวจของอาจารย์และผลการประเมิน\n\n(ระบบจะอนุญาตให้เปลี่ยนเวอร์ชันได้เมื่อเอกสารอยู่ในสถานะ “กำลังยกร่าง (Draft)” หรือ “อาจารย์ส่งกลับมาแก้ไข” เท่านั้น)';
        // ก่อนหน้า: ผู้ใช้กดปุ่มล็อกบนการ์ดเวอร์ชัน
        // ทำงาน: แสดงแจ้งเตือน iziToast กลางของระบบแทน alert() ของเบราว์เซอร์
        // ถัดไป: ผู้ใช้รับทราบเหตุผลที่ยังไม่สามารถโคลนเอกสารได้
        if (typeof window.showNotify === 'function') {
            window.showNotify('warning', msg, 'เอกสารถูกล็อก');
        }
    }

    // [บล็อกเลื่อนประวัติเวอร์ชันแนวนอน]:
    // ก่อนหน้า: ผู้ใช้กดปุ่มลูกศร < หรือ > บนแถบประวัติเวอร์ชันที่เคยถูกส่งคืน
    // ทำงาน: คำนวณความกว้างของการ์ด 1 ใบ แล้วสั่ง scrollBy ไปยังทิศทางที่กดแบบ Smooth
    // ส่งต่อ: แทร็กเลื่อนการ์ดเวอร์ชันทีละกล่องอย่างนุ่มนวล โดยไม่ทำให้เลย์เอาต์หน้าจอโยกหรือยืด
    function scrollRevisionCards(dir) {
        const track = document.getElementById('revisionCardsTrack');
        if (!track) return;
        const card = track.querySelector('.revision-card-item');
        const scrollAmount = card ? (card.offsetWidth + 8) : 180;
        track.scrollBy({ left: dir * scrollAmount, behavior: 'smooth' });
    }

    // [บล็อกระบบแจ้งเตือนรูปภาพเกิน 5MB บน Dashboard]:
    // ก่อนหน้า: หน้าจอ Dashboard โหลดข้อมูลโครงงานและสมาชิกครบถ้วน
    // ทำงาน: ส่ง Asynchronous Fetch ตรวจหาขนาดรูปภาพใน DOCX โดยไม่หน่วงหน้าจอ (ทำงานเฉพาะเมื่อมีไฟล์เอกสารแล้วเท่านั้น)
    // ผลลัพธ์: หากพบรูปเกิน 5MB แสดง Alert Banner บน Dashboard และเรียก window.showNotify (iziToast แบบไม่มีเสียง)
    @if($hasDocFile)
    document.addEventListener('DOMContentLoaded', function () {
        fetch('{{ route("collabora.check.warning") }}')
            .then(res => res.json())
            .then(data => {
                if (data.warnings && data.warnings.length > 0) {
                    const banner = document.getElementById('dash-image-warning-banner');
                    const desc = document.getElementById('dash-image-warning-desc');
                    if (banner && desc) {
                        const imgNames = data.warnings.map(w => `${w.name} (${w.size_mb} MB)`).join(', ');
                        desc.textContent = `พบ ${imgNames} - กรุณาลดขนาดรูปภาพทันทีก่อนส่งเล่มให้อาจารย์ (ระบบไม่อนุญาตให้ใช้รูปภาพเกิน 5 MB)`;
                        banner.classList.remove('d-none');
                    }
                    if (typeof window.showNotify === 'function') {
                        const first = data.warnings[0];
                        const msg = `พบ ${first.name} (${first.size_mb} MB) เกิน 5 MB! กรุณาลดขนาดรูปภาพทันที`;
                        window.showNotify('warning', msg, 'คำเตือนรูปภาพในเอกสาร');
                    }
                }
            })
            .catch(() => {});
    });
    @endif

    /*
    |--------------------------------------------------------------------------
    | บล็อก: นำเข้าไฟล์ .odt จากหน้า Dashboard (สำรองไฟล์เดิมเป็น "เวอร์ชันก่อนนำไฟล์เข้า")
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: นักศึกษากดปุ่ม "นำเข้า .odt" ข้างปุ่มดาวน์โหลดและเลือกไฟล์จากเครื่อง
    | • ทำงาน: ตรวจนามสกุล .odt -> ยืนยันผ่าน window.showConfirmActionModal() -> POST ไป collabora.import.odt
    | • ถัดไป: แสดงผลผ่าน window.showNotify() และรีโหลดหน้าเพื่อเห็นเวอร์ชันสำรองและเอกสารหลักใหม่
    */
    (function () {
        const importInput = document.getElementById('inputDashImportOdt');
        if (!importInput) return;

        importInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;

            if (!file.name.toLowerCase().endsWith('.odt')) {
                this.value = '';
                if (typeof window.showNotify === 'function') {
                    window.showNotify('warning', 'กรุณาเลือกไฟล์นามสกุล .odt เท่านั้น', 'ไฟล์ไม่ถูกต้อง');
                }
                return;
            }

            const doUpload = () => {
                const btn = document.getElementById('btnDashImportOdt');
                const origHtml = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>กำลังนำเข้า...</span>';
                }

                const formData = new FormData();
                formData.append('odt_file', file);

                fetch('{{ route("collabora.import.odt") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => res.json().then(data => ({ ok: res.ok, data })))
                .then(({ ok, data }) => {
                    if (ok && data.success) {
                        if (typeof window.showNotify === 'function') {
                            window.showNotify('success', data.message || 'นำเข้าไฟล์ .odt สำเร็จแล้ว', 'นำเข้าสำเร็จ');
                        }
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        if (typeof window.showNotify === 'function') {
                            window.showNotify('error', data.message || 'ไม่สามารถนำเข้าไฟล์ .odt ได้', 'นำเข้าไม่สำเร็จ');
                        }
                        if (btn) {
                            btn.disabled = false;
                            btn.innerHTML = origHtml;
                        }
                    }
                })
                .catch(() => {
                    if (typeof window.showNotify === 'function') {
                        window.showNotify('error', 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์', 'เชื่อมต่อไม่สำเร็จ');
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                })
                .finally(() => {
                    importInput.value = '';
                });
            };

            if (typeof window.showConfirmActionModal === 'function') {
                window.showConfirmActionModal({
                    title: 'ยืนยันการนำเข้าไฟล์ .odt',
                    message: `ต้องการนำไฟล์ "${file.name}" มาใช้เป็นเอกสารหลักแทนไฟล์ปัจจุบันใช่หรือไม่? (ระบบจะสำรองไฟล์เดิมเก็บไว้เป็น "เวอร์ชันก่อนนำไฟล์เข้า" ให้อัตโนมัติ)`,
                    btnText: '<i class="fas fa-file-import me-1"></i> ยืนยันนำเข้าไฟล์',
                    btnClass: 'btn-primary',
                    iconClass: 'fas fa-file-import',
                    iconBoxClass: 'bg-primary-subtle text-primary',
                    onConfirm: doUpload
                });
                $('#modalConfirmAction').one('hidden.bs.modal', function () {
                    importInput.value = '';
                });
            } else {
                doUpload();
            }
        });
    })();

    /*
    |--------------------------------------------------------------------------
    | บล็อก: รีเซ็ตเอกสารหลักกลับเป็นแม่แบบเริ่มต้น (สำรองไฟล์เดิมเป็น "เวอร์ชันก่อนรีเซ็ตแม่แบบ")
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: นักศึกษากดปุ่ม "รีเซ็ตแม่แบบ" บนหน้า Dashboard
    | • ทำงาน: เปิด window.showConfirmActionModal() เตือนยืนยัน -> POST ไป collabora.reset.template
    | • ถัดไป: แสดงผลผ่าน window.showNotify() และรีโหลดหน้าเพื่อใช้งานเอกสารแม่แบบใหม่
    */
    function resetDocumentToTemplate() {
        const executeReset = () => {
            const btn = document.getElementById('btnDashResetTemplate');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>กำลังรีเซ็ต...</span>';
            }

            fetch('{{ route("collabora.reset.template") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            })
            .then(res => res.json().then(data => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    if (typeof window.showNotify === 'function') {
                        window.showNotify('success', data.message || 'รีเซ็ตเอกสารเรียบร้อยแล้ว', 'รีเซ็ตสำเร็จ');
                    }
                    setTimeout(() => window.location.reload(), 900);
                } else {
                    if (typeof window.showNotify === 'function') {
                        window.showNotify('error', data.message || 'ไม่สามารถรีเซ็ตเอกสารได้', 'รีเซ็ตไม่สำเร็จ');
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }
            })
            .catch(() => {
                if (typeof window.showNotify === 'function') {
                    window.showNotify('error', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'เชื่อมต่อไม่สำเร็จ');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันรีเซ็ตเอกสารกลับเป็นแม่แบบเริ่มต้น?',
                message: 'เนื้อหาเอกสารหลักปัจจุบันจะถูกแทนที่ด้วยแม่แบบตั้งต้นของสาขา (ระบบจะสำรองไฟล์เดิมเก็บไว้เป็น <b>"เวอร์ชันก่อนรีเซ็ตแม่แบบ"</b> ให้อัตโนมัติ)',
                btnText: '<i class="fas fa-undo-alt me-1"></i> ยืนยันรีเซ็ตเอกสาร',
                btnClass: 'btn-danger',
                iconClass: 'fas fa-undo-alt',
                iconBoxClass: 'bg-danger-subtle text-danger',
                onConfirm: executeReset
            });
        } else {
            executeReset();
        }
    }
</script>
<script src="{{ asset('js/mobile_pdf_preview.js') }}" defer></script>
