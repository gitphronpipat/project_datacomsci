{{-- 
  =============================================================================
  ไฟล์: resources/views/theme/boxnotify.blade.php
  คำอธิบาย: ส่วนประกอบกล่องกระดิ่งแจ้งเตือนบน Navbar (In-App Notification Center)
  คุณสมบัติ:
    - รองรับการแยก Role (นักศึกษา, อาจารย์, เจ้าหน้าที่, แอดมิน)
    - สามารถปรับแต่งข้อความ หัวข้อ ไอคอน และสีของแต่ละ Role ได้ที่ตาราง Config ด้านบน
    - แอนิเมชันเปิด-ปิดสไลด์ลงมาสมูท สไตล์เดียวกับ user-profile-menu
    - ป้องกันการเปิดเมนูทับซ้อนกันกับเมนูโปรไฟล์ (Mutual Exclusion)
    - รองรับ Responsive ทุกอุปกรณ์ (คอมพิวเตอร์, iPad/แท็บเล็ต, และโทรศัพท์มือถือ)
  =============================================================================
--}}

@php
    // -------------------------------------------------------------------------
    // บล็อกที่ 1: ตรวจสอบ Role ของผู้ใช้งานปัจจุบัน
    // -------------------------------------------------------------------------
    $currentRole = session('role') ?? 'guest';
@endphp

