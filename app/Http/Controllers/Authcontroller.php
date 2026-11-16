<?php

namespace App\Http\Controllers;

use App\Models\Authmodel;
use App\Models\admin\Studentmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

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
                $this->createAdminSession($user);
                Log::info('User auto-logged in via users_remember cookie: ' . $user->username . ' (Role: ' . $user->role . ')');
                return $this->redirectByRole($user->role);
            } else {
                // ค้นหาในบัญชีนักศึกษา
                $student = Studentmodel::find($userId);
                if ($student && ($student->status === '1' || $student->status === 1)) {
                    $student->role = 'student';
                    $this->createAdminSession($student);
                    Log::info('Student auto-logged in via users_remember cookie: ' . $student->username);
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

        $user = Authmodel::where('username', $username)->first();

        if (!$user) {
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'ไม่พบบัญชีผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบใหม่อีกครั้ง');
        }

        if ($user->status !== '1' && $user->status !== 1) {
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบหลัก');
        }

        if (!$this->verifyPassword($user, $password)) {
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

        // 1. ค้นหาในตาราง admins ก่อน (teacher, officer)
        $user = Authmodel::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        // 2. หากไม่พบใน admins ให้ค้นหาในตาราง student (username, student_id, email)
        if (!$user) {
            $user = Studentmodel::where('username', $username)
                ->orWhere('student_id', $username)
                ->orWhere('email', $username)
                ->first();
            if ($user) {
                $user->role = 'student';
            }
        }

        if (!$user) {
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
            return redirect()->back()
                ->withInput($request->only('username'))
                ->with('result', 'loginblock')
                ->with('message', 'บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
        }

        if (!$this->verifyPassword($user, $password)) {
            return redirect()->back()
                ->withInput($request->only('username', 'remember'))
                ->with('result', 'loginfail')
                ->with('message', 'รหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
        }

        // จัดการล็อกอินและจำการเข้าสู่ระบบผ่าน users_remember, user_remember_username และ user_remember_password
        $this->handleLoginSuccess($user, $request, 'users_remember', 'user_remember_username', 'user_remember_password');

        return $this->redirectByRole($user->role)
            ->with('result', 'wellcome')
            ->with('message', 'ยินดีต้อนรับคุณ ' . ($user->name ?? $user->username) . ' เข้าสู่ระบบสำเร็จ');
    }

    /**
     * ออกจากระบบ (Logout)
     */
    public function logout(Request $request)
    {
        $wasAdmin = (session('role') === 'admin');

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

        if ($request->has('remember')) {
            Cookie::queue($cookieName, $user->id, 60 * 24 * 30);
            Cookie::queue($usernameCookieName, $user->username, 60 * 24 * 30);
            Cookie::queue($passwordCookieName, $request->input('password'), 60 * 24 * 30);
        } else {
            Cookie::queue(Cookie::forget($cookieName));
            Cookie::queue(Cookie::forget($usernameCookieName));
            Cookie::queue(Cookie::forget($passwordCookieName));
        }

        try {
            $user->update(['last_login_at' => now()]);
        } catch (\Exception $e) {
            Log::warning('Cannot update last_login_at: ' . $e->getMessage());
        }

        Log::info('Login successful: ' . $user->username . ' (Role: ' . $user->role . ')');
    }

    /**
     * Helper สร้าง Session
     */
    private function createAdminSession($user)
    {
        session([
            'logged_in'       => true,
            'id'              => $user->id,
            'user_id'         => $user->id,
            'student_id'      => $user->student_id ?? null,
            'username'        => $user->username,
            'name'            => $user->name,
            'role'            => $user->role ?? 'student',
            'email'           => $user->email,
            'phone'           => $user->phone ?? null,
            'profile_picture' => $user->profile_picture,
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

        $rules = [
            'username' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'password' => 'nullable|string|min:4|confirmed',
        ];

        // ถ้าเป็น teacher, officer, admin อนุญาตให้เปลี่ยน email ได้ และตรวจ unique
        if ($role !== 'student') {
            $rules['email'] = 'nullable|email|max:100|unique:admins,email,' . $userId;
        }

        $request->validate($rules, [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username)',
            'username.max' => 'ชื่อผู้ใช้งานต้องไม่เกิน 50 ตัวอักษร',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique' => 'อีเมลนี้ถูกใช้งานในระบบแล้ว กรุณาใช้อีเมลอื่น',
            'password.min' => 'รหัสผ่านต้องมีความยาวอย่างน้อย 4 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน',
            'profile_picture.image' => 'ไฟล์รูปโปรไฟล์ต้องเป็นรูปภาพเท่านั้น',
            'profile_picture.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 5MB',
        ]);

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

        // ตรวจสอบความซ้ำซ้อนของ username ข้ามทั้ง 2 ตาราง (admins และ student)
        $newUsername = trim($request->input('username'));

        $duplicateAdmin = Authmodel::where('username', $newUsername)
            ->when($role !== 'student', function ($q) use ($userId) {
                return $q->where('id', '!=', $userId);
            })
            ->exists();

        $duplicateStudent = Studentmodel::where(function ($query) use ($newUsername) {
                $query->where('username', $newUsername)
                      ->orWhere('student_id', $newUsername);
            })
            ->when($role === 'student', function ($q) use ($userId) {
                return $q->where('id', '!=', $userId);
            })
            ->exists();

        if ($duplicateAdmin || $duplicateStudent) {
            return redirect()->back()
                ->withInput()
                ->with('result', 'duplicate')
                ->with('message', 'ชื่อผู้ใช้งาน (Username) นี้มีผู้ใช้งานแล้วในระบบ กรุณาเลือกชื่ออื่น');
        }

        // 1. อัปเดต Username
        $user->username = $newUsername;
        session(['username' => $newUsername]);

        // 2. อัปเดตเบอร์โทร
        $user->phone = trim($request->input('phone'));
        session(['phone' => $user->phone]);

        // 3. อัปเดตอีเมล (อนุญาตเฉพาะอาจารย์, เจ้าหน้าที่, แอดมิน — ห้ามนักศึกษาแก้ไข)
        if ($role !== 'student' && $request->filled('email')) {
            $user->email = trim($request->input('email'));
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

                // รูปแบบชื่อไฟล์: {รหัสนักศึกษา}_{วันที่}_{เวลา}.ext (เช่น 6604101356_20261013_033330.jpg)
                $fileName = $studentId . '_' . date('Ymd_His') . '.' . $extension;
                $file->move($destPath, $fileName);

                $relativePic = "profile_image/student/{$year}/{$fileName}";
            } else {
                $subFolder = 'teacherandofficer';
                $destPath = public_path("profile_image/{$subFolder}");
                if (!file_exists($destPath)) {
                    mkdir($destPath, 0755, true);
                }
                $fileName = 'avatar_' . $user->id . '_' . date('Ymd_His') . '.' . $extension;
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

        return redirect()->back()
            ->with('result', 'editinfo')
            ->with('message', 'อัปเดตข้อมูลบัญชีผู้ใช้งานเรียบร้อยแล้ว');
    }
}
