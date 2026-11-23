-- ==============================================================================
-- ตาราง: boxnotifications (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_boxnotifications_table.sql
-- คำอธิบาย: เก็บข้อความแจ้งเตือนกระดิ่ง (Notification) ในระบบ
-- ลำดับการรัน: ระดับที่ 4 (ต้องรัน projects ก่อน หากมีการอ้างอิง project_id)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

-- [บล็อกที่ 1: การสร้างโครงสร้างตาราง boxnotifications]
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

-- [บล็อกที่ 2: ดัชนี (Indexes) เร่งความเร็วการดึงแจ้งเตือน]
-- ดึงการแจ้งเตือนของผู้ใช้แต่ละคนและแต่ละสิทธิ์ (WHERE user_id = ? AND user_role = ?)
CREATE INDEX IF NOT EXISTS idx_boxnotify_user ON boxnotifications (user_id, user_role);
-- ดึงการแจ้งเตือนที่เกี่ยวข้องกับโครงงานนั้นๆ
CREATE INDEX IF NOT EXISTS idx_boxnotify_project ON boxnotifications (project_id);
-- กรองเฉพาะการแจ้งเตือนที่ยังไม่ได้อ่าน (WHERE is_read = 0)
CREATE INDEX IF NOT EXISTS idx_boxnotify_is_read ON boxnotifications (is_read);
-- เรียงลำดับการแจ้งเตือนจากใหม่ไปเก่า (ORDER BY created_at DESC)
CREATE INDEX IF NOT EXISTS idx_boxnotify_created ON boxnotifications (created_at DESC);
