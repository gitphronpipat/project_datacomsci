<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Boxnotificationcontroller;
use App\Models\admin\Studentmodel;
use App\Models\Authmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;

class Studentandprojectcontroller extends Controller
{
    /**
     * หน้ารายการนักศึกษาและกลุ่มโครงงาน (ตาราง)
     */
    public function index(Request $request)
    {
        // 0. ดึงรายชื่อปีการศึกษาที่มีอยู่และจำนวนโครงงาน/นักศึกษาต่อปี (GROUP BY บน SQL โดยไม่ดึงข้อมูลทุกปีขึ้นมา)
        $availableYears = [];
        $studentCountsByYear = [];
        if (Schema::hasTable('projects')) {
            $availableYears = DB::table('projects')
                ->whereNotNull('project_year')
                ->select('project_year', DB::raw('COUNT(*) as total_projects'))
                ->groupBy('project_year')
                ->orderByDesc('project_year')
                ->pluck('total_projects', 'project_year')
                ->toArray();

            if (Schema::hasTable('project_members')) {
                $studentCountsByYear = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->whereNotNull('projects.project_year')
                    ->select('projects.project_year', DB::raw('COUNT(DISTINCT project_members.student_id) as total_students'))
                    ->groupBy('projects.project_year')
                    ->pluck('total_students', 'projects.project_year')
                    ->toArray();
            }
        }

        $latestYear = !empty($availableYears) ? (string)array_key_first($availableYears) : null;
        $yearParam = $request->query('year');
        $selectedYear = ($yearParam !== null && $yearParam !== '' && array_key_exists((string)$yearParam, $availableYears))
            ? (string)$yearParam
            : $latestYear;

        // 1. ดึงข้อมูลกลุ่มโครงงานเฉพาะปีการศึกษาที่เลือก (สำหรับ Step 1: ข้อมูลกลุ่มโครงงาน project_members)
        $yearStudentIds = [];
        $projectIds = [];
        if (Schema::hasTable('projects') && Schema::hasTable('project_members')) {
            $projectGroups = DB::table('projects')
                ->leftJoin('admins as adv_pres', 'projects.advisor_president_id', '=', 'adv_pres.id')
                ->leftJoin('admins as adv_com1', 'projects.advisor_committee_1_id', '=', 'adv_com1.id')
                ->leftJoin('admins as adv_com2', 'projects.advisor_committee_2_id', '=', 'adv_com2.id')
                ->when($selectedYear !== null, function ($q) use ($selectedYear) {
                    $q->where('projects.project_year', $selectedYear);
                })
                ->select(
                    'projects.*',
                    'adv_pres.name as advisor_president_name',
                    'adv_com1.name as advisor_committee_1_name',
                    'adv_com2.name as advisor_committee_2_name'
                )
                ->orderBy('projects.id', 'desc')
                ->get();

            $projectIds = $projectGroups->pluck('id')->all();

            // ดึงข้อมูลเอกสารเฉพาะโครงงานในปีที่เลือก (หลีกเลี่ยง N+1 Query และการดึงทั้งฐานข้อมูล)
            $documentsMap = (!empty($projectIds) && Schema::hasTable('documents'))
                ? DB::table('documents')->whereIn('project_id', $projectIds)->get()->keyBy('project_id')
                : collect([]);

            // ดึงสมาชิกและที่ปรึกษาพิเศษแบบ Batch Query (หลีกเลี่ยง N+1 Query เมื่อโครงงานมีจำนวนมาก)
            if (!empty($projectIds)) {
                $membersByProject = Schema::hasTable('student')
                    ? DB::table('project_members')
                        ->join('student', 'project_members.student_id', '=', 'student.student_id')
                        ->whereIn('project_members.project_id', $projectIds)
                        ->select('project_members.project_id', 'student.student_id', 'student.name', 'student.profile_picture', 'project_members.joined_at')
                        ->get()
                        ->groupBy('project_id')
                    : DB::table('project_members')
                        ->whereIn('project_id', $projectIds)
                        ->select('project_id', 'student_id', 'joined_at')
                        ->get()
                        ->groupBy('project_id');

                foreach ($membersByProject as $mList) {
                    foreach ($mList as $m) {
                        $msid = trim((string)($m->student_id ?? ''));
                        if ($msid !== '') {
                            $yearStudentIds[$msid] = true;
                        }
                    }
                }
                $yearStudentIds = array_keys($yearStudentIds);

                $specialAdvisorsByProject = Schema::hasTable('project_special_advisors')
                    ? DB::table('project_special_advisors')
                        ->whereIn('project_id', $projectIds)
                        ->select('project_id', 'name')
                        ->get()
                        ->groupBy('project_id')
                    : collect([]);
            } else {
                $membersByProject = collect([]);
                $specialAdvisorsByProject = collect([]);
            }

            // ผูกข้อมูลสมาชิกและที่ปรึกษาพิเศษเข้าแต่ละโครงงาน
            foreach ($projectGroups as $p) {
                $p->members = $membersByProject->get($p->id, collect([]));
                $p->special_advisors = $specialAdvisorsByProject->get($p->id, collect([]))->pluck('name')->toArray();

                // ดึงประวัติสมาชิกที่เคยถูกปลดออกจากกลุ่ม (former_members JSON)
                $decodedFormer = !empty($p->former_members) ? json_decode($p->former_members, true) : [];
                $p->former_members_list = is_array($decodedFormer) ? $decodedFormer : [];

                /*
                |--------------------------------------------------------------------------
                | ตรวจสอบว่าโครงงานนี้มีเอกสารเล่มโครงงานที่สร้างไว้แล้วหรือไม่
                |--------------------------------------------------------------------------
                | • เงื่อนไข: ต้องมีบันทึกในตาราง documents และต้องมีไฟล์ .docx อยู่จริงในโฟลเดอร์กลุ่ม
                | • ผลลัพธ์: กำหนดค่า $p->has_document เป็น boolean สำหรับควบคุมการแสดงปุ่มในตาราง
                */
                $docRecord = $documentsMap->get($p->id);
                $p->has_document = false;
                $p->document_id = $docRecord ? $docRecord->id : null;
                $p->document_status = $docRecord ? ($docRecord->status ?? 'draft') : null;

                if ($docRecord) {
                    $type = ($p->type === 'coop') ? 'coop' : 'project';
                    $rawYear = (int)($p->project_year ?? 0);
                    $year = ($rawYear >= 2500) ? (string)$rawYear : (string)(date('Y') + 543);

                    $last3Digits = [];
                    foreach ($p->members as $m) {
                        $sid = trim(is_object($m) ? $m->student_id : ($m['student_id'] ?? ''));
                        if (!empty($sid)) {
                            $last3Digits[] = strlen($sid) >= 3 ? substr($sid, -3) : $sid;
                        }
                    }
                    $groupFolder = !empty($last3Digits) ? implode('_', $last3Digits) : 'group_' . $p->id;
                    $targetDir = public_path("document/student/{$type}/{$year}/{$groupFolder}");

                    if (is_dir($targetDir)) {
                        $docFiles = array_merge(
                            glob($targetDir . '/*.odt') ?: [],
                            glob($targetDir . '/*.docx') ?: []
                        );
                        $p->has_document = !empty($docFiles);
                    } else {
                        $p->has_document = false;
                    }
                }
            }
        } else {
            $projectGroups = collect([]);
        }

        // 2. ดึงข้อมูลบัญชีนักศึกษาเฉพาะปีการศึกษาที่เลือก + นักศึกษาที่ยังไม่มีกลุ่ม (สำหรับ Step 2: บัญชีผู้ใช้นักศึกษา)
        if (Schema::hasTable('student')) {
            $studentsQuery = Studentmodel::select('id', 'student_id', 'name', 'nickname', 'email', 'phone', 'status', 'status_student', 'remark', 'profile_picture', 'last_login_at');

            if ($selectedYear !== null) {
                $studentsQuery->where(function ($q) use ($yearStudentIds) {
                    if (!empty($yearStudentIds)) {
                        $q->whereIn('student_id', $yearStudentIds)
                          ->orWhere('status_student', 'no_project');
                    } else {
                        $q->where('status_student', 'no_project');
                    }
                });
            }

            $students = $studentsQuery->orderBy('id', 'desc')->get();

            if (!empty($projectIds) && Schema::hasTable('project_members') && Schema::hasTable('projects')) {
                $studentProjectsMap = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->whereIn('projects.id', $projectIds)
                    ->orderBy('projects.id', 'asc')
                    ->select('project_members.student_id', 'projects.id as project_id', 'projects.type', 'projects.status_project')
                    ->get()
                    ->keyBy('student_id');

                foreach ($students as $s) {
                    $sid = $s->student_id;
                    if (isset($studentProjectsMap[$sid]) && ($s->status_student ?? '') !== 'no_project') {
                        $s->project_type = $studentProjectsMap[$sid]->type;
                        $s->project_id = $studentProjectsMap[$sid]->project_id;
                        $s->project_status = $studentProjectsMap[$sid]->status_project ?? null;
                    } else {
                        $s->project_type = 'project';
                        $s->project_id = null;
                        $s->project_status = null;
                    }
                }
            }
        } else {
            $students = collect([]);
        }

        $availableProjectStudents = collect([]);
        if (Schema::hasTable('student')) {
            $allLatestProjMap = (Schema::hasTable('project_members') && Schema::hasTable('projects'))
                ? DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->orderBy('projects.id', 'desc')
                    ->select('project_members.student_id', 'projects.id as project_id', 'projects.status_project')
                    ->get()
                    ->unique('student_id')
                    ->keyBy('student_id')
                : collect([]);

            // ดึงรายชื่อนักศึกษาที่ไม่มีกลุ่ม หรือโครงงานเดิมถูกยกเลิก จากทุกปีการศึกษา เพื่อใช้เลือกเข้ากลุ่มใน #modalEditProject
            $availableProjectStudents = DB::table('student')
                ->select('student_id', 'name', 'status_student')
                ->whereIn('status_student', ['no_project', 'cancelled'])
                ->orderBy('student_id', 'asc')
                ->get()
                ->map(function ($s) use ($allLatestProjMap) {
                    $projInfo = $allLatestProjMap->get($s->student_id);
                    $isNoProj = ($s->status_student ?? '') === 'no_project';
                    return [
                        'student_id'     => $s->student_id,
                        'name'           => $s->name,
                        'project_id'     => (!$isNoProj && $projInfo) ? $projInfo->project_id : null,
                        'status_student' => $s->status_student ?? 'no_project',
                        'project_status' => (!$isNoProj && $projInfo) ? ($projInfo->status_project ?? null) : null,
                    ];
                })->values();
        }

        $teachers = Schema::hasTable('admins')
            ? DB::table('admins')->where('status', '1')->orderBy('name', 'asc')->get()
            : collect([]);

        /*
        |--------------------------------------------------------------------------
        | บล็อกหลัก: ส่งข้อมูลไปยังมุมมองหน้าหลักโครงงานและนักศึกษา (admin/page_studentandproject)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ประมวลผลสถิติและโครงงานเรียบร้อยแล้ว
        | • ทำงาน: กำหนด View ให้ตรงกับไฟล์ page_studentandproject.blade.php
        | • ทำงานต่อ: เรนเดอร์หน้าจอผ่าน layout admin/index
        */
        $data = [
            'content'                  => 'admin/page_studentandproject',
            'active_menu'              => 'page_student',
            'students'                 => $students,
            'availableProjectStudents' => $availableProjectStudents,
            'projectGroups'            => $projectGroups,
            'teachers'                 => $teachers,
            'availableYears'           => $availableYears,
            'studentCountsByYear'      => $studentCountsByYear,
            'selectedYear'             => $selectedYear,
            'latestYear'               => $latestYear,
        ];
        Log::info('Studentandprojectcontroller index method called');

        return view('admin/index', $data);
    }

    /**
     * หน้าฟอร์มเพิ่มข้อมูลนักศึกษา (เตรียมพร้อมสำหรับการสร้างฟอร์มเพิ่มข้อมูล)
     */
    /**
     * หน้าฟอร์มเพิ่มข้อมูลนักศึกษา (เตรียมพร้อมสำหรับการสร้างฟอร์มเพิ่มข้อมูล)
     */
    public function create()
    {
        $teachers = Schema::hasTable('admins')
            ? DB::table('admins')->where('status', '1')->orderBy('name', 'asc')->get()
            : collect([]);

        $currentYear = date('Y') + 543;

        // ดึงรายการปีที่ทำโครงงานทั้งหมดในระบบ
        $existingYears = [];
        $existingProjects = collect([]);

        if (Schema::hasTable('projects')) {
            $yearsFromDb = DB::table('projects')
                ->whereNotNull('project_year')
                ->where('project_year', '>', 0)
                ->distinct()
                ->pluck('project_year')
                ->map(fn($y) => trim((string)$y))
                ->filter(fn($y) => !empty($y) && is_numeric($y))
                ->unique()
                ->toArray();

            // ดึงเฉพาะปีที่มีข้อมูลโครงงานอยู่ในระบบจริง ไม่ใส่ปีสุ่มจำลองย้อนหลัง
            $existingYears = !empty($yearsFromDb) ? $yearsFromDb : [(string)$currentYear];
            rsort($existingYears);

            // สำหรับเปิดกลุ่มใหม่ อนุญาตให้เลือกปีปัจจุบันหรือปีที่มีในระบบ
            $newProjectYears = array_unique(array_merge([(string)$currentYear], $existingYears));
            rsort($newProjectYears);

            // [บล็อก: ดึงโครงการเดิมในระบบ พร้อมนับจำนวนสมาชิกและชื่อสมาชิกสำหรับพรีวิว]
            // ทำงานก่อน: ดึงปีการศึกษาที่มีในระบบ
            // ทำงานต่อ: ส่งไปยังหน้าเพิ่มข้อมูลนักศึกษา (page_studentandproject_add)
            $existingProjects = DB::table('projects')
                ->leftJoin('admins as adv_pres', 'projects.advisor_president_id', '=', 'adv_pres.id')
                ->select(
                    'projects.id',
                    'projects.title_th',
                    'projects.title_en',
                    'projects.type',
                    'projects.project_year',
                    'projects.status_project',
                    'projects.company_name',
                    'adv_pres.name as advisor_name'
                )
                ->orderBy('projects.id', 'desc')
                ->get();

            if (Schema::hasTable('project_members')) {
                $memberCounts = DB::table('project_members')
                    ->select('project_id', DB::raw('count(*) as total'))
                    ->groupBy('project_id')
                    ->pluck('total', 'project_id');

                $membersByProject = DB::table('project_members')
                    ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                    ->select('project_members.project_id', 'project_members.student_id', 'student.name')
                    ->get()
                    ->groupBy('project_id');

                foreach ($existingProjects as $p) {
                    $p->member_count = $memberCounts[$p->id] ?? 0;
                    $p->members_count = $p->member_count;
                    $p->project_name_th = $p->title_th;
                    $p->project_name_en = $p->title_en;
                    $p->member_names = isset($membersByProject[$p->id]) 
                        ? $membersByProject[$p->id]->pluck('name')->filter()->toArray() 
                        : [];
                }
            }
        } else {
            $existingYears = [(string)$currentYear];
            $newProjectYears = [(string)$currentYear];
        }

        // [บล็อก: ดึงรายชื่อนักศึกษาเดิมเพื่อนำเข้ากลุ่มโครงงาน (แท็บที่ 3)]
        // เงื่อนไขการกรอง: เฉพาะ 1) คนที่ไม่มีโครงงาน 2) คนที่ขาดการติดต่อ 3) คนที่ยกเลิกโครงงาน
        // นักศึกษาที่มีโครงงาน Active อยู่แล้ว (wait, passed_50, success) และไม่ได้ขาดการติดต่อ จะไม่แสดงในนี้
        $availableExistingStudents = collect([]);
        if (Schema::hasTable('student')) {
            // 1. ดึง ID ของนักศึกษาที่มีโครงงาน Active อยู่ในระบบ
            $activeStudentIds = [];
            $cancelledProjectStudentIds = [];

            if (Schema::hasTable('project_members') && Schema::hasTable('projects')) {
                $activeStudentIds = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->where('projects.status_project', '!=', 'cancel')
                    ->pluck('project_members.student_id')
                    ->unique()
                    ->toArray();

                $cancelledProjectStudentIds = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->where('projects.status_project', '=', 'cancel')
                    ->pluck('project_members.student_id')
                    ->unique()
                    ->toArray();
            }

            // 2. ดึงนักศึกษาที่เข้าเกณฑ์:
            //    - สถานะ 'missing' (ขาดการติดต่อ)
            //    - สถานะ 'cancelled' (ยกเลิกโครงงาน)
            //    - สถานะ 'no_project' (ยังไม่มีโครงงาน)
            //    - หรือนักศึกษาที่ไม่มีโครงงาน Active อยู่เลย (not in activeStudentIds)
            $studentsQuery = DB::table('student')
                ->where('student.status', 1)
                ->where(function ($q) use ($activeStudentIds) {
                    $q->whereIn('student.status_student', ['missing', 'cancelled', 'no_project']);
                    if (!empty($activeStudentIds)) {
                        $q->orWhereNotIn('student.student_id', $activeStudentIds);
                    }
                })
                ->select(
                    'student.id',
                    'student.student_id',
                    'student.name',
                    'student.nickname',
                    'student.email',
                    'student.phone',
                    'student.status_student'
                )
                ->orderBy('student.student_id', 'asc')
                ->get();

            // 3. กำหนด display status ให้ถูกต้องและชัดเจน
            $availableExistingStudents = $studentsQuery->map(function ($st) use ($activeStudentIds, $cancelledProjectStudentIds) {
                $hasActive = in_array($st->student_id, $activeStudentIds);
                $hasCancelled = in_array($st->student_id, $cancelledProjectStudentIds);

                if ($st->status_student === 'missing') {
                    $st->computed_status = 'missing';
                    $st->computed_status_text = 'ขาดการติดต่อ';
                } elseif ($st->status_student === 'cancelled' || ($hasCancelled && !$hasActive)) {
                    $st->computed_status = 'cancelled';
                    $st->computed_status_text = 'ยกเลิกโครงงาน';
                } else {
                    $st->computed_status = 'no_project';
                    $st->computed_status_text = 'ยังไม่มีโครงงาน';
                }

                return $st;
            });
        }

        /*
        |--------------------------------------------------------------------------
        | บล็อกหลัก: ส่งข้อมูลไปยังหน้าเพิ่มนักศึกษาและโครงงาน (admin/page_studentandproject_add)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ดึงข้อมูลอาจารย์และปีการศึกษา
        | • ทำงาน: กำหนด View ให้ตรงกับไฟล์ page_studentandproject_add.blade.php
        | • ทำงานต่อ: เรนเดอร์หน้าจอผ่าน layout admin/index
        | */
        $data = [
            'content'          => 'admin/page_studentandproject_add',
            'active_menu'      => 'page_student',
            'teachers'         => $teachers,
            'currentYear'      => $currentYear,
            'existingYears'    => array_values($existingYears),
            'newProjectYears'   => array_values($newProjectYears ?? $existingYears),
            'existingProjects' => $existingProjects,
            'availableExistingStudents' => $availableExistingStudents,
        ];
        Log::info('Studentandprojectcontroller create method called');

        return view('admin/index', $data);
    }

