-- ==============================================================================
-- ตาราง: student (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_students_table.sql
-- คำอธิบาย: เก็บข้อมูลนักศึกษา
-- ลำดับการรัน: รันเป็นกลุ่มแรก (ระดับที่ 1) ไม่ต้องรอตารางอื่น
-- ตารางที่ทำงานต่อ: project_members
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง student]
CREATE TABLE IF NOT EXISTS student (
    id SERIAL PRIMARY KEY,
    student_id VARCHAR(15) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    real_pass VARCHAR(255) DEFAULT NULL,
    status SMALLINT NOT NULL DEFAULT 1,
    status_student VARCHAR(20) NOT NULL DEFAULT 'doing',
    name VARCHAR(255) NOT NULL,
    nickname VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    notify_login_mail SMALLINT NOT NULL DEFAULT 1,
    phone VARCHAR(20) DEFAULT NULL,
    remark TEXT DEFAULT NULL,
    profile_picture VARCHAR(500) DEFAULT NULL,
    last_login_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เร่งความเร็วการค้นหาด้วยอีเมล (ใช้ตอนขอรีเซ็ตรหัสผ่าน และส่งเมลแจ้งเตือน)
CREATE INDEX IF NOT EXISTS idx_student_email ON student (email);
-- เร่งความเร็วการกรองนักศึกษาที่ยังใช้งานอยู่ WHERE status = 1
CREATE INDEX IF NOT EXISTS idx_student_status ON student (status);
-- เร่งความเร็วการกรองสถานะการทำโครงงาน เช่น WHERE status_student = 'doing'
CREATE INDEX IF NOT EXISTS idx_student_status_student ON student (status_student);
