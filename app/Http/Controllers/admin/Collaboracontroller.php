<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class Collaboracontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้าตรวจเอกสาร Collabora Online สำหรับ Admin (Master Hub)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินคลิกเมนู "ตรวจสอบเอกสารโครงงาน" หรือคลิกปุ่มตรวจจากหน้ารายละเอียด
    | • ทำงาน: 1. ดึงรายชื่ออาจารย์และโครงงานทั้งหมดในระบบ
    |          2. หากยังไม่เลือกโครงงาน -> แสดงหน้า Landing State เหมือนของเจ้าหน้าที่
    |          3. หากเลือกโครงงาน -> ตรวจสอบไฟล์, สร้าง Token เปิด Collabora แบบ Readonly
    |          4. คำนวณขั้นตอน (รอบ 50% / รอบ 100% / สหกิจ), สิทธิ์อนุมัติ, สิทธิ์ยกเลิก
    | • ทำงานต่อ: ส่งข้อมูลเรนเดอร์ผ่าน View admin.index -> admin.page_collabora
    */
    public function editor(Request $request, $id = null)
    {
        $adminId = session('id');
        $admin = DB::table('admins')->where('id', $adminId)->first();

        // 1. ดึงรายชื่ออาจารย์ทั้งหมดในระบบสำหรับ Dropdown ตัวกรอง
        $teachers = DB::table('admins')
            ->where('role', 'teacher')
            ->orderBy('name', 'asc')
            ->get();

        $dutyLabel = 'โครงงานทั้งหมด (ทุกประเภท)';

        // 2. ดึงโครงงานทั้งหมด (สามารถเลือกกรองตามอาจารย์ได้)
        $filterTeacherId = $request->query('teacher_id');
        $projectsQuery = DB::table('projects')
            ->where('status_project', '!=', 'cancel');

        if (!empty($filterTeacherId)) {
            $projectsQuery->where(function ($q) use ($filterTeacherId) {
                $q->where('advisor_president_id', $filterTeacherId)
                  ->orWhere('advisor_committee_1_id', $filterTeacherId)
                  ->orWhere('advisor_committee_2_id', $filterTeacherId);
            });
        }

        $officerProjects = $projectsQuery->orderBy('project_year', 'desc')
                                         ->orderBy('id', 'desc')
                                         ->get();

        if ($officerProjects->isEmpty()) {
            return view('admin.index', [
                'title'             => 'ตรวจเอกสารเล่มโครงงาน | ผู้ดูแลระบบ',
                'content'           => 'admin.page_collabora',
                'active_menu'       => 'page_admin_collabora',
                'admin'             => $admin,
                'teachers'          => $teachers,
                'selectedTeacher'   => $filterTeacherId,
                'officerProjects'   => $officerProjects,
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

        // แนบข้อมูลเอกสารและจำนวนสมาชิกให้กับเฉพาะโครงงานที่มีไฟล์เอกสารสร้างไว้แล้วบนดิสก์
        // • ก่อนหน้า: ดึงรายชื่อโครงงานทั้งหมดตามเงื่อนไขอาจารย์
        // • ทำงาน: ตรวจสอบว่ามีบันทึกเอกสารในตาราง documents และมีไฟล์ .docx อยู่จริงบนเครื่องหรือไม่ (ถ้ายังไม่สร้างไฟล์ ไม่ต้องแสดงใน Dropdown)
        // • ถัดไป: ส่งรายการโครงงานที่พร้อมเปิดตรวจไปยังหน้า Blade หรือเปิดโครงงานเป้าหมาย
        $officerProjects = $officerProjects->filter(function ($op) {
            $doc = DB::table('documents')->where('project_id', $op->id)->first();
            if (!$doc) {
                return false;
            }
            $memberIds = DB::table('project_members')
                ->where('project_id', $op->id)
                ->orderBy('student_id', 'asc')
                ->pluck('student_id');
            $pathInfo = $this->resolveProjectFilePath($op, $memberIds);
            if (!file_exists($pathInfo['full_path'])) {
                return false;
            }
            $op->document = $doc;
            $op->members_count = $memberIds->count();
            return true;
        })->values();

        // 3. ตรวจสอบว่ามีโครงงานเป้าหมายหรือไม่
        $targetProjectId = $request->query('id') ?? $request->query('project_id') ?? $id;

        // ถ้าไม่ได้ระบุ id มา ให้แสดงหน้า Landing State เพื่อให้เลือกโครงงานก่อน เหมือนของเจ้าหน้าที่
        if (!$targetProjectId) {
            return view('admin.index', [
                'title'             => 'เลือกโครงงานเพื่อตรวจเอกสาร | ผู้ดูแลระบบ',
                'content'           => 'admin.page_collabora',
                'active_menu'       => 'page_admin_collabora',
                'admin'             => $admin,
                'teachers'          => $teachers,
                'selectedTeacher'   => $filterTeacherId,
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

        $project = $officerProjects->firstWhere('id', (int)$targetProjectId) 
            ?? DB::table('projects')->where('id', (int)$targetProjectId)->first();

        if (!$project) {
            return view('admin.index', [
                'title'             => 'เลือกโครงงานเพื่อตรวจเอกสาร | ผู้ดูแลระบบ',
                'content'           => 'admin.page_collabora',
                'active_menu'       => 'page_admin_collabora',
                'admin'             => $admin,
                'teachers'          => $teachers,
                'selectedTeacher'   => $filterTeacherId,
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

        // 4. ดึงข้อมูลสมาชิกกลุ่ม
        $members = DB::table('project_members')
            ->where('project_members.project_id', $project->id)
            ->leftJoin('student', 'project_members.student_id', '=', 'student.student_id')
            ->select('project_members.student_id', 'student.name', 'student.profile_picture')
            ->orderBy('project_members.student_id', 'asc')
            ->get();

        // 5. ดึงข้อมูลอาจารย์ที่ปรึกษาและกรรมการ
        $advisors = [
            'president'   => $project->advisor_president_id ? DB::table('admins')->where('id', $project->advisor_president_id)->first() : null,
            'committee_1' => $project->advisor_committee_1_id ? DB::table('admins')->where('id', $project->advisor_committee_1_id)->first() : null,
            'committee_2' => $project->advisor_committee_2_id ? DB::table('admins')->where('id', $project->advisor_committee_2_id)->first() : null,
            'special'     => $project->advisor_special ?? null,
        ];

        // 6. คำนวณเส้นทางไฟล์เอกสารผ่าน Helper ส่วนกลาง
        $pathInfo = $this->resolveProjectFilePath($project, $members->pluck('student_id'));
        $groupFolder = $pathInfo['group_folder'];
        $relativeFolder = $pathInfo['relative_folder'];
        $fileName = $pathInfo['file_name'];
        $relativeFilePath = $pathInfo['relative_path'];
        $fullFilePath = $pathInfo['full_path'];
        $cleanTitle = $pathInfo['clean_title'];

        $docRecord = DB::table('documents')->where('project_id', $project->id)->first();
        $isDocumentCreated = ($docRecord !== null && file_exists($fullFilePath));

        // ตรวจสอบการเปิดดูประวัติเวอร์ชันย้อนหลัง (Snapshot Version)
        $reqVersion = $request->query('version');
        $isSnapshotVersion = false;
        $viewVersion = null;

        if (!empty($reqVersion) && $docRecord) {
            $reqVersionInt = (int)$reqVersion;
            $curVer = (int)($docRecord->current_version ?? 1);
            if ($reqVersionInt > 0 && $reqVersionInt < $curVer) {
                $snapshotFile = public_path($relativeFolder . "/versions/v{$reqVersionInt}_{$fileName}");
                if (file_exists($snapshotFile)) {
                    $relativeFilePath = "{$relativeFolder}/versions/v{$reqVersionInt}_{$fileName}";
                    $fullFilePath = $snapshotFile;
                    $isSnapshotVersion = true;
                    $viewVersion = $reqVersionInt;
                }
            }
        }

        // กรณีเอกสารยังไม่ถูกสร้าง
        if (!$isDocumentCreated) {
            return view('admin.index', [
                'title'             => 'เอกสารยังไม่ถูกสร้าง: ' . $cleanTitle,
                'content'           => 'admin.page_collabora',
                'active_menu'       => 'page_admin_collabora',
                'admin'             => $admin,
                'teachers'          => $teachers,
                'selectedTeacher'   => $filterTeacherId,
                'project'           => $project,
                'members'           => $members,
                'advisors'          => $advisors,
                'officerProjects'   => $officerProjects,
                'isDocumentCreated'     => false,
                'isForwardedToOfficer'  => false,
                'isWaitingExam'         => false,
                'isAllTeachersApproved' => false,
                'docStatus'             => 'none',
                'noProjects'            => false,
                'canApprove'        => false,
                'currentStage'      => 'none',
                'currentStageLabel' => '-',
                'approveBtnLabel'   => 'อนุมัติผ่านโครงงาน',
                'canRevoke'         => false,
                'revokeStageLabel'  => '',
                'dutyLabel'         => $dutyLabel,
            ]);
        }

        // 7. สร้าง Stateless Token เปิด Collabora ในโหมด View-Only
        $currentUserId = 'tch_adm_' . $adminId;
        $currentUserName = 'ผู้ดูแลระบบ: ' . (session('name') ?? 'Admin');
        $currentUserPic = session('profile_picture') ?? '';

        $perm = !empty($isSnapshotVersion) ? 'readonly' : 'edit';
        $tokenMode = !empty($isSnapshotVersion) ? 'view' : 'edit';

        $tokenPayload = [
            'u'    => $currentUserId,
            'n'    => $currentUserName,
            'p'    => $currentUserPic,
            'o'    => $request->getSchemeAndHttpHost(),
            't'    => time(),
            'role' => 'admin',
            'mode' => $tokenMode,
        ];
        $accessToken = 'tch_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $docKey = bin2hex($relativeFilePath);
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$perm}&lang=th-TH";

        // 8. คำนวณขั้นตอนและปุ่มอนุมัติ
        $docStatus = $docRecord->status ?? 'draft';

        // [บล็อก: ป้องกันสถานะหลุดเป็น submitted เมื่อโครงงานเพิ่งผ่านการสอบ 50%]
        // • เมื่อโครงงานผ่าน 50% แล้ว ($project->status_project === 'passed_50') และยังไม่มีการกดยืนยันส่งรอบ 100%
        //   สถานะเอกสารต้องเป็น 'draft' เสมอ เพื่อรอนักศึกษาจัดทำเล่ม 100% และส่งตรวจใหม่ ห้ามให้อาจารย์/แอดมินอนุมัติก่อน
        $rawSubApprovals = !empty($docRecord->submission_approvals) ? json_decode($docRecord->submission_approvals, true) : [];
        $hasSubApprovals = is_array($rawSubApprovals) && count($rawSubApprovals) > 0;

        $rawHist = !empty($docRecord->version_history) ? json_decode($docRecord->version_history, true) : [];
        $lastHistStatus = '';
        if (is_array($rawHist) && count($rawHist) > 0) {
            $lastHist = end($rawHist);
            $lastHistStatus = $lastHist['status'] ?? '';
        }
        $isPassed50Drafting = ($project->status_project === 'passed_50' && ($docStatus === 'draft' || $lastHistStatus === 'passed_50_approved' || empty($docRecord->submitted_at) || !$hasSubApprovals));

        if ($isPassed50Drafting && ($docStatus !== 'draft' || !empty($docRecord->submitted_at) || $hasSubApprovals)) {
            DB::table('documents')->where('id', $docRecord->id)->update([
                'status'               => 'draft',
                'submission_approvals' => '[]',
                'teacher_approvals'    => '[]',
                'revision_requests'    => '[]',
                'submitted_at'         => null,
                'updated_at'           => now(),
            ]);
            $docRecord->status = 'draft';
            $docRecord->submitted_at = null;
            $docRecord->submission_approvals = '[]';
            $docRecord->teacher_approvals = '[]';
            $docStatus = 'draft';
        }

        $isForwardedToOfficer = ($docStatus === 'forwarded_to_officer');
        $isWaitingExam = ($docStatus === 'waiting_exam') || in_array($project->status_project, ['waiting_exam_50', 'waiting_exam_100']);
        $isCoop = ($project->type === 'coop');

        if ($project->status_project === 'success') {
            $currentStage = 'success';
            $currentStageLabel = 'ผ่านโครงงานสมบูรณ์แล้ว';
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
            $canApprove = true; // Admin มีสิทธิ์กดอนุมัติได้ตลอดเวลา
        } else {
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
                $canApprove = ($docStatus !== 'draft');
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
                $canApprove = (!$isPassed50Drafting && $docStatus !== 'draft');
            } else {
                $currentStage = 'pending';
                $currentStageLabel = 'รอตรวจ';
                $approveBtnLabel = 'อนุมัติผ่านโครงงาน';
                $canApprove = true;
            }
        }

        // สิทธิ์การยกเลิกการอนุมัติ (Revoke Approval)
        $canRevoke = false;
        $revokeStageLabel = '';
        if (!$isSnapshotVersion) {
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

        // คำนวณเวลาไทย
        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $formatThaiDateTime = function (?int $timestamp) use ($thaiMonths) {
            if (!$timestamp) return '-';
            $d = date('j', $timestamp);
            $m = $thaiMonths[(int)date('n', $timestamp)];
            $y = (int)date('Y', $timestamp) + 543;
            $hi = date('H:i', $timestamp);
            return "{$d} {$m} {$y} เวลา {$hi} น.";
        };

        $updatedTime = !empty($docRecord->updated_at) ? strtotime($docRecord->updated_at) : (file_exists($fullFilePath) ? filemtime($fullFilePath) : null);
        $submittedTime = !empty($docRecord->submitted_at) ? strtotime($docRecord->submitted_at) : null;

        $lastUpdatedFormatted = $formatThaiDateTime($updatedTime);
        $submittedFormatted = $formatThaiDateTime($submittedTime);

        // ดึงประวัติการสั่งแก้ไข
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

        // คำนวณการอนุมัติของอาจารย์แต่ละท่าน
        $requiredAdvisors = [];
        if (!empty($project->advisor_president_id)) {
            $requiredAdvisors[$project->advisor_president_id] = [
                'id'         => $project->advisor_president_id,
                'role'       => 'president',
                'role_label' => 'ประธานที่ปรึกษา',
                'name'       => $advisors['president']->name ?? 'ประธานที่ปรึกษา',
            ];
        }
        if (!empty($project->advisor_committee_1_id)) {
            $requiredAdvisors[$project->advisor_committee_1_id] = [
                'id'         => $project->advisor_committee_1_id,
                'role'       => 'committee_1',
                'role_label' => 'กรรมการคนที่ 1',
                'name'       => $advisors['committee_1']->name ?? 'กรรมการคนที่ 1',
            ];
        }
        if (!empty($project->advisor_committee_2_id)) {
            $requiredAdvisors[$project->advisor_committee_2_id] = [
                'id'         => $project->advisor_committee_2_id,
                'role'       => 'committee_2',
                'role_label' => 'กรรมการคนที่ 2',
                'name'       => $advisors['committee_2']->name ?? 'กรรมการคนที่ 2',
            ];
        }

        $rawTeacherApprovals = !empty($docRecord->teacher_approvals) ? json_decode($docRecord->teacher_approvals, true) : [];
        if (!is_array($rawTeacherApprovals)) $rawTeacherApprovals = [];

        $rawRevisionRequests = !empty($docRecord->revision_requests) ? json_decode($docRecord->revision_requests, true) : [];
        if (!is_array($rawRevisionRequests)) $rawRevisionRequests = [];

        $teacherApprovalList = [];
        $teacherApprovedCount = 0;
        $totalRequiredTeachers = count($requiredAdvisors);

        foreach ($requiredAdvisors as $advId => $advInfo) {
            $advIdStr = (string)$advId;
            $isApproved = isset($rawTeacherApprovals[$advIdStr]);
            if ($isApproved) $teacherApprovedCount++;

            $revRecord = $rawRevisionRequests[$advIdStr] ?? null;
            $isRevisionRequested = ($docRecord->status === 'draft' && $revRecord !== null && empty($revRecord['resolved']));

            $teacherApprovalList[] = [
                'id'                    => $advId,
                'name'                  => $advInfo['name'],
                'role'                  => $advInfo['role'],
                'role_label'            => $advInfo['role_label'],
                'is_approved'           => $isApproved,
                'approved_at'           => $isApproved ? ($rawTeacherApprovals[$advIdStr]['at'] ?? '-') : null,
                'is_revision_requested' => $isRevisionRequested,
                'revision_at'           => $isRevisionRequested ? ($revRecord['at'] ?? '-') : null,
            ];
        }
        $isAllTeachersApproved = ($totalRequiredTeachers > 0 && $teacherApprovedCount >= $totalRequiredTeachers);

        // 6. ระบุเจ้าหน้าที่ผู้รับผิดชอบโครงงานนี้โดยตรงตามตำแหน่งงานในฐานข้อมูล (officer_duty)
        $targetDuty = !empty($isCoop) ? 'coop' : 'project';
        $responsibleOfficer = DB::table('admins')
            ->where('role', 'officer')
            ->where('officer_duty', $targetDuty)
            ->orderBy('id', 'asc')
            ->first();

        if (!$responsibleOfficer) {
            $responsibleOfficer = DB::table('admins')->where('role', 'officer')->first();
        }

        // ดึงรายชื่อเจ้าหน้าที่ทั้งหมดในระบบ (Fallback)
        $officers = DB::table('admins')
            ->where('role', 'officer')
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.index', [
            'title'                 => 'ตรวจเอกสารเล่มโครงงาน: ' . $cleanTitle,
            'content'               => 'admin.page_collabora',
            'active_menu'           => 'page_admin_collabora',
            'admin'                 => $admin,
            'teachers'              => $teachers,
            'selectedTeacher'       => $filterTeacherId,
            'officers'              => $officers,
            'responsibleOfficer'    => $responsibleOfficer,
            'project'               => $project,
            'members'               => $members,
            'advisors'              => $advisors,
            'officerProjects'       => $officerProjects,
            'isDocumentCreated'     => true,
            'noProjects'            => false,
            'actionUrl'             => $actionUrl,
            'accessToken'           => $accessToken,
            'docRecord'             => $docRecord,
            'docStatus'             => $docStatus,
            'fileName'              => $fileName,
            'groupFolder'           => $groupFolder,
            'lastUpdatedFormatted'  => $lastUpdatedFormatted,
            'submittedFormatted'    => $submittedFormatted,
            'currentStage'          => $currentStage,
            'currentStageLabel'     => $currentStageLabel,
            'approveBtnLabel'       => $approveBtnLabel,
            'canApprove'            => $canApprove,
            'isForwardedToOfficer'  => $isForwardedToOfficer,
            'isWaitingExam'         => $isWaitingExam,
            'isPassed50Drafting'    => $isPassed50Drafting ?? false,
            'isSnapshotVersion'     => $isSnapshotVersion,
            'viewVersion'           => $viewVersion,
            'currentVersion'        => $docRecord->current_version ?? 1,
            'hasRevisionHistory'    => $hasRevisionHistory,
            'dutyLabel'             => $dutyLabel,
            'isCoop'                => $isCoop,
            'canRevoke'             => $canRevoke,
            'revokeStageLabel'      => $revokeStageLabel,
            'teacherApprovalList'   => $teacherApprovalList,
            'teacherApprovedCount'  => $teacherApprovedCount,
            'totalRequiredTeachers' => $totalRequiredTeachers,
            'isAllTeachersApproved' => $isAllTeachersApproved,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดอนุมัติรอบขั้นตอนสำหรับ Admin (Approve Stage)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินคลิกปุ่มอนุมัติผ่าน 50% หรือ อนุมัติผ่าน 100% เสร็จเลย
    | • ทำงาน: ปรับสถานะโครงงาน + บันทึกประวัติ version_history ว่าอนุมัติโดย Admin
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปแสดง Toast แจ้งเตือนความสำเร็จและรีเฟรชหน้าจอ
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

    public function approveStage(Request $request)
    {
        $projectId = $request->input('project_id');
        $requestedStage = $request->input('stage'); // 'passed_50' หรือ 'success' หรือ null
        $adminId = session('id');
        $admin = DB::table('admins')->where('id', $adminId)->first();
        $adminName = $admin->name ?? (session('name') ?? 'Admin');

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงานที่ต้องการอนุมัติ'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงานในระบบ'], 404);
        }

        $doc = DB::table('documents')->where('project_id', $projectId)->first();

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) $history = [];

        if ($project->status_project === 'success') {
            return response()->json(['success' => false, 'message' => 'โครงงานนี้ผ่านการอนุมัติสมบูรณ์ 100% แล้ว ไม่จำเป็นต้องอนุมัติซ้ำ'], 422);
        }

        $isCoop = ($project->type === 'coop');

        // [บล็อก: ระบุเจ้าหน้าที่ผู้รับผิดชอบโดยตรงตามตำแหน่งงานในฐานข้อมูล (officer_duty)]
        $officerId = $request->input('officer_id');
        $officerObj = !empty($officerId) ? DB::table('admins')->where('id', $officerId)->first() : null;
        if (!$officerObj) {
            $targetDuty = $isCoop ? 'coop' : 'project';
            $officerObj = DB::table('admins')
                ->where('role', 'officer')
                ->where('officer_duty', $targetDuty)
                ->orderBy('id', 'asc')
                ->first();
            if (!$officerObj) {
                $officerObj = DB::table('admins')->where('role', 'officer')->first();
            }
        }
        $officerDisplayName = $officerObj ? $officerObj->name : ($isCoop ? 'เจ้าหน้าที่สหกิจศึกษา' : 'เจ้าหน้าที่โครงงานทั่วไป');
        $officerApprovedText = "เจ้าหน้าที่: {$officerDisplayName} (อนุมัติในนามโดย Admin: {$adminName})";

        // กรณีที่ 1: แอดมินระบุชัดเจนว่าต้องการอนุมัติผ่าน 50% (เฉพาะโปรเจกต์ทั่วไป)
        if ($requestedStage === 'passed_50') {
            if ($isCoop) {
                return response()->json(['success' => false, 'message' => 'โครงงานประเภทสหกิจศึกษาไม่มีรอบการสอบ 50%'], 422);
            }

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'passed_50_approved',
                'status_text' => 'อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว (' . $officerApprovedText . ')',
                'officer'     => $officerApprovedText,
                'date'        => $dateFormatted,
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'passed_50',
                'updated_at'     => now(),
            ]);

            if ($doc) {
                DB::table('documents')->where('project_id', $projectId)->update([
                    'status'               => 'draft',
                    'submission_approvals' => '[]',
                    'teacher_approvals'    => '[]',
                    'revision_requests'    => '[]',
                    'submitted_at'         => null,
                    'version_history'      => json_encode($history, JSON_UNESCAPED_UNICODE),
                    'updated_at'           => now(),
                ]);
            }

            // ยิงแจ้งเตือนและส่งอีเมลหานักศึกษาทุกคนในกลุ่มโครงงาน
            $this->notifyStudentsStagePassed($projectId, 'passed_50', $officerDisplayName, $project->title_th);
            \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติผ่านการสอบก้าวหน้า 50% ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านการสอบก้าวหน้า 50% ในนาม ' . $officerDisplayName . ' เรียบร้อยแล้ว ระบบเปิดให้นักศึกษาจัดทำเล่ม 100% ต่อไป',
                'stage'   => 'passed_50',
            ]);
        }

        // กรณีที่ 2: แอดมินระบุชัดเจนว่าต้องการอนุมัติผ่าน 100% เสร็จเลย (ทั้งสหกิจและโปรเจกต์)
        if ($requestedStage === 'success') {
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'success_approved',
                'status_text' => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% เสร็จสิ้นกระบวนการ (' . $officerApprovedText . ')',
                'officer'     => $officerApprovedText,
                'date'        => $dateFormatted,
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'success',
                'updated_at'     => now(),
            ]);

            if ($doc) {
                DB::table('documents')->where('project_id', $projectId)->update([
                    'status'          => 'approved',
                    'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                    'updated_at'      => now(),
                ]);
            }

            $this->syncStudentStatusByProject((int)$projectId, 'passed');

            // ยิงแจ้งเตือนและส่งอีเมลหานักศึกษาทุกคนในกลุ่มโครงงาน
            $this->notifyStudentsStagePassed($projectId, 'passed_100', $officerDisplayName, $project->title_th);
            \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ในนาม ' . $officerDisplayName . ' เสร็จสิ้นเรียบร้อยแล้ว',
                'stage'   => 'success',
            ]);
        }

        // กรณีที่ 3: อนุมัติตามขั้นตอนปกติ (แบ่งเป็น 2 จังหวะ: forwarded_to_officer -> waiting_exam_50/100 -> passed_50 / success)
        if ($doc && $doc->status === 'forwarded_to_officer') {
            $newProjectStatus = ($isCoop || $project->status_project === 'passed_50') ? 'waiting_exam_100' : 'waiting_exam_50';
            $examLabel = $isCoop
                ? 'รอสอบสหกิจศึกษา'
                : ($newProjectStatus === 'waiting_exam_50' ? 'รอสอบก้าวหน้า 50%' : 'รอสอบเล่มสมบูรณ์ (100%)');
            $examStageKey = $isCoop ? 'waiting_exam_coop' : $newProjectStatus;

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => $examStageKey,
                'status_text' => "อนุมัติเอกสารผ่านเรียบร้อยแล้ว เข้าสู่สถานะ{$examLabel} ({$officerApprovedText})",
                'officer'     => $officerApprovedText,
                'date'        => $dateFormatted,
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => $newProjectStatus,
                'updated_at'     => now(),
            ]);

            DB::table('documents')->where('project_id', $projectId)->update([
                'status'          => 'waiting_exam',
                'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'      => now(),
            ]);

            $this->notifyStudentsStagePassed($projectId, $examStageKey, $officerDisplayName, $project->title_th);
            \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติเอกสาร ({$examLabel}) ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

            return response()->json([
                'success' => true,
                'message' => "อนุมัติเอกสารในนาม {$officerDisplayName} เรียบร้อยแล้ว สถานะโครงงานเปลี่ยนเป็น \"{$examLabel}\"",
                'stage'   => $newProjectStatus,
            ]);
        }

        if ($isCoop) {
            // สหกิจศึกษา: อนุมัติรอบเดียวจบ
            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'success_approved',
                'status_text' => 'อนุมัติผ่านเล่มโครงงานสหกิจศึกษาเรียบร้อยแล้ว (' . $officerApprovedText . ')',
                'officer'     => $officerApprovedText,
                'date'        => $dateFormatted,
            ];

            DB::table('projects')->where('id', $projectId)->update([
                'status_project' => 'success',
                'updated_at'     => now(),
            ]);

            if ($doc) {
                DB::table('documents')->where('project_id', $projectId)->update([
                    'status'          => 'approved',
                    'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                    'updated_at'      => now(),
                ]);
            }

            $this->syncStudentStatusByProject((int)$projectId, 'passed');

            // ยิงแจ้งเตือนและส่งอีเมลหานักศึกษาทุกคนในกลุ่มโครงงาน
            $this->notifyStudentsStagePassed($projectId, 'passed_100', $officerDisplayName, $project->title_th);
            \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติผ่านเล่มโครงงานสหกิจศึกษา ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

            return response()->json([
                'success' => true,
                'message' => 'อนุมัติผ่านเล่มโครงงานสหกิจศึกษาในนาม ' . $officerDisplayName . ' เรียบร้อยแล้ว',
                'stage'   => 'success',
            ]);
        } else {
            // โครงงานทั่วไป: รอบแรก ('wait' หรือ 'waiting_exam_50') -> passed_50, รอบสอง ('passed_50' หรือ 'waiting_exam_100') -> success
            if (in_array($project->status_project, ['wait', 'waiting_exam_50'])) {
                $history[] = [
                    'version'     => (int)($doc->current_version ?? 1),
                    'status'      => 'passed_50_approved',
                    'status_text' => 'อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว (' . $officerApprovedText . ')',
                    'officer'     => $officerApprovedText,
                    'date'        => $dateFormatted,
                ];

                DB::table('projects')->where('id', $projectId)->update([
                    'status_project' => 'passed_50',
                    'updated_at'     => now(),
                ]);

                if ($doc) {
                    DB::table('documents')->where('project_id', $projectId)->update([
                        'status'               => 'draft',
                        'submission_approvals' => '[]',
                        'teacher_approvals'    => '[]',
                        'revision_requests'    => '[]',
                        'submitted_at'         => null,
                        'version_history'      => json_encode($history, JSON_UNESCAPED_UNICODE),
                        'updated_at'           => now(),
                    ]);
                }

                // ยิงแจ้งเตือนและส่งอีเมลหานักศึกษาทุกคนในกลุ่มโครงงาน
                $this->notifyStudentsStagePassed($projectId, 'passed_50', $officerDisplayName, $project->title_th);
                \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติผ่านการสอบก้าวหน้า 50% ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

                return response()->json([
                    'success' => true,
                    'message' => 'อนุมัติผ่านการสอบก้าวหน้า 50% ในนาม ' . $officerDisplayName . ' เรียบร้อยแล้ว ระบบเปิดให้นักศึกษาจัดทำเล่ม 100% ต่อไป',
                    'stage'   => 'passed_50',
                ]);
            } else {
                $history[] = [
                    'version'     => (int)($doc->current_version ?? 1),
                    'status'      => 'success_approved',
                    'status_text' => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% (' . $officerApprovedText . ')',
                    'officer'     => $officerApprovedText,
                    'date'        => $dateFormatted,
                ];

                DB::table('projects')->where('id', $projectId)->update([
                    'status_project' => 'success',
                    'updated_at'     => now(),
                ]);

                if ($doc) {
                    DB::table('documents')->where('project_id', $projectId)->update([
                        'status'          => 'approved',
                        'version_history' => json_encode($history, JSON_UNESCAPED_UNICODE),
                        'updated_at'      => now(),
                    ]);
                }

                $this->syncStudentStatusByProject((int)$projectId, 'passed');

                // ยิงแจ้งเตือนและส่งอีเมลหานักศึกษาทุกคนในกลุ่มโครงงาน
                $this->notifyStudentsStagePassed($projectId, 'passed_100', $officerDisplayName, $project->title_th);
                \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ในนาม {$officerDisplayName} โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

                return response()->json([
                    'success' => true,
                    'message' => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ในนาม ' . $officerDisplayName . ' สำเร็จการศึกษาเรียบร้อยแล้ว',
                    'stage'   => 'success',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: เมธอดขอยกเลิกการอนุมัติสำหรับ Admin (Revoke Stage)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินคลิกปุ่ม "ยกเลิกการอนุมัติ" ใน Modal
    | • ทำงาน: ย้อนสถานะโครงการกลับไปขั้นตอนก่อนหน้า
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอ
    */
    public function revokeStage(Request $request)
    {
        $projectId = $request->input('project_id');
        $adminId = session('id');
        $admin = DB::table('admins')->where('id', $adminId)->first();
        $adminName = $admin->name ?? (session('name') ?? 'Admin');

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงานที่ต้องการยกเลิกการอนุมัติ'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        $doc = DB::table('documents')->where('project_id', $projectId)->first();

        if (!$project || !$doc) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงานหรือเอกสารในระบบ'], 404);
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) $history = [];

        $isCoop = ($project->type === 'coop');

        // กรณีพิเศษ: ยกเลิกสถานะ "รอสอบ" (waiting_exam_50 / waiting_exam_100) กลับเป็น "รอเจ้าหน้าที่ตรวจเอกสาร"
        if ($doc->status === 'waiting_exam' || in_array($project->status_project, ['waiting_exam_50', 'waiting_exam_100'])) {
            $rollbackProjStatus = ($isCoop || $project->status_project === 'waiting_exam_50' || $project->status_project === 'wait')
                ? 'wait'
                : 'passed_50';

            $history[] = [
                'version'     => (int)($doc->current_version ?? 1),
                'status'      => 'approval_revoked',
                'at'          => $dateFormatted,
                'approved_by' => "Admin: {$adminName}",
                'note'        => 'ยกเลิกสถานะรอสอบ โดยผู้ดูแลระบบ ย้อนกลับมารอเจ้าหน้าที่ตรวจเอกสาร',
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

            \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) ยกเลิกสถานะรอสอบย้อนกลับเป็นรอเจ้าหน้าที่ตรวจ โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

            return response()->json([
                'success' => true,
                'message' => 'ยกเลิกสถานะรอสอบเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอเจ้าหน้าที่ตรวจเอกสาร"',
                'stage'   => 'forwarded_to_officer',
            ]);
        }

        if ($isCoop) {
            if ($project->status_project === 'success') {
                $history[] = [
                    'version'     => (int)($doc->current_version ?? 1),
                    'status'      => 'approval_revoked',
                    'at'          => $dateFormatted,
                    'approved_by' => "Admin: {$adminName}",
                    'note'        => 'ยกเลิกการอนุมัติผ่านเล่มโครงงานสหกิจศึกษา โดยผู้ดูแลระบบ',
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

                \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) ยกเลิกการอนุมัติผ่านเล่มโครงงานสหกิจศึกษา โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

                return response()->json([
                    'success' => true,
                    'message' => 'ยกเลิกการอนุมัติผ่านเล่มโครงงานสหกิจศึกษาเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจ"',
                    'stage'   => 'wait',
                ]);
            }
        } else {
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

                $rollbackStatus = $hasPassed50 ? 'passed_50' : 'wait';
                $rollbackMsg = $hasPassed50 
                    ? 'ยกเลิกการอนุมัติเล่มสมบูรณ์เรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 100%"'
                    : 'ยกเลิกการอนุมัติเรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 50%"';

                $history[] = [
                    'version'     => (int)($doc->current_version ?? 1),
                    'status'      => 'approval_revoked',
                    'at'          => $dateFormatted,
                    'approved_by' => "Admin: {$adminName}",
                    'note'        => 'ยกเลิกการอนุมัติผ่านเล่มสมบูรณ์ 100% โดยผู้ดูแลระบบ',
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

                \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) ยกเลิกการอนุมัติผ่านเล่มสมบูรณ์ 100% โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

                return response()->json([
                    'success' => true,
                    'message' => $rollbackMsg,
                    'stage'   => $rollbackStatus,
                ]);
            } elseif ($project->status_project === 'passed_50') {
                $history[] = [
                    'version'     => (int)($doc->current_version ?? 1),
                    'status'      => 'approval_revoked',
                    'at'          => $dateFormatted,
                    'approved_by' => "Admin: {$adminName}",
                    'note'        => 'ยกเลิกการอนุมัติผ่านสอบ 50% ย้อนกลับมาเป็นรอตรวจรอบ 50% โดยผู้ดูแลระบบ',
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

                \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) ยกเลิกการอนุมัติผ่านสอบ 50% โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

                return response()->json([
                    'success' => true,
                    'message' => 'ยกเลิกการอนุมัติผ่านสอบ 50% เรียบร้อยแล้ว สถานะถูกย้อนกลับมาเป็น "รอตรวจรอบ 50%"',
                    'stage'   => 'wait',
                ]);
            }
        }

        return response()->json(['success' => false, 'message' => 'ไม่สามารถยกเลิกการอนุมัติในสถานะปัจจุบันได้'], 400);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 4: เมธอดอนุมัติหรือยกเลิกการอนุมัติแทนอาจารย์ที่ปรึกษา (Approve / Revoke as Teacher)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินกดเลือกอนุมัติหรือยกเลิกการอนุมัติผ่าน SweetAlert2 ในหน้าจอ
    | • การทำงาน: อัปเดตฟิลด์ teacher_approvals ในตาราง documents (เพิ่มหรือลบตาม action)
    | • ทำงานต่อ: ส่ง JSON แจ้งสถานะกลับไปให้ SweetAlert2 แสดงผลและรีโหลดหน้าจอ
    */
    public function approveAsTeacher(Request $request)
    {
        $projectId = $request->input('project_id');
        $advisorId = $request->input('advisor_id'); // รหัสอาจารย์ หรือ 'all'
        $action    = $request->input('action', 'approve'); // 'approve' หรือ 'revoke'
        $adminName = session('name') ?? 'Admin';

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงาน'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        $doc = DB::table('documents')->where('project_id', $projectId)->first();

        if (!$project || !$doc) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงานหรือเอกสาร'], 404);
        }

        $rawApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
        if (!is_array($rawApprovals)) $rawApprovals = [];

        $rawRevisionRequests = !empty($doc->revision_requests) ? json_decode($doc->revision_requests, true) : [];
        if (!is_array($rawRevisionRequests)) $rawRevisionRequests = [];

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $requiredIds = array_filter([
            $project->advisor_president_id,
            $project->advisor_committee_1_id,
            $project->advisor_committee_2_id,
        ]);

        $updateDoc = [
            'updated_at' => now(),
        ];

        if ($action === 'request_revision') {
            // [บล็อก: ตรวจสอบสถานะการอนุมัติของอาจารย์ท่านนี้]
            // • ก่อนหน้า: ตรวจสอบข้อมูลโครงงานและเอกสาร
            // • ทำงาน: หากอาจารย์ท่านนี้ได้รับการอนุมัติแล้ว ต้องกดยกเลิกการอนุมัติก่อน จึงจะสั่งส่งกลับไปแก้ได้
            // • ถัดไป: ดำเนินการสร้างคำสั่งส่งกลับไปแก้ไขในนามอาจารย์
            if (isset($rawApprovals[(string)$advisorId])) {
                return response()->json([
                    'success' => false,
                    'message' => 'อาจารย์ท่านนี้ได้รับการอนุมัติแล้ว กรุณากดยกเลิกการอนุมัติก่อน จึงจะสามารถส่งกลับไปให้นักศึกษาแก้ไขได้'
                ], 422);
            }

            // [กรณีส่งกลับไปแก้ไขในนามอาจารย์ที่ระบุ]
            $roleLabel = 'อาจารย์ที่ปรึกษา';
            if ((string)$project->advisor_president_id === (string)$advisorId) {
                $roleLabel = 'ประธานที่ปรึกษา';
            } elseif ((string)$project->advisor_committee_1_id === (string)$advisorId) {
                $roleLabel = 'กรรมการคนที่ 1';
            } elseif ((string)$project->advisor_committee_2_id === (string)$advisorId) {
                $roleLabel = 'กรรมการคนที่ 2';
            }
            $tObj = DB::table('admins')->where('id', $advisorId)->first();
            $advisorName = $tObj->name ?? 'อาจารย์';
            $userAvatar = !empty($tObj->profile_picture) ? $tObj->profile_picture : null;

            $rawRevisionRequests[(string)$advisorId] = [
                'user_id'    => (int)$advisorId,
                'user_name'  => $advisorName,
                'user_role'  => 'teacher',
                'role_label' => $roleLabel,
                'at'         => $dateFormatted,
                'reason'     => 'ส่งกลับไปให้นักศึกษาแก้ไข (โดยแอดมินดำเนินการแทน)',
                'resolved'   => false,
            ];
            // ถอนการอนุมัติของอาจารย์ท่านนี้
            unset($rawApprovals[(string)$advisorId]);

            $comments = !empty($doc->comments) ? json_decode($doc->comments, true) : [];
            if (!is_array($comments)) $comments = [];
            $comments[] = [
                'id'          => 'rev_' . $ts . '_' . substr(bin2hex(random_bytes(4)), 0, 6),
                'user_id'     => (string)$advisorId,
                'user_name'   => (string)$advisorName,
                'user_role'   => 'teacher',
                'user_avatar' => $userAvatar,
                'type'        => 'revision_request',
                'message'     => 'อาจารย์ส่งกลับไปให้นักศึกษาแก้ไข',
                'created_at'  => $dateFormatted,
                'status'      => 'pending',
                'resolved_by' => null,
                'replies'     => [],
            ];

            $updateDoc['comments']              = json_encode($comments, JSON_UNESCAPED_UNICODE);
            $updateDoc['revision_requests']     = json_encode($rawRevisionRequests, JSON_UNESCAPED_UNICODE);
            $updateDoc['teacher_approvals']     = json_encode($rawApprovals, JSON_UNESCAPED_UNICODE);
            $updateDoc['status']                = 'draft';
            $updateDoc['submission_approvals']  = json_encode([], JSON_UNESCAPED_UNICODE);
            $updateDoc['submitted_at']          = null;

            // ยิงแจ้งเตือนไปยังนักศึกษาผู้จัดทำโครงงาน (Notification & Email Trigger)
            $students = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $projectId)
                ->select('student.id', 'student.student_id', 'student.name', 'student.email')
                ->get();

            $pTitle = $project->title_th ?: 'โครงงาน';
            $reviewUrl = url('/collabora/' . $projectId);

            foreach ($students as $std) {
                // 1. ส่งการแจ้งเตือนกระดิ่ง
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $std->id,
                    'student',
                    $projectId,
                    'revision',
                    'อาจารย์ส่งเล่มกลับมาให้คุณแก้ไข',
                    $pTitle,
                    $reviewUrl,
                    $advisorName
                );

                // 2. ส่งอีเมลแจ้งเตือนไปยังนักศึกษา (หากระบุอีเมลไว้)
                if (!empty($std->email) && filter_var($std->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $stdEmail = $std->email;
                        $stdName  = $std->name;
                        \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($stdEmail, $stdName, $advisorName, $roleLabel, $pTitle, $reviewUrl) {
                            $html = view('theme.massage_send_mail', [
                                'mailType'     => 'revision',
                                'studentName'  => $stdName,
                                'teacherName'  => "{$advisorName} ({$roleLabel})",
                                'projectTitle' => $pTitle,
                                'reason'       => 'ส่งกลับไปให้นักศึกษาแก้ไข (โดยแอดมินดำเนินการแทน)',
                                'reviewUrl'    => $reviewUrl,
                            ])->render();

                            $message->to($stdEmail)
                                    ->subject("แจ้งเตือนอาจารย์ส่งเล่มโครงงานกลับมาให้แก้ไข — {$pTitle}")
                                    ->html($html);
                        });
                        \App\Models\SystemLogmodel::record('mail_sent', "ส่งอีเมลแจ้งเตือนแก้ไขเล่ม ({$pTitle}) ไปยังนักศึกษา: {$stdName} ({$stdEmail})", session('id'), 'admin');
                    } catch (\Throwable $e) {
                        Log::error("Failed to send admin revision email to {$std->email}: " . $e->getMessage());
                    }
                }
            }

            $msg = 'ส่งเล่มโครงงานกลับไปแก้ไขในนาม ' . $advisorName . ' เรียบร้อยแล้ว';
        } elseif ($action === 'cancel_revision') {
            // [กรณียกเลิกคำสั่งส่งกลับไปแก้ไขของอาจารย์ที่ระบุ]
            unset($rawRevisionRequests[(string)$advisorId]);

            $hasRemainingRev = false;
            foreach ($rawRevisionRequests as $rItem) {
                if (is_array($rItem) && empty($rItem['resolved'])) {
                    $hasRemainingRev = true;
                    break;
                }
            }
            if (!$hasRemainingRev && $doc->status === 'draft') {
                $updateDoc['status'] = 'submitted';
            }
            $updateDoc['revision_requests'] = json_encode($rawRevisionRequests, JSON_UNESCAPED_UNICODE);
            $msg = 'ยกเลิกคำสั่งส่งกลับไปแก้ไขเรียบร้อยแล้ว';
        } elseif ($action === 'revoke') {
            // [กรณีขอยกเลิกการอนุมัติ]
            if ($advisorId === 'all') {
                foreach ($requiredIds as $rId) {
                    unset($rawApprovals[(string)$rId]);
                }
                $msg = 'ยกเลิกการอนุมัติแทนอาจารย์ทุกคนเรียบร้อยแล้ว';
            } else {
                unset($rawApprovals[(string)$advisorId]);
                $msg = 'ยกเลิกการอนุมัติแทนอาจารย์เรียบร้อยแล้ว';
            }
            $updateDoc['teacher_approvals'] = json_encode($rawApprovals, JSON_UNESCAPED_UNICODE);
        } else {
            // [กรณีบันทึกการอนุมัติแทน]
            if ($advisorId === 'all') {
                foreach ($requiredIds as $rId) {
                    $rawApprovals[(string)$rId] = [
                        'at'         => $dateFormatted,
                        'by'         => 'admin',
                        'admin_name' => $adminName,
                    ];
                    unset($rawRevisionRequests[(string)$rId]);
                }
                $msg = 'อนุมัติแทนอาจารย์ทุกคนเรียบร้อยแล้ว (100%)';
            } else {
                $rawApprovals[(string)$advisorId] = [
                    'at'         => $dateFormatted,
                    'by'         => 'admin',
                    'admin_name' => $adminName,
                ];
                unset($rawRevisionRequests[(string)$advisorId]);
                $msg = 'บันทึกการอนุมัติแทนอาจารย์เรียบร้อยแล้ว';
            }
            $updateDoc['teacher_approvals'] = json_encode($rawApprovals, JSON_UNESCAPED_UNICODE);
            $updateDoc['revision_requests'] = json_encode($rawRevisionRequests, JSON_UNESCAPED_UNICODE);
        }

        DB::table('documents')->where('project_id', $projectId)->update($updateDoc);

        // บันทึก Log การดำเนินการของแอดมินในนามอาจารย์ลงตาราง system_logs
        $targetAdvisorLabel = ($advisorId === 'all')
            ? 'อาจารย์ทุกคน'
            : (DB::table('admins')->where('id', $advisorId)->value('name') ?? "อาจารย์ ID {$advisorId}");
        $logActionDesc = match ($action) {
            'request_revision' => "แอดมิน ({$adminName}) กดส่งกลับไปให้นักศึกษาแก้ไข ในนาม {$targetAdvisorLabel} โครงงาน: {$project->title_th}",
            'cancel_revision'  => "แอดมิน ({$adminName}) ยกเลิกคำสั่งส่งกลับแก้ไข ในนาม {$targetAdvisorLabel} โครงงาน: {$project->title_th}",
            'revoke'           => "แอดมิน ({$adminName}) ยกเลิกการอนุมัติ ในนาม {$targetAdvisorLabel} โครงงาน: {$project->title_th}",
            default            => "แอดมิน ({$adminName}) กดอนุมัติ ในนาม {$targetAdvisorLabel} โครงงาน: {$project->title_th}",
        };
        \App\Models\SystemLogmodel::record('system', $logActionDesc, session('id'), 'admin', $adminName);

        // แจ้งเตือนนักศึกษาในกลุ่มเมื่อแอดมินอนุมัติ/ยกเลิก/ยกเลิกส่งแก้ไขแทนอาจารย์
        if (in_array($action, ['approve', 'revoke', 'cancel_revision', '']) && Schema::hasTable('boxnotifications')) {
            $notifType = ($action === 'revoke') ? 'teacher_revoke_approval' : (($action === 'cancel_revision') ? 'cancel_revision' : 'approved');
            $stdIds = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $projectId)
                ->pluck('student.id');
            foreach ($stdIds as $sId) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $sId,
                    'student',
                    $projectId,
                    $notifType,
                    null,
                    $project->title_th,
                    url('/collabora/' . $projectId),
                    "แอดมิน ({$adminName}) ในนาม {$targetAdvisorLabel}"
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 5: เมธอดส่งต่อให้เจ้าหน้าที่ทันที (Force Forward to Officer)
    |--------------------------------------------------------------------------
    */
    public function forwardToOfficer(Request $request)
    {
        $projectId = $request->input('project_id');

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงาน'], 400);
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement("ALTER TABLE `documents` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'draft'");
            } catch (\Throwable $e) {}
        }

        DB::table('documents')->where('project_id', $projectId)->update([
            'status'     => 'forwarded_to_officer',
            'updated_at' => now(),
        ]);

        // ยิงแจ้งเตือนไปยังเจ้าหน้าที่สายงานที่รับผิดชอบ (Notification Trigger & Email) + แจ้งเตือนนักศึกษา
        $pObj = DB::table('projects')->where('id', $projectId)->first();
        if ($pObj) {
            $senderName = session('name') ?? 'คณะกรรมการอาจารย์';
            $reviewUrl = url('/officer/collabora/' . $projectId);
            $targetDuty = ($pObj->type === 'coop') ? 'coop' : 'project';

            $officers = DB::table('admins')
                ->where('role', 'officer')
                ->where('officer_duty', $targetDuty)
                ->get();
            if ($officers->isEmpty()) {
                $officers = DB::table('admins')->where('role', 'officer')->get();
            }

            foreach ($officers as $off) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $off->id,
                    'officer',
                    $projectId,
                    'forwarded',
                    'มีเล่มโครงงานใหม่ส่งต่อมาให้ท่านตรวจรับ!',
                    $pObj->title_th,
                    $reviewUrl,
                    $senderName
                );
            }

            // แจ้งเตือนนักศึกษาทุกคนในกลุ่มว่าส่งต่อเจ้าหน้าที่แล้ว
            $stdIds = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $projectId)
                ->pluck('student.id');
            foreach ($stdIds as $sId) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $sId,
                    'student',
                    $projectId,
                    'forwarded',
                    'ส่งต่อเล่มโครงงานไปยังเจ้าหน้าที่แล้ว',
                    $pObj->title_th,
                    url('/collabora/' . $projectId),
                    $senderName
                );
            }

            // [บล็อก: ส่งอีเมลแจ้งเตือนไปยังเจ้าหน้าที่สายงานนั้นเมื่อส่งต่อเล่ม]
            foreach ($officers as $off) {
                if (!empty($off->email) && filter_var($off->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $targetEmail = $off->email;
                        $targetName = $off->name;
                        Mail::send([], [], function ($message) use ($targetEmail, $targetName, $pObj, $reviewUrl, $senderName) {
                            $html = view('theme.massage_send_mail', [
                                'mailType'     => 'forwarded',
                                'officerName'  => $targetName,
                                'projectTitle' => $pObj->title_th,
                                'senderName'   => $senderName,
                                'reviewUrl'    => $reviewUrl,
                            ])->render();

                            $message->to($targetEmail, $targetName)
                                    ->subject("แจ้งเตือนมีเล่มโครงงานส่งต่อมาให้เจ้าหน้าที่ตรวจรับ — {$pObj->title_th}")
                                    ->html($html);
                        });
                        Log::info("Sent forward email to officer: {$targetEmail} for project ID: {$projectId}");
                    } catch (\Throwable $e) {
                        Log::warning("Failed to send forward email to officer {$off->email}: " . $e->getMessage());
                    }
                }
            }
        }

        $adminName = session('name') ?? 'Admin';
        \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) กดส่งต่อเล่มเอกสารให้เจ้าหน้าที่ โครงงาน: " . ($pObj->title_th ?? "ID {$projectId}"), session('id'), 'admin', $adminName);

        return response()->json([
            'success' => true,
            'message' => 'ส่งต่อเอกสารไปยังเจ้าหน้าที่เรียบร้อยแล้ว',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 6: เมธอด Super Pass อนุมัติผ่านเล่มสมบูรณ์ 100% ทันที (One-Click Success)
    |--------------------------------------------------------------------------
    */
    public function superApprove(Request $request)
    {
        $projectId = $request->input('project_id');
        $adminName = session('name') ?? 'Admin';

        if (!$projectId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสโครงงาน'], 400);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        $doc = DB::table('documents')->where('project_id', $projectId)->first();

        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงาน'], 404);
        }

        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $ts = time();
        $dateFormatted = date('j', $ts) . ' ' . $thaiMonths[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';

        $requiredIds = array_filter([
            $project->advisor_president_id,
            $project->advisor_committee_1_id,
            $project->advisor_committee_2_id,
        ]);
        $rawApprovals = [];
        foreach ($requiredIds as $rId) {
            $rawApprovals[(string)$rId] = [
                'at'         => $dateFormatted,
                'by'         => 'super_admin_bypass',
                'admin_name' => $adminName,
            ];
        }

        $history = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (!is_array($history)) $history = [];

        $history[] = [
            'version'     => (int)($doc->current_version ?? 1),
            'status'      => 'super_approved',
            'status_text' => 'อนุมัติผ่านเล่มสมบูรณ์ทันที (Super Admin One-Click Pass)',
            'officer'     => "Super Admin: {$adminName}",
            'date'        => $dateFormatted,
        ];

        DB::table('projects')->where('id', $projectId)->update([
            'status_project' => 'success',
            'updated_at'     => now(),
        ]);

        if ($doc) {
            DB::table('documents')->where('project_id', $projectId)->update([
                'status'            => 'approved',
                'teacher_approvals' => json_encode($rawApprovals, JSON_UNESCAPED_UNICODE),
                'version_history'   => json_encode($history, JSON_UNESCAPED_UNICODE),
                'updated_at'        => now(),
            ]);

            $this->syncStudentStatusByProject((int)$projectId, 'passed');

            // [บล็อกแจ้งเตือน: แจ้งนักศึกษาใน Box Notification และอีเมลเมื่อแอดมินกด Super Pass 100%]
            // ก่อนหน้า: อัปเดตสถานะโครงงานเป็น success และเอกสารเป็น success_approved แล้ว
            // ถัดไป: บันทึก SystemLog และส่ง JSON ตอบกลับหน้าแอดมิน
            $stdMembers = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $projectId)
                ->select('student.id', 'student.name', 'student.email')
                ->get();
            foreach ($stdMembers as $stu) {
                \App\Http\Controllers\Boxnotificationcontroller::send(
                    $stu->id,
                    'student',
                    $projectId,
                    'super_pass',
                    'ยินดีด้วย! โครงงานได้รับการอนุมัติผ่านพิเศษ (100%)',
                    $project->title_th,
                    url('/collabora/' . $projectId),
                    $adminName
                );

                if (!empty($stu->email) && filter_var($stu->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $targetEmail = $stu->email;
                        $targetName  = $stu->name;
                        $pTitle      = $project->title_th;
                        $targetUrl   = url('/collabora/' . $projectId);
                        Mail::send([], [], function ($message) use ($targetEmail, $targetName, $pTitle, $targetUrl) {
                            $html = view('theme.massage_send_mail', [
                                'mailType'     => 'passed_100',
                                'studentName'  => $targetName,
                                'projectTitle' => $pTitle,
                                'targetUrl'    => $targetUrl,
                            ])->render();

                            $message->to($targetEmail, $targetName)
                                    ->subject("ยินดีด้วย! โครงงานผ่านการอนุมัติสมบูรณ์ 100% — {$pTitle}")
                                    ->html($html);
                        });
                    } catch (\Throwable $mailEx) {
                        Log::warning("Super Pass email failed for {$stu->email}: " . $mailEx->getMessage());
                    }
                }
            }
        }

        \App\Models\SystemLogmodel::record('system', "แอดมิน ({$adminName}) กดอนุมัติทางลัดผ่านเล่มสมบูรณ์ 100% (Super Pass) โครงงาน: {$project->title_th}", session('id'), 'admin', $adminName);

        return response()->json([
            'success' => true,
            'message' => 'อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% ทันทีเรียบร้อยแล้ว (Super Pass)',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 7: Helper แจ้งเตือนนักศึกษาเมื่อผ่านการสอบก้าวหน้า 50% หรือ 100%
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เจ้าหน้าที่หรือแอดมินอนุมัติผ่านรอบ 50% หรือ 100%
    | • การทำงาน: ยิง In-App Notification (กระดิ่ง) และส่ง Email แจ้งเตือนไปยังนักศึกษาทุกคนในกลุ่มโครงงาน
    | • ทำงานต่อ: จบการทำงานและส่งผลลัพธ์กลับไปยังหน้าจอ
    */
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
    | ก้อนที่ 8: เมธอดเผยแพร่โครงงานสู่สาธารณะ (Publish Project) สำหรับ Admin
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: แอดมินคลิกปุ่ม "เผยแพร่โครงงาน" ในหน้า Collabora หรือการ์ดโครงงาน
    | • ทำงาน: 1. ปรับปรุงชนิดคอลัมน์ status_project ให้รองรับ 'publish'
    |          2. อัปเดต projects.status_project = 'publish'
    |          3. บันทึกประวัติลง documents.version_history
    |          4. ส่งแจ้งเตือนให้นักศึกษาและอาจารย์ทราบ
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอทันที
    */
    public function publishProject(Request $request)
    {
        $projectId = (int)$request->input('project_id');
        $adminName = session('name') ?? 'Admin';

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
            'by'          => "Admin: {$adminName}",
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

        \App\Models\SystemLogmodel::record('project_publish', "แอดมินเผยแพร่โครงงาน ({$project->title_th}) สู่สาธารณะ", session('id'), 'admin');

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
                $adminName
            );
            if (!empty($st->email) && filter_var($st->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stdEmail = $st->email;
                    $stdName = $st->name;
                    \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($stdEmail, $stdName, $project, $pubUrl) {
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
    | ก้อนที่ 9: เมธอดยกเลิกการเผยแพร่โครงงาน (Unpublish Project) สำหรับ Admin
    |--------------------------------------------------------------------------
    */
    public function unpublishProject(Request $request)
    {
        $projectId = (int)$request->input('project_id');
        $adminName = session('name') ?? 'Admin';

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
            'by'          => "Admin: {$adminName}",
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

        \App\Models\SystemLogmodel::record('project_unpublish', "แอดมินยกเลิกการเผยแพร่โครงงาน ({$project->title_th})", session('id'), 'admin');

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
                $adminName
            );
            if (!empty($st->email) && filter_var($st->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    $stdEmail = $st->email;
                    $stdName = $st->name;
                    \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($stdEmail, $stdName, $project, $unpubUrl) {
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

    /**
     * [Helper ส่วนกลาง: คำนวณเส้นทางไฟล์ .docx ของโครงงาน]
     * • ก่อนหน้า: ได้ข้อมูล $project และรายชื่อรหัสนักศึกษาในกลุ่ม
     * • ทำงาน: ประกอบ relative_folder, file_name, relative_path และ full_path ให้เป็นมาตรฐานเดียว
     * • ถัดไป: นำไปใช้ทั้งกรองรายการที่มีไฟล์จริงใน Dropdown และเปิดไฟล์ใน Editor
     */
    private function resolveProjectFilePath(object $project, $memberStudentIds): array
    {
        $type = ($project->type === 'coop') ? 'coop' : 'project';
        $rawYear = (int)($project->project_year ?? 0);
        $year = ($rawYear >= 2500) ? (string)$rawYear : (string)(date('Y') + 543);

        $last3Digits = [];
        foreach ($memberStudentIds as $sidRaw) {
            $sid = trim((string)$sidRaw);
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
        $relativePath = $useOdt ? $odtRel : $docxRel;

        return [
            'group_folder'    => $groupFolder,
            'relative_folder' => $relativeFolder,
            'file_name'       => $fileName,
            'relative_path'   => $relativePath,
            'full_path'       => public_path($relativePath),
            'clean_title'     => $cleanTitle,
        ];
    }

    /**
     * [บล็อก: แปลงและเปิดดูเล่มเอกสารโครงงานเป็น PDF (ใช้ร่วมกันทั้ง Admin, Teacher, Officer)]
     * • ก่อนหน้า: ผู้ใช้คลิกปุ่ม PDF บนการ์ดโครงงาน หรือปุ่ม "ดู PDF" บนแถบ Header ของหน้า Collabora
     * • ทำงาน: 1. ตรวจสอบสิทธิ์การเข้าถึงโครงงานตาม Role ใน session
     *          2. ค้นหาไฟล์เอกสารหลัก (.odt เป็นหลัก, .docx เป็น fallback)
     *          3. ส่งแปลงผ่าน Collabora /cool/convert-to/pdf และสตรีมกลับเป็น PDF แบบ inline
     * • ถัดไป: เบราว์เซอร์แสดงผลหน้ากระดาษ A4 ในแท็บใหม่ทันที โดยไม่เปิดเซสชัน Collabora Editor ค้างใน RAM
     */
    public function previewPdf(Request $request, $id)
    {
        $projectId = (int)$id;
        if ($projectId <= 0) {
            abort(404, 'ไม่พบรหัสโครงงาน');
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            abort(404, 'ไม่พบข้อมูลโครงงาน');
        }

        $role = session('role');
        $userId = session('id');

        if ($role === 'teacher') {
            $isAssigned = in_array((int)$userId, [
                (int)($project->advisor_president_id ?? 0),
                (int)($project->advisor_committee_1_id ?? 0),
                (int)($project->advisor_committee_2_id ?? 0),
                (int)($project->advisor_special ?? 0),
            ], true);

            if (!$isAssigned && Schema::hasTable('project_special_advisors')) {
                $isAssigned = DB::table('project_special_advisors')
                    ->where('project_id', $projectId)
                    ->where('admin_id', $userId)
                    ->exists();
            }

            if (!$isAssigned) {
                abort(403, 'คุณไม่มีสิทธิ์เข้าถึงเอกสารของโครงงานนี้');
            }
        } elseif ($role === 'officer') {
            $officer = DB::table('admins')->where('id', $userId)->first();
            $officerDuty = $officer->officer_duty ?? session('officer_duty') ?? 'project';
            $allowedType = ($officerDuty === 'coop') ? 'coop' : 'project';

            if (($project->type ?? 'project') !== $allowedType) {
                abort(403, 'คุณไม่มีสิทธิ์เข้าถึงเอกสารของโครงงานประเภทนี้');
            }
        } elseif ($role !== 'admin') {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงเอกสารนี้');
        }

        $memberStudentIds = DB::table('project_members')
            ->where('project_id', $projectId)
            ->orderBy('student_id', 'asc')
            ->pluck('student_id')
            ->toArray();

        $fileMeta = $this->resolveProjectFilePath($project, $memberStudentIds);
        $fullFilePath = $fileMeta['full_path'];

        // ค้นหาไฟล์สำรองในโฟลเดอร์กลุ่มกรณีชื่อไฟล์มีการเปลี่ยน
        if (!file_exists($fullFilePath)) {
            $folderPath = public_path($fileMeta['relative_folder']);
            if (is_dir($folderPath)) {
                $candidates = array_merge(
                    glob($folderPath . DIRECTORY_SEPARATOR . '*.odt') ?: [],
                    glob($folderPath . DIRECTORY_SEPARATOR . '*.docx') ?: []
                );
                if (!empty($candidates) && file_exists($candidates[0])) {
                    $fullFilePath = $candidates[0];
                }
            }
        }

        if (!file_exists($fullFilePath)) {
            abort(404, 'ยังไม่มีไฟล์เอกสารสำหรับแสดงตัวอย่าง PDF');
        }

        $collaboraInternalUrl = rtrim(env('COLLABORA_INTERNAL_URL', 'http://127.0.0.1:9980'), '/');

        try {
            $response = Http::withoutVerifying()
                ->timeout(30)
                ->attach('data', file_get_contents($fullFilePath), basename($fullFilePath))
                ->post("{$collaboraInternalUrl}/cool/convert-to/pdf");

            if (!$response->successful()) {
                Log::warning("previewPdf Collabora conversion failed for project {$projectId}: HTTP " . $response->status());
                abort(502, 'ไม่สามารถแปลงเอกสารเป็น PDF ได้ในขณะนี้');
            }

            $pdfData = $response->body();
            $safeName = $fileMeta['clean_title'] . '.pdf';

            return response($pdfData, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . rawurlencode($safeName) . '"; filename*=UTF-8\'\'' . rawurlencode($safeName),
                'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        } catch (\Throwable $e) {
            Log::error("previewPdf error for project {$projectId}: " . $e->getMessage());
            abort(502, 'เกิดข้อผิดพลาดในการเชื่อมต่อระบบแปลงเอกสาร PDF');
        }
    }

    /**
     * ล้างสถานะโครงงานเพื่อเริ่มใหม่ (คงไฟล์เอกสารเดิม) หรือ ยกเลิกโครงงาน สำหรับแอดมิน
     */
    public function resetOrCancelProject(Request $request)
    {
        $adminId = session('id');
        $adminName = session('name') ?? 'ผู้ดูแลระบบ';
        $projectId = $request->input('project_id');
        $mode = $request->input('mode');

        if (!in_array($mode, ['reset', 'cancel'], true)) {
            return response()->json(['success' => false, 'message' => 'รูปแบบคำสั่งไม่ถูกต้อง'], 422);
        }

        $project = DB::table('projects')->where('id', $projectId)->first();
        if (!$project) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลโครงงาน'], 404);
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
                            'approved_by' => "Admin: {$adminName}",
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
                $logDetail = "แอดมิน ({$adminName}) ล้างสถานะโครงงานเพื่อเริ่มตรวจ/สอบใหม่ (คงไฟล์เอกสารเดิม) ({$project->title_th})";
                $respMsg   = 'ล้างสถานะโครงงานเรียบร้อยแล้ว นักศึกษาสามารถเริ่มส่งตรวจให้อาจารย์ใหม่ได้โดยไฟล์เอกสารเดิมยังคงอยู่';
            } else {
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
                $logDetail = "แอดมิน ({$adminName}) ยกเลิกโครงงาน ({$project->title_th})";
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
                        $adminName,
                        $adminId,
                        'admin'
                    );
                }

                $advisorIds = array_filter([
                    $project->advisor_president_id ?? null,
                    $project->advisor_committee_1_id ?? null,
                    $project->advisor_committee_2_id ?? null,
                ]);
                if (Schema::hasTable('project_special_advisors')) {
                    $spIds = DB::table('project_special_advisors')
                        ->where('project_id', $projectId)
                        ->whereNotNull('admin_id')
                        ->pluck('admin_id')
                        ->toArray();
                    $advisorIds = array_merge($advisorIds, $spIds);
                }
                foreach (array_unique(array_map('intval', $advisorIds)) as $advId) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $advId,
                        'teacher',
                        $projectId,
                        $notifType,
                        null,
                        null,
                        null,
                        $adminName,
                        $adminId,
                        'admin'
                    );
                }
            }

            \App\Models\SystemLogmodel::record($logAction, $logDetail, $adminId, 'admin', $adminName);
            DB::commit();

            session()->flash('result', 'true');
            session()->flash('message', $respMsg);

            return response()->json(['success' => true, 'message' => $respMsg]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Admin resetOrCancelProject failed for Project ID {$projectId}: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()], 500);
        }
    }
}
