<?php

namespace App\Http\Controllers;

use App\Models\Authmodel;
use App\Models\admin\Studentmodel;
use App\Models\SystemLogmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class Authcontroller extends Controller
{
    /**
     * แสดงหน้าฟอร์ม Login สำหรับ Admin โดยเฉพาะ (/pc-csmju/admin)
     */
    public function showLoginForm(Request $request)
    {
        // หากเข้าสู่ระบบอยู่แล้ว
        if (session('logged_in')) {
            if (session('role') === 'admin') {
                return redirect('/pc-csmju');
            }
            return $this->redirectByRole(session('role'));
        }

        // ระบบ Auto-Login: ตรวจสอบ Cookie จำการเข้าสู่ระบบของ Admin โดยเฉพาะ
        if ($request->hasCookie('admin_remember')) {
            $userId = $request->cookie('admin_remember');
            $user = Authmodel::find($userId);

            if ($user && ($user->status === '1' || $user->status === 1) && $user->role === 'admin') {
                $this->createAdminSession($user);
                Log::info('Admin auto-logged in via admin_remember cookie: ' . $user->username);
                return redirect('/pc-csmju');
            } else {
                Cookie::queue(Cookie::forget('admin_remember'));
                Cookie::queue(Cookie::forget('admin_remember_username'));
                Cookie::queue(Cookie::forget('admin_remember_password'));
            }
        }

        return view('admin.theme.login');
    }

    /**
     * แสดงหน้าฟอร์ม Login สำหรับอาจารย์ เจ้าหน้าที่ และนักศึกษา (/login)
     */
    public function showUserLoginForm(Request $request)
    {
        // หากเข้าสู่ระบบอยู่แล้ว และเป็นอาจารย์ เจ้าหน้าที่ หรือนักศึกษา ให้ส่งต่อไปหน้าประจำ Role ของตนเอง
        if (session('logged_in') && in_array(session('role'), ['teacher', 'officer', 'student'])) {
            return $this->redirectByRole(session('role'));
        }

        // ระบบ Auto-Login จาก Cookie จำการเข้าสู่ระบบ 30 วัน เฉพาะฝั่งผู้ใช้งานทั่วไป (users_remember)
        // แยกเด็ดขาดจาก admin_remember เพื่อไม่ให้ Cookie ของแอดมินตามมา
        if ($request->hasCookie('users_remember')) {
            $userId = $request->cookie('users_remember');
            $user = Authmodel::find($userId);

            if ($user && ($user->status === '1' || $user->status === 1) && in_array($user->role, ['teacher', 'officer'])) {
                // หากเป็นเจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์) ห้ามเข้าสู่ระบบและล้าง Cookie ทิ้ง
                if ($user->role === 'officer' && (($user->officer_duty ?? 'none') === 'none' || empty($user->officer_duty))) {
                    Cookie::queue(Cookie::forget('users_remember'));
                    Cookie::queue(Cookie::forget('user_remember_username'));
                    Cookie::queue(Cookie::forget('user_remember_password'));
                    return redirect('/login')
                        ->with('result', 'loginblock')
                        ->with('message', 'คุณไม่มีสิทธิ์เข้าสู่ระบบ เนื่องจากบัญชีของท่านถูกกำหนดเป็น "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)"');
                }
                $this->createAdminSession($user);
                Log::info('User auto-logged in via users_remember cookie: ' . $user->username . ' (Role: ' . $user->role . ')');
                return $this->redirectByRole($user->role);
            } else {
                // ค้นหาในบัญชีนักศึกษา
                $student = Studentmodel::find($userId);
                if ($student && ($student->status === '1' || $student->status === 1)) {
                    // [บล็อก: ตรวจสอบสถานะ missing / cancelled ก่อนสร้าง Session Auto-Login ให้นักศึกษา]
                    if (($student->status_student ?? '') === 'missing' || self::isStudentProjectCancelled($student)) {
                        $isCancelled = self::isStudentProjectCancelled($student);
                        Cookie::queue(Cookie::forget('users_remember'));
                        Cookie::queue(Cookie::forget('user_remember_username'));
                        Cookie::queue(Cookie::forget('user_remember_password'));
                        return redirect('/login')
                            ->with('result', 'loginblock')
                            ->with('message', $isCancelled
                                ? 'โครงงานของท่านถูกยกเลิกแล้ว ไม่สามารถเข้าสู่ระบบได้ กรุณาติดต่อผู้ดูแลระบบหรือเจ้าหน้าที่สาขาวิชา'
                                : 'บัญชีนี้อยู่ในสถานะขาดการติดต่อหรือพ้นสภาพนักศึกษา ไม่สามารถเข้าสู่ระบบได้ กรุณาติดต่อเจ้าหน้าที่สาขาวิชา');
                    }
                    $student->role = 'student';
                    $this->createAdminSession($student);
                    Log::info('Student auto-logged in via users_remember cookie: ' . ($student->student_id ?? $student->id));
                    return $this->redirectByRole('student');
                } else {
                    Cookie::queue(Cookie::forget('users_remember'));
                    Cookie::queue(Cookie::forget('user_remember_username'));
                    Cookie::queue(Cookie::forget('user_remember_password'));
                }
            }
        }

        return view('login');
    }

    /**
     * ดำเนินการตรวจสอบการเข้าสู่ระบบเฉพาะผู้ดูแลระบบ (Admin Only)
     */
    public function loginAdmin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username)',
            'password.required' => 'กรุณากรอกรหัสผ่าน (Password)',
        ]);

        $username = trim($request->input('username'));
        $password = trim($request->input('password'));

        // รองรับทั้ง username และ email (Case-Insensitive สำหรับ PostgreSQL)
        $user = Authmodel::where('username', $username)
            ->orWhereRaw('LOWER(email) = ?', [strtolower($username)])
            ->first();

        if (!$user) {
            SystemLogmodel::record('login_failed', "พยายามเข้าสู่ระบบแอดมินไม่สำเร็จ ไม่พบบัญชี: {$username}", null, 'guest', $username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'ไม่พบบัญชีผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบใหม่อีกครั้ง');
        }

        if ($user->status !== '1' && $user->status !== 1) {
            SystemLogmodel::record('login_failed', "บัญชีแอดมินถูกระงับ พยายามเข้าสู่ระบบ: {$username}", $user->id, 'admin', $user->name ?? $user->username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบหลัก');
        }

        if (!$this->verifyPassword($user, $password)) {
            SystemLogmodel::record('login_failed', "แอดมินกรอกรหัสผ่านไม่ถูกต้อง: {$username}", $user->id, 'admin', $user->name ?? $user->username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'รหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
        }

        // ข้อกำหนด: หน้า Admin อนุญาตเฉพาะผู้ที่มี role เป็น admin เท่านั้น
        if ($user->role !== 'admin') {
            $roleName = ($user->role === 'teacher') ? 'อาจารย์' : (($user->role === 'student') ? 'นักศึกษา' : 'เจ้าหน้าที่');
            return redirect('/login')
                ->withInput($request->only('username'))
                ->with('result', 'false')
                ->with('message', "หน้านี้สำหรับผู้ดูแลระบบ (Admin) เท่านั้น บัญชีของคุณคือ {$roleName} กรุณาเข้าสู่ระบบที่หน้านี้ครับ");
        }

        // บันทึก Cookie และ Session ฝั่ง Admin แยกขาดจากฝั่ง User ทั่วไป (จำทั้ง username และ password)
        $this->handleLoginSuccess($user, $request, 'admin_remember', 'admin_remember_username', 'admin_remember_password');
        SystemLogmodel::record('login', 'ผู้ดูแลระบบเข้าสู่ระบบสำเร็จ', $user->id, 'admin', $user->name ?? $user->username, 'success');

        return redirect('/pc-csmju')
            ->with('result', 'wellcome')
            ->with('message', 'ยินดีต้อนรับคุณ ' . ($user->name ?? $user->username) . ' เข้าสู่ระบบ Admin สำเร็จ');
    }

    /**
     * ดำเนินการตรวจสอบการเข้าสู่ระบบสำหรับอาจารย์ เจ้าหน้าที่ และนักศึกษา (/login)
     */
    public function loginUser(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username), รหัสนักศึกษา หรืออีเมล',
            'password.required' => 'กรุณากรอกรหัสผ่าน (Password)',
        ]);

        $username = trim($request->input('username'));
        $password = trim($request->input('password'));

        // 1. ค้นหาในตาราง admins ก่อน (teacher, officer) รองรับทั้ง username และ email (Case-Insensitive)
        $user = Authmodel::where('username', $username)
            ->orWhereRaw('LOWER(email) = ?', [strtolower($username)])
            ->first();

        // 2. หากไม่พบใน admins ให้ค้นหาในตาราง student (student_id, email) รองรับทั้งตัวพิมพ์เล็ก-ใหญ่ใน PostgreSQL
        if (!$user) {
            $user = Studentmodel::where('student_id', $username)
                ->orWhereRaw('LOWER(email) = ?', [strtolower($username)])
                ->first();
            if ($user) {
                $user->role = 'student';
            }
        }

        if (!$user) {
            SystemLogmodel::record('login_failed', "พยายามเข้าสู่ระบบไม่สำเร็จ ไม่พบบัญชี: {$username}", null, 'guest', $username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'ไม่พบบัญชีผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบใหม่อีกครั้ง');
        }

        // ถ้าเป็นผู้ดูแลระบบหลัก ให้แนะนำไปล็อกอินที่หน้า admin
        if ($user->role === 'admin') {
            return redirect('/pc-csmju/admin')
                ->withInput($request->only('username'))
                ->with('result', 'false')
                ->with('message', 'บัญชีผู้ดูแลระบบ (Admin) กรุณาเข้าสู่ระบบที่หน้านี้ครับ');
        }

        if ($user->status !== '1' && $user->status !== 1) {
            SystemLogmodel::record('login_failed', "บัญชีถูกระงับ พยายามเข้าสู่ระบบ: {$username}", $user->id, $user->role, $user->name ?? $user->username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
        }

        // [บล็อก: ตรวจสอบสถานะนักศึกษาที่ขาดการติดต่อ/พ้นสภาพ (missing) ห้ามเข้าสู่ระบบ]
        // • ทำงานก่อน: ตรวจสอบสถานะเปิดใช้งานบัญชี (status)
        // • การทำงาน: บล็อกนักศึกษาที่มีสถานะ status_student เป็น 'missing' ไม่ให้เข้าสู่ระบบ
        // • ทำงานต่อ: ตรวจสอบสถานะโครงงานถูกยกเลิก (cancelled) และตรวจสอบรหัสผ่าน (Password)
        if ($user->role === 'student' && ($user->status_student ?? '') === 'missing') {
            SystemLogmodel::record('login_failed', "นักศึกษาพ้นสภาพ/ขาดการติดต่อ พยายามเข้าสู่ระบบ: {$username}", $user->id, 'student', $user->name ?? $user->student_id, 'failed');
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'บัญชีนี้อยู่ในสถานะขาดการติดต่อหรือพ้นสภาพนักศึกษา ไม่สามารถเข้าสู่ระบบได้ กรุณาติดต่อเจ้าหน้าที่สาขาวิชา');
        }

        // [บล็อก: ตรวจสอบนักศึกษาที่สถานะโครงงานถูกยกเลิก (cancelled / cancel) ห้ามเข้าสู่ระบบ]
        // • ทำงานก่อน: ผ่านการตรวจสถานะ missing แล้ว
        // • การทำงาน: เรียกเมธอดกลาง isStudentProjectCancelled() เพื่อเช็กทั้งสถานะนักศึกษาและโครงงานที่สังกัด
        // • ทำงานต่อ: หากถูกยกเลิก ให้ดีดกลับหน้า Login พร้อมล้าง Auto-Login และแจ้งเตือน
        if ($user->role === 'student' && self::isStudentProjectCancelled($user)) {
            SystemLogmodel::record('login_failed', "นักศึกษาที่โครงงานถูกยกเลิกพยายามเข้าสู่ระบบ: {$username}", $user->id, 'student', $user->name ?? $user->student_id, 'failed');
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'โครงงานของท่านถูกยกเลิกแล้ว ไม่สามารถเข้าสู่ระบบได้ กรุณาติดต่อผู้ดูแลระบบหรือเจ้าหน้าที่สาขาวิชา');
        }

        if (!$this->verifyPassword($user, $password)) {
            SystemLogmodel::record('login_failed', "กรอกรหัสผ่านไม่ถูกต้อง: {$username}", $user->id, $user->role, $user->name ?? $user->username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'รหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
        }

        // [บล็อก: ตรวจสอบสิทธิ์เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)]
        // หากผู้ใช้มีบทบาทเป็นเจ้าหน้าที่แต่ถูกกำหนดหน้าที่เป็น "none" จะไม่สามารถเข้าสู่ระบบได้
        if ($user->role === 'officer' && (($user->officer_duty ?? 'none') === 'none' || empty($user->officer_duty))) {
            SystemLogmodel::record('login_failed', "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์) พยายามเข้าสู่ระบบ: {$username}", $user->id, 'officer', $user->name ?? $user->username, 'failed');
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'คุณไม่มีสิทธิ์เข้าสู่ระบบ เนื่องจากบัญชีของท่านถูกกำหนดเป็น "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)"');
        }

        // จัดการล็อกอินและจำการเข้าสู่ระบบผ่าน users_remember, user_remember_username และ user_remember_password
        $this->handleLoginSuccess($user, $request, 'users_remember', 'user_remember_username', 'user_remember_password');
        SystemLogmodel::record('login', 'เข้าสู่ระบบสำเร็จ (' . ($user->role === 'student' ? 'นักศึกษา' : 'บุคลากร') . ')', $user->id, $user->role, $user->name ?? $user->username, 'success');

        return $this->redirectByRole($user->role)
            ->with('result', 'wellcome')
            ->with('message', 'ยินดีต้อนรับคุณ ' . ($user->name ?? $user->username) . ' เข้าสู่ระบบสำเร็จ');
    }

    /**
     * ออกจากระบบ (Logout)
     */
    public function logout(Request $request)
    {
        $isImpersonating = session()->has('impersonator_admin');

        // [บล็อก: ตรวจสอบและบันทึก Log การออกจากระบบ]
        // • ทำงานก่อน: มีการกดออกจากระบบ หรือเข้า URL /logout
        // • การทำงาน: ถ้ากำลังสวมสิทธิ์อยู่ ให้บันทึกชื่อแอดมินตัวจริงที่สวมสิทธิ์ ไม่บันทึกเป็นชื่อ user
        // • ทำงานต่อ: ล้าง Session และ Cookie ทั้งหมด
        if ($isImpersonating) {
            $adminData  = session('impersonator_admin');
            $adminId    = $adminData['id'] ?? null;
            $adminName  = $adminData['name'] ?? ($adminData['username'] ?? 'ผู้ดูแลระบบ');
            $targetName = session('name') ?? 'ผู้ใช้งาน';
            $targetRole = session('role') ?? 'student';

            SystemLogmodel::record(
                'logout',
                "แอดมิน {$adminName} ออกจากระบบขณะกำลังสวมสิทธิ์บัญชี: {$targetName} ({$targetRole})",
                $adminId,
                'admin',
                $adminName,
                'success'
            );
            $wasAdmin = true;
        } else {
            $wasAdmin = (session('role') === 'admin');
            SystemLogmodel::record('logout', 'ออกจากระบบ');
        }

        $request->session()->flush();

        // ล้าง Cookie Auto-Login ทั้งสองชุด
        Cookie::queue(Cookie::forget('admin_remember'));
        Cookie::queue(Cookie::forget('users_remember'));

        // ส่งกลับไปยังหน้า Login ตามสิทธิ์เดิม
        $targetUrl = $wasAdmin ? '/pc-csmju/admin' : '/login';

        return redirect($targetUrl)
            ->with('result', 'logout')
            ->with('message', 'ออกจากระบบเรียบร้อยแล้ว');
    }

    /**
     * [บล็อก: ตรวจสอบว่านักศึกษาอยู่ในสถานะโครงงานถูกยกเลิกหรือไม่]
     * • ทำงานก่อน: นักศึกษาพยายามเข้าสู่ระบบ หรือกู้คืนสิทธิ์จาก Session/Cookie
     * • การทำงาน: เช็ก status_student === 'cancelled' และตรวจใน project_members/projects ว่ามีโครงงานล่าสุดถูก cancel โดยไม่มีโครงงานที่ใช้งานอยู่
     * • ทำงานต่อ: คืนค่า true หากควรถูกบล็อก (ห้ามเข้าระบบ), false หากเข้าใช้งานได้ตามปกติ
     */
    public static function isStudentProjectCancelled($student): bool
    {
        if (!$student) {
            return false;
        }

        if (($student->status_student ?? '') === 'cancelled') {
            return true;
        }

        $studentId = $student->student_id ?? null;
        if (empty($studentId) || !Schema::hasTable('project_members') || !Schema::hasTable('projects')) {
            return false;
        }

        $hasActiveProject = DB::table('project_members')
            ->join('projects', 'project_members.project_id', '=', 'projects.id')
            ->where('project_members.student_id', $studentId)
            ->where('projects.status_project', '!=', 'cancel')
            ->exists();

        if ($hasActiveProject) {
            return false;
        }

        return DB::table('project_members')
            ->join('projects', 'project_members.project_id', '=', 'projects.id')
            ->where('project_members.student_id', $studentId)
            ->where('projects.status_project', '=', 'cancel')
            ->exists();
    }

    /**
     * Helper ตรวจสอบความถูกต้องของรหัสผ่าน
     */
    private function verifyPassword($user, $password)
    {
        if (!empty($user->password) && Hash::check($password, $user->password)) {
            return true;
        } elseif (!empty($user->password) && $password === (string)$user->password) {
            return true;
        } elseif (!empty($user->real_pass) && $password === (string)$user->real_pass) {
            return true;
        }
        return false;
    }

    /**
     * Helper จัดการกระบวนการเมื่อล็อกอินสำเร็จ
     * แยกคุกกี้ token, คุกกี้จำชื่อผู้ใช้ และคุกกี้จำรหัสผ่านตามชุดล็อกอิน
     */
    private function handleLoginSuccess($user, Request $request, $cookieName, $usernameCookieName, $passwordCookieName)
    {
        $this->createAdminSession($user);

        $loginIdentifier = $user->username ?? $user->student_id ?? $user->name;

        if ($request->has('remember')) {
            Cookie::queue($cookieName, $user->id, 60 * 24 * 30);
            Cookie::queue($usernameCookieName, $loginIdentifier, 60 * 24 * 30);
            Cookie::queue($passwordCookieName, $request->input('password'), 60 * 24 * 30);
        } else {
            Cookie::queue(Cookie::forget($cookieName));
            Cookie::queue(Cookie::forget($usernameCookieName));
            Cookie::queue(Cookie::forget($passwordCookieName));
        }

        // [บล็อก: อัปเดตเวลาเข้าสู่ระบบล่าสุด last_login_at]
        // • ทำงานก่อน: ตรวจสอบรหัสผ่านผ่านและเซฟ Cookie เสร็จสิ้น
        // • การทำงาน: ตรวจสอบว่าเป็นตาราง student หรือ admins แล้วใช้ Query Builder อัปเดตเฉพาะ last_login_at และ updated_at โดยตรง
        //             เพื่อป้องกันปัญหาคอลัมน์เกิน (เช่น role) ที่ฝังอยู่ในแรมชนกับ Schema ของฐานข้อมูล PostgreSQL
        // • ทำงานต่อ: ดำเนินการส่งอีเมลแจ้งเตือนการเข้าสู่ระบบ
        try {
            $isStudentUser = ($user->role ?? null) === 'student' || (!empty($user->student_id) && !isset($user->role));
            $targetTable = $isStudentUser ? 'student' : 'admins';

            DB::table($targetTable)->where('id', $user->id)->update([
                'last_login_at' => now(),
                'updated_at'    => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Cannot update last_login_at: ' . $e->getMessage());
        }

        // [บล็อก: ส่งอีเมลแจ้งเตือนเมื่อนักศึกษาเข้าสู่ระบบ]
        // • ก่อนหน้า: บันทึกเวลา last_login_at ของนักศึกษาเรียบร้อย
        // • ทำงาน: ตรวจสอบสิทธิ์แจ้งเตือน (notify_login_mail) และส่งอีเมลแจ้งเตือนเข้าสู่ระบบผ่านเทมเพลต student_login
        // • ถัดไป: บันทึก Log การส่งอีเมลลง system_logs
        $isStudent = ($user->role ?? null) === 'student' || (!empty($user->student_id) && !isset($user->role));
        $shouldNotifyLogin = isset($user->notify_login_mail) ? ((int)$user->notify_login_mail === 1) : true;
        if ($isStudent && $shouldNotifyLogin && !empty($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            try {
                $targetEmail = $user->email;
                $targetName = $user->name;
                $loginTimeStr = now()->locale('th')->translatedFormat('d F Y เวลา H:i น.');
                $studentDashboardUrl = url('/student');

                Mail::send([], [], function ($message) use ($targetEmail, $targetName, $loginTimeStr, $studentDashboardUrl) {
                    $html = view('theme.massage_send_mail', [
                        'mailType'    => 'student_login',
                        'studentName' => $targetName,
                        'loginTime'   => $loginTimeStr,
                        'reviewUrl'   => $studentDashboardUrl,
                    ])->render();

                    // ส่งเฉพาะที่อยู่อีเมล โดยไม่ใส่ชื่อผู้รับภาษาไทยใน Envelope เพื่อหลีกเลี่ยงการถูก Exchange Server มหาวิทยาลัยมองเป็นสแปม
                    $message->to($targetEmail)
                            ->subject("แจ้งเตือนการเข้าสู่ระบบ — ระบบ CS-DocProject MJU")
                            ->html($html);
                });

                // [บล็อก: บันทึก Log การส่งอีเมลแจ้งเตือนเข้าสู่ระบบลงฐานข้อมูลกลาง system_logs]
                SystemLogmodel::record('mail_sent', "ส่งอีเมลแจ้งเตือนการเข้าสู่ระบบสำเร็จไปยัง: {$targetEmail}", $user->id, $user->role ?? 'student', $user->name ?? $user->student_id, 'success');
                Log::info("Sent student login welcome email to: {$targetEmail}");
            } catch (\Throwable $e) {
                Log::warning('Cannot send student login email: ' . $e->getMessage());
            }
        }

        Log::info('Login successful: ' . $loginIdentifier . ' (Role: ' . ($user->role ?? 'user') . ')');
    }

    /**
     * Helper สร้าง Session
     */
    private function createAdminSession($user)
    {
        $loginIdentifier = $user->username ?? $user->student_id ?? $user->name;
        session([
            'logged_in'         => true,
            'id'                => $user->id,
            'user_id'           => $user->id,
            'student_id'        => $user->student_id ?? null,
            'username'          => $loginIdentifier,
            'name'              => $user->name,
            'role'              => $user->role ?? 'student',
            'base_role'         => $user->role ?? 'student',
            'is_admin'          => (bool)($user->is_admin ?? false),
            'officer_duty'      => $user->officer_duty ?? 'none',
            'email'             => $user->email,
            'phone'             => $user->phone ?? null,
            'profile_picture'   => $user->profile_picture,
            'notify_login_mail' => isset($user->notify_login_mail) ? (int)$user->notify_login_mail : 1,
        ]);
    }

    /**
     * คืนค่า Redirect ตามบทบาท (Role) ของผู้ใช้งาน
     */
    private function redirectByRole($role)
    {
        if ($role === 'teacher') {
            return redirect('/teacher');
        } elseif ($role === 'officer') {
            $duty = session('officer_duty') ?? 'none';
            if ($duty === 'none') {
                if (session()->has('impersonator_admin')) {
                    return redirect()->route('admin.stop_impersonate')
                        ->with('result', 'warning')
                        ->with('message', 'บัญชีเจ้าหน้าที่นี้ถูกตั้งค่าเป็น "ไม่มีสิทธิ์" ในระบบจัดการเอกสาร');
                }
                session()->flush();
                return redirect('/login')
                    ->with('result', 'loginblock')
                    ->with('message', 'คุณไม่มีสิทธิ์เข้าถึงระบบจัดการเอกสาร เนื่องจากบัญชีของท่านถูกกำหนดเป็น "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)"');
            }
            return redirect('/officer');
        } elseif ($role === 'student') {
            return redirect('/student');
        }
        return redirect('/pc-csmju');
    }

    /**
     * ดำเนินการอัปเดตข้อมูลบัญชีผู้ใช้ส่วนตัว (Profile Update Modal)
     */
    public function updateProfile(Request $request)
    {
        if (!session('logged_in') || !session('id')) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'กรุณาเข้าสู่ระบบก่อนทำรายการ');
        }

        $userId = session('id');
        $role = session('role');

        // ตัดช่องว่างหน้า-หลังอีเมลก่อนเข้าสู่กระบวนการ Validate เพื่อความแม่นยำ
        $rawEmail = $request->input('email');
        if ($rawEmail !== null) {
            $trimmedEmail = trim($rawEmail);
            $request->merge(['email' => $trimmedEmail !== '' ? $trimmedEmail : null]);
        }

        /* ========================================================
         * บล็อกการทำงาน: กำหนดกฎการตรวจสอบข้อมูลโปรไฟล์ (Validation Rules)
         * ลำดับการทำงาน:
         * 1. ตรวจสอบเบอร์โทร, รูปโปรไฟล์ และรหัสผ่าน
         * 2. รหัสผ่านใหม่: หากกรอก ต้องมีความยาวอย่างน้อย 8 ตัวอักษร, มีตัวเลข (0-9), มีอักขระพิเศษ ([\W_]) และยืนยันตรงกัน
         * ======================================================== */
        $rules = [
            'phone' => ['nullable', 'regex:/^0[0-9]{9}$/'],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'password' => [
                'nullable',
                'string',
                'min:8',
                'regex:/[0-9]/',
                'regex:/[\W_]/',
                'confirmed'
            ],
        ];

        // ถ้าเป็น teacher, officer, admin อนุญาตให้เปลี่ยน username และ email ได้ และตรวจ unique
        if ($role !== 'student') {
            $rules['username'] = 'required|string|max:50';
            $rules['email'] = 'nullable|email|max:100|unique:admins,email,' . $userId;
        }

        $messages = [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username)',
            'username.max' => 'ชื่อผู้ใช้งานต้องไม่เกิน 50 ตัวอักษร',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique' => 'อีเมลนี้ถูกใช้งานในระบบแล้ว กรุณาใช้อีเมลอื่น',
            'password.min' => 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
            'password.regex' => 'รหัสผ่านใหม่ต้องมีตัวเลข (0-9) และอักขระพิเศษอย่างน้อยอย่างละ 1 ตัว (เช่น @, #, $, !, _)',
            'password.confirmed' => 'รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน',
            'phone.regex' => 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลักและขึ้นต้นด้วย 0 (เช่น 0812345678)',
            'profile_picture.image' => 'ไฟล์รูปโปรไฟล์ต้องเป็นรูปภาพเท่านั้น',
            'profile_picture.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 5MB',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            $firstErr = $validator->errors()->first();
            $resultKey = str_contains($firstErr, 'ถูกใช้งานในระบบแล้ว') ? 'duplicate' : 'false';
            return redirect()->back()
                ->withInput()
                ->with('profile_error', true)
                ->with('result', $resultKey)
                ->with('message', $firstErr);
        }

        if ($role === 'student') {
            $user = Studentmodel::find($userId);
        } else {
            $user = Authmodel::find($userId);
        }

        if (!$user) {
            return redirect()->back()
                ->with('result', 'false')
                ->with('message', 'ไม่พบบัญชีผู้ใช้งานในระบบ');
        }

        // ตรวจสอบความซ้ำซ้อนของ username (เฉพาะอาจารย์/เจ้าหน้าที่/แอดมิน ที่แก้ไข username)
        if ($role !== 'student') {
            $newUsername = trim($request->input('username'));

            $duplicateAdmin = Authmodel::where('username', $newUsername)
                ->where('id', '!=', $userId)
                ->exists();

            $duplicateStudent = Studentmodel::where('student_id', $newUsername)->exists();

            if ($duplicateAdmin || $duplicateStudent) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'duplicate')
                    ->with('message', 'ชื่อผู้ใช้งาน (Username) นี้มีผู้ใช้งานแล้วในระบบ กรุณาเลือกชื่ออื่น');
            }

            // อัปเดต Username สำหรับบุคลากร
            $user->username = $newUsername;
            session(['username' => $newUsername]);
        }

        // 2. อัปเดตเบอร์โทร
        $user->phone = trim($request->input('phone'));
        session(['phone' => $user->phone]);

        // [บล็อก: อัปเดตการตั้งค่าอีเมลแจ้งเตือนเมื่อเข้าสู่ระบบสำหรับนักศึกษา]
        // • ก่อนหน้า: อัปเดตข้อมูลเบอร์โทรศัพท์
        // • การทำงาน: หากเป็นนักศึกษา ตรวจสอบคอลัมน์ notify_login_mail (Auto-migration หากยังไม่มี)
        //   รับค่า notify_login_mail (1=เปิด, 0=ปิด) และบันทึกลงฐานข้อมูลและเซสชัน
        // • ถัดไป: ตรวจสอบและอัปเดตอีเมล (สำหรับอาจารย์/เจ้าหน้าที่)
        if ($role === 'student') {
            $notifyVal = $request->has('notify_login_mail') ? 1 : 0;

            // ตรวจสอบคอลัมน์ notify_login_mail ในตาราง student หากยังไม่มีในฐานข้อมูลจริง ให้ ALTER TABLE สร้างให้อัตโนมัติ
            if (!Schema::hasColumn('student', 'notify_login_mail')) {
                try {
                    Schema::table('student', function (Blueprint $table) {
                        $table->tinyInteger('notify_login_mail')->default(1)->after('email')->comment('ส่งอีเมลแจ้งเตือนเมื่อเข้าสู่ระบบ: 1=เปิด, 0=ปิด');
                    });
                } catch (\Throwable $e) {
                    Log::warning("Could not add notify_login_mail column to student table: " . $e->getMessage());
                }
            }

            if (Schema::hasColumn('student', 'notify_login_mail')) {
                $user->notify_login_mail = $notifyVal;
            }
            session(['notify_login_mail' => $notifyVal]);
        }

        // 3. อัปเดตอีเมล (อนุญาตเฉพาะอาจารย์, เจ้าหน้าที่, แอดมิน — ห้ามนักศึกษาแก้ไข)
        // [บล็อกตรวจสอบความซ้ำซ้อนของอีเมลอย่างเข้มงวด — ถ้าซ้ำจะไม่สามารถเซฟได้เด็ดขาด]
        if ($role !== 'student' && $request->has('email')) {
            $inputEmail = trim($request->input('email'));
            if ($inputEmail !== '') {
                // 1) เช็กซ้ำในตาราง admins (ยกเว้นของตนเอง)
                $dupAdminEmail = Authmodel::where('id', '!=', $userId)
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower($inputEmail)])
                    ->exists();

                // 2) เช็กซ้ำข้ามตารางกับตาราง student (นักศึกษา)
                $dupStudentEmail = Studentmodel::whereRaw('LOWER(TRIM(email)) = ?', [strtolower($inputEmail)])
                    ->exists();

                if ($dupAdminEmail || $dupStudentEmail) {
                    return redirect()->back()
                        ->withInput()
                        ->with('result', 'duplicate')
                        ->with('message', 'อีเมล "' . $inputEmail . '" มีอยู่ในระบบแล้ว ไม่สามารถใช้อีเมลซ้ำได้');
                }
            }
            $user->email = $inputEmail !== '' ? $inputEmail : null;
            session(['email' => $user->email]);
        }

        // 4. อัปเดตรหัสผ่าน (ถ้ามีการกรอกรหัสผ่านใหม่)
        if ($request->filled('password')) {
            $plainPass = $request->input('password');
            $user->password = Hash::make($plainPass);
            $user->real_pass = $plainPass;
        }

        // [บล็อกอัปเดตหรือลบรูปโปรไฟล์]
        // ก่อนหน้า: ตรวจสอบและอัปเดตข้อมูลบัญชีทั่วไปและรหัสผ่านเสร็จแล้ว
        // ทำงาน: หากมีการอัปโหลดรูปใหม่จะบันทึกรูปและลบรูปเก่า หรือหากส่ง remove_profile_picture == 1 จะลบรูปเดิมทิ้งและเซตค่าเป็น NULL
        // ถัดไป: ทำการบันทึก $user->save() และ redirect กลับหน้าเดิมพร้อมแจ้งเตือนผลลัพธ์
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');

            // ลบรูปเดิมถ้ามี
            if ($user->profile_picture && file_exists(public_path($user->profile_picture))) {
                @unlink(public_path($user->profile_picture));
            }

            $extension = $file->getClientOriginalExtension() ?: 'jpg';

            if ($role === 'student') {
                // คำนวณปีโครงงาน (เช่น 2569) หรือปีปัจจุบันตามโครงสร้างเดียวกับ document/student/project
                $year = null;
                $studentId = $user->student_id ?? $user->username ?? $user->id;

                $pm = DB::table('project_members')->where('student_id', $studentId)->first();
                if ($pm) {
                    $proj = DB::table('projects')->where('id', $pm->project_id)->first();
                    if ($proj && !empty($proj->project_year) && (int)$proj->project_year >= 2500) {
                        $year = (string)$proj->project_year;
                    }
                }

                if (!$year) {
                    $year = (string)(date('Y') + 543);
                }

                $destPath = public_path("profile_image/student/{$year}");
                if (!file_exists($destPath)) {
                    mkdir($destPath, 0755, true);
                }

                // รูปแบบชื่อไฟล์: {รหัสนักศึกษา}_{ปี}_{เดือน}_{วัน}.ext (เช่น 6604101356_2026_12_07.jpg)
                $fileName = $studentId . '_' . date('Y_m_d') . '.' . $extension;
                $file->move($destPath, $fileName);

                $relativePic = "profile_image/student/{$year}/{$fileName}";
            } else {
                $subFolder = 'teacherandofficer';
                $destPath = public_path("profile_image/{$subFolder}");
                if (!file_exists($destPath)) {
                    mkdir($destPath, 0755, true);
                }
                // รูปแบบชื่อไฟล์: {id}_{ปี}_{เดือน}_{วัน}.ext (เช่น 5_2026_12_07.jpg)
                $fileName = $user->id . '_' . date('Y_m_d') . '.' . $extension;
                $file->move($destPath, $fileName);
                $relativePic = "profile_image/{$subFolder}/{$fileName}";
            }

            $user->profile_picture = $relativePic;
            session(['profile_picture' => $relativePic]);
        } elseif ($request->input('remove_profile_picture') == '1') {
            // ลบรูปภาพเดิมออกจากเครื่องและเซตเป็นค่าว่าง
            if ($user->profile_picture && file_exists(public_path($user->profile_picture))) {
                @unlink(public_path($user->profile_picture));
            }
            $user->profile_picture = null;
            session(['profile_picture' => null]);
        }

        $user->save();

        // [บล็อก Log: บันทึกประวัติการแก้ไขโปรไฟล์ส่วนตัว]
        // ก่อนหน้า: บันทึกข้อมูลโปรไฟล์/รูปภาพ/รหัสผ่านลงฐานข้อมูลแล้ว
        // ถัดไป: redirect กลับหน้าเดิมพร้อมข้อความแจ้งเตือน
        SystemLogmodel::record(
            'profile_update',
            "ผู้ใช้งาน ({$user->name}) อัปเดตข้อมูลโปรไฟล์ส่วนตัว" . ($request->filled('password') ? ' (เปลี่ยนรหัสผ่านด้วย)' : ''),
            $user->id,
            $role,
            $user->name ?? $user->username ?? $user->student_id
        );

        return redirect()->back()
            ->with('result', 'editinfo')
            ->with('message', 'อัปเดตข้อมูลบัญชีผู้ใช้งานเรียบร้อยแล้ว');
    }

    /**
     * [บล็อกสวมสิทธิ์เป็นผู้ใช้ (User Impersonation)]
     * ก่อนหน้า: แอดมินคลิกปุ่มเข้าสู่ระบบในฐานะผู้ใช้จากตารางหน้ารายการ
     * การทำงาน: ตรวจสอบสิทธิ์แอดมิน สำรอง Session แอดมินไว้ แล้วสลับ Session เป็นผู้ใช้เป้าหมาย
     * ถัดไป: นำทางไปยัง Dashboard ตามบทบาทของผู้ใช้นั้น พร้อมแสดงแถบสลับกลับ
     */
    public function impersonate($type, $id)
    {
        $currentRole = session('role');
        $isImpersonating = session()->has('impersonator_admin');

        // สิทธิ์เฉพาะแอดมิน หรือคนที่กำลังอยู่ในโหมดสวมสิทธิ์อยู่เท่านั้น
        if ($currentRole !== 'admin' && !$isImpersonating) {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงฟังก์ชันนี้');
        }

        // ค้นหาข้อมูลผู้ใช้เป้าหมาย
        $targetUser = null;
        if ($type === 'student') {
            $targetUser = Studentmodel::find($id);
            if ($targetUser) {
                $targetUser->role = 'student';
            }
        } else {
            $targetUser = Authmodel::find($id);
        }

        if (!$targetUser) {
            return redirect()->back()
                ->with('result', 'false')
                ->with('message', 'ไม่พบบัญชีผู้ใช้งานที่ต้องการเข้าใช้งาน');
        }

        // ป้องกันไม่ให้แอดมินสวมสิทธิ์บัญชีแอดมินด้วยกัน หรือสวมสิทธิ์บัญชีเดิมของตนเอง
        if (($targetUser->role ?? '') === 'admin') {
            return redirect()->back()
                ->with('result', 'false')
                ->with('message', 'ไม่สามารถสวมสิทธิ์เข้าใช้งานบัญชีผู้ดูแลระบบ (Admin) ได้');
        }

        // ป้องกันไม่ให้สวมสิทธิ์บัญชีเจ้าหน้าที่ทั่วไปที่ไม่มีสิทธิ์
        if (($targetUser->role ?? '') === 'officer' && (($targetUser->officer_duty ?? 'none') === 'none' || empty($targetUser->officer_duty))) {
            return redirect()->back()
                ->with('result', 'warning')
                ->with('message', 'ไม่สามารถสวมสิทธิ์เข้าใช้งานบัญชีนี้ได้ เนื่องจากถูกกำหนดเป็น "เจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์)"');
        }

        // ดึงข้อมูลแอดมินที่กำลังกดสวมสิทธิ์ไว้ก่อนสลับ Session
        $adminId   = session('id');
        $adminName = session('name') ?? (session('username') ?? 'ผู้ดูแลระบบ');

        // บันทึก Session เดิมของแอดมินไว้ในกระเป๋าสำรอง (เก็บเฉพาะการสวมสิทธิ์ครั้งแรก)
        if (!$isImpersonating) {
            session(['impersonator_admin' => [
                'id'              => session('id'),
                'user_id'         => session('user_id'),
                'username'        => session('username'),
                'name'            => session('name'),
                'role'            => session('role'),
                'base_role'       => session('base_role', 'admin'),
                'is_admin'        => (bool)session('is_admin', false),
                'email'           => session('email'),
                'phone'           => session('phone'),
                'profile_picture' => session('profile_picture'),
                'from_url'        => url()->previous() ?: url('/pc-csmju'),
            ]]);
        }

        // สลับ Session เป็นผู้ใช้เป้าหมาย
        $this->createAdminSession($targetUser);

        // [บล็อก: บันทึก System Log เหตุการณ์สวมสิทธิ์ผู้ใช้]
        \App\Models\SystemLogmodel::record(
            'impersonate',
            "แอดมิน {$adminName} สวมสิทธิ์เข้าใช้งานบัญชี: {$targetUser->name} (" . ($targetUser->role ?? 'student') . ")",
            $adminId,
            'admin',
            $adminName,
            'success'
        );

        Log::info('Admin impersonated user ID: ' . $targetUser->id . ' (Role: ' . ($targetUser->role ?? 'student') . ')');

        return $this->redirectByRole($targetUser->role ?? 'student')
            ->with('result', 'true')
            ->with('message', 'เข้าสู่ระบบในฐานะ "' . $targetUser->name . '" สำเร็จ');
    }

    /**
     * [บล็อกออกจากโหมดสวมสิทธิ์ (Exit Impersonation)]
     * ก่อนหน้า: ผู้ใช้กดปุ่ม 'สลับกลับเป็นแอดมิน' บนแถบแจ้งเตือนด้านบน
     * การทำงาน: คืนค่า Session เดิมของแอดมิน และล้าง Session ชั่วคราวทิ้ง
     * ถัดไป: พากลับไปยังหน้าเดิมของแอดมิน
     */
    public function stopImpersonate()
    {
        if (!session()->has('impersonator_admin')) {
            return redirect('/pc-csmju');
        }

        $adminData = session('impersonator_admin');
        $redirectUrl = $adminData['from_url'] ?? url('/pc-csmju');

        // คืนค่า Session แอดมินเดิม
        session([
            'logged_in'       => true,
            'id'              => $adminData['id'],
            'user_id'         => $adminData['user_id'],
            'student_id'      => null,
            'username'        => $adminData['username'],
            'name'            => $adminData['name'],
            'role'            => $adminData['role'],
            'base_role'       => $adminData['base_role'] ?? ($adminData['role'] ?? 'admin'),
            'is_admin'        => (bool)($adminData['is_admin'] ?? false),
            'email'           => $adminData['email'],
            'phone'           => $adminData['phone'],
            'profile_picture' => $adminData['profile_picture'],
        ]);

        // ลบตัวแปรสำรอง
        session()->forget('impersonator_admin');

        // [บล็อก: บันทึก System Log เหตุการณ์สลับกลับสู่บัญชีแอดมิน]
        $adminId   = $adminData['id'] ?? null;
        $adminName = $adminData['name'] ?? ($adminData['username'] ?? 'ผู้ดูแลระบบ');
        \App\Models\SystemLogmodel::record(
            'impersonate',
            "แอดมิน {$adminName} สิ้นสุดการสวมสิทธิ์และสลับกลับสู่บัญชีผู้ดูแลระบบ",
            $adminId,
            'admin',
            $adminName,
            'success'
        );

        Log::info('Admin exited impersonation and returned to ID: ' . $adminData['id']);

        return redirect($redirectUrl)
            ->with('result', 'true')
            ->with('message', 'สลับกลับสู่บัญชีผู้ดูแลระบบ (Admin) เรียบร้อยแล้ว');
    }

    /*
    |--------------------------------------------------------------------------
    | บล็อก: ตรวจสอบและดึงอีเมลจากฐานข้อมูลสำหรับระบบลืมรหัสผ่าน
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เมื่อผู้ใช้กรอกรหัสนักศึกษาใน Modal 1 แล้วกดปุ่ม "ยืนยันส่งคำขอ"
    | • การทำงาน: ค้นหาในตาราง student (ด้วย student_id หรือ email) เพื่อดึงอีเมลจริง
    |             หากไม่พบจะค้นหาในตาราง admins เผื่อเป็นบัญชีอาจารย์/เจ้าหน้าที่
    | • ส่งผลต่อ: ส่ง JSON ข้อมูลอีเมลจริงและชื่อกลับไปแสดงผลบน Modal 2
    */
    public function checkForgotPassword(Request $request)
    {
        $identifier = trim((string)$request->input('identifier', ''));

        if (empty($identifier)) {
            return response()->json([
                'success' => false,
                'message' => 'กรุณากรอกรหัสนักศึกษา หรือ อีเมล'
            ], 422);
        }

        // 1. ค้นหาในตาราง student ก่อนตามคำสั่ง
        $student = DB::table('student')
            ->where('student_id', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($student) {
            if (empty($student->email)) {
                return response()->json([
                    'success' => false,
                    'message' => "พบบัญชีนักศึกษา ({$student->name}) แต่ยังไม่ได้ระบุอีเมลในระบบ กรุณาติดต่อผู้ดูแลระบบ"
                ], 422);
            }

            // [บล็อก: สร้างโทเค็นรีเซ็ตรหัสผ่านและดำเนินการส่งอีเมลจริง]
            // • ก่อนหน้า: ตรวจพบอีเมลของนักศึกษาในตาราง student เรียบร้อยแล้ว
            // • การทำงาน: สุ่ม Token 64 ตัวอักษร บันทึกลง password_reset_tokens พร้อมเวลาปัจจุบัน และส่งอีเมลพร้อมปุ่มตั้งรหัสผ่านใหม่
            // • ถัดไป: ส่งผลลัพธ์ JSON กลับไปให้หน้าบ้านเปิด Modal 2 พร้อมแสดงอีเมลจริง
            $mailSent = false;
            try {
                // สร้างตาราง password_reset_tokens อัตโนมัติหากยังไม่มีในฐานข้อมูล
                if (!Schema::hasTable('password_reset_tokens')) {
                    Schema::create('password_reset_tokens', function (Blueprint $table) {
                        $table->string('email')->primary();
                        $table->string('token');
                        $table->timestamp('created_at')->nullable();
                    });
                }

                $token = 'reset_' . Str::random(58);
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $student->email],
                    ['token' => $token, 'created_at' => now()]
                );

                $recipientEmail = $student->email;
                $studentName    = $student->name;
                $studentId      = $student->student_id;
                $resetUrl       = url('/reset-password/' . $token . '?email=' . urlencode($recipientEmail));
                $loginUrl       = url('/login');

                Mail::send([], [], function ($message) use ($recipientEmail, $studentName, $studentId, $resetUrl, $loginUrl) {
                    $html = "
                    <div style='font-family: Arial, sans-serif; max-width: 540px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                        <div style='text-align: center; margin-bottom: 20px;'>
                            <h2 style='color: #0A2540; margin: 0;'>CS-DocProject</h2>
                            <p style='color: #64748b; font-size: 13px; margin: 4px 0 0 0;'>ระบบฐานข้อมูลโครงงาน สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้</p>
                        </div>
                        <div style='padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;'>
                            <h3 style='color: #1e293b; margin: 0 0 10px 0; font-size: 15px;'>เรียนคุณ {$studentName} (รหัสนักศึกษา: {$studentId})</h3>
                            <p style='color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 16px 0;'>
                                ระบบได้รับคำขอสำหรับการตั้งรหัสผ่านใหม่ในระบบ CS-DocProject เรียบร้อยแล้ว หากคุณเป็นผู้ส่งคำขอ กรุณากดปุ่มด้านล่างเพื่อดำเนินการตั้งรหัสผ่านใหม่ของคุณ:
                            </p>
                            <div style='text-align: center; margin: 24px 0;'>
                                <a href='{$resetUrl}' style='background: #2563EB; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);'>
                                    ตั้งรหัสผ่านใหม่
                                </a>
                            </div>
                            <p style='color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 16px 0; text-align: center;'>
                                หากปุ่มไม่ทำงาน สามารถคัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์:<br>
                                <a href='{$resetUrl}' style='color: #2563EB;'>{$resetUrl}</a>
                            </p>
                            <p style='color: #dc2626; font-size: 11.5px; margin: 0; text-align: center; font-weight: 500; line-height: 1.5;'>
                                *ลิงก์สำหรับตั้งรหัสผ่านใหม่นี้มีอายุการใช้งาน 3 วัน และใช้งานได้เพียงครั้งเดียวเท่านั้น<br>
                                (หากลิงก์หมดอายุ สามารถเข้าเว็บ <a href='{$loginUrl}' style='color: #2563EB;'>{$loginUrl}</a> แล้วกด \"ลืมรหัสผ่าน\" เพื่อรับลิงก์ใหม่ได้)
                            </p>
                        </div>
                        <div style='text-align: center; color: #94a3b8; font-size: 11px; margin-top: 20px;'>
                            อีเมลนี้ส่งจากระบบอัตโนมัติ กรุณาอย่าตอบกลับ
                        </div>
                    </div>";

                    $message->to($recipientEmail)
                            ->subject('คำขอตั้งรหัสผ่านใหม่ — ระบบ CS-DocProject MJU')
                            ->html($html);
                });
                $mailSent = true;

                // [บล็อก: บันทึก Log การส่งอีเมลขอรีเซ็ตรหัสผ่านของนักศึกษา]
                // • ก่อนหน้า: Mail::send ส่งเมลสำเร็จ
                // • การทำงาน: บันทึก action_type = 'password_reset' ลง system_logs
                // • ถัดไป: ส่ง JSON แจ้งผลลัพธ์สำเร็จไปยังหน้าบ้าน
                SystemLogmodel::record('password_reset', "ส่งอีเมลคำขอตั้งรหัสผ่านใหม่ไปยัง: {$recipientEmail} (รหัส: {$studentId})", $student->id, 'student', $student->name, 'success');
                Log::info("Forgot password reset link sent successfully to student: {$recipientEmail} (ID: {$studentId})");
            } catch (\Throwable $e) {
                Log::error("Failed to send forgot password email to {$student->email}: " . $e->getMessage());
            }

            return response()->json([
                'success'    => true,
                'role'       => 'student',
                'name'       => $student->name,
                'student_id' => $student->student_id,
                'email'      => $student->email,
                'mail_sent'  => $mailSent,
            ]);
        }

        // 2. ค้นหาในตาราง admins เผื่อเป็นอาจารย์หรือเจ้าหน้าที่
        $admin = DB::table('admins')
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($admin) {
            if (empty($admin->email)) {
                return response()->json([
                    'success' => false,
                    'message' => "พบบัญชี ({$admin->name}) แต่ยังไม่ได้ระบุอีเมลในระบบ กรุณาติดต่อผู้ดูแลระบบ"
                ], 422);
            }

            $mailSent = false;
            try {
                if (!Schema::hasTable('password_reset_tokens')) {
                    Schema::create('password_reset_tokens', function (Blueprint $table) {
                        $table->string('email')->primary();
                        $table->string('token');
                        $table->timestamp('created_at')->nullable();
                    });
                }

                $token = 'reset_' . Str::random(58);
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $admin->email],
                    ['token' => $token, 'created_at' => now()]
                );

                $recipientEmail = $admin->email;
                $adminName      = $admin->name;
                $resetUrl       = url('/reset-password/' . $token . '?email=' . urlencode($recipientEmail));
                $loginUrl       = url('/login');

                Mail::send([], [], function ($message) use ($recipientEmail, $adminName, $resetUrl, $loginUrl) {
                    $html = "
                    <div style='font-family: Arial, sans-serif; max-width: 540px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                        <div style='text-align: center; margin-bottom: 20px;'>
                            <h2 style='color: #0A2540; margin: 0;'>CS-DocProject</h2>
                            <p style='color: #64748b; font-size: 13px; margin: 4px 0 0 0;'>ระบบฐานข้อมูลโครงงาน สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้</p>
                        </div>
                        <div style='padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;'>
                            <h3 style='color: #1e293b; margin: 0 0 10px 0; font-size: 15px;'>เรียนคุณ {$adminName}</h3>
                            <p style='color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 16px 0;'>
                                ระบบได้รับคำขอสำหรับการตั้งรหัสผ่านใหม่ในระบบ CS-DocProject เรียบร้อยแล้ว กรุณากดปุ่มด้านล่างเพื่อดำเนินการตั้งรหัสผ่านใหม่ของคุณ:
                            </p>
                            <div style='text-align: center; margin: 24px 0;'>
                                <a href='{$resetUrl}' style='background: #2563EB; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;'>
                                    ตั้งรหัสผ่านใหม่
                                </a>
                            </div>
                            <p style='color: #dc2626; font-size: 11.5px; margin: 0; text-align: center; line-height: 1.5;'>
                                *ลิงก์สำหรับตั้งรหัสผ่านใหม่นี้มีอายุการใช้งาน 3 วัน และใช้งานได้เพียงครั้งเดียวเท่านั้น<br>
                                (หากลิงก์หมดอายุ สามารถเข้าเว็บ <a href='{$loginUrl}' style='color: #2563EB;'>{$loginUrl}</a> แล้วกด \"ลืมรหัสผ่าน\" เพื่อรับลิงก์ใหม่ได้)
                            </p>
                        </div>
                        <div style='text-align: center; color: #94a3b8; font-size: 11px; margin-top: 20px;'>
                            อีเมลนี้ส่งจากระบบอัตโนมัติ กรุณาอย่าตอบกลับ
                        </div>
                    </div>";

                    $message->to($recipientEmail)
                            ->subject('คำขอตั้งรหัสผ่านใหม่ — ระบบ CS-DocProject MJU')
                            ->html($html);
                });
                $mailSent = true;

                // [บล็อก: บันทึก Log การส่งอีเมลขอรีเซ็ตรหัสผ่านของบุคลากร/แอดมิน]
                // • ก่อนหน้า: Mail::send ส่งเมลสำเร็จ
                // • การทำงาน: บันทึก action_type = 'password_reset' ลง system_logs
                // • ถัดไป: ส่ง JSON แจ้งผลลัพธ์สำเร็จไปยังหน้าบ้าน
                SystemLogmodel::record('password_reset', "ส่งอีเมลคำขอตั้งรหัสผ่านใหม่ไปยัง: {$recipientEmail}", $admin->id, $admin->role ?? 'officer', $admin->name, 'success');
            } catch (\Throwable $e) {
                Log::error("Failed to send admin reset password email to {$admin->email}: " . $e->getMessage());
            }

            return response()->json([
                'success'    => true,
                'role'       => $admin->role ?? 'officer',
                'name'       => $admin->name,
                'student_id' => null,
                'email'      => $admin->email,
                'mail_sent'  => $mailSent,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'ไม่พบข้อมูลบัญชีผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบรหัสนักศึกษาหรืออีเมลอีกครั้ง'
        ], 404);
    }

    /**
     * [บล็อก: แสดงหน้าจอตั้งรหัสผ่านใหม่สำหรับนักศึกษา/บุคลากร]
     * • ก่อนหน้า: ผู้ใช้งานกดลิงก์จากอีเมลที่มีรูปแบบ /reset-password/{token}?email=...
     * • การทำงาน: ตรวจสอบความถูกต้องของ Token ในตาราง password_reset_tokens และเช็กเวลาว่าเกิน 7 วันหรือไม่
     * • ถัดไป: หากผ่าน จะแสดง View reset_password หากไม่ผ่านจะ Redirect ไปหน้า Login พร้อมแจ้งเตือน
     */
    public function showResetPasswordForm($token, Request $request)
    {
        $email = $request->query('email');

        if (!$token || !$email) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'ลิงก์สำหรับตั้งรหัสผ่านใหม่ไม่ถูกต้อง');
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'ลิงก์สำหรับตั้งรหัสผ่านใหม่หมดอายุหรือไม่ถูกต้อง');
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$record) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'ลิงก์ตั้งรหัสผ่านใหม่นี้ถูกใช้งานไปแล้ว หรือไม่ถูกต้องในระบบ');
        }

        // ตรวจสอบอายุ Token (ตั้งรหัสผ่านครั้งแรก setup_ = 30 วัน / ลืมรหัสผ่าน reset_ = 3 วัน)
        $maxDays = str_starts_with((string)$token, 'setup_') ? 30 : 3;
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if (abs($createdAt->diffInDays(now())) > $maxDays) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', "ลิงก์ตั้งรหัสผ่านนี้หมดอายุแล้ว (เกิน {$maxDays} วัน) กรุณากด \"ลืมรหัสผ่าน\" ที่หน้าเข้าสู่ระบบเพื่อรับลิงก์ใหม่");
        }

        // ค้นหาข้อมูลผู้ใช้เพื่อส่งไปแสดงบนหน้าจอ
        $user = DB::table('student')->where('email', $email)->first();
        $isStudent = true;
        if (!$user) {
            $user = DB::table('admins')->where('email', $email)->first();
            $isStudent = false;
        }

        $name = $user ? $user->name : 'ผู้ใช้งาน';
        $studentId = ($isStudent && $user) ? ($user->student_id ?? null) : null;

        return view('reset_password', compact('token', 'email', 'name', 'studentId'));
    }

    /**
     * [บล็อก: ประมวลผลการบันทึกรหัสผ่านใหม่ลงฐานข้อมูล]
     * • ก่อนหน้า: ผู้ใช้งานกรอกรหัสผ่านใหม่และยืนยันรหัสผ่านใหม่จากหน้า reset_password
     * • การทำงาน: ตรวจสอบ Token, ความปลอดภัยของรหัสผ่าน (ขั้นต่ำ 6 ตัว), ทำการ Hash และบันทึกลงตาราง student/admins
     * • ถัดไป: ลบ Token ออกจาก password_reset_tokens ทันที (ป้องกันการใช้ซ้ำ) และ Redirect กลับหน้า /login พร้อมแจ้งความสำเร็จ
     */
    public function handleResetPassword(Request $request)
    {
        /* ========================================================
         * บล็อกการทำงาน: ตรวจสอบความถูกต้องของรหัสผ่านใหม่ (Reset Password Validation)
         * ลำดับการทำงาน:
         * 1. ตรวจสอบ Token และ Email ว่ามีอยู่จริง
         * 2. ตรวจสอบรหัสผ่านใหม่: ความยาวขั้นต่ำ 8 ตัว, ต้องมีตัวเลข (0-9) และอักขระพิเศษ ([\W_]) พร้อมยืนยันตรงกัน
         * ======================================================== */
        $request->validate([
            'token'                 => 'required|string',
            'email'                 => 'required|email',
            'password'              => [
                'required',
                'string',
                'min:8',
                'regex:/[0-9]/',
                'regex:/[\W_]/',
                'confirmed'
            ],
            'password_confirmation' => 'required|string',
        ], [
            'token.required'                 => 'ข้อมูลโทเค็นไม่ถูกต้อง',
            'email.required'                 => 'กรุณาระบุอีเมล',
            'email.email'                    => 'รูปแบบอีเมลไม่ถูกต้อง',
            'password.required'              => 'กรุณากรอกรหัสผ่านใหม่',
            'password.min'                   => 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
            'password.regex'                 => 'รหัสผ่านใหม่ต้องมีตัวเลข (0-9) และอักขระพิเศษอย่างน้อยอย่างละ 1 ตัว (เช่น @, #, $, !, _)',
            'password.confirmed'             => 'การยืนยันรหัสผ่านไม่ตรงกับรหัสผ่านใหม่',
            'password_confirmation.required' => 'กรุณายืนยันรหัสผ่านใหม่อีกครั้ง',
        ]);

        $token       = $request->input('token');
        $email       = $request->input('email');
        $newPassword = $request->input('password');

        if (!Schema::hasTable('password_reset_tokens')) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'เซสชันการตั้งรหัสผ่านหมดอายุ');
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$record) {
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', 'ลิงก์ตั้งรหัสผ่านใหม่นี้ถูกใช้งานไปแล้ว หรือไม่ถูกต้อง');
        }

        // ตรวจสอบอายุ Token (ตั้งรหัสผ่านครั้งแรก setup_ = 30 วัน / ลืมรหัสผ่าน reset_ = 3 วัน)
        $maxDays = str_starts_with((string)$token, 'setup_') ? 30 : 3;
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if (abs($createdAt->diffInDays(now())) > $maxDays) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return redirect('/login')
                ->with('result', 'false')
                ->with('message', "ลิงก์ตั้งรหัสผ่านนี้หมดอายุแล้ว (เกิน {$maxDays} วัน) กรุณากด \"ลืมรหัสผ่าน\" ที่หน้าเข้าสู่ระบบเพื่อรับลิงก์ใหม่");
        }

        // ตรวจสอบและอัปเดตรหัสผ่านในตาราง student ก่อน
        $student = DB::table('student')->where('email', $email)->first();
        if ($student) {
            DB::table('student')->where('id', $student->id)->update([
                'password'   => Hash::make($newPassword),
                'real_pass'  => $newPassword,
                'updated_at' => now(),
            ]);
        } else {
            // หากไม่ใช่ student ตรวจสอบในตาราง admins
            $admin = DB::table('admins')->where('email', $email)->first();
            if ($admin) {
                DB::table('admins')->where('id', $admin->id)->update([
                    'password'   => Hash::make($newPassword),
                    'real_pass'  => $newPassword,
                    'updated_at' => now(),
                ]);
            } else {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'false')
                    ->with('message', 'ไม่พบบัญชีผู้ใช้งานที่ผูกกับอีเมลนี้ในระบบ');
            }
        }

        // ลบ Token ออกหลังจากใช้งานสำเร็จ เพื่อให้ลิงก์ใช้ได้เพียงครั้งเดียวเท่านั้น
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect('/login')
            ->with('result', 'true')
            ->with('message', 'ตั้งรหัสผ่านใหม่สำเร็จเรียบร้อยแล้ว กรุณาเข้าสู่ระบบด้วยรหัสผ่านใหม่');
    }

    /**
     * [บล็อก: สลับโหมดการใช้งานระหว่าง อาจารย์/เจ้าหน้าที่ <-> แอดมิน สำหรับผู้ที่มีสิทธิ์ is_admin]
     * • ก่อนหน้า: อาจารย์หรือเจ้าหน้าที่ที่มี is_admin = 1 กดปุ่มสลับโหมดบน Navbar
     * • ทำงาน: ตรวจสอบสิทธิ์จริงจากตาราง admins แล้วสลับ session('role') ระหว่างบทบาทเดิมกับ 'admin'
     * • ถัดไป: Redirect ไปยังหน้าหลักของโหมดนั้น (/pc-csmju/admin/dashboard, /teacher หรือ /officer)
     */
    public function switchMode(Request $request)
    {
        if (!session('logged_in') || !session('id') || session()->has('impersonator_admin')) {
            return redirect('/login');
        }

        $account = DB::table('admins')->where('id', session('id'))->first();
        if (!$account || !in_array($account->role, ['teacher', 'officer'], true) || empty($account->is_admin)) {
            return redirect()->back()
                ->with('result', 'false')
                ->with('message', 'บัญชีนี้ไม่มีสิทธิ์สลับโหมดผู้ดูแลระบบ');
        }

        $baseRole = $account->role;
        $baseRoleLabel = ($baseRole === 'officer') ? 'เจ้าหน้าที่' : 'อาจารย์';
        $currentMode = session('role', $baseRole);
        $nextMode = ($currentMode === 'admin') ? $baseRole : 'admin';

        session([
            'role'            => $nextMode,
            'base_role'       => $baseRole,
            'is_admin'        => true,
            'name'            => $account->name,
            'username'        => $account->username,
            'email'           => $account->email,
            'profile_picture' => $account->profile_picture,
        ]);

        // [บล็อก Log: บันทึกประวัติการสลับโหมดสิทธิ์ อาจารย์/เจ้าหน้าที่ <-> แอดมิน]
        // ก่อนหน้า: อัปเดต session('role') เป็นโหมดเป้าหมายแล้ว
        // ถัดไป: redirect ไปยังหน้าหลักของโหมดนั้น
        SystemLogmodel::record(
            'role_switch',
            "{$baseRoleLabel} ({$account->name}) สลับโหมดจาก " . ($currentMode === 'admin' ? "แอดมิน → {$baseRoleLabel}" : "{$baseRoleLabel} → แอดมิน"),
            $account->id,
            $baseRole,
            $account->name
        );

        if ($nextMode === 'admin') {
            return redirect()->route('admin.dashboard')
                ->with('result', 'true')
                ->with('message', 'สลับเข้าสู่โหมดผู้ดูแลระบบ (Admin) เรียบร้อยแล้ว');
        }

        return redirect($baseRole === 'officer' ? '/officer' : '/teacher')
            ->with('result', 'true')
            ->with('message', "สลับกลับสู่โหมด{$baseRoleLabel}เรียบร้อยแล้ว");
    }
}
