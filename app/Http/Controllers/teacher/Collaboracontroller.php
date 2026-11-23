<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;

class Collaboracontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดแสดงหน้าตรวจเอกสาร Collabora Online สำหรับอาจารย์ (View-Only Mode)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกเมนู "ตรวจเอกสาร (Word)" หรือคลิกปุ่ม "เปิดตรวจเอกสาร" จากหน้า Dashboard
    | • ทำงาน: 1. ตรวจสอบข้อมูลโครงงานและสมาชิกกลุ่ม
    |          2. ตรวจสอบว่านักศึกษาสร้างไฟล์เอกสารขึ้นมาหรือยัง
    |             - หากยังไม่สร้าง: แสดงหน้าแจ้งเตือนพร้อมข้อมูลกลุ่ม
    |             - หากสร้างแล้ว: ส่ง Token พิเศษ (tch_) เปิด Collabora ในโหมด View-Only (ห้ามแก้ไข)
    |          3. ตรวจสอบสถานะการส่งตรวจ เพื่อกำหนดสิทธิ์ปุ่ม "ส่งต่อไปยังเจ้าหน้าที่"
    | • ทำงานต่อ: ส่งข้อมูลเรนเดอร์ผ่าน View teacher.index -> teacher.page_collabora
    */
    public function editor(Request $request, $id = null)
    {
        $teacherId = session('id');
        $teacher = DB::table('admins')->where('id', $teacherId)->first();

        // 1. ดึงรายการโครงงานทั้งหมดที่อาจารย์คนนี้รับผิดชอบ (ประธาน หรือ กรรมการ)
        $teacherProjects = DB::table('projects')
            ->where(function ($q) use ($teacherId) {
                $q->where('advisor_president_id', $teacherId)
                  ->orWhere('advisor_committee_1_id', $teacherId)
                  ->orWhere('advisor_committee_2_id', $teacherId);
            })
            ->where('status_project', '!=', 'cancel')
            ->where('status_project', '!=', 'completed')
            ->orderBy('project_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        if ($teacherProjects->isEmpty()) {
            return view('teacher.index', [
                'content'             => 'teacher.page_collabora',
                'active_menu'         => 'document',
                'teacher'             => $teacher,
                'noProjects'          => true,
                'isDocumentCreated'   => false,
            ]);
        }

        // ดึงข้อมูลสถานะเอกสารและจำนวนสมาชิกให้กับทุกโครงงานเพื่อนำไปแสดงผลใน Dropdown และการ์ดเลือก
        foreach ($teacherProjects as $tp) {
            $tp->document = DB::table('documents')->where('project_id', $tp->id)->first();
            $tp->members_count = DB::table('project_members')->where('project_id', $tp->id)->count();
        }

        // 2. ตรวจสอบว่ามีการระบุโครงงานเป้าหมายหรือไม่ (จาก query project_id หรือ $id)
        $targetProjectId = $request->query('project_id') ?? $id;

        // ถ้าไม่ได้ระบุ project_id มา ให้แสดงหน้า Landing State เพื่อให้อาจารย์เลือกโครงงานก่อน
        if (!$targetProjectId) {
            return view('teacher.index', [
                'content'             => 'teacher.page_collabora',
                'active_menu'         => 'document',
                'teacher'             => $teacher,
                'teacherProjects'     => $teacherProjects,
                'needsSelection'      => true,
                'noProjects'          => false,
                'isDocumentCreated'   => false,
            ]);
        }

        $project = $teacherProjects->firstWhere('id', (int)$targetProjectId);

        // หากระบุ project_id มาแต่ไม่พบในรายการโครงงานที่อาจารย์ดูแล
        if (!$project) {
            return view('teacher.index', [
                'content'             => 'teacher.page_collabora',
                'active_menu'         => 'document',
                'teacher'             => $teacher,
                'teacherProjects'     => $teacherProjects,
                'needsSelection'      => true,
                'noProjects'          => false,
                'isDocumentCreated'   => false,
                'notFoundProject'     => true,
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

        // 6. ตรวจสอบสถานะการสร้างเอกสาร (เช็กทั้งไฟล์จริงบนดิสก์และเรคคอร์ดในตาราง documents)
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

        // 7. ถ้าเอกสารยังไม่ถูกสร้าง: ส่งสถานะแจ้งเตือนออกไปยังหน้า Blade
        if (!$isDocumentCreated) {
            return view('teacher.index', [
                'content'             => 'teacher.page_collabora',
                'active_menu'         => 'document',
                'teacher'             => $teacher,
                'project'             => $project,
                'members'             => $members,
                'advisors'            => $advisors,
                'teacherProjects'     => $teacherProjects,
                'isDocumentCreated'   => false,
                'noProjects'          => false,
                'docRecord'           => $docRecord,
                'docStatus'           => $docRecord->status ?? 'none',
            ]);
        }

        // 8. ถ้าเอกสารสร้างแล้ว: สร้าง Stateless Token สำหรับอาจารย์ (View-Only Mode)
        $currentUserId = 'tch_' . $teacherId;
        $currentUserName = $teacher->name ?? 'อาจารย์ผู้ตรวจ';
        $currentUserPic = $teacher->profile_picture ?? '';

        $perm = !empty($isSnapshotVersion) ? 'readonly' : 'edit';
        $tokenMode = !empty($isSnapshotVersion) ? 'view' : 'edit';

        $tokenPayload = [
            'u'    => $currentUserId,
            'n'    => $currentUserName,
            'p'    => $currentUserPic,
            'o'    => $request->getSchemeAndHttpHost(),
            't'    => time(),
            'role' => 'teacher',
            'mode' => $tokenMode,
        ];
        $accessToken = 'tch_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $docKey = bin2hex($relativeFilePath);
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        // ส่ง permission=edit เพื่อให้อาจารย์ตรวจและแก้ไขเนื้อหาในเล่มได้ (หรือ readonly หากเปิดดู snapshot ประวัติย้อนหลัง)
        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$perm}&lang=th-TH";

        // [บล็อก 1.9: คำนวณสถานะการอนุมัติร่วมกันของประธานและกรรมการ (Teacher Co-Approvals)]
        // ดึงรายชื่ออาจารย์ที่ปรึกษาและกรรมการที่ต้องอนุมัติในโครงงานนี้
        $requiredAdvisors = [];
        if (!empty($project->advisor_president_id)) {
            $presAdmin = $advisors['president'] ?? null;
            $requiredAdvisors[$project->advisor_president_id] = [
                'id'         => $project->advisor_president_id,
                'role'       => 'president',
                'role_label' => 'ประธานที่ปรึกษา',
                'name'       => $presAdmin->name ?? 'ประธานที่ปรึกษา',
                'avatar'     => !empty($presAdmin->profile_picture) ? asset($presAdmin->profile_picture) : null,
            ];
        }
        if (!empty($project->advisor_committee_1_id)) {
            $c1Admin = $advisors['committee_1'] ?? null;
            $requiredAdvisors[$project->advisor_committee_1_id] = [
                'id'         => $project->advisor_committee_1_id,
                'role'       => 'committee_1',
                'role_label' => 'กรรมการคนที่ 1',
                'name'       => $c1Admin->name ?? 'กรรมการคนที่ 1',
                'avatar'     => !empty($c1Admin->profile_picture) ? asset($c1Admin->profile_picture) : null,
            ];
        }
        if (!empty($project->advisor_committee_2_id)) {
            $c2Admin = $advisors['committee_2'] ?? null;
            $requiredAdvisors[$project->advisor_committee_2_id] = [
                'id'         => $project->advisor_committee_2_id,
                'role'       => 'committee_2',
                'role_label' => 'กรรมการคนที่ 2',
                'name'       => $c2Admin->name ?? 'กรรมการคนที่ 2',
                'avatar'     => !empty($c2Admin->profile_picture) ? asset($c2Admin->profile_picture) : null,
            ];
        }

        // ถอดรหัส JSON การอนุมัติของอาจารย์จาก teacher_approvals
        $rawTeacherApprovals = [];
        if (!empty($docRecord->teacher_approvals)) {
            $decodedApprovals = json_decode($docRecord->teacher_approvals, true);
            if (is_array($decodedApprovals)) {
                $rawTeacherApprovals = $decodedApprovals;
            }
        }

        // ถอดรหัส JSON คำสั่งส่งกลับไปแก้ไขจาก revision_requests
        $rawRevisionRequests = [];
        if (!empty($docRecord->revision_requests)) {
            $decodedRevs = json_decode($docRecord->revision_requests, true);
            if (is_array($decodedRevs)) {
                $rawRevisionRequests = $decodedRevs;
            }
        }

        $teacherApprovalList = [];
        $teacherApprovedCount = 0;
        $totalRequiredTeachers = count($requiredAdvisors);
        $hasCurrentTeacherApproved = false;
        $hasCurrentTeacherRequestedRevision = false;
        $currentTeacherRoleLabel = 'ที่ปรึกษา/กรรมการ';

        foreach ($requiredAdvisors as $advId => $advInfo) {
            $advIdStr = (string)$advId;
            $approvalRecord = $rawTeacherApprovals[$advIdStr] ?? null;
            $isApproved = ($approvalRecord !== null);

            $revRecord = $rawRevisionRequests[$advIdStr] ?? null;
            // [บล็อก: ตรวจสอบสถานะคำสั่งส่งกลับไปแก้ไขของอาจารย์ท่านนี้]
            // • ก่อนหน้า: อ่านข้อมูล revision_requests และสถานะของเล่มเอกสาร
            // • ทำงาน: คำสั่งแก้ไขจะมีผล (Active) เฉพาะตอนที่เล่มยังเป็น 'draft' (รอนักศึกษาแก้)
            //          หากนักศึกษาส่งเล่มกลับมาแล้ว (status เป็น 'submitted' หรือ 'forwarded_to_officer')
            //          จะถือว่ารอบการแก้ไขเดิมสิ้นสุดแล้ว ให้อาจารย์เริ่มต้นรอบตรวจใหม่ (isRevisionRequested = false)
            // • ถัดไป: ปุ่มในหน้า Collabora จะรีเซ็ตกลับเป็น "อนุมัติเล่ม" แทนที่จะค้างเป็น "คุณส่งกลับไปแก้ไข"
            $isRevisionRequested = ($docRecord->status === 'draft' && $revRecord !== null && empty($revRecord['resolved']));

            if ($isApproved) {
                $teacherApprovedCount++;
            }
            if ((string)$teacherId === $advIdStr) {
                $hasCurrentTeacherApproved = $isApproved;
                $hasCurrentTeacherRequestedRevision = $isRevisionRequested;
                $currentTeacherRoleLabel = $advInfo['role_label'];
            }

            $teacherApprovalList[] = [
                'id'                    => $advId,
                'name'                  => $advInfo['name'],
                'role'                  => $advInfo['role'],
                'role_label'            => $advInfo['role_label'],
                'avatar'                => $advInfo['avatar'],
                'is_approved'           => $isApproved,
                'approved_at'           => $isApproved ? ($approvalRecord['at'] ?? '-') : null,
                'is_revision_requested' => $isRevisionRequested,
                'revision_at'           => $isRevisionRequested ? ($revRecord['at'] ?? '-') : null,
                'revision_reason'       => $isRevisionRequested ? ($revRecord['reason'] ?? '') : null,
                'is_me'                 => ((string)$teacherId === $advIdStr),
            ];
        }

        $hasAnyRevisionRequest = false;
        foreach ($teacherApprovalList as $advItem) {
            if (!empty($advItem['is_revision_requested'])) {
                $hasAnyRevisionRequest = true;
                break;
            }
        }

        // ตรวจสอบว่าเอกสารกำลังอยู่ระหว่างส่งให้นักศึกษาแก้ไขตามคำขอของเจ้าหน้าที่หรือไม่
        $rawRevRequests = !empty($docRecord->revision_requests) ? json_decode($docRecord->revision_requests, true) : [];
        $isReturnedByOfficer = (is_array($rawRevRequests) && !empty($rawRevRequests['officer']) && empty($rawRevRequests['officer']['resolved']));

        $isAllTeachersApproved = ($totalRequiredTeachers > 0 && $teacherApprovedCount >= $totalRequiredTeachers);

        // ตรวจสอบเงื่อนไขการส่งต่อให้เจ้าหน้าที่:
        // 1. สถานะต้องเป็น 'submitted' (นักศึกษาส่งมาให้ตรวจแล้ว)
        // 2. คณะกรรมการและประธานที่ปรึกษาทุกคนต้องกดอนุมัติครบ 100%
        $docStatus = $docRecord->status ?? 'draft';

        // [บล็อก: ป้องกันสถานะหลุดเป็น submitted เมื่อโครงงานเพิ่งผ่านการสอบ 50%]
        // • เมื่อโครงงานผ่าน 50% แล้ว ($project->status_project === 'passed_50') และยังไม่มีการกดยืนยันส่งรอบ 100%
        //   สถานะเอกสารต้องเป็น 'draft' เสมอ เพื่อรอนักศึกษาจัดทำเล่ม 100% และส่งตรวจใหม่ ห้ามให้อาจารย์อนุมัติก่อน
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

        // [บล็อก: ซ่อมแซมและคืนสถานะ 'submitted' เฉพาะกรณีนักศึกษากดยืนยันส่งตรวจจริง]
        if ($docStatus === 'draft' && !$isPassed50Drafting && !$hasAnyRevisionRequest && !$isReturnedByOfficer && $hasSubApprovals && !empty($docRecord->submitted_at) && $teacherApprovedCount > 0) {
            DB::table('documents')->where('id', $docRecord->id)->update([
                'status'       => 'submitted',
                'updated_at'   => now(),
            ]);
            $docRecord->status = 'submitted';
            $docStatus = 'submitted';
        }

        $canForwardToOfficer = ($docStatus === 'submitted' && $isAllTeachersApproved);

        // คำนวณเวลาการแก้ไขล่าสุด และเวลาที่นักศึกษาส่งตรวจ
        $updatedTime = !empty($docRecord->updated_at) 
            ? strtotime($docRecord->updated_at) 
            : (file_exists($fullFilePath) ? filemtime($fullFilePath) : null);
        $submittedTime = !empty($docRecord->submitted_at) 
            ? strtotime($docRecord->submitted_at) 
            : null;

        // มีการแก้ไขหลังจากกดส่งตรวจหรือไม่ (เผื่อเวลาประมวลผล 60 วินาที)
        $isModifiedAfterSubmission = ($submittedTime && $updatedTime && ($updatedTime - $submittedTime > 60));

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

        return view('teacher.index', [
            'content'                   => 'teacher.page_collabora',
            'active_menu'               => 'document',
            'teacher'                   => $teacher,
            'project'                   => $project,
            'members'                   => $members,
            'advisors'                  => $advisors,
            'teacherProjects'           => $teacherProjects,
            'isDocumentCreated'         => true,
            'noProjects'                => false,
            'actionUrl'                 => $actionUrl,
            'accessToken'               => $accessToken,
            'docRecord'                 => $docRecord,
            'docStatus'                 => $docStatus,
            'canForwardToOfficer'       => $canForwardToOfficer,
            'fileName'                  => $fileName,
            'lastUpdatedFormatted'      => $lastUpdatedFormatted,
            'submittedFormatted'        => $submittedFormatted,
            'isModifiedAfterSubmission' => $isModifiedAfterSubmission,
            'teacherApprovalList'       => $teacherApprovalList,
            'teacherApprovedCount'      => $teacherApprovedCount,
            'teacherTotalRequired'      => $totalRequiredTeachers,
            'hasCurrentTeacherApproved'         => $hasCurrentTeacherApproved,
            'hasCurrentTeacherRequestedRevision'=> $hasCurrentTeacherRequestedRevision ?? false,
            'hasAnyRevisionRequest'             => $hasAnyRevisionRequest ?? false,
            'isReturnedByOfficer'               => $isReturnedByOfficer ?? false,
            'isPassed50Drafting'                => $isPassed50Drafting ?? false,
            'currentTeacherRoleLabel'           => $currentTeacherRoleLabel,
            'isAllTeachersApproved'             => $isAllTeachersApproved,
            'isSnapshotVersion'                 => $isSnapshotVersion ?? false,
            'viewVersion'                       => $viewVersion ?? null,
            'currentVersion'                    => $docRecord->current_version ?? 1,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดส่งต่อเล่มเอกสารให้เจ้าหน้าที่ (Forward to Officer)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "ส่งต่อให้เจ้าหน้าที่"
    | • ทำงาน: 1. ตรวจสอบสิทธิ์และสถานะเอกสารว่านักศึกษากดส่งมาแล้วจริงหรือไม่ ('submitted')
    |          2. ตรวจสอบเงื่อนไขสำคัญ: ประธานและกรรมการทุกคนต้องกดอนุมัติครบ 100%
    |          3. อัปเดตสถานะในตาราง documents เป็น 'forwarded_to_officer'
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปแสดงกล่องแจ้งเตือนความสำเร็จบนหน้าเว็บ
    */
    public function forwardToOfficer(Request $request)
    {
        $projectId = $request->input('project_id');
        $teacherId = session('id');

        if (!$projectId) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบรหัสโครงงานที่ต้องการส่งต่อ',
            ], 400);
        }

        // ตรวจสอบความถูกต้องว่าอาจารย์มีส่วนเกี่ยวข้องกับโครงงานนี้
        $project = DB::table('projects')
            ->where('id', $projectId)
            ->where(function ($q) use ($teacherId) {
                $q->where('advisor_president_id', $teacherId)
                  ->orWhere('advisor_committee_1_id', $teacherId)
                  ->orWhere('advisor_committee_2_id', $teacherId);
            })
            ->first();

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'ท่านไม่มีสิทธิ์ในการจัดการเอกสารโครงงานนี้',
            ], 403);
        }

        // ตรวจสอบสถานะเอกสาร
        $doc = DB::table('documents')->where('project_id', $projectId)->first();

        if (!$doc) {
            return response()->json([
                'success' => false,
                'message' => 'เอกสารของโครงงานนี้ยังไม่ถูกสร้าง',
            ], 400);
        }

        // เงื่อนไขที่ 1: ถ้ายังไม่เคยส่งตรวจ (status != 'submitted') จะส่งต่อไม่ได้
        if ($doc->status !== 'submitted') {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถส่งต่อไปยังเจ้าหน้าที่ได้ เนื่องจากนักศึกษายังไม่ได้กดส่งเล่มเพื่อตรวจ',
            ], 422);
        }

        // เงื่อนไขที่ 2: ประธานและกรรมการทุกคนต้องกดอนุมัติครบ 100% ก่อนจึงจะส่งต่อได้
        $requiredTeacherIds = array_filter([
            $project->advisor_president_id,
            $project->advisor_committee_1_id,
            $project->advisor_committee_2_id,
        ]);
        $totalRequired = count($requiredTeacherIds);

        $rawApprovals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
        if (!is_array($rawApprovals)) {
            $rawApprovals = [];
        }

        $approvedCount = 0;
        foreach ($requiredTeacherIds as $rId) {
            if (isset($rawApprovals[(string)$rId])) {
                $approvedCount++;
            }
        }

        if ($approvedCount < $totalRequired) {
            return response()->json([
                'success' => false,
                'message' => "ไม่สามารถส่งต่อไปยังเจ้าหน้าที่ได้ เนื่องจากประธานและกรรมการยังอนุมัติไม่ครบทุกคน (อนุมัติแล้ว {$approvedCount}/{$totalRequired} ท่าน)",
            ], 422);
        }

        // ตรวจสอบและขยายขนาดคอลัมน์ status เพื่อรองรับ 'forwarded_to_officer' (รันเฉพาะ MySQL)
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement("ALTER TABLE `documents` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'draft'");
            } catch (\Throwable $e) {}
        }

        // อัปเดตสถานะเอกสารส่งต่อไปยังเจ้าหน้าที่
        DB::table('documents')
            ->where('project_id', $projectId)
            ->update([
                'status'     => 'forwarded_to_officer',
                'updated_at' => now(),
            ]);

        $teacherRecord = DB::table('admins')->where('id', $teacherId)->first();
        $teacherName = $teacherRecord->name ?? (session('name') ?? 'อาจารย์');
        $senderName = "อาจารย์: {$teacherName}";
        $reviewUrl = url('/officer/collabora/' . $projectId);

        // ยิงการแจ้งเตือนไปยังเจ้าหน้าที่ (Notification Trigger)
        \App\Http\Controllers\Boxnotificationcontroller::send(
            null,
            'officer',
            $projectId,
            'forwarded',
            'มีเล่มโครงงานใหม่ส่งต่อมาให้ท่านตรวจรับ!',
            $project->title_th,
            $reviewUrl,
            $senderName
        );

        // [บล็อก: ส่งอีเมลแจ้งเตือนไปยังเจ้าหน้าที่ทุกคนในระบบเมื่ออาจารย์ส่งต่อเล่ม]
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
                    Mail::send([], [], function ($message) use ($targetEmail, $targetName, $project, $reviewUrl, $senderName) {
                        $html = view('theme.massage_send_mail', [
                            'mailType'     => 'forwarded',
                            'officerName'  => $targetName,
                            'projectTitle' => $project->title_th,
                            'senderName'   => $senderName,
                            'reviewUrl'    => $reviewUrl,
                        ])->render();

                        $message->to($targetEmail, $targetName)
                                ->subject("แจ้งเตือนมีเล่มโครงงานส่งต่อมาให้เจ้าหน้าที่ตรวจรับ — {$project->title_th}")
                                ->html($html);
                    });
                    Log::info("Sent forward email to officer: {$targetEmail} for project ID: {$projectId}");
                } catch (\Throwable $e) {
                    Log::warning("Failed to send forward email to officer {$off->email}: " . $e->getMessage());
                }
            }
        }
        $flashMsg = "คุณ {$teacherName} ได้ส่งต่อเล่มโครงงานให้เจ้าหน้าที่ตรวจรับเรียบร้อยแล้ว";
        session()->flash('result', 'true');
        session()->flash('message', $flashMsg);

        Log::info("Teacher ID {$teacherId} forwarded project document ID {$doc->id} to officer after full approval ({$approvedCount}/{$totalRequired}).");

        return response()->json([
            'success' => true,
            'message' => $flashMsg,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: เมธอดสลับการอนุมัติของอาจารย์ที่ปรึกษา/กรรมการ (Teacher Toggle Approval)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "อนุมัติเล่มโครงงาน" หรือ "ยกเลิกการอนุมัติ"
    | • ทำงาน: 1. ตรวจสอบบทบาทของอาจารย์ในโครงงานนี้ (ประธาน / กรรมการ 1 / กรรมการ 2)
    |          2. บันทึกหรือถอนการอนุมัติในฟิลด์ documents.teacher_approvals
    |          3. คำนวณสรุปว่าอนุมัติครบทุกคนหรือยัง เพื่อปลดล็อคปุ่มส่งต่อเจ้าหน้าที่
    | • ทำงานต่อ: ส่งผลลัพธ์ JSON กลับไปอัปเดตหน้าจอแบบ Real-time
    */
    public function toggleApproval(Request $request)
    {
        try {
            $projectId = $request->input('project_id');
            $teacherId = session('id');

            if (!$projectId || !$teacherId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ข้อมูลเซสชันหรือรหัสโครงงานไม่ถูกต้อง',
                ], 400);
            }

            $project = DB::table('projects')->where('id', $projectId)->first();
            if (!$project) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลโครงงาน',
                ], 404);
            }

            // ตรวจสอบว่าอาจารย์คนนี้มีบทบาทใดในโครงงานนี้
            $myRole = null;
            $myRoleLabel = '';
            if ($project->advisor_president_id == $teacherId) {
                $myRole = 'president';
                $myRoleLabel = 'ประธานที่ปรึกษา';
            } elseif ($project->advisor_committee_1_id == $teacherId) {
                $myRole = 'committee_1';
                $myRoleLabel = 'กรรมการคนที่ 1';
            } elseif ($project->advisor_committee_2_id == $teacherId) {
                $myRole = 'committee_2';
                $myRoleLabel = 'กรรมการคนที่ 2';
            }

            if (!$myRole) {
                return response()->json([
                    'success' => false,
                    'message' => 'ท่านไม่ได้เป็นประธานหรือกรรมการในโครงงานนี้ จึงไม่มีสิทธิ์กดอนุมัติ',
                ], 403);
            }

            $doc = DB::table('documents')->where('project_id', $projectId)->first();
            if (!$doc) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบเอกสารของโครงงานนี้ในระบบ',
                ], 404);
            }

            if ($doc->status === 'forwarded_to_officer' || $doc->status === 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'เล่มเอกสารถูกส่งต่อให้เจ้าหน้าที่แล้ว ไม่สามารถเปลี่ยนสถานะการอนุมัติหรือยกเลิกได้',
                ], 422);
            }

            if ($doc->status !== 'submitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'นักศึกษายังไม่ได้กดส่งเล่มเพื่อตรวจ จึงยังไม่สามารถกดอนุมัติได้',
                ], 422);
            }

            // ถอดรหัส teacher_approvals
            $approvals = !empty($doc->teacher_approvals) ? json_decode($doc->teacher_approvals, true) : [];
            if (!is_array($approvals)) {
                $approvals = [];
            }

            $teacherRecord = DB::table('admins')->where('id', $teacherId)->first();
            $teacherName = $teacherRecord->name ?? (session('name') ?? 'อาจารย์ผู้ตรวจ');

            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $now = time();
            $formattedNow = date('j', $now) . ' ' . $thaiMonths[(int)date('n', $now)] . ' ' . (date('Y', $now) + 543) . ' ' . date('H:i', $now) . ' น.';

            $teacherIdStr = (string)$teacherId;
            $isNowApproved = false;

            if (isset($approvals[$teacherIdStr])) {
                unset($approvals[$teacherIdStr]);
                $isNowApproved = false;
                $msg = "คุณ {$teacherName} ({$myRoleLabel}) ได้ยกเลิกการอนุมัติเล่มโครงงานแล้ว";
            } else {
                $approvals[$teacherIdStr] = [
                    'id'         => $teacherId,
                    'role'       => $myRole,
                    'role_label' => $myRoleLabel,
                    'name'       => $teacherName,
                    'at'         => $formattedNow,
                ];
                $isNowApproved = true;
                $msg = "คุณ {$teacherName} ({$myRoleLabel}) ได้อนุมัติเล่มโครงงานเรียบร้อยแล้ว";
            }

            // ตรวจสอบและสร้างคอลัมน์ teacher_approvals หากยังไม่มีในตาราง
            if (!Schema::hasColumn('documents', 'teacher_approvals')) {
                Schema::table('documents', function (Blueprint $table) {
                    $table->json('teacher_approvals')->nullable()->after('submission_approvals');
                });
            }

            // ตรวจสอบและขยายขนาดคอลัมน์ status เพื่อรองรับ 'forwarded_to_officer' (รันเฉพาะ MySQL)
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement("ALTER TABLE `documents` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'draft'");
                } catch (\Throwable $e) {
                    // ข้ามหากปรับแล้วหรือไม่มีสิทธิ์ ALTER
                }
            }

            // คำนวณสรุปว่าประธานและกรรมการอนุมัติครบทุกคนแล้วหรือยัง
            $requiredTeacherIds = array_filter([
                $project->advisor_president_id,
                $project->advisor_committee_1_id,
                $project->advisor_committee_2_id,
            ]);
            $totalRequired = count($requiredTeacherIds);
            $approvedCount = 0;
            foreach ($requiredTeacherIds as $rId) {
                if (isset($approvals[(string)$rId])) {
                    $approvedCount++;
                }
            }
            $isAllApproved = ($approvedCount >= $totalRequired && $totalRequired > 0);

            // [บล็อก 3: บันทึกข้อมูลและส่งต่อให้เจ้าหน้าที่โดยอัตโนมัติหากอนุมัติครบทุกคน]
            // • ก่อนหน้า: ตรวจสอบและคำนวณจำนวนการอนุมัติของประธานและกรรมการ
            // • ทำงาน: หากอนุมัติครบทุกคน (เช่น 3/3 หรือ 2/2) ให้ปรับสถานะเอกสารเป็น 'forwarded_to_officer' อัตโนมัติทันที
            // • ถัดไป: ส่งผลลัพธ์แจ้งเตือนและรีโหลดหน้าจอ
            $updateData = [
                'teacher_approvals' => json_encode($approvals, JSON_UNESCAPED_UNICODE),
                'updated_at'        => now(),
            ];

            // หากอาจารย์ท่านนี้เคยกดสั่งแก้ไขไว้ เมื่อเปลี่ยนใจมากดอนุมัติ ให้เคลียร์คำสั่งแก้ออก
            if ($isNowApproved && !empty($doc->revision_requests)) {
                $revRequests = json_decode($doc->revision_requests, true);
                if (is_array($revRequests) && isset($revRequests[$teacherIdStr])) {
                    unset($revRequests[$teacherIdStr]);
                    $updateData['revision_requests'] = json_encode($revRequests, JSON_UNESCAPED_UNICODE);
                }
            }

            if ($isAllApproved) {
                $updateData['status'] = 'forwarded_to_officer';
                $msg = "คุณ {$teacherName} ({$myRoleLabel}) ได้อนุมัติเล่มโครงงานเรียบร้อยแล้ว (กรรมการอนุมัติครบทุกคนแล้ว ระบบจึงส่งต่อเล่มเอกสารถึงเจ้าหน้าที่โดยอัตโนมัติ)";
                Log::info("Document ID {$doc->id} for Project ID {$projectId} automatically forwarded to officer after all teachers approved ({$approvedCount}/{$totalRequired}).");
            }

            DB::table('documents')->where('id', $doc->id)->update($updateData);

            // บันทึก Flash Session เพื่อแสดง Notify Toast บนหน้าจอ (Rule 4)
            // • การกระทำสำเร็จ (ทั้งอนุมัติและยกเลิกอนุมัติ) ให้ใช้ result = 'true' เพื่อแสดง Toast สีเขียวสม่ำเสมอ
            session()->flash('result', 'true');
            session()->flash('message', $msg);

            // [บล็อก: ยิงการแจ้งเตือนเมื่ออาจารย์อนุมัติเล่มโครงงาน]
            if ($isNowApproved) {
                $stdMembers = DB::table('project_members')
                    ->join('student', 'project_members.student_id', '=', 'student.student_id')
                    ->where('project_members.project_id', $projectId)
                    ->pluck('student.id');
                foreach ($stdMembers as $sId) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        $sId,
                        'student',
                        $projectId,
                        'approved',
                        "{$teacherName} ({$myRoleLabel}) ได้อนุมัติเล่มโครงงานแล้ว",
                        $project->title_th,
                        url('/collabora/' . $projectId),
                        $teacherName
                    );
                }

                if ($isAllApproved) {
                    \App\Http\Controllers\Boxnotificationcontroller::send(
                        null,
                        'officer',
                        $projectId,
                        'forwarded',
                        'มีเล่มโครงงานใหม่ส่งต่อมาให้ท่านตรวจรับ!',
                        $project->title_th,
                        url('/officer/collabora/' . $projectId),
                        'คณะกรรมการอาจารย์'
                    );
                }
            }

            return response()->json([
                'success'           => true,
                'message'           => $msg,
                'is_approved'       => $isNowApproved,
                'approved_count'    => $approvedCount,
                'total_required'    => $totalRequired,
                'is_all_approved'   => $isAllApproved,
                'is_auto_forwarded' => $isAllApproved,
                'my_role_label'     => $myRoleLabel,
            ]);

        } catch (\Throwable $e) {
            Log::error('Collabora toggleApproval error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการบันทึกการอนุมัติ: ' . $e->getMessage(),
            ], 500);
        }
    }
}

