<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Dashboardcontroller extends Controller
{
    /**
     * ค้นหาโครงงานที่ใช้งานอยู่ล่าสุดของนักศึกษา (ไม่รวมโครงงาน cancel และคืน null หากสถานะนักศึกษาเป็น missing/cancelled/no_project)
     */
    private function findActiveStudentProject(?string $studentId): ?object
    {
        if (empty($studentId)) {
            return null;
        }

        $studentRow = Schema::hasTable('student')
            ? DB::table('student')->where('student_id', $studentId)->first()
            : null;

        if ($studentRow && in_array($studentRow->status_student ?? '', ['missing', 'cancelled', 'no_project'], true)) {
            return null;
        }

        return DB::table('project_members')
            ->join('projects', 'project_members.project_id', '=', 'projects.id')
            ->leftJoin('admins as adv_pres', 'projects.advisor_president_id', '=', 'adv_pres.id')
            ->leftJoin('admins as adv_com1', 'projects.advisor_committee_1_id', '=', 'adv_com1.id')
            ->leftJoin('admins as adv_com2', 'projects.advisor_committee_2_id', '=', 'adv_com2.id')
            ->select(
                'projects.*',
                'adv_pres.name as advisor_president_name',
                'adv_com1.name as advisor_committee_1_name',
                'adv_com2.name as advisor_committee_2_name'
            )
            ->where('project_members.student_id', $studentId)
            ->where('projects.status_project', '!=', 'cancel')
            ->orderByDesc('projects.project_year')
            ->orderByDesc('projects.id')
            ->first();
    }

    /**
     * แสดงหน้าหลัก Dashboard สำหรับนักศึกษา (Student)
     * ดึงข้อมูลโครงงาน สมาชิก อาจารย์ที่ปรึกษา และที่อยู่ไฟล์เอกสารสำหรับพรีวิว
     */
    public function index(Request $request)
    {
        $studentId = session('student_id');
        $project = $this->findActiveStudentProject($studentId);
        $members = [];
        $docRecord = null;
        $docFileUrl = null;
        $hasDocFile = false;

        // 2. ถ้าพบโครงงาน ให้ดึงรายชื่อเพื่อนร่วมกลุ่ม และตรวจสอบไฟล์เอกสาร DOCX
        if ($project) {
            // ดึงรายชื่อสมาชิกในกลุ่ม
            $members = DB::table('project_members')
                ->join('student', 'project_members.student_id', '=', 'student.student_id')
                ->where('project_members.project_id', $project->id)
                ->select('student.student_id', 'student.name', 'student.profile_picture')
                ->get();

            // ดึงสถานะเอกสารจากตาราง documents
            $docRecord = DB::table('documents')->where('project_id', $project->id)->first();

            /*
             * |--------------------------------------------------------------------------
             * | บล็อก: ดึงและจัดรูปแบบประวัติเวอร์ชันของเล่มเอกสาร (Version History)
             * |--------------------------------------------------------------------------
             * | • ทำงานก่อน: ดึงข้อมูล $docRecord จากตาราง documents เรียบร้อยแล้ว
             * | • ทำงาน: ถอดรหัส JSON version_history หากยังว่างอยู่ ให้สร้างรายการเวอร์ชันปัจจุบันเป็นตัวตั้งต้น
             * |          และเรียงลำดับจากเวอร์ชันล่าสุดลงไปหาเวอร์ชันเก่าสุด (Latest first)
             * | • ทำงานต่อ: ส่ง $versionHistory ไปให้ Blade วน Loop แสดงผลไทม์ไลน์
             */
            $versionHistory = [];
            if ($docRecord) {
                // 1. ถอดรหัส JSON version_history เพื่อใช้ผสานข้อมูลประเภทประวัติ (เช่น ส่งตรวจ, ก่อนนำเข้า, ก่อนรีเซ็ต)
                $rawHistory = !empty($docRecord->version_history) ? json_decode($docRecord->version_history, true) : [];
                $rawRevRequests = !empty($docRecord->revision_requests) ? json_decode($docRecord->revision_requests, true) : [];
                $jsonHistoryByVer = [];
                if (is_array($rawHistory)) {
                    foreach ($rawHistory as $rh) {
                        $rv = (int)($rh['version'] ?? 0);
                        if ($rv > 0) {
                            $jsonHistoryByVer[$rv] = $rh;
                        }
                    }
                }

                // 2. ตรวจสอบข้อมูลจากตาราง document_versions ก่อนเป็นอันดับแรก
                $dbVersions = [];
                try {
                    if (Schema::hasTable('document_versions')) {
                        $dbVersions = DB::table('document_versions')
                            ->where('project_id', $project->id)
                            ->orderBy('version_number', 'desc')
                            ->get();
                    }
                } catch (\Throwable $e) {
                    $dbVersions = [];
                }

                if (!empty($dbVersions) && count($dbVersions) > 0) {
                    foreach ($dbVersions as $dv) {
                        $vNum = (int) $dv->version_number;
                        $meta = $jsonHistoryByVer[$vNum] ?? [];
                        $reviews = !empty($dv->teacher_reviews) ? json_decode($dv->teacher_reviews, true) : [];
                        $isReturned = !empty($reviews) || (($dv->status ?? '') === 'returned_for_revision');

                        $resolvedStatus = $isReturned
                            ? 'returned_for_revision'
                            : ($meta['status'] ?? ($dv->status ?? 'submitted'));
                        $resolvedLabel = $isReturned
                            ? 'ส่งคืนให้แก้ไข'
                            : ($meta['status_label'] ?? 'ส่งตรวจแล้ว');

                        $versionHistory[] = [
                            'version'      => $vNum,
                            'status'       => $resolvedStatus,
                            'status_label' => $resolvedLabel,
                            'actor_name'   => $meta['actor_name'] ?? null,
                            'note'         => $meta['note'] ?? null,
                            'file_path'    => $dv->file_path,
                            'file_size'    => $dv->file_size ?? null,
                            'submitted_at' => $meta['submitted_at'] ?? $dv->submitted_at,
                            'created_at'   => !empty($dv->created_at) ? date('d/m/Y H:i', strtotime($dv->created_at)) : null,
                            'revisions'    => is_array($reviews) ? $reviews : [],
                        ];
                    }
                } else {
                    // Fallback ไปใช้ JSON version_history เดิมหากยังไม่มีข้อมูลใน document_versions
                    if (is_array($rawHistory) && count($rawHistory) > 0) {
                        $versionHistory = $rawHistory;

                        // เชื่อมโยงรายการคำสั่งแก้ของอาจารย์ทุกคน (Multi-Teacher Revisions) เข้ากับแต่ละเวอร์ชันที่ถูกส่งคืน
                        foreach ($versionHistory as &$vhItem) {
                            if (($vhItem['status'] ?? '') === 'returned_for_revision') {
                                if (empty($vhItem['revisions']) && !empty($rawRevRequests) && is_array($rawRevRequests)) {
                                    $vhItem['revisions'] = $rawRevRequests;
                                }
                            }
                        }
                        unset($vhItem);
                    }
                }

                /*
                 * |--------------------------------------------------------------------------
                 * | บล็อก: ตัดและคัดกรองเวอร์ชันที่ซ้ำกันออก (Deduplicate Version History)
                 * |--------------------------------------------------------------------------
                 * | • ทำงานก่อน: ได้รายการประวัติ Snapshot ที่บันทึกไว้จากการส่งตรวจรอบต่างๆ
                 * | • การทำงาน: รวมข้อมูลเข้าด้วยกันและคงไว้เพียง 1 รายการต่อ 1 หมายเลขเวอร์ชัน (unique version)
                 * | • ทำงานต่อ: เรียงลำดับจากเวอร์ชันล่าสุดไปเวอร์ชันแรก แล้วส่งไปยัง View
                 */
                $uniqueVersions = [];
                foreach ($versionHistory as $item) {
                    $v = (int) ($item['version'] ?? 0);
                    if ($v <= 0)
                        continue;
                    if (!isset($uniqueVersions[$v])) {
                        $uniqueVersions[$v] = $item;
                    } else {
                        // หากมีบันทึกซ้ำ ให้เก็บข้อเสนอแนะตรวจเล่มมารวมกัน
                        if (!empty($item['revisions']) && is_array($item['revisions'])) {
                            $existingRevs = $uniqueVersions[$v]['revisions'] ?? [];
                            $uniqueVersions[$v]['revisions'] = array_merge($existingRevs, $item['revisions']);
                        }
                    }
                }
                $versionHistory = array_values($uniqueVersions);

                usort($versionHistory, function ($a, $b) {
                    return ($b['version'] ?? 0) <=> ($a['version'] ?? 0);
                });
            }

            // คำนวณหา Path ไฟล์ .docx ของกลุ่มโครงงาน
            $type = ($project->type === 'coop') ? 'coop' : 'project';
            $rawYear = (int) ($project->project_year ?? 0);
            $year = ($rawYear >= 2500) ? (string) $rawYear : (string) (date('Y') + 543);

            $memberStudentIds = $members->pluck('student_id')->toArray();
            sort($memberStudentIds, SORT_STRING);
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

            $odtRel = "document/student/{$type}/{$year}/{$groupFolder}/{$cleanTitle}.odt";
            $docxRel = "document/student/{$type}/{$year}/{$groupFolder}/{$cleanTitle}.docx";
            $relativeFilePath = file_exists(public_path($odtRel)) ? $odtRel : $docxRel;
            $fullFilePath = public_path($relativeFilePath);

            // ตรวจสอบว่ามีไฟล์บนดิสก์จริงหรือไม่
            if (file_exists($fullFilePath)) {
                $docFileUrl = asset($relativeFilePath);
                $hasDocFile = true;
            }
        }

        // ส่งข้อมูลให้ student.index เพื่อให้ครอบ Navbar และ Menu ตามธีมของระบบ
        return view('student.index', [
            'content' => 'student.page_dashboard',
            'active_menu' => 'dashboard',
            'project' => $project,
            'members' => $members,
            'docRecord' => $docRecord,
            'docFileUrl' => $docFileUrl,
            'pdfPreviewUrl' => url('/student/preview-pdf'),
            'hasDocFile' => $hasDocFile,
            'versionHistory' => $versionHistory ?? [],
        ]);
    }

    /*
     * |--------------------------------------------------------------------------
     * | ฟังก์ชัน previewPdf: แปลงไฟล์ .docx เป็น PDF แบบ Real-time ผ่าน Collabora
     * |--------------------------------------------------------------------------
     * | • ทำงานก่อน: รับ Request จาก iframe ในหน้า Dashboard นักศึกษา
     * | • การทำงาน: ค้นหาไฟล์ .docx ของกลุ่ม ส่งแปลงผ่าน Collabora /cool/convert-to/pdf ใน RAM
     * |             และส่งข้อมูล PDF กลับไปแสดงผลทันที ไม่เซฟลง Hard Disk ให้เปลืองพื้นที่
     * | • ส่งต่อ: เบราว์เซอร์รับข้อมูลไปแสดงผลเป็นหน้ากระดาษ A4 เสมือนจริง 100%
     */
    public function previewPdf(Request $request)
    {
        $studentId = session('student_id') ?? $request->query('student_id');
        if (!$studentId) {
            abort(403, 'กรุณาเข้าสู่ระบบก่อนดูเอกสาร');
        }

        // ค้นหาโครงงานที่ใช้งานอยู่ล่าสุดของนักศึกษา
        $project = $this->findActiveStudentProject($studentId);
        if (!$project) {
            abort(404, 'ไม่พบข้อมูลโครงงาน');
        }

        // คำนวณหาที่อยู่ไฟล์ .docx ตามโครงสร้างของกลุ่ม
        $type = ($project->type === 'coop') ? 'coop' : 'project';
        $rawYear = (int) ($project->project_year ?? 0);
        $year = ($rawYear >= 2500) ? (string) $rawYear : (string) (date('Y') + 543);

        $memberIds = DB::table('project_members')
            ->where('project_id', $project->id)
            ->orderBy('student_id', 'asc')
            ->pluck('student_id')
            ->toArray();

        $last3Digits = [];
        foreach ($memberIds as $sid) {
            $trimmed = trim($sid);
            $last3Digits[] = strlen($trimmed) >= 3 ? substr($trimmed, -3) : $trimmed;
        }
        $groupFolder = !empty($last3Digits) ? implode('_', $last3Digits) : 'group_' . $project->id;

        $rawTitle = !empty(trim($project->title_th ?? ''))
            ? trim($project->title_th)
            : (!empty(trim($project->title_en ?? '')) ? trim($project->title_en) : 'โครงงาน_' . $project->id);
        $cleanTitle = preg_replace('/[\\\\\\/:\*\?"<>\|]/', '_', $rawTitle);
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle)) ?: 'project_' . $project->id;

        $odtRel = "document/student/{$type}/{$year}/{$groupFolder}/{$cleanTitle}.odt";
        $docxRel = "document/student/{$type}/{$year}/{$groupFolder}/{$cleanTitle}.docx";
        $relativeFilePath = file_exists(public_path($odtRel)) ? $odtRel : $docxRel;
        $fullFilePath = public_path($relativeFilePath);

        if (!file_exists($fullFilePath)) {
            abort(404, 'ยังไม่มีไฟล์เอกสารสำหรับแสดงตัวอย่าง');
        }

        /*
         * |--------------------------------------------------------------------------
         * | บล็อก: แปลงไฟล์ .docx เป็น PDF สดๆ สำหรับ A4 Preview ผ่าน Collabora Engine
         * |--------------------------------------------------------------------------
         * | • ทำงานก่อน: มีไฟล์เล่ม .docx อยู่จริงในระบบ
         * | • การทำงาน: ส่งไบนารีของไฟล์ข้ามเครือข่ายภายใน (http://127.0.0.1:9980) ไปยัง
         * |             Collabora /cool/convert-to/pdf โดยตรง เพื่อความเร็วสูงสุดและไม่ติดปัญหา SSL
         * | • ทำงานต่อ: ส่งข้อมูลไบนารี PDF แสดงผลใน iframe ของหน้านักศึกษา
         */
        $collaboraInternalUrl = env('COLLABORA_INTERNAL_URL', 'http://127.0.0.1:9980');
        try {
            $response = Http::withoutVerifying()
                ->timeout(20)
                ->attach('data', file_get_contents($fullFilePath), basename($fullFilePath))
                ->post("{$collaboraInternalUrl}/cool/convert-to/pdf");

            if ($response->successful()) {
                $pdfData = $response->body();
                // นับจำนวนหน้าทั้งหมดจากโครงสร้าง PDF
                $pageCount = preg_match_all('/\/Type\s*\/Page[^s]/', $pdfData, $matches);
                $totalPages = $pageCount > 0 ? $pageCount : 1;

                return response($pdfData, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . rawurlencode($cleanTitle) . '.pdf"',
                    'Cache-Control' => 'no-cache, private',
                    'X-Total-Pages' => (string) $totalPages,
                    'Access-Control-Expose-Headers' => 'X-Total-Pages',
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Collabora PDF conversion error: ' . $e->getMessage());
        }

        abort(500, 'ไม่สามารถแปลงไฟล์เอกสารเป็น PDF ได้ในขณะนี้');
    }
}