@if($currentRole !== 'admin')
@php
    $currentRoleLabel = match($currentRole) {
        'student' => 'นักศึกษา',
        'teacher' => 'อาจารย์',
        'officer' => 'เจ้าหน้าที่',
        'admin'   => 'ผู้ดูแลระบบ',
        default   => 'ผู้ใช้งาน'
    };

    // -------------------------------------------------------------------------
    // บล็อกที่ 2: ตั้งค่าข้อความแจ้งเตือนแยกตาม Role (สามารถปรับแต่งข้อความได้ที่นี่)
    // -------------------------------------------------------------------------
    $roleConfigs = [
        'student' => [
            'name'        => 'นักศึกษา',
            'badge_class' => 'bg-primary-subtle text-primary border border-primary',
            'empty_title' => 'ไม่มีการแจ้งเตือนใหม่',
            'empty_desc'  => 'เมื่ออาจารย์อนุมัติหรือส่งเล่มกลับมาแก้ไข รายการจะปรากฏที่นี่',
        ],
        'teacher' => [
            'name'        => 'อาจารย์',
            'badge_class' => 'bg-success-subtle text-success border border-success',
            'empty_title' => 'ไม่มีโครงงานส่งมาให้ตรวจ',
            'empty_desc'  => 'เมื่อนักศึกษาส่งเล่ม หรือมีความคืบหน้าของโครงงาน รายการจะปรากฏที่นี่',
        ],
        'officer' => [
            'name'        => 'เจ้าหน้าที่',
            'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning',
            'empty_title' => 'ไม่มีโครงงานรอตรวจรับ',
            'empty_desc'  => 'เมื่อคณะกรรมการอาจารย์อนุมัติครบและส่งต่อเล่มมา รายการจะปรากฏที่นี่',
        ],
        'admin' => [
            'name'        => 'ผู้ดูแลระบบ',
            'badge_class' => 'bg-danger-subtle text-danger border border-danger',
            'empty_title' => 'ไม่มีการแจ้งเตือนในระบบ',
            'empty_desc'  => 'ความเคลื่อนไหวและขั้นตอนของทุกโครงงานจะปรากฏที่นี่',
        ],
    ];

    // -------------------------------------------------------------------------
    // บล็อกที่ 3: เทมเพลตข้อความและไอคอนแยกตามประเภทเหตุการณ์ และตามบทบาทผู้ใช้
    // (สามารถเพิ่ม/ลด หรือแก้ไขคำพูดของแต่ละ Role ได้ตามใจชอบตรงนี้)
    // -------------------------------------------------------------------------
    $notifyTemplates = [
        // 0. ยินดีต้อนรับนักศึกษาใหม่เมื่อสร้างบัญชี / โครงงานในระบบ
        'student_welcome' => [
            'icon'        => 'fas fa-hand-sparkles',
            'color_class' => 'bg-success-subtle text-success',
            'badge_text'  => 'ยินดีต้อนรับ',
            'titles' => [
                'student' => 'ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject!',
                'teacher' => 'เพิ่มโครงงานใหม่เข้าระบบแล้ว',
                'officer' => 'เพิ่มโครงงานใหม่เข้าระบบแล้ว',
                'admin'   => 'สร้างบัญชีนักศึกษาและโครงงานสำเร็จ',
            ],
            'messages' => [
                'student' => 'บัญชีนักศึกษาและกลุ่มโครงงานของคุณพร้อมใช้งานแล้ว สามารถเริ่มจัดทำเล่มเอกสารได้ทันที',
                'teacher' => 'มีกลุ่มโครงงานใหม่ถูกเพิ่มเข้าสู่ระบบ',
                'officer' => 'มีกลุ่มโครงงานใหม่ถูกเพิ่มเข้าสู่ระบบ',
                'admin'   => 'สร้างบัญชีนักศึกษาและโครงงานเรียบร้อยแล้ว',
            ],
        ],

        // 1. นักศึกษาส่งเล่มโครงงานเข้ามา
        'submission' => [
            'icon'        => 'fas fa-paper-plane',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'ส่งเล่มตรวจ',
            'titles' => [
                'student' => 'คุณได้ส่งเล่มโครงงานเรียบร้อยแล้ว',
                'teacher' => 'มีเล่มโครงงานใหม่ส่งมาให้ตรวจ',
                'officer' => 'นักศึกษาส่งเล่มโครงงานเข้าสู่ระบบ',
                'admin'   => 'นักศึกษาส่งเล่มโครงงานเข้าสู่ระบบ',
            ],
            'messages' => [
                'student' => 'เล่มโครงงานถูกส่งไปยังคณะกรรมการอาจารย์ที่ปรึกษาแล้ว',
                'teacher' => 'นักศึกษาได้ส่งเล่มโครงงานเข้ามา กรุณาตรวจสอบและอนุมัติเล่ม',
                'officer' => 'โครงงานอยู่ในขั้นตอนการตรวจของคณะกรรมการอาจารย์',
                'admin'   => 'โครงงานถูกส่งเข้ามาตรวจในระบบ',
            ],
        ],

        // 2. สั่งส่งเล่มกลับไปแก้ไข
        'revision' => [
            'icon'        => 'fas fa-undo-alt',
            'color_class' => 'bg-danger-subtle text-danger',
            'badge_text'  => 'ส่งกลับไปแก้',
            'titles' => [
                'student' => 'อาจารย์ส่งเล่มกลับมาให้คุณแก้ไข',
                'teacher' => 'มีคำสั่งส่งเล่มกลับไปให้นักศึกษาแก้ไข',
                'officer' => 'เล่มโครงงานถูกส่งกลับไปแก้ไข',
                'admin'   => 'มีคำสั่งส่งเล่มกลับไปแก้ไข',
            ],
            'messages' => [
                'student' => 'อาจารย์ได้ส่งเล่มโครงงานกลับมา กรุณาเปิด Collabora เพื่อตรวจสอบและแก้ไข',
                'teacher' => 'เล่มโครงงานถูกปรับสถานะเป็นแบบร่าง เพื่อให้นักศึกษาดำเนินการแก้ไข',
                'officer' => 'เล่มโครงงานยังอยู่ในขั้นตอนให้นักศึกษาแก้ไขตามคำสั่งอาจารย์',
                'admin'   => 'เล่มโครงงานถูกปลดล็อกกลับเป็นแบบร่าง (Draft)',
            ],
        ],

        // 2.4.1 เจ้าหน้าที่ส่งเล่มกลับไปแก้ไข (แจ้งเตือนนักศึกษาแยกคำกับอาจารย์)
        'officer_revision' => [
            'icon'        => 'fas fa-undo-alt',
            'color_class' => 'bg-danger-subtle text-danger',
            'badge_text'  => 'เจ้าหน้าที่ส่งแก้ไข',
            'titles' => [
                'student' => 'เจ้าหน้าที่ส่งเล่มกลับมาให้คุณแก้ไข',
                'teacher' => 'เจ้าหน้าที่ส่งเล่มกลับไปให้นักศึกษาแก้ไข',
                'officer' => 'ส่งเล่มกลับไปให้นักศึกษาแก้ไขแล้ว',
                'admin'   => 'เจ้าหน้าที่ส่งเล่มกลับไปให้นักศึกษาแก้ไข',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้ส่งเล่มโครงงานกลับมา กรุณาเปิด Collabora เพื่อตรวจสอบและแก้ไข',
                'teacher' => 'เจ้าหน้าที่ส่งเล่มโครงงานกลับเป็นแบบร่าง เพื่อให้นักศึกษาดำเนินการแก้ไข',
                'officer' => 'ระบบได้ส่งเล่มโครงงานกลับให้นักศึกษาแก้ไขแล้ว',
                'admin'   => 'เจ้าหน้าที่ส่งเล่มโครงงานกลับเป็นแบบร่าง (Draft)',
            ],
        ],

        // 2.5 นักศึกษากดยกเลิกการส่งเล่มเพื่อกลับไปแก้ไข
        'recall_submission' => [
            'icon'        => 'fas fa-undo',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'ยกเลิกการส่ง',
            'titles' => [
                'student' => 'ยกเลิกการส่งเล่มเพื่อกลับไปแก้ไขแล้ว',
                'teacher' => 'นักศึกษายกเลิกการส่งเล่มตรวจ',
                'officer' => 'นักศึกษายกเลิกการส่งเล่มตรวจ',
                'admin'   => 'นักศึกษายกเลิกการส่งเล่มตรวจ',
            ],
            'messages' => [
                'student' => 'คุณได้ยกเลิกการส่งเล่มเพื่อกลับไปแก้ไขแล้ว สามารถเปิดแก้ไขเอกสารต่อได้ทันที',
                'teacher' => 'นักศึกษาดึงเล่มโครงงานกลับไปแก้ไขก่อนการอนุมัติ',
                'officer' => 'นักศึกษาดึงเล่มโครงงานกลับไปแก้ไข',
                'admin'   => 'นักศึกษาดึงเล่มโครงงานกลับเป็นแบบร่าง (Draft)',
            ],
        ],

        // 2.6 ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเอกสาร (อาจารย์)
        'cancel_revision' => [
            'icon'        => 'fas fa-times-circle',
            'color_class' => 'bg-info-subtle text-info-emphasis',
            'badge_text'  => 'ยกเลิกส่งแก้ไข',
            'titles' => [
                'student' => 'อาจารย์ยกเลิกคำสั่งแก้ไขเอกสาร',
                'teacher' => 'ยกเลิกการส่งให้นักศึกษาแก้ไขแล้ว',
                'officer' => 'อาจารย์ยกเลิกการส่งให้นักศึกษาแก้ไขแล้ว',
                'admin'   => 'อาจารย์ยกเลิกคำสั่งแก้ไขเอกสาร',
            ],
            'messages' => [
                'student' => 'อาจารย์ได้ยกเลิกคำสั่งส่งแก้ไขแล้ว เอกสารกลับสู่สถานะรอตรวจตามปกติ',
                'teacher' => 'คุณได้ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเรียบร้อยแล้ว',
                'officer' => 'อาจารย์ได้ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขแล้ว',
                'admin'   => 'คำสั่งส่งแก้ไขเอกสารถูกยกเลิกโดยอาจารย์แล้ว',
            ],
        ],

        // 2.6.1 เจ้าหน้าที่ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเอกสาร
        'officer_cancel_revision' => [
            'icon'        => 'fas fa-times-circle',
            'color_class' => 'bg-info-subtle text-info-emphasis',
            'badge_text'  => 'ยกเลิกส่งแก้ไข',
            'titles' => [
                'student' => 'เจ้าหน้าที่ยกเลิกคำสั่งแก้ไขเอกสาร',
                'teacher' => 'เจ้าหน้าที่ยกเลิกคำสั่งส่งแก้ไขเอกสารแล้ว',
                'officer' => 'ยกเลิกการส่งให้นักศึกษาแก้ไขแล้ว',
                'admin'   => 'เจ้าหน้าที่ยกเลิกคำสั่งแก้ไขเอกสาร',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้ยกเลิกคำสั่งส่งแก้ไขแล้ว เอกสารกลับสู่สถานะรอตรวจตามปกติ',
                'teacher' => 'เจ้าหน้าที่ได้ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขแล้ว',
                'officer' => 'คุณได้ยกเลิกคำสั่งส่งให้นักศึกษาแก้ไขเรียบร้อยแล้ว',
                'admin'   => 'เจ้าหน้าที่ได้ยกเลิกคำสั่งส่งแก้ไขเอกสารแล้ว',
            ],
        ],

        // 2.7 อาจารย์ยกเลิกการอนุมัติเล่มโครงงาน
        'teacher_revoke_approval' => [
            'icon'        => 'fas fa-undo-alt',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'ยกเลิกอนุมัติ',
            'titles' => [
                'student' => 'อาจารย์ยกเลิกการอนุมัติเล่มโครงงาน',
                'teacher' => 'ยกเลิกการอนุมัติเล่มโครงงานแล้ว',
                'officer' => 'อาจารย์ยกเลิกการอนุมัติเล่ม',
                'admin'   => 'อาจารย์ยกเลิกการอนุมัติเล่ม',
            ],
            'messages' => [
                'student' => 'อาจารย์ได้ยกเลิกการอนุมัติเล่มเพื่อรอตรวจสอบเพิ่มเติม',
                'teacher' => 'คุณได้ยกเลิกการอนุมัติเล่มโครงงานนี้เรียบร้อยแล้ว',
                'officer' => 'อาจารย์ได้ยกเลิกการอนุมัติเล่มโครงงาน',
                'admin'   => 'อาจารย์ได้ยกเลิกการอนุมัติเล่มโครงงาน',
            ],
        ],

        // 2.8 เจ้าหน้าที่ยกเลิกการอนุมัติขั้นตอน
        'officer_revoke_approval' => [
            'icon'        => 'fas fa-undo-alt',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'ยกเลิกอนุมัติ',
            'titles' => [
                'student' => 'เจ้าหน้าที่ยกเลิกการอนุมัติขั้นตอนโครงงาน',
                'teacher' => 'เจ้าหน้าที่ยกเลิกการอนุมัติขั้นตอนโครงงาน',
                'officer' => 'ยกเลิกการอนุมัติขั้นตอนเรียบร้อยแล้ว',
                'admin'   => 'เจ้าหน้าที่ยกเลิกการอนุมัติขั้นตอน',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้ยกเลิกการอนุมัติขั้นตอนเพื่อย้อนสถานะกลับมาตรวจสอบใหม่',
                'teacher' => 'เจ้าหน้าที่ได้ยกเลิกการอนุมัติขั้นตอนโครงงานนี้',
                'officer' => 'คุณได้ยกเลิกการอนุมัติและย้อนสถานะโครงงานเรียบร้อยแล้ว',
                'admin'   => 'เจ้าหน้าที่ได้ยกเลิกการอนุมัติขั้นตอนโครงงาน',
            ],
        ],

        // 2.9 เจ้าหน้าที่ล้างสถานะโครงงานเพื่อเริ่มใหม่
        'project_reset' => [
            'icon'        => 'fas fa-sync-alt',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'เริ่มโครงงานใหม่',
            'titles' => [
                'student' => 'เจ้าหน้าที่ล้างสถานะโครงงานเพื่อเริ่มใหม่',
                'teacher' => 'โครงงานถูกล้างสถานะเพื่อเริ่มตรวจใหม่',
                'officer' => 'ล้างสถานะโครงงานเรียบร้อยแล้ว',
                'admin'   => 'เจ้าหน้าที่ล้างสถานะโครงงานเพื่อเริ่มใหม่',
            ],
            'messages' => [
                'student' => 'สถานะโครงงานถูกรีเซ็ตกลับไปเริ่มต้นใหม่ (ไฟล์เอกสารเดิมยังคงอยู่) กรุณาส่งตรวจให้อาจารย์ใหม่',
                'teacher' => 'โครงงานถูกรีเซ็ตสถานะกลับไปเริ่มต้นใหม่ รอรับการส่งตรวจจากนักศึกษาอีกครั้ง',
                'officer' => 'คุณได้ล้างสถานะโครงงานกลับไปเริ่มต้นใหม่เรียบร้อยแล้ว',
                'admin'   => 'โครงงานถูกรีเซ็ตสถานะกลับไปเริ่มต้นใหม่โดยคงเอกสารเดิมไว้',
            ],
        ],

        // 2.10 เจ้าหน้าที่ยกเลิกโครงงาน
        'project_cancelled' => [
            'icon'        => 'fas fa-ban',
            'color_class' => 'bg-danger-subtle text-danger',
            'badge_text'  => 'ยกเลิกโครงงาน',
            'titles' => [
                'student' => 'โครงงานของคุณถูกยกเลิกแล้ว',
                'teacher' => 'โครงงานถูกยกเลิกโดยเจ้าหน้าที่',
                'officer' => 'ยกเลิกโครงงานเรียบร้อยแล้ว',
                'admin'   => 'เจ้าหน้าที่ยกเลิกโครงงานแล้ว',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้ยกเลิกโครงงานนี้แล้ว กรุณาติดต่อเจ้าหน้าที่หรืออาจารย์เพื่อจัดกลุ่มใหม่',
                'teacher' => 'เจ้าหน้าที่ได้ปรับสถานะโครงงานนี้เป็นยกเลิก (cancel) แล้ว',
                'officer' => 'คุณได้ยกเลิกโครงงานนี้เรียบร้อยแล้ว',
                'admin'   => 'โครงงานถูกปรับสถานะเป็นยกเลิก (cancel)',
            ],
        ],

        // 3. อาจารย์อนุมัติเล่มโครงงาน
        'approved' => [
            'icon'        => 'fas fa-check-circle',
            'color_class' => 'bg-success-subtle text-success',
            'badge_text'  => 'อนุมัติแล้ว',
            'titles' => [
                'student' => 'อาจารย์ได้อนุมัติเล่มโครงงานแล้ว',
                'teacher' => 'บันทึกการอนุมัติเล่มโครงงานเรียบร้อย',
                'officer' => 'อาจารย์อนุมัติเล่มโครงงาน',
                'admin'   => 'อาจารย์อนุมัติเล่มโครงงาน',
            ],
            'messages' => [
                'student' => 'คณะกรรมการอาจารย์ได้บันทึกการอนุมัติเล่มโครงงานของท่านแล้ว',
                'teacher' => 'ท่านได้อนุมัติเล่มโครงงานนี้เรียบร้อยแล้ว',
                'officer' => 'กรรมการอาจารย์ได้ลงนามอนุมัติเล่มโครงงาน',
                'admin'   => 'มีการบันทึกการอนุมัติแทนหรืออาจารย์อนุมัติเล่ม',
            ],
        ],

        // 3.1 อาจารย์ท่านอื่นในโครงงานอนุมัติเล่ม (แจ้งเตือนอาจารย์ร่วม)
        'teacher_peer_approved' => [
            'icon'        => 'fas fa-user-check',
            'color_class' => 'bg-success-subtle text-success',
            'badge_text'  => 'กรรมการอนุมัติ',
            'titles' => [
                'student' => 'อาจารย์ได้อนุมัติเล่มโครงงานแล้ว',
                'teacher' => 'กรรมการอาจารย์ท่านอื่นอนุมัติเล่มแล้ว',
                'officer' => 'อาจารย์อนุมัติเล่มโครงงาน',
                'admin'   => 'อาจารย์อนุมัติเล่มโครงงาน',
            ],
            'messages' => [
                'student' => 'คณะกรรมการอาจารย์ได้บันทึกการอนุมัติเล่มโครงงานของท่านแล้ว',
                'teacher' => 'อาจารย์ผู้ร่วมดูแลโครงงานได้กดยืนยันอนุมัติเล่มโครงงานนี้แล้ว',
                'officer' => 'กรรมการอาจารย์ได้ลงนามอนุมัติเล่มโครงงาน',
                'admin'   => 'อาจารย์ได้บันทึกการอนุมัติเล่มโครงงาน',
            ],
        ],

        // 4. ส่งต่อให้เจ้าหน้าที่ตรวจรับ
        'forwarded' => [
            'icon'        => 'fas fa-share',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'ส่งต่อเจ้าหน้าที่',
            'titles' => [
                'student' => 'ส่งต่อเล่มโครงงานไปยังเจ้าหน้าที่แล้ว',
                'teacher' => 'อาจารย์อนุมัติครบแล้ว ส่งต่อให้เจ้าหน้าที่',
                'officer' => 'มีเล่มโครงงานใหม่ส่งต่อมาให้ท่านตรวจรับ!',
                'admin'   => 'โครงงานถูกส่งต่อเข้าสู่ขั้นตอนเจ้าหน้าที่',
            ],
            'messages' => [
                'student' => 'อาจารย์อนุมัติครบทุกคนแล้ว เล่มถูกส่งต่อไปยังเจ้าหน้าที่หลักสูตรเรียบร้อย',
                'teacher' => 'เล่มโครงงานผ่านการอนุมัติของอาจารย์ครบทุกท่าน และส่งต่อเจ้าหน้าที่แล้ว',
                'officer' => 'อาจารย์อนุมัติครบแล้ว กรุณาเข้าตรวจสอบและดำเนินการอนุมัติขั้นตอน',
                'admin'   => 'เล่มโครงงานส่งต่อสู่ขั้นตอนเจ้าหน้าที่ตรวจรับ',
            ],
        ],

        // 4.5 เจ้าหน้าที่อนุมัติเอกสารเข้าสู่สถานะรอสอบ (50% / 100% / สหกิจ)
        'waiting_exam_50' => [
            'icon'        => 'fas fa-calendar-check',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'รอสอบ 50%',
            'titles' => [
                'student' => 'เอกสารผ่านการตรวจสอบแล้ว (สถานะ: รอสอบ 50%)',
                'teacher' => 'โครงงานในความดูแลเข้าสู่สถานะรอสอบ 50%',
                'officer' => 'อนุมัติเอกสารเข้าสู่สถานะรอสอบ 50% เรียบร้อย',
                'admin'   => 'โครงงานเข้าสู่สถานะรอสอบ 50%',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่อนุมัติเอกสารเรียบร้อยแล้ว กรุณาเตรียมตัวเข้าสอบ 50% (รอเจ้าหน้าที่ยืนยันผลสอบหลังสอบเสร็จ)',
                'teacher' => 'เจ้าหน้าที่อนุมัติเอกสารรอบ 50% แล้ว อยู่ระหว่างรอสอบ 50%',
                'officer' => 'อนุมัติเอกสารรอบ 50% แล้ว รอกดยืนยันผลสอบหลังสอบเสร็จ',
                'admin'   => 'โครงงานอยู่ในสถานะรอสอบก้าวหน้า 50%',
            ],
        ],
        'waiting_exam_100' => [
            'icon'        => 'fas fa-calendar-check',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'รอสอบ 100%',
            'titles' => [
                'student' => 'เอกสารผ่านการตรวจสอบแล้ว (สถานะ: รอสอบ 100%)',
                'teacher' => 'โครงงานในความดูแลเข้าสู่สถานะรอสอบ 100%',
                'officer' => 'อนุมัติเอกสารเข้าสู่สถานะรอสอบ 100% เรียบร้อย',
                'admin'   => 'โครงงานเข้าสู่สถานะรอสอบ 100%',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่อนุมัติเอกสารเรียบร้อยแล้ว กรุณาเตรียมตัวเข้าสอบ 100% (รอเจ้าหน้าที่ยืนยันผลสอบหลังสอบเสร็จ)',
                'teacher' => 'เจ้าหน้าที่อนุมัติเอกสารรอบ 100% แล้ว อยู่ระหว่างรอสอบ 100%',
                'officer' => 'อนุมัติเอกสารรอบ 100% แล้ว รอกดยืนยันผลสอบหลังสอบเสร็จ',
                'admin'   => 'โครงงานอยู่ในสถานะรอสอบเล่มสมบูรณ์ 100%',
            ],
        ],
        'waiting_exam_coop' => [
            'icon'        => 'fas fa-calendar-check',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'รอสอบสหกิจศึกษา',
            'titles' => [
                'student' => 'เอกสารผ่านการตรวจสอบแล้ว (สถานะ: รอสอบสหกิจศึกษา)',
                'teacher' => 'โครงงานสหกิจศึกษาเข้าสู่สถานะรอสอบ',
                'officer' => 'อนุมัติเอกสารเข้าสู่สถานะรอสอบสหกิจศึกษาเรียบร้อย',
                'admin'   => 'โครงงานสหกิจศึกษาเข้าสู่สถานะรอสอบ',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่อนุมัติเอกสารเรียบร้อยแล้ว กรุณาเตรียมตัวเข้าสอบสหกิจศึกษา (รอเจ้าหน้าที่ยืนยันผลสอบหลังสอบเสร็จ)',
                'teacher' => 'เจ้าหน้าที่อนุมัติเอกสารสหกิจศึกษาแล้ว อยู่ระหว่างรอสอบ',
                'officer' => 'อนุมัติเอกสารสหกิจศึกษาแล้ว รอกดยืนยันผลสอบหลังสอบเสร็จ',
                'admin'   => 'โครงงานสหกิจศึกษาอยู่ในสถานะรอสอบ',
            ],
        ],

        // 5. เจ้าหน้าที่อนุมัติผ่านการสอบก้าวหน้า 50%
        'passed_50' => [
            'icon'        => 'fas fa-chart-line',
            'color_class' => 'bg-info-subtle text-info-emphasis',
            'badge_text'  => 'ผ่าน 50%',
            'titles' => [
                'student' => 'ยินดีด้วย! โครงงานผ่านการสอบก้าวหน้า 50% แล้ว',
                'teacher' => 'โครงงานในความดูแลผ่านการสอบก้าวหน้า 50%',
                'officer' => 'บันทึกผ่านการสอบก้าวหน้า 50% เรียบร้อย',
                'admin'   => 'โครงงานผ่านการสอบก้าวหน้า 50%',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้อนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว ดำเนินการต่อรอบ 100% ได้',
                'teacher' => 'โครงงานผ่านการประเมินรอบ 50% และกำลังดำเนินงานต่อในรอบ 100%',
                'officer' => 'โครงงานผ่านการประเมินรอบ 50% เรียบร้อย',
                'admin'   => 'โครงงานผ่านรอบ 50% เข้าสู่การดำเนินงานรอบ 100%',
            ],
        ],

        // 6. เจ้าหน้าที่อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100%
        'passed_100' => [
            'icon'        => 'fas fa-award',
            'color_class' => 'bg-success-subtle text-success',
            'badge_text'  => 'ผ่าน 100%',
            'titles' => [
                'student' => 'ยินดีด้วย! โครงงานผ่านสมบูรณ์ 100% แล้ว',
                'teacher' => 'โครงงานในความดูแลผ่านสมบูรณ์ 100% แล้ว',
                'officer' => 'บันทึกผ่านโครงงานสมบูรณ์ 100% เรียบร้อย',
                'admin'   => 'โครงงานผ่านการอนุมัติสมบูรณ์ 100%',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้อนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% สำเร็จการศึกษาเรียบร้อย',
                'teacher' => 'โครงงานของนักศึกษาผ่านการตรวจรับและอนุมัติเล่มสมบูรณ์ 100% แล้ว',
                'officer' => 'โครงงานเสร็จสิ้นกระบวนการตรวจรับทั้งหมดอย่างสมบูรณ์',
                'admin'   => 'โครงงานผ่านสมบูรณ์ 100% สำเร็จตามกระบวนการหลักสูตร',
            ],
        ],

        // 7. เผยแพร่เล่มโครงงานสู่คลังผลงาน (Publish)
        'publish' => [
            'icon'        => 'fas fa-book-open',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'เผยแพร่เล่ม',
            'titles' => [
                'student' => 'เล่มโครงงานของคุณได้รับการเผยแพร่สู่คลังแล้ว',
                'teacher' => 'เล่มโครงงานได้รับการเผยแพร่สู่คลังผลงานแล้ว',
                'officer' => 'เผยแพร่เล่มโครงงานเข้าสู่คลังผลงานเรียบร้อย',
                'admin'   => 'เล่มโครงงานเผยแพร่สู่คลังผลงาน',
            ],
            'messages' => [
                'student' => 'เล่มโครงงานผ่านการตรวจสอบความสมบูรณ์และถูกจัดเก็บเข้าสู่คลังโครงงานวิทยาการคอมพิวเตอร์เรียบร้อย',
                'teacher' => 'เล่มโครงงานในความดูแลถูกเผยแพร่เข้าสู่คลังโครงงานเรียบร้อยแล้ว',
                'officer' => 'บันทึกเผยแพร่เล่มโครงงานเข้าสู่ระบบสำเร็จ',
                'admin'   => 'เผยแพร่เอกสารโครงงานเข้าสู่ระบบคลังเรียบร้อย',
            ],
        ],

        // 7.1 ยกเลิกการเผยแพร่เล่มโครงงาน
        'unpublish' => [
            'icon'        => 'fas fa-eye-slash',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'ยกเลิกเผยแพร่',
            'titles' => [
                'student' => 'โครงงานถูกยกเลิกการเผยแพร่ชั่วคราว',
                'teacher' => 'โครงงานถูกยกเลิกการเผยแพร่ชั่วคราว',
                'officer' => 'ยกเลิกการเผยแพร่โครงงานเรียบร้อย',
                'admin'   => 'ยกเลิกการเผยแพร่โครงงานเรียบร้อย',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่/ผู้ดูแลระบบได้ยกเลิกการเผยแพร่โครงงานชั่วคราว (สถานะกลับเป็นผ่านสมบูรณ์ 100%)',
                'teacher' => 'โครงงานถูกยกเลิกการเผยแพร่สู่สาธารณะชั่วคราว',
                'officer' => 'ยกเลิกการเผยแพร่โครงงานสู่สาธารณะเรียบร้อยแล้ว',
                'admin'   => 'ยกเลิกการเผยแพร่โครงงานสู่สาธารณะเรียบร้อยแล้ว',
            ],
        ],

        // 8. Super Pass (อนุมัติพิเศษด่วนโดยแอดมิน)
        'super_pass' => [
            'icon'        => 'fas fa-bolt',
            'color_class' => 'bg-purple-subtle text-purple',
            'badge_text'  => 'Super Pass',
            'titles' => [
                'student' => 'โครงงานได้รับการอนุมัติผ่านพิเศษ (100%)',
                'teacher' => 'โครงงานผ่านการอนุมัติพิเศษโดยผู้ดูแลระบบ',
                'officer' => 'โครงงานผ่านการอนุมัติพิเศษโดยผู้ดูแลระบบ',
                'admin'   => 'อนุมัติพิเศษ Super Pass 100% สำเร็จ',
            ],
            'messages' => [
                'student' => 'ผู้ดูแลระบบได้อนุมัติผ่านโครงงานสมบูรณ์ทันที',
                'teacher' => 'ผู้ดูแลระบบได้ดำเนินการ Super Pass ให้โครงงานนี้สำเร็จ 100%',
                'officer' => 'โครงงานนี้ได้รับการอนุมัติข้ามขั้นตอนโดยแอดมิน',
                'admin'   => 'ข้ามขั้นตอนทั้งหมดและปรับสถานะโครงงานเป็นผ่านสมบูรณ์ 100%',
            ],
        ],

        // 9. แอดมินแก้ไขข้อมูลหรือเปลี่ยนสถานะโครงงาน
        'project_updated' => [
            'icon'        => 'fas fa-edit',
            'color_class' => 'bg-info-subtle text-info-emphasis',
            'badge_text'  => 'อัปเดตโครงงาน',
            'titles' => [
                'student' => 'ข้อมูลหรือสถานะโครงงานของคุณถูกอัปเดต',
                'teacher' => 'ข้อมูลหรือสถานะโครงงานในความดูแลถูกอัปเดต',
                'officer' => 'มีการแก้ไขข้อมูลโครงงานในระบบ',
                'admin'   => 'แก้ไขข้อมูลโครงงานเรียบร้อย',
            ],
            'messages' => [
                'student' => 'ผู้ดูแลระบบได้อัปเดตข้อมูลหรือสถานะโครงงานของคุณ กรุณาตรวจสอบรายละเอียด',
                'teacher' => 'ผู้ดูแลระบบได้แก้ไขรายละเอียดหรือสถานะของโครงงานในความดูแลของคุณ',
                'officer' => 'มีการปรับปรุงรายละเอียดหรือสถานะโครงงานโดยผู้ดูแลระบบ',
                'admin'   => 'บันทึกการแก้ไขข้อมูลโครงงานเรียบร้อยแล้ว',
            ],
        ],

        // 10. รีเซ็ตสถานะโครงงานกลับไปเป็นแบบร่าง
        'project_reset' => [
            'icon'        => 'fas fa-redo-alt',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'รีเซ็ตโครงงาน',
            'titles' => [
                'student' => 'โครงงานของคุณถูกรีเซ็ตกลับไปเป็นแบบร่าง',
                'teacher' => 'โครงงานในความดูแลถูกรีเซ็ตสถานะ',
                'officer' => 'รีเซ็ตสถานะโครงงานเรียบร้อย',
                'admin'   => 'รีเซ็ตสถานะโครงงานเรียบร้อย',
            ],
            'messages' => [
                'student' => 'เจ้าหน้าที่ได้รีเซ็ตสถานะโครงงานกลับเป็นแบบร่างเพื่อให้เริ่มต้นส่งตรวจใหม่',
                'teacher' => 'เจ้าหน้าที่ได้รีเซ็ตสถานะโครงงานกลับไปเป็นแบบร่าง (Draft)',
                'officer' => 'รีเซ็ตสถานะโครงงานกลับเป็นแบบร่างเรียบร้อยแล้ว',
                'admin'   => 'รีเซ็ตสถานะโครงงานกลับเป็นแบบร่างเรียบร้อยแล้ว',
            ],
        ],

        // 11. ยกเลิกโครงงาน
        'project_cancelled' => [
            'icon'        => 'fas fa-ban',
            'color_class' => 'bg-danger-subtle text-danger',
            'badge_text'  => 'ยกเลิกโครงงาน',
            'titles' => [
                'student' => 'โครงงานของคุณถูกยกเลิกในระบบ',
                'teacher' => 'โครงงานในความดูแลถูกยกเลิก',
                'officer' => 'ยกเลิกโครงงานเรียบร้อย',
                'admin'   => 'ยกเลิกโครงงานเรียบร้อย',
            ],
            'messages' => [
                'student' => 'โครงงานของคุณถูกเปลี่ยนสถานะเป็นยกเลิก กรุณาติดต่ออาจารย์ที่ปรึกษาหรือเจ้าหน้าที่',
                'teacher' => 'โครงงานในความดูแลถูกเปลี่ยนสถานะเป็นยกเลิกในระบบ',
                'officer' => 'เปลี่ยนสถานะโครงงานเป็นยกเลิกเรียบร้อยแล้ว',
                'admin'   => 'เปลี่ยนสถานะโครงงานเป็นยกเลิกเรียบร้อยแล้ว',
            ],
        ],

        // 12. แอดมินแก้ไขข้อมูลบัญชี / สิทธิ์ / สถานะการใช้งาน
        'account_updated' => [
            'icon'        => 'fas fa-user-cog',
            'color_class' => 'bg-warning-subtle text-warning-emphasis',
            'badge_text'  => 'อัปเดตบัญชี',
            'titles' => [
                'student' => 'ข้อมูลบัญชีนักศึกษาของคุณถูกอัปเดต',
                'teacher' => 'ข้อมูลบัญชีหรือสิทธิ์การใช้งานของคุณถูกอัปเดต',
                'officer' => 'ข้อมูลบัญชีหรือสิทธิ์การใช้งานของคุณถูกอัปเดต',
                'admin'   => 'ข้อมูลบัญชีผู้ใช้งานถูกอัปเดต',
            ],
            'messages' => [
                'student' => 'ผู้ดูแลระบบได้แก้ไขข้อมูลส่วนตัวหรือสถานะบัญชีของคุณ กรุณาตรวจสอบความถูกต้อง',
                'teacher' => 'ผู้ดูแลระบบได้แก้ไขข้อมูลส่วนตัว รหัสผ่าน หรือสิทธิ์การใช้งานของคุณ',
                'officer' => 'ผู้ดูแลระบบได้แก้ไขข้อมูลส่วนตัว รหัสผ่าน หรือสิทธิ์การใช้งานของคุณ',
                'admin'   => 'บันทึกการเปลี่ยนแปลงข้อมูลบัญชีผู้ใช้งานเรียบร้อยแล้ว',
            ],
        ],

        // 13. ยินดีต้อนรับบัญชีอาจารย์ / เจ้าหน้าที่ใหม่
        'staff_welcome' => [
            'icon'        => 'fas fa-user-plus',
            'color_class' => 'bg-success-subtle text-success',
            'badge_text'  => 'บัญชีใหม่',
            'titles' => [
                'student' => 'ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject',
                'teacher' => 'ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject (อาจารย์)',
                'officer' => 'ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject (เจ้าหน้าที่)',
                'admin'   => 'สร้างบัญชีอาจารย์/เจ้าหน้าที่ใหม่สำเร็จ',
            ],
            'messages' => [
                'student' => 'บัญชีของคุณพร้อมใช้งานแล้ว',
                'teacher' => 'ผู้ดูแลระบบได้สร้างบัญชีอาจารย์ของคุณเรียบร้อยแล้ว สามารถเริ่มตรวจและอนุมัติโครงงานได้ทันที',
                'officer' => 'ผู้ดูแลระบบได้สร้างบัญชีเจ้าหน้าที่ของคุณเรียบร้อยแล้ว สามารถตรวจสอบโครงงานในระบบได้ทันที',
                'admin'   => 'เพิ่มบัญชีอาจารย์/เจ้าหน้าที่ใหม่เข้าสู่ระบบเรียบร้อยแล้ว',
            ],
        ],

        // 14. ความคิดเห็นใหม่ในเอกสาร Collabora
        'doc_comment' => [
            'icon'        => 'fas fa-comment-dots',
            'color_class' => 'bg-primary-subtle text-primary',
            'badge_text'  => 'คอมเมนต์ใหม่',
            'titles' => [
                'student' => 'มีความคิดเห็นใหม่ในเอกสารโครงงานของคุณ',
                'teacher' => 'นักศึกษาแสดงความคิดเห็นใหม่ในเอกสารโครงงาน',
                'officer' => 'มีความคิดเห็นใหม่ในเอกสารโครงงาน',
                'admin'   => 'มีความคิดเห็นใหม่ในเอกสารโครงงาน',
            ],
            'messages' => [
                'student' => 'อาจารย์หรือเจ้าหน้าที่ได้เพิ่มความคิดเห็นในเอกสารโครงงานของคุณ กรุณาเปิดอ่าน',
                'teacher' => 'นักศึกษาได้เพิ่มหรือตอบกลับความคิดเห็นในเอกสารโครงงานในความดูแลของคุณ',
                'officer' => 'มีการเพิ่มความคิดเห็นใหม่ในเอกสารโครงงาน',
                'admin'   => 'มีการเพิ่มความคิดเห็นใหม่ในเอกสารโครงงาน',
            ],
        ],
    ];

    $currentRoleConfig = $roleConfigs[$currentRole] ?? $roleConfigs['admin'];
