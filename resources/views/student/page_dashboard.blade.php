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

    /* [บล็อกกล่องสถานะเอกสารเล่ม] */
    .doc-status-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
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
    }
</style>

<section class="student-dashboard-wrapper">
    {{-- แถบหัวเรื่องต้อนรับ (สไตล์กะทัดรัด ไม่ดันหน้าจอล้น) --}}
    <div class="mb-2 flex-shrink-0">
        <h5 class="fw-bold mb-0 text-dark" style="font-size: 15.5px;">ภาพรวมเอกสารและโครงงาน</h5>
        <small class="text-muted" style="font-size: 11.5px;">ระบบจัดการเอกสารเล่มปริญญานิพนธ์ สาขาวิชาวิทยาการคอมพิวเตอร์</small>
    </div>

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
                        <span class="project-header-badge">
                            <i class="fas fa-layer-group"></i> 
                            ปีการศึกษา {{ $project->project_year ?? '-' }} • {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                        </span>

                        <h5 class="project-title-th">{{ $project->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}</h5>
                        <p class="project-title-en">{{ $project->title_en ?: '-' }}</p>

                        {{-- คำนวณรายการเวอร์ชันก่อนหน้าที่เคยถูกส่งคืนให้แก้ไข (ถ้ามี) --}}
                        @php
                            $returnedRevisions = [];
                            if (!empty($versionHistory) && is_array($versionHistory)) {
                                foreach ($versionHistory as $vhItem) {
                                    if (($vhItem['status'] ?? '') === 'returned_for_revision') {
                                        $returnedRevisions[] = $vhItem;
                                    }
                                }
                            }

                            $st = $docRecord->status ?? 'draft';
                            $label = 'กำลังยกร่าง (Draft)';
                            $cls = 'status-draft';
                            if ($st === 'submitted') { 
                                $label = 'ส่งตรวจแล้ว'; 
                                $cls = 'status-submitted'; 
                            } elseif ($st === 'approved') { 
                                $label = 'อนุมัติแล้ว'; 
                                $cls = 'status-approved'; 
                            } elseif (!empty($returnedRevisions)) {
                                $label = 'ส่งกลับไปแก้ไข';
                                $cls = 'status-returned';
                            }
                        @endphp

                        {{-- กล่องแสดงสถานะเอกสาร --}}
                        <div class="doc-status-box">
                            <div>
                                <small class="text-muted d-block fw-semibold mb-1" style="font-size: 11px;">สถานะเล่มเอกสาร</small>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="status-pill {{ $cls }}">
                                        <i class="fas fa-circle" style="font-size: 7px;"></i> {{ $label }}
                                    </span>
                                    {{-- ข้อความแสดงเวอร์ชันปัจจุบันของเอกสารที่กำลังใช้งาน (มีจุดสีเขียวข้างหน้า ไม่มีกรอบวงตามสั่ง) --}}
                                    <span class="current-version-text" title="เวอร์ชันปัจจุบันของเอกสารเล่มนี้">
                                        <i class="fas fa-circle text-success" style="font-size: 7px;"></i>
                                        <span>เวอร์ชัน {{ $docRecord->current_version ?? 1 }} (เวอร์ชันปัจจุบันที่ใช้งานอยู่)</span>
                                    </span>
                                </div>
                            </div>

                            @if($hasDocFile)
                                <div>
                                    <a href="{{ route('collabora.download.word', ['id' => null, 'version' => $docRecord->current_version ?? 1]) }}" 
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5" 
                                       style="font-size: 11.5px; height: 31px;"
                                       title="ดาวน์โหลดไฟล์ .docx">
                                        <i class="fas fa-download"></i>
                                        <span>ดาวน์โหลด .docx</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- การ์ดที่ 2: ประวัติเวอร์ชันที่เคยถูกส่งคืนให้แก้ไข (แสดงเมื่อเคยมีประวัติถูกส่งคืน) --}}
                @if(!empty($returnedRevisions))
                    <div class="dash-card">
                        <div class="dash-card-header py-2 px-3">
                            <div class="dash-card-title fs-6" style="font-size: 13.5px !important;">
                                <i class="fas fa-history text-warning"></i>
                                <span>ประวัติเวอร์ชันที่เคยถูกส่งคืนให้แก้ไข</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning" style="font-size: 10.5px;">
                                    เคยแก้ไข {{ count($returnedRevisions) }} ครั้ง
                                </span>
                                @if(count($returnedRevisions) > 3)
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
                            {{-- แทร็กสไลด์การ์ดเวอร์ชันแนวนอน แถวละ 3 กล่อง --}}
                            <div class="revision-slider-track" id="revisionCardsTrack">
                                @foreach($returnedRevisions as $vh)
                                    @php
                                        $vNum = $vh['version'] ?? 1;
                                        $vDate = $vh['created_at'] ?? (!empty($vh['revisions'][0]['at']) ? $vh['revisions'][0]['at'] : ($vh['at'] ?? ''));
                                    @endphp
                                    {{--
                                    |--------------------------------------------------------------------------
                                    | กล่องการ์ดประวัติเวอร์ชันย่อย (Revision Card Item)
                                    |--------------------------------------------------------------------------
                                    | • ทำงานก่อน: วนลูปประวัติเวอร์ชัน $returnedRevisions จากเอกสาร
                                    | • ทำงาน: แสดงเลขเวอร์ชัน ปุ่มเปิดดู ปุ่มดาวน์โหลด และปุ่มกดเปิดดูรายละเอียดข้อเสนอแนะ
                                    | • ทำงานต่อ: ควบคุม Modal รายละเอียด #revisionModal_{vNum} ด้านล่าง
                                    --}}
                                    <div class="revision-card-item">
                                        {{-- ส่วนหัวการ์ด: แสดงชื่อเวอร์ชัน (ซ้าย) และปุ่มไอคอนดูและโหลด (ขวา) --}}
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="fw-bold text-dark" style="font-size: 12.5px;">เวอร์ชัน {{ $vNum }}</span>
                                            <div class="d-flex align-items-center gap-1">
                                                <a href="{{ route('collabora.index', ['version' => $vNum]) }}" 
                                                   class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                                   style="width: 25px; height: 25px; padding: 0; font-size: 11px;"
                                                   title="เปิดดูเนื้อหาเอกสารเวอร์ชัน {{ $vNum }} (โหมดดูอย่างเดียว)">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('collabora.download.word', ['id' => null, 'version' => $vNum]) }}" 
                                                   class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                                   style="width: 25px; height: 25px; padding: 0; font-size: 11px;"
                                                   title="ดาวน์โหลดไฟล์ .docx (เวอร์ชัน {{ $vNum }})">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </div>

                                        {{-- ปุ่มเปิดดูรายละเอียดการแก้ไขแบบ Modal (ปรับสไตล์พอดี ไม่ติดกัน) --}}
                                        <div>
                                            <button type="button" 
                                                    class="btn btn-sm btn-rev-detail w-100 d-flex align-items-center justify-content-between px-2.5 shadow-2xs" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#revisionModal_{{ $vNum }}" 
                                                    title="คลิกเพื่อดูข้อความสั่งแก้ไขของเวอร์ชัน {{ $vNum }}">
                                                <span class="d-flex align-items-center gap-1.5">
                                                    <i class="fas fa-clipboard-list text-warning"></i>
                                                    <span class="fw-medium text-dark">รายละเอียด</span>
                                                </span>
                                                <i class="fas fa-chevron-right text-muted" style="font-size: 9px;"></i>
                                            </button>
                                        </div>
                                    </div>

                                    {{--
                                    |--------------------------------------------------------------------------
                                    | Modal แสดงรายละเอียดข้อเสนอแนะสั่งแก้ไขประจำเวอร์ชัน (#revisionModal_{vNum})
                                    |--------------------------------------------------------------------------
                                    | • ทำงานก่อน: ผู้ใช้คลิกปุ่ม "รายละเอียด" บนการ์ดประวัติเวอร์ชัน
                                    | • ทำงาน: แสดงรายการข้อคิดเห็นจากอาจารย์/เจ้าหน้าที่ พร้อมวันเวลาและข้อความสั่งแก้ไข
                                    | • ทำงานต่อ: มีปุ่มทางลัดเปิดดูเนื้อหาเอกสารหรือดาวน์โหลดไฟล์ของเวอร์ชันนั้น
                                    --}}
                                    <div class="modal fade" id="revisionModal_{{ $vNum }}" tabindex="-1" aria-labelledby="revisionModalLabel_{{ $vNum }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 520px;">
                                            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                {{-- ส่วนหัว Modal สไตล์โมเดิร์น --}}
                                                <div class="modal-header bg-white border-bottom py-3 px-3 px-md-4 d-flex align-items-center justify-content-between" style="border-color: #f1f5f9 !important;">
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-2xs" 
                                                             style="width: 38px; height: 38px; font-size: 15px; background: #fef3c7; color: #b45309;">
                                                            <i class="fas fa-clipboard-list"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="modal-title fw-bold text-dark mb-0" id="revisionModalLabel_{{ $vNum }}" style="font-size: 15px;">
                                                                รายละเอียดการสั่งแก้ไข
                                                            </h6>
                                                            <div class="text-muted small" style="font-size: 11.5px;">
                                                                ประวัติการตรวจใน <strong class="text-dark">เวอร์ชัน {{ $vNum }}</strong>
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
                                                    @php
                                                        $revisionsList = !empty($vh['revisions']) && is_array($vh['revisions']) ? $vh['revisions'] : [
                                                            [
                                                                'teacher_name' => $vh['teacher_name'] ?? 'อาจารย์ผู้ตรวจ',
                                                                'role_label'   => $vh['role_label'] ?? 'ผู้ตรวจประเมิน',
                                                                'reason'       => $vh['reason'] ?? '-',
                                                                'at'           => $vh['at'] ?? ($vh['created_at'] ?? ''),
                                                            ]
                                                        ];
                                                    @endphp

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
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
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
                    <div class="dash-card-header py-1.5 px-3">
                        <div class="dash-card-title fs-6" style="font-size: 13.5px !important;">
                            <i class="fas fa-file-alt text-primary"></i>
                            <span>ตัวอย่างหน้าเอกสารล่าสุด (A4 Preview)</span>
                        </div>
                    </div>

                    <div class="dash-card-body p-2 flex-grow-1 d-flex flex-column">
                        @if($hasDocFile)
                            {{-- กรอบแสดงตัวอย่างเอกสาร A4: ขยายเต็มความสูงของการ์ด --}}
                            <div class="pdf-preview-viewport flex-grow-1 w-100">
                                <iframe id="pdfPreviewIframe"
                                        src="{{ url('/student/preview-pdf') }}#zoom=52&navpanes=0"
                                        class="pdf-preview-iframe"
                                        title="ตัวอย่างเอกสาร A4">
                                </iframe>
                            </div>
                        @else
                            <div class="preview-loading text-center py-5">
                                <i class="fas fa-file-word text-secondary mb-3" style="font-size: 48px;"></i>
                                <h6 class="fw-bold text-dark">ยังไม่มีไฟล์เอกสารที่บันทึก</h6>
                                <p class="text-muted small mb-0">เมื่อคุณเริ่มพิมพ์งานในระบบ เอกสารจะแสดงตัวอย่างที่นี่โดยอัตโนมัติ</p>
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

<script>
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
    // ทำงาน: ส่ง Asynchronous Fetch ตรวจหาขนาดรูปภาพใน DOCX โดยไม่หน่วงหน้าจอ
    // ผลลัพธ์: หากพบรูปเกิน 5MB แสดง Alert Banner บน Dashboard และเรียก window.showNotify (iziToast แบบไม่มีเสียง)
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
</script>
