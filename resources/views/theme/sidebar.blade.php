{{-- =========================================================================
     คอมโพเนนต์แถบเมนูด้านข้างส่วนกลาง (Shared Sidebar & Mobile Off-Canvas Drawer)
     ใช้ร่วมกันทั้ง 4 บทบาท (Admin, Teacher, Officer, Student)
     ========================================================================= --}}
<style>
    :root {
        --sidebar-width: 240px;
        --sidebar-collapsed-width: 65px;
        --sidebar-border-color: rgba(203, 213, 225, 0.7);
    }

    .sidebar-backdrop {
        display: none;
    }

    .sidebar-mobile-header {
        display: none;
    }

    /* ===== ตัว Sidebar หลัก (Desktop) ===== */
    .sidebar {
        display: flex;
        flex-direction: column;
        position: fixed;
        top: 60px;
        left: 0;
        width: var(--sidebar-width);
        height: calc(100vh - 60px);
        height: calc(100dvh - 60px);
        background: #ffffff;
        border-right: 1px solid var(--sidebar-border-color);
        overflow: hidden;
        padding: 0;
        font-size: 13.5px;
        color: #475569;
        z-index: 999;
        transition: width 0.25s ease, padding 0.25s ease, transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sidebar .menu-wrapper {
        flex: 1;
        overflow-y: auto;
        padding: 0.7rem 0 0.5rem 0;
        margin-left: 10px;
        margin-right: 10px;
        transition: padding 0.25s ease;
    }

    .sidebar .menu-wrapper::-webkit-scrollbar {
        width: 4px;
    }
    .sidebar .menu-wrapper::-webkit-scrollbar-track {
        background: transparent;
    }
    .sidebar .menu-wrapper::-webkit-scrollbar-thumb {
        background: #e2e8f0;
        border-radius: 4px;
    }
    .sidebar .menu-wrapper::-webkit-scrollbar-thumb:hover {
        background: #cbd5e1;
    }

    .sidebar-footer {
        flex-shrink: 0;
        padding: 0.8rem 1rem;
        border-top: 1px solid var(--sidebar-border-color);
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12px;
        color: #475569;
        transition: padding 0.25s ease;
    }

    .sidebar-footer .footer-text {
        display: flex;
        flex-direction: column;
        line-height: 1.4;
    }

    .sidebar a {
        display: flex;
        align-items: center;
        padding: 0.65rem 1rem;
        color: #71717a;
        font-weight: 500;
        margin-bottom: 0.25rem;
        border-radius: 12px;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .sidebar a .menu-label {
        margin-left: 14px;
    }

    .sidebar a .menu-icon {
        width: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #71717a;
        transition: color 0.2s ease;
    }

    .sidebar a .arrow {
        color: #71717a;
    }

    .sidebar a:hover {
        background: #f4f4f5;
        color: #18181b;
    }
    .sidebar a:hover .menu-icon,
    .sidebar a:hover .arrow {
        color: #18181b;
    }

    .sidebar .toggle.active {
        background-color: #f4f4f5 !important;
        color: #18181b !important;
        font-weight: 600 !important;
        border-radius: 12px !important;
        border: none !important;
    }
    .sidebar .toggle.active .menu-icon,
    .sidebar .toggle.active .arrow {
        color: #18181b !important;
    }

    .sidebar .menu-item-group > a.active:not(.toggle) {
        background-color: #e4e4e7 !important;
        color: #09090b !important;
        font-weight: 600 !important;
    }
    .sidebar .menu-item-group > a.active:not(.toggle) .menu-icon {
        color: #09090b !important;
    }

    /* ===== เมนูย่อยแบบ Tree View ===== */
    .sidebar .child {
        position: relative;
        margin-left: 1rem;
        padding-left: 0;
        border-left: none !important;
        margin-top: 0.15rem;
        margin-bottom: 0.5rem;
    }

    .sidebar .child::before {
        content: '';
        position: absolute;
        left: 8px;
        top: -6px;
        bottom: 23px;
        width: 0;
        border-left: 1.5px solid #e4e4e7;
        z-index: 1;
    }

    .sidebar .child a {
        display: flex;
        align-items: center;
        position: relative;
        margin-left: 24px;
        margin-right: 0;
        padding: 0.5rem 0.85rem;
        margin-bottom: 0.35rem;
        border-radius: 8px !important;
        font-size: 13.5px;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        color: #71717a;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.15s ease;
        z-index: 2;
    }

    .sidebar .child a .menu-icon {
        width: 18px;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        flex-shrink: 0;
        font-size: 13px;
        color: #71717a;
        transition: color 0.15s ease;
    }

    .sidebar .child a .menu-label {
        margin-left: 8px;
        white-space: normal;
        line-height: 1.35;
    }

    .sidebar .child a::before {
        content: '';
        position: absolute;
        left: -16px;
        top: calc(50% - 8px);
        width: 16px;
        height: 8px;
        border-left: 1.5px solid #e4e4e7;
        border-bottom: 1.5px solid #e4e4e7;
        border-bottom-left-radius: 8px;
    }

    .sidebar .child a::after {
        display: none !important;
    }

    .sidebar .child a:hover {
        color: #18181b;
        background: #f4f4f5 !important;
    }
    .sidebar .child a:hover .menu-icon {
        color: #18181b;
    }

    .sidebar .child a.active {
        background-color: #e4e4e7 !important;
        color: #09090b !important;
        font-weight: 600 !important;
        border-radius: 10px !important;
        box-shadow: none !important;
    }
    .sidebar .child a.active .menu-icon,
    .sidebar .child a.active .menu-label {
        color: #09090b !important;
    }

    .sidebar .toggle {
        display: flex;
        justify-content: space-between;
    }

    .sidebar .toggle .arrow {
        font-size: 10px;
        transition: transform 0.2s ease;
    }

    .sidebar .toggle[aria-expanded="true"] .arrow {
        transform: rotate(180deg);
    }

    .menu-item-group {
        position: relative;
    }

    .flyout-title {
        display: none;
    }

    /* ============================================================
       โหมดพับ (Collapsed Flyout) — ทำงานเฉพาะ Desktop (>= 992px) เท่านั้น
       ============================================================ */
    @media (min-width: 992px) {
        .sidebar.collapsed,
        .sidebar.collapsed .menu-wrapper {
            overflow: visible !important;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar.collapsed > .menu-wrapper .menu-label,
        .sidebar.collapsed .arrow,
        .sidebar.collapsed .footer-text {
            display: none !important;
        }

        .sidebar.collapsed .toggle,
        .sidebar.collapsed .menu-item-group > a {
            width: 40px !important;
            height: 40px !important;
            padding: 0 !important;
            margin: 6px auto !important;
            border-radius: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: #71717a;
            font-size: 16px !important;
            transition: all 0.2s ease;
        }

        .sidebar.collapsed .toggle .menu-icon,
        .sidebar.collapsed .menu-item-group > a .menu-icon {
            font-size: 16px !important;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar.collapsed .menu-item-group:hover .toggle,
        .sidebar.collapsed .menu-item-group > a:hover {
            background-color: #f4f4f5 !important;
            color: #18181b !important;
        }

        .sidebar.collapsed .toggle.active,
        .sidebar.collapsed .menu-item-group > a.active {
            background-color: #f4f4f5 !important;
            color: #18181b !important;
        }

        .sidebar.collapsed .toggle {
            pointer-events: none;
        }

        .sidebar.collapsed .collapse,
        .sidebar.collapsed .collapsing {
            display: none !important;
        }

        .sidebar.collapsed .menu-item-group:hover .collapse {
            display: block !important;
            position: absolute;
            left: 58px;
            top: 0;
            width: 215px;
            z-index: 9999;
            pointer-events: auto;
            animation: flyoutFadeIn 0.15s ease-out;
        }

        .sidebar.collapsed .menu-item-group:hover .collapse::before {
            content: '';
            position: absolute;
            left: -15px;
            top: 0;
            bottom: 0;
            width: 15px;
        }

        .sidebar.collapsed .child {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.04) !important;
            padding: 0.6rem 0.6rem 0.5rem 0.6rem !important;
            margin: 0 !important;
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
        }

        .sidebar.collapsed .child::before {
            content: '';
            position: absolute;
            left: 17.5px;
            top: 41px;
            bottom: 37px;
            width: 0;
            border-left: 1.5px solid #e4e4e7;
            display: block !important;
            z-index: 1;
        }

        .sidebar.collapsed .flyout-title {
            display: block !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            color: #18181b !important;
            padding: 0.2rem 0.5rem 0.5rem 0.5rem !important;
            margin-bottom: 0.35rem !important;
            border-bottom: 1px solid #f4f4f5 !important;
        }

        .sidebar.collapsed .child a {
            color: #71717a !important;
        }

        .sidebar.collapsed .child a:hover {
            background-color: #f4f4f5 !important;
            color: #18181b !important;
        }

        .sidebar.collapsed .child a.active {
            background-color: #e4e4e7 !important;
            color: #09090b !important;
            font-weight: 600 !important;
        }

        .sidebar.collapsed .child a.active .menu-icon,
        .sidebar.collapsed .child a.active .menu-label {
            color: #09090b !important;
        }

        .sidebar.collapsed .child a .menu-label {
            display: inline-block !important;
            margin-left: 8px !important;
            font-size: 13px !important;
        }

        .sidebar.collapsed .child a .menu-icon {
            width: 18px !important;
            display: inline-flex !important;
            justify-content: center !important;
            font-size: 13px !important;
        }

        .sidebar.collapsed .sidebar-footer {
            padding: 0.8rem 0;
            justify-content: center;
        }
    }

    @keyframes flyoutFadeIn {
        from {
            opacity: 0;
            transform: translateX(-4px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* ============================================================
       Mobile & iPad Off-Canvas Drawer (< 992px)
       ============================================================ */
    @media (max-width: 991.98px) {
        .sidebar-backdrop {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 1035;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.22s ease, visibility 0.22s ease;
        }

        .sidebar-backdrop.show {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .sidebar {
            top: 0;
            left: 0;
            width: 272px;
            max-width: 84vw;
            height: 100vh;
            height: 100dvh;
            z-index: 1040;
            transform: translateX(-100%);
            box-shadow: none;
            overflow: hidden !important;
        }

        .sidebar.mobile-open {
            transform: translateX(0);
            box-shadow: 6px 0 28px rgba(15, 23, 42, 0.22);
        }

        .sidebar-mobile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 1rem;
            min-height: 60px;
            border-bottom: 1px solid var(--sidebar-border-color);
            flex-shrink: 0;
            background: #ffffff;
        }

        #sidebarCloseBtn {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        #sidebarCloseBtn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .sidebar a,
        .sidebar .child a {
            min-height: 44px;
        }

        .sidebar-footer {
            padding-bottom: calc(0.8rem + env(safe-area-inset-bottom, 0px));
        }

        body.sidebar-drawer-open {
            overflow: hidden !important;
        }
    }
</style>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-mobile-header">
        <span class="fw-bold text-dark" style="font-size: 0.95rem;">
            <i class="fas fa-bars me-2 text-primary"></i>เมนูระบบ
        </span>
        <button type="button" id="sidebarCloseBtn" aria-label="ปิดเมนู">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="menu-wrapper" id="sidebarMenuAccordion">
        @foreach ($menus as $menu)
            @php
                $hasChildren = !empty($menu['children']);
                $groupActive = $active === $menu['key'];
                if (!$groupActive && $hasChildren) {
                    foreach ($menu['children'] as $c) {
                        if ($c['key'] === $active) {
                            $groupActive = true;
                            break;
                        }
                    }
                }
            @endphp

            {{-- ครอบด้วย menu-item-group เพื่อให้กล่อง Flyout ลอยตรงตำแหน่งไอคอน --}}
            <div class="menu-item-group">
                @if ($hasChildren)
                    <a class="toggle {{ $groupActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#grp-{{ $menu['key'] }}" aria-expanded="{{ $groupActive ? 'true' : 'false' }}"
                        title="{{ $menu['label'] }}">
                        <span class="d-inline-flex align-items-center">
                            <span class="menu-icon">{!! $menu['icon'] !!}</span>
                            <span class="menu-label">{{ $menu['label'] }}</span>
                        </span>
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>

                    <div class="collapse {{ $groupActive ? 'show' : '' }}" id="grp-{{ $menu['key'] }}" data-bs-parent="#sidebarMenuAccordion">
                        <div class="child">
                            {{-- หัวข้อกล่องลอยตอนพับ --}}
                            <div class="flyout-title">{{ $menu['label'] }}</div>

                            @foreach ($menu['children'] as $child)
                                <a href="{{ $child['url'] }}" class="{{ $active === $child['key'] ? 'active' : '' }}" title="{{ $child['label'] }}">
                                    <span class="menu-icon">{!! $child['icon'] !!}</span>
                                    <span class="menu-label">{{ $child['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $menu['url'] }}" class="{{ $active === $menu['key'] ? 'active' : '' }}" title="{{ $menu['label'] }}">
                        <span class="menu-icon">{!! $menu['icon'] !!}</span>
                        <span class="menu-label">{{ $menu['label'] }}</span>
                    </a>
                @endif
            </div>
        @endforeach
    </div>

    <div class="sidebar-footer">
        <span class="footer-icon text-secondary">
            <i class="fas fa-graduation-cap fa-lg"></i>
        </span>
        <span class="footer-text">
            <span class="block fs-9 fw-medium tracking-wide">สาขาวิชาวิทยาการคอมพิวเตอร์</span>
            <span class="block small">คณะวิทยาศาสตร์</span>
        </span>
    </div>
</div>
