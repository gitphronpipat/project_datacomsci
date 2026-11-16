<?php

namespace App\Http\Controllers\officer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Collaboracontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้าตรวจเอกสาร Collabora Online สำหรับเจ้าหน้าที่ (View-Only Mode)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกเมนู "ตรวจเอกสาร (Word)" หรือคลิกปุ่ม "เปิดตรวจเอกสาร" จากหน้า Dashboard
    | • ทำงาน: 1. ตรวจสอบข้อมูลโครงงานและสมาชิกกลุ่ม
    |          2. ตรวจสอบว่านักศึกษาสร้างไฟล์เอกสารขึ้นมาหรือยัง
    |             - หากยังไม่สร้าง: แสดงหน้าแจ้งเตือนพร้อมข้อมูลกลุ่ม
    |             - หากสร้างแล้ว: ส่ง Token พิเศษ (tch_) เปิด Collabora ในโหมด View-Only (ห้ามแก้ไข)
    |          3. ตรวจสอบสถานะว่าอยู่ในรอบสอบ 50% หรือสอบเล่ม 100% เพื่อกำหนดปุ่ม "อนุมัติผ่านสอบ 50%" หรือ "อนุมัติผ่านเล่มโครงงาน"
    | • ทำงานต่อ: ส่งข้อมูลเรนเดอร์ผ่าน View officer/index -> officer/page_collabora
    */
    public function editor(Request $request, $id = null)
    {
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();

        // ระบุบทบาทหน้าที่รับผิดชอบของเจ้าหน้าที่แต่ละท่าน:
        // 1. น.ส.สุภาพรรณ อนุตรกุล (supaphan) -> ดูแลเฉพาะ "โครงงานทั่วไป (project)"
        // 2. น.ส.พัชรี ยางยืน (patcharee) -> ดูแลเฉพาะ "สหกิจศึกษา (coop)"
        $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
        $officerName = (string)(session('name') ?? ($officer->name ?? ''));
        $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
        $allowedType = $isCoopOfficer ? 'coop' : 'project';
        $dutyLabel = $isCoopOfficer ? 'สหกิจศึกษา' : 'โครงงานทั่วไป';

        // 1. ดึงเฉพาะโครงงานที่อยู่ในสายงานความรับผิดชอบ เพื่อใช้ใน Dropdown สลับโครงงาน
        $officerProjects = DB::table('projects')
            ->where('status_project', '!=', 'cancel')
            ->where('type', $allowedType)
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        if ($officerProjects->isEmpty()) {
            return view('officer.index', [
                'title'             => 'ตรวจเอกสารเล่มโครงงาน | เจ้าหน้าที่',
                'content'           => 'officer.page_collabora',
                'active_menu'       => 'document',
                'officer'           => $officer,
                'noProjects'        => true,
                'isDocumentCreated' => false,
                'canApprove'        => false,
                'currentStage'      => 'none',
                'currentStageLabel' => '-',
                'approveBtnLabel'   => 'อนุมัติผ่านโครงงาน',
                'canRevoke'         => false,
                'revokeStageLabel'  => '',
                'dutyLabel'         => $dutyLabel,
            ]);
        }

        // ดึงข้อมูลสถานะเอกสารและจำนวนสมาชิกให้กับทุกโครงงานเพื่อนำไปแสดงผลใน Dropdown และการ์ดเลือก
        foreach ($officerProjects as $op) {
            $op->document = DB::table('documents')->where('project_id', $op->id)->first();
            $op->members_count = DB::table('project_members')->where('project_id', $op->id)->count();
        }

        // 2. ตรวจสอบว่ามีการระบุโครงงานเป้าหมายหรือไม่ (จาก query id หรือ project_id หรือ parameter $id)
        $targetProjectId = $request->query('id') ?? $request->query('project_id') ?? $id;

        // ถ้าไม่ได้ระบุ id มา ให้แสดงหน้า Landing State เพื่อให้เจ้าหน้าที่เลือกโครงงานก่อน เหมือนของอาจารย์
        if (!$targetProjectId) {
            return view('officer.index', [
                'title'             => 'เลือกโครงงานเพื่อตรวจเอกสาร | เจ้าหน้าที่',
                'content'           => 'officer.page_collabora',
                'active_menu'       => 'document',
                'officer'           => $officer,
                'officerProjects'   => $officerProjects,
                'needsSelection'    => true,
                'noProjects'        => false,
                'isDocumentCreated' => false,
                'canApprove'        => false,
                'currentStage'      => 'none',
                'currentStageLabel' => '-',
                'approveBtnLabel'   => 'อนุมัติผ่านโครงงาน',
                'canRevoke'         => false,
                'revokeStageLabel'  => '',
                'dutyLabel'         => $dutyLabel,
            ]);
        }

        $project = $officerProjects->firstWhere('id', (int)$targetProjectId);

        // หากระบุ id มาแต่ไม่พบในรายการโครงงานที่เจ้าหน้าที่รับผิดชอบ
        if (!$project) {
            return view('officer.index', [
                'title'             => 'เลือกโครงงานเพื่อตรวจเอกสาร | เจ้าหน้าที่',
                'content'           => 'officer.page_collabora',
                'active_menu'       => 'document',
                'officer'           => $officer,
                'officerProjects'   => $officerProjects,
                'needsSelection'    => true,
                'noProjects'        => false,
                'isDocumentCreated' => false,
                'notFoundProject'   => true,
                'canApprove'        => false,
                'currentStage'      => 'none',
                'currentStageLabel' => '-',
                'approveBtnLabel'   => 'อนุมัติผ่านโครงงาน',
                'canRevoke'         => false,
                'revokeStageLabel'  => '',
                'dutyLabel'         => $dutyLabel,
            ]);
        }

        // 3. ดึงข้อมูลสมาชิกในกลุ่มโครงงาน
        $members = DB::table('project_members')
            ->where('project_members.project_id', $project->id)
            ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
            ->select('project_members.student_id', 'student.name', 'student.profile_picture')
            ->orderBy('project_members.student_id', 'asc')
            ->get();

        // 4. ดึงข้อมูลที่ปรึกษาและกรรมการของโครงงาน
        $advisors = [
            'president'   => DB::table('admins')->where('id', $project->advisor_president_id)->first(),
            'committee_1' => DB::table('admins')->where('id', $project->advisor_committee_1_id)->first(),
            'committee_2' => DB::table('admins')->where('id', $project->advisor_committee_2_id)->first(),
        ];

        // 5. คำนวณหาที่อยู่ไฟล์เอกสารของนักศึกษากลุ่มนี้
        $type = ($project->type === 'coop') ? 'coop' : 'project';
        $rawYear = (int)($project->project_year ?? 0);
        $year = ($rawYear >= 2500) ? (string)$rawYear : (string)(date('Y') + 543);

        $last3Digits = [];
        foreach ($members as $m) {
            $sid = trim($m->student_id);
            $last3Digits[] = strlen($sid) >= 3 ? substr($sid, -3) : $sid;
        }
        $groupFolder = !empty($last3Digits) ? implode('_', $last3Digits) : 'group_' . $project->id;

        $rawTitle = !empty(trim($project->title_th ?? '')) 
            ? trim($project->title_th) 
            : (!empty(trim($project->title_en ?? '')) ? trim($project->title_en) : 'โครงงาน_' . $project->id);

        $cleanTitle = preg_replace('/[\\\\\/:\*\?"<>\|]/', '_', $rawTitle);
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle)) ?: 'project_' . $project->id;

        $relativeFolder = "document/student/{$type}/{$year}/{$groupFolder}";
        $fileName = "{$cleanTitle}.docx";
        $relativeFilePath = "{$relativeFolder}/{$fileName}";
        $fullFilePath = public_path($relativeFilePath);

        // 6. ตรวจสอบสถานะการสร้างเอกสาร
        $docRecord = DB::table('documents')->where('project_id', $project->id)->first();
        $isDocumentCreated = ($docRecord !== null && file_exists($fullFilePath));

        // ตรวจสอบการเปิดดูประวัติเวอร์ชันย้อนหลัง (Snapshot Version)
        $reqVersion = $request->query('version');
        $isSnapshotVersion = false;
        $viewVersion = null;

        if (!empty($reqVersion) && $docRecord) {
            $reqVersionInt = (int)$reqVersion;
            if ($reqVersionInt > 0 && $reqVersionInt < (int)($docRecord->current_version ?? 1)) {
                $snapshotFile = public_path("{$relativeFolder}/versions/v{$reqVersionInt}_{$fileName}");
                if (file_exists($snapshotFile)) {
                    $relativeFilePath = "{$relativeFolder}/versions/v{$reqVersionInt}_{$fileName}";
                    $fullFilePath = $snapshotFile;
                    $isSnapshotVersion = true;
                    $viewVersion = $reqVersionInt;
                }
            }
        }

        // 7. ถ้าเอกสารยังไม่ถูกสร้าง: ส่งสถานะแจ้งเตือนออกไปยังหน้า Blade
        if (!$isDocumentCreated) {
            return view('officer.index', [
                'title'             => 'ตรวจเอกสารเล่มโครงงาน | เจ้าหน้าที่',
                'content'           => 'officer.page_collabora',
                'active_menu'       => 'document',
                'officer'           => $officer,
                'project'           => $project,
                'members'           => $members,
                'advisors'          => $advisors,
                'officerProjects'   => $officerProjects,
                'isDocumentCreated' => false,
                'noProjects'        => false,
                'canApprove'        => false,
                'currentStage'      => 'none',
                'currentStageLabel' => '-',
                'approveBtnLabel'   => 'อนุมัติผ่านโครงงาน',
                'canRevoke'         => false,
                'revokeStageLabel'  => '',
                'dutyLabel'         => $dutyLabel,
            ]);
        }

        // 8. ถ้าเอกสารสร้างแล้ว: สร้าง Stateless Token สำหรับเจ้าหน้าที่ (View-Only Mode)
        // ใช้ prefix tch_ เพื่อให้ WOPI Host ของระบบจัดเป็นโหมดดูอย่างเดียว (Readonly) อัตโนมัติ
        $currentUserId = 'tch_off_' . $officerId;
        $currentUserName = 'เจ้าหน้าที่: ' . ($officer->name ?? 'ฝ่ายวิชาการ');
        $currentUserPic = $officer->profile_picture ?? '';

        $tokenPayload = [
            'u'    => $currentUserId,
            'n'    => $currentUserName,
            'p'    => $currentUserPic,
            'o'    => $request->getSchemeAndHttpHost(),
            't'    => time(),
            'role' => 'officer',
            'mode' => 'view', // บังคับโหมดดูอย่างเดียว
        ];
        $accessToken = 'tch_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $docKey = bin2hex($relativeFilePath);
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission=readonly&lang=th-TH";

        // 9. คำนวณสถานะปุ่มและการตัดสินใจของเจ้าหน้าที่
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ตรวจสอบขั้นตอนและประเภทโครงงานสำหรับปุ่มอนุมัติของเจ้าหน้าที่
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ตรวจสอบว่าอาจารย์ที่ปรึกษากดส่งต่อเอกสารมาให้เจ้าหน้าที่หรือยัง ($isForwardedToOfficer)
        | • ทำงาน: แยกกรณีระหว่าง "สหกิจศึกษา" (อนุมัติรอบเดียวจบ -> success) 
        |   กับ "โครงงานทั่วไป" (รอบ 1: wait -> passed_50, รอบ 2: passed_50 -> success)
        | • ถัดไป: ส่งค่า label และสถานะปุ่ม $canApprove ไปยัง View และ Modal ยืนยันอนุมัติ
        */
        $docStatus = $docRecord->status ?? 'draft';
        $isForwardedToOfficer = ($docStatus === 'forwarded_to_officer');
        $isCoop = ($project->type === 'coop');

        if ($project->status_project === 'success') {
            $currentStage = 'success';
            $currentStageLabel = 'ผ่านโครงงานแล้ว';
            $approveBtnLabel = 'ผ่านโครงงานสมบูรณ์แล้ว';
            $canApprove = false;
        } elseif ($isCoop) {
            // สหกิจศึกษา: ตรวจสอบและอนุมัติรอบเดียวจบ
            $currentStage = 'coop_final';
            $currentStageLabel = 'ตรวจเล่มสหกิจศึกษา';
            $approveBtnLabel = 'อนุมัติผ่านโครงงาน';
            $canApprove = $isForwardedToOfficer && !$isSnapshotVersion;
        } else {
            // โครงงานทั่วไป / การเรียนรู้อิสระ: แบ่งเป็น 2 ขั้นตอน (รอบ 50% และ รอบ 100%)
            if ($project->status_project === 'wait') {
                $currentStage = '50';
                $currentStageLabel = 'การสอบก้าวหน้า 50%';
                $approveBtnLabel = 'อนุมัติผ่านสอบ 50%';
                $canApprove = $isForwardedToOfficer && !$isSnapshotVersion;
            } elseif ($project->status_project === 'passed_50') {
                $currentStage = '100';
                $currentStageLabel = 'การสอบเล่มสมบูรณ์ (100%)';
                $approveBtnLabel = 'อนุมัติผ่านเล่มโครงงาน';
                $canApprove = $isForwardedToOfficer && !$isSnapshotVersion;
            } else {
                $currentStage = 'pending';
                $currentStageLabel = 'รอตรวจ';
                $approveBtnLabel = 'อนุมัติผ่านโครงงาน';
                $canApprove = false;
            }
        }

        // ตรวจสอบสิทธิ์การยกเลิกการอนุมัติ (Revoke Approval) กรณีกดผิดพลาด
        // เงื่อนไข: จะยกเลิกได้เมื่อโครงงานได้รับการอนุมัติแล้วเท่านั้น (และไม่ได้อยู่ในสถานะรอตรวจ $isForwardedToOfficer)
        $canRevoke = false;
        $revokeStageLabel = '';
        if (!$isSnapshotVersion && !$isForwardedToOfficer) {
            if ($isCoop) {
                if ($project->status_project === 'success') {
                    $canRevoke = true;
                    $revokeStageLabel = 'การอนุมัติผ่านเล่มโครงงานสหกิจศึกษา';
                }
            } else {
                if ($project->status_project === 'success') {
                    $canRevoke = true;
                    $revokeStageLabel = 'การอนุมัติผ่านเล่มโครงงานสมบูรณ์ (100%)';
                } elseif ($project->status_project === 'passed_50') {
                    $canRevoke = true;
                    $revokeStageLabel = 'การอนุมัติผ่านการสอบก้าวหน้า 50%';
                }
            }
        }

        // คำนวณเวลาการแก้ไขล่าสุด และเวลาที่ส่งตรวจ
        $updatedTime = !empty($docRecord->updated_at) 
            ? strtotime($docRecord->updated_at) 
            : (file_exists($fullFilePath) ? filemtime($fullFilePath) : null);
        $submittedTime = !empty($docRecord->submitted_at) 
            ? strtotime($docRecord->submitted_at) 
            : null;

        $formatThaiDateTime = function (?int $timestamp) {
            if (!$timestamp) return '-';
            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $d = date('j', $timestamp);
            $m = $thaiMonths[(int)date('n', $timestamp)];
            $y = (int)date('Y', $timestamp) + 543;
            $hi = date('H:i', $timestamp);
            return "{$d} {$m} {$y} เวลา {$hi} น.";
        };

        $lastUpdatedFormatted = $formatThaiDateTime($updatedTime);
        $submittedFormatted = $formatThaiDateTime($submittedTime);

        // ดึงประวัติการสั่งแก้ไขทั้งหมดของเล่มนี้
        $versionHistory = !empty($docRecord->version_history) ? json_decode($docRecord->version_history, true) : [];
        $hasRevisionHistory = false;
        if (is_array($versionHistory)) {
            foreach ($versionHistory as $vh) {
                if (($vh['status'] ?? '') === 'returned_for_revision') {
                    $hasRevisionHistory = true;
                    break;
                }
            }
        }

        return view('officer.index', [
            'title'                => 'ตรวจเอกสารเล่มโครงงาน: ' . $cleanTitle,
            'content'              => 'officer.page_collabora',
            'active_menu'          => 'document',
            'officer'              => $officer,
            'project'              => $project,
            'members'              => $members,
            'advisors'             => $advisors,
            'officerProjects'      => $officerProjects,
            'isDocumentCreated'    => true,
            'noProjects'           => false,
            'actionUrl'            => $actionUrl,
            'accessToken'          => $accessToken,
            'docRecord'            => $docRecord,
            'docStatus'            => $docStatus,
            'fileName'             => $fileName,
            'groupFolder'          => $groupFolder,
            'lastUpdatedFormatted' => $lastUpdatedFormatted,
            'submittedFormatted'   => $submittedFormatted,
            'currentStage'         => $currentStage,
            'currentStageLabel'    => $currentStageLabel,
            'approveBtnLabel'      => $approveBtnLabel,
            'canApprove'           => $canApprove,
            'isForwardedToOfficer' => $isForwardedToOfficer,
            'isSnapshotVersion'    => $isSnapshotVersion,
            'viewVersion'          => $viewVersion,
            'currentVersion'       => $docRecord->current_version ?? 1,
            'hasRevisionHistory'   => $hasRevisionHistory,
            'dutyLabel'            => $dutyLabel,
            'isCoop'               => $isCoop,
            'canRevoke'            => $canRevoke,
            'revokeStageLabel'     => $revokeStageLabel,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดอนุมัติรอบขั้นตอนสำหรับเจ้าหน้าที่ (Approve Stage)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่ม "อนุมัติผ่านสอบ 50%" หรือ "อนุมัติผ่านเล่มโครงงาน (100%)"
    | • ทำงาน: 1. ตรวจสอบสิทธิ์เจ้าหน้าที่ และสถานะเอกสารว่าส่งต่อมายังเจ้าหน้าที่จริงหรือไม่
    |          2. หากโปรเจกต์อยู่ในสถานะ 'wait' -> ปรับเป็น 'passed_50' (ผ่านสอบ 50% วนลูปกลับไปสู่ขั้นตอนทำเล่ม 100%)
    |          3. หากโปรเจกต์อยู่ในสถานะ 'passed_50' -> ปรับเป็น 'success' (ผ่านโครงงาน 100% สำเร็จการศึกษา)
    |          4. บันทึกประวัติการอนุมัติลง documents.version_history
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปแสดง Toast แจ้งเตือนความสำเร็จและรีเฟรชหน้าจอ
    */
    public function approveStage(Request $request)
    {
        $projectId = $request->input('project_id');
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();

        if (!$projectId) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบรหัสโครงงานที่ต้องการอนุมัติ',
            ], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลโครงงานในระบบ',
            ], 404);
        }

        // ตรวจสอบสิทธิ์ความรับผิดชอบของเจ้าหน้าที่ (ห้ามอนุมัติข้ามสายงาน)
        $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
        $officerName = (string)(session('name') ?? ($officer->name ?? ''));
        $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
        $allowedType = $isCoopOfficer ? 'coop' : 'project';
        $dutyLabel = $isCoopOfficer ? 'สหกิจศึกษา' : 'โครงงานทั่วไป';

        if ($project->type !== $allowedType) {
            return response()->json([
                'success' => false,
                'message' => "คุณไม่มีสิทธิ์อนุมัติโครงงานประเภทนี้ เนื่องจากคุณรับผิดชอบเฉพาะ {$dutyLabel}",
            ], 403);
        }

        $doc = DB::table('documents')->where('project_id', $projectId)->first();
        if (!$doc || $doc->status !== 'forwarded_to_officer') {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถอนุมัติได้ เนื่องจากเอกสารยังไม่ถูกส่งต่อมาจากอาจารย์ที่ปรึกษา',
            ], 422);
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';
        $officerName = $officer->name ?? 'เจ้าหน้าที่ภาควิชา';

        // จัดเตรียมบันทึกประวัติการอนุมัติลงใน version_history
        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) {
            $history = [];
        }

        if ($project->status_project === 'success') {
            return response()->json([
                'success' => false,
                'message' => 'โครงงานนี้ผ่านการอนุมัติสมบูรณ์แล้ว ไม่จำเป็นต้องอนุมัติซ้ำ',
            ], 422);
        }

        $isCoop = ($project->type === 'coop');

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ตรวจสอบประเภทโครงงานเพื่อแยกตรรกะการอนุมัติ
        |--------------------------------------------------------------------------
        | • ก่อนหน้า: ตรวจสอบสิทธิ์เจ้าหน้าที่และสถานะเอกสาร
        | • ทำงาน: 
        |   - กรณีที่ 1: สหกิจศึกษา (isCoop) -> อนุมัติรอบเดียวจบ ปรับเป็น 'success'
        |   - กรณีที่ 2: โครงงานทั่วไป (non-coop)
        |       * รอบแรก ('wait') -> ปรับเป็น 'passed_50' และรีเซ็ตเอกสารเป็น 'draft' เพื่อให้นักศึกษาทำ 100% ต่อ
        |       * รอบสอง ('passed_50') -> ปรับเป็น 'success' ผ่านโครงงานสมบูรณ์
        | • ถัดไป: บันทึกข้อมูลลงฐานข้อมูลและส่ง JSON ตอบกลับ
        */
        if ($isCoop) {
            // สหกิจศึกษา: อนุมัติผ่านเล่มโครงงานสมบูรณ์ในรอบเดียว
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'success_approved',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'อนุมัติผ่านเล่มโครงงานสหกิจศึกษาเรียบร้อยแล้ว',
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'success',
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'approved',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            Log::info("Officer ID {$officerId} approved Coop Project ID {$projectId} to success stage.");

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านเล่มโครงงานสหกิจศึกษาเรียบร้อยแล้ว โครงงานสำเร็จการศึกษา',
                'stage'   => 'success',
            ]);
        }

        // โครงงานทั่วไป / การเรียนรู้อิสระ:
        // รอบที่ 1: หากสถานะโครงงานยังเป็น 'wait' -> อนุมัติผ่านสอบ 50%
        if ($project->status_project === 'wait') {
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'passed_50_approved',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว',
            ];

            // 1. ปรับสถานะโครงการเป็น passed_50 (ผ่านสอบ 50)
            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'passed_50',
                'updated_at'     => now(),
            ]);

            // 2. ปรับสถานะเอกสารกลับเป็น draft และรีเซ็ตการอนุมัติ เพื่อให้นักศึกษาจัดทำรอบ 100% ต่อไป
            DB::table('documents')->where('id', $doc->id)->update([
                'status'               => 'draft',
                'submission_approvals' => '[]',
                'teacher_approvals'    => '[]',
                'revision_requests'    => '[]',
                'version_history'      => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'           => now(),
            ]);

            Log::info("Officer ID {$officerId} approved Project ID {$projectId} to passed_50 stage.");

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว นักศึกษาสามารถเริ่มดำเนินงานและส่งตรวจรอบ 100% ต่อไปได้',
                'stage'   => 'passed_50',
            ]);
        }

        // รอบที่ 2: หากสถานะโครงงานเป็น 'passed_50' -> อนุมัติผ่านเล่มสมบูรณ์ (success)
        if ($project->status_project === 'passed_50') {
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'success_approved',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์เรียบร้อยแล้ว (100%)',
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'success',
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'approved',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            Log::info("Officer ID {$officerId} approved Project ID {$projectId} to final success stage.");

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านเล่มโครงงานเรียบร้อยแล้ว โครงงานสำเร็จการศึกษา',
                'stage'   => 'success',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'สถานะโครงงานในปัจจุบันไม่สามารถดำเนินการอนุมัติได้',
        ], 422);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: เมธอดยกเลิกการอนุมัติสำหรับเจ้าหน้าที่ (Revoke Approval)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่กดยกเลิกการอนุมัติผ่าน Modal ยืนยัน (#modalConfirmRevokeApproval)
    | • ทำงาน: 
    |   1. ตรวจสอบสิทธิ์เจ้าหน้าที่ และสถานะโครงงานปัจจุบัน
    |   2. ย้อนสถานะโครงงานและเล่มเอกสารกลับมาเป็น 'forwarded_to_officer':
    |      - สหกิจศึกษา (success) -> ย้อนกลับเป็น wait (รอตรวจใหม่)
    |      - โครงงานทั่วไป 100% (success) -> ย้อนกลับเป็น passed_50 (รอตรวจรอบ 100% ใหม่)
    |      - โครงงานทั่วไป 50% (passed_50) -> ย้อนกลับเป็น wait (รอตรวจรอบ 50% ใหม่)
    |   3. บันทึกประวัติการยกเลิกลง documents.version_history
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON แจ้งเตือน Toast และรีเฟรชหน้าจอเพื่อเปิดให้ตรวจ/อนุมัติใหม่ได้
    */
    public function revokeStage(Request $request)
    {
        $projectId = (int)$request->input('project_id');
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();

        if (!$officer) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลเจ้าหน้าที่ในระบบ กรุณาเข้าสู่ระบบใหม่',
            ], 403);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลโครงงานเป้าหมาย',
            ], 404);
        }

        $doc = DB::table('documents')->where('project_id', $projectId)->first();
        if (!$doc) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลเอกสารของโครงงานนี้',
            ], 404);
        }

        // ตรวจสอบหน้าที่รับผิดชอบของเจ้าหน้าที่
        $officerUsername = (string)(session('username') ?? ($officer->username ?? ''));
        $officerName = (string)(session('name') ?? ($officer->name ?? 'เจ้าหน้าที่ภาควิชา'));
        $isCoopOfficer = ($officerUsername === 'patcharee' || str_contains($officerName, 'พัชรี'));
        $allowedType = $isCoopOfficer ? 'coop' : 'project';

        if ($project->type !== $allowedType) {
            return response()->json([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์จัดการโครงงานประเภทนี้',
            ], 403);
        }

        $isCoop = ($project->type === 'coop');
        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) {
            $history = [];
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        // กรณีที่ 1: สหกิจศึกษา (ย้อนจาก success กลับเป็น wait)
        if ($isCoop) {
            if ($project->status_project !== 'success') {
                return response()->json([
                    'success' => false,
                    'message' => 'โครงงานสหกิจศึกษานี้ยังไม่ได้ผ่านการอนุมัติ จึงไม่สามารถยกเลิกได้',
                ], 422);
            }

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'approval_revoked',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'ยกเลิกการอนุมัติผ่านเล่มโครงงานสหกิจศึกษา ย้อนสถานะกลับมาขั้นตอนรอตรวจ',
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'wait',
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'forwarded_to_officer',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            Log::info("Officer ID {$officerId} revoked approval for Coop Project ID {$projectId}.");

            return response()->json([
                'success' => true,
                'message' => 'ยกเลิกการอนุมัติเรียบร้อยแล้ว สถานะโครงงานถูกย้อนกลับมาเป็น "รอเจ้าหน้าที่อนุมัติ"',
                'stage'   => 'wait',
            ]);
        }

        // กรณีที่ 2: โครงงานทั่วไป / การเรียนรู้อิสระ
        // 2.1 หากผ่านโครงงานสมบูรณ์แล้ว (success) -> ตรวจสอบว่าเคยผ่าน 50% หรือไม่
        if ($project->status_project === 'success') {
            $hasPassed50 = false;
            foreach ($history as $h) {
                if (($h['status'] ?? '') === 'passed_50_approved') {
                    $hasPassed50 = true;
                    break;
                }
            }

            // หากเคยผ่าน 50% มาแล้ว ให้ย้อนกลับไปที่ passed_50 (รอตรวจ 100%)
            // แต่หากยังไม่เคยผ่าน 50% ให้ย้อนกลับไปเริ่มต้นที่ wait (รอตรวจ 50%)
            $rollbackStatus = $hasPassed50 ? 'passed_50' : 'wait';
            $rollbackNote = $hasPassed50 
                ? 'ยกเลิกการอนุมัติผ่านเล่มโครงงาน 100% ย้อนสถานะกลับมาเป็นรอตรวจรอบ 100%'
                : 'ยกเลิกการอนุมัติผ่านโครงงาน ย้อนสถานะกลับมาเป็นรอตรวจรอบ 50%';
            $rollbackMsg = $hasPassed50 
                ? 'ยกเลิกการอนุมัติเล่มสมบูรณ์เรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 100%"'
                : 'ยกเลิกการอนุมัติเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 50%"';

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'approval_revoked',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => $rollbackNote,
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => $rollbackStatus,
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'forwarded_to_officer',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            Log::info("Officer ID {$officerId} revoked final approval for Project ID {$projectId} to {$rollbackStatus}.");

            return response()->json([
                'success' => true,
                'message' => $rollbackMsg,
                'stage'   => $rollbackStatus,
            ]);
        }

        // 2.2 หากผ่านการสอบก้าวหน้า 50% แล้ว (passed_50) -> ย้อนกลับเป็น wait (รอตรวจรอบ 50%)
        if ($project->status_project === 'passed_50') {
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'approval_revoked',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'ยกเลิกการอนุมัติผ่านสอบ 50% ย้อนสถานะกลับมาเป็นรอตรวจรอบ 50%',
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'wait',
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'forwarded_to_officer',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            Log::info("Officer ID {$officerId} revoked 50% approval for Project ID {$projectId}.");

            return response()->json([
                'success' => true,
                'message' => 'ยกเลิกการอนุมัติผ่านสอบ 50% เรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 50%"',
                'stage'   => 'wait',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'สถานะโครงงานปัจจุบันยังไม่ได้รับการอนุมัติ จึงไม่สามารถยกเลิกได้',
        ], 422);
    }
}
