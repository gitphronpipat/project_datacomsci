<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Project_archivecontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | บล็อกหลัก: index() - แสดงหน้าคลังโครงงานทั้งหมดในระบบสำหรับ Admin (Project Archive)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เข้าถึงผ่าน Admin Auth Middleware (/pc-csmju/admin/archive)
    | • ทำงาน: 
    |     1. ดึงข้อมูลผู้ดูแลระบบและรายชื่ออาจารย์ทั้งหมดในระบบสำหรับให้ Admin เลือกกรองดูเฉพาะท่านได้
    |     2. ค้นหารายการโครงงานทั้งหมดในระบบ (ทั้งโครงงานทั่วไป Project และ สหกิจศึกษา Coop)
    |     3. แนบข้อมูลคณะกรรมการที่ปรึกษา (ประธาน, กรรมการ, ที่ปรึกษาพิเศษ) และสมาชิกนักศึกษา
    |     4. จัดกลุ่มปีการศึกษา มีตัวเลือกดูทุกปีการศึกษา (Default สำหรับ Admin) หรือเลือกปีล่าสุด/ย้อนหลัง
    | • ทำงานต่อ: ส่งข้อมูลไปยัง View admin.index ผ่านเพจ admin.page_project_archive
    */
    public function index(Request $request)
    {
        $adminId = session('id');
        $admin = DB::table('admins')->where('id', $adminId)->first();

        // 1. ดึงรายชื่ออาจารย์ทั้งหมดในระบบสำหรับ Dropdown ตัวกรองของ Admin
        $teachers = DB::table('admins')
            ->where('role', 'teacher')
            ->orderBy('name', 'asc')
            ->get();

        $selectedTeacherId = $request->query('teacher_id');
        $selectedYear = $request->query('year');

        // 2. ดึงเฉพาะโครงงานที่เสร็จสิ้นสมบูรณ์แล้วในระบบ (status_project เป็น success, completed หรือ publish)
        $query = DB::table('projects')
            ->whereIn('status_project', ['success', 'completed', 'publish'])
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc');

        // หากมีการระบุกรองตามอาจารย์ผ่าน Query string (GET param)
        if (!empty($selectedTeacherId)) {
            $selectedTeacher = $teachers->firstWhere('id', (int)$selectedTeacherId);
            $teacherName = $selectedTeacher->name ?? '';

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

        $allProjectsQuery = $query->get();

        // รวบรวมรายชื่ออาจารย์ทั้งหมดในระบบเพื่อจับคู่ชื่อกรรมการที่ปรึกษา
        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        // รวบรวมรายชื่อที่ปรึกษาพิเศษของแต่ละโครงงาน
        $allSpecialAdvisors = [];
        if (Schema::hasTable('project_special_advisors') && $allProjectsQuery->isNotEmpty()) {
            $specialRows = DB::table('project_special_advisors')
                ->whereIn('project_id', $allProjectsQuery->pluck('id'))
                ->get();
            foreach ($specialRows as $row) {
                if (!empty($row->name)) {
                    $allSpecialAdvisors[$row->project_id][] = $row->name;
                }
            }
        }

        $completedProjects = collect();
        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

        foreach ($allProjectsQuery as $project) {
            // ดึงเอกสารเล่มโครงงาน
            $project->document = DB::table('documents')
                ->where('project_id', $project->id)
                ->first();

            // แมปชื่ออาจารย์ที่ปรึกษา
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

            // แมปรายชื่อที่ปรึกษาพิเศษ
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

            // ดึงรายชื่อสมาชิกนักศึกษาในกลุ่ม
            $project->members = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $project->id)
                ->select(
                    'student.student_id',
                    'student.name',
                    'student.profile_picture'
                )
                ->get();

            // จัดรูปแบบวันที่อนุมัติสำเร็จ
            $project->approved_at_formatted = '-';
            if (!empty($project->document) && !empty($project->document->version_history)) {
                $history = json_decode($project->document->version_history, true);
                if (is_array($history)) {
                    foreach (array_reverse($history) as $h) {
                        if (in_array($h['status'] ?? '', ['success_approved', 'approved'])) {
                            $project->approved_at_formatted = $h['date'] ?? ($h['at'] ?? '-');
                            break;
                        }
                    }
                }
            }

            if ($project->approved_at_formatted === '-' && !empty($project->updated_at)) {
                $ts = strtotime($project->updated_at);
                $project->approved_at_formatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543);
            }

            $completedProjects->push($project);
        }

        // จัดกลุ่มปีการศึกษา
        $availableYears = $completedProjects->pluck('project_year')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        $latestYear = !empty($availableYears) ? (string)$availableYears[0] : (string)(date('Y') + 543);

        if (empty($selectedYear)) {
            $selectedYear = $latestYear; // ค่าเริ่มต้น (Default) เป็นปีการศึกษาล่าสุดตามคำสั่งผู้ใช้
        }

        // นับจำนวนโครงงานในแต่ละปีการศึกษา
        $yearCounts = [];
        foreach ($availableYears as $y) {
            $yearCounts[(string)$y] = $completedProjects->where('project_year', $y)->count();
        }

        // กรองตามปีการศึกษาที่เลือก
        if ($selectedYear !== 'all') {
            $filteredProjects = $completedProjects->where('project_year', (int)$selectedYear)->values();
        } else {
            $filteredProjects = $completedProjects;
        }

        $specialCount = 0;
        $totalStudents = 0;
        foreach ($filteredProjects as $p) {
            if (!empty($p->special_advisors)) $specialCount++;
            $totalStudents += count($p->members ?? []);
        }

        $otherYears = array_values(array_filter($availableYears, function($y) use ($latestYear) {
            return (string)$y !== (string)$latestYear;
        }));

        return view('admin.index', [
            'title'             => 'คลังโครงงานทั้งหมดในระบบ',
            'content'           => 'admin.page_project_archive',
            'active_menu'       => 'page_admin_archive',
            'admin'             => $admin,
            'teachers'          => $teachers,
            'selectedTeacherId' => $selectedTeacherId,
            'projects'          => $filteredProjects,
            'allProjectsCount'  => $completedProjects->count(),
            'filteredCount'     => $filteredProjects->count(),
            'availableYears'    => $availableYears,
            'latestYear'        => $latestYear,
            'otherYears'        => $otherYears,
            'yearCounts'        => $yearCounts,
            'selectedYear'      => $selectedYear,
            'specialCount'      => $specialCount,
            'totalStudents'     => $totalStudents,
        ]);
    }
}
