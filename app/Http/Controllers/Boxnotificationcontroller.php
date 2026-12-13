<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Boxnotificationcontroller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 1: เมธอดดึงรายการแจ้งเตือนสำหรับผู้ใช้งานปัจจุบัน (Get Notifications)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เมื่อผู้ใช้เปิดหน้าเว็บใดๆ ที่มี Navbar หรือเปิดกล่องกระดิ่งแจ้งเตือน
    | • การทำงาน: ตรวจสอบ Role ของผู้ใช้ (student, teacher, officer, admin) 
    |             แล้วรวบรวมแจ้งเตือนจากตาราง notifications และดึงข้อมูลสดจากสถานะเล่มโครงงาน
    | • ส่งผลต่อ: ส่งข้อมูล JSON กลับไปยังกล่องแจ้งเตือน boxnotify.blade.php เพื่อเรนเดอร์
    */
    public function getNotifications(Request $request)
    {
        if (!session('logged_in')) {
            return response()->json(['success' => true, 'notifications' => []]);
        }

        $role      = session('role') ?? 'guest';
        $userId    = session('id');
        $studentId = session('student_id');
        $readIds   = session('read_notifications', []);
        if (!is_array($readIds)) $readIds = [];

        // ตัวช่วยแปลงเวลาภาษาไทย
        $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $formatTimeAgo = function ($dateTimeStr) use ($thaiMonths) {
            if (!$dateTimeStr) return 'เมื่อเร็วๆ นี้';
            $ts = strtotime($dateTimeStr);
            if (!$ts) return 'เมื่อเร็วๆ นี้';
            $diff = time() - $ts;
            if ($diff < 60) return 'เมื่อสักครู่นี้';
            if ($diff < 3600) return floor($diff / 60) . ' นาทีที่แล้ว';
            if ($diff < 86400) return floor($diff / 3600) . ' ชั่วโมงที่แล้ว';
            if ($diff < 172800) return 'เมื่อวานนี้ ' . date('H:i', $ts) . ' น.';
            
            $d = date('j', $ts);
            $m = $thaiMonths[(int)date('n', $ts)];
            $y = (int)date('Y', $ts) + 543;
            $hi = date('H:i', $ts);
            return "{$d} {$m} {$y} {$hi} น.";
        };

        $notifications = [];

        // 1. ดึงข้อมูลจากตาราง boxnotifications จริงในฐานข้อมูล
        $dbNotifs = DB::table('boxnotifications')
            ->leftJoin('projects', 'boxnotifications.project_id', '=', 'projects.id')
            ->where('boxnotifications.user_id', $userId)
            ->where('boxnotifications.user_role', $role)
            ->select(
                'boxnotifications.*',
                'projects.title_th as project_title_th',
                'projects.title_en as project_title_en'
            )
            ->orderBy('boxnotifications.id', 'desc')
            ->limit(30)
            ->get();

        // รวบรวม sender_id เพื่อดึงชื่อผู้ส่งแบบ Eager batch (ประหยัด Query)
        $adminSenderIds = [];
        $studentSenderIds = [];
        foreach ($dbNotifs as $dn) {
            if ($dn->sender_id) {
                if ($dn->sender_role === 'student') {
                    $studentSenderIds[] = $dn->sender_id;
                } else {
                    $adminSenderIds[] = $dn->sender_id;
                }
            }
        }

        $adminNames = !empty($adminSenderIds)
            ? DB::table('admins')->whereIn('id', array_unique($adminSenderIds))->pluck('name', 'id')->toArray()
            : [];
        $studentNames = !empty($studentSenderIds)
            ? DB::table('student')->whereIn('id', array_unique($studentSenderIds))->pluck('name', 'id')->toArray()
            : [];

        // ตัวสร้าง URL ปลายทางแบบไดนามิกตามบทบาทผู้ใช้
        $buildUrl = function ($pId, $uRole) {
            if (!$pId) return '#';
            return match($uRole) {
                'student' => url('/collabora/' . $pId),
                'teacher' => url('/teacher/collabora/' . $pId),
                'officer' => url('/officer/collabora/' . $pId),
                'admin'   => url('/pc-csmju/admin/collabora/' . $pId),
                default   => url('/collabora/' . $pId),
            };
        };

        $existingProjectEvents = [];
        foreach ($dbNotifs as $dn) {
            $isRead = ($dn->is_read || in_array((string)$dn->id, $readIds));
            if (!empty($dn->project_id) && !empty($dn->info_send)) {
                $existingProjectEvents[$dn->project_id . '_' . $dn->info_send] = true;
            }

            // คำนวณชื่อผู้ส่ง
            $senderName = null;
            if ($dn->sender_id) {
                if ($dn->sender_role === 'student') {
                    $senderName = $studentNames[$dn->sender_id] ?? 'นักศึกษา';
                } else {
                    $senderName = $adminNames[$dn->sender_id] ?? 'อาจารย์/เจ้าหน้าที่';
                }
            }

            $notifications[] = [
                'id'           => (string)$dn->id,
                'project_id'   => $dn->project_id,
                'type'         => $dn->info_send,
                'info_send'    => $dn->info_send,
                'title'        => null, // ให้ resolveContentByRole ใน boxnotify.blade.php แปลงไดนามิกตามบทบาท
                'message'      => null,
                'project_name' => $dn->project_title_th ?: ($dn->project_title_en ?: ('โครงงาน #' . $dn->project_id)),
                'url'          => $buildUrl($dn->project_id, $role),
                'sender_name'  => $senderName,
                'is_read'      => $isRead ? 1 : 0,
                'created_at'   => $dn->created_at,
                'time_ago'     => $formatTimeAgo($dn->created_at),
            ];
        }

        // 2. ดึงข้อมูลสดจากขั้นตอนของโครงงาน (Live Project Workflow Sync)
        // เพื่อให้โครงงานที่นักศึกษาส่งมาแล้ว ปรากฏขึ้นในกระดิ่งทันทีโดยไม่ต้องรอกดใหม่
        if ($role === 'teacher') {
            // [กรณีอาจารย์: ดึงโครงงานที่ท่านเป็นประธาน, กรรมการ หรือ ที่ปรึกษาพิเศษ]
            // • ก่อนหน้า: ตรวจสอบจากคอลัมน์ประธานและกรรมการ 1-2 เท่านั้น
            // • การทำงาน: รวม project_id จาก project_special_advisors เพื่อให้กระดิ่งซิงค์ข้อมูลสดครบทุกคน
            $specialProjectIds = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('project_special_advisors')) {
                $qSpec = DB::table('project_special_advisors')->where('admin_id', $userId);
                $teacherName = session('name');
                if (!empty($teacherName)) {
                    $qSpec->orWhere('name', $teacherName);
                }
                $specialProjectIds = $qSpec->pluck('project_id')->toArray();
            }

            $projects = DB::table('projects')
                ->join('documents', 'projects.id', '=', 'documents.project_id')
                ->where(function ($q) use ($userId, $specialProjectIds) {
                    $q->where('projects.advisor_president_id', $userId)
                      ->orWhere('projects.advisor_committee_1_id', $userId)
                      ->orWhere('projects.advisor_committee_2_id', $userId);
                    if (!empty($specialProjectIds)) {
                        $q->orWhereIn('projects.id', $specialProjectIds);
                    }
                })
                ->select(
                    'projects.id',
                    'projects.title_th',
                    'projects.status_project',
                    'documents.status as doc_status',
                    'documents.teacher_approvals',
                    'documents.revision_requests',
                    'documents.submitted_at',
                    'documents.updated_at'
                )
                ->orderBy('documents.updated_at', 'desc')
                ->get();

            foreach ($projects as $p) {
                $rawApprovals = !empty($p->teacher_approvals) ? json_decode($p->teacher_approvals, true) : [];
                $rawRevisions = !empty($p->revision_requests) ? json_decode($p->revision_requests, true) : [];
                $timeSource = $p->submitted_at ?: $p->updated_at;

                if ($p->doc_status === 'submitted') {
                    $hasApproved = isset($rawApprovals[(string)$userId]);
                    // หากอาจารย์ท่านนี้กดอนุมัติไปแล้ว ไม่ต้องขึ้นแจ้งเตือนในกระดิ่งของตนเอง (เปลี่ยนไปใช้ Notify Toast แทน)
                    if ($hasApproved) {
                        continue;
                    }

                    if (isset($existingProjectEvents[$p->id . '_submission'])) {
                        continue; // ข้ามหากมีรายการในฐานข้อมูลอยู่แล้ว (ป้องกันแสดงซ้ำ)
                    }
                    $notifId = 'live_tch_sub_' . $p->id . '_' . strtotime($timeSource);
                    $notifications[] = [
                        'id'           => $notifId,
                        'project_id'   => $p->id,
                        'type'         => 'submission',
                        'title'        => 'มีเล่มโครงงานส่งมาให้ตรวจ',
                        'message'      => $p->title_th,
                        'project_name' => $p->title_th,
                        'url'          => url('/teacher/collabora/' . $p->id),
                        'sender_name'  => 'นักศึกษาผู้จัดทำ',
                        'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                        'created_at'   => $timeSource,
                        'time_ago'     => $formatTimeAgo($timeSource),
                    ];
                } elseif ($p->doc_status === 'forwarded_to_officer') {
                    // เอกสารถูกส่งต่อให้เจ้าหน้าที่แล้ว อาจารย์ไม่ต้องมีงานค้างตรวจในกระดิ่ง
                    continue;
                } elseif ($p->doc_status === 'draft' && is_array($rawRevisions)) {
                    // เล่มอยู่ในสถานะส่งกลับไปแก้ไข นักศึกษาเป็นผู้รับแจ้งเตือน อาจารย์ไม่ต้องขึ้นแจ้งเตือนตัวเอง
                    continue;
                } elseif ($p->status_project === 'success') {
                    if (isset($existingProjectEvents[$p->id . '_passed_100'])) {
                        continue;
                    }
                    $notifId = 'live_tch_pass_' . $p->id;
                    $notifications[] = [
                        'id'           => $notifId,
                        'project_id'   => $p->id,
                        'type'         => 'passed_100',
                        'title'        => 'โครงงานผ่านสมบูรณ์ 100% แล้ว',
                        'message'      => $p->title_th,
                        'project_name' => $p->title_th,
                        'url'          => url('/teacher/collabora/' . $p->id),
                        'sender_name'  => 'เจ้าหน้าที่ภาควิชา',
                        'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                        'created_at'   => $p->updated_at,
                        'time_ago'     => $formatTimeAgo($p->updated_at),
                    ];
                }
            }
        } elseif ($role === 'officer') {
            // [กรณีเจ้าหน้าที่: ดึงโครงงานที่ส่งต่อมาถึงเจ้าหน้าที่ หรือผ่านสมบูรณ์ 100%]
            $projects = DB::table('projects')
                ->join('documents', 'projects.id', '=', 'documents.project_id')
                ->where('documents.status', 'forwarded_to_officer')
                ->select('projects.id', 'projects.title_th', 'projects.status_project', 'documents.status as doc_status', 'documents.updated_at')
                ->orderBy('documents.updated_at', 'desc')
                ->limit(20)
                ->get();

            foreach ($projects as $p) {
                if ($p->doc_status === 'forwarded_to_officer') {
                    if (isset($existingProjectEvents[$p->id . '_forwarded'])) {
                        continue;
                    }
                    $notifId = 'live_off_fwd_' . $p->id . '_' . strtotime($p->updated_at);
                    $notifications[] = [
                        'id'           => $notifId,
                        'project_id'   => $p->id,
                        'type'         => 'forwarded',
                        'title'        => 'มีเล่มโครงงานใหม่ส่งต่อมาให้ท่านตรวจรับ!',
                        'message'      => $p->title_th,
                        'project_name' => $p->title_th,
                        'url'          => url('/officer/collabora/' . $p->id),
                        'sender_name'  => 'คณะกรรมการอาจารย์',
                        'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                        'created_at'   => $p->updated_at,
                        'time_ago'     => $formatTimeAgo($p->updated_at),
                    ];
                }
            }
        } elseif ($role === 'student') {
            // [กรณีนักศึกษา: ดึงโครงงานที่นักศึกษาคนนี้เป็นสมาชิก]
            $actualStudentId = $studentId;
            if (!$actualStudentId && $userId) {
                $stObj = DB::table('student')->where('id', $userId)->first();
                $actualStudentId = $stObj->student_id ?? null;
            }

            if ($actualStudentId) {
                $myProjectIds = DB::table('project_members')
                    ->where('student_id', $actualStudentId)
                    ->pluck('project_id');

                $projects = DB::table('projects')
                    ->join('documents', 'projects.id', '=', 'documents.project_id')
                    ->whereIn('projects.id', $myProjectIds)
                    ->select(
                        'projects.id',
                        'projects.title_th',
                        'projects.status_project',
                        'documents.status as doc_status',
                        'documents.revision_requests',
                        'documents.submitted_at',
                        'documents.updated_at'
                    )
                    ->get();

                foreach ($projects as $p) {
                    $rawRevisions = !empty($p->revision_requests) ? json_decode($p->revision_requests, true) : [];
                    $timeSource = $p->submitted_at ?: $p->updated_at;

                    if ($p->doc_status === 'draft' && is_array($rawRevisions)) {
                        $hasActiveRev = false;
                        $revSender = '';
                        foreach ($rawRevisions as $rItem) {
                            if (is_array($rItem) && empty($rItem['resolved'])) {
                                $hasActiveRev = true;
                                $revSender = $rItem['user_name'] ?? 'อาจารย์';
                                break;
                            }
                        }
                        if ($hasActiveRev) {
                            if (isset($existingProjectEvents[$p->id . '_revision'])) {
                                continue;
                            }
                            $notifId = 'live_std_rev_' . $p->id . '_' . strtotime($p->updated_at);
                            $notifications[] = [
                                'id'           => $notifId,
                                'project_id'   => $p->id,
                                'type'         => 'revision',
                                'title'        => 'อาจารย์ส่งเล่มกลับมาให้คุณแก้ไข',
                                'message'      => $p->title_th,
                                'project_name' => $p->title_th,
                                'url'          => url('/collabora/' . $p->id),
                                'sender_name'  => $revSender,
                                'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                                'created_at'   => $p->updated_at,
                                'time_ago'     => $formatTimeAgo($p->updated_at),
                            ];
                        }
                    } elseif ($p->doc_status === 'submitted') {
                        // [บล็อกแจ้งเตือนนักศึกษา: โครงงานได้ทำการส่งตรวจเล่มเรียบร้อยแล้ว]
                        if (isset($existingProjectEvents[$p->id . '_submission'])) {
                            continue;
                        }
                        $notifId = 'live_std_sub_' . $p->id . '_' . strtotime($timeSource);
                        $notifications[] = [
                            'id'           => $notifId,
                            'project_id'   => $p->id,
                            'type'         => 'submission',
                            'title'        => 'คุณได้ส่งเล่มโครงงานเพื่อรอตรวจแล้ว',
                            'message'      => $p->title_th,
                            'project_name' => $p->title_th,
                            'url'          => url('/collabora/' . $p->id),
                            'sender_name'  => 'ระบบโครงงาน',
                            'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                            'created_at'   => $timeSource,
                            'time_ago'     => $formatTimeAgo($timeSource),
                        ];
                    } elseif ($p->doc_status === 'forwarded_to_officer') {
                        if (isset($existingProjectEvents[$p->id . '_forwarded'])) {
                            continue;
                        }
                        $notifId = 'live_std_fwd_' . $p->id . '_' . strtotime($p->updated_at);
                        $notifications[] = [
                            'id'           => $notifId,
                            'project_id'   => $p->id,
                            'type'         => 'forwarded',
                            'title'        => 'อาจารย์อนุมัติครบแล้ว ส่งต่อให้เจ้าหน้าที่ตรวจรับ',
                            'message'      => $p->title_th,
                            'project_name' => $p->title_th,
                            'url'          => url('/collabora/' . $p->id),
                            'sender_name'  => 'คณะกรรมการอาจารย์',
                            'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                            'created_at'   => $p->updated_at,
                            'time_ago'     => $formatTimeAgo($p->updated_at),
                        ];
                    } elseif ($p->status_project === 'success') {
                        if (isset($existingProjectEvents[$p->id . '_passed_100'])) {
                            continue;
                        }
                        $notifId = 'live_std_pass_' . $p->id;
                        $notifications[] = [
                            'id'           => $notifId,
                            'project_id'   => $p->id,
                            'type'         => 'passed_100',
                            'title'        => 'ยินดีด้วย! โครงงานผ่านสมบูรณ์ 100% แล้ว',
                            'message'      => $p->title_th,
                            'project_name' => $p->title_th,
                            'url'          => url('/collabora/' . $p->id),
                            'sender_name'  => 'เจ้าหน้าที่ภาควิชา',
                            'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                            'created_at'   => $p->updated_at,
                            'time_ago'     => $formatTimeAgo($p->updated_at),
                        ];
                    }
                }
            }
        } elseif ($role === 'admin') {
            // [กรณีแอดมิน: เห็นความเคลื่อนไหวสำคัญของระบบ]
            $projects = DB::table('projects')
                ->join('documents', 'projects.id', '=', 'documents.project_id')
                ->whereIn('documents.status', ['submitted', 'forwarded_to_officer'])
                ->orWhere('projects.status_project', 'success')
                ->select('projects.id', 'projects.title_th', 'projects.status_project', 'documents.status as doc_status', 'documents.updated_at')
                ->orderBy('documents.updated_at', 'desc')
                ->limit(20)
                ->get();

            foreach ($projects as $p) {
                $notifId = 'live_adm_' . $p->id . '_' . $p->doc_status;
                $notifications[] = [
                    'id'           => $notifId,
                    'type'         => $p->doc_status === 'forwarded_to_officer' ? 'forwarded' : ($p->doc_status === 'submitted' ? 'submission' : 'passed_100'),
                    'title'        => 'สถานะเล่มโครงงาน: ' . $p->doc_status,
                    'message'      => $p->title_th,
                    'project_name' => $p->title_th,
                    'url'          => url('/pc-csmju/admin/projects/collabora/' . $p->id),
                    'sender_name'  => 'ระบบ',
                    'is_read'      => in_array($notifId, $readIds) ? 1 : 0,
                    'created_at'   => $p->updated_at,
                    'time_ago'     => $formatTimeAgo($p->updated_at),
                ];
            }
        }

        // [บล็อก: ป้องกันเฉพาะ ID ซ้ำซ้อน โดยยังคงเก็บประวัติแจ้งเตือนเก่าและใหม่แยกกันทุกครั้ง]
        // • ก่อนหน้า: รวมรายการจากตาราง boxnotifications และ Live Sync
        // • ทำงาน: ตรวจสอบซ้ำด้วย $n['id'] เท่านั้น (ไม่ยุบรวมตาม project_id + type) เพื่อให้อันเก่าไม่หายเมื่อมีแจ้งเตือนใหม่
        // • ถัดไป: ส่งรายการทั้งหมดกลับไปแสดงที่กล่องแจ้งเตือน
        $uniqueNotifications = [];
        $seenKeys = [];
        foreach ($notifications as $n) {
            $dedupKey = (string)($n['id'] ?? uniqid('notif_', true));
            if (!isset($seenKeys[$dedupKey])) {
                $seenKeys[$dedupKey] = true;
                $uniqueNotifications[] = $n;
            }
        }
        $notifications = $uniqueNotifications;

        return response()->json([
            'success'       => true,
            'role'          => $role,
            'notifications' => $notifications,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 2: เมธอดมาร์กว่าอ่านแล้วรายอัน (Mark As Read)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เมื่อผู้ใช้คลิกเลือกแจ้งเตือนอันใดอันหนึ่ง
    | • การทำงาน: อัปเดต is_read = 1 และ read_at = now() ในตาราง boxnotifications
    | • ส่งผลต่อ: จุดสีแดงจะหายไป และบันทึกเวลาเปิดอ่านเป็นหลักฐาน
    */
    public function markAsRead(Request $request)
    {
        $id = (string)$request->input('id');
        if ($id) {
            $readIds = session('read_notifications', []);
            if (!in_array($id, $readIds)) {
                $readIds[] = $id;
                session(['read_notifications' => $readIds]);
            }
            if (is_numeric($id)) {
                DB::table('boxnotifications')
                    ->where('id', (int)$id)
                    ->where('user_id', session('id'))
                    ->update([
                        'is_read' => 1,
                        'read_at' => now(),
                    ]);
            }
        }

        return response()->json(['success' => true]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 3: เมธอดมาร์กว่าอ่านแล้วทั้งหมด (Mark All As Read)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: เมื่อผู้ใช้คลิกปุ่ม "อ่านทั้งหมด"
    | • การทำงาน: อัปเดต is_read = 1 และ read_at = now() ในตาราง boxnotifications สำหรับ user ปัจจุบัน
    | • ส่งผลต่อ: ล้างจุดแดงและตัวเลขแจ้งเตือนทั้งหมดของผู้ใช้นี้
    */
    public function markAllAsRead(Request $request)
    {
        $role   = session('role');
        $userId = session('id');

        if ($userId && $role) {
            DB::table('boxnotifications')
                ->where('user_id', $userId)
                ->where('user_role', $role)
                ->update([
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
        }

        // มาร์ก id ทั้งหมดที่ดึงมาลง Session
        $allIds = $request->input('ids', []);
        $readIds = session('read_notifications', []);
        if (is_array($allIds)) {
            $readIds = array_unique(array_merge($readIds, array_map('strval', $allIds)));
            session(['read_notifications' => $readIds]);
        }

        return response()->json(['success' => true]);
    }

    /*
    |--------------------------------------------------------------------------
    | ก้อนที่ 4: ฟังก์ชันส่วนกลางสำหรับส่งแจ้งเตือนจากที่ไหนก็ได้ (Static Helper)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ถูกเรียกเมื่อมี Action ต่างๆ เช่น นักศึกษาส่งตรวจ, อาจารย์อนุมัติ/สั่งแก้, หรือเจ้าหน้าที่ส่งต่อ
    | • การทำงาน: บันทึกลงตาราง boxnotifications ตามโครงสร้าง Zero-Redundancy (Event-Driven)
    |             หากผู้รับเป็น Role กว้างๆ (user_id เป็น null) จะกระจายหาผู้ใช้ทุกคนใน Role นั้น
    | • ส่งผลต่อ: รายการใหม่จะไปปรากฏที่กระดิ่งของผู้รับทันที
    */
    public static function send($userId, $userRole, $projectId, $infoSend, $title = null, $message = null, $url = null, $senderName = null, $senderId = null, $senderRole = null)
    {
        // 1. ระบุตัวผู้ส่ง (Sender)
        $sId = $senderId ?: session('id');
        $sRole = $senderRole ?: (session('role') ?: null);

        // 2. ถ้าไม่ได้ระบุ user_id (เช่น ส่งหาเจ้าหน้าที่ทุกคน หรือ แอดมินทุกคน)
        //    ให้กระจายสร้างแถวแจ้งเตือนตาม user_id ของบุคคลใน Role นั้น เพื่อให้ตรงตาม Schema (user_id NOT NULL)
        //    และทำให้การนับสถานะ "อ่านแล้ว" แยกรายบุคคลได้อย่างถูกต้อง
        $targetUserIds = [];
        if (!empty($userId)) {
            $targetUserIds[] = $userId;
        } else {
            if (in_array($userRole, ['officer', 'admin', 'teacher'])) {
                $targetUserIds = DB::table('admins')
                    ->where('role', $userRole)
                    ->pluck('id')
                    ->toArray();
            }
        }

        if (empty($targetUserIds)) {
            return false;
        }

        $now = now();
        $lastId = null;

        foreach ($targetUserIds as $tId) {
            $lastId = DB::table('boxnotifications')->insertGetId([
                'user_id'     => $tId,
                'user_role'   => $userRole,
                'project_id'  => $projectId,
                'info_send'   => $infoSend,
                'sender_id'   => $sId,
                'sender_role' => $sRole,
                'is_read'     => 0,
                'read_at'     => null,
                'created_at'  => $now,
            ]);
        }

        return $lastId;
    }
}

// สร้าง Class Alias เพื่อรองรับการเรียกในชื่อ Notificationcontroller เดิมไม่ให้ระบบพัง
if (!class_exists('App\Http\Controllers\Notificationcontroller', false)) {
    class_alias(Boxnotificationcontroller::class, 'App\Http\Controllers\Notificationcontroller');
}

