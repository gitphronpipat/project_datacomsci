<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\admin\Teacherandofficercontroller;
use App\Http\Controllers\admin\Studentandprojectcontroller;
use App\Http\Controllers\admin\Info_default_template_wordcontroller;
use App\Http\Controllers\admin\Default_template_wordcontroller;
use App\Http\Controllers\admin\Info_projectcontroller;
use App\Http\Controllers\admin\Collaboracontroller as AdminCollaboracontroller;
use App\Http\Controllers\admin\Logcontroller;
use App\Http\Controllers\officer\Dashboardcontroller as OfficerDashboardController;
use App\Http\Controllers\officer\Collaboracontroller as OfficerCollaboracontroller;
use App\Http\Controllers\officer\Projectarchivecontroller as OfficerProjectarchivecontroller;
use App\Http\Controllers\teacher\Dashboardcontroller as TeacherDashboardController;
use App\Http\Controllers\teacher\Collaboracontroller as TeacherCollaboracontroller;
use App\Http\Controllers\teacher\Projectarchivecontroller as TeacherProjectarchivecontroller;
use App\Http\Controllers\student\Dashboardcontroller as StudentDashboardController;
use App\Http\Controllers\student\Collaboracontroller;
use App\Http\Controllers\Authcontroller;
use App\Http\Controllers\Boxnotificationcontroller;
use App\Models\Authmodel;
use App\Models\admin\Studentmodel;
use Illuminate\Http\Request;

/**
 * Helper ตรวจสอบการยืนยันตัวตนฝั่ง Admin โดยเฉพาะ
 * ตรวจสอบผ่าน Session ที่มี role เป็น admin หรือ Auto-Login Cookie (admin_remember)
 */
if (!function_exists('authenticateAdminFromSessionOrCookie')) {
    function authenticateAdminFromSessionOrCookie(Request $request)
    {
        if (session('logged_in') && session('id') && session('role') === 'admin') {
            return true;
        }

        // ตรวจสอบคุกกี้จำการเข้าสู่ระบบฝั่ง Admin เท่านั้น
        if ($request->hasCookie('admin_remember')) {
            $user = Authmodel::find($request->cookie('admin_remember'));
            if ($user && ($user->status === '1' || $user->status === 1) && $user->role === 'admin') {
                session([
                    'logged_in'       => true,
                    'id'              => $user->id,
                    'user_id'         => $user->id,
                    'username'        => $user->username,
                    'name'            => $user->name,
                    'role'            => $user->role,
                    'email'           => $user->email,
                    'profile_picture' => $user->profile_picture,
                ]);
                return true;
            }
        }

        return false;
    }
}

/**
 * Helper ตรวจสอบการยืนยันตัวตนฝั่งอาจารย์และเจ้าหน้าที่ (Teacher & Officer)
 * ตรวจสอบผ่าน Session หรือ Auto-Login Cookie (users_remember) แยกเด็ดขาดจากฝั่ง Admin
 */
if (!function_exists('authenticateUserFromSessionOrCookie')) {
    function authenticateUserFromSessionOrCookie(Request $request)
    {
        if (session('logged_in') && session('id') && in_array(session('role'), ['teacher', 'officer', 'student'])) {
            return true;
        }

        // ตรวจสอบคุกกี้จำการเข้าสู่ระบบเฉพาะอาจารย์ เจ้าหน้าที่ และนักศึกษา
        if ($request->hasCookie('users_remember')) {
            $userId = $request->cookie('users_remember');
            // ค้นหาในบัญชีอาจารย์/เจ้าหน้าที่ก่อน
            $user = Authmodel::find($userId);
            if ($user && ($user->status === '1' || $user->status === 1) && in_array($user->role, ['teacher', 'officer'])) {
                session([
                    'logged_in'       => true,
                    'id'              => $user->id,
                    'user_id'         => $user->id,
                    'username'        => $user->username,
                    'name'            => $user->name,
                    'role'            => $user->role,
                    'officer_duty'    => $user->officer_duty ?? 'none',
                    'email'           => $user->email,
                    'phone'           => $user->phone ?? null,
                    'profile_picture' => $user->profile_picture,
                ]);
                return true;
            }

            // ถ้าไม่พบ ให้ค้นหาในตารางนักศึกษา
            $student = Studentmodel::find($userId);
            if ($student && ($student->status === '1' || $student->status === 1)) {
                session([
                    'logged_in'       => true,
                    'id'              => $student->id,
                    'user_id'         => $student->id,
                    'student_id'      => $student->student_id,
                    'username'        => $student->student_id,
                    'name'            => $student->name,
                    'role'            => 'student',
                    'email'           => $student->email,
                    'phone'           => $student->phone ?? null,
                    'profile_picture' => $student->profile_picture,
                ]);
                return true;
            }
        }

        return false;
    }
}

