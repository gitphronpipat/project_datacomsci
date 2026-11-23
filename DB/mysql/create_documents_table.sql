CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL UNIQUE COMMENT '1 โครงงานมี 1 เอกสารหลัก',
    title VARCHAR(255) NOT NULL COMMENT 'ชื่อเอกสารโครงงาน',
    current_version INT NOT NULL DEFAULT 1 COMMENT 'เวอร์ชันปัจจุบัน (1, 2, 3...)',
    status VARCHAR(50) NOT NULL DEFAULT 'draft' COMMENT 'สถานะเอกสาร: draft, submitted, forwarded_to_officer, approved, rejected, publish',
    comments JSON NULL COMMENT 'ข้อเสนอแนะอาจารย์ทั้งหมด (เก็บเป็น JSON Array สะอาดและยืดหยุ่น)',
    version_history JSON NULL COMMENT 'ประวัติเวอร์ชันและสถานะการส่งตรวจย้อนหลัง (เก็บเป็น JSON Array เพื่อความรวดเร็วในการแสดงผลไทม์ไลน์)',
    submission_approvals JSON NULL COMMENT 'รหัสนักศึกษาในกลุ่มที่กดยืนยันส่งเอกสารแล้ว (เก็บเป็น JSON Array เช่น ["6604101349"])',
    teacher_approvals JSON NULL COMMENT 'ข้อมูลการอนุมัติของประธานและกรรมการที่ปรึกษา (เก็บเป็น JSON Key-Value เช่น {"1":{"role":"president","at":"..."}})',
    submitted_at TIMESTAMP NULL COMMENT 'เวลาที่ส่งตรวจล่าสุด',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
