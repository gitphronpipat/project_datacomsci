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
        // 1. ดึงรายชื่ออาจารย์ทั้งหมดในระบบสำหรับ Dropdown ตัวกรองของ Admin
        $teachers = DB::table('admins')
            ->where('role', 'teacher')
            ->orderBy('name', 'asc')
            ->get();

        $selectedTeacherId = $request->query('teacher_id');
        $selectedTeacher = !empty($selectedTeacherId) ? $teachers->firstWhere('id', (int)$selectedTeacherId) : null;
        $teacherName = $selectedTeacher->name ?? '';

        // 2. ดึงโครงงานที่ยังดำเนินการอยู่ (Ongoing: ไม่รวมที่ยกเลิกหรือเสร็จสมบูรณ์แล้ว)
        $query = DB::table('projects')
            ->whereNotIn('status_project', ['cancel', 'completed', 'success', 'publish']);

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

            $query->where(function ($q) use ($selectedTeacherId, $specialProjectIds, $teacherName) {
                $q->where('advisor_president_id', $selectedTeacherId)
                  ->orWhere('advisor_committee_1_id', $selectedTeacherId)
                  ->orWhere('advisor_committee_2_id', $selectedTeacherId)
                  ->orWhere('advisor_special', $selectedTeacherId);
                if (!empty($teacherName)) {
                    $q->orWhere('advisor_special', $teacherName);
                }
                if (!empty($specialProjectIds)) {
                    $q->orWhereIn('id', $specialProjectIds);
                }
            });
        }

        $projects = $query->orderBy('project_year', 'desc')
                          ->orderBy('id', 'desc')
                          ->get();

        // 3. เตรียมตัวแปรสถิติและแมปข้อมูล
        $presidentCount = 0;
        $committeeCount = 0;
        $specialCount = 0;
        $waitingMyReviewCount = 0;
        $reviewedByMeCount = 0;

        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        $allSpecialAdvisors = [];
        if (Schema::hasTable('project_special_advisors') && $projects->isNotEmpty()) {
            $specialRows = DB::table('project_special_advisors')
                ->whereIn('project_id', $projects->pluck('id'))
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
            $project->document = DB::table('documents')->where('project_id', $project->id)->first();

            // จำแนกบทบาท
            $roles = [];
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
                // ดูภาพรวมแอดมิน: นับบทบาททั้งหมด
                if (!empty($project->advisor_president_id)) {
                    $roles[] = 'president';
                    $presidentCount++;
                }
                if (!empty($project->advisor_committee_1_id) || !empty($project->advisor_committee_2_id)) {
                    $roles[] = 'committee';
                    $committeeCount++;
                }
                if (!empty($project->advisor_special)) {
                    $roles[] = 'special';
                    $specialCount++;
                }
                $project->is_special = !empty($project->advisor_special);
            }

            $project->teacher_roles = $roles;
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // ที่ปรึกษาพิเศษ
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

            // ดึงสมาชิกกลุ่ม
            $project->members = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $project->id)
                ->select('student.student_id', 'student.name', 'student.profile_picture')
                ->get();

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

                if (in_array($project->document->status, ['submitted', 'forwarded_to_officer'])) {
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
                        if ($project->is_all_teachers_approved) {
                            $reviewedByMeCount++;
                            $project->review_filter_status = 'approved';
                        } else {
                            $waitingMyReviewCount++;
                            $project->review_filter_status = 'waiting';
                        }
                    }
                } elseif ($project->document->status === 'draft') {
                    $project->review_filter_status = 'draft';
                }
            }

            $activeProjects->push($project);
        }

        // จัดลำดับความสำคัญ: รอตรวจ -> ตรวจแล้ว -> กำลังยกร่าง -> ยังไม่สร้าง
        $projects = $activeProjects->sort(function ($a, $b) {
            $priority = [
                'waiting'  => 1,
                'approved' => 2,
                'draft'    => 3,
                'none'     => 4,
            ];
            $rankA = $priority[$a->review_filter_status ?? 'none'] ?? 5;
            $rankB = $priority[$b->review_filter_status ?? 'none'] ?? 5;
            return $rankA <=> $rankB;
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
            'content'              => 'admin.page_info_projects',
            'active_menu'          => 'page_admin_projects_info',
            'projects'             => $projects,
            'teachers'             => $teachers,
            'selectedTeacherId'    => $selectedTeacherId,
            'selectedTeacher'      => $selectedTeacher,
            'totalOngoing'         => $totalOngoing,
            'coopCount'            => $coopCount,
            'normalProjectCount'   => $normalProjectCount,
            'presidentCount'       => $presidentCount,
            'committeeCount'       => $committeeCount,
            'specialCount'         => $specialCount,
            'waitingMyReviewCount' => $waitingMyReviewCount,
            'reviewedByMeCount'    => $reviewedByMeCount,
            'admin'                => DB::table('admins')->where('id', session('id'))->first(),
        ]);
    }
}
