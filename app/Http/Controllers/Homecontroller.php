<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ==============================================================================
 * HomeController: จัดการการแสดงผลหน้าแรก (Landing Page & คลังโครงงานสาธารณะ)
 * ==============================================================================
 * • ทำงานก่อน: ผู้ใช้งานเปิด URL / (หน้าแรกของระบบ)
 * • การทำงาน: 
 *   1. ดึงรายการปีโครงงานทั้งหมดที่มีในระบบสำหรับใส่ตัวกรอง Dropdown
 *   2. ดึงรายชื่ออาจารย์ที่ปรึกษาที่มีโครงงาน
 *   3. ดึงข้อมูลโครงงานที่เผยแพร่/เสร็จสิ้นแล้ว (หรือโครงงานทั้งหมดที่มีในระบบ)
 *   4. รองรับการค้นหา (Keyword), กรองปี, กรองประเภท, กรองอาจารย์ และเรียงลำดับ
 * • ทำงานต่อ: ส่งข้อมูลเรนเดอร์ผ่าน View index -> page_home
 */
class HomeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('q', ''));
        $yearFilter = $request->input('year', 'all');
        $typeFilter = $request->input('type', 'all');
        $advisorFilter = $request->input('advisor', 'all');
        $committeeFilter = $request->input('committee', 'all');
        $sortBy = $request->input('sort', 'latest');

        // 1. ดึงรายการปีการศึกษาทั้งหมดที่มีในระบบ (แสดงทุกปีที่มีข้อมูลในตาราง projects)
        $years = [];
        if (Schema::hasTable('projects')) {
            $yearCol = Schema::hasColumn('projects', 'project_year') ? 'project_year' : 'academic_year';
            $years = DB::table('projects')
                ->whereNotNull($yearCol)
                ->distinct()
                ->orderBy($yearCol, 'desc')
                ->pluck($yearCol)
                ->toArray();
        }

        // 2. ดึงรายชื่ออาจารย์ทั้งหมดในระบบสำหรับ Dropdown
        $advisors = [];
        if (Schema::hasTable('admins')) {
            $advisors = DB::table('admins')
                ->where('role', 'teacher')
                ->whereNotNull('name')
                ->orderBy('name', 'asc')
                ->pluck('name', 'id')
                ->toArray();
        }

        // 3. Query โครงงานที่เผยแพร่แล้วเท่านั้น (status_project = 'publish') พร้อมข้อมูลสมาชิกและอาจารย์
        $projectsQuery = DB::table('projects')
            ->where('status_project', 'publish');

        // กรองเฉพาะที่มีข้อมูลโครงงาน
        if ($yearFilter !== 'all' && !empty($yearFilter)) {
            $yearCol = Schema::hasColumn('projects', 'project_year') ? 'project_year' : 'academic_year';
            $projectsQuery->where($yearCol, $yearFilter);
        }

        if ($typeFilter !== 'all' && !empty($typeFilter)) {
            $projectsQuery->where('type', $typeFilter);
        }

        if ($advisorFilter !== 'all' && !empty($advisorFilter)) {
            $projectsQuery->where('advisor_president_id', $advisorFilter);
        }

        if ($committeeFilter !== 'all' && !empty($committeeFilter)) {
            $projectsQuery->where(function ($q) use ($committeeFilter) {
                $q->where('advisor_committee_1_id', $committeeFilter)
                  ->orWhere('advisor_committee_2_id', $committeeFilter);
            });
        }

        // ค้นหาตามคำค้น (ชื่อโครงงานภาษาไทย, ภาษาอังกฤษ, บริษัทสหกิจ)
        if (!empty($search)) {
            $projectsQuery->where(function ($q) use ($search) {
                $q->where('title_th', 'ilike', "%{$search}%")
                  ->orWhere('title_en', 'ilike', "%{$search}%")
                  ->orWhere('company_name', 'ilike', "%{$search}%");
            });
        }

        // เรียงลำดับ
        $yearCol = Schema::hasColumn('projects', 'project_year') ? 'project_year' : 'academic_year';
        if ($sortBy === 'oldest') {
            $projectsQuery->orderBy($yearCol, 'asc')->orderBy('id', 'asc');
        } elseif ($sortBy === 'title') {
            $projectsQuery->orderBy('title_th', 'asc');
        } else {
            // latest
            $projectsQuery->orderBy($yearCol, 'desc')->orderBy('id', 'desc');
        }

        $projects = $projectsQuery->paginate(9)->withQueryString();

        // 4. ดึงข้อมูลสมาชิกและอาจารย์ที่ปรึกษามาประกอบการ์ด
        $projectIds = $projects->pluck('id')->toArray();
        
        // สมาชิกนักศึกษา
        $membersByProject = [];
        if (!empty($projectIds) && Schema::hasTable('project_members')) {
            $membersData = DB::table('project_members')
                ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                ->whereIn('project_members.project_id', $projectIds)
                ->select('project_members.project_id', 'student.student_id', 'student.name', 'student.nickname')
                ->get();

            foreach ($membersData as $m) {
                $membersByProject[$m->project_id][] = $m->name ?: $m->student_id;
            }
        }

        // ที่ปรึกษาพิเศษ
        $specialAdvisorsByProject = [];
        if (!empty($projectIds) && Schema::hasTable('project_special_advisors')) {
            $saData = DB::table('project_special_advisors')
                ->whereIn('project_id', $projectIds)
                ->select('project_id', 'name')
                ->get();

            foreach ($saData as $sa) {
                $specialAdvisorsByProject[$sa->project_id][] = $sa->name;
            }
        }

        // 5. ดึงรายชื่ออาจารย์ทั้งหมดเป็น Map [id => name]
        $allAdvisorsMap = DB::table('admins')
            ->whereIn('role', ['teacher', 'officer', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        // สถิติภาพรวม
        $totalProjectsCount = DB::table('projects')->count();

        return view('index', [
            'content'                  => 'page_home',
            'projects'                 => $projects,
            'membersByProject'         => $membersByProject,
            'specialAdvisorsByProject' => $specialAdvisorsByProject,
            'allAdvisorsMap'           => $allAdvisorsMap,
            'years'                    => $years,
            'advisors'                 => $advisors,
            'totalProjectsCount'       => $totalProjectsCount,
            'search'                   => $search,
            'yearFilter'               => $yearFilter,
            'typeFilter'               => $typeFilter,
            'advisorFilter'            => $advisorFilter,
            'committeeFilter'          => $committeeFilter,
            'sortBy'                   => $sortBy,
        ]);
    }
}
