<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\SystemLogmodel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ==============================================================================
 * Controller: Logcontroller (จัดการหน้าตรวจสอบประวัติการใช้งานและกิจกรรมระบบ)
 * ==============================================================================
 */
class Logcontroller extends Controller
{
    /**
     * [บล็อก: แสดงหน้ารายการบันทึกประวัติการใช้งานระบบ]
     * • ทำงานก่อน: แอดมินคลิกเมนู "บันทึกประวัติการใช้งาน" (/pc-csmju/admin/logs)
     * • การทำงาน: ตรวจสอบและดึงข้อมูลจากตาราง system_logs พร้อมตัวกรองค้นหา วันที่ และประเภทกิจกรรม
     * • ส่งผลต่อ: ส่งข้อมูลสถิติและรายการประวัติไปแสดงใน resources/views/admin/page_log_info.blade.php
     */
    public function index(Request $request)
    {
        // ตรวจสอบและสร้างตารางอัตโนมัติหากยังไม่มี
        if (!Schema::hasTable('system_logs')) {
            SystemLogmodel::record('system', 'เริ่มต้นเปิดใช้งานระบบบันทึกประวัติการใช้งาน');
        }

        $query = DB::table('system_logs');

        // 1. กรองตามประเภทกิจกรรม (Filter by Category)
        $category = $request->query('category', 'all');
        if ($category === 'login') {
            $query->whereIn('action_type', ['login', 'logout', 'login_failed']);
        } elseif ($category === 'mail') {
            $query->whereIn('action_type', ['mail_sent', 'password_reset']);
        } elseif ($category === 'document') {
            $query->whereIn('action_type', [
                'document_submit', 'document_approve', 'document_revision', 'document_forward', 'document_import', 'document_reset',
                'project_publish', 'project_unpublish', 'project_reset', 'project_cancel',
            ]);
        } elseif ($category === 'security') {
            $query->whereIn('action_type', ['login_failed', 'password_reset', 'impersonate', 'role_switch', 'profile_update', 'account_manage', 'project_manage', 'system']);
        }

        // 2. ค้นหาด้วยคำสำคัญ (Search Keyword)
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('action_type', 'like', "%{$search}%");
            });
        }

        // 3. กรองตามช่วงวันที่ (Date Filter)
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->query('date'));
        }

        // สรุปสถิติภาพรวมสำหรับแสดงเป็นการ์ด 4 ใบด้านบน
        $today = date('Y-m-d');
        $totalLogs    = DB::table('system_logs')->count();
        $todayLogins  = DB::table('system_logs')->whereDate('created_at', $today)->where('action_type', 'login')->count();
        $todayMails   = DB::table('system_logs')->whereDate('created_at', $today)->whereIn('action_type', ['mail_sent', 'password_reset'])->count();
        $totalFailed  = DB::table('system_logs')->where(function ($q) {
            $q->where('status', 'failed')->orWhere('action_type', 'login_failed');
        })->count();

        $data = [
            'content'      => 'admin/page_log_info',
            'active_menu'  => 'page_log_info',
            'category'     => $category,
            'totalLogs'    => $totalLogs,
            'todayLogins'  => $todayLogins,
            'todayMails'   => $todayMails,
            'totalFailed'  => $totalFailed,
        ];

        return view('admin/index', $data);
    }

    /**
     * [บล็อก: ประมวลผล Server-Side DataTables สำหรับตาราง Log (AJAX Data Provider)]
     * • ทำงานก่อน: public/js/log_table.js ส่งคำขอ AJAX มาที่ /pc-csmju/admin/logs/data
     * • การทำงาน: ค้นหาในฐานข้อมูลตามคำค้นหา ตัวกรองหมวดหมู่ วันที่ และแบ่งหน้า (Limit/Offset)
     * • ส่งผลต่อ: ส่งคืน JSON ที่ฟอร์แมตสำเร็จรูปพร้อม Badge สีสันสวยงามให้ DataTables แสดงผลทันที
     */
    public function getLogData(Request $request)
    {
        $draw   = (int)$request->input('draw', 1);
        $start  = (int)$request->input('start', 0);
        $length = (int)$request->input('length', 20);
        if ($length <= 0) $length = 20;

        $category = $request->input('category', 'all');
        $date     = $request->input('date');
        $search   = trim($request->input('search.value', ''));

        // ตรวจสอบการเรียงลำดับคอลัมน์ (Sorting)
        $orderColIdx = (int)$request->input('order.0.column', 1);
        $orderDir    = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $columnMap = [
            0 => 'id',
            1 => 'id', // คอลัมน์วันและเวลาให้ใช้ id เพื่อการันตีว่ารายการที่เพิ่งทำรายการล่าสุดจะอยู่บนสุดเสมอ 100%
            2 => 'user_name',
            3 => 'action_type',
            4 => 'description',
            5 => 'ip_address',
            6 => 'status',
        ];
        $orderColumn = $columnMap[$orderColIdx] ?? 'id';

        $recordsTotal = DB::table('system_logs')->count();

        $query = DB::table('system_logs');

        // 1. กรองตามประเภทกิจกรรม (Category)
        if ($category === 'login') {
            $query->whereIn('action_type', ['login', 'logout', 'login_failed']);
        } elseif ($category === 'mail') {
            $query->whereIn('action_type', ['mail_sent', 'password_reset']);
        } elseif ($category === 'document') {
            $query->whereIn('action_type', [
                'document_submit', 'document_approve', 'document_revision', 'document_forward', 'document_import', 'document_reset',
                'project_publish', 'project_unpublish', 'project_reset', 'project_cancel',
            ]);
        } elseif ($category === 'security') {
            $query->whereIn('action_type', ['login_failed', 'password_reset', 'impersonate', 'role_switch', 'profile_update', 'account_manage', 'project_manage', 'system']);
        }

        // 2. กรองตามวันที่ (Date)
        if (!empty($date)) {
            $query->whereDate('created_at', $date);
        }

        // 3. ค้นหาคำสำคัญตามคอลัมน์ที่เลือก (Search & Column Filter)
        $selectedColumns = $request->input('columns_filter', []);
        if (is_string($selectedColumns)) {
            $selectedColumns = explode(',', $selectedColumns);
        }
        $selectedColumns = array_filter(array_map('trim', (array)$selectedColumns));

        if (!empty($search)) {
            $query->where(function ($q) use ($search, $selectedColumns) {
                // หากไม่มีการระบุคอลัมน์ ให้ค้นหาทุกคอลัมน์สำคัญ
                if (empty($selectedColumns)) {
                    $q->where('user_name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('ip_address', 'like', "%{$search}%")
                      ->orWhere('action_type', 'like', "%{$search}%")
                      ->orWhere('user_role', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%");
                } else {
                    $first = true;
                    foreach ($selectedColumns as $col) {
                        if ($col === 'created_at') {
                            $first ? $q->where('created_at', 'like', "%{$search}%") : $q->orWhere('created_at', 'like', "%{$search}%");
                        } elseif ($col === 'user_name') {
                            $first ? $q->where(function($sub) use ($search) {
                                $sub->where('user_name', 'like', "%{$search}%")->orWhere('user_role', 'like', "%{$search}%");
                            }) : $q->orWhere(function($sub) use ($search) {
                                $sub->where('user_name', 'like', "%{$search}%")->orWhere('user_role', 'like', "%{$search}%");
                            });
                        } elseif ($col === 'action_type') {
                            $first ? $q->where('action_type', 'like', "%{$search}%") : $q->orWhere('action_type', 'like', "%{$search}%");
                        } elseif ($col === 'description') {
                            $first ? $q->where('description', 'like', "%{$search}%") : $q->orWhere('description', 'like', "%{$search}%");
                        } elseif ($col === 'ip_address') {
                            $first ? $q->where('ip_address', 'like', "%{$search}%") : $q->orWhere('ip_address', 'like', "%{$search}%");
                        } elseif ($col === 'status') {
                            $first ? $q->where('status', 'like', "%{$search}%") : $q->orWhere('status', 'like', "%{$search}%");
                        }
                        $first = false;
                    }
                }
            });
        }

        $recordsFiltered = $query->count();

        // ดึงเฉพาะแถวที่ต้องการแสดงในหน้านั้น (Limit / Offset)
        // บังคับให้รายการล่าสุดอยู่บนสุดเสมอ และใช้ id เป็นตัวชี้วัดความใหม่ล่าสุดที่แน่นอนที่สุด
        if ($orderColumn === 'id') {
            $rows = $query->orderBy('id', $orderDir)
                          ->offset($start)
                          ->limit($length)
                          ->get();
        } else {
            $rows = $query->orderBy($orderColumn, $orderDir)
                          ->orderBy('id', 'desc')
                          ->offset($start)
                          ->limit($length)
                          ->get();
        }

        // ฟอร์แมตข้อมูลแต่ละแถวสำหรับแสดงผลใน HTML ของ DataTables
        $data = [];
        foreach ($rows as $i => $log) {
            $createdAt = \Carbon\Carbon::parse($log->created_at);
            $formattedDate = $createdAt->format('d/m/Y H:i:s');
            $timeAgo = $createdAt->locale('th')->diffForHumans();

            // กำหนด Badge ตามบทบาทผู้ใช้
            $roleClass = match($log->user_role) {
                'admin'   => 'badge-role-admin',
                'teacher' => 'badge-role-teacher',
                'officer' => 'badge-role-officer',
                'student' => 'badge-role-student',
                default   => 'badge-role-system',
            };
            $roleName = match($log->user_role) {
                'admin'   => 'แอดมิน',
                'teacher' => 'อาจารย์',
                'officer' => 'เจ้าหน้าที่',
                'student' => 'นักศึกษา',
                default   => 'ระบบ',
            };

            // กำหนด Badge และไอคอนตามประเภทกิจกรรม
            $actionConfig = match($log->action_type) {
                'login'             => ['class' => 'badge-act-login', 'icon' => 'fas fa-sign-in-alt', 'label' => 'เข้าสู่ระบบ'],
                'logout'            => ['class' => 'badge-act-logout', 'icon' => 'fas fa-sign-out-alt', 'label' => 'ออกจากระบบ'],
                'login_failed'      => ['class' => 'badge-act-failed', 'icon' => 'fas fa-exclamation-triangle', 'label' => 'รหัสไม่ถูกต้อง'],
                'mail_sent'         => ['class' => 'badge-act-mail', 'icon' => 'fas fa-envelope', 'label' => 'ส่งอีเมล'],
                'password_reset'    => ['class' => 'badge-act-sec', 'icon' => 'fas fa-key', 'label' => 'รีเซ็ตรหัสผ่าน'],
                'impersonate'       => ['class' => 'badge-act-sec', 'icon' => 'fas fa-user-secret', 'label' => 'สวมสิทธิ์แอดมิน'],
                'role_switch'       => ['class' => 'badge-act-sec', 'icon' => 'fas fa-exchange-alt', 'label' => 'สลับโหมดสิทธิ์'],
                'profile_update'    => ['class' => 'badge-act-sec', 'icon' => 'fas fa-user-edit', 'label' => 'แก้ไขโปรไฟล์'],
                'account_manage'    => ['class' => 'badge-act-sys', 'icon' => 'fas fa-users-cog', 'label' => 'จัดการบัญชีผู้ใช้'],
                'project_manage'    => ['class' => 'badge-act-doc', 'icon' => 'fas fa-folder-open', 'label' => 'จัดการโครงงาน'],
                'document_import'   => ['class' => 'badge-act-doc', 'icon' => 'fas fa-file-import', 'label' => 'นำเข้าไฟล์เอกสาร'],
                'document_reset'    => ['class' => 'badge-act-sec', 'icon' => 'fas fa-undo-alt', 'label' => 'รีเซ็ตเอกสาร'],
                'document_submit'   => ['class' => 'badge-act-doc', 'icon' => 'fas fa-file-upload', 'label' => 'ส่งเล่มตรวจ'],
                'document_approve'  => ['class' => 'badge-act-login', 'icon' => 'fas fa-check-double', 'label' => 'อนุมัติเอกสาร'],
                'document_revision' => ['class' => 'badge-act-failed', 'icon' => 'fas fa-undo-alt', 'label' => 'สั่งแก้ไขเอกสาร'],
                'document_forward'  => ['class' => 'badge-act-mail', 'icon' => 'fas fa-share-square', 'label' => 'ส่งต่อเจ้าหน้าที่'],
                'project_publish'   => ['class' => 'badge-act-login', 'icon' => 'fas fa-globe', 'label' => 'เผยแพร่โครงงาน'],
                'project_unpublish' => ['class' => 'badge-act-logout', 'icon' => 'fas fa-eye-slash', 'label' => 'ยกเลิกเผยแพร่'],
                'project_reset'     => ['class' => 'badge-act-sec', 'icon' => 'fas fa-redo-alt', 'label' => 'รีเซ็ตโครงงาน'],
                'project_cancel'    => ['class' => 'badge-act-failed', 'icon' => 'fas fa-ban', 'label' => 'ยกเลิกโครงงาน'],
                'system'            => ['class' => 'badge-act-sys', 'icon' => 'fas fa-cog', 'label' => 'จัดการระบบ'],
                default             => ['class' => 'badge-act-sys', 'icon' => 'fas fa-cog', 'label' => $log->action_type],
            };

            // ตรวจสอบชนิดอุปกรณ์
            $ua = strtolower($log->user_agent ?? '');
            $isMobile = str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone');
            $deviceIcon = $isMobile ? '<i class="fas fa-mobile-alt me-1 text-primary"></i>Mobile' : '<i class="fas fa-desktop me-1 text-secondary"></i>Desktop';
            $uaShort = \Illuminate\Support\Str::limit($log->user_agent ?? 'ไม่ระบุ', 20);

            // สถานะ
            $statusHtml = match($log->status) {
                'success' => '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 11px;"><i class="fas fa-check-circle me-1"></i>สำเร็จ</span>',
                'failed'  => '<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 11px;"><i class="fas fa-times-circle me-1"></i>ล้มเหลว</span>',
                default   => '<span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle px-2 py-1" style="font-size: 11px;"><i class="fas fa-exclamation-circle me-1"></i>แจ้งเตือน</span>',
            };

            $data[] = [
                'index' => '<span class="text-muted fw-medium">' . ($start + $i + 1) . '</span>',
                'created_at' => '<div><div class="fw-medium text-dark">' . $formattedDate . '</div><div class="text-muted" style="font-size: 11px;">' . $timeAgo . '</div></div>',
                'user' => '<div class="d-flex align-items-center gap-2"><div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary fw-bold" style="width: 32px; height: 32px; font-size: 13px; flex-shrink: 0;"><i class="fas fa-user"></i></div><div style="min-width: 0;"><div class="fw-semibold text-truncate" style="max-width: 140px;" title="' . htmlspecialchars($log->user_name) . '">' . htmlspecialchars($log->user_name) . '</div><span class="badge rounded-pill ' . $roleClass . ' px-2 py-0" style="font-size: 10.5px;">' . $roleName . '</span></div></div>',
                'action' => '<span class="badge rounded-pill ' . $actionConfig['class'] . ' px-2 py-1" style="font-size: 11.5px;"><i class="' . $actionConfig['icon'] . ' me-1"></i>' . $actionConfig['label'] . '</span>',
                'description' => '<div class="text-break" style="font-size: 13px; color: #334155;">' . htmlspecialchars($log->description) . '</div>',
                'ip_agent' => '<div><div class="font-monospace text-dark small" style="font-size: 12px;"><i class="fas fa-network-wired text-muted me-1"></i>' . ($log->ip_address ?: '127.0.0.1') . '</div><div class="text-muted text-truncate" style="font-size: 11px; max-width: 150px;" title="' . htmlspecialchars($log->user_agent) . '">' . $deviceIcon . ' ' . htmlspecialchars($uaShort) . '</div></div>',
                'status' => $statusHtml,
            ];
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * [บล็อก: ล้างประวัติ Log ตามหมวดหมู่และช่วงเวลาที่แอดมินกำหนด]
     * • ทำงานก่อน: แอดมินกดเปิดโมดอล เลือกหมวดหมู่ที่จะลบ และเลือกระยะเวลา (เช่น เดือนนี้, ปีนี้, หรือกำหนดวันที่เอง)
     * • การทำงาน: ค้นหาและลบข้อมูลใน system_logs ตามเงื่อนไขที่กำหนด และบันทึก Log การล้างข้อมูลไว้เป็นหลักฐาน
     * • ส่งผลต่อ: รีไดเรกต์กลับหน้าเดิมพร้อมแจ้งเตือนผลสำเร็จ
     */
    public function clearOldLogs(Request $request)
    {
        $targetCategory = $request->input('target_category', 'all');
        $timeRange      = $request->input('time_range', 'older_90');
        $fromDate       = $request->input('from_date');
        $toDate         = $request->input('to_date');

        $query = DB::table('system_logs');

        // 1. กรองตามหมวดหมู่กิจกรรมที่จะลบ
        $categoryLabel = 'ทุกหมวดหมู่';
        if ($targetCategory === 'login') {
            $query->whereIn('action_type', ['login', 'logout', 'login_failed']);
            $categoryLabel = 'ประวัติการเข้าสู่ระบบ';
        } elseif ($targetCategory === 'mail') {
            $query->whereIn('action_type', ['mail_sent', 'password_reset']);
            $categoryLabel = 'ประวัติการส่งอีเมลและรีเซ็ตรหัสผ่าน';
        } elseif ($targetCategory === 'document') {
            $query->whereIn('action_type', [
                'document_submit', 'document_approve', 'document_revision', 'document_forward', 'document_import', 'document_reset',
                'project_publish', 'project_unpublish', 'project_reset', 'project_cancel',
            ]);
            $categoryLabel = 'ประวัติเอกสารและโครงงาน';
        } elseif ($targetCategory === 'security') {
            $query->whereIn('action_type', ['login_failed', 'password_reset', 'impersonate', 'role_switch', 'profile_update', 'account_manage', 'project_manage', 'system']);
            $categoryLabel = 'ประวัติความปลอดภัยและการจัดการระบบ';
        }

        // 2. กรองตามช่วงเวลาที่จะลบ
        $timeLabel = '';
        if ($timeRange === 'current_month') {
            $startOfMonth = now()->startOfMonth()->format('Y-m-d H:i:s');
            $endOfMonth   = now()->endOfMonth()->format('Y-m-d H:i:s');
            $query->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
            $timeLabel = 'เฉพาะข้อมูลเดือนนี้ (' . now()->locale('th')->translatedFormat('F Y') . ')';
        } elseif ($timeRange === 'current_year') {
            $startOfYear = now()->startOfYear()->format('Y-m-d H:i:s');
            $endOfYear   = now()->endOfYear()->format('Y-m-d H:i:s');
            $query->whereBetween('created_at', [$startOfYear, $endOfYear]);
            $timeLabel = 'เฉพาะข้อมูลปีนี้ (' . (now()->year + 543) . ')';
        } elseif ($timeRange === 'older_30') {
            $threshold = now()->subDays(30);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่า 30 วัน';
        } elseif ($timeRange === 'older_60') {
            $threshold = now()->subDays(60);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่า 60 วัน';
        } elseif ($timeRange === 'older_90') {
            $threshold = now()->subDays(90);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่า 90 วัน (3 เดือนขึ้นไป)';
        } elseif ($timeRange === 'older_180') {
            $threshold = now()->subDays(180);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่าครึ่งปี (180 วัน)';
        } elseif ($timeRange === 'older_365') {
            $threshold = now()->subDays(365);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่า 1 ปี';
        } elseif ($timeRange === 'custom' && !empty($fromDate) && !empty($toDate)) {
            $query->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
            $timeLabel = "ช่วงวันที่ {$fromDate} ถึง {$toDate}";
        } elseif ($timeRange === 'all') {
            $timeLabel = 'ข้อมูลทั้งหมดทุกช่วงเวลา';
        } else {
            $threshold = now()->subDays(90);
            $query->where('created_at', '<', $threshold);
            $timeLabel = 'ข้อมูลที่เก่ากว่า 90 วัน';
        }

        $deleted = $query->delete();

        // บันทึก Log การสั่งลบข้อมูลไว้เป็นหลักฐานความปลอดภัยเสมอ
        $adminName = session('name') ?? (session('username') ?? 'ผู้ดูแลระบบ');
        SystemLogmodel::record('system', "แอดมิน ({$adminName}) ล้างประวัติ Log [{$categoryLabel}] {$timeLabel} (ลบทั้งหมด {$deleted} รายการ)");

        return redirect()->back()
            ->with('result', 'true')
            ->with('message', "ล้างประวัติ Log [{$categoryLabel}] {$timeLabel} เรียบร้อยแล้ว (ลบทั้งหมด {$deleted} รายการ)");
    }
}

