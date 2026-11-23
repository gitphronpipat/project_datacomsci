-- ==============================================================================
-- ตาราง: project_members (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_project_members_table.sql
-- คำอธิบาย: เก็บการจับคู่สมาชิกนักศึกษากับโครงงาน
-- ลำดับการรัน: ระดับที่ 3 (ต้องรัน projects และ student ให้เสร็จก่อน)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง project_members]
CREATE TABLE IF NOT EXISTS project_members (
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    student_id VARCHAR(15) NOT NULL REFERENCES student(student_id) ON DELETE CASCADE,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, student_id)
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการค้นหา]
-- เนื่องจาก Primary Key (project_id, student_id) จะช่วยค้นหาด้วย project_id นำหน้าอยู่แล้ว
-- ดัชนีนี้จำเป็นอย่างยิ่งสำหรับค้นหาด้วย student_id โดยตรง (เช่น นักศึกษา Login แล้วหารหัสโครงงานของตนเอง)
CREATE INDEX IF NOT EXISTS idx_project_members_student ON project_members (student_id);
