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
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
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

    /* การ์ดรายการโครงงานย่อย */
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

    /* ป้ายบอกบทบาทของอาจารย์ */
    .role-badge-president {
        background-color: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-weight: 600;
        font-size: 11.5px;
        padding: 3px 9px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .role-badge-committee {
        background-color: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        font-weight: 500;
        font-size: 11.5px;
        padding: 3px 9px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* ป้ายสถานะเอกสารเล่ม */
    .doc-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 500;
        padding: 3px 10px;
        border-radius: 20px;
    }
    .doc-pill-draft {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .doc-pill-submitted {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .doc-pill-approved {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }

    /* ปุ่มตัวกรองบทบาท (Filter Buttons) */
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

    /* รูปโปรไฟล์นักศึกษาขนาดเล็ก */
    .student-avatar-mini {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    .student-avatar-fallback {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
    }
</style>

<div class="container-fluid py-3 px-3 px-md-4">

    {{-- แบนเนอร์ทักทายด้านบน --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                แดชบอร์ดอาจารย์ที่ปรึกษา
            </h4>
            <p class="text-muted small mb-0">
                ยินดีต้อนรับ, <strong class="text-dark">{{ $teacher->name ?? session('name') ?? 'อาจารย์' }}</strong> • ติดตามความคืบหน้าโครงงานและตรวจเล่มเอกสาร
            </p>
        </div>
        @php
            // ดึงรายการปีการศึกษาของโครงงานที่กำลังดูแลอยู่ (ไม่ซ้ำกัน และเรียงลำดับ)
            $activeYears = collect($projects ?? [])->pluck('project_year')->filter()->unique()->sort()->values();
            $yearDisplay = $activeYears->isNotEmpty() ? $activeYears->implode(', ') : (date('Y') + 543);
        @endphp
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm" style="font-size: 12.5px;" title="ปีการศึกษาของโครงงานที่รับผิดชอบ">
                <i class="fas fa-graduation-cap me-1 text-primary"></i> 
                ปีการศึกษา {{ $yearDisplay }}
            </span>
        </div>
    </div>

    {{-- การ์ดสรุปสถิติภาพรวม 4 กล่อง (Stat Cards Grid) --}}
    <div class="row g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมดที่กำลังดำเนินการ --}}
        <div class="col-12 col-sm-6 col-xl-3">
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
        <div class="col-12 col-sm-6 col-xl-3">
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
        <div class="col-12 col-sm-6 col-xl-3">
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

        {{-- การ์ด 4: เล่มเอกสารที่ส่งมาตรวจ --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card" style="{{ count($pendingReviews) > 0 ? 'border-color: #fde68a; background: #fffdf5;' : '' }}">
                <div>
                    <span class="text-muted d-block small mb-1">เล่มที่รอนักศึกษาตรวจ</span>
                    <h3 class="fw-bold mb-0 {{ count($pendingReviews) > 0 ? 'text-warning' : 'text-dark' }}">
                        {{ count($pendingReviews) }}
                    </h3>
                </div>
                <div class="stat-icon-wrap" style="background: {{ count($pendingReviews) > 0 ? 'rgba(245, 158, 11, 0.15)' : 'rgba(16, 185, 129, 0.12)' }}; color: {{ count($pendingReviews) > 0 ? '#d97706' : '#10b981' }};">
                    <i class="fas fa-file-signature"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- คิวงานด่วน: "เอกสารที่รอดำเนินการตรวจ" (ถ้ามีส่งตรวจจะแสดงเด่นด้านบน) --}}
    @if(count($pendingReviews) > 0)
        <div class="teacher-card mb-4" style="border-left: 4px solid #f59e0b !important;">
            <div class="teacher-card-header" style="background: #fffbeb;">
                <div class="teacher-card-title text-warning-emphasis">
                    <i class="fas fa-bell text-warning"></i>
                    <span>คิวงานด่วน: เล่มเอกสารที่นักศึกษากดส่งตรวจ ({{ count($pendingReviews) }} รายการ)</span>
                </div>
            </div>
            <div class="p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                        <thead class="table-light">
                            <tr>
                                <th>ชื่อโครงงาน</th>
                                <th>ปีการศึกษา / ประเภท</th>
                                <th>บทบาทของคุณ</th>
                                <th>สมาชิกกลุ่ม</th>
                                <th>สถานะเล่ม</th>
                                <th class="text-end">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingReviews as $p)
                                <tr>
                                    <td style="max-width: 280px;">
                                        <strong class="text-dark d-block">{{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงาน' }}</strong>
                                        <small class="text-muted text-truncate d-block">{{ $p->title_en ?: '-' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            ปี {{ $p->project_year }} • {{ $p->type === 'coop' ? 'สหกิจ' : 'โครงงาน' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if(in_array('president', $p->teacher_roles))
                                            <span class="role-badge-president"><i class="fas fa-crown"></i> ประธานที่ปรึกษา</span>
                                        @else
                                            <span class="role-badge-committee"><i class="fas fa-user-check"></i> กรรมการ</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            @foreach($p->members->take(3) as $m)
                                                @php
                                                    $pic = $m->profile_picture ? asset($m->profile_picture) : null;
                                                @endphp
                                                @if($pic)
                                                    <img src="{{ $pic }}" class="student-avatar-mini" title="{{ $m->name }} ({{ $m->student_id }})" alt="Avatar">
                                                @else
                                                    <div class="student-avatar-fallback" title="{{ $m->name }}">
                                                        {{ mb_substr($m->name, 0, 1) }}
                                                    </div>
                                                @endif
                                            @endforeach
                                            @if($p->members->count() > 3)
                                                <small class="text-muted">+{{ $p->members->count() - 3 }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="doc-pill doc-pill-submitted">
                                            <i class="fas fa-clock"></i> ส่งตรวจแล้ว (v{{ $p->document->current_version ?? 1 }})
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ url('/teacher/document?project_id=' . $p->id) }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" style="font-size: 12.5px;">
                                            <i class="fas fa-edit me-1"></i> ตรวจเล่มใน Word
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ส่วนรายการโครงงานที่กำลังดำเนินการทั้งหมด (Ongoing Projects) --}}
    <div class="teacher-card">
        <div class="teacher-card-header">
            <div class="teacher-card-title">
                <i class="fas fa-folder-open text-primary"></i>
                <span>โครงงานที่ยังไม่เสร็จสิ้นในการดูแล ({{ $totalOngoing }} กลุ่ม)</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
            {{-- กล่องพิมพ์คำค้นหาพร้อมปุ่มล้างคำค้นหา (x) --}}
            <div class="position-relative" style="width: 280px; max-width: 100%;">
                <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 14px; font-size: 13px;"></i>
                <input type="text" id="inputTeacherProjectSearch" class="form-control form-control-sm ps-5 pe-4 rounded-3 shadow-none bg-white"
                       placeholder="พิมพ์คำค้นหา..." style="height: 38px; font-size: 13px; border-color: #cbd5e1;">
                <button type="button" id="btnClearTeacherSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-3 d-none"
                        style="border: none; text-decoration: none;" title="ล้างคำค้นหา" onclick="clearTeacherSearch()">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>

            {{-- Checkbox สลับเปิด/ปิดไฮไลต์คำค้นหา --}}
            <label for="checkHighlightTeacherSearch" class="d-flex align-items-center gap-2 user-select-none bg-white border px-3 rounded-3 shadow-sm mb-0 text-nowrap"
                   style="border-color: #cbd5e1 !important; height: 38px; cursor: pointer;" title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                <span class="small text-secondary fw-medium" style="font-size: 12.5px;">ไฮไลต์คำค้นหา</span>
                <input class="form-check-input mt-0" type="checkbox" id="checkHighlightTeacherSearch" style="cursor: pointer; width: 1.15em; height: 1.15em;">
            </label>
        </div>
            
            {{-- แท็บตัวกรองบทบาทแบบคลิกสลับดูได้ทันที --}}
            <div class="d-flex gap-2">
                <button type="button" class="filter-btn active" onclick="filterProjects('all', this)">
                    ทั้งหมด ({{ $totalOngoing }})
                </button>
                <button type="button" class="filter-btn" onclick="filterProjects('president', this)">
                    👑 ประธาน ({{ $presidentCount }})
                </button>
                <button type="button" class="filter-btn" onclick="filterProjects('committee', this)">
                    👥 กรรมการ ({{ $committeeCount }})
                </button>
            </div>
        </div>

        <div class="teacher-card-body p-3 p-md-4">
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
                            $filterCategory = $isPresident ? 'president' : 'committee';
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 project-card-item" data-category="{{ $filterCategory }}">
                            <div class="project-item-card">
                                <div>
                                    {{-- ส่วนหัวการ์ด: ป้ายประเภท + ป้ายบทบาทของอาจารย์ --}}
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                        <span class="badge bg-light text-secondary border" style="font-size: 11px;">
                                            ปี {{ $p->project_year }} • {{ $p->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                                        </span>

                                        @if($isPresident)
                                            <span class="role-badge-president">
                                                <i class="fas fa-crown"></i> ประธานที่ปรึกษา
                                            </span>
                                        @else
                                            <span class="role-badge-committee">
                                                <i class="fas fa-user-check"></i> กรรมการสอบ
                                            </span>
                                        @endif
                                    </div>

                                    {{-- ชื่อโครงงาน --}}
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px; line-height: 1.4;">
                                        {{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}
                                    </h6>
                                    <p class="text-muted small mb-3" style="font-size: 12px; line-height: 1.3;">
                                        {{ $p->title_en ?: '-' }}
                                    </p>

                                    {{-- ข้อมูลสถานะเล่มเอกสารล่าสุด --}}
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded mb-3" style="background: #f8fafc; border: 1px solid #f1f5f9;">
                                        <small class="text-muted" style="font-size: 11.5px;">สถานะเล่ม:</small>
                                        @php
                                            $docStatus = $p->document->status ?? 'draft';
                                        @endphp
                                        @if($docStatus === 'submitted')
                                            <span class="doc-pill doc-pill-submitted">
                                                <i class="fas fa-clock"></i> ส่งตรวจแล้ว
                                            </span>
                                        @elseif($docStatus === 'approved')
                                            <span class="doc-pill doc-pill-approved">
                                                <i class="fas fa-check-circle"></i> อนุมัติแล้ว
                                            </span>
                                        @else
                                            <span class="doc-pill doc-pill-draft">
                                                <i class="fas fa-pencil-alt"></i> กำลังยกร่าง (Draft)
                                            </span>
                                        @endif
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
                                <div class="pt-3 border-top d-flex gap-2">
                                    <a href="{{ url('/teacher/document?project_id=' . $p->id) }}" class="btn btn-sm btn-outline-primary w-100 rounded-pill fw-medium" style="font-size: 12.5px;">
                                        <i class="fas fa-file-word me-1"></i> เปิดตรวจเอกสาร
                                    </a>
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
    // ตัวแปรสถานะบทบาทที่กำลังเลือก ('all', 'president', 'committee')
    let currentTeacherCategory = 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง (Universal Card Search & Highlight)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์
    | • ทำงาน: ผูก input, ปุ่มล้าง และ checkbox ไฮไลต์ เข้ากับเมธอด filterCards
    | • ทำงานต่อ: กรองการ์ดโครงงานและไฮไลต์คำค้นหาอัตโนมัติแบบ Real-Time
    */
    const teacherSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputTeacherProjectSearch',
        clearBtn: '#btnClearTeacherSearch',
        highlight: '#checkHighlightTeacherSearch',
        onSearch: function (query) {
            window.SearchBox.filterCards('#projectsGrid', '.project-card-item', query, {
                highlightToggle: '#checkHighlightTeacherSearch',
                extraFilter: function (card) {
                    const cat = card.getAttribute('data-category');
                    return currentTeacherCategory === 'all' || cat === currentTeacherCategory;
                }
            });
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: ปุ่มกรองบทบาทอาจารย์ (Role Filter)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผู้ใช้คลิกปุ่มแท็บบทบาท (ทั้งหมด / ประธาน / กรรมการ)
    | • ทำงาน: สลับคลาส active ของปุ่ม และอัปเดตตัวแปร currentTeacherCategory
    | • ทำงานต่อ: สั่งให้ SearchBox trigger การค้นหาซ้ำทันที
    */
    function filterProjects(category, btn) {
        currentTeacherCategory = category;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        if (teacherSearch) teacherSearch.trigger();
    }
</script>