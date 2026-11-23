<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class Default_template_wordcontroller extends Controller
{
    protected $masterTemplatePath;
    protected $versionsDir;
    protected $historyJsonPath;

    public function __construct()
    {
        $this->masterTemplatePath = public_path('document/template/testtemplate.docx');
        $this->versionsDir        = public_path('document/template/versions');
        $this->historyJsonPath    = public_path('document/template/versions/template_history.json');
    }

    /**
     * หน้าจอเปิดเอกสาร Collabora Online (รองรับการเลือกเวอร์ชันที่จะเปิด เหมือนของอาจารย์)
     */
    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: เตรียมเอกสารและตัวเลือกเวอร์ชันสำหรับ Collabora Online
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดเปิดเมนู template word หรือเลือกเวอร์ชันจาก Dropdown
        | • การทำงาน: โหลดประวัติเวอร์ชันทั้งหมด (v1, v2...) ตรวจสอบว่าเปิดเวอร์ชันไหน
        |             หากเลือกเวอร์ชันในอดีต จะเปิดโหมด Read-only
        |             หากเลือกเวอร์ชันหลักปัจจุบัน จะเปิดโหมดแก้ไข (Edit Mode)
        | • ทำงานต่อ: ส่ง actionUrl พร้อมรายการเวอร์ชันไปแสดง Dropdown ใน header
        */
        if (!file_exists($this->masterTemplatePath)) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', 'ไม่พบไฟล์แม่แบบ testtemplate.docx ในระบบ');
        }

        // 1. โหลดประวัติเวอร์ชันทั้งหมดจาก template_history.json
        $history = [];
        if (file_exists($this->historyJsonPath)) {
            $history = json_decode(file_get_contents($this->historyJsonPath), true) ?: [];
        }
        foreach ($history as &$item) {
            $raw = (string)($item['version'] ?? '1');
            $item['version'] = str_replace('.0', '', $raw);
        }
        unset($item);

        // หาเวอร์ชันหลักปัจจุบันที่กำลังใช้งาน (Active Version)
        $activeItem = collect($history)->firstWhere('is_active', true) ?? ($history[0] ?? null);
        $activeVersion = $activeItem ? (string)$activeItem['version'] : '1';

        $viewVersion = $request->query('version');
        $isReadOnly = false;
        $relativeFilePath = 'document/template/testtemplate.docx';
        $fullPath = $this->masterTemplatePath;
        $pageTitle = 'แก้ไขแม่แบบเอกสาร Word (Collabora Online)';
        $versionNote = '';
        $selectedVersion = $activeVersion;

        // 2. ตรวจสอบว่าแอดมินเลือกเปิดเวอร์ชันใด (หากมี ?version=X)
        if (!empty($viewVersion)) {
            $cleanV = ltrim($viewVersion, 'vV');
            $selectedVersion = $cleanV;

            // หากเวอร์ชันที่เลือกไม่ใช่เวอร์ชันหลักปัจจุบัน ให้เปิดไฟล์สำรองในโหมด Read-only
            if ($cleanV !== (string)$activeVersion) {
                $target = collect($history)->first(function ($item) use ($cleanV) {
                    return ltrim((string)$item['version'], 'vV') === $cleanV;
                });

                if ($target && !empty($target['file_name'])) {
                    $relativeFilePath = 'document/template/versions/' . $target['file_name'];
                    $backupFullPath = public_path($relativeFilePath);

                    if (file_exists($backupFullPath)) {
                        $fullPath = $backupFullPath;
                        $isReadOnly = true;
                        $versionNote = $target['note'] ?? '';
                        $pageTitle = "ดูเอกสารแม่แบบ เวอร์ชัน v{$cleanV} (โหมดดูอย่างเดียว)";
                    }
                }
            }
        }

        // แปลงการจัดกระจายแบบไทย (thaiDistribute) เป็น Justified
        $this->convertThaiDistributedToJustified($fullPath);

        // คำนวณรหัส docKey และ Access Token ที่รองรับ WOPI Protocol ของ Collabora
        $docKey = bin2hex($relativeFilePath);
        $tokenPayload = [
            'u'         => 'admin_' . (session('id') ?? '1'),
            'n'         => session('name') ?? 'ผู้ดูแลระบบ',
            'p'         => session('profile_picture') ?? '',
            'o'         => $request->getSchemeAndHttpHost(),
            't'         => time(),
            'role'      => 'admin',
            'user_id'   => session('id') ?? 'admin',
            'user_name' => session('name') ?? 'ผู้ดูแลระบบ',
            'user_pic'  => session('profile_picture') ?? '',
        ];
        $accessToken = 'std_' . rtrim(strtr(base64_encode(json_encode($tokenPayload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');
        $wopiHost = env('WOPI_HOST', 'http://host.docker.internal:8000');
        $wopiSrc = urlencode("{$wopiHost}/wopi/files/{$docKey}");

        $permission = $isReadOnly ? 'readonly' : 'edit';
        $actionUrl = "{$collaboraUrl}/browser/dist/cool.html?WOPISrc={$wopiSrc}&access_token={$accessToken}&permission={$permission}&lang=th-TH";

        $data = [
            'title'           => $pageTitle,
            'content'         => 'admin/page_default_template_word',
            'active_menu'     => 'page_template_editor',
            'actionUrl'       => $actionUrl,
            'docKey'          => $docKey,
            'accessToken'     => $accessToken,
            'fileName'        => basename($fullPath),
            'isReadOnly'      => $isReadOnly,
            'viewVersion'     => $selectedVersion,
            'versionNote'     => $versionNote,
            'versionHistory'  => $history,
            'activeVersion'   => $activeVersion,
            'selectedVersion' => $selectedVersion,
        ];

        return view('admin/index', $data);
    }

    /**
     * ฟังก์ชันบันทึกเวอร์ชันใหม่ของแม่แบบเอกสาร (บันทึกเป็น v1, v2, v3...)
     */
    public function saveVersion(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: บันทึกและสำรองเวอร์ชันแม่แบบเอกสาร (Save New Version)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่ม "บันทึกเวอร์ชันใหม่" และพิมพ์บันทึก Changelog
        | • การทำงาน: สำรองไฟล์ testtemplate.docx ล่าสุดเป็น template_v{X}_{date}.docx
        |             พร้อมบันทึกประวัติลง template_history.json
        | • ทำงานต่อ: ส่งผลลัพธ์ JSON ตอบกลับไปเพื่อ redirect กลับหน้ารายละเอียด
        */
        if (!file_exists($this->masterTemplatePath)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบไฟล์แม่แบบเอกสารหลัก',
            ], 404);
        }

        if (!is_dir($this->versionsDir)) {
            mkdir($this->versionsDir, 0755, true);
        }

        $note = trim($request->input('note', '')) ?: 'ปรับปรุงเนื้อหาแม่แบบเอกสาร';
        $adminName = session('name') ?? 'ผู้ดูแลระบบ';

        // โหลดประวัติเดิม
        $history = [];
        if (file_exists($this->historyJsonPath)) {
            $json = file_get_contents($this->historyJsonPath);
            $history = json_decode($json, true) ?: [];
        }

        $nextVersionNumber = count($history) + 1;
        $timestamp = date('Ymd_His');
        $backupFileName = "template_v{$nextVersionNumber}_{$timestamp}.docx";
        $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupFileName;

        // สำรองไฟล์
        copy($this->masterTemplatePath, $backupPath);

        // รีเซ็ตสถานะ is_active ของตัวอื่น แล้วตั้งให้ตัวใหม่เป็น active
        foreach ($history as &$h) {
            $h['is_active'] = false;
        }
        unset($h);

        // บันทึกลง JSON (บันทึกเป็นเลขจำนวนเต็ม เช่น "4")
        $newRecord = [
            'version'    => (string)$nextVersionNumber,
            'file_name'  => $backupFileName,
            'edited_by'  => $adminName,
            'note'       => $note,
            'created_at' => date('Y-m-d H:i:s'),
            'file_size'  => filesize($this->masterTemplatePath),
            'is_active'  => true,
        ];

        array_unshift($history, $newRecord);
        File::put($this->historyJsonPath, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        Log::info("Admin created new template version v{$nextVersionNumber} by {$adminName}: {$note}");

        return response()->json([
            'success'     => true,
            'version'     => "{$nextVersionNumber}",
            'message'     => "บันทึกเวอร์ชันใหม่ v{$nextVersionNumber} เรียบร้อยแล้ว",
            'redirectUrl' => url('/pc-csmju/admin/infoword'),
        ]);
    }

    /**
     * Helper: ตรวจจับและแปลงการจัดย่อหน้า "กระจายแบบไทย" -> "Justified"
     */
    protected function convertThaiDistributedToJustified(string $docxPath): bool
    {
        if (!file_exists($docxPath) || !class_exists('\ZipArchive')) {
            return false;
        }

        $zip = new \ZipArchive();
        if ($zip->open($docxPath) !== true) {
            return false;
        }

        $modified = false;
        $targetXmlFiles = ['word/document.xml', 'word/styles.xml'];

        foreach ($targetXmlFiles as $xmlFile) {
            $content = $zip->getFromName($xmlFile);
            if ($content === false) continue;

            $hasThai = (strpos($content, 'w:val="thaiDistribute"') !== false);
            $hasDist = (strpos($content, 'w:val="distribute"') !== false);

            if ($hasThai || $hasDist) {
                $newContent = str_replace(
                    ['w:val="thaiDistribute"', 'w:val="distribute"'],
                    'w:val="both"',
                    $content
                );
                $zip->deleteName($xmlFile);
                $zip->addFromString($xmlFile, $newContent);
                $modified = true;
            }
        }

        $zip->close();
        return $modified;
    }
}
