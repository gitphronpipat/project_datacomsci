{{-- 
|--------------------------------------------------------------------------
| หน้าคลังโครงงานที่เสร็จสิ้นสำหรับอาจารย์ (Project Archive)
|--------------------------------------------------------------------------
| • ก่อนหน้า: โหลดจาก teacher.index ผ่าน Projectarchivecontroller@index
| • การทำงาน: แสดงรายการโครงงานที่ผ่านการอนุมัติสมบูรณ์แล้ว (Success/Approved) 
|   มี Custom Dropdown แบบสมูท เลือกปีล่าสุดเป็น Default, มีตัวเลือกทุกปีการศึกษา/ทุกชั้นปี
| • ถัดไป: ลิงก์ไปยังหน้าตรวจ/ดูเอกสารเล่มโครงงาน (/teacher/document?project_id=...)
--}}

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- แบนเนอร์ทักทายและหัวข้อคลังโครงงานด้านบน --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-medium" style="font-size: 12px;">
                    <i class="fas fa-archive me-1"></i> คลังโครงงาน
                </span>
                <h4 class="fw-bold text-dark mb-0">
                    โครงงานที่เสร็จสิ้นแล้ว
                </h4>
            </div>
            <p class="text-muted small mb-0">
                ยินดีต้อนรับ, <strong class="text-dark">{{ $teacher->name ?? session('name') ?? 'อาจารย์' }}</strong> • รวมโครงงานที่ผ่านการอนุมัติสมบูรณ์แล้วที่อาจารย์มีส่วนเกี่ยวข้องในแต่ละปีการศึกษา
            </p>
        </div>
    </div>

    {{-- การ์ดสรุปสถิติภาพรวม 4 กล่อง (Stat Cards Grid - สำหรับแสดงผลตัวเลขภาพรวม) --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมดที่เสร็จสิ้น (ตามปีที่เลือก) --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">
                        โครงงานที่เสร็จสิ้น 
                        @if(($selectedYear ?? '') === 'all')
                            (ทุกชั้นปี)
                        @else
                            (ปี {{ $selectedYear }})
                        @endif
                    </span>
                    <h3 class="fw-bold text-success mb-0">{{ $filteredCount ?? count($projects ?? []) }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 2: บทบาทประธานที่ปรึกษา --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">เป็นประธานที่ปรึกษา</span>
                    <h3 class="fw-bold text-primary mb-0">{{ $presidentCount ?? 0 }}</h3>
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
                    <h3 class="fw-bold text-secondary mb-0">{{ $committeeCount ?? 0 }}</h3>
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
                    <span class="text-muted d-block small mb-1">เป็นที่ปรึกษาพิเศษ</span>
                    <h3 class="fw-bold text-warning mb-0">{{ $specialCount ?? 0 }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(245, 158, 11, 0.12); color: #d97706;">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- คอนเทนเนอร์รายการโครงงาน พร้อมแถบเครื่องมือ (เลือกปี + กล่องค้นหา + ตัวกรองบทบาท) --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">

            {{-- แถวบน: หัวข้อ + ตัวเลือกปีการศึกษา + กล่องค้นหา + ไฮไลต์คำค้นหา --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-folder-open text-primary" style="font-size: 18px;"></i>
                    <h6 class="fw-bold text-dark mb-0" style="font-size: 15px;">
                        โครงงานที่เสร็จสิ้นสมบูรณ์ ({{ count($projects ?? []) }} โครงงาน)
                    </h6>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                    {{-- 1. ตัวเลือกปีการศึกษา Custom Smooth Dropdown --}}
                    <div class="dropdown custom-smooth-dropdown">
                        <button class="btn btn-sm btn-white border shadow-sm rounded-3 px-3 py-1.5 d-flex align-items-center gap-2 dropdown-toggle" type="button" id="yearDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 13px; background: #ffffff; height: 38px; border-color: #cbd5e1 !important;">
                            @if(($selectedYear ?? '') === 'all')
                                <i class="fas fa-layer-group text-primary"></i>
                                <span class="fw-medium text-dark">ทุกปีการศึกษา</span>
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">{{ $allProjectsCount ?? 0 }}</span>
                            @elseif(($selectedYear ?? '') == ($latestYear ?? ''))
                                <i class="fas fa-graduation-cap text-success"></i>
                                <span class="fw-medium text-dark">ปีการศึกษา {{ $latestYear }}</span>
                                <span class="badge bg-success-subtle text-success ms-0.5" style="font-size: 10px;">ล่าสุด</span>
                                <span class="badge bg-light text-secondary border rounded-pill ms-1">{{ $yearCounts[(string)$latestYear] ?? 0 }}</span>
                            @else
                                <i class="fas fa-calendar-alt text-primary"></i>
                                <span class="fw-medium text-dark">ปีการศึกษา {{ $selectedYear }}</span>
                                <span class="badge bg-light text-secondary border rounded-pill ms-1">{{ $yearCounts[(string)$selectedYear] ?? 0 }}</span>
                            @endif
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-1 smooth-menu" aria-labelledby="yearDropdownBtn" style="min-width: 260px; z-index: 1050;">
                            {{-- 1. ตัวเลือกแรก (Default): ปีล่าสุด --}}
                            @if(!empty($latestYear) && $latestYear !== 'all')
                                <li>
                                    <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ ($selectedYear ?? '') == $latestYear ? 'active bg-success-subtle text-success-emphasis fw-bold' : '' }}" href="javascript:void(0)" onclick="changeYearFilter('{{ $latestYear }}')">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fas fa-graduation-cap text-success"></i>
                                            <span>ปีการศึกษา {{ $latestYear }}</span>
                                            <span class="badge bg-success text-white rounded-pill" style="font-size: 9.5px;">ล่าสุด</span>
                                        </div>
                                        <span class="badge bg-light text-secondary border rounded-pill">{{ $yearCounts[(string)$latestYear] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endif

                            {{-- 2. ตัวเลือกที่สอง: ทุกปีการศึกษา / ทุกชั้นปี --}}
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ ($selectedYear ?? '') === 'all' ? 'active bg-primary-subtle text-primary fw-bold' : '' }}" href="javascript:void(0)" onclick="changeYearFilter('all')">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-layer-group text-primary"></i>
                                        <span>ทุกปีการศึกษา (ทุกชั้นปี)</span>
                                    </div>
                                    <span class="badge bg-light text-secondary border rounded-pill">{{ $allProjectsCount ?? 0 }}</span>
                                </a>
                            </li>

                            {{-- 3. ตัวเลือกปีอื่นๆ ย้อนหลัง (ถ้ามี) --}}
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

                    {{-- 2. กล่องค้นหา Universal SearchBox --}}
                    <div class="position-relative" style="width: 250px; max-width: 100%;">
                        <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 14px; font-size: 13px;"></i>
                        <input type="text" id="inputArchiveSearch" class="form-control form-control-sm ps-5 pe-4 rounded-3 shadow-none bg-white"
                               placeholder="ค้นหาโครงงาน / นักศึกษา..." style="height: 38px; font-size: 13px; border-color: #cbd5e1;">
                        <button type="button" id="btnClearArchiveSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-3 d-none"
                                style="border: none; text-decoration: none;" title="ล้างคำค้นหา" onclick="clearArchiveSearch()">
                            <i class="fas fa-times-circle"></i>
                        </button>
                    </div>

                    {{-- 3. Checkbox สลับเปิด/ปิดไฮไลต์คำค้นหา --}}
                    <label for="checkHighlightArchiveSearch" class="d-flex align-items-center gap-2 user-select-none bg-white border px-3 rounded-3 shadow-sm mb-0 text-nowrap"
                           style="border-color: #cbd5e1 !important; height: 38px; cursor: pointer;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                        <span class="small text-secondary fw-medium" style="font-size: 12.5px;">ไฮไลต์คำค้นหา</span>
                        <input class="form-check-input mt-0" type="checkbox" id="checkHighlightArchiveSearch" style="cursor: pointer; width: 1.15em; height: 1.15em;">
                    </label>
                </div>
            </div>

            {{-- แถวล่าง: ปุ่มตัวกรองบทบาทของอาจารย์ --}}
            <div class="d-flex align-items-center gap-2 flex-wrap mb-3" id="roleFilterButtons">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 fw-medium active" data-role="all" onclick="filterByRole('all')">
                    ทั้งหมด ({{ count($projects ?? []) }})
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-medium" data-role="president" onclick="filterByRole('president')">
                    <i class="fas fa-crown me-1 text-primary"></i> ประธานที่ปรึกษา ({{ $presidentCount ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-medium" data-role="committee" onclick="filterByRole('committee')">
                    <i class="fas fa-user-check me-1"></i> กรรมการสอบ ({{ $committeeCount ?? 0 }})
                </button>
                @if(($specialCount ?? 0) > 0)
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-medium text-dark" data-role="special" onclick="filterByRole('special')">
                        <i class="fas fa-star me-1 text-warning"></i> ที่ปรึกษาพิเศษ ({{ $specialCount ?? 0 }})
                    </button>
                @endif
            </div>

            {{-- หากไม่มีโครงงานที่ตรงกับเงื่อนไข --}}
            @if(empty($projects) || count($projects) === 0)
                <div class="text-center py-5 my-4">
                    <div class="mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 72px; height: 72px; background: #f0fdf4; color: #16a34a;">
                            <i class="fas fa-folder-open fa-2x"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">ยังไม่มีโครงงานที่ผ่านการอนุมัติสมบูรณ์</h5>
                    <p class="text-muted small mb-0">
                        @if(($selectedYear ?? 'all') !== 'all')
                            ไม่พบโครงงานที่สำเร็จในปีการศึกษา {{ $selectedYear }} ลองเลือกดู <strong>"ทุกปีการศึกษา (ทุกชั้นปี)"</strong>
                        @else
                            โครงงานที่อาจารย์ดูแลเมื่อได้รับการอนุมัติเล่มสมบูรณ์แล้ว จะถูกรวบรวมเข้ามาแสดงที่หน้านี้โดยอัตโนมัติ
                        @endif
                    </p>
                </div>
            @else
                {{-- ตารางกริดการ์ดโครงงาน (Project Cards Grid) --}}
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-md-4" id="projectGrid">
                    @foreach ($projects as $p)
                        @php
                            $roles = $p->teacher_roles ?? [];
                            $isPresident = in_array('president', $roles);
                            $isCommittee = in_array('committee_1', $roles) || in_array('committee_2', $roles);
                            $isSpecial = in_array('special', $roles) || !empty($p->is_special);

                            $roleDataAttr = 'all';
                            if ($isPresident) $roleDataAttr .= ' president';
                            if ($isCommittee) $roleDataAttr .= ' committee';
                            if ($isSpecial)   $roleDataAttr .= ' special';
                        @endphp
                        <div class="col project-card-item" data-role="{{ $roleDataAttr }}">
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column" style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายบทบาทอาจารย์ + สถานะสำเร็จ --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2.5">
                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                ปี {{ $p->project_year }} • {{ $p->type ?: 'โครงงานทั่วไป' }}
                                            </span>
                                            @if($isPresident)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-crown me-0.5"></i> ประธาน
                                                </span>
                                            @endif
                                            @if($isCommittee)
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-user-check me-0.5"></i> กรรมการ
                                                </span>
                                            @endif
                                            @if($isSpecial)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-star me-0.5"></i> พิเศษ
                                                </span>
                                            @endif
                                        </div>

                                        {{-- ป้ายสถานะเล่มโครงงานที่ผ่านแล้ว --}}
                                        <span class="badge bg-success text-white px-2.5 py-1 rounded-pill shadow-2xs" style="font-size: 11px;">
                                            <i class="fas fa-check-circle me-1"></i> เล่มสมบูรณ์
                                        </span>
                                    </div>

                                    {{-- ชื่อโครงงานภาษาไทย --}}
                                    <h6 class="fw-bold text-dark mb-1 line-clamp-2" style="line-height: 1.45; font-size: 15px;" title="{{ $p->title_th }}">
                                        {{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}
                                    </h6>

                                    {{-- ชื่อโครงงานภาษาอังกฤษ --}}
                                    <p class="text-muted small line-clamp-1 mb-3" style="font-size: 12px;" title="{{ $p->title_en }}">
                                        {{ $p->title_en ?: '-' }}
                                    </p>

                                    {{-- กล่องสรุปสถานะการอนุมัติและวันที่สำเร็จ --}}
                                    <div class="py-2 px-2.5 rounded-3 mb-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1 pb-1 border-bottom border-success-subtle">
                                            <div class="d-flex align-items-center gap-1.5 text-success-emphasis" style="font-size: 11px;">
                                                <i class="fas fa-award text-success"></i>
                                                <span class="fw-medium">สถานะโครงงาน:</span>
                                            </div>
                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                ผ่านการอนุมัติ 100%
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 pt-0.5">
                                            <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size: 11px;">
                                                <i class="fas fa-calendar-check text-secondary"></i>
                                                <span>วันที่อนุมัติเล่ม:</span>
                                            </div>
                                            <span class="text-dark fw-medium" style="font-size: 11.5px;">
                                                {{ $p->approved_at_formatted ?? '-' }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- คณะกรรมการที่ปรึกษา --}}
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
                                            @if(!empty($p->special_advisors))
                                                @foreach ($p->special_advisors as $spec)
                                                    <span class="badge bg-light text-dark border px-2 py-1 rounded" style="font-size: 11px; font-weight: normal;">
                                                        <strong>พิเศษ:</strong> {{ $spec }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- สมาชิกกลุ่มนักศึกษา --}}
                                    <div class="mb-3">
                                        <div class="small text-muted fw-medium mb-1.5" style="font-size: 11px;">
                                            สมาชิกในกลุ่ม ({{ count($p->members ?? []) }} คน):
                                        </div>
                                        <div class="d-flex flex-column gap-1">
                                            @forelse ($p->members ?? [] as $m)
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

                                    {{-- ปุ่มเปิดดูเอกสารเล่มสมบูรณ์ --}}
                                    <div class="pt-2 border-top mt-auto">
                                        <a href="{{ url('/teacher/document?project_id=' . $p->id) }}" class="btn btn-sm btn-outline-success w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;">
                                            <i class="fas fa-file-alt me-1"></i> เปิดดูเอกสารเล่มสมบูรณ์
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
| สคริปต์กรองโครงงานตามบทบาท และเปลี่ยนปีการศึกษา (Filter Scripts)
|--------------------------------------------------------------------------
--}}
{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>

<script>
    // ตัวแปรเก็บสถานะตัวกรองบทบาท ('all', 'president', 'committee', 'special')
    let currentArchiveRole = 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง (Universal Card Search & Highlight)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์
    | • ทำงาน: เชื่อม input ค้นหา, ปุ่มล้าง (x), และ checkbox ไฮไลต์คำ เข้ากับระบบกรองการ์ด #projectGrid
    | • ทำงานต่อ: กรองและไฮไลต์คำค้นหาแบบ Real-Time ควบคู่กับตัวกรองบทบาท
    */
    const archiveSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputArchiveSearch',
        clearBtn: '#btnClearArchiveSearch',
        highlight: '#checkHighlightArchiveSearch',
        onSearch: function (query) {
            window.SearchBox.filterCards('#projectGrid', '.project-card-item', query, {
                highlightToggle: '#checkHighlightArchiveSearch',
                extraFilter: function (card) {
                    const roles = card.getAttribute('data-role') || '';
                    if (currentArchiveRole === 'all') return true;
                    return roles.includes(currentArchiveRole);
                }
            });
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: ล้างคำค้นหาในกล่องค้นหา
    |--------------------------------------------------------------------------
    */
    function clearArchiveSearch() {
        const inp = document.getElementById('inputArchiveSearch');
        if (inp) {
            inp.value = '';
            inp.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 3: เปลี่ยนตัวกรองปีการศึกษา
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: อาจารย์คลิกเลือกปีใน Custom Dropdown
    | • การทำงาน: อัปเดต Parameter 'year' ใน URL และรีโหลดเพื่อดึงข้อมูลของปีนั้น
    | • ถัดไป: Controller ทำการกรองโครงงานและคำนวณสถิติของปีนั้นส่งกลับมา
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

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 4: กรองการ์ดโครงงานตามบทบาทของอาจารย์
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: อาจารย์คลิกปุ่มตัวกรองบทบาท หรือคลิกที่การ์ดสถิติ
    | • การทำงาน: วนลูปซ่อน/แสดงการ์ดโครงงานบนหน้าจอโดยใช้ Data Attribute พร้อมสลับคลาสขอบปุ่มแคปซูล (Pill Outline) ให้ครบทุกปุ่ม
    | • ถัดไป: ปรับสถานะปุ่ม Active ให้ตรงกับตัวกรองที่เลือก และ trigger ให้ SearchBox กรองการ์ดร่วมกับคำค้นหา
    */
    function filterByRole(role) {
        currentArchiveRole = role;
        const buttons = document.querySelectorAll('#roleFilterButtons button');
        buttons.forEach(btn => {
            const btnRole = btn.getAttribute('data-role');
            if (btnRole === role) {
                btn.classList.add('active', 'btn-dark', 'text-white');
                btn.classList.remove('btn-outline-dark', 'btn-outline-primary', 'btn-outline-secondary', 'btn-outline-warning');
            } else {
                btn.classList.remove('active', 'btn-dark', 'text-white');
                if (btnRole === 'all') btn.classList.add('btn-outline-dark');
                else if (btnRole === 'president') btn.classList.add('btn-outline-primary');
                else if (btnRole === 'committee') btn.classList.add('btn-outline-secondary');
                else if (btnRole === 'special') btn.classList.add('btn-outline-warning');
            }
        });

        if (archiveSearch) {
            archiveSearch.trigger();
        } else {
            const cards = document.querySelectorAll('#projectGrid .project-card-item');
            cards.forEach(card => {
                const cardRoles = card.getAttribute('data-role') || '';
                if (role === 'all' || cardRoles.includes(role)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    }
</script>

{{-- 
|--------------------------------------------------------------------------
| สไตล์ CSS สำหรับหน้าคลังโครงงาน (Archive Responsive Styles)
|--------------------------------------------------------------------------
--}}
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

    /* แอนิเมชันเปิดเมนูแบบนุ่มนวล (Smooth Fade-in & Scale) */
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
        flex-shrink: 0;
    }

    /* แอนิเมชันยกการ์ดขึ้นเมื่อชี้ */
    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .hover-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08) !important;
    }

    /* ตัดข้อความยาวเกิน */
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

    /* รองรับการแสดงผลทุกหน้าจอ Mobile, iPad, Tablet, Desktop (กฎข้อ 6) */
    @media (max-width: 576px) {
        .stat-card {
            padding: 0.9rem 1rem;
        }
        .stat-icon-wrap {
            width: 42px;
            height: 42px;
            font-size: 18px;
        }
        .custom-smooth-dropdown .dropdown-toggle {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>
