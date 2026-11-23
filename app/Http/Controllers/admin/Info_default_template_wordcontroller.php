<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Info_default_template_wordcontroller extends Controller
{
    /**
     * ไดเรกทอรีเก็บประวัติเวอร์ชันแม่แบบเอกสาร
     */
    protected $versionsDir;
    protected $historyJsonPath;
    protected $masterTemplatePath;

    public function __construct()
    {
        $this->masterTemplatePath = public_path('document/template/testtemplate.docx');
        $this->versionsDir        = public_path('document/template/versions');
        $this->historyJsonPath    = public_path('document/template/versions/template_history.json');
    }

    /**
     * หน้ารายละเอียดแม่แบบเอกสาร Word (Info Page)
     */
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: เตรียมข้อมูลแม่แบบปัจจุบันและประวัติเวอร์ชัน (Load Template & History)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินคลิกเมนู "รายละเอียด template word" (/pc-csmju/admin/infoword)
        | • การทำงาน: ตรวจสอบไฟล์ testtemplate.docx อ่านขนาดไฟล์ วันที่แก้ไขล่าสุด 
        |             และดึงประวัติเวอร์ชัน v1, v2, v3 จาก template_history.json
        | • ทำงานต่อ: ส่งข้อมูล $templateInfo และ $versionHistory ไปแสดงผลที่ view
        */
        $hasMaster = file_exists($this->masterTemplatePath);
        $fileSizeFormatted = '0 KB';
        $lastModifiedText = '-';

        if ($hasMaster) {
            $bytes = filesize($this->masterTemplatePath);
            $fileSizeFormatted = ($bytes >= 1048576) 
                ? number_format($bytes / 1048576, 2) . ' MB' 
                : number_format($bytes / 1024, 1) . ' KB';

            $mtime = filemtime($this->masterTemplatePath);
            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $d = date('j', $mtime);
            $m = $thaiMonths[(int)date('n', $mtime)];
            $y = (int)date('Y', $mtime) + 543;
            $time = date('H:i', $mtime);
            $lastModifiedText = "{$d} {$m} {$y} เวลา {$time} น.";
        }

        // โหลดประวัติเวอร์ชัน (รูปแบบคลีน v1, v2, v3)
        $versionHistory = $this->loadVersionHistory();

        // หาเวอร์ชันที่กำลังเปิดใช้งานอยู่ (Active Version)
        $activeItem = collect($versionHistory)->firstWhere('is_active', true) ?? ($versionHistory[0] ?? null);
        $activeVersion = $activeItem ? (string)$activeItem['version'] : '1';

        $data = [
            'title'             => 'รายละเอียดแม่แบบเอกสาร Word (Master Template)',
            'content'           => 'admin/page_info_default_template_word',
            'active_menu'       => 'page_template_info',
            'hasMaster'         => $hasMaster,
            'fileName'          => 'testtemplate.docx',
            'fileSizeFormatted' => $fileSizeFormatted,
            'lastModifiedText'  => $lastModifiedText,
            'activeVersion'     => $activeVersion,
            'versionHistory'    => $versionHistory,
        ];

        return view('admin/index', $data);
    }

    /**
     * สตรีมไฟล์ PDF ตัวอย่างเอกสาร A4 แบบเรียลไทม์ (Collabora Live Preview)
     */
    public function previewPdf()
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: แปลงไฟล์ .docx เป็น PDF สดๆ ผ่าน Collabora Engine
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: iframe ในฝั่งขวาของหน้าจอโหลด URL /pc-csmju/admin/infoword/preview-pdf
        | • การทำงาน: อ่าน testtemplate.docx ส่งไปแปลงผ่าน Collabora /cool/convert-to/pdf ใน RAM
        | • ทำงานต่อ: ส่งข้อมูลไบนารี PDF กลับไปเรนเดอร์ใน iframe เป็นหน้ากระดาษ A4 สดๆ
        */
        if (!file_exists($this->masterTemplatePath)) {
            abort(404, 'ไม่พบไฟล์แม่แบบเอกสาร');
        }

        $collaboraUrl = env('COLLABORA_URL', 'http://127.0.0.1:9980');

        try {
            $response = Http::timeout(25)
                ->attach('data', file_get_contents($this->masterTemplatePath), 'testtemplate.docx')
                ->post("{$collaboraUrl}/cool/convert-to/pdf");

            if ($response->successful()) {
                return response($response->body(), 200, [
                    'Content-Type'        => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="testtemplate_preview.pdf"',
                    'Cache-Control'       => 'no-store, no-cache, must-revalidate',
                ]);
            }
        } catch (\Throwable $e) {
            Log::error("Collabora PDF preview failed for template: " . $e->getMessage());
        }

        abort(503, 'ไม่สามารถเชื่อมต่อระบบแปลงเอกสาร Collabora ได้ในขณะนี้');
    }

    /**
     * ดาวน์โหลดไฟล์แม่แบบหลัก (.docx) ปัจจุบัน
     */
    public function download()
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดาวน์โหลดไฟล์แม่แบบปัจจุบัน (Download Master Template)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่ม "ดาวน์โหลด .docx" จากหน้ารายละเอียด
        | • การทำงาน: ตรวจสอบไฟล์แล้วส่ง response ดาวน์โหลด
        | • ทำงานต่อ: เบราว์เซอร์ดาวน์โหลดไฟล์ testtemplate.docx ลงเครื่อง
        */
        if (!file_exists($this->masterTemplatePath)) {
            return redirect()->back()->with('result', 'false')->with('message', 'ไม่พบไฟล์แม่แบบในระบบ');
        }

        return response()->download($this->masterTemplatePath, 'testtemplate.docx');
    }

    /**
     * ดาวน์โหลดไฟล์สำรองเวอร์ชันในอดีต (.docx)
     */
    public function downloadVersion($version)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดาวน์โหลดไฟล์เวอร์ชันย้อนหลัง (Download Archived Version)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่มดาวน์โหลดจากกล่องการ์ดเวอร์ชันในอดีต
        | • การทำงาน: ค้นหาไฟล์สำรองของเวอร์ชันนั้นในโฟลเดอร์ versions/
        | • ทำงานต่อ: ส่ง response ดาวน์โหลดไฟล์เวอร์ชันนั้นๆ
        */
        $cleanV = ltrim($version, 'vV');
        $history = $this->loadVersionHistory();
        $target = collect($history)->first(function ($item) use ($cleanV) {
            return ltrim($item['version'], 'vV') === $cleanV;
        });

        if (!$target || empty($target['file_name'])) {
            return redirect()->back()->with('result', 'false')->with('message', 'ไม่พบข้อมูลเวอร์ชันที่ต้องการ');
        }

        $filePath = $this->versionsDir . DIRECTORY_SEPARATOR . $target['file_name'];
        if (!file_exists($filePath)) {
            return redirect()->back()->with('result', 'false')->with('message', 'ไม่พบไฟล์สำรองของเวอร์ชันนี้ในระบบ');
        }

        return response()->download($filePath, "template_v{$cleanV}.docx");
    }

    /**
     * เลือกเวอร์ชันที่ต้องการนำมาใช้งานเป็นแม่แบบหลัก (Select Active Version)
     */
    public function selectVersion(Request $request, $version)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: เลือกเวอร์ชันใช้งานเป็นแม่แบบหลัก (Select Active Version)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่ม "เลือกใช้งานเวอร์ชันนี้" และยืนยันใน Modal
        | • การทำงาน: คัดลอกไฟล์สำรองของเวอร์ชันที่เลือกลงทับ testtemplate.docx 
        |             และปรับค่า is_active = true ให้เวอร์ชันนั้นใน JSON
        | • ทำงานต่อ: redirect กลับหน้ารายละเอียดพร้อมแสดงสถานะกำลังใช้งาน
        */
        $cleanV = ltrim($version, 'vV');
        $history = $this->loadVersionHistory();
        $target = collect($history)->first(function ($item) use ($cleanV) {
            return ltrim($item['version'], 'vV') === $cleanV;
        });

        if (!$target || empty($target['file_name'])) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบข้อมูลเวอร์ชัน v{$cleanV}");
        }

        $sourceFile = $this->versionsDir . DIRECTORY_SEPARATOR . $target['file_name'];
        if (!file_exists($sourceFile)) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบไฟล์เอกสารของเวอร์ชัน v{$cleanV} ในระบบ");
        }

        // คัดลอกไฟล์เวอร์ชันที่เลือกลงทับแม่แบบหลัก
        copy($sourceFile, $this->masterTemplatePath);

        // อัปเดตสถานะ is_active ในประวัติ
        foreach ($history as &$h) {
            $h['is_active'] = (ltrim($h['version'], 'vV') === $cleanV);
        }
        unset($h);

        File::put($this->historyJsonPath, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        Log::info("Admin selected template version v{$cleanV} as active master by " . (session('name') ?? 'Admin'));

        return redirect('/pc-csmju/admin/infoword')
            ->with('result', 'true')
            ->with('message', "เลือกใช้งานแม่แบบเอกสาร เวอร์ชัน v{$cleanV} เรียบร้อยแล้ว");
    }

    /**
     * เมธอดเสริม: โหลดข้อมูลประวัติเวอร์ชันและจัดรูปแบบเป็น v1, v2, v3
     */
    protected function loadVersionHistory()
    {
        if (!is_dir($this->versionsDir)) {
            mkdir($this->versionsDir, 0755, true);
        }

        if (file_exists($this->historyJsonPath)) {
            $json = file_get_contents($this->historyJsonPath);
            $data = json_decode($json, true);
            if (is_array($data)) {
                // จัดระเบียบเลขเวอร์ชันให้เป็นจำนวนเต็ม เช่น "1", "2", "3" (ตัด .0 ออก)
                foreach ($data as &$item) {
                    $raw = (string)($item['version'] ?? '1');
                    $item['version'] = str_replace('.0', '', $raw);
                }
                unset($item);
                return $data;
            }
        }

        // หากยังไม่เคยมี ให้สร้างเวอร์ชันเริ่มต้น v1
        $initialHistory = [];
        if (file_exists($this->masterTemplatePath)) {
            $backupName = 'template_v1_initial.docx';
            $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupName;
            if (!file_exists($backupPath)) {
                copy($this->masterTemplatePath, $backupPath);
            }

            $initialHistory[] = [
                'version'    => '1',
                'file_name'  => $backupName,
                'edited_by'  => 'ระบบตั้งต้น',
                'note'       => 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ',
                'created_at' => date('Y-m-d H:i:s', filemtime($this->masterTemplatePath)),
                'file_size'  => filesize($this->masterTemplatePath),
                'is_active'  => true,
            ];

            File::put($this->historyJsonPath, json_encode($initialHistory, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return $initialHistory;
    }
}
