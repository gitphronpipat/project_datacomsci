<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Documentcontroller extends Controller
{
    private $jwtSecret = 'yAKEcPq1jsMnZn8xOxxEWujxuSVX1L9A';

    // ขนาดรูปภาพสูงสุดใน DOCX (5MB)
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    /**
     * ค้นหาและเตรียมข้อมูลเอกสารโครงงานของนักศึกษา
     * โครงสร้าง: public/document/student/{type}/{year}/{last3digits_group}/{title}.docx
     * ก๊อปปี้มาจากไฟล์ Template หากยังไม่มีไฟล์
     */
    private function resolveDocumentInfo(Request $request): array
    {
        $studentId = session('student_id') ?? $request->query('student_id') ?? $request->input('student_id');
        $projectId = $request->query('project_id') ?? $request->input('project_id');

        // หากมี student_id แต่ยังไม่มี project_id ให้ค้นหาจากตาราง project_members
        if ($studentId && !$projectId && Schema::hasTable('project_members')) {
            $member = DB::table('project_members')
                ->where('student_id', $studentId)
                ->first();
            if ($member) {
                $projectId = $member->project_id;
            }
        }

        $project = null;
        if ($projectId && Schema::hasTable('projects')) {
            $project = DB::table('projects')->where('id', $projectId)->first();
        }

        if ($project) {
            // 1. ประเภทโครงงาน (project หรือ coop)
            $type = ($project->type === 'coop') ? 'coop' : 'project';

            // 2. ปีที่ทำโครงงาน (ใช้ปี พ.ศ. เต็ม 4 หลัก เช่น 2569)
            $rawYear = (int)($project->project_year ?? 0);
            if ($rawYear >= 2500) {
                // กรณีบันทึกเป็น พ.ศ. 4 หลักอยู่แล้ว เช่น 2569
                $year = (string)$rawYear;
            } elseif ($rawYear >= 2000) {
                // กรณีบันทึกเป็น ค.ศ. แปลงเป็น พ.ศ. (+543 เช่น 2026 -> 2569)
                $year = (string)($rawYear + 543);
            } elseif ($rawYear > 0 && $rawYear < 100) {
                // กรณีเป็นเลข 2 หลัก เช่น 69 ให้ต่อเป็น 2569
                $year = '25' . str_pad((string)$rawYear, 2, '0', STR_PAD_LEFT);
            } else {
                // หากไม่มีข้อมูล ให้ใช้ปี พ.ศ. ปัจจุบัน
                $year = (string)(date('Y') + 543);
            }

            // 3. รหัส 3 ตัวท้ายของสมาชิกทุกคนในกลุ่มโครงงานนี้
            $memberStudentIds = [];
            if (Schema::hasTable('project_members')) {
                $memberStudentIds = DB::table('project_members')
                    ->where('project_id', $project->id)
                    ->orderBy('student_id', 'asc')
                    ->pluck('student_id')
                    ->toArray();
            }

            $last3Digits = [];
            foreach ($memberStudentIds as $sid) {
                $trimmed = trim($sid);
                $last3Digits[] = strlen($trimmed) >= 3 ? substr($trimmed, -3) : $trimmed;
            }

            $groupFolder = !empty($last3Digits) ? implode('_', $last3Digits) : 'group_' . $project->id;

            // 4. ชื่อไฟล์: ใช้ชื่อไทยเป็นหลัก ถ้าไม่มีให้ใช้ชื่ออังกฤษ
            $rawTitle = !empty(trim($project->title_th ?? '')) 
                ? trim($project->title_th) 
                : (!empty(trim($project->title_en ?? '')) ? trim($project->title_en) : 'โครงงาน_' . $project->id);

            // ทำความสะอาดชื่อไฟล์ กำจัดอักขระต้องห้ามในระบบไฟล์ Windows และ Linux (\ / : * ? " < > |)
            $cleanTitle = preg_replace('/[\\\\\/:\*\?"<>\|]/', '_', $rawTitle);
            $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle));
            if (empty($cleanTitle)) {
                $cleanTitle = 'project_' . $project->id;
            }

            $relativeFolder = "document/student/{$type}/{$year}/{$groupFolder}";
            $folderPath = public_path($relativeFolder);
            $fileName = "{$cleanTitle}.docx";
            $relativeFilePath = "{$relativeFolder}/{$fileName}";
            $fullFilePath = public_path($relativeFilePath);
            $foundProjectId = $project->id;
            $displayTitle = $rawTitle;

        } else {
            // โหมดทดสอบ หรือกรณีไม่พบข้อมูลโครงงาน
            $relativeFolder = 'document/student/project/test';
            $folderPath = public_path($relativeFolder);
            $fileName = 'test_document.docx';
            $relativeFilePath = "{$relativeFolder}/{$fileName}";
            $fullFilePath = public_path($relativeFilePath);
            $foundProjectId = null;
            $displayTitle = 'เอกสารทดสอบ OnlyOffice';
            $groupFolder = 'test';
        }

        // สร้างโฟลเดอร์หากยังไม่มี
        if (!is_dir($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        // หากยังไม่มีไฟล์ ให้ก๊อปปี้จาก Template หลักในโฟลเดอร์ public/document/template/
        if (!file_exists($fullFilePath)) {
            // ค้นหาไฟล์ .docx ใน public/document/template/ เป็นลำดับแรก (優先 testtemplate_segmented.docx ที่ตัดคำภาษาไทยแล้ว)
            $templateCandidates = [
                public_path('document/template/testtemplate_segmented.docx'),
                public_path('document/template/testtemplate_fixed.docx'),
                public_path('document/template/testtemplate.docx'),
                public_path('document/template/template.docx'),
            ];

            $copied = false;
            foreach ($templateCandidates as $tpl) {
                if ($tpl && file_exists($tpl)) {
                    copy($tpl, $fullFilePath);
                    $copied = true;
                    Log::info("Copied template to document: {$tpl} -> {$fullFilePath}");
                    break;
                }
            }

            // หากไม่พบไฟล์แม่แบบเลย ให้บันทึก Log และแจ้งเตือนอย่างชัดเจน
            if (!$copied) {
                Log::error("Template document not found in public/document/template/ for {$fullFilePath}");
                throw new \RuntimeException("ไม่พบไฟล์แม่แบบเอกสาร (.docx) ในโฟลเดอร์ public/document/template/ กรุณาตรวจสอบไฟล์แม่แบบ");
            }
        }

        return [
            'full_path'     => $fullFilePath,
            'relative_path' => $relativeFilePath,
            'folder_path'   => $folderPath,
            'file_name'     => $fileName,
            'display_title' => $displayTitle,
            'project_id'    => $foundProjectId,
            'group_folder'  => $groupFolder,
        ];
    }

    /**
     * หน้าแก้ไขเอกสาร ONLYOFFICE สำหรับนักศึกษา
     */
    public function edit(Request $request)
    {
        $docInfo = $this->resolveDocumentInfo($request);

        $documentKey = md5($docInfo['relative_path']) . '_' . filemtime($docInfo['full_path']);
        $encodedKey = urlencode(base64_encode($docInfo['relative_path']));

        // [LOCAL MODE] เชื่อมต่อ OnlyOffice ใน Docker ผ่านพอร์ต 8000 ของ Host
        $fileUrl = 'http://host.docker.internal:8000/onlyoffice/file?key=' . $encodedKey;
        $callbackUrl = 'http://host.docker.internal:8000/onlyoffice/callback?key=' . $encodedKey;
        if ($docInfo['project_id']) {
            $callbackUrl .= '&project_id=' . $docInfo['project_id'];
        }

        // [NGINX MODE] คอมเมนต์เก็บไว้ตามที่แจ้ง เพื่อนำมาเปิดใช้ในอนาคต:
        // $fileUrl = 'http://nginx-server/onlyoffice/file?key=' . $encodedKey;
        // $callbackUrl = 'http://nginx-server/onlyoffice/callback?key=' . $encodedKey;

        $userName = session('name') ?? (auth()->check() ? auth()->user()->name : 'นักศึกษา');
        $userId = session('student_id') ?? (auth()->check() ? (string)auth()->id() : 'guest_' . uniqid());

        $config = [
            'width' => '100%',
            'height' => '100%',
            'document' => [
                'fileType' => 'docx',
                'key'      => $documentKey,
                'title'    => $docInfo['file_name'],
                'url'      => $fileUrl,
            ],
            'documentType' => 'word',
            'editorConfig' => [
                'mode' => 'edit',
                'coEditing' => [
                    'mode'   => 'fast',  // โหมด fast รองรับการแก้ไขร่วมกันแบบ Real-time ของนักศึกษาในกลุ่มเดียวกัน
                    'change' => false,
                ],
                'callbackUrl' => $callbackUrl,
                'user' => [
                    'id'   => (string)$userId,
                    'name' => $userName,
                ],
                'customization' => [
                    'autosave' => true,      // เปิดการเซฟอัตโนมัติของ OnlyOffice
                    'forcesave' => true,
                    'plugins'  => false,
                    'compactHeader' => true,
                    'toolbarNoTabs' => false,
                ],
            ],
        ];

        $token = JWT::encode($config, $this->jwtSecret, 'HS256');

        $data = [
            'content'     => 'student/page_onlyoffice',
            'active_menu' => 'page_onlyoffice',
            'config'      => $config,
            'token'       => $token,
            'docInfo'     => $docInfo,
        ];
        Log::info('DocumentController edit method rendered via student/index');

        return view('student/index', $data);
    }

    /**
     * ส่งไฟล์ DOCX ให้ ONLYOFFICE Document Server ดาวน์โหลด
     */
    public function file(Request $request)
    {
        $filePath = null;

        if ($request->has('key')) {
            $decoded = base64_decode($request->query('key'));
            $full = public_path($decoded);
            if (file_exists($full)) {
                $filePath = $full;
            }
        }

        if (!$filePath) {
            $docInfo = $this->resolveDocumentInfo($request);
            $filePath = $docInfo['full_path'];
        }

        if (!file_exists($filePath)) {
            abort(404, 'File not found: ' . $filePath);
        }

        return response()->file(
            $filePath,
            [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"',
            ]
        );
    }

    /**
     * รับ Webhook Callback จาก ONLYOFFICE
     */
    public function callback(Request $request)
    {
        $data = $request->all();
        $status = $data['status'] ?? null;

        Log::info('ONLYOFFICE CALLBACK RECEIVED', [
            'status'     => $status,
            'key'        => $data['key'] ?? null,
            'project_id' => $request->query('project_id'),
        ]);

        // status 2 = ready to save (Auto-save / ปิดเอกสาร), 6 = force save (บันทึกทันที)
        if (in_array($status, [2, 6])) {
            try {
                $this->processDocument($data, $request);
            } catch (\Throwable $e) {
                Log::error('Error processing document callback: ' . $e->getMessage());
            }
        }

        return response()->json(['error' => 0]);
    }

    /**
     * ดาวน์โหลด DOCX จาก ONLYOFFICE, ตรวจรูปภาพ, และบันทึกลงดิสก์
     */
    private function processDocument(array $data, Request $request): void
    {
        if (!isset($data['url'])) {
            return;
        }

        // [LOCAL MODE]: ดาวน์โหลดตรงจาก OnlyOffice container ผ่าน localhost:8080 บน Host
        $downloadUrl = $data['url'];

        // [NGINX / CONTAINER NETWORK MODE]: คอมเมนต์เก็บไว้ตามที่แจ้ง
        // $downloadUrl = str_replace('http://localhost:8080', 'http://onlyoffice-docs:80', $data['url']);

        Log::info('Downloading edited DOCX from: ' . $downloadUrl);

        $response = Http::timeout(60)->get($downloadUrl);

        if (!$response->successful()) {
            Log::error('Download from OnlyOffice failed', ['status' => $response->status()]);
            return;
        }

        // ค้นหาปลายทางของไฟล์
        $targetPath = null;
        if ($request->has('key')) {
            $decoded = base64_decode($request->query('key'));
            $full = public_path($decoded);
            $targetPath = $full;
        }

        if (!$targetPath) {
            $docInfo = $this->resolveDocumentInfo($request);
            $targetPath = $docInfo['full_path'];
        }

        // บันทึกไฟล์ชั่วคราวเพื่อตรวจขนาดรูปภาพ
        $tempPath = tempnam(sys_get_temp_dir(), 'docx_');
        file_put_contents($tempPath, $response->body());

        $warnings = array_values(array_filter(
            array_map(
                fn($image) => $image['over_limit'] ? [
                    'name'    => $image['name'],
                    'size_mb' => $image['size_mb'],
                ] : null,
                $this->checkImages($tempPath)
            )
        ));

        unlink($tempPath);

        // จัดเก็บ Warning ลงใน Cache เพื่อให้แสดงแจ้งเตือนเฉพาะตอนเซฟ (ครอบ try-catch เพื่อป้องกันปัญหาตาราง cache ยังไม่ได้ migrate)
        try {
            if (!empty($warnings)) {
                Cache::put('docx_warning', $warnings, now()->addMinutes(10));
            } else {
                Cache::forget('docx_warning');
            }
        } catch (\Throwable $e) {
            Log::warning('Cache error in processDocument: ' . $e->getMessage());
        }

        // บันทึกเนื้อหาไฟล์ DOCX ใหม่ลงในโฟลเดอร์ของกลุ่มโครงงาน
        file_put_contents($targetPath, $response->body());
        Log::info('Document saved successfully at: ' . $targetPath);

        // ประมวลผลตัดคำภาษาไทยอัตโนมัติ (แทรก \u200B) เพื่อให้การจัดขอบ (Justify) บน OnlyOffice เรียบเนียน ไม่ถ่างเป็นคืบ
        $this->segmentThaiDocx($targetPath);

        // ดึงข้อความจาก DOCX ซิงค์ลง Database
        $projectId = $request->query('project_id') ? (int)$request->query('project_id') : null;
        $this->syncDocumentToDatabase($targetPath, $projectId);
    }

    /**
     * API ตรวจสอบ Warning รูปภาพ (เรียกเมื่อกดบันทึกหรือเมื่อเซฟเสร็จ)
     */
    public function checkWarning()
    {
        try {
            $warnings = Cache::pull('docx_warning', []);
        } catch (\Throwable $e) {
            $warnings = [];
        }

        return response()->json([
            'warnings' => $warnings,
        ]);
    }

    /**
     * แทรกจุดตัดคำภาษาไทย (Zero-Width Space \u200B) ในเอกสาร DOCX
     * ช่วยให้ OnlyOffice ตัดคำขึ้นบรรทัดใหม่ได้แม่นยำ และจัดขอบ (Justify) เนียนตา ไม่ถ่างเป็นคืบ
     */
    private function segmentThaiDocx(string $docxPath): bool
    {
        if (!file_exists($docxPath)) {
            return false;
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($docxPath) !== true) {
                return false;
            }

            $docXml = $zip->getFromName('word/document.xml');
            if (!$docXml) {
                $zip->close();
                return false;
            }

            $dom = new \DOMDocument();
            $dom->loadXML($docXml, LIBXML_NOENT | LIBXML_NONET | LIBXML_PARSEHUGE);
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $textNodes = $xpath->query('//w:t');
            $texts = [];
            $nodeIndices = [];

            foreach ($textNodes as $idx => $node) {
                $val = $node->nodeValue;
                if (preg_match('/[\x{0E00}-\x{0E7F}]/u', $val)) {
                    $texts[] = $val;
                    $nodeIndices[] = $idx;
                }
            }

            if (empty($texts)) {
                $zip->close();
                return true;
            }

            // ส่งชุดข้อความไปตัดคำผ่าน Node.js (Intl.Segmenter)
            $tmpDir = sys_get_temp_dir();
            $tmpIn = tempnam($tmpDir, 'th_in_');
            $tmpOut = tempnam($tmpDir, 'th_out_');

            file_put_contents($tmpIn, json_encode($texts, JSON_UNESCAPED_UNICODE));

            $nodeScript = resource_path('js/thai_segmenter.js');
            $cmd = 'node "' . $nodeScript . '" "' . $tmpIn . '" "' . $tmpOut . '"';
            exec($cmd, $out, $retCode);

            if ($retCode !== 0 || !file_exists($tmpOut)) {
                @unlink($tmpIn);
                @unlink($tmpOut);
                $zip->close();
                return false;
            }

            $segmentedTexts = json_decode(file_get_contents($tmpOut), true);
            @unlink($tmpIn);
            @unlink($tmpOut);

            if (!is_array($segmentedTexts) || count($segmentedTexts) !== count($texts)) {
                $zip->close();
                return false;
            }

            foreach ($nodeIndices as $i => $nodeIdx) {
                $node = $textNodes->item($nodeIdx);
                if ($node instanceof \DOMElement) {
                    $node->nodeValue = $segmentedTexts[$i];
                    if (!$node->hasAttribute('xml:space')) {
                        $node->setAttribute('xml:space', 'preserve');
                    }
                }
            }

            $newXml = $dom->saveXML();
            $zip->addFromString('word/document.xml', $newXml);
            $zip->close();

            Log::info("Thai word segmentation (ZWSP) applied to: {$docxPath}");
            return true;
        } catch (\Throwable $e) {
            Log::warning("Thai word segmentation failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ตรวจสอบขนาดรูปภาพในโฟลเดอร์ word/media ของไฟล์ DOCX
     */
    private function checkImages(string $filePath): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($filePath) !== true) {
            throw new \Exception('ไม่สามารถเปิดไฟล์ DOCX ได้');
        }

        $images = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);

            if (!$stat || !str_starts_with($stat['name'], 'word/media/')) {
                continue;
            }

            $size = $stat['size'];

            $images[] = [
                'name'       => basename($stat['name']),
                'size'       => $size,
                'size_mb'    => round($size / 1024 / 1024, 2),
                'over_limit' => $size > self::MAX_IMAGE_SIZE,
            ];
        }

        $zip->close();

        return $images;
    }

    /**
     * สั่ง ONLYOFFICE Command API ให้ Force Save (เรียกเมื่อผู้ใช้กดปุ่ม "บันทึกเอกสาร")
     */
    public function forceSave(Request $request)
    {
        $key = $request->input('key');

        if (!$key) {
            return response()->json(['error' => 'missing key'], 400);
        }

        $command = [
            'c'        => 'forcesave',
            'key'      => $key,
            'userdata' => 'user-manual-save',
        ];

        // [LOCAL MODE]: ส่งคำสั่งผ่าน localhost:8080 ของ Host
        $url = 'http://localhost:8080/command?shardkey=' . urlencode($key);

        // [NGINX / DOCKER NETWORK MODE]: คอมเมนต์เก็บไว้ตามที่แจ้ง
        // $url = 'http://onlyoffice:80/command?shardkey=' . urlencode($key);

        $token = JWT::encode($command, $this->jwtSecret, 'HS256');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->post($url, $command);

            if ($response->successful() && $response->json() !== null) {
                return response()->json([
                    'success' => true,
                    'result'  => $response->json(),
                ]);
            } else {
                Log::warning('OnlyOffice force-save response', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return response()->json([
                    'success' => false,
                    'error'   => 'OnlyOffice returned non-JSON response',
                    'status'  => $response->status(),
                ], 200);
            }
        } catch (\Exception $e) {
            Log::error('Force save exception: ' . $e->getMessage());
            return response()->json(['error' => 'Exception: ' . $e->getMessage()], 500);
        }
    }

    /**
     * ดึงเนื้อหาจาก DOCX โดยเน้นตรวจสอบตาม Heading Style ใน OpenXML
     * (และมีระบบ Fallback ไปใช้การตัดคำ strpos หรือดึงทั้งไฟล์ ป้องกันข้อผิดพลาด)
     */
    private function syncDocumentToDatabase(string $filePath, ?int $projectId = null): void
    {
        if (!file_exists($filePath)) {
            Log::warning('File not found, skipping sync: ' . $filePath);
            return;
        }

        $currentHash = md5_file($filePath);

        try {
            // 1. ดึงข้อความแยกตามโครงสร้างหัวข้อ (Heading Style เช่น Heading 1, Heading 2 หรือบทที่...)
            $structuredSections = $this->extractSectionsByHeading($filePath);

            // 2. ดึงข้อความรวมทั้งหมด (Fallback)
            $fullContent = $this->extractFullContent($filePath);

            // ตัดข้อความส่วนบทนำ (ถ้าพบหัวข้อบทนำและที่มาความสำคัญ)
            $extractedIntro = '';
            if (!empty($structuredSections)) {
                foreach ($structuredSections as $sec) {
                    if (str_contains($sec['title'], 'บทนำ') || str_contains($sec['title'], 'ที่มาและความสำคัญ')) {
                        $extractedIntro .= $sec['title'] . "\n" . $sec['content'] . "\n\n";
                    }
                }
            }

            // ถ้าการตัดตาม Heading ไม่พบ ให้ Fallback ไปตัดคำด้วย Bookmark / strpos แบบเดิม
            if (empty(trim($extractedIntro))) {
                $bookmarks = $this->listBookmarks($filePath);
                $startText = $bookmarks['_Toc237530738'] ?? 'บทนำ';
                $endText   = $bookmarks['_Toc237530739'] ?? '1.1 ที่มาและความสำคัญของปัญหา';

                $startPos = strpos($fullContent, $startText);
                if ($startPos !== false) {
                    $endPos = $endText ? strpos($fullContent, $endText, $startPos + strlen($startText)) : false;
                    $extractedIntro = ($endPos !== false) 
                        ? substr($fullContent, $startPos, $endPos - $startPos) 
                        : substr($fullContent, $startPos);
                } else {
                    $extractedIntro = $fullContent;
                }
            }

            $finalContent = trim($extractedIntro);
            Log::info("Extracted content preview for project {$projectId}: " . mb_substr($finalContent, 0, 300));

            // 3. บันทึกลงฐานข้อมูลอย่างปลอดภัย (ตรวจสอบคอลัมน์ในตารางก่อน เพื่อป้องกัน Error)
            if (Schema::hasTable('documents')) {
                $dataToSave = [
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('documents', 'content')) {
                    $dataToSave['content'] = $finalContent;
                }
                if (Schema::hasColumn('documents', 'file_hash')) {
                    $dataToSave['file_hash'] = $currentHash;
                }
                if (Schema::hasColumn('documents', 'last_processed_at')) {
                    $dataToSave['last_processed_at'] = now();
                }

                if ($projectId) {
                    DB::table('documents')->updateOrInsert(
                        ['project_id' => $projectId],
                        $dataToSave
                    );
                    Log::info("Document synced to database for project ID: {$projectId}");
                }
            }

        } catch (\Exception $e) {
            Log::error('Failed to extract and sync content: ' . $e->getMessage());
        }
    }

    /**
     * ดึงข้อความแยกตามโครงสร้างหัวข้อ (Heading Style) จาก OpenXML
     * เช่น <w:pStyle w:val="Heading1"/> หรือหัวข้อที่ขึ้นต้นด้วย 'บทที่', '1.1', 'บทนำ'
     */
    private function extractSectionsByHeading(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) return [];

        $dom = new \DOMDocument();
        $dom->loadXML($xml, LIBXML_NOENT | LIBXML_NONET | LIBXML_PARSEHUGE);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:body/w:p');
        $sections = [];
        $currentHeading = 'เริ่มต้น';
        $currentBody = '';

        foreach ($paragraphs as $p) {
            // ตรวจสอบ Style ของย่อหน้า
            $styleNode = $xpath->query('.//w:pPr/w:pStyle/@w:val', $p)->item(0);
            $styleVal = $styleNode ? strtolower($styleNode->nodeValue) : '';

            // ดึงข้อความในย่อหน้านี้
            $textNodes = $xpath->query('.//w:t', $p);
            $pText = '';
            foreach ($textNodes as $t) {
                $pText .= $t->nodeValue;
            }
            $pText = trim($pText);
            if (empty($pText)) continue;

            // ตรวจสอบว่าเป็น Heading หรือไม่ (จาก Style หรือข้อความขึ้นต้นด้วย บทที่ / หัวข้อสำคัญ)
            $isHeading = str_starts_with($styleVal, 'heading') ||
                         str_starts_with($styleVal, 'title') ||
                         preg_match('/^(บทที่\s*\d+|บทนำ|\d+\.\d+|\d+\.\d+\.\d+)\b/u', $pText);

            if ($isHeading) {
                if (!empty($currentBody)) {
                    $sections[] = [
                        'title'   => $currentHeading,
                        'content' => trim($currentBody),
                    ];
                    $currentBody = '';
                }
                $currentHeading = $pText;
            } else {
                $currentBody .= $pText . "\n";
            }
        }

        if (!empty($currentBody)) {
            $sections[] = [
                'title'   => $currentHeading,
                'content' => trim($currentBody),
            ];
        }

        return $sections;
    }

    /**
     * แสดงรายการ Bookmark ทั้งหมด (ใช้สำหรับตรวจสอบและเป็น Fallback)
     */
    private function listBookmarks(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) return [];

        $dom = new \DOMDocument();
        $dom->loadXML($xml, LIBXML_NOENT | LIBXML_NONET | LIBXML_PARSEHUGE);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $bookmarks = [];
        $nodes = $xpath->query('//w:bookmarkStart');
        foreach ($nodes as $node) {
            $name = $xpath->query('@w:name', $node)->item(0)->nodeValue ?? '';
            if (str_starts_with($name, '_Toc')) {
                $nextText = '';
                $current = $node->nextSibling;
                while ($current && strlen($nextText) < 100) {
                    if ($current->nodeName === 'w:r') {
                        $textNode = $xpath->query('.//w:t', $current)->item(0);
                        if ($textNode) {
                            $nextText .= $textNode->nodeValue;
                        }
                    }
                    $current = $current->nextSibling;
                }
                $bookmarks[$name] = trim($nextText);
            }
        }
        return $bookmarks;
    }

    /**
     * ดึงข้อความทั้งหมดจาก DOCX
     */
    private function extractFullContent(string $filePath): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception('ไม่สามารถเปิดไฟล์ DOCX ได้');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) return '';

        $dom = new \DOMDocument();
        $dom->loadXML($xml, LIBXML_NOENT | LIBXML_NONET | LIBXML_PARSEHUGE);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:body/w:p');
        $text = '';
        foreach ($paragraphs as $p) {
            $textNodes = $xpath->query('.//w:t', $p);
            $paragraphText = '';
            foreach ($textNodes as $t) {
                $paragraphText .= $t->nodeValue;
            }
            $text .= $paragraphText . "\n";
        }
        return trim($text);
    }
}
