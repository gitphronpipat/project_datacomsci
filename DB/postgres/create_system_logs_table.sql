-- ==============================================================================
-- ตาราง: system_logs (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_system_logs_table.sql
-- คำอธิบาย: บันทึกประวัติ Log การใช้งานและกิจกรรมต่างๆ ภายในระบบ
-- ลำดับการรัน: อิสระ (รันตอนไหนก็ได้ ไม่มี Foreign Key ผูกมัด)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง system_logs]
CREATE TABLE IF NOT EXISTS system_logs (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT DEFAULT NULL,
    user_role VARCHAR(20) DEFAULT NULL,
    user_name VARCHAR(150) DEFAULT NULL,
    action_type VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เร่งความเร็วการสืบค้นประวัติระบบ]
-- ค้นหา Log ตามผู้ใช้งาน (WHERE user_id = ? AND user_role = ?)
CREATE INDEX IF NOT EXISTS idx_syslogs_user ON system_logs (user_id, user_role);
-- ค้นหาหรือกรองตามประเภทการกระทำ (เช่น login, update, delete)
CREATE INDEX IF NOT EXISTS idx_syslogs_action ON system_logs (action_type);
-- กรองตามสถานะการทำงาน (success หรือ error)
CREATE INDEX IF NOT EXISTS idx_syslogs_status ON system_logs (status);
-- เรียงลำดับประวัติตามเวลาจากใหม่ไปเก่า (ORDER BY created_at DESC)
CREATE INDEX IF NOT EXISTS idx_syslogs_created ON system_logs (created_at DESC);
