CREATE TABLE IF NOT EXISTS document_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL COMMENT 'รหัสเอกสารหลัก documents(id)',
    project_id INT NOT NULL COMMENT 'รหัสโครงงาน projects(id)',
    version_number INT NOT NULL DEFAULT 1 COMMENT 'เลขเวอร์ชัน 1, 2, 3...',
    file_path VARCHAR(500) NOT NULL COMMENT 'ที่อยู่ไฟล์ .docx สำเนาของเวอร์ชันนี้',
    file_size BIGINT NULL COMMENT 'ขนาดไฟล์ (bytes)',
    teacher_reviews JSON NULL COMMENT 'ข้อคิดเห็นและสถานะการตรวจของคณะกรรมการทุกคนในรอบนี้',
    submitted_at TIMESTAMP NULL COMMENT 'เวลาที่ส่งตรวจเวอร์ชันนี้',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_doc_version (document_id, version_number),
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

