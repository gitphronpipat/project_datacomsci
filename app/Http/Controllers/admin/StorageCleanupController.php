<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\SystemLogmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * ==============================================================================
 * Controller: StorageCleanupController
 * คำอธิบาย: จัดการล้างไฟล์เอกสารเวอร์ชันเก่า, ล้างรูปโปรไฟล์นักศึกษาที่จบ/ยกเลิกแล้ว,
 *          และตั้งเวลาล้างข้อมูลอัตโนมัติ (Auto Cleanup)
 * ==============================================================================
 */
class StorageCleanupController extends Controller
{
    private const SETTINGS_RELATIVE_PATH = 'app/cleanup_settings.json';

    /**
     * [บล็อกที่ 0: แสดงหน้าจัดการพื้นที่และล้างแคชระบบ]
     * • ทำงานก่อน: แอดมินคลิกเมนู "จัดการพื้นที่และล้างแคช" (/pc-csmju/admin/storage)
     * • การทำงาน: รันเช็ค Auto Cleanup วันละ 1 ครั้งอย่างปลอดภัย และส่งค่าตั้งเวลาไปหน้า View
     * • ทำงานต่อ: เรนเดอร์ admin/page_storage_cleanup ผ่าน admin/index
     */
    public function index()
    {
        try {
            self::runAutoCleanupIfDue(false);
        } catch (\Throwable $e) {
            Log::warning('StorageCleanup auto check failed: ' . $e->getMessage());
        }

        $availableYears = [];
        if (Schema::hasTable('projects')) {
            $availableYears = DB::table('projects')
                // [PRODUCTION - เปิดกลับก่อนใช้งานจริง] ->whereIn('status_project', ['success', 'cancel'])
                ->whereNotNull('project_year')
                ->distinct()
                ->orderByDesc('project_year')
                ->pluck('project_year')
                ->toArray();
        }

        $versionItems = self::queryEligibleVersionProjects('all', '', 0, '');
        $docTotalFiles = array_sum(array_column($versionItems, 'file_count'));
        $docTotalBytes = array_sum(array_column($versionItems, 'total_bytes'));

        $profileItems = self::queryEligibleProfiles('all', 0, '');
        $profTotalBytes = array_sum(array_column($profileItems, 'file_bytes'));

        $cacheSummary = self::buildCacheSummary();

        return view('admin/index', [
            'content'         => 'admin/page_storage_cleanup',
            'active_menu'     => 'page_storage_cleanup',
            'cleanupSettings' => self::getSettings(),
            'availableYears'  => $availableYears,
            'versionItems'    => $versionItems,
            'docTotalFiles'   => $docTotalFiles,
            'docTotalSize'    => self::formatBytes($docTotalBytes),
            'profileItems'    => $profileItems,
            'profTotalSize'   => self::formatBytes($profTotalBytes),
            'cacheSummary'    => $cacheSummary,
        ]);
    }

