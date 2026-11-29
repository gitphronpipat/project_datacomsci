{{-- 
|--------------------------------------------------------------------------
| หน้าคลังโครงงานที่เสร็จสิ้นสำหรับเจ้าหน้าที่ (Officer Project Archive)
|--------------------------------------------------------------------------
| • ก่อนหน้า: โหลดจาก officer.index ผ่าน OfficerProjectarchivecontroller@index
| • การทำงาน: แสดงรายการโครงงานที่ผ่านการอนุมัติสมบูรณ์แล้ว (Success) ตามหน้าที่รับผิดชอบ (โครงงานทั่วไป หรือ สหกิจศึกษา)
|   มี Custom Dropdown แบบสมูท เลือกปีล่าสุดเป็น Default, มีตัวเลือกทุกปีการศึกษา/ทุกชั้นปี
| • ถัดไป: ลิงก์ไปยังหน้าตรวจ/ดูเอกสารเล่มโครงงาน (/officer/document?id=...)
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
                ยินดีต้อนรับ, <strong class="text-dark">{{ $officer->name ?? session('name') ?? 'เจ้าหน้าที่' }}</strong> 
                • รวมโครงงานที่ผ่านการอนุมัติสมบูรณ์แล้วในความรับผิดชอบ ({{ $dutyLabel ?? 'โครงงาน' }})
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

        {{-- การ์ด 2: ประเภทโครงงานที่รับผิดชอบ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">ประเภทที่รับผิดชอบ</span>
                    <h3 class="fw-bold text-primary mb-0" style="font-size: 19px;">{{ $dutyLabel ?? 'โครงงาน' }}</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                    <i class="fas {{ !empty($isCoopOfficer) ? 'fa-building' : 'fa-graduation-cap' }}"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 3: สถานะผ่านการอนุมัติสมบูรณ์ --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">การอนุมัติเล่มสมบูรณ์</span>
                    <h3 class="fw-bold text-teal mb-0" style="color: #0d9488;">100%</h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(13, 148, 136, 0.12); color: #0d9488;">
                    <i class="fas fa-award"></i>
                </div>
            </div>
        </div>

        {{-- การ์ด 4: นักศึกษาทั้งหมดที่สำเร็จการศึกษา --}}
        <div class="col">
            <div class="stat-card">
                <div>
                    <span class="text-muted d-block small mb-1">นักศึกษาที่สำเร็จ</span>
                    <h3 class="fw-bold text-indigo mb-0" style="color: #6366f1;">{{ $totalStudents ?? 0 }} <span style="font-size: 14px; font-weight: normal; color: #64748b;">คน</span></h3>
                </div>
                <div class="stat-icon-wrap" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- คอนเทนเนอร์รายการโครงงาน พร้อมแถบเครื่องมือ (เลือกปี + กล่องค้นหา + ตัวกรอง) --}}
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
                    {{--
                    |--------------------------------------------------------------------------
                    | [บล็อก: ตัวเลือกปีการศึกษาแบบ Custom Smooth Select มาตรฐานระบบ]
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: หน้าเว็บโหลดรายการโครงงานเสร็จสิ้น
                    | • ทำงาน: แสดงไอคอนปฏิทินและกล่องดรอปดาวน์ทรงมน 8px เลือกปีการศึกษาตามสไตล์มาตรฐานระบบ
                    | • ทำงานต่อ: เมื่อเลือกปี จะเรียก changeYearFilter() เพื่อรีโหลดข้อมูลตามปีการศึกษา
                    --}}
                    <div class="filter-input-group">
                        <span class="input-group-text bg-light border-end-0 text-primary" title="เลือกปีการศึกษา">
                            <i class="fas fa-calendar-alt"></i>
                        </span>
                        <select id="selectArchiveYear" class="custom-select-smooth" title="เลือกปีการศึกษา" onchange="changeYearFilter(this.value)">
                            @if(!empty($latestYear) && $latestYear !== 'all')
                                <option value="{{ $latestYear }}" {{ (string)($selectedYear ?? '') === (string)$latestYear ? 'selected' : '' }}>
                                    ปี พ.ศ. {{ $latestYear }} ({{ $yearCounts[(string)$latestYear] ?? 0 }} กลุ่ม) - ล่าสุด
                                </option>
                            @endif
                            <option value="all" {{ ($selectedYear ?? '') === 'all' ? 'selected' : '' }}>
                                ทุกปีการศึกษา (ทุกชั้นปี) ({{ $allProjectsCount ?? 0 }} กลุ่ม)
                            </option>
                            @if(!empty($otherYears))
                                @foreach($otherYears as $oy)
                                    <option value="{{ $oy }}" {{ (string)($selectedYear ?? '') === (string)$oy ? 'selected' : '' }}>
                                        ปี พ.ศ. {{ $oy }} ({{ $yearCounts[(string)$oy] ?? 0 }} กลุ่ม)
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{--
                    |--------------------------------------------------------------------------
                    | [บล็อก: กล่องค้นหาและสลับไฮไลต์คำค้นหาแบบรวมชิ้นเดียว (Unified Search & Highlight Bar)]
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: Dropdown ปีการศึกษาโหลดเสร็จ
                    | • ทำงาน: รับคำค้นหา แสดงปุ่มล้าง (x) เมื่อพิมพ์ และมีสวิตช์ไฮไลต์ฝังในกรอบเดียวกัน
                    | • ทำงานต่อ: ส่งค่าให้ searchbox.js กรองการ์ดโครงงานและไฮไลต์คำค้นหา Real-Time
                    --}}
                    <div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm"
                         style="height: 38px; border-color: #cbd5e1 !important; width: 255px; max-width: 100%; transition: border-color 0.2s, box-shadow 0.2s;">
                        {{-- ฝั่งซ้าย: ไอคอนค้นหา + ช่องพิมพ์คำค้นหา + ปุ่มล้างคำ (x) --}}
                        <div class="position-relative flex-grow-1 h-100 d-flex align-items-center">
                            <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 10px; font-size: 12.5px;"></i>
                            <input type="text" id="inputArchiveSearch" class="form-control form-control-sm border-0 shadow-none bg-transparent ps-4 pe-3 h-100"
                                   placeholder="ค้นหาโครงงาน / นักศึกษา..." style="font-size: 12.5px; padding-left: 28px !important;">
                            <button type="button" id="btnClearArchiveSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-1.5 d-none"
                                    style="border: none; text-decoration: none; z-index: 4;" title="ล้างคำค้นหา" onclick="var el=document.getElementById('inputArchiveSearch');if(el){el.value='';el.dispatchEvent(new Event('input'));}">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        </div>

                        {{-- เส้นคั่นแนวตั้งระหว่างช่องค้นหากับตัวเลือกไฮไลต์ --}}
                        <div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>

                        {{-- ฝั่งขวา: ป้ายและเช็กบ็อกซ์เปิด/ปิดไฮไลต์คำค้นหา พร้อมระยะห่างที่พอดี สบายตา --}}
                        <label for="checkHighlightArchiveSearch" class="d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100"
                               style="cursor: pointer; padding-left: 8px; padding-right: 8px; gap: 6px; border-top-right-radius: 0.5rem; border-bottom-right-radius: 0.5rem;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                            <span class="text-secondary fw-medium" style="font-size: 11.5px;">ไฮไลต์</span>
                            <input class="form-check-input mt-0" type="checkbox" id="checkHighlightArchiveSearch" style="cursor: pointer; width: 1.05em; height: 1.05em;">
                        </label>
                    </div>
                </div>
            </div>

            {{-- แถวล่าง: ปุ่มตัวกรอง --}}
            <div class="d-flex align-items-center gap-2 flex-wrap mb-3" id="roleFilterButtons">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 fw-medium active" data-role="all" onclick="filterByRole('all')">
                    ทั้งหมด ({{ count($projects ?? []) }})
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
                            เมื่อโครงงานได้รับการอนุมัติเล่มสมบูรณ์ครบทุกขั้นตอน จะถูกรวบรวมเข้ามาแสดงที่หน้านี้โดยอัตโนมัติ
                        @endif
                    </p>
                </div>
            @else
                {{-- ตารางกริดการ์ดโครงงาน (Project Cards Grid) --}}
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-md-4" id="projectGrid">
                    @foreach ($projects as $p)
                        @php
                            $isSpecial = !empty($p->special_advisors) && count($p->special_advisors) > 0;
                            $roleDataAttr = 'all';
                            if ($isSpecial) $roleDataAttr .= ' special';
                        @endphp
                        <div class="col project-card-item" data-role="{{ $roleDataAttr }}">
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column" style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายสถานะเล่มสมบูรณ์ --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2.5">
                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                                ปี {{ $p->project_year }} • {{ $p->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                            </span>
                                            @if($isSpecial)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-star me-0.5"></i> ที่ปรึกษาพิเศษ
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

                                    {{-- ปุ่มเปิดดูเอกสารเล่มสมบูรณ์สำหรับเจ้าหน้าที่ --}}
                                    <div class="pt-2 border-top mt-auto">
                                        <a href="{{ url('/officer/document?id=' . $p->id) }}" class="btn btn-sm btn-outline-success w-100 rounded-pill fw-medium py-1.5 shadow-2xs" style="font-size: 13px;">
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
| สคริปต์กรองโครงงาน และเปลี่ยนปีการศึกษา (Filter Scripts)
|--------------------------------------------------------------------------
--}}
{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>

<script>
    let currentArchiveRole = 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์
    | • ทำงาน: เชื่อม input ค้นหา, ปุ่มล้าง (x), และ checkbox ไฮไลต์คำ เข้ากับระบบกรองการ์ด #projectGrid
    | • ทำงานต่อ: กรองและไฮไลต์คำค้นหาแบบ Real-Time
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

    function clearArchiveSearch() {
        const inp = document.getElementById('inputArchiveSearch');
        if (inp) {
            inp.value = '';
            inp.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: เปลี่ยนตัวกรองปีการศึกษา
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

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 3: กรองการ์ดโครงงานตามเงื่อนไข
    |--------------------------------------------------------------------------
    */
    function filterByRole(role) {
        currentArchiveRole = role;
        const buttons = document.querySelectorAll('#roleFilterButtons button');
        buttons.forEach(btn => {
            const btnRole = btn.getAttribute('data-role');
            if (btnRole === role) {
                btn.classList.add('active', 'btn-dark', 'text-white');
                btn.classList.remove('btn-outline-dark', 'btn-outline-warning');
            } else {
                btn.classList.remove('active', 'btn-dark', 'text-white');
                if (btnRole === 'all') btn.classList.add('btn-outline-dark');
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
