<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Info_projectcontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้ารายละเอียดโครงงานอาจารย์และเจ้าหน้าที่สำหรับ Admin
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินคลิกเมนู "รายละเอียดโครงงาน" (/pc-csmju/admin/projects)
    | • ทำงาน: 1. ดึงรายชื่ออาจารย์ทั้งหมดในระบบสำหรับให้ Admin เลือกกรองดูเฉพาะท่านได้
    |          2. ดึงข้อมูลโครงงานทั้งหมด พร้อมจำแนกบทบาท (ประธาน, กรรมการ, ที่ปรึกษาพิเศษ)
    |          3. คำนวณสถานะคิวการตรวจเล่มเอกสาร (รอตรวจ, ตรวจแล้ว, ร่าง, ยังไม่สร้าง)
    |          4. คำนวณตัวเลขสถิติภาพรวม 5 กล่องแบบเดียวกับ Dashboard อาจารย์
    | • ทำงานต่อ: ส่งข้อมูลเรนเดอร์ผ่าน View admin.index -> admin.page_info_projects
    */
    public function index(Request $request)
    {
        // 1. ดึงปีการศึกษาที่มีในระบบ, รายชื่ออาจารย์ และรายชื่อเจ้าหน้าที่สำหรับ Dropdown ตัวกรองของ Admin
        // ก่อนหน้า: รับ HTTP Request จากเมนูจัดการโครงงาน Admin พร้อม query string (year, teacher_id, officer_id)
        // ทำงาน: ดึงปีการศึกษาทั้งหมดที่มี, อาจารย์, เจ้าหน้าที่ (ที่เปิดสิทธิ์งาน) และคำนวณปีที่เลือกแสดง
        // ถัดไป: นำค่าที่เลือกไปกรองตาราง projects ทุกสถานะในขั้นตอนที่ 2
        $availableYears = DB::table('projects')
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

        $teachers = DB::table('admins')
            ->where('role', 'teacher')
            ->orderBy('name', 'asc')
            ->get();

        $officers = DB::table('admins')
            ->where('role', 'officer')
            ->whereNotNull('officer_duty')
            ->where('officer_duty', '!=', 'none')
            ->orderBy('name', 'asc')
            ->get();

        $selectedTeacherId = $request->query('teacher_id');
        $selectedTeacher = !empty($selectedTeacherId) ? $teachers->firstWhere('id', (int)$selectedTeacherId) : null;
        $teacherName = $selectedTeacher->name ?? '';

        $selectedOfficerId = $request->query('officer_id');
        $selectedOfficer = !empty($selectedOfficerId) ? $officers->firstWhere('id', (int)$selectedOfficerId) : null;

        // 2. ดึงโครงงานทั้งหมดตามปีการศึกษาที่เลือก (จำกัดทีละปีเพื่อไม่ให้โหลดหนัก และรวมทุกสถานะ)
        $query = DB::table('projects')
            ->where('project_year', $selectedYear);

        if ($selectedOfficer) {
            if ($selectedOfficer->officer_duty === 'coop') {
                $query->where('type', 'coop');
            } elseif ($selectedOfficer->officer_duty === 'project') {
                $query->where('type', '!=', 'coop');
            }
        }

        if (!empty($selectedTeacherId)) {
            // กรณีแอดมินเลือกดูเฉพาะโครงงานของอาจารย์ท่านนั้น
            $specialProjectIds = [];
            if (Schema::hasTable('project_special_advisors')) {
                $qSpec = DB::table('project_special_advisors')->where('admin_id', $selectedTeacherId);
                if (!empty($teacherName)) {
                    $qSpec->orWhere('name', $teacherName);
                }
                $specialProjectIds = $qSpec->pluck('project_id')->toArray();
            }

            $query->where(function ($q) use ($selectedTeacherId, $specialProjectIds) {
                $q->where('advisor_president_id', $selectedTeacherId)
                  ->orWhere('advisor_committee_1_id', $selectedTeacherId)
                  ->orWhere('advisor_committee_2_id', $selectedTeacherId)
                  ->orWhere('advisor_special', $selectedTeacherId);
                if (!empty($specialProjectIds)) {
                    $q->orWhereIn('id', $specialProjectIds);
                }
            });
        }

        $projects = $query->orderBy('project_year', 'desc')
                          ->orderBy('id', 'desc')
                          ->get();

        // 3. เตรียมตัวแปรสถิติและดึงข้อมูลเกี่ยวข้องแบบ Batch (ลด N+1 Query)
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

            // จำแนกบทบาท
            $roles = [];
            // ที่ปรึกษาพิเศษ (รวมทั้งคอลัมน์ advisor_special และตาราง project_special_advisors สำหรับบุคคลภายนอก)
            $specList = $allSpecialAdvisors[$project->id] ?? [];
            if (empty($specList) && !empty($project->advisor_special)) {
                if (is_numeric($project->advisor_special)) {
                    $specName = $allAdvisors[$project->advisor_special] ?? null;
                    if ($specName) $specList[] = $specName;
                } else {
                    $specList[] = $project->advisor_special;
                }
            }
            $project->special_advisors = array_values(array_unique(array_filter($specList)));

            if (!empty($selectedTeacherId)) {
                if ($project->advisor_president_id == $selectedTeacherId) {
                    $roles[] = 'president';
                    $presidentCount++;
                }
                if ($project->advisor_committee_1_id == $selectedTeacherId) {
                    $roles[] = 'committee_1';
                    $committeeCount++;
                }
                if ($project->advisor_committee_2_id == $selectedTeacherId) {
                    $roles[] = 'committee_2';
                    $committeeCount++;
                }
                $isSpec = ($project->advisor_special == $selectedTeacherId)
                    || (!empty($teacherName) && $project->advisor_special === $teacherName)
                    || in_array($project->id, $specialProjectIds ?? []);
                if ($isSpec) {
                    $roles[] = 'special';
                    $specialCount++;
                }
                $project->is_special = $isSpec;
            } else {
                // ดูภาพรวมแอดมิน: นับบทบาททั้งหมด (รวมบุคคลภายนอกใน project_special_advisors ด้วย)
                if (!empty($project->advisor_president_id)) {
                    $roles[] = 'president';
                    $presidentCount++;
                }
                if (!empty($project->advisor_committee_1_id) || !empty($project->advisor_committee_2_id)) {
                    $roles[] = 'committee';
                    $committeeCount++;
                }
                $hasAnySpecial = !empty($project->advisor_special) || !empty($project->special_advisors);
                if ($hasAnySpecial) {
                    $roles[] = 'special';
                    $specialCount++;
                }
                $project->is_special = $hasAnySpecial;
            }

            $project->teacher_roles = $roles;
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // ดึงสมาชิกกลุ่มจาก Batch Map
            $project->members = $membersMap->get($project->id, collect());

            // คำนวณสถานะเอกสาร
            $project->submitted_at_formatted = null;
            $project->review_filter_status = 'none';

            if ($project->document) {
                if (!empty($project->document->submitted_at)) {
                    $subTs = strtotime($project->document->submitted_at);
                    $project->submitted_at_formatted = date('j', $subTs) . ' ' . $thaiMonths[(int)date('n', $subTs)] . ' ' . (date('Y', $subTs) + 543) . ' เวลา ' . date('H:i', $subTs) . ' น.';
                }

                $rawApprovals = !empty($project->document->teacher_approvals) 
                    ? json_decode($project->document->teacher_approvals, true) 
                    : [];
                if (!is_array($rawApprovals)) $rawApprovals = [];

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

                $rawRevRequests = !empty($project->document->revision_requests) ? json_decode($project->document->revision_requests, true) : [];
                $project->was_requested_by_me = false;
                $project->is_returned_by_officer = (is_array($rawRevRequests) && !empty($rawRevRequests['officer']) && empty($rawRevRequests['officer']['resolved']));
                $project->has_active_revision_request = !empty($rawRevRequests);

                if ($project->document->status === 'submitted') {
                    $waitingTeacherCount++;
                } elseif ($project->document->status === 'forwarded_to_officer') {
                    $waitingOfficerCount++;
                } elseif ($project->document->status === 'draft') {
                    $draftOrNoneCount++;
                }

                if (in_array($project->document->status, ['submitted', 'forwarded_to_officer', 'waiting_exam'])) {
                    if (!empty($selectedTeacherId)) {
                        $hasApproved = isset($rawApprovals[(string)$selectedTeacherId]);
                        $project->has_current_teacher_approved = $hasApproved;
                        if ($hasApproved) {
                            $reviewedByMeCount++;
                            $project->review_filter_status = 'approved';
                        } else {
                            $waitingMyReviewCount++;
                            $project->review_filter_status = 'waiting';
                        }
                    } else {
                        // ภาพรวม Admin
                        if (in_array($project->document->status, ['forwarded_to_officer', 'waiting_exam'])) {
                            $reviewedByMeCount++;
                            $project->review_filter_status = 'forwarded_to_officer';
                        } elseif ($project->is_all_teachers_approved) {
                            $reviewedByMeCount++;
                            $project->review_filter_status = 'approved';
                        } else {
                            $waitingMyReviewCount++;
                            $project->review_filter_status = 'waiting';
                        }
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

        // จัดลำดับการ์ดตามขั้นตอน: เริ่มร่าง -> ส่งตรวจ -> ส่งต่อ -> รอสอบ 50% -> ผ่าน 50% -> รอสอบ 100%/สหกิจ -> ผ่านสมบูรณ์ -> ยังไม่เริ่มร่าง -> เผยแพร่ -> ยกเลิก
        $getStageRank = function ($item) {
            $pSt = $item->status_project ?? 'wait';
            $dSt = $item->document->status ?? 'none';
            if ($pSt === 'cancel') return 99;
            if ($pSt === 'publish') return 9;
            if ($pSt === 'success') return 7;
            if ($pSt === 'waiting_exam_100' || ($dSt === 'waiting_exam' && (($item->type ?? '') === 'coop' || $pSt === 'passed_50'))) return 6;
            if ($pSt === 'passed_50') return 5;
            if ($pSt === 'waiting_exam_50' || $dSt === 'waiting_exam') return 4;
            if ($dSt === 'forwarded_to_officer') return 3;
            if ($dSt === 'submitted') return 2;
            if ($dSt === 'draft') return 1;
            return 8; // ยังไม่เริ่มสร้างเอกสาร (อยู่หลังงานที่ดำเนินการ และก่อนเผยแพร่/ยกเลิก)
        };
        $projects = $activeProjects->sort(function ($a, $b) use ($getStageRank) {
            $rankA = $getStageRank($a);
            $rankB = $getStageRank($b);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return $b->id <=> $a->id;
        })->values();

        /*
        |--------------------------------------------------------------------------
        | บล็อกคำนวณจำนวนโครงงานสำหรับแท็บตัวกรอง (Filter Counts Calculation)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: จัดเรียงรายการ $projects เรียบร้อยแล้ว
        | • ทำงาน: นับจำนวนโครงงานทั้งหมด, โครงงานทั่วไป (project), และสหกิจศึกษา (coop)
        | • ทำงานต่อ: ส่งค่าไปยัง view เพื่อแสดงตัวเลขบนปุ่มแท็บกรองในหน้า Admin
        */
        $totalOngoing = $projects->count();
        $coopCount = $projects->where('type', 'coop')->count();
        $normalProjectCount = $projects->where('type', '!=', 'coop')->count();

        return view('admin.index', [
            'content'                 => 'admin.page_info_projects',
            'active_menu'             => 'page_admin_projects_info',
            'projects'                => $projects,
            'teachers'                => $teachers,
            'officers'                => $officers,
            'availableYears'          => $availableYears,
            'selectedYear'            => $selectedYear,
            'selectedTeacherId'       => $selectedTeacherId,
            'selectedTeacher'         => $selectedTeacher,
            'selectedOfficerId'       => $selectedOfficerId,
            'selectedOfficer'         => $selectedOfficer,
            'totalOngoing'            => $totalOngoing,
            'coopCount'               => $coopCount,
            'normalProjectCount'      => $normalProjectCount,
            'presidentCount'          => $presidentCount,
            'committeeCount'          => $committeeCount,
            'specialCount'            => $specialCount,
            'waitingMyReviewCount'    => $waitingMyReviewCount,
            'reviewedByMeCount'       => $reviewedByMeCount,
            'statusWaitCount'         => $statusWaitCount,
            'statusPassed50Count'     => $statusPassed50Count,
            'statusSuccessCount'      => $statusSuccessCount,
            'statusPublishCount'      => $statusPublishCount,
            'statusCancelCount'       => $statusCancelCount,
            'waitingTeacherCount'     => $waitingTeacherCount,
            'waitingOfficerCount'     => $waitingOfficerCount,
            'waitingExam50Count'      => $waitingExam50Count,
            'waitingExam100Count'     => $waitingExam100Count,
            'draftOrNoneCount'        => $draftOrNoneCount,
            'admin'                   => DB::table('admins')->where('id', session('id'))->first(),
        ]);
    }
}
