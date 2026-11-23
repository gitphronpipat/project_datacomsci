-- ==============================================================================
-- ตาราง: boxnotifications (ระบบกล่องแจ้งเตือนกระดิ่งส่วนกลาง)
-- คำอธิบาย: จัดเก็บเฉพาะ Event และสถานะการแจ้งเตือนแบบ Zero-Redundancy ไร้ข้อความซ้ำซ้อน
--           (ข้อความ หัวข้อ และไอคอน ถูกแปลงแบบไดนามิกจาก info_send และเทมเพลตใน boxnotify.blade.php)
-- ความสัมพันธ์: เชื่อมโยงกับ projects(id) แบบ Cascade เมื่อลบโครงงาน
-- ==============================================================================

CREATE TABLE IF NOT EXISTS boxnotifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- [บล็อกที่ 1: ข้อมูลผู้รับแจ้งเตือน]
    -- ระบุตัวตนและบทบาทชัดเจน ป้องกันปัญหา ID ชนกันระหว่าง student และ admins
    user_id BIGINT UNSIGNED NOT NULL COMMENT 'รหัสผู้รับ (student.id หรือ admins.id)',
    user_role VARCHAR(20) NOT NULL COMMENT 'บทบาทผู้รับ: student, teacher, officer, admin',

    -- [บล็อกที่ 2: ข้อมูลโครงงานและประเภทเหตุการณ์]
    -- ชี้เป้าโครงงานเพื่อเชื่อมโยงข้อมูล และระบุประเภทเหตุการณ์สำหรับแปลงเป็นข้อความหน้าบ้าน
    project_id INT NULL COMMENT 'รหัสโครงงานที่เกี่ยวข้อง (FK: projects.id)',
    info_send VARCHAR(30) NOT NULL COMMENT 'ประเภท: submission, revision, approved, forwarded, passed_50, passed_100, publish',

    -- [บล็อกที่ 3: ข้อมูลผู้กระทำ]
    -- ระบุว่าใครเป็นผู้กดทำรายการ (เช่น นักศึกษากดส่ง หรืออาจารย์ท่านไหนกดสั่งแก้)
    sender_id BIGINT UNSIGNED NULL COMMENT 'รหัสผู้ทำรายการ (admins.id หรือ student.id)',
    sender_role VARCHAR(20) NULL COMMENT 'บทบาทผู้ทำรายการ: student, teacher, officer, admin',

    -- [บล็อกที่ 4: สถานะการอ่านและการแสดงผลจุดแดง]
    -- ควบคุมจุดแจ้งเตือนสีแดง และบันทึกเวลาเปิดอ่านเพื่อเป็นหลักฐาน
    is_read TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=ยังไม่อ่าน (มีจุดแดง), 1=อ่านแล้ว',
    read_at TIMESTAMP NULL DEFAULT NULL COMMENT 'เวลาที่ผู้ใช้กดเปิดอ่าน',

    -- [บล็อกที่ 5: เวลาที่สร้างรายการ]
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'เวลาที่ส่งแจ้งเตือน',

    -- [บล็อกที่ 6: ดัชนีและการเชื่อมโยง Foreign Key]
    INDEX idx_user (user_id, user_role),
    INDEX idx_project (project_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created (created_at),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
