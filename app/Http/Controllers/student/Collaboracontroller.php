<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Collaboracontroller extends Controller
{
    /**
     * ขนาดรูปภาพสูงสุดที่แนะนำในเอกสาร (5 MB) - เก็บไว้เพื่อความเข้ากันได้เดิม
     */
    const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    /**
     * ความละเอียดและคุณภาพมาตรฐานสำหรับการย่อรูปภาพอัตโนมัติ (Full HD ~330 DPI บน A4)
     */
    const MAX_IMAGE_DIMENSION = 1920;
    const IMAGE_JPEG_QUALITY = 82;
    const IMAGE_PNG_COMPRESSION = 7;
    const IMAGE_COMPRESS_MIN_BYTES = 300 * 1024;
    const MAX_IMAGE_PIXELS = 25000000; // เพดาน 25 ล้านพิกเซล ป้องกัน PHP GD กิน RAM เกิน memory_limit

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 1: ค้นหาและเตรียมข้อมูลเอกสารโครงงาน (Document Resolver)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: ทำงานก่อนเมธอด editor(), checkFileInfo(), getFile(), putFile()
     * | • ทำงานต่อ: ส่งข้อมูล array ของเอกสารให้เมธอดต่างๆ นำไปเปิดหรือบันทึกไฟล์
     */
    private function resolveDocumentInfo(Request $request, $id = null, bool $autoCreate = true): array
    {
        // 1.1 ตรวจสอบกรณีมีการส่ง $id เข้ามา (เช่น WOPI Client หรือ Collabora Docker ส่ง ID ไฟล์มาขอข้อมูล)
        // • ถ้ามี $id: พยายามถอดรหัส Hex หรือ Base64 เพื่อหา Path ไฟล์จริงบนดิสก์
        // • ถ้าไม่มี $id: ข้ามท่อนนี้ไป เพื่อไปค้นหาข้อมูลโครงงานจาก Session ของนักศึกษาในข้อ 1.2
        if (!empty($id)) {
            // ก่อนหน้า: รับ $id (docKey) จาก Collabora WOPI Request (อาจมี _epoch ต่อท้ายหลังการโคลนเอกสาร)
            // ทำงาน: ตัด _epoch ออกก่อนถอดรหัส Hex/Base64 เพื่อหา Path ไฟล์จริงบนดิสก์
            // ถัดไป: ตรวจสอบว่าไฟล์มีอยู่จริงแล้วคืนค่าข้อมูลเอกสาร
            $rawId = str_contains((string)$id, '_') ? explode('_', (string)$id, 2)[0] : (string)$id;
            $decoded = null;
            // • ถ้า $rawId เป็นตัวอักษรเลขฐาน 16 (Hex) และมีความยาวเป็นเลขคู่: ให้ถอดรหัส hex2bin กลับมาเป็นข้อความ Path ไฟล์
            if (ctype_xdigit($rawId) && strlen($rawId) % 2 === 0) {
                $decoded = @hex2bin($rawId);
            }
            // • ถ้าถอดรหัสแบบ Hex ไม่สำเร็จ หรือถอดได้แต่หาไฟล์บนเครื่องไม่เจอ: ให้ลองถอดรหัสสำรองแบบ Base64 (URL-safe)
            if (!$decoded || !file_exists(public_path($decoded))) {
                $rawBase64 = strtr(urldecode($rawId), '-_', '+/');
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
                    'full_path' => $fullPath,
                    'relative_path' => $decoded,
                    'file_name' => basename($fullPath),
                    'display_title' => pathinfo($fullPath, PATHINFO_FILENAME),
                    'group_folder' => basename(dirname($fullPath)),
                    'project_id' => $foundProjectId,
                    'is_snapshot_version' => $isSnapshot,
                    'status' => $isSnapshot ? 'submitted' : ($docRecord->status ?? 'draft'),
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
        //   ให้เลือกโครงงานล่าสุดที่ยังไม่ถูกยกเลิก (status_project != 'cancel')
        if ($studentId && !$projectId) {
            $member = DB::table('project_members')
                ->join('projects', 'project_members.project_id', '=', 'projects.id')
                ->where('project_members.student_id', $studentId)
                ->where('projects.status_project', '!=', 'cancel')
                ->orderByDesc('projects.project_year')
                ->orderByDesc('projects.id')
                ->select('project_members.project_id')
                ->first();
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

        // • กรณีไม่ใช่บทบาทนักศึกษาและยังไม่มี projectId: ดึงโครงงานล่าสุดในระบบมาเป็นตัวสำรองให้ทดสอบได้ (ห้าม Fallback ให้นักศึกษาเห็นกลุ่มอื่นเด็ดขาด)
        if (!$project && session('role') !== 'student') {
            $project = DB::table('projects')->orderBy('id', 'desc')->first();
        }

        // • ถ้าค้นหาจนสุดแล้วยังไม่พบข้อมูลโครงงานใดๆ ในระบบเลย: ให้หยุดทำงานและแจ้งเตือน HTTP 404 ทันที
        if (!$project) {
            abort(404, 'ไม่พบข้อมูลโครงงานสำหรับจัดการเอกสาร');
        }

        // ประมวลผลข้อมูลโครงงานจริง
        $type = ($project->type === 'coop') ? 'coop' : 'project';
        $rawYear = (int) ($project->project_year ?? 0);
        $year = ($rawYear >= 2500) ? (string) $rawYear : (string) (date('Y') + 543);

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

        $cleanTitle = preg_replace('/[\\\\\\/:\*\?"<>\|]/', '_', $rawTitle);
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle)) ?: 'project_' . $project->id;

        $relativeFolder = "document/student/{$type}/{$year}/{$groupFolder}";
        $folderPath = public_path($relativeFolder);

        // [บล็อก 1.3.1: รองรับไฟล์โครงงานทั้ง .odt (Native Collabora) และ .docx เดิม]
        // • ลำดับค้นหา: 1) ถ้ามีไฟล์ .odt อยู่แล้วใช้ .odt  2) ถ้ามี .docx เดิมใช้ .docx  3) ถ้ายังไม่มีไฟล์ให้สร้างตามนามสกุลแม่แบบหลัก
        $odtTemplate  = public_path('document/template/testtemplate.odt');
        $docxTemplate = public_path('document/template/testtemplate.docx');
        $masterTemplate = file_exists($odtTemplate) ? $odtTemplate : $docxTemplate;
        $defaultExt = file_exists($masterTemplate)
            ? strtolower(pathinfo($masterTemplate, PATHINFO_EXTENSION) ?: 'odt')
            : 'odt';

        $existingOdt  = "{$folderPath}/{$cleanTitle}.odt";
        $existingDocx = "{$folderPath}/{$cleanTitle}.docx";
        if (file_exists($existingOdt)) {
            $fileName = "{$cleanTitle}.odt";
        } elseif (file_exists($existingDocx)) {
            $fileName = "{$cleanTitle}.docx";
        } else {
            $fileName = "{$cleanTitle}.{$defaultExt}";
        }

        $relativeFilePath = "{$relativeFolder}/{$fileName}";
        $fullFilePath = public_path($relativeFilePath);
        $foundProjectId = $project->id;
        $displayTitle = $rawTitle;

        // • ถ้ายังไม่มีโฟลเดอร์สำหรับกลุ่มนี้บนเซิร์ฟเวอร์: สั่งสร้างโฟลเดอร์ขึ้นมาใหม่โดยอัตโนมัติ (เฉพาะเมื่อ autoCreate = true)
        if ($autoCreate && !is_dir($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        // • ตรวจสอบไฟล์เอกสารของกลุ่ม:
        //   - ถ้ายังไม่มีไฟล์ (นักศึกษาเพิ่งเข้าใช้งานครั้งแรก): คัดลอกแม่แบบ testtemplate.odt (หรือ .docx) มาตั้งต้นเป็นไฟล์กลุ่ม
        //   - ถ้ามีไฟล์อยู่แล้ว: ข้ามท่อนนี้ไปเพื่อใช้ไฟล์งานเดิมของนักศึกษาต่อได้ทันที
        if ($autoCreate && !file_exists($fullFilePath)) {
            // • ถ้าพบไฟล์แม่แบบต้นฉบับ: ดำเนินการคัดลอกไฟล์ และแปลงให้รองรับการจัดแบบ Justified สำหรับ Collabora (กรณี .docx)
            if (file_exists($masterTemplate)) {
                copy($masterTemplate, $fullFilePath);
                $this->convertThaiDistributedToJustified($fullFilePath);
                Log::info("Collabora created project document from " . basename($masterTemplate) . " at: {$fullFilePath}");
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
                    'project_id' => $foundProjectId,
                    'title' => $displayTitle,
                    'current_version' => 1,
                    'status' => 'draft',
                    'comments' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'submitted_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $newDocId = DB::table('documents')->insertGetId($docData);
                $docRecord = (object) array_merge($docData, ['id' => $newDocId]);
                Log::info("Created initial document record in database ID {$newDocId} for project ID: {$foundProjectId}");
            }
        }

        // [บล็อก 1.6: ตรวจสอบการเปิดดูประวัติเวอร์ชันย้อนหลัง (Snapshot Version)]
        // ก่อนหน้า: รับค่า query parameter ?version=X จากหน้า Dashboard
        // ทำงาน: ค้นหาไฟล์ Snapshot ในโฟลเดอร์ versions/ (และตาราง document_versions) โดยไม่จำกัด < $curVer เพื่อให้เวอร์ชันที่ส่งล่าสุดแยกขาดจากเอกสารหลักเสมอ
        // ถัดไป: หากพบไฟล์ Snapshot ให้สลับมาใช้ไฟล์นั้นแบบอ่านอย่างเดียว (is_snapshot_version = true)
        $reqVersion = $request->query('version');
        $isSnapshotVersion = false;
        $viewVersion = null;

        if (!empty($reqVersion)) {
            $reqVersionInt = (int) $reqVersion;
            if ($reqVersionInt > 0) {
                $snapshotFile = $folderPath . DIRECTORY_SEPARATOR . 'versions' . DIRECTORY_SEPARATOR . "v{$reqVersionInt}_" . $fileName;
                if (!file_exists($snapshotFile) && !empty($foundProjectId)) {
                    $dv = DB::table('document_versions')
                        ->where('project_id', $foundProjectId)
                        ->where('version_number', $reqVersionInt)
                        ->first();
                    if ($dv && !empty($dv->file_path) && file_exists(public_path($dv->file_path))) {
                        $snapshotFile = public_path($dv->file_path);
                    }
                }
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
            'full_path' => $fullFilePath,
            'relative_path' => $relativeFilePath,
            'folder_path' => $folderPath,
            'file_name' => $fileName,
            'display_title' => $displayTitle,
            'project_id' => $foundProjectId,
            'group_folder' => $groupFolder,
            'document_id' => $docRecord->id ?? null,
            'current_version' => $docRecord->current_version ?? 1,
            'status' => $isSnapshotVersion ? 'submitted' : ($docRecord->status ?? 'draft'),
            'comments' => $docRecord->comments ?? '[]',
            'submitted_at' => $docRecord->submitted_at ?? null,
            'submission_approvals' => $docRecord->submission_approvals ?? '[]',
            'revision_requests' => $docRecord->revision_requests ?? '[]',
            'version_history' => $docRecord->version_history ?? '[]',
            'is_snapshot_version' => $isSnapshotVersion,
            'view_version' => $viewVersion,
            'wopi_epoch'           => $docRecord->wopi_epoch ?? 1,
        ];
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 2: แสดงหน้าจอ Editor และส่ง Form ไปยัง Collabora Online
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษาคลิกเมนู "จัดการเอกสาร Collabora" เข้ามาที่ Route GET /collabora
     * | • ทำงานต่อ: หน้าเว็บ Blade จะส่ง Token เข้า Collabora Iframe ผ่าน POST
     */
    public function editor(Request $request, $id = null)
    {
        // [บล็อก: ตรวจสอบสิทธิ์นักศึกษาก่อนสร้างไฟล์เอกสาร (missing / cancelled / no_project หรือไม่มีกลุ่ม active)]
        if (session('role') === 'student') {
            $sidCheck = session('student_id');
            if (!$sidCheck && session('id')) {
                $sidCheck = DB::table('student')->where('id', session('id'))->value('student_id');
            }
            $stRow = $sidCheck ? DB::table('student')->where('student_id', $sidCheck)->first() : null;
            if ($stRow && in_array($stRow->status_student ?? '', ['missing', 'cancelled', 'no_project'], true)) {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'ยังไม่พบข้อมูลโครงงานที่ใช้งานอยู่ในระบบ กรุณาติดต่ออาจารย์ที่ปรึกษาหรือเจ้าหน้าที่');
            }

            $activeProjectId = $id ?: ($request->query('project_id') ?: null);
            $hasActiveGroup = $sidCheck ? DB::table('project_members')
                ->join('projects', 'project_members.project_id', '=', 'projects.id')
                ->where('project_members.student_id', $sidCheck)
                ->where('projects.status_project', '!=', 'cancel')
                ->when($activeProjectId, fn($q) => $q->where('projects.id', $activeProjectId))
                ->exists() : false;

            if (!$hasActiveGroup) {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'ยังไม่พบข้อมูลโครงงานที่ใช้งานอยู่ในระบบ ไม่สามารถเปิดใช้งานเอกสาร Collabora ได้');
            }
        }

        $docInfo = $this->resolveDocumentInfo($request, $id);

        // [บล็อก: ตรวจสอบสถานะโครงงาน หากถูกยกเลิก (cancel) ห้ามเข้าใช้งานระบบพิมพ์เอกสาร]
        // ก่อนหน้า: ผู้ใช้พยายามเปิดเข้าหน้า Editor
        // ทำงาน: ตรวจสอบสถานะ status_project ของกลุ่ม
        // ถัดไป: ส่งกลับหน้า Dashboard หากโครงงานถูกยกเลิกตามข้อกำหนดความปลอดภัย
        if (!empty($docInfo['project_id'])) {
            $projRecord = DB::table('projects')->where('id', $docInfo['project_id'])->first();
            if ($projRecord && $projRecord->status_project === 'cancel') {
                return redirect('/student')
                    ->with('result', 'false')
                    ->with('message', 'โครงงานนี้ถูกยกเลิกแล้ว ไม่สามารถเปิดพิมพ์หรือแก้ไขเอกสารในระบบได้');
            }
        }

        // ตรวจสอบและแปลงการจัดกระจายแบบไทย (thaiDistribute) เป็น Justified (both) เฉพาะเอกสารหลัก (ห้ามแก้ไฟล์ Snapshot)
        if (empty($docInfo['is_snapshot_version'])) {
            $this->convertThaiDistributedToJustified($docInfo['full_path']);
        }

        // ใช้ bin2hex เพื่อให้ docKey เป็นตัวอักษร 0-9a-f ล้วน และต่อท้ายด้วย wopi_epoch เมื่อมีการโคลนเอกสาร เพื่อบังคับ Collabora โหลดไฟล์ใหม่จากดิสก์แทนแคชเดิม
        $wopiEpoch = (int)($docInfo['wopi_epoch'] ?? 1);
        $docKey = bin2hex($docInfo['relative_path']) . ($wopiEpoch > 1 ? '_' . $wopiEpoch : '');

        // [บล็อก 1: ระบุตัวตนของนักศึกษาที่เปิดเอกสาร]
        // ก่อนหน้า: ผู้ใช้ล็อกอินผ่านเซสชันของระบบเรียบร้อย
        // ทำงาน: ดึงรหัส ชื่อ และรูปโปรไฟล์ เพื่อเตรียมส่งต่อไปยัง Collabora
        // ถัดไป: นำข้อมูลไปสร้างเป็น Stateless Access Token
        $currentUserId = (string) (session('student_id') ?? session('id') ?? (auth()->check() ? auth()->id() : 'std_' . uniqid()));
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
        $activeSubmissionMemberIds = [];
        // • ถ้ามี project_id: ให้ไปดึงรายชื่อเพื่อนร่วมกลุ่มโครงงานนี้ พร้อมชื่อจริง รูปโปรไฟล์ และสถานะสมาชิกสำหรับนับสิทธิ์ส่งตรวจ
        if (!empty($docInfo['project_id'])) {
            $rawMembers = DB::table('project_members')
                ->where('project_members.project_id', $docInfo['project_id'])
                ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                ->select('project_members.student_id', 'student.name', 'student.profile_picture', 'student.status_student', 'student.status as account_status')
                ->get();

            foreach ($rawMembers as $m) {
                $pic = $m->profile_picture ?? '';
                // • ถ้าเพื่อนมีรูปโปรไฟล์: ปรับ Path ให้ชี้ไปยังโฟลเดอร์ profile_image/student/
                if ($pic) {
                    if (!str_contains($pic, 'student')) {
                        $pic = str_replace('profile_image/', 'profile_image/student/', $pic);
                    }
                }
                $isInactiveMember = (($m->account_status !== null && (string) $m->account_status !== '1')
                    || (($m->status_student ?? 'doing') === 'missing'));
                if (!$isInactiveMember) {
                    $activeSubmissionMemberIds[] = (string) $m->student_id;
                }
                $projectMembers[(string) $m->student_id] = [
                    'student_id' => (string) $m->student_id,
                    'name' => $m->name ?? $m->student_id,
                    'avatar' => $pic ? asset($pic) : '',
                    'status_student' => $m->status_student ?? 'doing',
                    'is_inactive_for_submission' => $isInactiveMember,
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

        $wopiHost = config('collabora.wopi_host');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = config('collabora.url');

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
            ($docInfo['status'] ?? '') === 'approved' ||
            ($docInfo['status'] ?? '') === 'passed_50_approved' ||
            ($lastHistStatus === 'passed_50_approved' && !empty($docInfo['submitted_at']))
        ));

        if ($needsResetFor100 && !empty($docInfo['document_id'])) {
            DB::table('documents')->where('id', $docInfo['document_id'])->update([
                'status' => 'draft',
                'submission_approvals' => '[]',
                'teacher_approvals' => '[]',
                'revision_requests' => '[]',
                'submitted_at' => null,
                'updated_at' => now(),
            ]);
            $docInfo['status'] = 'draft';
            $docInfo['submitted_at'] = null;
            $docInfo['submission_approvals'] = '[]';
            $docInfo['teacher_approvals'] = '[]';
        }

        // • ทำงานก่อน: ทราบสถานะของเอกสาร ($docInfo['status']) และขั้นตอนโครงงาน ($projectStatus)
        // • ทำงาน: ล็อคเอกสารเป็นโหมดดูอย่างเดียว หากส่งตรวจแล้ว หรือผ่านการสอบ 100%/เผยแพร่แล้ว (success_approved / publish)
        // • ถัดไป: ส่งสถานะ $isFullySubmitted ไปสร้าง Action URL สำหรับ Collabora
        $isFullySubmitted = in_array($docInfo['status'] ?? '', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish']) ||
            in_array($projectStatus, ['publish', 'success', 'completed']);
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

        $eligibleSubmissionMemberIds = count($activeSubmissionMemberIds) > 0 ? $activeSubmissionMemberIds : array_keys($projectMembers);
        $totalMembers = count($eligibleSubmissionMemberIds);
        $approvedStudentIds = [];
        $approvalsMap = [];
        // [บล็อก 2.6: แยกแยะข้อมูลการยินยอมระหว่างรูปแบบ List เก่า กับ Key-Value ใหม่]
        // • ก่อนหน้า: มี $rawApprovals จาก json_decode('submission_approvals')
        // • ทำงาน: แยกแยะรหัสนักศึกษา (Student ID) และเวลาที่กดยืนยัน (Timestamp) โดยตัดสมาชิกที่พ้นสภาพ/ถูกระงับสิทธิ์ออกจากการนับโควตา
        // • ถัดไป: ส่ง $approvedStudentIds และ $approvalsMap ไปให้ Blade แสดง badge สีเขียว/เหลือง
        if (array_is_list($rawApprovals)) {
            foreach ($rawApprovals as $v) {
                $sid = (string) $v;
                if (!str_contains($sid, ':') && in_array($sid, $eligibleSubmissionMemberIds, true)) {
                    $approvedStudentIds[] = $sid;
                    $approvalsMap[$sid] = null;
                }
            }
        } else {
            foreach ($rawApprovals as $k => $v) {
                $sid = (string) $k;
                if (str_contains($sid, ':') || !in_array($sid, $eligibleSubmissionMemberIds, true)) {
                    continue;
                }
                $approvedStudentIds[] = $sid;
                $approvalsMap[$sid] = is_string($v) ? $v : null;
            }
        }

        $approvedCount = count($approvedStudentIds);
        $hasCurrentApproved = in_array((string) $currentUserId, $approvedStudentIds);
        $isFullySubmitted = in_array($docInfo['status'] ?? '', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish'])
            || in_array($projectStatus, ['publish', 'success', 'completed'])
            || ($approvedCount >= $totalMembers && $totalMembers > 0);
        $docRecordForRecall = !empty($docInfo['document_id'])
            ? DB::table('documents')->where('id', $docInfo['document_id'])->first()
            : null;
        $recallState = $this->buildRecallState($docRecordForRecall, $projectStatus);
        $canRecall = $recallState['can_recall'];
        $recallBlockedReason = $recallState['reason'];
        $hasPriorTeacherApprovals = !empty($recallState['approved_teachers']);
        $priorApprovedTeacherNames = $recallState['approved_teachers'];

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
        $isReturnedByOfficer = false;
        if (!empty($docInfo['document_id'])) {
            $hasRevisionHistory = ((int) ($docInfo['current_version'] ?? 1) > 1) ||
                (!empty($docInfo['revision_requests']) && $docInfo['revision_requests'] !== '[]' && $docInfo['revision_requests'] !== '{}') ||
                (!empty($docInfo['version_history']) && $docInfo['version_history'] !== '[]') ||
                (DB::table('document_versions')->where('document_id', $docInfo['document_id'])->exists());
            $rawRevEditor = !empty($docInfo['revision_requests']) ? json_decode($docInfo['revision_requests'], true) : [];
            $isReturnedByOfficer = is_array($rawRevEditor) && !empty($rawRevEditor['officer']) && empty($rawRevEditor['officer']['resolved']);
        }

        $data = [
            'content' => 'student/page_collabora',
            'active_menu' => 'page_collabora',
            'actionUrl' => $actionUrl,
            'accessToken' => $accessToken,
            'accessTokenTtl' => 0,
            'docInfo' => $docInfo,
            'doc' => ['filename' => $docInfo['file_name']],
            'project' => $project,
            'projectStatus' => $projectStatus,
            'projectMembers' => $projectMembers,
            'currentUser' => [
                'id' => $currentUserId,
                'name' => $currentUserName,
                'avatar' => $currentUserPic ? asset($currentUserPic) : '',
            ],
            'approvalsMap' => $approvalsMap,
            'approvedStudentIds' => $approvedStudentIds,
            'approvedCount' => $approvedCount,
            'totalMembers' => $totalMembers,
            'hasCurrentApproved' => $hasCurrentApproved,
            'isFullySubmitted' => $isFullySubmitted,
            'hasRevisionHistory' => $hasRevisionHistory,
            'isReturnedByOfficer' => $isReturnedByOfficer,
            'canRecall' => $canRecall,
            'recallBlockedReason' => $recallBlockedReason,
            'hasPriorTeacherApprovals' => $hasPriorTeacherApprovals,
            'priorApprovedTeacherNames' => $priorApprovedTeacherNames,
            'hasImageWarnings' => $hasImageWarnings,
            'imageWarnings' => $imageWarnings,
            'isSnapshotVersion' => !empty($docInfo['is_snapshot_version']),
            'viewVersion' => $docInfo['view_version'] ?? null,
            'currentVersion' => $docInfo['current_version'] ?? 1,
        ];

        return view('student/index', $data);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 3: WOPI Protocol - ส่งข้อมูลรายละเอียดไฟล์ (CheckFileInfo)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: Collabora Iframe โหลดขึ้นมา แล้วส่ง HTTP GET มาถามสถานะไฟล์
     * | • ทำงานต่อ: Collabora จะเรียก getFile() ถัดไปเพื่อดาวน์โหลดเนื้อหาไฟล์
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
        $userId = (string) (session('student_id') ?? '1');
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
                    $userId = (string) ($decoded['u'] ?? $userId);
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
                    $userId = (string) ($decoded['u'] ?? $userId);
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
        } elseif (config('app.url')) {
            $hostOrigin = rtrim(config('app.url'), '/');
        }

        // [บล็อก 4.1: กำหนดสิทธิ์การเปิดเอกสาร (เปิดแก้ไขได้สำหรับอาจารย์/เจ้าหน้าที่/แอดมิน)]
        // • ก่อนหน้า: ได้ข้อมูลตัวตนและสถานะเอกสาร $docInfo
        // • ทำงาน: หากเป็นไฟล์ Snapshot ประวัติเวอร์ชันย้อนหลัง จะล็อคเป็นโหมดดูอย่างเดียวเสมอ
        //   หากเป็นนักศึกษา จะล็อคเมื่อเอกสารอยู่ในสถานะส่งตรวจ (submitted/forwarded_to_officer/approved)
        //   หากเป็นอาจารย์/เจ้าหน้าที่/แอดมิน ($isTeacher = true) สามารถเข้าตรวจและแก้ไขเนื้อหาได้ตามปกติ
        // • ถัดไป: ส่ง WOPI CheckFileInfo JSON ควบคุมการทำงานของ Collabora Online
        $isSnapshot = !empty($docInfo['is_snapshot_version']) || str_contains($fullPath, 'versions');
        $isStudentLocked = !$isTeacher && (
            in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish']) ||
            in_array($projectStatus ?? '', ['publish', 'success', 'completed'])
        );
        $isReadOnly = $isSnapshot || $isStudentLocked;

        // [บล็อก 4.2: จำกัดความยาว BaseFileName ที่ส่งให้ Collabora เพื่อไม่ให้ชนลิมิต 255 ไบต์ใน Docker]
        // • ก่อนหน้า: ได้ชื่อไฟล์ $docInfo['file_name'] และสิทธิ์การเปิดเอกสาร
        // • ทำงาน: หากเป็นแม่แบบหลักให้ใช้ชื่อเวอร์ชันที่ใช้งานอยู่ และหาก BaseFileName ยาวเกิน 210 ไบต์
        //   ให้ตัดเฉพาะข้อความที่ส่งให้ Collabora (ไม่เปลี่ยนชื่อไฟล์จริงบนดิสก์) เพื่อกัน error .uploading
        // • ถัดไป: ใส่ค่า BaseFileName ลงใน JSON ตอบกลับ CheckFileInfo
        $baseFileName = $docInfo['file_name'];
        $normCheckPath = str_replace('\\', '/', $fullPath);
        if (str_contains($normCheckPath, 'document/template/testtemplate.odt') || str_contains($normCheckPath, 'document/template/testtemplate.docx')) {
            $activeTemplateFileName = \App\Models\admin\TemplateVersionModel::where('is_active', true)->value('file_name');
            if (!empty($activeTemplateFileName)) {
                $baseFileName = $activeTemplateFileName;
            }
        }
        if (strlen($baseFileName) > 210) {
            $ext = pathinfo($baseFileName, PATHINFO_EXTENSION);
            $nameOnly = pathinfo($baseFileName, PATHINFO_FILENAME);
            $baseFileName = rtrim(mb_strcut($nameOnly, 0, 195, 'UTF-8')) . '...' . ($ext !== '' ? ".{$ext}" : '');
        }

        $responsePayload = [
            'BaseFileName' => $baseFileName,
            'Size' => file_exists($fullPath) ? filesize($fullPath) : 0,
            'Version' => (string) (file_exists($fullPath) ? filemtime($fullPath) : time()),
            'OwnerId' => 'admin',
            'UserId' => $userId,
            'UserFriendlyName' => $userName,
            'UserCanWrite' => !$isReadOnly,
            'ReadOnly' => $isReadOnly,
            'UserCanNotWriteRelative' => $isReadOnly,
            'SupportsUpdate' => !$isReadOnly,
            'SupportsLocks' => !$isReadOnly,
            'SupportsGetLock' => true,
            'IsUserRestricted' => $isReadOnly,
            'DisableCopy' => false,
            'DisablePrint' => false,
            'DisableExport' => false,
            'HideSaveOption' => $isReadOnly,
            'ViewModeExtensions' => 'none',
            'viewModeExtensions' => 'none',
            'PostMessageOrigin' => $hostOrigin,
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
            'mail' => $userName,
        ];

        return response()->json($responsePayload);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 4: WOPI Protocol - ส่งเนื้อหาไฟล์ DOCX ให้ Collabora เรนเดอร์
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: Collabora ได้รับผลลัพธ์จาก checkFileInfo() แล้ว
     * | • ทำงานต่อ: Collabora นำไฟล์ DOCX ไปเปิดแสดงผลบน Canvas ใน Iframe
     */
    public function getFile(Request $request, $id = null)
    {
        $docInfo = $this->resolveDocumentInfo($request, $id);
        $fullPath = $docInfo['full_path'];

        if (!file_exists($fullPath)) {
            abort(404, 'File not found');
        }

        $mimeType = (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) === 'odt')
            ? 'application/vnd.oasis.opendocument.text'
            : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        return response()->file(
            $fullPath,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . $docInfo['file_name'] . '"',
            ]
        );
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 5: WOPI Protocol - รับไบต์ไฟล์ที่บันทึกกลับมาจาก Collabora (PutFile)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษาพิมพ์งาน หรือกดปุ่ม "บันทึกเอกสาร" ในหน้าเว็บ
     * | • ทำงานต่อ: Collabora ส่งสตรีมไฟล์ DOCX ใหม่มาเขียนทับ แล้วตอบกลับ 200 OK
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
            Log::warning('Collabora putFile rejected: Snapshot version is read-only');
            return response()->json(['error' => 'Snapshot version is read-only'], 403);
        }

        // [บล็อก 5.0.1: ป้องกันไม่ให้ Collabora Auto-Save / Exit-Save ทับไฟล์แม่แบบหลัก (testtemplate.docx)]
        // • ทำงานก่อนหน้า: Collabora Online ส่งคำขอ PutFile เข้ามาที่ระบบ WOPI
        // • กำลังทำงาน: ตรวจเช็กว่าเป็นไฟล์แม่แบบหลักของแอดมินหรือไม่ และเช็ก Header X-COOL/LOOL-WOPI-IsAutosave / IsExitSave
        //   หากเป็นการบันทึกอัตโนมัติในเบื้องหลัง (Auto-Save) หรือตอนปิดแท็บ (Exit-Save) ให้ข้ามการเขียนไฟล์ทันที
        //   เพื่อให้บันทึกได้เฉพาะตอนที่แอดมินตั้งใจกดปุ่ม "บันทึกเอกสาร" / "บันทึกเวอร์ชันใหม่" / Ctrl+S เองเท่านั้น
        // • ทำงานต่อ: ส่งคืน ItemVersion ของไฟล์เดิมบนดิสก์ (ไม่เขียนทับ)
        $normalizedFullPath = str_replace('\\', '/', $fullPath);
        $isMasterTemplate = str_ends_with($normalizedFullPath, '/document/template/testtemplate.odt')
            || str_contains($normalizedFullPath, 'document/template/testtemplate.odt')
            || str_ends_with($normalizedFullPath, '/document/template/testtemplate.docx')
            || str_contains($normalizedFullPath, 'document/template/testtemplate.docx');

        if ($isMasterTemplate) {
            $isAutosave = strtolower((string) ($request->header('X-COOL-WOPI-IsAutosave') ?? $request->header('X-LOOL-WOPI-IsAutosave') ?? '')) === 'true';
            $isExitSave = strtolower((string) ($request->header('X-COOL-WOPI-IsExitSave') ?? $request->header('X-LOOL-WOPI-IsExitSave') ?? '')) === 'true';

            if ($isAutosave || $isExitSave) {
                Log::info("Collabora auto-save/exit-save skipped on master template (manual save only): {$fullPath}");
                return response()->json([
                    'ItemVersion' => (string) (file_exists($fullPath) ? filemtime($fullPath) : time()),
                ], 200);
            }
        }

        // สำหรับนักศึกษา: ห้ามบันทึกหากเอกสารอยู่ระหว่างส่งตรวจแล้ว
        if (!$isTeacherOrStaff && in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved'])) {
            Log::warning("Collabora putFile rejected: Document is locked for students ({$docInfo['status']})");
            return response()->json(['error' => 'Document is locked in view-only mode for students'], 403);
        }

        $content = $request->getContent();
        // • ถ้าได้รับไบต์เนื้อหาไฟล์จาก Collabora จริง (ไม่ว่างเปล่าและขนาดมากกว่า 0 ไบต์):
        //   ให้เขียนข้อมูลไบต์ทับลงไฟล์ .docx จริงบนดิสก์
        if ($content !== false && strlen($content) > 0) {
            file_put_contents($fullPath, $content, LOCK_EX);
            Log::info("Collabora document saved successfully at: {$fullPath} (size: " . strlen($content) . ' bytes)');

            // [บล็อก 5.1: ย่อความละเอียดและบีบอัดรูปภาพอัตโนมัติ (Full HD 1920px) และอัปเดตเวลาแก้ไขเอกสาร]
            // ก่อนหน้า: บันทึกไบต์ไฟล์เอกสาร (.odt/.docx) ลงดิสก์สำเร็จ
            // ทำงาน: เรียก compressDocumentImages() เพื่อย่อรูปที่ใหญ่เกิน 1920px ให้ได้ความคมชัด ~330 DPI บน A4
            // ถัดไป: อัปเดต updated_at ในตาราง documents และส่ง HTTP 200 ItemVersion กลับไปยัง Collabora
            try {
                $compressResult = $this->compressDocumentImages($fullPath);
                if (($compressResult['compressed'] ?? 0) > 0) {
                    $savedKb = round(($compressResult['saved_bytes'] ?? 0) / 1024, 1);
                    Log::info("Collabora compressDocumentImages: Compressed {$compressResult['compressed']} image(s), saved {$savedKb} KB in " . basename($fullPath));
                }
            } catch (\Throwable $e) {
                Log::warning('Collabora compressDocumentImages error: ' . $e->getMessage());
            }

            if (!empty($docInfo['project_id'])) {
                DB::table('documents')
                    ->where('project_id', $docInfo['project_id'])
                    ->update(['updated_at' => now()]);
            }
        }

        return response()->json([
            'ItemVersion' => (string) filemtime($fullPath),
        ], 200);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 6: WOPI Protocol - จัดการ Lock เอกสาร (Lock / Unlock / Refresh / GetLock)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: Collabora ได้รับ checkFileInfo() แล้วจะส่งคำขอมาเพื่อทำการ Lock ไฟล์ก่อนเปิดให้แก้ไข
     * | • ทำงานต่อ: Collabora ตรวจพบว่าคำขอ Lock ผ่าน (200 OK) และจะอนุญาตให้เข้าสู่โหมด Edit เต็มรูปแบบ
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
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 7: ตรวจสอบแจ้งเตือนรูปภาพขนาดใหญ่สำหรับหน้า Collabora (Check Warning)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: หน้าเว็บ Collabora เซฟไฟล์เสร็จ แล้วยิง AJAX มาถามหาสถานะรูป
     * | • ทำงาน: สแกนตรวจขนาดรูปภาพจากไฟล์ DOCX ล่าสุดโดยตรงแบบ Real-time (ไม่ใช้ Cache)
     * | • ทำงานต่อ: ส่ง JSON ตอบกลับไปแสดงกล่องแจ้งเตือนสีส้มบนหน้าเว็บทันที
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
     * |--------------------------------------------------------------------------
     * | ฟังก์ชันเสริม: ย่อความละเอียดและบีบอัดรูปภาพอัตโนมัติในไฟล์ .odt (Pictures/) และ .docx (word/media/)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: ฟังก์ชัน putFile() บันทึกไฟล์เอกสารลงดิสก์เสร็จ
     * | • ทำงาน: เปิด ZIP ตรวจรูป jpg/jpeg/png ที่กว้างหรือสูงเกิน 1920px (หรือไฟล์ใหญ่เกิน 600KB)
     * |          แล้วย่อขนาดตามสัดส่วนด้วย PHP GD โดยคงชื่อไฟล์และนามสกุลเดิมไว้ใน ZIP เพื่อไม่ให้ XML เพี้ยน
     * | • ทำงานต่อ: เขียนทับเฉพาะรูปที่ขนาดเล็กลงจริง แล้วบันทึกไฟล์เอกสารกลับลงดิสก์
     */
    private function compressDocumentImages(string $filePath): array
    {
        if (!file_exists($filePath) || !extension_loaded('gd') || !class_exists(\ZipArchive::class)) {
            return ['compressed' => 0, 'saved_bytes' => 0];
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['compressed' => 0, 'saved_bytes' => 0];
        }

        $updates = [];
        $savedBytes = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat || empty($stat['name']) || str_ends_with($stat['name'], '/')) {
                continue;
            }

            $entryName = $stat['name'];
            $isMediaEntry = str_starts_with($entryName, 'Pictures/') || str_starts_with($entryName, 'word/media/');
            if (!$isMediaEntry) {
                continue;
            }

            $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                continue;
            }

            // ข้ามรูปขนาดเล็ก (< 300 KB) เพื่อความเร็วและไม่บีบซ้ำ
            if (($stat['size'] ?? 0) < self::IMAGE_COMPRESS_MIN_BYTES) {
                continue;
            }

            $raw = $zip->getFromIndex($i);
            if ($raw === false || $raw === '') {
                continue;
            }

            $imgInfo = @getimagesizefromstring($raw);
            if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
                continue;
            }

            $origW = (int) $imgInfo[0];
            $origH = (int) $imgInfo[1];
            $mime = $imgInfo['mime'] ?? '';
            $needsResize = ($origW > self::MAX_IMAGE_DIMENSION || $origH > self::MAX_IMAGE_DIMENSION);

            $origLen = strlen($raw);

            // ข้ามรูปที่ขนาดไม่เกิน Full HD และไฟล์ไม่เกิน 1.5 MB เพื่อป้องกันการบีบซ้ำทุกครั้งที่เซฟ
            if (!$needsResize && $origLen <= 1500 * 1024) {
                unset($raw);
                continue;
            }

            // ป้องกัน PHP GD Fatal Error (RAM เต็ม) หากพบภาพขนาดใหญ่เกิน 25 ล้านพิกเซล
            if (($origW * $origH) > self::MAX_IMAGE_PIXELS) {
                unset($raw);
                continue;
            }

            $srcImg = @imagecreatefromstring($raw);
            unset($raw);
            if ($srcImg === false) {
                continue;
            }

            $isPng = ($ext === 'png' || $mime === 'image/png');

            if ($needsResize) {
                $scale = self::MAX_IMAGE_DIMENSION / max($origW, $origH);
                $newW = max(1, (int) round($origW * $scale));
                $newH = max(1, (int) round($origH * $scale));

                $dstImg = imagecreatetruecolor($newW, $newH);
                if ($dstImg === false) {
                    unset($srcImg);
                    continue;
                }

                if ($isPng) {
                    imagealphablending($dstImg, false);
                    imagesavealpha($dstImg, true);
                    $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
                    imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);
                }

                imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                unset($srcImg);
                $targetImg = $dstImg;
            } else {
                $targetImg = $srcImg;
                if ($isPng) {
                    imagealphablending($targetImg, false);
                    imagesavealpha($targetImg, true);
                }
            }

            ob_start();
            if ($isPng) {
                imagepng($targetImg, null, self::IMAGE_PNG_COMPRESSION);
            } else {
                imagejpeg($targetImg, null, self::IMAGE_JPEG_QUALITY);
            }
            $newBytes = ob_get_clean();
            unset($targetImg);

            // เขียนทับเฉพาะกรณีขนาดไฟล์เล็กลงจริงเท่านั้น
            if ($newBytes !== false && strlen($newBytes) > 0 && strlen($newBytes) < $origLen) {
                $updates[$entryName] = $newBytes;
                $savedBytes += ($origLen - strlen($newBytes));
            }
        }

        if (!empty($updates)) {
            foreach ($updates as $entryName => $newBytes) {
                $zip->addFromString($entryName, $newBytes);
            }
        }

        $zip->close();

        return [
            'compressed' => count($updates),
            'saved_bytes' => $savedBytes,
        ];
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชันเสริม: ตรวจสอบการแจ้งเตือนรูปภาพ (ปิดการใช้งานแล้ว)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: เรียกจาก editor(), checkWarning() หรือ submitProject()
     * | • ทำงาน: คืนค่าอาร์เรย์ว่างเสมอ เพราะระบบเปลี่ยนมาใช้การย่อความละเอียดอัตโนมัติใน putFile() แล้ว
     * | • ทำงานต่อ: ไม่แสดงแถบเตือน 5MB และไม่บล็อกการส่งเล่มตรวจ
     */
    private function checkImages(string $filePath): array
    {
        return [];
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชันเสริม: สร้าง URL เปิดเอกสารสำหรับ Collabora Online (Instant Action URL)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: ฟังก์ชัน editor() เตรียมส่ง URL ไปแสดงผลใน Iframe
     * | • ทำงานต่อ: หน้าเว็บเบราว์เซอร์นำ URL ไปโหลด Iframe ได้ทันทีโดยไม่ต้องรอ HTTP Discovery หน่วงเวลา 2 วินาที
     */
    private function getCollaboraActionUrl(string $collaboraUrl, string $wopiSrc, string $accessToken, bool $isReadOnly = false): string
    {
        // ใช้ Direct Endpoint (/browser/dist/cool.html) เพื่อให้เปิดเอกสารได้รวดเร็วทันทีแบบ Realtime
        // หากส่งตรวจแล้ว ($isReadOnly = true) จะส่ง permission=readonly เพื่อล็อคเอกสารเป็นโหมดดูอย่างเดียว
        $permission = $isReadOnly ? 'readonly' : 'edit';
        return "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$permission}&lang=th-TH";
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชันเสริม: บริการฟอนต์ภาษาไทย (TH Sarabun New)
     * |--------------------------------------------------------------------------
     */
    public function fontsJson()
    {
        $wopiHost = config('collabora.wopi_host');
        $fontNames = [
            'THSarabunNew.ttf',
            'THSarabunNew Bold.ttf',
            'THSarabunNew Italic.ttf',
            'THSarabunNew BoldItalic.ttf',
        ];

        $fonts = [];
        foreach ($fontNames as $font) {
            $fonts[] = [
                'uri' => "{$wopiHost}/collabora/fonts/" . rawurlencode($font),
                'stamp' => '1.0',
            ];
        }

        return response()->json([
            'kind' => 'fontconfiguration',
            'server' => 'Laravel Custom Fonts',
            'fonts' => $fonts,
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
            'Content-Type' => 'font/ttf',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /*
     * |--------------------------------------------------------------------------
     * | บริการภาพ Avatar ประจำตัวผู้ใช้สำหรับ Collabora Online
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: Collabora Iframe หรือ Docker ร้องขอรูปโปรไฟล์ของผู้เปิดเอกสาร (/collabora/avatar/{id})
     * | • ทำงาน: ค้นหารูปโปรไฟล์จากตาราง student (นักศึกษา) หรือ admins (อาจารย์/เจ้าหน้าที่)
     * | • ทำงานต่อ: ส่งคืนไฟล์รูปภาพจริง (JPG/PNG) หรือ SVG ตัวอักษรย่อหากยังไม่มีรูป
     */
    public function serveAvatar($id)
    {
        $pic = null;
        $name = 'ผู้ใช้งาน';

        // 1. กรณีเป็นอาจารย์ เจ้าหน้าที่ หรือผู้ดูแลระบบ (รหัสขึ้นต้นด้วย tch_)
        if (str_starts_with((string) $id, 'tch_')) {
            $adminId = substr((string) $id, 4);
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
            $studentId = (string) $id;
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

            if (!$student && is_numeric($studentId) && (int) $studentId < 2147483647 && strlen($studentId) < 10) {
                $student = DB::table('student')->where('id', (int) $studentId)->first();
            }

            if ($student) {
                $pic = $student->profile_picture;
                $name = $student->name ?? 'นักศึกษา';
            } else {
                // เผื่อส่ง id ตัวเลขของอาจารย์/เจ้าหน้าที่/แอดมิน เข้ามาตรงๆ โดยไม่มี prefix
                if (is_numeric($id) && (int) $id < 2147483647 && strlen((string) $id) < 10) {
                    $admin = DB::table('admins')->where('id', (int) $id)->first();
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
                    'Content-Type' => $mime,
                    'Access-Control-Allow-Origin' => '*',
                    'Cache-Control' => 'no-cache, private, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                ]);
            }
        }

        // 4. กรณีไม่มีรูป หรือหาไฟล์ไม่พบ ให้สร้างเป็น Dynamic SVG Avatar ตามชื่อจริง
        $cleanName = preg_replace('/^((ศ|รศ|ผศ|ดร|อ|อาจารย์|นาย|นางสาว|นาง|ด\.ช\.|ด\.ญ\.)\.?\s*)+/u', '', $name);
        $initial = mb_substr(trim($cleanName), 0, 1) ?: mb_substr(trim($name), 0, 1) ?: 'อ';
        $colors = ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316'];
        $bgColor = $colors[abs(crc32((string) $id)) % count($colors)];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<circle cx="64" cy="64" r="64" fill="' . $bgColor . '"/>'
            . '<text x="50%" y="54%" font-family="-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif" font-weight="bold" font-size="56" fill="#ffffff" text-anchor="middle" dominant-baseline="middle">' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '</text>'
            . '</svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'no-cache, private, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 11: ตรวจจับและแปลงการจัดย่อหน้า "กระจายแบบไทย" -> "เต็มแนว (Justified)"
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: เปิดไฟล์เอกสารใน Collabora Online
     * | • ทำงาน: สแกน OpenXML ใน DOCX แทนที่ w:val="thaiDistribute" เป็น w:val="both"
     * | • ทำงานต่อ: Collabora สามารถเรนเดอร์และจัดหน้าข้อความแบบเต็มบรรทัดได้ถูกต้อง
     */
    public function convertThaiDistributedToJustified(string $docxPath): bool
    {
        if (strtolower(pathinfo($docxPath, PATHINFO_EXTENSION)) !== 'docx') {
            return false;
        }
        if (!file_exists($docxPath)) {
            return false;
        }

        // ป้องกันไม่ให้แตะต้องหรือแก้ไขไฟล์แม่แบบ testtemplate บนดิสก์โดยเด็ดขาด
        $normPath = str_replace('\\', '/', $docxPath);
        if (
            $normPath === str_replace('\\', '/', public_path('document/template/testtemplate.docx')) ||
            $normPath === str_replace('\\', '/', public_path('document/template/testtemplate.odt'))
        ) {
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
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 10: ส่งออกดาวน์โหลดเป็น Microsoft Word (.docx) พร้อมแปลงกลับเป็นไทย
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษาหรืออาจารย์คลิกปุ่มดาวน์โหลดไฟล์ Word บน Header Bar หรือประวัติเวอร์ชัน
     * | • ทำงาน: หากระบุ query ?version=... ให้ดาวน์โหลดไฟล์ snapshot ของเวอร์ชันนั้น ถ้าไม่ระบุให้โหลดเวอร์ชันล่าสุด
     * | • ทำงานต่อ: ส่ง Response Download ไฟล์ .docx ให้ผู้ใช้แล้วลบไฟล์ Temp ทิ้ง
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
        // • ถ้าต้นฉบับเป็น .odt -> ส่งแปลงเป็น .docx ผ่าน Collabora Internal API ก่อน แล้วค่อยแปลง Justified -> Thai Distributed
        // • ถ้าต้นฉบับเป็น .docx -> คัดลอกไฟล์ตรงๆ แล้วแปลง Justified -> Thai Distributed เหมือนเดิม
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }
        $tempPath = $tempDir . '/export_' . uniqid() . '.docx';
        $srcExt = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

        if ($srcExt === 'odt') {
            $convertedOk = false;
            try {
                $collaboraInternalUrl = config('collabora.internal_url');
                $convResp = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->timeout(60)
                    ->attach('data', file_get_contents($targetPath), basename($targetPath))
                    ->post("{$collaboraInternalUrl}/cool/convert-to/docx");

                if ($convResp->successful() && strlen($convResp->body()) > 0) {
                    file_put_contents($tempPath, $convResp->body());
                    $convertedOk = true;
                }
            } catch (\Throwable $e) {
                Log::warning('downloadWord ODT->DOCX conversion failed: ' . $e->getMessage());
            }

            if (!$convertedOk) {
                // Fallback: หากแปลงไม่ได้ ให้ดาวน์โหลดไฟล์ .odt ต้นฉบับแทน
                $fallbackName = ($docInfo['display_title'] ?: 'เอกสารโครงงาน') . $verSuffix . '.odt';
                return response()->download($targetPath, $fallbackName, [
                    'Content-Type' => 'application/vnd.oasis.opendocument.text',
                ]);
            }
        } else {
            copy($targetPath, $tempPath);
        }

        // [บล็อก 10.2: แปลง Justified (both) กลับเป็น กระจายแบบไทย (thaiDistribute)]
        $this->convertJustifiedToThaiDistributed($tempPath);

        $downloadFilename = ($docInfo['display_title'] ?: 'เอกสารโครงงาน') . $verSuffix . '.docx';

        return response()->download($tempPath, $downloadFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 12: แปลง Justified -> thaiDistribute และปรับ XML ภาษาไทยเต็มรูปแบบหลังแปลงจาก .odt
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: ฟังก์ชัน downloadWord() แปลง .odt -> .docx ผ่าน Collabora เสร็จแล้ว
     * | • ทำงาน: 1. แปลง w:val="both|distribute" -> w:val="thaiDistribute"
     * |          2. ล้างกฎช่องไฟภาษาจีน (zh-CN, kinsoku, autoSpaceDE, autoSpaceDN, overflowPunct) ที่ Collabora แถมมา
     * |          3. แทนที่ฟอนต์ Carlito / Noto Sans SC เป็น TH Sarabun New
     * |          4. ปิด autoHyphenation และเปิด enableOpenTypeFeatures ใน word/settings.xml
     * |          5. ใช้ DOMDocument เติมแท็กภาษาไทยมาตรฐาน Word (<w:cs/>, <w:lang w:bidi="th-TH"/>,
     * |             <w:szCs>, <w:rFonts w:cs="TH Sarabun New"/>, docDefaults และ themeFontLang)
     * | • ทำงานต่อ: ส่งไฟล์ .docx ที่สะอาดและจัดกระจายแบบไทยพร้อมเปิดใน Microsoft Word
     */
    public function convertJustifiedToThaiDistributed(string $docxPath): bool
    {
        if (strtolower(pathinfo($docxPath, PATHINFO_EXTENSION)) !== 'docx') {
            return false;
        }
        if (!file_exists($docxPath)) {
            return false;
        }

        // ป้องกันไม่ให้แตะต้องหรือแก้ไขไฟล์แม่แบบ testtemplate บนดิสก์โดยเด็ดขาด
        $normPath = str_replace('\\', '/', $docxPath);
        if (
            $normPath === str_replace('\\', '/', public_path('document/template/testtemplate.docx')) ||
            $normPath === str_replace('\\', '/', public_path('document/template/testtemplate.odt'))
        ) {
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
            if ($content === false) {
                continue;
            }

            $newContent = $content;

            // 1. แปลง Justified (both) -> กระจายแบบไทย (thaiDistribute)
            if (preg_match('/<w:jc\s+[^>]*w:val=["\']both["\'][^>]*\/?>/i', $newContent)) {
                $newContent = preg_replace(
                    '/(<w:jc\s+[^>]*w:val=["\'])both(["\'][^>]*\/?>)/i',
                    '${1}thaiDistribute${2}',
                    $newContent
                ) ?? $newContent;
            }

            // 2. ปรับแท็กภาษาให้ตรงมาตรฐาน Word ภาษาไทย (Latin/EastAsia=en-US, Complex/Thai=th-TH) และล้างกฎช่องไฟภาษาจีน
            $newContent = preg_replace_callback(
                '/<w:lang\b[^>]*\/?>/i',
                function () {
                    return '<w:lang w:val="en-US" w:eastAsia="en-US" w:bidi="th-TH"/>';
                },
                $newContent
            ) ?? $newContent;
            $newContent = preg_replace('/<w:(?:kinsoku|autoSpaceDE|autoSpaceDN|overflowPunct)\b[^>]*\/?>/i', '', $newContent) ?? $newContent;

            // 3. แทนที่ฟอนต์เริ่มต้น Carlito / Noto Sans SC ที่หลุดมา ให้เป็น TH Sarabun New
            $newContent = preg_replace_callback(
                '/<w:rFonts\b[^>]*\/?>/i',
                function ($matches) {
                    return str_ireplace(
                        ['"Carlito"', "'Carlito'", '"Noto Sans SC Regular"', "'Noto Sans SC Regular'", '"Noto Sans SC"', "'Noto Sans SC'"],
                        ['"TH Sarabun New"', "'TH Sarabun New'", '"TH Sarabun New"', "'TH Sarabun New'", '"TH Sarabun New"', "'TH Sarabun New'"],
                        $matches[0]
                    );
                },
                $newContent
            ) ?? $newContent;

            if ($newContent !== $content) {
                $zip->addFromString($xmlFile, $newContent);
                $modified = true;
            }
        }

        // 4. ปิด autoHyphenation และเปิด enableOpenTypeFeatures ใน word/settings.xml เพื่อไม่ให้สระ/วรรณยุกต์ไทยแยกตัวใน Word
        $settingsXml = $zip->getFromName('word/settings.xml');
        if ($settingsXml !== false) {
            $newSettings = preg_replace('/<w:(?:autoHyphenation|hyphenationZone)\b[^>]*\/?>/i', '', $settingsXml) ?? $settingsXml;
            if (stripos($newSettings, 'enableOpenTypeFeatures') === false) {
                $openTypeTag = '<w:compatSetting w:name="enableOpenTypeFeatures" w:uri="http://schemas.microsoft.com/office/word" w:val="1"/>';
                if (stripos($newSettings, '</w:compat>') !== false) {
                    $newSettings = str_ireplace('</w:compat>', $openTypeTag . '</w:compat>', $newSettings);
                } elseif (stripos($newSettings, '</w:settings>') !== false) {
                    $newSettings = str_ireplace('</w:settings>', '<w:compat>' . $openTypeTag . '</w:compat></w:settings>', $newSettings);
                }
            }
            if ($newSettings !== $settingsXml) {
                $zip->addFromString('word/settings.xml', $newSettings);
                $modified = true;
            }
        }

        $zip->close();

        // 5. ใช้ DOMDocument ปรับโครงสร้าง XML ภาษาไทยเต็มรูปแบบ (ย้ายมาจาก TestCollaboracontroller::normalizeDocxForWordThai)
        if (class_exists(\DOMDocument::class) && $zip->open($docxPath) === true) {
            $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
            $domTargets = ['word/document.xml', 'word/styles.xml'];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('/^word\/(header|footer)\d+\.xml$/i', $name)) {
                    $domTargets[] = $name;
                }
            }

            foreach (array_unique($domTargets) as $entryName) {
                $raw = $zip->getFromName($entryName);
                if ($raw === false) {
                    continue;
                }

                $dom = new \DOMDocument();
                $dom->preserveWhiteSpace = true;
                if (!@$dom->loadXML($raw)) {
                    continue;
                }

                $xp = new \DOMXPath($dom);
                $xp->registerNamespace('w', $wNs);
                $fileChanged = false;

                // 5.1 บังคับ w:jc="both" หรือ "distribute" -> "thaiDistribute"
                foreach ($xp->query('//w:pPr/w:jc') as $jc) {
                    /** @var \DOMElement $jc */
                    $val = strtolower($jc->getAttributeNS($wNs, 'val') ?: $jc->getAttribute('w:val'));
                    if ($val === 'both' || $val === 'distribute') {
                        $jc->setAttributeNS($wNs, 'w:val', 'thaiDistribute');
                        $fileChanged = true;
                    }
                }

                // 5.2 ลบแท็กช่องไฟ CJK ที่ทำให้ Word ตัด/ถ่างบรรทัดไทยผิดรูป
                foreach ($xp->query('//w:pPr/w:kinsoku | //w:pPr/w:autoSpaceDE | //w:pPr/w:autoSpaceDN | //w:pPr/w:overflowPunct') as $badTag) {
                    $badTag->parentNode?->removeChild($badTag);
                    $fileChanged = true;
                }

                // 5.3 ใน styles.xml: ตั้ง docDefaults/rPrDefault/rPr/lang เป็น bidi="th-TH"
                if ($entryName === 'word/styles.xml') {
                    $defaultRpr = $xp->query('//w:docDefaults/w:rPrDefault/w:rPr')->item(0);
                    if ($defaultRpr instanceof \DOMElement) {
                        $langNode = $xp->query('w:lang', $defaultRpr)->item(0);
                        if (!$langNode instanceof \DOMElement) {
                            $langNode = $dom->createElementNS($wNs, 'w:lang');
                            $defaultRpr->appendChild($langNode);
                        }
                        $langNode->setAttributeNS($wNs, 'w:val', 'en-US');
                        $langNode->setAttributeNS($wNs, 'w:eastAsia', 'en-US');
                        $langNode->setAttributeNS($wNs, 'w:bidi', 'th-TH');
                        $fileChanged = true;
                    }
                } else {
                    // 5.4 ใน document/header/footer: เติม w:cs, w:lang(bidi=th-TH), w:szCs, w:rFonts(cs) ให้ทุกรันที่มีภาษาไทย
                    foreach ($xp->query('//w:r') as $rNode) {
                        /** @var \DOMElement $rNode */
                        $text = '';
                        foreach ($xp->query('w:t', $rNode) as $tNode) {
                            $text .= $tNode->textContent;
                        }
                        if ($text === '' || !preg_match('/\p{Thai}/u', $text)) {
                            continue;
                        }

                        $rPr = $xp->query('w:rPr', $rNode)->item(0);
                        if (!$rPr instanceof \DOMElement) {
                            $rPr = $dom->createElementNS($wNs, 'w:rPr');
                            $rNode->insertBefore($rPr, $rNode->firstChild);
                        }

                        $rFonts = $xp->query('w:rFonts', $rPr)->item(0);
                        if (!$rFonts instanceof \DOMElement) {
                            $rFonts = $dom->createElementNS($wNs, 'w:rFonts');
                            $rPr->insertBefore($rFonts, $rPr->firstChild);
                        }
                        $csFont = $rFonts->getAttributeNS($wNs, 'cs') ?: $rFonts->getAttribute('w:cs');
                        if ($csFont === '' || in_array(strtolower($csFont), ['carlito', 'noto sans sc', 'noto sans sc regular'], true)) {
                            $rFonts->setAttributeNS($wNs, 'w:cs', 'TH Sarabun New');
                        }

                        if ($xp->query('w:cs', $rPr)->length === 0) {
                            $rPr->appendChild($dom->createElementNS($wNs, 'w:cs'));
                        }

                        $szNode = $xp->query('w:sz', $rPr)->item(0);
                        $szCsNode = $xp->query('w:szCs', $rPr)->item(0);
                        if ($szNode instanceof \DOMElement && !$szCsNode instanceof \DOMElement) {
                            $szVal = $szNode->getAttributeNS($wNs, 'val') ?: $szNode->getAttribute('w:val');
                            if ($szVal !== '') {
                                $newSzCs = $dom->createElementNS($wNs, 'w:szCs');
                                $newSzCs->setAttributeNS($wNs, 'w:val', $szVal);
                                $rPr->appendChild($newSzCs);
                            }
                        }

                        $langNode = $xp->query('w:lang', $rPr)->item(0);
                        if (!$langNode instanceof \DOMElement) {
                            $langNode = $dom->createElementNS($wNs, 'w:lang');
                            $rPr->appendChild($langNode);
                        }
                        $langNode->setAttributeNS($wNs, 'w:val', 'en-US');
                        $langNode->setAttributeNS($wNs, 'w:eastAsia', 'en-US');
                        $langNode->setAttributeNS($wNs, 'w:bidi', 'th-TH');

                        $fileChanged = true;
                    }
                }

                if ($fileChanged) {
                    $saved = $dom->saveXML();
                    if ($saved !== false) {
                        $zip->addFromString($entryName, $saved);
                        $modified = true;
                    }
                }
            }

            // 5.5 ใน word/settings.xml: ตั้ง themeFontLang bidi="th-TH" และลบ autoHyphenation
            $settingsRaw = $zip->getFromName('word/settings.xml');
            if ($settingsRaw !== false) {
                $dom = new \DOMDocument();
                $dom->preserveWhiteSpace = true;
                if (@$dom->loadXML($settingsRaw)) {
                    $xp = new \DOMXPath($dom);
                    $xp->registerNamespace('w', $wNs);
                    $root = $dom->documentElement;
                    if ($root instanceof \DOMElement) {
                        foreach ($xp->query('//w:autoHyphenation | //w:hyphenationZone') as $h) {
                            $h->parentNode?->removeChild($h);
                        }
                        $tfl = $xp->query('//w:themeFontLang')->item(0);
                        if (!$tfl instanceof \DOMElement) {
                            $tfl = $dom->createElementNS($wNs, 'w:themeFontLang');
                            $root->appendChild($tfl);
                        }
                        $tfl->setAttributeNS($wNs, 'w:val', 'en-US');
                        $tfl->setAttributeNS($wNs, 'w:eastAsia', 'en-US');
                        $tfl->setAttributeNS($wNs, 'w:bidi', 'th-TH');
                        $saved = $dom->saveXML();
                        if ($saved !== false) {
                            $zip->addFromString('word/settings.xml', $saved);
                            $modified = true;
                        }
                    }
                }
            }

            $zip->close();
        }

        if ($modified) {
            Log::info("Collabora: Reverted Justified (both) back to Thai Distributed (thaiDistribute) and normalized Thai XML in: {$docxPath}");
        }

        return $modified;
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชัน: สลับสถานะยินยอมส่งเล่มตรวจของสมาชิกในกลุ่ม (Toggle Co-Approval)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษาคลิกปุ่ม "ยืนยันส่งเล่มตรวจ" หรือ "ยกเลิกการยืนยัน" ใน Modal
     * | • ทำงาน: 1. ตรวจสอบสิทธิ์ว่าผู้ใช้สังกัดโครงงานนี้จริง
     * |          2. สลับสถานะ (ถ้ายังไม่กด -> บันทึกเวลาที่กด, ถ้ากดแล้ว -> ถอนชื่อออก)
     * |          3. ถ้าสมาชิกทุกคนกดครบ -> เปลี่ยน documents.status = 'submitted' และบันทึก submitted_at
     * | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอแบบ Real-time พร้อมแสดงผลแจ้งเตือน
     */
    /*
     * |--------------------------------------------------------------------------
     * | Helper: ตรวจสอบว่านักศึกษาสามารถกดดึงเล่มกลับ (Recall) ได้หรือไม่ พร้อมเหตุผลชัดเจน
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: editor() และ toggleSubmissionApproval()
     * | • ทำงาน: ตรวจ documents.status, projects.status_project และ teacher_approvals
     * | • ถัดไป: คืนค่า ['can_recall' => bool, 'reason' => string, 'approved_teachers' => array]
     */
    private function buildRecallState($doc, string $projectStatus = 'wait'): array
    {
        if (!$doc) {
            return ['can_recall' => false, 'reason' => 'ไม่พบข้อมูลเอกสารในระบบ', 'approved_teachers' => []];
        }

        $docStatus = (string) ($doc->status ?? 'draft');
        $rawTeacherApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
        $approvedTeacherNames = [];
        if (is_array($rawTeacherApprovals)) {
            foreach ($rawTeacherApprovals as $item) {
                if (is_array($item)) {
                    $tName = trim((string) ($item['name'] ?? ''));
                    if ($tName !== '') {
                        $approvedTeacherNames[] = $tName;
                    }
                }
            }
            if (empty($approvedTeacherNames) && count($rawTeacherApprovals) > 0) {
                $approvedTeacherNames[] = 'อาจารย์ที่ปรึกษา/กรรมการ';
            }
        }

        if (in_array($docStatus, ['approved', 'success_approved'], true) || in_array($projectStatus, ['success', 'publish', 'completed'], true)) {
            return [
                'can_recall' => false,
                'reason' => 'ไม่สามารถดึงเล่มกลับได้ เนื่องจากโครงงานได้รับการอนุมัติผ่านสมบูรณ์แล้ว',
                'approved_teachers' => $approvedTeacherNames,
            ];
        }

        if ($docStatus === 'waiting_exam' || in_array($projectStatus, ['waiting_exam_50', 'waiting_exam_100'], true)) {
            return [
                'can_recall' => false,
                'reason' => 'ไม่สามารถดึงเล่มกลับได้ เนื่องจากเอกสารเข้าสู่สถานะรอสอบแล้ว',
                'approved_teachers' => $approvedTeacherNames,
            ];
        }

        if ($docStatus === 'forwarded_to_officer') {
            $rawRevCheck = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
            $wasReturnedByOfficer = is_array($rawRevCheck) && !empty($rawRevCheck['officer']);
            if ($wasReturnedByOfficer) {
                return ['can_recall' => true, 'reason' => '', 'approved_teachers' => $approvedTeacherNames];
            }
            return [
                'can_recall' => false,
                'reason' => 'ไม่สามารถดึงเล่มกลับได้ เนื่องจากอาจารย์ได้ส่งต่อเอกสารให้เจ้าหน้าที่ตรวจรับแล้ว',
                'approved_teachers' => $approvedTeacherNames,
            ];
        }

        if ($docStatus === 'submitted') {
            if (!empty($approvedTeacherNames)) {
                $nameList = implode(', ', array_unique($approvedTeacherNames));
                return [
                    'can_recall' => false,
                    'reason' => "ไม่สามารถดึงเล่มกลับได้ เนื่องจากมีอาจารย์กดอนุมัติไว้ก่อนหน้านี้แล้ว ({$nameList}) กรุณาติดต่ออาจารย์เพื่อส่งกลับแก้ไข",
                    'approved_teachers' => array_values(array_unique($approvedTeacherNames)),
                ];
            }
            return ['can_recall' => true, 'reason' => '', 'approved_teachers' => []];
        }

        return [
            'can_recall' => false,
            'reason' => !empty($approvedTeacherNames)
                ? 'มีอาจารย์ท่านอื่นกดอนุมัติไว้ก่อนหน้านี้แล้ว (' . implode(', ', array_unique($approvedTeacherNames)) . ') หากส่งใหม่จะไม่สามารถกดดึงกลับเองได้'
                : '',
            'approved_teachers' => array_values(array_unique($approvedTeacherNames)),
        ];
    }

    public function toggleSubmissionApproval(Request $request)
    {
        try {
            $studentId = (string) (session('student_id') ?? '');
            if (!$studentId && session('id')) {
                $st = DB::table('student')->where('id', session('id'))->first();
                if ($st) {
                    $studentId = (string) $st->student_id;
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
                $member = DB::table('project_members')
                    ->join('projects', 'project_members.project_id', '=', 'projects.id')
                    ->where('project_members.student_id', $studentId)
                    ->where('projects.status_project', '!=', 'cancel')
                    ->orderByDesc('projects.project_year')
                    ->orderByDesc('projects.id')
                    ->select('project_members.project_id')
                    ->first();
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

            // ถ้าเอกสารผ่านขั้นอาจารย์ไปแล้ว ห้ามแก้ไขหรือดึงกลับ ยกเว้นกรณีเจ้าหน้าที่ตีกลับแล้วส่งกลับไปเจ้าหน้าที่โดยที่เจ้าหน้าที่ยังไม่อนุมัติรอสอบ
            $recallState = $this->buildRecallState($doc, $projectStatus);
            $isOfficerReturnRecallAllowed = ($doc->status === 'forwarded_to_officer' && !empty($recallState['can_recall']));
            if (in_array($doc->status, ['waiting_exam', 'approved', 'success_approved'], true)
                || ($doc->status === 'forwarded_to_officer' && !$isOfficerReturnRecallAllowed)
                || in_array($projectStatus, ['waiting_exam_50', 'waiting_exam_100', 'success', 'publish', 'completed'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => $recallState['reason'] ?: 'เอกสารผ่านขั้นตอนการส่งตรวจแล้ว ไม่สามารถเปลี่ยนแปลงหรือดึงเล่มกลับได้',
                    'can_recall' => false,
                    'recall_blocked_reason' => $recallState['reason'],
                ], 422);
            }

            // ดึงรายชื่อสมาชิกทั้งหมดในกลุ่มโครงงาน (ตัดสมาชิกที่ขาดการติดต่อ/พ้นสภาพ หรือบัญชีถูกระงับ ออกจากการนับจำนวนผู้มีสิทธิ์ส่งเล่ม)
            $memberRecords = DB::table('project_members')
                ->where('project_members.project_id', $doc->project_id)
                ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
                ->select('project_members.student_id', 'student.name', 'student.profile_picture', 'student.status_student', 'student.status as account_status')
                ->get();

            $activeMemberIds = $memberRecords->filter(function ($m) {
                $accOk = ($m->account_status === null || (string) $m->account_status === '1');
                $stuOk = (($m->status_student ?? 'doing') !== 'missing');
                return $accOk && $stuOk;
            })->pluck('student_id')->map(fn($id) => (string) $id)->values()->all();

            $eligibleMemberIds = count($activeMemberIds) > 0
                ? $activeMemberIds
                : $memberRecords->pluck('student_id')->map(fn($id) => (string) $id)->values()->all();
            $totalMembers = count($eligibleMemberIds);

            // ดึงข้อมูลการอนุมัติปัจจุบัน
            $rawApprovals = json_decode($doc->submission_approvals ?? '[]', true);
            if (!is_array($rawApprovals)) {
                $rawApprovals = [];
            }

            // [บล็อก 4.2: เตรียมข้อมูลการยินยอมให้อยู่ในรูป key-value: student_id => timestamp]
            // • ก่อนหน้า: ดึง JSON submission_approvals จากฐานข้อมูล
            // • ทำงาน: กรองจับคู่รหัสนักศึกษาที่ยังมีสิทธิ์ส่งตรวจกับวันเวลา โดยตัด key ผิดปกติและสมาชิกที่พ้นสภาพทิ้ง
            // • ถัดไป: เพิ่มหรือลบ (Toggle) การยินยอมของนักศึกษาคนปัจจุบัน
            $approvals = [];
            if (array_is_list($rawApprovals)) {
                foreach ($rawApprovals as $v) {
                    $sid = (string) $v;
                    if (!str_contains($sid, ':') && in_array($sid, $eligibleMemberIds, true)) {
                        $approvals[$sid] = now()->format('Y-m-d H:i:s');
                    }
                }
            } else {
                foreach ($rawApprovals as $k => $v) {
                    $sid = (string) $k;
                    if (str_contains($sid, ':') || !in_array($sid, $eligibleMemberIds, true)) {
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
            $isAlreadyFullySubmitted = in_array($doc->status, ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved']) || (count($approvals) >= $totalMembers && $totalMembers > 0);

            // [บล็อก 4.3: ตรวจสอบสถานะการยินยอมปัจจุบันโดยไม่สลับสถานะ (Check-only Mode)]
            // • ก่อนหน้า: ประมวลผลและกรองข้อมูล $approvals เสร็จสิ้น
            // • ทำงาน: หากเป็น request ตรวจสอบสถานะ (action == 'check') ให้คืนค่าข้อมูลสถานะทันทีโดยไม่ต้องบันทึกลง DB
            // • ถัดไป: ส่งข้อมูลสถานะ JSON กลับไปอัปเดต Modal ของเพื่อนร่วมกลุ่มแบบ Real-time
            if ($request->input('action') === 'check') {
                return response()->json([
                    'success' => true,
                    'action' => 'status',
                    'message' => 'สถานะการยินยอมปัจจุบัน',
                    'approved_count' => count($approvals),
                    'total_members' => $totalMembers,
                    'has_current_approved' => isset($approvals[$studentId]),
                    'is_fully_submitted' => $isAlreadyFullySubmitted,
                    'can_recall' => $recallState['can_recall'],
                    'recall_blocked_reason' => $recallState['reason'],
                    'has_image_warnings' => $hasImageWarnings,
                    'image_warnings' => $imageWarnings,
                    'approvals' => $approvals,
                ]);
            }

            // [บล็อก 4.4: ดึงเล่มกลับมาแก้ไขเมื่อส่งตรวจแล้ว (Recall Submission)]
            // • ก่อนหน้า: เอกสารอยู่ในสถานะ submitted (ส่งตรวจแล้ว) แต่นักศึกษาต้องการยกเลิกการส่งเพื่อแก้ไข
            // • ทำงาน: ตรวจสอบว่าอาจารย์ที่ปรึกษาลงนามอนุมัติหรือยัง หากยังไม่มีอาจารย์ลงนาม สามารถดึงกลับมาเป็น draft ได้
            // • ถัดไป: ดีดสถานะเล่มกลับเป็น draft, รีเซ็ต submitted_at และถอนการยืนยัน เพื่อปลดล็อก Editor ให้นักศึกษา
            if ($request->input('action') === 'recall') {
                $targetProjectId = (int) $doc->project_id;
                if (!$recallState['can_recall']) {
                    return response()->json([
                        'success' => false,
                        'message' => $recallState['reason'] ?: 'ไม่สามารถดึงเล่มกลับได้ เนื่องจากมีอาจารย์กดอนุมัติไว้ก่อนหน้านี้แล้ว',
                        'can_recall' => false,
                        'recall_blocked_reason' => $recallState['reason'],
                    ], 422);
                }

                unset($approvals[$studentId]);

                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                $latestHistVer = 0;
                if (is_array($rawHist)) {
                    foreach ($rawHist as $vhItem) {
                        $vNumItem = (int) ($vhItem['version'] ?? 0);
                        if ($vNumItem > $latestHistVer) {
                            $latestHistVer = $vNumItem;
                        }
                    }
                }
                // ลบเฉพาะเวอร์ชันล่าสุดจริงในประวัติ (ป้องกันกรณี current_version ไม่ตรงกับรายการล่าสุด)
                $targetVer = ($latestHistVer > 0) ? $latestHistVer : (int) ($doc->current_version ?? 1);
                $recalledFilePath = null;
                $maxRemainingVer = 0;
                if (is_array($rawHist)) {
                    $filteredHist = [];
                    foreach ($rawHist as $vh) {
                        $vNumItem = (int) ($vh['version'] ?? 0);
                        if ($vNumItem === $targetVer) {
                            $recalledFilePath = $vh['file_path'] ?? null;
                            continue;
                        }
                        if ($vNumItem > $maxRemainingVer) {
                            $maxRemainingVer = $vNumItem;
                        }
                        $filteredHist[] = $vh;
                    }
                    $rawHist = array_values($filteredHist);
                }

                // ลบไฟล์ snapshot ของรอบล่าสุดที่เพิ่งกดยกเลิกออก (ถ้ามี)
                if (!empty($recalledFilePath)) {
                    $snapFullPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, $recalledFilePath));
                    if (file_exists($snapFullPath)) {
                        @unlink($snapFullPath);
                    }
                }

                // ลบเรคคอร์ดในตาราง document_versions ของเวอร์ชันล่าสุดที่ถูกยกเลิก
                if (Schema::hasTable('document_versions')) {
                    DB::table('document_versions')
                        ->where('document_id', $doc->id)
                        ->where('version_number', $targetVer)
                        ->delete();
                }

                $rollbackVer = ($maxRemainingVer > 0) ? $maxRemainingVer : 1;

                $wasRecallingFromOfficer = ($doc->status === 'forwarded_to_officer');

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'status' => 'draft',
                    'submitted_at' => null,
                    'current_version' => $rollbackVer,
                    'updated_at' => now(),
                ];
                if ($wasRecallingFromOfficer) {
                    $rawRevRecall = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                    if (is_array($rawRevRecall) && isset($rawRevRecall['officer'])) {
                        $rawRevRecall['officer']['resolved'] = false;
                        $updateData['revision_requests'] = json_encode($rawRevRecall, JSON_UNESCAPED_UNICODE);
                    }
                }
                if (Schema::hasColumn('documents', 'version_history')) {
                    $updateData['version_history'] = json_encode($rawHist, JSON_UNESCAPED_UNICODE);
                }

                DB::table('documents')->where('id', $doc->id)->update($updateData);

                $studentObj = DB::table('student')->where('student_id', $studentId)->first();
                $studentName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');
                $recallMsg = "คุณ {$studentName} ได้ยกเลิกการส่งเล่มตรวจเรียบร้อยแล้ว เอกสารกลับสู่สถานะยกร่างเพื่อแก้ไขต่อได้";

                // ส่งแจ้งเตือนเข้ากระดิ่ง (boxnotifications) ไปยังเพื่อนในกลุ่มและอาจารย์ที่รับผิดชอบ
                if (Schema::hasTable('boxnotifications')) {
                    $senderDbId = $studentObj->id ?? session('id');
                    $notifRows = [];
                    $nowTs = now();

                    $groupMemberIds = DB::table('project_members')
                        ->where('project_id', $targetProjectId)
                        ->pluck('student_id')
                        ->toArray();
                    if (!empty($groupMemberIds)) {
                        // ส่งให้สมาชิกในกลุ่มทุกคน (รวมผู้กดยกเลิกด้วย เพื่อให้เห็นแจ้งเตือนในกระดิ่งของตนเอง)
                        $peerStudents = DB::table('student')
                            ->whereIn('student_id', $groupMemberIds)
                            ->get();
                        foreach ($peerStudents as $peer) {
                            $notifRows[] = [
                                'user_id' => $peer->id,
                                'user_role' => 'student',
                                'sender_id' => $senderDbId,
                                'sender_role' => 'student',
                                'project_id' => $targetProjectId,
                                'info_send' => 'recall_submission',
                                'is_read' => false,
                                'created_at' => $nowTs,
                            ];
                        }
                    }

                    $projObj = DB::table('projects')->where('id', $targetProjectId)->first();
                    if ($projObj) {
                        if ($wasRecallingFromOfficer) {
                            $targetDuty = ($projObj->type === 'coop') ? 'coop' : 'project';
                            $officers = DB::table('admins')
                                ->where('role', 'officer')
                                ->where('officer_duty', $targetDuty)
                                ->where('status', '1')
                                ->get();
                            foreach ($officers as $off) {
                                $notifRows[] = [
                                    'user_id' => $off->id,
                                    'user_role' => 'officer',
                                    'sender_id' => $senderDbId,
                                    'sender_role' => 'student',
                                    'project_id' => $targetProjectId,
                                    'info_send' => 'recall_submission',
                                    'is_read' => false,
                                    'created_at' => $nowTs,
                                ];
                            }
                        } else {
                            $advIds = array_filter([
                                $projObj->advisor_president_id ?? null,
                                $projObj->advisor_committee_1_id ?? null,
                                $projObj->advisor_committee_2_id ?? null,
                            ]);
                            foreach (array_unique($advIds) as $advId) {
                                $notifRows[] = [
                                    'user_id' => $advId,
                                    'user_role' => 'teacher',
                                    'sender_id' => $senderDbId,
                                    'sender_role' => 'student',
                                    'project_id' => $targetProjectId,
                                    'info_send' => 'recall_submission',
                                    'is_read' => false,
                                    'created_at' => $nowTs,
                                ];
                            }
                        }
                    }

                    if (!empty($notifRows)) {
                        DB::table('boxnotifications')->insert($notifRows);
                    }
                }

                $studentDisplayName = $studentObj->name ?? (session('name') ?? 'นักศึกษา');
                $projectTitleLog = $projObj->title_th ?? ("โครงงาน ID {$targetProjectId}");
                \App\Models\SystemLogmodel::record(
                    'document_submit',
                    "นักศึกษา ({$studentDisplayName}) ยกเลิกการส่งเล่มเพื่อดึงกลับไปแก้ไข โครงงาน ({$projectTitleLog})",
                    session('id'),
                    'student',
                    $studentDisplayName
                );

                session()->flash('result', 'warning');
                session()->flash('message', $recallMsg);

                return response()->json([
                    'success' => true,
                    'action' => 'recalled',
                    'message' => $recallMsg,
                    'approved_count' => count($approvals),
                    'total_members' => $totalMembers,
                    'has_current_approved' => false,
                    'is_fully_submitted' => false,
                    'can_recall' => false,
                    'approvals' => $approvals,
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

                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                $latestHistVer = 0;
                if (is_array($rawHist)) {
                    foreach ($rawHist as $vhItem) {
                        $vNumItem = (int) ($vhItem['version'] ?? 0);
                        if ($vNumItem > $latestHistVer) {
                            $latestHistVer = $vNumItem;
                        }
                    }
                }
                // ลบเฉพาะเวอร์ชันล่าสุดจริงในประวัติ (ป้องกันกรณี current_version ไม่ตรงกับรายการล่าสุด)
                $targetVer = ($latestHistVer > 0) ? $latestHistVer : (int) ($doc->current_version ?? 1);
                $recalledFilePath = null;
                $maxRemainingVer = 0;
                if (is_array($rawHist)) {
                    $filteredHist = [];
                    foreach ($rawHist as $vh) {
                        $vNumItem = (int) ($vh['version'] ?? 0);
                        if ($vNumItem === $targetVer) {
                            $recalledFilePath = $vh['file_path'] ?? null;
                            continue;
                        }
                        if ($vNumItem > $maxRemainingVer) {
                            $maxRemainingVer = $vNumItem;
                        }
                        $filteredHist[] = $vh;
                    }
                    $rawHist = array_values($filteredHist);
                }

                // ลบไฟล์ snapshot ของรอบล่าสุดที่เพิ่งกดยกเลิกออก (ถ้ามี)
                if (!empty($recalledFilePath)) {
                    $snapFullPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, $recalledFilePath));
                    if (file_exists($snapFullPath)) {
                        @unlink($snapFullPath);
                    }
                }

                // ลบเรคคอร์ดในตาราง document_versions ของเวอร์ชันล่าสุดที่ถูกยกเลิก
                if (Schema::hasTable('document_versions')) {
                    DB::table('document_versions')
                        ->where('document_id', $doc->id)
                        ->where('version_number', $targetVer)
                        ->delete();
                }

                $rollbackVer = ($maxRemainingVer > 0) ? $maxRemainingVer : 1;

                $wasRecallingFromOfficer = ($doc->status === 'forwarded_to_officer');

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'status' => 'draft',
                    'submitted_at' => null,
                    'current_version' => $rollbackVer,
                    'updated_at' => now(),
                ];
                if ($wasRecallingFromOfficer) {
                    $rawRevRecall = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
                    if (is_array($rawRevRecall) && isset($rawRevRecall['officer'])) {
                        $rawRevRecall['officer']['resolved'] = false;
                        $updateData['revision_requests'] = json_encode($rawRevRecall, JSON_UNESCAPED_UNICODE);
                    }
                }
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
                // หากยังไม่ได้กดยืนยัน -> บันทึกการยืนยัน (ไม่ต้องบล็อกรูปขนาดใหญ่ เพราะระบบย่ออัตโนมัติใน putFile() แล้ว)
                $approvals[$studentId] = $nowStr;
                $action = 'approved';

                $approvedCount = count($approvals);
                $isCompleted = ($approvedCount >= $totalMembers);

                $updateData = [
                    'submission_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ];

                if ($isCompleted) {
                    /*
                     * |--------------------------------------------------------------------------
                     * | บล็อก: จัดการเวอร์ชันและสร้าง Snapshot ไฟล์เมื่อสมาชิกทุกคนกดยืนยันส่งเล่มตรวจครบ 100%
                     * |--------------------------------------------------------------------------
                     * | • ทำงานก่อน: สมาชิกทุกคนในกลุ่มโครงงานกดยืนยันส่งเล่มตรวจครบ 100%
                     * | • การทำงาน: 1. ตรวจสอบปลายทางส่งตรวจ (อาจารย์ หรือ เจ้าหน้าที่)
                     * |             2. ตรวจสอบว่าเป็นการส่งตรวจครั้งแรก หรือส่งตรวจรอบใหม่หลังแก้ไข
                     * |                - หากส่งครั้งแรก: สร้างโฟลเดอร์ versions/ และคัดลอก snapshot เป็น v1_...
                     * |                - หากส่งหลังแก้ไข: ขยับเวอร์ชันใหม่ ($curVer + 1) และคัดลอก snapshot เป็น v{$newVer}_...
                     * |             3. บันทึกและซิงค์ข้อมูลลง version_history และตาราง document_versions
                     * |             4. รีเซ็ตคำสั่งแก้ไข revision_requests เดิมทั้งหมดเป็น resolved = true
                     * | • ทำงานต่อ: ปรับสถานะเล่ม documents เป็น submitted (หรือ forwarded_to_officer) เพื่อเปิดให้อาจารย์/เจ้าหน้าที่ตรวจ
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
                            Log::warning('Could not add version_history column: ' . $e->getMessage());
                        }
                    }

                    $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                    $history = is_array($rawHist) ? $rawHist : [];

                    $curVer = (int) ($doc->current_version ?? 1);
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
                            'version' => $newVer,
                            'status' => $finalStatus,
                            'status_label' => $isPassed50 ? 'ส่งตรวจรอบ 100%' : $finalStatusLabel,
                            'submitted_at' => now()->format('Y-m-d H:i:s'),
                            'created_at' => now()->format('Y-m-d H:i:s'),
                            'file_path' => $relativeSnapshotPath,
                            'revisions' => [],
                        ];

                        $updateData['current_version'] = $newVer;
                        $fileSize = (!empty($fullPath) && file_exists($fullPath)) ? filesize($fullPath) : null;
                        $this->syncDocumentVersionsTable($doc, $newVer, $relativeSnapshotPath, $fileSize, [], now());
                    } else {
                        // [กรณีส่งตรวจครั้งแรก: สร้าง Snapshot v1 และโฟลเดอร์ versions/ ทันที]
                        $newVer = 1;
                        $relativeSnapshotPath = null;
                        if ($versionsDir && !empty($fullPath) && file_exists($fullPath)) {
                            $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . 'v1_' . $fileName;
                            @copy($fullPath, $snapshotTarget);
                            $relativeFolder = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $folderPath);
                            $relativeFolder = str_replace('\\', '/', $relativeFolder);
                            $relativeSnapshotPath = $relativeFolder . '/versions/v1_' . $fileName;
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
                                    'version' => 1,
                                    'status' => $finalStatus,
                                    'status_label' => $finalStatusLabel,
                                    'submitted_at' => now()->format('Y-m-d H:i:s'),
                                    'created_at' => now()->format('Y-m-d H:i:s'),
                                    'file_path' => $relativeSnapshotPath,
                                    'revisions' => [],
                                ]
                            ];
                        }

                        $updateData['current_version'] = 1;
                        $fileSize = (!empty($fullPath) && file_exists($fullPath)) ? filesize($fullPath) : null;
                        $this->syncDocumentVersionsTable($doc, 1, $relativeSnapshotPath, $fileSize, [], now());
                    }

                    $updateData['status'] = $finalStatus;
                    $updateData['submitted_at'] = now();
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
                            $targetDuty = ($projObj->type === 'coop') ? 'coop' : 'project';

                            // ค้นหาเจ้าหน้าที่สายงานที่รับผิดชอบโครงงานนี้โดยตรง
                            $officers = DB::table('admins')
                                ->where('role', 'officer')
                                ->where('officer_duty', $targetDuty)
                                ->get();
                            if ($officers->isEmpty()) {
                                $officers = DB::table('admins')->where('role', 'officer')->get();
                            }

                            // 1. ส่ง In-App Notification ไปยังเจ้าหน้าที่สายงานนั้น
                            foreach ($officers as $off) {
                                \App\Http\Controllers\Boxnotificationcontroller::send(
                                    $off->id,
                                    'officer',
                                    $projObj->id,
                                    'forwarded',
                                    'มีเล่มโครงงานที่แก้ไขส่งกลับมายังเจ้าหน้าที่โดยตรง',
                                    $projObj->title_th,
                                    $officerReviewUrl,
                                    $senderName
                                );
                            }

                            // 2. ส่งอีเมลแจ้งเตือนไปยังเจ้าหน้าที่สายงานนั้น (ไม่ผ่านอาจารย์)
                            foreach ($officers as $off) {
                                if (!empty($off->email) && filter_var($off->email, FILTER_VALIDATE_EMAIL)) {
                                    try {
                                        $targetEmail = $off->email;
                                        $targetName = $off->name;
                                        Mail::send([], [], function ($message) use ($targetEmail, $targetName, $projObj, $officerReviewUrl, $senderName) {
                                            $html = view('theme.massage_send_mail', [
                                                'mailType' => 'forwarded',
                                                'officerName' => $targetName,
                                                'projectTitle' => $projObj->title_th,
                                                'senderName' => $senderName,
                                                'reviewUrl' => $officerReviewUrl,
                                            ])->render();

                                            $message
                                                ->to($targetEmail, $targetName)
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
                                $hasApproved = is_array($rawTeacherApprovals) && isset($rawTeacherApprovals[(string) $aId]);
                                $isReviser = is_array($rawRevs) && isset($rawRevs[(string) $aId]);
                                if (!$hasApproved || $isReviser) {
                                    $targetTeacherIds[] = $aId;
                                }
                            }
                            if (empty($targetTeacherIds)) {
                                $targetTeacherIds = $advIds;
                            }

                            $projectTitle = $projObj->title_th ?: ($projObj->title_en ?: 'โครงงาน');
                            $senderName = session('name') ?? 'นักศึกษา';
                            $reviewUrl = url('/teacher/collabora/' . $projObj->id);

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
                                        $teacherName = $teacher->name;

                                        Mail::send([], [], function ($message) use ($teacherEmail, $teacherName, $projectTitle, $reviewUrl, $senderName) {
                                            $html = view('theme.massage_send_mail', [
                                                'mailType' => 'submission',
                                                'teacherName' => $teacherName,
                                                'projectTitle' => $projectTitle,
                                                'senderName' => $senderName,
                                                'reviewUrl' => $reviewUrl,
                                            ])->render();

                                            $message
                                                ->to($teacherEmail)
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
            $hasRevisionHistory = ((int) ($doc->current_version ?? 1) > 1) ||
                (!empty($doc->revision_requests) && $doc->revision_requests !== '[]' && $doc->revision_requests !== '{}') ||
                (!empty($doc->version_history) && $doc->version_history !== '[]') ||
                (DB::table('document_versions')->where('document_id', $doc->id)->exists());

            return response()->json([
                'success' => true,
                'action' => $action,
                'message' => $message,
                'approved_count' => count($approvals),
                'total_members' => $totalMembers,
                'has_current_approved' => isset($approvals[$studentId]),
                'is_fully_submitted' => ($action === 'completed' || $doc->status === 'submitted'),
                'can_recall' => ($action === 'completed' || $doc->status === 'submitted'),
                'approvals' => $approvals,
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
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 14: จัดการข้อเสนอแนะ/ความคิดเห็นเล่มโครงงาน (Document Threaded Comments)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: อาจารย์หรือนักศึกษาเปิดแผง Offcanvas, พิมพ์คอมเมนต์ใหม่, ตอบกลับ หรือกดทำเครื่องหมายแก้ไขแล้ว
     * | • ทำงาน: บันทึกข้อมูลแบบ JSON Tree ลงในคอลัมน์ documents.comments พร้อมระบุตัวตนและเวลา
     * | • ทำงานต่อ: ส่งข้อมูลคอมเมนต์ล่าสุดพร้อมจำนวนข้อที่ยังค้างแก้ไขกลับไปอัปเดตแผง Offcanvas แบบเรียลไทม์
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
                    $userId = $st ? (string) $st->student_id : null;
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
                $teacherName = session('name');
                $isSpecialAdvisor = Schema::hasTable('project_special_advisors') && DB::table('project_special_advisors')
                    ->where('project_id', $doc->project_id)
                    ->where(function ($q) use ($teacherId, $teacherName) {
                        $q->where('admin_id', $teacherId);
                        if (!empty($teacherName)) {
                            $q->orWhere('name', $teacherName);
                        }
                    })
                    ->exists();
                $isAdvisor = $isSpecialAdvisor || DB::table('projects')
                    ->where('id', $doc->project_id)
                    ->where(function ($q) use ($teacherId) {
                        $q
                            ->where('advisor_president_id', $teacherId)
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
                // เจ้าหน้าที่สามารถเข้าถึงเอกสารโครงงานตามสายงาน (officer_duty) ที่รับผิดชอบในฐานข้อมูล
                $officerId = session('id');
                $officer = DB::table('admins')->where('id', $officerId)->first();
                $officerDuty = (string) ($officer->officer_duty ?? 'none');
                $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                if ($userRole !== 'admin' && (!in_array($officerDuty, ['project', 'coop'], true) || ($proj && $proj->type !== $officerDuty))) {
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
            $formattedNow = date('j', $now) . ' ' . $thaiMonths[(int) date('n', $now)] . ' ' . (date('Y', $now) + 543) . ' ' . date('H:i', $now) . ' น.';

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
                    if (is_array($teacherApprovals) && isset($teacherApprovals[(string) $userId])) {
                        return response()->json([
                            'success' => false,
                            'message' => 'ท่านได้อนุมัติเล่มโครงงานนี้แล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                        ], 422);
                    }
                } elseif ($userRole === 'officer' || $userRole === 'admin') {
                    $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                    $isWaitingExam = ($doc->status === 'waiting_exam') ||
                        ($proj && in_array($proj->status_project, ['waiting_exam_50', 'waiting_exam_100'], true));
                    if ($isWaitingExam) {
                        return response()->json([
                            'success' => false,
                            'message' => 'โครงงานนี้อยู่ในขั้นรอผลสอบ (อนุญาตสอบแล้ว) จึงไม่สามารถส่งกลับไปให้นักศึกษาแก้ไขเอกสารได้ กรุณากดยกเลิกการอนุมัติก่อนหากต้องการย้อนขั้นตอน'
                        ], 422);
                    }
                    $isOfficerApproved = ($doc->status === 'approved' ||
                        ($proj && $proj->status_project === 'success') ||
                        ($proj && $proj->status_project === 'passed_50' && $doc->status !== 'forwarded_to_officer'));
                    if ($isOfficerApproved) {
                        return response()->json([
                            'success' => false,
                            'message' => 'โครงงานนี้ได้รับการอนุมัติขั้นตอนนี้เรียบร้อยแล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                        ], 422);
                    }
                }

                $reason = trim((string) ($request->input('reason') ?? $request->input('message') ?? ''));
                if (mb_strlen($reason) < 1) {
                    return response()->json(['success' => false, 'message' => 'กรุณาระบุรายละเอียดหรือจุดที่ต้องการให้นักศึกษาแก้ไข'], 422);
                }

                $newComment = [
                    'id' => 'rev_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                    'user_id' => (string) $userId,
                    'user_name' => (string) $userName,
                    'user_role' => (string) $userRole,
                    'user_avatar' => $userAvatar,
                    'type' => 'revision_request',
                    'message' => $reason,
                    'created_at' => $formattedNow,
                    'status' => 'pending',
                    'resolved_by' => null,
                    'replies' => [],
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
                $revKey = $isOfficerUser ? 'officer' : (string) session('id');
                $roleLabel = $isOfficerUser ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา';

                if (!$isOfficerUser) {
                    $teacherIdStr = (string) session('id');
                    $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                    if ($proj) {
                        if ((string) $proj->advisor_president_id === $teacherIdStr) {
                            $roleLabel = 'ประธานที่ปรึกษา';
                        } elseif ((string) $proj->advisor_committee_1_id === $teacherIdStr) {
                            $roleLabel = 'กรรมการคนที่ 1';
                        } elseif ((string) $proj->advisor_committee_2_id === $teacherIdStr) {
                            $roleLabel = 'กรรมการคนที่ 2';
                        }
                    }
                }

                $revRequests[$revKey] = [
                    'user_id' => session('id'),
                    'user_name' => $userName,
                    'user_role' => $isOfficerUser ? 'officer' : 'teacher',
                    'role_label' => $roleLabel,
                    'at' => $formattedNow,
                    'comment_id' => $newComment['id'],
                    'reason' => $reason,
                    'resolved' => false,
                ];

                $docUpdate = [
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                    'status' => 'draft',
                    'updated_at' => now(),
                ];

                // ถอนเฉพาะการอนุมัติของอาจารย์ท่านนี้ (หากเจ้าหน้าที่เป็นผู้สั่งแก้ จะไม่ล้างการอนุมัติของอาจารย์)
                if (!$isOfficerUser) {
                    $teacherIdStr = (string) session('id');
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

                $projLogTitle = DB::table('projects')->where('id', $doc->project_id)->value('title_th') ?? ("ID {$doc->project_id}");
                \App\Models\SystemLogmodel::record(
                    'document_revision',
                    "{$userName} ({$roleLabel}) สั่งส่งเล่มกลับไปแก้ไข โครงงาน ({$projLogTitle})",
                    session('id'),
                    $userRole,
                    $userName
                );

                $flashMsg = "คุณ {$userName} ({$roleLabel}) ได้ส่งเล่มโครงงานกลับไปให้นักศึกษาแก้ไขแล้ว";
                session()->flash('result', 'true');
                session()->flash('message', $flashMsg);

                return response()->json([
                    'success' => true,
                    'message' => $flashMsg,
                    'revision_requests' => $revRequests,
                ]);
            } elseif ($action === 'add') {
                // [บล็อก: เพิ่มความคิดเห็นใหม่ (ติชม หรือ สั่งส่งกลับไปแก้)]
                // • ทำงาน: แยกประเภทข้อความ: 1) revision_request (ส่งให้กลับไปแก้) 2) feedback (ความคิดเห็นทั่วไป)
                $message = trim((string) $request->input('message', ''));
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
                        if (is_array($teacherApprovals) && isset($teacherApprovals[(string) $userId])) {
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
                    'id' => 'cmt_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                    'user_id' => (string) $userId,
                    'user_name' => (string) $userName,
                    'user_role' => (string) $userRole,
                    'user_avatar' => $userAvatar,
                    'type' => $commentType,
                    'message' => $message,
                    'created_at' => $formattedNow,
                    'status' => 'pending',
                    'resolved_by' => null,
                    'replies' => [],
                ];

                array_unshift($comments, $newComment);

                $docUpdate = [
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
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

                    $revKey = $isOfficerUser ? 'officer' : (string) session('id');
                    $roleLabel = $isOfficerUser ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา';

                    if (!$isOfficerUser) {
                        $teacherIdStr = (string) session('id');
                        $proj = DB::table('projects')->where('id', $doc->project_id)->first();
                        if ($proj) {
                            if ((string) $proj->advisor_president_id === $teacherIdStr) {
                                $roleLabel = 'ประธานที่ปรึกษา';
                            } elseif ((string) $proj->advisor_committee_1_id === $teacherIdStr) {
                                $roleLabel = 'กรรมการคนที่ 1';
                            } elseif ((string) $proj->advisor_committee_2_id === $teacherIdStr) {
                                $roleLabel = 'กรรมการคนที่ 2';
                            }
                        }
                    }

                    $revRequests[$revKey] = [
                        'user_id' => session('id'),
                        'user_name' => $userName,
                        'user_role' => $isOfficerUser ? 'officer' : 'teacher',
                        'role_label' => $roleLabel,
                        'at' => $formattedNow,
                        'comment_id' => $newComment['id'],
                        'reason' => $message,
                        'resolved' => false,
                    ];
                    $docUpdate['revision_requests'] = json_encode($revRequests, JSON_UNESCAPED_UNICODE);

                    // ถอนเฉพาะการอนุมัติของอาจารย์ท่านนี้ (หากเจ้าหน้าที่สั่งแก้ จะไม่ล้างการอนุมัติของอาจารย์)
                    if (!$isOfficerUser) {
                        $teacherIdStr = (string) session('id');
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
                // หากเป็นคอมเมนต์ทั่วไป (feedback) ให้ยิงแจ้งเตือนกระดิ่ง (doc_comment) อย่างเดียวไม่ส่งอีเมล
                if ($commentType === 'revision_request') {
                    $this->notifyStudentsForRevision($doc->project_id, $userName, $roleLabel, $message);
                    $projLogTitle = DB::table('projects')->where('id', $doc->project_id)->value('title_th') ?? ("ID {$doc->project_id}");
                    \App\Models\SystemLogmodel::record(
                        'document_revision',
                        "{$userName} ({$roleLabel}) สั่งส่งเล่มกลับไปแก้ไข (ผ่านคอมเมนต์) โครงงาน ({$projLogTitle})",
                        session('id'),
                        $userRole,
                        $userName
                    );
                } else {
                    $this->notifyDocComment($doc->project_id, $userRole, $userName, $message);
                }
            } elseif ($action === 'edit') {
                // [บล็อก: แก้ไขข้อความความคิดเห็นเดิม]
                // • สิทธิ์: ผู้เขียนข้อความเท่านั้น (หรือ admin) สามารถแก้ไขได้
                $commentId = $request->input('comment_id');
                $newMessage = trim((string) $request->input('message', ''));
                if (mb_strlen($newMessage) < 1) {
                    return response()->json(['success' => false, 'message' => 'ข้อความต้องไม่ว่างเปล่า'], 422);
                }

                $found = false;
                foreach ($comments as &$c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (($c['user_id'] ?? '') !== (string) $userId && $userRole !== 'admin') {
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
                                if (($r['user_id'] ?? '') !== (string) $userId && $userRole !== 'admin') {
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
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            } elseif ($action === 'delete') {
                // [บล็อก: ลบข้อความความคิดเห็น]
                // • สิทธิ์: ผู้เขียนข้อความเท่านั้น สามารถลบได้
                // • หากลบข้อความที่เป็นคำสั่งแก้ (revision_request) จะถอนคำสั่งแก้ออกจากระบบด้วย
                $commentId = $request->input('comment_id');
                $found = false;
                $newComments = [];
                $teacherIdStr = (string) session('id');

                foreach ($comments as $c) {
                    if (($c['id'] ?? '') === $commentId) {
                        if (($c['user_id'] ?? '') !== (string) $userId && $userRole !== 'admin') {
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
                                if (($r['user_id'] ?? '') !== (string) $userId && $userRole !== 'admin') {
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
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            } elseif ($action === 'cancel_revision') {
                // [บล็อก: ยกเลิกคำสั่งให้กลับไปแก้ (Cancel Revision Request)]
                // • ทำงาน: เปลี่ยนสถานะของข้อความสั่งแก้เป็น resolved และถอนคำสั่งแก้ออกจาก revision_requests
                $commentId = $request->input('comment_id');
                $isOfficerUser = ($userRole === 'officer' || $userRole === 'admin');
                $revKey = $isOfficerUser ? 'officer' : (string) session('id');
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
                        if (($c['id'] ?? '') === $commentId && (($c['user_id'] ?? '') === (string) $userId || $userRole === 'admin')) {
                            $c['type'] = 'feedback';
                            $c['status'] = 'resolved';
                            $c['resolved_by'] = [
                                'id' => (string) $userId,
                                'name' => (string) $userName,
                                'role' => (string) $userRole,
                                'at' => $formattedNow . ' (ยกเลิกคำสั่งแก้ไขแล้ว)',
                            ];
                            break;
                        }
                    }
                    unset($c);
                } else {
                    foreach ($comments as &$c) {
                        if (($c['type'] ?? '') === 'revision_request' && (($c['user_id'] ?? '') === (string) $userId || $userRole === 'admin')) {
                            $c['type'] = 'feedback';
                            $c['status'] = 'resolved';
                            $c['resolved_by'] = [
                                'id' => (string) $userId,
                                'name' => (string) $userName,
                                'role' => (string) $userRole,
                                'at' => $formattedNow . ' (ยกเลิกคำสั่งแก้ไขแล้ว)',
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
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'revision_requests' => json_encode($revRequests, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ];

                // หากไม่มีคำสั่งแก้ไขค้างอยู่อีกต่อไป -> ดึงเอกสารกลับมาสู่ขั้นตอนส่งตรวจให้อาจารย์ทันที (ไม่หลุดเป็น draft)
                if (!$hasRemainingActiveRevs) {
                    $updateDoc['status'] = $isOfficerUser ? 'forwarded_to_officer' : 'submitted';
                    $updateDoc['submitted_at'] = $doc->submitted_at ?: now();

                    // [บล็อก: คืนค่าสถานะของเวอร์ชันปัจจุบันใน version_history กลับเป็นส่งตรวจแล้ว]
                    $curVer = (int) ($doc->current_version ?? 1);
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

                // [บล็อก: ส่งแจ้งเตือนเข้ากระดิ่ง (boxnotifications) เมื่ออาจารย์/เจ้าหน้าที่ยกเลิกคำสั่งให้นักศึกษาแก้ไข]
                if (Schema::hasTable('boxnotifications')) {
                    $actorId = session('id');
                    $actorRole = $isOfficerUser ? session('role') : 'teacher';
                    $cancelNotifType = $isOfficerUser ? 'officer_cancel_revision' : 'cancel_revision';
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $actorId,
                        $actorRole,
                        $doc->project_id,
                        $cancelNotifType,
                        null,
                        null,
                        null,
                        $userName,
                        $actorId,
                        $actorRole
                    );
                    $stdMembers = DB::table('project_members')->where('project_id', $doc->project_id)->get();
                    foreach ($stdMembers as $m) {
                        $stdUser = DB::table('student')->where('student_id', $m->student_id)->first();
                        if ($stdUser) {
                            \App\Http\Controllers\Boxnotificationcontroller::send(
                                $stdUser->id,
                                'student',
                                $doc->project_id,
                                $cancelNotifType,
                                null,
                                null,
                                null,
                                $userName,
                                $actorId,
                                $actorRole
                            );
                        }
                    }
                }

                $projLogTitle = DB::table('projects')->where('id', $doc->project_id)->value('title_th') ?? ("ID {$doc->project_id}");
                \App\Models\SystemLogmodel::record(
                    'document_revision',
                    "{$userName} ({$roleLabel}) ยกเลิกคำสั่งแก้ไขเล่มโครงงาน ({$projLogTitle})",
                    session('id'),
                    $userRole,
                    $userName
                );

                $flashMsg = "คุณ {$userName} ({$roleLabel}) ได้ยกเลิกคำสั่งแก้ไขเล่มโครงงานแล้ว" . (!$hasRemainingActiveRevs ? ' (สถานะเล่มกลับสู่สถานะส่งตรวจเรียบร้อย)' : '');
                session()->flash('result', 'warning');
                session()->flash('message', $flashMsg);

                return response()->json([
                    'success' => true,
                    'message' => $flashMsg,
                    'revision_requests' => $revRequests,
                ]);
            } elseif ($action === 'reply') {
                // ตอบกลับคอมเมนต์เดิม
                $commentId = $request->input('comment_id');
                $message = trim((string) $request->input('message', ''));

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
                            'id' => 'rep_' . $now . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                            'user_id' => (string) $userId,
                            'user_name' => (string) $userName,
                            'user_role' => (string) $userRole,
                            'user_avatar' => $userAvatar,
                            'message' => $message,
                            'created_at' => $formattedNow,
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
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

                // แจ้งเตือนกระดิ่งเมื่อมีการตอบกลับความคิดเห็นในเอกสาร (ไม่ส่งอีเมล)
                $this->notifyDocComment($doc->project_id, $userRole, $userName, $message);
            } elseif ($action === 'toggle_resolve') {
                /*
                 * |--------------------------------------------------------------------------
                 * | บล็อก: สลับสถานะคำสั่งแก้ (แก้ไขแล้วส่วนนี้ <-> รอแก้ไข)
                 * |--------------------------------------------------------------------------
                 * | • ทำงานก่อน: ฝั่งไคลเอนต์ยิง POST action: toggle_resolve เข้ามา
                 * | • ทำงาน: ตรวจสอบสิทธิ์ (เฉพาะนักศึกษาเท่านั้น หากเป็นอาจารย์จะถูกบล็อก)
                 * |          และตรวจสอบว่าข้อความต้องเป็นประเภท revision_request เท่านั้น
                 * | • ทำงานต่อ: บันทึกข้อมูลลง documents.comments และคืนค่าสถิติอัปเดตกลับไป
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
                                'id' => (string) $userId,
                                'name' => (string) $userName,
                                'role' => (string) $userRole,
                                'at' => $formattedNow,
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
                    'comments' => json_encode($comments, JSON_UNESCAPED_UNICODE),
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
                'success' => true,
                'comments' => $comments,
                'total_count' => count($comments),
                'pending_count' => $pendingCount,
                'resolved_count' => $resolvedCount,
                'feedback_count' => $feedbackCount,
                'current_user' => [
                    'id' => $userId,
                    'name' => $userName,
                    'role' => $userRole,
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
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 15: บันทึกสถานะส่งคืนแก้ไขลงในประวัติเวอร์ชันปัจจุบัน (โดยไม่ขยับเลขเวอร์ชัน)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: อาจารย์กดสั่งส่งกลับไปแก้ไข (action: request_revision หรือ comment type: revision_request)
     * | • ทำงาน: บันทึกข้อมูลและข้อคิดเห็นของอาจารย์ที่สั่งแก้ไขลงในประวัติเวอร์ชันปัจจุบัน
     * |          โดยยังไม่สร้างไฟล์ Snapshot ใหม่ และยังไม่ขยับเลขเวอร์ชันขึ้น
     * |          (เวอร์ชันใหม่จะถูกสร้างขึ้นเมื่อนักศึกษาแก้ไขเนื้อหาและกดยืนยันส่งตรวจรอบใหม่)
     * | • ทำงานต่อ: ส่งข้อมูล version_history กลับไปอัปเดตลงตาราง documents และซิงค์ลง document_versions
     */
    private function markVersionReturnedForRevision($doc, string $reason, string $teacherName, string $formattedNow, string $roleLabel = 'อาจารย์ที่ปรึกษา'): array
    {
        if (!Schema::hasColumn('documents', 'version_history')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->json('version_history')->nullable()->after('comments');
            });
        }

        $curVer = (int) ($doc->current_version ?? 1);
        $rawHistory = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        $history = is_array($rawHistory) ? $rawHistory : [];

        $teacherId = (string) session('id');
        $revItem = [
            'teacher_id' => session('id'),
            'teacher_name' => $teacherName,
            'role_label' => $roleLabel,
            'reason' => $reason,
            'at' => $formattedNow,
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
                'version' => $curVer,
                'status' => 'returned_for_revision',
                'status_label' => 'ส่งคืนให้แก้ไข',
                'reason' => $reason,
                'teacher_name' => $teacherName,
                'at' => $formattedNow,
                'revisions' => [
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
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 16: ซิงค์ประวัติเวอร์ชันลงตาราง document_versions ในฐานข้อมูล
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: createVersionSnapshotOnRevision() จัดการไฟล์ Snapshot สำเร็จ
     * | • ทำงาน: สร้างตารางอัตโนมัติหากยังไม่มี และบันทึก/อัปเดตข้อมูลเวอร์ชันลงตาราง document_versions
     * | • ทำงานต่อ: ส่งผลลัพธ์กลับไปให้ระบบทำงานต่ออย่างต่อเนื่อง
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
                            'file_path' => $resolvedPath,
                            'file_size' => $resolvedSize,
                            'teacher_reviews' => json_encode($mergedReviews, JSON_UNESCAPED_UNICODE),
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('document_versions')->insert([
                        'document_id' => $doc->id,
                        'project_id' => $doc->project_id,
                        'version_number' => $versionNumber,
                        'file_path' => $resolvedPath,
                        'file_size' => $resolvedSize,
                        'teacher_reviews' => json_encode($mergedReviews, JSON_UNESCAPED_UNICODE),
                        'submitted_at' => $submittedAt ?: $doc->submitted_at,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('syncDocumentVersionsTable error: ' . $e->getMessage());
        }
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนที่ 17: สร้างเวอร์ชันใหม่โดยใช้เนื้อหาจากเวอร์ชันต้นแบบ (Create Version From Base)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษากดปุ่ม "สร้างเวอร์ชันใหม่จาก v{X}" บนหน้า Dashboard หรือ Collabora
     * | • การทำงาน: 1. ตรวจสอบความปลอดภัย: ห้ามสร้างเวอร์ชันใหม่หากเล่มกำลังอยู่ระหว่างส่งตรวจให้อาจารย์ หรืออนุมัติผ่านแล้ว
     * |             2. ค้นหาไฟล์สำเนาของเวอร์ชันต้นแบบ (Base Version)
     * |             3. สำรองไฟล์ทำงานเดิมเข้า versions/v{curVer}_...docx ก่อน (ถ้ายังไม่มี)
     * |             4. คำนวณเลขเวอร์ชันถัดไป ($nextVer = max(เวอร์ชันที่มีทั้งหมด) + 1)
     * |             5. นำเนื้อหาจากเวอร์ชันต้นแบบมาใส่เป็นไฟล์ทำงานปัจจุบัน ($masterPath)
     * |             6. สำรองไฟล์เวอร์ชันใหม่เข้า versions/v{nextVer}_...docx ทันที (มีไฟล์ถึงเวอร์ชันล่าสุดเสมอ)
     * |             7. อัปเดตสถานะ documents เป็น current_version = $nextVer, status = 'draft', reset approvals
     * |             8. ซิงค์ลงตาราง document_versions และ version_history
     * | • ทำงานต่อ: ส่ง JSON ตอบกลับพร้อม redirect_url ไปที่ Collabora เพื่อเริ่มพิมพ์งานในเวอร์ชันใหม่ทันที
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
            $lockedStatuses = ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved'];
            if (in_array($doc->status, $lockedStatuses)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่สามารถสร้างเวอร์ชันใหม่ได้ในขณะที่เอกสารอยู่ระหว่างการส่งตรวจหรือได้รับการอนุมัติแล้ว',
                ], 403);
            }

            $cleanV = (int) ltrim($version, 'vV');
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

            // ค้นหาสำรองด้วย pattern glob ในโฟลเดอร์ versions (รองรับทั้ง .odt และ .docx)
            if (!file_exists($snapshotFile)) {
                $matches = array_merge(
                    glob($versionsDir . DIRECTORY_SEPARATOR . "v{$cleanV}_*.odt") ?: [],
                    glob($versionsDir . DIRECTORY_SEPARATOR . "v{$cleanV}_*.docx") ?: []
                );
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
            // พร้อมขยับ wopi_epoch เพื่อให้ Collabora สร้างเซสชันใหม่และโหลดเนื้อหาที่เพิ่งโคลนจากดิสก์ทันที
            if (!Schema::hasColumn('documents', 'wopi_epoch')) {
                Schema::table('documents', function (Blueprint $table) {
                    $table->unsignedInteger('wopi_epoch')->default(1);
                });
            }
            $nextEpoch = (int)($doc->wopi_epoch ?? 1) + 1;

            $docUpdateData = [
                'status' => 'draft',
                'submission_approvals' => '[]',
                'wopi_epoch'           => $nextEpoch,
                'updated_at' => now(),
            ];
            DB::table('documents')->where('id', $doc->id)->update($docUpdateData);

            $studentName = session('name') ?? 'นักศึกษา';
            Log::info("Student {$studentName} restored main document content from snapshot v{$cleanV} for project ID: {$docInfo['project_id']}");

            return response()->json([
                'success' => true,
                'message' => "กู้คืนเนื้อหาจากเวอร์ชัน {$cleanV} มายังเอกสารหลักเรียบร้อยแล้ว!",
                'base_version' => $cleanV,
                'redirect_url' => route('collabora.index'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error restoring student document version: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการกู้คืนเอกสาร: ' . $e->getMessage(),
            ], 500);
        }
    }

    /*
     * |--------------------------------------------------------------------------
     * | ก้อนฟังก์ชัน: ส่งแจ้งเตือนคำสั่งแก้ไขไปยังนักศึกษาในกลุ่ม (Notification & Email)
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: อาจารย์ หรือเจ้าหน้าที่ กดยืนยันส่งเล่มกลับไปให้นักศึกษาแก้ไข (handleComments)
     * | • การทำงาน: 1. ส่ง In-App Notification ลงตาราง boxnotifications ให้สมาชิกทุกคนในโครงงานนี้
     * |             2. ส่งอีเมลแจ้งเตือนไปยังอีเมลของนักศึกษาทุกคน พร้อมระบุข้อความ/เหตุผลที่สั่งแก้
     * |             3. บันทึกประวัติกิจกรรมลงตาราง system_logs
     * | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตสถานะหน้าจอ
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

            $isOfficerRevision = ($roleLabel === 'เจ้าหน้าที่');
            $notifType = $isOfficerRevision ? 'officer_revision' : 'revision';
            $notifTitle = $isOfficerRevision ? 'เจ้าหน้าที่ส่งเล่มกลับมาให้คุณแก้ไข' : 'อาจารย์ส่งเล่มกลับมาให้แก้ไข';
            $mailSubject = $isOfficerRevision
                ? "แจ้งเตือนเจ้าหน้าที่ส่งเล่มโครงงานกลับมาให้แก้ไข — {$projectTitle}"
                : "แจ้งเตือนอาจารย์ส่งเล่มโครงงานกลับมาให้แก้ไข — {$projectTitle}";

            foreach ($students as $std) {
                // 1. ส่งการแจ้งเตือนลงกระดิ่ง In-App Notification
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $std->id,
                    'student',
                    $projectId,
                    $notifType,
                    $notifTitle,
                    $projectTitle,
                    $reviewUrl,
                    $userName
                );

                // 2. ส่งอีเมลแจ้งเตือนไปยังนักศึกษา (หากระบุอีเมลไว้ในระบบ)
                if (!empty($std->email) && filter_var($std->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $studentEmail = $std->email;
                        $studentName = $std->name;

                        Mail::send([], [], function ($message) use ($studentEmail, $studentName, $userName, $roleLabel, $isOfficerRevision, $mailSubject, $projectTitle, $reason, $reviewUrl) {
                            $html = view('theme.massage_send_mail', [
                                'mailType' => 'revision',
                                'isOfficerRevision' => $isOfficerRevision,
                                'roleLabel' => $roleLabel,
                                'studentName' => $studentName,
                                'teacherName' => "{$userName} ({$roleLabel})",
                                'projectTitle' => $projectTitle,
                                'reason' => $reason,
                                'reviewUrl' => $reviewUrl,
                            ])->render();

                            $message
                                ->to($studentEmail)
                                ->subject($mailSubject)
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
            Log::error('Error in notifyStudentsForRevision: ' . $e->getMessage());
        }
    }

    /**
     * [บล็อกแจ้งเตือน: แจ้งความคิดเห็นหรือการตอบกลับทั่วไปในเอกสาร Collabora ผ่าน Box Notification (ไม่ส่งอีเมล)]
     * • ก่อนหน้า: บันทึกคอมเมนต์ทั่วไป (feedback) หรือการตอบกลับ (reply) ลง documents.comments เรียบร้อยแล้ว
     * • การทำงาน: ถ้านักศึกษาพิมพ์ -> แจ้งอาจารย์ที่ปรึกษาทุกคนในโครงงาน, ถ้าอาจารย์/เจ้าหน้าที่/แอดมินพิมพ์ -> แจ้งนักศึกษาทุกคนในโครงงาน
     * • ถัดไป: คืน JSON รายการคอมเมนต์กลับไปยังหน้า Collabora
     */
    private function notifyDocComment($projectId, $senderRole, $senderName, $messageText)
    {
        try {
            if (!Schema::hasTable('boxnotifications')) {
                return;
            }
            $project = DB::table('projects')->where('id', $projectId)->first();
            if (!$project) {
                return;
            }
            $pTitle  = $project->title_th ?? 'โครงงาน';
            $snippet = mb_strlen($messageText) > 90
                ? mb_substr($messageText, 0, 90) . '...'
                : $messageText;

            if ($senderRole === 'student') {
                // นักศึกษาพิมพ์คอมเมนต์/ตอบกลับ -> แจ้งอาจารย์ที่ปรึกษาและกรรมการในโครงงาน
                $advisorIds = array_filter([
                    $project->advisor_president_id ?? null,
                    $project->advisor_committee_1_id ?? null,
                    $project->advisor_committee_2_id ?? null,
                ]);
                if (Schema::hasTable('project_special_advisors')) {
                    $saIds = DB::table('project_special_advisors')
                        ->where('project_id', $projectId)
                        ->whereNotNull('admin_id')
                        ->pluck('admin_id')
                        ->toArray();
                    $advisorIds = array_merge($advisorIds, $saIds);
                }
                $advisorIds = array_values(array_unique(array_map('intval', $advisorIds)));

                foreach ($advisorIds as $advId) {
                    if ($advId <= 0) continue;
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $advId,
                        'teacher',
                        $projectId,
                        'doc_comment',
                        'ความคิดเห็นใหม่จากนักศึกษาในโครงงาน ' . $pTitle,
                        $senderName . ': "' . $snippet . '"',
                        url('/pc-csmju/teacher/collabora/' . $projectId),
                        $senderName,
                        session('id'),
                        'student'
                    );
                }
            } else {
                // อาจารย์/เจ้าหน้าที่/แอดมินพิมพ์คอมเมนต์/ตอบกลับ -> แจ้งนักศึกษาทุกคนในโครงงาน
                $stdMembers = DB::table('project_members')
                    ->join('student', 'project_members.student_id', '=', 'student.student_id')
                    ->where('project_members.project_id', $projectId)
                    ->pluck('student.id');

                foreach ($stdMembers as $sId) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $sId,
                        'student',
                        $projectId,
                        'doc_comment',
                        'ความคิดเห็นใหม่ในเอกสารโครงงาน ' . $pTitle,
                        $senderName . ': "' . $snippet . '"',
                        url('/collabora/' . $projectId),
                        $senderName,
                        session('id'),
                        $senderRole
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('notifyDocComment failed: ' . $e->getMessage());
        }
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชัน: นำเข้าไฟล์ .odt จากภายนอกมาเป็นเอกสารหลัก (สำรองไฟล์เดิมเป็น "เวอร์ชันก่อนนำไฟล์เข้า")
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษาเลือกไฟล์ .odt และกดยืนยันในหน้า Student Dashboard
     * | • ทำงาน: 1. ตรวจสอบสิทธิ์/สถานะเอกสาร และโครงสร้าง ZIP .odt (mimetype + content.xml)
     * |          2. สำรองไฟล์เอกสารหลักเดิมเก็บไว้ใน versions/ พร้อมบันทึกเป็น "เวอร์ชันก่อนนำไฟล์เข้า"
     * |          3. เขียนไฟล์ .odt ใหม่ทับเป็นเอกสารหลัก (LOCK_EX) และย่อภาพระดับ Full HD อัตโนมัติ
     * | • ทำงานต่อ: บันทึก Log (document_import) และตอบกลับ JSON เพื่อรีโหลดหน้า Dashboard
     */
    public function importOdt(Request $request)
    {
        $docInfo = $this->resolveDocumentInfo($request, null, true);
        if (empty($docInfo['full_path'])) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเอกสารโครงงานของกลุ่ม'], 404);
        }

        $lockedStatuses = ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish'];
        if (in_array($docInfo['status'] ?? 'draft', $lockedStatuses, true)) {
            return response()->json([
                'success' => false,
                'message' => 'เอกสารอยู่ระหว่างส่งตรวจหรืออนุมัติแล้ว ไม่สามารถนำเข้าไฟล์ทับได้',
            ], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'odt_file' => 'required|file|max:102400',
        ], [
            'odt_file.required' => 'กรุณาเลือกไฟล์ .odt ที่ต้องการนำเข้า',
            'odt_file.max'      => 'ขนาดไฟล์ต้องไม่เกิน 100 MB',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $file = $request->file('odt_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'odt') {
            return response()->json(['success' => false, 'message' => 'อนุญาตให้นำเข้าเฉพาะไฟล์นามสกุล .odt เท่านั้น'], 422);
        }

        // ตรวจสอบความถูกต้องของโครงสร้าง ZIP .odt ก่อนสำรองและเขียนทับไฟล์จริง
        $tmpPath = $file->getRealPath();
        $zip = new \ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            return response()->json(['success' => false, 'message' => 'ไฟล์ .odt เสียหายหรือไม่ใช่ไฟล์ OpenDocument ที่ถูกต้อง'], 422);
        }
        $mimetype = trim((string) ($zip->getFromName('mimetype') ?: ''));
        $hasContentXml = ($zip->locateName('content.xml') !== false);
        $zip->close();

        if (!str_starts_with($mimetype, 'application/vnd.oasis.opendocument.text') || !$hasContentXml) {
            return response()->json(['success' => false, 'message' => 'ไฟล์นี้ไม่ใช่เอกสารข้อความ .odt ที่ถูกต้อง'], 422);
        }

        $bytes = file_get_contents($tmpPath);
        if ($bytes === false || strlen($bytes) === 0) {
            return response()->json(['success' => false, 'message' => 'ไม่สามารถอ่านเนื้อหาไฟล์ที่อัปโหลดได้'], 500);
        }

        $currentPath = $docInfo['full_path'];
        $dir = dirname($currentPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $originalName = $file->getClientOriginalName();
        $backupVer = null;

        // 1. สำรองไฟล์เอกสารหลักเดิมเก็บเป็น "เวอร์ชันก่อนนำไฟล์เข้า" ในโฟลเดอร์ versions/ และฐานข้อมูล
        if (file_exists($currentPath) && filesize($currentPath) > 0 && !empty($docInfo['project_id'])) {
            $doc = DB::table('documents')->where('project_id', $docInfo['project_id'])->first();
            if ($doc) {
                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                $history = is_array($rawHist) ? $rawHist : [];

                $maxHistVer = 0;
                foreach ($history as $h) {
                    $v = (int) ($h['version'] ?? 0);
                    if ($v > $maxHistVer) $maxHistVer = $v;
                }
                $maxTableVer = 0;
                if (Schema::hasTable('document_versions')) {
                    $maxTableVer = (int) (DB::table('document_versions')->where('document_id', $doc->id)->max('version_number') ?? 0);
                }
                $backupVer = max($maxHistVer, $maxTableVer, 0) + 1;

                $versionsDir = $dir . DIRECTORY_SEPARATOR . 'versions';
                if (!is_dir($versionsDir)) {
                    @mkdir($versionsDir, 0777, true);
                }

                $snapshotFileName = "v{$backupVer}_" . basename($currentPath);
                $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . $snapshotFileName;
                @copy($currentPath, $snapshotTarget);

                $relativeSnapshotPath = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $snapshotTarget);
                $relativeSnapshotPath = str_replace('\\', '/', $relativeSnapshotPath);

                $studentName = session('name') ?? 'นักศึกษา';
                $nowStr = now()->format('Y-m-d H:i:s');
                $history[] = [
                    'version'      => $backupVer,
                    'status'       => 'backup_before_import',
                    'status_label' => "เอกสารก่อน {$studentName} นำเข้าไฟล์",
                    'actor_name'   => $studentName,
                    'submitted_at' => $nowStr,
                    'created_at'   => $nowStr,
                    'file_path'    => $relativeSnapshotPath,
                    'revisions'    => [],
                    'note'         => "สำรองอัตโนมัติก่อน {$studentName} นำเข้าไฟล์ {$originalName}",
                ];

                $docUpdate = [
                    'current_version' => $backupVer,
                    'updated_at'      => now(),
                ];
                if (Schema::hasColumn('documents', 'wopi_epoch')) {
                    $docUpdate['wopi_epoch'] = (int)($doc->wopi_epoch ?? 1) + 1;
                }
                if (Schema::hasColumn('documents', 'version_history')) {
                    $docUpdate['version_history'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                }
                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

                if (Schema::hasTable('document_versions')) {
                    $fileSize = file_exists($snapshotTarget) ? filesize($snapshotTarget) : filesize($currentPath);
                    $this->syncDocumentVersionsTable($doc, $backupVer, $relativeSnapshotPath, $fileSize, [], now());
                }
            }
        }

        // 2. เขียนไฟล์ .odt ใหม่ทับเป็นเอกสารหลัก
        $targetOdtPath = $dir . DIRECTORY_SEPARATOR . pathinfo($currentPath, PATHINFO_FILENAME) . '.odt';
        file_put_contents($targetOdtPath, $bytes, LOCK_EX);

        // หากเดิมกลุ่มเคยใช้ .docx ให้ลบไฟล์ .docx เก่าออกเพื่อไม่ให้ค้างซ้ำซ้อน (สำรองไว้ใน versions/ แล้ว)
        if (strtolower(pathinfo($currentPath, PATHINFO_EXTENSION)) === 'docx' && file_exists($currentPath) && $currentPath !== $targetOdtPath) {
            @unlink($currentPath);
        }

        // 3. ย่อความละเอียดรูปภาพภายในไฟล์ที่นำเข้าให้เป็นระดับ Full HD (1920px) อัตโนมัติ
        try {
            $this->compressDocumentImages($targetOdtPath);
        } catch (\Throwable $e) {
            Log::warning('importOdt compressDocumentImages error: ' . $e->getMessage());
        }

        if (!empty($docInfo['project_id'])) {
            DB::table('documents')
                ->where('project_id', $docInfo['project_id'])
                ->update(['updated_at' => now()]);
        }

        $studentName = session('name') ?? 'นักศึกษา';
        $studentId = session('student_id') ?? '';
        $docTitle = $docInfo['display_title'] ?? basename($targetOdtPath);
        $verText = $backupVer ? " และสำรองไฟล์เดิมเป็น v{$backupVer} (เวอร์ชันก่อนนำไฟล์เข้า)" : '';
        \App\Models\SystemLogmodel::record(
            'document_import',
            "นักศึกษา {$studentName} ({$studentId}) นำเข้าไฟล์ .odt \"{$originalName}\" เป็นเอกสารหลัก \"{$docTitle}\"{$verText}"
        );

        return response()->json([
            'success'        => true,
            'backup_version' => $backupVer,
            'message'        => $backupVer
                ? "นำเข้าไฟล์ .odt สำเร็จแล้ว (สำรองไฟล์เดิมไว้เป็นเวอร์ชัน v{$backupVer} — เวอร์ชันก่อนนำไฟล์เข้า)"
                : 'นำเข้าไฟล์ .odt เป็นเอกสารหลักเรียบร้อยแล้ว',
        ]);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชัน: รีเซ็ตเอกสารหลักกลับเป็นแม่แบบเริ่มต้น (สำรองไฟล์เดิมเป็น "เวอร์ชันก่อนรีเซ็ตแม่แบบ")
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: นักศึกษากดปุ่ม "รีเซ็ตเป็นแม่แบบ" และกดยืนยันในหน้า Student Dashboard
     * | • ทำงาน: 1. ตรวจสอบสิทธิ์/สถานะเอกสาร และค้นหาไฟล์แม่แบบหลักใน public/document/template/
     * |          2. สำรองไฟล์เอกสารหลักเดิมเก็บไว้ใน versions/ พร้อมบันทึกเป็น "เวอร์ชันก่อนรีเซ็ตแม่แบบ"
     * |          3. คัดลอกไฟล์แม่แบบหลักมาทับเป็นเอกสารหลักใหม่ทันที
     * | • ทำงานต่อ: บันทึก Log (document_reset) และตอบกลับ JSON เพื่อรีโหลดหน้า Dashboard
     */
    public function resetToTemplate(Request $request)
    {
        $docInfo = $this->resolveDocumentInfo($request, null, true);
        if (empty($docInfo['full_path'])) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเอกสารโครงงานของกลุ่ม'], 404);
        }

        $lockedStatuses = ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish'];
        if (in_array($docInfo['status'] ?? 'draft', $lockedStatuses, true)) {
            return response()->json([
                'success' => false,
                'message' => 'เอกสารอยู่ระหว่างส่งตรวจหรืออนุมัติแล้ว ไม่สามารถรีเซ็ตเอกสารได้',
            ], 403);
        }

        $odtTemplate = public_path('document/template/testtemplate.odt');
        $docxTemplate = public_path('document/template/testtemplate.docx');
        $masterTemplate = file_exists($odtTemplate) ? $odtTemplate : $docxTemplate;

        if (!file_exists($masterTemplate)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบไฟล์แม่แบบตั้งต้นในระบบ (testtemplate.odt / testtemplate.docx)',
            ], 404);
        }

        $currentPath = $docInfo['full_path'];
        $dir = dirname($currentPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $backupVer = null;

        // 1. สำรองไฟล์เอกสารหลักเดิมเก็บไว้ใน versions/ ก่อนรีเซ็ตเป็นแม่แบบใหม่
        if (file_exists($currentPath) && filesize($currentPath) > 0 && !empty($docInfo['project_id'])) {
            $doc = DB::table('documents')->where('project_id', $docInfo['project_id'])->first();
            if ($doc) {
                $rawHist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                $history = is_array($rawHist) ? $rawHist : [];

                $maxHistVer = 0;
                foreach ($history as $h) {
                    $v = (int) ($h['version'] ?? 0);
                    if ($v > $maxHistVer) $maxHistVer = $v;
                }
                $maxTableVer = 0;
                if (Schema::hasTable('document_versions')) {
                    $maxTableVer = (int) (DB::table('document_versions')->where('document_id', $doc->id)->max('version_number') ?? 0);
                }
                $backupVer = max($maxHistVer, $maxTableVer, 0) + 1;

                $versionsDir = $dir . DIRECTORY_SEPARATOR . 'versions';
                if (!is_dir($versionsDir)) {
                    @mkdir($versionsDir, 0777, true);
                }

                $snapshotFileName = "v{$backupVer}_" . basename($currentPath);
                $snapshotTarget = $versionsDir . DIRECTORY_SEPARATOR . $snapshotFileName;
                @copy($currentPath, $snapshotTarget);

                $relativeSnapshotPath = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $snapshotTarget);
                $relativeSnapshotPath = str_replace('\\', '/', $relativeSnapshotPath);

                $studentName = session('name') ?? 'นักศึกษา';
                $nowStr = now()->format('Y-m-d H:i:s');
                $history[] = [
                    'version'      => $backupVer,
                    'status'       => 'backup_before_reset',
                    'status_label' => "เอกสารก่อน {$studentName} กดรีเซ็ตแม่แบบ",
                    'actor_name'   => $studentName,
                    'submitted_at' => $nowStr,
                    'created_at'   => $nowStr,
                    'file_path'    => $relativeSnapshotPath,
                    'revisions'    => [],
                    'note'         => "สำรองอัตโนมัติก่อน {$studentName} รีเซ็ตเอกสารกลับเป็นแม่แบบเริ่มต้น",
                ];

                $docUpdate = [
                    'current_version' => $backupVer,
                    'updated_at'      => now(),
                ];
                if (Schema::hasColumn('documents', 'wopi_epoch')) {
                    $docUpdate['wopi_epoch'] = (int)($doc->wopi_epoch ?? 1) + 1;
                }
                if (Schema::hasColumn('documents', 'version_history')) {
                    $docUpdate['version_history'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                }
                DB::table('documents')->where('id', $doc->id)->update($docUpdate);

                if (Schema::hasTable('document_versions')) {
                    $fileSize = file_exists($snapshotTarget) ? filesize($snapshotTarget) : filesize($currentPath);
                    $this->syncDocumentVersionsTable($doc, $backupVer, $relativeSnapshotPath, $fileSize, [], now());
                }
            }
        }

        // 2. คัดลอกไฟล์แม่แบบหลักมาทับเป็นเอกสารหลักใหม่
        $templateExt = strtolower(pathinfo($masterTemplate, PATHINFO_EXTENSION) ?: 'odt');
        $targetPath = $dir . DIRECTORY_SEPARATOR . pathinfo($currentPath, PATHINFO_FILENAME) . '.' . $templateExt;
        copy($masterTemplate, $targetPath);
        $this->convertThaiDistributedToJustified($targetPath);

        // หากนามสกุลเดิมต่างจากแม่แบบใหม่ ให้ลบไฟล์เก่าที่ค้างซ้ำซ้อนออก (สำรองไว้ใน versions/ แล้ว)
        if (file_exists($currentPath) && $currentPath !== $targetPath) {
            @unlink($currentPath);
        }

        if (!empty($docInfo['project_id'])) {
            DB::table('documents')
                ->where('project_id', $docInfo['project_id'])
                ->update(['updated_at' => now()]);
        }

        $studentName = session('name') ?? 'นักศึกษา';
        $studentId = session('student_id') ?? '';
        $docTitle = $docInfo['display_title'] ?? basename($targetPath);
        $verText = $backupVer ? " (สำรองไฟล์เดิมเป็น v{$backupVer} — เวอร์ชันก่อนรีเซ็ตแม่แบบ)" : '';
        \App\Models\SystemLogmodel::record(
            'document_reset',
            "นักศึกษา {$studentName} ({$studentId}) รีเซ็ตเอกสารหลัก \"{$docTitle}\" กลับเป็นแม่แบบเริ่มต้น{$verText}"
        );

        return response()->json([
            'success'        => true,
            'backup_version' => $backupVer,
            'message'        => $backupVer
                ? "รีเซ็ตเอกสารกลับเป็นแม่แบบเริ่มต้นแล้ว (สำรองไฟล์เดิมไว้เป็นเวอร์ชัน v{$backupVer})"
                : 'รีเซ็ตเอกสารกลับเป็นแม่แบบเริ่มต้นเรียบร้อยแล้ว',
        ]);
    }
}
