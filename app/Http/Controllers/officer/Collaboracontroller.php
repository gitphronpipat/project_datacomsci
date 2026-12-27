<?php

namespace App\Http\Controllers\officer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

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

        // ระบุบทบาทหน้าที่รับผิดชอบของเจ้าหน้าที่ตาม officer_duty ในฐานข้อมูล
        $officerDuty = $officer->officer_duty ?? session('officer_duty') ?? 'project';
        $isCoopOfficer = ($officerDuty === 'coop');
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
        $specialAdvisorNames = [];
        if (Schema::hasTable('project_special_advisors')) {
            $specialRows = DB::table('project_special_advisors')
                ->where('project_id', $project->id)
                ->orderBy('id', 'asc')
                ->get();
            foreach ($specialRows as $sr) {
                $sName = trim((string)($sr->name ?? ''));
                if ($sName === '' && !empty($sr->admin_id)) {
                    $sName = trim((string)(DB::table('admins')->where('id', $sr->admin_id)->value('name') ?? ''));
                }
                if ($sName !== '' && $sName !== '-' && $sName !== 'ไม่มี') {
                    $specialAdvisorNames[] = $sName;
                }
            }
        }
        if (empty($specialAdvisorNames) && !empty($project->advisor_special)) {
            $rawSpec = trim((string)$project->advisor_special);
            if (is_numeric($rawSpec)) {
                $resolvedSpec = DB::table('admins')->where('id', (int)$rawSpec)->value('name');
                if ($resolvedSpec) {
                    $specialAdvisorNames[] = trim((string)$resolvedSpec);
                }
            } elseif ($rawSpec !== '-' && $rawSpec !== 'ไม่มี') {
                $specialAdvisorNames[] = $rawSpec;
            }
        }
        $specialAdvisorNames = array_values(array_unique($specialAdvisorNames));

        $advisors = [
            'president'     => DB::table('admins')->where('id', $project->advisor_president_id)->first(),
            'committee_1'   => DB::table('admins')->where('id', $project->advisor_committee_1_id)->first(),
            'committee_2'   => DB::table('admins')->where('id', $project->advisor_committee_2_id)->first(),
            'special_names' => $specialAdvisorNames,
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
        $odtRel = "{$relativeFolder}/{$cleanTitle}.odt";
        $docxRel = "{$relativeFolder}/{$cleanTitle}.docx";
        $useOdt = file_exists(public_path($odtRel));
        $fileName = $useOdt ? "{$cleanTitle}.odt" : "{$cleanTitle}.docx";
        $relativeFilePath = $useOdt ? $odtRel : $docxRel;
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

        $perm = !empty($isSnapshotVersion) ? 'readonly' : 'edit';
        $tokenMode = !empty($isSnapshotVersion) ? 'view' : 'edit';

        $tokenPayload = [
            'u'    => $currentUserId,
            'n'    => $currentUserName,
            'p'    => $currentUserPic,
            'o'    => $request->getSchemeAndHttpHost(),
            't'    => time(),
            'role' => 'officer',
            'mode' => $tokenMode,
        ];
        $accessToken = 'tch_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $docKey = bin2hex($relativeFilePath);
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$perm}&lang=th-TH";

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
        $isWaitingExam = ($docStatus === 'waiting_exam') || in_array($project->status_project, ['waiting_exam_50', 'waiting_exam_100']);
        $isCoop = ($project->type === 'coop');

        if ($project->status_project === 'success') {
            $currentStage = 'success';
            $currentStageLabel = 'ผ่านโครงงานแล้ว';
            $approveBtnLabel = 'ผ่านโครงงานสมบูรณ์แล้ว';
            $canApprove = false;
        } elseif ($isCoop) {
            if ($isWaitingExam) {
                $currentStage = 'coop_exam';
                $currentStageLabel = 'รอสอบสหกิจศึกษา';
                $approveBtnLabel = 'อนุมัติผลการสอบสหกิจ';
            } else {
                $currentStage = 'coop_final';
                $currentStageLabel = 'ตรวจเอกสารสหกิจศึกษา (ก่อนสอบ)';
                $approveBtnLabel = 'อนุมัติเอกสาร (อนุญาตสอบสหกิจ)';
            }
            $canApprove = ($isForwardedToOfficer || $isWaitingExam) && !$isSnapshotVersion;
        } else {
            // โครงงานทั่วไป / การเรียนรู้อิสระ: รอบ 1 เอกสารผ่าน -> รอสอบ, รอบ 2 อนุมัติผลการสอบ
            if (in_array($project->status_project, ['wait', 'waiting_exam_50'])) {
                if ($isWaitingExam) {
                    $currentStage = '50_exam';
                    $currentStageLabel = 'รอสอบก้าวหน้า 50%';
                    $approveBtnLabel = 'อนุมัติผลการสอบ 50%';
                } else {
                    $currentStage = '50';
                    $currentStageLabel = 'ตรวจเอกสารรอบ 50% (ก่อนสอบ)';
                    $approveBtnLabel = 'อนุมัติเอกสาร (อนุญาตสอบ 50%)';
                }
                $canApprove = ($isForwardedToOfficer || $isWaitingExam) && !$isSnapshotVersion;
            } elseif (in_array($project->status_project, ['passed_50', 'waiting_exam_100'])) {
                if ($isWaitingExam) {
                    $currentStage = '100_exam';
                    $currentStageLabel = 'รอสอบเล่มสมบูรณ์ (100%)';
                    $approveBtnLabel = 'อนุมัติผลการสอบ 100%';
                } else {
                    $currentStage = '100';
                    $currentStageLabel = 'ตรวจเอกสารรอบ 100% (ก่อนสอบ)';
                    $approveBtnLabel = 'อนุมัติเอกสาร (อนุญาตสอบ 100%)';
                }
                $canApprove = ($isForwardedToOfficer || $isWaitingExam) && !$isSnapshotVersion;
            } else {
                $currentStage = 'pending';
                $currentStageLabel = 'รอตรวจ';
                $approveBtnLabel = 'อนุมัติผ่านโครงงาน';
                $canApprove = false;
            }
        }

        // ตรวจสอบสิทธิ์การยกเลิกการอนุมัติ (Revoke Approval) กรณีกดผิดพลาด
        $canRevoke = false;
        $revokeStageLabel = '';
        if (!$isSnapshotVersion && !$isForwardedToOfficer) {
            if ($isWaitingExam) {
                $canRevoke = true;
                $revokeStageLabel = $isCoop
                    ? 'การอนุมัติเอกสารเข้าสู่รอสอบสหกิจศึกษา'
                    : (in_array($project->status_project, ['wait', 'waiting_exam_50']) ? 'การอนุมัติเอกสารเข้าสู่รอสอบ 50%' : 'การอนุมัติเอกสารเข้าสู่รอสอบ 100%');
            } elseif ($isCoop) {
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
            'isWaitingExam'        => $isWaitingExam,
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

        // ตรวจสอบสิทธิ์ความรับผิดชอบของเจ้าหน้าที่ตาม officer_duty ในฐานข้อมูล (ห้ามอนุมัติข้ามสายงาน)
        $officerDuty = $officer->officer_duty ?? session('officer_duty') ?? 'project';
        $isCoopOfficer = ($officerDuty === 'coop');
        $allowedType = $isCoopOfficer ? 'coop' : 'project';
        $dutyLabel = $isCoopOfficer ? 'สหกิจศึกษา' : 'โครงงานทั่วไป';

        if ($project->type !== $allowedType) {
            return response()->json([
                'success' => false,
                'message' => "คุณไม่มีสิทธิ์อนุมัติโครงงานประเภทนี้ เนื่องจากคุณรับผิดชอบเฉพาะ {$dutyLabel}",
            ], 403);
        }

        $doc = DB::table('documents')->where('project_id', $projectId)->first();
        if (!$doc || !in_array($doc->status, ['forwarded_to_officer', 'waiting_exam'])) {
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

        // จังหวะที่ 1: หากเอกสารอยู่ในสถานะ forwarded_to_officer -> ปรับ status_project เป็น waiting_exam_50 / waiting_exam_100 และ documents.status = waiting_exam
        if ($doc->status === 'forwarded_to_officer') {
            $newProjectStatus = ($isCoop || $project->status_project === 'passed_50') ? 'waiting_exam_100' : 'waiting_exam_50';
            $examLabel = $isCoop
                ? 'รอสอบสหกิจศึกษา'
                : ($newProjectStatus === 'waiting_exam_50' ? 'รอสอบก้าวหน้า 50%' : 'รอสอบเล่มสมบูรณ์ (100%)');
            $examStageKey = $isCoop ? 'waiting_exam_coop' : $newProjectStatus;

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => $examStageKey,
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => "อนุมัติเอกสารผ่านเรียบร้อยแล้ว เข้าสู่สถานะ{$examLabel}",
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => $newProjectStatus,
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'waiting_exam',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            $this->notifyStudentsStagePassed($projectId, $examStageKey, $officerName, $project->title_th);

            Log::info("Officer ID {$officerId} approved document to {$newProjectStatus} for Project ID {$projectId}.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่อนุมัติเอกสารเข้าสู่สถานะรอสอบ]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) อนุมัติเอกสารเข้าสู่สถานะ \"{$examLabel}\" โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $flashMsg = "คุณ {$officerName} ได้อนุมัติเอกสารเรียบร้อยแล้ว สถานะโครงงานเปลี่ยนเป็น \"{$examLabel}\"";
            session()->flash('result', 'true');
            session()->flash('message', $flashMsg);

            return response()->json([
                'success' => true,
                'message' => $flashMsg,
                'stage'   => $newProjectStatus,
            ]);
        }

        // จังหวะที่ 2: หากเอกสารอยู่ในสถานะ waiting_exam -> ยืนยันผลสอบผ่าน!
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

            $this->syncStudentStatusByProject((int)$projectId, 'passed');

            // ยิงแจ้งเตือนและส่งอีเมลให้นักศึกษาว่าผ่านโครงงานสมบูรณ์ 100% แล้ว (Notification & Mail Trigger)
            $this->notifyStudentsStagePassed($projectId, 'passed_100', $officerName, $project->title_th);

            Log::info("Officer ID {$officerId} approved Coop Project ID {$projectId} to success stage.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่อนุมัติผ่านเล่มสหกิจศึกษา]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) อนุมัติผ่านเล่มสหกิจศึกษาสมบูรณ์ 100% โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $flashMsg = "คุณ {$officerName} ได้อนุมัติผ่านเล่มโครงงานสหกิจศึกษาเรียบร้อยแล้ว โครงงานสำเร็จการศึกษา";
            session()->flash('result', 'true');
            session()->flash('message', $flashMsg);

            return response()->json([
                'success' => true,
                'message' => $flashMsg,
                'stage'   => 'success',
            ]);
        }

        // โครงงานทั่วไป / การเรียนรู้อิสระ:
        // รอบที่ 1: หากสถานะโครงงานเป็น 'wait' หรือ 'waiting_exam_50' -> อนุมัติผ่านสอบ 50%
        if (in_array($project->status_project, ['wait', 'waiting_exam_50'])) {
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
                'submitted_at'         => null,
                'version_history'      => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'           => now(),
            ]);

            // ยิงแจ้งเตือนและส่งอีเมลให้นักศึกษาว่าผ่านการสอบก้าวหน้า 50% (Notification & Mail Trigger)
            $this->notifyStudentsStagePassed($projectId, 'passed_50', $officerName, $project->title_th);

            Log::info("Officer ID {$officerId} approved Project ID {$projectId} to passed_50 stage.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่อนุมัติผ่านสอบก้าวหน้า 50%]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) อนุมัติผ่านการสอบก้าวหน้า 50% โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $flashMsg = "คุณ {$officerName} ได้อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว นักศึกษาสามารถเริ่มดำเนินงานและส่งตรวจรอบ 100% ต่อไปได้";
            session()->flash('result', 'true');
            session()->flash('message', $flashMsg);

            return response()->json([
                'success' => true,
                'message' => $flashMsg,
                'stage'   => 'passed_50',
            ]);
        }

        // รอบที่ 2: หากสถานะโครงงานเป็น 'passed_50' หรือ 'waiting_exam_100' -> อนุมัติผ่านเล่มสมบูรณ์ (success)
        if (in_array($project->status_project, ['passed_50', 'waiting_exam_100'])) {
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

            $this->syncStudentStatusByProject((int)$projectId, 'passed');

            // ยิงแจ้งเตือนและส่งอีเมลให้นักศึกษาว่าผ่านโครงงานสมบูรณ์ 100% แล้ว (Notification & Mail Trigger)
            $this->notifyStudentsStagePassed($projectId, 'passed_100', $officerName, $project->title_th);

            Log::info("Officer ID {$officerId} approved Project ID {$projectId} to final success stage.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่อนุมัติผ่านเล่มสมบูรณ์ 100%]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $finalMsg = "คุณ {$officerName} ได้อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% เรียบร้อยแล้ว โครงงานสำเร็จการศึกษา";
            session()->flash('result', 'true');
            session()->flash('message', $finalMsg);

            return response()->json([
                'success' => true,
                'message' => $finalMsg,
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

        // ตรวจสอบหน้าที่รับผิดชอบของเจ้าหน้าที่จากฐานข้อมูล (officer_duty)
        $officerDuty = $officer->officer_duty ?? session('officer_duty') ?? 'project';
        $officerName = (string)(session('name') ?? ($officer->name ?? 'เจ้าหน้าที่ภาควิชา'));
        $isCoopOfficer = ($officerDuty === 'coop');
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

        // กรณีพิเศษ: ยกเลิกสถานะ "รอสอบ" (waiting_exam_50 / waiting_exam_100) กลับเป็น "รอเจ้าหน้าที่ตรวจเอกสาร"
        if ($doc->status === 'waiting_exam' || in_array($project->status_project, ['waiting_exam_50', 'waiting_exam_100'])) {
            $rollbackProjStatus = ($isCoop || $project->status_project === 'waiting_exam_50' || $project->status_project === 'wait')
                ? 'wait'
                : 'passed_50';

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'approval_revoked',
                'at'          => $dateFormatted,
                'approved_by' => "เจ้าหน้าที่: {$officerName}",
                'note'        => 'ยกเลิกสถานะรอสอบ ย้อนกลับมารอเจ้าหน้าที่ตรวจเอกสาร',
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => $rollbackProjStatus,
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('id', $doc->id)->update([
                'status'          => 'forwarded_to_officer',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            $revMsg = 'ยกเลิกสถานะรอสอบเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอเจ้าหน้าที่ตรวจเอกสาร"';

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่ยกเลิกสถานะรอสอบ]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) ยกเลิกสถานะรอสอบ ย้อนกลับเป็นรอเจ้าหน้าที่ตรวจ โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            session()->flash('result', 'true');
            session()->flash('message', $revMsg);

            return response()->json([
                'success' => true,
                'message' => $revMsg,
                'stage'   => 'forwarded_to_officer',
            ]);
        }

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

            $this->syncStudentStatusByProject((int)$projectId, 'doing');

            // ส่งแจ้งเตือนเข้ากระดิ่ง (boxnotifications) เมื่อเจ้าหน้าที่ยกเลิกการอนุมัติผ่านสมบูรณ์
            if (Schema::hasTable('boxnotifications')) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $officerId,
                    'officer',
                    $projectId,
                    'officer_revoke_approval',
                    null,
                    null,
                    null,
                    $officerName,
                    $officerId,
                    'officer'
                );
                $stdMembers = DB::table('project_members')->where('project_id', $projectId)->get();
                foreach ($stdMembers as $m) {
                    $stdUser = DB::table('student')->where('student_id', $m->student_id)->first();
                    if ($stdUser) {
                        \App\Http\Controllers\Boxnotificationcontroller::send(
                            $stdUser->id,
                            'student',
                            $projectId,
                            'officer_revoke_approval',
                            null,
                            null,
                            null,
                            $officerName,
                            $officerId,
                            'officer'
                        );
                    }
                }
            }

            Log::info("Officer ID {$officerId} revoked approval for Coop Project ID {$projectId}.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่ยกเลิกการอนุมัติสหกิจศึกษา]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) ยกเลิกการอนุมัติผ่านเล่มสหกิจศึกษา โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $revMsg = 'ยกเลิกการอนุมัติเรียบร้อยแล้ว สถานะโครงงานถูกย้อนกลับมาเป็น "รอเจ้าหน้าที่อนุมัติ"';
            session()->flash('result', 'true');
            session()->flash('message', $revMsg);

            return response()->json([
                'success' => true,
                'message' => $revMsg,
                'stage'   => 'wait',
            ]);
        }

        // กรณีที่ 2: โครงงานทั่วไป / การเรียนรู้อิสระ
        // 2.1 หากผ่านโครงงานสมบูรณ์แล้ว (success) -> ตรวจสอบว่าเคยผ่าน 50% หรือไม่
        if ($project->status_project === 'success') {
            $hasPassed50 = false;
            // สแกนจากล่าสุดย้อนกลับ และหยุดเมื่อพบจุดล้างสถานะ (project_reset) เพื่อไม่นำประวัติรอบเก่าก่อนล้างมานับ
            foreach (array_reverse($history) as $h) {
                $hStatus = $h['status'] ?? '';
                if ($hStatus === 'project_reset') {
                    break;
                }
                if ($hStatus === 'passed_50_approved') {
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

            $this->syncStudentStatusByProject((int)$projectId, 'doing');

            // ส่งแจ้งเตือนเข้ากระดิ่ง (boxnotifications) เมื่อเจ้าหน้าที่ยกเลิกการอนุมัติผ่านสมบูรณ์
            if (Schema::hasTable('boxnotifications')) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $officerId,
                    'officer',
                    $projectId,
                    'officer_revoke_approval',
                    null,
                    null,
                    null,
                    $officerName,
                    $officerId,
                    'officer'
                );
                $stdMembers = DB::table('project_members')->where('project_id', $projectId)->get();
                foreach ($stdMembers as $m) {
                    $stdUser = DB::table('student')->where('student_id', $m->student_id)->first();
                    if ($stdUser) {
                        \App\Http\Controllers\Boxnotificationcontroller::send(
                            $stdUser->id,
                            'student',
                            $projectId,
                            'officer_revoke_approval',
                            null,
                            null,
                            null,
                            $officerName,
                            $officerId,
                            'officer'
                        );
                    }
                }
            }

            Log::info("Officer ID {$officerId} revoked final approval for Project ID {$projectId} to {$rollbackStatus}.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่ยกเลิกการอนุมัติเล่มสมบูรณ์ 100%]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) ยกเลิกการอนุมัติผ่านเล่มสมบูรณ์ 100% โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            session()->flash('result', 'true');
            session()->flash('message', $rollbackMsg);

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

            $this->syncStudentStatusByProject((int)$projectId, 'doing');

            // ส่งแจ้งเตือนเข้ากระดิ่ง (boxnotifications) เมื่อเจ้าหน้าที่ยกเลิกการอนุมัติผ่านสมบูรณ์
            if (Schema::hasTable('boxnotifications')) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $officerId,
                    'officer',
                    $projectId,
                    'officer_revoke_approval',
                    null,
                    null,
                    null,
                    $officerName,
                    $officerId,
                    'officer'
                );
                $stdMembers = DB::table('project_members')->where('project_id', $projectId)->get();
                foreach ($stdMembers as $m) {
                    $stdUser = DB::table('student')->where('student_id', $m->student_id)->first();
                    if ($stdUser) {
                        \App\Http\Controllers\Boxnotificationcontroller::send(
                            $stdUser->id,
                            'student',
                            $projectId,
                            'officer_revoke_approval',
                            null,
                            null,
                            null,
                            $officerName,
                            $officerId,
                            'officer'
                        );
                    }
                }
            }

            Log::info("Officer ID {$officerId} revoked 50% approval for Project ID {$projectId}.");

            // [บล็อก Log: บันทึกประวัติเจ้าหน้าที่ยกเลิกการอนุมัติสอบ 50%]
            \App\Models\SystemLogmodel::record(
                'document_approve',
                "เจ้าหน้าที่ ({$officerName}) ยกเลิกการอนุมัติผ่านสอบ 50% โครงงาน ({$project->title_th})",
                $officerId,
                'officer',
                $officerName
            );

            $msg50 = 'ยกเลิกการอนุมัติผ่านสอบ 50% เรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 50%"';
            session()->flash('result', 'true');
            session()->flash('message', $msg50);

            return response()->json([
                'success' => true,
                'message' => $msg50,
                'stage'   => 'wait',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'สถานะโครงงานปัจจุบันยังไม่ได้รับการอนุมัติ จึงไม่สามารถยกเลิกได้',
        ], 422);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 4: Helper แจ้งเตือนนักศึกษาเมื่อผ่านการสอบก้าวหน้า 50% หรือ 100%
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่อนุมัติผ่านรอบ 50% หรือ 100%
    | • การทำงาน: ยิง In-App Notification (กระดิ่ง) และส่ง Email แจ้งเตือนไปยังนักศึกษาทุกคนในกลุ่มโครงงาน
    | • ทำงานต่อ: จบการทำงานและส่งผลลัพธ์กลับไปยังหน้าจอ
    */
    private function syncStudentStatusByProject(int $projectId, string $newStatus): void
    {
        if (!Schema::hasTable('project_members') || !Schema::hasTable('student') || !Schema::hasColumn('student', 'status_student')) {
            return;
        }
        $memberStudentIds = DB::table('project_members')
            ->where('project_id', $projectId)
            ->pluck('student_id')
            ->toArray();
        if (!empty($memberStudentIds)) {
            DB::table('student')
                ->whereIn('student_id', $memberStudentIds)
                ->where('status_student', '!=', 'missing')
                ->update(['status_student' => $newStatus, 'updated_at' => now()]);
        }
    }

    private function notifyStudentsStagePassed($projectId, $stageType, $officerDisplayName, $projectTitle)
    {
        $stdMembers = DB::table('project_members')
            ->join('student', 'project_members.student_id', '=', 'student.student_id')
            ->where('project_members.project_id', $projectId)
            ->select('student.id', 'student.name', 'student.email', 'student.student_id')
            ->get();

        $isPassed100 = ($stageType === 'passed_100');
        $isWaitingExam = str_starts_with($stageType, 'waiting_exam_');
        if ($isWaitingExam) {
            $examLabel = $stageType === 'waiting_exam_coop'
                ? 'รอสอบสหกิจศึกษา'
                : ($stageType === 'waiting_exam_50' ? 'รอสอบก้าวหน้า 50%' : 'รอสอบเล่มสมบูรณ์ 100%');
            $notifTitle = "เอกสารผ่านการตรวจสอบจากเจ้าหน้าที่แล้ว (สถานะ: {$examLabel})";
            $mailSubject = "แจ้งผลตรวจเอกสาร: {$examLabel} — {$projectTitle}";
        } else {
            $notifTitle = $isPassed100
                ? 'ยินดีด้วย! โครงงานผ่านสมบูรณ์ 100% สำเร็จการศึกษาเรียบร้อยแล้ว'
                : 'ยินดีด้วย! โครงงานผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว';
            $mailSubject = $isPassed100
                ? "ยินดีด้วย! เล่มโครงงานผ่านการอนุมัติสมบูรณ์ 100% — {$projectTitle}"
                : "ยินดีด้วย! โครงงานผ่านการสอบก้าวหน้า 50% — {$projectTitle}";
        }
        $targetUrl = url('/collabora/' . $projectId);

        foreach ($stdMembers as $st) {
            // 1. ส่ง In-App Notification (กระดิ่ง)
            \App\Http\Controllers\Boxnotificationcontroller::send(
                $st->id,
                'student',
                $projectId,
                $stageType,
                $notifTitle,
                $projectTitle,
                $targetUrl,
                "เจ้าหน้าที่: {$officerDisplayName}"
            );

            // 2. ส่งอีเมลแจ้งเตือนนักศึกษา (ถ้ามีอีเมล)
            if (!empty($st->email) && filter_var($st->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stdEmail = $st->email;
                    $stdName = $st->name;
                    Mail::send([], [], function ($message) use ($stdEmail, $stdName, $stageType, $projectTitle, $targetUrl, $mailSubject) {
                        $html = view('theme.massage_send_mail', [
                            'mailType'     => $stageType,
                            'studentName'  => $stdName,
                            'projectTitle' => $projectTitle,
                            'reviewUrl'    => $targetUrl,
                        ])->render();

                        $message->to($stdEmail, $stdName)
                                ->subject($mailSubject)
                                ->html($html);
                    });
                    Log::info("Sent {$stageType} email to student {$stdEmail} for project ID: {$projectId}");
                } catch (\Throwable $e) {
                    Log::warning("Failed to send {$stageType} email to student {$st->email}: " . $e->getMessage());
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 6: เมธอดเผยแพร่โครงงานสู่สาธารณะ (Publish Project) สำหรับ เจ้าหน้าที่
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่คลิกปุ่ม "เผยแพร่โครงงาน" ในหน้า Collabora หรือการ์ดโครงงาน
    | • ทำงาน: 1. ปรับปรุงชนิดคอลัมน์ status_project ให้รองรับ 'publish'
    |          2. อัปเดต projects.status_project = 'publish'
    |          3. บันทึกประวัติลง documents.version_history
    |          4. ส่งแจ้งเตือนให้นักศึกษาทราบ
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอทันที
    */
    public function publishProject(Request $request)
    {
        $projectId = (int)$request->input('project_id');
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();
        $officerName = $officer->name ?? (session('name') ?? 'เจ้าหน้าที่');

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงาน'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงาน'], 404);
        }

        if (!in_array($project->status_project, ['success', 'publish'])) {
            return response()->json(['success' => false, 'message' => 'โครงงานต้องผ่านการอนุมัติสมบูรณ์ก่อนจึงจะสามารถเผยแพร่ได้'], 422);
        }

        // ป้องกัน MySQL ENUM error โดยปรับเป็น VARCHAR(50) (รันเฉพาะ MySQL)
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement("ALTER TABLE `projects` MODIFY COLUMN `status_project` VARCHAR(50) NOT NULL DEFAULT 'wait'");
            } catch (\Throwable $e) {}
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $doc = DB::table('documents')->where('project_id', $projectId)->first();
        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) $history = [];

        $history[] = [
            'version'     => (int)($doc->current_version ?? 1),
            'status'      => 'published',
            'status_text' => 'เผยแพร่โครงงานสู่สาธารณะเรียบร้อยแล้ว',
            'by'          => "เจ้าหน้าที่: {$officerName}",
            'date'        => $dateFormatted,
        ];

        DB::table('projects')->where('id', $projectId)->update([
            'status_project' => 'publish',
            'updated_at'     => now(),
        ]);

        if ($doc) {
            DB::table('documents')->where('project_id', $projectId)->update([
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);
        }

        \App\Models\SystemLogmodel::record('project_publish', "เจ้าหน้าที่ ({$officerName}) เผยแพร่โครงงาน ({$project->title_th}) สู่สาธารณะ", session('id'), 'officer');

        // ยิงแจ้งเตือนให้นักศึกษาทราบว่าเผยแพร่แล้ว (ทั้งกล่องข้อความและอีเมล)
        $stdMembers = DB::table('project_members')
            ->join('student', 'project_members.student_id', '=', 'student.student_id')
            ->where('project_members.project_id', $projectId)
            ->select('student.id', 'student.name', 'student.email')
            ->get();
        $pubUrl = url('/student');
        foreach ($stdMembers as $st) {
            \App\Http\Controllers\Boxnotificationcontroller::send(
                $st->id,
                'student',
                $projectId,
                'publish',
                'ยินดีด้วย! โครงงานของท่านได้รับการเผยแพร่สู่สาธารณะแล้ว',
                $project->title_th,
                $pubUrl,
                "เจ้าหน้าที่: {$officerName}"
            );
            if (!empty($st->email) && filter_var($st->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stdEmail = $st->email;
                    $stdName = $st->name;
                    Mail::send([], [], function ($message) use ($stdEmail, $stdName, $project, $pubUrl) {
                        $html = view('theme.massage_send_mail', [
                            'mailType'     => 'publish',
                            'studentName'  => $stdName,
                            'projectTitle' => $project->title_th,
                            'reviewUrl'    => $pubUrl,
                        ])->render();
                        $message->to($stdEmail, $stdName)
                            ->subject("ยินดีด้วย! โครงงานได้รับการเผยแพร่สู่สาธารณะแล้ว — {$project->title_th}")
                            ->html($html);
                    });
                } catch (\Throwable $e) {
                    Log::warning("Failed to send publish email to student {$st->email}: " . $e->getMessage());
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'เผยแพร่โครงงานสู่สาธารณะเรียบร้อยแล้ว',
            'status'  => 'publish',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 7: เมธอดยกเลิกการเผยแพร่โครงงาน (Unpublish Project) สำหรับ เจ้าหน้าที่
    |--------------------------------------------------------------------------
    */
    public function unpublishProject(Request $request)
    {
        $projectId = (int)$request->input('project_id');
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();
        $officerName = $officer->name ?? (session('name') ?? 'เจ้าหน้าที่');

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงาน'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงาน'], 404);
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $doc = DB::table('documents')->where('project_id', $projectId)->first();
        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) $history = [];

        $history[] = [
            'version'     => (int)($doc->current_version ?? 1),
            'status'      => 'unpublished',
            'status_text' => 'ยกเลิกการเผยแพร่โครงงาน ย้อนกลับมาเป็นผ่านสมบูรณ์',
            'by'          => "เจ้าหน้าที่: {$officerName}",
            'date'        => $dateFormatted,
        ];

        DB::table('projects')->where('id', $projectId)->update([
            'status_project' => 'success',
            'updated_at'     => now(),
        ]);

        if ($doc) {
            DB::table('documents')->where('project_id', $projectId)->update([
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);
        }

        \App\Models\SystemLogmodel::record('project_unpublish', "เจ้าหน้าที่ ({$officerName}) ยกเลิกการเผยแพร่โครงงาน ({$project->title_th})", session('id'), 'officer');

        // แจ้งเตือนนักศึกษาทุกคนในกลุ่มทั้งกล่องข้อความและอีเมลเมื่อยกเลิกเผยแพร่
        $stdMembers = DB::table('project_members')
            ->join('student', 'project_members.student_id', '=', 'student.student_id')
            ->where('project_members.project_id', $projectId)
            ->select('student.id', 'student.name', 'student.email')
            ->get();
        $unpubUrl = url('/student');
        foreach ($stdMembers as $st) {
            \App\Http\Controllers\Boxnotificationcontroller::send(
                $st->id,
                'student',
                $projectId,
                'unpublish',
                'โครงงานถูกยกเลิกการเผยแพร่ชั่วคราว',
                $project->title_th,
                $unpubUrl,
                "เจ้าหน้าที่: {$officerName}"
            );
            if (!empty($st->email) && filter_var($st->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stdEmail = $st->email;
                    $stdName = $st->name;
                    Mail::send([], [], function ($message) use ($stdEmail, $stdName, $project, $unpubUrl) {
                        $html = view('theme.massage_send_mail', [
                            'mailType'     => 'unpublish',
                            'studentName'  => $stdName,
                            'projectTitle' => $project->title_th,
                            'reviewUrl'    => $unpubUrl,
                        ])->render();
                        $message->to($stdEmail, $stdName)
                            ->subject("แจ้งเตือน: โครงงานถูกยกเลิกการเผยแพร่ชั่วคราว — {$project->title_th}")
                            ->html($html);
                    });
                } catch (\Throwable $e) {
                    Log::warning("Failed to send unpublish email to student {$st->email}: " . $e->getMessage());
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'ยกเลิกการเผยแพร่โครงงานเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "ผ่านโครงงานสมบูรณ์"',
            'status'  => 'success',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 5: ล้างสถานะโครงงานเพื่อเริ่มใหม่ (ไม่ลบเอกสาร) หรือ ยกเลิกโครงงาน
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: โครงงานผ่านสอบ 50% (passed_50) หรือสอบ 100% (success) แล้ว
    | • การทำงาน:
    |   - mode = 'reset': รีเซ็ต projects.status_project = 'wait', คืนค่า documents เป็น draft
    |     (ล้าง teacher_approvals / submission_approvals / revision_requests โดยคงไฟล์และ version_history ไว้)
    |   - mode = 'cancel': ปรับ projects.status_project = 'cancel' และปรับนักศึกษา (ที่ไม่ใช่ missing) เป็น 'cancelled'
    | • ทำงานต่อ: ส่งแจ้งเตือนเข้า boxnotifications + บันทึก SystemLog และคืน JSON กลับหน้าจอ
    */
    public function resetOrCancelProject(Request $request)
    {
        $officerId = session('id');
        $officer = DB::table('admins')->where('id', $officerId)->first();
        $officerName = $officer->name ?? (session('name') ?? 'เจ้าหน้าที่');
        $officerDuty = $officer->officer_duty ?? session('officer_duty') ?? 'project';
        $isCoopOfficer = ($officerDuty === 'coop');
        $allowedType = $isCoopOfficer ? 'coop' : 'project';

        $projectId = $request->input('project_id');
        $mode = $request->input('mode'); // 'reset' หรือ 'cancel'

        if (!in_array($mode, ['reset', 'cancel'], true)) {
            return response()->json(['success' => false, 'message' => 'รูปแบบคำสั่งไม่ถูกต้อง'], 422);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project || $project->type !== $allowedType) {
            return response()->json(['success' => false, 'message' => 'ไม่พบโครงงานหรือไม่มีสิทธิ์ดำเนินการ'], 403);
        }

        if (in_array($project->status_project, ['cancel', 'publish'], true)) {
            return response()->json([
                'success' => false,
                'message' => $project->status_project === 'publish'
                    ? 'โครงงานนี้เผยแพร่สู่สาธารณะแล้ว กรุณายกเลิกการเผยแพร่ก่อนจึงจะล้างสถานะหรือยกเลิกได้'
                    : 'โครงงานนี้ถูกยกเลิกไปแล้ว',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $memberStudentIds = DB::table('project_members')
                ->where('project_id', $projectId)
                ->pluck('student_id')
                ->toArray();

            if ($mode === 'reset') {
                // 1. ล้างสถานะโครงงานกลับไปเริ่มใหม่ (wait) โดยคงไฟล์เอกสารและประวัติเดิมไว้ทั้งหมด
                DB::table('projects')->where('id', $projectId)->update([
                    'status_project' => 'wait',
                    'updated_at'     => now(),
                ]);

                $doc = DB::table('documents')->where('project_id', $projectId)->first();
                if ($doc) {
                    $resetDocData = [
                        'status'               => 'draft',
                        'teacher_approvals'    => '[]',
                        'submission_approvals' => '[]',
                        'revision_requests'    => '[]',
                        'submitted_at'         => null,
                        'updated_at'           => now(),
                    ];
                    if (Schema::hasColumn('documents', 'version_history')) {
                        $docHistory = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
                        if (!is_array($docHistory)) {
                            $docHistory = [];
                        }
                        $docHistory[] = [
                            'version'     => (int) ($doc->current_version ?? 1),
                            'status'      => 'project_reset',
                            'at'          => now()->format('d/m/') . (now()->year + 543) . ' ' . now()->format('H:i'),
                            'approved_by' => "เจ้าหน้าที่: {$officerName}",
                            'note'        => 'ล้างสถานะโครงงานเพื่อเริ่มตรวจ/สอบใหม่ (คงไฟล์เอกสารเดิม)',
                        ];
                        $resetDocData['version_history'] = json_encode($docHistory, JSON_UNESCAPED_UNICODE);
                    }
                    DB::table('documents')->where('id', $doc->id)->update($resetDocData);
                }

                if (!empty($memberStudentIds) && Schema::hasColumn('student', 'status_student')) {
                    DB::table('student')
                        ->whereIn('student_id', $memberStudentIds)
                        ->where('status_student', '!=', 'missing')
                        ->update(['status_student' => 'doing', 'updated_at' => now()]);
                }

                $notifType = 'project_reset';
                $logAction = 'project_reset';
                $logDetail = "เจ้าหน้าที่ ({$officerName}) ล้างสถานะโครงงานเพื่อเริ่มตรวจ/สอบใหม่ (คงไฟล์เอกสารเดิม) ({$project->title_th})";
                $respMsg   = 'ล้างสถานะโครงงานเรียบร้อยแล้ว นักศึกษาสามารถเริ่มส่งตรวจให้อาจารย์ใหม่ได้โดยไฟล์เอกสารเดิมยังคงอยู่';
            } else {
                // 2. ยกเลิกโครงงาน (cancel)
                DB::table('projects')->where('id', $projectId)->update([
                    'status_project' => 'cancel',
                    'updated_at'     => now(),
                ]);

                if (!empty($memberStudentIds) && Schema::hasColumn('student', 'status_student')) {
                    DB::table('student')
                        ->whereIn('student_id', $memberStudentIds)
                        ->where('status_student', '!=', 'missing')
                        ->update(['status_student' => 'cancelled', 'updated_at' => now()]);
                }

                $notifType = 'project_cancelled';
                $logAction = 'project_cancel';
                $logDetail = "เจ้าหน้าที่ ({$officerName}) ยกเลิกโครงงาน ({$project->title_th})";
                $respMsg   = 'ยกเลิกโครงงานเรียบร้อยแล้ว';
            }

            if (Schema::hasTable('boxnotifications')) {
                $students = !empty($memberStudentIds)
                    ? DB::table('student')->whereIn('student_id', $memberStudentIds)->get()
                    : collect();
                foreach ($students as $stu) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $stu->id,
                        'student',
                        $projectId,
                        $notifType,
                        null,
                        null,
                        null,
                        $officerName,
                        $officerId,
                        'officer'
                    );
                }

                $advIds = array_unique(array_filter([
                    $project->advisor_president_id ?? null,
                    $project->advisor_committee_1_id ?? null,
                    $project->advisor_committee_2_id ?? null,
                ]));
                foreach ($advIds as $advId) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $advId,
                        'teacher',
                        $projectId,
                        $notifType,
                        null,
                        null,
                        null,
                        $officerName,
                        $officerId,
                        'officer'
                    );
                }
            }

            \App\Models\SystemLogmodel::record($logAction, $logDetail, $officerId, 'officer');

            DB::commit();

            // [บล็อกแจ้งเตือนอีเมล: ส่งอีเมลแจ้งนักศึกษาในกลุ่มเมื่อเจ้าหน้าที่รีเซ็ตหรือยกเลิกโครงงาน]
            // ก่อนหน้า: commit การเปลี่ยนสถานะโครงงานและยิง boxnotifications เรียบร้อยแล้ว
            // ถัดไป: ส่ง JSON ผลลัพธ์กลับหน้าเจ้าหน้าที่
            try {
                $emailStudents = !empty($memberStudentIds)
                    ? DB::table('student')->whereIn('student_id', $memberStudentIds)->select('name', 'email')->get()
                    : collect();
                $pTitle    = $project->title_th ?? 'โครงงาน';
                $targetUrl = url('/student');
                $subject   = ($mode === 'reset')
                    ? "แจ้งเตือน: โครงงานถูกรีเซ็ตกลับเป็นแบบร่าง — {$pTitle}"
                    : "แจ้งเตือน: โครงงานถูกยกเลิกในระบบ — {$pTitle}";

                foreach ($emailStudents as $stu) {
                    if (!empty($stu->email) && filter_var($stu->email, FILTER_VALIDATE_EMAIL)) {
                        try {
                            \Illuminate\Support\Facades\Mail::send('theme.massage_send_mail', [
                                'mailType'     => $notifType,
                                'studentName'  => $stu->name,
                                'senderName'   => $officerName,
                                'projectTitle' => $pTitle,
                                'targetUrl'    => $targetUrl,
                            ], function ($message) use ($stu, $subject) {
                                $message->to($stu->email, $stu->name)->subject($subject);
                            });
                        } catch (\Throwable $mailEx) {
                            Log::warning("Officer {$mode} project email failed for {$stu->email}: " . $mailEx->getMessage());
                        }
                    }
                }
            } catch (\Throwable $eMail) {
                Log::warning("Officer resetOrCancelProject email block failed: " . $eMail->getMessage());
            }

            session()->flash('result', 'true');
            session()->flash('message', $respMsg);

            return response()->json([
                'success' => true,
                'message' => $respMsg,
                'mode'    => $mode,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Officer resetOrCancelProject failed for Project ID {$projectId}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการดำเนินการ: ' . $e->getMessage(),
            ], 500);
        }
    }
}
