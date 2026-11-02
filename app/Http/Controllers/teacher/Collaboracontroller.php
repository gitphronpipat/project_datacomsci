<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            ]);
        }

        // 8. ถ้าเอกสารสร้างแล้ว: สร้าง Stateless Token สำหรับอาจารย์ (View-Only Mode)
        $currentUserId = 'tch_' . $teacherId;
        $currentUserName = $teacher->name ?? 'อาจารย์ผู้ตรวจ';
        $currentUserPic = $teacher->profile_picture ?? '';

        $tokenPayload = [
            'u'    => $currentUserId,
            'n'    => $currentUserName,
            'p'    => $currentUserPic,
            't'    => time(),
            'role' => 'teacher',
            'mode' => 'view', // บังคับโหมดดูอย่างเดียว
        ];
        $accessToken = 'tch_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $docKey = bin2hex($relativeFilePath);
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");
        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        // สำคัญ: ส่ง permission=readonly ไปยัง Collabora เพื่อล็อกหน้าจอห้ามแก้ไข
        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission=readonly&lang=th-TH";

        // ตรวจสอบเงื่อนไขการส่งต่อให้เจ้าหน้าที่:
        // ถ้าสถานะเป็น 'submitted' (นักศึกษาส่งมาให้ตรวจแล้ว) จึงจะสามารถส่งต่อได้
        $docStatus = $docRecord->status ?? 'draft';
        $canForwardToOfficer = ($docStatus === 'submitted');

        return view('teacher.index', [
            'content'             => 'teacher.page_collabora',
            'active_menu'         => 'document',
            'teacher'             => $teacher,
            'project'             => $project,
            'members'             => $members,
            'advisors'            => $advisors,
            'teacherProjects'     => $teacherProjects,
            'isDocumentCreated'   => true,
            'noProjects'          => false,
            'actionUrl'           => $actionUrl,
            'accessToken'         => $accessToken,
            'docRecord'           => $docRecord,
            'docStatus'           => $docStatus,
            'canForwardToOfficer' => $canForwardToOfficer,
            'fileName'            => $fileName,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดส่งต่อเล่มเอกสารให้เจ้าหน้าที่ (Forward to Officer)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: อาจารย์คลิกปุ่ม "ส่งต่อให้เจ้าหน้าที่"
    | • ทำงาน: 1. ตรวจสอบสิทธิ์และสถานะเอกสารว่านักศึกษากดส่งมาแล้วจริงหรือไม่ ('submitted')
    |          2. อัปเดตสถานะในตาราง documents เป็น 'forwarded_to_officer'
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

        // เงื่อนไขสำคัญ: ถ้ายังไม่เคยส่งตรวจ (status != 'submitted') จะส่งต่อไม่ได้
        if ($doc->status !== 'submitted') {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถส่งต่อไปยังเจ้าหน้าที่ได้ เนื่องจากนักศึกษายังไม่ได้กดส่งเล่มเพื่อตรวจ',
            ], 422);
        }

        // อัปเดตสถานะเอกสารส่งต่อไปยังเจ้าหน้าที่
        DB::table('documents')
            ->where('project_id', $projectId)
            ->update([
                'status'     => 'forwarded_to_officer',
                'updated_at' => now(),
            ]);

        Log::info("Teacher ID {$teacherId} forwarded project document ID {$doc->id} to officer.");

        return response()->json([
            'success' => true,
            'message' => 'ส่งต่อเล่มเอกสารถึงเจ้าหน้าที่เรียบร้อยแล้ว',
        ]);
    }
}

