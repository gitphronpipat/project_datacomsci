<style>
    /* สไตล์การ์ดสถิติคลีนระดับสากล (อยู่นิ่ง ไม่เด้งตอนชี้เมาส์) */
    .stat-card-clean {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03) !important;
        cursor: default;
    }

    .stat-card-clean .card-body {
        padding: 1rem 1.15rem !important;
    }

    .stat-card-title {
        font-size: 0.8125rem;
        font-weight: 600;
        color: #64748b;
        letter-spacing: 0.01em;
    }

    /* กล่องไอคอนมนสีพาสเทลอ่อน */
    .stat-icon-box {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }

    .stat-icon-indigo {
        background-color: #eef2ff;
        color: #4f46e5;
    }

    .stat-icon-blue {
        background-color: #eff6ff;
        color: #2563eb;
    }

    .stat-icon-emerald {
        background-color: #f0fdf4;
        color: #16a34a;
    }

    .stat-icon-amber {
        background-color: #fffbeb;
        color: #d97706;
    }

    .stat-icon-sky {
        background-color: #f0f9ff;
        color: #0284c7;
    }

    /* ตัวเลขสถิติสีเข้มทรงพลัง คมชัด */
    .stat-metric-value {
        font-size: 1.55rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin-top: 0.35rem;
        margin-bottom: 0.15rem;
    }

    .stat-metric-subtext {
        font-size: 0.75rem;
        color: #64748b;
        margin-bottom: 0.65rem;
        line-height: 1.4;
    }

    .stat-footer-bar {
        padding-top: 0.65rem;
        border-top: 1px solid #f1f5f9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
    }
    /* ใช้สีและรูปทรงป้าย .stat-pill จาก theme/component.blade.php เป็นมาตรฐานกลาง (ไม่เขียนทับซ้ำในหน้านี้) */
</style>

