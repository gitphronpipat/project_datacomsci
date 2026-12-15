-- ==============================================================================
-- ตาราง: projects (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_projects_table.sql
-- คำอธิบาย: เก็บข้อมูลโครงงานพิเศษ และสหกิจศึกษา
-- ลำดับการรัน: ระดับที่ 2 (ต้องรัน admins ก่อน เพราะมี Foreign Key เชื่อมไปยัง admins)
-- ตารางที่ทำงานต่อ: project_members, documents, project_special_advisors, boxnotifications
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง projects]
CREATE TABLE IF NOT EXISTS projects (
    id SERIAL PRIMARY KEY,
    type VARCHAR(20) NOT NULL DEFAULT 'project',
    title_th TEXT DEFAULT NULL,
    title_en TEXT DEFAULT NULL,
    project_year INT NOT NULL,
    advisor_president_id BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    advisor_committee_1_id BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    advisor_committee_2_id BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    advisor_special BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    status_project VARCHAR(50) DEFAULT 'wait',
    company_name VARCHAR(255) DEFAULT NULL,
    remark TEXT DEFAULT NULL,
    former_members TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- [บล็อกที่ 2: ดัชนี (Indexes) เพิ่มความเร็วในการกรองและดึงข้อมูลรายงาน]
-- เร่งความเร็วการกรองตามปีการศึกษา (ใช้ในหน้าคลังโครงงาน Archive)
CREATE INDEX IF NOT EXISTS idx_projects_year ON projects (project_year);
-- เร่งความเร็วการกรองตามสถานะโครงงาน (เช่น wait, approve, finish)
CREATE INDEX IF NOT EXISTS idx_projects_status ON projects (status_project);
-- เร่งความเร็วการแยกประเภทโครงงาน ('project' หรือ 'coop')
CREATE INDEX IF NOT EXISTS idx_projects_type ON projects (type);

-- [บล็อกที่ 3: ดัชนีสำหรับ Foreign Key (PostgreSQL ไม่สร้าง Index ให้ FK อัตโนมัติ)]
-- เร่งความเร็วตอนอาจารย์เปิดดูโครงงานที่ตนเองเป็นประธานที่ปรึกษา
CREATE INDEX IF NOT EXISTS idx_projects_advisor_president ON projects (advisor_president_id);
-- เร่งความเร็วตอนอาจารย์เปิดดูโครงงานที่ตนเองเป็นกรรมการ 1
CREATE INDEX IF NOT EXISTS idx_projects_advisor_comm1 ON projects (advisor_committee_1_id);
-- เร่งความเร็วตอนอาจารย์เปิดดูโครงงานที่ตนเองเป็นกรรมการ 2
CREATE INDEX IF NOT EXISTS idx_projects_advisor_comm2 ON projects (advisor_committee_2_id);
-- เร่งความเร็วการเชื่อมโยงที่ปรึกษาพิเศษ
CREATE INDEX IF NOT EXISTS idx_projects_advisor_special ON projects (advisor_special);
