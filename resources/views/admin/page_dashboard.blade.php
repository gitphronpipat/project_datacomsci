{{--
    หน้าหลักภาพรวมระบบสำหรับผู้ดูแลระบบ (Admin Overview Dashboard)
    แสดงจำนวนสรุปสะสมทุกปีของ บุคลากร, นักศึกษา, โครงงาน, คิวเอกสาร, สรุปรายปี และภาระงานอาจารย์
--}}

<style>
    /* การ์ดภาพรวมสถิติ - แสดงข้อมูลอย่างเดียว ไม่ยกหรือเปลี่ยนสีเมื่อชี้ */
    .admin-ov-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
    }

    .admin-ov-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .admin-ov-pill {
        font-size: 11.5px;
        padding: 4px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: 500;
    }

    .admin-ov-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        background-color: #f8fafc;
        box-shadow: inset 0 -1px 0 #e2e8f0;
        white-space: nowrap;
    }

    .admin-ov-table td {
        font-size: 13px;
        vertical-align: middle;
    }

    .admin-ov-table-compact thead th,
    .admin-ov-table-compact td {
        padding-left: 0.25rem !important;
        padding-right: 0.25rem !important;
    }

    .admin-ov-table-compact thead th:first-child,
    .admin-ov-table-compact td:first-child {
        padding-left: 1rem !important;
    }

    .admin-ov-table-compact thead th:last-child,
    .admin-ov-table-compact td:last-child {
        padding-right: 1rem !important;
    }

    .ov-tab-switcher {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 999px;
        gap: 2px;
    }

    .ov-tab-btn {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        padding: 4px 12px;
        border-radius: 999px;
        transition: all 0.18s ease;
        white-space: nowrap;
    }

    .ov-tab-btn.active {
        background: #ffffff;
        color: #2563eb;
        font-weight: 600;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .ov-year-compact {
        flex-shrink: 0;
    }

    /* เส้นแบ่งตรงกลางสำหรับการ์ดโครงงานทั้งหมด 2 ฝั่ง (498 | 497) */
    .ov-split-divider {
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 0.65rem;
    }

    @media (min-width: 576px) {
        .ov-split-divider {
            border-bottom: 0;
            padding-bottom: 0;
            border-right: 1px solid #e2e8f0;
        }
    }

    /* กริดการ์ดสรุป 4 ใบให้อยู่แถวเดียวกันบน Desktop โดยให้การ์ดโครงงาน (ใบที่ 3) กว้างขึ้นเพื่อแบ่ง 2 ฝั่งได้ */
    .ov-top-cards-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }

    @media (min-width: 768px) and (max-width: 1199.98px) {
        .ov-top-cards-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1200px) {
        .ov-top-cards-grid {
            grid-template-columns: 1.15fr 1.15fr 1.8fr 0.85fr;
        }
    }

    .admin-ov-card .table-responsive {
        -webkit-overflow-scrolling: touch;
    }

    @media (max-width: 575.98px) {
        .ov-tab-switcher {
            display: flex;
            width: 100%;
            border-radius: 12px;
        }
        .ov-tab-btn {
            flex: 1 1 auto;
            text-align: center;
            padding: 6px 8px;
        }
        .ov-year-compact {
            width: 100%;
        }
        .ov-year-compact .custom-select-smooth,
        .ov-year-compact .custom-select-wrapper {
            max-width: none !important;
            width: 100% !important;
        }
    }
</style>