/**
 * Middleware ตรวจสอบสิทธิ์เฉพาะผู้ดูแลระบบ (Admin Only)
 * ป้องกันไม่ให้ Teacher, Officer หรือ Student ทะลุเข้าสู่ระบบแอดมิน 100%
 */
class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!authenticateAdminFromSessionOrCookie($request)) {
            return redirect('/pc-csmju/admin')
                ->with('result', 'false')
                ->with('message', 'กรุณาเข้าสู่ระบบผู้ดูแลระบบก่อนเข้าใช้งาน');
        }

        // ตรวจสอบสิทธิ์ Role: หากไม่ใช่ Admin ให้ดีดกลับไปยังห้องของตนเอง
        $role = session('role');
        if ($role !== 'admin') {
            if ($role === 'teacher') {
                return redirect('/teacher')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงส่วนผู้ดูแลระบบ (เฉพาะ Admin เท่านั้น)');
            } elseif ($role === 'officer') {
                return redirect('/officer')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงส่วนผู้ดูแลระบบ (เฉพาะ Admin เท่านั้น)');
            } elseif ($role === 'student') {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงส่วนผู้ดูแลระบบ (เฉพาะ Admin เท่านั้น)');
            }
            return redirect('/login');
        }

        return $next($request);
    }
}

/**
 * Middleware ตรวจสอบสิทธิ์เฉพาะอาจารย์ (Teacher)
 */
class TeacherAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!authenticateUserFromSessionOrCookie($request)) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'กรุณาเข้าสู่ระบบก่อนเข้าใช้งาน');
        }

        $role = session('role');
        if ($role !== 'teacher') {
            if ($role === 'officer') {
                return redirect('/officer')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะอาจารย์เท่านั้น)');
            } elseif ($role === 'student') {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะอาจารย์เท่านั้น)');
            } elseif ($role === 'admin') {
                return redirect('/pc-csmju');
            }
            return redirect('/login');
        }

        return $next($request);
    }
}

/**
 * Middleware ตรวจสอบสิทธิ์เฉพาะเจ้าหน้าที่ (Officer)
 */
class OfficerAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!authenticateUserFromSessionOrCookie($request)) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'กรุณาเข้าสู่ระบบก่อนเข้าใช้งาน');
        }

        $role = session('role');
        if ($role !== 'officer') {
            if ($role === 'teacher') {
                return redirect('/teacher')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะเจ้าหน้าที่เท่านั้น)');
            } elseif ($role === 'student') {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะเจ้าหน้าที่เท่านั้น)');
            } elseif ($role === 'admin') {
                return redirect('/pc-csmju');
            }
            return redirect('/login');
        }

        // ตรวจสอบสิทธิ์หน้าที่รับผิดชอบของเจ้าหน้าที่ (โครงงาน, สหกิจ หรือไม่มีสิทธิ์)
        $duty = session('officer_duty');
        if ($duty === null && session('id')) {
            $duty = \Illuminate\Support\Facades\DB::table('admins')->where('id', session('id'))->value('officer_duty') ?? 'none';
            session(['officer_duty' => $duty]);
        }

        if ($duty === 'none' || empty($duty)) {
            if (session()->has('impersonator_admin')) {
                return redirect()->route('admin.stop_impersonate')
                    ->with('result', 'warning')
                    ->with('message', 'บัญชีเจ้าหน้าที่นี้ไม่มีสิทธิ์เข้าถึงระบบจัดการเอกสาร (ตำแหน่ง: ไม่มีสิทธิ์)');
            }
            session()->flush();
            return redirect('/login')
                ->with('result', 'loginblock')
                ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงระบบจัดการเอกสาร เนื่องจากบัญชีของท่านถูกกำหนดเป็น "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)"');
        }

        return $next($request);
    }
}