    /**
     * [บล็อกที่ 1: อ่านและบันทึกค่าตั้งเวลาล้างไฟล์อัตโนมัติ (Settings Helper)]
     * • ทำงานก่อน: หน้า Log/StorageCleanup เรียกใช้งาน
     * • การทำงาน: อ่านไฟล์ storage/app/cleanup_settings.json พร้อมค่าเริ่มต้นที่ปลอดภัย
     * • ทำงานต่อ: ส่งอาร์เรย์การตั้งค่าไปแสดงผลหรือใช้ตรวจเงื่อนไข Auto Cleanup
     */
    public static function getSettings(): array
    {
        $defaults = [
            'auto_doc_versions_enabled' => false,
            'auto_doc_versions_days'    => 180,
            'auto_profiles_enabled'     => false,
            'auto_profiles_days'        => 365,
            'last_doc_auto_run_at'      => null,
            'last_profile_auto_run_at'  => null,
        ];

        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        if (!file_exists($path)) {
            return $defaults;
        }

        $decoded = json_decode(@file_get_contents($path), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return [
            'auto_doc_versions_enabled' => (bool)($decoded['auto_doc_versions_enabled'] ?? false),
            'auto_doc_versions_days'    => max(7, (int)($decoded['auto_doc_versions_days'] ?? 180)),
            'auto_profiles_enabled'     => (bool)($decoded['auto_profiles_enabled'] ?? false),
            'auto_profiles_days'        => max(7, (int)($decoded['auto_profiles_days'] ?? 365)),
            'last_doc_auto_run_at'      => $decoded['last_doc_auto_run_at'] ?? ($decoded['last_auto_run_at'] ?? null),
            'last_profile_auto_run_at'  => $decoded['last_profile_auto_run_at'] ?? ($decoded['last_auto_run_at'] ?? null),
        ];
    }

    private static function writeSettings(array $settings): void
    {
        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($path, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * [บล็อกที่ 2: Helper แปลงขนาดไฟล์และรวบรวมไฟล์ Snapshot เวอร์ชันเก่าอย่างปลอดภัย]
     * • Safety Guard: คืนค่าเฉพาะไฟล์ที่อยู่ใต้โฟลเดอร์ versions/ และห้ามตรงกับไฟล์หลัก (file_path) เด็ดขาด
     */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = (int)floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }

    private static function collectProjectSnapshotFiles(object $doc, bool $hasDocVersionsTable): array
    {
        $candidates = [];
        $versionDirs = [];

        // 1) จาก documents.version_history
        $hist = !empty($doc->version_history) ? json_decode($doc->version_history, true) : [];
        if (is_array($hist)) {
            foreach ($hist as $item) {
                $rel = ltrim(str_replace('\\', '/', (string)($item['file_path'] ?? '')), '/');
                if ($rel !== '' && str_contains($rel, 'versions/')) {
                    $candidates[$rel] = public_path($rel);
                    $versionDirs[dirname($rel)] = true;
                }
            }
        }

        // 2) จากตาราง document_versions (ถ้ามี)
        if ($hasDocVersionsTable) {
            $dvRows = DB::table('document_versions')
                ->where('document_id', $doc->id)
                ->whereNotNull('file_path')
                ->pluck('file_path');
            foreach ($dvRows as $dvPath) {
                $rel = ltrim(str_replace('\\', '/', (string)$dvPath), '/');
                if ($rel !== '' && str_contains($rel, 'versions/')) {
                    $candidates[$rel] = public_path($rel);
                    $versionDirs[dirname($rel)] = true;
                }
            }
        }

        // 3) สแกนไฟล์เพิ่มเติมภายในโฟลเดอร์ versions/ ที่พบ
        foreach (array_keys($versionDirs) as $relVerDir) {
            $fullVerDir = public_path($relVerDir);
            if (is_dir($fullVerDir)) {
                $items = @scandir($fullVerDir) ?: [];
                foreach ($items as $entry) {
                    if ($entry === '.' || $entry === '..') continue;
                    $full = $fullVerDir . DIRECTORY_SEPARATOR . $entry;
                    if (is_file($full)) {
                        $rel = trim($relVerDir, '/') . '/' . $entry;
                        $candidates[$rel] = $full;
                    }
                }
            }
        }

        // กรองความปลอดภัย: ต้องมีไฟล์จริง และอยู่ใต้ versions/ เท่านั้น (ไม่แตะไฟล์เล่มล่าสุด)
        $validFiles = [];
        foreach ($candidates as $rel => $fullPath) {
            if (!is_file($fullPath)) continue;
            $real = @realpath($fullPath);
            if ($real === false) continue;
            $normReal = str_replace('\\', '/', $real);
            if (!str_contains($normReal, '/versions/')) continue;

            $validFiles[$rel] = [
                'rel_path'  => str_replace('\\', '/', $rel),
                'full_path' => $real,
                'size'      => (int)@filesize($real),
            ];
        }

        return array_values($validFiles);
    }

    /**
     * [บล็อกที่ 3: สแกนไฟล์เอกสารเวอร์ชันเก่าที่สามารถลบได้ (AJAX GET)]
     * • ทำงานก่อน: แอดมินเปิดแท็บ Storage Cleanup หรือเปลี่ยนตัวกรอง
     * • การทำงาน: ดึงเฉพาะโครงงานที่ status_project IN ('success', 'cancel') และรวบรวมขนาดไฟล์ใน versions/
     * • ทำงานต่อ: ส่ง JSON รายการโครงงาน + ยอดรวมพื้นที่ + ปีการศึกษาทั้งหมดกลับหน้าเว็บ
     */
    public function scanVersionsJson(Request $request)
    {
        $statusFilter = $request->query('status', 'all'); // all, success, published, cancel
        $yearFilter   = trim((string)$request->query('year', ''));
        $olderDays    = (int)$request->query('older_days', 0);
        $search       = trim((string)$request->query('search', ''));

        $rows = self::queryEligibleVersionProjects($statusFilter, $yearFilter, $olderDays, $search);

        $years = DB::table('projects')
            // [PRODUCTION - เปิดกลับก่อนใช้งานจริง] ->whereIn('status_project', ['success', 'cancel'])
            ->whereNotNull('project_year')
            ->distinct()
            ->orderByDesc('project_year')
            ->pluck('project_year')
            ->values();

        $totalFiles = 0;
        $totalBytes = 0;
        foreach ($rows as $r) {
            $totalFiles += $r['file_count'];
            $totalBytes += $r['total_bytes'];
        }

        return response()->json([
            'success'     => true,
            'items'       => $rows,
            'years'       => $years,
            'total_items' => count($rows),
            'total_files' => $totalFiles,
            'total_bytes' => $totalBytes,
            'total_size'  => self::formatBytes($totalBytes),
        ]);
    }

    private static function queryEligibleVersionProjects(string $statusFilter = 'all', string $yearFilter = '', int $olderDays = 0, string $search = ''): array
    {
        if (!Schema::hasTable('projects') || !Schema::hasTable('documents')) {
            return [];
        }

        $query = DB::table('projects')
            ->join('documents', 'projects.id', '=', 'documents.project_id')
            // [PRODUCTION - เปิดกลับก่อนใช้งานจริง] ->whereIn('projects.status_project', ['success', 'cancel'])
            ->select(
                'projects.id as project_id',
                'projects.title_th',
                'projects.project_year',
                'projects.status_project',
                'projects.updated_at as project_updated_at',
                'documents.id as doc_id',
                'documents.status as doc_status',
                'documents.version_history',
                'documents.updated_at as doc_updated_at'
            );

        if ($statusFilter === 'published') {
            $query->where('projects.status_project', 'success')->where('documents.status', 'publish');
        } elseif ($statusFilter === 'success') {
            $query->where('projects.status_project', 'success');
        } elseif ($statusFilter === 'cancel') {
            $query->where('projects.status_project', 'cancel');
        }

        if ($yearFilter !== '') {
            $query->where('projects.project_year', $yearFilter);
        }

        if ($olderDays > 0) {
            $cutoff = now()->subDays($olderDays);
            $query->whereRaw('COALESCE(documents.updated_at, projects.updated_at) <= ?', [$cutoff]);
        }

        if ($search !== '') {
            $query->where('projects.title_th', 'like', "%{$search}%");
        }

        $records = $query->orderByDesc('projects.project_year')->orderByDesc('projects.id')->get();
        $hasDvTable = Schema::hasTable('document_versions');

        $result = [];
        foreach ($records as $rec) {
            $docObj = (object)[
                'id'              => $rec->doc_id,
                'version_history' => $rec->version_history,
            ];
            $files = self::collectProjectSnapshotFiles($docObj, $hasDvTable);
            if (empty($files)) {
                continue;
            }

            $bytes = array_sum(array_column($files, 'size'));
            $updatedRaw = $rec->doc_updated_at ?: $rec->project_updated_at;
            $ageDays = $updatedRaw ? (int)\Carbon\Carbon::parse($updatedRaw)->diffInDays(now()) : 0;

            $result[] = [
                'project_id'     => $rec->project_id,
                'doc_id'         => $rec->doc_id,
                'title_th'       => $rec->title_th ?: ('โครงงาน ID ' . $rec->project_id),
                'project_year'   => $rec->project_year ?? '-',
                'status_project' => $rec->status_project,
                'doc_status'     => $rec->doc_status,
                'updated_at'     => $updatedRaw ? \Carbon\Carbon::parse($updatedRaw)->format('d/m/Y') : '-',
                'age_days'       => $ageDays,
                'file_count'     => count($files),
                'total_bytes'    => $bytes,
                'size_text'      => self::formatBytes($bytes),
                '_files'         => $files,
                '_doc_obj'       => $docObj,
            ];
        }

        return $result;
    }

    /**
     * [บล็อกที่ 4: ลบไฟล์เอกสารเวอร์ชันเก่าตามรายการที่เลือกหรือตามตัวกรอง (AJAX POST)]
     * • ทำงานก่อน: แอดมินกดยืนยันลบไฟล์เวอร์ชันเก่า
     * • การทำงาน: ลบเฉพาะไฟล์ใน versions/ ของโครงงานที่ status_project IN ('success', 'cancel') พร้อมอัปเดต version_history
     * • ทำงานต่อ: บันทึก SystemLog และส่งยอดพื้นที่ที่คืนได้กลับหน้าเว็บ
     */
    public function deleteDocVersions(Request $request)
    {
        $mode = $request->input('mode', 'selected');
        $projectIds = array_values(array_unique(array_filter(array_map('intval', (array)$request->input('project_ids', [])))));

        if ($mode === 'selected' && empty($projectIds)) {
            return response()->json(['success' => false, 'message' => 'กรุณาเลือกรายการโครงงานอย่างน้อย 1 รายการ'], 422);
        }

        $statusFilter = $mode === 'filter' ? (string)$request->input('status', 'all') : 'all';
        $yearFilter   = $mode === 'filter' ? trim((string)$request->input('year', '')) : '';
        $olderDays    = $mode === 'filter' ? (int)$request->input('older_days', 0) : 0;
        $search       = $mode === 'filter' ? trim((string)$request->input('search', '')) : '';

        $candidates = self::queryEligibleVersionProjects($statusFilter, $yearFilter, $olderDays, $search);
        if ($mode === 'selected') {
            $candidates = array_values(array_filter($candidates, fn($c) => in_array((int)$c['project_id'], $projectIds, true)));
        }

        $stats = self::executeVersionDeletion($candidates);

        $adminName = session('name') ?? 'ผู้ดูแลระบบ';
        SystemLogmodel::record(
            'system',
            "แอดมิน ({$adminName}) ลบไฟล์เอกสารเวอร์ชันเก่า {$stats['projects']} โครงงาน ({$stats['files']} ไฟล์, คืนพื้นที่ " . self::formatBytes($stats['bytes']) . ")",
            session('id'),
            'admin',
            $adminName
        );

        return response()->json([
            'success'       => true,
            'message'       => "ลบไฟล์เวอร์ชันเก่าสำเร็จ {$stats['projects']} โครงงาน ({$stats['files']} ไฟล์) คืนพื้นที่ " . self::formatBytes($stats['bytes']),
            'deleted_files' => $stats['files'],
            'freed_text'    => self::formatBytes($stats['bytes']),
        ]);
    }

    private static function executeVersionDeletion(array $candidates): array
    {
        $deletedProjects = 0;
        $deletedFiles = 0;
        $freedBytes = 0;
        $hasDvTable = Schema::hasTable('document_versions');

        foreach ($candidates as $item) {
            $files = $item['_files'] ?? [];
            if (empty($files)) continue;

            $deletedRelPaths = [];
            $dirsToCheck = [];

            foreach ($files as $f) {
                if (@unlink($f['full_path'])) {
                    $deletedFiles++;
                    $freedBytes += (int)$f['size'];
                    $deletedRelPaths[] = $f['rel_path'];
                    $dirsToCheck[dirname($f['full_path'])] = true;
                }
            }

            // ลบโฟลเดอร์ versions/ หากว่างแล้ว
            foreach (array_keys($dirsToCheck) as $dirPath) {
                $remaining = @scandir($dirPath);
                if (is_array($remaining) && count(array_diff($remaining, ['.', '..'])) === 0) {
                    @rmdir($dirPath);
                }
            }

            if (!empty($deletedRelPaths)) {
                $deletedProjects++;

                // อัปเดต documents.version_history โดยมาร์กว่าลบไฟล์แล้ว
                $docObj = $item['_doc_obj'];
                $hist = !empty($docObj->version_history) ? json_decode($docObj->version_history, true) : [];
                if (is_array($hist)) {
                    $changed = false;
                    foreach ($hist as &$h) {
                        $hRel = str_replace('\\', '/', trim((string)($h['file_path'] ?? ''), '/\\'));
                        if ($hRel !== '' && in_array($hRel, $deletedRelPaths, true)) {
                            $h['file_path'] = null;
                            $h['file_deleted'] = true;
                            $h['file_deleted_at'] = now()->format('Y-m-d H:i:s');
                            $changed = true;
                        }
                    }
                    unset($h);
                    if ($changed) {
                        DB::table('documents')->where('id', $item['doc_id'])->update([
                            'version_history' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                        ]);
                    }
                }

                if ($hasDvTable) {
                    DB::table('document_versions')
                        ->where('document_id', $item['doc_id'])
                        ->whereIn('file_path', $deletedRelPaths)
                        ->delete();
                }
            }
        }

        return [
            'projects' => $deletedProjects,
            'files'    => $deletedFiles,
            'bytes'    => $freedBytes,
        ];
    }

    /**
     * [บล็อกที่ 5: สแกนรูปโปรไฟล์นักศึกษาเก่าที่ลบได้ (AJAX GET)]
     * • Safety Guard: ดึงเฉพาะนักศึกษาที่ status_student IN ('passed', 'cancelled', 'missing') และมีไฟล์รูปจริง
     */
    public function scanProfilesJson(Request $request)
    {
        $statusFilter = $request->query('status_student', 'all');
        $olderDays    = (int)$request->query('older_days', 0);
        $search       = trim((string)$request->query('search', ''));

        $rows = self::queryEligibleProfiles($statusFilter, $olderDays, $search);
        $totalBytes = array_sum(array_column($rows, 'file_bytes'));

        return response()->json([
            'success'     => true,
            'items'       => $rows,
            'total_items' => count($rows),
            'total_bytes' => $totalBytes,
            'total_size'  => self::formatBytes($totalBytes),
        ]);
    }

    private static function queryEligibleProfiles(string $statusFilter = 'all', int $olderDays = 0, string $search = ''): array
    {
        if (!Schema::hasTable('student')) {
            return [];
        }

        $query = DB::table('student')
            // [PRODUCTION - เปิดกลับก่อนใช้งานจริง] ->whereIn('status_student', ['passed', 'cancelled', 'missing'])
            ->whereNotNull('profile_picture')
            ->where('profile_picture', '!=', '')
            ->select('id', 'student_id', 'name', 'status_student', 'profile_picture', 'updated_at');

        if (in_array($statusFilter, ['passed', 'cancelled', 'missing'], true)) {
            $query->where('status_student', $statusFilter);
        }

        if ($olderDays > 0) {
            $query->where('updated_at', '<=', now()->subDays($olderDays));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('student_id', 'like', "%{$search}%");
            });
        }

        $students = $query->orderByDesc('id')->get();
        $result = [];

        foreach ($students as $s) {
            $rel = ltrim(str_replace('\\', '/', (string)$s->profile_picture), '/');
            if (!str_starts_with($rel, 'profile_image/')) {
                continue;
            }
            $full = public_path($rel);
            $bytes = is_file($full) ? (int)@filesize($full) : 0;
            $ageDays = $s->updated_at ? (int)\Carbon\Carbon::parse($s->updated_at)->diffInDays(now()) : 0;

            $result[] = [
                'id'              => $s->id,
                'student_id'      => $s->student_id,
                'name'            => $s->name,
                'status_student'  => $s->status_student,
                'profile_picture' => $rel,
                'avatar_url'      => is_file($full) ? asset($rel) : null,
                'updated_at'      => $s->updated_at ? \Carbon\Carbon::parse($s->updated_at)->format('d/m/Y') : '-',
                'age_days'        => $ageDays,
                'file_bytes'      => $bytes,
                'size_text'       => self::formatBytes($bytes),
                '_full_path'      => $full,
            ];
        }

        return $result;
    }

