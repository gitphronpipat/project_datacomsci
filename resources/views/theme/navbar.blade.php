<style>
    #sidebarToggleBtn:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    /* =========================================================
       Smooth User Profile Dropdown (สไตล์และแอนิเมชันแบบเดียวกับ custom_select)
       ========================================================= */
    .user-profile-wrapper {
        position: relative;
        user-select: none;
    }

    /* กล่องปุ่มกดโปรไฟล์ (Trigger) */
    .user-profile-trigger {
        background-color: #ffffff;
        border: 1.5px solid #dee2e6;
        border-radius: 50px;
        padding: 0.35rem 0.9rem 0.35rem 0.45rem;
        cursor: pointer;
        font-size: 14px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        outline: none;
    }

    /* เอฟเฟกต์ตอนนำเมาส์ไปชี้กล่อง (Hover) */
    .user-profile-trigger:hover {
        border-color: #86b7fe;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.06);
    }

    /* เมื่อเปิดเมนูออก: ขอบเรืองแสงสีฟ้าแบบเดียวกับ custom_select */
    .user-profile-wrapper.open .user-profile-trigger,
    .user-profile-trigger:focus {
        border-color: #91bdff;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.22);
    }

    /* วงกลมไอคอนผู้ใช้ */
    .user-avatar-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        border: 1px solid #bfdbfe;
        flex-shrink: 0;
        overflow: hidden;
    }

    /* ลูกศรชี้ลง หมุนกลับด้าน 180 องศาแบบสมูท */
    .user-profile-arrow {
        font-size: 11px;
        color: #6c757d;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), color 0.2s ease;
    }

    .user-profile-wrapper.open .user-profile-arrow {
        transform: rotate(180deg);
        color: #0d6efd;
    }

    /* ========================================================
     * บล็อกการทำงาน: กล่องเมนูดรอปดาวน์ผู้ใช้งาน (Profile Dropdown Menu)
     * ลำดับการทำงาน:
     * 1. ซ่อนเมนูไว้เป็นค่าเริ่มต้น (opacity: 0, visibility: hidden)
     * 2. เมื่อผู้ใช้คลิก trigger (.open) จะแสดงเมนูปรากฏขึ้นมาอย่างนุ่มนวล โดยไม่ขยับ/เด้งตำแหน่ง
     * ======================================================== */
    .user-profile-menu {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 235px;
        max-width: calc(100vw - 20px);
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
        z-index: 1050;
        padding: 6px;
        list-style: none;
        margin: 0;

        /* สถานะซ่อน: จางหายแบบเรียบ ไม่มีการเลื่อนหรือย่อขยายตำแหน่ง (ไม่เด้ง) */
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.15s ease, visibility 0.15s ease;
        pointer-events: none;
    }

    /* สถานะเปิด: ปรากฏขึ้นมาตรงตำแหน่งเดิมทันที ไม่มีการกระตุกหรือเด้ง */
    .user-profile-wrapper.open .user-profile-menu {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    /* กล่องข้อมูลด้านบนของเมนู */
    .user-profile-header {
        padding: 7px 12px;
        background-color: #f8fafc;
        border-radius: 8px;
        border: 1px solid #f1f5f9;
        margin-bottom: 4px;
    }

    /* ========================================================
     * บล็อกการทำงาน: แถบรายการเมนูย่อย (Profile Menu Items)
     * ลำดับการทำงาน:
     * 1. แสดงตัวเลือกพร้อมไอคอนและข้อความใน padding ที่คงที่ (12px)
     * 2. เมื่อนำเมาส์ไปชี้ (:hover) จะเปลี่ยนแค่สีพื้นหลังอย่างนุ่มนวล ไม่มีการขยับขยาย padding-left ให้กระตุก/เด้ง
     * ======================================================== */
    .user-profile-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        font-size: 14px;
        font-weight: 500;
        color: #334155;
        border-radius: 6px;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .user-profile-item:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    /* เมนูออกจากระบบ (สีแดง) */
    .user-profile-item.logout-item {
        color: #dc2626;
    }

    .user-profile-item.logout-item:hover {
        background-color: #fef2f2;
        color: #b91c1c;
    }

    /* ========================================================
     * บล็อกการทำงาน: เมนูสลับกลับสู่แอดมินในโหมดสวมสิทธิ์ (Impersonate Menu Item)
     * ลำดับการทำงาน:
     * 1. กำหนดสีหลักเป็นสีส้ม Amber #f59e0b ทั้งไอคอนและตัวหนังสือ เพื่อให้คมชัด อ่านง่าย ไม่ซีดเหมือน text-warning
     * 2. เมื่อนำเมาส์ไปชี้ (:hover) จะเปลี่ยนพื้นหลังเป็น #fffbeb (Amber 50) และตัวหนังสือเข้มขึ้นเป็น #d97706
     * ======================================================== */
    .user-profile-item.impersonate-item {
        color: #f59e0b;
    }

    .user-profile-item.impersonate-item:hover {
        background-color: #fffbeb;
        color: #d97706;
    }

    .user-menu-divider {
        height: 1px;
        background-color: #f1f5f9;
        margin: 5px 0;
    }

    /* ========================================================
     * โหมดสวมสิทธิ์ (Admin Impersonation Pill Badge)
     * ออกแบบสไตล์ Minimal Enterprise คลีน สบายตา เข้ากับ Navbar สีขาว
     * ======================================================== */
    .impersonate-badge-nav {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background-color: #fffaf5;
        border: 1px solid #fed7aa;
        border-radius: 50px;
        padding: 3px 5px 3px 12px;
        box-shadow: 0 1px 2px rgba(234, 88, 12, 0.05);
        transition: all 0.2s ease;
    }

    .impersonate-badge-nav:hover {
        border-color: #f97316;
        box-shadow: 0 2px 6px rgba(234, 88, 12, 0.12);
    }

    /* จุดไฟสถานะกระพริบ (Live Pulsing Indicator) */
    .impersonate-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #ea580c;
        box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.2);
        animation: pulseOrange 2s infinite ease-in-out;
        flex-shrink: 0;
    }

    @keyframes pulseOrange {
        0% {
            box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.4);
        }

        70% {
            box-shadow: 0 0 0 5px rgba(234, 88, 12, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(234, 88, 12, 0);
        }
    }

    .impersonate-text {
        font-size: 13px;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .impersonate-name {
        font-weight: 600;
        color: #0f172a;
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .impersonate-role-pill {
        font-size: 11px;
        font-weight: 500;
        color: #c2410c;
        background: #ffedd5;
        padding: 1px 8px;
        border-radius: 12px;
        white-space: nowrap;
    }

    /* ปุ่มสลับกลับสู่แอดมิน */
    .impersonate-btn-return {
        background-color: #ea580c;
        color: #ffffff !important;
        border: none;
        border-radius: 50px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1.3;
    }

    .impersonate-btn-return:hover {
        background-color: #c2410c;
        color: #ffffff !important;
        transform: translateY(-0.5px);
        box-shadow: 0 2px 5px rgba(234, 88, 12, 0.25);
    }

    /* ปุ่มกลับเข้าสู่การจัดทำเอกสาร สไตล์เดียวกับปุ่มในภาพตัวอย่าง (สีน้ำเงิน ขอบมน 8px) */
    .btn-return-workspace {
        background-color: #2563eb;
        color: #ffffff !important;
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 13.5px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.18s ease;
        white-space: nowrap;
        line-height: 1.35;
        box-shadow: 0 1px 3px rgba(37, 99, 235, 0.25);
    }

    .btn-return-workspace:hover {
        background-color: #1d4ed8;
        color: #ffffff !important;
        transform: translateY(-0.5px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.35);
    }

    .btn-return-workspace:active {
        transform: translateY(0);
    }

    /* ปุ่มเข้าสู่ระบบ สไตล์เดียวกับปุ่มในภาพตัวอย่าง */
    .btn-nav-login {
        background-color: #2563eb;
        color: #ffffff !important;
        border: none;
        border-radius: 8px;
        padding: 6px 16px;
        font-size: 13.5px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.18s ease;
        white-space: nowrap;
        line-height: 1.35;
        box-shadow: 0 1px 3px rgba(37, 99, 235, 0.25);
    }

    .btn-nav-login:hover {
        background-color: #1d4ed8;
        color: #ffffff !important;
        transform: translateY(-0.5px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.35);
    }

    .btn-nav-login:active {
        transform: translateY(0);
    }

    /* =========================================================
       Responsive Navbar สำหรับมือถือ (360px–430px) และ iPad (768px)
       ========================================================= */
    .navbar-toggle-box {
        width: 70px;
        height: 60px;
        flex-shrink: 0;
    }

    .app-navbar-brand {
        margin-left: 20px;
        letter-spacing: 0.16em;
        font-weight: 600;
        font-size: 0.95rem;
        color: #0f172a;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    @media (max-width: 991.98px) {
        .navbar-toggle-box {
            width: 52px;
        }
        .app-navbar-brand {
            margin-left: 6px;
            letter-spacing: 0.04em;
            font-size: 0.9rem;
        }
    }

    @media (max-width: 767.98px) {
        .navbar-toggle-box {
            width: 48px;
        }
        .user-profile-trigger {
            padding: 0.25rem 0.5rem 0.25rem 0.3rem;
            gap: 4px;
        }
        .user-profile-item {
            min-height: 44px;
            padding: 10px 12px;
        }
    }

    @media (max-width: 575.98px) {
        .app-navbar-brand {
            margin-left: 2px;
            letter-spacing: 0.01em;
            font-size: 0.85rem;
            padding-left: 0.25rem !important;
        }
        .btn-return-workspace,
        .btn-nav-login {
            padding: 6px 10px;
            font-size: 12.5px;
            gap: 4px;
        }
        .impersonate-badge-nav {
            padding: 3px 4px 3px 8px;
            gap: 6px;
        }
        .impersonate-btn-return {
            padding: 4px 9px;
            font-size: 11.5px;
        }
    }
</style>

<nav class="navbar navbar-expand bg-white p-0 pe-2 pe-md-4 border-bottom border-slate-200/70 sticky-top app-top-navbar"
    style="height: 60px; border-bottom: 1px solid #f1f5f9;">
    <div class="container-fluid p-0 d-flex align-items-center h-100">
        @php
            $isHomePage = request()->is('/');
            $isLoggedIn = session('logged_in') ? true : false;
            $userRole = session('role');
            $backToDashboardUrl = match ($userRole) {
                'admin' => url('/pc-csmju'),
                'teacher' => url('/teacher'),
                'officer' => url('/officer'),
                'student' => url('/student'),
                default => url('/login'),
            };
        @endphp

        <!-- กล่องสำหรับปุ่ม toggle sidebar: กว้าง 70px บน Desktop, 48px บนมือถือ -->
        @if (!$isHomePage)
            <div class="d-flex align-items-center justify-content-center navbar-toggle-box">
                <button class="btn btn-link border-0 p-0 d-flex align-items-center justify-content-center" type="button"
                    id="sidebarToggleBtn" title="พับ/ขยายเมนู" aria-label="เปิดปิดเมนู"
                    style="width: 40px; height: 40px; border-radius: 8px; color: #475569; text-decoration: none; transition: background 0.15s ease;">
                    <i class="fas fa-bars" id="toggleIcon"></i>
                </button>
            </div>
        @else
            <div class="ps-2 ps-md-4"></div>
        @endif

        <!-- โลโก้ / ชื่อระบบ -->
        <a class="navbar-brand me-auto ps-2 app-navbar-brand" href="{{ url('/') }}">
            <span class="d-none d-sm-inline">ฐานข้อมูลโครงงานและจัดทำรูปเล่ม</span>
            <span class="d-inline d-sm-none">CS-DocProject</span>
        </a>

        @php
            $navUserPic = session('profile_picture');
            if ($navUserPic) {
                if (session('role') === 'student') {
                    if (!str_contains($navUserPic, 'student')) {
                        $navUserPic = str_replace('profile_image/', 'profile_image/student/', $navUserPic);
                    }
                } elseif (!str_contains($navUserPic, 'teacherandofficer')) {
                    $navUserPic = str_replace('profile_image/', 'profile_image/teacherandofficer/', $navUserPic);
                }
            }
        @endphp

        <!-- ส่วนผู้ใช้งาน (Smooth Custom Dropdown สวยและสมูตแบบเดียวกับ custom_select) -->
        <div class="ms-auto d-flex align-items-center pe-1 pe-md-2 gap-1 gap-sm-2 flex-shrink-0">
            @if ($isLoggedIn)
                {{-- ถ้าอยู่ในหน้าแรกสาธารณะ: แสดงปุ่ม "กลับเข้าสู่การจัดทำเอกสาร" สไตล์เดียวกับปุ่มสลับกลับสู่แอดมิน --}}
                @if ($isHomePage)
                    <a href="{{ $backToDashboardUrl }}" class="btn-return-workspace"
                        title="กลับไปยังหน้าจัดการเอกสารและโครงงาน">
                        <i class="fas fa-file-signature"></i>
                        <span class="d-none d-sm-inline">กลับเข้าสู่การจัดทำเอกสาร</span>
                        <span class="d-inline d-sm-none">จัดการเอกสาร</span>
                    </a>
                @endif

                {{-- ป้ายแจ้งเตือนเมื่ออยู่ในโหมดสวมสิทธิ์ (User Impersonation Pill Badge) ภายใน Navbar --}}
                @if (session()->has('impersonator_admin') && session('role') !== 'admin')
                    @php
                        $adminOrig = session('impersonator_admin');
                        $currentRoleCode = session('role');
                        $currentRoleLabel = match ($currentRoleCode) {
                            'teacher' => 'อาจารย์',
                            'officer' => 'เจ้าหน้าที่',
                            'student' => 'นักศึกษา',
                            'admin' => 'ผู้ดูแลระบบ',
                            default => $currentRoleCode,
                        };
                    @endphp
                    <!-- ก้อนแสดงสถานะการสวมสิทธิ์ใน Navbar (Responsive รองรับทั้งมือถือ แท็บเล็ต เดสก์ท็อป) -->
                    <div class="impersonate-badge-nav">
                        <span class="impersonate-live-dot" title="กำลังใช้งานในโหมดสวมสิทธิ์"></span>
                        <span class="impersonate-text d-none d-lg-inline-flex">
                            <span>สวมสิทธิ์:</span>
                            <span class="impersonate-name" title="{{ session('name') }}">{{ session('name') }}</span>
                            <span class="impersonate-role-pill">{{ $currentRoleLabel }}</span>
                        </span>
                        <a href="{{ route('admin.stop_impersonate') }}" class="impersonate-btn-return"
                            title="สลับกลับสู่บัญชีแอดมิน (เดิม: {{ $adminOrig['name'] ?? 'Admin' }})">
                            <i class="fas fa-sign-out-alt"></i>
                            <span class="d-none d-sm-inline">กลับสู่แอดมิน</span>
                            <span class="d-inline d-sm-none">กลับแอดมิน</span>
                        </a>
                    </div>
                @else
                    @php
                        if (session()->has('impersonator_admin') && session('role') === 'admin') {
                            session()->forget('impersonator_admin');
                        }
                    @endphp
                @endif

                {{-- ปุ่มสลับโหมด อาจารย์ / เจ้าหน้าที่ <-> แอดมิน สำหรับผู้ที่ได้รับสิทธิ์ is_admin --}}
                @if (in_array(session('base_role'), ['teacher', 'officer']) && session('is_admin') && !session()->has('impersonator_admin') && !$isHomePage)
                    @php
                        $isOfficerBase = (session('base_role') === 'officer');
                        $baseRoleLabel = $isOfficerBase ? 'เจ้าหน้าที่' : 'อาจารย์';
                        $baseRoleIcon  = $isOfficerBase ? 'fa-user-tie' : 'fa-chalkboard-teacher';
                    @endphp
                    <a href="{{ route('role.switch_mode') }}"
                        class="btn btn-sm rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-medium"
                        style="font-size: 12px; {{ session('role') === 'admin' ? 'background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;' : 'background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;' }}"
                        title="{{ session('role') === 'admin' ? 'สลับกลับไปใช้งานโหมด' . $baseRoleLabel : 'สลับไปใช้งานโหมดผู้ดูแลระบบ (Admin)' }}">
                        <i class="fas {{ session('role') === 'admin' ? $baseRoleIcon : 'fa-user-shield' }}"></i>
                        <span class="d-none d-sm-inline">{{ session('role') === 'admin' ? 'สลับเป็น' . $baseRoleLabel : 'สลับเป็นแอดมิน' }}</span>
                    </a>
                @endif

                {{-- กล่องกระดิ่งแจ้งเตือนบน Navbar (แสดงสำหรับทุกสิทธิ์ที่ล็อกอิน ยกเว้นหน้าแรกสาธารณะ) --}}
                @if (session('logged_in') && !$isHomePage)
                    @include('theme.boxnotify')
                @endif

                <div class="user-profile-wrapper" id="userProfileWrapper">
                    <div class="user-profile-trigger" id="userProfileTrigger" tabindex="0" role="button"
                        title="เมนูผู้ใช้งาน">
                        <div class="user-avatar-circle">
                            @if (!empty($navUserPic) && file_exists(public_path($navUserPic)))
                                <img src="{{ asset($navUserPic) }}" alt="Avatar" class="w-100 h-100"
                                    style="object-fit: cover;">
                            @else
                                <i class="fa-solid fa-user"></i>
                            @endif
                        </div>
                        <span class="fw-semibold text-slate-800 text-truncate d-none d-md-inline" style="max-width: 140px;">
                            {{ session('name') ?? (session('username') ?? 'Admin') }}
                        </span>
                        <i class="fas fa-chevron-down user-profile-arrow ms-1"></i>
                    </div>

                    <ul class="user-profile-menu">
                        <li class="user-profile-header">
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-circle">
                                    @if (!empty($navUserPic) && file_exists(public_path($navUserPic)))
                                        <img src="{{ asset($navUserPic) }}" alt="Avatar"
                                            class="w-100 h-100 view-image-trigger"
                                            style="object-fit: cover; cursor: pointer;" title="คลิกเพื่อดูรูปขนาดใหญ่">
                                    @else
                                        <i class="fa-solid fa-user"></i>
                                    @endif
                                </div>

                                <div class="text-truncate">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 14px;">
                                        {{ session('name') ?? (session('username') ?? 'Admin') }}
                                    </div>
                                    <div class="text-muted text-truncate" style="font-size: 11.5px;">
                                        {{ session('email') ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </li>

                        <li>
                            @if ($isHomePage)
                                <a class="user-profile-item" href="{{ $backToDashboardUrl }}">
                                    <i class="fas fa-file-signature text-primary" style="width: 18px;"></i>
                                    <span>กลับเข้าสู่การจัดทำเอกสาร</span>
                                </a>
                            @endif
                            {{-- ก่อนหน้า: แสดงเมนูโปรไฟล์ของแอดมิน/ผู้ใช้ใน Navbar --}}
                            {{-- ทำงาน: แสดงปุ่ม "ฐานข้อมูล" เฉพาะผู้ดูแลระบบ (Admin) เปิดไปยัง http://localhost:8082/ ในแท็บใหม่ --}}
                            {{-- ถัดไป: แสดงปุ่ม "แก้ไขบัญชีผู้ใช้" เพื่อเปิด Modal แก้ไขข้อมูลส่วนตัว --}}
                            @if (session('role') === 'admin' && !session()->has('impersonator_admin'))
                                <a class="user-profile-item" href="{{ config('services.db_admin_url') }}"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fas fa-database text-primary" style="width: 18px;"></i>
                                    <span>ฐานข้อมูล</span>
                                </a>
                            @endif
                            <a class="user-profile-item" href="javascript:void(0)" data-bs-toggle="modal"
                                data-bs-target="#modalEditProfile">
                                <i class="fas fa-sliders-h text-primary" style="width: 18px;"></i>
                                <span>แก้ไขบัญชีผู้ใช้</span>
                            </a>
                        </li>
                        @if (session()->has('impersonator_admin'))
                            {{-- ในโหมดสวมสิทธิ์: ซ่อนปุ่มออกจากระบบถาวร และแสดงเฉพาะปุ่มสลับกลับสู่แอดมิน เพื่อความปลอดภัยและไม่ให้ Log สับสน --}}
                            <li class="user-menu-divider"></li>
                            <li>
                                <a class="user-profile-item impersonate-item fw-semibold"
                                    href="{{ route('admin.stop_impersonate') }}">
                                    <i class="fas fa-user-shield" style="width: 18px;"></i>
                                    <span>สลับกลับสู่แอดมิน</span>
                                </a>
                            </li>
                        @else
                            {{-- ในโหมดใช้งานปกติทั่วไป: แสดงปุ่มออกจากระบบตามปกติ --}}
                            <li class="user-menu-divider"></li>
                            <li>
                                <a class="user-profile-item logout-item" href="javascript:void(0)"
                                    data-bs-toggle="modal" data-bs-target="#modalLogout">
                                    <i class="fas fa-arrow-right-from-bracket" style="width: 18px;"></i>
                                    <span>ออกจากระบบ</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            @else
                {{-- ถ้ายังไม่ได้เข้าสู่ระบบ: แสดงปุ่ม "เข้าสู่ระบบ (Login)" สไตล์เดียวกับปุ่มในภาพตัวอย่าง --}}
                <a href="{{ url('/login') }}" class="btn-nav-login" title="เข้าสู่ระบบ CS-DocProject">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>เข้าสู่ระบบ</span>
                </a>
            @endif
        </div>
    </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. ระบบพับ/ขยาย Sidebar (Desktop >= 992px) และ Off-Canvas Drawer (Mobile/iPad < 992px)
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const isDesktop = () => window.innerWidth >= 992;

        function applyDesktopState() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isDesktop()) {
                if (sidebar) sidebar.classList.toggle('collapsed', isCollapsed);
                document.body.classList.toggle('sidebar-collapsed', isCollapsed);
            } else {
                document.body.classList.remove('sidebar-collapsed');
            }
        }

        function openMobileDrawer() {
            if (!sidebar) return;
            sidebar.classList.add('mobile-open');
            if (backdrop) backdrop.classList.add('show');
            document.body.classList.add('sidebar-drawer-open');
        }

        function closeMobileDrawer() {
            if (sidebar) sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.remove('show');
            document.body.classList.remove('sidebar-drawer-open');
        }

        if (sidebar && toggleBtn) {
            applyDesktopState();

            toggleBtn.addEventListener('click', function() {
                if (isDesktop()) {
                    sidebar.classList.toggle('collapsed');
                    const collapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', collapsed);
                    document.body.classList.toggle('sidebar-collapsed', collapsed);
                } else {
                    const notifyWrapper = document.getElementById('notifyWrapper');
                    const userWrapper = document.getElementById('userProfileWrapper');
                    if (notifyWrapper) notifyWrapper.classList.remove('open');
                    if (userWrapper) userWrapper.classList.remove('open');

                    if (sidebar.classList.contains('mobile-open')) {
                        closeMobileDrawer();
                    } else {
                        openMobileDrawer();
                    }
                }
            });

            if (backdrop) {
                backdrop.addEventListener('click', closeMobileDrawer);
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', closeMobileDrawer);
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
                    closeMobileDrawer();
                }
            });
            window.addEventListener('resize', function() {
                if (isDesktop() && sidebar.classList.contains('mobile-open')) {
                    closeMobileDrawer();
                }
                applyDesktopState();
            });
        }

        // 2. ระบบ Smooth User Profile Dropdown (แบบเดียวกับ custom_select)
        const userWrapper = document.getElementById('userProfileWrapper');
        const userTrigger = document.getElementById('userProfileTrigger');

        if (userWrapper && userTrigger) {
            // คลิกเพื่อเปิด/ปิด พร้อม toggle ลูกศรและเมนูสไลด์
            userTrigger.addEventListener('click', function(e) {
                e.stopPropagation();
                // ปิดกล่องแจ้งเตือนก่อนถ้าเปิดอยู่ เพื่อไม่ให้เมนูทับซ้อนกัน (Rule 7)
                const notifyWrapper = document.getElementById('notifyWrapper');
                if (notifyWrapper) {
                    notifyWrapper.classList.remove('open');
                }
                userWrapper.classList.toggle('open');
            });

            // คลิกพื้นที่อื่นภายนอกเพื่อปิด
            document.addEventListener('click', function(e) {
                if (!userWrapper.contains(e.target)) {
                    userWrapper.classList.remove('open');
                }
            });

            // กดปุ่ม Escape เพื่อปิด
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    userWrapper.classList.remove('open');
                }
            });

            // เมื่อคลิกดูรูปใหญ่ ให้พับ Dropdown เก็บอัตโนมัติ
            document.querySelectorAll('.view-image-trigger').forEach(function(img) {
                img.addEventListener('click', function() {
                    userWrapper.classList.remove('open');
                });
            });
        }
    });
</script>