/**
 * Middleware ตรวจสอบสิทธิ์เฉพาะนักศึกษา (Student)
 */
class StudentAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!authenticateUserFromSessionOrCookie($request)) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'กรุณาเข้าสู่ระบบก่อนเข้าใช้งาน');
        }

        $role = session('role');
        if ($role !== 'student') {
            if ($role === 'teacher') {
                return redirect('/teacher')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะนักศึกษาเท่านั้น)');
            } elseif ($role === 'officer') {
                return redirect('/officer')
                    ->with('result', 'false')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะนักศึกษาเท่านั้น)');
            } elseif ($role === 'admin') {
                return redirect('/pc-csmju');
            }
            return redirect('/login');
        }

        return $next($request);
    }
}

// =========================================================
// 1. หน้าแรกสุดของระบบ (Public Homepage หน้าบ้าน ไม่ต้องล็อกอิน ไม่แตะต้อง)
// =========================================================
Route::get('/', function () { return view('index'); });

// =========================================================
// 2. ระบบเข้าสู่ระบบสำหรับอาจารย์และเจ้าหน้าที่ (Portal Login -> resources/views/login.blade.php)
// =========================================================
Route::get('/login', [Authcontroller::class, 'showUserLoginForm'])->name('login');
Route::post('/login', [Authcontroller::class, 'loginUser'])->name('login.post');
Route::post('/forgot-password/check', [Authcontroller::class, 'checkForgotPassword'])->name('forgot.password.check');
Route::get('/reset-password/{token}', [Authcontroller::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [Authcontroller::class, 'handleResetPassword'])->name('password.update');

// =========================================================
// 3. ระบบเข้าสู่ระบบเฉพาะผู้ดูแลระบบ (Admin Login Only -> admin/theme/login.blade.php)
// =========================================================
Route::get('/pc-csmju/admin', [Authcontroller::class, 'showLoginForm'])->name('admin.login');
Route::post('/pc-csmju/admin', [Authcontroller::class, 'loginAdmin'])->name('admin.login.post');

// ออกจากระบบ
Route::get('/auth/logout', [Authcontroller::class, 'logout'])->name('logout');

// อัปเดตข้อมูลบัญชีผู้ใช้งานส่วนตัว (Profile Update Modal)
Route::post('/auth/profile/update', [Authcontroller::class, 'updateProfile'])->name('profile.update');

// ระบบสวมรอยเข้าสู่ระบบในฐานะผู้ใช้อื่น และสลับกลับสู่แอดมิน (User Impersonation)
Route::get('/pc-csmju/admin/impersonate/{type}/{id}', [Authcontroller::class, 'impersonate'])->name('admin.impersonate');
Route::get('/pc-csmju/admin/stop-impersonate', [Authcontroller::class, 'stopImpersonate'])->name('admin.stop_impersonate');

// =========================================================
// 4. กลุ่ม Route ผู้ดูแลระบบ (Admin เท่านั้น)
// =========================================================
Route::middleware(AdminAuthMiddleware::class)->group(function () {
    // หน้ารายการอาจารย์และเจ้าหน้าที่
    Route::get('/pc-csmju', [Teacherandofficercontroller::class, 'index']);

    // เพิ่มข้อมูลอาจารย์และเจ้าหน้าที่
    Route::get('/pc-csmju/admin/create', [Teacherandofficercontroller::class, 'create']);
    Route::post('/pc-csmju/admin/create', [Teacherandofficercontroller::class, 'store']);

    // แก้ไขข้อมูลอาจารย์และเจ้าหน้าที่
    Route::get('/pc-csmju/admin/edit/{id}', [Teacherandofficercontroller::class, 'edit']);
    Route::post('/pc-csmju/admin/update/{id}', [Teacherandofficercontroller::class, 'update']);

    // ลบข้อมูลอาจารย์และเจ้าหน้าที่
    Route::get('/pc-csmju/admin/del/{id}', [Teacherandofficercontroller::class, 'destroy']);

    // เปลี่ยนสถานะการใช้งานอาจารย์และเจ้าหน้าที่
    Route::get('/pc-csmju/admin/status/{id}/{status}', [Teacherandofficercontroller::class, 'changeStatus']);

    // =========================================================
    // จัดการข้อมูลนักศึกษาและกลุ่มโครงงาน (Student and Project Management)
    // =========================================================
    Route::get('/pc-csmju/admin/student', [Studentandprojectcontroller::class, 'index']);
    Route::get('/pc-csmju/admin/student/create', [Studentandprojectcontroller::class, 'create']);
    Route::post('/pc-csmju/admin/student/create', [Studentandprojectcontroller::class, 'store']);
    Route::get('/pc-csmju/admin/student/status/{id}/{status}', [Studentandprojectcontroller::class, 'changeStatus']);
    Route::get('/pc-csmju/admin/student/del/{id}', [Studentandprojectcontroller::class, 'destroy']);
    Route::post('/pc-csmju/admin/student/import/preview', [Studentandprojectcontroller::class, 'previewCsv']);
    Route::post('/pc-csmju/admin/student/import/store', [Studentandprojectcontroller::class, 'storeImportData']);

    // จัดการแก้ไขและลบโครงงาน / นักศึกษา (Standard RESTful Resource Routes)
    Route::post('/pc-csmju/admin/student/update/{id}', [Studentandprojectcontroller::class, 'update']);
    Route::post('/pc-csmju/admin/student/project/update/{id}', [Studentandprojectcontroller::class, 'updateProject']);
    Route::get('/pc-csmju/admin/student/project/del/{id}', [Studentandprojectcontroller::class, 'destroyProject']);
    Route::get('/pc-csmju/admin/student/project/member-remove/{projectId}/{studentId}', [Studentandprojectcontroller::class, 'removeProjectMember']);

    // =========================================================
    // จัดการแม่แบบเอกสาร Word (Master Template Word Management)
    // =========================================================
    Route::get('/pc-csmju/admin/infoword', [Info_default_template_wordcontroller::class, 'index']);
    Route::get('/pc-csmju/admin/infoword/preview-pdf', [Info_default_template_wordcontroller::class, 'previewPdf']);
    Route::get('/pc-csmju/admin/infoword/download', [Info_default_template_wordcontroller::class, 'download']);
    Route::get('/pc-csmju/admin/infoword/download-version/{version}', [Info_default_template_wordcontroller::class, 'downloadVersion']);
    Route::post('/pc-csmju/admin/infoword/select-version/{version}', [Info_default_template_wordcontroller::class, 'selectVersion']);
    Route::post('/pc-csmju/admin/infoword/restore/{version}', [Info_default_template_wordcontroller::class, 'selectVersion']);

    // ตัวแก้ไขเอกสารแม่แบบ Collabora Online (Template Editor)
    Route::get('/pc-csmju/admin/document', [Default_template_wordcontroller::class, 'index']);
    Route::post('/pc-csmju/admin/document/save-version', [Default_template_wordcontroller::class, 'saveVersion']);

    // =========================================================
    // จัดการโครงงานอาจารย์และเจ้าหน้าที่ (Admin Master Project & Approval Control)
    // =========================================================
    Route::get('/pc-csmju/admin/projects', [Info_projectcontroller::class, 'index'])->name('admin.projects.index');
    Route::get('/pc-csmju/admin/projects/document/{id?}', [AdminCollaboracontroller::class, 'editor'])->name('admin.projects.document');
    Route::get('/pc-csmju/admin/projects/collabora/{id?}', [AdminCollaboracontroller::class, 'editor'])->name('admin.projects.collabora');
    Route::get('/pc-csmju/admin/archive', function () {
        return redirect('/pc-csmju/admin/student');
    })->name('admin.projects.archive');
    Route::post('/pc-csmju/admin/projects/approve-as-teacher', [AdminCollaboracontroller::class, 'approveAsTeacher'])->name('admin.projects.approve.teacher');
    Route::post('/pc-csmju/admin/projects/forward-officer', [AdminCollaboracontroller::class, 'forwardToOfficer'])->name('admin.projects.forward.officer');
    Route::post('/pc-csmju/admin/projects/approve-stage', [AdminCollaboracontroller::class, 'approveStage'])->name('admin.projects.approve.stage');
    Route::post('/pc-csmju/admin/projects/revoke-stage', [AdminCollaboracontroller::class, 'revokeStage'])->name('admin.projects.revoke.stage');
    Route::post('/pc-csmju/admin/projects/approve-as-officer', [AdminCollaboracontroller::class, 'approveStage'])->name('admin.projects.approve.officer');
    Route::post('/pc-csmju/admin/projects/super-approve', [AdminCollaboracontroller::class, 'superApprove'])->name('admin.projects.super.approve');
    Route::post('/pc-csmju/admin/projects/revoke-status', [AdminCollaboracontroller::class, 'revokeStage'])->name('admin.projects.revoke');
    Route::post('/pc-csmju/admin/projects/publish', [AdminCollaboracontroller::class, 'publishProject'])->name('admin.projects.publish');
    Route::post('/pc-csmju/admin/projects/unpublish', [AdminCollaboracontroller::class, 'unpublishProject'])->name('admin.projects.unpublish');

    // =========================================================
    // บันทึกประวัติการใช้งานและกิจกรรมระบบ (System Audit Logs)
    // =========================================================
    Route::get('/pc-csmju/admin/logs', [Logcontroller::class, 'index'])->name('admin.logs');
    Route::get('/pc-csmju/admin/logs/data', [Logcontroller::class, 'getLogData'])->name('admin.logs.data');
    Route::post('/pc-csmju/admin/logs/clear', [Logcontroller::class, 'clearOldLogs'])->name('admin.logs.clear');
});

// =========================================================
// 5. กลุ่ม Route อาจารย์ (Teacher)
// =========================================================
Route::middleware(TeacherAuthMiddleware::class)->group(function () {
    Route::get('/teacher', [TeacherDashboardController::class, 'index']);
    Route::get('/teacher/document', [TeacherCollaboracontroller::class, 'editor'])->name('teacher.document');
    Route::get('/teacher/collabora/{id?}', [TeacherCollaboracontroller::class, 'editor'])->name('teacher.collabora');
    Route::post('/teacher/document/forward-officer', [TeacherCollaboracontroller::class, 'forwardToOfficer'])->name('teacher.document.forward');
    Route::post('/teacher/document/toggle-approval', [TeacherCollaboracontroller::class, 'toggleApproval'])->name('teacher.document.toggle.approval');

    // [บล็อก: คลังโครงงานที่เสร็จสิ้นแล้วสำหรับอาจารย์ (Project Archive)]
    // • ก่อนหน้า: อาจารย์คลิกเมนูคลังโครงงานที่เสร็จสิ้น หรือเข้า URL /teacher/projects
    // • ทำงาน: เรียก Projectarchivecontroller@index กรองดึงเฉพาะโครงงานที่อนุมัติเล่มสมบูรณ์แล้ว
    // • ถัดไป: ส่งไปแสดงผลที่ View teacher.page_project_archive
    Route::get('/teacher/projects', [TeacherProjectarchivecontroller::class, 'index'])->name('teacher.projects');
    Route::get('/teacher/archive', [TeacherProjectarchivecontroller::class, 'index'])->name('teacher.archive');
});

// =========================================================
// 6. กลุ่ม Route เจ้าหน้าที่ (Officer)
// =========================================================
Route::middleware(OfficerAuthMiddleware::class)->group(function () {
    Route::get('/officer', [OfficerDashboardController::class, 'index'])->name('officer.index');
    Route::get('/officer/document', [OfficerCollaboracontroller::class, 'editor'])->name('officer.document');
    Route::get('/officer/collabora/{id?}', [OfficerCollaboracontroller::class, 'editor'])->name('officer.collabora');
    Route::post('/officer/document/approve-stage', [OfficerCollaboracontroller::class, 'approveStage'])->name('officer.document.approve.stage');
    Route::post('/officer/document/revoke-stage', [OfficerCollaboracontroller::class, 'revokeStage'])->name('officer.document.revoke.stage');
    Route::post('/officer/document/publish', [OfficerCollaboracontroller::class, 'publishProject'])->name('officer.document.publish');
    Route::post('/officer/document/unpublish', [OfficerCollaboracontroller::class, 'unpublishProject'])->name('officer.document.unpublish');

    // [บล็อก: คลังโครงงานที่เสร็จสิ้นแล้วสำหรับเจ้าหน้าที่ (Officer Project Archive)]
    Route::get('/officer/projects', [OfficerProjectarchivecontroller::class, 'index'])->name('officer.projects');
    Route::get('/officer/archive', [OfficerProjectarchivecontroller::class, 'index'])->name('officer.archive');
});

// =========================================================
// 7. กลุ่ม Route นักศึกษา (Student)
// =========================================================
Route::middleware(StudentAuthMiddleware::class)->group(function () {
    Route::get('/student', [StudentDashboardController::class, 'index']);
    Route::get('/student/preview-pdf', [StudentDashboardController::class, 'previewPdf'])->name('student.preview.pdf');
        
    Route::get('/collabora', [Collaboracontroller::class, 'editor'])->name('collabora.index');
    Route::get('/collabora/{id}', [Collaboracontroller::class, 'editor'])->whereNumber('id')->name('collabora.editor');
    Route::get('/editor/{id}', [Collaboracontroller::class, 'editor'])->whereNumber('id');
    Route::get('/collabora/check-warning', [Collaboracontroller::class, 'checkWarning'])->name('collabora.check.warning');
    Route::get('/collabora/download/word/{id?}', [Collaboracontroller::class, 'downloadWord'])->name('collabora.download.word');
    Route::post('/collabora/toggle-approval', [Collaboracontroller::class, 'toggleSubmissionApproval'])->name('collabora.toggle.approval');
    Route::post('/collabora/restore-version/{version}', [Collaboracontroller::class, 'createVersionFromBase'])->name('collabora.restore.version');
    Route::post('/collabora/create-from-version/{version}', [Collaboracontroller::class, 'createVersionFromBase'])->name('collabora.create.from.version');
});

// [บล็อก Route กลาง: จัดการข้อเสนอแนะ/ความคิดเห็นเล่มโครงงาน (Comments/Feedback) ทั้งอาจารย์และนักศึกษา]
// • ก่อนหน้า: อาจารย์หรือนักศึกษาพิมพ์ข้อความ ตอบกลับ หรือกดมาร์กว่าแก้ไขแล้วใน Offcanvas
// • ถัดไป: ส่งไปยัง Collaboracontroller@handleComments บันทึกลง documents.comments แบบ AJAX
Route::post('/collabora/comments', [Collaboracontroller::class, 'handleComments'])->name('collabora.comments');

// =========================================================
// [บล็อก Route ส่วนกลาง: ระบบกระดิ่งแจ้งเตือนทุกบทบาท (Notification Center)]
// =========================================================
Route::get('/notifications/list', [Boxnotificationcontroller::class, 'getNotifications'])->name('notifications.list');
Route::post('/notifications/mark-read', [Boxnotificationcontroller::class, 'markAsRead'])->name('notifications.mark.read');
Route::post('/notifications/mark-all-read', [Boxnotificationcontroller::class, 'markAllAsRead'])->name('notifications.mark.all.read');

// =========================================================
// 9. กลุ่ม Route สำหรับ Collabora Online (WOPI Host สื่อสารกับ Docker โดยตรง)
// =========================================================
Route::get('/wopi/files/{id}/contents', [Collaboracontroller::class, 'getFile']);
Route::post('/wopi/files/{id}/contents', [Collaboracontroller::class, 'putFile']);
Route::put('/wopi/files/{id}/contents', [Collaboracontroller::class, 'putFile']);
Route::get('/wopi/files/{id}', [Collaboracontroller::class, 'checkFileInfo']);
Route::post('/wopi/files/{id}', [Collaboracontroller::class, 'lockFile']);
Route::get('/collabora/fonts.json', [Collaboracontroller::class, 'fontsJson'])->name('collabora.fonts.json');
Route::get('/collabora/fonts/{file}', [Collaboracontroller::class, 'serveFont'])->name('collabora.fonts.file');
Route::get('/collabora/avatar/{id}', [Collaboracontroller::class, 'serveAvatar'])->name('collabora.avatar');

