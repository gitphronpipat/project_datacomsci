<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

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
                $cleanFileName = pathinfo($fullPath, PATHINFO_FILENAME);
                $cleanFileName = preg_replace('/^v\d+_/', '', $cleanFileName);
                $docRecord = DB::table('documents')
                    ->where('title', $cleanFileName)
                    ->orWhere('title', pathinfo($fullPath, PATHINFO_FILENAME))
                    ->first();
                $foundProjectId = $docRecord ? $docRecord->project_id : null;
                $isSnapshot = str_contains($decoded, 'versions/') || str_contains($decoded, 'versions\\');

                return [
                    'full_path'           => $fullPath,
                    'relative_path'       => $decoded,
                    'file_name'           => basename($fullPath),
                    'display_title'       => pathinfo($fullPath, PATHINFO_FILENAME),
                    'group_folder'        => basename(dirname($fullPath)),
                    'project_id'          => $foundProjectId,
                    'is_snapshot_version' => $isSnapshot,
                    'status'              => $isSnapshot ? 'submitted' : ($docRecord->status ?? 'draft'),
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

        // [บล็อก 1.6: ตรวจสอบการเปิดดูประวัติเวอร์ชันย้อนหลัง (Snapshot Version)]
        $reqVersion = $request->query('version');
        $isSnapshotVersion = false;
        $viewVersion = null;

        if (!empty($reqVersion)) {
            $reqVersionInt = (int)$reqVersion;
            $curVer = (int)($docRecord->current_version ?? 1);
            if ($reqVersionInt > 0 && $reqVersionInt < $curVer) {
                $snapshotFile = $folderPath . DIRECTORY_SEPARATOR . 'versions' . DIRECTORY_SEPARATOR . "v{$reqVersionInt}_" . $fileName;
                if (file_exists($snapshotFile)) {
                    $fullFilePath = $snapshotFile;
                    $relativeSnapshotPath = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $snapshotFile);
                    $relativeSnapshotPath = str_replace('\\', '/', $relativeSnapshotPath);
                    $relativeFilePath = $relativeSnapshotPath;
                    $isSnapshotVersion = true;
                    $viewVersion = $reqVersionInt;
                }
            }
        }

        return [
            'full_path'            => $fullFilePath,
            'relative_path'        => $relativeFilePath,
            'folder_path'          => $folderPath,
            'file_name'            => $fileName,
            'display_title'        => $displayTitle,
            'project_id'           => $foundProjectId,
            'group_folder'         => $groupFolder,
            'document_id'          => $docRecord->id ?? null,
            'current_version'      => $docRecord->current_version ?? 1,
            'status'               => $isSnapshotVersion ? 'submitted' : ($docRecord->status ?? 'draft'),
            'comments'             => $docRecord->comments ?? '[]',
            'submitted_at'         => $docRecord->submitted_at ?? null,
            'submission_approvals' => $docRecord->submission_approvals ?? '[]',
            'revision_requests'    => $docRecord->revision_requests ?? '[]',
            'version_history'      => $docRecord->version_history ?? '[]',
            'is_snapshot_version'  => $isSnapshotVersion,
            'view_version'         => $viewVersion,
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
        // ทำงาน: ฝัง UserId, UserName, Avatar และ Host Origin (โดเมนหน้าเว็บของเบราว์เซอร์) ลงใน Token เพื่อให้ Collabora ปลดล็อก PostMessage API
        // ถัดไป: ประกอบเป็น Action URL ส่งเข้า Iframe
        $tokenPayload = [
            'u' => $currentUserId,
            'n' => $currentUserName,
            'p' => $currentUserPic,
            'o' => $request->getSchemeAndHttpHost(),
            't' => time(),
        ];
        $accessToken = 'std_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        $isFullySubmitted = in_array($docInfo['status'] ?? '', ['submitted', 'forwarded_to_officer', 'approved']);
        $canRecall = false;
        $actionUrl = $this->getCollaboraActionUrl($collaboraUrl, $wopiSrc, $accessToken, $isFullySubmitted);

        // [บล็อก 2.5: คำนวณสถานะการยินยอมส่งเล่มตรวจร่วมกันของสมาชิกในกลุ่ม (Co-approval Status)]
        // • ก่อนหน้า: มีข้อมูล projectMembers ครบถ้วน และมี docInfo
        // • ทำงาน: ถอดรหัส JSON submission_approvals เพื่อตรวจสอบว่าสมาชิกคนใดกดยืนยันแล้วบ้าง
        // • ถัดไป: ส่งข้อมูลสรุป approvedCount, totalMembers, hasCurrentApproved ไปแสดงใน Blade
        $rawApprovals = json_decode($docInfo['submission_approvals'] ?? '[]', true);
        if (!is_array($rawApprovals)) {
            $rawApprovals = [];
        }

        $totalMembers = count($projectMembers);
        $approvedStudentIds = [];
        $approvalsMap = [];
        // [บล็อก 2.6: แยกแยะข้อมูลการยินยอมระหว่างรูปแบบ List เก่า กับ Key-Value ใหม่]
        // • ก่อนหน้า: มี $rawApprovals จาก json_decode('submission_approvals')
        // • ทำงาน: แยกแยะรหัสนักศึกษา (Student ID) และเวลาที่กดยืนยัน (Timestamp) โดยไม่สับสนกับ key ตัวเลขอารบิก
        // • ถัดไป: ส่ง $approvedStudentIds และ $approvalsMap ไปให้ Blade แสดง badge สีเขียว/เหลือง
        if (array_is_list($rawApprovals)) {
            foreach ($rawApprovals as $v) {
                $sid = (string)$v;
                if (!str_contains($sid, ':')) {
                    $approvedStudentIds[] = $sid;
                    $approvalsMap[$sid] = null;
                }
            }
        } else {
            foreach ($rawApprovals as $k => $v) {
                $sid = (string)$k;
                if (str_contains($sid, ':')) {
                    continue;
                }
                $approvedStudentIds[] = $sid;
                $approvalsMap[$sid] = is_string($v) ? $v : null;
            }
        }

        $approvedCount = count($approvedStudentIds);
        $hasCurrentApproved = in_array((string)$currentUserId, $approvedStudentIds);
        $isFullySubmitted = in_array($docInfo['status'] ?? '', ['submitted', 'forwarded_to_officer', 'approved']) || ($approvedCount >= $totalMembers && $totalMembers > 0);
        $canRecall = false;

        // [บล็อก 2.7: ตรวจสอบรูปภาพขนาดเกิน 5 MB เพื่อควบคุมสิทธิ์การส่งตรวจใน Blade]
        // • ก่อนหน้า: ได้รับข้อมูล $docInfo และที่อยู่ไฟล์จริง $fullPath
        // • ทำงาน: สแกนตรวจขนาดรูปภาพใน DOCX แบบสด
        // • ถัดไป: ส่งตัวแปร hasImageWarnings และ imageWarnings ไปยัง Blade
        $imageWarnings = [];
        if (!empty($docInfo['full_path']) && file_exists($docInfo['full_path'])) {
            try {
                $imageWarnings = $this->checkImages($docInfo['full_path']);
            } catch (\Throwable $e) {
                $imageWarnings = [];
            }
        }
        $hasImageWarnings = !empty($imageWarnings);

        // [บล็อก 2.4: คำนวณประวัติการสั่งแก้ไขเพื่อปรับข้อความปุ่มส่งตรวจ]
        // • ก่อนหน้า: ตรวจสอบรูปภาพและดึงข้อมูล $docInfo เรียบร้อย
        // • ทำงาน: ตรวจว่าเล่มนี้เคยผ่านการสั่งแก้ไขหรือไม่ (current_version > 1 หรือมี revision_requests หรือมี snapshot)
        // • ทำงานต่อ: ส่งค่า hasRevisionHistory เพื่อเปลี่ยนข้อความปุ่มเป็น "ส่งที่แก้ไข"
        $hasRevisionHistory = false;
        if (!empty($docInfo['document_id'])) {
            $hasRevisionHistory = ((int)($docInfo['current_version'] ?? 1) > 1)
                || (!empty($docInfo['revision_requests']) && $docInfo['revision_requests'] !== '[]' && $docInfo['revision_requests'] !== '{}')
                || (!empty($docInfo['version_history']) && $docInfo['version_history'] !== '[]')
                || (DB::table('document_versions')->where('document_id', $docInfo['document_id'])->exists());
        }

        // ดึงข้อมูลโครงงานเพื่อตรวจสอบสถานะขั้นตอนปัจจุบัน (wait / passed_50 / success)
        $project = !empty($docInfo['project_id'])
            ? DB::table('projects')->where('id', $docInfo['project_id'])->first()
            : null;
        $projectStatus = $project->status_project ?? 'wait';

        $data = [
            'content'             => 'student/page_collabora',
            'active_menu'         => 'page_collabora',
            'actionUrl'           => $actionUrl,
            'accessToken'         => $accessToken,
            'accessTokenTtl'      => 0,
            'docInfo'             => $docInfo,
            'doc'                 => ['filename' => $docInfo['file_name']],
            'project'             => $project,
            'projectStatus'       => $projectStatus,
            'projectMembers'      => $projectMembers,
            'currentUser'         => [
                'id'     => $currentUserId,
                'name'   => $currentUserName,
                'avatar' => $currentUserPic ? asset($currentUserPic) : '',
            ],
            'approvalsMap'        => $approvalsMap,
            'approvedStudentIds'  => $approvedStudentIds,
            'approvedCount'       => $approvedCount,
            'totalMembers'        => $totalMembers,
            'hasCurrentApproved'  => $hasCurrentApproved,
            'isFullySubmitted'    => $isFullySubmitted,
            'hasRevisionHistory'  => $hasRevisionHistory,
            'canRecall'           => $canRecall,
            'hasImageWarnings'    => $hasImageWarnings,
            'imageWarnings'       => $imageWarnings,
            'isSnapshotVersion'   => !empty($docInfo['is_snapshot_version']),
            'viewVersion'         => $docInfo['view_version'] ?? null,
            'currentVersion'      => $docInfo['current_version'] ?? 1,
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

        // ดึง Host Origin ที่แท้จริงของหน้าเว็บเบราว์เซอร์ เพื่อส่งให้ Collabora Online ปลดล็อกระบบ PostMessage
        $hostOrigin = 'http://127.0.0.1:8000';
        if (!empty($decoded['o'])) {
            $hostOrigin = $decoded['o'];
        } elseif ($request->header('Origin')) {
            $hostOrigin = $request->header('Origin');
        } elseif (env('APP_URL')) {
            $hostOrigin = rtrim(env('APP_URL'), '/');
        }

        // [บล็อก 4.1: กำหนดสิทธิ์การเปิดเอกสาร (Read-only หากส่งตรวจแล้ว หรือเป็นอาจารย์)]
        // • ก่อนหน้า: ได้ข้อมูลตัวตนและสถานะเอกสาร $docInfo
        // • ทำงาน: หากสถานะเอกสารเป็น submitted หรือ forwarded_to_officer จะล็อคเป็นโหมดดูอย่างเดียวทันที
        // • ถัดไป: ส่ง WOPI CheckFileInfo JSON ควบคุมการทำงานของ Collabora Online
        $isDocLocked = in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer']);
        $isReadOnly = $isTeacher || $isDocLocked;

        $responsePayload = [
            'BaseFileName'            => $docInfo['file_name'],
            'Size'                    => file_exists($fullPath) ? filesize($fullPath) : 0,
            'Version'                 => (string)(file_exists($fullPath) ? filemtime($fullPath) : time()),
            'OwnerId'                 => 'admin',
            'UserId'                  => $userId,
            'UserFriendlyName'        => $userName,
            'UserCanWrite'            => !$isReadOnly,
            'ReadOnly'                => $isReadOnly,
            'UserCanNotWriteRelative' => $isReadOnly,
            'SupportsUpdate'          => !$isReadOnly,
            'SupportsLocks'           => !$isReadOnly,
            'SupportsGetLock'         => true,
            'IsUserRestricted'        => $isReadOnly,
            'DisableCopy'             => false,
            'DisablePrint'            => false,
            'DisableExport'           => false,
            'HideSaveOption'          => $isReadOnly,
            'ViewModeExtensions'      => 'none',
            'viewModeExtensions'      => 'none',
            'PostMessageOrigin'       => $hostOrigin,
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

        // ปฏิเสธการบันทึกหากเป็นไฟล์ Snapshot ประวัติเวอร์ชัน หรือเอกสารอยู่ในสถานะส่งตรวจแล้ว (Lock Read-only)
        if (!empty($docInfo['is_snapshot_version']) || str_contains($fullPath, 'versions') || in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer'])) {
            Log::warning("Collabora putFile rejected: Document or snapshot is locked ({$docInfo['status']})");
            return response()->json(['error' => 'Document is locked in view-only mode'], 403);
        }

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
    private function getCollaboraActionUrl(string $collaboraUrl, string $wopiSrc, string $accessToken, bool $isReadOnly = false): string
    {
        // ใช้ Direct Endpoint (/browser/dist/cool.html) เพื่อให้เปิดเอกสารได้รวดเร็วทันทีแบบ Realtime
        // หากส่งตรวจแล้ว ($isReadOnly = true) จะส่ง permission=readonly เพื่อล็อคเอกสารเป็นโหมดดูอย่างเดียว
        $permission = $isReadOnly ? 'readonly' : 'edit';
        return "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$permission}&lang=th-TH";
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

        // 1. กรณีเป็นอาจารย์หรือเจ้าหน้าที่ (รหัสขึ้นต้นด้วย tch_ หรือ tch_off_ หรือค้นพบในตาราง admins)
        if (str_starts_with((string)$id, 'tch_')) {
            $adminId = substr((string)$id, 4);
            if (str_starts_with($adminId, 'off_')) {
                $adminId = substr($adminId, 4);
            }
            $admin = DB::table('admins')->where('id', $adminId)->first();
            if ($admin) {
                $pic = $admin->profile_picture;
                $name = $admin->name ?? ($admin->role === 'officer' ? 'เจ้าหน้าที่' : 'อาจารย์');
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
                // เผื่อส่ง id ตัวเลขของอาจารย์หรือเจ้าหน้าที่เข้ามาตรงๆ โดยไม่มี tch_
                $admin = DB::table('admins')->where('id', $id)->first();
                if ($admin) {
                    $pic = $admin->profile_picture;
                    $name = $admin->name ?? ($admin->role === 'officer' ? 'เจ้าหน้าที่' : 'อาจารย์');
                }
            }
        }

        // 3. ตรวจสอบไฟล์รูปภาพจริงบนเซิร์ฟเวอร์
        if ($pic) {
            $fullPath = public_path($pic);

            // กรณี path ไม่พบ ให้ค้นหาในโฟลเดอร์ย่อย teacherandofficer หรือ student
            if (!file_exists($fullPath)) {
                if (!str_contains($pic, 'teacherandofficer')) {
                    $altTeacher = public_path(str_replace('profile_image/', 'profile_image/teacherandofficer/', $pic));
                    if (file_exists($altTeacher)) {
                        $fullPath = $altTeacher;
                    }
                }
                if (!file_exists($fullPath) && !str_contains($pic, 'student')) {
                    $altStudent = public_path(str_replace('profile_image/', 'profile_image/student/', $pic));
                    if (file_exists($altStudent)) {
                        $fullPath = $altStudent;
                    }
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
    | • ทำงานก่อน: นักศึกษาหรืออาจารย์คลิกปุ่มดาวน์โหลดไฟล์ Word บน Header Bar หรือประวัติเวอร์ชัน
    | • ทำงาน: หากระบุ query ?version=... ให้ดาวน์โหลดไฟล์ snapshot ของเวอร์ชันนั้น ถ้าไม่ระบุให้โหลดเวอร์ชันล่าสุด
    | • ทำงานต่อ: ส่ง Response Download ไฟล์ .docx ให้ผู้ใช้แล้วลบไฟล์ Temp ทิ้ง
    */
    public function downloadWord(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];
        $folderPath = $docInfo['folder_path'] ?? dirname($fullPath);
        $fileName = $docInfo['file_name'] ?? basename($fullPath);

        // รองรับการดาวน์โหลดไฟล์เวอร์ชันย้อนหลัง (Snapshot Versions)
        $reqVersion = $request->query('version');
        $targetPath = $fullPath;
        $verSuffix = '';

        if (!empty($reqVersion)) {
            $snapshotFile = $folderPath . DIRECTORY_SEPARATOR . 'versions' . DIRECTORY_SEPARATOR . "v{$reqVersion}_" . $fileName;
            if (file_exists($snapshotFile)) {
                $targetPath = $snapshotFile;
                $verSuffix = "_v{$reqVersion}";
            }
        }

        if (!file_exists($targetPath)) {
            abort(404, 'ไม่พบไฟล์เอกสารสำหรับดาวน์โหลด');
        }

        // [บล็อก 10.1: สร้างสำเนาชั่วคราวสำหรับส่งออก ไม่กระทบไฟล์ต้นฉบับ]
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }
        $tempPath = $tempDir . '/export_' . uniqid() . '.docx';
        copy($targetPath, $tempPath);

        // [บล็อก 10.2: แปลง Justified (both) กลับเป็น กระจายแบบไทย (thaiDistribute)]
        $this->convertJustifiedToThaiDistributed($tempPath);

        $downloadFilename = ($docInfo['display_title'] ?: 'เอกสารโครงงาน') . $verSuffix . '.docx';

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

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชัน: สลับสถานะยินยอมส่งเล่มตรวจของสมาชิกในกลุ่ม (Toggle Co-Approval)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาคลิกปุ่ม "ยืนยันส่งเล่มตรวจ" หรือ "ยกเลิกการยืนยัน" ใน Modal
    | • ทำงาน: 1. ตรวจสอบสิทธิ์ว่าผู้ใช้สังกัดโครงงานนี้จริง
    |          2. สลับสถานะ (ถ้ายังไม่กด -> บันทึกเวลาที่กด, ถ้ากดแล้ว -> ถอนชื่อออก)
    |          3. ถ้าสมาชิกทุกคนกดครบ -> เปลี่ยน documents.status = 'submitted' และบันทึก submitted_at
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอแบบ Real-time พร้อมแสดงผลแจ้งเตือน
    */
    public function toggleSubmissionApproval(Request $request)
    {
        try {
            $studentId = (string)(session('student_id') ?? '');
            if (!$studentId && session('id')) {
                $st = DB::table('student')->where('id', session('id'))->first();
                if ($st) {
                    $studentId = (string)$st->student_id;
                }
            }

            if (!$studentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลเซสชันนักศึกษา กรุณาเข้าสู่ระบบใหม่อีกครั้ง'
                ], 401);
            }

            $documentId = $request->input('document_id');
            $projectId = $request->input('project_id');

            // ค้นหาเอกสารในตาราง documents
            $query = DB::table('documents');
            if ($documentId) {
                $query->where('id', $documentId);
            } elseif ($projectId) {
                $query->where('project_id', $projectId);
            } else {
                $member = DB::table('project_members')->where('student_id', $studentId)->first();
                if ($member) {
                    $query->where('project_id', $member->project_id);
                }
            }

            $doc = $query->first();
            if (!$doc) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบเอกสารของโครงงานนี้ในระบบ'
                ], 404);
            }

            // ตรวจสอบว่านักศึกษาคนนี้เป็นสมาชิกของโครงงานจริงหรือไม่
            $isMember = DB::table('project_members')
                ->where('project_id', $doc->project_id)
                ->where('student_id', $studentId)
                ->exists();

            if (!$isMember) {
                return response()->json([
                    'success' => false,
                    'message' => 'คุณไม่ได้เป็นสมาชิกในกลุ่มโครงงานนี้'
                ], 403);
            }

            // ถ้าเอกสารถูกส่งต่อให้เจ้าหน้าที่แล้ว ห้ามแก้ไข
            if ($doc->status === 'forwarded_to_officer') {
                return response()->json([
                    'success' => false,
                    'message' => 'เอกสารถูกส่งต่อให้เจ้าหน้าที่แล้ว ไม่สามารถเปลี่ยนแปลงการยืนยันได้'
                ], 400);
            }

            // ดึงรายชื่อสมาชิกทั้งหมดในกลุ่มโครงงาน
            $memberRecords = DB::table('project_members')
                ->where('project_members.project_id', $doc->project_id)
                ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                ->select('project_members.student_id', 'student.name', 'student.profile_picture')
                ->get();

            $totalMembers = $memberRecords->count();

            // ดึงข้อมูลการอนุมัติปัจจุบัน
            $rawApprovals = json_decode($doc->submission_approvals ?? '[]', true);
            if (!is_array($rawApprovals)) {
                $rawApprovals = [];
            }

            // [บล็อก 4.2: เตรียมข้อมูลการยินยอมให้อยู่ในรูป key-value: student_id => timestamp]
            // • ก่อนหน้า: ดึง JSON submission_approvals จากฐานข้อมูล
            // • ทำงาน: กรองจับคู่รหัสนักศึกษากับวันเวลา โดยตัด key วันเวลาที่ผิดปกติทิ้ง และรองรับทั้งแบบ list เดิมกับ map ใหม่
            // • ถัดไป: เพิ่มหรือลบ (Toggle) การยินยอมของนักศึกษาคนปัจจุบัน
            $approvals = [];
            if (array_is_list($rawApprovals)) {
                foreach ($rawApprovals as $v) {
                    $sid = (string)$v;
                    if (!str_contains($sid, ':')) {
                        $approvals[$sid] = now()->format('Y-m-d H:i:s');
                    }
                }
            } else {
                foreach ($rawApprovals as $k => $v) {
                    $sid = (string)$k;
                    if (str_contains($sid, ':')) {
                        continue;
                    }
                    $approvals[$sid] = is_string($v) ? $v : now()->format('Y-m-d H:i:s');
                }
            }

            // [บล็อก 4.2.1: สแกนตรวจขนาดรูปภาพในไฟล์ DOCX สำหรับควบคุมสิทธิ์การส่งตรวจ]
            $resolvedDoc = $this->resolveDocumentInfo($request);
            $fullPath = $resolvedDoc['full_path'] ?? null;
            $imageWarnings = [];
            if (!empty($fullPath) && file_exists($fullPath)) {
                try {
                    $imageWarnings = $this->checkImages($fullPath);
                } catch (\Throwable $e) {
                    $imageWarnings = [];
                }
            }
            $hasImageWarnings = !empty($imageWarnings);

            // คำนวณว่าส่งเล่มสมบูรณ์ไปแล้วหรือไม่
            $isAlreadyFullySubmitted = in_array($doc->status, ['submitted', 'forwarded_to_officer', 'approved']) || (count($approvals) >= $totalMembers && $totalMembers > 0);

            // [บล็อก 4.3: ตรวจสอบสถานะการยินยอมปัจจุบันโดยไม่สลับสถานะ (Check-only Mode)]
            // • ก่อนหน้า: ประมวลผลและกรองข้อมูล $approvals เสร็จสิ้น
            // • ทำงาน: หากเป็น request ตรวจสอบสถานะ (action == 'check') ให้คืนค่าข้อมูลสถานะทันทีโดยไม่ต้องบันทึกลง DB
            // • ถัดไป: ส่งข้อมูลสถานะ JSON กลับไปอัปเดต Modal ของเพื่อนร่วมกลุ่มแบบ Real-time
            if ($request->input('action') === 'check') {
                return response()->json([
                    'success'              => true,
                    'action'               => 'status',
                    'message'              => 'สถานะการยินยอมปัจจุบัน',
                    'approved_count'       => count($approvals),
                    'total_members'        => $totalMembers,
                    'has_current_approved' => isset($approvals[$studentId]),
                    'is_fully_submitted'   => $isAlreadyFullySubmitted,
                    'can_recall'           => false,
                    'has_image_warnings'   => $hasImageWarnings,
                    'image_warnings'       => $imageWarnings,
                    'approvals'            => $approvals,
                ]);
            }

            // [บล็อก 4.4: ปฏิเสธการดึงเล่มกลับมาแก้ไขเมื่อส่งตรวจแล้ว]
            // • ก่อนหน้า: ตรวจสอบสถานะเอกสารปัจจุบัน
            // • ทำงาน: หากเอกสารส่งไปแล้ว ไม่อนุญาตให้ยกเลิกการส่งเล่ม
            // • ถัดไป: แจ้งเตือนปฏิเสธ
            if ($request->input('action') === 'recall') {
                return response()->json([
                    'success' => false,
                    'message' => 'เอกสารถูกส่งให้อาจารย์ที่ปรึกษาตรวจเรียบร้อยแล้ว ไม่สามารถยกเลิกการส่งได้',
                ], 422);
            }

            $action = '';
            $message = '';
            $nowStr = now()->format('Y-m-d H:i:s');

            if (isset($approvals[$studentId])) {
                // หากเอกสารถูกส่งให้อาจารย์แล้ว ห้ามยกเลิกการยืนยัน
                if ($isAlreadyFullySubmitted) {
                    return response()->json([
                        'success' => false,
                        'message' => 'สมาชิกทุกคนกดยืนยันครบแล้ว และเล่มเอกสารถูกส่งให้อาจารย์ที่ปรึกษาแล้ว ไม่สามารถยกเลิกการยืนยันได้',
                    ], 422);
                }

                // หากยังยืนยันไม่ครบทุกคน -> ยกเลิกการยืนยันของตนเองได้ (Revoke)
                unset($approvals[$studentId]);
                $action = 'revoked';

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'status'               => 'draft',
                    'updated_at'           => now(),
                ];
                DB::table('documents')->where('id', $doc->id)->update($updateData);

                $message = 'คุณได้ยกเลิกการยืนยันส่งเล่มเรียบร้อยแล้ว';
            } else {
                // [บล็อก 4.5: ป้องกันการกดยืนยันส่งเล่มหากพบรูปภาพขนาดเกิน 5 MB]
                // • ก่อนหน้า: ตรวจพบว่านักศึกษาต้องการกดยืนยันส่งเล่มตรวจ
                // • ทำงาน: หากตรวจพบว่ามีรูปภาพเกิน 5 MB ปฏิเสธการยืนยันทันที พร้อมส่งข้อความเตือน
                // • ถัดไป: ไม่บันทึกการยืนยันลง DB และบังคับให้นักศึกษาไปบีบอัดรูปภาพก่อนส่ง
                if ($hasImageWarnings) {
                    $firstImg = $imageWarnings[0];
                    return response()->json([
                        'success'            => false,
                        'has_image_warnings' => true,
                        'image_warnings'     => $imageWarnings,
                        'message'            => "ไม่สามารถยืนยันส่งตรวจได้ เนื่องจากพบรูปภาพ {$firstImg['name']} ({$firstImg['size_mb']} MB) มีขนาดเกิน 5 MB กรุณาลดขนาดรูปภาพก่อนส่ง",
                    ], 422);
                }

                // หากยังไม่ได้กดยืนยัน -> บันทึกการยืนยัน
                $approvals[$studentId] = $nowStr;
                $action = 'approved';

                $approvedCount = count($approvals);
                $isCompleted = ($approvedCount >= $totalMembers);

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'updated_at'           => now(),
                ];

                if ($isCompleted) {
                    /*
                    |--------------------------------------------------------------------------
                    | บล็อก: อัปเดตประวัติเวอร์ชันปัจจุบันเมื่อส่งตรวจครบทุกคน
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: สมาชิกทุกคนในกลุ่มกดยืนยันส่งเล่มตรวจครบ 100%
                    | • ทำงาน: ปรับสถานะของเวอร์ชันปัจจุบันใน version_history เป็น 'submitted' (ส่งตรวจแล้ว)
                    | • ทำงานต่อ: ปรับสถานะเล่มเป็น submitted เพื่อให้อาจารย์เปิดตรวจรอบใหม่
                    */
                    // [บล็อก: ตรวจสอบผู้สั่งแก้ไขรอบล่าสุด เพื่อกำหนดปลายทางส่งตรวจ]
                    // • ทำงานก่อน: สมาชิกทุกคนในกลุ่มกดยืนยันส่งเล่มตรวจครบ 100%
                    // • ทำงาน: หากคำสั่งสั่งแก้ล่าสุดมาจากเจ้าหน้าที่ (officer) ให้ส่งตรงกลับไปยังเจ้าหน้าที่ทันที (forwarded_to_officer)
                    //          โดยไม่ต้องวนกลับไปให้อาจารย์ที่ปรึกษาอนุมัติซ้ำอีกรอบ
                    // • ทำงานต่อ: หากเป็นอาจารย์สั่งแก้ ให้ปรับเป็น submitted เพื่อให้อาจารย์เปิดตรวจตามกระบวนการปกติ
                    $rawRevs = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                    $isReturnedByOfficer = false;
                    if (is_array($rawRevs) && isset($rawRevs['officer']) && empty($rawRevs['officer']['resolved'])) {
                        $isReturnedByOfficer = true;
                    }

                    if ($isReturnedByOfficer) {
                        $updateData['status'] = 'forwarded_to_officer';
                        $action = 'completed';
                        $message = 'สมาชิกทุกคนกดยืนยันครบแล้ว! ส่งเล่มที่แก้ไขกลับไปยังเจ้าหน้าที่เรียบร้อยแล้ว';
                    } else {
                        $updateData['status'] = 'submitted';
                        $action = 'completed';
                        $message = 'สมาชิกทุกคนกดยืนยันครบแล้ว! ส่งเล่มให้อาจารย์ที่ปรึกษาตรวจเรียบร้อยแล้ว';
                    }
                    $updateData['submitted_at'] = now();

                    $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                    if (is_array($rawHist)) {
                        $curVer = (int)($doc->current_version ?? 1);
                        foreach ($rawHist as &$vh) {
                            if (($vh['version'] ?? 0) === $curVer) {
                                $vh['status'] = $isReturnedByOfficer ? 'forwarded_to_officer' : 'submitted';
                                $vh['status_label'] = $isReturnedByOfficer ? 'ส่งต่อเจ้าหน้าที่แล้ว' : 'ส่งตรวจแล้ว';
                                $vh['submitted_at'] = now()->format('Y-m-d H:i:s');
                                break;
                            }
                        }
                        unset($vh);
                        $updateData['version_history'] = json_encode($rawHist, JSON_UNESCAPED_UNICODE);
                    }

                    // [บล็อก: รีเซ็ตสถานะคำสั่งแก้ไขเมื่อส่งเล่มที่แก้ไขแล้วกลับมา]
                    // • ทำงาน: ปรับ revision_requests เดิมทั้งหมดให้มี resolved = true เพื่อเริ่มต้นรอบตรวจใหม่
                    if (!empty($doc->revision_requests)) {
                        if (is_array($rawRevs)) {
                            foreach ($rawRevs as &$rItem) {
                                $rItem['resolved'] = true;
                                $rItem['resolved_at'] = now()->format('Y-m-d H:i:s');
                            }
                            unset($rItem);
                            $updateData['revision_requests'] = json_encode($rawRevs, JSON_UNESCAPED_UNICODE);
                        }
                    }
                } else {
                    $remaining = $totalMembers - $approvedCount;
                    $message = "คุณได้ยืนยันส่งเล่มตรวจเรียบร้อยแล้ว (รอสมาชิกอีก {$remaining} คน)";
                }

                DB::table('documents')->where('id', $doc->id)->update($updateData);
            }

            // คำนวณว่าเล่มนี้เคยผ่านการแก้ไขหรือไม่ เพื่อส่งกลับไปอัปเดตข้อความปุ่มผ่าน AJAX
            $hasRevisionHistory = ((int)($doc->current_version ?? 1) > 1)
                || (!empty($doc->revision_requests) && $doc->revision_requests !== '[]' && $doc->revision_requests !== '{}')
                || (!empty($doc->version_history) && $doc->version_history !== '[]')
                || (DB::table('document_versions')->where('document_id', $doc->id)->exists());

            return response()->json([
                'success'              => true,
                'action'               => $action,
                'message'              => $message,
                'approved_count'       => count($approvals),
                'total_members'        => $totalMembers,
                'has_current_approved' => isset($approvals[$studentId]),
                'is_fully_submitted'   => ($action === 'completed' || $doc->status === 'submitted'),
                'can_recall'           => ($action === 'completed' || $doc->status === 'submitted'),
                'approvals'            => $approvals,
                'has_revision_history' => $hasRevisionHistory,
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling submission approval: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage()
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 14: จัดการข้อเสนอแนะ/ความคิดเห็นเล่มโครงงาน (Document Threaded Comments)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์หรือนักศึกษาเปิดแผง Offcanvas, พิมพ์คอมเมนต์ใหม่, ตอบกลับ หรือกดทำเครื่องหมายแก้ไขแล้ว
    | • ทำงาน: บันทึกข้อมูลแบบ JSON Tree ลงในคอลัมน์ documents.comments พร้อมระบุตัวตนและเวลา
    | • ทำงานต่อ: ส่งข้อมูลคอมเมนต์ล่าสุดพร้อมจำนวนข้อที่ยังค้างแก้ไขกลับไปอัปเดตแผง Offcanvas แบบเรียลไทม์
    */
    public function handleComments(Request $request)
    {
        try {
            // 1. ระบุตัวตนผู้ใช้จากเซสชัน (อาจารย์ หรือ นักศึกษา)
            $userRole = session('role');
            $userId = null;
            $userName = session('name') ?? 'ผู้ใช้งาน';
            $userAvatar = session('profile_picture') ? asset(session('profile_picture')) : null;

            if ($userRole === 'student') {
                $userId = session('student_id');
                if (!$userId && session('id')) {
                    $st = DB::table('student')->where('id', session('id'))->first();
                    $userId = $st ? (string)$st->student_id : null;
                    $userName = $st->name ?? $userName;
                    $userAvatar = (!empty($st->profile_picture)) ? asset($st->profile_picture) : $userAvatar;
                }
            } elseif ($userRole === 'teacher') {
                $teacherId = session('id');
                $userId = 'tch_' . $teacherId;
                if ($teacherId) {
                    $tc = DB::table('admins')->where('id', $teacherId)->first();
                    $userName = $tc->name ?? $userName;
                    $userAvatar = (!empty($tc->profile_picture)) ? asset($tc->profile_picture) : $userAvatar;
                }
            } elseif ($userRole === 'officer' || $userRole === 'admin') {
                $officerId = session('id');
                $userId = 'off_' . $officerId;
                if ($officerId) {
                    $off = DB::table('admins')->where('id', $officerId)->first();
                    $userName = $off->name ?? $userName;
                    $userAvatar = (!empty($off->profile_picture)) ? asset($off->profile_picture) : $userAvatar;
                }
            }

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'กรุณาเข้าสู่ระบบก่อนดำเนินการ',
                ], 401);
            }

            // 2. ดึงข้อมูลเอกสารเล่มโครงงาน
            $projectId = $request->input('project_id');
            $documentId = $request->input('document_id');

            $query = DB::table('documents');
            if ($documentId) {
                $query->where('id', $documentId);
            } elseif ($projectId) {
                $query->where('project_id', $projectId);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบรหัสโครงงานหรือเอกสาร',
                ], 400);
            }

            $doc = $query->first();
            if (!$doc) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลเอกสารในระบบ',
                ], 404);
            }

            // 3. ตรวจสอบสิทธิ์การเข้าถึงโครงงานนี้
            if ($userRole === 'student') {
                $isMember = DB::table('project_members')
                    ->where('project_id', $doc->project_id)
                    ->where('student_id', $userId)
                    ->exists();
                if (!$isMember) {
                    return response()->json([
                        'success' => false,
                        'message' => 'คุณไม่ได้เป็นสมาชิกในโครงงานนี้',
                    ], 403);
                }
            } elseif ($userRole === 'teacher') {
                $teacherId = session('id');
                $isAdvisor = DB::table('projects')
                    ->where('id', $doc->project_id)
                    ->where(function ($q) use ($teacherId) {
                        $q->where('advisor_president_id', $teacherId)
                          ->orWhere('advisor_committee_1_id', $teacherId)
                          ->orWhere('advisor_committee_2_id', $teacherId);
                    })
                    ->exists();
                if (!$isAdvisor) {
                    return response()->json([
                        'success' => false,
                        'message' => 'คุณไม่มีสิทธิ์ในการจัดการข้อคิดเห็นของโครงงานนี้',
                    ], 403);
                }
            } elseif ($userRole === 'officer' || $userRole === 'admin') {
                // เจ้าหน้าที่สามารถเข้าถึงเอกสารโครงงานที่ตนเองรับผิดชอบ
                $officerId = session('id');
                $officer = DB::table('admins')->where('id', $officerId)->first();
                $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
                $officerName = (string)(session('name') ?? ($officer->name ?? ''));
                $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
                $allowedType = $isCoopOfficer ? 'coop' : 'project';
                $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                if ($userRole !== 'admin' && $proj && $proj->type !== $allowedType) {
                    return response()->json([
                        'success' => false,
                        'message' => 'คุณไม่มีสิทธิ์จัดการข้อคิดเห็นของโครงงานประเภทนี้',
                    ], 403);
                }
            }

            // 4. ถอดรหัส JSON Comments เดิม
            $rawComments = json_decode($doc->comments ?? '[]', true);
            $comments = is_array($rawComments) ? $rawComments : [];

            $action = $request->input('action', 'list');
            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $now = time();
            $formattedNow = date('j', $now) . ' ' . $thaiMonths[(int)date('n', $now)] . ' ' . (date('Y', $now) + 543) . ' ' . date('H:i', $now) . ' น.';

            if ($action === 'request_revision') {
                // [บล็อก: สั่งส่งกลับไปแก้ไขเล่ม (Request Revision) จาก backtoeditdoc.js]
                // • สิทธิ์: อาจารย์ หรือ เจ้าหน้าที่ ที่รับผิดชอบโครงงานนี้
                // • ทำงาน: 1. สร้างข้อความสั่งแก้ไขลง comments
                //          2. บันทึกคำสั่งแก้ลง revision_requests
                //          3. หากเป็นอาจารย์สั่ง ให้ถอนการอนุมัติของอาจารย์ท่านนั้น (หากเป็นเจ้าหน้าที่สั่ง ให้คงการอนุมัติของอาจารย์ไว้)
                //          4. ปรับสถานะเอกสารเป็น draft เพื่อปลดล็อกให้นักศึกษาเข้าแก้ต่อได้
                if ($userRole !== 'teacher' && $userRole !== 'officer' && $userRole !== 'admin') {
                    return response()->json(['success' => false, 'message' => 'คุณไม่มีสิทธิ์สั่งแก้ไขเล่มโครงงานนี้'], 403);
                }

                $reason = trim((string)($request->input('reason') ?? $request->input('message') ?? ''));
                if (mb_strlen($reason) < 1) {
                    return response()->json(['success' => false, 'message' => 'กรุณาระบุรายละเอียดหรือจุดที่ต้องการให้นักศึกษาแก้ไข'], 422);
                }

                $newComment = [
                    'id'          => 'rev_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                    'user_id'     => (string)$userId,
                    'user_name'   => (string)$userName,
                    'user_role'   => (string)$userRole,
                    'user_avatar' => $userAvatar,
                    'type'        => 'revision_request',
                    'message'     => $reason,
                    'created_at'  => $formattedNow,
                    'status'      => 'pending',
                    'resolved_by' => null,
                    'replies'     => [],
                ];

                array_unshift($comments, $newComment);

                if (!Schema::hasColumn('documents', 'revision_requests')) {
                    Schema::table('documents', function (Blueprint $table) {
                        $table->json('revision_requests')->nullable()->after('teacher_approvals');
                    });
                }

                $revRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                if (!is_array($revRequests)) {
                    $revRequests = [];
                }

                $isOfficerUser = ($userRole === 'officer' || $userRole === 'admin');
                $revKey = $isOfficerUser ? 'officer' : (string)session('id');
                $roleLabel = $isOfficerUser ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา';

                if (!$isOfficerUser) {
                    $teacherIdStr = (string)session('id');
                    $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                    if ($proj) {
                        if ((string)$proj->advisor_president_id === $teacherIdStr) {
                            $roleLabel = 'ประธานที่ปรึกษา';
                        } elseif ((string)$proj->advisor_committee_1_id === $teacherIdStr) {
                            $roleLabel = 'กรรมการคนที่ 1';
                        } elseif ((string)$proj->advisor_committee_2_id === $teacherIdStr) {
                            $roleLabel = 'กรรมการคนที่ 2';
                        }
                    }
                }

                $revRequests[$revKey] = [
                    'user_id'    => session('id'),
                    'user_name'  => $userName,
                    'user_role'  => $isOfficerUser ? 'officer' : 'teacher',
                    'role_label' => $roleLabel,
                    'at'         => $formattedNow,
                    'comment_id' => $newComment['id'],
                    'reason'     => $reason,
                    'resolved'   => false,
                ];

                $docUpdate = [
                    'comments'          => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                    'status'            => 'draft',
                    'updated_at'        => now(),
                ];

                // ถอนเฉพาะการอนุมัติของอาจารย์ท่านนี้ (หากเจ้าหน้าที่เป็นผู้สั่งแก้ จะไม่ล้างการอนุมัติของอาจารย์)
                if (!$isOfficerUser) {
                    $teacherIdStr = (string)session('id');
                    $approvals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                    if (is_array($approvals) && isset($approvals[$teacherIdStr])) {
                        unset($approvals[$teacherIdStr]);
                        $docUpdate['teacher_approvals'] = json_encode($approvals, JSON_UNESCAPED_UNICODE);
                    }
                }

                // รีเซ็ตการยืนยันส่งของนักศึกษาทั้งหมดในกลุ่ม เพื่อให้นักศึกษาต้องกดยืนยันส่งใหม่อีกครั้งหลังจากแก้เสร็จ
                $docUpdate['submission_approvals'] = json_encode([], JSON_UNESCAPED_UNICODE);
                $docUpdate['submitted_at'] = null;

                // สร้าง Snapshot สำเนาเวอร์ชันเดิม และขยับเลขเวอร์ชันขึ้น 1 (v1 -> v2, v2 -> v3) พร้อมบันทึกประวัติ
                $snapData = $this->createVersionSnapshotOnRevision($doc, $request, $reason, $userName, $formattedNow, $roleLabel);
                $docUpdate['current_version'] = $snapData['current_version'];
                $docUpdate['version_history'] = $snapData['version_history'];

                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

                return response()->json([
                    'success'           => true,
                    'message'           => 'บันทึกคำสั่งส่งกลับไปแก้ไข และปลดล็อกเอกสารให้นักศึกษาเรียบร้อยแล้ว',
                    'revision_requests' => $revRequests,
                ]);

            } elseif ($action === 'add') {
                // [บล็อก: เพิ่มความคิดเห็นใหม่ (ติชม หรือ สั่งส่งกลับไปแก้)]
                // • ทำงาน: แยกประเภทข้อความ: 1) revision_request (ส่งให้กลับไปแก้) 2) feedback (ความคิดเห็นทั่วไป)
                $message = trim((string)$request->input('message', ''));
                if (mb_strlen($message) < 1) {
                    return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความ'], 422);
                }

                $commentType = $request->input('type', 'feedback');
                $isOfficerUser = ($userRole === 'officer' || $userRole === 'admin');
                if (!in_array($userRole, ['teacher', 'officer', 'admin']) && $commentType === 'revision_request') {
                    $commentType = 'feedback';
                }

                $newComment = [
                    'id'          => 'cmt_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                    'user_id'     => (string)$userId,
                    'user_name'   => (string)$userName,
                    'user_role'   => (string)$userRole,
                    'user_avatar' => $userAvatar,
                    'type'        => $commentType,
                    'message'     => $message,
                    'created_at'  => $formattedNow,
                    'status'      => 'pending',
                    'resolved_by' => null,
                    'replies'     => [],
                ];

                array_unshift($comments, $newComment);

                $docUpdate = [
                    'comments'   => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ];

                if ($commentType === 'revision_request') {
                    if (!Schema::hasColumn('documents', 'revision_requests')) {
                        Schema::table('documents', function (Blueprint $table) {
                            $table->json('revision_requests')->nullable()->after('teacher_approvals');
                        });
                    }

                    $revRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                    if (!is_array($revRequests)) {
                        $revRequests = [];
                    }

                    $revKey = $isOfficerUser ? 'officer' : (string)session('id');
                    $roleLabel = $isOfficerUser ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา';

                    if (!$isOfficerUser) {
                        $teacherIdStr = (string)session('id');
                        $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                        if ($proj) {
                            if ((string)$proj->advisor_president_id === $teacherIdStr) {
                                $roleLabel = 'ประธานที่ปรึกษา';
                            } elseif ((string)$proj->advisor_committee_1_id === $teacherIdStr) {
                                $roleLabel = 'กรรมการคนที่ 1';
                            } elseif ((string)$proj->advisor_committee_2_id === $teacherIdStr) {
                                $roleLabel = 'กรรมการคนที่ 2';
                            }
                        }
                    }

                    $revRequests[$revKey] = [
                        'user_id'    => session('id'),
                        'user_name'  => $userName,
                        'user_role'  => $isOfficerUser ? 'officer' : 'teacher',
                        'role_label' => $roleLabel,
                        'at'         => $formattedNow,
                        'comment_id' => $newComment['id'],
                        'reason'     => $message,
                        'resolved'   => false,
                    ];
                    $docUpdate['revision_requests'] = json_encode($revRequests, JSON_UNESCAPED_UNICODE);

                    // ถอนเฉพาะการอนุมัติของอาจารย์ท่านนี้ (หากเจ้าหน้าที่สั่งแก้ จะไม่ล้างการอนุมัติของอาจารย์)
                    if (!$isOfficerUser) {
                        $teacherIdStr = (string)session('id');
                        $approvals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                        if (is_array($approvals) && isset($approvals[$teacherIdStr])) {
                            unset($approvals[$teacherIdStr]);
                            $docUpdate['teacher_approvals'] = json_encode($approvals, JSON_UNESCAPED_UNICODE);
                        }
                    }

                    // ปรับสถานะเล่มเป็น draft เพื่อปลดล็อค Collabora ให้นักศึกษาเข้าไปแก้ไขได้
                    $docUpdate['status'] = 'draft';

                    // รีเซ็ตการยืนยันส่งของนักศึกษาทั้งหมดในกลุ่ม เพื่อให้นักศึกษาต้องกดยืนยันส่งใหม่อีกครั้งหลังจากแก้เสร็จ
                    $docUpdate['submission_approvals'] = json_encode([], JSON_UNESCAPED_UNICODE);
                    $docUpdate['submitted_at'] = null;

                    // สร้าง Snapshot สำเนาเวอร์ชันเดิม และขยับเลขเวอร์ชันขึ้น 1 (v1 -> v2, v2 -> v3) พร้อมบันทึกประวัติ
                    $snapData = $this->createVersionSnapshotOnRevision($doc, $request, $message, $userName, $formattedNow, $roleLabel);
                    $docUpdate['current_version'] = $snapData['current_version'];
                    $docUpdate['version_history'] = $snapData['version_history'];
                }

                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

            } elseif ($action === 'edit') {
                // [บล็อก: แก้ไขข้อความความคิดเห็นเดิม]
                // • สิทธิ์: ผู้เขียนข้อความเท่านั้น (หรือ admin) สามารถแก้ไขได้
                $commentId = $request->input('comment_id');
                $newMessage = trim((string)$request->input('message', ''));
                if (mb_strlen($newMessage) < 1) {
                    return response()->json(['success' => false, 'message' => 'ข้อความต้องไม่ว่างเปล่า'], 422);
                }

                $found = false;
                foreach ($comments as &$c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (($c['user_id'] ?? '') !== (string)$userId && $userRole !== 'admin') {
                            return response()->json(['success' => false, 'message' => 'คุณสามารถแก้ไขได้เฉพาะข้อความของตนเองเท่านั้น'], 403);
                        }
                        $c['message'] = $newMessage;
                        $c['edited_at'] = $formattedNow;
                        $found = true;
                        break;
                    }
                    if (isset($c['replies']) && is_array($c['replies'])) {
                        foreach ($c['replies'] as &$r) {
                            if (($r['id'] ?? '') === $commentId) {
                                if (($r['user_id'] ?? '') !== (string)$userId && $userRole !== 'admin') {
                                    return response()->json(['success' => false, 'message' => 'คุณสามารถแก้ไขได้เฉพาะข้อความของตนเองเท่านั้น'], 403);
                                }
                                $r['message'] = $newMessage;
                                $r['edited_at'] = $formattedNow;
                                $found = true;
                                break 2;
                            }
                        }
                        unset($r);
                    }
                }
                unset($c);

                if (!$found) {
                    return response()->json(['success' => false, 'message' => 'ไม่พบข้อความที่ต้องการแก้ไข'], 404);
                }

                DB::table('documents')->where('id', $doc->id)->update([
                    'comments'   => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            } elseif ($action === 'delete') {
                // [บล็อก: ลบข้อความความคิดเห็น]
                // • สิทธิ์: ผู้เขียนข้อความเท่านั้น สามารถลบได้
                // • หากลบข้อความที่เป็นคำสั่งแก้ (revision_request) จะถอนคำสั่งแก้ออกจากระบบด้วย
                $commentId = $request->input('comment_id');
                $found = false;
                $newComments = [];
                $teacherIdStr = (string)session('id');

                foreach ($comments as $c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (($c['user_id'] ?? '') !== (string)$userId && $userRole !== 'admin') {
                            return response()->json(['success' => false, 'message' => 'คุณสามารถลบได้เฉพาะข้อความของตนเองเท่านั้น'], 403);
                        }
                        if (($c['type'] ?? '') === 'revision_request') {
                            $revRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                            if (is_array($revRequests) && isset($revRequests[$teacherIdStr])) {
                                unset($revRequests[$teacherIdStr]);
                                $docUpdateExtra = [
                                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                                ];
                                if (empty($revRequests)) {
                                    $docUpdateExtra['status'] = 'submitted';
                                }
                                DB::table('documents')->where('id', $doc->id)->update($docUpdateExtra);
                            }
                        }
                        $found = true;
                        continue;
                    }

                    if (isset($c['replies']) && is_array($c['replies'])) {
                        $newReplies = [];
                        foreach ($c['replies'] as $r) {
                            if (($r['id'] ?? '') === $commentId) {
                                if (($r['user_id'] ?? '') !== (string)$userId && $userRole !== 'admin') {
                                    return response()->json(['success' => false, 'message' => 'คุณสามารถลบได้เฉพาะข้อความของตนเองเท่านั้น'], 403);
                                }
                                $found = true;
                                continue;
                            }
                            $newReplies[] = $r;
                        }
                        $c['replies'] = $newReplies;
                    }
                    $newComments[] = $c;
                }

                if (!$found) {
                    return response()->json(['success' => false, 'message' => 'ไม่พบข้อความที่ต้องการลบ'], 404);
                }

                $comments = $newComments;
                DB::table('documents')->where('id', $doc->id)->update([
                    'comments'   => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            } elseif ($action === 'cancel_revision') {
                // [บล็อก: ยกเลิกคำสั่งให้กลับไปแก้ (Cancel Revision Request)]
                // • ทำงาน: เปลี่ยนสถานะของข้อความสั่งแก้เป็น resolved และถอนคำสั่งแก้ออกจาก revision_requests
                $commentId = $request->input('comment_id');
                $isOfficerUser = ($userRole === 'officer' || $userRole === 'admin');
                $revKey = $isOfficerUser ? 'officer' : (string)session('id');
                $revRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];

                if (!$commentId && isset($revRequests[$revKey]['comment_id'])) {
                    $commentId = $revRequests[$revKey]['comment_id'];
                }

                if (is_array($revRequests) && isset($revRequests[$revKey])) {
                    unset($revRequests[$revKey]);
                }

                if ($commentId) {
                    foreach ($comments as &$c) {
                        if (($c['id'] ?? '') === $commentId && ($c['user_id'] ?? '') === (string)$userId) {
                            $c['type'] = 'feedback';
                            $c['status'] = 'resolved';
                            $c['resolved_by'] = [
                                'id'   => (string)$userId,
                                'name' => (string)$userName,
                                'role' => (string)$userRole,
                                'at'   => $formattedNow . ' (ยกเลิกคำสั่งแก้ไขแล้ว)',
                            ];
                            break;
                        }
                    }
                    unset($c);
                }

                $updateDoc = [
                    'comments'          => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                    'updated_at'        => now(),
                ];
                if (empty($revRequests)) {
                    $updateDoc['status'] = $isOfficerUser ? 'forwarded_to_officer' : 'submitted';
                }
                DB::table('documents')->where('id', $doc->id)->update($updateDoc);

                return response()->json([
                    'success'           => true,
                    'message'           => 'ยกเลิกคำสั่งแก้ไขเรียบร้อยแล้ว' . (empty($revRequests) ? ' สถานะเล่มกลับสู่สถานะส่งตรวจ' : ''),
                    'revision_requests' => $revRequests,
                ]);

            } elseif ($action === 'reply') {
                // ตอบกลับคอมเมนต์เดิม
                $commentId = $request->input('comment_id');
                $message = trim((string)$request->input('message', ''));

                if (mb_strlen($message) < 1) {
                    return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความตอบกลับ'], 422);
                }

                $found = false;
                foreach ($comments as &$c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (!isset($c['replies']) || !is_array($c['replies'])) {
                            $c['replies'] = [];
                        }
                        $c['replies'][] = [
                            'id'          => 'rep_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                            'user_id'     => (string)$userId,
                            'user_name'   => (string)$userName,
                            'user_role'   => (string)$userRole,
                            'user_avatar' => $userAvatar,
                            'message'     => $message,
                            'created_at'  => $formattedNow,
                        ];
                        $found = true;
                        break;
                    }
                }
                unset($c);

                if (!$found) {
                    return response()->json(['success' => false, 'message' => 'ไม่พบรายการข้อเสนอแนะที่ต้องการตอบกลับ'], 404);
                }

                DB::table('documents')->where('id', $doc->id)->update([
                    'comments'   => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            } elseif ($action === 'toggle_resolve') {
                /*
                |--------------------------------------------------------------------------
                | บล็อก: สลับสถานะคำสั่งแก้ (แก้ไขแล้วส่วนนี้ <-> รอแก้ไข)
                |--------------------------------------------------------------------------
                | • ทำงานก่อน: ฝั่งไคลเอนต์ยิง POST action: toggle_resolve เข้ามา
                | • ทำงาน: ตรวจสอบสิทธิ์ (เฉพาะนักศึกษาเท่านั้น หากเป็นอาจารย์จะถูกบล็อก)
                |          และตรวจสอบว่าข้อความต้องเป็นประเภท revision_request เท่านั้น
                | • ทำงานต่อ: บันทึกข้อมูลลง documents.comments และคืนค่าสถิติอัปเดตกลับไป
                */
                if ($userRole === 'teacher') {
                    return response()->json([
                        'success' => false,
                        'message' => 'เฉพาะนักศึกษาเท่านั้นที่สามารถทำเครื่องหมายว่าแก้ไขแล้วส่วนนี้ได้'
                    ], 403);
                }

                $commentId = $request->input('comment_id');
                $found = false;

                foreach ($comments as &$c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (($c['type'] ?? 'feedback') !== 'revision_request') {
                            return response()->json([
                                'success' => false,
                                'message' => 'สามารถเปลี่ยนสถานะได้เฉพาะรายการที่สั่งส่งกลับไปแก้ไขเท่านั้น'
                            ], 400);
                        }

                        if (($c['status'] ?? 'pending') === 'pending') {
                            $c['status'] = 'resolved';
                            $c['resolved_by'] = [
                                'id'   => (string)$userId,
                                'name' => (string)$userName,
                                'role' => (string)$userRole,
                                'at'   => $formattedNow,
                            ];
                        } else {
                            $c['status'] = 'pending';
                            $c['resolved_by'] = null;
                        }
                        $found = true;
                        break;
                    }
                }
                unset($c);

                if (!$found) {
                    return response()->json(['success' => false, 'message' => 'ไม่พบรายการข้อเสนอแนะที่ต้องการเปลี่ยนสถานะ'], 404);
                }

                DB::table('documents')->where('id', $doc->id)->update([
                    'comments'   => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            }

            // คำนวณสรุปสถิติคอมเมนต์ (แยก: รอแก้ไข, แก้ไขแล้ว, ความคิดเห็นทั่วไป)
            $pendingCount = 0;
            $resolvedCount = 0;
            $feedbackCount = 0;
            foreach ($comments as $c) {
                $cType = $c['type'] ?? 'feedback';
                $cStatus = $c['status'] ?? 'pending';
                if ($cStatus === 'resolved') {
                    $resolvedCount++;
                } elseif ($cType === 'revision_request') {
                    $pendingCount++;
                } else {
                    $feedbackCount++;
                }
            }

            return response()->json([
                'success'        => true,
                'comments'       => $comments,
                'total_count'    => count($comments),
                'pending_count'  => $pendingCount,
                'resolved_count' => $resolvedCount,
                'feedback_count' => $feedbackCount,
                'current_user'   => [
                    'id'     => $userId,
                    'name'   => $userName,
                    'role'   => $userRole,
                    'avatar' => $userAvatar,
                ],
            ]);

        } catch (\Throwable $e) {
            Log::error('Collabora handleComments error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการประมวลผลข้อคิดเห็น: ' . $e->getMessage(),
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 15: สร้าง Snapshot และบันทึกประวัติเวอร์ชันเอกสารเมื่อถูกส่งคืนแก้ไข
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์กดสั่งส่งกลับไปแก้ไข (action: request_revision หรือ comment type: revision_request)
    | • ทำงาน: 1. ตรวจสอบสถานะเดิม ถ้าเอกสารถูกสั่งแก้ขณะอยู่ในสถานะ 'submitted' หรือยังไม่มีประวัติ ให้ทำ Snapshot
    |          2. คัดลอกไฟล์เดิม (.docx) ไปเก็บไว้ในโฟลเดอร์ versions/v{$prevVersion}_{fileName}
    |          3. บันทึกประวัติ version_history ว่า v{$prevVersion} สถานะคือ 'ส่งคืนให้แก้ไข' (ระบุชื่ออาจารย์และเหตุผล)
    |          4. เพิ่มเลข current_version ขึ้น 1 (เช่น v1 -> v2) และสร้างสถานะของ v2 เป็น 'กำลังแก้ไข (Draft)'
    | • ทำงานต่อ: ส่งข้อมูล current_version และ version_history กลับไปอัปเดตลงตาราง documents
    */
    private function createVersionSnapshotOnRevision($doc, Request $request, string $reason, string $teacherName, string $formattedNow, string $roleLabel = 'อาจารย์ที่ปรึกษา'): array
    {
        if (!Schema::hasColumn('documents', 'version_history')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->json('version_history')->nullable()->after('comments');
            });
        }

        $prevVersion = (int)($doc->current_version ?? 1);
        $rawHistory = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        $history = is_array($rawHistory) ? $rawHistory : [];

        $teacherId = (string)session('id');
        $revItem = [
            'teacher_id'   => session('id'),
            'teacher_name' => $teacherName,
            'role_label'   => $roleLabel,
            'reason'       => $reason,
            'at'           => $formattedNow,
        ];

        // ตรวจสอบว่าต้องขยับเวอร์ชันใหม่หรือไม่:
        // ถ้าเอกสารอยู่ในสถานะ 'submitted' หรือ 'forwarded_to_officer' (ส่งตรวจแล้วถูกสั่งแก้) หรือยังไม่เคยมีประวัติเวอร์ชันเลย ให้ทำการ Snapshot และดันขึ้นเวอร์ชันใหม่
        $shouldBump = in_array($doc->status, ['submitted', 'forwarded_to_officer']) || empty($history);

        if ($shouldBump) {
            $newVersion = $prevVersion + 1;
            $relativeSnapshotPath = null;

            try {
                $resolved = $this->resolveDocumentInfo($request);
                $fullPath = $resolved['full_path'] ?? null;
                $folderPath = $resolved['folder_path'] ?? null;
                $fileName = $resolved['file_name'] ?? 'document.docx';

                if (!empty($fullPath) && file_exists($fullPath) && !empty($folderPath)) {
                    $versionsDir = $folderPath . DIRECTORY_SEPARATOR . 'versions';
                    if (!is_dir($versionsDir)) {
                        mkdir($versionsDir, 0777, true);
                    }
                    $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . "v{$prevVersion}_" . $fileName;
                    if (!file_exists($snapshotTarget)) {
                        copy($fullPath, $snapshotTarget);
                        Log::info("Created snapshot document version v{$prevVersion} at: {$snapshotTarget}");
                    }
                    $relativeFolder = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $folderPath);
                    $relativeFolder = str_replace('\\', '/', $relativeFolder);
                    $relativeSnapshotPath = $relativeFolder . "/versions/v{$prevVersion}_" . $fileName;
                }
            } catch (\Throwable $e) {
                Log::warning("Snapshot version error: " . $e->getMessage());
            }

            // บันทึกสถานะของเวอร์ชันเดิมว่า "ส่งคืนให้แก้ไข" พร้อมบันทึกรายการอาจารย์ที่สั่งแก้
            $hasPrev = false;
            foreach ($history as &$hItem) {
                if (($hItem['version'] ?? 0) === $prevVersion) {
                    $hItem['status'] = 'returned_for_revision';
                    $hItem['status_label'] = 'ส่งคืนให้แก้ไข';
                    $hItem['reason'] = $reason;
                    $hItem['teacher_name'] = $teacherName;
                    $hItem['at'] = $formattedNow;
                    if (!isset($hItem['revisions']) || !is_array($hItem['revisions'])) {
                        $hItem['revisions'] = [];
                    }
                    $hItem['revisions'][$teacherId] = $revItem;
                    if ($relativeSnapshotPath) {
                        $hItem['file_path'] = $relativeSnapshotPath;
                    }
                    $hasPrev = true;
                    break;
                }
            }
            unset($hItem);

            if (!$hasPrev) {
                $history[] = [
                    'version'       => $prevVersion,
                    'status'        => 'returned_for_revision',
                    'status_label'  => 'ส่งคืนให้แก้ไข',
                    'reason'        => $reason,
                    'teacher_name'  => $teacherName,
                    'at'            => $formattedNow,
                    'file_path'     => $relativeSnapshotPath,
                    'revisions'     => [
                        $teacherId  => $revItem
                    ],
                ];
            }

            // เพิ่มรายการของเวอร์ชันใหม่
            $history[] = [
                'version'       => $newVersion,
                'status'        => 'draft',
                'status_label'  => 'กำลังแก้ไข (Draft)',
                'created_at'    => $formattedNow,
                'file_path'     => null,
            ];

            // ซิงค์บันทึกลงตาราง document_versions
            $fileSize = (!empty($fullPath) && file_exists($fullPath)) ? filesize($fullPath) : null;
            $this->syncDocumentVersionsTable($doc, $prevVersion, $relativeSnapshotPath, $fileSize, [$teacherId => $revItem], $doc->submitted_at);

            return [
                'current_version' => $newVersion,
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
            ];
        } else {
            // กรณีเป็น draft อยู่แล้วในรอบเดียวกัน เพิ่มหรืออัปเดตคำสั่งแก้ของอาจารย์ท่านนี้ในเวอร์ชันเดิม
            $curVer = $prevVersion;
            $prevVerTarget = max(1, $curVer - 1);
            foreach ($history as &$hItem) {
                if (($hItem['version'] ?? 0) === $prevVerTarget) {
                    $hItem['reason'] = ($hItem['reason'] ?? '') ? ($hItem['reason'] . " | " . $reason) : $reason;
                    if (!isset($hItem['revisions']) || !is_array($hItem['revisions'])) {
                        $hItem['revisions'] = [];
                        if (!empty($hItem['teacher_name'])) {
                            $hItem['revisions'][] = [
                                'teacher_name' => $hItem['teacher_name'],
                                'role_label'   => $hItem['role_label'] ?? 'อาจารย์',
                                'reason'       => $hItem['reason'] ?? '',
                                'at'           => $hItem['at'] ?? '',
                            ];
                        }
                    }
                    $hItem['revisions'][$teacherId] = $revItem;
                    break;
                }
            }
            unset($hItem);

            // ซิงค์คำสั่งแก้อัปเดตลงตาราง document_versions
            $this->syncDocumentVersionsTable($doc, $prevVerTarget, null, null, [$teacherId => $revItem]);

            return [
                'current_version' => $curVer,
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 16: ซิงค์ประวัติเวอร์ชันลงตาราง document_versions ในฐานข้อมูล
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: createVersionSnapshotOnRevision() จัดการไฟล์ Snapshot สำเร็จ
    | • ทำงาน: สร้างตารางอัตโนมัติหากยังไม่มี และบันทึก/อัปเดตข้อมูลเวอร์ชันลงตาราง document_versions
    | • ทำงานต่อ: ส่งผลลัพธ์กลับไปให้ระบบทำงานต่ออย่างต่อเนื่อง
    */
    private function syncDocumentVersionsTable($doc, int $versionNumber, ?string $filePath, ?int $fileSize, array $teacherReviews, $submittedAt = null): void
    {
        try {
            if (!Schema::hasTable('document_versions')) {
                DB::statement("CREATE TABLE IF NOT EXISTS document_versions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    document_id INT NOT NULL COMMENT 'รหัสเอกสารหลัก documents(id)',
                    project_id INT NOT NULL COMMENT 'รหัสโครงงาน projects(id)',
                    version_number INT NOT NULL DEFAULT 1 COMMENT 'เลขเวอร์ชัน 1, 2, 3...',
                    file_path VARCHAR(500) NOT NULL COMMENT 'ที่อยู่ไฟล์ .docx สำเนาของเวอร์ชันนี้',
                    file_size BIGINT NULL COMMENT 'ขนาดไฟล์ (bytes)',
                    teacher_reviews JSON NULL COMMENT 'ข้อคิดเห็นและสถานะการตรวจของคณะกรรมการทุกคนในรอบนี้',
                    submitted_at TIMESTAMP NULL COMMENT 'เวลาที่ส่งตรวจเวอร์ชันนี้',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_doc_version (document_id, version_number),
                    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            }

            if (Schema::hasTable('document_versions')) {
                $existing = DB::table('document_versions')
                    ->where('document_id', $doc->id)
                    ->where('version_number', $versionNumber)
                    ->first();

                $mergedReviews = $teacherReviews;
                if ($existing && !empty($existing->teacher_reviews)) {
                    $oldRev = json_decode($existing->teacher_reviews, true);
                    if (is_array($oldRev)) {
                        $mergedReviews = array_merge($oldRev, $teacherReviews);
                    }
                }

                $resolvedPath = $filePath ?: ($existing->file_path ?? '');
                $resolvedSize = $fileSize ?: ($existing->file_size ?? null);

                if ($existing) {
                    DB::table('document_versions')
                        ->where('id', $existing->id)
                        ->update([
                            'file_path'       => $resolvedPath,
                            'file_size'       => $resolvedSize,
                            'teacher_reviews' => json_encode($mergedReviews, JSON_UNESCAPED_UNICODE),
                            'updated_at'      => now(),
                        ]);
                } else {
                    DB::table('document_versions')->insert([
                        'document_id'     => $doc->id,
                        'project_id'      => $doc->project_id,
                        'version_number'  => $versionNumber,
                        'file_path'       => $resolvedPath,
                        'file_size'       => $resolvedSize,
                        'teacher_reviews' => json_encode($mergedReviews, JSON_UNESCAPED_UNICODE),
                        'submitted_at'    => $submittedAt ?: $doc->submitted_at,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("syncDocumentVersionsTable error: " . $e->getMessage());
        }
    }
}
