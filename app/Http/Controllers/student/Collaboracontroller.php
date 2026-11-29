<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
    private function resolveDocumentInfo(Request $request, $id = null, bool $autoCreate = true): array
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

        // • ถ้ายังไม่มีโฟลเดอร์สำหรับกลุ่มนี้บนเซิร์ฟเวอร์: สั่งสร้างโฟลเดอร์ขึ้นมาใหม่โดยอัตโนมัติ (เฉพาะเมื่อ autoCreate = true)
        if ($autoCreate && !is_dir($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        // • ตรวจสอบไฟล์เอกสารของกลุ่ม:
        //   - ถ้ายังไม่มีไฟล์ (นักศึกษาเพิ่งเข้าใช้งานครั้งแรก): คัดลอกแม่แบบ testtemplate.docx มาตั้งต้นเป็นไฟล์กลุ่ม (เฉพาะเมื่อ autoCreate = true)
        //   - ถ้ามีไฟล์อยู่แล้ว: ข้ามท่อนนี้ไปเพื่อใช้ไฟล์งานเดิมของนักศึกษาต่อได้ทันที
        if ($autoCreate && !file_exists($fullFilePath)) {
            $masterTemplate = public_path('document/template/testtemplate.docx');
            // • ถ้าพบไฟล์แม่แบบต้นฉบับ: ดำเนินการคัดลอกไฟล์ และแปลงให้รองรับการจัดแบบ Justified สำหรับ Collabora
            if (file_exists($masterTemplate)) {
                copy($masterTemplate, $fullFilePath);
                $this->convertThaiDistributedToJustified($fullFilePath);
                Log::info("Collabora created project document from testtemplate.docx at: {$fullFilePath}");
            }
        }

        // [บล็อก 1.4: ไม่สร้างโฟลเดอร์ versions/ และไฟล์ v1_ ในช่วงยกร่างเอกสาร]
        // • ก่อนหน้า: มีไฟล์เอกสารหลัก $fullFilePath อยู่ในโฟลเดอร์โครงงาน
        // • ทำงาน: ไม่สร้างไฟล์ Snapshot หรือโฟลเดอร์ versions/ ใดๆ ในช่วงเริ่มสร้างเอกสาร
        // • ถัดไป: ระบบจะสร้าง versions/ และ v1_ โดยอัตโนมัติเฉพาะเมื่อนักศึกษากดยืนยันส่งตรวจครบ 100% ใน toggleSubmissionApproval()


        // [บล็อก 1.5: ตรวจสอบและบันทึกข้อมูลเริ่มต้นลงตาราง documents]
        // • ก่อนหน้า: ตรวจสอบไฟล์โครงงานและโฟลเดอร์เรียบร้อย
        // • ทำงาน: ตรวจสอบเรคคอร์ดในตาราง documents หากยังไม่เคยมี ให้ INSERT สถานะ draft ทันที (เฉพาะเมื่อ autoCreate = true)
        // • ถัดไป: Return ข้อมูลเอกสารพร้อม document_id ออกไปใช้งาน
        $docRecord = null;
        if (!empty($foundProjectId)) {
            $docRecord = DB::table('documents')->where('project_id', $foundProjectId)->first();
            // • ถ้ายังไม่เคยมีเรคคอร์ดของโครงงานนี้มาก่อน: บันทึกข้อมูลเริ่มต้นทันที
            if ($autoCreate && !$docRecord) {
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

        // ดึงข้อมูลโครงงานเพื่อตรวจสอบสถานะขั้นตอนปัจจุบัน (wait / passed_50 / success)
        $project = !empty($docInfo['project_id'])
            ? DB::table('projects')->where('id', $docInfo['project_id'])->first()
            : null;
        $projectStatus = $project->status_project ?? 'wait';

        // [บล็อก: รีเซ็ตข้อมูลการส่งตรวจเมื่อโครงงานเพิ่งผ่านการสอบ 50% และกำลังร่างรอบ 100%]
        // • ทำงานก่อน: โครงงานเพิ่งผ่านการสอบ 50% (status_project = 'passed_50')
        // • ทำงาน: ตรวจสอบว่าเอกสารยังค้างสถานะเดิมจากรอบ 50% หรือไม่ หากค้างสถานะ approved หรือ submitted_at เดิม ให้รีเซ็ตเป็นร่าง
        // • ถัดไป: เปิดให้นักศึกษาเริ่มร่างและกดยืนยันส่งตรวจรอบ 100% โดยไม่ล้างการยืนยันที่สมาชิกกดไว้
        $rawHist = !empty($docInfo['version_history']) ? json_decode($docInfo['version_history'], true) : [];
        $lastHistStatus = '';
        if (is_array($rawHist) && count($rawHist) > 0) {
            $lastHist = end($rawHist);
            $lastHistStatus = $lastHist['status'] ?? '';
        }
        $needsResetFor100 = ($projectStatus === 'passed_50' && (
            ($docInfo['status'] ?? '') === 'approved' 
            || ($docInfo['status'] ?? '') === 'passed_50_approved'
            || ($lastHistStatus === 'passed_50_approved' && !empty($docInfo['submitted_at']))
        ));

        if ($needsResetFor100 && !empty($docInfo['document_id'])) {
            DB::table('documents')->where('id', $docInfo['document_id'])->update([
                'status'               => 'draft',
                'submission_approvals' => '[]',
                'teacher_approvals'    => '[]',
                'revision_requests'    => '[]',
                'submitted_at'         => null,
                'updated_at'           => now(),
            ]);
            $docInfo['status'] = 'draft';
            $docInfo['submitted_at'] = null;
            $docInfo['submission_approvals'] = '[]';
            $docInfo['teacher_approvals'] = '[]';
        }

        // • ทำงานก่อน: ทราบสถานะของเอกสาร ($docInfo['status']) และขั้นตอนโครงงาน ($projectStatus)
        // • ทำงาน: ล็อคเอกสารเป็นโหมดดูอย่างเดียว หากส่งตรวจแล้ว หรือผ่านการสอบ 100%/เผยแพร่แล้ว (success_approved / publish)
        // • ถัดไป: ส่งสถานะ $isFullySubmitted ไปสร้าง Action URL สำหรับ Collabora
        $isFullySubmitted = in_array($docInfo['status'] ?? '', ['submitted', 'forwarded_to_officer', 'approved', 'success_approved', 'publish'])
            || in_array($projectStatus, ['publish', 'success', 'completed']);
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

        // [บล็อก 4.1: กำหนดสิทธิ์การเปิดเอกสาร (เปิดแก้ไขได้สำหรับอาจารย์/เจ้าหน้าที่/แอดมิน)]
        // • ก่อนหน้า: ได้ข้อมูลตัวตนและสถานะเอกสาร $docInfo
        // • ทำงาน: หากเป็นไฟล์ Snapshot ประวัติเวอร์ชันย้อนหลัง จะล็อคเป็นโหมดดูอย่างเดียวเสมอ
        //   หากเป็นนักศึกษา จะล็อคเมื่อเอกสารอยู่ในสถานะส่งตรวจ (submitted/forwarded_to_officer/approved)
        //   หากเป็นอาจารย์/เจ้าหน้าที่/แอดมิน ($isTeacher = true) สามารถเข้าตรวจและแก้ไขเนื้อหาได้ตามปกติ
        // • ถัดไป: ส่ง WOPI CheckFileInfo JSON ควบคุมการทำงานของ Collabora Online
        $isSnapshot = !empty($docInfo['is_snapshot_version']) || str_contains($fullPath, 'versions');
        $isStudentLocked = !$isTeacher && (
            in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer', 'approved', 'success_approved', 'publish'])
            || in_array($projectStatus ?? '', ['publish', 'success', 'completed'])
        );
        $isReadOnly = $isSnapshot || $isStudentLocked;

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

        // ใช้ $hostOrigin เพื่อให้ตรงตามโดเมน/พอร์ตจริงของเบราว์เซอร์และ CSP img-src
        // ใส่ query string timestamp (?v=...) เพื่อบังคับเบราว์เซอร์และ Collabora โหลดรูปใหม่ทันทีเมื่อมีการเปลี่ยนรูปโปรไฟล์ (Bust Cache)
        $avatarVersion = time();
        if (!empty($userPic)) {
            $checkPicPath = public_path($userPic);
            if (file_exists($checkPicPath)) {
                $avatarVersion = filemtime($checkPicPath);
            }
        }
        $avatarUrl = "{$hostOrigin}/collabora/avatar/{$userId}?v={$avatarVersion}";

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
        // [บล็อก 5.0: ตรวจสอบสิทธิ์การเขียนบันทึกไฟล์ (WOPI PutFile)]
        // • ทำงานก่อนหน้า: Collabora Online ส่งไบต์ไฟล์เนื้อหาเอกสารล่าสุดกลับมาบันทึก
        // • กำลังทำงาน: ปลดล็อคให้อาจารย์/เจ้าหน้าที่/แอดมิน (tch_*) สามารถบันทึกแก้ไขไฟล์ลงเอกสารจริงได้
        //   แต่ยังคงล็อคป้องกันไม่ให้บันทึกทับ Snapshot ประวัติเวอร์ชันย้อนหลัง 
        //   และล็อคนักศึกษาขณะเอกสารอยู่ระหว่างส่งตรวจ (submitted/forwarded_to_officer/approved)
        // • ทำงานต่อ: นำไบต์ข้อมูลเขียนทับลงไฟล์ .docx จริงบน Server
        $token = $request->query('access_token', '');
        $isTeacherOrStaff = (!empty($token) && str_starts_with($token, 'tch_'));

        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        // ปฏิเสธการบันทึกหากเป็นไฟล์ Snapshot ประวัติเวอร์ชัน (Read-only เสมอ)
        if (!empty($docInfo['is_snapshot_version']) || str_contains($fullPath, 'versions')) {
            Log::warning("Collabora putFile rejected: Snapshot version is read-only");
            return response()->json(['error' => 'Snapshot version is read-only'], 403);
        }

        // สำหรับนักศึกษา: ห้ามบันทึกหากเอกสารอยู่ระหว่างส่งตรวจแล้ว
        if (!$isTeacherOrStaff && in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer', 'approved'])) {
            Log::warning("Collabora putFile rejected: Document is locked for students ({$docInfo['status']})");
            return response()->json(['error' => 'Document is locked in view-only mode for students'], 403);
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
        // ส่ง autoCreate = false เพื่ออ่านข้อมูลอย่างเดียว ห้ามสั่งคัดลอกไฟล์หรือสร้างฐานข้อมูลอัตโนมัติ
        $docInfo = $this->resolveDocumentInfo($request, $id, false);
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

        // 1. กรณีเป็นอาจารย์ เจ้าหน้าที่ หรือผู้ดูแลระบบ (รหัสขึ้นต้นด้วย tch_)
        if (str_starts_with((string)$id, 'tch_')) {
            $adminId = substr((string)$id, 4);
            if (str_starts_with($adminId, 'adm_')) {
                $adminId = substr($adminId, 4);
            } elseif (str_starts_with($adminId, 'off_')) {
                $adminId = substr($adminId, 4);
            }
            $admin = DB::table('admins')->where('id', $adminId)->first();
            if ($admin) {
                $pic = $admin->profile_picture;
                $name = $admin->name ?? ($admin->role === 'admin' ? 'ผู้ดูแลระบบ' : ($admin->role === 'officer' ? 'เจ้าหน้าที่' : 'อาจารย์'));
            }
        } else {
            // 2. กรณีเป็นนักศึกษา (อาจมี prefix std_ หรือเป็นรหัสนักศึกษาโดยตรง)
            $studentId = (string)$id;
            if (str_starts_with($studentId, 'std_')) {
                $studentId = substr($studentId, 4);
            }
            // [บล็อก: ค้นหาข้อมูลรูปภาพนักศึกษา รองรับ PostgreSQL Type Safety]
            // • ก่อนหน้า: ได้รับรหัส $studentId (รหัส 10 หลัก เช่น 6604101356)
            // • การทำงาน: ค้นหาด้วย student_id โดยตรง ป้องกัน Error ใน PostgreSQL ที่ห้ามเทียบตัวเลขเกิน 32-bit (2.1 พันล้าน) กับคอลัมน์ id
            // • ถัดไป: นำ Path รูปภาพไปโหลดไฟล์จริงส่งให้ Collabora
            $student = DB::table('student')
                ->where('student_id', $studentId)
                ->first();

            if (!$student && is_numeric($studentId) && (int)$studentId < 2147483647 && strlen($studentId) < 10) {
                $student = DB::table('student')->where('id', (int)$studentId)->first();
            }

            if ($student) {
                $pic = $student->profile_picture;
                $name = $student->name ?? 'นักศึกษา';
            } else {
                // เผื่อส่ง id ตัวเลขของอาจารย์/เจ้าหน้าที่/แอดมิน เข้ามาตรงๆ โดยไม่มี prefix
                if (is_numeric($id) && (int)$id < 2147483647 && strlen((string)$id) < 10) {
                    $admin = DB::table('admins')->where('id', (int)$id)->first();
                    if ($admin) {
                        $pic = $admin->profile_picture;
                        $name = $admin->name ?? ($admin->role === 'admin' ? 'ผู้ดูแลระบบ' : ($admin->role === 'officer' ? 'เจ้าหน้าที่' : 'อาจารย์'));
                    }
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
    | ก้อนที่ 11: ตรวจจับและแปลงการจัดย่อหน้า "กระจายแบบไทย" -> "เต็มแนว (Justified)"
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เปิดไฟล์เอกสารใน Collabora Online
    | • ทำงาน: สแกน OpenXML ใน DOCX แทนที่ w:val="thaiDistribute" เป็น w:val="both"
    | • ทำงานต่อ: Collabora สามารถเรนเดอร์และจัดหน้าข้อความแบบเต็มบรรทัดได้ถูกต้อง
    */
    public function convertThaiDistributedToJustified(string $docxPath): bool
    {
        if (!file_exists($docxPath)) {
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

        // ค้นหาไฟล์ header และ footer เพิ่มเติม (ถ้ามี)
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('/^word\/(header|footer)\d+\.xml$/i', $name)) {
                $xmlFiles[] = $name;
            }
        }

        foreach (array_unique($xmlFiles) as $xmlFile) {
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
        if (!file_exists($docxPath)) {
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

        // ค้นหาไฟล์ header และ footer เพิ่มเติม (ถ้ามี)
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('/^word\/(header|footer)\d+\.xml$/i', $name)) {
                $xmlFiles[] = $name;
            }
        }

        foreach (array_unique($xmlFiles) as $xmlFile) {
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

            // ดึงข้อมูลโครงงานและสถานะขั้นตอนปัจจุบัน
            $project = DB::table('projects')->where('id', $doc->project_id)->first();
            $projectStatus = $project->status_project ?? 'wait';
            $isPassed50 = ($projectStatus === 'passed_50');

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

            // [บล็อก 4.4: ดึงเล่มกลับมาแก้ไขเมื่อส่งตรวจแล้ว (Recall Submission)]
            // • ก่อนหน้า: เอกสารอยู่ในสถานะ submitted (ส่งตรวจแล้ว) แต่นักศึกษาต้องการยกเลิกการส่งเพื่อแก้ไข
            // • ทำงาน: ตรวจสอบว่าอาจารย์ที่ปรึกษาลงนามอนุมัติหรือยัง หากยังไม่มีอาจารย์ลงนาม สามารถดึงกลับมาเป็น draft ได้
            // • ถัดไป: ดีดสถานะเล่มกลับเป็น draft, รีเซ็ต submitted_at และถอนการยืนยัน เพื่อปลดล็อก Editor ให้นักศึกษา
            if ($request->input('action') === 'recall') {
                $rawTeacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                if (is_array($rawTeacherApprovals) && count($rawTeacherApprovals) > 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'อาจารย์ที่ปรึกษาได้เริ่มตรวจหรือลงนามอนุมัติแล้ว ไม่สามารถดึงเล่มกลับมาได้ กรุณาให้อาจารย์เป็นผู้ส่งกลับแก้ไข',
                    ], 422);
                }

                unset($approvals[$studentId]);

                $curVer = (int)($doc->current_version ?? 1);
                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                if (is_array($rawHist)) {
                    foreach ($rawHist as &$vh) {
                        if (($vh['version'] ?? 0) === $curVer) {
                            $vh['status'] = 'draft';
                            $vh['status_label'] = 'กำลังยกร่าง';
                            break;
                        }
                    }
                    unset($vh);
                }

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'status'               => 'draft',
                    'submitted_at'         => null,
                    'updated_at'           => now(),
                ];
                if (Schema::hasColumn('documents', 'version_history')) {
                    $updateData['version_history'] = json_encode($rawHist, JSON_UNESCAPED_UNICODE);
                }

                DB::table('documents')->where('id', $doc->id)->update($updateData);

                $studentObj = DB::table('student')->where('student_id', $studentId)->first();
                $studentName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');
                $recallMsg = "คุณ {$studentName} ได้ยกเลิกการส่งเล่มตรวจเรียบร้อยแล้ว เอกสารกลับสู่สถานะยกร่างเพื่อแก้ไขต่อได้";
                session()->flash('result', 'warning');
                session()->flash('message', $recallMsg);

                return response()->json([
                    'success'              => true,
                    'action'               => 'recalled',
                    'message'              => $recallMsg,
                    'approved_count'       => count($approvals),
                    'total_members'        => $totalMembers,
                    'has_current_approved' => false,
                    'is_fully_submitted'   => false,
                    'can_recall'           => false,
                    'approvals'            => $approvals,
                ]);
            }

            $action = '';
            $message = '';
            $nowStr = now()->format('Y-m-d H:i:s');

            if (isset($approvals[$studentId])) {
                // หากเอกสารถูกส่งให้อาจารย์แล้ว ให้ตรวจว่ามีอาจารย์ตรวจอนุมัติหรือยัง
                if ($isAlreadyFullySubmitted) {
                    $rawTeacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                    if (is_array($rawTeacherApprovals) && count($rawTeacherApprovals) > 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'อาจารย์ที่ปรึกษาได้เริ่มตรวจหรือลงนามอนุมัติแล้ว ไม่สามารถยกเลิกการยืนยันได้',
                        ], 422);
                    }
                }

                // ยกเลิกการยืนยันของตนเอง (Revoke) ซึ่งจะทำให้สถานะเอกสารกลับเป็น draft
                unset($approvals[$studentId]);
                $action = 'revoked';

                $curVer = (int)($doc->current_version ?? 1);
                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                if (is_array($rawHist)) {
                    foreach ($rawHist as &$vh) {
                        if (($vh['version'] ?? 0) === $curVer) {
                            $vh['status'] = 'draft';
                            $vh['status_label'] = 'กำลังยกร่าง';
                            break;
                        }
                    }
                    unset($vh);
                }

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'status'               => 'draft',
                    'submitted_at'         => null,
                    'updated_at'           => now(),
                ];
                if (Schema::hasColumn('documents', 'version_history')) {
                    $updateData['version_history'] = json_encode($rawHist, JSON_UNESCAPED_UNICODE);
                }

                DB::table('documents')->where('id', $doc->id)->update($updateData);

                $studentObj = DB::table('student')->where('student_id', $studentId)->first();
                $studentName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');
                $message = "คุณ {$studentName} ได้ยกเลิกการยืนยันส่งเล่มเรียบร้อยแล้ว เอกสารกลับสู่สถานะยกร่างเพื่อแก้ไขต่อได้";
                session()->flash('result', 'warning');
                session()->flash('message', $message);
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
                    | บล็อก: จัดการเวอร์ชันและสร้าง Snapshot ไฟล์เมื่อสมาชิกทุกคนกดยืนยันส่งเล่มตรวจครบ 100%
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: สมาชิกทุกคนในกลุ่มโครงงานกดยืนยันส่งเล่มตรวจครบ 100%
                    | • การทำงาน: 1. ตรวจสอบปลายทางส่งตรวจ (อาจารย์ หรือ เจ้าหน้าที่)
                    |             2. ตรวจสอบว่าเป็นการส่งตรวจครั้งแรก หรือส่งตรวจรอบใหม่หลังแก้ไข
                    |                - หากส่งครั้งแรก: สร้างโฟลเดอร์ versions/ และคัดลอก snapshot เป็น v1_...
                    |                - หากส่งหลังแก้ไข: ขยับเวอร์ชันใหม่ ($curVer + 1) และคัดลอก snapshot เป็น v{$newVer}_...
                    |             3. บันทึกและซิงค์ข้อมูลลง version_history และตาราง document_versions
                    |             4. รีเซ็ตคำสั่งแก้ไข revision_requests เดิมทั้งหมดเป็น resolved = true
                    | • ทำงานต่อ: ปรับสถานะเล่ม documents เป็น submitted (หรือ forwarded_to_officer) เพื่อเปิดให้อาจารย์/เจ้าหน้าที่ตรวจ
                    */
                    $rawRevs = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                    $isReturnedByOfficer = false;
                    if (is_array($rawRevs) && isset($rawRevs['officer']) && empty($rawRevs['officer']['resolved'])) {
                        $isReturnedByOfficer = true;
                    }

                    $finalStatus = $isReturnedByOfficer ? 'forwarded_to_officer' : 'submitted';
                    $finalStatusLabel = $isReturnedByOfficer ? 'ส่งต่อเจ้าหน้าที่แล้ว' : 'ส่งตรวจแล้ว';

                    if (!Schema::hasColumn('documents', 'version_history')) {
                        try {
                            Schema::table('documents', function (Blueprint $table) {
                                $table->json('version_history')->nullable()->after('comments');
                            });
                        } catch (\Throwable $e) {
                            Log::warning("Could not add version_history column: " . $e->getMessage());
                        }
                    }

                    $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                    $history = is_array($rawHist) ? $rawHist : [];

                    $curVer = (int)($doc->current_version ?? 1);
                    $folderPath = $resolvedDoc['folder_path'] ?? null;
                    $fullPath = $resolvedDoc['full_path'] ?? null;
                    $fileName = $resolvedDoc['file_name'] ?? 'document.docx';

                    $versionsDir = !empty($folderPath) ? ($folderPath . DIRECTORY_SEPARATOR . 'versions') : null;
                    if ($versionsDir && !is_dir($versionsDir)) {
                        @mkdir($versionsDir, 0777, true);
                    }

                    // ตรวจสอบว่ารอบนี้เป็นการส่งเล่มหลังแก้ไขหรือไม่
                    $isCurrentVerReturned = false;
                    foreach ($history as $h) {
                        if (($h['version'] ?? 0) === $curVer && ($h['status'] ?? '') === 'returned_for_revision') {
                            $isCurrentVerReturned = true;
                            break;
                        }
                    }

                    $hasUnresolvedRevision = false;
                    if (is_array($rawRevs)) {
                        foreach ($rawRevs as $r) {
                            if (empty($r['resolved'])) {
                                $hasUnresolvedRevision = true;
                                break;
                            }
                        }
                    }

                    $isReSubmission = !empty($history) && ($isCurrentVerReturned || $hasUnresolvedRevision || $isPassed50);

                    if ($isReSubmission) {
                        // [กรณีส่งเล่มหลังแก้ไข หรือส่งตรวจรอบ 100%: ขยับเวอร์ชันใหม่ เช่น v1 -> v2, v2 -> v3]
                        $newVer = $curVer + 1;
                        $relativeSnapshotPath = null;
                        if ($versionsDir && !empty($fullPath) && file_exists($fullPath)) {
                            $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . "v{$newVer}_" . $fileName;
                            @copy($fullPath, $snapshotTarget);
                            $relativeFolder = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $folderPath);
                            $relativeFolder = str_replace('\\', '/', $relativeFolder);
                            $relativeSnapshotPath = $relativeFolder . "/versions/v{$newVer}_" . $fileName;
                        }

                        $history[] = [
                            'version'       => $newVer,
                            'status'        => $finalStatus,
                            'status_label'  => $isPassed50 ? 'ส่งตรวจรอบ 100%' : $finalStatusLabel,
                            'submitted_at'  => now()->format('Y-m-d H:i:s'),
                            'created_at'    => now()->format('Y-m-d H:i:s'),
                            'file_path'     => $relativeSnapshotPath,
                            'revisions'     => [],
                        ];

                        $updateData['current_version'] = $newVer;
                        $fileSize = (!empty($fullPath) && file_exists($fullPath)) ? filesize($fullPath) : null;
                        $this->syncDocumentVersionsTable($doc, $newVer, $relativeSnapshotPath, $fileSize, [], now());

                    } else {
                        // [กรณีส่งตรวจครั้งแรก: สร้าง Snapshot v1 และโฟลเดอร์ versions/ ทันที]
                        $newVer = 1;
                        $relativeSnapshotPath = null;
                        if ($versionsDir && !empty($fullPath) && file_exists($fullPath)) {
                            $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . "v1_" . $fileName;
                            @copy($fullPath, $snapshotTarget);
                            $relativeFolder = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $folderPath);
                            $relativeFolder = str_replace('\\', '/', $relativeFolder);
                            $relativeSnapshotPath = $relativeFolder . "/versions/v1_" . $fileName;
                        }

                        $foundV1 = false;
                        foreach ($history as &$h) {
                            if (($h['version'] ?? 0) === 1) {
                                $h['status'] = $finalStatus;
                                $h['status_label'] = $finalStatusLabel;
                                $h['submitted_at'] = now()->format('Y-m-d H:i:s');
                                if ($relativeSnapshotPath) {
                                    $h['file_path'] = $relativeSnapshotPath;
                                }
                                $foundV1 = true;
                                break;
                            }
                        }
                        unset($h);

                        if (!$foundV1) {
                            $history = [
                                [
                                    'version'       => 1,
                                    'status'        => $finalStatus,
                                    'status_label'  => $finalStatusLabel,
                                    'submitted_at'  => now()->format('Y-m-d H:i:s'),
                                    'created_at'    => now()->format('Y-m-d H:i:s'),
                                    'file_path'     => $relativeSnapshotPath,
                                    'revisions'     => [],
                                ]
                            ];
                        }

                        $updateData['current_version'] = 1;
                        $fileSize = (!empty($fullPath) && file_exists($fullPath)) ? filesize($fullPath) : null;
                        $this->syncDocumentVersionsTable($doc, 1, $relativeSnapshotPath, $fileSize, [], now());
                    }

                    $updateData['status'] = $finalStatus;
                    $updateData['submitted_at'] = now();
                    if ($isPassed50) {
                        $updateData['teacher_approvals'] = '[]';
                    }
                    if (Schema::hasColumn('documents', 'version_history')) {
                        $updateData['version_history'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                    }

                    // [บล็อก: รีเซ็ตสถานะคำสั่งแก้ไข revision_requests เดิมทั้งหมดเป็น resolved = true]
                    if (!empty($doc->revision_requests) && is_array($rawRevs)) {
                        foreach ($rawRevs as &$rItem) {
                            $rItem['resolved'] = true;
                            $rItem['resolved_at'] = now()->format('Y-m-d H:i:s');
                        }
                        unset($rItem);
                        $updateData['revision_requests'] = json_encode($rawRevs, JSON_UNESCAPED_UNICODE);
                    }

                    $studentObj = DB::table('student')->where('student_id', $studentId)->first();
                    $studentName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');

                    if ($isReturnedByOfficer) {
                        $action = 'completed';
                        $message = "คุณ {$studentName} และสมาชิกทุกคนกดยืนยันครบแล้ว! ได้ส่งเล่มที่แก้ไขกลับไปยังเจ้าหน้าที่เรียบร้อยแล้ว";
                    } elseif ($isPassed50) {
                        $action = 'completed';
                        $message = "คุณ {$studentName} และสมาชิกทุกคนกดยืนยันครบแล้ว! ได้ส่งเล่มตรวจรอบ 100% ให้อาจารย์ที่ปรึกษาเรียบร้อยแล้ว";
                    } else {
                        $action = 'completed';
                        $message = "คุณ {$studentName} และสมาชิกทุกคนกดยืนยันครบแล้ว! ได้ส่งเล่มโครงงานให้อาจารย์ที่ปรึกษาตรวจเรียบร้อยแล้ว";
                    }
                } else {
                    $remaining = $totalMembers - $approvedCount;
                    $studentObj = DB::table('student')->where('student_id', $studentId)->first();
                    $studentName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');
                    $roundSuffix = $isPassed50 ? ' (รอบ 100%)' : '';
                    $message = "คุณ {$studentName} ได้ยืนยันส่งเล่มตรวจ{$roundSuffix}เรียบร้อยแล้ว (รอสมาชิกอีก {$remaining} คน)";
                }

                session()->flash('result', 'true');
                session()->flash('message', $message);

                DB::table('documents')->where('id', $doc->id)->update($updateData);

                // [บล็อก: ยิงการแจ้งเตือนไปยังอาจารย์หรือเจ้าหน้าที่ และนักศึกษาในกลุ่มเมื่อสมาชิกส่งเล่มครบทุกคน]
                if ($approvedCount >= $totalMembers && $totalMembers > 0) {
                    $projObj = DB::table('projects')->where('id', $doc->project_id)->first();
                    if ($projObj) {
                        // 1. ส่งแจ้งเตือนให้นักศึกษาทุกคนในกลุ่มโครงงาน (In-App Notification)
                        $stdMembers = DB::table('project_members')->where('project_id', $projObj->id)->get();
                        foreach ($stdMembers as $m) {
                            $stdUser = DB::table('student')->where('student_id', $m->student_id)->first();
                            if ($stdUser) {
                                \App\Http\Controllers\Boxnotificationcontroller::send(
                                    $stdUser->id,
                                    'student',
                                    $projObj->id,
                                    'submission',
                                    'โครงงานได้ส่งเล่มตรวจเรียบร้อยแล้ว',
                                    $projObj->title_th,
                                    url('/collabora/' . $projObj->id),
                                    session('name') ?? 'นักศึกษา'
                                );
                            }
                        }

                        if ($isReturnedByOfficer) {
                            $officerReviewUrl = url('/officer/collabora/' . $projObj->id);
                            $senderName = session('name') ?? 'นักศึกษา';

                            // 1. ส่ง In-App Notification ไปยังเจ้าหน้าที่
                            \App\Http\Controllers\Boxnotificationcontroller::send(
                                null,
                                'officer',
                                $projObj->id,
                                'forwarded',
                                'มีเล่มโครงงานที่แก้ไขส่งกลับมายังเจ้าหน้าที่โดยตรง',
                                $projObj->title_th,
                                $officerReviewUrl,
                                $senderName
                            );

                            // 2. ส่งอีเมลแจ้งเตือนไปยังเจ้าหน้าที่ทุกคนในระบบ (ไม่ผ่านอาจารย์)
                            $officers = DB::table('admins')
                                ->where('role', 'officer')
                                ->whereNotNull('email')
                                ->where('email', '!=', '')
                                ->get();

                            foreach ($officers as $off) {
                                if (filter_var($off->email, FILTER_VALIDATE_EMAIL)) {
                                    try {
                                        $targetEmail = $off->email;
                                        $targetName = $off->name;
                                        Mail::send([], [], function ($message) use ($targetEmail, $targetName, $projObj, $officerReviewUrl, $senderName) {
                                            $html = view('theme.massage_send_mail', [
                                                'mailType'     => 'forwarded',
                                                'officerName'  => $targetName,
                                                'projectTitle' => $projObj->title_th,
                                                'senderName'   => $senderName,
                                                'reviewUrl'    => $officerReviewUrl,
                                            ])->render();

                                            $message->to($targetEmail, $targetName)
                                                    ->subject("แจ้งเตือนมีเล่มโครงงานแก้ไขส่งกลับมายังเจ้าหน้าที่ — {$projObj->title_th}")
                                                    ->html($html);
                                        });
                                        Log::info("Sent revision re-submit email to officer: {$targetEmail} for project ID: {$projObj->id}");
                                    } catch (\Throwable $e) {
                                        Log::warning("Failed to send revision re-submit email to officer {$off->email}: " . $e->getMessage());
                                    }
                                }
                            }
                        } else {
                            $advIds = array_filter([
                                $projObj->advisor_president_id,
                                $projObj->advisor_committee_1_id,
                                $projObj->advisor_committee_2_id,
                            ]);

                            // ดึงรหัสอาจารย์ที่ปรึกษาพิเศษเพิ่มเติม (ถ้ามี)
                            $specialAdvIds = DB::table('project_special_advisors')
                                ->where('project_id', $projObj->id)
                                ->whereNotNull('admin_id')
                                ->pluck('admin_id')
                                ->toArray();
                            $advIds = array_unique(array_merge($advIds, $specialAdvIds));

                            // [บล็อก: คัดกรองอาจารย์เฉพาะท่านที่สั่งแก้ไข หรือยังไม่อนุมัติ]
                            // • ก่อนหน้า: มีรายชื่ออาจารย์ทั้งหมดในโครงงาน $advIds
                            // • การทำงาน: ตรวจสอบอาจารย์ที่อนุมัติไปแล้ว ($rawTeacherApprovals) หากอาจารย์ท่านใดอนุมัติแล้วและไม่ได้สั่งแก้ไข จะไม่ส่งแจ้งเตือนซ้ำ
                            // • ถัดไป: ส่งแจ้งเตือนและอีเมลเฉพาะอาจารย์คนที่ต้องตรวจจริง ๆ
                            $rawTeacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                            $targetTeacherIds = [];
                            foreach ($advIds as $aId) {
                                $hasApproved = is_array($rawTeacherApprovals) && isset($rawTeacherApprovals[(string)$aId]);
                                $isReviser = is_array($rawRevs) && isset($rawRevs[(string)$aId]);
                                if (!$hasApproved || $isReviser) {
                                    $targetTeacherIds[] = $aId;
                                }
                            }
                            if (empty($targetTeacherIds)) {
                                $targetTeacherIds = $advIds;
                            }

                            $projectTitle = $projObj->title_th ?: ($projObj->title_en ?: 'โครงงาน');
                            $senderName   = session('name') ?? 'นักศึกษา';
                            $reviewUrl    = url('/teacher/collabora/' . $projObj->id);

                            // [บล็อก: บันทึก System Log กิจกรรมส่งเล่มโครงงาน]
                            \App\Models\SystemLogmodel::record('document_submit', "นักศึกษาส่งเล่มโครงงานตรวจ ({$projectTitle}) รอบที่ " . ($doc->current_version ?? 1), session('id'), 'student');

                            $teacherNotifMsg = $isPassed50 ? 'มีเล่มโครงงานส่งมาให้ตรวจรอบ 100%' : 'มีเล่มโครงงานส่งมาให้ตรวจรอบใหม่';
                            // [บล็อก: วนลูปส่งการแจ้งเตือนเฉพาะอาจารย์ที่ต้องตรวจ (คนที่สั่งแก้ หรือยังไม่อนุมัติ)]
                            foreach ($targetTeacherIds as $aId) {
                                // 1. ยิงแจ้งเตือนเข้ากล่องกระดิ่งในระบบเสมอ
                                \App\Http\Controllers\Boxnotificationcontroller::send(
                                    $aId,
                                    'teacher',
                                    $projObj->id,
                                    'submission',
                                    $teacherNotifMsg,
                                    $projObj->title_th,
                                    $reviewUrl,
                                    $senderName
                                );

                                // 2. ตรวจสอบข้อมูลอาจารย์และส่งอีเมลแจ้งเตือน (หากมีอีเมลระบุไว้ในระบบ)
                                $teacher = DB::table('admins')->where('id', $aId)->first();
                                if ($teacher && !empty($teacher->email) && filter_var($teacher->email, FILTER_VALIDATE_EMAIL)) {
                                    try {
                                        $teacherEmail = $teacher->email;
                                        $teacherName  = $teacher->name;

                                        Mail::send([], [], function ($message) use ($teacherEmail, $teacherName, $projectTitle, $reviewUrl, $senderName) {
                                            $html = view('theme.massage_send_mail', [
                                                'mailType'     => 'submission',
                                                'teacherName'  => $teacherName,
                                                'projectTitle' => $projectTitle,
                                                'senderName'   => $senderName,
                                                'reviewUrl'    => $reviewUrl,
                                            ])->render();

                                            $message->to($teacherEmail)
                                                    ->subject("แจ้งเตือนมีนักศึกษาส่งเล่มโครงงานให้ตรวจ — {$projectTitle}")
                                                    ->html($html);
                                        });
                                        // [บล็อก: บันทึก System Log ส่งอีเมลแจ้งเตือนอาจารย์ที่ปรึกษา]
                                        \App\Models\SystemLogmodel::record('mail_sent', "ส่งอีเมลแจ้งเตือนตรวจเล่มโครงงาน ({$projectTitle}) ไปยังอาจารย์: {$teacherName} ({$teacherEmail})", session('id'), 'student');
                                        Log::info("Sent document submission email to advisor: {$teacherEmail} for project ID: {$projObj->id}");
                                    } catch (\Throwable $e) {
                                        Log::error("Failed to send submission email to advisor {$teacher->email}: " . $e->getMessage());
                                    }
                                } else {
                                    Log::info("Advisor ID {$aId} has no valid email, skipped email notification (In-app notification was sent)");
                                }
                            }
                        }
                    }
                }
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

                // [บล็อก: ตรวจสอบสถานะการอนุมัติก่อนสั่งส่งกลับไปแก้ไข]
                // • ก่อนหน้า: ตรวจสอบสิทธิ์การใช้งานของผู้สั่งแก้ไข
                // • ทำงาน: 
                //   1) กรณีอาจารย์: หากอาจารย์ท่านนี้ได้อนุมัติเล่มไปแล้ว ต้องกดยกเลิกการอนุมัติก่อน จึงจะสั่งแก้ได้
                //   2) กรณีเจ้าหน้าที่/แอดมิน: หากโครงงานได้รับการอนุมัติขั้นตอนนี้แล้ว ต้องกดยกเลิกการอนุมัติก่อน
                // • ถัดไป: ตรวจสอบความถูกต้องของเหตุผลที่สั่งแก้ไข
                if ($userRole === 'teacher') {
                    $teacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                    if (is_array($teacherApprovals) && isset($teacherApprovals[(string)$userId])) {
                        return response()->json([
                            'success' => false,
                            'message' => 'ท่านได้อนุมัติเล่มโครงงานนี้แล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                        ], 422);
                    }
                } elseif ($userRole === 'officer' || $userRole === 'admin') {
                    $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                    $isOfficerApproved = ($doc->status === 'approved' || ($proj && in_array($proj->status_project, ['passed_50', 'success'])));
                    if ($isOfficerApproved) {
                        return response()->json([
                            'success' => false,
                            'message' => 'โครงงานนี้ได้รับการอนุมัติขั้นตอนนี้เรียบร้อยแล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                        ], 422);
                    }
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

                // บันทึกสถานะส่งคืนแก้ไขในประวัติเวอร์ชันปัจจุบัน (โดยยังไม่ขยับเลขเวอร์ชัน และไม่สร้างไฟล์ Snapshot)
                $snapData = $this->markVersionReturnedForRevision($doc, $reason, $userName, $formattedNow, $roleLabel);
                $docUpdate['current_version'] = $snapData['current_version'];
                $docUpdate['version_history'] = $snapData['version_history'];

                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

                // ยิงการแจ้งเตือนลงกระดิ่งและส่งอีเมลแจ้งนักศึกษาทุกคนในกลุ่มทันที
                $this->notifyStudentsForRevision($doc->project_id, $userName, $roleLabel, $reason);

                $flashMsg = "คุณ {$userName} ({$roleLabel}) ได้ส่งเล่มโครงงานกลับไปให้นักศึกษาแก้ไขแล้ว";
                session()->flash('result', 'true');
                session()->flash('message', $flashMsg);

                return response()->json([
                    'success'           => true,
                    'message'           => $flashMsg,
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

                // [บล็อก: ตรวจสอบสถานะการอนุมัติหากเป็นการสั่งแก้ไขผ่านช่องคอมเมนต์]
                // • ก่อนหน้า: ตรวจสอบประเภทความคิดเห็น
                // • ทำงาน: 
                //   1) กรณีอาจารย์: หากอาจารย์ท่านนี้ได้อนุมัติเล่มไปแล้ว ต้องกดยกเลิกการอนุมัติก่อน
                //   2) กรณีเจ้าหน้าที่/แอดมิน: หากโครงงานได้รับการอนุมัติขั้นตอนนี้แล้ว ต้องกดยกเลิกการอนุมัติก่อน
                // • ถัดไป: สร้างโครงสร้างข้อความคอมเมนต์ใหม่
                if ($commentType === 'revision_request') {
                    if ($userRole === 'teacher') {
                        $teacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
                        if (is_array($teacherApprovals) && isset($teacherApprovals[(string)$userId])) {
                            return response()->json([
                                'success' => false,
                                'message' => 'ท่านได้อนุมัติเล่มโครงงานนี้แล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                            ], 422);
                        }
                    } elseif ($userRole === 'officer' || $userRole === 'admin') {
                        $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                        $isOfficerApproved = ($doc->status === 'approved' || ($proj && in_array($proj->status_project, ['passed_50', 'success'])));
                        if ($isOfficerApproved) {
                            return response()->json([
                                'success' => false,
                                'message' => 'โครงงานนี้ได้รับการอนุมัติขั้นตอนนี้เรียบร้อยแล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                            ], 422);
                        }
                    }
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

                    // บันทึกสถานะส่งคืนแก้ไขในประวัติเวอร์ชันปัจจุบัน (โดยยังไม่ขยับเลขเวอร์ชัน และไม่สร้างไฟล์ Snapshot)
                    $snapData = $this->markVersionReturnedForRevision($doc, $message, $userName, $formattedNow, $roleLabel);
                    $docUpdate['current_version'] = $snapData['current_version'];
                    $docUpdate['version_history'] = $snapData['version_history'];
                }

                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

                // หากเป็นการสั่งส่งกลับไปแก้ไขผ่านคอมเมนต์ ให้ยิงแจ้งเตือนกระดิ่งและอีเมล
                if ($commentType === 'revision_request') {
                    $this->notifyStudentsForRevision($doc->project_id, $userName, $roleLabel, $message);
                }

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
                $roleLabel = $isOfficerUser ? 'เจ้าหน้าที่' : 'อาจารย์';
                $revRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];

                if (!$commentId && isset($revRequests[$revKey]['comment_id'])) {
                    $commentId = $revRequests[$revKey]['comment_id'];
                }

                // ถอนคำสั่งแก้ไขของอาจารย์หรือเจ้าหน้าที่ท่านนี้ออกจาก revision_requests
                if (is_array($revRequests)) {
                    foreach ($revRequests as $rk => $rv) {
                        if ($rk == $revKey || (isset($rv['user_id']) && $rv['user_id'] == session('id'))) {
                            unset($revRequests[$rk]);
                        }
                    }
                }

                // มาร์กข้อคิดเห็นสั่งแก้ไขให้เป็น resolved
                if ($commentId) {
                    foreach ($comments as &$c) {
                        if (($c['id'] ?? '') === $commentId && (($c['user_id'] ?? '') === (string)$userId || $userRole === 'admin')) {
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
                } else {
                    foreach ($comments as &$c) {
                        if (($c['type'] ?? '') === 'revision_request' && (($c['user_id'] ?? '') === (string)$userId || $userRole === 'admin')) {
                            $c['type'] = 'feedback';
                            $c['status'] = 'resolved';
                            $c['resolved_by'] = [
                                'id'   => (string)$userId,
                                'name' => (string)$userName,
                                'role' => (string)$userRole,
                                'at'   => $formattedNow . ' (ยกเลิกคำสั่งแก้ไขแล้ว)',
                            ];
                        }
                    }
                    unset($c);
                }

                // ตรวจสอบว่ายังมีคำสั่งแก้ไขของอาจารย์ท่านอื่นหรือเจ้าหน้าที่ค้างอยู่อีกหรือไม่
                $hasRemainingActiveRevs = false;
                if (is_array($revRequests)) {
                    foreach ($revRequests as $rk => $rv) {
                        if (is_array($rv) && empty($rv['resolved'])) {
                            $hasRemainingActiveRevs = true;
                            break;
                        }
                    }
                }

                $updateDoc = [
                    'comments'          => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                    'updated_at'        => now(),
                ];

                // หากไม่มีคำสั่งแก้ไขค้างอยู่อีกต่อไป -> ดึงเอกสารกลับมาสู่ขั้นตอนส่งตรวจให้อาจารย์ทันที (ไม่หลุดเป็น draft)
                if (!$hasRemainingActiveRevs) {
                    $updateDoc['status'] = $isOfficerUser ? 'forwarded_to_officer' : 'submitted';
                    $updateDoc['submitted_at'] = $doc->submitted_at ?: now();

                    // [บล็อก: คืนค่าสถานะของเวอร์ชันปัจจุบันใน version_history กลับเป็นส่งตรวจแล้ว]
                    $curVer = (int)($doc->current_version ?? 1);
                    $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                    if (is_array($rawHist)) {
                        foreach ($rawHist as &$hItem) {
                            if (($hItem['version'] ?? 0) === $curVer) {
                                $hItem['status'] = $isOfficerUser ? 'forwarded_to_officer' : 'submitted';
                                $hItem['status_label'] = $isOfficerUser ? 'ส่งต่อเจ้าหน้าที่แล้ว' : 'ส่งตรวจแล้ว';
                                break;
                            }
                        }
                        unset($hItem);
                        $updateDoc['version_history'] = json_encode($rawHist, JSON_UNESCAPED_UNICODE);
                    }
                }
                DB::table('documents')->where('id', $doc->id)->update($updateDoc);

                $flashMsg = "คุณ {$userName} ({$roleLabel}) ได้ยกเลิกคำสั่งแก้ไขเล่มโครงงานแล้ว" . (!$hasRemainingActiveRevs ? ' (สถานะเล่มกลับสู่สถานะส่งตรวจเรียบร้อย)' : '');
                session()->flash('result', 'warning');
                session()->flash('message', $flashMsg);

                return response()->json([
                    'success'           => true,
                    'message'           => $flashMsg,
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
    | ก้อนที่ 15: บันทึกสถานะส่งคืนแก้ไขลงในประวัติเวอร์ชันปัจจุบัน (โดยไม่ขยับเลขเวอร์ชัน)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์กดสั่งส่งกลับไปแก้ไข (action: request_revision หรือ comment type: revision_request)
    | • ทำงาน: บันทึกข้อมูลและข้อคิดเห็นของอาจารย์ที่สั่งแก้ไขลงในประวัติเวอร์ชันปัจจุบัน
    |          โดยยังไม่สร้างไฟล์ Snapshot ใหม่ และยังไม่ขยับเลขเวอร์ชันขึ้น
    |          (เวอร์ชันใหม่จะถูกสร้างขึ้นเมื่อนักศึกษาแก้ไขเนื้อหาและกดยืนยันส่งตรวจรอบใหม่)
    | • ทำงานต่อ: ส่งข้อมูล version_history กลับไปอัปเดตลงตาราง documents และซิงค์ลง document_versions
    */
    private function markVersionReturnedForRevision($doc, string $reason, string $teacherName, string $formattedNow, string $roleLabel = 'อาจารย์ที่ปรึกษา'): array
    {
        if (!Schema::hasColumn('documents', 'version_history')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->json('version_history')->nullable()->after('comments');
            });
        }

        $curVer = (int)($doc->current_version ?? 1);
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

        $found = false;
        foreach ($history as &$hItem) {
            if (($hItem['version'] ?? 0) === $curVer) {
                $hItem['status'] = 'returned_for_revision';
                $hItem['status_label'] = 'ส่งคืนให้แก้ไข';
                $hItem['reason'] = $reason;
                $hItem['teacher_name'] = $teacherName;
                $hItem['at'] = $formattedNow;
                if (!isset($hItem['revisions']) || !is_array($hItem['revisions'])) {
                    $hItem['revisions'] = [];
                }
                $hItem['revisions'][$teacherId] = $revItem;
                $found = true;
                break;
            }
        }
        unset($hItem);

        if (!$found && $curVer > 0) {
            $history[] = [
                'version'      => $curVer,
                'status'       => 'returned_for_revision',
                'status_label' => 'ส่งคืนให้แก้ไข',
                'reason'       => $reason,
                'teacher_name' => $teacherName,
                'at'           => $formattedNow,
                'revisions'    => [
                    $teacherId => $revItem
                ],
            ];
        }

        // ซิงค์ข้อคิดเห็นของอาจารย์ลงตาราง document_versions
        $this->syncDocumentVersionsTable($doc, $curVer, null, null, [$teacherId => $revItem]);

        return [
            'current_version' => $curVer,
            'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
        ];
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

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 17: สร้างเวอร์ชันใหม่โดยใช้เนื้อหาจากเวอร์ชันต้นแบบ (Create Version From Base)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษากดปุ่ม "สร้างเวอร์ชันใหม่จาก v{X}" บนหน้า Dashboard หรือ Collabora
    | • การทำงาน: 1. ตรวจสอบความปลอดภัย: ห้ามสร้างเวอร์ชันใหม่หากเล่มกำลังอยู่ระหว่างส่งตรวจให้อาจารย์ หรืออนุมัติผ่านแล้ว
    |             2. ค้นหาไฟล์สำเนาของเวอร์ชันต้นแบบ (Base Version)
    |             3. สำรองไฟล์ทำงานเดิมเข้า versions/v{curVer}_...docx ก่อน (ถ้ายังไม่มี)
    |             4. คำนวณเลขเวอร์ชันถัดไป ($nextVer = max(เวอร์ชันที่มีทั้งหมด) + 1)
    |             5. นำเนื้อหาจากเวอร์ชันต้นแบบมาใส่เป็นไฟล์ทำงานปัจจุบัน ($masterPath)
    |             6. สำรองไฟล์เวอร์ชันใหม่เข้า versions/v{nextVer}_...docx ทันที (มีไฟล์ถึงเวอร์ชันล่าสุดเสมอ)
    |             7. อัปเดตสถานะ documents เป็น current_version = $nextVer, status = 'draft', reset approvals
    |             8. ซิงค์ลงตาราง document_versions และ version_history
    | • ทำงานต่อ: ส่ง JSON ตอบกลับพร้อม redirect_url ไปที่ Collabora เพื่อเริ่มพิมพ์งานในเวอร์ชันใหม่ทันที
    */
    public function createVersionFromBase(Request $request, $version)
    {
        try {
            $docInfo = $this->resolveDocumentInfo($request);
            if (empty($docInfo['document_id']) || empty($docInfo['full_path'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลเอกสารโครงงาน',
                ], 404);
            }

            $doc = DB::table('documents')->where('id', $docInfo['document_id'])->first();
            if (!$doc) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบเอกสารในฐานข้อมูล',
                ], 404);
            }

            // [กฎความปลอดภัยสูงสุด]: ห้ามสร้างเวอร์ชันใหม่หากอยู่ระหว่างส่งตรวจให้อาจารย์ หรืออนุมัติผ่านแล้ว
            $lockedStatuses = ['submitted', 'forwarded_to_officer', 'approved', 'success_approved'];
            if (in_array($doc->status, $lockedStatuses)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่สามารถสร้างเวอร์ชันใหม่ได้ในขณะที่เอกสารอยู่ระหว่างการส่งตรวจหรือได้รับการอนุมัติแล้ว',
                ], 403);
            }

            $cleanV = (int)ltrim($version, 'vV');
            if ($cleanV <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => "หมายเลขเวอร์ชัน {$version} ไม่ถูกต้อง",
                ], 400);
            }

            $folderPath = $docInfo['folder_path'] ?? dirname($docInfo['full_path']);
            $fileName = $docInfo['file_name'] ?? basename($docInfo['full_path']);
            $masterPath = $docInfo['full_path'];
            $versionsDir = $folderPath . DIRECTORY_SEPARATOR . 'versions';

            if (!is_dir($versionsDir)) {
                mkdir($versionsDir, 0755, true);
            }

            // 1. ค้นหาไฟล์สำเนาของเวอร์ชันต้นแบบที่ต้องการ (Base Version)
            $snapshotFile = $versionsDir . DIRECTORY_SEPARATOR . "v{$cleanV}_" . $fileName;

            // ค้นหาสำรองจากตาราง document_versions
            if (!file_exists($snapshotFile)) {
                $dv = DB::table('document_versions')
                    ->where('project_id', $docInfo['project_id'])
                    ->where('version_number', $cleanV)
                    ->first();
                if ($dv && !empty($dv->file_path) && file_exists(public_path($dv->file_path))) {
                    $snapshotFile = public_path($dv->file_path);
                }
            }

            // ค้นหาสำรองด้วย pattern glob ในโฟลเดอร์ versions
            if (!file_exists($snapshotFile)) {
                $matches = glob($versionsDir . DIRECTORY_SEPARATOR . "v{$cleanV}_*.docx");
                if (!empty($matches) && file_exists($matches[0])) {
                    $snapshotFile = $matches[0];
                }
            }

            if (!file_exists($snapshotFile)) {
                return response()->json([
                    'success' => false,
                    'message' => "ไม่พบไฟล์เอกสารสำเนาของเวอร์ชัน {$cleanV} ในระบบ",
                ], 404);
            }

            // 2. คัดลอกเนื้อหาจากเวอร์ชันที่ต้องการกู้คืน มาเป็นไฟล์ทำงานเอกสารหลัก ($masterPath)
            copy($snapshotFile, $masterPath);

            // 3. ปรับสถานะเอกสารหลักเป็น draft เพื่อเปิดให้นักศึกษาแก้ไข และรีเซ็ตการยืนยันส่งตรวจเดิม
            $docUpdateData = [
                'status'               => 'draft',
                'submission_approvals' => '[]',
                'updated_at'           => now(),
            ];
            DB::table('documents')->where('id', $doc->id)->update($docUpdateData);

            $studentName = session('name') ?? 'นักศึกษา';
            Log::info("Student {$studentName} restored main document content from snapshot v{$cleanV} for project ID: {$docInfo['project_id']}");

            return response()->json([
                'success'          => true,
                'message'          => "กู้คืนเนื้อหาจากเวอร์ชัน {$cleanV} มายังเอกสารหลักเรียบร้อยแล้ว!",
                'base_version'     => $cleanV,
                'redirect_url'     => route('collabora.index'),
            ]);

        } catch (\Throwable $e) {
            Log::error("Error restoring student document version: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการกู้คืนเอกสาร: ' . $e->getMessage(),
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนฟังก์ชัน: ส่งแจ้งเตือนคำสั่งแก้ไขไปยังนักศึกษาในกลุ่ม (Notification & Email)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์ หรือเจ้าหน้าที่ กดยืนยันส่งเล่มกลับไปให้นักศึกษาแก้ไข (handleComments)
    | • การทำงาน: 1. ส่ง In-App Notification ลงตาราง boxnotifications ให้สมาชิกทุกคนในโครงงานนี้
    |             2. ส่งอีเมลแจ้งเตือนไปยังอีเมลของนักศึกษาทุกคน พร้อมระบุข้อความ/เหตุผลที่สั่งแก้
    |             3. บันทึกประวัติกิจกรรมลงตาราง system_logs
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตสถานะหน้าจอ
    */
    private function notifyStudentsForRevision($projectId, $userName, $roleLabel, $reason)
    {
        try {
            $projObj = DB::table('projects')->where('id', $projectId)->first();
            $projectTitle = $projObj ? ($projObj->title_th ?: ($projObj->title_en ?: 'โครงงาน')) : 'โครงงาน';

            // ดึงรายชื่อนักศึกษาทุกคนในกลุ่มโครงงานนี้
            $students = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $projectId)
                ->select('student.id', 'student.student_id', 'student.name', 'student.email')
                ->get();

            $reviewUrl = url('/collabora/' . $projectId);

            // บันทึก System Log กิจกรรมส่งเล่มกลับไปแก้ไข
            \App\Models\SystemLogmodel::record(
                'document_revision',
                "ส่งเล่มโครงงาน ({$projectTitle}) กลับไปแก้ไข โดย {$userName} ({$roleLabel})",
                session('id'),
                session('role') ?? 'teacher'
            );

            foreach ($students as $std) {
                // 1. ส่งการแจ้งเตือนลงกระดิ่ง In-App Notification
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $std->id,
                    'student',
                    $projectId,
                    'revision',
                    'อาจารย์ส่งเล่มกลับมาให้แก้ไข',
                    $projectTitle,
                    $reviewUrl,
                    $userName
                );

                // 2. ส่งอีเมลแจ้งเตือนไปยังนักศึกษา (หากระบุอีเมลไว้ในระบบ)
                if (!empty($std->email) && filter_var($std->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $studentEmail = $std->email;
                        $studentName  = $std->name;

                        Mail::send([], [], function ($message) use ($studentEmail, $studentName, $userName, $roleLabel, $projectTitle, $reason, $reviewUrl) {
                            $html = view('theme.massage_send_mail', [
                                'mailType'     => 'revision',
                                'studentName'  => $studentName,
                                'teacherName'  => "{$userName} ({$roleLabel})",
                                'projectTitle' => $projectTitle,
                                'reason'       => $reason,
                                'reviewUrl'    => $reviewUrl,
                            ])->render();

                            $message->to($studentEmail)
                                    ->subject("แจ้งเตือนอาจารย์ส่งเล่มโครงงานกลับมาให้แก้ไข — {$projectTitle}")
                                    ->html($html);
                        });

                        \App\Models\SystemLogmodel::record(
                            'mail_sent',
                            "ส่งอีเมลแจ้งเตือนแก้ไขเล่ม ({$projectTitle}) ไปยังนักศึกษา: {$studentName} ({$studentEmail})",
                            session('id'),
                            session('role') ?? 'teacher'
                        );
                        Log::info("Sent revision email to student: {$studentEmail} for project ID: {$projectId}");
                    } catch (\Throwable $e) {
                        Log::error("Failed to send revision email to student {$std->email}: " . $e->getMessage());
                    }
                } else {
                    Log::info("Student ID {$std->student_id} has no valid email, skipped email notification");
                }
            }
        } catch (\Throwable $e) {
            Log::error("Error in notifyStudentsForRevision: " . $e->getMessage());
        }
    }

    public function restoreVersion(Request $request, $version)
    {
        return $this->createVersionFromBase($request, $version);
    }
}
