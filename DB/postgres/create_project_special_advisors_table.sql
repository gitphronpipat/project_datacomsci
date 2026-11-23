-- ==============================================================================
-- ตาราง: project_special_advisors (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_project_special_advisors_table.sql
-- คำอธิบาย: เก็บรายชื่ออาจารย์ที่ปรึกษาพิเศษสำหรับแต่ละโครงงาน
-- ลำดับการรัน: ระดับที่ 4 (ต้องรัน projects และ admins ก่อน)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง project_special_advisors]
CREATE TABLE IF NOT EXISTS project_special_advisors (
    id SERIAL PRIMARY KEY,
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    admin_id BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนีสำหรับ Foreign Key]
-- เร่งความเร็วการค้นหาที่ปรึกษาพิเศษของแต่ละโครงงาน (WHERE project_id = ?)
CREATE INDEX IF NOT EXISTS idx_special_advisors_project ON project_special_advisors (project_id);
-- เร่งความเร็วการค้นหาโครงงานที่อาจารย์คนนี้เป็นที่ปรึกษาพิเศษ (WHERE admin_id = ?)
CREATE INDEX IF NOT EXISTS idx_special_advisors_admin ON project_special_advisors (admin_id);