    /**
     * ฟังก์ชันบันทึกข้อมูลนักศึกษาใหม่ (POST)
     */
    public function store(Request $request)
    {
        // [บล็อก: กำหนดอีเมลเฉพาะรหัส 6604101356, 6604101349 หากยังไม่มีอีเมล (ตามนโยบายทดสอบ)]
        $autoEmailStudents = ['6604101356', '6604101349'];
        if (in_array(trim($request->student_id), $autoEmailStudents) && empty($request->email)) {
            $request->merge(['email' => 'MJU' . trim($request->student_id) . '@mju.ac.th']);
        }

        $messages = [
            'student_id.required'           => 'กรุณากรอกรหัสนักศึกษา',
            'student_id.max'                => 'รหัสนักศึกษาต้องมีความยาวไม่เกิน 15 ตัวอักษร',
            'student_id.unique'             => 'รหัสนักศึกษา "' . $request->student_id . '" มีอยู่ในระบบแล้ว',
            'name.required'                 => 'กรุณากรอกชื่อ-นามสกุล',
            'name.max'                      => 'ชื่อ-นามสกุล ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'nickname.max'                  => 'ชื่อเล่น ต้องมีความยาวไม่เกิน 30 ตัวอักษร',
            'email.email'                   => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.max'                     => 'อีเมลต้องมีความยาวไม่เกิน 100 ตัวอักษร',
            'email.unique'                  => 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว',
            'phone.max'                     => 'เบอร์โทรศัพท์ต้องมีความยาวไม่เกิน 20 ตัวอักษร',
            'profile_picture.image'         => 'ไฟล์รูปโปรไฟล์ต้องเป็นรูปภาพเท่านั้น',
            'profile_picture.max'           => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 10MB',
            'existing_project_id.required'  => 'กรุณาเลือกกลุ่มโครงงานที่ต้องการเพิ่มนักศึกษาเข้าไป',
            'new_project_title_th.required' => 'กรุณากรอกชื่อโครงงานภาษาไทย',
            'new_project_year.required'     => 'กรุณาเลือกปีที่ทำโครงงาน',
        ];

        $rules = [
            'student_id'      => 'required|string|max:15|unique:student,student_id',
            'password'        => 'nullable|string',
            'name'            => 'required|string|max:255',
            'nickname'        => 'nullable|string|max:30',
            'email'           => 'nullable|email|max:100|unique:student,email',
            'phone'           => 'nullable|string|max:20',
            'remark'          => 'nullable|string|max:255',
            'profile_picture' => 'nullable|image|max:10240',
        ];

        // ตรวจสอบความถูกต้องของข้อมูล (นักศึกษาต้องสังกัดโครงงาน สามารถเข้ากลุ่มเดิมหรือเปิดกลุ่มใหม่ได้ทุกสถานะ)
        $statusStudent = in_array($request->status_student, ['doing', 'passed', 'missing', 'cancelled', 'no_project']) ? $request->status_student : 'doing';
        $projectMode   = $request->project_mode ?: 'join_existing';

        if ($projectMode === 'join_existing') {
            $rules['existing_project_id'] = 'required';
        } elseif ($projectMode === 'create_new') {
            $rules['new_project_title_th'] = 'required|string|max:255';
            $rules['new_project_year']     = 'required|numeric';
            $rules['new_project_type']     = 'required|in:project,coop';
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $resultKey = 'warning';

            if (($errors->has('student_id') && str_contains($errors->first('student_id'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('email') && str_contains($errors->first('email'), 'มีอยู่ในระบบแล้ว'))) {
                $resultKey = 'duplicate';
            }

            return redirect()->back()
                ->withInput()
                ->with('result', $resultKey)
                ->with('message', $errors->first());
        }

        // [บล็อก: ตรวจสอบความถูกต้องของคณะกรรมการที่ปรึกษา (ห้ามเลือกอาจารย์คนเดียวกัน)]
        // ทำงานก่อน: การตรวจสอบ Validate กฎพื้นฐานของฟอร์ม
        // ทำงานต่อ: ตรวจสอบความสอดคล้องระหว่างสถานะนักศึกษาและสถานะโครงงาน
        if ($projectMode === 'create_new') {
            $presId = $request->new_advisor_president_id;
            $com1Id = $request->new_advisor_committee_1_id;
            $com2Id = $request->new_advisor_committee_2_id;

            if (!empty($presId) && ($presId == $com1Id || $presId == $com2Id)) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'warning')
                    ->with('message', 'อาจารย์ที่ปรึกษาประธานและอาจารย์กรรมการต้องไม่เป็นบุคคลเดียวกัน');
            }
            if (!empty($com1Id) && !empty($com2Id) && ($com1Id == $com2Id)) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'warning')
                    ->with('message', 'อาจารย์กรรมการ 1 และอาจารย์กรรมการ 2 ต้องไม่เป็นบุคคลเดียวกัน');
            }
        }

        // [บล็อก: ตรวจสอบความสอดคล้องระหว่างสถานะนักศึกษาและสถานะโครงงาน]
        // ทำงานก่อน: ตรวจสอบอาจารย์ที่ปรึกษา
        // ทำงานต่อ: ตรวจสอบอีเมลซ้ำกับตาราง admins
        if ($statusStudent === 'passed') {
            if ($projectMode === 'create_new') {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'warning')
                    ->with('message', 'นักศึกษาที่ผ่านโครงงานแล้ว ไม่สามารถสร้างกลุ่มโครงงานใหม่เพื่อเริ่มต้นทำได้');
            }
            if ($projectMode === 'join_existing' && !empty($request->existing_project_id)) {
                $targetProj = DB::table('projects')->where('id', $request->existing_project_id)->first();
                if ($targetProj && !in_array($targetProj->status_project ?? '', ['success', 'completed', 'publish'])) {
                    return redirect()->back()
                        ->withInput()
                        ->with('result', 'warning')
                        ->with('message', 'นักศึกษาที่ผ่านโครงงานแล้ว สามารถเข้าร่วมได้เฉพาะกลุ่มโครงงานที่ผ่านแล้ว (เสร็จสิ้น) เท่านั้น');
                }
            }
        } elseif ($statusStudent === 'doing') {
            if ($projectMode === 'join_existing' && !empty($request->existing_project_id)) {
                $targetProj = DB::table('projects')->where('id', $request->existing_project_id)->first();
                if ($targetProj && in_array($targetProj->status_project ?? '', ['success', 'completed', 'publish', 'cancel'])) {
                    return redirect()->back()
                        ->withInput()
                        ->with('result', 'warning')
                        ->with('message', 'นักศึกษาที่กำลังทำโครงงาน ไม่สามารถเข้าร่วมกลุ่มโครงงานที่เสร็จสิ้นหรือยกเลิกไปแล้วได้');
                }
            }
        }

        // ตรวจสอบอีเมลซ้ำกับตาราง admins (อาจารย์/เจ้าหน้าที่/แอดมิน)
        if (!empty($request->email)) {
            $cleanedEmail = strtolower(trim($request->email));
            $dupAdmin = Authmodel::whereRaw('LOWER(TRIM(email)) = ?', [$cleanedEmail])->exists();
            if ($dupAdmin) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'duplicate')
                    ->with('message', 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว กรุณาใช้อีเมลอื่น (ห้ามใช้อีเมลซ้ำ)');
            }
        }

        $profilePath = null;
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');

            // คำนวณปีโครงงาน (เช่น 2569) หรือปีปัจจุบันตามโครงสร้างเดียวกับ document/student/project
            $rawYear = (int)($request->new_project_year ?? 0);
            $year = ($rawYear >= 2500) ? (string)$rawYear : (string)(date('Y') + 543);

            $uploadDir = public_path("profile_image/student/{$year}");
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            // รูปแบบชื่อไฟล์: {รหัสนักศึกษา}_{ปี}_{เดือน}_{วัน}.ext (เช่น 6604101356_2026_12_07.jpg)
            $fileName = $request->student_id . '_' . date('Y_m_d') . '.' . $ext;
            $file->move($uploadDir, $fileName);
            $profilePath = "profile_image/student/{$year}/" . $fileName;
        }

        // [ชั่วคราวสำหรับทดสอบระบบ] ใช้รหัสนักศึกษาเป็นรหัสผ่านเริ่มต้นก่อน เพื่อให้ล็อกอินเทสได้ทันที
        // เมื่อใช้งานจริง ให้สลับคอมเมนต์กลับไปใช้ Hash::make(Str::random(40)) ด้านล่างแทน
        $studentData = [
            'student_id'      => $request->student_id,
            'password'        => Hash::make(trim($request->student_id)),
            // 'password'        => Hash::make(Str::random(40)),
            'real_pass'       => null,
            'status'          => 1,
            'name'            => $request->name,
            'email'           => $request->email,
            'phone'           => $request->phone,
            'profile_picture' => $profilePath,
        ];

        if (Schema::hasColumn('student', 'nickname')) {
            $studentData['nickname'] = $request->nickname;
        }
        if (Schema::hasColumn('student', 'remark')) {
            $studentData['remark'] = $request->remark;
        }
        if (Schema::hasColumn('student', 'status_student')) {
            $studentData['status_student'] = $statusStudent;
        }

        $student = DB::transaction(function () use ($request, $studentData, $projectMode, $statusStudent) {
            $newStudent = Studentmodel::create($studentData);

            // จัดการความสัมพันธ์กลุ่มโครงงาน
            if ($projectMode === 'join_existing' && !empty($request->existing_project_id)) {
                if (Schema::hasTable('project_members')) {
                    DB::table('project_members')->updateOrInsert(
                        ['project_id' => $request->existing_project_id, 'student_id' => $request->student_id],
                        ['joined_at' => now()]
                    );
                }

                // [บล็อก: ซิงค์สถานะเมื่อเข้ากลุ่มที่เสร็จแล้ว]
                // ถ้านักศึกษาถูกเพิ่มเข้าไปในโครงงานที่เสร็จแล้ว (success) สถานะจะเปลี่ยนเป็น 'passed' ด้วย
                // ยกเว้นนักศึกษาที่สถานะเป็น 'missing' (ขาดการติดต่อ) จะไม่เปลี่ยนเด็ดขาด
                $targetProj = DB::table('projects')->where('id', $request->existing_project_id)->first();
                if ($targetProj && ($targetProj->status_project ?? '') === 'success' && $statusStudent !== 'missing') {
                    Studentmodel::where('student_id', $request->student_id)->update(['status_student' => 'passed']);
                }
            } elseif ($projectMode === 'create_new') {
                if (Schema::hasTable('projects')) {
                    $projectInsertData = [
                        'type'                 => $request->new_project_type ?: 'project',
                        'title_th'             => $request->new_project_title_th,
                        'title_en'             => $request->new_project_title_en ?: null,
                        'project_year'         => $request->new_project_year,
                        'advisor_president_id' => $request->new_advisor_president_id ?: null,
                        'company_name'         => ($request->new_project_type === 'coop') ? $request->new_company_name : null,
                        'status_project'       => 'wait',
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ];

                    if (Schema::hasColumn('projects', 'advisor_committee_1_id')) {
                        $projectInsertData['advisor_committee_1_id'] = $request->new_advisor_committee_1_id ?: null;
                    }
                    if (Schema::hasColumn('projects', 'advisor_committee_2_id')) {
                        $projectInsertData['advisor_committee_2_id'] = $request->new_advisor_committee_2_id ?: null;
                    }

                    // [บล็อก: จัดการอาจารย์ที่ปรึกษาพิเศษแบบหลายท่าน]
                    // ก่อนหน้า: ผู้ใช้อาจระบุที่ปรึกษาพิเศษ 1 ท่าน หรือหลายท่านผ่านฟอร์มไดนามิก
                    // การทำงาน: รวบรวมรายชื่อและ ID ที่ปรึกษาพิเศษทั้งหมด บันทึกลงตาราง project_special_advisors
                    //          และอัปเดต advisor_special ในตาราง projects
                    // ถัดไป: นำ newProjectId ไปบันทึกความสัมพันธ์สมาชิกในกลุ่ม (project_members)
                    $saNames = $request->input('new_special_advisor_name', []);
                    $saIds   = $request->input('new_special_advisor_id', []);
                    $saRoles = $request->input('new_special_advisor_role', []);

                    $firstSpecialAdminId = null;
                    $collectedSpecialAdvisors = [];

                    if (is_array($saNames) && !empty($saNames)) {
                        foreach ($saNames as $k => $rawName) {
                            $cleanName = trim($rawName ?? '');
                            if (empty($cleanName) || $cleanName === '-' || $cleanName === 'ไม่มี') continue;

                            $saRole = trim((string)($saRoles[$k] ?? ''));
                            if ($saRole === 'external') {
                                // บุคคลภายนอก: ห้ามเชื่อมโยงกับบัญชีอาจารย์/เจ้าหน้าที่ในระบบอัตโนมัติ
                                $adminIdVal = null;
                            } else {
                                $adminIdVal = !empty($saIds[$k]) && is_numeric($saIds[$k]) ? intval($saIds[$k]) : null;
                                if (!$adminIdVal) {
                                    $adminIdVal = $this->findAdminIdByName($cleanName, ['teacher', 'officer']);
                                }
                            }
                            if (!$firstSpecialAdminId && $adminIdVal) {
                                $firstSpecialAdminId = $adminIdVal;
                            }
                            $collectedSpecialAdvisors[] = [
                                'admin_id' => $adminIdVal ?: null,
                                'name'     => $cleanName,
                            ];
                        }
                    } elseif (!empty($request->new_advisor_special)) {
                        $singleVal = $request->new_advisor_special;
                        $singleId = is_numeric($singleVal) ? intval($singleVal) : null;
                        $singleName = $singleVal;
                        if ($singleId) {
                            $firstSpecialAdminId = $singleId;
                            $adminObj = DB::table('admins')->where('id', $singleId)->first();
                            if ($adminObj) $singleName = $adminObj->name;
                        }
                        $collectedSpecialAdvisors[] = [
                            'admin_id' => $singleId ?: null,
                            'name'     => $singleName,
                        ];
                    }

                    if (Schema::hasColumn('projects', 'advisor_special')) {
                        $projectInsertData['advisor_special'] = $firstSpecialAdminId;
                    }
                    if (Schema::hasColumn('projects', 'remark')) {
                        $projectInsertData['remark'] = $request->new_project_remark ?: null;
                    }

                    $newProjectId = DB::table('projects')->insertGetId($projectInsertData);

                    // บันทึกลงตาราง project_special_advisors
                    if (Schema::hasTable('project_special_advisors') && !empty($collectedSpecialAdvisors)) {
                        foreach ($collectedSpecialAdvisors as $saItem) {
                            DB::table('project_special_advisors')->insert([
                                'project_id' => $newProjectId,
                                'admin_id'   => $saItem['admin_id'],
                                'name'       => $saItem['name'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    if (Schema::hasTable('project_members')) {
                        DB::table('project_members')->insert([
                            'project_id' => $newProjectId,
                            'student_id' => $request->student_id,
                            'joined_at'  => now(),
                        ]);
                    }
                }
            }

            return $newStudent;
        });

        // [บล็อก: ส่งอีเมลแจ้งเตือนให้นักศึกษาเข้าไปตั้งรหัสผ่านด้วยตนเอง (แท็บ 2)]
        $mailSent = false;
        if (!empty($student->email)) {
            $projTitle = null;
            if (!empty($request->new_project_title_th)) {
                $projTitle = $request->new_project_title_th;
            } elseif (!empty($request->existing_project_id)) {
                $projTitle = DB::table('projects')->where('id', $request->existing_project_id)->value('title_th');
            }
            $mailSent = $this->sendSetPasswordNotification($student, $projTitle);
        }

        $successMsg = 'เพิ่มข้อมูลโครงงานและนักศึกษา "' . $student->name . '" (' . $student->student_id . ') เรียบร้อยแล้ว';
        if ($mailSent) {
            $successMsg .= ' และระบบได้ส่งอีเมลแจ้งเตือนสำหรับกำหนดรหัสผ่านไปยัง ' . $student->email . ' เรียบร้อยแล้ว';
        }

        // [บล็อก Log: บันทึกประวัติแอดมินเพิ่มนักศึกษา/โครงงานใหม่]
        try {
            $adminName = session('name') ?? 'ผู้ดูแลระบบ';
            \App\Models\SystemLogmodel::record(
                'project_manage',
                "แอดมิน ({$adminName}) เพิ่มนักศึกษา \"{$student->name}\" ({$student->student_id})" . (!empty($request->new_project_title_th) ? " พร้อมโครงงาน \"{$request->new_project_title_th}\"" : ''),
                session('id'),
                'admin',
                $adminName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog store failed: ' . $logEx->getMessage());
        }

        return redirect('/pc-csmju/admin/student')->with('result', 'true')->with('message', $successMsg);
    }

    /** 
     * [บล็อก: ฟังก์ชันบันทึกการสร้างกลุ่มโครงงานใหม่และดึงนักศึกษาเก่าเข้ากลุ่ม (แท็บ 3)]
     * ก่อนหน้า: แอดมินกรอกข้อมูลโครงงานและเลือกดึงนักศึกษา (missing / cancelled) ในแท็บ 3
     * การทำงาน: ตรวจสอบความถูกต้อง, บันทึกโครงงานลง projects, บันทึกที่ปรึกษาพิเศษ, เชื่อมโยง student_id ใน project_members และปรับสถานะนักศึกษา
     * ถัดไป: Redirect กลับหน้ารายการนักศึกษา (/pc-csmju/admin/student) พร้อมแจ้งเตือนผลสำเร็จ
     */
    public function storeExistingStudentProject(Request $request)
    {
        $request->validate([
            'new_project_title_th' => 'required',
            'member_student_ids'   => 'required|array|min:1',
        ], [
            'new_project_title_th.required' => 'กรุณาระบุชื่อโครงงาน (ภาษาไทย)',
            'member_student_ids.required'   => 'กรุณาเลือกนักศึกษาเพื่อเพิ่มเข้ากลุ่มอย่างน้อย 1 คน',
            'member_student_ids.min'        => 'กรุณาเลือกนักศึกษาเพื่อเพิ่มเข้ากลุ่มอย่างน้อย 1 คน',
        ]);

        $memberStudentIds = $request->input('member_student_ids', []);
        if (empty($memberStudentIds)) {
            return redirect()->back()
                ->withInput()
                ->with('result', 'warning')
                ->with('message', 'กรุณาเลือกนักศึกษาเพื่อเพิ่มเข้ากลุ่มอย่างน้อย 1 คน');
        }

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();
        try {
            $projectType = $request->new_project_type ?: 'project';
            $projectStatus = $request->new_project_status ?: 'wait';
            // สหกิจศึกษาไม่มีสอบก้าวหน้า 50%: ป้องกันข้อมูลผิดพลาดฝั่งหลังบ้าน
            if ($projectType === 'coop' && $projectStatus === 'passed_50') {
                $projectStatus = 'wait';
            }
            $projectYear = $request->new_project_year ?: (date('Y') + 543);

            $projectInsertData = [
                'type'                 => $projectType,
                'title_th'             => trim($request->new_project_title_th),
                'title_en'             => !empty($request->new_project_title_en) ? trim($request->new_project_title_en) : null,
                'project_year'         => $projectYear,
                'status_project'       => $projectStatus,
                'company_name'         => ($projectType === 'coop') ? trim($request->new_company_name ?? '') : null,
                'advisor_president_id' => !empty($request->new_advisor_president_id) ? intval($request->new_advisor_president_id) : null,
                'created_at'           => now(),
                'updated_at'           => now(),
            ];

            if (Schema::hasColumn('projects', 'advisor_committee_1_id')) {
                $projectInsertData['advisor_committee_1_id'] = !empty($request->new_advisor_committee_1_id) ? intval($request->new_advisor_committee_1_id) : null;
            }
            if (Schema::hasColumn('projects', 'advisor_committee_2_id')) {
                $projectInsertData['advisor_committee_2_id'] = !empty($request->new_advisor_committee_2_id) ? intval($request->new_advisor_committee_2_id) : null;
            }

            // จัดการอาจารย์ที่ปรึกษาพิเศษแบบไดนามิกหลายท่าน
            $saNames = $request->input('new_special_advisor_name', []);
            $saIds   = $request->input('new_special_advisor_id', []);
            $saRoles = $request->input('new_special_advisor_role', []);

            $firstSpecialAdminId = null;
            $collectedSpecialAdvisors = [];

            if (is_array($saNames) && !empty($saNames)) {
                foreach ($saNames as $k => $rawName) {
                    $cleanName = trim($rawName ?? '');
                    if (empty($cleanName) || $cleanName === '-' || $cleanName === 'ไม่มี') continue;

                    $saRole = trim((string)($saRoles[$k] ?? ''));
                    if ($saRole === 'external') {
                        // บุคคลภายนอก: ห้ามเชื่อมโยงกับบัญชีอาจารย์/เจ้าหน้าที่ในระบบอัตโนมัติ
                        $adminIdVal = null;
                    } else {
                        $adminIdVal = !empty($saIds[$k]) && is_numeric($saIds[$k]) ? intval($saIds[$k]) : null;
                        if (!$adminIdVal) {
                            $adminIdVal = $this->findAdminIdByName($cleanName, ['teacher', 'officer']);
                        }
                    }
                    if (!$firstSpecialAdminId && $adminIdVal) {
                        $firstSpecialAdminId = $adminIdVal;
                    }
                    $collectedSpecialAdvisors[] = [
                        'admin_id' => $adminIdVal ?: null,
                        'name'     => $cleanName,
                    ];
                }
            }

            if (Schema::hasColumn('projects', 'advisor_special')) {
                $projectInsertData['advisor_special'] = $firstSpecialAdminId;
            }
            if (Schema::hasColumn('projects', 'remark')) {
                $projectInsertData['remark'] = !empty($request->new_project_remark) ? trim($request->new_project_remark) : null;
            }

            $projectId = DB::table('projects')->insertGetId($projectInsertData);

            // บันทึกลงตาราง project_special_advisors
            if (Schema::hasTable('project_special_advisors') && !empty($collectedSpecialAdvisors)) {
                foreach ($collectedSpecialAdvisors as $saItem) {
                    DB::table('project_special_advisors')->insert([
                        'project_id' => $projectId,
                        'admin_id'   => $saItem['admin_id'],
                        'name'       => $saItem['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // เชื่อมโยงสมาชิกนักศึกษาเข้ากับกลุ่มโครงงานใหม่
            $linkedStudentNames = [];
            if (Schema::hasTable('project_members')) {
                foreach ($memberStudentIds as $sid) {
                    $sid = trim($sid);
                    if (empty($sid)) continue;

                    $st = Studentmodel::where('student_id', $sid)->first();
                    if ($st) {
                        $linkedStudentNames[] = $st->name;
                    }

                    // ปลดนักศึกษาออกจากกลุ่มเดิมที่เคยยกเลิก (cancel) เพื่อเชื่อมเข้ากลุ่มใหม่
                    DB::table('project_members')
                        ->where('student_id', $sid)
                        ->whereIn('project_id', function ($query) {
                            $query->select('id')->from('projects')->where('status_project', 'cancel');
                        })
                        ->delete();

                    // บันทึกเข้ากลุ่มโครงงานใหม่
                    DB::table('project_members')->insert([
                        'project_id' => $projectId,
                        'student_id' => $sid,
                        'joined_at'  => now(),
                    ]);

                    // ปรับสถานะนักศึกษาตามกฎระบบ:
                    // 1. ถ้าเป็น 'missing' (ขาดการติดต่อ): คงสถานะเดิมไว้ ไม่เปลี่ยนอัตโนมัติ
                    // 2. ถ้าเป็น 'cancelled' หรือสถานะอื่น:
                    //    - ถ้าโครงงานใหม่สถานะเป็น 'success': ปรับเป็น 'passed'
                    //    - ถ้าโครงงานใหม่สถานะเป็น 'wait' หรือ 'passed_50': ปรับเป็น 'doing'
                    if ($st && Schema::hasColumn('student', 'status_student')) {
                        if ($st->status_student !== 'missing') {
                            $newStudentStatus = ($projectStatus === 'success') ? 'passed' : 'doing';
                            $st->update([
                                'status_student' => $newStudentStatus,
                                'updated_at'     => now(),
                            ]);
                        }
                    }

                    // [บล็อก: ตรวจสอบและส่งอีเมลแจ้งเตือนตั้งรหัสผ่านสำหรับนักศึกษาที่ดึงเข้ากลุ่มใหม่ (แท็บ 3)]
                    if ($st) {
                        // หากเป็นรหัสเฉพาะ 6604101356, 6604101349 ให้เติมอีเมลอัตโนมัติหากยังไม่มี (เคสทดสอบ)
                        if (empty($st->email) && in_array($sid, ['6604101356', '6604101349'])) {
                            $st->update(['email' => 'MJU' . $sid . '@mju.ac.th']);
                            $st->email = 'MJU' . $sid . '@mju.ac.th';
                        }
                        if (!empty($st->email)) {
                            // ปลดรหัสผ่านเริ่มต้นออก เพื่อให้นักศึกษาเข้าไปตั้งรหัสผ่านใหม่ด้วยตนเอง
                            $st->update([
                                'password'  => Hash::make(Str::random(40)),
                                'real_pass' => null,
                            ]);
                            $this->sendSetPasswordNotification($st, $request->new_project_title_th);
                        }
                    }
                }
            }

            DB::commit();

            // [บล็อก Log: บันทึกประวัติแอดมินสร้างโครงงานให้นักศึกษาเดิม]
            try {
                $adminName = session('name') ?? 'ผู้ดูแลระบบ';
                $namesLog = !empty($linkedStudentNames) ? implode(', ', $linkedStudentNames) : (count($memberStudentIds) . ' คน');
                \App\Models\SystemLogmodel::record(
                    'project_manage',
                    "แอดมิน ({$adminName}) สร้างโครงงาน \"{$request->new_project_title_th}\" และดึงนักศึกษา ({$namesLog}) เข้ากลุ่ม",
                    session('id'),
                    'admin',
                    $adminName
                );
            } catch (\Throwable $logEx) {
                Log::warning('SystemLog storeExistingStudentProject failed: ' . $logEx->getMessage());
            }

            $namesStr = !empty($linkedStudentNames) ? implode(', ', $linkedStudentNames) : (count($memberStudentIds) . ' คน');
            return redirect('/pc-csmju/admin/student')
                ->with('result', 'true')
                ->with('message', 'สร้างกลุ่มโครงงาน "' . $request->new_project_title_th . '" และดึงนักศึกษา (' . $namesStr . ') เข้าร่วมกลุ่มเรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storeExistingStudentProject: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('result', 'false')
                ->with('message', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    /**
     * เปลี่ยนสถานะการใช้งานนักศึกษา (1 = ใช้งานปกติ, 0 = ปิดใช้งาน)
     */
    public function changeStatus($id, $status)
    {
        $student = Studentmodel::find($id);
        if (!$student) {
            return redirect('/pc-csmju/admin/student')->with('result', 'false')->with('message', 'ไม่พบข้อมูลนักศึกษาที่ต้องการเปลี่ยนสถานะ');
        }

        $newStatus = ($status == '1' || $status === 1) ? 1 : 0;
        $student->update(['status' => $newStatus]);

        Log::info('Student status changed for ID ' . $id . ' to ' . $newStatus);

        $statusText = ($newStatus === 1) ? 'เปิดใช้งานปกติ' : 'ปิดใช้งาน';

        // [บล็อกแจ้งเตือน: แจ้งนักศึกษาใน Box Notification เมื่อแอดมินเปลี่ยนสถานะบัญชี]
        // ก่อนหน้า: อัปเดตสถานะการใช้งาน (status) ของนักศึกษาในฐานข้อมูลแล้ว
        // ถัดไป: ส่ง redirect กลับหน้าจัดการนักศึกษา
        try {
            $actorName = session('name') ?? 'ผู้ดูแลระบบ';
            Boxnotificationcontroller::send(
                $student->id,
                'student',
                null,
                'account_updated',
                'สถานะบัญชีนักศึกษาของคุณถูกเปลี่ยนแปลง',
                'ผู้ดูแลระบบ (' . $actorName . ') ได้เปลี่ยนสถานะบัญชีของคุณเป็น "' . $statusText . '"',
                url('/student'),
                $actorName,
                session('id'),
                'admin'
            );
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$actorName}) เปลี่ยนสถานะบัญชีนักศึกษา \"{$student->name}\" ({$student->student_id}) เป็น \"{$statusText}\"",
                session('id'),
                'admin',
                $actorName
            );
        } catch (\Throwable $e) {
            Log::warning('Student changeStatus boxnotify failed: ' . $e->getMessage());
        }

        return redirect('/pc-csmju/admin/student')->with('result', 'true')->with('message', 'เปลี่ยนสถานะของ "' . $student->name . '" (' . $student->student_id . ') เป็น "' . $statusText . '" เรียบร้อยแล้ว');
    }

    /**
     * ฟังก์ชันลบข้อมูลนักศึกษา
     */
    public function destroy($id)
    {
        $student = Studentmodel::find($id);
        if (!$student) {
            return redirect('/pc-csmju/admin/student')->with('result', 'false')->with('message', 'ไม่พบข้อมูลนักศึกษาที่ต้องการลบ');
        }

        $deletedName = $student->name;
        $deletedStudentId = $student->student_id;

        // ลบไฟล์รูปภาพถ้ามี
        if ($student->profile_picture && file_exists(public_path($student->profile_picture))) {
            @unlink(public_path($student->profile_picture));
        }

        // ลบสมาชิกโครงงานที่ผูกกับนักศึกษาคนนี้ออกด้วย
        if (Schema::hasTable('project_members')) {
            DB::table('project_members')->where('student_id', $deletedStudentId)->delete();
        }

        $student->delete();

        Log::info('Student deleted successfully for ID: ' . $id);

        // [บล็อก Log: บันทึกประวัติแอดมินลบบัญชีนักศึกษา]
        try {
            $adminName = session('name') ?? 'ผู้ดูแลระบบ';
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$adminName}) ลบบัญชีนักศึกษา \"{$deletedName}\" ({$deletedStudentId})",
                session('id'),
                'admin',
                $adminName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog destroy student failed: ' . $logEx->getMessage());
        }

        return redirect('/pc-csmju/admin/student')->with('result', 'deleteinfo')->with('message', 'ลบข้อมูลนักศึกษา "' . $deletedName . '" (' . $deletedStudentId . ') เรียบร้อยแล้ว');
    }

    /**
     * ฟังก์ชันลบข้อมูลโครงงาน
     */
    public function destroyProject($id)
    {
        $project = DB::table('projects')->where('id', $id)->first();
        if (!$project) {
            return redirect('/pc-csmju/admin/student')->with('result', 'false')->with('message', 'ไม่พบข้อมูลโครงงานที่ต้องการลบ');
        }

        $title = $project->title_th ?: ('โครงงาน ID: ' . $id);

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();
        try {
            // เก็บรายชื่อนักศึกษาในโครงงานนี้ก่อนลบ project_members เพื่อนำไปอัปเดตสถานะเป็น no_project
            $affectedStudentIds = Schema::hasTable('project_members')
                ? DB::table('project_members')->where('project_id', $id)->pluck('student_id')->toArray()
                : [];

            // ลบประวัติเอกสารและเอกสารที่ผูกกับโครงงานนี้ เพื่อไม่ให้เหลือข้อมูลกำพร้าในฐานข้อมูล
            if (Schema::hasTable('document_versions')) {
                DB::table('document_versions')->where('project_id', $id)->delete();
            }
            if (Schema::hasTable('documents')) {
                DB::table('documents')->where('project_id', $id)->delete();
            }

            // ลบที่ปรึกษาพิเศษ
            if (Schema::hasTable('project_special_advisors')) {
                DB::table('project_special_advisors')->where('project_id', $id)->delete();
            }

            // ลบสมาชิกโครงงาน
            if (Schema::hasTable('project_members')) {
                DB::table('project_members')->where('project_id', $id)->delete();
            }

            // ลบโครงงาน
            DB::table('projects')->where('id', $id)->delete();

            // อัปเดตสถานะนักศึกษาที่เคยอยู่ในโครงงานนี้เป็น 'no_project' หากไม่มีกลุ่มอื่นที่ใช้งานอยู่ (คงข้อมูลนักศึกษาไว้ไม่ให้หาย)
            if (!empty($affectedStudentIds) && Schema::hasTable('student') && Schema::hasColumn('student', 'status_student')) {
                foreach ($affectedStudentIds as $sid) {
                    $stu = DB::table('student')->where('student_id', $sid)->first();
                    if ($stu && ($stu->status_student ?? '') !== 'missing') {
                        $hasOtherActive = DB::table('project_members')
                            ->join('projects', 'project_members.project_id', '=', 'projects.id')
                            ->where('project_members.student_id', $sid)
                            ->where('projects.status_project', '!=', 'cancel')
                            ->exists();
                        if (!$hasOtherActive) {
                            DB::table('student')->where('student_id', $sid)->update([
                                'status_student' => 'no_project',
                                'updated_at'     => now(),
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            Log::info('Project deleted successfully for ID: ' . $id);

            // [บล็อก Log: บันทึกประวัติแอดมินลบข้อมูลโครงงาน]
            try {
                $adminName = session('name') ?? 'ผู้ดูแลระบบ';
                \App\Models\SystemLogmodel::record(
                    'project_manage',
                    "แอดมิน ({$adminName}) ลบโครงงาน \"{$title}\" (ID: {$id})",
                    session('id'),
                    'admin',
                    $adminName
                );
            } catch (\Throwable $logEx) {
                Log::warning('SystemLog destroyProject failed: ' . $logEx->getMessage());
            }

            return redirect('/pc-csmju/admin/student')->with('result', 'deleteinfo')->with('message', 'ลบข้อมูลโครงงาน "' . $title . '" เรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting project: ' . $e->getMessage());
            return redirect('/pc-csmju/admin/student')->with('result', 'false')->with('message', 'เกิดข้อผิดพลาดในการลบโครงงาน: ' . $e->getMessage());
        }
    }

    /**
     * ปลดนักศึกษาออกจากกลุ่มโครงงาน
     */
    public function removeProjectMember($projectId, $studentId)
    {
        $member = DB::table('project_members')
            ->where('project_id', $projectId)
            ->where('student_id', $studentId)
            ->first();

        if (!$member) {
            return redirect('/pc-csmju/admin/student')->with('result', 'false')->with('message', 'ไม่พบข้อมูลนักศึกษาในโครงงานนี้');
        }

        $student = DB::table('student')->where('student_id', $studentId)->first();
        $studentName = $student ? $student->name : $studentId;

        $project = DB::table('projects')->where('id', $projectId)->first();
        $projectTitle = $project ? ($project->title_th ?: 'ID ' . $projectId) : '';

        try {
            $this->ensureFormerMembersColumn();

            // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();

            DB::table('project_members')
                ->where('project_id', $projectId)
                ->where('student_id', $studentId)
                ->delete();

            // [บล็อก: บันทึกประวัติสมาชิกที่ถูกปลดออกลง projects.former_members และอัปเดตสถานะนักศึกษา]
            if ($project && Schema::hasColumn('projects', 'former_members')) {
                $formerList = !empty($project->former_members) ? json_decode($project->former_members, true) : [];
                if (!is_array($formerList)) $formerList = [];

                $formerList = array_values(array_filter($formerList, fn($item) => (string)($item['student_id'] ?? '') !== (string)$studentId));
                $formerList[] = [
                    'student_id' => (string)$studentId,
                    'name'       => $studentName,
                    'removed_at' => now()->format('Y-m-d H:i:s'),
                ];

                DB::table('projects')->where('id', $projectId)->update([
                    'former_members' => json_encode($formerList, JSON_UNESCAPED_UNICODE),
                    'updated_at'     => now(),
                ]);
            }

            // หากนักศึกษาไม่ได้สังกัดกลุ่มที่ Active อื่นและไม่ได้ missing ให้ปรับเป็น no_project
            if ($student && ($student->status_student ?? '') !== 'missing' && Schema::hasColumn('student', 'status_student')) {
                $hasOtherActive = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->where('project_members.student_id', $studentId)
                    ->where('projects.status_project', '!=', 'cancel')
                    ->exists();
                if (!$hasOtherActive) {
                    DB::table('student')->where('student_id', $studentId)->update([
                        'status_student' => 'no_project',
                        'updated_at'     => now(),
                    ]);
                }
            }

            DB::commit();
            Log::info("Student {$studentId} removed from project {$projectId}");

            // [บล็อก Log: บันทึกประวัติแอดมินปลดนักศึกษาออกจากโครงงาน]
            try {
                $adminName = session('name') ?? 'ผู้ดูแลระบบ';
                \App\Models\SystemLogmodel::record(
                    'project_manage',
                    "แอดมิน ({$adminName}) ปลดนักศึกษา \"{$studentName}\" ({$studentId}) ออกจากโครงงาน \"{$projectTitle}\"",
                    session('id'),
                    'admin',
                    $adminName
                );
            } catch (\Throwable $logEx) {
                Log::warning('SystemLog removeProjectMember failed: ' . $logEx->getMessage());
            }

            return redirect('/pc-csmju/admin/student')
                ->with('result', 'deleteinfo')
                ->with('message', 'ปลดนักศึกษา "' . $studentName . '" ออกจากโครงงานเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error removing student from project: ' . $e->getMessage());
            return redirect('/pc-csmju/admin/student')
                ->with('result', 'false')
                ->with('message', 'เกิดข้อผิดพลาดในการปลดนักศึกษาออกจากโครงงาน: ' . $e->getMessage());
        }
    }

    /**
     * บันทึกการแก้ไขข้อมูลโครงงาน (Update Project)
     */
    public function updateProject(Request $request, $id = null)
    {
        $id = $id ?: $request->id;
        if (!$id) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงานที่ต้องการแก้ไข'], 400);
        }

        $project = DB::table('projects')->where('id', $id)->first();
        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงานในระบบ'], 404);
        }

        $type = $request->type ?: 'project';
        $titleTh = $request->title_th;
        $titleEn = $request->title_en ?: null;
        $companyName = ($type === 'coop') ? ($request->company_name ?: null) : null;
        $remark = $request->remark ?: null;

        $presId = $request->advisor_president_id ?: $this->findAdminIdByName($request->advisor_president, ['teacher']);
        $com1Id = $request->advisor_committee_1_id ?: $this->findAdminIdByName($request->advisor_committee_1, ['teacher']);
        $com2Id = $request->advisor_committee_2_id ?: $this->findAdminIdByName($request->advisor_committee_2, ['teacher']);

        $updateData = [
            'type'         => $type,
            'title_th'     => $titleTh,
            'title_en'     => $titleEn,
            'company_name' => $companyName,
            'remark'       => $remark,
            'updated_at'   => now(),
        ];

        if ($request->has('status_project') && Schema::hasColumn('projects', 'status_project')) {
            $statusVal = $request->status_project;
            // สหกิจศึกษาไม่มีสอบก้าวหน้า 50%: ป้องกันข้อมูลผิดพลาดฝั่งหลังบ้าน
            if ($type === 'coop' && in_array($statusVal, ['waiting_exam_50', 'passed_50'])) {
                $statusVal = 'wait';
            }
            if (in_array($statusVal, ['wait', 'waiting_exam_50', 'passed_50', 'waiting_exam_100', 'success', 'publish', 'cancel'])) {
                $updateData['status_project'] = $statusVal;
            }
        }

        if (Schema::hasColumn('projects', 'advisor_president_id')) {
            $updateData['advisor_president_id'] = $presId;
        }
        if (Schema::hasColumn('projects', 'advisor_committee_1_id')) {
            $updateData['advisor_committee_1_id'] = $com1Id;
        }
        if (Schema::hasColumn('projects', 'advisor_committee_2_id')) {
            $updateData['advisor_committee_2_id'] = $com2Id;
        }

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();
        try {
            DB::table('projects')->where('id', $id)->update($updateData);

            // [บล็อก: ซิงค์สถานะนักศึกษาทุกคนในกลุ่มตามสถานะโครงงาน]
            // • ถ้าโครงงานผ่านสมบูรณ์ (success) -> สมาชิกทุกคนเปลี่ยนเป็น 'passed' (ผ่านโครงงานแล้ว)
            // • ถ้าโครงงานถูกยกเลิก (cancel) -> สมาชิกทุกคนเปลี่ยนเป็น 'cancelled' (ยกเลิกโครงงาน/รอจัดกลุ่มใหม่)
            // • ถ้าโครงงานกลับมาทำใหม่ (wait, passed_50) จากที่เคยยกเลิก -> สมาชิกที่เคย cancelled กลับเป็น 'doing'
            if (isset($updateData['status_project']) && Schema::hasTable('project_members') && Schema::hasTable('student')) {
                $memberSids = DB::table('project_members')->where('project_id', $id)->pluck('student_id')->toArray();
                if (!empty($memberSids)) {
                    if ($updateData['status_project'] === 'success') {
                        // เปลี่ยนเป็นผ่านเฉพาะสมาชิกที่กำลังทำโครงงาน (คนที่ไม่มา/ขาดการติดต่อ missing จะไม่เปลี่ยนเป็นผ่านตามเพื่อน)
                        DB::table('student')->whereIn('student_id', $memberSids)
                            ->where('status_student', '!=', 'missing')
                            ->update(['status_student' => 'passed', 'updated_at' => now()]);
                    } elseif ($updateData['status_project'] === 'cancel') {
                        DB::table('student')->whereIn('student_id', $memberSids)
                            ->where('status_student', '!=', 'missing')
                            ->update(['status_student' => 'cancelled', 'updated_at' => now()]);
                    } elseif (in_array($updateData['status_project'], ['wait', 'waiting_exam_50', 'passed_50', 'waiting_exam_100'])) {
                        DB::table('student')->whereIn('student_id', $memberSids)
                            ->where('status_student', 'cancelled')
                            ->update(['status_student' => 'doing', 'updated_at' => now()]);
                    }
                }
            }

            // ซิงค์ที่ปรึกษาพิเศษ
            if (Schema::hasTable('project_special_advisors')) {
                DB::table('project_special_advisors')->where('project_id', $id)->delete();

                $specialAdvisors = $request->special_advisors;
                if (!empty($specialAdvisors) && is_array($specialAdvisors)) {
                    foreach ($specialAdvisors as $sa) {
                        $saName = trim($sa['name'] ?? '');
                        if (empty($saName) || $saName === '-' || $saName === 'ไม่มี') continue;

                        $saRole = trim((string)($sa['role'] ?? ''));
                        if ($saRole === 'external') {
                            // บุคคลภายนอก: ห้ามเชื่อมโยงกับบัญชีอาจารย์/เจ้าหน้าที่ในระบบอัตโนมัติ
                            $saAdminId = null;
                        } else {
                            $saAdminId = !empty($sa['admin_id']) ? $sa['admin_id'] : $this->findAdminIdByName($saName, ['teacher', 'officer']);
                        }

                        DB::table('project_special_advisors')->insert([
                            'project_id' => $id,
                            'admin_id'   => $saAdminId ?: null,
                            'name'       => $saName,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            // ซิงค์สมาชิกกลุ่มโครงงาน (เมื่อมีส่ง members มา)
            if ($request->has('members') && Schema::hasTable('project_members')) {
                $newStatus = $updateData['status_project'] ?? ($request->status ?: ($request->status_project ?: ($project->status_project ?? 'wait')));

                $existingMemberSids = DB::table('project_members')
                    ->where('project_id', $id)
                    ->pluck('student_id')
                    ->map(fn($v) => (string)$v)
                    ->toArray();

                $submittedMemberSids = collect($request->members)->map(function ($m) {
                    return is_array($m) ? ($m['student_id'] ?? null) : $m;
                })->filter(fn($v) => !empty($v) && trim((string)$v) !== '-')
                  ->map(fn($v) => trim((string)$v))
                  ->unique()
                  ->values()
                  ->toArray();

                $removedSids = array_values(array_diff($existingMemberSids, $submittedMemberSids));
                $addedSids   = array_values(array_diff($submittedMemberSids, $existingMemberSids));

                // [บล็อก: บันทึกประวัติสมาชิกที่เคยถูกปลดออก (projects.former_members)]
                // ทำงานก่อน: ได้รายการ $removedSids และ $submittedMemberSids
                // การทำงาน: เพิ่มคนที่ถูกปลดลง former_members, ลบคนที่ถูกดึงกลับออกจาก former_members
                // ถัดไป: อัปเดต project_members และสถานะนักศึกษา (no_project / doing / passed)
                if (Schema::hasColumn('projects', 'former_members')) {
                    $formerList = !empty($project->former_members) ? json_decode($project->former_members, true) : [];
                    if (!is_array($formerList)) {
                        $formerList = [];
                    }

                    // เอาคนที่อยู่ในกลุ่มปัจจุบันออกจากการเป็น "อดีตสมาชิก"
                    $formerList = array_values(array_filter($formerList, function ($item) use ($submittedMemberSids) {
                        return !in_array((string)($item['student_id'] ?? ''), $submittedMemberSids);
                    }));

                    // เพิ่มคนที่เพิ่งถูกปลดออกเข้าไปในประวัติอดีตสมาชิก
                    if (!empty($removedSids)) {
                        $removedNames = DB::table('student')
                            ->whereIn('student_id', $removedSids)
                            ->pluck('name', 'student_id')
                            ->toArray();

                        foreach ($removedSids as $rSid) {
                            $formerList = array_values(array_filter($formerList, fn($item) => (string)($item['student_id'] ?? '') !== (string)$rSid));
                            $formerList[] = [
                                'student_id' => (string)$rSid,
                                'name'       => $removedNames[$rSid] ?? (string)$rSid,
                                'removed_at' => now()->format('Y-m-d H:i:s'),
                            ];
                        }
                    }

                    DB::table('projects')->where('id', $id)->update([
                        'former_members' => !empty($formerList) ? json_encode($formerList, JSON_UNESCAPED_UNICODE) : null,
                    ]);
                }

                DB::table('project_members')->where('project_id', $id)->delete();

                $allMemberSids = $submittedMemberSids;
                foreach ($allMemberSids as $mStudentId) {
                    // ปลดความสัมพันธ์เดิมที่ผูกกับกลุ่มยกเลิก (cancel) ออกก่อนย้ายเข้ากลุ่มนี้
                    DB::table('project_members')
                        ->where('student_id', $mStudentId)
                        ->where('project_id', '!=', $id)
                        ->whereIn('project_id', function ($q) {
                            $q->select('id')->from('projects')->where('status_project', 'cancel');
                        })
                        ->delete();

                    DB::table('project_members')->insert([
                        'project_id' => $id,
                        'student_id' => $mStudentId,
                        'joined_at'  => now(),
                    ]);
                }

                // อัปเดตสถานะนักศึกษาที่ถูกปลดออกเป็น 'no_project' (หากไม่มีกลุ่ม Active อื่นและไม่เป็น missing)
                if (!empty($removedSids) && Schema::hasTable('student') && Schema::hasColumn('student', 'status_student')) {
                    foreach ($removedSids as $rSid) {
                        $hasOtherActive = DB::table('project_members')
                            ->join('projects', 'project_members.project_id', '=', 'projects.id')
                            ->where('project_members.student_id', $rSid)
                            ->where('projects.status_project', '!=', 'cancel')
                            ->exists();

                        if (!$hasOtherActive) {
                            DB::table('student')
                                ->where('student_id', $rSid)
                                ->where('status_student', '!=', 'missing')
                                ->update(['status_student' => 'no_project', 'updated_at' => now()]);
                        }
                    }
                }

                // อัปเดตสถานะนักศึกษาที่ถูกเพิ่ม/ดึงกลับเข้ามาในกลุ่ม
                if (!empty($addedSids) && Schema::hasTable('student') && Schema::hasColumn('student', 'status_student')) {
                    $targetAddedStatus = ($newStatus === 'success') ? 'passed' : (($newStatus === 'cancel') ? 'cancelled' : 'doing');
                    DB::table('student')
                        ->whereIn('student_id', $addedSids)
                        ->where('status_student', '!=', 'missing')
                        ->update(['status_student' => $targetAddedStatus, 'updated_at' => now()]);
                }

                // [บล็อก: ซิงค์สถานะเมื่อเพิ่มเข้ากลุ่มที่เสร็จแล้ว]
                // ถ้านักศึกษาถูกเพิ่มเข้าไปในโครงงานที่เสร็จแล้ว (success) สถานะจะเปลี่ยนเป็น 'passed' ด้วย
                // ยกเว้นนักศึกษาที่สถานะเป็น 'missing' (ขาดการติดต่อ) จะไม่เปลี่ยนเด็ดขาด
                if ($newStatus === 'success' && !empty($allMemberSids) && Schema::hasTable('student')) {
                    DB::table('student')
                        ->whereIn('student_id', $allMemberSids)
                        ->where('status_student', '!=', 'missing')
                        ->update(['status_student' => 'passed', 'updated_at' => now()]);
                }
            }

            DB::commit();
            Log::info('Project updated successfully for ID: ' . $id);

            // [บล็อกแจ้งเตือน: แจ้งนักศึกษาและอาจารย์ที่ปรึกษาเมื่อแอดมินแก้ไขข้อมูล/สถานะโครงงาน]
            // ก่อนหน้า: บันทึกข้อมูลโครงงาน สมาชิก และที่ปรึกษาพิเศษลงฐานข้อมูลสำเร็จแล้ว
            // ถัดไป: ส่ง JSON ตอบกลับหน้าแอดมิน
            try {
                $actorName = session('name') ?? 'ผู้ดูแลระบบ';
                $oldStatus = $project->status_project ?? 'wait';
                $newStatusVal = $updateData['status_project'] ?? $oldStatus;
                $statusChanged = ($newStatusVal !== $oldStatus);
                $isCancelledNow = ($newStatusVal === 'cancel' && $oldStatus !== 'cancel');

                $statusLabels = [
                    'wait'             => 'กำลังดำเนินการ',
                    'waiting_exam_50'  => 'รอสอบก้าวหน้า 50%',
                    'passed_50'        => 'ผ่านสอบก้าวหน้า 50%',
                    'waiting_exam_100' => 'รอสอบเล่มสมบูรณ์ 100%',
                    'success'          => 'ผ่านสมบูรณ์ 100%',
                    'cancel'           => 'ยกเลิกโครงงาน',
                ];
                $newStatusLabel = $statusLabels[$newStatusVal] ?? $newStatusVal;
                $displayTitle   = $titleTh ?: ($project->title_th ?? 'โครงงาน');

                $notifyKey = $isCancelledNow ? 'project_cancelled' : 'project_updated';
                $notifyTitle = $isCancelledNow
                    ? 'โครงงานของคุณถูกยกเลิกโดยผู้ดูแลระบบ'
                    : ($statusChanged
                        ? 'สถานะโครงงานถูกเปลี่ยนเป็น "' . $newStatusLabel . '"'
                        : 'ข้อมูลโครงงานของคุณถูกอัปเดต');
                $notifyMsg = $statusChanged
                    ? 'ผู้ดูแลระบบ (' . $actorName . ') ได้เปลี่ยนสถานะโครงงาน "' . $displayTitle . '" เป็น "' . $newStatusLabel . '"'
                    : 'ผู้ดูแลระบบ (' . $actorName . ') ได้ปรับปรุงรายละเอียดโครงงาน "' . $displayTitle . '"';

                // 1) แจ้งนักศึกษาทุกคนในกลุ่มโครงงาน (Box Notify + ส่งอีเมลหากถูกยกเลิก)
                if (Schema::hasTable('project_members') && Schema::hasTable('student')) {
                    $groupStudents = DB::table('project_members')
                        ->join('student', 'project_members.student_id', '=', 'student.student_id')
                        ->where('project_members.project_id', $id)
                        ->select('student.id', 'student.name', 'student.email')
                        ->get();

                    foreach ($groupStudents as $stu) {
                        Boxnotificationcontroller::send(
                            $stu->id,
                            'student',
                            $id,
                            $notifyKey,
                            $notifyTitle,
                            $notifyMsg,
                            url('/student'),
                            $actorName,
                            session('id'),
                            'admin'
                        );

                        if ($isCancelledNow && !empty($stu->email) && filter_var($stu->email, FILTER_VALIDATE_EMAIL)) {
                            try {
                                Mail::send('theme.massage_send_mail', [
                                    'mailType'     => 'project_cancelled',
                                    'studentName'  => $stu->name,
                                    'senderName'   => $actorName,
                                    'projectTitle' => $displayTitle,
                                    'reason'       => $remark ?: 'ผู้ดูแลระบบปรับสถานะโครงงานเป็นยกเลิก',
                                    'targetUrl'    => url('/student'),
                                ], function ($message) use ($stu, $displayTitle) {
                                    $message->to($stu->email, $stu->name)
                                            ->subject('แจ้งเตือน: โครงงานถูกยกเลิก - ' . $displayTitle);
                                });
                            } catch (\Throwable $mailEx) {
                                Log::warning('Admin cancel project email failed: ' . $mailEx->getMessage());
                            }
                        }
                    }
                }

                // 2) แจ้งอาจารย์ที่ปรึกษาและกรรมการในโครงงาน (Box Notify)
                $advisorIds = array_filter([$presId, $com1Id, $com2Id]);
                if (Schema::hasTable('project_special_advisors')) {
                    $saIds = DB::table('project_special_advisors')
                        ->where('project_id', $id)
                        ->whereNotNull('admin_id')
                        ->pluck('admin_id')
                        ->toArray();
                    $advisorIds = array_merge($advisorIds, $saIds);
                }
                $advisorIds = array_values(array_unique(array_map('intval', $advisorIds)));

                foreach ($advisorIds as $advId) {
                    if ($advId <= 0) continue;
                    Boxnotificationcontroller::send(
                        $advId,
                        'teacher',
                        $id,
                        $notifyKey,
                        $isCancelledNow ? 'โครงงานในความดูแลถูกยกเลิก' : $notifyTitle,
                        $notifyMsg,
                        url('/pc-csmju/teacher/dashboard'),
                        $actorName,
                        session('id'),
                        'admin'
                    );
                }
            } catch (\Throwable $notifyEx) {
                Log::warning('Admin updateProject notification failed: ' . $notifyEx->getMessage());
            }

            // [บล็อก Log: บันทึกประวัติแอดมินแก้ไขข้อมูล/สถานะโครงงาน]
            try {
                $actorLogName = session('name') ?? 'ผู้ดูแลระบบ';
                $oldSt = $project->status_project ?? 'wait';
                $newSt = $updateData['status_project'] ?? $oldSt;
                $dispTitle = $titleTh ?: ($project->title_th ?? "ID {$id}");
                $stChangedTxt = ($newSt !== $oldSt) ? " (เปลี่ยนสถานะ {$oldSt} → {$newSt})" : '';
                \App\Models\SystemLogmodel::record(
                    'project_manage',
                    "แอดมิน ({$actorLogName}) แก้ไขข้อมูลโครงงาน \"{$dispTitle}\"{$stChangedTxt}",
                    session('id'),
                    'admin',
                    $actorLogName
                );
            } catch (\Throwable $logEx) {
                Log::warning('SystemLog updateProject failed: ' . $logEx->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'บันทึกการแก้ไขข้อมูลโครงงานเรียบร้อยแล้ว'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating project: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * บันทึกการแก้ไขข้อมูลนักศึกษา (Update Student)
     */
    public function update(Request $request, $id = null)
    {
        $origId = $id ?: $request->original_student_id ?: $request->student_id;
        $newId  = trim($request->student_id ?? '');

        $student = Studentmodel::where('student_id', $origId)->first();
        if (!$student && is_numeric($origId)) {
            $student = Studentmodel::find($origId);
        }

        if (!$student) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลนักศึกษาที่ต้องการแก้ไข'], 404);
        }

        // ตรวจสอบกรณีเปลี่ยน student_id ว่าซ้ำกับคนอื่นหรือไม่
        if ($newId && $newId !== $student->student_id) {
            $dup = Studentmodel::where('student_id', $newId)->where('id', '!=', $student->id)->exists();
            if ($dup) {
                return response()->json(['success' => false, 'message' => 'รหัสนักศึกษา ' . $newId . ' มีอยู่ในระบบแล้ว'], 422);
            }
        }

        // ตรวจสอบกรณีระบุอีเมล ว่าซ้ำกับคนอื่นหรือไม่ (ทั้งใน student และ admins)
        $inputEmail = trim($request->email ?? '');
        if ($inputEmail !== '') {
            $cleanedEmail = strtolower($inputEmail);
            $dupStudent = Studentmodel::where('id', '!=', $student->id)
                ->whereRaw('LOWER(TRIM(email)) = ?', [$cleanedEmail])
                ->exists();
            $dupAdmin = Authmodel::whereRaw('LOWER(TRIM(email)) = ?', [$cleanedEmail])->exists();
            if ($dupStudent || $dupAdmin) {
                return response()->json(['success' => false, 'message' => 'อีเมล "' . $inputEmail . '" มีอยู่ในระบบแล้ว ไม่สามารถใช้อีเมลซ้ำได้'], 422);
            }
        }

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();
        try {
            $studentData = [
                'name'           => $request->name,
                'nickname'       => $request->nickname ?: null,
                'email'          => $request->email ?: null,
                'phone'          => $request->phone ?: null,
                'status_student' => $request->status_student ?: 'doing',
                'remark'         => $request->remark ?: null,
            ];

            if ($newId && $newId !== $student->student_id) {
                $studentData['student_id'] = $newId;
                // อัปเดตรหัสในตาราง project_members ด้วย
                if (Schema::hasTable('project_members')) {
                    DB::table('project_members')->where('student_id', $student->student_id)->update(['student_id' => $newId]);
                }
            }

            $student->update($studentData);

            // [บล็อก: หากนักศึกษาเปลี่ยนสถานะเป็น missing (ขาดการติดต่อ)]
            // ตรวจสอบว่าในกลุ่มโครงงานล่าสุดของนักศึกษาคนนี้ หากไม่มีสมาชิกคนอื่นที่ยังทำอยู่ (doing) ให้ปรับโครงงานเป็น cancel อัตโนมัติ
            if ($studentData['status_student'] === 'missing' && Schema::hasTable('project_members') && Schema::hasTable('projects')) {
                $latestProject = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->where('project_members.student_id', $student->student_id)
                    ->orderByDesc('projects.project_year')
                    ->orderByDesc('projects.id')
                    ->select('projects.id', 'projects.status_project')
                    ->first();

                // ป้องกันการปรับยกเลิกอัตโนมัติสำหรับโครงงานที่ผ่าน 100% (success), เผยแพร่แล้ว (publish) หรือยกเลิกแล้ว
                if ($latestProject && !in_array($latestProject->status_project, ['cancel', 'success', 'publish'], true)) {
                    $otherActiveMembers = DB::table('project_members')
                        ->join('student', 'project_members.student_id', '=', 'student.student_id')
                        ->where('project_members.project_id', $latestProject->id)
                        ->where('project_members.student_id', '!=', $student->student_id)
                        ->where('student.status_student', 'doing')
                        ->exists();

                    if (!$otherActiveMembers) {
                        DB::table('projects')->where('id', $latestProject->id)->update([
                            'status_project' => 'cancel',
                            'updated_at'     => now(),
                        ]);
                    }
                }
            }

            DB::commit();
            Log::info('Student updated successfully for ID: ' . $student->id);

            // [บล็อกแจ้งเตือน: แจ้งนักศึกษาใน Box Notification เมื่อแอดมินแก้ไขข้อมูลส่วนตัวหรือสถานะนักศึกษา]
            // ก่อนหน้า: บันทึกข้อมูลนักศึกษาลงฐานข้อมูลสำเร็จแล้ว
            // ถัดไป: ส่ง JSON ตอบกลับหน้าแอดมิน
            try {
                $actorName = session('name') ?? 'ผู้ดูแลระบบ';
                Boxnotificationcontroller::send(
                    $student->id,
                    'student',
                    null,
                    'account_updated',
                    'ข้อมูลบัญชีนักศึกษาของคุณถูกอัปเดต',
                    'ผู้ดูแลระบบ (' . $actorName . ') ได้แก้ไขข้อมูลส่วนตัวหรือสถานะบัญชีของคุณ กรุณาตรวจสอบความถูกต้อง',
                    url('/student'),
                    $actorName,
                    session('id'),
                    'admin'
                );
                \App\Models\SystemLogmodel::record(
                    'account_manage',
                    "แอดมิน ({$actorName}) แก้ไขข้อมูลนักศึกษา \"{$student->name}\" ({$student->student_id}) สถานะ: " . ($studentData['status_student'] ?? 'doing'),
                    session('id'),
                    'admin',
                    $actorName
                );
            } catch (\Throwable $notifyEx) {
                Log::warning('Admin update student boxnotify failed: ' . $notifyEx->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'บันทึกการแก้ไขข้อมูลนักศึกษา "' . $student->name . '" เรียบร้อยแล้ว'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating student: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage()
            ], 500);
        }
    }

    // =========================================================================
    // ระบบนำเข้าข้อมูลนักศึกษาและกลุ่มโครงงานจากไฟล์ CSV (CSV Import System)
    // =========================================================================

    /**
     * 1. พรีวิวและแกะข้อมูลจากไฟล์ CSV (Preview & Parse CSV)
     */
    public function previewCsv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file'     => 'required|file|max:20480',
            'project_year' => 'nullable|integer',
        ], [
            'csv_file.required' => 'กรุณาเลือกไฟล์ CSV ที่ต้องการนำเข้า',
            'csv_file.max'      => 'ขนาดไฟล์ต้องไม่เกิน 20MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $file = $request->file('csv_file');
        $inputYear = $request->input('project_year');
        $path = $file->getRealPath();

        try {
            $parsedData = $this->extractDataFromCsv($path, $inputYear);

            // ตรวจสอบประวัติโครงงานเดิมเฉพาะนักศึกษาที่ถูกจัดเข้ากลุ่มโครงงานใน CSV (ไม่ตรวจกลุ่ม no_project เพราะไม่ได้นำเข้าโครงงาน)
            $studentIds = collect($parsedData['students'] ?? [])
                ->filter(function ($s) {
                    return ($s['status_student'] ?? '') !== 'no_project' && !empty($s['project_no']);
                })
                ->pluck('student_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $existingHistory = [];
            if (!empty($studentIds) && Schema::hasTable('project_members') && Schema::hasTable('projects')) {
                $historyRecords = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                    ->whereIn('project_members.student_id', $studentIds)
                    ->select(
                        'project_members.student_id',
                        'student.name as student_name',
                        'student.nickname as student_nickname',
                        'projects.id as project_id',
                        'projects.project_year',
                        'projects.title_th',
                        'projects.title_en',
                        'projects.type as project_type',
                        'projects.status_project'
                    )
                    ->orderBy('projects.project_year', 'desc')
                    ->get();

                $detectedYear = $parsedData['detected_year'] ?? null;

                foreach ($historyRecords->groupBy('student_id') as $sid => $records) {
                    // กรองเฉพาะประวัติในปีก่อนหน้า หรือปีที่ต่างจากไฟล์ปัจจุบัน
                    $pastRecords = $records->filter(function ($r) use ($detectedYear) {
                        return empty($detectedYear) || (int)$r->project_year !== (int)$detectedYear;
                    });

                    $targetRecords = $pastRecords->isNotEmpty() ? $pastRecords : $records;

                    $years = $targetRecords->pluck('project_year')->unique()->sort()->values()->toArray();
                    $first = $targetRecords->first();

                    $hasOngoing = $targetRecords->contains(function ($r) {
                        return in_array($r->status_project ?? 'wait', ['wait', 'waiting_exam_50', 'passed_50', 'waiting_exam_100'], true);
                    });
                    $hasCancelled = $targetRecords->contains(function ($r) {
                        return ($r->status_project ?? '') === 'cancel';
                    });
                    $actionCategory = $hasOngoing
                        ? 'active_will_cancel'
                        : ($hasCancelled ? 'cancelled_will_move' : 'completed_keep');

                    $existingHistory[] = [
                        'student_id'      => $sid,
                        'name'            => $first->student_name ?? '',
                        'nickname'        => $first->student_nickname ?? '',
                        'past_years'      => $years,
                        'latest_year'     => end($years),
                        'action_category' => $actionCategory,
                        'projects'        => $targetRecords->map(function ($r) {
                            return [
                                'project_id'     => $r->project_id,
                                'project_year'   => $r->project_year,
                                'title_th'       => $r->title_th,
                                'title_en'       => $r->title_en,
                                'type'           => $r->project_type,
                                'status_project' => $r->status_project ?? 'wait',
                            ];
                        })->values()->toArray()
                    ];
                }
            }

            return response()->json([
                'status'                   => 'success',
                'project_year'             => $parsedData['detected_year'],
                'summary'                  => $parsedData['summary'],
                'students'                 => $parsedData['students'],
                'projects'                 => $parsedData['projects'],
                'students_without_project' => $parsedData['students_without_project'],
                'existing_history'         => $existingHistory,
            ]);
        } catch (\Exception $e) {
            Log::error('CSV Preview Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'ไม่สามารถอ่านไฟล์ได้: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 2. บันทึกข้อมูลนักศึกษาและโครงงานลงฐานข้อมูลจริง (Store Import Data)
     */
    public function storeImportData(Request $request)
    {
        // ป้องกัน PHP ตัดการทำงานเมื่อเกิน 30 วินาที (max_execution_time) กรณีนำเข้าข้อมูลจำนวนมาก
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $students    = $request->input('students', []);
        $projects    = $request->input('projects', []);
        $projectYear = $request->input('project_year', date('Y') + 543);

        if (empty($students) && empty($projects)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ไม่มีข้อมูลที่ต้องนำเข้า',
            ], 400);
        }

        $result = [
            'students_created' => 0,
            'students_updated' => 0,
            'projects_created' => 0,
            'members_linked'   => 0,
            'errors'           => [],
        ];

        // ตรวจสอบให้มีคอลัมน์ former_members ก่อนเริ่ม Transaction (PostgreSQL)
        $this->ensureFormerMembersColumn();

        DB::beginTransaction();
        try {
            // รวบรวมรหัสนักศึกษาทุกคนที่มีกลุ่มโครงงานใน $projects
            $studentIdsInProjects = [];
            foreach ($projects as $p) {
                $pSids = $p['student_ids'] ?? [];
                foreach ($pSids as $psid) {
                    $psidStr = trim((string)$psid);
                    if (!empty($psidStr)) {
                        $studentIdsInProjects[$psidStr] = true;
                    }
                }
            }

            // ก) สร้างหรืออัปเดตบัญชีนักศึกษาลงตาราง student (เฉพาะคนที่มีกลุ่มโครงงานเท่านั้น)
            if (Schema::hasTable('student')) {
                foreach ($students as $s) {
                    $studentId = trim($s['student_id'] ?? '');
                    $name      = trim($s['name'] ?? '');

                    // ข้ามคนไม่มีโครงงาน (ไม่บันทึกลงระบบ)
                    if (empty($studentId) || !isset($studentIdsInProjects[$studentId]) || ($s['status_student'] ?? '') === 'no_project') {
                        continue;
                    }

                    $statusStudent = (!empty($s['status_student']) && $s['status_student'] !== 'no_project') ? $s['status_student'] : 'doing';

                    // กำหนดอีเมลเริ่มต้น: หากเป็นรหัสเฉพาะ 6604101356 หรือ 6604101349 ให้สร้าง MJU{student_id}@mju.ac.th อัตโนมัติหากในไฟล์ไม่มีอีเมล
                    $studentEmail = !empty($s['email']) ? trim($s['email']) : null;
                    if (empty($studentEmail) && in_array($studentId, ['6604101356', '6604101349'])) {
                        $studentEmail = 'MJU' . $studentId . '@mju.ac.th';
                    }

                    $exists = Studentmodel::where('student_id', $studentId)
                        ->first();

                    if ($exists) {
                        // มีบัญชีอยู่แล้ว: อัปเดตข้อมูลส่วนตัวล่าสุด และปรับสถานะนักศึกษาตามโครงงานปีใหม่
                        $updateData = [];
                        if (!empty($name)) $updateData['name'] = $name;
                        if (!empty($studentEmail)) $updateData['email'] = $studentEmail;
                        if (!empty($s['phone'])) $updateData['phone'] = $s['phone'];
                        if (!empty($s['nickname']) && Schema::hasColumn('student', 'nickname')) {
                            $updateData['nickname'] = $s['nickname'];
                        }
                        if (!empty($s['remark']) && Schema::hasColumn('student', 'remark')) {
                            $updateData['remark'] = $s['remark'];
                        }
                        if (Schema::hasColumn('student', 'status_student')) {
                            $updateData['status_student'] = $statusStudent;
                        }
                        // [ชั่วคราวสำหรับทดสอบระบบ] ปิดการล็อกรหัสผ่านสุ่มตอนอัปเดตนักศึกษาเดิมไว้ก่อน (เปิดใช้คืนเมื่อขึ้นระบบจริง)
                        // if ($exists->real_pass === $studentId) {
                        //     $updateData['password']  = Hash::make(Str::random(40));
                        //     $updateData['real_pass'] = null;
                        // }

                        if (!empty($updateData)) {
                            $exists->update($updateData);
                        }
                        $result['students_updated']++;
                        continue;
                    }

                    // [ชั่วคราวสำหรับทดสอบระบบ] ใช้รหัสนักศึกษาเป็นรหัสผ่านเริ่มต้นก่อน เพื่อให้ล็อกอินเทสได้ทันที
                    // เมื่อใช้งานจริง ให้สลับคอมเมนต์กลับไปใช้ Hash::make(Str::random(40)) ด้านล่างแทน
                    $insertStudent = [
                        'student_id' => $studentId,
                        'password'   => Hash::make($studentId),
                        // 'password'   => Hash::make(Str::random(40)),
                        'real_pass'  => null,
                        'status'     => 1,
                        'name'       => $name,
                        'email'      => $studentEmail,
                        'phone'      => $s['phone'] ?? null,
                    ];

                    if (Schema::hasColumn('student', 'status_student')) {
                        $insertStudent['status_student'] = $statusStudent;
                    }

                    if (Schema::hasColumn('student', 'remark')) {
                        $insertStudent['remark'] = $s['remark'] ?? null;
                    }

                    if (Schema::hasColumn('student', 'nickname')) {
                        $insertStudent['nickname'] = $s['nickname'] ?? null;
                    }

                    Studentmodel::create($insertStudent);
                    $result['students_created']++;
                }
            }

            // ข) สร้างข้อมูลกลุ่มโครงงานลงตาราง projects และผูก project_members
            if (Schema::hasTable('projects')) {
                $sentInvitationSids = [];
                foreach ($projects as $p) {
                    $studentIds = $p['student_ids'] ?? [];

                    $projectInsertData = [
                        'type'         => $p['type'] ?? 'project',
                        'title_th'     => $p['title_th'] ?? null,
                        'title_en'     => $p['title_en'] ?? null,
                        'company_name' => $p['company_name'] ?? null,
                        'remark'       => $p['remark'] ?? null,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ];

                    // รองรับ status_project หรือ status
                    if (Schema::hasColumn('projects', 'status_project')) {
                        $projectInsertData['status_project'] = 'wait';
                    } elseif (Schema::hasColumn('projects', 'status')) {
                        $projectInsertData['status'] = 'wait';
                    }

                    // รองรับ project_year หรือ academic_year
                    if (Schema::hasColumn('projects', 'project_year')) {
                        $projectInsertData['project_year'] = $projectYear;
                    } elseif (Schema::hasColumn('projects', 'academic_year')) {
                        $projectInsertData['academic_year'] = $projectYear;
                    }

                    // อาจารย์ที่ปรึกษา (อิงตาม admins.id เฉพาะ role teacher)
                    if (Schema::hasColumn('projects', 'advisor_president_id')) {
                        $projectInsertData['advisor_president_id'] = $p['advisor_president_id'] ?? $this->findAdminIdByName($p['advisor_president'] ?? null, ['teacher']);
                    }
                    if (Schema::hasColumn('projects', 'advisor_committee_1_id')) {
                        $projectInsertData['advisor_committee_1_id'] = $p['advisor_committee_1_id'] ?? $this->findAdminIdByName($p['advisor_committee_1'] ?? null, ['teacher']);
                    }
                    if (Schema::hasColumn('projects', 'advisor_committee_2_id')) {
                        $projectInsertData['advisor_committee_2_id'] = $p['advisor_committee_2_id'] ?? $this->findAdminIdByName($p['advisor_committee_2'] ?? null, ['teacher']);
                    }
                    if (Schema::hasColumn('projects', 'advisor_special')) {
                        $projectInsertData['advisor_special'] = $p['advisor_special_id'] ?? $this->findAdminIdByName($p['advisor_special'] ?? null, ['teacher', 'officer']);
                    }

                    $projectId = DB::table('projects')->insertGetId($projectInsertData);
                    $result['projects_created']++;

                    // บันทึกรายชื่อที่ปรึกษาพิเศษลงตาราง project_special_advisors (รองรับทั้งอาจารย์, เจ้าหน้าที่, และบุคคลภายนอก)
                    if (Schema::hasTable('project_special_advisors')) {
                        $specialAdvisorsList = $p['special_advisors'] ?? [];
                        if (empty($specialAdvisorsList) && !empty($p['advisor_special'])) {
                            $specialAdvisorsList = $this->parseSpecialAdvisors($p['advisor_special']);
                        }

                        foreach ($specialAdvisorsList as $sa) {
                            $saName = trim($sa['name'] ?? '');
                            if (empty($saName) || $saName === '-' || $saName === 'ไม่มี') continue;

                            DB::table('project_special_advisors')->insert([
                                'project_id' => $projectId,
                                'admin_id'   => !empty($sa['admin_id']) ? $sa['admin_id'] : null,
                                'name'       => $saName,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    // ผูกสมาชิกกลุ่มลง project_members
                    if (Schema::hasTable('project_members')) {
                        foreach ($studentIds as $sid) {
                            $sid = trim($sid);
                            if (empty($sid)) continue;

                            // จัดการโครงงานเดิมของนักศึกษา:
                            // 1) ถ้าโครงงานเดิมยังค้างอยู่ (wait, waiting_exam_*, passed_50) -> ปรับเป็น cancel + ย้ายชื่อเข้า former_members และปลดจากกลุ่มเดิม
                            // 2) ถ้าโครงงานเดิมเป็น cancel อยู่แล้ว -> ย้ายชื่อเข้า former_members และปลดจากกลุ่มเดิม (ไม่นับว่ายกเลิกซ้ำ)
                            // 3) ถ้าโครงงานเดิมเป็น success / publish (ผ่านสมบูรณ์แล้ว) -> คงกลุ่มเดิมและรายชื่อไว้เหมือนเดิม ไม่แตะต้อง
                            if (Schema::hasTable('projects')) {
                                $oldProjects = DB::table('project_members')
                                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                                    ->where('project_members.student_id', $sid)
                                    ->where('projects.id', '!=', $projectId)
                                    ->select('projects.id', 'projects.status_project', 'projects.former_members')
                                    ->get();

                                $stuNameForFormer = Schema::hasTable('student')
                                    ? (DB::table('student')->where('student_id', $sid)->value('name') ?? $sid)
                                    : $sid;
                                $hasFormerCol = Schema::hasColumn('projects', 'former_members');

                                foreach ($oldProjects as $oldProj) {
                                    $oldStatus = $oldProj->status_project ?? 'wait';
                                    if (in_array($oldStatus, ['success', 'publish'], true)) {
                                        continue;
                                    }

                                    $oldUpdate = ['updated_at' => now()];
                                    if (in_array($oldStatus, ['wait', 'waiting_exam_50', 'passed_50', 'waiting_exam_100'], true)) {
                                        $oldUpdate['status_project'] = 'cancel';
                                        $result['old_projects_cancelled'] = ($result['old_projects_cancelled'] ?? 0) + 1;
                                    }

                                    if ($hasFormerCol) {
                                        $formerList = !empty($oldProj->former_members) ? json_decode($oldProj->former_members, true) : [];
                                        if (!is_array($formerList)) {
                                            $formerList = [];
                                        }
                                        $formerList = array_values(array_filter($formerList, fn($item) => (string)($item['student_id'] ?? '') !== (string)$sid));
                                        $formerList[] = [
                                            'student_id' => (string) $sid,
                                            'name'       => (string) $stuNameForFormer,
                                            'removed_at' => now()->format('Y-m-d H:i:s'),
                                        ];
                                        $oldUpdate['former_members'] = json_encode($formerList, JSON_UNESCAPED_UNICODE);
                                    }

                                    DB::table('projects')->where('id', $oldProj->id)->update($oldUpdate);
                                    DB::table('project_members')
                                        ->where('project_id', $oldProj->id)
                                        ->where('student_id', $sid)
                                        ->delete();
                                }
                            }

                            DB::table('project_members')->updateOrInsert(
                                ['project_id' => $projectId, 'student_id' => $sid],
                                ['joined_at'  => now()]
                            );
                            $result['members_linked']++;

                            // [บล็อก: เก็บคิวนักศึกษาเพื่อส่งอีเมลตั้งรหัสผ่านหลังตอบกลับ HTTP Response ทันที (กดแล้วเข้าเลย ไม่ต้องรอ SMTP)]
                            if (!in_array($sid, $sentInvitationSids)) {
                                $stObj = Studentmodel::where('student_id', $sid)->first();
                                if ($stObj && !empty($stObj->email)) {
                                    $pendingInvitationItems[] = [
                                        'student' => $stObj,
                                        'title'   => $p['title_th'] ?? null,
                                    ];
                                    $sentInvitationSids[] = $sid;
                                    $result['invitations_sent'] = ($result['invitations_sent'] ?? 0) + 1;
                                }
                            }
                        }
                    }
                }
            }

            $msgParts = [];
            if ($result['students_created'] > 0) {
                $msgParts[] = "สร้างบัญชีนักศึกษาใหม่ {$result['students_created']} คน";
            }
            if ($result['students_updated'] > 0) {
                $msgParts[] = "อัปเดตข้อมูลนักศึกษาเดิม {$result['students_updated']} คน";
            }
            if ($result['projects_created'] > 0) {
                $msgParts[] = "สร้างกลุ่มโครงงาน {$result['projects_created']} กลุ่ม";
            }
            if (!empty($result['old_projects_cancelled'])) {
                $msgParts[] = "ปรับยกเลิกโครงงานเดิมที่ค้างอยู่ {$result['old_projects_cancelled']} โครงงาน";
            }
            if (!empty($result['invitations_sent'])) {
                $msgParts[] = "ส่งอีเมลแจ้งเตือนตั้งรหัสผ่าน {$result['invitations_sent']} คน";
            }
            $finalMessage = "นำเข้าข้อมูลสำเร็จ! " . implode(', ', $msgParts);

            DB::commit();
            Log::info("CSV Import committed: {$finalMessage}");

            // [บล็อก Log: บันทึกประวัติแอดมินนำเข้าข้อมูลจากไฟล์ CSV]
            try {
                $adminName = session('name') ?? 'ผู้ดูแลระบบ';
                \App\Models\SystemLogmodel::record(
                    'project_manage',
                    "แอดมิน ({$adminName}) {$finalMessage}",
                    session('id'),
                    'admin',
                    $adminName
                );
            } catch (\Throwable $logEx) {
                Log::warning('SystemLog storeImportData failed: ' . $logEx->getMessage());
            }

            // ส่งอีเมลแจ้งเตือนตั้งรหัสผ่านในเบื้องหลังหลังส่ง Response กลับหน้าเว็บแล้ว
            if (!empty($pendingInvitationItems)) {
                app()->terminating(function () use ($pendingInvitationItems) {
                    @set_time_limit(0);
                    foreach ($pendingInvitationItems as $item) {
                        try {
                            $this->sendSetPasswordNotification($item['student'], $item['title']);
                        } catch (\Throwable $mailEx) {
                            Log::warning('Deferred CSV invitation mail failed: ' . $mailEx->getMessage());
                        }
                    }
                });
            }

            session()->flash('result', 'addinfo');
            session()->flash('message', $finalMessage);

            return response()->json([
                'status'  => 'success',
                'message' => $finalMessage,
                'data'    => $result,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('CSV Store Import Error: ' . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * คอร์ฟังก์ชันอ่านและแกะข้อมูลจากไฟล์ CSV (Private Helper)
     */
    private function extractDataFromCsv($filePath, $projectYear)
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \Exception('ไม่สามารถเปิดไฟล์ CSV ได้');
        }

        // 1. ตรวจสอบและแปลงรหัสภาษาไทย (TIS-620 / Windows-874 -> UTF-8)
        if (!mb_check_encoding($content, 'UTF-8')) {
            $converted = @iconv('TIS-620', 'UTF-8//IGNORE', $content);
            if (!$converted || strlen($converted) < 10) {
                $converted = @iconv('WINDOWS-874', 'UTF-8//IGNORE', $content);
            }
            if ($converted && strlen($converted) >= 10) {
                $content = $converted;
            }
        }

        // ตัด BOM ถ้ามี
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // ตรวจจับปีการศึกษาอัตโนมัติจากเนื้อหาไฟล์ CSV
        $detectedYear = $this->detectAcademicYearFromContent($content, $projectYear);

        // 2. แยกแถวโดยคำนึงถึง multi-line ภายในเครื่องหมายคำพูด (RFC 4180)
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $allRows = [];
        while (($row = fgetcsv($stream, 0, ',')) !== false) {
            // ทำความสะอาดช่องว่างรอบด้าน
            $cleanRow = array_map(function ($val) {
                return trim(preg_replace('/\s+/u', ' ', $val ?? ''));
            }, $row);
            $allRows[] = $cleanRow;
        }
        fclose($stream);

        $columnMap = null;
        $currentType = 'project';
        $projects = [];
        $currentProject = null;
        $students = [];
        $studentsWithoutProject = [];

        foreach ($allRows as $row) {
            // หยุดการอ่านถ้าเจอตารางสรุปภาระงานอาจารย์ท้ายไฟล์
            $firstFewCells = implode(' ', array_slice($row, 0, 5));
            if (mb_strpos($firstFewCells, 'ลำดับอาจารย์') !== false || 
                mb_strpos($firstFewCells, 'ภาระงาน') !== false) {
                break;
            }

            // ตรวจจับประเภทวิชา (498 โครงงาน หรือ 497 สหกิจ)
            $sectionType = $this->detectSectionType($row);
            if ($sectionType !== false) {
                if ($currentProject !== null) {
                    $projects[] = $currentProject;
                    $currentProject = null;
                }
                $currentType = $sectionType;
                continue;
            }

            // ตรวจจับหัวตารางอัตโนมัติ
            if ($this->isHeaderRow($row)) {
                $columnMap = $this->autoDetectColumns($row);
                if ($currentProject !== null) {
                    $projects[] = $currentProject;
                    $currentProject = null;
                }
                continue;
            }

            if ($columnMap === null) {
                continue;
            }

            $projectNo      = $this->getCellValue($row, $columnMap, 'project_no');
            $studentId      = $this->getCellValue($row, $columnMap, 'student_id');
            $name           = $this->getCellValue($row, $columnMap, 'name');
            $nickname       = $this->getCellValue($row, $columnMap, 'nickname');
            $titleTh        = $this->getCellValue($row, $columnMap, 'title_th');
            $titleEn        = $this->getCellValue($row, $columnMap, 'title_en');
            $advisor1       = $this->getCellValue($row, $columnMap, 'advisor1');
            $advisor2       = $this->getCellValue($row, $columnMap, 'advisor2');
            $advisor3       = $this->getCellValue($row, $columnMap, 'advisor3');
            $advisorSpecial = $this->getCellValue($row, $columnMap, 'advisor_special');
            $company        = $this->getCellValue($row, $columnMap, 'company_name');
            $remark         = $this->getCellValue($row, $columnMap, 'remark');

            // ตรวจสอบรหัสนักศึกษา: ข้ามเฉพาะแถวที่ว่างเปล่าจริงๆ หากมีข้อมูลอื่น (เช่น ชื่อ, เลขกลุ่ม, ชื่อโครงงาน หรือรหัสไม่ครบ 10 หลัก)
            // ให้เก็บส่งไปหน้าพรีวิวเพื่อให้ระบบตรวจจับในแท็บ "ข้อมูลสูญหาย / ห้ามนำเข้า" แทนการทิ้งเงียบๆ
            $isValidSid = $this->isStudentId($studentId);
            if (!$isValidSid) {
                $hasAnyData = (!empty($studentId) || !empty($name) || !empty($titleTh) || !empty($titleEn) || ($projectNo !== '' && is_numeric($projectNo)));
                if (!$hasAnyData) {
                    continue;
                }
            }

            // ตรวจสอบว่ามีข้อมูลโครงงานระบุไว้หรือไม่
            $hasProjectInfo = (!empty($titleTh) || !empty($titleEn) || !empty($advisor1) || !empty($advisor2) || !empty($company));

            // ตรวจสอบสถานะการมีอยู่ในฐานข้อมูล (query เฉพาะรหัส 10 หลักที่ถูกต้อง)
            $existsInDb = ($isValidSid && Schema::hasTable('student'))
                ? DB::table('student')->where('student_id', $studentId)->exists()
                : false;

            if ($projectNo !== '' && is_numeric($projectNo)) {
                // กลุ่มโครงงานใหม่
                if ($currentProject !== null) {
                    $projects[] = $currentProject;
                }

                $presId          = $this->findAdminIdByName($advisor1, ['teacher']);
                $com1Id          = $this->findAdminIdByName($advisor2, ['teacher']);
                $com2Id          = $this->findAdminIdByName($advisor3, ['teacher']);
                $specialAdvisors = $this->parseSpecialAdvisors($advisorSpecial);
                $specId          = !empty($specialAdvisors[0]['admin_id']) ? $specialAdvisors[0]['admin_id'] : null;

                $currentProject = [
                    'project_no'             => $projectNo,
                    'type'                   => $currentType,
                    'project_year'           => $detectedYear,
                    'title_th'               => $titleTh,
                    'title_en'               => $titleEn,
                    'advisor_president'      => $advisor1,
                    'advisor_president_id'   => $presId,
                    'advisor_committee_1'    => $advisor2,
                    'advisor_committee_1_id' => $com1Id,
                    'advisor_committee_2'    => $advisor3,
                    'advisor_committee_2_id' => $com2Id,
                    'advisor_special'        => $advisorSpecial,
                    'advisor_special_id'     => $specId,
                    'special_advisors'       => $specialAdvisors,
                    'company_name'           => $company,
                    'remark'                 => $remark,
                    'student_ids'            => [$studentId],
                    'members'                => [[
                        'student_id' => $studentId,
                        'name'       => $name,
                        'nickname'   => $nickname,
                    ]],
                ];

                $students[] = [
                    'student_id'     => $studentId,
                    'name'           => $name,
                    'nickname'       => $nickname,
                    'type'           => $currentType,
                    'project_no'     => $projectNo,
                    'status_student' => 'doing',
                    'remark'         => $remark,
                    'exists_in_db'   => $existsInDb,
                ];
            } elseif ($currentProject !== null && ($hasProjectInfo || (!$isValidSid && (!empty($name) || !empty($studentId))))) {
                // สมาชิกคนที่ 2, 3 ของกลุ่มเดิม (รวมกรณีรหัสนักศึกษาหาย/ไม่ครบ 10 หลัก เพื่อให้ตรวจจับเป็นข้อผิดพลาดได้)
                $currentProject['student_ids'][] = $studentId;
                $currentProject['members'][] = [
                    'student_id' => $studentId,
                    'name'       => $name,
                    'nickname'   => $nickname,
                ];

                if (empty($currentProject['title_th']) && !empty($titleTh)) {
                    $currentProject['title_th'] = $titleTh;
                }
                if (empty($currentProject['title_en']) && !empty($titleEn)) {
                    $currentProject['title_en'] = $titleEn;
                }

                $students[] = [
                    'student_id'     => $studentId,
                    'name'           => $name,
                    'nickname'       => $nickname,
                    'type'           => $currentType,
                    'project_no'     => $currentProject['project_no'],
                    'status_student' => 'doing',
                    'remark'         => $remark,
                    'exists_in_db'   => $existsInDb,
                ];
            } else {
                // นักศึกษาที่ยังไม่มีกลุ่มโครงงาน (ยกเว้นกรณีรหัสไม่ถูกต้อง/สูญหาย ให้ส่งเข้า $students[] เพื่อบล็อกการนำเข้า)
                if ($currentProject !== null && !$hasProjectInfo && $projectNo === '') {
                    $projects[] = $currentProject;
                    $currentProject = null;
                }

                if (!$isValidSid) {
                    $students[] = [
                        'student_id'     => $studentId,
                        'name'           => $name,
                        'nickname'       => $nickname,
                        'type'           => $currentType,
                        'project_no'     => $projectNo,
                        'status_student' => 'doing',
                        'remark'         => $remark,
                        'exists_in_db'   => false,
                    ];
                } else {
                    $noProjItem = [
                        'student_id'     => $studentId,
                        'name'           => $name,
                        'nickname'       => $nickname,
                        'type'           => $currentType,
                        'status_student' => 'no_project',
                        'remark'         => $remark,
                        'exists_in_db'   => $existsInDb,
                    ];
                    $studentsWithoutProject[] = $noProjItem;
                    // ไม่เพิ่มลงใน $students เพื่อให้ไม่ถูกนำเข้าสู่ระบบ
                }
            }
        }

        if ($currentProject !== null) {
            $projects[] = $currentProject;
        }

        $project498Count = 0;
        $coop497Count = 0;
        foreach ($projects as $p) {
            if (($p['type'] ?? '') === 'coop') {
                $coop497Count++;
            } else {
                $project498Count++;
            }
        }

        return [
            'summary' => [
                'total_students'                 => count($students),
                'total_projects'                 => count($projects),
                'students_with_project_count'    => count($students) - count($studentsWithoutProject),
                'students_without_project_count' => count($studentsWithoutProject),
                'project_498_count'              => $project498Count,
                'coop_497_count'                 => $coop497Count,
            ],
            'detected_year'            => $detectedYear,
            'projects'                 => $projects,
            'students'                 => array_values($students),
            'students_without_project' => $studentsWithoutProject,
        ];
    }

    /**
     * ตรวจจับปีการศึกษาอัตโนมัติจากเนื้อหาไฟล์ CSV อย่างยืดหยุ่นและครอบคลุม
     * รองรับทั้ง พ.ศ. (เช่น 2567, 2600, 3000+), ค.ศ. (เช่น 2024, 2026 -> แปลงเป็น พ.ศ.)
     */
    private function detectAcademicYearFromContent($content, $fallbackYear = null)
    {
        // 1. ถ้ามีปี fallback ส่งเข้ามา (เช่น เลือกจากหน้าฟอร์ม)
        if (!empty($fallbackYear) && is_numeric($fallbackYear)) {
            $year = intval($fallbackYear);
            // ถ้าเป็น ค.ศ. (2000-2400) ให้แปลงเป็น พ.ศ.
            return ($year >= 2000 && $year < 2400) ? $year + 543 : $year;
        }

        // 2. ค้นหาคำระบุปี: "ปีการศึกษา", "พ.ศ.", "ปี", "Academic Year", "Year" ตามด้วยตัวเลข 4 หลัก (2000 - 3999)
        if (preg_match('/(?:ปีการศึกษา|พ\.?ศ\.?|ปี|academic\s*year|year)\s*[:=\-]?\s*([2-3]\d{3})/iu', $content, $matches)) {
            $foundYear = intval($matches[1]);
            // หากเป็น ค.ศ. สากล (เช่น 2024, 2026) แปลงเป็น พ.ศ. (+543)
            return ($foundYear >= 2000 && $foundYear < 2400) ? $foundYear + 543 : $foundYear;
        }

        // 3. ค้นหา ค.ศ. เจาะจง: เช่น "ค.ศ. 2026" หรือ "A.D. 2026"
        if (preg_match('/(?:ค\.?ศ\.?|ad|ce)\s*[:=\-]?\s*(20\d{2}|2[1-9]\d{2})/iu', $content, $matches)) {
            return intval($matches[1]) + 543;
        }

        // 4. สแกนหาตัวเลข พ.ศ. 4 หลัก (2500 - 3999) ลอยๆ ในช่วง 1,500 ตัวอักษรแรกของไฟล์
        if (preg_match('/\b(2[5-9]\d{2}|[3-9]\d{3})\b/', substr($content, 0, 1500), $matches)) {
            return intval($matches[1]);
        }

        // 5. หากตรวจไม่พบอะไรเลย ให้สำรองใช้ปี พ.ศ. ปัจจุบันของระบบ
        return intval(date('Y') + 543);
    }

    /**
     * ดึงค่าจาก Cell ตามคอลัมน์ใน Map
     */
    private function getCellValue($row, $map, $key)
    {
        return isset($map[$key]) && $map[$key] !== null ? trim($row[$map[$key]] ?? '') : '';
    }

    /**
     * [บล็อก: ฟังก์ชันสร้างโทเค็นและส่งอีเมลแจ้งเตือนให้นักศึกษาตั้งรหัสผ่านด้วยตนเอง]
     * ก่อนหน้า: มีการเพิ่มข้อมูลนักศึกษา (ทั้งจาก CSV, กรอกรายคน หรือดึงเข้ากลุ่มใหม่)
     * การทำงาน: สร้าง Token 64 หลัก (ขึ้นต้นด้วย setup_) ใน password_reset_tokens (อายุ 30 วัน / 1 เดือน) และส่งอีเมลพร้อมลิงก์ตั้งรหัสผ่าน
     * ถัดไป: นักศึกษาได้รับอีเมลและคลิกลิงก์เพื่อกำหนดรหัสผ่านเข้าสู่ระบบ
     */
    private function sendSetPasswordNotification($student, $projectTitle = null)
    {
        $recipientEmail = is_object($student) ? ($student->email ?? null) : null;
        $studentId      = is_object($student) ? ($student->student_id ?? null) : null;
        $studentName    = is_object($student) ? ($student->name ?? 'นักศึกษา') : 'นักศึกษา';
        $studentDbId    = is_object($student) ? ($student->id ?? null) : null;

        // ส่งแจ้งเตือนต้อนรับเข้ากล่องข้อความบนเว็บให้นักศึกษาใหม่ทันที (แม้ไม่มีอีเมลก็ยังเห็นในระบบ)
        if (!empty($studentDbId) && Schema::hasTable('boxnotifications')) {
            try {
                $projId = !empty($studentId)
                    ? DB::table('project_members')->where('student_id', $studentId)->value('project_id')
                    : null;
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $studentDbId,
                    'student',
                    $projId,
                    'student_welcome',
                    "ยินดีต้อนรับ {$studentName} เข้าสู่ระบบ CS-DocProject",
                    $projectTitle ?: 'บัญชีนักศึกษาและโครงงานพร้อมใช้งานแล้ว',
                    url('/student'),
                    'ระบบจัดการโครงงาน'
                );
            } catch (\Throwable $e) {
                Log::warning("Failed to send welcome in-app notification to student {$studentId}: " . $e->getMessage());
            }
        }

        if (empty($recipientEmail)) {
            return false;
        }

        try {
            if (!Schema::hasTable('password_reset_tokens')) {
                Schema::create('password_reset_tokens', function (Blueprint $table) {
                    $table->string('email')->primary();
                    $table->string('token');
                    $table->timestamp('created_at')->nullable();
                });
            }

            $token = 'setup_' . Str::random(58);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $recipientEmail],
                ['token' => $token, 'created_at' => now()]
            );

            $setUrl = url('/reset-password/' . $token . '?email=' . urlencode($recipientEmail));

            Mail::send('theme.massage_send_mail', [
                'mailType'     => 'new_student_set_password',
                'studentName'  => $studentName,
                'studentId'    => $studentId,
                'projectTitle' => $projectTitle,
                'targetUrl'    => $setUrl,
            ], function ($message) use ($recipientEmail, $studentName) {
                $message->to($recipientEmail)
                        ->subject('ยินดีต้อนรับสู่ระบบ CS-DocProject — กรุณาตั้งรหัสผ่านเข้าสู่ระบบ');
            });

            Log::info("Sent set password invitation email to student: {$recipientEmail} ({$studentId})");
            return true;
        } catch (\Throwable $e) {
            Log::error("Failed to send set password invitation email to student {$studentId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * [บล็อก: ตรวจสอบและเพิ่มคอลัมน์ former_members ในตาราง projects หากยังไม่มี]
     * ก่อนหน้า: มีการลบ/ปลดสมาชิกออกจากกลุ่มโครงงาน
     * การทำงาน: สร้างคอลัมน์ former_members (TEXT NULL) เพื่อเก็บประวัติ JSON อดีตสมาชิกโดยไม่กระทบตาราง project_members
     * ถัดไป: บันทึกรายชื่ออดีตสมาชิกได้อย่างปลอดภัย
     */
    private function ensureFormerMembersColumn(): void
    {
        if (Schema::hasTable('projects') && !Schema::hasColumn('projects', 'former_members')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->text('former_members')->nullable();
            });
        }
    }

    /**
     * ค้นหา ID อาจารย์/เจ้าหน้าที่จากตาราง admins โดยเทียบชื่อ (รองรับการกรอง role)
     */
    private function findAdminIdByName($name, $allowedRoles = null)
    {
        if (empty($name) || !Schema::hasTable('admins')) {
            return null;
        }

        $cleanName = trim(preg_replace('/\s+/u', ' ', $name));
        if (empty($cleanName)) return null;

        $query = DB::table('admins')->where('status', '1');
        if (!empty($allowedRoles)) {
            $query->whereIn('role', (array)$allowedRoles);
        }

        // 1. ค้นหาแบบชื่อตรงกันเป๊ะ 100%
        $admin = (clone $query)->where('name', $cleanName)->first();
        if ($admin) return $admin->id;

        // 2. ค้นหาแบบ LIKE หากมีช่องว่างเล็กน้อย
        $admin = (clone $query)->where('name', 'like', '%' . $cleanName . '%')->first();
        if ($admin) return $admin->id;

        // 3. ค้นหาแบบตัดคำนำหน้าออก เทียบสองทิศทาง (ป้องกันกรณีใน DB มีแค่ชื่อหรือยศต่างกัน)
        $stripPrefix = function ($str) {
            return trim(preg_replace('/^(ผศ\.ดร\.|รศ\.ดร\.|ศ\.ดร\.|ผศ\.|รศ\.|ศ\.|ดร\.|อ\.|อาจารย์|นาย|นาง|นางสาว|น\.ส\.)\s*/u', '', $str));
        };
        $cleanNoPrefix = $stripPrefix($cleanName);
        if (mb_strlen($cleanNoPrefix) >= 3) {
            $admins = (clone $query)->get();
            foreach ($admins as $adm) {
                $admNoPrefix = $stripPrefix($adm->name);
                if ($admNoPrefix === $cleanNoPrefix 
                    || mb_strpos($adm->name, $cleanNoPrefix) !== false 
                    || mb_strpos($cleanNoPrefix, $admNoPrefix) !== false) {
                    return $adm->id;
                }
            }
        }

        return null;
    }

    /**
     * แยกและจัดกลุ่มรายชื่อที่ปรึกษาพิเศษ (รองรับหลายคน, ตัดคำ 2 ชั้น, และจัดกลุ่ม อาจารย์/เจ้าหน้าที่/บุคคลภายนอก)
     */
    private function parseSpecialAdvisors($rawText)
    {
        if (empty($rawText)) {
            return [];
        }

        // ชั้นที่ 1: แยกด้วยเครื่องหมายขึ้นบรรทัดใหม่, comma, semicolon, slash
        $firstPass = preg_split('/[\r\n,;\/]+/u', $rawText, -1, PREG_SPLIT_NO_EMPTY);
        $names = [];

        // ชั้นที่ 2: แยกด้วยคำนำหน้าชื่อไทย กรณีมีหลายคนติดกันในบรรทัดเดียว
        $prefixPattern = '/(?<=\S)\s+(?=(นาย|นาง|นางสาว|น\.ส\.|อ\.|อาจารย์|ดร\.|ผศ\.|รศ\.|ศ\.))/u';
        foreach ($firstPass as $chunk) {
            $chunk = trim($chunk);
            if (empty($chunk) || $chunk === '-' || $chunk === 'ไม่มี') continue;

            $subChunks = preg_split($prefixPattern, $chunk, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($subChunks as $sub) {
                $sub = trim(preg_replace('/\s+/u', ' ', $sub));
                if (!empty($sub) && $sub !== '-' && $sub !== 'ไม่มี') {
                    $names[] = $sub;
                }
            }
        }

        $names = array_values(array_unique($names));
        $result = [];

        // ดึงรายชื่ออาจารย์และเจ้าหน้าที่มาเทียบ (เฉพาะ role teacher และ officer)
        $allowedAdmins = Schema::hasTable('admins')
            ? DB::table('admins')
                ->where('status', '1')
                ->whereIn('role', ['teacher', 'officer'])
                ->get()
            : collect([]);

        foreach ($names as $nameItem) {
            $matchedAdmin = null;

            // เทียบชื่อ 100%
            $matchedAdmin = $allowedAdmins->first(function ($adm) use ($nameItem) {
                return trim($adm->name) === $nameItem;
            });

            // เทียบแบบตัดคำนำหน้าออก
            if (!$matchedAdmin) {
                $stripPrefix = function ($str) {
                    return trim(preg_replace('/^(ผศ\.ดร\.|รศ\.ดร\.|ศ\.ดร\.|ผศ\.|รศ\.|ศ\.|ดร\.|อ\.|อาจารย์|นาย|นาง|นางสาว|น\.ส\.)\s*/u', '', $str));
                };
                $cleanNoPrefix = $stripPrefix($nameItem);

                if (mb_strlen($cleanNoPrefix) >= 3) {
                    $matchedAdmin = $allowedAdmins->first(function ($adm) use ($cleanNoPrefix, $stripPrefix) {
                        $adminNoPrefix = $stripPrefix($adm->name);
                        return $adminNoPrefix === $cleanNoPrefix 
                            || mb_strpos($adm->name, $cleanNoPrefix) !== false 
                            || mb_strpos($cleanNoPrefix, $adminNoPrefix) !== false;
                    });
                }
            }

            if ($matchedAdmin) {
                $result[] = [
                    'admin_id'    => $matchedAdmin->id,
                    'name'        => $nameItem, // คงชื่อเดิมจากไฟล์ CSV ไว้เหมือน advisor_president, advisor_committee_1, advisor_committee_2
                    'role'        => $matchedAdmin->role, // 'teacher' หรือ 'officer'
                    'is_external' => false,
                ];
            } else {
                $result[] = [
                    'admin_id'    => null,
                    'name'        => $nameItem,
                    'role'        => 'external', // บุคคลภายนอก
                    'is_external' => true,
                ];
            }
        }

        return $result;
    }

    /**
     * ตรวจจับตำแหน่งคอลัมน์อัตโนมัติจากคำสำคัญในหัวตาราง
     */
    private function autoDetectColumns($headerRow)
    {
        $map = [
            'project_no'      => null,
            'student_id'      => null,
            'name'            => null,
            'nickname'        => null,
            'title_th'        => null,
            'title_en'        => null,
            'advisor1'        => null,
            'advisor2'        => null,
            'advisor3'        => null,
            'advisor_special' => null,
            'company_name'    => null,
            'remark'          => null,
        ];

        $keywords = [
            'project_no'      => ['ลำดับโครงงาน', 'ลำดับโครง', 'ลำดับ'],
            'student_id'      => ['รหัสนักศึกษา', 'รหัส'],
            'name'            => ['ชื่อ-สกุล', 'ชื่อ-นามสกุล', 'ชื่อสกุล'],
            'nickname'        => ['ชื่อเล่น', 'ชื่อเล่น(ถ้ามี)', 'nickname'],
            'title_th'        => ['ภาษาไทย', '(ไทย)', 'โครงงาน(ไทย)'],
            'title_en'        => ['ภาษาอังกฤษ', '(อังกฤษ)', 'english'],
            'advisor_special' => ['ที่ปรึกษาพิเศษ', 'พิเศษ'],
            'advisor1'        => ['ประธาน'],
            'advisor2'        => ['กรรมการ'],
            'company_name'    => ['สถานที่ฝึก', 'สหกิจศึกษา', 'บริษัท'],
            'remark'          => ['หมายเหตุ', 'remark'],
        ];

        foreach ($headerRow as $index => $cellValue) {
            $cellClean = mb_strtolower(str_replace(["\r", "\n", " "], '', trim($cellValue)));
            if ($cellClean === '') continue;

            foreach ($keywords as $field => $kwList) {
                foreach ($kwList as $kw) {
                    $kwClean = mb_strtolower(str_replace(["\r", "\n", " "], '', $kw));
                    if (mb_strpos($cellClean, $kwClean) !== false) {
                        if ($field === 'advisor2' && $map['advisor2'] !== null && $map['advisor2'] !== $index) {
                            $map['advisor3'] = $index;
                        } else {
                            if ($map[$field] === null) {
                                $map[$field] = $index;
                            }
                        }
                        break 2;
                    }
                }
            }
        }

        return $map;
    }

    /**
     * ตรวจสอบว่าเป็นรหัสนักศึกษาจริงหรือไม่ (ตัวเลข 10 หลัก)
     */
    private function isStudentId($value)
    {
        $value = trim($value);
        return is_numeric($value) && strlen($value) === 10;
    }

    /**
     * ตรวจว่าเป็นแถวหัวตาราง (Header Row) หรือไม่
     */
    private function isHeaderRow($row)
    {
        $line = implode(' ', $row);
        return (mb_strpos($line, 'รหัสนักศึกษา') !== false || mb_strpos($line, 'รหัส') !== false);
    }

    /**
     * ตรวจประเภทส่วน (วิชา 497 สหกิจ หรือ วิชา 498 โครงงาน)
     */
    private function detectSectionType($row)
    {
        $line = mb_strtolower(implode(' ', $row));
        if (mb_strpos($line, 'วิชา') === false) return false;

        if (mb_strpos($line, 'สหกิจ') !== false || mb_strpos($line, '497') !== false) {
            return 'coop';
        }
        if (mb_strpos($line, '498') !== false || mb_strpos($line, 'เตรียมการสัมมนา') !== false || mb_strpos($line, 'การเรียนรู้อิสระ') !== false) {
            return 'project';
        }
        return false;
    }
}
