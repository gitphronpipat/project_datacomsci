<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;

/**
 * ==============================================================================
 * Model: SystemLogmodel (จัดการระบบบันทึกประวัติการใช้งานและกิจกรรม)
 * ==============================================================================
 */
class SystemLogmodel extends Model
{
    protected $table = 'system_logs';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_role',
        'user_name',
        'action_type',
        'description',
        'ip_address',
        'user_agent',
        'status',
        'created_at',
    ];

    /**
     * [บล็อก: เมธอดส่วนกลางสำหรับบันทึก Log ลงฐานข้อมูล]
     * • ทำงานก่อน: เมื่อเกิดกิจกรรมสำคัญ เช่น ล็อกอิน, ส่งเมล, เปลี่ยนรหัส, ส่งเอกสาร
     * • การทำงาน: ดึงข้อมูล IP, User-Agent, และ Session ของผู้ใช้อัตโนมัติ พร้อมตรวจสร้างตารางหากยังไม่มี
     * • ส่งผลต่อ: บันทึกข้อมูลลงตาราง system_logs เพื่อให้แอดมินตรวจสอบย้อนหลังได้ในหน้า page_log_info
     */
    public static function record($actionType, $description, $userId = null, $userRole = null, $userName = null, $status = 'success')
    {
        try {
            // สร้างตาราง system_logs อัตโนมัติหากยังไม่มีในฐานข้อมูล
            if (!Schema::hasTable('system_logs')) {
                Schema::create('system_logs', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->string('user_role', 20)->nullable();
                    $table->string('user_name', 150)->nullable();
                    $table->string('action_type', 30);
                    $table->text('description');
                    $table->string('ip_address', 45)->nullable();
                    $table->text('user_agent')->nullable();
                    $table->string('status', 20)->default('success');
                    $table->timestamp('created_at')->useCurrent();
                    $table->index(['user_id', 'user_role']);
                    $table->index('action_type');
                    $table->index('status');
                    $table->index('created_at');
                });
            }

            $req = request();
            $resolvedUserId   = ($userId !== null) ? $userId : session('id');
            $resolvedUserRole = ($userRole !== null) ? $userRole : (session('role') ?? 'guest');
            $resolvedUserName = ($userName !== null) ? $userName : (session('name') ?? (session('username') ?? 'ผู้เยี่ยมชม'));

            return DB::table('system_logs')->insertGetId([
                'user_id'     => $resolvedUserId,
                'user_role'   => $resolvedUserRole,
                'user_name'   => $resolvedUserName,
                'action_type' => $actionType,
                'description' => $description,
                'ip_address'  => $req ? $req->ip() : null,
                'user_agent'  => $req ? substr((string)$req->userAgent(), 0, 500) : null,
                'status'      => $status,
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('SystemLogmodel record failed: ' . $e->getMessage());
            return null;
        }
    }
}