    /**
     * [บล็อกที่ 6: ลบรูปโปรไฟล์นักศึกษาเก่า (AJAX POST)]
     * • Safety Guard: ลบเฉพาะไฟล์รูปและล้างคอลัมน์ profile_picture = null (ไม่ลบบัญชีนักศึกษา)
     */
    public function deleteStudentProfiles(Request $request)
    {
        $mode = $request->input('mode', 'selected');
        $studentIds = array_values(array_unique(array_filter(array_map('intval', (array)$request->input('student_ids', [])))));

        if ($mode === 'selected' && empty($studentIds)) {
            return response()->json(['success' => false, 'message' => 'กรุณาเลือกนักศึกษาอย่างน้อย 1 คน'], 422);
        }

        $statusFilter = $mode === 'filter' ? (string)$request->input('status_student', 'all') : 'all';
        $olderDays    = $mode === 'filter' ? (int)$request->input('older_days', 0) : 0;
        $search       = $mode === 'filter' ? trim((string)$request->input('search', '')) : '';

        $candidates = self::queryEligibleProfiles($statusFilter, $olderDays, $search);
        if ($mode === 'selected') {
            $candidates = array_values(array_filter($candidates, fn($c) => in_array((int)$c['id'], $studentIds, true)));
        }

        $stats = self::executeProfileDeletion($candidates);

        $adminName = session('name') ?? 'ผู้ดูแลระบบ';
        SystemLogmodel::record(
            'system',
            "แอดมิน ({$adminName}) ลบรูปโปรไฟล์นักศึกษาเก่า {$stats['count']} คน (คืนพื้นที่ " . self::formatBytes($stats['bytes']) . ")",
            session('id'),
            'admin',
            $adminName
        );

        return response()->json([
            'success'       => true,
            'message'       => "ลบรูปโปรไฟล์นักศึกษาเก่าสำเร็จ {$stats['count']} คน คืนพื้นที่ " . self::formatBytes($stats['bytes']),
            'deleted_count' => $stats['count'],
            'freed_text'    => self::formatBytes($stats['bytes']),
        ]);
    }

