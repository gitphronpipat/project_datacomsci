-- ==============================================================================
-- ตาราง: admins (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_admins_table.sql
-- คำอธิบาย: เก็บข้อมูลผู้ดูแลระบบ, อาจารย์ที่ปรึกษา, และเจ้าหน้าที่
-- ลำดับการรัน: รันเป็นกลุ่มแรก (ระดับที่ 1) ไม่ต้องรอตารางอื่น
-- ตารางที่ทำงานต่อ: projects, project_special_advisors
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง admins]
CREATE TABLE IF NOT EXISTS admins (
    id BIGSERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    real_pass VARCHAR(255) DEFAULT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'officer',
    officer_duty VARCHAR(20) DEFAULT 'none',
    is_admin BOOLEAN NOT NULL DEFAULT FALSE,
    status VARCHAR(5) NOT NULL DEFAULT '1',
    name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    last_login_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เร่งความเร็วการค้นหาตามบทบาท เช่น WHERE role = 'teacher' (ดึงอาจารย์ที่ปรึกษา)
CREATE INDEX IF NOT EXISTS idx_admins_role ON admins (role);
-- เร่งความเร็วการค้นหาตามหน้าที่เจ้าหน้าที่ WHERE officer_duty = 'project' หรือ 'coop'
CREATE INDEX IF NOT EXISTS idx_admins_officer_duty ON admins (officer_duty);
-- เร่งความเร็วการตรวจสอบสถานะบัญชีที่เปิดใช้งาน WHERE status = '1'
CREATE INDEX IF NOT EXISTS idx_admins_status ON admins (status);
