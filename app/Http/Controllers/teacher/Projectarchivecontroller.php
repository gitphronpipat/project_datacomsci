<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Projectarchivecontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | บล็อกหลัก: index() - แสดงหน้าคลังโครงงานที่เสร็จสิ้นแล้วสำหรับอาจารย์ (Project Archive)
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: ตรวจสอบสิทธิ์ผ่าน TeacherAuthMiddleware (เฉพาะผู้ใช้ที่เข้าสู่ระบบด้วยสิทธิ์อาจารย์)
    | • การทำงาน: 
    |     1. ตรวจสอบรหัสอาจารย์จาก Session
    |     2. ค้นหารายการโครงงานทั้งหมดที่อาจารย์มีส่วนเกี่ยวข้อง (ประธาน, กรรมการ 1-2, ที่ปรึกษาพิเศษ)
    |     3. กรองเฉพาะโครงงานที่ "เสร็จสมบูรณ์แล้ว" (status_project = 'success' หรือ 'completed' หรือเอกสารอนุมัติแล้ว 'approved')
    |     4. แนบข้อมูลคณะกรรมการ, ที่ปรึกษาพิเศษ, สมาชิกนักศึกษา และปีการศึกษา
    |     5. จัดกลุ่มปีการศึกษา กำหนด Default เป็นปีล่าสุด และมีตัวเลือกทุกปีการศึกษา/ทุกชั้นปี
    | • ถัดไป: ส่งตัวแปรไปยัง View teacher.index โดยโหลดคอมโพเนนต์หน้า teacher.page_project_archive
    */
    public function index(Request $request)
    {
        // [บล็อกย่อย 1: ดึงข้อมูลโปรไฟล์อาจารย์ปัจจุบัน]
        // • ก่อนหน้า: อ่าน session('id') ของผู้ใช้ที่ล็อกอิน
        // • การทำงาน: ดึงชื่ออาจารย์จากตาราง admins เพื่อใช้แมปบทบาทที่ปรึกษาพิเศษ
        // • ถัดไป: ค้นหา project_id ที่เกี่ยวข้องในตารางที่ปรึกษาพิเศษ
        $teacherId = session('id');
        $teacher = DB::table('admins')->where('id', $teacherId)->first();
        $teacherName = $teacher->name ?? (session('name') ?? '');

        // [บล็อกย่อย 2: ดึงรายการโครงงานที่อาจารย์ได้รับการแต่งตั้งเป็นที่ปรึกษาพิเศษ]
        // • ก่อนหน้า: ได้รหัสและชื่ออาจารย์มาแล้ว
        // • การทำงาน: ตรวจสอบตาราง project_special_advisors ว่ามีชื่อหรือรหัสอาจารย์ท่านนี้หรือไม่
        // • ถัดไป: นำ project_id มารวมเป็นเงื่อนไขค้นหาโครงงาน
        $specialProjectIds = [];
        if (Schema::hasTable('project_special_advisors')) {
            $qSpec = DB::table('project_special_advisors')->where('admin_id', $teacherId);
            if (!empty($teacherName)) {
                $qSpec->orWhere('name', $teacherName);
            }
            $specialProjectIds = $qSpec->pluck('project_id')->toArray();
        }

        // [บล็อกย่อย 3: คิวรี่โครงงานที่อาจารย์มีบทบาทเกี่ยวข้องทั้งหมด]
        // • ก่อนหน้า: เตรียมเงื่อนไขบทบาทอาจารย์และที่ปรึกษาพิเศษ
        // • การทำงาน: ดึงข้อมูลโครงงานจากตาราง projects เรียงตามปีการศึกษาล่าสุดและ id ล่าสุด
        // • ถัดไป: วนลูปตรวจสอบสถานะความสำเร็จและแนบข้อมูลเอกสาร/สมาชิก
        $allProjects = DB::table('projects')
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
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // รวบรวมรายชื่ออาจารย์ทั้งหมดในระบบเพื่อจับคู่ชื่อกรรมการที่ปรึกษา
        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        // รวบรวมรายชื่อที่ปรึกษาพิเศษของแต่ละโครงงาน
        $allSpecialAdvisors = [];
        if (Schema::hasTable('project_special_advisors') && $allProjects->isNotEmpty()) {
            $specialRows = DB::table('project_special_advisors')
                ->whereIn('project_id', $allProjects->pluck('id'))
                ->get();
            foreach ($specialRows as $row) {
                if (!empty($row->name)) {
                    $allSpecialAdvisors[$row->project_id][] = $row->name;
                }
            }
        }

        $completedProjects = collect();

        // [บล็อกย่อย 4: ตรวจสอบสถานะเสร็จสิ้นและแนบรายละเอียดโครงงาน]
        // • ก่อนหน้า: ได้รายการโครงงานทั้งหมดที่อาจารย์รับผิดชอบ
        // • การทำงาน: กรองเฉพาะโครงงานที่มีสถานะสำเร็จ (status_project = success, completed หรือ documents.status = approved)
        // • ถัดไป: นับสถิติบทบาทอาจารย์ และบรรจุเข้า Collection ของคลังโครงงาน
        foreach ($allProjects as $project) {
            // ดึงเอกสารเล่มโครงงาน
            $project->document = DB::table('documents')
                ->where('project_id', $project->id)
                ->first();

            $isDocApproved = !empty($project->document) && ($project->document->status === 'approved');
            $isProjSuccess = in_array($project->status_project, ['success', 'completed']);

            // หากไม่เข้าเงื่อนไขเสร็จสิ้น ให้ข้ามไป (เพราะเป็นโครงงาน Ongoing)
            if (!$isDocApproved && !$isProjSuccess) {
                continue;
            }

            // คำนวณบทบาทของอาจารย์ในโครงงานนี้
            $roles = [];
            if ($project->advisor_president_id == $teacherId) {
                $roles[] = 'president';
            }
            if ($project->advisor_committee_1_id == $teacherId) {
                $roles[] = 'committee_1';
            }
            if ($project->advisor_committee_2_id == $teacherId) {
                $roles[] = 'committee_2';
            }

            $isSpecial = ($project->advisor_special == $teacherId)
                || (!empty($teacherName) && $project->advisor_special === $teacherName)
                || in_array($project->id, $specialProjectIds);

            if ($isSpecial) {
                $roles[] = 'special';
            }
            $project->is_special = $isSpecial;
            $project->teacher_roles = $roles;

            // แนบชื่อประธานและกรรมการคนอื่นๆ
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // แนบรายชื่อที่ปรึกษาพิเศษ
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

            // จัดรูปแบบวันที่ส่ง/อนุมัติเล่ม
            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $project->approved_at_formatted = '-';
            if ($project->document && !empty($project->document->updated_at)) {
                $ts = strtotime($project->document->updated_at);
                $project->approved_at_formatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543);
            }

            $completedProjects->push($project);
        }

        // [บล็อกย่อย 5: สกัดปีการศึกษา และตั้งค่า Default เป็นปีล่าสุด]
        // • ก่อนหน้า: ได้รายการโครงงานที่เสร็จสิ้นทั้งหมด
        // • การทำงาน: สกัดปีการศึกษา เรียงลำดับจากล่าสุดลงไป และตั้ง Default เป็นปีล่าสุด
        //   ถ้าไม่มีการส่ง ?year= มา ให้เลือกปีล่าสุด หากต้องการดูทั้งหมดให้ส่ง ?year=all
        // • ถัดไป: กรองโครงงานตามปีที่เลือก พร้อมนับจำนวนโครงงานแยกตามแต่ละปี
        $availableYears = $completedProjects->pluck('project_year')->filter()->unique()->values()->all();
        rsort($availableYears);

        // นับจำนวนโครงงานของแต่ละปีการศึกษา
        $yearCounts = [];
        foreach ($completedProjects as $cp) {
            $y = (string)$cp->project_year;
            $yearCounts[$y] = ($yearCounts[$y] ?? 0) + 1;
        }

        // กำหนดปีล่าสุดเป็น Default หากไม่ได้เลือกปีใดมา
        $latestYear = !empty($availableYears) ? (string)$availableYears[0] : 'all';
        $selectedYear = $request->query('year', $latestYear);

        // กรองรายการตามปีที่เลือก
        if (!empty($selectedYear) && $selectedYear !== 'all') {
            $filteredProjects = $completedProjects->where('project_year', $selectedYear)->values();
        } else {
            $filteredProjects = $completedProjects;
        }

        // คำนวณสถิติตามบทบาทของโครงงานที่กำลังแสดงผล
        $presidentCount = 0;
        $committeeCount = 0;
        $specialCount = 0;
        foreach ($filteredProjects as $p) {
            $roles = $p->teacher_roles ?? [];
            if (in_array('president', $roles)) $presidentCount++;
            if (in_array('committee_1', $roles) || in_array('committee_2', $roles)) $committeeCount++;
            if (in_array('special', $roles) || !empty($p->is_special)) $specialCount++;
        }

        // แยกรายการปีอื่นๆ ที่ไม่ใช่ปีล่าสุด สำหรับแสดงในตัวเลือกถัดๆ ไป
        $otherYears = array_values(array_filter($availableYears, function($y) use ($latestYear) {
            return (string)$y !== (string)$latestYear;
        }));

        // [บล็อกย่อย 6: ส่งข้อมูลออกไปยัง View]
        // • ก่อนหน้า: เตรียมข้อมูลสถิติ โครงงานที่กรองแล้ว และตัวเลือกปีการศึกษาเรียบร้อย
        // • การทำงาน: เรียกใช้ view teacher.index พร้อมระบุ content เป็น teacher.page_project_archive
        // • ถัดไป: แสดงผลหน้าคลังโครงงานบนบราวเซอร์
        return view('teacher.index', [
            'content'          => 'teacher.page_project_archive',
            'active_menu'      => 'projects',
            'teacher'          => $teacher,
            'projects'         => $filteredProjects,
            'allProjectsCount' => $completedProjects->count(),
            'filteredCount'    => $filteredProjects->count(),
            'availableYears'   => $availableYears,
            'latestYear'       => $latestYear,
            'otherYears'       => $otherYears,
            'yearCounts'       => $yearCounts,
            'selectedYear'     => $selectedYear,
            'presidentCount'   => $presidentCount,
            'committeeCount'   => $committeeCount,
            'specialCount'     => $specialCount,
        ]);
    }
}
