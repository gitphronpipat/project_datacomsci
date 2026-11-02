<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Collaboracontroller extends Controller
{
    /** ขนาดรูปภาพสูงสุดที่แนะนำในเอกสาร (5 MB) */
    const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: ค้นหาและเตรียมข้อมูลเอกสารโครงงาน (Document Resolver)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ทำงานก่อนเมธอด editor(), checkFileInfo(), getFile(), putFile()
    | • ทำงานต่อ: ส่งข้อมูล array ของเอกสารให้เมธอดต่างๆ นำไปเปิดหรือบันทึกไฟล์
    */
    private function resolveDocumentInfo(Request $request, $id = null): array
    {
        // 1.1 ตรวจสอบกรณีมีการส่ง $id เข้ามา (เช่น WOPI Client หรือ Collabora Docker ส่ง ID ไฟล์มาขอข้อมูล)
        // • ถ้ามี $id: พยายามถอดรหัส Hex หรือ Base64 เพื่อหา Path ไฟล์จริงบนดิสก์
        // • ถ้าไม่มี $id: ข้ามท่อนนี้ไป เพื่อไปค้นหาข้อมูลโครงงานจาก Session ของนักศึกษาในข้อ 1.2
        if (!empty($id)) {
            $decoded = null;
            // • ถ้า $id เป็นตัวอักษรเลขฐาน 16 (Hex) และมีความยาวเป็นเลขคู่: ให้ถอดรหัส hex2bin กลับมาเป็นข้อความ Path ไฟล์
            if (ctype_xdigit($id) && strlen($id) % 2 === 0) {
                $decoded = @hex2bin($id);
            }
            // • ถ้าถอดรหัสแบบ Hex ไม่สำเร็จ หรือถอดได้แต่หาไฟล์บนเครื่องไม่เจอ: ให้ลองถอดรหัสสำรองแบบ Base64 (URL-safe)
            if (!$decoded || !file_exists(public_path($decoded))) {
                $rawBase64 = strtr(urldecode($id), '-_', '+/');
                $decoded = @base64_decode($rawBase64, true);
            }
            // • ถ้าถอดรหัสได้ Path ไฟล์ และตรวจพบว่าไฟล์มีอยู่จริงบนเซิร์ฟเวอร์:
            //   ให้ Return ข้อมูลไฟล์กลับไปทันที เพื่อให้ Collabora โหลดหรือเซฟไฟล์ได้เลย โดยไม่ต้องไปค้นหาฐานข้อมูลโครงงานซ้ำ
            if ($decoded && file_exists(public_path($decoded))) {
                $fullPath = public_path($decoded);

                // ค้นหา project_id จากตาราง documents โดยตรง
                $docRecord = DB::table('documents')
                    ->where('title', pathinfo($fullPath, PATHINFO_FILENAME))
                    ->first();
                $foundProjectId = $docRecord ? $docRecord->project_id : null;

                return [
                    'full_path'     => $fullPath,
                    'relative_path' => $decoded,
                    'file_name'     => basename($fullPath),
                    'display_title' => pathinfo($fullPath, PATHINFO_FILENAME),
                    'group_folder'  => basename(dirname($fullPath)),
                    'project_id'    => $foundProjectId,
                ];
            }
        }

        // 1.2 ดึงข้อมูลโครงงานของนักศึกษาจาก Session ล็อกอิน หรือ Request Parameter
        $studentId = session('student_id') ?? $request->query('student_id') ?? $request->input('student_id');
        $projectId = $request->query('project_id') ?? $request->input('project_id');

        if (!$studentId && session('role') === 'student' && session('id')) {
            $stRecord = DB::table('student')->where('id', session('id'))->first();
            if ($stRecord) {
                $studentId = $stRecord->student_id;
            }
        }

        // • ถ้าทราบรหัสนักศึกษา ($studentId) แต่ยังไม่ทราบรหัสโครงงาน ($projectId):
        //   ให้เข้าไปค้นหาในตาราง project_members เพื่อดูว่านักศึกษาคนนี้สังกัดโครงงาน ID ไหน
        if ($studentId && !$projectId) {
            $member = DB::table('project_members')->where('student_id', $studentId)->first();
            // • ถ้าพบข้อมูลการเป็นสมาชิกกลุ่ม: กำหนด $projectId ให้เป็น ID โครงงานของกลุ่มนั้น
            if ($member) {
                $projectId = $member->project_id;
            }
        }

        $project = null;
        // • ถ้ามี $projectId: ดึงรายละเอียดโครงงาน (ชื่อไทย, อังกฤษ, ปี, ประเภท) ออกมาจากตาราง projects
        if ($projectId) {
            $project = DB::table('projects')->where('id', $projectId)->first();
        }

        // • กรณีไม่มี project_id และ student_id ไม่ได้ผูกกลุ่ม: ดึงโครงงานล่าสุดในระบบมาเป็นตัวสำรอง (Fallback) ให้ทำงานได้
        if (!$project) {
            $project = DB::table('projects')->orderBy('id', 'desc')->first();
        }

        // • ถ้าค้นหาจนสุดแล้วยังไม่พบข้อมูลโครงงานใดๆ ในระบบเลย: ให้หยุดทำงานและแจ้งเตือน HTTP 404 ทันที
        if (!$project) {
            abort(404, 'ไม่พบข้อมูลโครงงานสำหรับจัดการเอกสาร');
        }

        // ประมวลผลข้อมูลโครงงานจริง
        $type = ($project->type === 'coop') ? 'coop' : 'project';
        $rawYear = (int)($project->project_year ?? 0);
        $year = ($rawYear >= 2500) ? (string)$rawYear : (string)(date('Y') + 543);

        // • ดึงรหัสนักศึกษาทุกคนในกลุ่มจากตาราง project_members มาจัดเรียงตามลำดับรหัส
        $memberStudentIds = DB::table('project_members')
            ->where('project_id', $project->id)
            ->orderBy('student_id', 'asc')
            ->pluck('student_id')
            ->toArray();

        // ตัดเอาเฉพาะเลขรหัสนักศึกษา 3 ตัวท้ายของสมาชิกทุกคนมาเชื่อมด้วยขีดล่าง เช่น '349_356'
        $last3Digits = [];
        foreach ($memberStudentIds as $sid) {
            $trimmed = trim($sid);
            $last3Digits[] = strlen($trimmed) >= 3 ? substr($trimmed, -3) : $trimmed;
        }
        $groupFolder = !empty($last3Digits) ? implode('_', $last3Digits) : 'group_' . $project->id;

        $rawTitle = !empty(trim($project->title_th ?? '')) 
            ? trim($project->title_th) 
            : (!empty(trim($project->title_en ?? '')) ? trim($project->title_en) : 'โครงงาน_' . $project->id);

        $cleanTitle = preg_replace('/[\\\\\/:\*\?"<>\|]/', '_', $rawTitle);
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle)) ?: 'project_' . $project->id;

        $relativeFolder = "document/student/{$type}/{$year}/{$groupFolder}";
        $folderPath = public_path($relativeFolder);
        $fileName = "{$cleanTitle}.docx";
        $relativeFilePath = "{$relativeFolder}/{$fileName}";
        $fullFilePath = public_path($relativeFilePath);
        $foundProjectId = $project->id;
        $displayTitle = $rawTitle;

        // • ถ้ายังไม่มีโฟลเดอร์สำหรับกลุ่มนี้บนเซิร์ฟเวอร์: สั่งสร้างโฟลเดอร์ขึ้นมาใหม่โดยอัตโนมัติ (mkdir)
        if (!is_dir($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        // • ตรวจสอบไฟล์เอกสารของกลุ่ม:
        //   - ถ้ายังไม่มีไฟล์ (นักศึกษาเพิ่งเข้าใช้งานครั้งแรก): คัดลอกแม่แบบ testtemplate.docx มาตั้งต้นเป็นไฟล์กลุ่ม
        //   - ถ้ามีไฟล์อยู่แล้ว: ข้ามท่อนนี้ไปเพื่อใช้ไฟล์งานเดิมของนักศึกษาต่อได้ทันที
        if (!file_exists($fullFilePath)) {
            $masterTemplate = public_path('document/template/testtemplate.docx');
            // • ถ้าพบไฟล์แม่แบบต้นฉบับ: ดำเนินการคัดลอกไฟล์ และแปลงให้รองรับการจัดแบบ Justified สำหรับ Collabora
            if (file_exists($masterTemplate)) {
                copy($masterTemplate, $fullFilePath);
                $this->convertThaiDistributedToJustified($fullFilePath);
                Log::info("Collabora created project document from testtemplate.docx at: {$fullFilePath}");
            }
        }

        // [บล็อก 1.5: ตรวจสอบและบันทึกข้อมูลเริ่มต้นลงตาราง documents]
        // • ก่อนหน้า: ตรวจสอบไฟล์โครงงานและโฟลเดอร์เรียบร้อย
        // • ทำงาน: ตรวจสอบเรคคอร์ดในตาราง documents หากยังไม่เคยมี ให้ INSERT สถานะ draft ทันที
        // • ถัดไป: Return ข้อมูลเอกสารพร้อม document_id ออกไปใช้งาน
        $docRecord = null;
        if (!empty($foundProjectId)) {
            $docRecord = DB::table('documents')->where('project_id', $foundProjectId)->first();
            // • ถ้ายังไม่เคยมีเรคคอร์ดของโครงงานนี้มาก่อน: บันทึกข้อมูลเริ่มต้นทันที
            if (!$docRecord) {
                $docData = [
                    'project_id'      => $foundProjectId,
                    'title'           => $displayTitle,
                    'current_version' => 1,
                    'status'          => 'draft',
                    'comments'        => json_encode([], JSON_UNESCAPED_UNICODE),
                    'submitted_at'    => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
                $newDocId = DB::table('documents')->insertGetId($docData);
                $docRecord = (object) array_merge($docData, ['id' => $newDocId]);
                Log::info("Created initial document record in database ID {$newDocId} for project ID: {$foundProjectId}");
            }
        }

        return [
            'full_path'        => $fullFilePath,
            'relative_path'    => $relativeFilePath,
            'folder_path'      => $folderPath,
            'file_name'        => $fileName,
            'display_title'    => $displayTitle,
            'project_id'       => $foundProjectId,
            'group_folder'     => $groupFolder,
            'document_id'      => $docRecord->id ?? null,
            'current_version'  => $docRecord->current_version ?? 1,
            'status'           => $docRecord->status ?? 'draft',
            'comments'         => $docRecord->comments ?? '[]',
            'submitted_at'     => $docRecord->submitted_at ?? null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: แสดงหน้าจอ Editor และส่ง Form ไปยัง Collabora Online
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาคลิกเมนู "จัดการเอกสาร Collabora" เข้ามาที่ Route GET /collabora
    | • ทำงานต่อ: หน้าเว็บ Blade จะส่ง Token เข้า Collabora Iframe ผ่าน POST
    */
    public function editor(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        // ตรวจสอบและแปลงการจัดกระจายแบบไทย (thaiDistribute) เป็น Justified (both) ล่วงหน้าก่อนเปิด Editor
        $this->convertThaiDistributedToJustified($docInfo['full_path']);

        // ใช้ bin2hex เพื่อให้ docKey เป็นตัวอักษร 0-9a-f ล้วน ไม่มีเครื่องหมาย / หรือ + ที่ทำให้ URL Router พัง
        $docKey = bin2hex($docInfo['relative_path']);


        // [บล็อก 1: ระบุตัวตนของนักศึกษาที่เปิดเอกสาร]
        // ก่อนหน้า: ผู้ใช้ล็อกอินผ่านเซสชันของระบบเรียบร้อย
        // ทำงาน: ดึงรหัส ชื่อ และรูปโปรไฟล์ เพื่อเตรียมส่งต่อไปยัง Collabora
        // ถัดไป: นำข้อมูลไปสร้างเป็น Stateless Access Token
        $currentUserId = (string)(session('student_id') ?? session('id') ?? (auth()->check() ? auth()->id() : 'std_' . uniqid()));
        $currentUserName = session('name') ?? session('username') ?? (auth()->check() ? auth()->user()->name : 'นักศึกษา');
        $currentUserPic = session('profile_picture') ?? '';

        // • ถ้ามีรูปโปรไฟล์ในเซสชัน: ตรวจสอบและจัดรูปแบบที่อยู่รูปภาพให้ชี้ไปที่โฟลเดอร์ของนักศึกษา
        if (!empty($currentUserPic)) {
            // • ถ้าล็อกอินเป็นนักศึกษาแต่ Path รูปยังไม่มีคำว่า student: ให้แทนที่ Path เป็น profile_image/student/ ให้ถูกต้อง
            if (session('role') === 'student' && !str_contains($currentUserPic, 'student')) {
                $currentUserPic = str_replace('profile_image/', 'profile_image/student/', $currentUserPic);
            }
        }

        // [บล็อก 2: ดึงข้อมูลสมาชิกในกลุ่มโครงงาน]
        // ก่อนหน้า: ทราบ project_id จากข้อมูลเอกสาร
        // ทำงาน: คิวรีรายชื่อและรูปภาพของเพื่อนทุกคนในกลุ่มจากตาราง project_members และ student มาทำเป็น Map
        // ถัดไป: ส่งข้อมูล projectMembers ไปยังหน้า Blade สำหรับ Avatar Real-time
        $projectMembers = [];
        // • ถ้ามี project_id: ให้ไปดึงรายชื่อเพื่อนร่วมกลุ่มโครงงานนี้ พร้อมชื่อจริงและรูปโปรไฟล์
        if (!empty($docInfo['project_id'])) {
            $rawMembers = DB::table('project_members')
                ->where('project_members.project_id', $docInfo['project_id'])
                ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                ->select('project_members.student_id', 'student.name', 'student.profile_picture')
                ->get();

            foreach ($rawMembers as $m) {
                $pic = $m->profile_picture ?? '';
                // • ถ้าเพื่อนมีรูปโปรไฟล์: ปรับ Path ให้ชี้ไปยังโฟลเดอร์ profile_image/student/
                if ($pic) {
                    if (!str_contains($pic, 'student')) {
                        $pic = str_replace('profile_image/', 'profile_image/student/', $pic);
                    }
                }
                $projectMembers[(string)$m->student_id] = [
                    'student_id' => (string)$m->student_id,
                    'name'       => $m->name ?? $m->student_id,
                    'avatar'     => $pic ? asset($pic) : '',
                ];
            }
        }

        // [บล็อก 3: สร้าง Stateless Access Token สำหรับ Collabora Online]
        // ก่อนหน้า: มีข้อมูลตัวตนผู้ใช้ครบถ้วน
        // ทำงาน: ฝัง UserId, UserName, และ Avatar ลงใน Base64 Token เพื่อให้ Collabora แยกเซสชันของเพื่อนแต่ละคนได้
        // ถัดไป: ประกอบเป็น Action URL ส่งเข้า Iframe
        $tokenPayload = [
            'u' => $currentUserId,
            'n' => $currentUserName,
            'p' => $currentUserPic,
            't' => time(),
        ];
        $accessToken = 'std_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        $actionUrl = $this->getCollaboraActionUrl($collaboraUrl, $wopiSrc, $accessToken);

        $data = [
            'content'        => 'student/page_collabora',
            'active_menu'    => 'page_collabora',
            'actionUrl'      => $actionUrl,
            'accessToken'    => $accessToken,
            'accessTokenTtl' => 0,
            'docInfo'        => $docInfo,
            'doc'            => ['filename' => $docInfo['file_name']],
            'projectMembers' => $projectMembers,
            'currentUser'    => [
                'id'     => $currentUserId,
                'name'   => $currentUserName,
                'avatar' => $currentUserPic ? asset($currentUserPic) : '',
            ],
        ];

        return view('student/index', $data);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: WOPI Protocol - ส่งข้อมูลรายละเอียดไฟล์ (CheckFileInfo)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Collabora Iframe โหลดขึ้นมา แล้วส่ง HTTP GET มาถามสถานะไฟล์
    | • ทำงานต่อ: Collabora จะเรียก getFile() ถัดไปเพื่อดาวน์โหลดเนื้อหาไฟล์
    */
    public function checkFileInfo(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        // [บล็อก 4: ถอดรหัสตัวตนผู้ใช้จาก Token ใน WOPI Request]
        // ก่อนหน้า: Collabora ใน Docker ยิง GET CheckFileInfo เข้ามาพร้อม ?access_token=std_...
        // ทำงาน: ถอดรหัส UserId, UserName และรูปภาพออกมา
        // ถัดไป: ตอบกลับ CheckFileInfo JSON ที่มีข้อมูลตัวตนเฉพาะของแต่ละคน
        $token = $request->query('access_token', '');
        $userId = (string)(session('student_id') ?? '1');
        $userName = session('name') ?? 'นักศึกษา';
        $userPic = session('profile_picture') ?? '';

        $isTeacher = false;
        if (!empty($token) && str_starts_with($token, 'tch_')) {
            $isTeacher = true;
            $raw = substr($token, 4);
            $decodedJson = base64_decode(strtr($raw, '-_', '+/'));
            if ($decodedJson) {
                $decoded = json_decode($decodedJson, true);
                if (is_array($decoded)) {
                    $userId = (string)($decoded['u'] ?? $userId);
                    $userName = $decoded['n'] ?? $userName;
                    $userPic = $decoded['p'] ?? $userPic;
                }
            }
        } elseif (!empty($token) && str_starts_with($token, 'std_')) {
            $raw = substr($token, 4);
            $decodedJson = base64_decode(strtr($raw, '-_', '+/'));
            if ($decodedJson) {
                $decoded = json_decode($decodedJson, true);
                if (is_array($decoded)) {
                    $userId = (string)($decoded['u'] ?? $userId);
                    $userName = $decoded['n'] ?? $userName;
                    $userPic = $decoded['p'] ?? $userPic;
                }
            }
        }

        $responsePayload = [
            'BaseFileName'            => $docInfo['file_name'],
            'Size'                    => file_exists($fullPath) ? filesize($fullPath) : 0,
            'Version'                 => (string)(file_exists($fullPath) ? filemtime($fullPath) : time()),
            'OwnerId'                 => 'admin',
            'UserId'                  => $userId,
            'UserFriendlyName'        => $userName,
            'UserCanWrite'            => !$isTeacher,
            'ReadOnly'                => $isTeacher,
            'UserCanNotWriteRelative' => $isTeacher,
            'SupportsUpdate'          => !$isTeacher,
            'SupportsLocks'           => !$isTeacher,
            'SupportsGetLock'         => true,
            'IsUserRestricted'        => $isTeacher,
            'DisableCopy'             => false,
            'DisablePrint'            => false,
            'DisableExport'           => false,
            'HideSaveOption'          => $isTeacher,
            'ViewModeExtensions'      => 'none',
            'viewModeExtensions'      => 'none',
            'PostMessageOrigin'       => '*',
        ];

        // ใช้ 127.0.0.1:8000 ให้ตรงตาม Content Security Policy (CSP img-src: 127.0.0.1:* http://localhost:*)
        // ของ Collabora Online Iframe (หากใช้ host.docker.internal เบราว์เซอร์จะบล็อกเนื่องจากผิด CSP)
        // ใส่ query string timestamp (?v=...) เพื่อบังคับเบราว์เซอร์และ Collabora โหลดรูปใหม่ทันทีเมื่อมีการเปลี่ยนรูปโปรไฟล์ (Bust Cache)
        $avatarVersion = time();
        if (!empty($userPic)) {
            $checkPicPath = public_path($userPic);
            if (file_exists($checkPicPath)) {
                $avatarVersion = filemtime($checkPicPath);
            }
        }
        $avatarUrl = "http://127.0.0.1:8000/collabora/avatar/{$userId}?v={$avatarVersion}";

        $responsePayload['avatar'] = $avatarUrl;
        $responsePayload['UserExtraInfo'] = [
            'avatar' => $avatarUrl,
            'mail'   => $userName,
        ];

        return response()->json($responsePayload);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 4: WOPI Protocol - ส่งเนื้อหาไฟล์ DOCX ให้ Collabora เรนเดอร์
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Collabora ได้รับผลลัพธ์จาก checkFileInfo() แล้ว
    | • ทำงานต่อ: Collabora นำไฟล์ DOCX ไปเปิดแสดงผลบน Canvas ใน Iframe
    */
    public function getFile(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        if (!file_exists($fullPath)) {
            abort(404, 'File not found');
        }

        // แปลง thaiDistribute/distribute เป็น both (Justified) เพื่อให้ Collabora Online เรนเดอร์จัดเต็มแนวอย่างถูกต้อง
        $this->convertThaiDistributedToJustified($fullPath);

        return response()->file(
            $fullPath,
            [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => 'inline; filename="' . $docInfo['file_name'] . '"',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 5: WOPI Protocol - รับไบต์ไฟล์ที่บันทึกกลับมาจาก Collabora (PutFile)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาพิมพ์งาน หรือกดปุ่ม "บันทึกเอกสาร" ในหน้าเว็บ
    | • ทำงานต่อ: Collabora ส่งสตรีมไฟล์ DOCX ใหม่มาเขียนทับ แล้วตอบกลับ 200 OK
    */
    public function putFile(Request $request, $id = null)
    {
        $token = $request->query('access_token', '');
        if (!empty($token) && str_starts_with($token, 'tch_')) {
            Log::warning("Collabora putFile rejected: Teacher is in view-only mode");
            return response()->json(['error' => 'Teacher is in view-only mode'], 403);
        }

        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        $content = $request->getContent();
        // • ถ้าได้รับไบต์เนื้อหาไฟล์จาก Collabora จริง (ไม่ว่างเปล่าและขนาดมากกว่า 0 ไบต์):
        //   ให้เขียนข้อมูลไบต์ทับลงไฟล์ .docx จริงบนดิสก์
        if ($content !== false && strlen($content) > 0) {
            file_put_contents($fullPath, $content);
            Log::info("Collabora document saved successfully at: {$fullPath} (size: " . strlen($content) . " bytes)");

            // [บล็อก 5.1: สแกนตรวจขนาดรูปภาพเกิน 5MB และบันทึกเวลาอัปเดตเอกสาร]
            // ก่อนหน้า: บันทึกไบต์ไฟล์ DOCX ลงดิสก์สำเร็จ
            // ทำงาน: 1. สแกนขนาดรูปใน word/media/ แบบอ่านเฉพาะ Header ZIP (< 2ms)
            //        2. บันทึก Warning ลง Cache ทั้งตาม project_id และตาม hash ไฟล์ สำหรับส่งไปแจ้งเตือนบนหน้าเว็บ
            //        3. อัปเดต updated_at ในตาราง documents ให้ตรงกับเวลาแก้ไขล่าสุด
            // ถัดไป: ส่งผลลัพธ์ HTTP 200 ItemVersion กลับไปยัง Collabora
            // ตรวจสอบขนาดรูปภาพในไฟล์ DOCX และบันทึก Log (ไม่ต้องเขียนลง Cache เพราะ checkWarning สแกนไฟล์สด)
            try {
                $warnings = $this->checkImages($fullPath);
                if (!empty($warnings)) {
                    Log::info("Collabora checkImages: Found " . count($warnings) . " warnings for " . basename($fullPath));
                }
            } catch (\Throwable $e) {
                Log::warning('Collabora checkImages error: ' . $e->getMessage());
            }

            if (!empty($docInfo['project_id'])) {
                DB::table('documents')
                    ->where('project_id', $docInfo['project_id'])
                    ->update(['updated_at' => now()]);
            }
        }

        return response()->json([
            'ItemVersion' => (string)filemtime($fullPath),
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 6: WOPI Protocol - จัดการ Lock เอกสาร (Lock / Unlock / Refresh / GetLock)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Collabora ได้รับ checkFileInfo() แล้วจะส่งคำขอมาเพื่อทำการ Lock ไฟล์ก่อนเปิดให้แก้ไข
    | • ทำงานต่อ: Collabora ตรวจพบว่าคำขอ Lock ผ่าน (200 OK) และจะอนุญาตให้เข้าสู่โหมด Edit เต็มรูปแบบ
    */
    public function lockFile(Request $request, $id = null)
    {
        $override = strtoupper($request->header('X-WOPI-Override', ''));
        $lock = $request->header('X-WOPI-Lock', '');

        // ตามข้อกำหนดมาตรฐาน WOPI Protocol ตอบกลับ 200 OK พร้อม Header X-WOPI-Lock
        return response('', 200, [
            'X-WOPI-Lock' => $lock,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 7: ตรวจสอบแจ้งเตือนรูปภาพขนาดใหญ่สำหรับหน้า Collabora (Check Warning)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บ Collabora เซฟไฟล์เสร็จ แล้วยิง AJAX มาถามหาสถานะรูป
    | • ทำงาน: สแกนตรวจขนาดรูปภาพจากไฟล์ DOCX ล่าสุดโดยตรงแบบ Real-time (ไม่ใช้ Cache)
    | • ทำงานต่อ: ส่ง JSON ตอบกลับไปแสดงกล่องแจ้งเตือนสีส้มบนหน้าเว็บทันที
    */
    public function checkWarning(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $warnings = [];

        if (!empty($docInfo['full_path']) && file_exists($docInfo['full_path'])) {
            try {
                $warnings = $this->checkImages($docInfo['full_path']);
            } catch (\Throwable $e) {
                $warnings = [];
            }
        }

        return response()->json([
            'warnings' => $warnings,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันเสริม: สแกนตรวจขนาดรูปภาพในไฟล์ DOCX (word/media/)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ฟังก์ชัน putFile() บันทึกข้อมูลไฟล์ DOCX ลงดิสก์เสร็จ
    | • ทำงาน: เปิด ZIP ดูเฉพาะ Header ขนาดไฟล์รูปใน word/media/ (ไม่แตกไฟล์ออก เร็วระดับ < 2ms)
    | • ทำงานต่อ: ส่งคืนรายชื่อรูปที่ขนาดเกิน 5MB เพื่อนำไปแจ้งเตือนบนหน้าเว็บ
    */
    private function checkImages(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $images = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat || !str_starts_with($stat['name'], 'word/media/')) {
                continue;
            }

            $size = $stat['size'];
            if ($size > self::MAX_IMAGE_SIZE) {
                $images[] = [
                    'name'    => basename($stat['name']),
                    'size_mb' => round($size / 1024 / 1024, 2),
                ];
            }
        }

        $zip->close();
        return $images;
    }

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันเสริม: สร้าง URL เปิดเอกสารสำหรับ Collabora Online (Instant Action URL)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ฟังก์ชัน editor() เตรียมส่ง URL ไปแสดงผลใน Iframe
    | • ทำงานต่อ: หน้าเว็บเบราว์เซอร์นำ URL ไปโหลด Iframe ได้ทันทีโดยไม่ต้องรอ HTTP Discovery หน่วงเวลา 2 วินาที
    */
    private function getCollaboraActionUrl(string $collaboraUrl, string $wopiSrc, string $accessToken): string
    {
        // ใช้ Direct Endpoint (/browser/dist/cool.html) เพื่อให้เปิดเอกสารได้รวดเร็วทันทีแบบ Realtime
        return "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission=edit&lang=th-TH";
    }

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันเสริม: บริการฟอนต์ภาษาไทย (TH Sarabun New)
    |--------------------------------------------------------------------------
    */
    public function fontsJson()
    {
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $fontNames = [
            'THSarabunNew.ttf',
            'THSarabunNew Bold.ttf',
            'THSarabunNew Italic.ttf',
            'THSarabunNew BoldItalic.ttf',
        ];

        $fonts = [];
        foreach ($fontNames as $font) {
            $fonts[] = [
                'uri'   => "{$wopiHost}/collabora/fonts/" . rawurlencode($font),
                'stamp' => '1.0',
            ];
        }

        return response()->json([
            'kind'   => 'fontconfiguration',
            'server' => 'Laravel Custom Fonts',
            'fonts'  => $fonts,
        ]);
    }

    public function serveFont(string $file)
    {
        $decoded = rawurldecode($file);
        $fontPath = public_path('fonts/' . $decoded);

        if (!file_exists($fontPath)) {
            abort(404, 'Font not found');
        }

        return response()->file($fontPath, [
            'Content-Type'                => 'font/ttf',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | บริการภาพ Avatar ประจำตัวผู้ใช้สำหรับ Collabora Online
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Collabora Iframe หรือ Docker ร้องขอรูปโปรไฟล์ของผู้เปิดเอกสาร (/collabora/avatar/{id})
    | • ทำงาน: ค้นหารูปโปรไฟล์จากตาราง student (นักศึกษา) หรือ admins (อาจารย์/เจ้าหน้าที่)
    | • ทำงานต่อ: ส่งคืนไฟล์รูปภาพจริง (JPG/PNG) หรือ SVG ตัวอักษรย่อหากยังไม่มีรูป
    */
    public function serveAvatar($id)
    {
        $pic = null;
        $name = 'ผู้ใช้งาน';

        // 1. กรณีเป็นอาจารย์ (รหัสขึ้นต้นด้วย tch_ หรือค้นพบในตาราง admins)
        if (str_starts_with((string)$id, 'tch_')) {
            $adminId = substr((string)$id, 4);
            $admin = DB::table('admins')->where('id', $adminId)->first();
            if ($admin) {
                $pic = $admin->profile_picture;
                $name = $admin->name ?? 'อาจารย์';
            }
        } else {
            // 2. กรณีเป็นนักศึกษา
            $student = DB::table('student')
                ->where('student_id', $id)
                ->orWhere('id', $id)
                ->first();

            if ($student) {
                $pic = $student->profile_picture;
                $name = $student->name ?? 'นักศึกษา';
            } else {
                // เผื่อส่ง id ตัวเลขของอาจารย์เข้ามาตรงๆ โดยไม่มี tch_
                $admin = DB::table('admins')->where('id', $id)->first();
                if ($admin) {
                    $pic = $admin->profile_picture;
                    $name = $admin->name ?? 'อาจารย์';
                }
            }
        }

        // 3. ตรวจสอบไฟล์รูปภาพจริงบนเซิร์ฟเวอร์
        if ($pic) {
            $fullPath = public_path($pic);

            // กรณีเป็นรูปนักศึกษารูปแบบเดิมที่ไม่ได้ระบุโฟลเดอร์ student ใน path
            if (!file_exists($fullPath) && !str_contains($pic, 'student') && !str_contains($pic, 'teacherandofficer')) {
                $altPath = public_path(str_replace('profile_image/', 'profile_image/student/', $pic));
                if (file_exists($altPath)) {
                    $fullPath = $altPath;
                }
            }

            if (file_exists($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                return response()->file($fullPath, [
                    'Content-Type'                => $mime,
                    'Access-Control-Allow-Origin' => '*',
                    'Cache-Control'               => 'no-cache, private, must-revalidate',
                    'Pragma'                      => 'no-cache',
                    'Expires'                     => '0',
                ]);
            }
        }

        // 4. กรณีไม่มีรูป หรือหาไฟล์ไม่พบ ให้สร้างเป็น Dynamic SVG Avatar ตามชื่อจริง
        $cleanName = preg_replace('/^((ศ|รศ|ผศ|ดร|อ|อาจารย์|นาย|นางสาว|นาง|ด\.ช\.|ด\.ญ\.)\.?\s*)+/u', '', $name);
        $initial = mb_substr(trim($cleanName), 0, 1) ?: mb_substr(trim($name), 0, 1) ?: 'อ';
        $colors = ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316'];
        $bgColor = $colors[abs(crc32((string)$id)) % count($colors)];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
             . '<circle cx="64" cy="64" r="64" fill="' . $bgColor . '"/>'
             . '<text x="50%" y="54%" font-family="-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif" font-weight="bold" font-size="56" fill="#ffffff" text-anchor="middle" dominant-baseline="middle">' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '</text>'
             . '</svg>';

        return response($svg, 200, [
            'Content-Type'                => 'image/svg+xml',
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control'               => 'no-cache, private, must-revalidate',
            'Pragma'                      => 'no-cache',
            'Expires'                     => '0',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 9: ตรวจจับและแปลงการจัดย่อหน้า "กระจายแบบไทย" -> "เต็มแนว (Justified)"
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: Collabora โหลดหรือดาวน์โหลดไฟล์ DOCX ผ่าน WOPI
    | • ทำงาน: สแกนโครงสร้าง OpenXML ใน DOCX (document.xml, styles.xml) หากพบ
    |         w:val="thaiDistribute" หรือ "distribute" จะแปลงเป็น w:val="both" (Justified)
    | • ทำงานต่อ: Collabora Online (LibreOffice Writer Engine) เรนเดอร์ข้อความชิดขอบสองข้าง (Justified) อย่างสมบูรณ์
    */
    public function convertThaiDistributedToJustified(string $docxPath): bool
    {
        if (!file_exists($docxPath) || !is_writable($docxPath)) {
            return false;
        }

        // ป้องกันไม่ให้แตะต้องหรือแก้ไขไฟล์แม่แบบ testtemplate.docx บนดิสก์โดยเด็ดขาด
        $templatePath = str_replace('\\', '/', public_path('document/template/testtemplate.docx'));
        if (str_replace('\\', '/', $docxPath) === $templatePath) {
            return false;
        }

        $zip = new \ZipArchive();
        if ($zip->open($docxPath) !== true) {
            return false;
        }

        $modified = false;
        $xmlFiles = ['word/document.xml', 'word/styles.xml'];

        foreach ($xmlFiles as $xmlFile) {
            $content = $zip->getFromName($xmlFile);
            if ($content !== false) {
                // ตรวจหาการจัดกระจายแบบไทย (thaiDistribute หรือ distribute)
                if (preg_match('/<w:jc\s+[^>]*w:val=["\'](thaiDistribute|distribute)["\'][^>]*\/?>/i', $content)) {
                    $newContent = preg_replace(
                        '/(<w:jc\s+[^>]*w:val=["\'])(thaiDistribute|distribute)(["\'][^>]*\/?>)/i',
                        '${1}both${3}',
                        $content
                    );

                    if ($newContent !== null && $newContent !== $content) {
                        $zip->addFromString($xmlFile, $newContent);
                        $modified = true;
                    }
                }
            }
        }

        $zip->close();

        if ($modified) {
            Log::info("Collabora: Converted Thai Distributed (thaiDistribute/distribute) to Justified (both) in: {$docxPath}");
        }

        return $modified;
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 10: ส่งออกดาวน์โหลดเป็น Microsoft Word (.docx) พร้อมแปลงกลับเป็นไทย
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาคลิกปุ่ม "ดาวน์โหลด Word (.docx)" บนแถบ Header Bar
    | • ทำงาน: ก๊อปปี้ไฟล์ชั่วคราว แล้วแปลงการจัดหน้า Justified (both) กลับเป็น
    |         กระจายแบบไทย (thaiDistribute) เพื่อให้เปิดใน MS Word แสดงผลแบบไทยแท้
    | • ทำงานต่อ: ส่ง Response Download ไฟล์ .docx ให้นักศึกษาแล้วลบไฟล์ Temp ทิ้ง
    */
    public function downloadWord(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        if (!file_exists($fullPath)) {
            abort(404, 'ไม่พบไฟล์เอกสารสำหรับดาวน์โหลด');
        }

        // [บล็อก 10.1: สร้างสำเนาชั่วคราวสำหรับส่งออก ไม่กระทบไฟล์ต้นฉบับ]
        // ก่อนหน้า: ตรวจสอบพบไฟล์เอกสารบนดิสก์
        // ทำงาน: ก๊อปปี้ไฟล์ไปยังโฟลเดอร์ Temp
        // ถัดไป: นำไฟล์ Temp ไปแปลงการจัดหน้ากลับเป็นไทย
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }
        $tempPath = $tempDir . '/export_' . uniqid() . '.docx';
        copy($fullPath, $tempPath);

        // [บล็อก 10.2: แปลง Justified (both) กลับเป็น กระจายแบบไทย (thaiDistribute)]
        // ก่อนหน้า: มีไฟล์ Temp สำเนาพร้อมแก้ไข
        // ทำงาน: เรียก convertJustifiedToThaiDistributed สลับแท็ก OpenXML กลับเป็น thaiDistribute
        // ถัดไป: ส่งไฟล์ให้นักศึกษาดาวน์โหลด
        $this->convertJustifiedToThaiDistributed($tempPath);

        $downloadFilename = ($docInfo['display_title'] ?: 'เอกสารโครงงาน') . '.docx';

        return response()->download($tempPath, $downloadFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }


    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 12: ตรวจจับและแปลงการจัดย่อหน้า "เต็มแนว (Justified)" -> "กระจายแบบไทย (thaiDistribute)"
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ฟังก์ชัน downloadWord() เตรียมไฟล์สำเนาสำหรับส่งออก
    | • ทำงาน: สแกน OpenXML ใน DOCX แทนที่ w:val="both" กลับเป็น w:val="thaiDistribute"
    | • ทำงานต่อ: เมื่อเปิดในโปรแกรม Microsoft Word บนเครื่อง จะเป็นการจัดกระจายแบบไทยแท้
    */
    public function convertJustifiedToThaiDistributed(string $docxPath): bool
    {
        if (!file_exists($docxPath) || !is_writable($docxPath)) {
            return false;
        }

        // ป้องกันไม่ให้แตะต้องหรือแก้ไขไฟล์แม่แบบ testtemplate.docx บนดิสก์โดยเด็ดขาด
        $templatePath = str_replace('\\', '/', public_path('document/template/testtemplate.docx'));
        if (str_replace('\\', '/', $docxPath) === $templatePath) {
            return false;
        }

        $zip = new \ZipArchive();
        if ($zip->open($docxPath) !== true) {
            return false;
        }

        $modified = false;
        $xmlFiles = ['word/document.xml', 'word/styles.xml'];

        foreach ($xmlFiles as $xmlFile) {
            $content = $zip->getFromName($xmlFile);
            if ($content !== false) {
                if (preg_match('/<w:jc\s+[^>]*w:val=["\']both["\'][^>]*\/?>/i', $content)) {
                    $newContent = preg_replace(
                        '/(<w:jc\s+[^>]*w:val=["\'])both(["\'][^>]*\/?>)/i',
                        '${1}thaiDistribute${2}',
                        $content
                    );

                    if ($newContent !== null && $newContent !== $content) {
                        $zip->addFromString($xmlFile, $newContent);
                        $modified = true;
                    }
                }
            }
        }

        $zip->close();

        if ($modified) {
            Log::info("Collabora: Reverted Justified (both) back to Thai Distributed (thaiDistribute) in: {$docxPath}");
        }

        return $modified;
    }
}
