-- ==============================================================================
-- ตาราง: template_versions (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_template_versions_table.sql
-- คำอธิบาย: เก็บประวัติเวอร์ชันแม่แบบเอกสาร Word ส่วนกลางของสาขาวิชา (Master Template)
-- ลำดับการรัน: รันอิสระ (ไม่มี Foreign Key ผูกกับตารางอื่น)
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง template_versions]
CREATE TABLE IF NOT EXISTS template_versions (
    id SERIAL PRIMARY KEY,
    version VARCHAR(20) NOT NULL UNIQUE,
    file_name VARCHAR(255) NOT NULL,
    file_size BIGINT DEFAULT NULL,
    edited_by VARCHAR(100) DEFAULT NULL,
    note TEXT DEFAULT NULL,
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เร่งความเร็วการค้นหาเวอร์ชันที่เปิดใช้งานอยู่ WHERE is_active = true
CREATE INDEX IF NOT EXISTS idx_template_versions_is_active ON template_versions (is_active);
-- เร่งความเร็วการค้นหาตามเลขเวอร์ชัน WHERE version = '3'
CREATE INDEX IF NOT EXISTS idx_template_versions_version ON template_versions (version);