<section>
    <div class="container-fluid">
        <div class="row">
            <div class="page-heading mb-3 py-2">
                <div class="row align-items-center">
                    <div class="col-12 col-md-6 mb-2 mb-md-0">
                        <h3 class="m-0"><i class="fas fa-user-graduate me-2"></i>โครงงานและนักศึกษา</h3>
                        <p class="m-0 mt-1">จัดการข้อมูลนักศึกษา กลุ่มโครงงาน สมาชิก และติดตามสถานะรายปีการศึกษา</p>
                    </div>
                    <div class="col-12 col-md-6 text-md-end text-start">
                        <a href="{{ url('pc-csmju/admin/student/create') }}" class="btn btn-primary shadow-sm">
                            <i class="fas fa-plus"></i> เพิ่มข้อมูลโครงงานและนักศึกษา
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">
            <!-- แท็บสลับข้อมูล (Step Tabs) -->
            <div class="step-tabs">
                <button type="button" class="step-btn active" data-step="1">
                    <i class="fas fa-project-diagram me-2"></i>ข้อมูลกลุ่มโครงงาน (Project Information)
                </button>
                <span class="tab-divider">|</span>
                <button type="button" class="step-btn" data-step="2">
                    <i class="fas fa-id-card me-2"></i>ข้อมูลบัญชีนักศึกษา (Student Accounts)
                </button>
            </div>

            @php
                // คำนวณสรุปสถิติแยกตามปีการศึกษาสำหรับแสดงในการ์ด
                $yearStats = [];
                $pListAll = $projectGroups ?? [];

                // แมปสถานะนักศึกษาสำหรับนำมาคำนวณสถิติ
                $studentStatusMap = [];
                $studentListForMap = $students ?? [];
                if (!empty($studentListForMap)) {
                    foreach ($studentListForMap as $stu) {
                        $sid = is_object($stu) ? $stu->student_id ?? '' : $stu['student_id'] ?? '';
                        $stStatus = is_object($stu)
                            ? $stu->status_student ?? 'doing'
                            : $stu['status_student'] ?? 'doing';
                        if ($sid) {
                            $studentStatusMap[$sid] = $stStatus;
                        }
                    }
                }

                if (!empty($pListAll)) {
                    foreach ($pListAll as $p) {
                        $yr = is_object($p)
                            ? $p->project_year ?? ($p->academic_year ?? '-')
                            : $p['project_year'] ?? ($p['academic_year'] ?? '-');
                        if ($yr === '-' || empty($yr)) {
                            continue;
                        }

                        if (!isset($yearStats[$yr])) {
                            $yearStats[$yr] = [
                                'year' => $yr,
                                'total_projects' => 0,
                                'project_course' => 0,
                                'coop_course' => 0,
                                'status_wait' => 0,
                                'status_waiting_exam_50' => 0,
                                'status_passed_50' => 0,
                                'status_waiting_exam_100' => 0,
                                'status_success' => 0,
                                'status_publish' => 0,
                                'status_cancel' => 0,
                                'student_doing' => 0,
                                'student_passed' => 0,
                                'student_missing' => 0,
                                'student_cancelled' => 0,
                                'student_no_project' => 0,
                                'students_map' => [],
                                'student_batches' => [],
                            ];
                        }

                        $type = is_object($p) ? $p->type ?? 'project' : $p['type'] ?? 'project';
                        $status = is_object($p) ? $p->status_project ?? 'wait' : $p['status_project'] ?? 'wait';

                        $yearStats[$yr]['total_projects']++;
                        if ($type === 'coop') {
                            $yearStats[$yr]['coop_course']++;
                        } else {
                            $yearStats[$yr]['project_course']++;
                        }

                        if ($status === 'success') {
                            $yearStats[$yr]['status_success']++;
                        } elseif ($status === 'publish') {
                            $yearStats[$yr]['status_publish']++;
                        } elseif ($status === 'waiting_exam_50') {
                            $yearStats[$yr]['status_waiting_exam_50']++;
                        } elseif ($status === 'passed_50') {
                            $yearStats[$yr]['status_passed_50']++;
                        } elseif ($status === 'waiting_exam_100') {
                            $yearStats[$yr]['status_waiting_exam_100']++;
                        } elseif ($status === 'cancel') {
                            $yearStats[$yr]['status_cancel']++;
                        } else {
                            $yearStats[$yr]['status_wait']++;
                        }

                        $members = is_object($p) ? $p->members ?? [] : $p['members'] ?? [];
                        if (!empty($members)) {
                            foreach ($members as $m) {
                                $sid = is_object($m) ? $m->student_id ?? '' : $m['student_id'] ?? '';
                                if ($sid && !isset($yearStats[$yr]['students_map'][$sid])) {
                                    $yearStats[$yr]['students_map'][$sid] = true;
                                    $batch = substr($sid, 0, 2);
                                    if ($batch) {
                                        $yearStats[$yr]['student_batches'][$batch] =
                                            ($yearStats[$yr]['student_batches'][$batch] ?? 0) + 1;
                                    }

                                    $stSt = $studentStatusMap[$sid] ?? 'doing';
                                    if ($stSt === 'passed') {
                                        $yearStats[$yr]['student_passed'] =
                                            ($yearStats[$yr]['student_passed'] ?? 0) + 1;
                                    } elseif ($stSt === 'missing') {
                                        $yearStats[$yr]['student_missing'] =
                                            ($yearStats[$yr]['student_missing'] ?? 0) + 1;
                                    } elseif ($stSt === 'cancelled') {
                                        $yearStats[$yr]['student_cancelled'] =
                                            ($yearStats[$yr]['student_cancelled'] ?? 0) + 1;
                                    } elseif ($stSt === 'no_project') {
                                        $yearStats[$yr]['student_no_project'] =
                                            ($yearStats[$yr]['student_no_project'] ?? 0) + 1;
                                    } else {
                                        $yearStats[$yr]['student_doing'] = ($yearStats[$yr]['student_doing'] ?? 0) + 1;
                                    }
                                }
                            }
                        }
                    }
                }
                krsort($yearStats);

                // สร้าง Map จับคู่รหัสนักศึกษา -> ปีโครงงาน สำหรับนำไปใช้กรองในตารางบัญชีนักศึกษา (Step 2)
                $studentProjectYearMap = [];
                if (!empty($pListAll)) {
                    foreach ($pListAll as $p) {
                        $pyr = is_object($p)
                            ? $p->project_year ?? ($p->academic_year ?? '')
                            : $p['project_year'] ?? ($p['academic_year'] ?? '');
                        $members = is_object($p) ? $p->members ?? [] : $p['members'] ?? [];
                        if (!empty($members) && $pyr) {
                            foreach ($members as $m) {
                                $sid = is_object($m) ? $m->student_id ?? '' : $m['student_id'] ?? '';
                                if ($sid) {
                                    $studentProjectYearMap[$sid] = (string) $pyr;
                                }
                            }
                        }
                    }
                }

                // สรุปยอดนักศึกษาสำหรับแต่ละปี
                foreach ($yearStats as $yr => &$st) {
                    $st['total_students'] = count($st['students_map']);
                    krsort($st['student_batches']);
                    unset($st['students_map']);
                }
                unset($st);

                $latestYear = $latestYear ?? (!empty($yearStats) ? (string)array_key_first($yearStats) : null);
                $selectedYear = $selectedYear ?? $latestYear;
                $currentStat =
                    $selectedYear && isset($yearStats[$selectedYear])
                        ? $yearStats[$selectedYear]
                        : [
                            'year' => '-',
                            'total_projects' => 0,
                            'project_course' => 0,
                            'coop_course' => 0,
                            'status_wait' => 0,
                            'status_waiting_exam_50' => 0,
                            'status_passed_50' => 0,
                            'status_waiting_exam_100' => 0,
                            'status_success' => 0,
                            'status_publish' => 0,
                            'status_cancel' => 0,
                            'total_students' => 0,
                            'student_batches' => [],
                            'student_doing' => 0,
                            'student_passed' => 0,
                            'student_missing' => 0,
                            'student_cancelled' => 0,
                            'student_no_project' => 0,
                        ];
            @endphp

            <!-- กล่องสรุปข้อมูลเฉพาะปีที่เลือก (Summary Stats Cards) สไตล์ Minimal คลีนสากล -->
            <div class="row g-3 mb-3">
                <!-- 1. จำนวนนักศึกษา (ปีนั้นๆ) -->
                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                    <div class="card stat-card-clean h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="stat-card-title">จำนวนนักศึกษา</span>
                                <div class="stat-icon-box stat-icon-blue">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="stat-metric-value" id="cardTotalStudents">
                                {{ number_format($currentStat['total_students']) }} คน</div>
                            <div class="stat-metric-subtext" id="cardStudentSubtext">นักศึกษาที่ลงทะเบียนโครงงานในปีนี้
                            </div>
                            <div class="stat-footer-bar" id="cardStudentBatches">
                                @forelse ($currentStat['student_batches'] as $batch => $count)
                                    <span class="badge stat-pill-primary">
                                        รหัส {{ $batch }}: {{ $count }} คน
                                    </span>
                                @empty
                                    <span class="text-muted small">-</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. สถานะนักศึกษา (ปีนั้นๆ) -->
                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                    <div class="card stat-card-clean h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="stat-card-title">สถานะนักศึกษา</span>
                                <div class="stat-icon-box stat-icon-indigo">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <div class="stat-metric-value" id="cardStudentDoingCount">
                                {{ number_format($currentStat['student_doing'] ?? 0) }} คนกำลังทำ</div>
                            <div class="stat-metric-subtext" id="cardStudentStatusSubtext">ผ่านแล้ว
                                {{ $currentStat['student_passed'] ?? 0 }} / ขาดติดต่อ
                                {{ $currentStat['student_missing'] ?? 0 }} / ยกเลิก
                                {{ $currentStat['student_cancelled'] ?? 0 }} / รอจัดกลุ่ม
                                {{ $currentStat['student_no_project'] ?? 0 }}</div>
                            <div class="stat-footer-bar">
                                <span class="badge stat-pill-warning" id="badgeStudentDoingStatus">
                                    <i class="fas fa-clock me-1"></i>กำลังทำ: {{ $currentStat['student_doing'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-success" id="badgeStudentPassedStatus">
                                    <i class="fas fa-check-circle me-1"></i>ผ่านแล้ว:
                                    {{ $currentStat['student_passed'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-danger" id="badgeStudentMissingStatus">
                                    <i class="fas fa-times-circle me-1"></i>ขาดการติดต่อ:
                                    {{ $currentStat['student_missing'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-secondary" id="badgeStudentCancelledStatus">
                                    <i class="fas fa-ban me-1"></i>ยกเลิกโครงงาน:
                                    {{ $currentStat['student_cancelled'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-info" id="badgeStudentNoProjectStatus">
                                    <i class="fas fa-user-clock me-1"></i>ยังไม่มีโครงงาน:
                                    {{ $currentStat['student_no_project'] ?? 0 }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. กลุ่มโครงงานทั้งหมด (ปีนั้นๆ) -->
                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                    <div class="card stat-card-clean h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="stat-card-title">กลุ่มโครงงานทั้งหมด</span>
                                <div class="stat-icon-box stat-icon-emerald">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                            </div>
                            <div class="stat-metric-value" id="cardTotalProjects">
                                {{ number_format($currentStat['total_projects']) }} กลุ่ม</div>
                            <div class="stat-metric-subtext" id="cardProjectSubtext">โครงงาน
                                {{ $currentStat['project_course'] }} / สหกิจ {{ $currentStat['coop_course'] }}</div>
                            <div class="stat-footer-bar">
                                <span class="badge stat-pill-primary" id="badgeProjCourse">
                                    <i class="fas fa-project-diagram me-1"></i>โครงงาน 498:
                                    {{ $currentStat['project_course'] }}
                                </span>
                                <span class="badge stat-pill-success" id="badgeCoopCourse">
                                    <i class="fas fa-building me-1"></i>สหกิจ 497: {{ $currentStat['coop_course'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. สถานะโครงงาน (ปีนั้นๆ) -->
                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                    <div class="card stat-card-clean h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="stat-card-title">สถานะโครงงาน</span>
                                <div class="stat-icon-box stat-icon-amber">
                                    <i class="fas fa-tasks"></i>
                                </div>
                            </div>
                            <div class="stat-metric-value" id="cardWaitProjects">
                                {{ number_format($currentStat['status_wait']) }} กลุ่มดำเนินการ</div>
                            <div class="stat-metric-subtext" id="cardStatusSubtext">รอสอบ 50%:
                                {{ $currentStat['status_waiting_exam_50'] ?? 0 }} / ผ่าน 50%:
                                {{ $currentStat['status_passed_50'] ?? 0 }} / รอสอบ 100%:
                                {{ $currentStat['status_waiting_exam_100'] ?? 0 }} / สำเร็จ
                                {{ $currentStat['status_success'] }} / เผยแพร่
                                {{ $currentStat['status_publish'] ?? 0 }} / ยกเลิก {{ $currentStat['status_cancel'] }}
                            </div>
                            <div class="stat-footer-bar">
                                <span class="badge stat-pill-warning" id="badgeWaitStatus">
                                    <i class="fas fa-clock me-1"></i>ดำเนินการ: {{ $currentStat['status_wait'] }}
                                </span>
                                <span class="badge stat-pill-purple" id="badgeWaitingExam50Status">
                                    <i class="fas fa-calendar-check me-1"></i>รอสอบ 50%:
                                    {{ $currentStat['status_waiting_exam_50'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-info" id="badgePassed50Status">
                                    <i class="fas fa-hourglass-half me-1"></i>ผ่าน 50%:
                                    {{ $currentStat['status_passed_50'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-teal" id="badgeWaitingExam100Status">
                                    <i class="fas fa-calendar-check me-1"></i>รอสอบ 100%:
                                    {{ $currentStat['status_waiting_exam_100'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-success" id="badgeSuccessStatus">
                                    <i class="fas fa-check-circle me-1"></i>สำเร็จ:
                                    {{ $currentStat['status_success'] }}
                                </span>
                                <span class="badge stat-pill-primary" id="badgePublishStatus">
                                    <i class="fas fa-globe me-1"></i>เผยแพร่:
                                    {{ $currentStat['status_publish'] ?? 0 }}
                                </span>
                                <span class="badge stat-pill-danger" id="badgeCancelStatus">
                                    <i class="fas fa-times-circle me-1"></i>ยกเลิก:
                                    {{ $currentStat['status_cancel'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. ปีที่ทำโครงงาน (ปีที่เลือก) -->
                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                    <div class="card stat-card-clean h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="stat-card-title">ปีที่ทำโครงงาน</span>
                                <div class="stat-icon-box stat-icon-sky">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                            </div>
                            <div class="stat-metric-value" id="cardCurrentYearDisplay">ปี พ.ศ.
                                {{ $selectedYear ?? '-' }}
                            </div>
                            <div class="stat-metric-subtext" id="cardYearSubtext">{{ ($selectedYear && $selectedYear == $latestYear) ? 'ปีล่าสุดที่มีข้อมูลในระบบ' : 'ปีการศึกษาที่กำลังแสดงผล' }}</div>
                            <div class="stat-footer-bar">
                                <span class="badge stat-pill-info" id="cardYearBadge">
                                    <i class="fas fa-calendar-alt me-1"></i>ข้อมูลปี {{ $selectedYear ?? '-' }}{{ ($selectedYear && $selectedYear == $latestYear) ? ' (ล่าสุด)' : '' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body px-3 px-md-4">
                    <div class="step-content">
                        <!-- Step 1: ตารางข้อมูลกลุ่มโครงงาน (Project Information) -->
                        <div class="step-pane active" data-step="1">
                            <!-- แผงเครื่องมือตัวกรองสำหรับ Toolbar แถวเดียว -->
                            <div id="projectGroupsTableFilters" class="d-none">
                                <!-- 1. ตัวกรองปีการศึกษา -->
                                <div class="filter-input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary"
                                        title="ปีการศึกษา">
                                        <i class="fas fa-calendar-alt"></i>
                                    </span>
                                    <select id="selectFilterProjectGroupYear" class="custom-select-smooth"
                                        title="เลือกปีการศึกษา">
                                        @php $yearDropdownList = !empty($availableYears) ? $availableYears : array_map(fn($s) => $s['total_projects'] ?? 0, $yearStats); @endphp
                                        @foreach ($yearDropdownList as $yr => $projCount)
                                            <option value="{{ $yr }}"
                                                {{ (string)$yr === (string)$selectedYear ? 'selected' : '' }}>
                                                ปี พ.ศ. {{ $yr }} ({{ $projCount }}
                                                กลุ่ม){{ (string)$yr === (string)$latestYear ? ' - ล่าสุด' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- 2. ตัวกรองประเภทวิชา -->
                                <div class="filter-input-group">
                                    <span class="input-group-text bg-light border-end-0 text-success"
                                        title="ประเภทวิชา">
                                        <i class="fas fa-layer-group"></i>
                                    </span>
                                    <select id="selectFilterProjectGroupType" class="custom-select-smooth"
                                        title="เลือกประเภทวิชา">
                                        <option value="">ทุกประเภทโครงงาน</option>
                                        <option value="project">โครงงาน (498)</option>
                                        <option value="coop">สหกิจศึกษา (497)</option>
                                    </select>
                                </div>

                                <!-- 3. ตัวกรองสถานะโครงงาน -->
                                <div class="filter-input-group">
                                    <span class="input-group-text bg-light border-end-0 text-warning"
                                        title="สถานะโครงงาน">
                                        <i class="fas fa-tasks"></i>
                                    </span>
                                    <select id="selectFilterProjectGroupStatus" class="custom-select-smooth"
                                        title="เลือกสถานะโครงงาน">
                                        <option value="">ทุกสถานะโครงงาน</option>
                                        <option value="wait">กำลังดำเนินการ</option>
                                        <option value="waiting_exam_50">รอสอบ 50%</option>
                                        <option value="passed_50">ผ่านสอบ 50%</option>
                                        <option value="waiting_exam_100">รอสอบ 100%</option>
                                        <option value="success">สำเร็จแล้ว (100%)</option>
                                        <option value="publish">เผยแพร่</option>
                                        <option value="cancel">ยกเลิกโครงงาน</option>
                                    </select>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table
                                    class="table table-bordered table-striped table-hover align-middle dataTable w-100"
                                    id="tableProjectGroups">
                                    <thead class="table-light text-nowrap">
                                        <tr>
                                            <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                            <th scope="col" class="text-center" width="6%">ปีที่ทำ</th>
                                            <th scope="col" class="text-center" width="10%">ประเภท / สถานะ</th>
                                            <th scope="col" class="text-center" width="15%">สมาชิกในกลุ่ม</th>
                                            <th scope="col" class="text-center"
                                                style="min-width: 200px; max-width: 300px;">ชื่อโครงงาน</th>
                                            <th scope="col" class="text-center" width="12%">ที่ปรึกษาโครงงาน
                                            </th>
                                            <th scope="col" class="text-center" width="12%">กรรมการโครงงาน</th>
                                            <th scope="col" class="text-center" width="9%">ที่ปรึกษาพิเศษ</th>
                                            <th scope="col" class="text-center text-nowrap" width="12%">จัดการ
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if (!empty($pListAll) && count($pListAll) > 0)
                                            @foreach ($pListAll as $idx => $p)
                                                @php
                                                    $pId = is_object($p) ? $p->id : $p['id'];
                                                    $pType = is_object($p)
                                                        ? $p->type ?? 'project'
                                                        : $p['type'] ?? 'project';
                                                    $pStatus = is_object($p)
                                                        ? $p->status_project ?? 'wait'
                                                        : $p['status_project'] ?? 'wait';
                                                    $pTitleTh = is_object($p)
                                                        ? $p->title_th ?? '-'
                                                        : $p['title_th'] ?? '-';
                                                    $pTitleEn = is_object($p)
                                                        ? $p->title_en ?? '-'
                                                        : $p['title_en'] ?? '-';
                                                    $pYear = is_object($p)
                                                        ? $p->project_year ?? ($p->academic_year ?? '-')
                                                        : $p['project_year'] ?? ($p['academic_year'] ?? '-');
                                                    $pCompany = is_object($p)
                                                        ? $p->company_name ?? ''
                                                        : $p['company_name'] ?? '';
                                                    $pRemark = is_object($p) ? $p->remark ?? '' : $p['remark'] ?? '';
                                                    $pAdvisor = is_object($p)
                                                        ? $p->advisor_president_name ?? '-'
                                                        : $p['advisor_president_name'] ?? '-';
                                                    $pAdvisorId = is_object($p)
                                                        ? $p->advisor_president_id ?? null
                                                        : $p['advisor_president_id'] ?? null;
                                                    $pCom1 = is_object($p)
                                                        ? $p->advisor_committee_1_name ?? null
                                                        : $p['advisor_committee_1_name'] ?? null;
                                                    $pCom1Id = is_object($p)
                                                        ? $p->advisor_committee_1_id ?? null
                                                        : $p['advisor_committee_1_id'] ?? null;
                                                    $pCom2 = is_object($p)
                                                        ? $p->advisor_committee_2_name ?? null
                                                        : $p['advisor_committee_2_name'] ?? null;
                                                    $pCom2Id = is_object($p)
                                                        ? $p->advisor_committee_2_id ?? null
                                                        : $p['advisor_committee_2_id'] ?? null;
                                                    $pMembers = is_object($p) ? $p->members ?? [] : $p['members'] ?? [];
                                                    $pSpecialAdvisors = is_object($p)
                                                        ? $p->special_advisors ?? []
                                                        : $p['special_advisors'] ?? [];

                                                    // แปลง members เป็น array สำหรับ json_encode
                                                    $membersArr = [];
                                                    if (!empty($pMembers)) {
                                                        foreach ($pMembers as $m) {
                                                            $membersArr[] = [
                                                                'student_id' => is_object($m)
                                                                    ? $m->student_id
                                                                    : $m['student_id'] ?? '',
                                                                'name' => is_object($m)
                                                                    ? $m->name ?? '-'
                                                                    : $m['name'] ?? '-',
                                                            ];
                                                        }
                                                    }

                                                    $pHasDocument = is_object($p)
                                                        ? $p->has_document ?? false
                                                        : $p['has_document'] ?? false;
                                                    $pFormerMembers = is_object($p)
                                                        ? $p->former_members_list ?? []
                                                        : $p['former_members_list'] ?? [];
                                                @endphp
                                                <tr data-year="{{ trim($pYear) }}" data-type="{{ $pType }}"
                                                    data-status="{{ $pStatus }}">
                                                    {{-- 1. ลำดับ --}}
                                                    <td class="text-center">{{ $loop->iteration }}</td>

                                                    {{-- 2. ปีที่ทำโครงงาน --}}
                                                    <td class="text-center">{{ $pYear }}</td>

                                                    {{-- 3. ประเภทวิชา & สถานะโครงงาน (Soft Tag + Status Dot) --}}
                                                    <td class="text-center">
                                                        <div class="d-flex flex-column align-items-center gap-1">
                                                            @if ($pType === 'coop')
                                                                <span class="badge"
                                                                    style="background-color: #f0fdf4; color: #166534; border: 1px solid #dcfce7; font-weight: 500; font-size: 0.75rem;"
                                                                    title="สหกิจศึกษา">
                                                                    <i class="fas fa-building me-1"
                                                                        style="color: #16a34a;"></i>สหกิจ (497)
                                                                </span>
                                                            @else
                                                                <span class="badge"
                                                                    style="background-color: #eff6ff; color: #1e40af; border: 1px solid #dbeafe; font-weight: 500; font-size: 0.75rem;"
                                                                    title="โครงงาน">
                                                                    <i class="fas fa-project-diagram me-1"
                                                                        style="color: #2563eb;"></i>โครงงาน (498)
                                                                </span>
                                                            @endif

                                                            @if ($pStatus === 'publish')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="เผยแพร่">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #6366f1; display: inline-block; margin-right: 5px;"></span>เผยแพร่
                                                                </span>
                                                            @elseif ($pStatus === 'success')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="สำเร็จ (100%)">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #10b981; display: inline-block; margin-right: 5px;"></span>สำเร็จ
                                                                    (100%)
                                                                </span>
                                                            @elseif ($pStatus === 'waiting_exam_50')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="รอสอบ 50%">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #a855f7; display: inline-block; margin-right: 5px;"></span>รอสอบ
                                                                    50%
                                                                </span>
                                                            @elseif ($pStatus === 'passed_50')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="ผ่านสอบ 50%">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #0284c7; display: inline-block; margin-right: 5px;"></span>ผ่านสอบ
                                                                    50%
                                                                </span>
                                                            @elseif ($pStatus === 'waiting_exam_100')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="รอสอบ 100%">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #14b8a6; display: inline-block; margin-right: 5px;"></span>รอสอบ
                                                                    100%
                                                                </span>
                                                            @elseif ($pStatus === 'cancel')
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;" title="ยกเลิก">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #ef4444; display: inline-block; margin-right: 5px;"></span>ยกเลิก
                                                                </span>
                                                            @else
                                                                <span
                                                                    class="d-inline-flex align-items-center text-dark"
                                                                    style="font-size: 0.78rem;"
                                                                    title="กำลังดำเนินการ">
                                                                    <span
                                                                        style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #f59e0b; display: inline-block; margin-right: 5px;"></span>ดำเนินการ
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </td>

                                                    {{-- 4. สมาชิกในกลุ่ม (รหัส + ชื่อ สไตล์คลีน ไร้กรอบ + ประวัติผู้ที่ถูกปลดออก) --}}
                                                    <td>
                                                        @if (!empty($pMembers) && count($pMembers) > 0)
                                                            <div class="d-flex flex-column gap-1">
                                                                @foreach ($pMembers as $m)
                                                                    @php
                                                                        $mSid = is_object($m)
                                                                            ? $m->student_id ?? ''
                                                                            : $m['student_id'] ?? '';
                                                                        $mName = is_object($m)
                                                                            ? $m->name ?? '-'
                                                                            : $m['name'] ?? '-';
                                                                    @endphp
                                                                    <div class="d-flex align-items-baseline gap-2">
                                                                        <span
                                                                            class="text-dark">{{ $mSid }}</span>
                                                                        <span
                                                                            class="text-truncate text-dark fw-semibold"
                                                                            style="max-width: 165px;"
                                                                            title="{{ $mName }}">{{ $mName }}</span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <span class="text-muted small"><i
                                                                    class="fas fa-exclamation-circle me-1"></i>ยังไม่มีสมาชิก</span>
                                                        @endif

                                                        @if (!empty($pFormerMembers) && count($pFormerMembers) > 0)
                                                            <div class="mt-2 pt-1 border-top"
                                                                style="border-color: #e2e8f0 !important;">
                                                                <div class="text-muted"
                                                                    style="font-size: 0.72rem; margin-bottom: 2px;">
                                                                    <i
                                                                        class="fas fa-history me-1 text-secondary"></i>สมาชิกที่ถูกปลดออก:
                                                                </div>
                                                                <div class="d-flex flex-column gap-0">
                                                                    @foreach ($pFormerMembers as $fm)
                                                                        <div class="text-secondary text-truncate"
                                                                            style="font-size: 0.75rem; max-width: 230px;"
                                                                            title="{{ ($fm['student_id'] ?? '') . ' ' . ($fm['name'] ?? '') }} (ปลดเมื่อ {{ $fm['removed_at'] ?? '-' }})">
                                                                            <span
                                                                                class="text-decoration-line-through">{{ $fm['student_id'] ?? '' }}</span>
                                                                            {{ $fm['name'] ?? '-' }}
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </td>

                                                    {{-- 5. ชื่อโครงงาน --}}
                                                    <td class="text-wrap"
                                                        style="white-space: normal !important; min-width: 220px; max-width: 320px;">
                                                        <div class="fw-semibold text-dark"
                                                            style="line-height: 1.4; word-break: break-word;">
                                                            {{ $pTitleTh }}
                                                        </div>
                                                        @if (!empty($pTitleEn) && $pTitleEn !== '-')
                                                            <div class="text-secondary small mt-1"
                                                                style="line-height: 1.35; word-break: break-word; font-size: 0.8rem;">
                                                                {{ $pTitleEn }}
                                                            </div>
                                                        @endif
                                                        @if ($pType === 'coop' && !empty($pCompany))
                                                            <div class="mt-1 small text-secondary">
                                                                {{ $pCompany }}
                                                            </div>
                                                        @endif
                                                    </td>

                                                    {{-- 6. ที่ปรึกษาโครงงาน --}}
                                                    <td>
                                                        @if (!empty($pAdvisor) && $pAdvisor !== '-')
                                                            <div class="fw-medium text-dark small">
                                                                {{ $pAdvisor }}
                                                            </div>
                                                        @else
                                                            <span class="text-muted text-center d-block small">-</span>
                                                        @endif
                                                    </td>

                                                    {{-- 7. กรรมการโครงงาน --}}
                                                    <td>
                                                        @php
                                                            $hasCom =
                                                                (!empty($pCom1) && $pCom1 !== '-') ||
                                                                (!empty($pCom2) && $pCom2 !== '-');
                                                        @endphp
                                                        @if ($hasCom)
                                                            <div class="d-flex flex-column gap-1 small">
                                                                @if (!empty($pCom1) && $pCom1 !== '-')
                                                                    <div class="text-truncate">{{ $pCom1 }}
                                                                    </div>
                                                                @endif
                                                                @if (!empty($pCom2) && $pCom2 !== '-')
                                                                    <div class="text-truncate">{{ $pCom2 }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <span class="text-muted text-center d-block small">-</span>
                                                        @endif
                                                    </td>

                                                    {{-- 8. ที่ปรึกษาพิเศษ --}}
                                                    <td>
                                                        @if (!empty($pSpecialAdvisors) && count($pSpecialAdvisors) > 0)
                                                            <div class="d-flex flex-column gap-1 small">
                                                                @foreach ($pSpecialAdvisors as $sa)
                                                                    <div class="text-truncate" title="ที่ปรึกษาพิเศษ">
                                                                        {{ $sa }}
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <span class="text-muted text-center d-block small">-</span>
                                                        @endif
                                                    </td>

                                                    {{-- 9. จัดการโครงงาน (เปิดเอกสาร / แก้ไข / ลบ) --}}
                                                    <td class="text-center text-nowrap">
                                                        <div class="btn-group" role="group">
                                                            {{-- ปุ่มเปิดดูและจัดการเล่มเอกสาร Word (เปิดไปหน้าตรวจเอกสารโครงงานในแท็บเดิมทันที) --}}
                                                            @if (!empty($pHasDocument))
                                                                <a href="{{ route('admin.projects.document', ['id' => $pId]) }}"
                                                                    class="btn btn-info btn-sm"
                                                                    title="เปิดไปที่หน้าตรวจเอกสารโครงงาน">
                                                                    <i class="fas fa-file-word"></i>
                                                                </a>
                                                            @endif
                                                            <button type="button"
                                                                class="btn btn-warning btn-sm btn-edit-project"
                                                                title="แก้ไขข้อมูลกลุ่มโครงงาน"
                                                                data-id="{{ $pId }}"
                                                                data-type="{{ $pType }}"
                                                                data-status="{{ $pStatus }}"
                                                                data-title-th="{{ $pTitleTh }}"
                                                                data-title-en="{{ $pTitleEn !== '-' ? $pTitleEn : '' }}"
                                                                data-company="{{ $pCompany }}"
                                                                data-remark="{{ $pRemark }}"
                                                                data-advisor-president="{{ $pAdvisor !== '-' ? $pAdvisor : '' }}"
                                                                data-advisor-president-id="{{ $pAdvisorId }}"
                                                                data-advisor-committee1="{{ $pCom1 !== '-' ? $pCom1 : '' }}"
                                                                data-advisor-committee1-id="{{ $pCom1Id }}"
                                                                data-advisor-committee2="{{ $pCom2 !== '-' ? $pCom2 : '' }}"
                                                                data-advisor-committee2-id="{{ $pCom2Id }}"
                                                                data-special-advisors="{{ implode(',', $pSpecialAdvisors) }}"
                                                                data-members="{{ json_encode($membersArr) }}"
                                                                data-former-members="{{ json_encode($pFormerMembers) }}">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <a href="#" data-bs-toggle="modal"
                                                                data-bs-target="#modalDel"
                                                                data-url="{{ url('pc-csmju/admin/student/project/del/' . $pId) }}"
                                                                data-name="โครงงาน: {{ $pTitleTh }}"
                                                                class="btn btn-danger btn-sm"
                                                                title="ลบโครงงานทั้งกลุ่ม">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Step 2: ตารางข้อมูลบัญชีนักศึกษา (Student Accounts) -->
                        <div class="step-pane" data-step="2">
                            <!-- แผงเครื่องมือตัวกรองสำหรับตารางบัญชีนักศึกษา -->
                            <div id="studentTableFilters" class="d-none">
                                <!-- 1. ตัวกรองปีการศึกษา -->
                                <div class="filter-input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary"
                                        title="ปีการศึกษา">
                                        <i class="fas fa-calendar-alt"></i>
                                    </span>
                                    <select id="selectFilterStudentYear" class="custom-select-smooth"
                                        title="เลือกปีการศึกษา">
                                        @php $studentYearDropdownList = !empty($availableYears) ? $availableYears : $yearStats; @endphp
                                        @foreach ($studentYearDropdownList as $yr => $unusedVal)
                                            @php $stuCnt = $studentCountsByYear[$yr] ?? ($yearStats[$yr]['total_students'] ?? 0); @endphp
                                            <option value="{{ $yr }}"
                                                {{ (string)$yr === (string)$selectedYear ? 'selected' : '' }}>
                                                ปี พ.ศ. {{ $yr }} ({{ $stuCnt }}
                                                คน){{ (string)$yr === (string)$latestYear ? ' - ล่าสุด' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- 2. ตัวกรองสถานะนักศึกษา -->
                                <div class="filter-input-group">
                                    <span class="input-group-text bg-light border-end-0 text-info"
                                        title="สถานะนักศึกษา">
                                        <i class="fas fa-user-graduate"></i>
                                    </span>
                                    <select id="selectFilterStudentStatus" class="custom-select-smooth"
                                        title="เลือกสถานะนักศึกษา">
                                        <option value="">ทุกสถานะนักศึกษา</option>
                                        <option value="doing">กำลังทำโครงงาน</option>
                                        <option value="passed">ผ่านโครงงานแล้ว</option>
                                        <option value="missing">ขาดการติดต่อ/พ้นสภาพ</option>
                                        <option value="cancelled">ยกเลิกโครงงาน</option>
                                        <option value="no_project">ยังไม่มีโครงงาน</option>
                                    </select>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table
                                    class="table table-bordered table-striped table-hover align-middle dataTable w-100"
                                    id="tableStudentAccounts">
                                    <thead class="table-light text-nowrap">
                                        <tr>
                                            <th scope="col" class="text-center" width="5%">ลำดับ</th>
                                            <th scope="col" class="text-center" width="7%">รูปภาพ</th>
                                            <th scope="col" class="text-center" width="12%">รหัสนักศึกษา</th>
                                            <th scope="col" class="text-center">ชื่อ-นามสกุล</th>
                                            <th scope="col" class="text-center">ชื่อผู้ใช้</th>
                                            <th scope="col" class="text-center">อีเมล / เบอร์โทร</th>
                                            <th scope="col" class="text-center" width="11%">สถานะนักศึกษา</th>
                                            <th scope="col" class="text-center" width="10%">สถานะบัญชี</th>
                                            <th scope="col" class="text-center text-nowrap" width="10%">จัดการ
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $studentList = $students ?? ($admins ?? []);
                                        @endphp

                                        @if (!empty($studentList) && count($studentList) > 0)
                                            @foreach ($studentList as $i => $s)
                                                @php
                                                    $id = is_object($s) ? $s->id : $s['id'];
                                                    $student_id = is_object($s)
                                                        ? $s->student_id ?? '-'
                                                        : $s['student_id'] ?? '-';
                                                    $name = is_object($s) ? $s->name ?? '-' : $s['name'] ?? '-';
                                                    $username = is_object($s)
                                                        ? $s->username ?? ($s->student_id ?? '-')
                                                        : $s['username'] ?? ($s['student_id'] ?? '-');
                                                    $email = is_object($s) ? $s->email ?? '-' : $s['email'] ?? '-';
                                                    $phone = is_object($s) ? $s->phone ?? '-' : $s['phone'] ?? '-';
                                                    $status = is_object($s) ? $s->status : $s['status'];
                                                    $last_login_at = is_object($s)
                                                        ? $s->last_login_at ?? null
                                                        : $s['last_login_at'] ?? null;
                                                    $profile_picture = is_object($s)
                                                        ? $s->profile_picture ?? null
                                                        : $s['profile_picture'] ?? null;

                                                    if (
                                                        $profile_picture &&
                                                        !str_contains($profile_picture, 'student') &&
                                                        !str_contains($profile_picture, 'teacherandofficer')
                                                    ) {
                                                        $profile_picture = str_replace(
                                                            'profile_image/',
                                                            'profile_image/student/',
                                                            $profile_picture,
                                                        );
                                                    }
                                                    $stuProjYear = $studentProjectYearMap[$student_id] ?? '';
                                                    $stuStatus = is_object($s)
                                                        ? $s->status_student ?? 'doing'
                                                        : $s['status_student'] ?? 'doing';
                                                @endphp
                                                <tr class="{{ $status == '0' ? 'table-row-inactive' : '' }}"
                                                    data-year="{{ $stuProjYear }}"
                                                    data-status-student="{{ $stuStatus }}">
                                                    {{-- 1. ลำดับ --}}
                                                    <td class="text-center">{{ $i + 1 }}</td>

                                                    {{-- 2. รูปภาพ --}}
                                                    <td class="text-center">
                                                        @if (!empty($profile_picture))
                                                            <img src="{{ asset($profile_picture) }}" alt="Profile"
                                                                class="rounded-circle view-image-trigger shadow-sm"
                                                                width="40" height="40"
                                                                style="object-fit: cover; cursor: pointer;"
                                                                title="คลิกเพื่อดูรูปขนาดใหญ่">
                                                        @else
                                                            <div class="rounded-circle bg-light d-inline-flex justify-content-center align-items-center text-muted"
                                                                style="width: 40px; height: 40px; border: 1px solid #dee2e6;">
                                                                <i class="fas fa-user-graduate"></i>
                                                            </div>
                                                        @endif
                                                    </td>

                                                    {{-- 3. รหัสนักศึกษา --}}
                                                    <td class="text-center">
                                                        <span class="text-dark">{{ $student_id }}</span>
                                                    </td>

                                                    {{-- 4. ชื่อ-นามสกุล --}}
                                                    <td>
                                                        <span class="fw-semibold text-dark">{{ $name }}</span>
                                                        @if (empty($s->project_id))
                                                            <span
                                                                class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill ms-1"
                                                                style="font-size: 11px;">
                                                                <i
                                                                    class="fas fa-exclamation-circle me-1"></i>ยังไม่มีโครงงาน
                                                            </span>
                                                        @endif
                                                    </td>

                                                    {{-- 5. ชื่อผู้ใช้ --}}
                                                    <td>
                                                        <div class="text-dark">{{ $username }}</div>
                                                        @if (!empty($last_login_at))
                                                            <div>
                                                                <small class="text-secondary"
                                                                    style="font-size: 0.75rem;"
                                                                    title="เข้าสู่ระบบล่าสุด">
                                                                    <i
                                                                        class="far fa-clock me-1 text-muted"></i>{{ date('d/m/Y H:i', strtotime($last_login_at)) }}
                                                                </small>
                                                            </div>
                                                        @endif
                                                    </td>

                                                    {{-- 6. อีเมล / เบอร์โทร --}}
                                                    <td>
                                                        <div class="small text-dark"><i
                                                                class="far fa-envelope text-muted me-1"></i>{{ $email }}
                                                        </div>
                                                        <div class="small text-secondary"><i
                                                                class="fas fa-phone text-muted me-1"></i>{{ $phone }}
                                                        </div>
                                                    </td>

                                                    {{-- 7. สถานะนักศึกษา (แสดงจุดสีสถานะสไตล์มินิมอลแบบเดียวกับตารางโครงงาน) --}}
                                                    <td class="text-center text-nowrap">
                                                        @if ($stuStatus === 'passed')
                                                            <span class="d-inline-flex align-items-center text-dark"
                                                                title="ผ่านแล้ว">
                                                                <span
                                                                    style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #10b981; display: inline-block; margin-right: 5px;"></span>ผ่านแล้ว
                                                            </span>
                                                        @elseif ($stuStatus === 'missing')
                                                            <span class="d-inline-flex align-items-center text-dark"
                                                                title="ขาดการติดต่อ">
                                                                <span
                                                                    style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #ef4444; display: inline-block; margin-right: 5px;"></span>ขาดการติดต่อ
                                                            </span>
                                                        @elseif ($stuStatus === 'cancelled')
                                                            <span class="d-inline-flex align-items-center text-dark"
                                                                title="ยกเลิกโครงงาน">
                                                                <span
                                                                    style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #6b7280; display: inline-block; margin-right: 5px;"></span>ยกเลิกโครงงาน
                                                            </span>
                                                        @elseif ($stuStatus === 'no_project')
                                                            <span class="d-inline-flex align-items-center text-dark"
                                                                title="ยังไม่มีโครงงาน">
                                                                <span
                                                                    style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #64748b; display: inline-block; margin-right: 5px;"></span>ยังไม่มีโครงงาน
                                                            </span>
                                                        @else
                                                            <span class="d-inline-flex align-items-center text-dark"
                                                                title="กำลังทำ">
                                                                <span
                                                                    style="width: 6.5px; height: 6.5px; border-radius: 50%; background-color: #f59e0b; display: inline-block; margin-right: 5px;"></span>กำลังทำ
                                                            </span>
                                                        @endif
                                                    </td>

                                                    {{-- 8. สถานะบัญชี --}}
                                                    <td class="text-center text-nowrap">
                                                        @if ($status == '1' || $status === 1)
                                                            <a href="javascript:void(0)"
                                                                class="btn btn-sm btn-outline-success"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalConfirmAction"
                                                                data-title="ยืนยันการปิดใช้งาน?"
                                                                data-message="คุณต้องการปิดการใช้งานบัญชีนักศึกษา <b style='font-size: 18px;' >'{{ $name }}'</b> ({{ $student_id }})<br>นักศึกษาจะไม่สามารถเข้าสู่ระบบได้ชั่วคราว"
                                                                data-url="{{ url('pc-csmju/admin/student/status/' . $id . '/0') }}"
                                                                data-btn-text="ปิดใช้งาน" data-btn-class="btn-danger"
                                                                data-icon="fas fa-ban"
                                                                data-icon-box="bg-danger-subtle text-danger"
                                                                title="คลิกเพื่อปิดใช้งาน">
                                                                <i class="fas fa-check-circle me-1"></i> ใช้งานปกติ
                                                            </a>
                                                        @else
                                                            <a href="javascript:void(0)"
                                                                class="btn btn-sm btn-outline-danger"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalConfirmAction"
                                                                data-title="ยืนยันการเปิดใช้งาน?"
                                                                data-message="คุณต้องการเปิดใช้งานบัญชีนักศึกษา <b style='font-size: 18px;' >'{{ $name }}'</b> ({{ $student_id }})"
                                                                data-url="{{ url('pc-csmju/admin/student/status/' . $id . '/1') }}"
                                                                data-btn-text="เปิดใช้งาน"
                                                                data-btn-class="btn-success"
                                                                data-icon="fas fa-check-circle"
                                                                data-icon-box="bg-success-subtle text-success"
                                                                title="คลิกเพื่อเปิดใช้งาน">
                                                                <i class="fas fa-ban me-1"></i> ปิดใช้งาน
                                                            </a>
                                                        @endif
                                                    </td>
                                                    <td class="text-center text-nowrap">
                                                        <div class="btn-group" role="group">
                                                            {{-- ก่อนหน้า: ปุ่มสวมสิทธิ์เข้าใช้งานในฐานะนักศึกษา --}}
                                                            {{-- ทำงาน: เปลี่ยนไอคอนเป็นรูปคนสวมสิทธิ์ (fa-user-secret) --}}
                                                            <a href="{{ route('admin.impersonate', ['type' => 'student', 'id' => $id]) }}"
                                                                class="btn btn-tranfrom btn-sm"
                                                                title="เข้าใช้งานในฐานะ {{ $name }} ({{ $student_id }})">
                                                                <i class="fas fa-user-secret"></i>
                                                            </a>
                                                            <button type="button"
                                                                class="btn btn-warning btn-sm btn-edit-student"
                                                                title="แก้ไขข้อมูลนักศึกษา"
                                                                data-id="{{ $id }}"
                                                                data-student-id="{{ $student_id }}"
                                                                data-name="{{ $name }}"
                                                                data-nickname="{{ is_object($s) ? $s->nickname ?? '' : $s['nickname'] ?? '' }}"
                                                                data-type="{{ is_object($s) ? $s->project_type ?? 'project' : 'project' }}"
                                                                data-status="{{ is_object($s) ? $s->status_student ?? 'doing' : $s['status_student'] ?? 'doing' }}"
                                                                data-email="{{ $email !== '-' ? $email : '' }}"
                                                                data-phone="{{ $phone !== '-' ? $phone : '' }}"
                                                                data-remark="{{ is_object($s) ? $s->remark ?? '' : $s['remark'] ?? '' }}">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <a href="#" data-bs-toggle="modal"
                                                                data-bs-target="#modalDel"
                                                                data-url="{{ url('pc-csmju/admin/student/del/' . $id) }}"
                                                                data-name="{{ $name }} ({{ $student_id }})"
                                                                class="btn btn-danger btn-sm" title="ลบ">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    window.TEACHERS_LIST = {!! json_encode($teachers ?? []) !!};
    window.CSRF_TOKEN = '{{ csrf_token() }}';
    window.YEAR_STATS = {!! json_encode($yearStats ?? []) !!};
    window.LATEST_YEAR = '{{ $latestYear ?? '' }}';
    window.SELECTED_YEAR = '{{ $selectedYear ?? '' }}';
    window.ALL_STUDENTS = {!! json_encode(
        ($students ?? collect([]))->map(function ($s) {
                return [
                    'student_id' => $s->student_id,
                    'name' => $s->name,
                    'project_id' => $s->project_id ?? null,
                    'status_student' => $s->status_student ?? 'doing',
                    'project_status' => $s->project_status ?? null,
                ];
            })->values(),
    ) !!};
</script>
<script src="{{ asset('js/admin/page_student_table_and_card.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/admin/modal_edit_studentandproject.js') }}?v={{ time() }}"></script>
