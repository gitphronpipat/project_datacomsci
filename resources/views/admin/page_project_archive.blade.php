{{-- 
|--------------------------------------------------------------------------
| หน้าคลังโครงงานทั้งหมดในระบบสำหรับผู้ดูแลระบบ (Admin Project Archive)
|--------------------------------------------------------------------------
| • ก่อนหน้า: เรียกผ่าน Controller ฝั่ง Admin (เช่น AdminProjectarchivecontroller@index)
| • การทำงาน: แสดงคลังรวบรวมโครงงานทั้งหมดในระบบ (ทั้งโครงงานทั่วไปและสหกิจศึกษา)
|   มีฟิลเตอร์เลือกกรองตามอาจารย์ที่ปรึกษา, ตัวเลือกปีการศึกษา, ตัวกรองประเภท และกล่องค้นหาแบบ Real-Time
| • ถัดไป: ลิงก์ไปยังหน้าตรวจ/ดูเอกสารเล่มโครงงานของ Admin (/pc-csmju/admin/projects/document?id=...)
--}}

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- แบนเนอร์ทักทายและหัวข้อคลังโครงงานด้านบน --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-medium" style="font-size: 12px;">
                    <i class="fas fa-archive me-1"></i> คลังโครงงานส่วนกลาง
                </span>
                <h4 class="fw-bold text-dark mb-0">
                    คลังโครงงานทั้งหมดในระบบ
                </h4>
            </div>
            <p class="text-muted small mb-0">
                ยินดีต้อนรับ, <strong class="text-dark">{{ $admin->name ?? session('name') ?? 'ผู้ดูแลระบบ (Admin)' }}</strong> 
                • ศูนย์รวบรวมและสืบค้นโครงงานคอมพิวเตอร์ทั้งหมด สามารถเลือกดูโครงงานตามอาจารย์ที่ปรึกษาและปีการศึกษาได้
            </p>
        </div>
    </div>

    @php
        // คำนวณตัวเลขสถิติเบื้องต้น
        $allProjectsList = collect($projects ?? []);
        $totalProjectsCount = $allProjectsList->count();
        $normalCount = $allProjectsList->where('type', '!=', 'coop')->count();
        $coopCount = $allProjectsList->where('type', 'coop')->count();
        $publishCount = $allProjectsList->where('status_project', 'publish')->count();
        $successCount = $allProjectsList->where('status_project', '!=', 'publish')->count();
        
        $totalStudentsCalculated = 0;
        foreach ($allProjectsList as $pj) {
            $totalStudentsCalculated += count($pj->members ?? []);
        }
        $studentsDisplayCount = $totalStudents ?? $totalStudentsCalculated;
    @endphp

    {{-- การ์ดสรุปสถิติภาพรวม 4 กล่อง (Stat Cards Grid - สำหรับแสดงผลตัวเลขภาพรวม) --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมดในระบบ (ตามตัวกรองปัจจุบัน) --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">
                        โครงงานทั้งหมด 
                        @if(($selectedYear ?? '') === 'all')
                            (ทุกชั้นปี)
                        @else
                            (ปี {{ $selectedYear }})
                        @endif
                    </span>
                    <h3 class="fw-bold text-dark mb-0" id="statTotalProjects">{{ $totalProjectsCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                    <i class="fas fa-folder-open"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 2: โครงงานทั่วไป --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">โครงงานทั่วไป (Project)</span>
                    <h3 class="fw-bold text-primary mb-0" id="statNormalProjects">{{ $normalCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                    <i class="fas fa-graduation-cap"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 3: สหกิจศึกษา --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">สหกิจศึกษา (Coop)</span>
                    <h3 class="fw-bold text-teal mb-0" id="statCoopProjects" style="color: #0d9488;">{{ $coopCount }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(13, 148, 136, 0.12); color: #0d9488;">
                    <i class="fas fa-building"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 4: นักศึกษาทั้งหมดในโครงงาน --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">นักศึกษาในโครงงาน</span>
                    <h3 class="fw-bold text-indigo mb-0" id="statTotalStudents" style="color: #6366f1;">
                        {{ $studentsDisplayCount }} <span style="font-size: 14px; font-weight: normal; color: #64748b;">คน</span>
                    </h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- คอนเทนเนอร์รายการโครงงาน พร้อมแถบเครื่องมือ (เลือกอาจารย์ + เลือกปี + กล่องค้นหา + ตัวกรอง) --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">

            {{-- แถวบน: หัวข้อ + ตัวเลือกอาจารย์ + ตัวเลือกปีการศึกษา + กล่องค้นหา + ไฮไลต์คำค้นหา --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-layer-group text-primary" style="font-size: 18px;"></i>
                    <h6 class="fw-bold text-dark mb-0" style="font-size: 15px;">
                        รายการโครงงานในระบบ (<span id="displayFilteredCount">{{ $totalProjectsCount }}</span> โครงงาน)
                    </h6>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                    {{-- 1. ตัวเลือกกรองตามอาจารย์ที่ปรึกษา (Advisor Filter) --}}
                    <div class="d-flex align-items-center gap-1.5 bg-white border px-3 py-1 rounded-pill shadow-sm" style="height: 38px; border-color: #cbd5e1 !important;">
                        <label for="selectAdvisorFilter" class="small text-muted text-nowrap fw-medium mb-0" style="font-size: 12px;">
                            <i class="fas fa-chalkboard-teacher text-primary me-1"></i>อาจารย์:
                        </label>
                        <select id="selectAdvisorFilter" class="form-select form-select-sm border-0 bg-transparent text-dark fw-medium shadow-none py-0 ps-1 pe-4" style="font-size: 12.5px; cursor: pointer; max-width: 210px;" onchange="applyAdvisorFilter(this.value)">
                            <option value="">-- อาจารย์ทุกคน (ภาพรวมทั้งหมด) --</option>
                            @if(!empty($teachers))
                                @foreach($teachers as $t)
                                    @php /** @var object $t */ @endphp
                                    <option value="{{ data_get($t, 'id') }}" {{ (!empty($selectedTeacherId) && $selectedTeacherId == data_get($t, 'id')) ? 'selected' : '' }}>
                                        {{ data_get($t, 'name') }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <button type="button" id="btnClearAdvisorFilter" class="btn btn-link text-muted p-0 pe-1 {{ empty($selectedTeacherId) ? 'd-none' : '' }}" title="ล้างการเลือกอาจารย์" onclick="clearAdvisorFilter()">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    {{-- 2. ตัวเลือกปีการศึกษา Custom Smooth Dropdown --}}
                    <div class="dropdown custom-smooth-dropdown">
                        <button class="btn btn-sm btn-white border shadow-sm rounded-pill px-3 py-1.5 d-flex align-items-center gap-2 dropdown-toggle" type="button" id="yearDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 12.5px; background: #ffffff; height: 38px; border-color: #cbd5e1 !important;">
                            @if(($selectedYear ?? '') === 'all')
                                <i class="fas fa-layer-group text-primary"></i>
                                <span class="fw-medium text-dark">ทุกปีการศึกษา</span>
                            @elseif(($selectedYear ?? '') == ($latestYear ?? ''))
                                <i class="fas fa-graduation-cap text-success"></i>
                                <span class="fw-medium text-dark">ปีการศึกษา {{ $latestYear }}</span>
                                <span class="badge bg-success text-white rounded-pill ms-0.5" style="font-size: 9.5px;">ล่าสุด</span>
                            @else
                                <i class="fas fa-calendar-alt text-primary"></i>
                                <span class="fw-medium text-dark">ปีการศึกษา {{ $selectedYear }}</span>
                            @endif
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-1 smooth-menu" aria-labelledby="yearDropdownBtn" style="min-width: 240px; z-index: 1050;">
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ ($selectedYear ?? '') === 'all' ? 'active bg-primary-subtle text-primary fw-bold' : '' }}" href="javascript:void(0)" onclick="changeYearFilter('all')">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-layer-group text-primary"></i>
                                        <span>ทุกปีการศึกษา (ทุกชั้นปี)</span>
                                    </div>
                                    <span class="badge bg-light text-secondary border rounded-pill">{{ $allProjectsCount ?? $totalProjectsCount }}</span>
                                </a>
                            </li>
                            @if(!empty($latestYear) && $latestYear !== 'all')
                                <li>
                                    <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ ($selectedYear ?? '') == $latestYear ? 'active bg-success-subtle text-success-emphasis fw-bold' : '' }}" href="javascript:void(0)" onclick="changeYearFilter('{{ $latestYear }}')">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fas fa-graduation-cap text-success"></i>
                                            <span>ปีการศึกษา {{ $latestYear }}</span>
                                            <span class="badge bg-success text-white rounded-pill" style="font-size: 9px;">ล่าสุด</span>
                                        </div>
                                        <span class="badge bg-light text-secondary border rounded-pill">{{ $yearCounts[(string)$latestYear] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endif
                            @if(!empty($otherYears))
                                <li><hr class="dropdown-divider my-1.5 opacity-50"></li>
                                <li class="dropdown-header text-muted small fw-semibold px-3 py-1" style="font-size: 11px;">
                                    ปีการศึกษาย้อนหลัง
                                </li>
                                @foreach($otherYears as $oy)
                                    <li>
                                        <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ ($selectedYear ?? '') == $oy ? 'active bg-primary-subtle text-primary fw-bold' : '' }}" href="javascript:void(0)" onclick="changeYearFilter('{{ $oy }}')">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="fas fa-calendar-alt text-muted"></i>
                                                <span>ปีการศึกษา {{ $oy }}</span>
                                            </div>
                                            <span class="badge bg-light text-secondary border rounded-pill">{{ $yearCounts[(string)$oy] ?? 0 }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    {{-- 3. กล่องค้นหา Universal SearchBox --}}
                    <div class="position-relative" style="width: 240px; max-width: 100%;">
                        <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 14px; font-size: 13px;"></i>
                        <input type="text" id="inputArchiveSearch" class="form-control form-control-sm ps-5 pe-4 rounded-pill shadow-none bg-white"
                               placeholder="พิมพ์ค้นหาโครงงาน / นักศึกษา / อ...." style="height: 38px; font-size: 12.5px; border-color: #cbd5e1;">
                        <button type="button" id="btnClearArchiveSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-3 d-none"
                                style="border: none; text-decoration: none;" title="ล้างคำค้นหา" onclick="clearArchiveSearch()">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    {{-- 4. Checkbox สลับเปิด/ปิดไฮไลต์คำค้นหา --}}
                    <label for="checkHighlightArchiveSearch" class="d-flex align-items-center gap-2 user-select-none bg-white border px-3 rounded-pill shadow-sm mb-0 text-nowrap"
                           style="border-color: #cbd5e1 !important; height: 38px; cursor: pointer;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                        <span class="small text-secondary fw-medium" style="font-size: 12px;">ไฮไลต์คำ</span>
                        <input class="form-check-input mt-0" type="checkbox" id="checkHighlightArchiveSearch" style="cursor: pointer; width: 1.1em; height: 1.1em;">
                    </label>
                </div>
            </div>

            {{-- แถวล่าง: ปุ่มตัวกรองประเภทโครงงานและสถานะ พร้อมแถบแบ่งหน้าย่อไว้บนขวา (Compact Pagination) --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="filter-btn-group" id="typeFilterButtons">
                    <button type="button" class="filter-btn active" data-type-filter="all" onclick="filterByType('all', this)">
                        <i class="fas fa-layer-group me-1"></i> ทั้งหมด (<span id="countTypeAll">{{ $totalProjectsCount }}</span>)
                    </button>
                    <button type="button" class="filter-btn" data-type-filter="project" onclick="filterByType('project', this)">
                        <i class="fas fa-graduation-cap me-1"></i> โครงงานทั่วไป (<span id="countTypeProject">{{ $normalCount }}</span>)
                    </button>
                    <button type="button" class="filter-btn" data-type-filter="coop" onclick="filterByType('coop', this)">
                        <i class="fas fa-building me-1"></i> สหกิจศึกษา (<span id="countTypeCoop">{{ $coopCount }}</span>)
                    </button>
                    <button type="button" class="filter-btn" data-type-filter="success" onclick="filterByType('success', this)">
                        <i class="fas fa-check-circle me-1"></i> ผ่านสมบูรณ์ 100% (<span id="countTypeSuccess">{{ $successCount }}</span>)
                    </button>
                    <button type="button" class="filter-btn" data-type-filter="publish" onclick="filterByType('publish', this)">
                        <i class="fas fa-globe me-1"></i> เผยแพร่แล้ว (<span id="countTypePublish">{{ $publishCount }}</span>)
                    </button>
                </div>

                {{-- แถบแบ่งหน้าแบบย่อไว้บนขวา (Compact Pagination อยู่แนวเดียวกับปุ่มกรอง) --}}
                <div id="projectPagination" class="ms-auto"></div>
            </div>

            {{-- หากไม่มีโครงงานที่ตรงกับเงื่อนไข --}}
            @if(empty($projects) || count($projects) === 0)
                <div class="text-center py-5 my-4">
                    <div class="mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 72px; height: 72px; background: #f0fdf4; color: #16a34a;">
                            <i class="fas fa-folder-open fa-2x"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">ยังไม่มีโครงงานที่เสร็จสิ้นในระบบ</h5>
                    <p class="text-muted small mb-0">
                        @if(($selectedYear ?? '') !== 'all')
                            ไม่พบโครงงานที่เสร็จสิ้นในปีการศึกษา {{ $selectedYear }} ลองเลือกดู <strong>"ทุกปีการศึกษา (ทุกชั้นปี)"</strong>
                        @else
                            เมื่อมีโครงงานที่ผ่านการอนุมัติสมบูรณ์ 100% หรือเผยแพร่แล้ว ข้อมูลจะถูกรวบรวมเข้ามาแสดงที่หน้านี้โดยอัตโนมัติ
                        @endif
                    </p>
                </div>
            @else
                {{-- ตารางกริดการ์ดโครงงาน (Project Cards Grid) --}}
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-md-4" id="projectGrid">
                    @foreach ($projects as $p)
                        @php
                            $isCoop = ($p->type === 'coop');
                            $isPublished = (($p->status_project ?? '') === 'publish');
                            $isSuccess = in_array($p->status_project ?? '', ['success', 'completed', 'publish']);
                            
                            // รวม ID และชื่ออาจารย์ที่ปรึกษาทุกคนเพื่อการกรองที่แม่นยำ
                            $advisorIds = [];
                            $advisorNames = [];
                            if (!empty($p->advisor_president_id)) {
                                $advisorIds[] = (string)$p->advisor_president_id;
                                if (!empty($p->president_name) && $p->president_name !== '-') $advisorNames[] = $p->president_name;
                            }
                            if (!empty($p->advisor_committee_1_id)) {
                                $advisorIds[] = (string)$p->advisor_committee_1_id;
                                if (!empty($p->committee1_name) && $p->committee1_name !== '-') $advisorNames[] = $p->committee1_name;
                            }
                            if (!empty($p->advisor_committee_2_id)) {
                                $advisorIds[] = (string)$p->advisor_committee_2_id;
                                if (!empty($p->committee2_name) && $p->committee2_name !== '-') $advisorNames[] = $p->committee2_name;
                            }
                            if (!empty($p->special_advisors) && is_array($p->special_advisors)) {
                                foreach ($p->special_advisors as $specItem) {
                                    $advisorNames[] = $specItem;
                                }
                            }
                            $advisorIdsStr = implode(',', $advisorIds);
                            $advisorNamesStr = implode(' ', $advisorNames);

                            // กำหนด Category Filter Data
                            $dataCategories = [];
                            $dataCategories[] = 'all';
                            $dataCategories[] = $isCoop ? 'coop' : 'project';
                            $dataCategories[] = $isPublished ? 'publish' : 'success';
                            $categoryStr = implode(' ', $dataCategories);
                        @endphp
                        <div class="col project-card-item" 
                             data-type="{{ $categoryStr }}" 
                             data-advisors="{{ $advisorIdsStr }}"
                             data-advisor-names="{{ $advisorNamesStr }}">
                            
                            {{--
                            |--------------------------------------------------------------------------
                            | [บล็อก: การ์ดโครงงานสไตล์โมเดิร์น (Modern Project Card)]
                            |--------------------------------------------------------------------------
                            | • ทำงานก่อน: วนลูปโครงงานใน $projects
                            | • ทำงาน: แสดงข้อมูลโครงงาน ป้ายปี/ประเภท/สถานะ รายชื่ออาจารย์ และสมาชิกนักศึกษา
                            | • ทำงานต่อ: ปุ่มคลิกเปิดดูเอกสารเล่มโครงงานในหน้า Admin Collabora
                            --}}
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column" style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายสถานะโครงงาน --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2.5">
                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                ปี {{ $p->project_year }} • {{ $isCoop ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                            </span>
                                        </div>

                                        {{-- ป้ายสถานะความคืบหน้าของโครงงาน --}}
                                        @if($isPublished)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                <i class="fas fa-globe me-1"></i> เผยแพร่แล้ว
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                <i class="fas fa-check-circle me-1"></i> ผ่านสมบูรณ์ 100%
                                            </span>
                                        @endif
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
                                    | • ทำงานก่อน: มีข้อมูลโครงงานที่เสร็จสิ้น ($p)
                                    | • ทำงาน: แสดงเส้นสถานะการดำเนินงานของโครงงานที่สำเร็จแล้ว
                                    | • ทำงานต่อ: แสดงแถบ Stepper พร้อมน้องเต่า 🐢
                                    --}}
                                    @php
                                        $stProject = $p->status_project ?? 'success';
                                        if ($isCoop) {
                                            $maxSteps = 4;
                                            if ($stProject === 'publish') {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 100;
                                            } else {
                                                $currentStepIndex = 3;
                                                $stepProgressPercent = 67;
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
                                            } else {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 75;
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
                                            <span class="badge rounded-pill px-2 py-0.5" style="font-size: 10px; font-weight: 600; background-color: {{ $currentStepIndex >= $maxSteps ? '#ecfdf5' : '#eff6ff' }}; color: {{ $currentStepIndex >= $maxSteps ? '#059669' : '#2563eb' }}; border: 1px solid {{ $currentStepIndex >= $maxSteps ? '#a7f3d0' : '#bfdbfe' }};">
                                                @if($currentStepIndex === $maxSteps)
                                                    🌐 เผยแพร่แล้ว
                                                @else
                                                    🏆 ผ่านสมบูรณ์แล้ว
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
                                                    @endphp
                                                    <div class="d-flex flex-column align-items-center position-relative" style="width: 28px;">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-2xs" 
                                                             style="width: 22px; height: 22px; font-size: 10px; font-weight: bold; transition: all 0.2s ease;
                                                                    background-color: {{ $isPassed ? '#10b981' : ($isCurrent ? '#2563eb' : '#ffffff') }};
                                                                    color: {{ ($isPassed || $isCurrent) ? '#ffffff' : '#94a3b8' }};
                                                                    border: 2px solid {{ $isPassed ? '#10b981' : ($isCurrent ? '#3b82f6' : '#cbd5e1') }};
                                                                    {{ $isCurrent ? 'box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);' : '' }}">
                                                            @if($isPassed)
                                                                <i class="fas fa-check" style="font-size: 9px;"></i>
                                                            @elseif($isCurrent && $idx === ($maxSteps - 1) && $stProject !== 'publish')
                                                                <i class="fas fa-trophy" style="font-size: 9.5px; color: #fef08a;"></i>
                                                            @elseif($isCurrent && $idx === $maxSteps)
                                                                <i class="fas fa-globe" style="font-size: 9.5px; color: #ffffff;"></i>
                                                            @else
                                                                <i class="fas {{ $step['icon'] }}" style="font-size: 9px;"></i>
                                                            @endif
                                                        </div>
                                                        <span class="mt-1 text-center" style="font-size: 9px; white-space: nowrap; line-height: 1.2;
                                                              color: {{ $isCurrent ? '#1e40af; font-weight: 700;' : ($isPassed ? '#059669; font-weight: 600;' : '#94a3b8;') }}">
                                                            {{ $step['label'] }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    {{-- กล่องสรุปสถานะเล่มเอกสารและขั้นตอน --}}
                                    <div class="py-2 px-2.5 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1 pb-1 border-bottom border-slate-200">
                                            <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size: 11px;">
                                                <i class="fas fa-file-word text-primary"></i>
                                                <span class="fw-medium">สถานะเล่มเอกสาร:</span>
                                            </div>
                                            <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                {{ !empty($p->document) ? ($p->document->status ?? 'ร่าง') : 'ยังไม่สร้าง' }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 pt-0.5">
                                            <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size: 11px;">
                                                <i class="fas fa-clock text-secondary"></i>
                                                <span>อัปเดตล่าสุด:</span>
                                            </div>
                                            <span class="text-dark fw-medium" style="font-size: 11px;">
                                                {{ $p->approved_at_formatted ?? ($p->updated_at ?? '-') }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- คณะกรรมการที่ปรึกษา --}}
                                    <div class="mb-3">
                                        <div class="small text-muted fw-medium mb-1.5" style="font-size: 11px;">
                                            <i class="fas fa-chalkboard-teacher me-1 text-primary"></i> คณะกรรมการที่ปรึกษา:
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                <strong>ประธาน:</strong> {{ $p->president_name ?? '-' }}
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
                                            @if(!empty($p->special_advisors))
                                                @foreach ($p->special_advisors as $spec)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                        <strong>พิเศษ:</strong> {{ $spec }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- สมาชิกกลุ่มนักศึกษา --}}
                                    <div class="mb-3">
                                        <div class="small text-muted fw-medium mb-1.5" style="font-size: 11px;">
                                            <i class="fas fa-users me-1 text-primary"></i> สมาชิกในกลุ่ม ({{ count($p->members ?? []) }} คน):
                                        </div>
                                        <div class="d-flex flex-column gap-1">
                                            @forelse ($p->members ?? [] as $m)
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

                                    {{-- ปุ่มเปิดดูและจัดการเอกสารเล่มโครงงานสำหรับ Admin --}}
                                    <div class="pt-2 border-top mt-auto">
                                        <a href="{{ route('admin.projects.document', ['id' => $p->id]) }}" class="btn btn-sm btn-outline-primary w-100 rounded-pill fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-1.5" style="font-size: 13px;">
                                            <i class="fas fa-edit"></i> 
                                            <span>เปิดดูและจัดการเล่มเอกสาร</span>
                                        </a>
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

{{-- 
|--------------------------------------------------------------------------
| สคริปต์กรองโครงงาน กรองตามอาจารย์ และค้นหาแบบ Real-Time (Filter Scripts)
|--------------------------------------------------------------------------
--}}
{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>
{{-- โหลดโมดูลแบ่งหน้าการ์ดส่วนกลาง (Universal Card Paging) --}}
<script src="{{ asset('js/paging.js') }}?v={{ time() }}"></script>

<script>
    let currentTypeFilter = 'all';
    let currentAdvisorFilter = '{{ $selectedTeacherId ?? "" }}';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ตรวจสอบเงื่อนไขตัวกรองรวมทั้งหมด (ประเภท + อาจารย์ + คำค้นหา)
    |--------------------------------------------------------------------------
    */
    function matchCardFilters(card) {
        // 1. ตรวจสอบตัวกรองประเภท/สถานะ
        const cardTypes = card.getAttribute('data-type') || '';
        const matchType = (currentTypeFilter === 'all') || cardTypes.includes(currentTypeFilter);
        if (!matchType) return false;

        // 2. ตรวจสอบตัวกรองอาจารย์
        if (currentAdvisorFilter) {
            const cardAdvisors = (card.getAttribute('data-advisors') || '').split(',');
            const matchAdvisor = cardAdvisors.includes(currentAdvisorFilter);
            if (!matchAdvisor) return false;
        }

        // 3. ตรวจสอบคำค้นหาจาก SearchBox
        const query = (document.getElementById('inputArchiveSearch')?.value || '').toLowerCase().trim();
        if (query) {
            const terms = query.split(/\s+/).filter(Boolean);
            const cardText = card.textContent.toLowerCase();
            for (let i = 0; i < terms.length; i++) {
                if (cardText.indexOf(terms[i]) === -1) return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: ผูกระบบแบ่งหน้าการ์ด (CardPaging: 15 รายการต่อหน้า แบบย่อมุมบนขวา)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เมื่อโหลดหน้าเว็บเสร็จ
    | • ทำงาน: แบ่งการ์ดแสดงผลทีละ 15 ใบ และย่อปุ่มให้อยู่มุมบนขวา (compact: true)
    | • ทำงานต่อ: ส่งผลการคำนวณหน้าไปยัง matchCardFilters และไฮไลต์คำค้นหา
    */
    const cardPager = window.CardPaging ? window.CardPaging.init({
        gridSelector: '#projectGrid',
        itemSelector: '.project-card-item',
        paginationSelector: '#projectPagination',
        countDisplaySelector: '#displayFilteredCount',
        perPage: 15,
        compact: true, // โหมดประหยัดพื้นที่ วางไว้มุมบนขวา
        filterFn: matchCardFilters,
        onPageChange: function () {
            // เมื่อเปลี่ยนหน้า ไฮไลต์คำค้นหาในการ์ดหน้าใหม่ถ้าเปิดเช็คบ็อกซ์อยู่
            const query = (document.getElementById('inputArchiveSearch')?.value || '').toLowerCase().trim();
            const terms = query ? query.split(/\s+/).filter(Boolean) : [];
            const isHighlight = $('#checkHighlightArchiveSearch').is(':checked');
            window.SearchBox.removeHighlight(document.getElementById('projectGrid'));
            if (isHighlight && terms.length > 0) {
                $('#projectGrid .project-card-item:visible').each(function () {
                    window.SearchBox.highlight(this, terms);
                });
            }
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 3: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์
    | • ทำงาน: เชื่อม input ค้นหา, ปุ่มล้าง (x), และ checkbox ไฮไลต์คำ เข้ากับระบบกรองการ์ด #projectGrid
    | • ทำงานต่อ: กรองและไฮไลต์คำค้นหาแบบ Real-Time ร่วมกับตัวกรองอาจารย์และประเภท
    */
    const archiveSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputArchiveSearch',
        clearBtn: '#btnClearArchiveSearch',
        highlight: '#checkHighlightArchiveSearch',
        onSearch: function (query) {
            applyFilters();

            // ไฮไลต์คำค้นหาในการ์ดที่กำลังแสดงผล
            const terms = query ? query.toLowerCase().trim().split(/\s+/).filter(Boolean) : [];
            const isHighlight = $('#checkHighlightArchiveSearch').is(':checked');
            window.SearchBox.removeHighlight(document.getElementById('projectGrid'));
            if (isHighlight && terms.length > 0) {
                $('#projectGrid .project-card-item:visible').each(function () {
                    window.SearchBox.highlight(this, terms);
                });
            }
        }
    }) : null;

    function clearArchiveSearch() {
        const inp = document.getElementById('inputArchiveSearch');
        if (inp) {
            inp.value = '';
            inp.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 4: กรองการ์ดโครงงานตามประเภทและสถานะ (Toggle Filter)
    |--------------------------------------------------------------------------
    | • ทำงาน: สลับเปิด/ปิดการกรองตามปุ่มที่คลิก หากคลิกซ้ำที่ปุ่มเดิมจะกลับสู่การแสดงทั้งหมด
    */
    function filterByType(type, el) {
        const isAlreadyActive = el && el.classList.contains('active');
        const buttons = document.querySelectorAll('#typeFilterButtons .filter-btn');
        buttons.forEach(btn => {
            btn.classList.remove('active');
        });

        if (isAlreadyActive) {
            // หากคลิกซ้ำที่ปุ่มเดิม ให้ยกเลิกการเลือก (กลับมาแสดงทั้งหมด)
            currentTypeFilter = 'all';
        } else {
            currentTypeFilter = type;
            if (el) {
                el.classList.add('active');
            } else {
                const targetBtn = document.querySelector(`#typeFilterButtons .filter-btn[data-type-filter="${type}"]`);
                if (targetBtn) targetBtn.classList.add('active');
            }
        }

        applyFilters();
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 5: กรองการ์ดโครงงานตามอาจารย์ที่ปรึกษา (Advisor Filter)
    |--------------------------------------------------------------------------
    | • ทำงาน: ดึงรหัสอาจารย์ที่เลือก และซ่อน/แสดงการ์ดโครงงานทันทีในพริบตา
    */
    function applyAdvisorFilter(teacherId) {
        currentAdvisorFilter = teacherId ? String(teacherId) : '';
        const btnClear = document.getElementById('btnClearAdvisorFilter');
        if (btnClear) {
            if (currentAdvisorFilter) {
                btnClear.classList.remove('d-none');
            } else {
                btnClear.classList.add('d-none');
            }
        }
        applyFilters();
    }

    function clearAdvisorFilter() {
        const select = document.getElementById('selectAdvisorFilter');
        if (select) {
            select.value = '';
        }
        applyAdvisorFilter('');
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 6: สั่งรันการกรองและอัปเดตตัวเลขแสดงผล (ทำงานร่วมกับ CardPaging)
    |--------------------------------------------------------------------------
    */
    function applyFilters() {
        if (cardPager) {
            cardPager.filter(matchCardFilters);

            // แสดงกล่องแจ้งเตือนเมื่อไม่พบข้อมูล
            $('#searchNotFoundCardBox').remove();
            if (cardPager.visibleItems.length === 0) {
                const notFoundCard = `
                    <div id="searchNotFoundCardBox" class="col-12 text-center py-5">
                        <div class="text-muted mb-2"><i class="fas fa-search fa-2x opacity-50"></i></div>
                        <div class="fw-semibold text-dark fs-6">ไม่พบข้อมูลโครงงานที่ตรงกับเงื่อนไข</div>
                        <div class="small text-muted mt-1">ลองตรวจสอบตัวสะกด หรือกดปุ่มล้างตัวกรองเพื่อดูข้อมูลทั้งหมด</div>
                    </div>
                `;
                $('#projectGrid').append(notFoundCard);
            }
        } else {
            const cards = document.querySelectorAll('#projectGrid .project-card-item');
            cards.forEach(card => {
                if (matchCardFilters(card)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
            updateVisibleCount();
        }
    }

    function updateVisibleCount() {
        const cards = document.querySelectorAll('#projectGrid .project-card-item');
        let visible = 0;
        cards.forEach(c => {
            if (c.style.display !== 'none') visible++;
        });
        const el = document.getElementById('displayFilteredCount');
        if (el) el.innerText = visible;
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 6: เปลี่ยนตัวกรองปีการศึกษา
    |--------------------------------------------------------------------------
    */
    function changeYearFilter(year) {
        const url = new URL(window.location.href);
        if (year === 'all') {
            url.searchParams.set('year', 'all');
        } else {
            url.searchParams.set('year', year);
        }
        window.location.href = url.toString();
    }
</script>

<style>
    /* สไตล์รูปโปรไฟล์และป้ายชื่อย่อนักศึกษา */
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

    /* สไตล์ Custom Smooth Dropdown */
    .custom-smooth-dropdown .dropdown-toggle::after {
        margin-left: 0.35rem;
        vertical-align: 0.15em;
        transition: transform 0.2s ease;
    }
    .custom-smooth-dropdown.show .dropdown-toggle::after {
        transform: rotate(180deg);
    }
    .custom-smooth-dropdown .dropdown-item {
        font-size: 13px;
        transition: all 0.15s ease;
    }
    .custom-smooth-dropdown .dropdown-item:hover {
        background-color: #f1f5f9;
        transform: translateX(2px);
    }

    .smooth-menu {
        animation: smoothMenuIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        transform-origin: top right;
    }
    @keyframes smoothMenuIn {
        from {
            opacity: 0;
            transform: translateY(-6px) scale(0.97);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* การ์ดสถิติภาพรวม */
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
        box-shadow: 0 8px 24px -4px rgba(0, 0, 0, 0.08);
    }
    .stat-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .hover-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08) !important;
    }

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

    @media (max-width: 768px) {
        .stat-card {
            padding: 0.9rem 1rem;
        }
    }
</style>
