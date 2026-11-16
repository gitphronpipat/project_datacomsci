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
    | ก้อนที่ 1: เมธอดแสดงหน้าหลัก Dashboard สำหรับอาจารย์ (Teacher Dashboard)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผ่าน TeacherAuthMiddleware ตรวจสอบสิทธิ์ว่าผู้ใช้ล็อกอินในบทบาท Teacher
    | • ทำงาน: ดึงข้อมูลโครงงานที่ยังไม่เสร็จ (Ongoing) ที่อาจารย์รับผิดชอบ (เป็นประธานหรือกรรมการ)
    |          พร้อมดึงสมาชิกในกลุ่ม และสถานะเล่มเอกสารที่ส่งตรวจ
    | • ทำงานต่อ: ส่งข้อมูลไปยัง View teacher.index โดยโหลดเนื้อหาหน้า teacher.page
    */
    public function index()
    {
        $teacherId = session('id');

        // 1. ดึงข้อมูลอาจารย์ปัจจุบันจากตาราง admins
        $teacher = DB::table('admins')->where('id', $teacherId)->first();
        $teacherName = $teacher->name ?? (session('name') ?? '');

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ค้นหาโครงงานที่อาจารย์เป็นที่ปรึกษาพิเศษ (Special Advisor Discovery)
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ตรวจสอบเซสชันและข้อมูลโปรไฟล์ของอาจารย์ที่ล็อกอิน
        | • ทำงาน: ดึงรายการ project_id ที่อาจารย์ได้รับการแต่งตั้งเป็นที่ปรึกษาพิเศษ
        |   ทั้งจากตารางแยก project_special_advisors (ผ่าน admin_id หรือชื่อ)
        | • ถัดไป: นำเงื่อนไขไปรวมในคำสั่ง Query โครงงานทั้งหมดที่อาจารย์รับผิดชอบ
        */
        $specialProjectIds = [];
        if (Schema::hasTable('project_special_advisors')) {
            $qSpec = DB::table('project_special_advisors')->where('admin_id', $teacherId);
            if (!empty($teacherName)) {
                $qSpec->orWhere('name', $teacherName);
            }
            $specialProjectIds = $qSpec->pluck('project_id')->toArray();
        }

        // 2. ดึงเฉพาะโครงงานที่ยังดำเนินการอยู่ (Ongoing: status_project ไม่ใช่ 'completed', 'success', 'cancel')
        //    และอาจารย์คนนี้มีบทบาทเป็น ประธานที่ปรึกษา หรือ กรรมการ 1-2 หรือ ที่ปรึกษาพิเศษ
        //    (โครงงานที่อนุมัติผ่านแล้ว 'success' จะถูกกรองออกไปเพื่อนำไปรวมในหน้าโครงงานที่เสร็จสิ้น)
        $projects = DB::table('projects')
            ->where(function ($q) use ($teacherId, $specialProjectIds, $teacherName) {
                $q->where('advisor_president_id', $teacherId)
                  ->orWhere('advisor_committee_1_id', $teacherId)
                  ->orWhere('advisor_committee_2_id', $teacherId)
                  ->orWhere('advisor_special', $teacherId);
                if (!empty($teacherName)) {
                    $q->orWhere('advisor_special', $teacherName);
                }
                if (!empty($specialProjectIds)) {
                    $q->orWhereIn('id', $specialProjectIds);
                }
            })
            ->whereNotIn('status_project', ['cancel', 'completed', 'success'])
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 3. เตรียมตัวแปรสถิติและคิวเล่มที่นักศึกษาส่งตรวจ
        $presidentCount = 0;
        $committeeCount = 0;
        $specialCount = 0;
        $pendingReviews = [];
        $waitingMyReviewCount = 0;
        $reviewedByMeCount = 0;

        // รวบรวมรายชื่ออาจารย์ทั้งหมดในระบบเพื่อนำมาจับคู่ชื่อที่ปรึกษาในกลุ่มได้รวดเร็ว
        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดึงรายชื่อที่ปรึกษาพิเศษทั้งหมดของโครงงาน (Special Advisors Bulk Fetch)
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ดึงรายการโครงงานที่อาจารย์รับผิดชอบเรียบร้อยแล้ว
        | • ทำงาน: ดึงข้อมูลจากตาราง project_special_advisors เพื่อจัดกลุ่มตาม project_id
        | • ถัดไป: นำไปแมปเข้ากับการ์ดโครงงานแต่ละกลุ่ม
        */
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
        foreach ($projects as $project) {
            // ดึงข้อมูลเอกสารเล่มโครงงานล่าสุด
            $project->document = DB::table('documents')
                ->where('project_id', $project->id)
                ->first();

            // [บล็อก: กรองโครงงานที่อนุมัติผ่านแล้วออก]
            // ก่อนหน้า: ได้รายการโครงงานและเอกสารเล่มมา
            // ทำงาน: หากโครงงานมีสถานะ success, completed, cancel หรือเอกสารเล่ม approved แล้ว ให้ตัดออก
            // ถัดไป: ไม่นำมานับสถิติ และไม่แสดงบนหน้า Ongoing Dashboard (รอรวมในหน้ารวมโครงงานที่เสร็จสิ้น)
            $isDocApproved = !empty($project->document) && ($project->document->status === 'approved');
            $isProjSuccess = in_array($project->status_project, ['cancel', 'completed', 'success']);
            if ($isDocApproved || $isProjSuccess) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | บล็อก: จำแนกบทบาทของอาจารย์ในแต่ละโครงงาน (Role Categorization)
            |--------------------------------------------------------------------------
            | • ก่อนหน้า: ได้รายการโครงงานที่อาจารย์รับผิดชอบมาทั้งหมด
            | • ทำงาน: ตรวจสอบว่าในโครงงานนี้ อาจารย์เป็น ประธาน, กรรมการ, หรือที่ปรึกษาพิเศษ
            |   (อาจารย์ 1 ท่านอาจมีมากกว่า 1 บทบาท หรือเป็นที่ปรึกษาพิเศษอย่างเดียว)
            | • ถัดไป: ส่งบทบาทเข้าสู่แท็กการ์ดและป้ายกำกับบนหน้าเว็บ
            */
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

            $isSpecial = ($project->advisor_special == $teacherId)
                || (!empty($teacherName) && $project->advisor_special === $teacherName)
                || in_array($project->id, $specialProjectIds);

            if ($isSpecial) {
                $roles[] = 'special';
                $specialCount++;
            }
            $project->is_special = $isSpecial;
            $project->teacher_roles = $roles;

            // แนบชื่อประธานและกรรมการคนอื่นๆ
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // แนบรายชื่อที่ปรึกษาพิเศษของโครงงาน
            $specList = $allSpecialAdvisors[$project->id] ?? [];
            if (empty($specList) && !empty($project->advisor_special)) {
                if (is_numeric($project->advisor_special)) {
                    $specName = $allAdvisors[$project->advisor_special] ?? (DB::table('admins')->where('id', $project->advisor_special)->value('name') ?? null);
                    if ($specName) {
                        $specList[] = $specName;
                    }
                } else {
                    $specList[] = $project->advisor_special;
                }
            }
            $project->special_advisors = array_values(array_unique(array_filter($specList)));

            // ดึงสมาชิกนักศึกษาในกลุ่มโครงงาน
            $project->members = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $project->id)
                ->select(
                    'student.student_id',
                    'student.name',
                    'student.profile_picture'
                )
                ->get();

            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $project->submitted_at_formatted = null;
            $project->review_filter_status = 'none';

            if ($project->document) {
                if (!empty($project->document->submitted_at)) {
                    $subTs = strtotime($project->document->submitted_at);
                    $project->submitted_at_formatted = date('j', $subTs) . ' ' . $thaiMonths[(int)date('n', $subTs)] . ' ' . (date('Y', $subTs) + 543) . ' เวลา ' . date('H:i', $subTs) . ' น.';
                }

                // คำนวณสถานะการอนุมัติของเล่มที่ส่งตรวจ (submitted) หรือส่งต่อเจ้าหน้าที่แล้ว (forwarded_to_officer)
                if (in_array($project->document->status, ['submitted', 'forwarded_to_officer'])) {
                    $rawApprovals = !empty($project->document->teacher_approvals) 
                        ? json_decode($project->document->teacher_approvals, true) 
                        : [];
                    if (!is_array($rawApprovals)) {
                        $rawApprovals = [];
                    }

                    $teacherIdStr = (string)$teacherId;
                    $hasCurrentApproved = isset($rawApprovals[$teacherIdStr]);
                    $project->has_current_teacher_approved = $hasCurrentApproved;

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

                    // ตรวจสอบเวอร์ชันและประวัติการสั่งแก้
                    $currentVer = (int)($project->document->current_version ?? 1);
                    $project->current_version = $currentVer;
                    $rawRevRequests = !empty($project->document->revision_requests) ? json_decode($project->document->revision_requests, true) : [];
                    $project->was_requested_by_me = (is_array($rawRevRequests) && isset($rawRevRequests[$teacherIdStr]));

                    if ($hasCurrentApproved) {
                        $reviewedByMeCount++;
                        $project->review_filter_status = 'approved';
                    } else {
                        $waitingMyReviewCount++;
                        $project->review_filter_status = 'waiting';
                    }

                    $pendingReviews[] = $project;
                } elseif ($project->document->status === 'draft') {
                    $project->review_filter_status = 'draft';
                    $rawRevRequests = !empty($project->document->revision_requests) ? json_decode($project->document->revision_requests, true) : [];
                    $project->has_active_revision_request = !empty($rawRevRequests);
                    $project->is_returned_by_officer = (is_array($rawRevRequests) && !empty($rawRevRequests['officer']) && empty($rawRevRequests['officer']['resolved']));
                    $project->current_version = (int)($project->document->current_version ?? 1);

                    // ตรวจสอบว่าอาจารย์ท่านนี้เคยตรวจผ่านเล่มนี้แล้วหรือไม่
                    $rawApprovals = !empty($project->document->teacher_approvals) ? json_decode($project->document->teacher_approvals, true) : [];
                    $teacherIdStr = (string)$teacherId;
                    $project->has_current_teacher_approved = is_array($rawApprovals) && isset($rawApprovals[$teacherIdStr]);
                    $project->teacher_approved_count = is_array($rawApprovals) ? count($rawApprovals) : 0;
                    $requiredTeacherIds = array_filter([
                        $project->advisor_president_id,
                        $project->advisor_committee_1_id,
                        $project->advisor_committee_2_id,
                    ]);
                    $project->teacher_total_required = count($requiredTeacherIds);

                    if ($project->is_returned_by_officer && $project->has_current_teacher_approved) {
                        $reviewedByMeCount++;
                    }
                }
            }

            $activeProjects->push($project);
        }
        $projects = $activeProjects;

        /*
        |--------------------------------------------------------------------------
        | บล็อก: จัดเรียงลำดับการ์ดโครงงาน (Priority Sorting)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: คำนวณ review_filter_status ของทุกโครงงานในลูปเรียบร้อยแล้ว
        | • ทำงาน: จัดลำดับการ์ดให้กลุ่มที่มีสถานะ "รอคุณตรวจ" (waiting) ขึ้นเป็นอันดับแรกสุดเสมอ
        |   ตามด้วย "ตรวจแล้ว" (approved) -> "กำลังยกร่าง" (draft) -> "ยังไม่สร้างเอกสาร" (none)
        | • ทำงานต่อ: ส่ง Collection ที่เรียงลำดับแล้วไปยัง View หน้า Dashboard
        */
        $projects = $projects->sort(function ($a, $b) {
            $priority = [
                'waiting'  => 1, // ความสำคัญสูงสุด: รออาจารย์ตรวจ ให้ขึ้นการ์ดแรก
                'approved' => 2, // ตรวจแล้ว
                'draft'    => 3, // กำลังยกร่าง
                'none'     => 4, // ยังไม่ได้สร้างเอกสาร
            ];
            $rankA = $priority[$a->review_filter_status ?? 'none'] ?? 5;
            $rankB = $priority[$b->review_filter_status ?? 'none'] ?? 5;

            // หากสถานะต่างกัน ให้เอาอันดับที่มีค่าน้อยกว่า (1) ขึ้นก่อน
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            // หากเป็นกลุ่มที่รอตรวจเหมือนกัน ให้เรียงเวลาส่งตรวจล่าสุดขึ้นก่อน
            $timeA = !empty($a->document->submitted_at) ? strtotime($a->document->submitted_at) : 0;
            $timeB = !empty($b->document->submitted_at) ? strtotime($b->document->submitted_at) : 0;
            if ($timeA !== $timeB) {
                return $timeB <=> $timeA;
            }

            // ลำดับสำรอง: เรียงตาม id ถอยหลัง
            return $b->id <=> $a->id;
        })->values();

        return view('teacher.index', [
            'content'              => 'teacher.page_dashboard',
            'active_menu'          => 'dashboard',
            'teacher'              => $teacher,
            'projects'             => $projects,
            'presidentCount'       => $presidentCount,
            'committeeCount'       => $committeeCount,
            'specialCount'         => $specialCount,
            'totalOngoing'         => count($projects),
            'pendingReviews'       => $pendingReviews,
            'waitingMyReviewCount' => $waitingMyReviewCount,
            'reviewedByMeCount'    => $reviewedByMeCount,
        ]);
    }
}
