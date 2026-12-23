<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\TemplateVersionModel;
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
    protected $masterTemplatePath;

    public function __construct()
    {
        $odtPath = public_path('document/template/testtemplate.odt');
        $docxPath = public_path('document/template/testtemplate.docx');
        // ให้ความสำคัญกับไฟล์ .odt ก่อน (Native Collabora) และรองรับ .docx เดิมเป็น fallback
        $this->masterTemplatePath = file_exists($odtPath) ? $odtPath : $docxPath;
        $this->versionsDir        = public_path('document/template/versions');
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
        $activeDocTitle = ($activeItem && !empty($activeItem['file_name']))
            ? pathinfo($activeItem['file_name'], PATHINFO_FILENAME)
            : 'testtemplate';

        $masterFileName = basename($this->masterTemplatePath);

        $data = [
            'title'             => 'รายละเอียดแม่แบบเอกสาร (Master Template)',
            'content'           => 'admin/page_info_default_template',
            'active_menu'       => 'page_template_info',
            'hasMaster'         => $hasMaster,
            'fileName'          => $masterFileName,
            'activeDocTitle'    => $activeDocTitle,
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
        | บล็อก: แปลงไฟล์แม่แบบ .docx เป็น PDF สดๆ ผ่าน Collabora Engine
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: iframe ในฝั่งขวาของหน้าจอโหลด URL /pc-csmju/admin/infoword/preview-pdf
        | • การทำงาน: ส่งไฟล์ testtemplate.docx ข้ามเครือข่ายภายใน (http://127.0.0.1:9980) ไปยัง
        |             Collabora /cool/convert-to/pdf โดยตรง เพื่อความเร็วสูงสุดและไม่ติดปัญหา SSL
        | • ทำงานต่อ: ส่งข้อมูลไบนารี PDF กลับไปเรนเดอร์ใน iframe เป็นหน้ากระดาษ A4 สดๆ
        */
        if (!file_exists($this->masterTemplatePath)) {
            abort(404, 'ไม่พบไฟล์แม่แบบเอกสาร');
        }

        $collaboraInternalUrl = env('COLLABORA_INTERNAL_URL', 'http://127.0.0.1:9980');
        $masterName = basename($this->masterTemplatePath);

        try {
            $response = Http::withoutVerifying()
                ->timeout(25)
                ->attach('data', file_get_contents($this->masterTemplatePath), $masterName)
                ->post("{$collaboraInternalUrl}/cool/convert-to/pdf");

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

        return response()->download($this->masterTemplatePath, basename($this->masterTemplatePath));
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
        $target = TemplateVersionModel::where('version', $cleanV)->first();

        if (!$target || empty($target->file_name)) {
            return redirect()->back()->with('result', 'false')->with('message', 'ไม่พบข้อมูลเวอร์ชันที่ต้องการ');
        }

        $filePath = $this->versionsDir . DIRECTORY_SEPARATOR . $target->file_name;
        if (!file_exists($filePath)) {
            return redirect()->back()->with('result', 'false')->with('message', 'ไม่พบไฟล์สำรองของเวอร์ชันนี้ในระบบ');
        }

        $ext = pathinfo($target->file_name, PATHINFO_EXTENSION) ?: 'odt';
        return response()->download($filePath, "template_v{$cleanV}.{$ext}");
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
        |             และปรับค่า is_active = true ให้เวอร์ชันนั้นในฐานข้อมูล template_versions
        | • ทำงานต่อ: redirect กลับหน้ารายละเอียดพร้อมแสดงสถานะกำลังใช้งาน
        */
        $cleanV = ltrim($version, 'vV');
        $target = TemplateVersionModel::where('version', $cleanV)->first();

        if (!$target || empty($target->file_name)) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบข้อมูลเวอร์ชัน v{$cleanV}");
        }

        $sourceFile = $this->versionsDir . DIRECTORY_SEPARATOR . $target->file_name;
        if (!file_exists($sourceFile)) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบไฟล์เอกสารของเวอร์ชัน v{$cleanV} ในระบบ");
        }

        // คัดลอกไฟล์เวอร์ชันที่เลือกลงทับแม่แบบหลักตามนามสกุลจริง (.odt หรือ .docx)
        $srcExt = strtolower(pathinfo($target->file_name, PATHINFO_EXTENSION) ?: 'docx');
        $targetMasterPath = public_path("document/template/testtemplate.{$srcExt}");
        copy($sourceFile, $targetMasterPath);
        $this->masterTemplatePath = $targetMasterPath;

        // อัปเดตสถานะ is_active ในฐานข้อมูล
        TemplateVersionModel::query()->update(['is_active' => false]);
        $target->update(['is_active' => true]);

        Log::info("Admin selected template version v{$cleanV} as active master by " . (session('name') ?? 'Admin'));

        return redirect('/pc-csmju/admin/infoword')
            ->with('result', 'true')
            ->with('message', "เลือกใช้งานแม่แบบเอกสาร เวอร์ชัน v{$cleanV} เรียบร้อยแล้ว");
    }

    /**
     * ลบแม่แบบเอกสารเวอร์ชันที่ไม่ได้ใช้งานอยู่ (ลบทั้งไฟล์ใน versions/ และข้อมูลใน DB)
     */
    public function deleteVersion($version)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ลบเวอร์ชันแม่แบบเอกสาร (Delete Version)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่มถังขยะบนการ์ดเวอร์ชัน และยืนยันใน Modal
        | • การทำงาน: ตรวจสอบว่าไม่ใช่เวอร์ชันที่กำลังใช้งานอยู่ จากนั้นลบไฟล์สำรองใน versions/
        |             และลบแถวข้อมูลออกจากตาราง template_versions
        | • ทำงานต่อ: redirect กลับหน้ารายละเอียดพร้อมข้อความแจ้งผล
        */
        $cleanV = ltrim($version, 'vV');
        $target = TemplateVersionModel::where('version', $cleanV)->first();

        if (!$target) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบข้อมูลเวอร์ชัน v{$cleanV}");
        }

        if ($target->is_active) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่สามารถลบเวอร์ชัน v{$cleanV} ที่กำลังใช้งานอยู่ได้");
        }

        if ((string)$target->version === '1' || in_array($target->file_name, ['template_v1_initial.docx', 'template_v1_initial.odt'], true) || $target->note === 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ') {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่สามารถลบแม่แบบเอกสารโครงงานตั้งต้นของระบบ (v{$cleanV}) ได้");
        }

        if (!empty($target->file_name)) {
            $sharedByOther = TemplateVersionModel::where('file_name', $target->file_name)
                ->where('id', '!=', $target->id)
                ->exists();
            $filePath = $this->versionsDir . DIRECTORY_SEPARATOR . $target->file_name;
            if (!$sharedByOther && file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        $target->delete();

        Log::info("Admin deleted template version v{$cleanV} by " . (session('name') ?? 'Admin'));

        return redirect('/pc-csmju/admin/infoword')
            ->with('result', 'true')
            ->with('message', "ลบแม่แบบเอกสาร เวอร์ชัน v{$cleanV} เรียบร้อยแล้ว");
    }

    /**
     * แก้ไขชื่อไฟล์เอกสารและบันทึกช่วยจำของเวอร์ชัน (แก้ไขได้ทุกเวอร์ชันรวมถึง v1)
     */
    public function renameVersion(Request $request, $version)
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: แก้ไขชื่อไฟล์และบันทึกช่วยจำของเวอร์ชัน (Rename Version)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: แอดมินกดปุ่มดินสอ (แก้ไข) บนการ์ดเวอร์ชันและกดบันทึกใน Modal
        | • การทำงาน: กรองอักขระต้องห้าม เช็กชื่อซ้ำ จากนั้นเปลี่ยนชื่อไฟล์จริงใน versions/
        |             และอัปเดต file_name / note ใน DB (ไม่กระทบ testtemplate.docx)
        | • ทำงานต่อ: redirect กลับหน้ารายละเอียดพร้อมข้อความแจ้งผล
        */
        $cleanV = ltrim($version, 'vV');
        $target = TemplateVersionModel::where('version', $cleanV)->first();

        if (!$target) {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', "ไม่พบข้อมูลเวอร์ชัน v{$cleanV}");
        }

        $rawDocName = trim($request->input('doc_name', ''));
        $rawDocName = preg_replace('/\.(odt|docx)$/i', '', $rawDocName);
        $cleanDocName = trim(preg_replace('/[\\\\\/:*?"<>|]+/u', '', $rawDocName));

        if ($cleanDocName === '') {
            return redirect('/pc-csmju/admin/infoword')
                ->with('result', 'false')
                ->with('message', 'กรุณาระบุชื่อไฟล์เอกสารที่ถูกต้อง');
        }

        $curExt = pathinfo((string)$target->file_name, PATHINFO_EXTENSION) ?: 'docx';
        $newFileName = "{$cleanDocName}.{$curExt}";
        $newNote = trim($request->input('note', '')) ?: $target->note;

        if ($newFileName !== $target->file_name) {
            $oldPath = $this->versionsDir . DIRECTORY_SEPARATOR . $target->file_name;
            $newPath = $this->versionsDir . DIRECTORY_SEPARATOR . $newFileName;

            $dupInDb = TemplateVersionModel::where('file_name', $newFileName)
                ->where('id', '!=', $target->id)
                ->exists();

            if ($dupInDb || file_exists($newPath)) {
                return redirect('/pc-csmju/admin/infoword')
                    ->with('result', 'false')
                    ->with('message', "มีชื่อไฟล์ \"{$newFileName}\" อยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น");
            }

            if (!empty($target->file_name) && file_exists($oldPath)) {
                // หากมีเวอร์ชันอื่นใช้ไฟล์ชื่อเดียวกันอยู่ ให้คัดลอกแทนการย้ายไฟล์ เพื่อไม่ให้ไฟล์ของเวอร์ชันอื่นหาย
                $sharedByOther = TemplateVersionModel::where('file_name', $target->file_name)
                    ->where('id', '!=', $target->id)
                    ->exists();
                $fileMoved = $sharedByOther ? @copy($oldPath, $newPath) : @rename($oldPath, $newPath);

                if (!$fileMoved) {
                    return redirect('/pc-csmju/admin/infoword')
                        ->with('result', 'false')
                        ->with('message', 'ไม่สามารถเปลี่ยนชื่อไฟล์บนเซิร์ฟเวอร์ได้');
                }
            }
        }

        $target->update([
            'file_name' => $newFileName,
            'note'      => $newNote,
        ]);

        Log::info("Admin renamed template version v{$cleanV} to {$newFileName} by " . (session('name') ?? 'Admin'));

        return redirect('/pc-csmju/admin/infoword')
            ->with('result', 'true')
            ->with('message', "อัปเดตข้อมูลเวอร์ชัน v{$cleanV} ({$newFileName}) เรียบร้อยแล้ว");
    }

    /**
     * เมธอดเสริม: โหลดข้อมูลประวัติเวอร์ชันจากฐานข้อมูล PostgreSQL (ตาราง template_versions)
     */
    protected function loadVersionHistory()
    {
        if (!is_dir($this->versionsDir)) {
            mkdir($this->versionsDir, 0755, true);
        }

        /*
        |--------------------------------------------------------------------------
        | บล็อก: ซิงค์และตรวจสอบไฟล์เวอร์ชัน (Sync Missing Version Files)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ดึงรายการประวัติเวอร์ชันทั้งหมดจากตาราง template_versions
        | • การทำงาน: ตรวจสอบไฟล์ .docx ในโฟลเดอร์ versions/ หากไม่พบไฟล์ของเวอร์ชันที่ไม่ได้ใช้งาน
        |             ให้ลบข้อมูลค้างใน DB ออก (ส่วนเวอร์ชันที่ใช้งานอยู่ให้กู้คืนไฟล์สำรองจากแม่แบบหลัก)
        | • ทำงานต่อ: ส่งรายการเวอร์ชันที่มีไฟล์จริงกลับไปแสดงเป็นการ์ดในหน้า View
        */
        $masterExt = strtolower(pathinfo($this->masterTemplatePath, PATHINFO_EXTENSION) ?: 'odt');
        $records = TemplateVersionModel::orderByRaw('CAST(version AS INTEGER) DESC')->get();
        $hasAnyActiveRecord = $records->contains('is_active', true);

        $records = $records->filter(function ($item) use ($masterExt, $hasAnyActiveRecord) {
            $hasFile = !empty($item->file_name) && file_exists($this->versionsDir . DIRECTORY_SEPARATOR . $item->file_name);

            if ($hasFile) {
                return true;
            }

            $isInitial = ((string)$item->version === '1')
                || in_array($item->file_name, ['template_v1_initial.docx', 'template_v1_initial.odt'], true)
                || ($item->note === 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ');

            // สำรองไฟล์จากแม่แบบหลักเฉพาะเวอร์ชันที่ active อยู่จริง หรือ v1 กรณีไม่มีเวอร์ชันอื่น active เพื่อกันการเขียนทับเวอร์ชันเก่า
            $canCopyFromMaster = ($item->is_active || ($isInitial && !$hasAnyActiveRecord));
            if ($canCopyFromMaster && file_exists($this->masterTemplatePath)) {
                $backupName = !empty($item->file_name) ? $item->file_name : ('template_v' . $item->version . '.' . $masterExt);
                $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupName;
                if (copy($this->masterTemplatePath, $backupPath)) {
                    $item->update([
                        'file_name' => $backupName,
                        'file_size' => filesize($backupPath),
                    ]);
                    return true;
                }
            }

            if ($isInitial) {
                return true;
            }

            $item->delete();
            return false;
        })->values();

        // หากเวอร์ชันตั้งต้น v1 หายไปจาก DB ให้สร้างกลับคืนจากไฟล์หลัก (ป้องกัน v1 สูญหาย)
        if (!TemplateVersionModel::where('version', '1')->exists() && file_exists($this->masterTemplatePath)) {
            $backupName = 'template_v1_initial.' . $masterExt;
            $backupPath = $this->versionsDir . DIRECTORY_SEPARATOR . $backupName;
            if (!file_exists($backupPath)) {
                copy($this->masterTemplatePath, $backupPath);
            }

            $hasAnyActive = $records->contains('is_active', true);

            TemplateVersionModel::create([
                'version'    => '1',
                'file_name'  => $backupName,
                'edited_by'  => 'ระบบตั้งต้น',
                'note'       => 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ',
                'created_at' => date('Y-m-d H:i:s', filemtime($this->masterTemplatePath)),
                'file_size'  => filesize($this->masterTemplatePath),
                'is_active'  => !$hasAnyActive,
            ]);

            $records = TemplateVersionModel::orderByRaw('CAST(version AS INTEGER) DESC')->get();
        }

        return $records->map(function ($item) {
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
    }
}