    private static function executeProfileDeletion(array $candidates): array
    {
        $count = 0;
        $freedBytes = 0;

        foreach ($candidates as $item) {
            $fullPath = $item['_full_path'] ?? '';
            if ($fullPath !== '' && is_file($fullPath)) {
                $size = (int)@filesize($fullPath);
                if (@unlink($fullPath)) {
                    $freedBytes += $size;
                }
            }
            DB::table('student')->where('id', $item['id'])->update([
                'profile_picture' => null,
            ]);
            $count++;
        }

        return [
            'count' => $count,
            'bytes' => $freedBytes,
        ];
    }

    /**
     * [บล็อกที่ 6.5: สแกนและล้างไฟล์ laravel.log + แคชระบบ (Views / Application Cache)]
     * • ทำงานก่อน: แอดมินเปิดหน้าจัดการพื้นที่หรือกดปุ่มล้างแคช/laravel.log
     * • การทำงาน: วัดขนาดจริงโดยไม่กระทบ session, ฐานข้อมูล หรือไฟล์ใช้งานของระบบ
     */
    private static function measureDir(string $dir): array
    {
        if (!is_dir($dir)) {
            return ['files' => 0, 'bytes' => 0];
        }
        $files = 0;
        $bytes = 0;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if (!$file->isFile()) continue;
            if ($file->getFilename() === '.gitignore') continue;
            $files++;
            $bytes += (int)$file->getSize();
        }
        return ['files' => $files, 'bytes' => $bytes];
    }

    public static function buildCacheSummary(): array
    {
        $logPath = storage_path('logs/laravel.log');
        $logBytes = is_file($logPath) ? (int)@filesize($logPath) : 0;
        $logUpdated = is_file($logPath) ? date('d/m/Y H:i', @filemtime($logPath)) : '-';

        $viewsStat = self::measureDir(storage_path('framework/views'));
        $cacheStat = self::measureDir(storage_path('framework/cache/data'));
        $totalBytes = $logBytes + $viewsStat['bytes'] + $cacheStat['bytes'];

        return [
            'laravel_log' => [
                'exists'     => is_file($logPath),
                'bytes'      => $logBytes,
                'size_text'  => self::formatBytes($logBytes),
                'updated_at' => $logUpdated,
            ],
            'views' => [
                'files'     => $viewsStat['files'],
                'bytes'     => $viewsStat['bytes'],
                'size_text' => self::formatBytes($viewsStat['bytes']),
            ],
            'cache' => [
                'files'     => $cacheStat['files'],
                'bytes'     => $cacheStat['bytes'],
                'size_text' => self::formatBytes($cacheStat['bytes']),
            ],
            'total_bytes' => $totalBytes,
            'total_size'  => self::formatBytes($totalBytes),
            'total_files' => ($logBytes > 0 ? 1 : 0) + $viewsStat['files'] + $cacheStat['files'],
        ];
    }

    public function scanCacheJson()
    {
        return response()->json(array_merge(['success' => true], self::buildCacheSummary()));
    }

    public function clearSystemCache(Request $request)
    {
        $target = (string)$request->input('target', 'all'); // laravel_log | framework_cache | all
        if (!in_array($target, ['laravel_log', 'framework_cache', 'all'], true)) {
            return response()->json(['success' => false, 'message' => 'รูปแบบคำสั่งไม่ถูกต้อง'], 422);
        }

        $freedBytes = 0;
        $doneParts = [];

        try {
            if ($target === 'laravel_log' || $target === 'all') {
                $logPath = storage_path('logs/laravel.log');
                if (is_file($logPath)) {
                    $freedBytes += (int)@filesize($logPath);
                    @file_put_contents($logPath, '');
                }
                $doneParts[] = 'ล้างไฟล์ laravel.log';
            }

            if ($target === 'framework_cache' || $target === 'all') {
                $viewsStat = self::measureDir(storage_path('framework/views'));
                $cacheStat = self::measureDir(storage_path('framework/cache/data'));
                $freedBytes += $viewsStat['bytes'] + $cacheStat['bytes'];
                Artisan::call('view:clear');
                Artisan::call('cache:clear');
                $doneParts[] = 'ล้างแคช View & Application Cache';
            }
        } catch (\Throwable $e) {
            Log::warning('clearSystemCache error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการล้างแคช: ' . $e->getMessage(),
            ], 500);
        }

        $adminName = session('name') ?? 'ผู้ดูแลระบบ';
        $freedText = self::formatBytes($freedBytes);
        $summaryTxt = implode(' และ ', $doneParts) . " เรียบร้อยแล้ว (คืนพื้นที่ {$freedText})";

        SystemLogmodel::record(
            'system',
            "แอดมิน ({$adminName}) {$summaryTxt}",
            session('id'),
            'admin',
            $adminName
        );

        return response()->json([
            'success'    => true,
            'message'    => $summaryTxt,
            'freed_text' => $freedText,
        ]);
    }

    /**
     * [บล็อกที่ 7: บันทึกตั้งเวลาลบอัตโนมัติและสั่งรันล้างไฟล์อัตโนมัติ]
     * • ทำงานก่อน: แอดมินกดบันทึกสวิตช์/จำนวนวัน หรือกดปุ่มรันตามกฎทันที
     * • การทำงาน: บันทึกลง storage/app/cleanup_settings.json และบันทึก SystemLog
     */
    public function saveSettings(Request $request)
    {
        $current = self::getSettings();
        $updated = [
            'auto_doc_versions_enabled' => $request->has('auto_doc_versions_enabled')
                ? $request->boolean('auto_doc_versions_enabled')
                : $current['auto_doc_versions_enabled'],
            'auto_doc_versions_days'    => $request->has('auto_doc_versions_days')
                ? max(7, (int)$request->input('auto_doc_versions_days', 180))
                : $current['auto_doc_versions_days'],
            'auto_profiles_enabled'     => $request->has('auto_profiles_enabled')
                ? $request->boolean('auto_profiles_enabled')
                : $current['auto_profiles_enabled'],
            'auto_profiles_days'        => $request->has('auto_profiles_days')
                ? max(7, (int)$request->input('auto_profiles_days', 365))
                : $current['auto_profiles_days'],
            'last_doc_auto_run_at'      => $current['last_doc_auto_run_at'],
            'last_profile_auto_run_at'  => $current['last_profile_auto_run_at'],
        ];

        self::writeSettings($updated);

        $adminName = session('name') ?? 'ผู้ดูแลระบบ';
        $docRule = $updated['auto_doc_versions_enabled'] ? "เปิด ({$updated['auto_doc_versions_days']} วัน)" : 'ปิด';
        $proRule = $updated['auto_profiles_enabled'] ? "เปิด ({$updated['auto_profiles_days']} วัน)" : 'ปิด';
        SystemLogmodel::record(
            'system',
            "แอดมิน ({$adminName}) อัปเดตการตั้งเวลาลบไฟล์อัตโนมัติ [เอกสารเวอร์ชันเก่า: {$docRule}, รูปโปรไฟล์เก่า: {$proRule}]",
            session('id'),
            'admin',
            $adminName
        );

        return response()->json([
            'success'  => true,
            'message'  => 'บันทึกการตั้งค่าล้างไฟล์อัตโนมัติเรียบร้อยแล้ว',
            'settings' => $updated,
        ]);
    }

    public function runAutoNow(Request $request)
    {
        $result = self::runAutoCleanupIfDue(true);

        return response()->json([
            'success' => true,
            'message' => $result['summary'],
            'result'  => $result,
        ]);
    }

    /**
     * รันการล้างไฟล์อัตโนมัติตามกติกา (ใช้ได้ทั้งจาก Cron/Artisan และเช็ควันละ 1 ครั้งเมื่อแอดมินเข้าหน้า Log)
     */
    public static function runAutoCleanupIfDue(bool $force = false): array
    {
        $settings = self::getSettings();
        if (!$settings['auto_doc_versions_enabled'] && !$settings['auto_profiles_enabled']) {
            return ['ran' => false, 'summary' => 'ยังไม่ได้เปิดใช้งานระบบลบไฟล์อัตโนมัติ'];
        }

        $isDue = function (?string $lastAt) use ($force): bool {
            if ($force || empty($lastAt)) return true;
            try {
                return \Carbon\Carbon::parse($lastAt)->diffInHours(now()) >= 24;
            } catch (\Throwable $e) {
                return true;
            }
        };

        $docDue  = $settings['auto_doc_versions_enabled'] && $isDue($settings['last_doc_auto_run_at']);
        $profDue = $settings['auto_profiles_enabled'] && $isDue($settings['last_profile_auto_run_at']);

        if (!$docDue && !$profDue) {
            return ['ran' => false, 'summary' => 'เพิ่งตรวจสอบอัตโนมัติไปแล้วภายใน 24 ชั่วโมง'];
        }

        $docStats  = ['projects' => 0, 'files' => 0, 'bytes' => 0];
        $profStats = ['count' => 0, 'bytes' => 0];
        $nowStr    = now()->format('Y-m-d H:i:s');

        if ($docDue) {
            $docCandidates = self::queryEligibleVersionProjects('all', '', $settings['auto_doc_versions_days'], '');
            if (!empty($docCandidates)) {
                $docStats = self::executeVersionDeletion($docCandidates);
            }
            $settings['last_doc_auto_run_at'] = $nowStr;
        }

        if ($profDue) {
            $profCandidates = self::queryEligibleProfiles('all', $settings['auto_profiles_days'], '');
            if (!empty($profCandidates)) {
                $profStats = self::executeProfileDeletion($profCandidates);
            }
            $settings['last_profile_auto_run_at'] = $nowStr;
        }

        self::writeSettings($settings);

        $totalFreed = (int)$docStats['bytes'] + (int)$profStats['bytes'];
        $actorName = $force ? (session('name') ?? 'ผู้ดูแลระบบ') : 'ระบบอัตโนมัติ (Auto Cleanup)';
        $summary = "ล้างไฟล์ตามกฎอัตโนมัติแล้ว: เอกสารเก่า {$docStats['files']} ไฟล์, รูปโปรไฟล์ {$profStats['count']} คน (คืนพื้นที่ " . self::formatBytes($totalFreed) . ")";

        if ($force || $docStats['files'] > 0 || $profStats['count'] > 0) {
            try {
                SystemLogmodel::record(
                    'system',
                    ($force ? "แอดมิน ({$actorName}) สั่ง" : '') . $summary,
                    $force ? session('id') : null,
                    $force ? 'admin' : 'system',
                    $actorName
                );
            } catch (\Throwable $e) {
                Log::warning('AutoCleanup SystemLog failed: ' . $e->getMessage());
            }
        }

        return [
            'ran'                      => true,
            'summary'                  => $summary,
            'doc_stats'                => $docStats,
            'prof_stats'               => $profStats,
            'last_doc_auto_run_at'     => $settings['last_doc_auto_run_at'],
            'last_profile_auto_run_at' => $settings['last_profile_auto_run_at'],
        ];
    }
}
