-- ==============================================================================
-- ตาราง: document_versions (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_document_versions_table.sql
-- คำอธิบาย: เก็บประวัติเวอร์ชันของไฟล์เอกสารโครงงาน
-- ลำดับการรัน: ระดับที่ 4 (ต้องรัน documents และ projects ก่อน)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง document_versions]
CREATE TABLE IF NOT EXISTS document_versions (
    id SERIAL PRIMARY KEY,
    document_id INT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    version_number INT NOT NULL DEFAULT 1,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT DEFAULT NULL,
    teacher_reviews JSONB DEFAULT NULL,
    submitted_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_doc_version UNIQUE (document_id, version_number)
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เร่งความเร็วการดึงประวัติไฟล์ทุกเวอร์ชันของโครงงาน (WHERE project_id = ? ORDER BY version_number DESC)
CREATE INDEX IF NOT EXISTS idx_doc_versions_project ON document_versions (project_id);
