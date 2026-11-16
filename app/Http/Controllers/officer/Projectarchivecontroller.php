<?php

namespace App\Http\Controllers\officer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Projectarchivecontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | บล็อกหลัก: index() - แสดงหน้าคลังโครงงานที่เสร็จสิ้นแล้วสำหรับเจ้าหน้าที่ (Officer Project Archive)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผ่าน OfficerAuthMiddleware ตรวจสอบสิทธิ์ว่าผู้ใช้ล็อกอินในบทบาท Officer
    | • ทำงาน: 
    |     1. ตรวจสอบหน้าที่รับผิดชอบของเจ้าหน้าที่ (โครงงานทั่วไป หรือ สหกิจศึกษา)
    |     2. ค้นหารายการโครงงานที่ผ่านการอนุมัติสมบูรณ์แล้ว (status_project = 'success' หรือ 'completed')
    |     3. แนบข้อมูลคณะกรรมการที่ปรึกษา, ที่ปรึกษาพิเศษ, สมาชิกนักศึกษา และวันที่อนุมัติเล่ม
    |     4. จัดกลุ่มปีการศึกษา กำหนด Default เป็นปีล่าสุด พร้อมตัวเลือกดูทุกปีการศึกษา
    | • ทำงานต่อ: ส่งข้อมูลไปยัง View officer.index ผ่านเพจ officer.page_project_archive
    */
    public function index(Request $request)
    {
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();

        // ระบุบทบาทหน้าที่รับผิดชอบของเจ้าหน้าที่:
        // 1. น.ส.สุภาพรรณ อนุตรกุล (supaphan) -> ดูแลเฉพาะ "โครงงานทั่วไป (project)"
        // 2. น.ส.พัชรี ยางยืน (patcharee) -> ดูแลเฉพาะ "สหกิจศึกษา (coop)"
        $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
        $officerName = (string)(session('name') ?? ($officer->name ?? ''));
        $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
        $allowedType = $isCoopOfficer ? 'coop' : 'project';
        $dutyLabel = $isCoopOfficer ? 'สหกิจศึกษา' : 'โครงงานทั่วไป';

        // 1. ดึงเฉพาะโครงงานที่ "เสร็จสิ้นสมบูรณ์แล้ว" (status_project เป็น success หรือ completed)
        $allCompletedQuery = DB::table('projects')
            ->whereIn('status_project', ['success', 'completed'])
            ->where('type', $allowedType)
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
        if (Schema::hasTable('project_special_advisors') && $allCompletedQuery->isNotEmpty()) {
            $specialRows = DB::table('project_special_advisors')
                ->whereIn('project_id', $allCompletedQuery->pluck('id'))
                ->get();
            foreach ($specialRows as $row) {
                if (!empty($row->name)) {
                    $allSpecialAdvisors[$row->project_id][] = $row->name;
                }
            }
        }

        $completedProjects = collect();
        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

        foreach ($allCompletedQuery as $project) {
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

            // จัดรูปแบบวันที่อนุมัติเล่มสมบูรณ์
            $project->approved_at_formatted = '-';
            if ($project->document && !empty($project->document->updated_at)) {
                $ts = strtotime($project->document->updated_at);
                $project->approved_at_formatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543);
            }

            $completedProjects->push($project);
        }

        // สกัดปีการศึกษาทั้งหมด และตั้งค่า Default เป็นปีล่าสุด
        $availableYears = $completedProjects->pluck('project_year')->filter()->unique()->values()->all();
        rsort($availableYears);

        $yearCounts = [];
        foreach ($completedProjects as $cp) {
            $y = (string)$cp->project_year;
            $yearCounts[$y] = ($yearCounts[$y] ?? 0) + 1;
        }

        $latestYear = !empty($availableYears) ? (string)$availableYears[0] : 'all';
        $selectedYear = $request->query('year', $latestYear);

        if (!empty($selectedYear) && $selectedYear !== 'all') {
            $filteredProjects = $completedProjects->where('project_year', $selectedYear)->values();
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

        return view('officer.index', [
            'content'          => 'officer.page_project_archive',
            'active_menu'      => 'projects',
            'officer'          => $officer,
            'projects'         => $filteredProjects,
            'allProjectsCount' => $completedProjects->count(),
            'filteredCount'    => $filteredProjects->count(),
            'availableYears'   => $availableYears,
            'latestYear'       => $latestYear,
            'otherYears'       => $otherYears,
            'yearCounts'       => $yearCounts,
            'selectedYear'     => $selectedYear,
            'specialCount'     => $specialCount,
            'totalStudents'    => $totalStudents,
            'dutyLabel'        => $dutyLabel,
            'isCoopOfficer'    => $isCoopOfficer,
        ]);
    }
}

