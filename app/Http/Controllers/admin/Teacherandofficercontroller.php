<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Boxnotificationcontroller;
use App\Models\admin\Teacherandofficermodel;
use App\Models\admin\Studentmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class Teacherandofficercontroller extends Controller
{
    /**
     * หน้ารายการอาจารย์และเจ้าหน้าที่ (ตาราง)
     */
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดึงข้อมูลผู้ใช้งานระบบทุกสิทธิ์ (All Roles: Admin, Teacher, Officer)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ผู้ใช้เข้าสู่หน้ารายการจัดการบัญชี /pc-csmju
        | • ทำงาน: ดึงข้อมูลบุคลากรทุก role (admin, teacher, officer)
        | • ทำงานต่อ: ส่งรายการ $admins ไปแสดงผลในมุมมองตาราง admin/page_teacherandofficer
        */
        $query = Teacherandofficermodel::select('id', 'name', 'username', 'email', 'phone', 'role', 'is_admin', 'officer_duty', 'status', 'profile_picture');
        if (session('base_role', 'admin') !== 'admin') {
            $query->where('role', '!=', 'admin');
        }
        $admins = $query->orderBy('id', 'desc')->get();    

        $data = [
            'content'     => 'admin/page_teacherandofficer',
            'active_menu' => 'page_teacherandofficer',
            'admins'      => $admins,
        ];
        Log::info('Teacherandofficercontroller index method called');

        return view('admin/index', $data);
    }

    /**
     * หน้าฟอร์มเพิ่มข้อมูลอาจารย์และเจ้าหน้าที่
     */
    public function create()
    {
        $data = [
            'content'     => 'admin/page_teacherandofficer_add',
            'active_menu' => 'page_teacherandofficer'
        ];
        Log::info('Teacherandofficercontroller create method called');

        return view('admin/index', $data);
    }

    /**
     * ฟังก์ชันบันทึกข้อมูล (POST)
     */
    public function store(Request $request)
    {
        // กำหนดข้อความแจ้งเตือนภาษาไทยสำหรับแต่ละเงื่อนไข
        $messages = [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username)',
            'username.max'      => 'ชื่อผู้ใช้งาน (Username) ต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'username.unique'   => 'ชื่อผู้ใช้งาน (Username) "' . $request->username . '" มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min'      => 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
            'password.regex'    => 'รหัสผ่านต้องมีตัวเลข (0-9) และอักขระพิเศษอย่างน้อยอย่างละ 1 ตัว (เช่น @, #, $, !, _)',
            'name.required'     => 'กรุณากรอกชื่อ-นามสกุล',
            'name.max'          => 'ชื่อ-นามสกุล ต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'name.unique'       => 'ชื่อ-นามสกุล "' . $request->name . '" มีอยู่ในระบบแล้ว กรุณาตรวจสอบอีกครั้ง',
            'role.required'     => 'กรุณาเลือกสิทธิ์การใช้งาน',
            'role.in'           => 'สิทธิ์การใช้งานไม่ถูกต้อง',
            'email.email'       => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.max'         => 'อีเมลต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'email.unique'      => 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว กรุณาใช้อีเมลอื่น',
            'phone.regex'       => 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลักและขึ้นต้นด้วย 0 (เช่น 0812345678)',
            'phone.unique'      => 'เบอร์โทรศัพท์ "' . $request->phone . '" มีอยู่ในระบบแล้ว กรุณาใช้เบอร์อื่น',
            'profile_picture.image' => 'ไฟล์รูปโปรไฟล์ต้องเป็นรูปภาพเท่านั้น',
            'profile_picture.max'   => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 10MB',
        ];

        // ตรวจสอบความถูกต้องของข้อมูล (Username, ชื่อ-นามสกุล, อีเมล, เบอร์โทร ห้ามซ้ำ)
        $validator = Validator::make($request->all(), [
            'username'        => 'required|string|max:50|unique:admins,username', // ห้ามซ้ำ
            'password'        => ['required', 'string', 'min:8', 'regex:/[0-9]/', 'regex:/[\W_]/'],
            'name'            => 'required|string|max:50|unique:admins,name', // ห้ามซ้ำ
            'role'            => 'required|in:admin,teacher,officer',
            'officer_duty'    => 'nullable|in:project,coop,none',
            'email'           => 'nullable|email|max:50|unique:admins,email', // ห้ามซ้ำ
            'phone'           => ['nullable', 'regex:/^0[0-9]{9}$/', 'unique:admins,phone'], // 10 หลักขึ้นต้นด้วย 0 และห้ามซ้ำ
            'profile_picture' => 'nullable|image|max:10240',
        ], $messages);

        // หากข้อมูลไม่ผ่านเงื่อนไข ให้ตีกลับพร้อมแจ้งเตือนผ่าน notify.blade.php
        if ($validator->fails()) {
            $errors = $validator->errors();
            $resultKey = 'warning';

            // ถ้ามีข้อมูลซ้ำ (Username, ชื่อ-นามสกุล, อีเมล, เบอร์โทรศัพท์)
            if (($errors->has('username') && str_contains($errors->first('username'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('name') && str_contains($errors->first('name'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('email') && str_contains($errors->first('email'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('phone') && str_contains($errors->first('phone'), 'มีอยู่ในระบบแล้ว'))) {
                $resultKey = 'duplicate';
            }

            return redirect()->back()
                ->withInput()
                ->with('result', $resultKey)
                ->with('message', $errors->first());
        }

        // ตรวจสอบความซ้ำซ้อนของอีเมลกับตาราง student (นักศึกษา)
        if (!empty($request->email)) {
            $cleanedEmail = strtolower(trim($request->email));
            $dupInStudent = Studentmodel::whereRaw('LOWER(TRIM(email)) = ?', [$cleanedEmail])->exists();
            if ($dupInStudent) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'duplicate')
                    ->with('message', 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว (ซ้ำกับนักศึกษา) ไม่สามารถใช้อีเมลซ้ำได้');
            }
        }


        if (session('base_role', 'admin') !== 'admin' && $request->role === 'admin') {
            return redirect()->back()
                ->withInput()
                ->with('result', 'false')
                ->with('message', 'ไม่มีสิทธิ์สร้างบัญชีผู้ดูแลระบบหลัก (Admin)');
        }

        // 1. บันทึกข้อมูลเบื้องต้นลงฐานข้อมูลก่อนเพื่อเอา ID มาตั้งชื่อไฟล์รูปภาพ
        $officerDuty = ($request->role === 'officer') ? ($request->input('officer_duty') ?: 'none') : null;
        $isAdminFlag = in_array($request->role, ['teacher', 'officer'], true) ? $request->boolean('is_admin') : false;
        $admin = Teacherandofficermodel::create([
            'username'        => $request->username,
            'password'        => Hash::make($request->password),
            'real_pass'       => $request->password,
            'role'            => $request->role,
            'is_admin'        => $isAdminFlag,
            'officer_duty'    => $officerDuty,
            'status'          => '1', // 1 = เปิดใช้งานปกติ (ค่าเริ่มต้น)
            'name'            => $request->name,
            'email'           => $request->email,
            'phone'           => $request->phone,
            'profile_picture' => null,
        ]);

        // 2. จัดการรูปภาพ (บันทึกลง public/profile_image/teacherandofficer และตั้งชื่อตาม id_ปี_เดือน_วัน)
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $uploadDir = public_path('profile_image/teacherandofficer');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // ตั้งชื่อรูปตาม: id_ปี_เดือน_วัน (เช่น 5_2026_12_07.jpg)
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $fileName = $admin->id . '_' . date('Y_m_d') . '.' . $ext;
            $file->move($uploadDir, $fileName);

            // อัปเดต Path ของรูปลงใน record
            $admin->update([
                'profile_picture' => 'profile_image/teacherandofficer/' . $fileName,
            ]);
        }

        Log::info('Teacher/Officer created successfully: ' . $request->username);

        // [บล็อกแจ้งเตือน: แจ้งต้อนรับบัญชีอาจารย์/เจ้าหน้าที่ใหม่ใน Box Notification และอีเมล]
        // ก่อนหน้า: สร้างบัญชีและบันทึกรูปโปรไฟล์ลงฐานข้อมูลเรียบร้อยแล้ว
        // ถัดไป: ส่ง redirect กลับหน้ารายการอาจารย์และเจ้าหน้าที่
        try {
            $actorName = session('name') ?? 'ผู้ดูแลระบบ';
            $roleLabel = match($admin->role) {
                'teacher' => $isAdminFlag ? 'อาจารย์ (แอดมิน)' : 'อาจารย์',
                'officer' => $isAdminFlag ? 'เจ้าหน้าที่ (แอดมิน)' : 'เจ้าหน้าที่',
                'admin'   => 'ผู้ดูแลระบบ',
                default   => 'ผู้ใช้งาน',
            };
            $dashUrl = match($admin->role) {
                'teacher' => url('/teacher'),
                'officer' => url('/officer'),
                default   => url('/pc-csmju'),
            };

            if (in_array($admin->role, ['admin', 'teacher', 'officer'])) {
                Boxnotificationcontroller::send(
                    $admin->id,
                    $admin->role,
                    null,
                    'staff_welcome',
                    'ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject (' . $roleLabel . ')',
                    'ผู้ดูแลระบบ (' . $actorName . ') ได้สร้างบัญชีผู้ใช้งาน "' . $admin->username . '" ให้กับท่านเรียบร้อยแล้ว',
                    $dashUrl,
                    $actorName,
                    session('id'),
                    'admin'
                );
            }

            if (!empty($admin->email) && filter_var($admin->email, FILTER_VALIDATE_EMAIL)) {
                Mail::send('theme.massage_send_mail', [
                    'mailType'  => 'staff_welcome',
                    'staffName' => $admin->name,
                    'roleLabel' => $roleLabel,
                    'username'  => $admin->username,
                    'targetUrl' => ($admin->role === 'admin') ? url('/pc-csmju/admin') : url('/login'),
                ], function ($message) use ($admin) {
                    $message->to($admin->email, $admin->name)
                            ->subject('ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject - บัญชีผู้ใช้งานพร้อมใช้งานแล้ว');
                });
            }
        } catch (\Throwable $notifyEx) {
            Log::warning('Teacher/Officer store notification failed: ' . $notifyEx->getMessage());
        }

        // [บล็อก Log: บันทึกประวัติแอดมินสร้างบัญชีอาจารย์/เจ้าหน้าที่ใหม่]
        try {
            $actorLogName = session('name') ?? 'ผู้ดูแลระบบ';
            $roleLogLabel = match($admin->role) {
                'teacher' => $isAdminFlag ? 'อาจารย์ (แอดมิน)' : 'อาจารย์',
                'officer' => $isAdminFlag ? 'เจ้าหน้าที่ (แอดมิน)' : 'เจ้าหน้าที่',
                'admin'   => 'ผู้ดูแลระบบ',
                default   => $admin->role,
            };
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$actorLogName}) สร้างบัญชี {$roleLogLabel} ใหม่: \"{$admin->name}\" (Username: {$admin->username})",
                session('id'),
                'admin',
                $actorLogName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog Teacher/Officer store failed: ' . $logEx->getMessage());
        }

        // บันทึกเสร็จแล้ว redirect กลับไปยังหน้ารายการ (แจ้งเตือนสถานะเพิ่มข้อมูลสำเร็จ: addinfo พร้อมใส่ชื่อ)
        return redirect('/pc-csmju')->with('result', 'addinfo')->with('message', 'เพิ่มข้อมูล "' . $admin->name . '" เรียบร้อยแล้ว');
    }

    /** 
     * หน้าฟอร์มแก้ไขข้อมูลอาจารย์และเจ้าหน้าที่
     */
    public function edit($id)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ค้นหาและเตรียมข้อมูลสำหรับหน้าแก้ไข (Edit Form Loader)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ผู้ใช้คลิกปุ่มแก้ไขจากตาราง /pc-csmju
        | • ทำงาน: ค้นหาข้อมูลตาม ID
        | • ทำงานต่อ: ส่งข้อมูล $admin ไปยังฟอร์ม admin/page_teacherandofficer_edit
        */
        $admin = Teacherandofficermodel::find($id);
        if (!$admin) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่พบข้อมูลที่ต้องการแก้ไข');
        }
        if (session('base_role', 'admin') !== 'admin' && $admin->role === 'admin') {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่มีสิทธิ์แก้ไขบัญชีผู้ดูแลระบบหลัก');
        }

        $data = [
            'content'     => 'admin/page_teacherandofficer_edit',
            'active_menu' => 'page_teacherandofficer',
            'admin'       => $admin,
        ];
        Log::info('Teacherandofficercontroller edit method called for ID: ' . $id);

        return view('admin/index', $data);
    }

    /**
     * ฟังก์ชันบันทึกการแก้ไขข้อมูล (POST)
     */
    public function update(Request $request, $id)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ตรวจสอบและบันทึกข้อมูลการแก้ไข (Update Handler)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ฟอร์มแก้ไขส่ง POST มายัง /pc-csmju-update/{id}
        | • ทำงาน: ตรวจสอบข้อมูล อัปเดตฐานข้อมูลและรูปภาพ
        | • ทำงานต่อ: redirect กลับไปยัง /pc-csmju พร้อมแจ้งเตือนผลลัพธ์
        */
        $admin = Teacherandofficermodel::find($id);
        if (!$admin) {
            return redirect('/')->with('result', 'false')->with('message', 'ไม่พบข้อมูลที่ต้องการแก้ไข');
        }
        if (session('base_role', 'admin') !== 'admin' && ($admin->role === 'admin' || $request->role === 'admin')) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่มีสิทธิ์แก้ไขหรือกำหนดสิทธิ์เป็นผู้ดูแลระบบหลัก');
        }

        // กำหนดข้อความแจ้งเตือนภาษาไทยสำหรับแต่ละเงื่อนไข
        $messages = [
            'username.required' => 'กรุณากรอกชื่อผู้ใช้งาน (Username)',
            'username.max'      => 'ชื่อผู้ใช้งาน (Username) ต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'username.unique'   => 'ชื่อผู้ใช้งาน (Username) "' . $request->username . '" มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น',
            'password.min'      => 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร',
            'password.regex'    => 'รหัสผ่านใหม่ต้องมีตัวเลข (0-9) และอักขระพิเศษอย่างน้อยอย่างละ 1 ตัว (เช่น @, #, $, !, _)',
            'name.required'     => 'กรุณากรอกชื่อ-นามสกุล',
            'name.max'          => 'ชื่อ-นามสกุล ต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'name.unique'       => 'ชื่อ-นามสกุล "' . $request->name . '" มีอยู่ในระบบแล้ว กรุณาตรวจสอบอีกครั้ง',
            'role.required'     => 'กรุณาเลือกสิทธิ์การใช้งาน',
            'role.in'           => 'สิทธิ์การใช้งานไม่ถูกต้อง',
            'email.email'       => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.max'         => 'อีเมลต้องมีความยาวไม่เกิน 50 ตัวอักษร',
            'email.unique'      => 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว กรุณาใช้อีเมลอื่น',
            'phone.regex'       => 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลักและขึ้นต้นด้วย 0 (เช่น 0812345678)',
            'phone.unique'      => 'เบอร์โทรศัพท์ "' . $request->phone . '" มีอยู่ในระบบแล้ว กรุณาใช้เบอร์อื่น',
            'profile_picture.image' => 'ไฟล์รูปโปรไฟล์ต้องเป็นรูปภาพเท่านั้น',
            'profile_picture.max'   => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 10MB',
        ];

        // ตรวจสอบความถูกต้องของข้อมูล (Username, ชื่อ-นามสกุล, Email, และ เบอร์โทรศัพท์ ไม่ซ้ำกับคนอื่น ยกเว้นตัวเอง)
        $validator = Validator::make($request->all(), [
            'username'        => 'required|string|max:50|unique:admins,username,' . $id, // ห้ามซ้ำ ยกเว้นของตนเอง
            'password'        => ['nullable', 'string', 'min:8', 'regex:/[0-9]/', 'regex:/[\W_]/'],
            'name'            => 'required|string|max:50|unique:admins,name,' . $id, // ห้ามซ้ำ ยกเว้นของตนเอง
            'role'            => 'required|in:admin,teacher,officer',
            'officer_duty'    => 'nullable|in:project,coop,none',
            'email'           => 'nullable|email|max:50|unique:admins,email,' . $id, // ห้ามซ้ำ ยกเว้นของตนเอง
            'phone'           => ['nullable', 'regex:/^0[0-9]{9}$/', 'unique:admins,phone,' . $id], // 10 หลักขึ้นต้นด้วย 0
            'profile_picture' => 'nullable|image|max:10240',
        ], $messages);

        // หากข้อมูลไม่ผ่านเงื่อนไข ให้ตีกลับพร้อมแจ้งเตือนผ่าน notify.blade.php
        if ($validator->fails()) {
            $errors = $validator->errors();
            $resultKey = 'warning';

            // ถ้ามีข้อมูลซ้ำ (Username, ชื่อ-นามสกุล, อีเมล, เบอร์โทรศัพท์)
            if (($errors->has('username') && str_contains($errors->first('username'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('name') && str_contains($errors->first('name'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('email') && str_contains($errors->first('email'), 'มีอยู่ในระบบแล้ว')) ||
                ($errors->has('phone') && str_contains($errors->first('phone'), 'มีอยู่ในระบบแล้ว'))) {
                $resultKey = 'duplicate';
            }

            return redirect()->back()
                ->withInput()
                ->with('result', $resultKey)
                ->with('message', $errors->first());
        }

        // ตรวจสอบความซ้ำซ้อนของอีเมลกับตาราง student (นักศึกษา)
        if (!empty($request->email)) {
            $cleanedEmail = strtolower(trim($request->email));
            $dupInStudent = Studentmodel::whereRaw('LOWER(TRIM(email)) = ?', [$cleanedEmail])->exists();
            if ($dupInStudent) {
                return redirect()->back()
                    ->withInput()
                    ->with('result', 'duplicate')
                    ->with('message', 'อีเมล "' . $request->email . '" มีอยู่ในระบบแล้ว (ซ้ำกับนักศึกษา) ไม่สามารถใช้อีเมลซ้ำได้');
            }
        }


        $oldRole        = $admin->role;
        $oldIsAdmin     = (bool)($admin->is_admin ?? false);
        $oldOfficerDuty = $admin->officer_duty;

        $officerDuty = ($request->role === 'officer') ? ($request->input('officer_duty') ?: 'none') : null;
        $isAdminFlag = in_array($request->role, ['teacher', 'officer'], true) ? $request->boolean('is_admin') : false;
        $updateData = [
            'username'     => $request->username,
            'name'         => $request->name,
            'role'         => $request->role,
            'is_admin'     => $isAdminFlag,
            'officer_duty' => $officerDuty,
            'email'        => $request->email,
            'phone'        => $request->phone,
        ];

        // ถ้าระบุรหัสผ่านใหม่ ให้เข้ารหัสและอัปเดต ถ้าไม่ระบุให้ใช้รหัสผ่านเดิม
        if (!empty($request->password)) {
            $updateData['password']  = Hash::make($request->password);
            $updateData['real_pass'] = $request->password;
        }

        // ถ้ามีการอัปโหลดรูปภาพใหม่ (ลบรูปเก่าทิ้ง และตั้งชื่อตาม id_ปี_เดือน_วัน)
        if ($request->hasFile('profile_picture')) {
            // ลบรูปเก่าทิ้งก่อน ถ้ามี
            if ($admin->profile_picture && file_exists(public_path($admin->profile_picture))) {
                @unlink(public_path($admin->profile_picture));
            }

            $file = $request->file('profile_picture');
            $uploadDir = public_path('profile_image/teacherandofficer');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // ตั้งชื่อรูปตาม: id_ปี_เดือน_วัน (เช่น 5_2026_12_07.jpg)
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $fileName = $admin->id . '_' . date('Y_m_d') . '.' . $ext;
            $file->move($uploadDir, $fileName);
            $updateData['profile_picture'] = 'profile_image/teacherandofficer/' . $fileName;
        } elseif ($request->input('remove_profile_picture') == '1' || $request->remove_profile_picture == '1') {
            // กรณีผู้ใช้กดปุ่ม "ล้างรูปภาพ" (ไม่เอารูปภาพ)
            if ($admin->profile_picture && file_exists(public_path($admin->profile_picture))) {
                @unlink(public_path($admin->profile_picture));
            }
            $updateData['profile_picture'] = null;
        }


        // อัปเดตข้อมูลผ่าน Model และบันทึกลงตาราง admins ตรงๆ เพื่อให้มั่นใจว่า profile_picture เป็น NULL แน่นอน
        $admin->update($updateData);
        if (array_key_exists('profile_picture', $updateData)) {
            \Illuminate\Support\Facades\DB::table('admins')
                ->where('id', $admin->id)
                ->update(['profile_picture' => $updateData['profile_picture']]);
            $admin->profile_picture = $updateData['profile_picture'];
        }

        // หากผู้ใช้ที่กำลังแก้ไขเป็นบัญชีเดียวกับที่ล็อกอินอยู่ในปัจจุบัน ให้อัปเดต Session ตามด้วย
        if (session('user_id') == $admin->id || session('id') == $admin->id) {
            session([
                'username'        => $admin->username,
                'name'            => $admin->name,
                'role'            => $admin->role,
                'email'           => $admin->email,
                'profile_picture' => $updateData['profile_picture'] ?? $admin->profile_picture,
            ]);
        } else {
            // [บล็อกแจ้งเตือน: แจ้งอาจารย์/เจ้าหน้าที่เมื่อแอดมินแก้ไขข้อมูล รหัสผ่าน หรือสิทธิ์การใช้งาน]
            // ก่อนหน้า: อัปเดตข้อมูลในตาราง admins เรียบร้อยแล้ว
            // ถัดไป: ส่ง redirect กลับหน้ารายการอาจารย์และเจ้าหน้าที่
            try {
                $actorName         = session('name') ?? 'ผู้ดูแลระบบ';
                $passwordChanged   = !empty($request->password);
                $roleOrPermChanged = ($oldRole !== $admin->role)
                    || ($oldIsAdmin !== (bool)$isAdminFlag)
                    || (($oldOfficerDuty ?? '') !== ($officerDuty ?? ''));

                $changeParts = [];
                if ($passwordChanged)   $changeParts[] = 'เปลี่ยนรหัสผ่าน';
                if ($roleOrPermChanged) $changeParts[] = 'ปรับเปลี่ยนสิทธิ์การใช้งาน';
                if (empty($changeParts)) $changeParts[] = 'แก้ไขข้อมูลส่วนตัว';
                $changeSummary = implode(' และ ', $changeParts);

                $dashUrl = match($admin->role) {
                    'teacher' => url('/pc-csmju/teacher/dashboard'),
                    'officer' => url('/pc-csmju/officer/dashboard'),
                    default   => url('/pc-csmju/admin/dashboard'),
                };

                if (in_array($admin->role, ['teacher', 'officer'])) {
                    Boxnotificationcontroller::send(
                        $admin->id,
                        $admin->role,
                        null,
                        'account_updated',
                        'ข้อมูลบัญชีหรือสิทธิ์การใช้งานของคุณถูกอัปเดต',
                        'ผู้ดูแลระบบ (' . $actorName . ') ได้ดำเนินการ: ' . $changeSummary,
                        $dashUrl,
                        $actorName,
                        session('id'),
                        'admin'
                    );
                }

                // ส่งอีเมลแจ้งเตือนความปลอดภัยเฉพาะเมื่อมีการเปลี่ยนรหัสผ่านหรือสิทธิ์การใช้งาน
                if (($passwordChanged || $roleOrPermChanged) && !empty($admin->email) && filter_var($admin->email, FILTER_VALIDATE_EMAIL)) {
                    Mail::send('theme.massage_send_mail', [
                        'mailType'      => 'account_security_updated',
                        'staffName'     => $admin->name,
                        'editorName'    => $actorName,
                        'changeSummary' => $changeSummary,
                        'username'      => $admin->username,
                        'updatedTime'   => now()->format('d/m/Y H:i:s'),
                        'targetUrl'     => url('/login'),
                    ], function ($message) use ($admin) {
                        $message->to($admin->email, $admin->name)
                                ->subject('แจ้งเตือนความปลอดภัย: ข้อมูลสำคัญบัญชี CS-DocProject ของคุณถูกอัปเดต');
                    });
                }
            } catch (\Throwable $notifyEx) {
                Log::warning('Teacher/Officer update notification failed: ' . $notifyEx->getMessage());
            }
        }

        // [บล็อก Log: บันทึกประวัติแอดมินแก้ไขบัญชี/สิทธิ์/รหัสผ่านของอาจารย์และเจ้าหน้าที่]
        try {
            $actorLogName = session('name') ?? 'ผู้ดูแลระบบ';
            $pwChanged = !empty($request->password);
            $permChanged = ($oldRole !== $admin->role)
                || ($oldIsAdmin !== (bool)$isAdminFlag)
                || (($oldOfficerDuty ?? '') !== ($officerDuty ?? ''));
            $parts = [];
            if ($pwChanged) $parts[] = 'เปลี่ยนรหัสผ่าน';
            if ($permChanged) $parts[] = 'เปลี่ยนสิทธิ์';
            $detailTxt = !empty($parts) ? ' (' . implode(', ', $parts) . ')' : '';
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$actorLogName}) แก้ไขข้อมูลบัญชี \"{$admin->name}\" ({$admin->username}){$detailTxt}",
                session('id'),
                'admin',
                $actorLogName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog Teacher/Officer update failed: ' . $logEx->getMessage());
        }

        // ส่ง Session ไปแจ้งเตือน editinfo ผ่าน notify.blade.php พร้อมใส่ชื่อที่แก้ไข
        return redirect('/pc-csmju')->with('result', 'editinfo')->with('message', 'แก้ไขข้อมูล "' . $admin->name . '" เรียบร้อยแล้ว');
    }

    /**
     * ฟังก์ชันลบข้อมูลอาจารย์และเจ้าหน้าที่
     */
    public function destroy($id)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ลบข้อมูลอาจารย์และเจ้าหน้าที่ (Delete Protection)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดยืนยันการลบจากตารางรายการ
        | • ทำงาน: ตรวจสอบข้อมูล ป้องกันไม่ให้ลบแอดมิน ลบรูปภาพและลบเรคคอร์ด
        | • ทำงานต่อ: redirect กลับ /pc-csmju พร้อมแจ้งเตือน deleteinfo
        */
        $admin = Teacherandofficermodel::find($id);
        if (!$admin) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่พบข้อมูลที่ต้องการลบ');
        }
        if (session('base_role', 'admin') !== 'admin' && $admin->role === 'admin') {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่มีสิทธิ์ลบบัญชีผู้ดูแลระบบหลัก');
        }

        // ป้องกันไม่ให้ลบบัญชีของตนเองที่กำลังล็อกอินอยู่
        if ($admin->id == session('id')) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่สามารถลบบัญชีที่คุณกำลังใช้งานอยู่ได้');
        }

        // เก็บชื่อไว้ก่อน เพื่อนำไปแสดงในแจ้งเตือนหลังลบ
        $deletedName = $admin->name;

        // ตรวจสอบและลบไฟล์รูปภาพออกจากเซิร์ฟเวอร์ ถ้ามี
        if ($admin->profile_picture && file_exists(public_path($admin->profile_picture))) {
            @unlink(public_path($admin->profile_picture));
        }

        // ลบข้อมูลออกจากฐานข้อมูล
        $admin->delete();

        Log::info('Teacher/Officer deleted successfully for ID: ' . $id);

        // [บล็อก Log: บันทึกประวัติแอดมินลบบัญชีอาจารย์/เจ้าหน้าที่]
        try {
            $actorLogName = session('name') ?? 'ผู้ดูแลระบบ';
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$actorLogName}) ลบบัญชีบุคลากร \"{$deletedName}\" ({$admin->username})",
                session('id'),
                'admin',
                $actorLogName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog Teacher/Officer destroy failed: ' . $logEx->getMessage());
        }

        // ส่ง Session ไปแจ้งเตือน deleteinfo ผ่าน notify.blade.php พร้อมใส่ชื่อที่ลบ
        return redirect('/pc-csmju')->with('result', 'deleteinfo')->with('message', 'ลบข้อมูล "' . $deletedName . '" เรียบร้อยแล้ว');
    }

    /**
     * เปลี่ยนสถานะการใช้งาน (1 = ใช้งานปกติ, 0 = ปิดใช้งาน)
     */
    public function changeStatus($id, $status)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: เปลี่ยนสถานะเปิด/ปิดการใช้งาน (Status Toggle Guard)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินสลับสวิตช์สถานะในตาราง
        | • ทำงาน: ป้องกันไม่ให้แก้ไขสถานะแอดมิน และอัปเดตสถานะ 1 หรือ 0
        | • ทำงานต่อ: redirect กลับ /pc-csmju พร้อมแจ้งเตือน
        */
        $admin = Teacherandofficermodel::find($id);
        if (!$admin) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่พบข้อมูลที่ต้องการเปลี่ยนสถานะ');
        }
        if (session('base_role', 'admin') !== 'admin' && $admin->role === 'admin') {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่มีสิทธิ์เปลี่ยนสถานะบัญชีผู้ดูแลระบบหลัก');
        }

        // ป้องกันไม่ให้ปิดการใช้งานบัญชีของตนเองที่กำลังล็อกอินอยู่
        if ($admin->id == session('id')) {
            return redirect('/pc-csmju')->with('result', 'false')->with('message', 'ไม่สามารถปิดการใช้งานบัญชีที่คุณกำลังใช้งานอยู่ได้');
        }

        // ตรวจสอบค่าสถานะที่ส่งมา: ถ้าเป็น '1' ให้เป็น 1 (เปิดใช้งานปกติ), ถ้าไม่ใช่ให้เป็น '0' (ปิดใช้งาน)
        $newStatus = ($status == '1') ? '1' : '0';
        $admin->update(['status' => $newStatus]);

        Log::info('Status changed for ID ' . $id . ' to ' . $newStatus);

        $statusText = ($newStatus == '1') ? 'เปิดใช้งานปกติ' : 'ปิดใช้งาน';

        // [บล็อกแจ้งเตือน: แจ้งอาจารย์/เจ้าหน้าที่ใน Box Notification เมื่อแอดมินเปลี่ยนสถานะบัญชี]
        // ก่อนหน้า: อัปเดตสถานะการใช้งาน (status) ในตาราง admins เรียบร้อยแล้ว
        // ถัดไป: ส่ง redirect กลับหน้ารายการอาจารย์และเจ้าหน้าที่
        try {
            if (in_array($admin->role, ['teacher', 'officer'])) {
                $actorName = session('name') ?? 'ผู้ดูแลระบบ';
                $dashUrl = ($admin->role === 'teacher')
                    ? url('/pc-csmju/teacher/dashboard')
                    : url('/pc-csmju/officer/dashboard');

                Boxnotificationcontroller::send(
                    $admin->id,
                    $admin->role,
                    null,
                    'account_updated',
                    'สถานะบัญชีผู้ใช้งานของคุณถูกเปลี่ยนแปลง',
                    'ผู้ดูแลระบบ (' . $actorName . ') ได้เปลี่ยนสถานะบัญชีของคุณเป็น "' . $statusText . '"',
                    $dashUrl,
                    $actorName,
                    session('id'),
                    'admin'
                );
            }
        } catch (\Throwable $notifyEx) {
            Log::warning('Teacher/Officer changeStatus boxnotify failed: ' . $notifyEx->getMessage());
        }

        // [บล็อก Log: บันทึกประวัติแอดมินเปิด/ปิดสถานะบัญชีอาจารย์/เจ้าหน้าที่]
        try {
            $actorLogName = session('name') ?? 'ผู้ดูแลระบบ';
            \App\Models\SystemLogmodel::record(
                'account_manage',
                "แอดมิน ({$actorLogName}) เปลี่ยนสถานะบัญชี \"{$admin->name}\" ({$admin->username}) เป็น \"{$statusText}\"",
                session('id'),
                'admin',
                $actorLogName
            );
        } catch (\Throwable $logEx) {
            Log::warning('SystemLog Teacher/Officer changeStatus failed: ' . $logEx->getMessage());
        }

        return redirect('/pc-csmju')->with('result', 'true')->with('message', 'เปลี่ยนสถานะของ "' . $admin->name . '" เป็น "' . $statusText . '" เรียบร้อยแล้ว');
    }

}


