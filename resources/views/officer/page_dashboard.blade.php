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
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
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

    /* การ์ดรายการโครงงานย่อย (3 กล่องต่อแถว บนเดสก์ท็อป) */
    .project-item-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.2rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.2s ease;
    }
    .project-item-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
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

    /* รูปโปรไฟล์นักศึกษาขนาดเล็ก */
    .student-avatar-mini {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
    }
    .student-avatar-fallback {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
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
                {{-- กล่องพิมพ์คำค้นหาพร้อมปุ่มล้างคำค้นหา (x) สไตล์เดียวกับ Dashboard อาจารย์ --}}
                <div class="position-relative" style="width: 260px; max-width: 100%;">
                    <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 14px; font-size: 13px;"></i>
                    <input type="text" id="inputOfficerProjectSearch" class="form-control form-control-sm ps-5 pe-4 rounded-3 shadow-none bg-white"
                           placeholder="พิมพ์คำค้นหา..." style="height: 38px; font-size: 13px; border-color: #cbd5e1;">
                    <button type="button" id="btnClearOfficerSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-3 d-none"
                            style="border: none; text-decoration: none;" title="ล้างคำค้นหา" onclick="clearOfficerSearch()">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>

                {{-- Checkbox สลับเปิด/ปิดไฮไลต์คำค้นหา --}}
                <label for="checkHighlightOfficerSearch" class="d-flex align-items-center gap-2 user-select-none bg-white border px-3 rounded-3 shadow-sm mb-0 text-nowrap"
                       style="border-color: #cbd5e1 !important; height: 38px; cursor: pointer;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                    <span class="small text-secondary fw-medium" style="font-size: 12.5px;">ไฮไลต์คำค้นหา</span>
                    <input class="form-check-input mt-0" type="checkbox" id="checkHighlightOfficerSearch" style="cursor: pointer; width: 1.15em; height: 1.15em;">
                </label>
            </div>
            
            {{-- แถบแท็บตัวกรองสถานะเล่มเอกสาร เหมือนกับของอาจารย์ --}}
            <div class="d-flex gap-2 flex-wrap w-100 pt-2 border-top">
                <button type="button" class="filter-btn active" data-filter="all" onclick="filterProjects('all', this)">
                    ทั้งหมด ({{ $countTotal }})
                </button>
                <button type="button" class="filter-btn" data-filter="waiting" onclick="filterProjects('waiting', this)">
                    ⏳ รอตรวจ ({{ $countWaiting }})
                </button>
                @if(empty($isCoopOfficer))
                    <button type="button" class="filter-btn" data-filter="passed_50" onclick="filterProjects('passed_50', this)">
                        ✓ ผ่านสอบ 50 แล้ว ({{ $countPassed50 }})
                    </button>
                @endif
                <button type="button" class="filter-btn" data-filter="special" onclick="filterProjects('special', this)">
                    ⭐ ที่ปรึกษาพิเศษ ({{ $countSpecial }})
                </button>
            </div>
        </div>

        <div class="officer-card-body p-3 p-md-4">
            @if($projects->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-folder-minus text-muted mb-3" style="font-size: 48px;"></i>
                    <h6 class="fw-bold text-dark">ไม่พบข้อมูลโครงงานในความรับผิดชอบ</h6>
                    <p class="text-muted small mb-0">ระบบจะแสดงเฉพาะโครงงานประเภท{{ $dutyLabel }}ที่ท่านรับผิดชอบ</p>
                </div>
            @else
                {{-- ตารางกริดการ์ดโครงงาน 3 กล่องต่อแถว --}}
                <div class="row g-3" id="projectsGrid">
                    @foreach($projects as $p)
                        @php
                            $stProject = $p->status_project;
                            $doc = $p->document;
                            $isWaiting = ($p->review_filter_status === 'waiting');
                            $isSuccess = ($p->review_filter_status === 'success');
                            $isCoop = ($p->type === 'coop');
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 project-card-item" data-filter="{{ $p->review_filter_status ?? 'none' }}" data-special="{{ !empty($p->is_special_advisor) ? 'yes' : 'no' }}">
                            <div class="project-item-card">
                                <div>
                                    {{-- ส่วนหัวการ์ด: ป้ายประเภท + ป้ายขั้นตอนโครงการ --}}
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                        <span class="badge bg-light text-secondary border" style="font-size: 11px;">
                                            ปี {{ $p->project_year }} • {{ $isCoop ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                        </span>

                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            @if($stProject === 'passed_50')
                                                <span class="badge bg-info-subtle text-info border border-info" style="font-size: 11px;">
                                                    <i class="fas fa-check-circle"></i> ผ่านสอบ 50 แล้ว
                                                </span>
                                            @elseif($stProject === 'success')
                                                <span class="badge bg-success-subtle text-success border border-success" style="font-size: 11px;">
                                                    <i class="fas fa-award"></i> ผ่านโครงงานแล้ว
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- ชื่อโครงงาน --}}
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px; line-height: 1.4;">
                                        {{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}
                                    </h6>
                                    <p class="text-muted small mb-3" style="font-size: 12px; line-height: 1.3;">
                                        {{ $p->title_en ?: '-' }}
                                    </p>

                                    {{-- ข้อมูลสถานะเล่มเอกสารล่าสุด (สไตล์เดียวกับหน้าแดชบอร์ดอาจารย์) --}}
                                    <div class="p-2.5 rounded mb-3" style="background: {{ $isWaiting ? '#fffdf0' : '#f8fafc' }}; border: 1px solid {{ $isWaiting ? '#fef08a' : '#f1f5f9' }};">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
                                            <small class="text-muted" style="font-size: 11.5px;">สถานะเล่ม:</small>
                                            @if(empty($doc))
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                                    <i class="fas fa-file-excel me-1"></i> ยังไม่ได้สร้างเอกสาร
                                                </span>
                                            @elseif($isWaiting)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-1 rounded-pill" style="font-size: 11.5px;" title="อาจารย์อนุมัติครบแล้ว ส่งต่อให้เจ้าหน้าที่ตรวจ">
                                                    <i class="fas fa-clock me-1"></i> รอคุณตรวจ (อาจารย์อนุมัติ {{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }} แล้ว)
                                                </span>
                                            @elseif($stProject === 'passed_50')
                                                <span class="badge bg-info-subtle text-info border border-info px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                                    <i class="fas fa-check-circle me-1"></i> ผ่านสอบ 50 แล้ว
                                                </span>
                                            @elseif($isSuccess)
                                                <span class="badge bg-success-subtle text-success border border-success px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                                    <i class="fas fa-award me-1"></i> ผ่านเล่มสมบูรณ์แล้ว
                                                </span>
                                            @elseif($doc->status === 'submitted')
                                                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                                    <i class="fas fa-hourglass-start me-1"></i> รออาจารย์ที่ปรึกษาตรวจ ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                                    <i class="fas fa-pencil-alt me-1"></i> นักศึกษากำลังยกร่าง
                                                </span>
                                            @endif
                                        </div>

                                        {{-- บรรทัดแสดงวันเวลา --}}
                                        @if(!empty($p->submitted_at_formatted))
                                            <div class="mt-1.5 pt-1.5 border-top d-flex align-items-center justify-content-between" style="border-color: {{ $isWaiting ? '#fef08a' : '#e2e8f0' }} !important; font-size: 11px;">
                                                <span class="{{ $isWaiting ? 'text-warning-emphasis fw-medium' : 'text-muted' }}">
                                                    <i class="fas fa-paper-plane me-1 {{ $isWaiting ? 'text-warning' : 'text-secondary' }}"></i> ส่งตรวจเมื่อ:
                                                </span>
                                                <span class="{{ $isWaiting ? 'text-dark fw-semibold' : 'text-secondary' }}">{{ $p->submitted_at_formatted }}</span>
                                            </div>
                                        @elseif(!empty($doc) && !empty($doc->updated_at))
                                            @php
                                                $upTime = strtotime($doc->updated_at);
                                                $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
                                                $upStr = date('j', $upTime) . ' ' . $thaiMonths[(int)date('n', $upTime)] . ' ' . (date('Y', $upTime) + 543) . ' เวลา ' . date('H:i', $upTime) . ' น.';
                                            @endphp
                                            <div class="mt-1 pt-1 border-top d-flex align-items-center justify-content-between" style="border-color: #e2e8f0 !important; font-size: 11px;">
                                                <span class="text-muted">แก้ไขล่าสุด:</span>
                                                <span class="text-secondary">{{ $upStr }}</span>
                                            </div>
                                        @elseif(empty($doc))
                                            <div class="mt-1 pt-1 border-top d-flex align-items-center justify-content-between text-muted" style="border-color: #e2e8f0 !important; font-size: 11px;">
                                                <span>ความคืบหน้า:</span>
                                                <span><i class="fas fa-hourglass-start me-0.5 text-secondary"></i> รอนักศึกษาเริ่มจัดทำ</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- อาจารย์ที่ปรึกษาและกรรมการ --}}
                                    <div class="mb-3">
                                        <small class="text-muted d-block mb-1" style="font-size: 11.5px;">คณะกรรมการที่ปรึกษา:</small>
                                        <div class="d-flex flex-wrap gap-1" style="font-size: 11px;">
                                            <span class="badge bg-light text-dark border">
                                                <strong>ประธาน:</strong> {{ $p->president_name }}
                                            </span>
                                            @if(!empty($p->committee1_name) && $p->committee1_name !== '-')
                                                <span class="badge bg-light text-dark border">
                                                    <strong>กรรมการ:</strong> {{ $p->committee1_name }}
                                                </span>
                                            @endif
                                            @if(!empty($p->committee2_name) && $p->committee2_name !== '-')
                                                <span class="badge bg-light text-dark border">
                                                    <strong>กรรมการ:</strong> {{ $p->committee2_name }}
                                                </span>
                                            @endif
                                            @if(!empty($p->special_advisors) && count($p->special_advisors) > 0)
                                                @foreach($p->special_advisors as $specAdvisorName)
                                                    <span class="badge bg-light text-dark border">
                                                        <strong>ที่ปรึกษาพิเศษ:</strong> {{ $specAdvisorName }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- รายชื่อสมาชิกนักศึกษาในกลุ่ม --}}
                                    <div class="mb-3">
                                        <small class="text-muted d-block mb-1" style="font-size: 11.5px;">สมาชิกกลุ่ม ({{ $p->members->count() }} คน):</small>
                                        <div class="d-flex flex-column gap-1">
                                            @forelse($p->members as $m)
                                                <div class="d-flex align-items-center gap-2">
                                                    @if(!empty($m->profile_picture))
                                                        <img src="{{ asset($m->profile_picture) }}" class="student-avatar-mini" alt="avatar">
                                                    @else
                                                        <div class="student-avatar-fallback">
                                                            {{ mb_substr($m->name, 0, 1) }}
                                                        </div>
                                                    @endif
                                                    <div class="text-truncate" style="font-size: 12.5px;">
                                                        <span class="text-dark">{{ $m->name }}</span>
                                                        <span class="text-muted small">({{ $m->student_id }})</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <small class="text-muted">ยังไม่มีข้อมูลสมาชิก</small>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                {{-- ส่วนล่างการ์ด: ปุ่มเปิดตรวจเล่มเอกสาร --}}
                                <div class="pt-3 border-top">
                                    @if(empty($doc))
                                        <button type="button" class="btn btn-sm btn-light border text-muted w-100 rounded-pill fw-medium" style="font-size: 12.5px;" disabled>
                                            <i class="fas fa-file-excel me-1 text-secondary"></i> ยังไม่ได้สร้างเอกสาร
                                        </button>
                                    @elseif($isWaiting)
                                        <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-primary w-100 rounded-pill fw-medium shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="fas fa-edit me-1"></i> ตรวจเล่มเอกสาร
                                        </a>
                                    @elseif($stProject === 'passed_50')
                                        <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-info w-100 rounded-pill fw-medium d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="fas fa-eye me-1"></i> ดูเล่ม (ผ่านสอบ 50 แล้ว)
                                        </a>
                                    @elseif($isSuccess)
                                        <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-success w-100 rounded-pill fw-medium d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="fas fa-award me-1"></i> ดูเล่มที่ผ่านสมบูรณ์แล้ว
                                        </a>
                                    @else
                                        <a href="{{ route('officer.collabora', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-secondary w-100 rounded-pill fw-medium d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="fas fa-file-word me-1"></i> เปิดดูเอกสาร
                                        </a>
                                    @endif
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
    | บล็อกที่ 2: ปุ่มกรองสถานะเล่ม (Filter Handler) สไตล์เดียวกับ Dashboard อาจารย์
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผู้ใช้คลิกปุ่มแท็บตัวกรอง (ทั้งหมด / ⏳ รอตรวจ / ⭐ ที่ปรึกษาพิเศษ / 📘 ผ่านสอบ 50% / ✓ ผ่านโครงงานแล้ว) หรือคลิก Stat Card
    | • ทำงาน: สลับคลาส active ของปุ่ม และอัปเดตตัวแปร currentOfficerFilter
    | • ทำงานต่อ: สั่งให้ SearchBox trigger การค้นหาและกรองการ์ดซ้ำทันที
    */
    function filterProjects(filterType, btn) {
        currentOfficerFilter = filterType;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        if (btn) {
            btn.classList.add('active');
        } else {
            const targetBtn = document.querySelector(`.filter-btn[data-filter="${filterType}"]`);
            if (targetBtn) targetBtn.classList.add('active');
        }
        if (officerSearch) {
            officerSearch.trigger();
        } else {
            // Fallback กรณี searchbox.js ยังไม่พร้อม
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
    }

    function clearOfficerSearch() {
        const inp = document.getElementById('inputOfficerProjectSearch');
        if (inp) {
            inp.value = '';
            inp.dispatchEvent(new Event('input'));
        }
    }
</script>
