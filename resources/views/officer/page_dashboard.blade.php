{{-- 
    หน้าหลัก Dashboard เจ้าหน้าที่ (Officer Dashboard)
    แสดงภาพรวมโครงงานในความรับผิดชอบ (โครงงานทั่วไป หรือ สหกิจศึกษา)
    พร้อมการ์ดคิวเอกสารที่ส่งต่อมาจากอาจารย์ที่ปรึกษา และระบบคัดกรองค้นหาแบบเรียลไทม์ (สไตล์เดียวกับแดชบอร์ดอาจารย์)
--}}

<style>
    /* สไตล์การ์ดภาพรวมสถิติ (Stat Cards) สไตล์เดียวกับ Dashboard อาจารย์ */
    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px -4px rgba(0, 0, 0, 0.08);
    }
    .stat-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    /* การ์ดคอนเทนเนอร์หลักแดชบอร์ด */
    .officer-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    .officer-card-header {
        padding: 1.25rem 1.25rem 0 1.25rem;
        border-bottom: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        background: #ffffff;
    }
    .officer-card-title {
        font-size: 15.5px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* แอนิเมชันยกการ์ดขึ้นเมื่อชี้ (Hover Lift Effect) สไตล์เดียวกับ Dashboard อาจารย์ */
    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .hover-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08) !important;
    }

    /* ตัดข้อความยาวเกิน (Line Clamp) เพื่อให้การ์ดสูงเท่ากันเป็นระเบียบ ไม่เกิดช่องว่าง */
    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .shadow-2xs {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }

    .p-3.5 {
        padding: 1.15rem !important;
    }

    /* ปุ่มตัวกรองสถานะเล่ม (Filter Buttons) สไตล์แคปซูล */
    .filter-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        padding: 5px 14px;
        border-radius: 20px;
        transition: all 0.2s ease;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .filter-btn:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .filter-btn.active {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
    .filter-btn.active .badge {
        background: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
    }

    /* รูปโปรไฟล์นักศึกษาขนาดเล็ก (28px สไตล์เดียวกับ Dashboard อาจารย์) */
    .student-avatar-mini {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
    }
    .student-avatar-fallback {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 600;
        flex-shrink: 0;
    }

    /* Responsive สำหรับ Mobile & iPad */
    @media (max-width: 768px) {
        .stat-card {
            padding: 0.9rem 1rem;
        }
        .officer-card-header {
            padding: 0.85rem 1rem;
        }
        .officer-card-body {
            padding: 1rem;
        }
    }
</style>

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- แบนเนอร์ทักทายด้านบน สไตล์เดียวกับ Dashboard อาจารย์ --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                แดชบอร์ดเจ้าหน้าที่ภาควิชา
            </h4>
            <p class="text-muted small mb-0">
                ยินดีต้อนรับ, <strong class="text-dark">{{ $officer->name ?? session('name') ?? 'เจ้าหน้าที่' }}</strong>
                • หน้าที่รับผิดชอบ: 
                <span class="badge {{ !empty($isCoopOfficer) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }} rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 12px;">
                    <i class="fas {{ !empty($isCoopOfficer) ? 'fa-building' : 'fa-graduation-cap' }} me-1"></i>{{ $dutyLabel ?? 'โครงงาน' }}
                </span>
            </p>
        </div>
        @php
            $activeYears = collect($projects ?? [])->pluck('project_year')->filter()->unique()->sort()->values();
            $yearDisplay = $activeYears->isNotEmpty() ? $activeYears->implode(', ') : (date('Y') + 543);
        @endphp
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm" style="font-size: 12.5px;" title="ปีการศึกษาของโครงงานในความดูแล">
                <i class="fas fa-calendar-alt me-1 text-primary"></i> 
                ปีการศึกษา {{ $yearDisplay }}
            </span>
        </div>
    </div>

    {{--
    |--------------------------------------------------------------------------
    | บล็อก: การ์ดสรุปสถิติภาพรวม (Stat Cards Grid - สำหรับแสดงผลตัวเลขสถิติอย่างเดียว ไม่มีการกดลิงก์)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Controller ประมวลผลจำนวน $countTotal, $countWaiting, $countPassed50
    | • ทำงาน: แสดงกล่องตัวเลขสถิติภาพรวมด้านบนแบบ Static (ไม่มี onclick และไม่มี cursor pointer)
    | • ทำงานต่อ: การคัดกรองหรือค้นหาโครงงานให้ใช้งานผ่านแท็บปุ่มตัวกรองและกล่องค้นหาด้านล่างแทน
    --}}
    <div class="row row-cols-1 row-cols-sm-2 {{ !empty($isCoopOfficer) ? 'row-cols-md-2' : 'row-cols-md-3' }} g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมดในความรับผิดชอบ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">โครงงานที่ดูแล (ยังไม่เสร็จ)</span>
                    <h3 class="fw-bold text-dark mb-0">{{ $countTotal }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                    <i class="fas fa-layer-group"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 2: เล่มที่รอคุณตรวจ (สไตล์เดียวกับการ์ดรอตรวจของอาจารย์ มีไฮไลต์เมื่อมีเล่มค้าง) --}}
        <div class="col">
            <div class="stat-card" style="{{ $countWaiting > 0 ? 'border-color: #fde68a; background: #fffdf5;' : '' }}">
                <div>
                    <span class="text-muted d-block small mb-1">เล่มที่รอคุณตรวจ</span>
                    <h3 class="fw-bold mb-0 {{ $countWaiting > 0 ? 'text-warning' : 'text-dark' }}">
                        {{ $countWaiting }}
                    </h3>
                </div>
                <div class="stat-icon-wrap" style="background: {{ $countWaiting > 0 ? 'rgba(245, 158, 11, 0.15)' : 'rgba(100, 116, 139, 0.1)' }}; color: {{ $countWaiting > 0 ? '#d97706' : '#64748b' }};">
                    <i class="fas fa-file-signature"></i>
                </div>
            </div>
        </div>

        @if(empty($isCoopOfficer))
            {{-- การ์ด 3: ผ่านสอบ 50 แล้ว (เฉพาะโครงงานทั่วไป) --}}
            <div class="col">
                <div class="stat-card">
                    <div>
                        <span class="text-muted d-block small mb-1">ผ่านสอบ 50 แล้ว</span>
                        <h3 class="fw-bold text-info mb-0">{{ $countPassed50 }}</h3>
                    </div>
                    <div class="stat-icon-wrap" style="background: rgba(6, 182, 212, 0.12); color: #0891b2;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- ส่วนรายการโครงงานที่อยู่ในความรับผิดชอบ (Project Grid Container) --}}
    <div class="officer-card">
        <div class="officer-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="officer-card-title">
                <i class="fas fa-folder-open text-primary"></i>
                <span>โครงงานที่ยังไม่เสร็จสิ้นในการดูแล ({{ $countTotal }} กลุ่ม)</span>
            </div>
            
            <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                {{-- [บล็อกตัวกรอง: ดรอปดาวน์เลือกสถานะเล่มเอกสาร สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-warning" title="สถานะการตรวจเล่ม">
                        <i class="fas fa-tasks"></i>
                    </span>
                    <select id="selectOfficerFilterStatus" class="custom-select-smooth" title="เลือกสถานะการตรวจเล่ม">
                        <option value="all">ทั้งหมด ({{ $countTotal }} กลุ่ม)</option>
                        <option value="waiting">⏳ รอตรวจ ({{ $countWaiting }})</option>
                        @if(empty($isCoopOfficer))
                            <option value="passed_50">✓ ผ่านสอบ 50 แล้ว ({{ $countPassed50 }})</option>
                        @endif
                        <option value="special">⭐ ที่ปรึกษาพิเศษ ({{ $countSpecial }})</option>
                    </select>
                </div>

                {{--
                |--------------------------------------------------------------------------
                | [บล็อก: กล่องค้นหาและสลับไฮไลต์คำค้นหาแบบรวมชิ้นเดียว (Unified Search & Highlight Bar)]
                |--------------------------------------------------------------------------
                | • ทำงานก่อน: ตัวกรองประเภทวิชา และสถานะตรวจเล่มโหลดเสร็จ
                | • ทำงาน: รับคำค้นหา แสดงปุ่มล้าง (x) เมื่อพิมพ์ และมีสวิตช์ไฮไลต์ฝังในกรอบเดียวกัน
                | • ทำงานต่อ: ส่งค่าให้ searchbox.js กรองการ์ดโครงงานและไฮไลต์คำค้นหา Real-Time
                --}}
                <div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm"
                     style="height: 38px; border-color: #cbd5e1 !important; width: 235px; max-width: 100%; transition: border-color 0.2s, box-shadow 0.2s;">
                    {{-- ฝั่งซ้าย: ไอคอนค้นหา + ช่องพิมพ์คำค้นหา + ปุ่มล้างคำ (x) --}}
                    <div class="position-relative flex-grow-1 h-100 d-flex align-items-center">
                        <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 10px; font-size: 12.5px;"></i>
                        <input type="text" id="inputOfficerProjectSearch" class="form-control form-control-sm border-0 shadow-none bg-transparent ps-4 pe-3 h-100"
                               placeholder="พิมพ์คำค้นหา..." style="font-size: 12.5px; padding-left: 28px !important;">
                        <button type="button" id="btnClearOfficerSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-1.5 d-none"
                                style="border: none; text-decoration: none; z-index: 4;" title="ล้างคำค้นหา" onclick="var el=document.getElementById('inputOfficerProjectSearch');if(el){el.value='';el.dispatchEvent(new Event('input'));}">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    {{-- เส้นคั่นแนวตั้งระหว่างช่องค้นหากับตัวเลือกไฮไลต์ --}}
                    <div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>

                    {{-- ฝั่งขวา: ป้ายและเช็กบ็อกซ์เปิด/ปิดไฮไลต์คำค้นหา พร้อมระยะห่างที่พอดี สบายตา --}}
                    <label for="checkHighlightOfficerSearch" class="d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100"
                           style="cursor: pointer; padding-left: 8px; padding-right: 8px; gap: 6px; border-top-right-radius: 0.5rem; border-bottom-right-radius: 0.5rem;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                        <span class="text-secondary fw-medium" style="font-size: 11.5px;">ไฮไลต์</span>
                        <input class="form-check-input mt-0" type="checkbox" id="checkHighlightOfficerSearch" style="cursor: pointer; width: 1.05em; height: 1.05em;">
                    </label>
                </div>
            </div>
        </div>

        <div class="officer-card-body pt-3 pb-4 px-3 px-md-4">
            @if($projects->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-folder-minus text-muted mb-3" style="font-size: 48px;"></i>
                    <h6 class="fw-bold text-dark">ไม่พบข้อมูลโครงงานในความรับผิดชอบ</h6>
                    <p class="text-muted small mb-0">ระบบจะแสดงเฉพาะโครงงานประเภท{{ $dutyLabel }}ที่ท่านรับผิดชอบ</p>
                </div>
            @else
                {{-- ตารางกริดการ์ดโครงงานสไตล์เดียวกับ Dashboard อาจารย์ --}}
                <div class="row g-3" id="projectsGrid">
                    @foreach($projects as $p)
                        @php
                            $stProject = $p->status_project;
                            $doc = $p->document;
                            $isWaiting = ($p->review_filter_status === 'waiting');
                            $isCoop = ($p->type === 'coop');
                            $hasSpecial = !empty($p->special_advisors) && count($p->special_advisors) > 0;
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 project-card-item" data-filter="{{ $p->review_filter_status ?? 'none' }}" data-special="{{ $hasSpecial ? 'yes' : 'no' }}">
                            {{--
                            |--------------------------------------------------------------------------
                            | [บล็อก: การ์ดโครงงานสไตล์โมเดิร์นสำหรับเจ้าหน้าที่ (Modern Officer Project Card)]
                            |--------------------------------------------------------------------------
                            | • ทำงานก่อน: วนลูป $projects ที่กำลังดำเนินการในสายงานรับผิดชอบ
                            | • ทำงาน: แสดงข้อมูลโครงงาน ป้ายปี/ประเภท กล่องสถานะ รายชื่ออาจารย์ และสมาชิกนักศึกษา
                            | • ทำงานต่อ: ปุ่มเปิดตรวจเล่มเอกสารสำหรับเจ้าหน้าที่ (route officer.collabora)
                            --}}
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column" style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายประเภท/ขั้นตอน --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2.5">
                                        <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                            ปี {{ $p->project_year }} • {{ $isCoop ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                        </span>

                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            @if($stProject === 'passed_50')
                                                <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-check-circle me-0.5"></i> ผ่านสอบ 50 แล้ว
                                                </span>
                                            @endif
                                            @if($hasSpecial)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-star me-0.5"></i> ที่ปรึกษาพิเศษ
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- ชื่อโครงงานภาษาไทย --}}
                                    <h6 class="fw-bold text-dark mb-1 line-clamp-2" style="line-height: 1.45; font-size: 15px;" title="{{ $p->title_th }}">
                                        {{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}
                                    </h6>

                                    {{-- ชื่อโครงงานภาษาอังกฤษ --}}
                                    <p class="text-muted small line-clamp-1 mb-2" style="font-size: 12px;" title="{{ $p->title_en }}">
                                        {{ $p->title_en ?: '-' }}
                                    </p>

                                    {{--
                                    |--------------------------------------------------------------------------
                                    | [บล็อก: เส้นสถานะการดำเนินงานรูปเต่า 🐢 (Turtle Progress Stepper)]
                                    |--------------------------------------------------------------------------
                                    | • ทำงานก่อน: มีข้อมูลโครงงาน ($p) และเอกสาร ($p->document)
                                    | • ทำงาน: คำนวณความคืบหน้าระหว่าง เริ่มร่าง -> สอบ 50% -> สอบ 100% -> ผ่านสมบูรณ์ -> เผยแพร่
                                    | • ทำงานต่อ: แสดงแถบ Stepper พร้อมน้องเต่า 🐢 เกาะอยู่ที่หมุดปัจจุบัน
                                    --}}
                                    @php
                                        $isCoop = ($p->type === 'coop');
                                        $stProject = $p->status_project ?? 'wait';
                                        $doc = $p->document;
                                        $docStatus = $doc->status ?? 'none';
                                        $isDocSub = in_array($docStatus, ['submitted', 'forwarded_to_officer']);
                                        $hasDoc = !empty($doc) && ($docStatus !== 'none');
                                        
                                        if ($isCoop) {
                                            $maxSteps = 4;
                                            if ($stProject === 'publish') {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 100;
                                            } elseif ($stProject === 'success') {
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
                                                2 => ['label' => 'ส่งตรวจ', 'icon' => 'fa-file-alt'],
                                                3 => ['label' => 'ผ่านสมบูรณ์', 'icon' => 'fa-award'],
                                                4 => ['label' => 'เผยแพร่', 'icon' => 'fa-globe'],
                                            ];
                                        } else {
                                            $maxSteps = 5;
                                            if ($stProject === 'publish') {
                                                $currentStepIndex = 5;
                                                $stepProgressPercent = 100;
                                            } elseif ($stProject === 'success') {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 75;
                                            } elseif ($stProject === 'passed_50') {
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

                                    <div class="turtle-track-wrapper mb-3 p-2 rounded-3 bg-white border shadow-2xs position-relative" style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                                            <span class="small fw-semibold text-secondary d-flex align-items-center gap-1" style="font-size: 11px;">
                                                <i class="fas fa-route text-primary"></i> การดำเนินงาน:
                                            </span>
                                            <span class="badge rounded-pill px-2 py-0.5" style="font-size: 10px; font-weight: 600; background-color: {{ !$hasDoc ? '#f8fafc' : ($currentStepIndex >= $maxSteps ? '#ecfdf5' : ($currentStepIndex >= ($maxSteps - 1) ? '#eff6ff' : '#fffbeb')) }}; color: {{ !$hasDoc ? '#64748b' : ($currentStepIndex >= $maxSteps ? '#059669' : ($currentStepIndex >= ($maxSteps - 1) ? '#2563eb' : '#d97706')) }}; border: 1px solid {{ !$hasDoc ? '#cbd5e1' : ($currentStepIndex >= $maxSteps ? '#a7f3d0' : ($currentStepIndex >= ($maxSteps - 1) ? '#bfdbfe' : '#fde68a')) }};">
                                                @if(!$hasDoc)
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
                                        <div class="stepper-bar-container position-relative px-1 pt-1 pb-1">
                                            <div class="stepper-line-bg" style="position: absolute; top: 12px; left: 16px; right: 16px; height: 3px; background: #e2e8f0; z-index: 1; border-radius: 2px;"></div>
                                            <div class="stepper-line-fill" style="position: absolute; top: 12px; left: 16px; width: calc({{ $stepProgressPercent }}% * (100% - 32px) / 100); height: 3px; background: linear-gradient(90deg, #3b82f6, #10b981); z-index: 2; border-radius: 2px; transition: width 0.4s ease;"></div>

                                            <div class="d-flex align-items-center justify-content-between position-relative" style="z-index: 3;">
                                                @foreach($stepsList as $idx => $step)
                                                    @php
                                                        $isPassed = ($idx < $currentStepIndex);
                                                        $isCurrent = ($idx === $currentStepIndex);
                                                        $isWaitingStart = (!$hasDoc && $idx === 1);
                                                    @endphp
                                                    <div class="d-flex flex-column align-items-center position-relative" style="width: 28px;">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-2xs" 
                                                             style="width: 22px; height: 22px; font-size: 10px; font-weight: bold; transition: all 0.2s ease;
                                                                    background-color: {{ $isWaitingStart ? '#f1f5f9' : ($isPassed ? '#10b981' : ($isCurrent ? '#2563eb' : '#ffffff')) }};
                                                                    color: {{ $isWaitingStart ? '#475569' : (($isPassed || $isCurrent) ? '#ffffff' : '#94a3b8') }};
                                                                    border: 2px {{ $isWaitingStart ? 'dashed #94a3b8' : 'solid' }} {{ $isWaitingStart ? '#94a3b8' : ($isPassed ? '#10b981' : ($isCurrent ? '#3b82f6' : '#cbd5e1')) }};
                                                                    {{ ($isCurrent && !$isWaitingStart) ? 'box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);' : '' }}">
                                                            @if($isWaitingStart)
                                                                <span style="font-size: 11px; line-height: 1; filter: grayscale(100%) contrast(150%);" title="รอนักศึกษาเริ่มจัดทำเอกสาร (ยังไม่เริ่มสร้าง)">🐢</span>
                                                            @elseif($isPassed)
                                                                <i class="fas fa-check" style="font-size: 9px;"></i>
                                                            @elseif($isCurrent && $idx < ($maxSteps - 1))
                                                                <span style="font-size: 11px; line-height: 1;" title="น้องเต่ากำลังดำเนินงาน: {{ $step['label'] }}">🐢</span>
                                                            @elseif($isCurrent && $idx === ($maxSteps - 1) && $stProject === 'success')
                                                                <i class="fas fa-trophy" style="font-size: 9.5px; color: #fef08a;"></i>
                                                            @elseif($isCurrent && $idx === $maxSteps)
                                                                <i class="fas fa-globe" style="font-size: 9.5px; color: #ffffff;"></i>
                                                            @else
                                                                <i class="fas {{ $step['icon'] }}" style="font-size: 9px;"></i>
                                                            @endif
                                                        </div>
                                                        <span class="mt-1 text-center" style="font-size: 9px; white-space: nowrap; line-height: 1.2;
                                                              color: {{ $isWaitingStart ? '#94a3b8;' : ($isCurrent ? '#1e40af; font-weight: 700;' : ($isPassed ? '#059669; font-weight: 600;' : '#94a3b8;')) }}">
                                                            {{ $step['label'] }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    {{-- ข้อมูลสถานะเล่มเอกสารล่าสุด (สไตล์เดียวกับหน้าแดชบอร์ดอาจารย์) --}}
                                    <div class="py-2 px-2.5 rounded-3 mb-3 shadow-2xs" style="background: {{ $isWaiting ? '#fffdf0' : '#f8fafc' }}; border: 1px solid {{ $isWaiting ? '#fef08a' : '#e2e8f0' }};">
                                        <!-- แถวบน: สถานะเล่มเอกสาร -->
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5 pb-1.5 border-bottom" style="border-color: {{ $isWaiting ? '#fef08a' : '#e2e8f0' }} !important;">
                                            <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size: 11px;">
                                                <i class="fas fa-file-alt text-secondary"></i>
                                                <span class="fw-medium">สถานะเล่ม:</span>
                                            </div>
                                            @if(empty($doc))
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-file-excel me-1"></i> ยังไม่ได้สร้างเอกสาร
                                                </span>
                                            @elseif($isWaiting)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill" style="font-size: 11px;" title="อาจารย์อนุมัติครบแล้ว ส่งต่อให้เจ้าหน้าที่ตรวจ">
                                                    <i class="fas fa-clock me-1"></i> รอคุณตรวจ (อาจารย์อนุมัติ {{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }} แล้ว)
                                                </span>
                                            @elseif($stProject === 'passed_50')
                                                <span class="badge bg-info-subtle text-info border border-info px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-check-circle me-1"></i> ผ่านสอบ 50 แล้ว
                                                </span>
                                            @elseif($doc->status === 'submitted')
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-hourglass-start me-1"></i> รออาจารย์ที่ปรึกษาตรวจ ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-pencil-alt me-1"></i> นักศึกษากำลังยกร่าง
                                                </span>
                                            @endif
                                        </div>

                                        <!-- แถวล่าง: วันเวลาไทม์ไลน์ -->
                                        @if(!empty($p->submitted_at_formatted))
                                            <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 11px;">
                                                <span class="d-flex align-items-center gap-1.5 {{ $isWaiting ? 'text-warning-emphasis fw-medium' : 'text-muted' }}">
                                                    <i class="fas fa-paper-plane {{ $isWaiting ? 'text-warning' : 'text-secondary' }}"></i>
                                                    <span>ส่งตรวจเมื่อ:</span>
                                                </span>
                                                <span class="{{ $isWaiting ? 'text-dark fw-semibold' : 'text-secondary' }}">{{ $p->submitted_at_formatted }}</span>
                                            </div>
                                        @elseif(!empty($doc) && !empty($doc->updated_at))
                                            @php
                                                $upTime = strtotime($doc->updated_at);
                                                $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
                                                $upStr = date('j', $upTime) . ' ' . $thaiMonths[(int)date('n', $upTime)] . ' ' . (date('Y', $upTime) + 543) . ' เวลา ' . date('H:i', $upTime) . ' น.';
                                            @endphp
                                            <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 11px;">
                                                <span class="d-flex align-items-center gap-1.5 text-muted">
                                                    <i class="fas fa-history text-secondary"></i>
                                                    <span>แก้ไขล่าสุด:</span>
                                                </span>
                                                <span class="text-secondary fw-medium">{{ $upStr }}</span>
                                            </div>
                                        @elseif(empty($doc))
                                            <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 11px;">
                                                <span class="d-flex align-items-center gap-1.5 text-muted">
                                                    <i class="fas fa-info-circle text-secondary"></i>
                                                    <span>ความคืบหน้า:</span>
                                                </span>
                                                <span class="text-secondary"><i class="fas fa-hourglass-start me-0.5"></i> รอนักศึกษาเริ่มจัดทำ</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- อาจารย์ที่ปรึกษาและกรรมการ --}}
                                    <div class="mb-3">
                                        <div class="small text-muted fw-medium mb-1.5" style="font-size: 11px;">
                                            คณะกรรมการที่ปรึกษา:
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                <strong>ประธาน:</strong> {{ $p->president_name }}
                                            </span>
                                            @if(!empty($p->committee1_name) && $p->committee1_name !== '-')
                                                <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                    <strong>กรรมการ:</strong> {{ $p->committee1_name }}
                                                </span>
                                            @endif
                                            @if(!empty($p->committee2_name) && $p->committee2_name !== '-')
                                                <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                    <strong>กรรมการ:</strong> {{ $p->committee2_name }}
                                                </span>
                                            @endif
                                            @if(!empty($p->special_advisors) && count($p->special_advisors) > 0)
                                                @foreach($p->special_advisors as $specAdvisorName)
                                                    <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                        <strong>ที่ปรึกษาพิเศษ:</strong> {{ $specAdvisorName }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- รายชื่อสมาชิกนักศึกษาในกลุ่ม --}}
                                    <div class="mb-3">
                                        <div class="small text-muted fw-medium mb-1.5" style="font-size: 11px;">
                                            สมาชิกกลุ่ม ({{ count($p->members ?? []) }} คน):
                                        </div>
                                        <div class="d-flex flex-column gap-1.5">
                                            @forelse($p->members ?? [] as $m)
                                                @php
                                                    $cleanName = preg_replace('/^(นาย|นางสาว|นาง|ด\.ช\.|ด\.ญ\.)\s*/u', '', $m->name ?? '');
                                                    $initial = mb_substr($cleanName ?: ($m->name ?? 'น'), 0, 1);
                                                @endphp
                                                <div class="d-flex align-items-center gap-2">
                                                    @if(!empty($m->profile_picture))
                                                        <img src="{{ asset($m->profile_picture) }}" alt="{{ $m->name }}" class="student-avatar-mini" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                                        <div class="student-avatar-fallback" style="display: none;">
                                                            {{ $initial }}
                                                        </div>
                                                    @else
                                                        <div class="student-avatar-fallback">
                                                            {{ $initial }}
                                                        </div>
                                                    @endif
                                                    <span class="text-dark small text-truncate" style="font-size: 12.5px;" title="{{ $m->name }} ({{ $m->student_id }})">
                                                        {{ $m->name }} <span class="text-muted small">({{ $m->student_id }})</span>
                                                    </span>
                                                </div>
                                            @empty
                                                <span class="text-muted small" style="font-size: 11.5px;">- ไม่มีข้อมูลสมาชิก -</span>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- ส่วนล่างการ์ด: ปุ่มเปิดตรวจเล่มเอกสารสำหรับเจ้าหน้าที่ --}}
                                    <div class="pt-2 border-top mt-auto">
                                        @if(empty($doc))
                                            <button type="button" class="btn btn-sm btn-light border text-muted w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;" disabled>
                                                <i class="fas fa-file-excel me-1 text-secondary"></i> ยังไม่ได้สร้างเอกสาร
                                            </button>
                                        @elseif($isWaiting)
                                            <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-primary w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;">
                                                <i class="fas fa-edit me-1"></i> ตรวจเล่มเอกสาร
                                            </a>
                                        @elseif($stProject === 'passed_50')
                                            <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-info w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;">
                                                <i class="fas fa-eye me-1"></i> ดูเล่ม (ผ่านสอบ 50 แล้ว)
                                            </a>
                                        @else
                                            <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-secondary w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;">
                                                <i class="fas fa-file-word me-1"></i> เปิดดูเอกสาร
                                            </a>
                                        @endif
                                    </div>

                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>

{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) ตัวเดียวกับหน้าอาจารย์ --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>

<script>
    // ตัวแปรสถานะตัวกรองที่กำลังเลือก ('all', 'waiting', 'passed_50', 'success')
    let currentOfficerFilter = 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง (Universal Card Search & Highlight)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์
    | • ทำงาน: ผูก input, ปุ่มล้าง และ checkbox ไฮไลต์ เข้ากับเมธอด filterCards
    | • ทำงานต่อ: กรองการ์ดโครงงานและไฮไลต์คำค้นหาอัตโนมัติแบบ Real-Time ร่วมกับตัวกรองสถานะ
    */
    const officerSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputOfficerProjectSearch',
        clearBtn: '#btnClearOfficerSearch',
        highlight: '#checkHighlightOfficerSearch',
        onSearch: function (query) {
            window.SearchBox.filterCards('#projectsGrid', '.project-card-item', query, {
                highlightToggle: '#checkHighlightOfficerSearch',
                extraFilter: function (card) {
                    const filterTag = card.getAttribute('data-filter');
                    const isSpecial = card.getAttribute('data-special') === 'yes';

                    if (currentOfficerFilter === 'all') return true;
                    if (currentOfficerFilter === 'special') return isSpecial;
                    return filterTag === currentOfficerFilter;
                }
            });
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: จัดการตัวกรองสถานะเล่ม (Filter Handler)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผู้ใช้เลือกตัวเลือกจาก Dropdown หรือคลิก Stat Card
    | • ทำงาน: อัปเดตตัวแปร currentOfficerFilter และซิงค์ค่า Dropdown
    | • ทำงานต่อ: สั่งให้ officerSearch trigger เพื่อกรองการ์ดโครงงานทันที
    */
    $('#selectOfficerFilterStatus').on('change', function () {
        currentOfficerFilter = $(this).val();
        if (officerSearch) {
            officerSearch.trigger();
        } else {
            filterProjectsFallback(currentOfficerFilter);
        }
    });

    function filterProjects(filterType, btn) {
        currentOfficerFilter = filterType;
        const $sel = $('#selectOfficerFilterStatus');
        if ($sel.length && $sel.val() !== filterType) {
            $sel.val(filterType);
            if (window.syncCustomSelect) window.syncCustomSelect('#selectOfficerFilterStatus');
        }
        if (officerSearch) {
            officerSearch.trigger();
        } else {
            filterProjectsFallback(filterType);
        }
    }

    function filterProjectsFallback(filterType) {
        document.querySelectorAll('.project-card-item').forEach(card => {
            const tag = card.getAttribute('data-filter');
            const isSpecial = card.getAttribute('data-special') === 'yes';

            if (filterType === 'all') {
                card.style.display = 'block';
            } else if (filterType === 'special') {
                card.style.display = isSpecial ? 'block' : 'none';
            } else if (tag === filterType) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function clearOfficerSearch() {
        const inp = document.getElementById('inputOfficerProjectSearch');
        if (inp) {
            inp.value = '';
            inp.dispatchEvent(new Event('input'));
        }
    }
</script>
