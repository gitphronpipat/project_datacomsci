{{-- 
    หน้าหลัก Dashboard อาจารย์ (Teacher Dashboard)
    แสดงภาพรวมโครงงานที่ยังไม่เสร็จ (Ongoing) ที่อาจารย์รับผิดชอบ
    แยกตามบทบาท ประธานที่ปรึกษา / กรรมการสอบ พร้อมคิวเอกสารที่ส่งตรวจ
--}}

<style>
    /* สไตล์การ์ดภาพรวมสถิติ (Stat Cards) - แสดงข้อมูลอย่างเดียว ไม่เปลี่ยนสีหรือยกเมื่อชี้ */
    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 100%;
    }

    .stat-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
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

    /* ปุ่มเปิดดูเอกสารในกาด: Hover เติมสีทึบ + ตัวอักษรขาวเหมือนปุ่ม PDF */
    .btn-doc-action {
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-doc-action.btn-outline-primary:hover,
    .btn-doc-action.btn-outline-primary:focus {
        background-color: #0d6efd !important;
        color: #ffffff !important;
        border-color: #0d6efd !important;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.22) !important;
    }
    .btn-doc-action.btn-outline-info:hover,
    .btn-doc-action.btn-outline-info:focus {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        border-color: #0284c7 !important;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.22) !important;
    }
    .btn-doc-action.btn-outline-success:hover,
    .btn-doc-action.btn-outline-success:focus {
        background-color: #198754 !important;
        color: #ffffff !important;
        border-color: #198754 !important;
        box-shadow: 0 2px 6px rgba(25, 135, 84, 0.22) !important;
    }
    .btn-doc-action.btn-outline-warning:hover,
    .btn-doc-action.btn-outline-warning:focus {
        background-color: #f59e0b !important;
        color: #ffffff !important;
        border-color: #f59e0b !important;
        box-shadow: 0 2px 6px rgba(245, 158, 11, 0.22) !important;
    }
    .btn-doc-action.btn-outline-warning:hover i,
    .btn-doc-action.btn-outline-warning:focus i {
        color: #ffffff !important;
    }
    .btn-doc-review {
        background-color: #fffbeb !important;
        color: #b45309 !important;
        border: 1px solid #f59e0b !important;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-doc-review:hover,
    .btn-doc-review:focus {
        background-color: #d97706 !important;
        color: #ffffff !important;
        border-color: #d97706 !important;
        box-shadow: 0 2px 6px rgba(217, 119, 6, 0.22) !important;
    }
    .btn-doc-exam {
        background-color: #f0f9ff !important;
        color: #0369a1 !important;
        border: 1px solid #0ea5e9 !important;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-doc-exam:hover,
    .btn-doc-exam:focus {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        border-color: #0284c7 !important;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.22) !important;
    }

    @media (max-width: 767.98px) {
        .teacher-card-header {
            padding: 0.9rem 0.9rem 0 0.9rem;
        }
        .teacher-card-header .unified-search-box {
            width: 100% !important;
        }
        .teacher-card-header .filter-input-group {
            flex: 1 1 calc(50% - 4px);
            min-width: 145px;
        }
        .teacher-card-header .filter-input-group .custom-select-smooth,
        .teacher-card-header .filter-input-group .custom-select-wrapper {
            max-width: none !important;
            width: 100% !important;
        }
    }

    @media (max-width: 420px) {
        .teacher-card-header .filter-input-group {
            flex: 1 1 100%;
        }
    }
</style>

<div class="container-fluid">

    {{-- หัวข้อหน้ามาตรฐานระบบ (.page-heading h3) พร้อมป้ายปีการศึกษา --}}
    <div class="page-heading mb-3 py-2">
        <div class="row align-items-center gy-2">
            <div class="col-12">
                <h3 class="m-0">
                    <i class="fas fa-tasks me-2"></i>จัดการโครงงานอาจารย์และเจ้าหน้าที่
                </h3>
                <p class="m-0 mt-1">
                    @if (!empty($selectedTeacher))
                        กำลังดูเฉพาะโครงงานของอาจารย์: <strong class="text-primary">{{ $selectedTeacher->name }}</strong>
                    @elseif(!empty($selectedOfficer))
                        กำลังดูโครงงานในความรับผิดชอบของเจ้าหน้าที่: <strong
                            class="text-primary">{{ $selectedOfficer->name }}</strong>
                        ({{ $selectedOfficer->officer_duty === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }})
                    @else
                        ติดตามความคืบหน้าโครงงานทุกสถานะและตรวจสอบเอกสารของอาจารย์และเจ้าหน้าที่ในระบบ
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- การ์ดสรุปสถิติภาพรวม 3 การ์ดใหญ่ (คงดีไซน์เดียวกันทั้งโหมดภาพรวมและโหมดกรองรายอาจารย์) --}}
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4">
        {{-- การ์ด 1: โครงงานทั้งหมด / โครงงานที่ดูแล และประเภทวิชา (+ บทบาทเมื่อกรองรายอาจารย์) --}}
        <div class="col">
            <div class="stat-card d-flex flex-column align-items-stretch justify-content-start h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div>
                        <span class="stat-card-title d-block">
                            {{ !empty($selectedTeacherId) ? 'โครงงานที่ดูแล' : 'โครงงานทั้งหมด' }}
                            ({{ ($selectedYear ?? 'all') === 'all' ? 'ทุกปี' : 'ปี ' . $selectedYear }})
                        </span>
                        <h3 class="fw-bold text-dark mb-0">{{ number_format($totalOngoing) }} <span
                                class="fs-6 fw-normal stat-card-unit">กลุ่ม</span></h3>
                    </div>
                    <div class="stat-icon-wrap" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
                <div class="stat-badge-grid">
                    <span class="badge stat-pill-primary">
                        <span class="stat-badge-label"><i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ</span>
                        <span class="stat-badge-val">{{ number_format($normalProjectCount ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-success">
                        <span class="stat-badge-label"><i class="fas fa-building me-1"></i>สหกิจศึกษา</span>
                        <span class="stat-badge-val">{{ number_format($coopCount ?? 0) }}</span>
                    </span>
                    @if (!empty($selectedTeacherId))
                        <span class="badge stat-pill-info">
                            <span class="stat-badge-label"><i class="fas fa-crown me-1"></i>ประธาน</span>
                            <span class="stat-badge-val">{{ number_format($presidentCount ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-secondary">
                            <span class="stat-badge-label"><i class="fas fa-user-check me-1"></i>กรรมการ</span>
                            <span class="stat-badge-val">{{ number_format($committeeCount ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-secondary stat-badge-span-2">
                            <span class="stat-badge-label"><i class="fas fa-user-friends me-1"></i>พิเศษ</span>
                            <span class="stat-badge-val">{{ number_format($specialCount ?? 0) }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- การ์ด 2: สถานะโครงงานครบทั้ง 7 สถานะ (อิงธีม .stat-pill-* ส่วนกลาง) --}}
        <div class="col">
            <div class="stat-card d-flex flex-column align-items-stretch justify-content-start h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div>
                        <span class="stat-card-title d-block">สถานะโครงงาน</span>
                        <h3 class="fw-bold text-dark mb-0">{{ number_format($totalOngoing) }} <span
                                class="fs-6 fw-normal stat-card-unit">กลุ่ม</span></h3>
                    </div>
                    <div class="stat-icon-wrap" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <div class="stat-badge-grid">
                    <span class="badge stat-pill-warning">
                        <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>ดำเนินการ</span>
                        <span class="stat-badge-val">{{ number_format($statusWaitCount ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-purple">
                        <span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 50%</span>
                        <span class="stat-badge-val">{{ number_format($waitingExam50Count ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-info">
                        <span class="stat-badge-label"><i class="fas fa-hourglass-half me-1"></i>ผ่าน 50%</span>
                        <span class="stat-badge-val">{{ number_format($statusPassed50Count ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-teal">
                        <span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 100%</span>
                        <span class="stat-badge-val">{{ number_format($waitingExam100Count ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-success">
                        <span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ผ่าน 100%</span>
                        <span class="stat-badge-val">{{ number_format($statusSuccessCount ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-primary">
                        <span class="stat-badge-label"><i class="fas fa-globe me-1"></i>เผยแพร่</span>
                        <span class="stat-badge-val">{{ number_format($statusPublishCount ?? 0) }}</span>
                    </span>
                    <span class="badge stat-pill-danger stat-badge-span-2">
                        <span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ยกเลิก</span>
                        <span class="stat-badge-val">{{ number_format($statusCancelCount ?? 0) }}</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- การ์ด 3: คิวเอกสารรอตรวจ --}}
        <div class="col">
            <div class="stat-card d-flex flex-column align-items-stretch justify-content-start h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div>
                        <span class="stat-card-title d-block">
                            {{ !empty($selectedTeacherId) ? 'คิวเอกสารของอาจารย์ท่านนี้' : 'คิวเอกสารรอตรวจ' }}
                        </span>
                        <h3 class="fw-bold text-dark mb-0">
                            {{ !empty($selectedTeacherId) ? number_format($waitingMyReviewCount ?? 0) : number_format(($waitingTeacherCount ?? 0) + ($waitingOfficerCount ?? 0)) }}
                            <span class="fs-6 fw-normal stat-card-unit">เล่ม</span>
                        </h3>
                    </div>
                    <div class="stat-icon-wrap" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                        <i class="fas fa-file-signature"></i>
                    </div>
                </div>
                <div class="stat-badge-grid">
                    @if (!empty($selectedTeacherId))
                        <span class="badge stat-pill-warning">
                            <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>รออาจารย์ตรวจ</span>
                            <span class="stat-badge-val">{{ number_format($waitingMyReviewCount ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-success">
                            <span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ตรวจแล้ว</span>
                            <span class="stat-badge-val">{{ number_format($reviewedByMeCount ?? 0) }}</span>
                        </span>
                    @else
                        <span class="badge stat-pill-warning">
                            <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>รออาจารย์ตรวจ</span>
                            <span class="stat-badge-val">{{ number_format($waitingTeacherCount ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-info">
                            <span class="stat-badge-label"><i class="fas fa-paper-plane me-1"></i>รอเจ้าหน้าที่อนุมัติ</span>
                            <span class="stat-badge-val">{{ number_format($waitingOfficerCount ?? 0) }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ส่วนรายการโครงงานทั้งหมด --}}
    <div class="teacher-card">
        {{-- ก่อนหน้า: ส่วนหัวการ์ดรายการโครงงานของ Admin --}}
        {{-- ทำงาน: แบ่งเป็น 2 แถวมีเส้นบางคั่น แถวบนเป็นชื่อหัวข้อ + กล่องค้นหา, แถวล่างเป็นชุดตัวกรองทั้งหมด --}}
        {{-- ถัดไป: แสดงกริดการ์ดโครงงานด้านล่าง --}}
        <div class="teacher-card-header d-block">
            {{-- แถวที่ 1: หัวข้อโครงงาน (ซ้าย) + กล่องค้นหาและไฮไลต์ (ขวา) พร้อมเส้นบางๆ คั่นด้านล่าง --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 border-bottom"
                style="border-color: #e2e8f0 !important;">
                <div class="teacher-card-title">
                    <i class="fas fa-folder-open text-primary"></i>
                    <span>โครงงานปี พ.ศ. {{ $selectedYear }} ({{ $totalOngoing }} กลุ่ม)</span>
                </div>

                {{-- กล่องค้นหาและสลับไฮไลต์คำค้นหาแบบรวมชิ้นเดียว (Unified Search & Highlight Bar) --}}
                <div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm"
                    style="height: 38px; border-color: #cbd5e1 !important; width: 300px; max-width: 100%; transition: border-color 0.2s, box-shadow 0.2s;">
                    {{-- ฝั่งซ้าย: ไอคอนค้นหา + ช่องพิมพ์คำค้นหา + ปุ่มล้างคำ (x) --}}
                    <div class="position-relative flex-grow-1 h-100 d-flex align-items-center">
                        <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted"
                            style="left: 10px; font-size: 12px;"></i>
                        <input type="text" id="inputTeacherProjectSearch"
                            class="form-control form-control-sm border-0 shadow-none bg-transparent ps-4 pe-3 h-100"
                            value="{{ request('search', '') }}"
                            placeholder="พิมพ์คำค้นหา..." style="font-size: 13.5px; padding-left: 27px !important;">
                        <button type="button" id="btnClearTeacherSearch"
                            class="btn btn-link position-absolute top-50 translate-middle-y end-0 p-0 pe-2 d-none"
                            style="border: none; text-decoration: none; z-index: 4; color: #64748b;" title="ล้างคำค้นหา"
                            onclick="var el=document.getElementById('inputTeacherProjectSearch');if(el){el.value='';el.dispatchEvent(new Event('input'));}">
                            <i class="fas fa-times" style="font-size: 13px;"></i>
                        </button>
                    </div>

                    {{-- เส้นคั่นแนวตั้งระหว่างช่องค้นหากับตัวเลือกไฮไลต์ --}}
                    <div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>

                    {{-- ฝั่งขวา: ป้ายและเช็กบ็อกซ์เปิด/ปิดไฮไลต์คำค้นหา --}}
                    <label for="checkHighlightTeacherSearch"
                        class="d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100"
                        style="cursor: pointer; padding-left: 7px; padding-right: 7px; gap: 5px; border-top-right-radius: 0.5rem; border-bottom-right-radius: 0.5rem;"
                        title="เปิด/ปิดไฮไลต์คำที่ค้นหาในการ์ดโครงงาน">
                        <span class="text-secondary fw-medium" style="font-size: 11.5px;">ไฮไลต์</span>
                        <input class="form-check-input mt-0" type="checkbox" id="checkHighlightTeacherSearch"
                            style="cursor: pointer; width: 1.05em; height: 1.05em;">
                    </label>
                </div>
            </div>

            {{-- แถวที่ 2: แถบตัวกรองทั้งหมด (ปี, อาจารย์, เจ้าหน้าที่, ประเภท, สถานะโครงงาน, สถานะเล่ม, บทบาท) --}}
            <div class="d-flex align-items-center flex-wrap pt-3 pb-1" style="gap: 8px !important;">
                {{-- [บล็อกตัวกรอง 0.1: ปีการศึกษา (Server-side Filter)] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-primary" title="เลือกปีการศึกษา">
                        <i class="fas fa-calendar-alt"></i>
                    </span>
                    <select id="selectInfoProjectYear" class="custom-select-smooth" title="เลือกปีการศึกษา"
                        style="max-width: 165px; text-overflow: ellipsis;" onchange="applyAdminServerFilters()">
                        @if (!empty($availableYears))
                            @foreach ($availableYears as $yr)
                                <option value="{{ $yr }}"
                                    {{ (string) ($selectedYear ?? '') === (string) $yr ? 'selected' : '' }}>
                                    ปี พ.ศ. {{ $yr }}{{ $loop->first ? ' (ล่าสุด)' : '' }}
                                </option>
                            @endforeach
                        @else
                            <option value="{{ $selectedYear }}" selected>ปี พ.ศ. {{ $selectedYear }} (ล่าสุด)
                            </option>
                        @endif
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 0.2: ตัวเลือกอาจารย์และเจ้าหน้าที่รวมในช่องเดียว (Server-side Filter)] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-info"
                        title="เลือกอาจารย์หรือเจ้าหน้าที่">
                        <i class="fas fa-users"></i>
                    </span>
                    <select id="selectStaffSubmit" class="custom-select-smooth" title="เลือกอาจารย์หรือเจ้าหน้าที่"
                        style="max-width: 185px; text-overflow: ellipsis;" onchange="applyAdminServerFilters()">
                        <option value="">อาจารย์ / เจ้าหน้าที่ทุกคน</option>
                        @if (!empty($teachers))
                            @foreach ($teachers as $t)
                                @php
                                    /** @var object $t */
                                @endphp
                                <option value="teacher_{{ data_get($t, 'id') }}"
                                    {{ !empty($selectedTeacherId) && $selectedTeacherId == data_get($t, 'id') ? 'selected' : '' }}>
                                    อาจารย์: {{ data_get($t, 'name') }}
                                </option>
                            @endforeach
                        @endif
                        @if (!empty($officers))
                            @foreach ($officers as $off)
                                @php
                                    $dutyBadge =
                                        $off->officer_duty === 'coop'
                                            ? 'สหกิจศึกษา'
                                            : ($off->officer_duty === 'project'
                                                ? 'การเรียนรู้อิสระ'
                                                : 'ทั้งหมด');
                                @endphp
                                <option value="officer_{{ $off->id }}"
                                    {{ !empty($selectedOfficerId) && $selectedOfficerId == $off->id ? 'selected' : '' }}>
                                    เจ้าหน้าที่: {{ $off->name }} ({{ $dutyBadge }})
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
                    <select id="selectInfoProjectType" class="custom-select-smooth" title="เลือกประเภทวิชา"
                        style="max-width: 185px; text-overflow: ellipsis;">
                        <option value="all">ทุกประเภท ({{ $totalOngoing }})</option>
                        <option value="project">การเรียนรู้อิสระ ({{ $normalProjectCount ?? 0 }})</option>
                        <option value="coop">สหกิจศึกษา ({{ $coopCount ?? 0 }})</option>
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 2: สถานะโครงงาน (ทุกสถานะ)] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-primary" title="สถานะโครงงาน">
                        <i class="fas fa-flag"></i>
                    </span>
                    <select id="selectInfoProjectStage" class="custom-select-smooth" title="เลือกสถานะโครงงาน"
                        style="max-width: 150px; text-overflow: ellipsis;">
                        <option value="all">ทุกสถานะโครงงาน</option>
                        <option value="wait">กำลังดำเนินการ ({{ $statusWaitCount ?? 0 }})</option>
                        <option value="waiting_exam_50">รอสอบ 50% ({{ $waitingExam50Count ?? 0 }})</option>
                        <option value="passed_50">ผ่าน 50% ({{ $statusPassed50Count ?? 0 }})</option>
                        <option value="waiting_exam_100">รอสอบ 100% ({{ $waitingExam100Count ?? 0 }})</option>
                        <option value="success">ผ่านสมบูรณ์ ({{ $statusSuccessCount ?? 0 }})</option>
                        <option value="publish">เผยแพร่แล้ว ({{ $statusPublishCount ?? 0 }})</option>
                        <option value="cancel">ยกเลิก ({{ $statusCancelCount ?? 0 }})</option>
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 3: สถานะการตรวจเล่ม สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-warning" title="สถานะการตรวจเล่ม">
                        <i class="fas fa-tasks"></i>
                    </span>
                    <select id="selectInfoProjectStatus" class="custom-select-smooth" title="เลือกสถานะการตรวจเล่ม"
                        style="max-width: 150px; text-overflow: ellipsis;">
                        <option value="all">ทุกสถานะเล่ม</option>
                        <option value="waiting">รออาจารย์ตรวจ ({{ $waitingMyReviewCount }})</option>
                        <option value="forwarded_to_officer">รอเจ้าหน้าที่ ({{ $waitingOfficerCount ?? 0 }})</option>
                        <option value="approved">ตรวจแล้ว ({{ $reviewedByMeCount }})</option>
                        <option value="draft">กำลังยกร่าง</option>
                        <option value="none">ยังไม่สร้างเล่ม</option>
                    </select>
                </div>

                {{-- [บล็อกตัวกรอง 4: บทบาท/ที่ปรึกษา สไตล์มาตรฐานระบบ] --}}
                <div class="filter-input-group">
                    <span class="input-group-text bg-light border-end-0 text-primary"
                        title="บทบาทอาจารย์ที่ปรึกษา/กรรมการ">
                        <i class="fas fa-user-tie"></i>
                    </span>
                    <select id="selectInfoProjectRole" class="custom-select-smooth" title="เลือกบทบาทอาจารย์"
                        style="max-width: 130px; text-overflow: ellipsis;">
                        <option value="all" {{ request('role', 'all') === 'all' ? 'selected' : '' }}>ทุกบทบาทอาจารย์</option>
                        <option value="president" {{ request('role') === 'president' ? 'selected' : '' }}>ประธานที่ปรึกษา ({{ $presidentCount }})</option>
                        <option value="committee" {{ request('role') === 'committee' ? 'selected' : '' }}>กรรมการ ({{ $committeeCount }})</option>
                        <option value="special" {{ request('role') === 'special' ? 'selected' : '' }}>ที่ปรึกษาพิเศษ ({{ $specialCount }})</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="teacher-card-body pt-3 pb-4 px-3 px-md-4">
            @if ($projects->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-folder-minus text-muted mb-3" style="font-size: 48px;"></i>
                    <h6 class="fw-bold text-dark">ยังไม่มีโครงงานที่กำลังดำเนินการในความดูแล</h6>
                    <p class="m-0 mt-1">เมื่อได้รับการมอบหมายเป็นที่ปรึกษาหรือกรรมการ โครงงานจะแสดงที่นี่โดยอัตโนมัติ
                    </p>
                </div>
            @else
                <div class="row g-3" id="projectsGrid">
                    @foreach ($projects as $p)
                        @php
                            $isPresident = in_array('president', $p->teacher_roles);
                            $isCommittee =
                                in_array('committee', $p->teacher_roles) ||
                                in_array('committee_1', $p->teacher_roles) ||
                                in_array('committee_2', $p->teacher_roles);
                            $isSpecial = !empty($p->is_special);
                            $rolesString = implode(' ', $p->teacher_roles);
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 project-card-item" data-category="{{ $rolesString }}"
                            data-review="{{ $p->review_filter_status ?? 'none' }}"
                            data-project-status="{{ $p->status_project ?? 'wait' }}"
                            data-type="{{ $p->type === 'coop' ? 'coop' : 'project' }}">
                            {{--
                            |--------------------------------------------------------------------------
                            | [บล็อก: การ์ดโครงงานสไตล์โมเดิร์น (Modern Project Card)]
                            |--------------------------------------------------------------------------
                            | • ทำงานก่อน: วนลูป $projects และตรวจสอบบทบาทอาจารย์ในกลุ่ม
                            | • ทำงาน: แสดงข้อมูลโครงงาน ป้ายปี/บทบาท กล่องสถานะ รายชื่ออาจารย์ และสมาชิกนักศึกษา
                            | • ทำงานต่อ: ปุ่มกดตรวจเล่ม/เปิดดูเล่มเอกสารตามสถานะของกลุ่ม
                            --}}
                            <div class="card h-100 border rounded-4 shadow-sm hover-lift bg-white d-flex flex-column"
                                style="transition: all 0.25s ease;">
                                <div class="card-body p-3.5 d-flex flex-column">

                                    {{-- แถวด้านบน: ป้ายปีการศึกษา + ป้ายบทบาทของอาจารย์ --}}
                                    <div
                                        class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                                        <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill"
                                            style="font-size: 11px;">
                                            ปี {{ $p->project_year }} •
                                            {{ $p->type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}
                                        </span>

                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            @if ($isPresident)
                                                <span
                                                    class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-crown me-1"></i> ประธานที่ปรึกษา
                                                </span>
                                            @endif
                                            @if ($isCommittee)
                                                <span
                                                    class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-user-check me-1"></i> กรรมการสอบ
                                                </span>
                                            @endif
                                            @if ($isSpecial)
                                                <span
                                                    class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-star me-1"></i> ที่ปรึกษาพิเศษ
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- ชื่อโครงงานภาษาไทย --}}
                                    <h6 class="fw-bold text-dark mb-1 line-clamp-2"
                                        style="line-height: 1.45; font-size: 15px;" title="{{ $p->title_th }}">
                                        {{ $p->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}
                                    </h6>

                                    {{-- ชื่อโครงงานภาษาอังกฤษ --}}
                                    <p class="text-muted small line-clamp-1 mb-2" style="font-size: 12px;"
                                        title="{{ $p->title_en }}">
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
                                        $isCoop = $p->type === 'coop';
                                        $stProject = $p->status_project ?? 'wait';
                                        $doc = $p->document;
                                        $docStatus = $doc->status ?? 'none';
                                        $isDocSub = in_array($docStatus, [
                                            'submitted',
                                            'forwarded_to_officer',
                                            'waiting_exam',
                                        ]);
                                        $hasDoc = !empty($doc) && $docStatus !== 'none';

                                        if ($isCoop) {
                                            $maxSteps = 4;
                                            if ($stProject === 'publish') {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 100;
                                            } elseif ($stProject === 'success') {
                                                $currentStepIndex = 3;
                                                $stepProgressPercent = 67;
                                            } elseif ($stProject === 'waiting_exam_100' || $isDocSub) {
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
                                            if ($stProject === 'publish') {
                                                $currentStepIndex = 5;
                                                $stepProgressPercent = 100;
                                            } elseif ($stProject === 'success') {
                                                $currentStepIndex = 4;
                                                $stepProgressPercent = 75;
                                            } elseif (in_array($stProject, ['passed_50', 'waiting_exam_100'])) {
                                                $currentStepIndex = 3;
                                                $stepProgressPercent = 50;
                                            } elseif ($stProject === 'waiting_exam_50' || $isDocSub) {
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

                                    @php
                                        // เตรียมข้อมูล JSON สำหรับ Popover แสดงรายละเอียดขั้นตอนเมื่อชี้เมาส์ที่ .turtle-track-wrapper
                                        $rawDocApprovals =
                                            $p->document && !empty($p->document->teacher_approvals)
                                                ? (json_decode($p->document->teacher_approvals, true) ?:
                                                [])
                                                : [];
                                        $rawRevReq =
                                            $p->document && !empty($p->document->revision_requests)
                                                ? (json_decode($p->document->revision_requests, true) ?:
                                                [])
                                                : [];

                                        $teacherDetailList = [];
                                        $teacherSlots = [
                                            [
                                                'id' => $p->advisor_president_id ?? null,
                                                'name' => $p->president_name ?? '-',
                                                'role' => 'ประธาน',
                                            ],
                                            [
                                                'id' => $p->advisor_committee_1_id ?? null,
                                                'name' => $p->committee1_name ?? '-',
                                                'role' => 'กรรมการ 1',
                                            ],
                                            [
                                                'id' => $p->advisor_committee_2_id ?? null,
                                                'name' => $p->committee2_name ?? '-',
                                                'role' => 'กรรมการ 2',
                                            ],
                                        ];
                                        foreach ($teacherSlots as $slot) {
                                            if (empty($slot['id']) || $slot['name'] === '-') {
                                                continue;
                                            }
                                            $tidStr = (string) $slot['id'];
                                            $tState = 'idle';
                                            $tLabel = 'ยังไม่ส่ง';
                                            if (isset($rawDocApprovals[$tidStr])) {
                                                $tState = 'approved';
                                                $tLabel = 'อนุมัติแล้ว';
                                            } elseif (
                                                !empty($rawRevReq[$tidStr]) &&
                                                empty($rawRevReq[$tidStr]['resolved'])
                                            ) {
                                                $tState = 'revision';
                                                $tLabel = 'ขอแก้ไข';
                                            } elseif ($docStatus === 'submitted') {
                                                $tState = 'waiting';
                                                $tLabel = 'รอตรวจ';
                                            } elseif (
                                                in_array($docStatus, [
                                                    'forwarded_to_officer',
                                                    'waiting_exam',
                                                    'approved',
                                                    'success_approved',
                                                ])
                                            ) {
                                                $tState = 'approved';
                                                $tLabel = 'อนุมัติแล้ว';
                                            }
                                            $teacherDetailList[] = [
                                                'role' => $slot['role'],
                                                'name' => $slot['name'],
                                                'state' => $tState,
                                                'label' => $tLabel,
                                            ];
                                        }

                                        $stStudentLabel = !$hasDoc
                                            ? 'ยังไม่สร้างเอกสาร'
                                            : ($docStatus === 'draft'
                                                ? 'กำลังยกร่าง/แก้ไข'
                                                : 'ส่งตรวจแล้ว');
                                        $stStudentCls = !$hasDoc
                                            ? 'turtle-pill-idle'
                                            : ($docStatus === 'draft'
                                                ? 'turtle-pill-wait'
                                                : 'turtle-pill-done');

                                        $stOfficerLabel = 'ยังไม่ถึงขั้นตอน';
                                        $stOfficerCls = 'turtle-pill-idle';
                                        if ($docStatus === 'forwarded_to_officer') {
                                            $stOfficerLabel = 'รอเจ้าหน้าที่ตรวจเอกสาร';
                                            $stOfficerCls = 'turtle-pill-wait';
                                        } elseif (
                                            in_array($docStatus, ['waiting_exam', 'approved', 'success_approved']) ||
                                            in_array($stProject, ['success', 'publish'])
                                        ) {
                                            $stOfficerLabel = 'เจ้าหน้าที่อนุมัติเอกสารแล้ว';
                                            $stOfficerCls = 'turtle-pill-done';
                                        }

                                        $stExamLabel = 'ยังไม่ถึงรอบสอบ';
                                        $stExamCls = 'turtle-pill-idle';
                                        if ($stProject === 'cancel') {
                                            $stExamLabel = 'ยกเลิกโครงงาน';
                                            $stExamCls = 'turtle-pill-fix';
                                        } elseif ($stProject === 'publish') {
                                            $stExamLabel = 'เผยแพร่แล้ว';
                                            $stExamCls = 'turtle-pill-done';
                                        } elseif ($stProject === 'success') {
                                            $stExamLabel = 'สอบผ่านสมบูรณ์ 100%';
                                            $stExamCls = 'turtle-pill-done';
                                        } elseif ($stProject === 'waiting_exam_100') {
                                            $stExamLabel = $isCoop ? 'รอสอบสหกิจศึกษา' : 'รอสอบ 100%';
                                            $stExamCls = 'turtle-pill-exam100';
                                        } elseif ($stProject === 'passed_50') {
                                            $stExamLabel = 'สอบ 50% ผ่านแล้ว';
                                            $stExamCls = 'turtle-pill-done';
                                        } elseif ($stProject === 'waiting_exam_50') {
                                            $stExamLabel = 'รอสอบ 50%';
                                            $stExamCls = 'turtle-pill-exam';
                                        }

                                        $turtleDetail = [
                                            'status_project' => $stProject,
                                            'doc_status' => $docStatus,
                                            'is_coop' => $isCoop,
                                            'has_doc' => $hasDoc,
                                            'round_label' => $isCoop
                                                ? 'สหกิจศึกษา'
                                                : (in_array($stProject, ['passed_50', 'waiting_exam_100'])
                                                    ? 'รอบ 100%'
                                                    : 'รอบ 50%'),
                                            'student_label' => $stStudentLabel,
                                            'student_cls' => $stStudentCls,
                                            'teachers' => $teacherDetailList,
                                            'officer_label' => $stOfficerLabel,
                                            'officer_cls' => $stOfficerCls,
                                            'exam_label' => $stExamLabel,
                                            'exam_cls' => $stExamCls,
                                        ];
                                    @endphp

                                    <div class="turtle-track-wrapper mb-3 p-2 rounded-3 bg-white border shadow-2xs position-relative"
                                        style="border-color: #e2e8f0 !important;"
                                        data-turtle-detail="{{ json_encode($turtleDetail, JSON_UNESCAPED_UNICODE) }}">
                                        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                                            <span
                                                class="small fw-bold text-dark d-flex align-items-center gap-1"
                                                style="font-size: 11px;">
                                                <i class="fas fa-route text-primary"></i> การดำเนินงาน:
                                            </span>
                                            @php
                                                $isWaitExam50Pill = ($stProject === 'waiting_exam_50') || ($docStatus === 'waiting_exam' && !$isCoop && $stProject === 'wait');
                                                $isWaitExam100Pill = ($stProject === 'waiting_exam_100') || ($docStatus === 'waiting_exam' && ($isCoop || $stProject === 'passed_50'));
                                            @endphp
                                            <span
                                                class="badge rounded-pill px-2 py-0.5 {{ $isWaitExam50Pill ? 'stat-pill-purple' : ($isWaitExam100Pill ? 'stat-pill-teal' : ($stProject !== 'cancel' && $hasDoc && $currentStepIndex < $maxSteps - 1 ? 'stat-pill-warning' : '')) }}"
                                                style="font-size: 10px; font-weight: 600; {{ !$isWaitExam50Pill && !$isWaitExam100Pill && !($stProject !== 'cancel' && $hasDoc && $currentStepIndex < $maxSteps - 1) ? 'background-color: ' . ($stProject === 'cancel' ? '#fef2f2' : (!$hasDoc ? '#f8fafc' : ($currentStepIndex >= $maxSteps ? '#ecfdf5' : '#eff6ff'))) . '; color: ' . ($stProject === 'cancel' ? '#dc2626' : (!$hasDoc ? '#64748b' : ($currentStepIndex >= $maxSteps ? '#059669' : '#2563eb'))) . '; border: 1px solid ' . ($stProject === 'cancel' ? '#fecaca' : (!$hasDoc ? '#cbd5e1' : ($currentStepIndex >= $maxSteps ? '#a7f3d0' : '#bfdbfe'))) . ';' : '' }}">
                                                @if ($stProject === 'cancel')
                                                    ❌ ยกเลิกโครงงาน
                                                @elseif ($isWaitExam50Pill)
                                                    📅 รอสอบ 50%
                                                @elseif ($isWaitExam100Pill)
                                                    📅 {{ $isCoop ? 'รอสอบสหกิจศึกษา' : 'รอสอบ 100%' }}
                                                @elseif(!$hasDoc)
                                                    <span style="filter: grayscale(100%);">🐢</span> ยังไม่เริ่มร่าง
                                                @elseif($currentStepIndex === 1)
                                                    🐢 กำลังยกร่างเล่ม
                                                @elseif($currentStepIndex === 2)
                                                    🐢 {{ $isCoop ? 'ส่งตรวจเล่ม' : 'ส่งตรวจรอบ 50%' }}
                                                @elseif($currentStepIndex === 3)
                                                    @if ($isCoop)
                                                        🏆 ผ่านสมบูรณ์แล้ว
                                                    @elseif($stProject === 'passed_50' && !$isDocSub)
                                                        🐢 ผ่าน 50% (จัดทำรอบ 100%)
                                                    @else
                                                        🐢 ส่งตรวจรอบ 100%
                                                    @endif
                                                @elseif($currentStepIndex === 4)
                                                    @if ($isCoop)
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
                                            <div class="stepper-line-bg"
                                                style="position: absolute; top: 12px; left: 16px; right: 16px; height: 3px; background: #e2e8f0; z-index: 1; border-radius: 2px;">
                                            </div>
                                            <div class="stepper-line-fill"
                                                style="position: absolute; top: 12px; left: 16px; width: calc({{ $stepProgressPercent }}% * (100% - 32px) / 100); height: 3px; background: linear-gradient(90deg, #3b82f6, #10b981); z-index: 2; border-radius: 2px; transition: width 0.4s ease;">
                                            </div>

                                            <div class="d-flex align-items-center justify-content-between position-relative"
                                                style="z-index: 3;">
                                                @foreach ($stepsList as $idx => $step)
                                                    @php
                                                        $isPassed = $idx < $currentStepIndex;
                                                        $isCurrent = $idx === $currentStepIndex;
                                                        $isWaitingStart = !$hasDoc && $idx === 1;
                                                        if ($isCoop) {
                                                            $stepKeyMap = [
                                                                1 => 'draft',
                                                                2 => 'exam_coop',
                                                                3 => 'success',
                                                                4 => 'publish',
                                                            ];
                                                        } else {
                                                            $stepKeyMap = [
                                                                1 => 'draft',
                                                                2 => 'exam_50',
                                                                3 => 'exam_100',
                                                                4 => 'success',
                                                                5 => 'publish',
                                                            ];
                                                        }
                                                        $stepKey = $stepKeyMap[$idx] ?? 'draft';
                                                    @endphp
                                                    <div class="d-flex flex-column align-items-center position-relative"
                                                        style="width: 28px;">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-2xs"
                                                            data-step-key="{{ $stepKey }}"
                                                            data-step-label="{{ $step['label'] }}"
                                                            style="width: 22px; height: 22px; font-size: 10px; font-weight: bold; transition: all 0.2s ease;
                                                                    background-color: {{ $isWaitingStart ? '#f1f5f9' : ($isPassed ? '#10b981' : ($isCurrent ? '#eff6ff' : '#ffffff')) }};
                                                                    color: {{ $isWaitingStart ? '#475569' : ($isPassed ? '#ffffff' : ($isCurrent ? '#2563eb' : '#94a3b8')) }};
                                                                    border: 2px {{ $isWaitingStart ? 'dashed #94a3b8' : 'solid' }} {{ $isWaitingStart ? '#94a3b8' : ($isPassed ? '#10b981' : ($isCurrent ? '#3b82f6' : '#cbd5e1')) }};
                                                                    {{ $isCurrent && !$isWaitingStart ? 'box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);' : '' }}">
                                                            @if ($isWaitingStart)
                                                                <span
                                                                    style="font-size: 11px; line-height: 1; filter: grayscale(100%) contrast(150%);">🐢</span>
                                                            @elseif($isPassed)
                                                                <i class="fas fa-check" style="font-size: 9px;"></i>
                                                            @elseif($isCurrent && $idx < $maxSteps - 1)
                                                                <span style="font-size: 11px; line-height: 1;">🐢</span>
                                                            @elseif($isCurrent && $idx === $maxSteps - 1 && $stProject === 'success')
                                                                <i class="fas fa-trophy"
                                                                    style="font-size: 9.5px; color: #d97706;"></i>
                                                            @elseif($isCurrent && $idx === $maxSteps)
                                                                <i class="fas fa-globe"
                                                                    style="font-size: 9.5px; color: #2563eb;"></i>
                                                            @else
                                                                <i class="fas {{ $step['icon'] }}"
                                                                    style="font-size: 9px;"></i>
                                                            @endif
                                                        </div>
                                                        <span class="mt-1 text-center"
                                                            style="font-size: 9px; white-space: nowrap; line-height: 1.2;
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
                                        $isWaiting = $revStatus === 'waiting';
                                        $isApproved = $revStatus === 'approved';
                                        $doc = $p->document;
                                        $docStatus = $doc->status ?? 'none';
                                        $isDocSubmitted =
                                            in_array($docStatus, [
                                                'submitted',
                                                'forwarded_to_officer',
                                                'waiting_exam',
                                            ]) || $isApproved;
                                    @endphp

                                    {{-- สถานะเล่มเอกสารและวันเวลา (ไม่มีกรอบกล่องล้อมรอบ) --}}
                                    <div class="mb-3 px-1">
                                        <!-- แถวบน: สถานะเล่มเอกสาร -->
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom"
                                            style="border-color: #f1f5f9 !important;">
                                            <div class="d-flex align-items-center gap-2 text-muted"
                                                style="font-size: 11px;">
                                                <i class="fas fa-file-alt text-secondary"></i>
                                                <span class="fw-bold text-dark">สถานะเล่ม:</span>
                                            </div>
                                            @if (empty($doc))
                                                <span
                                                    class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-file-excel me-1"></i> ยังไม่ได้สร้างเอกสาร
                                                </span>
                                            @elseif($isWaiting)
                                                @if (($p->current_version ?? 1) > 1 || !empty($p->was_requested_by_me))
                                                    <span
                                                        class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill"
                                                        style="font-size: 11px;"
                                                        title="นักศึกษาส่งตรวจเอกสารที่แก้ไขแล้ว (v{{ $p->current_version }})">
                                                        <i class="fas fa-redo me-1"></i> รอตรวจเอกสารที่แก้ไข
                                                        (v{{ $p->current_version }})
                                                    </span>
                                                @else
                                                    <span
                                                        class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill"
                                                        style="font-size: 11px;"
                                                        title="อาจารย์ตรวจแล้ว {{ $p->teacher_approved_count ?? 0 }} จาก {{ $p->teacher_total_required ?? 0 }} ท่าน">
                                                        <i class="fas fa-clock me-1"></i> รอคุณตรวจ
                                                        ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                    </span>
                                                @endif
                                            @elseif($isApproved)
                                                <span
                                                    class="badge bg-success-subtle text-success border border-success px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;" title="คุณตรวจและอนุมัติแล้ว">
                                                    <i class="fas fa-check-circle me-1"></i> คุณตรวจแล้ว
                                                    ({{ $p->teacher_approved_count ?? 0 }}/{{ $p->teacher_total_required ?? 0 }})
                                                </span>
                                            @elseif($doc->status === 'waiting_exam')
                                                <span
                                                    class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-calendar-check me-1"></i>
                                                    {{ $p->type === 'coop' ? 'รอสอบสหกิจศึกษา' : ($p->status_project === 'wait' ? 'รอสอบ 50%' : 'รอสอบ 100%') }}
                                                </span>
                                            @elseif($doc->status === 'forwarded_to_officer')
                                                <span
                                                    class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-paper-plane me-1"></i> ส่งต่อให้เจ้าหน้าที่แล้ว
                                                </span>
                                            @elseif(!empty($p->is_returned_by_officer))
                                                <span
                                                    class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;"
                                                    title="เจ้าหน้าที่ส่งกลับไปให้นักศึกษาแก้ไขเล่ม (อาจารย์ไม่ต้องตรวจซ้ำ)">
                                                    <i class="fas fa-user-shield me-1 text-primary"></i>
                                                    เจ้าหน้าที่ส่งกลับไปแก้ไข
                                                </span>
                                            @elseif(!empty($p->has_active_revision_request))
                                                <span
                                                    class="badge bg-danger-subtle text-danger border border-danger px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-undo me-1"></i> ส่งกลับให้แก้ไข
                                                </span>
                                            @else
                                                <span
                                                    class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-0.5 rounded-pill"
                                                    style="font-size: 11px;">
                                                    <i class="fas fa-pencil-alt me-1"></i> กำลังยกร่าง (ยังไม่ส่ง)
                                                </span>
                                            @endif
                                        </div>

                                        <!-- แถวล่าง: วันเวลาไทม์ไลน์ -->
                                        @if ($isDocSubmitted && !empty($p->submitted_at_formatted))
                                            <div class="d-flex align-items-center justify-content-between text-muted"
                                                style="font-size: 11px;">
                                                <span
                                                    class="d-flex align-items-center gap-2 {{ $isWaiting ? 'text-warning-emphasis fw-medium' : 'text-muted' }}">
                                                    <i
                                                        class="fas fa-paper-plane {{ $isWaiting ? 'text-warning' : 'text-secondary' }}"></i>
                                                    <span class="fw-bold text-dark">ส่งตรวจเมื่อ:</span>
                                                </span>
                                                <span
                                                    class="{{ $isWaiting ? 'text-dark fw-semibold' : 'text-secondary' }}">{{ $p->submitted_at_formatted }}</span>
                                            </div>
                                        @elseif(!empty($doc) && !empty($doc->updated_at))
                                            @php
                                                $upTime = strtotime($doc->updated_at);
                                                $thaiMonths = [
                                                    '',
                                                    'ม.ค.',
                                                    'ก.พ.',
                                                    'มี.ค.',
                                                    'เม.ย.',
                                                    'พ.ค.',
                                                    'มิ.ย.',
                                                    'ก.ค.',
                                                    'ส.ค.',
                                                    'ก.ย.',
                                                    'ต.ค.',
                                                    'พ.ย.',
                                                    'ธ.ค.',
                                                ];
                                                $upStr =
                                                    date('j', $upTime) .
                                                    ' ' .
                                                    $thaiMonths[(int) date('n', $upTime)] .
                                                    ' ' .
                                                    (date('Y', $upTime) + 543) .
                                                    ' เวลา ' .
                                                    date('H:i', $upTime) .
                                                    ' น.';
                                            @endphp
                                            <div class="d-flex align-items-center justify-content-between text-muted"
                                                style="font-size: 11px;">
                                                <span class="d-flex align-items-center gap-2 text-muted">
                                                    <i class="fas fa-history text-secondary"></i>
                                                    <span class="fw-bold text-dark">แก้ไขล่าสุด:</span>
                                                </span>
                                                <span class="text-secondary fw-medium">{{ $upStr }}</span>
                                            </div>
                                        @elseif(empty($doc))
                                            <div class="d-flex align-items-center justify-content-between text-muted"
                                                style="font-size: 11px;">
                                                <span class="d-flex align-items-center gap-2 text-muted">
                                                    <i class="fas fa-info-circle text-secondary"></i>
                                                    <span class="fw-bold text-dark">ความคืบหน้า:</span>
                                                </span>
                                                <span class="text-secondary"><i
                                                        class="fas fa-hourglass-start me-1"></i>
                                                    รอนักศึกษาเริ่มจัดทำ</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- อาจารย์ที่ปรึกษาและกรรมการ --}}
                                    <div class="mb-3">
                                        <div class="small text-dark fw-bold mb-1.5" style="font-size: 11px;">
                                            คณะกรรมการที่ปรึกษา:
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="badge bg-light text-dark border px-2 py-1 rounded" data-role-badge="president"
                                                style="font-size: 11px; font-weight: normal;">
                                                <strong>ประธาน:</strong> {{ $p->president_name }}
                                            </span>
                                            @if (!empty($p->committee1_name) && $p->committee1_name !== '-')
                                                <span class="badge bg-light text-dark border px-2 py-1 rounded" data-role-badge="committee"
                                                    style="font-size: 11px; font-weight: normal;">
                                                    <strong>กรรมการ:</strong> {{ $p->committee1_name }}
                                                </span>
                                            @endif
                                            @if (!empty($p->committee2_name) && $p->committee2_name !== '-')
                                                <span class="badge bg-light text-dark border px-2 py-1 rounded" data-role-badge="committee"
                                                    style="font-size: 11px; font-weight: normal;">
                                                    <strong>กรรมการ:</strong> {{ $p->committee2_name }}
                                                </span>
                                            @endif
                                            @if (!empty($p->special_advisors) && count($p->special_advisors) > 0)
                                                @foreach ($p->special_advisors as $specAdvisorName)
                                                    <span class="badge bg-light text-dark border px-2 py-1 rounded" data-role-badge="special"
                                                        style="font-size: 11px; font-weight: normal;">
                                                        <strong>ที่ปรึกษาพิเศษ:</strong> {{ $specAdvisorName }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- รายชื่อสมาชิกนักศึกษาในกลุ่ม --}}
                                    <div class="mb-3">
                                        <div class="small text-dark fw-bold mb-1.5" style="font-size: 11px;">
                                            สมาชิกกลุ่ม ({{ count($p->members ?? []) }} คน):
                                        </div>
                                        <div class="d-flex flex-column gap-1.5">
                                            @forelse($p->members ?? [] as $m)
                                                @php
                                                    // ตัดคำนำหน้าชื่อเพื่อดึงอักษรแรกของชื่อจริงมาแสดงเป็น Avatar สวยงาม
                                                    $cleanName = preg_replace(
                                                        '/^(นาย|นางสาว|นาง|ด\.ช\.|ด\.ญ\.)\s*/u',
                                                        '',
                                                        $m->name ?? '',
                                                    );
                                                    $initial = mb_substr($cleanName ?: $m->name ?? 'น', 0, 1);
                                                @endphp
                                                <div class="d-flex align-items-center gap-2">
                                                    @if (!empty($m->profile_picture))
                                                        <img src="{{ asset($m->profile_picture) }}"
                                                            alt="{{ $m->name }}" class="student-avatar-mini"
                                                            onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                                        <div class="student-avatar-fallback" style="display: none;">
                                                            {{ $initial }}
                                                        </div>
                                                    @else
                                                        <div class="student-avatar-fallback">
                                                            {{ $initial }}
                                                        </div>
                                                    @endif
                                                    <span class="text-dark small text-truncate"
                                                        style="font-size: 12.5px;"
                                                        title="{{ $m->name }} ({{ $m->student_id }})">
                                                        {{ $m->name }} <span
                                                            class="text-muted small">({{ $m->student_id }})</span>
                                                    </span>
                                                </div>
                                            @empty
                                                <span class="text-muted small" style="font-size: 11.5px;">-
                                                    ไม่มีข้อมูลสมาชิก -</span>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- ส่วนล่างการ์ด: ปุ่มเปิดตรวจเล่มเอกสารสำหรับ Admin --}}
                                    <div class="pt-2 border-top mt-auto d-flex align-items-center gap-2">
                                        @if (empty($p->document))
                                            <span
                                                class="btn btn-sm border text-muted w-100 rounded-3 fw-medium py-1.5"
                                                style="font-size: 13px; background: #f8fafc; pointer-events: none; cursor: default;">
                                                <i class="fas fa-file-excel me-1 text-secondary"></i>
                                                ยังไม่ได้สร้างเอกสาร
                                            </span>
                                        @elseif($p->document->status === 'waiting_exam')
                                            @php
                                                $btnExamText = $p->type === 'coop' ? 'รอสอบสหกิจศึกษา' : ($p->status_project === 'wait' ? 'รอสอบ 50%' : 'รอสอบ 100%');
                                            @endphp
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-doc-exam w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-calendar-check me-1"></i>
                                                <span>เปิดดูเอกสาร ({{ $btnExamText }})</span>
                                            </a>
                                        @elseif($isWaiting)
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-doc-review w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-file-word"></i>
                                                <span>ตรวจเล่มเอกสาร (Admin)</span>
                                            </a>
                                        @elseif(!empty($p->is_returned_by_officer) && !empty($p->has_current_teacher_approved))
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-outline-warning btn-doc-action text-dark w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-user-shield me-1 text-primary"></i>
                                                เจ้าหน้าที่ส่งกลับไปแก้ (เปิดดูเล่ม)
                                            </a>
                                        @elseif(in_array($p->status_project, ['success', 'publish']))
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-outline-success btn-doc-action w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-check-circle me-1"></i>
                                                {{ $p->status_project === 'publish' ? 'เผยแพร่แล้ว (เปิดดูเล่ม)' : 'ผ่านสมบูรณ์ (เปิดดูเล่ม)' }}
                                            </a>
                                        @elseif($p->document->status === 'forwarded_to_officer')
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-doc-review w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-eye me-1"></i>
                                                <span>ดูเล่มที่ส่งต่อแล้ว</span>
                                            </a>
                                        @elseif($isApproved)
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-outline-success btn-doc-action w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-check-circle me-1"></i> อาจารย์ตรวจแล้ว (เปิดดูเล่ม)
                                            </a>
                                        @else
                                            <a href="{{ route('admin.projects.document', ['project_id' => $p->id]) }}"
                                                class="btn btn-sm btn-outline-primary btn-doc-action w-100 rounded-3 fw-medium py-1.5 shadow-2xs d-inline-flex align-items-center justify-content-center gap-2"
                                                style="font-size: 13px;">
                                                <i class="fas fa-file-word"></i>
                                                <span>เปิดดูเอกสารร่าง</span>
                                            </a>
                                        @endif
                                        @if(!empty($p->document))
                                            <a href="{{ route('admin.projects.pdf', ['id' => $p->id]) }}"
                                                target="_blank"
                                                class="btn btn-sm btn-outline-danger rounded-3 flex-shrink-0 d-inline-flex align-items-center justify-content-center shadow-2xs"
                                                style="width: 34px; height: 34px; padding: 0; font-size: 14px;"
                                                title="เปิดดูเอกสารเป็น PDF (แท็บใหม่)">
                                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                            </a>
                                        @endif
                                    </div>

                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div id="adminProjectsPagination"></div>
            @endif
        </div>
    </div>

</div>

{{-- โหลดโมดูลกล่องค้นหาส่วนกลาง (Universal SearchBox) และโมดูลแบ่งหน้าส่วนกลาง (CardPaging) --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/paging.js') }}?v={{ time() }}"></script>

<script>
    let currentInfoProjectType = 'all';
    let currentInfoProjectStage = 'all';
    let currentInfoProjectStatus = 'all';
    let currentInfoProjectRole = $('#selectInfoProjectRole').val() || 'all';

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 0: นำตัวกรองฝั่งเซิร์ฟเวอร์ (ปีการศึกษา, อาจารย์, เจ้าหน้าที่) มารวมเป็น URL
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: ผู้ใช้เลือก ปีการศึกษา, อาจารย์ หรือ เจ้าหน้าที่ จาก Dropdown
    | • ทำงาน: อ่านค่าจากทั้ง 3 Dropdown แล้วสร้าง query string เพื่อรีโหลดข้อมูลที่ตรงเงื่อนไข
    */
    function applyAdminServerFilters() {
        const params = new URLSearchParams();
        const yearVal = $('#selectInfoProjectYear').val();
        const staffVal = $('#selectStaffSubmit').val() || '';

        if (yearVal) params.set('year', yearVal);
        if (staffVal.startsWith('teacher_')) {
            params.set('teacher_id', staffVal.replace('teacher_', ''));
        } else if (staffVal.startsWith('officer_')) {
            params.set('officer_id', staffVal.replace('officer_', ''));
        }

        const qs = params.toString();
        window.location.href = qs ? ('{{ route('admin.projects.index') }}?' + qs) :
            '{{ route('admin.projects.index') }}';
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 0.5: เริ่มต้นระบบแบ่งหน้าการ์ดส่วนกลาง (public/js/paging.js) แสดงหน้าละ 9 การ์ด
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: โหลดการ์ดโครงงานและ paging.js เสร็จสมบูรณ์
    | • ทำงาน: แบ่งแสดงผลทีละ 9 การ์ด โดยตรวจจากการ์ดที่ผ่านเงื่อนไข searchbox.js และตัวกรองแล้ว
    */
    const adminPaginator = (window.CardPaging && $('#projectsGrid').length) ? window.CardPaging.init({
        gridSelector: '#projectsGrid',
        itemSelector: '.project-card-item',
        paginationSelector: '#adminProjectsPagination',
        countDisplaySelector: null,
        perPage: 9,
        scrollToTop: true,
        filterFn: function(card) {
            return card.style.display !== 'none';
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 1: ผูกกล่องค้นหากับ SearchBox ส่วนกลาง (Universal Card Search & Highlight)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บโหลดเสร็จสมบูรณ์ พร้อม Dropdown ประเภทวิชา, สถานะโครงงาน, สถานะเล่ม และบทบาทอาจารย์
    | • ทำงาน: ผูก input, ปุ่มล้าง และ checkbox ไฮไลต์ เข้ากับเมธอด filterCards แล้วรีเฟรชตัวแบ่งหน้า 12 การ์ด
    | • ทำงานต่อ: กรองการ์ดโครงงาน ไฮไลต์คำค้นหา และแบ่งหน้าอัตโนมัติ
    */
    function getExcludedRoleSelector() {
        if (currentInfoProjectRole === 'president') return '[data-role-badge="committee"], [data-role-badge="special"]';
        if (currentInfoProjectRole === 'committee') return '[data-role-badge="president"], [data-role-badge="special"]';
        if (currentInfoProjectRole === 'special') return '[data-role-badge="president"], [data-role-badge="committee"]';
        return '';
    }

    const teacherSearch = window.SearchBox ? window.SearchBox.bind({
        input: '#inputTeacherProjectSearch',
        clearBtn: '#btnClearTeacherSearch',
        highlight: '#checkHighlightTeacherSearch',
        onSearch: function(query) {
            window.SearchBox.filterCards('#projectsGrid', '.project-card-item', query, {
                highlightToggle: '#checkHighlightTeacherSearch',
                excludeSearchSelector: getExcludedRoleSelector(),
                extraFilter: function(card) {
                    const cat = card.getAttribute('data-category') || '';
                    const rev = card.getAttribute('data-review') || 'none';
                    const pStage = card.getAttribute('data-project-status') || 'wait';
                    const pType = card.getAttribute('data-type') || 'project';

                    // 1. กรองตามประเภทวิชา (โครงงาน 498 / สหกิจ 497)
                    if (currentInfoProjectType === 'project' && pType === 'coop') return false;
                    if (currentInfoProjectType === 'coop' && pType !== 'coop') return false;

                    // 2. กรองตามสถานะโครงงาน (wait / passed_50 / success / publish / cancel)
                    if (currentInfoProjectStage !== 'all' && pStage !== currentInfoProjectStage)
                        return false;

                    // 3. กรองตามสถานะการตรวจเล่ม (รออาจารย์ / รอเจ้าหน้าที่ / ตรวจแล้ว / ยกร่าง / ยังไม่สร้าง)
                    if (currentInfoProjectStatus !== 'all' && rev !== currentInfoProjectStatus)
                        return false;

                    // 4. กรองตามบทบาทอาจารย์ที่ปรึกษา/กรรมการ (ประธาน / กรรมการ / ที่ปรึกษาพิเศษ)
                    if (currentInfoProjectRole === 'president' || currentInfoProjectRole ===
                        'committee' || currentInfoProjectRole === 'special') {
                        const roles = cat.split(' ');
                        if (currentInfoProjectRole === 'committee') {
                            if (!roles.includes('committee') && !roles.includes(
                                    'committee_1') && !roles.includes('committee_2'))
                                return false;
                        } else {
                            if (!roles.includes(currentInfoProjectRole)) return false;
                        }
                    }
                    return true;
                }
            });

            if (adminPaginator) {
                adminPaginator.refresh(true);
            }
        }
    }) : null;

    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 2: ดักจับการเปลี่ยนแปลงของ Dropdowns ตัวกรองฝั่ง Client
    |--------------------------------------------------------------------------
    */
    $(document).on('change', '#selectInfoProjectType', function() {
        currentInfoProjectType = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    $(document).on('change', '#selectInfoProjectStage', function() {
        currentInfoProjectStage = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    $(document).on('change', '#selectInfoProjectStatus', function() {
        currentInfoProjectStatus = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    $(document).on('change', '#selectInfoProjectRole', function() {
        currentInfoProjectRole = $(this).val();
        if (teacherSearch) teacherSearch.trigger();
    });

    // กรณีเปิดหน้ามาพร้อม query string (?role=special&search=...) ให้กรองการ์ดทันที
    if (teacherSearch && (currentInfoProjectRole !== 'all' || ($('#inputTeacherProjectSearch').val() || '').trim() !== '')) {
        teacherSearch.trigger();
    }

    // ฟังก์ชันรองรับการคลิกการ์ดสถิติเพื่อกรองรายการทันที
    function filterProjects(filterType) {
        if (filterType === 'project' || filterType === 'coop') {
            $('#selectInfoProjectType').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectType');
        } else if (filterType === 'stage_wait') {
            $('#selectInfoProjectStage').val('wait').trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectStage');
        } else if (filterType === 'stage_success') {
            $('#selectInfoProjectStage').val('success').trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectStage');
        } else if (filterType === 'waiting' || filterType === 'approved' || filterType === 'forwarded_to_officer') {
            $('#selectInfoProjectStatus').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectStatus');
        } else if (filterType === 'president' || filterType === 'committee' || filterType === 'special') {
            $('#selectInfoProjectRole').val(filterType).trigger('change');
            if (window.syncCustomSelect) window.syncCustomSelect('#selectInfoProjectRole');
        } else if (filterType === 'all') {
            $('#selectInfoProjectType').val('all').trigger('change');
            $('#selectInfoProjectStage').val('all').trigger('change');
            $('#selectInfoProjectStatus').val('all').trigger('change');
            $('#selectInfoProjectRole').val('all').trigger('change');
            if (window.syncCustomSelect) {
                window.syncCustomSelect('#selectInfoProjectType');
                window.syncCustomSelect('#selectInfoProjectStage');
                window.syncCustomSelect('#selectInfoProjectStatus');
                window.syncCustomSelect('#selectInfoProjectRole');
            }
        }
    }
</script>
<script src="{{ asset('js/turtle_stepper.js') }}"></script>
