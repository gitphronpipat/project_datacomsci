<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\TemplateVersionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class Default_template_wordcontroller extends Controller
{
    protected $masterTemplatePath;
    protected $versionsDir;

    public function __construct()
    {
        $odtPath = public_path('document/template/testtemplate.odt');
        $docxPath = public_path('document/template/testtemplate.docx');
        // ให้ความสำคัญกับไฟล์ .odt ก่อน (Native Collabora) และรองรับ .docx เดิมเป็น fallback
        $this->masterTemplatePath = file_exists($odtPath) ? $odtPath : $docxPath;
        $this->versionsDir        = public_path('document/template/versions');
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
                ->with('message', 'ไม่พบไฟล์แม่แบบ testtemplate.odt หรือ testtemplate.docx ในระบบ');
        }

        // 1. โหลดประวัติเวอร์ชันทั้งหมดจากฐานข้อมูล PostgreSQL (ตาราง template_versions)
        $history = TemplateVersionModel::orderByRaw('CAST(version AS INTEGER) DESC')->get()->map(function ($item) {
            return [
                'version'    => (string)$item->version,
                'file_name'  => $item->file_name,
                'edited_by'  => $item->edited_by ?? 'ผู้ดูแลระบบ',
                'note'       => $item->note ?? '-',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i:s') : '-',
                'file_size'  => (int)$item->file_size,
                'is_active'  => (bool)$item->is_active,
            ];
        })->toArray();

        // หาเวอร์ชันหลักปัจจุบันที่กำลังใช้งาน (Active Version)
        $activeItem = collect($history)->firstWhere('is_active', true) ?? ($history[0] ?? null);
        $activeVersion = $activeItem ? (string)$activeItem['version'] : '1';

        $viewVersion = $request->query('version');
        $isReadOnly = false;
        $relativeFilePath = 'document/template/' . basename($this->masterTemplatePath);
        $fullPath = $this->masterTemplatePath;
        $pageTitle = 'แก้ไขแม่แบบเอกสาร (Collabora Online)';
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
        // หากเปิดแก้ไขเวอร์ชันหลักอยู่ ให้สำรอง snapshot เวอร์ชัน active ปัจจุบันไว้ก่อนถูก Collabora แก้ไขทับ
        if (!$isReadOnly && file_exists($this->masterTemplatePath)) {
            if (!is_dir($this->versionsDir)) {
                mkdir($this->versionsDir, 0755, true);
            }
            $masterExt = strtolower(pathinfo($this->masterTemplatePath, PATHINFO_EXTENSION) ?: 'odt');
            $activeRecord = TemplateVersionModel::where('is_active', true)->first()
                ?? TemplateVersionModel::orderByRaw('CAST(version AS INTEGER) DESC')->first();
            if ($activeRecord) {
                $backupName = !empty($activeRecord->file_name)
                    ? $activeRecord->file_name
                    : ('template_v' . $activeRecord->version . '.' . $masterExt);
                $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupName;
                if (!file_exists($backupPath)) {
                    if (copy($this->masterTemplatePath, $backupPath)) {
                        $activeRecord->update([
                            'file_name' => $backupName,
                            'file_size' => filesize($backupPath),
                        ]);
                    }
                }
            } else {
                $backupName = 'template_v1_initial.' . $masterExt;
                $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupName;
                if (!file_exists($backupPath)) {
                    copy($this->masterTemplatePath, $backupPath);
                }
                TemplateVersionModel::create([
                    'version'    => '1',
                    'file_name'  => $backupName,
                    'edited_by'  => 'ระบบตั้งต้น',
                    'note'       => 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ',
                    'created_at' => date('Y-m-d H:i:s', filemtime($this->masterTemplatePath)),
                    'file_size'  => filesize($this->masterTemplatePath),
                    'is_active'  => true,
                ]);
            }
        }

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

        // ดึงชื่อเอกสารจากชื่อไฟล์ของเวอร์ชันที่กำลังเปิดดูอยู่ (ตัดนามสกุล .docx ออก)
        $currentTarget = collect($history)->first(function ($item) use ($selectedVersion) {
            return ltrim((string)$item['version'], 'vV') === (string)$selectedVersion;
        });
        $docTitle = ($currentTarget && !empty($currentTarget['file_name']))
            ? pathinfo($currentTarget['file_name'], PATHINFO_FILENAME)
            : pathinfo($fullPath, PATHINFO_FILENAME);

        $data = [
            'title'           => $pageTitle,
            'content'         => 'admin/page_collabora_template',
            'active_menu'     => 'page_template_editor',
            'actionUrl'       => $actionUrl,
            'docKey'          => $docKey,
            'accessToken'     => $accessToken,
            'fileName'        => basename($fullPath),
            'docTitle'        => $docTitle,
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

        // คำนวณเลขเวอร์ชันถัดไปจากฐานข้อมูล PostgreSQL
        $maxVer = TemplateVersionModel::selectRaw('MAX(CAST(version AS INTEGER)) as max_v')->value('max_v');
        $nextVersionNumber = ($maxVer ? (int)$maxVer : 0) + 1;
        $timestamp = date('Ymd_His');

        // ตั้งชื่อไฟล์จากชื่อเอกสารที่ผู้ใช้กรอก (คงนามสกุลจริง .odt หรือ .docx)
        $masterExt = strtolower(pathinfo($this->masterTemplatePath, PATHINFO_EXTENSION) ?: 'docx');
        $rawDocName = trim($request->input('doc_name', ''));
        $rawDocName = preg_replace('/\.(odt|docx)$/i', '', $rawDocName);
        $cleanDocName = trim(preg_replace('/[\\\\\/:*?"<>|]+/u', '', $rawDocName));

        if ($cleanDocName !== '') {
            $backupFileName = "{$cleanDocName}.{$masterExt}";
            if (file_exists($this->versionsDir . DIRECTORY_SEPARATOR . $backupFileName)) {
                $backupFileName = "{$cleanDocName}_v{$nextVersionNumber}.{$masterExt}";
            }
        } else {
            $backupFileName = "template_v{$nextVersionNumber}_{$timestamp}.{$masterExt}";
        }
        $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupFileName;

        // สำรองไฟล์
        copy($this->masterTemplatePath, $backupPath);

        // รีเซ็ตสถานะ is_active ของตัวอื่น แล้วตั้งให้ตัวใหม่เป็น active ใน DB
        TemplateVersionModel::query()->update(['is_active' => false]);

        TemplateVersionModel::create([
            'version'    => (string)$nextVersionNumber,
            'file_name'  => $backupFileName,
            'edited_by'  => $adminName,
            'note'       => $note,
            'created_at' => now(),
            'file_size'  => file_exists($backupPath) ? filesize($backupPath) : filesize($this->masterTemplatePath),
            'is_active'  => true,
        ]);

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
        if (strtolower(pathinfo($docxPath, PATHINFO_EXTENSION)) !== 'docx') {
            return false;
        }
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
