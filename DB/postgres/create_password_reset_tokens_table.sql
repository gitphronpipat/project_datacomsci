-- ==============================================================================
-- ตาราง: password_reset_tokens (สำหรับ PostgreSQL 16)
-- ที่ตั้งไฟล์: DB/postgres/create_password_reset_tokens_table.sql
-- คำอธิบาย: เก็บ Token สำหรับการรีเซ็ตรหัสผ่านของระบบ Authentication
-- ลำดับการรัน: อิสระ (รันตอนไหนก็ได้ ไม่มี Foreign Key ผูกมัด)
-- ตารางที่ทำงานต่อ: -
-- ==============================================================================

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT NULL
);

-- ดัชนีเพื่อค้นหา Token รีเซ็ตรหัสผ่านได้ทันที
CREATE INDEX IF NOT EXISTS idx_pwd_tokens ON password_reset_tokens (token);

