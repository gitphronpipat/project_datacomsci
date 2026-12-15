-- ==============================================================================
-- ตาราง: documents (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_documents_table.sql
-- คำอธิบาย: เก็บข้อมูลเอกสารโครงงานหลักและสถานะการอนุมัติ (ใช้ JSONB สำหรับจัดเก็บ metadata)
-- ลำดับการรัน: ระดับที่ 3 (ต้องรัน projects ก่อน)
-- ตารางที่ทำงานต่อ: document_versions
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง documents]
CREATE TABLE IF NOT EXISTS documents (
    id SERIAL PRIMARY KEY,
    project_id INT NOT NULL UNIQUE REFERENCES projects(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    current_version INT NOT NULL DEFAULT 1,
    status VARCHAR(50) NOT NULL DEFAULT 'draft',
    comments JSONB DEFAULT NULL,
    version_history JSONB DEFAULT NULL,
    submission_approvals JSONB DEFAULT NULL,
    teacher_approvals JSONB DEFAULT NULL,
    revision_requests JSONB DEFAULT NULL,
    submitted_at TIMESTAMP DEFAULT NULL,
    wopi_epoch INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เร่งความเร็วการกรองเอกสารตามสถานะการส่งตรวจ (เช่น draft, submitted, approved)
CREATE INDEX IF NOT EXISTS idx_documents_status ON documents (status);
