<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Model;

class TemplateVersionModel extends Model
{
    /**
     * ผูก Model นี้เข้ากับตาราง template_versions ในฐานข้อมูล PostgreSQL
     */
    protected $table = 'template_versions';

    /**
     * ฟิลด์ที่อนุญาตให้บันทึกข้อมูล
     */
    protected $fillable = [
        'version',
        'file_name',
        'file_size',
        'edited_by',
        'note',
        'is_active',
        'created_at',
        'updated_at',
    ];

    /**
     * แปลงชนิดข้อมูลอัตโนมัติ (Type Casting)
     */
    protected $casts = [
        'is_active'  => 'boolean',
        'file_size'  => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