@endphp

{{-- =========================================================
     บล็อกที่ 4: สไตล์ตกแต่ง (CSS) รองรับทุกอุปกรณ์ (Rule 6, 7, 11)
     ========================================================= --}}
<style>
    .notify-wrapper {
        position: relative;
        user-select: none;
    }

    /* ปุ่มกดไอคอนกระดิ่ง */
    .notify-trigger {
        background-color: #ffffff;
        border: 1.5px solid #dee2e6;
        border-radius: 50%;
        width: 38px;
        height: 38px;
        cursor: pointer;
        font-size: 15px;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        outline: none;
        position: relative;
    }

    .notify-trigger:hover {
        border-color: #86b7fe;
        color: #2563eb;
        background-color: #f8fafc;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.06);
    }

    .notify-wrapper.open .notify-trigger,
    .notify-trigger:focus {
        border-color: #91bdff;
        color: #2563eb;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.22);
    }

    /* ป้ายตัวเลขสีแดงกระพริบเบาๆ บนหัวกระดิ่ง */
    .notify-badge {
        position: absolute;
        top: -3px;
        right: -3px;
        background-color: #ef4444;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        min-width: 18px;
        height: 18px;
        border-radius: 10px;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 0 4px;
        border: 2px solid #ffffff;
        box-shadow: 0 1px 4px rgba(239, 68, 68, 0.4);
        line-height: 1;
        animation: pulseBadge 2s infinite;
    }

    @keyframes pulseBadge {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    /* แผง Dropdown แจ้งเตือนที่สไลด์ลงมา */
    .notify-menu {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 370px;
        max-width: 90vw;
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 16px;
        box-shadow: 0 14px 35px rgba(0, 0, 0, 0.12);
        z-index: 1060;
        padding: 0;
        margin: 0;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px) scale(0.97);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        pointer-events: none;
        overflow: hidden;
    }

    .notify-wrapper.open .notify-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    .notify-header {
        padding: 12px 16px;
        background-color: #f8fafc;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    /* ปุ่มกดทำเครื่องหมายว่าอ่านแล้วทั้งหมด */
    .btn-mark-all-read {
        background: transparent;
        border: none;
        color: #2563eb;
        font-size: 11.5px;
        font-weight: 500;
        cursor: pointer;
        padding: 4px 8px;
        min-height: 34px;
        white-space: nowrap;
        flex-shrink: 0;
        border-radius: 6px;
        transition: all 0.15s ease;
    }
    .btn-mark-all-read:hover {
        background-color: #dbeafe;
        color: #1d4ed8;
    }

    .notify-tabs {
        display: flex;
        background-color: #f1f5f9;
        padding: 3px;
        border-bottom: 1px solid #e2e8f0;
    }
    .notify-tab-btn {
        flex: 1;
        text-align: center;
        padding: 8px 4px;
        min-height: 38px;
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        border: none;
        background: transparent;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .notify-tab-btn.active {
        background-color: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        font-weight: 600;
    }

    .notify-list {
        max-height: min(380px, calc(100vh - 170px));
        max-height: min(380px, calc(100dvh - 170px));
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    .notify-list::-webkit-scrollbar {
        width: 5px;
    }
    .notify-list::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 4px;
    }

    .notify-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border-bottom: 1px solid #f8fafc;
        text-decoration: none;
        color: #334155;
        transition: background-color 0.15s ease;
        position: relative;
        cursor: pointer;
    }
    .notify-item:hover {
        background-color: #f8fafc;
        color: #0f172a;
    }
    .notify-item.unread {
        background-color: #f0f7ff;
    }
    .notify-item.unread:hover {
        background-color: #e0effe;
    }

    .notify-icon-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }

    .notify-unread-dot {
        width: 8px;
        height: 8px;
        background-color: #2563eb;
        border-radius: 50%;
        flex-shrink: 0;
        margin-top: 6px;
    }

    .notify-footer {
        padding: 8px 12px;
        background-color: #f8fafc;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* รองรับโทรศัพท์มือถือและ iPad ทุกขนาดหน้าจอ (Rule 6) */
    @media (max-width: 767.98px) {
        .notify-menu {
            position: fixed;
            top: 64px;
            left: 10px;
            right: 10px;
            width: auto;
            max-width: calc(100vw - 20px);
        }
    }
</style>

{{-- =========================================================
     บล็อกที่ 5: โครงสร้าง HTML กล่องกระดิ่งแจ้งเตือน
     ========================================================= --}}
<div class="notify-wrapper" id="notifyWrapper">
    {{-- ปุ่มกระดิ่ง Trigger --}}
    <div class="notify-trigger" id="notifyTrigger" tabindex="0" role="button" title="การแจ้งเตือน ({{ $currentRoleLabel }})">
        <i class="fas fa-bell"></i>
        <span class="notify-badge" id="notifyBadge">0</span>
    </div>

    {{-- แผงเมนูแจ้งเตือน Dropdown Panel --}}
    <div class="notify-menu" id="notifyMenu">
        {{-- ส่วนหัวกล่อง: แสดงชื่อการแจ้งเตือน, Badge สถานะ และปุ่มอ่านทั้งหมด (นำกลับมาตามคำสั่ง) --}}
        <div class="notify-header">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <i class="fas fa-bell text-primary" style="font-size: 13px;"></i>
                <span class="fw-bold text-dark" style="font-size: 13.5px;">การแจ้งเตือน</span>
                <span class="badge {{ $currentRoleConfig['badge_class'] }} rounded-pill px-2 py-0.5" style="font-size: 10px;">
                    {{ $currentRoleLabel }}
                </span>
                <span class="badge bg-danger text-white rounded-pill px-1.5 py-0.5" id="notifyUnreadCountBadge" style="font-size: 9.5px; display: none;">0 ใหม่</span>
            </div>
            <button type="button" class="btn-mark-all-read" id="btnMarkAllRead" title="คลิกเพื่อทำเครื่องหมายว่าอ่านแล้วทั้งหมด">
                <i class="fas fa-check-double me-1"></i>อ่านทั้งหมด
            </button>
        </div>

        {{-- แท็บสลับการแสดงผล (ยังไม่อ่านอยู่ฝั่งซ้าย, ทั้งหมดอยู่ฝั่งขวา) --}}
        <div class="notify-tabs">
            <button type="button" class="notify-tab-btn active" data-filter="unread">ยังไม่อ่าน</button>
            <button type="button" class="notify-tab-btn" data-filter="all">ทั้งหมด</button>
        </div>

        {{-- รายการแจ้งเตือน --}}
        <div class="notify-list" id="notifyList">
            <div class="p-4 text-center text-muted" id="notifyEmptyState">
                <i class="fas fa-bell-slash text-secondary opacity-50 fa-2x mb-2 d-block"></i>
                <div class="small fw-medium text-secondary">{{ $currentRoleConfig['empty_title'] }}</div>
                <div class="text-muted mt-0.5" style="font-size: 11px;">{{ $currentRoleConfig['empty_desc'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- =========================================================
     บล็อกที่ 6: สคริปต์ควบคุมการทำงาน (Pure Vanilla JS)
     ========================================================= --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const notifyWrapper     = document.getElementById('notifyWrapper');
    const notifyTrigger     = document.getElementById('notifyTrigger');
    const notifyBadge       = document.getElementById('notifyBadge');
    const notifyUnreadBadge = document.getElementById('notifyUnreadCountBadge');
    const notifyList        = document.getElementById('notifyList');
    const btnMarkAllRead    = document.getElementById('btnMarkAllRead');
    const tabBtns           = document.querySelectorAll('.notify-tab-btn');

    // ส่งค่า Config ของ Role และเทมเพลตจาก PHP มายัง JS
    const userRole        = <?= json_encode($currentRole) ?>;
    const notifyTemplates = <?= json_encode($notifyTemplates) ?>;
    const roleConfig      = <?= json_encode($currentRoleConfig) ?>;

    let notificationsData = [];
    let currentFilter     = 'unread'; // ค่าเริ่มต้น: อยู่ที่แท็บ 'ยังไม่อ่าน' ทางซ้าย

    if (!notifyWrapper || !notifyTrigger) return;

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 1: จัดการเปิด/ปิด Dropdown กระดิ่ง
    // ทำงานก่อน: เมื่อผู้ใช้คลิกที่ไอคอนกระดิ่งบน Navbar
    // การทำงาน: สลับเปิด/ปิดกล่องแจ้งเตือน โดยคงสถานะตัวเลขแจ้งเตือนไว้ตามปกติ (ไม่หายอัตโนมัติ)
    // ส่งผลต่อ: สลับการมองเห็นของเมนูกระดิ่ง
    // -------------------------------------------------------------------------
    notifyTrigger.addEventListener('click', function (e) {
        e.stopPropagation();
        
        // ปิดเมนูโปรไฟล์ก่อนเพื่อไม่ให้ทับซ้อนกัน (Rule 7)
        const userProfileWrapper = document.getElementById('userProfileWrapper');
        if (userProfileWrapper) {
            userProfileWrapper.classList.remove('open');
        }

        notifyWrapper.classList.toggle('open');
    });

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 2: คลิกพื้นที่ภายนอกเพื่อปิด Dropdown
    // ทำงานก่อน: เมื่อผู้ใช้คลิกเมาส์ที่จุดอื่นบนหน้าจอ
    // การทำงาน: ปิดกล่องแจ้งเตือน
    // -------------------------------------------------------------------------
    document.addEventListener('click', function (e) {
        if (!notifyWrapper.contains(e.target)) {
            notifyWrapper.classList.remove('open');
        }
    });

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 3: กดปุ่ม ESC เพื่อปิด Dropdown
    // ทำงานก่อน: เมื่อผู้ใช้กดคีย์บอร์ดปุ่ม Escape
    // การทำงาน: ปิดกล่องแจ้งเตือนทันที
    // -------------------------------------------------------------------------
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            notifyWrapper.classList.remove('open');
        }
    });

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 4: สลับแท็บ กรอง 'ยังไม่อ่าน' / 'ทั้งหมด'
    // ทำงานก่อน: เมื่อผู้ใช้คลิกเลือกแท็บด้านบน
    // การทำงาน: เปลี่ยนคลาส active และเรนเดอร์รายการตามตัวกรองที่เลือก
    // ส่งผลต่อไปยัง: ฟังก์ชัน renderNotifications()
    // -------------------------------------------------------------------------
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            renderNotifications();
        });
    });

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 5: ปุ่มคลิก 'อ่านทั้งหมด' (นำกลับมาตามคำสั่ง)
    // ทำงานก่อน: เมื่อผู้ใช้คลิกปุ่ม 'อ่านทั้งหมด' ที่มุมขวาบนของหัวกล่อง
    // การทำงาน: ปรับสถานะรายการทั้งหมดในเครื่องเป็นอ่านแล้ว (is_read = 1), 
    //             ล้างตัวเลขแจ้งเตือนสีแดงออก และส่งบันทึกไปยังเซิร์ฟเวอร์
    // ส่งผลต่อไปยัง: updateBadge(), renderNotifications() และ POST /notifications/mark-all-read
    // -------------------------------------------------------------------------
    if (btnMarkAllRead) {
        btnMarkAllRead.addEventListener('click', function () {
            notificationsData.forEach(item => item.is_read = 1);
            updateBadge();
            renderNotifications();

            // ส่งคำขอมาร์กอ่านทั้งหมดไปยังเซิร์ฟเวอร์
            fetch('{{ url("/notifications/mark-all-read") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ ids: notificationsData.map(i => i.id) })
            }).catch(() => {});
        });
    }

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 6: แปลงข้อความและหัวข้อให้ตรงกับ Role ของผู้ใช้งานปัจจุบัน
    // ทำงานก่อน: ถูกเรียกใช้ภายใน renderNotifications() ตอนวนลูปแต่ละรายการ
    // การทำงาน: แมปประเภทเหตุการณ์ (submission, revision, approved ฯลฯ) เข้ากับเทมเพลตของ Role
    // ส่งผลต่อไปยัง: คืนค่า object { title, message, icon, colorClass, badgeText }
    // -------------------------------------------------------------------------
    function resolveContentByRole(item) {
        const type = item.type || item.info_send || 'default';
        const template = notifyTemplates[type];

        let title   = item.title;
        let message = item.message;
        let icon    = 'fas fa-bell';
        let color   = 'bg-info-subtle text-info-emphasis';
        let badge   = 'แจ้งเตือน';

        if (template) {
            icon  = template.icon || icon;
            color = template.color_class || color;
            badge = template.badge_text || badge;

            // หากในฐานข้อมูลไม่ได้เจาะจงข้อความมา ให้ดึงข้อความประจำ Role ของผู้ใช้นั้นๆ จาก Config
            if (!title && template.titles) {
                title = template.titles[userRole] || template.titles['admin'] || 'แจ้งเตือนโครงงาน';
            }
            if (!message && template.messages) {
                message = template.messages[userRole] || template.messages['admin'] || '';
            }
        }

        return {
            title: title || 'แจ้งเตือนโครงงาน',
            message: message || (item.project_name ? `โครงงาน: ${item.project_name}` : ''),
            icon: icon,
            colorClass: color,
            badgeText: badge
        };
    }

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 7: ฟังก์ชันเรนเดอร์รายการแจ้งเตือนลงในกล่อง HTML
    // ทำงานก่อน: เรียกเมื่อดึงข้อมูลเสร็จ, สลับแท็บ, หรือคลิกอ่านแจ้งเตือน
    // การทำงาน: กรองรายการตาม currentFilter ('unread' หรือ 'all') และสร้าง HTML รายการ
    // ส่งผลต่อไปยัง: อัปเดตเนื้อหาใน DOM notifyList
    // -------------------------------------------------------------------------
    function renderNotifications() {
        const filtered = currentFilter === 'unread' 
            ? notificationsData.filter(item => !item.is_read)
            : notificationsData;

        if (!filtered || filtered.length === 0) {
            notifyList.innerHTML = `
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-bell-slash text-slate-300 fa-2x mb-2 d-block"></i>
                    <div class="small fw-medium text-secondary">
                        ${currentFilter === 'unread' ? 'ไม่มีรายการที่ยังไม่อ่าน' : (roleConfig.empty_title || 'ไม่มีการแจ้งเตือนในขณะนี้')}
                    </div>
                    <div class="text-muted mt-0.5" style="font-size: 11px;">
                        ${roleConfig.empty_desc || 'รายการแจ้งเตือนการส่งเล่มและอนุมัติจะปรากฏที่นี่'}
                    </div>
                </div>
            `;
            return;
        }

        let html = '';
        filtered.forEach(item => {
            const isUnread = !item.is_read;
            const content = resolveContentByRole(item);

            html += `
                <div class="notify-item ${isUnread ? 'unread' : ''}" onclick="handleNotificationClick('${item.id}', '${item.url || '#'}')">
                    <div class="notify-icon-circle ${content.colorClass}">
                        <i class="${content.icon}"></i>
                    </div>
                    <div class="flex-grow-1 pe-1" style="min-width: 0;">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-0.5">
                            <span class="fw-semibold text-dark" style="font-size: 12.5px; white-space: normal; word-break: break-word; line-height: 1.35;">${content.title}</span>
                            <span class="badge ${content.colorClass} border flex-shrink-0" style="font-size: 9.5px; padding: 1px 6px;">${content.badgeText}</span>
                        </div>
                        <div class="text-secondary small" style="font-size: 11.5px; white-space: normal; word-break: break-word; line-height: 1.4;">${content.message}</div>
                        <div class="text-muted mt-1 d-flex align-items-center gap-1" style="font-size: 10.5px;">
                            <i class="far fa-clock"></i>
                            <span>${item.time_ago || item.created_at || '-'}</span>
                            ${item.sender_name ? `<span>• โดย ${item.sender_name}</span>` : ''}
                        </div>
                    </div>
                    ${isUnread ? '<div class="notify-unread-dot" title="ยังไม่อ่าน"></div>' : ''}
                </div>
            `;
        });
        notifyList.innerHTML = html;
    }

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 8: อัปเดตตัวเลข Badge สีแดงบนหัวกระดิ่ง และในหัวกล่องแจ้งเตือน
    // ทำงานก่อน: ถูกเรียกหลังดึงข้อมูลแจ้งเตือน (fetch) หรือเมื่อคลิกอ่าน
    // การทำงาน: นับจำนวนรายการที่ยังไม่อ่าน (!is_read) และแสดงผลตัวเลขสีแดงคงไว้จนกว่าจะกดอ่าน
    // -------------------------------------------------------------------------
    function updateBadge() {
        const unreadCount = notificationsData.filter(item => !item.is_read).length;
        if (unreadCount > 0) {
            notifyBadge.textContent = unreadCount > 99 ? '99+' : unreadCount;
            notifyBadge.style.display = 'flex';
            if (notifyUnreadBadge) {
                notifyUnreadBadge.textContent = `${unreadCount} ใหม่`;
                notifyUnreadBadge.style.display = 'inline-block';
            }
        } else {
            notifyBadge.style.display = 'none';
            if (notifyUnreadBadge) {
                notifyUnreadBadge.style.display = 'none';
            }
        }
    }

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 9: เมื่อคลิกที่รายการแจ้งเตือนแต่ละอัน
    // ทำงานก่อน: ผู้ใช้คลิกเลือกรายการแจ้งเตือนใดๆ ในกล่อง
    // การทำงาน: ปรับสถานะเป็นอ่านแล้ว, ยิงบันทึกไปยังเซิร์ฟเวอร์, และเปิดหน้าเอกสาร
    // ส่งผลต่อไปยัง: นำทางไปยัง URL ของโครงงานนั้นๆ ทันที
    // -------------------------------------------------------------------------
    window.handleNotificationClick = function(id, url) {
        const target = notificationsData.find(item => item.id == id);
        if (target) {
            target.is_read = 1;
            updateBadge();
            renderNotifications();
        }

        // ยิงอัปเดตเป็นอ่านแล้วไปยังเซิร์ฟเวอร์
        fetch('{{ url("/notifications/mark-read") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ id: id })
        }).catch(() => {});

        if (url && url !== '#') {
            window.location.href = url;
        }
    };

    // -------------------------------------------------------------------------
    // ฟังก์ชันที่ 10: ดึงข้อมูลแจ้งเตือนจาก Server (Fetch API)
    // ทำงานก่อน: ทำงานอัตโนมัติเมื่อหน้าเว็บโหลดเสร็จสมบูรณ์
    // การทำงาน: ยิง GET ไปที่ /notifications/list แล้วรับ JSON มาเก็บใน notificationsData
    // ส่งผลต่อไปยัง: เรียก updateBadge() และ renderNotifications() เพื่อแสดงผล
    // -------------------------------------------------------------------------
    function fetchNotifications() {
        fetch('{{ url("/notifications/list") }}')
            .then(res => res.json())
            .then(data => {
                if (data && Array.isArray(data.notifications)) {
                    notificationsData = data.notifications;
                    updateBadge();
                    renderNotifications();
                }
            })
            .catch(() => {
                // หากเซิร์ฟเวอร์ตอบกลับไม่สำเร็จ จะแสดง Empty State ที่ปลอดภัย
            });
    }

    // เริ่มทำงานดึงข้อมูลแจ้งเตือนทันที
    fetchNotifications();
});
</script>
@endif
