<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        // 2. ดึงเฉพาะโครงงานที่ยังไม่เสร็จ (Ongoing: status_project != 'completed' และ != 'cancel')
        //    และอาจารย์คนนี้มีบทบาทเป็น ประธานที่ปรึกษา หรือ กรรมการ 1 หรือ กรรมการ 2
        $projects = DB::table('projects')
            ->where(function ($q) use ($teacherId) {
                $q->where('advisor_president_id', $teacherId)
                  ->orWhere('advisor_committee_1_id', $teacherId)
                  ->orWhere('advisor_committee_2_id', $teacherId);
            })
            ->where('status_project', '!=', 'cancel')
            ->where('status_project', '!=', 'completed')
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 3. เตรียมตัวแปรสถิติและคิวเล่มที่นักศึกษาส่งตรวจ
        $presidentCount = 0;
        $committeeCount = 0;
        $pendingReviews = [];

        // รวบรวมรายชื่ออาจารย์ทั้งหมดในระบบเพื่อนำมาจับคู่ชื่อที่ปรึกษาในกลุ่มได้รวดเร็ว
        $allAdvisors = DB::table('admins')
            ->whereIn('role', ['teacher', 'admin'])
            ->pluck('name', 'id')
            ->toArray();

        foreach ($projects as $project) {
            // จำแนกบทบาทของอาจารย์ในโครงงานนี้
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
            $project->teacher_roles = $roles;

            // แนบชื่อประธานและกรรมการคนอื่นๆ
            $project->president_name = $allAdvisors[$project->advisor_president_id] ?? '-';
            $project->committee1_name = $allAdvisors[$project->advisor_committee_1_id] ?? '-';
            $project->committee2_name = $allAdvisors[$project->advisor_committee_2_id] ?? '-';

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

            // ดึงข้อมูลเอกสารเล่มโครงงานล่าสุด
            $project->document = DB::table('documents')
                ->where('project_id', $project->id)
                ->first();

            // หากสถานะเอกสารเป็น 'submitted' (นักศึกษากดส่งตรวจแล้ว) ให้เก็บเข้าคิวรอดำเนินการตรวจ
            if ($project->document && $project->document->status === 'submitted') {
                $pendingReviews[] = $project;
            }
        }

        return view('teacher.index', [
            'content'        => 'teacher.page_dashboard',
            'active_menu'    => 'dashboard',
            'teacher'        => $teacher,
            'projects'       => $projects,
            'presidentCount' => $presidentCount,
            'committeeCount' => $committeeCount,
            'totalOngoing'   => count($projects),
            'pendingReviews' => $pendingReviews,
        ]);
    }
}