<div class="container-fluid">

    {{-- ส่วนหัวหน้าหลัก Admin Overview --}}
    <div class="page-heading mb-3 py-2">
        <div class="row align-items-center">
            <div class="col-12">
                <h3 class="m-0"><i class="fas fa-chart-pie me-2"></i>สรุปข้อมูลทั้งหมดในระบบ</h3>
                <p class="m-0 mt-1">
                    ยินดีต้อนรับ, <strong class="text-dark">{{ session('name') ?? 'ผู้ดูแลระบบ' }}</strong>
                    • ข้อมูลสะสมทุกปีการศึกษาในระบบ
                </p>
            </div>
        </div>
    </div>

    {{-- แถวที่ 1: การ์ดสรุป 4 หมวดหลักอยู่ในแถวเดียวกัน (บุคลากร, นักศึกษา, โครงงาน 2 ฝั่ง, คิวเอกสาร) --}}
    <div class="ov-top-cards-grid mb-4">
        {{-- การ์ด 1: บุคลากรในระบบ --}}
        <div class="admin-ov-card p-3 h-100 d-flex flex-column">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <span class="stat-card-title d-block">บุคลากรในระบบ</span>
                    <h3 class="fw-bold text-dark mb-0">
                        {{ number_format($teacherCount + $officerCount + $adminCount) }} <span
                            class="fs-6 fw-normal stat-card-unit">คน</span></h3>
                </div>
                <div class="admin-ov-icon" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                    <i class="fas fa-users-cog"></i>
                </div>
            </div>
            <div class="stat-badge-grid">
                <span class="badge stat-pill-primary">
                    <span class="stat-badge-label"><i class="fas fa-chalkboard-teacher me-1"></i>อาจารย์</span>
                    <span class="stat-badge-val">{{ number_format($teacherCount) }}</span>
                </span>
                <span class="badge stat-pill-secondary">
                    <span class="stat-badge-label"><i class="fas fa-user-cog me-1"></i>แอดมิน</span>
                    <span class="stat-badge-val">{{ number_format($adminCount) }}</span>
                </span>
                @if ($officerCount > 0)
                    <span class="badge stat-pill-secondary">
                        <span class="stat-badge-label"><i class="fas fa-user me-1"></i>เจ้าหน้าที่ทั่วไป</span>
                        <span class="stat-badge-val">{{ number_format($officerNoneCount) }}</span>
                    </span>
                    <span class="badge stat-pill-primary">
                        <span class="stat-badge-label"><i class="fas fa-project-diagram me-1"></i>เจ้าหน้าที่การเรียนรู้อิสระ</span>
                        <span class="stat-badge-val">{{ number_format($officerProjectCount) }}</span>
                    </span>
                    <span class="badge stat-pill-success stat-badge-span-2">
                        <span class="stat-badge-label"><i class="fas fa-building me-1"></i>เจ้าหน้าที่สหกิจศึกษา</span>
                        <span class="stat-badge-val">{{ number_format($officerCoopCount) }}</span>
                    </span>
                @endif
            </div>
        </div>

        {{-- การ์ด 2: นักศึกษาทั้งหมดสะสม --}}
        <div class="admin-ov-card p-3 h-100 d-flex flex-column">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <span class="stat-card-title d-block">นักศึกษาทั้งหมด (ทุกปี)</span>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($studentTotal) }} <span
                            class="fs-6 fw-normal stat-card-unit">คน</span></h3>
                </div>
                <div class="admin-ov-icon" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
            <div class="stat-badge-grid">
                <span class="badge stat-pill-warning">
                    <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>กำลังทำ</span>
                    <span class="stat-badge-val">{{ number_format($studentDoing) }}</span>
                </span>
                <span class="badge stat-pill-success">
                    <span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ผ่านแล้ว</span>
                    <span class="stat-badge-val">{{ number_format($studentPassed) }}</span>
                </span>
                <span class="badge stat-pill-secondary">
                    <span class="stat-badge-label"><i class="fas fa-ban me-1"></i>ยกเลิก</span>
                    <span class="stat-badge-val">{{ number_format($studentCancelled) }}</span>
                </span>
                <span class="badge stat-pill-info">
                    <span class="stat-badge-label"><i class="fas fa-user-clock me-1"></i>ยังไม่มีโครงงาน</span>
                    <span class="stat-badge-val">{{ number_format($studentNoProject) }}</span>
                </span>
                <span class="badge stat-pill-danger stat-badge-span-2">
                    <span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ขาดการติดต่อ/พ้นสภาพ</span>
                    <span class="stat-badge-val">{{ number_format($studentMissing) }}</span>
                </span>
            </div>
        </div>

        {{-- การ์ด 3: โครงงานทั้งหมดสะสม (การ์ดเดียว แบ่ง 2 ฝั่งด้วยเส้นกลาง: การเรียนรู้อิสระ | สหกิจศึกษา) --}}
        <div class="admin-ov-card p-3 h-100 d-flex flex-column">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <span class="stat-card-title d-block">โครงงานทั้งหมด (ทุกปี)</span>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($projectTotal) }} <span
                            class="fs-6 fw-normal stat-card-unit">กลุ่ม</span></h3>
                </div>
                <div class="admin-ov-icon" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                    <i class="fas fa-project-diagram"></i>
                </div>
            </div>

            <div class="row g-2 flex-grow-1 align-items-stretch pt-2 border-top" style="border-color: #f1f5f9 !important;">
                {{-- ฝั่งซ้าย: การเรียนรู้อิสระ --}}
                <div class="col-12 col-sm-6 pe-sm-2 ov-split-divider d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-primary" style="font-size: 12px;">
                            <i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ
                        </span>
                        <span class="fw-bold text-dark" style="font-size: 12.5px;">
                            {{ number_format($projectOnlyStats['total'] ?? $projectCourseCount) }}
                        </span>
                    </div>
                    <div class="stat-badge-grid stat-badge-grid-compact">
                        <span class="badge stat-pill-warning">
                            <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>ดำเนินการ</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['wait'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-purple">
                            <span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 50%</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['waiting_exam_50'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-info">
                            <span class="stat-badge-label"><i class="fas fa-hourglass-half me-1"></i>ผ่าน 50%</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['passed_50'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-teal">
                            <span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 100%</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['waiting_exam_100'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-success">
                            <span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ผ่าน 100%</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['success'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-primary">
                            <span class="stat-badge-label"><i class="fas fa-globe me-1"></i>เผยแพร่</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['publish'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-danger stat-badge-span-2">
                            <span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ยกเลิก</span>
                            <span class="stat-badge-val">{{ number_format($projectOnlyStats['cancel'] ?? 0) }}</span>
                        </span>
                    </div>
                </div>

                {{-- ฝั่งขวา: สหกิจศึกษา --}}
                <div class="col-12 col-sm-6 ps-sm-2 d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-success" style="font-size: 12px;">
                            <i class="fas fa-building me-1"></i>สหกิจศึกษา
                        </span>
                        <span class="fw-bold text-dark" style="font-size: 12.5px;">
                            {{ number_format($coopOnlyStats['total'] ?? $coopCourseCount) }}
                        </span>
                    </div>
                    <div class="stat-badge-grid stat-badge-grid-compact">
                        <span class="badge stat-pill-warning">
                            <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>ดำเนินการ</span>
                            <span class="stat-badge-val">{{ number_format($coopOnlyStats['wait'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-teal">
                            <span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบสหกิจศึกษา</span>
                            <span class="stat-badge-val">{{ number_format($coopOnlyStats['waiting_exam_coop'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-success">
                            <span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ผ่าน 100%</span>
                            <span class="stat-badge-val">{{ number_format($coopOnlyStats['success'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-primary">
                            <span class="stat-badge-label"><i class="fas fa-globe me-1"></i>เผยแพร่</span>
                            <span class="stat-badge-val">{{ number_format($coopOnlyStats['publish'] ?? 0) }}</span>
                        </span>
                        <span class="badge stat-pill-danger stat-badge-span-2">
                            <span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ยกเลิก</span>
                            <span class="stat-badge-val">{{ number_format($coopOnlyStats['cancel'] ?? 0) }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- การ์ด 4: คิวงานเอกสารปัจจุบัน --}}
        <div class="admin-ov-card p-3 h-100 d-flex flex-column">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <span class="stat-card-title d-block">คิวรอตรวจเอกสาร</span>
                    <h3
                        class="fw-bold {{ $docSubmitted + $docForwarded > 0 ? 'text-warning' : 'text-dark' }} mb-0">
                        {{ number_format($docSubmitted + $docForwarded) }} <span
                            class="fs-6 fw-normal stat-card-unit">เล่ม</span>
                    </h3>
                </div>
                <div class="admin-ov-icon" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                    <i class="fas fa-file-signature"></i>
                </div>
            </div>
            <div class="stat-badge-grid stat-badge-grid-1col">
                <span class="badge stat-pill-warning">
                    <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>รออาจารย์ตรวจ</span>
                    <span class="stat-badge-val">{{ number_format($docSubmitted) }}</span>
                </span>
                <span class="badge stat-pill-info">
                    <span class="stat-badge-label"><i class="fas fa-paper-plane me-1"></i>รอเจ้าหน้าที่อนุมัติ</span>
                    <span class="stat-badge-val">{{ number_format($docForwarded) }}</span>
                </span>
                <span class="badge stat-pill-secondary">
                    <span class="stat-badge-label"><i class="fas fa-pencil-alt me-1"></i>กำลังยกร่าง</span>
                    <span class="stat-badge-val">{{ number_format($docDraft) }}</span>
                </span>
                <span class="badge stat-pill-secondary">
                    <span class="stat-badge-label"><i class="fas fa-file-excel me-1"></i>ยังไม่สร้างเล่ม</span>
                    <span class="stat-badge-val">{{ number_format($docNotCreated) }}</span>
                </span>
            </div>
        </div>
    </div>

    {{-- แถวที่ 2: เรียง 2 การ์ดคู่กัน (สรุปโครงงานรายปี 7 ส่วน | ข้อมูลโครงงานของบุคลากร 5 ส่วน) --}}
    @php
        $activeStaffTab = request()->query('staff_tab', 'teacher');
        if (!in_array($activeStaffTab, ['teacher', 'officer', 'external'])) {
            $activeStaffTab = 'teacher';
        }
        $selectedStaffYear = $selectedTeacherYear ?? ($selectedOfficerYear ?? 'all');
    @endphp
    <div class="row g-3 align-items-stretch">
        {{-- การ์ดที่ 1: สรุปโครงงานแยกตามปีการศึกษา (กว้างเต็ม 7 คอลัมน์ ใส่ครบทุกสถานะรวมรอสอบ 50%/100%) --}}
        <div class="col-12 col-xl-7">
            <div class="admin-ov-card overflow-hidden h-100 d-flex flex-column">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-calendar-alt text-primary me-1.5"></i> สรุปโครงงานแยกตามปีการศึกษา
                    </h6>
                </div>
                <div class="table-responsive flex-grow-1" style="height: 290px;">
                    <table class="table table-hover mb-0 admin-ov-table admin-ov-table-compact">
                        <thead>
                            <tr>
                                <th class="ps-3">ปี</th>
                                <th class="text-center">รวม</th>
                                <th class="text-center">การเรียนรู้อิสระ/สหกิจศึกษา</th>
                                <th class="text-center">ทำอยู่</th>
                                <th class="text-center">รอสอบ 50%</th>
                                <th class="text-center">ผ่าน 50%</th>
                                <th class="text-center">รอสอบ 100%</th>
                                <th class="text-center">สำเร็จ</th>
                                <th class="text-center">เผยแพร่</th>
                                <th class="text-center">หาย/พ้น</th>
                                <th class="text-center pe-3">ยกเลิก</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($yearlySummary as $yrRow)
                                <tr>
                                    <td class="ps-3 fw-semibold text-nowrap">
                                        <a href="{{ route('admin.projects.index', ['year' => $yrRow->project_year]) }}"
                                            class="text-decoration-none text-primary"
                                            title="คลิกเปิดดูโครงงานปี พ.ศ. {{ $yrRow->project_year }}">
                                            {{ $yrRow->project_year }}
                                        </a>
                                    </td>
                                    <td class="text-center fw-bold">{{ number_format($yrRow->total) }}</td>
                                    <td class="text-center text-muted text-nowrap">
                                        {{ number_format($yrRow->project_count) }}/{{ number_format($yrRow->coop_count) }}
                                    </td>
                                    <td class="text-center">{{ number_format($yrRow->wait_count) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->waiting_exam_50_count ?? 0) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->passed_50_count) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->waiting_exam_100_count ?? 0) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->success_count) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->publish_count) }}</td>
                                    <td class="text-center">{{ number_format($yrRow->missing_count ?? 0) }}</td>
                                    <td class="text-center pe-3">{{ number_format($yrRow->cancel_count) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">ยังไม่มีข้อมูลโครงงานในระบบ
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- การ์ดที่ 2: ข้อมูลโครงงานของบุคลากร (รวม อาจารย์ / เจ้าหน้าที่ / บุคคลภายนอก ในการ์ดเดียว) --}}
        <div class="col-12 col-xl-5">
            <div class="admin-ov-card overflow-hidden h-100 d-flex flex-column">
                <div class="p-3 border-bottom d-flex flex-column gap-2">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h6 class="fw-bold text-dark mb-0 text-truncate" style="font-size: 13.5px; line-height: 1.55; min-width: 0;">
                            <i class="fas fa-users text-primary me-1"></i><span id="staffCardTitleText">{{ $activeStaffTab === 'officer' ? 'ข้อมูลโครงงานของเจ้าหน้าที่' : ($activeStaffTab === 'external' ? 'ที่ปรึกษาบุคคลภายนอก' : 'ข้อมูลโครงงานของอาจารย์') }}</span>
                        </h6>

                        <div class="filter-input-group ov-year-compact">
                            <span class="input-group-text bg-light border-end-0 text-primary" title="กรองตามปีการศึกษา">
                                <i class="fas fa-calendar-alt"></i>
                            </span>
                            <select id="selectStaffYear" class="custom-select-smooth" style="max-width: 118px;"
                                onchange="applyDashboardCardFilters()">
                                <option value="all" {{ $selectedStaffYear === 'all' ? 'selected' : '' }}>ทุกปี (สะสม)
                                </option>
                                @foreach ($availableYears as $yr)
                                    <option value="{{ $yr }}"
                                        {{ $selectedStaffYear === (string) $yr ? 'selected' : '' }}>
                                        ปี {{ $yr }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="ov-tab-switcher flex-wrap">
                            <button type="button"
                                class="ov-tab-btn {{ $activeStaffTab === 'teacher' ? 'active' : '' }}"
                                onclick="switchStaffCardTab('teacher', this)">
                                <i class="fas fa-chalkboard-teacher me-1"></i> อาจารย์ ({{ number_format($teacherCount) }})
                            </button>
                            <button type="button"
                                class="ov-tab-btn {{ $activeStaffTab === 'officer' ? 'active' : '' }}"
                                onclick="switchStaffCardTab('officer', this)">
                                <i class="fas fa-user-shield me-1"></i> เจ้าหน้าที่ ({{ number_format($officerCount) }})
                            </button>
                            <button type="button"
                                class="ov-tab-btn {{ $activeStaffTab === 'external' ? 'active' : '' }}"
                                onclick="switchStaffCardTab('external', this)">
                                <i class="fas fa-user-tie me-1"></i> บุคคลภายนอก ({{ $externalAdvisors->count() }})
                            </button>
                        </div>
                    </div>
                </div>

                {{-- แท็บที่ 1: อาจารย์ --}}
                <div id="staffCardPane_teacher"
                    class="table-responsive staff-card-pane flex-grow-1 {{ $activeStaffTab === 'teacher' ? '' : 'd-none' }}"
                    style="height: 290px;">
                    <table class="table table-hover mb-0 admin-ov-table">
                        <thead>
                            <tr>
                                <th class="ps-3">อาจารย์</th>
                                <th class="text-center">ประธาน</th>
                                <th class="text-center">กรรมการ</th>
                                <th class="text-center">พิเศษ</th>
                                <th class="text-end pe-3">รวม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($teacherWorkloads as $tw)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('admin.projects.index', array_filter(['teacher_id' => $tw->id, 'year' => $selectedStaffYear !== 'all' ? $selectedStaffYear : null])) }}"
                                            class="text-decoration-none text-dark fw-medium">
                                            {{ $tw->name }}
                                            @if (!empty($tw->is_admin))
                                                <span class="text-muted small fw-normal">(แอดมิน)</span>
                                            @endif
                                        </a>
                                    </td>
                                    <td class="text-center">{{ $tw->president }}</td>
                                    <td class="text-center">{{ $tw->committee }}</td>
                                    <td class="text-center">{{ $tw->special }}</td>
                                    <td class="text-end pe-3 fw-bold text-primary">{{ $tw->total }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">ยังไม่มีข้อมูลอาจารย์ในระบบ
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- แท็บที่ 2: เจ้าหน้าที่ --}}
                <div id="staffCardPane_officer"
                    class="table-responsive staff-card-pane flex-grow-1 {{ $activeStaffTab === 'officer' ? '' : 'd-none' }}"
                    style="height: 290px;">
                    <table class="table table-hover mb-0 admin-ov-table">
                        <thead>
                            <tr>
                                <th class="ps-3">เจ้าหน้าที่</th>
                                <th class="text-center">หน้าที่</th>
                                <th class="text-center">พิเศษ</th>
                                <th class="text-end pe-3">รวม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($officersList as $off)
                                <tr>
                                    <td class="ps-3">
                                        @if ($off->duty !== 'none')
                                            <a href="{{ route('admin.projects.index', array_filter(['officer_id' => $off->id, 'year' => $selectedStaffYear !== 'all' ? $selectedStaffYear : null])) }}"
                                                class="text-decoration-none text-dark fw-medium">
                                                {{ $off->name }}
                                                @if (!empty($off->is_admin))
                                                    <span class="text-muted small fw-normal">(แอดมิน)</span>
                                                @endif
                                            </a>
                                        @else
                                            <span class="text-muted">
                                                {{ $off->name }}
                                                @if (!empty($off->is_admin))
                                                    <span class="small fw-normal">(แอดมิน)</span>
                                                @endif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($off->duty === 'coop')
                                            <span class="badge stat-pill-success">{{ $off->duty_label }}</span>
                                        @elseif($off->duty === 'project')
                                            <span class="badge stat-pill-primary">{{ $off->duty_label }}</span>
                                        @else
                                            <span class="badge stat-pill-secondary">{{ $off->duty_label }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $off->special }}</td>
                                    <td class="text-end pe-3 fw-bold text-primary">{{ number_format($off->total) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        ยังไม่มีข้อมูลเจ้าหน้าที่ในระบบ</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- แท็บที่ 3: บุคคลภายนอก --}}
                <div id="staffCardPane_external"
                    class="table-responsive staff-card-pane flex-grow-1 {{ $activeStaffTab === 'external' ? '' : 'd-none' }}"
                    style="height: 290px;">
                    <table class="table table-hover mb-0 admin-ov-table">
                        <thead>
                            <tr>
                                <th class="ps-3">ชื่อบุคคลภายนอก</th>
                                <th class="text-end pe-3">จำนวนกลุ่ม (พิเศษ)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($externalAdvisors as $ext)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('admin.projects.index', array_filter(['year' => $ext->project_year ?? null, 'role' => 'special', 'search' => $ext->name])) }}"
                                            class="text-decoration-none text-dark fw-medium">
                                            {{ $ext->name }}
                                            @if (!empty($ext->project_year))
                                                <span class="small fw-normal" style="color: #64748b;">(ปี {{ $ext->project_year }})</span>
                                            @endif
                                        </a>
                                    </td>
                                    <td class="text-end pe-3 fw-bold text-primary">{{ number_format($ext->total) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-4">
                                        ยังไม่มีที่ปรึกษาพิเศษที่เป็นบุคคลภายนอก</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    let currentStaffCardTab = '{{ $activeStaffTab }}';

    /*
    |--------------------------------------------------------------------------
    | บล็อก: สลับมุมมอง อาจารย์ / เจ้าหน้าที่ / บุคคลภายนอก และกรองปีในการ์ดบุคลากร
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: ผู้ใช้สลับแท็บหรือเปลี่ยนปีการศึกษาในการ์ดบุคลากร
    | • ทำงาน: สลับแสดงตารางที่เลือก หรือส่ง query string teacher_year / officer_year / staff_tab
    */
    function switchStaffCardTab(tabKey, btnEl) {
        currentStaffCardTab = tabKey;
        document.querySelectorAll('.ov-tab-btn').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');

        document.querySelectorAll('.staff-card-pane').forEach(p => p.classList.add('d-none'));
        const targetPane = document.getElementById('staffCardPane_' + tabKey);
        if (targetPane) targetPane.classList.remove('d-none');

        const titleEl = document.getElementById('staffCardTitleText');
        if (titleEl) {
            if (tabKey === 'officer') {
                titleEl.textContent = 'ข้อมูลโครงงานของเจ้าหน้าที่';
            } else if (tabKey === 'external') {
                titleEl.textContent = 'ที่ปรึกษาบุคคลภายนอก';
            } else {
                titleEl.textContent = 'ข้อมูลโครงงานของอาจารย์';
            }
        }
    }

    function applyDashboardCardFilters() {
        const params = new URLSearchParams();
        const sYear = document.getElementById('selectStaffYear')?.value || 'all';
        params.set('teacher_year', sYear);
        params.set('officer_year', sYear);
        if (currentStaffCardTab) {
            params.set('staff_tab', currentStaffCardTab);
        }
        window.location.href = '{{ route('admin.dashboard') }}?' + params.toString();
    }
</script>
