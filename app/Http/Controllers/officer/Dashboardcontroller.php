<?php

namespace App\Http\Controllers\officer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dashboardcontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้าหลัก Dashboard สำหรับเจ้าหน้าที่ (Officer Dashboard)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผ่าน OfficerAuthMiddleware ตรวจสอบสิทธิ์ว่าเป็น Officer ที่ล็อกอินสมบูรณ์
    | • ทำงาน: ดึงข้อมูลโครงงานทั้งหมดในสาขาที่กำลังดำเนินการ พร้อมเอกสารที่อาจารย์ส่งต่อมาให้เจ้าหน้าที่
    |          จัดกลุ่มสถานะเป็น 1) รอตรวจ 50%  2) รอตรวจ 100%  3) ผ่านโครงงานแล้ว
    | • ทำงานต่อ: ส่งข้อมูลไปเรนเดอร์ที่ View officer/index ผ่านเพจ officer/page_dashboard
    */
    public function index(Request $request)
    {
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();

        // ระบุบทบาทหน้าที่รับผิดชอบของเจ้าหน้าที่แต่ละท่าน:
        // 1. น.ส.สุภาพรรณ อนุตรกุล (supaphan) -> ดูแลเฉพาะ "โครงงานทั่วไป (Regular Project)"
        // 2. น.ส.พัชรี ยางยืน (patcharee) -> ดูแลเฉพาะ "สหกิจศึกษา (Cooperative Education)"
        $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
        $officerName = (string)(session('name') ?? ($officer->name ?? ''));
        $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
        $allowedType = $isCoopOfficer ? 'coop' : 'project';
        $dutyLabel = $isCoopOfficer ? 'สหกิจศึกษา' : 'โครงงานทั่วไป';

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดึงรายการโครงงานตามหน้าที่รับผิดชอบของเจ้าหน้าที่ (Officer Project Fetch)
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ระบุประเภทโครงงานที่เจ้าหน้าที่รับผิดชอบ ($allowedType)
        | • ทำงาน: ดึงเฉพาะโครงงานที่ยังดำเนินการอยู่ (Ongoing) ไม่รวม status_project ที่เป็น cancel, completed, success
        |          (โครงงานที่ผ่านแล้ว 'success' จะถูกแยกไปแสดงในหน้าคลังโครงงานที่เสร็จสิ้นเหมือนของอาจารย์)
        | • ถัดไป: นำไปคำนวณสถานะและนับสถิติบนแดชบอร์ด
        */
        $projects = DB::table('projects')
            ->whereNotIn('status_project', ['cancel', 'completed', 'success'])
            ->where('type', $allowedType)
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 2. ดึงรายชื่ออาจารย์ทั้งหมดในระบบเพื่อแมปชื่อที่ปรึกษาอย่างรวดเร็ว
        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดึงรายชื่อที่ปรึกษาพิเศษของโครงงาน (Special Advisors Bulk Fetch)
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ดึงรายการโครงงานในความรับผิดชอบเรียบร้อยแล้ว
        | • ทำงาน: ดึงข้อมูลจากตาราง project_special_advisors เพื่อจัดกลุ่มตาม project_id
        | • ถัดไป: นำไปแสดงผลข้อความรายชื่อที่ปรึกษาพิเศษบนการ์ดโครงงาน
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

        // 3. ตัวนับสถิติบน Dashboard (นับเฉพาะโครงงานที่กำลังดำเนินการในความรับผิดชอบ)
        $countWaiting = 0;   // เล่มที่รอเจ้าหน้าที่ตรวจ
        $countPassed50 = 0;  // โครงงานที่สอบผ่าน 50% แล้ว
        $countSpecial = 0;   // โครงงานที่มีที่ปรึกษาพิเศษ
        $countTotal = count($projects);

        // พยายามขยายคอลัมน์ status ในตาราง documents ให้รองรับ forwarded_to_officer เสมอ (รันเฉพาะ MySQL)
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement("ALTER TABLE `documents` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'draft'");
            } catch (\Throwable $e) {}
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

        foreach ($projects as $project) {
            // แมปชื่ออาจารย์ที่ปรึกษา
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // แมปรายชื่อที่ปรึกษาพิเศษของโครงงาน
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

            // ดึงข้อมูลเอกสารเล่มโครงงาน
            $project->document = DB::table('documents')
                ->where('project_id', $project->id)
                ->first();

            $project->submitted_at_formatted = null;
            $project->is_waiting_review = false;
            $project->review_filter_status = 'none';
            $project->teacher_approved_count = 0;
            $project->teacher_total_required = 0;

            if ($project->document) {
                $doc = $project->document;

                // จัดรูปแบบวันเวลาที่ส่งตรวจ
                if (!empty($doc->submitted_at)) {
                    $subTs = strtotime($doc->submitted_at);
                    $project->submitted_at_formatted = date('j', $subTs) . ' ' . $thaiMonths[(int)date('n', $subTs)] . ' ' . (date('Y', $subTs) + 543) . ' เวลา ' . date('H:i', $subTs) . ' น.';
                }

                // ประวัติการสั่งแก้ไข (Revisions)
                $versionHistory = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                $project->returned_revisions_count = 0;
                if (is_array($versionHistory)) {
                    foreach ($versionHistory as $vh) {
                        if (($vh['status'] ?? '') === 'returned_for_revision') {
                            $project->returned_revisions_count++;
                        }
                    }
                }

                // ตรวจสอบการอนุมัติของอาจารย์ที่ปรึกษาทุกคน (ประธาน + กรรมการ)
                $requiredAdvisors = array_filter([
                    $project->advisor_president_id,
                    $project->advisor_committee_1_id,
                    $project->advisor_committee_2_id,
                ]);
                $totalRequired = count($requiredAdvisors);
                $rawApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                $approvedCount = 0;
                if (is_array($rawApprovals)) {
                    foreach ($requiredAdvisors as $rId) {
                        if (isset($rawApprovals[(string)$rId])) {
                            $approvedCount++;
                        }
                    }
                }

                $project->teacher_approved_count = $approvedCount;
                $project->teacher_total_required = $totalRequired;
                $isAllTeachersApproved = ($totalRequired > 0 && $approvedCount >= $totalRequired);

                // หากอาจารย์อนุมัติครบทุกคน หรือสถานะเป็น forwarded_to_officer -> ถือว่ามาถึงด่านเจ้าหน้าที่แล้ว!
                $isForwarded = ($doc->status === 'forwarded_to_officer');
                if (!$isForwarded && $isAllTeachersApproved && $doc->status === 'submitted') {
                    // ปรับสถานะเป็น forwarded_to_officer ให้อัตโนมัติในฐานข้อมูล
                    try {
                        DB::table('documents')->where('id', $doc->id)->update([
                            'status'     => 'forwarded_to_officer',
                            'updated_at' => now(),
                        ]);
                        $doc->status = 'forwarded_to_officer';
                        $isForwarded = true;
                    } catch (\Throwable $e) {
                        $isForwarded = true;
                    }
                }

                if ($isForwarded) {
                    $project->is_waiting_review = true;
                    $project->review_filter_status = 'waiting';
                    $countWaiting++;
                } elseif ($project->status_project === 'passed_50') {
                    $countPassed50++;
                    $project->review_filter_status = 'passed_50';
                } elseif ($doc->status === 'draft') {
                    $project->review_filter_status = 'draft';
                } elseif ($doc->status === 'submitted') {
                    $project->review_filter_status = 'submitted_teacher';
                }
            } else {
                if ($project->status_project === 'passed_50') {
                    $countPassed50++;
                    $project->review_filter_status = 'passed_50';
                } else {
                    $project->review_filter_status = 'none';
                }
            }

            if (!empty($project->special_advisors)) {
                $countSpecial++;
            }

            // คำนวณชื่อโฟลเดอร์ไฟล์เอกสารกลุ่ม เช่น 349_356
            $memberIds = $project->members->pluck('student_id')->toArray();
            $last3List = array_map(function ($sid) {
                return substr($sid, -3);
            }, $memberIds);
            sort($last3List);
            $project->group_folder = implode('_', $last3List);
        }

        /*
        |--------------------------------------------------------------------------
        | บล็อก: จัดเรียงลำดับการ์ด (Priority Sorting) เหมือน Dashboard อาจารย์
        |--------------------------------------------------------------------------
        | • ลำดับที่ 1: กลุ่มที่ "รอเจ้าหน้าที่ตรวจ" (waiting) ขึ้นการ์ดแรกสุดเสมอ!
        | • ลำดับถัดไป: ผ่าน 50% -> รออาจารย์ตรวจ -> กำลังยกร่าง -> ยังไม่สร้าง
        */
        $projects = $projects->sort(function ($a, $b) {
            $priority = [
                'waiting'           => 1, // สำคัญที่สุด: เล่มที่รอตรวจ ให้ขึ้นการ์ดแรก
                'passed_50'         => 2, // ผ่านสอบ 50% แล้ว
                'submitted_teacher' => 3,
                'draft'             => 4,
                'none'              => 5,
            ];
            $rankA = $priority[$a->review_filter_status ?? 'none'] ?? 6;
            $rankB = $priority[$b->review_filter_status ?? 'none'] ?? 6;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return $b->id <=> $a->id;
        });

        $data = [
            'title'         => 'ระบบจัดการเอกสารเล่มปริญญานิพนธ์ (สำหรับเจ้าหน้าที่)',
            'content'       => 'officer/page_dashboard',
            'active_menu'   => 'dashboard',
            'officer'       => $officer,
            'projects'      => $projects,
            'countWaiting'  => $countWaiting,
            'countPassed50' => $countPassed50,
            'countSpecial'  => $countSpecial,
            'countTotal'    => $countTotal,
            'allowedType'   => $allowedType,
            'dutyLabel'     => $dutyLabel,
            'isCoopOfficer' => $isCoopOfficer,
        ];

        return view('officer/index', $data);
    }
}
