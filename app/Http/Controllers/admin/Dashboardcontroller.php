<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dashboardcontroller extends Controller
{
    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 1: หน้าหลักภาพรวมระบบสำหรับผู้ดูแลระบบ (Admin Overview Dashboard)
     * |--------------------------------------------------------------------------
     * | • ก่อนหน้า: แอดมินล็อกอินเข้าสู่ระบบ หรือคลิกเมนู "หน้าหลัก" (/pc-csmju/admin/dashboard)
     * | • การทำงาน: ใช้ SQL COUNT และ GROUP BY ดึงยอดรวมสะสมทุกปีของ บุคลากร, นักศึกษา,
     * |             โครงงาน, คิวเอกสาร, สรุปรายปี และภาระงานอาจารย์/เจ้าหน้าที่/บุคคลภายนอก (กรองตามปีได้)
     * | • ถัดไป: ส่งตัวเลขสรุปไปยัง View admin.index -> admin.page_dashboard
     */
    public function index(Request $request)
    {
        $selectedTeacherYear = (string) $request->query('teacher_year', 'all');
        if ($selectedTeacherYear === '') {
            $selectedTeacherYear = 'all';
        }
        $selectedOfficerYear = (string) $request->query('officer_year', 'all');
        if ($selectedOfficerYear === '') {
            $selectedOfficerYear = 'all';
        }
        // 1. สรุปยอดบุคลากร (ตาราง admins)
        $adminRoleCounts = Schema::hasTable('admins')
            ? DB::table('admins')
                ->select('role', DB::raw('COUNT(*) as total'))
                ->groupBy('role')
                ->pluck('total', 'role')
                ->toArray()
            : [];

        $teacherCount = (int) ($adminRoleCounts['teacher'] ?? 0);
        $officerCount = (int) ($adminRoleCounts['officer'] ?? 0);
        $adminCount = (int) ($adminRoleCounts['admin'] ?? 0);

        $officerDutyCounts = Schema::hasTable('admins')
            ? DB::table('admins')
                ->where('role', 'officer')
                ->select(DB::raw("COALESCE(officer_duty, 'none') as duty"), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw("COALESCE(officer_duty, 'none')"))
                ->pluck('total', 'duty')
                ->toArray()
            : [];

        $officerProjectCount = (int) ($officerDutyCounts['project'] ?? 0);
        $officerCoopCount = (int) ($officerDutyCounts['coop'] ?? 0);
        $officerNoneCount = (int) ($officerDutyCounts['none'] ?? 0);

        // 2. สรุปยอดนักศึกษาแยกตามสถานะ (ตาราง student)
        $studentStatusCounts = Schema::hasTable('student')
            ? DB::table('student')
                ->select(DB::raw("COALESCE(status_student, 'doing') as st"), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw("COALESCE(status_student, 'doing')"))
                ->pluck('total', 'st')
                ->toArray()
            : [];

        $studentDoing = (int) ($studentStatusCounts['doing'] ?? 0);
        $studentPassed = (int) ($studentStatusCounts['passed'] ?? 0);
        $studentMissing = (int) ($studentStatusCounts['missing'] ?? 0);
        $studentCancelled = (int) ($studentStatusCounts['cancelled'] ?? 0);
        $studentNoProject = (int) ($studentStatusCounts['no_project'] ?? 0);
        $studentTotal = array_sum(array_map('intval', $studentStatusCounts));

        // 3. สรุปยอดโครงงานสะสมทุกปี (ตาราง projects)
        $projectStatusCounts = Schema::hasTable('projects')
            ? DB::table('projects')
                ->select(DB::raw("COALESCE(status_project, 'wait') as st"), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw("COALESCE(status_project, 'wait')"))
                ->pluck('total', 'st')
                ->toArray()
            : [];

        $projectWait = (int) ($projectStatusCounts['wait'] ?? 0);
        $projectWaitingExam50 = (int) ($projectStatusCounts['waiting_exam_50'] ?? 0);
        $projectPassed50 = (int) ($projectStatusCounts['passed_50'] ?? 0);
        $projectWaitingExam100 = (int) ($projectStatusCounts['waiting_exam_100'] ?? 0);
        $projectSuccess = (int) ($projectStatusCounts['success'] ?? 0);
        $projectPublish = (int) ($projectStatusCounts['publish'] ?? 0);
        $projectCancel = (int) ($projectStatusCounts['cancel'] ?? 0);
        $projectTotal = array_sum(array_map('intval', $projectStatusCounts));

        $projectTypeCounts = Schema::hasTable('projects')
            ? DB::table('projects')
                ->select(DB::raw("COALESCE(type, 'project') as ptype"), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw("COALESCE(type, 'project')"))
                ->pluck('total', 'ptype')
                ->toArray()
            : [];

        $coopCourseCount = (int) ($projectTypeCounts['coop'] ?? 0);
        $projectCourseCount = max(0, $projectTotal - $coopCourseCount);

        // 3.1 สรุปยอดโครงงานแยกประเภท (โครงงานทั่วไป 498 vs สหกิจศึกษา 497) สำหรับการ์ดขยาย 2 ฝั่ง
        $projectOnlyStats = [
            'total' => 0,
            'wait' => 0,
            'waiting_exam_50' => 0,
            'passed_50' => 0,
            'waiting_exam_100' => 0,
            'success' => 0,
            'publish' => 0,
            'cancel' => 0,
        ];
        $coopOnlyStats = [
            'total' => 0,
            'wait' => 0,
            'waiting_exam_coop' => 0,
            'success' => 0,
            'publish' => 0,
            'cancel' => 0,
        ];
        if (Schema::hasTable('projects')) {
            $typeStatusRows = DB::table('projects')
                ->select(
                    DB::raw("COALESCE(type, 'project') as ptype"),
                    DB::raw("COALESCE(status_project, 'wait') as st"),
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy(DB::raw("COALESCE(type, 'project')"), DB::raw("COALESCE(status_project, 'wait')"))
                ->get();

            foreach ($typeStatusRows as $tsr) {
                $cnt = (int) $tsr->total;
                $stKey = (string) $tsr->st;
                if ($tsr->ptype === 'coop') {
                    $coopOnlyStats['total'] += $cnt;
                    if (in_array($stKey, ['waiting_exam_100', 'waiting_exam_coop'], true)) {
                        $coopOnlyStats['waiting_exam_coop'] += $cnt;
                    } elseif (array_key_exists($stKey, $coopOnlyStats)) {
                        $coopOnlyStats[$stKey] += $cnt;
                    } else {
                        $coopOnlyStats['wait'] += $cnt;
                    }
                } else {
                    $projectOnlyStats['total'] += $cnt;
                    if (array_key_exists($stKey, $projectOnlyStats)) {
                        $projectOnlyStats[$stKey] += $cnt;
                    } else {
                        $projectOnlyStats['wait'] += $cnt;
                    }
                }
            }
        }

        // 4. สรุปสถานะคิวเอกสารปัจจุบัน (ตาราง documents)
        $docStatusCounts = Schema::hasTable('documents')
            ? DB::table('documents')
                ->select(DB::raw("COALESCE(status, 'draft') as st"), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw("COALESCE(status, 'draft')"))
                ->pluck('total', 'st')
                ->toArray()
            : [];

        $docTotal = array_sum(array_map('intval', $docStatusCounts));
        $docDraft = (int) ($docStatusCounts['draft'] ?? 0);
        $docSubmitted = (int) ($docStatusCounts['submitted'] ?? 0);
        $docForwarded = (int) ($docStatusCounts['forwarded_to_officer'] ?? 0);
        $docApproved = (int) ($docStatusCounts['approved'] ?? 0);
        $docNotCreated = max(0, $projectTotal - $docTotal);

        // 5. สรุปจำนวนโครงงานแยกตามปีการศึกษา (1 SQL GROUP BY Query)
        $yearlySummary = Schema::hasTable('projects')
            ? DB::table('projects')
                ->select(
                    'project_year',
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN type = 'coop' THEN 1 ELSE 0 END) as coop_count"),
                    DB::raw("SUM(CASE WHEN type != 'coop' OR type IS NULL THEN 1 ELSE 0 END) as project_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'wait' OR status_project IS NULL THEN 1 ELSE 0 END) as wait_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'waiting_exam_50' THEN 1 ELSE 0 END) as waiting_exam_50_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'passed_50' THEN 1 ELSE 0 END) as passed_50_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'waiting_exam_100' THEN 1 ELSE 0 END) as waiting_exam_100_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'success' THEN 1 ELSE 0 END) as success_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'publish' THEN 1 ELSE 0 END) as publish_count"),
                    DB::raw("SUM(CASE WHEN status_project = 'cancel' THEN 1 ELSE 0 END) as cancel_count")
                )
                ->whereNotNull('project_year')
                ->groupBy('project_year')
                ->orderBy('project_year', 'desc')
                ->get()
            : collect();

        $missingByYear = (Schema::hasTable('project_members') && Schema::hasTable('student') && Schema::hasTable('projects'))
            ? DB::table('project_members')
                ->join('projects', 'project_members.project_id', '=', 'projects.id')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('student.status_student', 'missing')
                ->whereNotNull('projects.project_year')
                ->select('projects.project_year', DB::raw('COUNT(DISTINCT student.student_id) as total'))
                ->groupBy('projects.project_year')
                ->pluck('total', 'project_year')
                ->toArray()
            : [];

        $yearlySummary->transform(function ($row) use ($missingByYear) {
            $row->missing_count = (int) ($missingByYear[(string) $row->project_year] ?? 0);
            return $row;
        });

        // 6. สรุปภาระงานอาจารย์ (กรองตามปี $selectedTeacherYear)
        $teachers = Schema::hasTable('admins')
            ? DB::table('admins')
                ->where('role', 'teacher')
                ->select('id', 'name', 'profile_picture', 'is_admin')
                ->orderBy('name', 'asc')
                ->get()
            : collect();

        $presQuery = Schema::hasTable('projects')
            ? DB::table('projects')->whereNotNull('advisor_president_id')
            : null;
        $com1Query = Schema::hasTable('projects')
            ? DB::table('projects')->whereNotNull('advisor_committee_1_id')
            : null;
        $com2Query = Schema::hasTable('projects')
            ? DB::table('projects')->whereNotNull('advisor_committee_2_id')
            : null;

        if ($selectedTeacherYear !== 'all') {
            if ($presQuery)
                $presQuery->where('project_year', $selectedTeacherYear);
            if ($com1Query)
                $com1Query->where('project_year', $selectedTeacherYear);
            if ($com2Query)
                $com2Query->where('project_year', $selectedTeacherYear);
        }

        $presCounts = $presQuery
            ? $presQuery
                ->select('advisor_president_id as tid', DB::raw('COUNT(*) as total'))
                ->groupBy('advisor_president_id')
                ->pluck('total', 'tid')
                ->toArray()
            : [];

        $com1Counts = $com1Query
            ? $com1Query
                ->select('advisor_committee_1_id as tid', DB::raw('COUNT(*) as total'))
                ->groupBy('advisor_committee_1_id')
                ->pluck('total', 'tid')
                ->toArray()
            : [];

        $com2Counts = $com2Query
            ? $com2Query
                ->select('advisor_committee_2_id as tid', DB::raw('COUNT(*) as total'))
                ->groupBy('advisor_committee_2_id')
                ->pluck('total', 'tid')
                ->toArray()
            : [];

        $specCounts = [];
        if (Schema::hasTable('project_special_advisors')) {
            $specQuery = DB::table('project_special_advisors')
                ->join('projects', 'project_special_advisors.project_id', '=', 'projects.id')
                ->whereNotNull('project_special_advisors.admin_id');
            if ($selectedTeacherYear !== 'all') {
                $specQuery->where('projects.project_year', $selectedTeacherYear);
            }
            $specCounts = $specQuery
                ->select('project_special_advisors.admin_id as tid', DB::raw('COUNT(DISTINCT project_special_advisors.project_id) as total'))
                ->groupBy('project_special_advisors.admin_id')
                ->pluck('total', 'tid')
                ->toArray();
        }

        $teacherWorkloads = $teachers->map(function ($t) use ($presCounts, $com1Counts, $com2Counts, $specCounts) {
            $tid = (string) $t->id;
            $pres = (int) ($presCounts[$tid] ?? 0);
            $comm = (int) ($com1Counts[$tid] ?? 0) + (int) ($com2Counts[$tid] ?? 0);
            $spec = (int) ($specCounts[$tid] ?? 0);
            return (object) [
                'id' => $t->id,
                'name' => $t->name,
                'profile_picture' => $t->profile_picture,
                'is_admin' => !empty($t->is_admin),
                'president' => $pres,
                'committee' => $comm,
                'special' => $spec,
                'total' => $pres + $comm + $spec,
            ];
        })->sortByDesc('total')->values();

        // 7. สรุปข้อมูลเจ้าหน้าที่ (แยกสิทธิ์โครงงาน 498 / สหกิจ 497 + ที่ปรึกษาพิเศษ + รวม) ตามปี $selectedOfficerYear
        $yearProjectCourseCount = $projectCourseCount;
        $yearCoopCourseCount = $coopCourseCount;
        if ($selectedOfficerYear !== 'all' && Schema::hasTable('projects')) {
            $yrRowSelected = $yearlySummary->firstWhere('project_year', $selectedOfficerYear);
            $yearProjectCourseCount = $yrRowSelected ? (int) $yrRowSelected->project_count : 0;
            $yearCoopCourseCount = $yrRowSelected ? (int) $yrRowSelected->coop_count : 0;
        }

        $officerSpecCounts = [];
        $officerCrossSpecCounts = [];
        if (Schema::hasTable('project_special_advisors')) {
            $offSpecQuery = DB::table('project_special_advisors')
                ->join('projects', 'project_special_advisors.project_id', '=', 'projects.id')
                ->whereNotNull('project_special_advisors.admin_id');
            if ($selectedOfficerYear !== 'all') {
                $offSpecQuery->where('projects.project_year', $selectedOfficerYear);
            }
            $specRowsByOfficer = $offSpecQuery
                ->select('project_special_advisors.admin_id as tid', 'projects.type as ptype', DB::raw('COUNT(DISTINCT project_special_advisors.project_id) as total'))
                ->groupBy('project_special_advisors.admin_id', 'projects.type')
                ->get();

            foreach ($specRowsByOfficer as $sr) {
                $tid = (string) $sr->tid;
                $ptype = ($sr->ptype === 'coop') ? 'coop' : 'project';
                $officerSpecCounts[$tid] = ($officerSpecCounts[$tid] ?? 0) + (int) $sr->total;
                $officerCrossSpecCounts[$tid][$ptype] = ($officerCrossSpecCounts[$tid][$ptype] ?? 0) + (int) $sr->total;
            }
        }

        $officersList = Schema::hasTable('admins')
            ? DB::table('admins')
                ->where('role', 'officer')
                ->select('id', 'name', 'officer_duty', 'status', 'is_admin')
                ->orderBy('name', 'asc')
                ->get()
                ->map(function ($off) use ($yearProjectCourseCount, $yearCoopCourseCount, $officerSpecCounts, $officerCrossSpecCounts) {
                    $tid = (string) $off->id;
                    $duty = $off->officer_duty ?? 'none';
                    $dutyLabel = $duty === 'coop' ? 'สหกิจศึกษา' : ($duty === 'project' ? 'การเรียนรู้อิสระ' : 'ไม่มีสิทธิ์');
                    $responsibleCount = $duty === 'coop' ? $yearCoopCourseCount : ($duty === 'project' ? $yearProjectCourseCount : 0);
                    $spec = (int) ($officerSpecCounts[$tid] ?? 0);
                    // เมื่อเอาคอลัมน์ "กลุ่มที่ดูแล" ออก ให้ยอด "รวม" ตรงกับบทบาทพิเศษที่เจ้าหน้าที่ท่านนั้นรับผิดชอบโดยตรง
                    return (object) [
                        'id' => $off->id,
                        'name' => $off->name,
                        'duty' => $duty,
                        'duty_label' => $dutyLabel,
                        'responsible_count' => $responsibleCount,
                        'special' => $spec,
                        'total' => $spec,
                        'status' => $off->status,
                        'is_admin' => !empty($off->is_admin),
                    ];
                })
            : collect();

        // 8. สรุปรายชื่อที่ปรึกษาพิเศษที่เป็น "บุคคลภายนอก" (admin_id IS NULL) ตามปี $selectedOfficerYear
        $externalAdvisors = collect();
        if (Schema::hasTable('project_special_advisors') && Schema::hasTable('projects')) {
            $extQuery = DB::table('project_special_advisors')
                ->join('projects', 'project_special_advisors.project_id', '=', 'projects.id')
                ->whereNull('project_special_advisors.admin_id');

            if ($selectedOfficerYear !== 'all') {
                $extQuery->where('projects.project_year', $selectedOfficerYear);
            }

            $externalAdvisors = $extQuery
                ->whereRaw("TRIM(project_special_advisors.name) != ''")
                ->select(
                    DB::raw('TRIM(project_special_advisors.name) as name'),
                    'projects.project_year',
                    DB::raw('COUNT(DISTINCT project_special_advisors.project_id) as total')
                )
                ->groupBy(DB::raw('TRIM(project_special_advisors.name)'), 'projects.project_year')
                ->orderByDesc('projects.project_year')
                ->orderByDesc('total')
                ->orderBy(DB::raw('TRIM(project_special_advisors.name)'), 'asc')
                ->get();
        }

        $availableYears = $yearlySummary->pluck('project_year')->map(fn($y) => (string) $y)->values();

        return view('admin.index', [
            'content' => 'admin.page_dashboard',
            'active_menu' => 'page_admin_dashboard',
            'teacherCount' => $teacherCount,
            'officerCount' => $officerCount,
            'adminCount' => $adminCount,
            'officerProjectCount' => $officerProjectCount,
            'officerCoopCount' => $officerCoopCount,
            'officerNoneCount' => $officerNoneCount,
            'studentTotal' => $studentTotal,
            'studentDoing' => $studentDoing,
            'studentPassed' => $studentPassed,
            'studentMissing' => $studentMissing,
            'studentCancelled' => $studentCancelled,
            'studentNoProject' => $studentNoProject,
            'projectTotal' => $projectTotal,
            'projectCourseCount' => $projectCourseCount,
            'coopCourseCount' => $coopCourseCount,
            'projectOnlyStats' => $projectOnlyStats,
            'coopOnlyStats' => $coopOnlyStats,
            'projectWait' => $projectWait,
            'projectWaitingExam50' => $projectWaitingExam50,
            'projectPassed50' => $projectPassed50,
            'projectWaitingExam100' => $projectWaitingExam100,
            'projectSuccess' => $projectSuccess,
            'projectPublish' => $projectPublish,
            'projectCancel' => $projectCancel,
            'docTotal' => $docTotal,
            'docDraft' => $docDraft,
            'docSubmitted' => $docSubmitted,
            'docForwarded' => $docForwarded,
            'docApproved' => $docApproved,
            'docNotCreated' => $docNotCreated,
            'yearlySummary' => $yearlySummary,
            'teacherWorkloads' => $teacherWorkloads,
            'officersList' => $officersList,
            'externalAdvisors' => $externalAdvisors,
            'availableYears' => $availableYears,
            'selectedTeacherYear' => $selectedTeacherYear,
            'selectedOfficerYear' => $selectedOfficerYear,
        ]);
    }
}
