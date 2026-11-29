{{-- 
    หน้าหลัก Dashboard อาจารย์ (Teacher Dashboard)
    แสดงภาพรวมโครงงานที่ยังไม่เสร็จ (Ongoing) ที่อาจารย์รับผิดชอบ
    แยกตามบทบาท ประธานที่ปรึกษา / กรรมการสอบ พร้อมคิวเอกสารที่ส่งตรวจ
--}}

<style>
    /* สไตล์การ์ดภาพรวมสถิติ (Stat Cards) */
    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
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

    /* การ์ดทั่วไปในแดชบอร์ดอาจารย์ */
    .teacher-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    .teacher-card-header {
        padding: 1.25rem 1.25rem 0 1.25rem;
        border-bottom: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        background: #ffffff;
    }
    .teacher-card-title {
        font-size: 15.5px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* แอนิเมชันยกการ์ดขึ้นเมื่อชี้ (Hover Lift Effect) สไตล์เดียวกับ page_project_archive.blade.php */
    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .hover-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08) !important;
    }

    /* ตัดข้อความยาวเกิน (Line Clamp) เพื่อให้การ์ดสูงเท่ากันเป็นระเบียบ */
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

    /* ป้ายสถานะเอกสารเล่ม (Badge/Pills) สไตล์เดียวกับ page_collabora.blade.php */
    .doc-pill-none {
        background-color: #f8fafc;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    /* ปุ่มตัวกรองบทบาทและสถานะเล่ม (Filter Buttons) */
    .filter-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        padding: 5px 14px;
        border-radius: 20px;
        transition: all 0.2s ease;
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

    /* รูปโปรไฟล์นักศึกษาขนาดเล็ก (28px สไตล์เดียวกับ archive) */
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

    /* กล่องค้นหาแบบรวมชิ้นเดียว (Unified Search Box) พร้อมเส้นขอบเรืองแสงเมื่อคลิกพิมพ์ */
    .unified-search-box:focus-within {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
    }
</style>

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- แบนเนอร์ทักทายด้านบน พร้อมตัวเลือกกรองตามอาจารย์สำหรับ Admin --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-medium" style="font-size: 12px;">
                    <i class="fas fa-tasks me-1"></i> ระบบจัดการโครงงานส่วนกลาง (Admin)
                </span>
                <h4 class="fw-bold text-dark mb-0">
                    จัดการโครงงานอาจารย์และเจ้าหน้าที่
                </h4>
            </div>
            <p class="text-muted small mb-0">
                ยินดีต้อนรับ, <strong class="text-dark">{{ session('name') ?? 'ผู้ดูแลระบบ' }}</strong> 
                @if(!empty($selectedTeacher))
                    • กำลังดูเฉพาะโครงงานของ: <strong class="text-primary">{{ $selectedTeacher->name }}</strong>
                @else
                    • ติดตามความคืบหน้าโครงงานและตรวจเล่มเอกสารของอาจารย์ทุกคนในระบบ
                @endif
            </p>
        </div>
        @php
            $activeYears = collect($projects ?? [])->pluck('project_year')->filter()->unique()->sort()->values();
            $yearDisplay = $activeYears->isNotEmpty() ? $activeYears->implode(', ') : (date('Y') + 543);
        @endphp
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm" style="font-size: 12.5px;" title="ปีการศึกษา">
                <i class="fas fa-graduation-cap me-1 text-primary"></i> 
                ปีการศึกษา {{ $yearDisplay }}
            </span>
        </div>
    </div>

    {{-- การ์ดสรุปสถิติภาพรวม 5 กล่อง (Stat Cards Grid - สำหรับแสดงผลตัวเลขภาพรวม) --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมดที่กำลังดำเนินการ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">โครงงานที่ดูแล (ยังไม่เสร็จ)</span>
                    <h3 class="fw-bold text-dark mb-0">{{ $totalOngoing }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                    <i class="fas fa-layer-group"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 2: บทบาทประธานที่ปรึกษา --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">เป็นประธานที่ปรึกษา</span>
                    <h3 class="fw-bold text-primary mb-0">{{ $presidentCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                    <i class="fas fa-crown"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 3: บทบาทกรรมการสอบ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">เป็นกรรมการสอบ</span>
                    <h3 class="fw-bold text-secondary mb-0">{{ $committeeCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(100, 116, 139, 0.12); color: #475569;">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 4: บทบาทที่ปรึกษาพิเศษ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">ที่ปรึกษาพิเศษ</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ $specialCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(100, 116, 139, 0.1); color: #64748b;">
                    <i class="fas fa-user-friends"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 5: เล่มเอกสารที่รอตรวจ --}}
        <div class="col">
            <div class="stat-card" style="{{ $waitingMyReviewCount > 0 ? 'border-color: #fde68a; background: #fffdf5;' : '' }}">
                <div>
                    <span class="text-muted d-block small mb-1">เล่มที่รอคุณตรวจ</span>
                    <h3 class="fw-bold mb-0 {{ $waitingMyReviewCount > 0 ? 'text-warning' : 'text-dark' }}">
                        {{ $waitingMyReviewCount }}
                    </h3>
                </div>
                <div class="stat-icon-wrap" style="background: {{ $waitingMyReviewCount > 0 ? 'rgba(245, 158, 11, 0.15)' : 'rgba(37, 99, 235, 0.1)' }}; color: {{ $waitingMyReviewCount > 0 ? '#d97706' : '#2563eb' }};">
                    <i class="fas fa-file-signature"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- ส่วนรายการโครงงานที่กำลังดำเนินการทั้งหมด (Ongoing Projects) --}}
    <div class="teacher-card">
        <div class="teacher-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="teacher-card-title">
                <i class="fas fa-folder-open text-primary"></i>
                <span>โครงงานที่ยังไม่เสร็จสิ้น ({{ $totalOngoing }} กลุ่ม)</span>
            </div>
            <div class="d-flex align-items-center flex-wrap ms-auto" style="gap: 6px !important;">
                {{-- [บล็อกตัวกรอง 0: ตัวเลือกอาจารย์สำหรับ Admin แบบ Smooth Select] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-info" title="เลือกอาจารย์ที่ปรึกษา">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </span>
                    <select id="selectTeacherSubmit" class="custom-select-smooth" title="เลือกอาจารย์" style="max-width: 150px; text-overflow: ellipsis;" onchange="window.location.href = this.value ? ('{{ route('admin.projects.index') }}?teacher_id=' + this.value) : '{{ route('admin.projects.index') }}'">
                        <option value="">อาจารย์ทุกคน</option>
                        @if(!empty($teachers))
                            @foreach($teachers as $t)
                                @php /** @var object $t */ @endphp
                                <option value="{{ data_get($t, 'id') }}" {{ (!empty($selectedTeacherId) && $selectedTeacherId == data_get($t, 'id')) ? 'selected' : '' }}>
                                    {{ data_get($t, 'name') }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 1: ประเภทวิชา สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-success" title="ประเภทวิชา">
                        <i class="fas fa-layer-group"></i>
                    </span>
                    <select id="selectInfoProjectType" class="custom-select-smooth" title="เลือกประเภทวิชา" style="max-width: 145px; text-overflow: ellipsis;">
                        <option value="all">ทุกประเภทโครงงาน ({{ $totalOngoing }} กลุ่ม)</option>
                        <option value="project">โครงงาน 498 ({{ $normalProjectCount ?? 0 }} กลุ่ม)</option>
                        <option value="coop">สหกิจศึกษา 497 ({{ $coopCount ?? 0 }} กลุ่ม)</option>
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 2: สถานะการตรวจเล่ม สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-warning" title="สถานะการตรวจเล่ม">
                        <i class="fas fa-tasks"></i>
                    </span>
                    <select id="selectInfoProjectStatus" class="custom-select-smooth" title="เลือกสถานะการตรวจเล่ม" style="max-width: 140px; text-overflow: ellipsis;">
                        <option value="all">ทุกสถานะการตรวจ</option>
                        <option value="waiting">⏳ รอตรวจ ({{ $waitingMyReviewCount }})</option>
                        <option value="approved">✓ ตรวจแล้ว ({{ $reviewedByMeCount }})</option>
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 3: บทบาท/ที่ปรึกษา สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-primary" title="บทบาทอาจารย์ที่ปรึกษา/กรรมการ">
                        <i class="fas fa-user-tie"></i>
                    </span>
                    <select id="selectInfoProjectRole" class="custom-select-smooth" title="เลือกบทบาทอาจารย์" style="max-width: 130px; text-overflow: ellipsis;">
                        <option value="all">ทุกบทบาทอาจารย์</option>
                        <option value="president">👑 ประธานที่ปรึกษา ({{ $presidentCount }})</option>
                        <option value="committee">👥 กรรมการ ({{ $committeeCount }})</option>
                        <option value="special">ที่ปรึกษาพิเศษ ({{ $specialCount }})</option>
                    </select>
                </div>

                {{--
                |--------------------------------------------------------------------------
                | [บล็อก: กล่องค้นหาและสลับไฮไลต์คำค้นหาแบบรวมชิ้นเดียว (Unified Search & Highlight Bar)]
                |--------------------------------------------------------------------------
                | • ทำงานก่อน: ตัวกรองประเภทวิชา, สถานะเล่ม และบทบาทอาจารย์โหลดเสร็จ
                | • ทำงาน: รับคำค้นหา แสดงปุ่มล้าง (x) เมื่อพิมพ์ และมีสวิตช์ไฮไลต์ฝังในกรอบเดียวกัน
                | • ทำงานต่อ: ส่งค่าให้ searchbox.js กรองการ์ดโครงงานและไฮไลต์คำค้นหา Real-Time
                --}}
                <div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm"
                     style="height: 38px; border-color: #cbd5e1 !important; width: 205px; max-width: 100%; transition: border-color 0.2s, box-shadow 0.2s;">
                    {{-- ฝั่งซ้าย: ไอคอนค้นหา + ช่องพิมพ์คำค้นหา + ปุ่มล้างคำ (x) --}}
                    <div class="position-relative flex-grow-1 h-100 d-flex align-items-center">
                        <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 10px; font-size: 12px;"></i>
                        <input type="text" id="inputTeacherProjectSearch" class="form-control form-control-sm border-0 shadow-none bg-transparent ps-4 pe-3 h-100"
                               placeholder="พิมพ์คำค้นหา..." style="font-size: 12px; padding-left: 27px !important;">
                        <button type="button" id="btnClearTeacherSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-1.5 d-none"
                                style="border: none; text-decoration: none; z-index: 4;" title="ล้างคำค้นหา" onclick="var el=document.getElementById('inputTeacherProjectSearch');if(el){el.value='';el.dispatchEvent(new Event('input'));}">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    {{-- เส้นคั่นแนวตั้งระหว่างช่องค้นหากับตัวเลือกไฮไลต์ --}}
                    <div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>

                    {{-- ฝั่งขวา: ป้ายและเช็กบ็อกซ์เปิด/ปิดไฮไลต์คำค้นหา พร้อมระยะห่างที่พอดี สบายตา --}}
                    <label for="checkHighlightTeacherSearch" class="d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100"
                           style="cursor: pointer; padding-left: 7px; padding-right: 7px; gap: 5px; border-top-right-radius: 0.5rem; border-bottom-right-radius: 0.5rem;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                        <span class="text-secondary fw-medium" style="font-size: 11.5px;">ไฮไลต์</span>
                        <input class="form-check-input mt-0" type="checkbox" id="checkHighlightTeacherSearch" style="cursor: pointer; width: 1.05em; height: 1.05em;">
                    </label>
                </div>
            </div>
        </div>

        <div class="teacher-card-body pt-3 pb-4 px-3 px-md-4">
            @if($projects->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-folder-minus text-muted mb-3" style="font-size: 48px;"></i>
                    <h6 class="fw-bold text-dark">ยังไม่มีโครงงานที่กำลังดำเนินการในความดูแล</h6>
                    <p class="text-muted small mb-0">เมื่อได้รับการมอบหมายเป็นที่ปรึกษาหรือกรรมการ โครงงานจะแสดงที่นี่โดยอัตโนมัติ</p>
                </div>
            @else
                <div class="row g-3" id="projectsGrid">
                    @foreach($projects as $p)
                        @php
                            $isPresident = in_array('president', $p->teacher_roles);
                            $isCommittee = in_array('committee_1', $p->teacher_roles) || in_array('committee_2', $p->teacher_roles);
                            $isSpecial = !empty($p->is_special);
                            $rolesString = implode(' ', $p->teacher_roles);
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 project-card-item" data-category="{{ $rolesString }}" data-review="{{ $p->review_filter_status ?? 'none' }}" data-type="{{ $p->type === 'coop' ? 'coop' : 'project' }}">
                            {{--
                            |--------------------------------------------------------------------------
                            | [บล็อก: การ์ดโครงงานสไตล์โมเดิร์น (Modern Project Card)]
                            |--------------------------------------------------------------------------
                            | • ทำงานก่อน: วนลูป $projects และตรวจสอบบทบาทอาจารย์ในกลุ่ม
                            | • ทำงาน: แสดงข้อมูลโครงงาน ป้ายปี/บทบาท กล่องสถานะ รายชื่ออาจารย์ และสมาชิกนักศึกษา
                            | • ทำงานต่อ: ปุ่มกดตรวจเล่ม/เปิดดูเล่มเอกสารตามสถานะของกลุ่ม
                            --}}
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column" style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายบทบาทของอาจารย์ --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2.5">
                                        <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                            ปี {{ $p->project_year }} • {{ $p->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                        </span>

                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            @if($isPresident)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-crown me-0.5"></i> ประธานที่ปรึกษา
                                                </span>
                                            @endif
                                            @if($isCommittee)
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-user-check me-0.5"></i> กรรมการสอบ
                                                </span>
                                            @endif
                                            @if($isSpecial)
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

                                    {{-- ข้อมูลสถานะเล่มเอกสารล่าสุด --}}
                                    @php
                                        $revStatus = $p->review_filter_status ?? 'none';
                                        $isWaiting = ($revStatus === 'waiting');
                                        $isApproved = ($revStatus === 'approved');
                                        $doc = $p->document;
                                        $docStatus = $doc->status ?? 'none';
                                        $isDocSubmitted = in_array($docStatus, ['submitted', 'forwarded_to_officer']) || $isApproved;
                                    @endphp
                                    {{--
                                    |--------------------------------------------------------------------------
                                    | [บล็อก: กล่องแสดงสถานะเล่มเอกสารและวันเวลาส่งตรวจ/แก้ไขล่าสุด]
                                    |--------------------------------------------------------------------------
                                    | • ทำงานก่อน: ประมวลผลสถานะโครงงาน ($revStatus, $isWaiting, $isApproved)
                                    | • ทำงาน: แสดงกล่องข้อมูลขนาดกะทัดรัดพอดีสายตา แถวบนบอกสถานะเล่ม แถวล่างบอกวันเวลา
                                    | • ทำงานต่อ: นำทางไปยังปุ่มเปิดตรวจเล่มหรือจัดการโครงงานด้านล่าง
                                    --}}
                                    <div class="py-2 px-2.5 rounded-3 mb-3 shadow-2xs" style="background: {{ $isWaiting ? '#fffdf0' : ($isApproved ? '#f0fdf4' : '#f8fafc') }}; border: 1px solid {{ $isWaiting ? '#fef08a' : ($isApproved ? '#bbf7d0' : '#e2e8f0') }};">
                                        <!-- แถวบน: สถานะเล่มเอกสาร -->
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5 pb-1.5 border-bottom" style="border-color: {{ $isWaiting ? '#fef08a' : ($isApproved ? '#dcfce7' : '#e2e8f0') }} !important;">
                                            <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size: 11px;">
                                                <i class="fas fa-file-alt text-secondary"></i>
                                                <span class="fw-medium">สถานะเล่ม:</span>
                                            </div>
                                            @if(empty($doc))
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-file-excel me-1"></i> ยังไม่ได้สร้างเอกสาร
                                                </span>
                                            @elseif($isWaiting)
                                                @if(($p->current_version ?? 1) > 1 || !empty($p->was_requested_by_me))
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill" style="font-size: 11px;" title="นักศึกษาส่งตรวจเอกสารที่แก้ไขแล้ว (v{{ $p->current_version }})">
                                                        <i class="fas fa-redo me-1"></i> รอตรวจเอกสารที่แก้ไข (v{{ $p->current_version }})
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill" style="font-size: 11px;" title="อาจารย์ตรวจแล้ว {{ $p->teacher_approved_count ?? 0 }} จาก {{ $p->teacher_total_required ?? 0 }} ท่าน">
                                                        <i class="fas fa-clock me-1"></i> รอคุณตรวจ ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                    </span>
                                                @endif
                                            @elseif($isApproved)
                                                <span class="badge bg-success-subtle text-success border border-success px-2.5 py-0.5 rounded-pill" style="font-size: 11px;" title="คุณตรวจและอนุมัติแล้ว">
                                                    <i class="fas fa-check-circle me-1"></i> คุณตรวจแล้ว ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                </span>
                                            @elseif($doc->status === 'forwarded_to_officer')
                                                <span class="badge bg-info-subtle text-info border border-info px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                                                </span>
                                            @elseif(!empty($p->is_returned_by_officer))
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill" style="font-size: 11px;" title="เจ้าหน้าที่ส่งกลับไปให้นักศึกษาแก้ไขเล่ม (อาจารย์ไม่ต้องตรวจซ้ำ)">
                                                    <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ไข
                                                </span>
                                            @elseif(!empty($p->has_active_revision_request))
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-undo me-1"></i> ส่งกลับให้แก้ไข
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-pencil-alt me-1"></i> กำลังยกร่าง (ยังไม่ส่ง)
                                                </span>
                                            @endif
                                        </div>

                                        <!-- แถวล่าง: วันเวลาไทม์ไลน์ -->
                                        @if($isDocSubmitted && !empty($p->submitted_at_formatted))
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
                                                    // ตัดคำนำหน้าชื่อเพื่อดึงอักษรแรกของชื่อจริงมาแสดงเป็น Avatar สวยงาม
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

                                    {{-- ส่วนล่างการ์ด: ปุ่มเปิดตรวจเล่มเอกสารสำหรับ Admin --}}
                                    <div class="pt-2 border-top mt-auto">
                                        @if(empty($p->document))
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-light border text-muted w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;" title="คลิกเพื่อดูรายละเอียดกลุ่ม (นักศึกษายังไม่ได้สร้างไฟล์เอกสาร)">
                                                <i class="fas fa-file-excel me-1 text-secondary"></i> ยังไม่ได้สร้างเอกสาร
                                            </a>
                                        @elseif($isWaiting)
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-primary w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                                <i class="fas fa-file-word"></i>
                                                <span>ตรวจเล่มเอกสาร (Admin)</span>
                                            </a>
                                        @elseif(!empty($p->is_returned_by_officer) && !empty($p->has_current_teacher_approved))
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-outline-warning text-dark w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                                <i class="fas fa-user-shield me-1 text-primary"></i> เจ้าหน้าที่ส่งกลับไปแก้ (เปิดดูเล่ม)
                                            </a>
                                        @elseif($isApproved)
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-outline-success w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                                <i class="fas fa-check-circle me-1"></i> อาจารย์ตรวจแล้ว (เปิดดูเล่ม)
                                            </a>
                                        @elseif($p->document->status === 'forwarded_to_officer')
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-outline-info w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                                <i class="fas fa-eye me-1"></i> ดูเล่มที่ส่งต่อแล้ว
                                            </a>
                                        @else
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}" class="btn btn-sm btn-outline-secondary w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                                <i class="fas fa-file-word me-1"></i> เปิดดูเอกสารร่าง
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

{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>

<script>
    let currentInfoProjectType = 'all';
    let currentInfoProjectStatus = 'all';
    let currentInfoProjectRole = 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง (Universal Card Search & Highlight)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์ พร้อม Dropdown ประเภทวิชา, สถานะเล่ม และ บทบาทอาจารย์
    | • ทำงาน: ผูก input, ปุ่มล้าง และ checkbox ไฮไลต์ เข้ากับเมธอด filterCards
    | • ทำงานต่อ: กรองการ์ดโครงงานและไฮไลต์คำค้นหาอัตโนมัติร่วมกับตัวกรองทั้ง 3 ตัว
    */
    const teacherSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputTeacherProjectSearch',
        clearBtn: '#btnClearTeacherSearch',
        highlight: '#checkHighlightTeacherSearch',
        onSearch: function (query) {
            window.SearchBox.filterCards('#projectsGrid', '.project-card-item', query, {
                highlightToggle: '#checkHighlightTeacherSearch',
                extraFilter: function (card) {
                    const cat = card.getAttribute('data-category') || '';
                    const rev = card.getAttribute('data-review');
                    const pType = card.getAttribute('data-type') || 'project';

                    // 1. กรองตามประเภทวิชา (โครงงาน 498 / สหกิจ 497)
                    if (currentInfoProjectType === 'project' && pType === 'coop') return false;
                    if (currentInfoProjectType === 'coop' && pType !== 'coop') return false;

                    // 2. กรองตามสถานะการตรวจเล่ม (รอตรวจ / ตรวจแล้ว)
                    if (currentInfoProjectStatus === 'waiting' || currentInfoProjectStatus === 'approved') {
                        if (rev !== currentInfoProjectStatus) return false;
                    }

                    // 3. กรองตามบทบาทอาจารย์ที่ปรึกษา/กรรมการ (ประธาน / กรรมการ / ที่ปรึกษาพิเศษ)
                    if (currentInfoProjectRole === 'president' || currentInfoProjectRole === 'committee' || currentInfoProjectRole === 'special') {
                        const roles = cat.split(' ');
                        if (currentInfoProjectRole === 'committee') {
                            if (!roles.includes('committee_1') && !roles.includes('committee_2')) return false;
                        } else {
                            if (!roles.includes(currentInfoProjectRole)) return false;
                        }
                    }
                    return true;
                }
            });
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: ดักจับการเปลี่ยนแปลงของ Dropdowns ตัวกรอง
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผู้ใช้เลือกตัวเลือกใน Dropdown ตัวกรองประเภทวิชา, สถานะเล่ม หรือ บทบาทอาจารย์
    | • ทำงาน: อัปเดตตัวแปร currentInfoProjectType / currentInfoProjectStatus / currentInfoProjectRole
    | • ทำงานต่อ: สั่งให้ teacherSearch trigger เพื่อรีเฟรชการ์ดทันที
    */
    $(document).on('change', '#selectInfoProjectType', function () {
        currentInfoProjectType = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    $(document).on('change', '#selectInfoProjectStatus', function () {
        currentInfoProjectStatus = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    $(document).on('change', '#selectInfoProjectRole', function () {
        currentInfoProjectRole = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    // ฟังก์ชันรองรับกรณีมีการคลิกปุ่มหรือการ์ดสถิติ
    function filterProjects(filterType) {
        if (filterType === 'project' || filterType === 'coop') {
            $('#selectInfoProjectType').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectType');
        } else if (filterType === 'waiting' || filterType === 'approved') {
            $('#selectInfoProjectStatus').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectStatus');
        } else if (filterType === 'president' || filterType === 'committee' || filterType === 'special') {
            $('#selectInfoProjectRole').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectRole');
        } else if (filterType === 'all') {
            $('#selectInfoProjectType').val('all').trigger('change');
            $('#selectInfoProjectStatus').val('all').trigger('change');
            $('#selectInfoProjectRole').val('all').trigger('change');
            if (window.syncCustomSelect) {
                window.syncCustomSelect('#selectInfoProjectType');
                window.syncCustomSelect('#selectInfoProjectStatus');
                window.syncCustomSelect('#selectInfoProjectRole');
            }
        }
    }
</script>