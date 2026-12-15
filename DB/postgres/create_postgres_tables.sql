-- ==============================================================================
-- โครงสร้างฐานข้อมูลสำหรับ PostgreSQL 16 (Database: pc_csmjudb)
-- ที่ตั้งไฟล์: DB/postgres/create_postgres_tables.sql
-- คำอธิบาย: สคริปต์สร้างตารางทั้งหมดและดัชนี (Indexes) ของระบบฐานข้อมูลโครงงาน
--           รองรับชนิดข้อมูล JSONB ประสิทธิภาพสูง และคีย์อ้างอิงความสัมพันธ์สมบูรณ์
-- ==============================================================================

-- [1. ตาราง: admins - ผู้ดูแลระบบ, อาจารย์, เจ้าหน้าที่]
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
    remember_token VARCHAR(100) DEFAULT NULL,
    last_login_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_admins_role ON admins (role);
CREATE INDEX IF NOT EXISTS idx_admins_status ON admins (status);

-- [2. ตาราง: student - นักศึกษา]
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
CREATE INDEX IF NOT EXISTS idx_student_email ON student (email);
CREATE INDEX IF NOT EXISTS idx_student_status ON student (status);
CREATE INDEX IF NOT EXISTS idx_student_status_student ON student (status_student);

-- [3. ตาราง: projects - โครงงานทั่วไป และ สหกิจศึกษา]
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
CREATE INDEX IF NOT EXISTS idx_projects_year ON projects (project_year);
CREATE INDEX IF NOT EXISTS idx_projects_status ON projects (status_project);
CREATE INDEX IF NOT EXISTS idx_projects_type ON projects (type);
CREATE INDEX IF NOT EXISTS idx_projects_advisor_president ON projects (advisor_president_id);
CREATE INDEX IF NOT EXISTS idx_projects_advisor_comm1 ON projects (advisor_committee_1_id);
CREATE INDEX IF NOT EXISTS idx_projects_advisor_comm2 ON projects (advisor_committee_2_id);
CREATE INDEX IF NOT EXISTS idx_projects_advisor_special ON projects (advisor_special);

-- [4. ตาราง: project_members - สมาชิกนักศึกษาในแต่ละโครงงาน]
CREATE TABLE IF NOT EXISTS project_members (
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    student_id VARCHAR(15) NOT NULL REFERENCES student(student_id) ON DELETE CASCADE,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, student_id)
);
CREATE INDEX IF NOT EXISTS idx_project_members_student ON project_members (student_id);

-- [5. ตาราง: documents - เอกสารหลักของแต่ละโครงงาน]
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
CREATE INDEX IF NOT EXISTS idx_documents_status ON documents (status);

-- [6. ตาราง: document_versions - ประวัติเวอร์ชันของเล่มเอกสาร]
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
CREATE INDEX IF NOT EXISTS idx_doc_versions_project ON document_versions (project_id);

-- [7. ตาราง: project_special_advisors - รายชื่อที่ปรึกษาพิเศษ]
CREATE TABLE IF NOT EXISTS project_special_advisors (
    id SERIAL PRIMARY KEY,
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    admin_id BIGINT DEFAULT NULL REFERENCES admins(id) ON DELETE SET NULL,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_special_advisors_project ON project_special_advisors (project_id);
CREATE INDEX IF NOT EXISTS idx_special_advisors_admin ON project_special_advisors (admin_id);

-- [8. ตาราง: boxnotifications - กล่องแจ้งเตือนกระดิ่งส่วนกลาง]
CREATE TABLE IF NOT EXISTS boxnotifications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL,
    user_role VARCHAR(20) NOT NULL,
    project_id INT DEFAULT NULL REFERENCES projects(id) ON DELETE CASCADE,
    info_send VARCHAR(30) NOT NULL,
    sender_id BIGINT DEFAULT NULL,
    sender_role VARCHAR(20) DEFAULT NULL,
    is_read SMALLINT NOT NULL DEFAULT 0,
    read_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_boxnotify_user ON boxnotifications (user_id, user_role);
CREATE INDEX IF NOT EXISTS idx_boxnotify_project ON boxnotifications (project_id);
CREATE INDEX IF NOT EXISTS idx_boxnotify_is_read ON boxnotifications (is_read);
CREATE INDEX IF NOT EXISTS idx_boxnotify_created ON boxnotifications (created_at DESC);

-- [9. ตาราง: system_logs - ประวัติกิจกรรมและการใช้งาน]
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
CREATE INDEX IF NOT EXISTS idx_syslogs_user ON system_logs (user_id, user_role);
CREATE INDEX IF NOT EXISTS idx_syslogs_action ON system_logs (action_type);
CREATE INDEX IF NOT EXISTS idx_syslogs_status ON system_logs (status);
CREATE INDEX IF NOT EXISTS idx_syslogs_created ON system_logs (created_at DESC);

-- [10. ตาราง: password_reset_tokens - โทเค็นรีเซ็ตรหัสผ่าน]
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS idx_pwd_tokens ON password_reset_tokens (token);

-- [11. ตาราง: template_versions - ประวัติเวอร์ชันแม่แบบเอกสาร Word ส่วนกลาง]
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
CREATE INDEX IF NOT EXISTS idx_template_versions_is_active ON template_versions (is_active);
CREATE INDEX IF NOT EXISTS idx_template_versions_version ON template_versions (version);

