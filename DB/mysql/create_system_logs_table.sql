-- ==============================================================================
-- ตาราง: system_logs (ระบบบันทึกประวัติการใช้งานและกิจกรรมของผู้ใช้)
-- คำอธิบาย: จัดเก็บประวัติการเข้าสู่ระบบ, การส่งอีเมล, การเปลี่ยนรหัสผ่าน, และการส่งเล่มโครงงาน
-- มาตรฐาน: รองรับทุกบทบาท (student, teacher, officer, admin, guest) เพื่อเป็นหลักฐานทางดิจิทัล
-- ==============================================================================

CREATE TABLE IF NOT EXISTS system_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- [บล็อกที่ 1: ข้อมูลผู้กระทำ]
    user_id BIGINT UNSIGNED NULL COMMENT 'รหัสผู้ใช้งาน (student.id หรือ admins.id)',
    user_role VARCHAR(20) NULL COMMENT 'บทบาท: student, teacher, officer, admin, guest',
    user_name VARCHAR(150) NULL COMMENT 'ชื่อ-นามสกุล หรือ Username ของผู้ทำรายการ',

    -- [บล็อกที่ 2: ประเภทและรายละเอียดกิจกรรม]
    action_type VARCHAR(30) NOT NULL COMMENT 'ประเภท: login, logout, login_failed, password_reset, mail_sent, profile_update, document_submit, impersonate',
    description TEXT NOT NULL COMMENT 'ข้อความรายละเอียดของกิจกรรม เช่น เข้าสู่ระบบสำเร็จ, ส่งเล่มโครงงานตรวจ',

    -- [บล็อกที่ 3: ข้อมูลเครือข่ายและอุปกรณ์]
    ip_address VARCHAR(45) NULL COMMENT 'IP Address ของผู้ใช้งาน (รองรับทั้ง IPv4 และ IPv6)',
    user_agent TEXT NULL COMMENT 'เบราว์เซอร์และระบบปฏิบัติการของผู้ใช้งาน',

    -- [บล็อกที่ 4: สถานะของกิจกรรม]
    status VARCHAR(20) NOT NULL DEFAULT 'success' COMMENT 'สถานะ: success (สำเร็จ), failed (ล้มเหลว), warning (แจ้งเตือน)',

    -- [บล็อกที่ 5: เวลาที่เกิดรายการ]
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่ทำรายการ',

    -- ดัชนีช่วยการค้นหาและกรองข้อมูลอย่างรวดเร็ว
    INDEX idx_user (user_id, user_role),
    INDEX idx_action (action_type),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

