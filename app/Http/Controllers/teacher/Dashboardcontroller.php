<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dashboardcontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้ารายการโครงงานทั้งหมดของอาจารย์ (Teacher Unified Dashboard)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผ่าน TeacherAuthMiddleware ตรวจสอบสิทธิ์ว่าผู้ใช้ล็อกอินในบทบาท Teacher
    | • ทำงาน: 1. ดึงปีการศึกษาที่มีโครงงานของอาจารย์ท่านนี้ (รวมทุกสถานะทั้งกำลังทำ, รอสอบ, เสร็จสิ้น, เผยแพร่, ยกเลิก)
    |          2. ดึงโครงงานตามปีการศึกษาที่เลือก และคำนวณสถิติภาพรวม 3 การ์ด + บทบาท + คิวเอกสาร
    | • ทำงานต่อ: ส่งข้อมูลไปยัง View teacher.index -> teacher.page_dashboard (ต้นแบบเดียวกับ Admin)
    */
    public function index(Request $request)
    {
        $teacherId = session('id');
        $teacher = DB::table('admins')->where('id', $teacherId)->first();
        $teacherName = $teacher->name ?? (session('name') ?? '');

        // [บล็อก 1: ค้นหาโครงงานที่อาจารย์เป็นที่ปรึกษาพิเศษ]
        // • ก่อนหน้า: ได้รับรหัสและชื่ออาจารย์ที่ล็อกอิน
        // • ทำงาน: ดึงรายการ project_id จากตาราง project_special_advisors (เทียบทั้ง admin_id และชื่อ)
        // • ถัดไป: นำไปใช้กรองปีการศึกษาและรายการโครงงานของอาจารย์
        $specialProjectIds = [];
        if (Schema::hasTable('project_special_advisors')) {
            $qSpec = DB::table('project_special_advisors')->where('admin_id', $teacherId);
            if (!empty($teacherName)) {
                $qSpec->orWhere('name', $teacherName);
            }
            $specialProjectIds = $qSpec->pluck('project_id')->toArray();
        }

        $applyTeacherScope = function ($q) use ($teacherId, $specialProjectIds) {
            $q->where('advisor_president_id', $teacherId)
              ->orWhere('advisor_committee_1_id', $teacherId)
              ->orWhere('advisor_committee_2_id', $teacherId)
              ->orWhere('advisor_special', $teacherId);
            if (!empty($specialProjectIds)) {
                $q->orWhereIn('id', $specialProjectIds);
            }
        };

        // [บล็อก 2: ดึงปีการศึกษาที่มีโครงงานของอาจารย์และกำหนดปีที่เลือกแสดง]
        // • ก่อนหน้า: ได้ขอบเขตโครงงานของอาจารย์
        // • ทำงาน: ดึงปีการศึกษาทั้งหมดที่มีในระบบของอาจารย์ท่านนี้ (เรียงจากปีล่าสุดลงมา)
        // • ถัดไป: ดึงรายการโครงงานทุกสถานะในปีที่เลือก
        $availableYears = DB::table('projects')
            ->where($applyTeacherScope)
            ->select('project_year')
            ->whereNotNull('project_year')
            ->distinct()
            ->orderBy('project_year', 'desc')
            ->pluck('project_year')
            ->map(fn($y) => (string)$y)
            ->values();

        $yearParam = $request->query('year');
        if (!empty($yearParam) && $yearParam !== 'all' && $availableYears->contains((string)$yearParam)) {
            $selectedYear = (string)$yearParam;
        } else {
            $selectedYear = $availableYears->isNotEmpty()
                ? (string)$availableYears->first()
                : (string)(date('Y') + 543);
        }

        $projects = DB::table('projects')
            ->where($applyTeacherScope)
            ->where('project_year', $selectedYear)
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // [บล็อก 3: เตรียมตัวแปรสถิติและดึงข้อมูลเกี่ยวข้องแบบ Batch (ลด N+1 Query)]
        // • ก่อนหน้า: ได้คอลเล็กชัน $projects ของปีที่เลือก
        // • ทำงาน: ดึงข้อมูล documents, project_members, project_special_advisors, และรายชื่ออาจารย์ทั้งหมดในครั้งเดียว
        // • ถัดไป: วนลูปแมปสถานะ บทบาท และคิวเอกสารเข้ากับแต่ละโครงงาน
        $presidentCount = 0;
        $committeeCount = 0;
        $specialCount = 0;
        $waitingMyReviewCount = 0;
        $reviewedByMeCount = 0;

        $statusWaitCount = 0;
        $statusPassed50Count = 0;
        $statusSuccessCount = 0;
        $statusPublishCount = 0;
        $statusCancelCount = 0;

        $waitingTeacherCount = 0;
        $waitingOfficerCount = 0;
        $waitingExam50Count = 0;
        $waitingExam100Count = 0;
        $draftOrNoneCount = 0;

        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        $projectIds = $projects->pluck('id')->toArray();

        $documentsMap = (!empty($projectIds) && Schema::hasTable('documents'))
            ? DB::table('documents')->whereIn('project_id', $projectIds)->get()->keyBy('project_id')
            : collect();

        $membersMap = (!empty($projectIds) && Schema::hasTable('project_members'))
            ? DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->whereIn('project_members.project_id', $projectIds)
                ->select('project_members.project_id', 'student.student_id', 'student.name', 'student.profile_picture')
                ->get()
                ->groupBy('project_id')
            : collect();

        $allSpecialAdvisors = [];
        if (Schema::hasTable('project_special_advisors') && !empty($projectIds)) {
            $specialRows = DB::table('project_special_advisors')
                ->whereIn('project_id', $projectIds)
                ->get();
            foreach ($specialRows as $row) {
                if (!empty($row->name)) {
                    $allSpecialAdvisors[$row->project_id][] = $row->name;
                }
            }
        }

        $activeProjects = collect();
        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

        // [บล็อก 4: ประมวลผลสถานะโครงงาน บทบาท และสถานะเอกสารของแต่ละกลุ่ม]
        // • ก่อนหน้า: เตรียม Batch Maps เรียบร้อย
        // • ทำงาน: นับจำนวนแยกตาม 7 สถานะโครงงาน, บทบาทของอาจารย์, และสถานะการตรวจเล่มของอาจารย์ท่านนี้
        // • ถัดไป: จัดเรียงลำดับความสำคัญ (รอตรวจขึ้นก่อน) แล้วส่งให้ View
        foreach ($projects as $project) {
            $project->document = $documentsMap->get($project->id);

            $pSt = $project->status_project ?? 'wait';
            if ($pSt === 'waiting_exam_50') {
                $waitingExam50Count++;
            } elseif ($pSt === 'waiting_exam_100') {
                $waitingExam100Count++;
            } elseif ($pSt === 'passed_50') {
                $statusPassed50Count++;
            } elseif ($pSt === 'success') {
                $statusSuccessCount++;
            } elseif ($pSt === 'publish') {
                $statusPublishCount++;
            } elseif ($pSt === 'cancel') {
                $statusCancelCount++;
            } else {
                $statusWaitCount++;
            }

            $roles = [];
            if ($project->advisor_president_id == $teacherId) {
                $roles[] = 'president';
                $presidentCount++;
            }
            if ($project->advisor_committee_1_id == $teacherId) {
                $roles[] = 'committee_1';
                $committeeCount++;
            }
            if ($project->advisor_committee_2_id == $teacherId) {
                $roles[] = 'committee_2';
                $committeeCount++;
            }
            $isSpec = ($project->advisor_special == $teacherId)
                || (!empty($teacherName) && $project->advisor_special === $teacherName)
                || in_array($project->id, $specialProjectIds);
            if ($isSpec) {
                $roles[] = 'special';
                $specialCount++;
            }
            $project->is_special = $isSpec;
            $project->teacher_roles = $roles;

            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            $specList = $allSpecialAdvisors[$project->id] ?? [];
            if (empty($specList) && !empty($project->advisor_special)) {
                if (is_numeric($project->advisor_special)) {
                    $specName = $allAdvisors[$project->advisor_special] ?? null;
                    if ($specName) {
                        $specList[] = $specName;
                    }
                } else {
                    $specList[] = $project->advisor_special;
                }
            }
            $project->special_advisors = array_values(array_unique(array_filter($specList)));
            $project->members = $membersMap->get($project->id, collect());

            $project->submitted_at_formatted = null;
            $project->review_filter_status = 'none';
            $project->has_current_teacher_approved = false;
            $project->was_requested_by_me = false;
            $project->is_returned_by_officer = false;
            $project->has_active_revision_request = false;

            if ($project->document) {
                if (!empty($project->document->submitted_at)) {
                    $subTs = strtotime($project->document->submitted_at);
                    $project->submitted_at_formatted = date('j', $subTs) . ' ' . $thaiMonths[(int)date('n', $subTs)] . ' ' . (date('Y', $subTs) + 543) . ' เวลา ' . date('H:i', $subTs) . ' น.';
                }

                $rawApprovals = !empty($project->document->teacher_approvals)
                    ? json_decode($project->document->teacher_approvals, true)
                    : [];
                if (!is_array($rawApprovals)) {
                    $rawApprovals = [];
                }

                $requiredTeacherIds = array_filter([
                    $project->advisor_president_id,
                    $project->advisor_committee_1_id,
                    $project->advisor_committee_2_id,
                ]);
                $totalRequired = count($requiredTeacherIds);
                $approvedCount = count($rawApprovals);

                $project->teacher_approved_count = $approvedCount;
                $project->teacher_total_required = $totalRequired;
                $project->is_all_teachers_approved = ($totalRequired > 0 && $approvedCount >= $totalRequired);
                $project->current_version = (int)($project->document->current_version ?? 1);

                $rawRevRequests = !empty($project->document->revision_requests)
                    ? json_decode($project->document->revision_requests, true)
                    : [];
                if (!is_array($rawRevRequests)) {
                    $rawRevRequests = [];
                }
                $project->was_requested_by_me = isset($rawRevRequests[(string)$teacherId]) && empty($rawRevRequests[(string)$teacherId]['resolved']);
                $project->is_returned_by_officer = !empty($rawRevRequests['officer']) && empty($rawRevRequests['officer']['resolved']);
                $project->has_active_revision_request = !empty($rawRevRequests);

                if ($project->document->status === 'submitted') {
                    $waitingTeacherCount++;
                } elseif ($project->document->status === 'forwarded_to_officer') {
                    $waitingOfficerCount++;
                } elseif ($project->document->status === 'draft') {
                    $draftOrNoneCount++;
                }

                if (in_array($project->document->status, ['submitted', 'forwarded_to_officer', 'waiting_exam'])) {
                    $hasApproved = isset($rawApprovals[(string)$teacherId]);
                    $project->has_current_teacher_approved = $hasApproved;
                    if ($project->document->status === 'forwarded_to_officer') {
                        $reviewedByMeCount++;
                        $project->review_filter_status = 'forwarded_to_officer';
                    } elseif ($hasApproved) {
                        $reviewedByMeCount++;
                        $project->review_filter_status = 'approved';
                    } else {
                        $waitingMyReviewCount++;
                        $project->review_filter_status = 'waiting';
                    }
                } elseif ($project->document->status === 'draft') {
                    $project->review_filter_status = 'draft';
                } elseif (in_array($project->document->status, ['approved', 'success_approved'])) {
                    $project->review_filter_status = 'approved';
                }
            } else {
                $draftOrNoneCount++;
            }

            $activeProjects->push($project);
        }

        // [บล็อก 5: จัดเรียงลำดับการ์ดตามขั้นตอนโครงงาน (เริ่มร่าง -> ยังไม่เริ่ม -> ส่งตรวจ -> ขั้นถัดไป -> ยกเลิกท้ายสุด)]
        $getStageRank = function ($item) {
            $pSt = $item->status_project ?? 'wait';
            $dSt = $item->document->status ?? 'none';
            if ($pSt === 'cancel') return 99;
            if ($pSt === 'publish') return 9;
            if ($pSt === 'success') return 8;
            if ($pSt === 'waiting_exam_100') return 7;
            if ($pSt === 'passed_50') return 6;
            if ($pSt === 'waiting_exam_50') return 5;
            if ($dSt === 'forwarded_to_officer') return 4;
            if ($dSt === 'submitted') return 3;
            if ($dSt === 'draft') return 1;
            return 10; // ยังไม่เริ่มสร้างเอกสาร (อยู่ท้ายกลุ่มที่ดำเนินการแล้ว ก่อนยกเลิก)
        };
        $projects = $activeProjects->sort(function ($a, $b) use ($getStageRank) {
            $rankA = $getStageRank($a);
            $rankB = $getStageRank($b);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return $b->id <=> $a->id;
        })->values();

        $totalOngoing = $projects->count();
        $coopCount = $projects->where('type', 'coop')->count();
        $normalProjectCount = $projects->where('type', '!=', 'coop')->count();

        return view('teacher.index', [
            'content'              => 'teacher.page_dashboard',
            'active_menu'          => 'dashboard',
            'teacher'              => $teacher,
            'projects'             => $projects,
            'availableYears'       => $availableYears,
            'selectedYear'         => $selectedYear,
            'totalOngoing'         => $totalOngoing,
            'coopCount'            => $coopCount,
            'normalProjectCount'   => $normalProjectCount,
            'presidentCount'       => $presidentCount,
            'committeeCount'       => $committeeCount,
            'specialCount'         => $specialCount,
            'waitingMyReviewCount' => $waitingMyReviewCount,
            'reviewedByMeCount'    => $reviewedByMeCount,
            'statusWaitCount'      => $statusWaitCount,
            'statusPassed50Count'  => $statusPassed50Count,
            'statusSuccessCount'   => $statusSuccessCount,
            'statusPublishCount'   => $statusPublishCount,
            'statusCancelCount'    => $statusCancelCount,
            'waitingTeacherCount'  => $waitingTeacherCount,
            'waitingOfficerCount'  => $waitingOfficerCount,
            'waitingExam50Count'   => $waitingExam50Count,
            'waitingExam100Count'  => $waitingExam100Count,
            'draftOrNoneCount'     => $draftOrNoneCount,
        ]);
    }
}
