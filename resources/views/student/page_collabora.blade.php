<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร Collabora Online ในหน้า Dashboard นักศึกษา
    | (โครงสร้างและสไตล์มาตรฐานระบบจัดทำรูปเล่ม)
    |--------------------------------------------------------------------------
    */
    .doc-editor-wrapper {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06), 0 1px 3px rgba(0, 0, 0, 0.04);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        margin-bottom: 1.5rem;
        transition: all 0.3s ease;
    }

    /* โหมดแสดงผลเต็มหน้าต่างเบราว์เซอร์ (In-Window Fullscreen สไตล์ Word Online) */
    .doc-editor-wrapper.is-fullscreen {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        height: 100dvh !important;
        max-width: 100vw !important;
        max-height: 100dvh !important;
        z-index: 1045 !important;
        border-radius: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: #ffffff !important;
    }

    /* แถบด้านบนแบบ Compact / Slim ประหยัดพื้นที่เมื่ออยู่ในโหมดเต็มจอ */
    .doc-editor-wrapper.is-fullscreen .doc-header-bar {
        border-radius: 0 !important;
        padding: 5px 14px !important;
        min-height: 38px !important;
        height: auto !important;
        background: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        gap: 8px !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-title-section {
        gap: 8px !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-icon-badge {
        width: 24px !important;
        height: 24px !important;
        border-radius: 5px !important;
        font-size: 12px !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-title-text {
        font-size: 13.5px !important;
        font-weight: 600 !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-group-badge,
    .doc-editor-wrapper.is-fullscreen .doc-version-badge {
        font-size: 11px !important;
        padding: 1px 7px !important;
        border-radius: 12px !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-actions-section {
        gap: 8px !important;
    }



    .doc-editor-wrapper.is-fullscreen .btn-fullscreen,
    .doc-editor-wrapper.is-fullscreen .btn-sidebar-toggle,
    .doc-editor-wrapper.is-fullscreen .btn-submission-approval,
    .doc-editor-wrapper.is-fullscreen #btnStudentComments {
        padding: 3px 10px !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        gap: 5px !important;
        height: 28px !important;
        display: inline-flex !important;
        align-items: center !important;
    }

    .doc-editor-wrapper.is-fullscreen .btn-guide-circle {
        width: 28px !important;
        height: 28px !important;
        font-size: 11.5px !important;
    }

    .doc-editor-wrapper.is-fullscreen .editor-container {
        flex: 1 1 auto !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        border-radius: 0 !important;
    }

    .doc-editor-wrapper.is-fullscreen #collabora-frame {
        width: 100% !important;
        height: 100% !important;
    }

    /* แถบหัวเอกสาร (Editor Header Bar) */
    .doc-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 20px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        gap: 12px;
        flex-wrap: wrap;
    }

    .doc-title-section {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .doc-icon-badge {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #e0f2fe;
        color: #0284c7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .doc-title-text {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 450px;
    }

    .doc-group-badge {
        background: #e0e7ff;
        color: #3730a3;
        font-size: 12px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .doc-version-badge {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        font-size: 12px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        white-space: nowrap;
        flex-shrink: 0;
    }


    .doc-actions-section {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }



    /* ปุ่มเปิด-ปิดแถบเครื่องมือและสไตล์ */
    .btn-sidebar-toggle {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-sidebar-toggle:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .btn-sidebar-toggle.is-active {
        background: #e0f2fe;
        color: #0284c7;
        border-color: #7dd3fc;
    }


    /* ปุ่มสถานะและเปิดหน้าต่างยินยอมส่งเล่มตรวจ (Group Co-Approval Button) */
    .btn-submission-approval {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        text-decoration: none;
    }

    .btn-submission-approval:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .btn-submission-approval.is-action-needed {
        border-color: #2b63d4;
        background: #2b63d4;
        color: #ffffff;
    }

    .btn-submission-approval.is-action-needed i {
        color: #ffffff !important;
    }

    .btn-submission-approval.is-action-needed:hover {
        background: #1f55c9;
        border-color: #1f55c9;
        color: #ffffff;
    }

    .btn-submission-approval.is-pending {
        border-color: #e09124;
        background: #e09124;
        color: #ffffff;
    }

    .btn-submission-approval.is-pending i {
        color: #ffffff !important;
    }

    .btn-submission-approval.is-pending:hover {
        background: #c97d16;
        border-color: #c97d16;
        color: #ffffff;
    }

    .btn-submission-approval.is-submitted {
        border-color: #239460;
        background: #239460;
        color: #ffffff;
    }

    .btn-submission-approval.is-submitted i {
        color: #ffffff !important;
    }

    .btn-submission-approval.is-submitted:hover {
        background: #198754;
        border-color: #198754;
        color: #ffffff;
    }

    /* ปุ่มขยายเต็มจอ (Soft Tint Darken Hover) */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-fullscreen:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* ปุ่มมาตรฐานระบบแบบ Muted-Classic Solid + ตัวอักษรขาว + Darken Hover สำหรับแถบหัวข้อและ Modal */
    .doc-header-bar .btn-outline-secondary:not(:disabled) {
        background-color: #78828e !important;
        border: 1.5px solid #78828e !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .doc-header-bar .btn-outline-secondary:not(:disabled) i {
        color: #ffffff !important;
    }
    .doc-header-bar .btn-outline-secondary:hover:not(:disabled) {
        background-color: #636d79 !important;
        border-color: #636d79 !important;
        color: #ffffff !important;
    }
    .doc-header-bar .btn-outline-secondary:hover:not(:disabled) i {
        color: #ffffff !important;
    }
    .doc-header-bar .btn-outline-primary:not(:disabled) {
        background-color: #2b63d4 !important;
        border: 1.5px solid #2b63d4 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .doc-header-bar .btn-outline-primary:not(:disabled) i {
        color: #ffffff !important;
    }
    .doc-header-bar .btn-outline-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
        color: #ffffff !important;
    }
    .doc-header-bar .btn-outline-primary:hover:not(:disabled) i {
        color: #ffffff !important;
    }
    #modalSubmissionApproval .btn-outline-danger:not(:disabled) {
        background-color: #df4b59 !important;
        border: 1.5px solid #df4b59 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    #modalSubmissionApproval .btn-outline-danger:not(:disabled) i {
        color: #ffffff !important;
    }
    #modalSubmissionApproval .btn-outline-danger:hover:not(:disabled) {
        background-color: #c93644 !important;
        border-color: #c93644 !important;
        color: #ffffff !important;
    }
    #modalSubmissionApproval .btn-outline-danger:hover:not(:disabled) i {
        color: #ffffff !important;
    }
    #modalSubmissionApproval .btn-primary {
        background-color: #2b63d4 !important;
        border-color: #2b63d4 !important;
        color: #ffffff !important;
    }
    #modalSubmissionApproval .btn-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
    }

    /* ปุ่มวงกลมคู่มือการใช้งาน Collabora */
    .btn-guide-circle {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        padding: 0;
        flex-shrink: 0;
        text-decoration: none;
    }

    .btn-guide-circle:hover {
        background: #eff6ff;
        border-color: #3b82f6;
        color: #2563eb;
        transform: translateY(-1px) scale(1.06);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.18);
    }

    .btn-guide-circle:active {
        transform: translateY(0) scale(0.96);
    }


    /* พื้นที่แสดง iframe และ Custom Sidebar (Flex Layout) */
    .editor-container {
        width: 100%;
        height: calc(100vh - 180px);
        height: calc(100dvh - 180px);
        min-height: 600px;
        background: #ffffff;
        position: relative;
        display: flex;
        flex-direction: row;
        overflow: hidden;
    }

    .editor-frame-wrapper {
        flex: 1;
        min-width: 0;
        height: 100%;
        position: relative;
    }

    #collabora-frame {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    /*
    |--------------------------------------------------------------------------
    | แถบเครื่องมือรวมฝั่งขวา (Unified Right Workspace Sidebar)
    | รวมทั้ง "ติชม & แก้ไข" และ "สไตล์ด่วน" ไว้ในแถบเดียว สลับแท็บได้ ไม่บีบจอ
    |--------------------------------------------------------------------------
    */
    .custom-sidebar {
        width: 350px;
        height: 100%;
        background: #f8fafc;
        border-left: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: all 0.25s ease;
        z-index: 25;
        position: relative;
    }

    .custom-sidebar.is-collapsed {
        display: none;
    }

    /* หัวแถบด้านขวาแบบโมเดิร์น พร้อม Segmented Control สลับแท็บ */
    .sidebar-header-unified {
        padding: 8px 12px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-shrink: 0;
    }

    .sidebar-segmented-tabs {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 3px;
        flex: 1;
    }

    .segmented-tab-btn {
        flex: 1;
        border: none;
        background: transparent;
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        transition: all 0.18s ease;
        white-space: nowrap;
    }

    .segmented-tab-btn:hover {
        color: #1e293b;
    }

    .segmented-tab-btn.active {
        background: #ffffff;
        color: #0f172a;
        font-weight: 600;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 1px 2px rgba(0, 0, 0, 0.04);
    }

    .badge-tab-count {
        background: #ef4444;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 5px;
        border-radius: 10px;
        line-height: 1.2;
    }

    .sidebar-close-btn {
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 18px;
        line-height: 1;
        padding: 4px 7px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .sidebar-close-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* แถบตัวกรองคอมเมนต์แบบ Chips */
    .comments-filter-bar {
        padding: 8px 12px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        flex-shrink: 0;
    }

    .filter-chip {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        padding: 3px 9px;
        border-radius: 16px;
        font-size: 11px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .filter-chip:hover {
        background: #f1f5f9;
        color: #1e293b;
        border-color: #cbd5e1;
    }

    .filter-chip.active {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
        font-weight: 600;
    }

    .filter-chip.chip-pending.active {
        background: #dc2626;
        border-color: #dc2626;
    }

    .filter-chip.chip-resolved.active {
        background: #16a34a;
        border-color: #16a34a;
    }

    .filter-chip.chip-feedback.active {
        background: #4f46e5;
        border-color: #4f46e5;
    }

    .chip-count {
        font-size: 10px;
        opacity: 0.9;
    }

    .chip-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }

    .dot-pending { background: #ef4444; }
    .dot-resolved { background: #10b981; }

    /* ช่องรายการเนื้อหาคอมเมนต์ */
    .comments-stream-wrap {
        flex: 1;
        overflow-y: auto;
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    /* กล่องพิมพ์ข้อความด้านล่าง (Chat Box Style) */
    .sidebar-chat-footer {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 10px 12px;
        flex-shrink: 0;
    }

    .chat-input-wrapper {
        position: relative;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 6px 8px;
        transition: all 0.2s ease;
    }

    .chat-input-wrapper:focus-within {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
    }

    .chat-textarea {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        resize: none !important;
        font-size: 12px !important;
        color: #1e293b !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: 40px !important;
    }

    .chat-textarea:focus {
        outline: none !important;
    }

    .chat-input-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 4px;
        padding-top: 4px;
        border-top: 1px dashed #e2e8f0;
    }

    .chat-hint {
        font-size: 10.5px;
        color: #94a3b8;
    }

    .btn-chat-send {
        background: #0284c7;
        color: #ffffff;
        border: none;
        border-radius: 6px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .btn-chat-send:hover {
        background: #0369a1;
    }

    /* แท็บสไตล์ด่วน */
    .sidebar-body {
        flex: 1;
        overflow-y: auto;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .sidebar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .sidebar-card-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .preset-list {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .preset-btn {
        text-align: left;
        padding: 8px 11px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        gap: 2px;
        transition: all 0.18s ease;
    }

    .preset-btn:hover {
        background: #f0f9ff;
        border-color: #0284c7;
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.12);
    }

    .preset-name {
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
    }

    .preset-desc {
        font-size: 11.5px;
        color: #64748b;
    }



    /* Loading Overlay แสดงขณะเริ่มเปิดเอกสาร */
    .collabora-loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 14px;
        z-index: 10;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    .collabora-loading-overlay.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    .collabora-spinner {
        width: 38px;
        height: 38px;
        border: 3.5px solid #e2e8f0;
        border-top-color: #0284c7;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    .collabora-loading-text {
        font-size: 14px;
        font-weight: 500;
        color: #475569;
    }

    /* Responsive ปรับให้เหมาะกับ Mobile & iPad */
    @media (max-width: 991.98px) {
        .doc-title-section {
            flex-wrap: wrap;
            min-width: 0;
            width: 100%;
        }

        .doc-editor-wrapper.is-fullscreen .doc-header-bar {
            flex-wrap: wrap !important;
            padding: 6px 10px !important;
        }
    }

    @media (max-width: 768px) {
        .doc-header-bar {
            padding: 10px 14px;
        }

        .doc-title-text {
            max-width: calc(100% - 48px);
            font-size: 14px;
            white-space: normal;
            word-break: break-word;
        }

        .doc-actions-section {
            width: 100%;
            gap: 6px;
        }

        .doc-group-badge,
        .doc-version-badge {
            font-size: 11px;
            padding: 2px 7px;
        }

        .save-indicator {
            display: none;
        }

        #image-warning {
            top: 70px;
            right: 12px;
            left: 12px;
            width: auto;
            max-width: none;
        }




        .btn-fullscreen {
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .btn-submission-approval {
            padding: 5px 8px;
            font-size: 11.5px;
        }

        .btn-sidebar-toggle {
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .btn-sidebar-toggle #sidebarBtnText {
            display: none;
        }

        .editor-container {
            height: calc(100vh - 220px);
            height: calc(100dvh - 220px);
            min-height: 450px;
        }

        /* Sidebar สไลด์ลอยแบบ Drawer บนมือถือ/แท็บเล็ต ไม่บีบกรอบเอกสาร */
        .custom-sidebar {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 380px;
            box-shadow: -8px 0 28px rgba(0, 0, 0, 0.22);
            z-index: 50;
        }
    }

    @media (max-width: 575.98px) {
        #modalSubmissionApproval .modal-footer #subActionBtnContainer,
        #modalSubmissionApproval .modal-footer button {
            width: 100%;
        }

        #modalCollaboraGuide .modal-body {
            max-height: none !important;
        }

        #modalCollaboraGuide .ps-4 {
            padding-left: 0.75rem !important;
        }
    }

    /* สไตล์การ์ดข้อเสนอแนะและการตรวจเล่ม (Threaded Comments) */
    .comment-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 10px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        transition: all 0.2s ease;
    }
    .comment-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.05);
    }
    .comment-card.border-danger-subtle {
        border-left: 4px solid #ef4444 !important;
        background: #fffdfd;
    }
    /* ซ่อนป้ายส่งให้กลับไปแก้สีแดงตามคำสั่ง เพื่อลดความซ้ำซ้อนกับป้ายสถานะ */
    .comment-card .badge.bg-danger {
        display: none !important;
    }
    .comment-card.is-resolved {
        background: #fbfdfc;
        border-left: 4px solid #10b981 !important;
        border-color: #cbd5e1;
        opacity: 0.94;
    }
    .comment-card .comment-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }
    .comment-card .comment-avatar-fallback {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .comment-reply-item {
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 8px;
        padding: 8px 10px;
        margin-top: 6px;
        font-size: 12px;
    }

    /* [บล็อกแอนิเมชันปุ่มแจ้งเตือนข้อเสนอแนะสั่งแก้ไขค้าง เฉพาะนักศึกษา] */
    @keyframes commentBadgePulse {
        0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
        70% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(220, 38, 38, 0); }
        100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
    .badge-pending-pulse {
        animation: commentBadgePulse 2s infinite ease-in-out;
    }
</style>

<!-- กรอบพื้นที่แสดงเอกสาร COLLABORA ONLINE -->
<div class="doc-editor-wrapper" id="editorWrapper">
    <!-- แถบด้านบน (Header Bar ดีไซน์มาตรฐาน) -->
    <div class="doc-header-bar">
        <div class="doc-title-section">
            <div class="doc-icon-badge">
                <i class="fas fa-file-word"></i>
            </div>
            <div>
                <div class="doc-title-text" title="{{ $docInfo['display_title'] ?? ($doc['filename'] ?? 'เอกสารโครงงาน') }}">
                    {{ $docInfo['display_title'] ?? ($doc['filename'] ?? 'เอกสารโครงงาน') }}
                </div>
            </div>
            <span class="doc-group-badge">
                กลุ่ม: {{ $docInfo['group_folder'] ?? '-' }}
            </span>
            {{--
            |--------------------------------------------------------------------------
            | [บล็อก: สถานะขั้นตอนและโหมดดูอย่างเดียวของเอกสารใน Collabora]
            |--------------------------------------------------------------------------
            | • ทำงานก่อน: โหลดข้อมูลเอกสาร ($docInfo) และโครงงาน ($project)
            | • ทำงาน: ตรวจสอบสถานะการอนุมัติสิ้นสุด (success/completed/publish/success_approved) เพื่อแสดงป้ายและล็อกโหมดอ่าน
            | • ทำงานต่อ: ส่งค่า $isDocApproved ไปซ่อนปุ่มส่งตรวจ/ส่งแก้ไขด้านล่าง
            --}}
            @php
                $curProjStatus = $projectStatus ?? ($project->status_project ?? (\Illuminate\Support\Facades\DB::table('projects')->where('id', $docInfo['project_id'] ?? 0)->value('status_project') ?? 'wait'));
                $docStatusVal = $docInfo['status'] ?? 'draft';
                $isDocApproved = in_array($curProjStatus, ['success', 'completed', 'publish']) || (in_array($docStatusVal, ['approved', 'success_approved', 'publish']) && $curProjStatus !== 'passed_50');
            @endphp
            @if($curProjStatus === 'passed_50')
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="ผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว กำลังจัดทำรอบ 100%">
                    <i class="fas fa-check-circle"></i> ผ่าน 50 แล้ว
                </span>
            @elseif($curProjStatus === 'publish' || $docStatusVal === 'publish')
                <span class="badge bg-success-subtle text-success border border-success d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="สอบผ่าน 100% สมบูรณ์และเผยแพร่ผลงานเรียบร้อยแล้ว">
                    <i class="fas fa-globe"></i> สอบเสร็จ 100% แล้ว (เผยแพร่แล้ว)
                </span>
            @elseif($isDocApproved)
                <span class="badge bg-success-subtle text-success border border-success d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="สอบผ่าน 100% และผ่านการอนุมัติเล่มสมบูรณ์แล้ว">
                    <i class="fas fa-award"></i> สอบเสร็จ 100% แล้ว
                </span>
            @endif
            @if(!empty($isSnapshotVersion))
                <span class="badge bg-warning text-dark border border-warning d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 11px; padding: 4px 9px;">
                    <i class="fas fa-history text-danger"></i> ประวัติเวอร์ชัน {{ $viewVersion }} (โหมดอ่านอย่างเดียว)
                </span>
                <a href="{{ route('collabora.index') }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 text-decoration-none shadow-2xs" style="font-size: 11px;">
                    <i class="fas fa-arrow-left me-1"></i> กลับสู่ปัจจุบัน (v{{ $currentVersion ?? 1 }})
                </a>
                @php
                    $isLockedInCollab = in_array($docInfo['status'] ?? 'draft', ['submitted', 'forwarded_to_officer', 'waiting_exam', 'approved', 'success_approved', 'publish']) || in_array($curProjStatus, ['publish', 'success', 'completed']);
                @endphp
                @if(!$isLockedInCollab)
                    <button type="button" 
                            class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 shadow-2xs d-inline-flex align-items-center gap-1"
                            style="font-size: 11px;"
                            onclick="confirmCreateVersionFromCollab('{{ $viewVersion }}')">
                        <i class="fas fa-code-branch"></i>
                        <span>สร้างเวอร์ชันใหม่จากเวอร์ชันนี้</span>
                    </button>
                @endif
            @else
                @if($isDocApproved)
                    <span id="badgeViewOnlyMode" class="badge bg-light text-secondary border d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 11px; padding: 4px 9px;">
                        <i class="fas fa-eye text-primary"></i> โหมดดูอย่างเดียว (สอบเสร็จ 100% แล้ว)
                    </span>
                @elseif($isFullySubmitted)
                    <span id="badgeViewOnlyMode" class="badge bg-light text-secondary border d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 11px; padding: 4px 9px;">
                        <i class="fas fa-eye text-primary"></i> โหมดดูอย่างเดียว (ส่งตรวจแล้ว)
                    </span>
                @endif
            @endif

        </div>

        <div class="doc-actions-section">
            @php
                $isPassed50Round = ($curProjStatus === 'passed_50');
                $isRevisionDoc = !empty($hasRevisionHistory) 
                    || ((int)($docInfo['current_version'] ?? 1) > 1) 
                    || (!empty($docInfo['revision_requests']) && $docInfo['revision_requests'] !== '[]' && $docInfo['revision_requests'] !== '{}')
                    || (!empty($docInfo['version_history']) && $docInfo['version_history'] !== '[]');
                
                if ($isPassed50Round) {
                    $sendBtnLabel = 'ส่งตรวจ (รอบ 100%)';
                    $sentBtnLabel = 'ส่งให้อาจารย์แล้ว (รอบ 100%)';
                } else {
                    $sendBtnLabel = $isRevisionDoc ? 'ส่งตรวจ' : 'ส่งตรวจ';
                    $sentBtnLabel = $isRevisionDoc ? 'ส่งให้อาจารย์ตรวจแล้ว' : 'ส่งให้อาจารย์ตรวจแล้ว';
                }
            @endphp

            {{--
            |--------------------------------------------------------------------------
            | บล็อกปุ่มสถานะและยินยอมส่งเล่มตรวจร่วมกันของสมาชิกในกลุ่ม
            |--------------------------------------------------------------------------
            | • ทำงานก่อน: ตรวจสอบ $isDocApproved ว่าเล่มได้รับการอนุมัติสิ้นสุด (success) หรือไม่
            | • ทำงาน: หากอนุมัติโครงงานเสร็จสิ้นแล้ว ให้ซ่อนปุ่มส่งเล่มออกไปทันที
            | • ส่งต่อ: สมาชิกในกลุ่มจะเห็นปุ่มนี้ทั้งในรอบ 50% และรอบ 100% (passed_50)
            --}}
            @if(!$isDocApproved)
                <!-- ปุ่มสถานะและเปิดหน้าต่างยืนยันส่งเล่มตรวจร่วมกันของสมาชิกในกลุ่ม -->
                <button type="button" 
                        id="btnSubmissionStatus" 
                        class="btn-submission-approval {{ $isFullySubmitted ? 'is-submitted' : ($hasCurrentApproved ? 'is-pending' : 'is-action-needed') }}"
                        data-bs-toggle="modal" 
                        data-bs-target="#modalSubmissionApproval"
                        title="คลิกเพื่อดูสถานะการยินยอมส่งเล่มของสมาชิกในกลุ่ม">
                    @if($isFullySubmitted)
                        <i class="fas fa-check-circle text-success" id="btnSubIcon"></i>
                        <span id="btnSubText">{{ $sentBtnLabel }} ({{ $approvedCount }}/{{ $totalMembers }})</span>
                    @elseif($hasCurrentApproved)
                        <i class="fas fa-clock text-warning" id="btnSubIcon"></i>
                        <span id="btnSubText">{{ $isPassed50Round ? 'คุณยืนยันแล้ว (รอบ 100%)' : 'คุณยืนยันแล้ว' }} ({{ $approvedCount }}/{{ $totalMembers }})</span>
                    @else
                        <i class="fas fa-paper-plane text-primary" id="btnSubIcon"></i>
                        <span id="btnSubText">{{ $sendBtnLabel }} ({{ $approvedCount }}/{{ $totalMembers }})</span>
                    @endif
                </button>
            @endif

            <!-- ปุ่มดาวน์โหลดเอกสาร Word (.docx กระจายแบบไทย) -->
            <a href="{{ route('collabora.download.word', ['id' => null, 'version' => !empty($isSnapshotVersion) ? $viewVersion : ($docInfo['current_version'] ?? 1)]) }}" 
               class="btn btn-sm btn-outline-secondary rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1.5 shadow-2xs text-decoration-none" 
               style="font-size: 11.5px; height: 32px;"
               title="ดาวน์โหลดไฟล์ .docx (จัดกระจายแบบไทยแท้)">
                <i class="fas fa-download"></i>
                <span class="d-none d-md-inline fw-medium">ดาวน์โหลด .docx</span>
            </a>

            <!-- ปุ่มขยายเต็มจอ -->
            <button id="btnFullscreen" class="btn-fullscreen" onclick="toggleFullscreen()" title="ขยายเต็มจอ / ย่อขนาด">
                <span id="fsIcon"><i class="fas fa-expand"></i></span>
                <span id="fsText">เต็มจอ</span>
            </button>



            <!-- [บล็อก: ปุ่มวงกลมเปิดคู่มือการใช้งาน Collabora] -->
            <!-- ก่อนหน้า: ผู้ใช้ต้องการคำแนะนำในการใช้งาน หรือคีย์ลัด หรือวิธีส่งเล่ม -->
            <!-- ทำงาน: เปิดหน้าต่าง Modal #modalCollaboraGuide ขึ้นมาแสดงรายละเอียด -->
            <!-- ถัดไป: ผู้ใช้สามารถอ่านคำแนะนำและปิดหน้าต่างเพื่อกลับไปพิมพ์ต่อได้ทันที -->
            <button type="button" 
                    id="btnCollaboraGuide" 
                    class="btn-guide-circle" 
                    data-bs-toggle="modal" 
                    data-bs-target="#modalCollaboraGuide" 
                    title="คู่มือและวิธีใช้งาน Collabora Online">
                <i class="fas fa-question"></i>
            </button>
        </div>
    </div>

    <!-- พื้นที่แสดง Collabora Online Frame และแถบเครื่องมือด้านข้าง -->
    <div class="editor-container" id="editorContainer">
        <!-- Loading Overlay แสดงขณะรอเปิดเอกสาร -->
        <div id="collabora-loading" class="collabora-loading-overlay">
            <div class="collabora-spinner"></div>
            <div class="collabora-loading-text">กำลังโหลดเอกสาร Collabora...</div>
        </div>

        <!-- กรอบ iframe ของเอกสาร Collabora -->
        <div class="editor-frame-wrapper">
            <iframe
                id="collabora-frame"
                name="collabora-frame"
                src="{{ $actionUrl ?? '' }}"
                allow="fullscreen; clipboard-read; clipboard-write;"
                allowfullscreen>
            </iframe>
        </div>


    </div>
</div>

<!-- Modal แสดงรายชื่อและยินยอมส่งเล่มเอกสารของสมาชิกในกลุ่ม (Group Co-Approval Modal) -->
<div class="modal fade" id="modalSubmissionApproval" tabindex="-1" aria-labelledby="modalSubmissionApprovalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 490px;">
        <div class="modal-content rounded-4 border-0 shadow overflow-hidden">
            <!-- หัว Modal -->
            <div class="modal-header bg-white py-3 px-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark d-flex align-items-center" id="modalSubmissionApprovalLabel">
                    <i class="fas fa-file-signature me-2 text-primary"></i> {{ !empty($isReturnedByOfficer) ? 'ยินยอมส่งเล่มฉบับแก้ไขให้เจ้าหน้าที่' : ($isPassed50Round ? 'ยินยอมส่งเล่มตรวจรอบ 100% ให้อาจารย์ที่ปรึกษา' : ($hasRevisionHistory ? 'ยินยอมส่งเล่มฉบับแก้ไขให้อาจารย์ที่ปรึกษา' : 'ยินยอมส่งเล่มตรวจให้อาจารย์ที่ปรึกษา')) }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- เนื้อหา Modal -->
            <div class="modal-body p-4 bg-light">
                <!-- แถบแจ้งเตือนรูปภาพขนาดเกิน 5 MB -->
                <div id="subImageWarningAlert" class="mb-3 {{ !empty($hasImageWarnings) ? '' : 'd-none' }}">
                    <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle text-danger d-flex align-items-center gap-2">
                        <i class="fas fa-exclamation-triangle fa-lg flex-shrink-0"></i>
                        <div class="small fw-medium" id="subImageWarningText">
                            @if(!empty($hasImageWarnings) && !empty($imageWarnings))
                                พบรูปภาพขนาดเกิน 5 MB ในเอกสาร ({{ count($imageWarnings) }} รูป: {{ $imageWarnings[0]['name'] }} {{ $imageWarnings[0]['size_mb'] }} MB) ไม่สามารถกดยืนยันส่งเล่มตรวจได้ กรุณาบีบอัดรูปภาพก่อนส่ง
                            @else
                                พบรูปภาพขนาดเกิน 5 MB ในเอกสาร ไม่สามารถกดยืนยันส่งเล่มตรวจได้ กรุณาบีบอัดรูปภาพก่อนส่ง
                            @endif
                        </div>
                    </div>
                </div>

                <!-- แถบแจ้งเตือนสถานะ -->
                <div id="subStatusAlert" class="mb-3">
                    @if($isFullySubmitted)
                        @if(!empty($canRecall))
                            <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle text-success d-flex align-items-center gap-2">
                                <i class="fas fa-check-circle fa-lg flex-shrink-0"></i>
                                <div class="small fw-medium">
                                    @if(($docInfo['status'] ?? '') === 'forwarded_to_officer')
                                        สมาชิกทุกคนยืนยันส่งเล่มให้เจ้าหน้าที่แล้ว ({{ $approvedCount }}/{{ $totalMembers }} คน) เอกสารถูกล็อคเป็น <b>โหมดดูอย่างเดียว</b> หากต้องการแก้ไข สามารถกดยกเลิกการส่งเล่มด้านล่างได้ (เฉพาะก่อนเจ้าหน้าที่กดอนุมัติ)
                                    @else
                                        สมาชิกทุกคนยืนยันส่งเล่มแล้ว ({{ $approvedCount }}/{{ $totalMembers }} คน) เอกสารถูกล็อคเป็น <b>โหมดดูอย่างเดียว</b> หากต้องการแก้ไข สามารถกดยกเลิกการส่งเล่มด้านล่างได้ (เฉพาะก่อนอาจารย์กดอนุมัติ)
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="p-3 rounded-3 bg-warning-subtle border border-warning-subtle text-dark d-flex align-items-start gap-2">
                                <i class="fas fa-lock fa-lg flex-shrink-0 text-warning mt-1"></i>
                                <div class="small fw-medium">
                                    {{ $recallBlockedReason ?: 'สมาชิกทุกคนยืนยันส่งเล่มแล้วและไม่สามารถกดดึงเล่มกลับได้ เอกสารอยู่ในโหมดดูอย่างเดียว' }}
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="p-3 rounded-3 bg-white border border-primary-subtle text-secondary shadow-2xs">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="small fw-semibold text-dark"><i class="fas fa-users text-primary me-1"></i> ความคืบหน้าการยินยอมส่งเล่ม {{ $isPassed50Round ? '(รอบ 100%)' : '' }}</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" id="subProgressBadge">
                                    {{ $approvedCount }}/{{ $totalMembers }} คน
                                </span>
                            </div>
                            <p class="text-muted small m-0" style="font-size: 12px; line-height: 1.5;">
                                เล่มโครงงานจะถูกส่ง{{ !empty($isReturnedByOfficer) ? 'ให้เจ้าหน้าที่ตรวจ' : 'ให้อาจารย์ที่ปรึกษาตรวจ' . ($isPassed50Round ? 'รอบ 100%' : '') }} ก็ต่อเมื่อ <b>สมาชิกในกลุ่มทุกคนกดยืนยันครบแล้ว</b> เท่านั้น
                            </p>
                        </div>
                        @if(!empty($isReturnedByOfficer))
                            <div class="p-2.5 mt-2 rounded-3 bg-info-subtle border border-info-subtle text-dark small d-flex align-items-start gap-2" style="font-size: 12px;">
                                <i class="fas fa-info-circle text-primary flex-shrink-0 mt-1"></i>
                                <div>
                                    <b>หมายเหตุ:</b> เมื่อส่งเอกสารกลับให้เจ้าหน้าที่แล้ว สามารถกดดึงเล่มกลับเพื่อแก้ไขได้ <b>จนกว่าเจ้าหน้าที่จะกดอนุมัติรอสอบ</b>
                                </div>
                            </div>
                        @elseif(!empty($hasPriorTeacherApprovals))
                            <div class="p-2.5 mt-2 rounded-3 bg-warning-subtle border border-warning-subtle text-dark small d-flex align-items-start gap-2" style="font-size: 12px;">
                                <i class="fas fa-exclamation-triangle text-warning flex-shrink-0 mt-1"></i>
                                <div>
                                    <b>หมายเหตุสำคัญ:</b> มีอาจารย์ท่านอื่นกดอนุมัติไว้ก่อนหน้านี้แล้ว ({{ implode(', ', $priorApprovedTeacherNames ?? []) }}) เมื่อส่งเอกสารกลับไปอีกครั้ง <b>จะไม่สามารถกดดึงเล่มกลับเองได้</b>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                <!-- รายชื่อสมาชิกในกลุ่มและสถานะการยืนยัน -->
                <div class="card border-0 shadow-2xs rounded-3 overflow-hidden mb-3">
                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between" style="border-color: #e2e8f0 !important;">
                        <span class="small fw-semibold text-secondary" style="font-size: 12px;">สมาชิกในกลุ่มโครงงาน ({{ $totalMembers }} คน)</span>
                        <span class="text-muted small" style="font-size: 11px;">สถานะการกดยืนยัน</span>
                    </div>
                    <div class="list-group list-group-flush" id="subMembersList">
                        @foreach($projectMembers as $mId => $m)
                            @php
                                $mIdStr = (string)$mId;
                                $isApproved = in_array($mIdStr, $approvedStudentIds);
                                $approvedTime = $approvalsMap[$mIdStr] ?? null;
                                $isMe = ($currentUser['id'] == $mIdStr);
                            @endphp
                            <div class="list-group-item d-flex align-items-center justify-content-between flex-wrap gap-2 py-2.5 px-3 bg-white border-bottom member-item-{{ $mIdStr }}" style="border-color: #f1f5f9 !important;">
                                <div class="d-flex align-items-center gap-2.5 min-w-0">
                                    @if(!empty($m['avatar']))
                                        <img src="{{ $m['avatar'] }}" alt="{{ $m['name'] }}" class="rounded-circle border" style="width: 34px; height: 34px; object-fit: cover;">
                                    @else
                                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center border" style="width: 34px; height: 34px; font-size: 13px;">
                                            {{ mb_substr($m['name'], 0, 1) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 text-truncate">
                                        <div class="small fw-semibold text-dark text-truncate d-flex align-items-center gap-1">
                                            <span>{{ $m['name'] }}</span>
                                            @if($isMe)
                                                <span class="badge bg-secondary-subtle text-secondary border px-1.5 py-0.5 rounded-pill" style="font-size: 9.5px;">คุณ</span>
                                            @endif
                                        </div>
                                        <div class="text-muted small" style="font-size: 11px;">รหัส: {{ $mIdStr }}</div>
                                    </div>
                                </div>

                                <div class="member-status-box ms-2 flex-shrink-0" id="statusBox-{{ $mIdStr }}" @if(!empty($m['is_inactive_for_submission'])) data-inactive="1" @endif>
                                    @if(!empty($m['is_inactive_for_submission']))
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="fas fa-user-slash"></i> พ้นสภาพ/ระงับสิทธิ์ (ไม่นับรวม)
                                        </span>
                                    @elseif($isApproved)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="fas fa-check-circle"></i> ยืนยันแล้ว
                                            @if($approvedTime)
                                                <span class="opacity-75 ms-1" style="font-size: 10px;">{{ date('H:i', strtotime($approvedTime)) }} น.</span>
                                            @endif
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1.5 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="fas fa-clock"></i> รอยืนยัน
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- หมายเหตุด้านล่าง -->
                <div class="text-muted small text-center" style="font-size: 11.5px; line-height: 1.5;" id="subFooterNote">
                    @if($isFullySubmitted)
                        @if(!empty($canRecall))
                            @if(!empty($isReturnedByOfficer))
                                <i class="fas fa-info-circle me-1 text-primary"></i> สามารถกดยกเลิกการส่งเพื่อดึงเล่มกลับมาแก้ไขได้ <b>ตราบใดที่เจ้าหน้าที่ยังไม่ได้อนุมัติขั้นตอนนี้</b>
                            @else
                                <i class="fas fa-info-circle me-1 text-primary"></i> สามารถกดยกเลิกการส่งเพื่อดึงเล่มกลับมาแก้ไขได้ <b>ตราบใดที่ยังไม่มีอาจารย์ท่านใดกดอนุมัติ</b>
                            @endif
                        @else
                            <i class="fas fa-lock me-1 text-warning"></i> {{ $recallBlockedReason ?: 'ไม่สามารถกดดึงเล่มกลับได้ในสถานะนี้' }}
                        @endif
                    @else
                        @if(!empty($isReturnedByOfficer))
                            <i class="fas fa-info-circle me-1 text-primary"></i> เมื่อสมาชิกทุกคนกดยืนยันครบ ระบบจะ<b>ส่งเล่มที่แก้ไขกลับไปยังเจ้าหน้าที่โดยตรง</b> (ไม่ต้องรออาจารย์อนุมัติใหม่)
                        @else
                            <i class="fas fa-info-circle me-1 text-primary"></i> หากส่งแล้วมีอาจารย์ท่านใดกดอนุมัติ <b>จะไม่สามารถกดดึงเล่มกลับเองได้</b> (รวมถึงกรณีอาจารย์ท่านหนึ่งตีกลับมาให้แก้ แต่มีอาจารย์ท่านอื่นอนุมัติไว้ก่อนหน้าแล้ว)
                        @endif
                    @endif
                </div>
            </div>

            <!-- ท้าย Modal -->
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex align-items-center justify-content-end" style="border-color: #e2e8f0 !important;">
                <div id="subActionBtnContainer">
                    @if($isFullySubmitted)
                        @if(!empty($canRecall))
                            <button type="button" id="btnRecallSubmission" class="btn btn-sm btn-outline-danger rounded-3 px-4 shadow-2xs" onclick="recallSubmission()">
                                <i class="fas fa-undo me-1"></i> ยกเลิกการส่งเล่ม เพื่อขอแก้ไข
                            </button>
                        @else
                            <button type="button" id="btnRecallSubmission" class="btn btn-sm btn-secondary rounded-3 px-4 shadow-sm" disabled title="{{ $recallBlockedReason ?: 'ไม่สามารถดึงเล่มกลับได้ในสถานะนี้' }}">
                                <i class="fas fa-lock me-1"></i> ไม่สามารถดึงเล่มกลับได้
                            </button>
                        @endif
                    @elseif($hasCurrentApproved)
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-outline-danger rounded-3 px-4 shadow-2xs" onclick="toggleMyApproval()">
                            <i class="fas fa-undo me-1"></i> ยกเลิกการยืนยันของฉัน
                        </button>
                    @else
                        <button type="button" 
                                id="btnToggleMyApproval" 
                                class="btn btn-sm {{ !empty($hasImageWarnings) ? 'btn-secondary' : 'btn-primary' }} rounded-3 px-4 shadow-sm" 
                                onclick="toggleMyApproval()"
                                {{ !empty($hasImageWarnings) ? 'disabled' : '' }}>
                            @if(!empty($hasImageWarnings))
                                <i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)
                            @else
                                <i class="fas fa-paper-plane me-1"></i> {{ $isPassed50Round ? 'ยืนยันส่งเล่มตรวจ (รอบ 100%)' : ($isRevisionDoc ? 'ยืนยันส่งเอกสารที่แก้ไข' : 'ยืนยันส่งเล่มตรวจ') }}
                            @endif
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- [บล็อก: Modal คู่มือและวิธีใช้งาน Collabora Online] -->
<!-- ก่อนหน้า: ผู้ใช้คลิกปุ่มวงกลม #btnCollaboraGuide บน Header Bar -->
<!-- ทำงาน: แสดงหน้าต่าง Popup รวบรวมวิธีใช้งาน Collabora, การบันทึกอัตโนมัติ, สไตล์ด่วน, ระบบตรวจเล่ม และคีย์ลัด -->
<!-- ถัดไป: ผู้ใช้สามารถกดปิดเพื่อกลับไปแก้ไขเอกสารต่อได้ตามปกติ -->
<div class="modal fade" id="modalCollaboraGuide" tabindex="-1" aria-labelledby="modalCollaboraGuideLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down" style="max-width: 680px;">
        <div class="modal-content rounded-4 border-0 shadow overflow-hidden">
            <!-- หัว Modal -->
            <div class="modal-header bg-white py-3 px-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark d-flex align-items-center" id="modalCollaboraGuideLabel">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 32px; height: 32px; font-size: 14px;">
                        <i class="fas fa-book-open"></i>
                    </span>
                    <span>คู่มือและวิธีใช้งาน Collabora Online</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            @php
                // แท็บที่ 1: รายละเอียดการทำงานของระบบเอกสารของเรา
                $systemGuideItems = [
                    [
                        'title' => 'ขั้นตอนการทำงานระบบ — การเรียนรู้อิสระ (5 ขั้นตอน)',
                        'icon' => 'fas fa-project-diagram',
                        'badge_class' => 'bg-primary-subtle text-primary',
                        'border_class' => 'border-primary-subtle',
                        'type' => 'list',
                        'description' => 'การเรียนรู้อิสระมีการสอบ 2 รอบ (สอบ 50% และสอบ 100%) ตามลำดับดังนี้:',
                        'items' => [
                            ['label' => '1. เริ่มร่างและส่งเล่ม', 'text' => 'สมาชิกในกลุ่มร่วมกันจัดทำเอกสาร → กดยืนยันส่งเล่มตรวจให้ครบทุกคน (ระบบล็อกไฟล์ชั่วคราว)'],
                            ['label' => '2. รออาจารย์ที่ปรึกษาตรวจ', 'text' => 'อาจารย์ตรวจและใส่คอมเมนต์ (หากต้องแก้ไข จะส่งกลับมาให้นักศึกษาแก้แล้วส่งใหม่) เมื่อผ่านจะส่งต่อให้เจ้าหน้าที่'],
                            ['label' => '3. รอเจ้าหน้าที่ตรวจและอนุญาตสอบ 50%', 'text' => 'เจ้าหน้าที่ตรวจสอบเอกสาร เมื่ออนุมัติแล้วจึงจะมีสิทธิ์สอบ 50%'],
                            ['label' => '4. รอผลสอบและส่งเล่มรอบ 100%', 'text' => 'เมื่อสอบ 50% ผ่าน สถานะจะเปลี่ยนเพื่อเตรียมส่งเล่มรอบ 100% → ผ่านอาจารย์และเจ้าหน้าที่ตรวจ → สอบ 100%'],
                            ['label' => '5. ผ่านสมบูรณ์และเผยแพร่', 'text' => 'หลังสอบ 100% เสร็จ รอระบบเปลี่ยนสถานะเป็น "ผ่านสมบูรณ์" และรอเจ้าหน้าที่ดำเนินการ "เผยแพร่" เข้าคลัง'],
                        ],
                    ],
                    [
                        'title' => 'ขั้นตอนการทำงานระบบ — สหกิจศึกษา (Co-op : 4 ขั้นตอน)',
                        'icon' => 'fas fa-briefcase',
                        'badge_class' => 'bg-info-subtle text-info-emphasis',
                        'border_class' => 'border-info-subtle',
                        'type' => 'list',
                        'description' => 'สหกิจศึกษาไม่มีรอบสอบ 50% จะดำเนินการสอบ 100% รอบเดียวตามลำดับดังนี้:',
                        'items' => [
                            ['label' => '1. เริ่มร่างและส่งเล่ม', 'text' => 'นักศึกษาจัดทำเอกสาร → กดยืนยันส่งเล่มตรวจ (ระบบล็อกไฟล์ชั่วคราว)'],
                            ['label' => '2. รออาจารย์ที่ปรึกษาตรวจ', 'text' => 'อาจารย์ตรวจและใส่คอมเมนต์ (หากต้องแก้ไข จะส่งกลับมาให้แก้แล้วส่งใหม่) เมื่อผ่านจะส่งต่อให้เจ้าหน้าที่'],
                            ['label' => '3. รอเจ้าหน้าที่ตรวจและอนุญาตสอบ 100%', 'text' => 'เจ้าหน้าที่ตรวจสอบเอกสาร เมื่ออนุมัติแล้วจึงจะมีสิทธิ์สอบ 100%'],
                            ['label' => '4. ผ่านสมบูรณ์และเผยแพร่', 'text' => 'หลังสอบ 100% เสร็จ รอระบบเปลี่ยนสถานะเป็น "ผ่านสมบูรณ์" และรอเจ้าหน้าที่ดำเนินการ "เผยแพร่" เข้าคลัง'],
                        ],
                    ],
                    [
                        'title' => 'การนำเข้าไฟล์ .odt จากเครื่อง (ในหน้า Dashboard นักศึกษา)',
                        'icon' => 'fas fa-file-import',
                        'badge_class' => 'bg-primary-subtle text-primary',
                        'type' => 'text',
                        'description' => 'สามารถกดปุ่ม "นำเข้า .odt" ข้างปุ่มดาวน์โหลดในหน้า Dashboard (เฉพาะตอนสถานะแก้ไขได้) เพื่อนำไฟล์ .odt ที่ทำจากเครื่องมาใช้เป็นเอกสารหลักแทน โดยระบบจะสำรองไฟล์เดิมเก็บไว้ในประวัติเป็น "เวอร์ชันก่อนนำไฟล์เข้า" ให้อัตโนมัติ (มีผลกับเพื่อนร่วมกลุ่มทุกคน)',
                    ],
                    [
                        'title' => 'ระบบบันทึกอัตโนมัติ (Auto-Save)',
                        'icon' => 'fas fa-cloud-check',
                        'badge_class' => 'bg-success-subtle text-success',
                        'type' => 'text',
                        'description' => 'Collabora จะบันทึกการพิมพ์และแก้ไขเอกสารขึ้นสู่เซิร์ฟเวอร์โดยอัตโนมัติทุกครั้ง ไม่จำเป็นต้องกดเซฟบ่อยๆ หรือจะกด Ctrl + S เพื่อบันทึกทันทีก็ได้',
                    ],
                    [
                        'title' => 'พิมพ์และแก้ไขร่วมกันแบบเรียลไทม์ (Real-time Co-editing)',
                        'icon' => 'fas fa-users',
                        'badge_class' => 'bg-primary-subtle text-primary',
                        'type' => 'text',
                        'description' => 'สมาชิกในกลุ่มโครงงานทุกคนและอาจารย์ที่ปรึกษาใช้ไฟล์เอกสารเดียวกันแบบเรียลไทม์ (เห็นเคอร์เซอร์ของเพื่อนสดๆ) ดังนั้นการแก้ไข ลบข้อความ ยอมรับ/ปฏิเสธรอยแก้ หรือปิดฟังก์ชันใดๆ จะส่งผลต่อเอกสารของเพื่อนร่วมกลุ่มและอาจารย์ทุกคนทันที',
                    ],
                    [
                        'title' => 'แถบ "💬 ติชม & แก้ไข" และขั้นตอนส่งกลับแก้ไขจากอาจารย์',
                        'icon' => 'fas fa-comment-dots',
                        'badge_class' => 'bg-danger-subtle text-danger',
                        'type' => 'text',
                        'description' => 'เมื่ออาจารย์ตรวจเล่มและส่งกลับแก้ไข นักศึกษาสามารถเปิดดูข้อความสั่งแก้จากแถบด้านบนหรือคอมเมนต์ในเอกสาร เมื่อแก้ไขตรงจุดนั้นเสร็จแล้วให้กดปุ่ม "✓ แก้ไขแล้วส่วนนี้" เพื่อบันทึกสถานะให้อาจารย์ทราบ',
                    ],
                    [
                        'title' => 'การยืนยันส่งเล่มตรวจร่วมกัน (Group Co-Approval)',
                        'icon' => 'fas fa-file-signature',
                        'badge_class' => 'bg-info-subtle text-info-emphasis',
                        'type' => 'text',
                        'description' => 'เมื่อเล่มพร้อมส่งตรวจ สมาชิกในกลุ่มทุกคนต้องคลิกปุ่ม "ส่งตรวจ" เพื่อยืนยัน เมื่อครบ 100% ระบบจะสร้างเวอร์ชันสำรองและล็อกเป็นโหมดอ่านอย่างเดียวเพื่อส่งให้อาจารย์ที่ปรึกษา',
                    ],
                    [
                        'title' => 'การใส่รูปภาพความละเอียดสูง (ย่อระดับ Full HD อัตโนมัติ)',
                        'icon' => 'fas fa-image',
                        'badge_class' => 'bg-success-subtle text-success',
                        'type' => 'text',
                        'description' => 'สามารถแทรกรูปถ่ายจากมือถือหรือภาพแคปหน้าจอขนาดใหญ่ได้ทันทีโดยไม่ต้องลดขนาดเอง ระบบหลังบ้านจะย่อความละเอียดระดับ Full HD (1920px / ~330 DPI บน A4) ให้เองตอนบันทึก โดยขนาดกรอบรูปบนกระดาษยังเท่าเดิม',
                    ],
                ];

                // แท็บที่ 2: เครื่องมือ Collabora & คำถามที่พบบ่อย (กดเพื่อขยายดูคำตอบ)
                $toolFaqItems = [
                    [
                        'id' => 'faqRecordMode',
                        'question' => 'ทำไมพิมพ์แล้วขึ้นขีดเส้นใต้สีๆ หรือกดลบแล้วตัวหนังสือไม่หาย (เป็นเส้นขีดฆ่า)?',
                        'tag' => 'ฟังก์ชันที่เปิดไว้: Review > Record',
                        'icon' => 'fas fa-highlighter',
                        'badge_class' => 'bg-warning-subtle text-warning-emphasis',
                        'border_class' => 'border-warning-subtle',
                        'type' => 'list',
                        'description' => 'ไม่ได้พังครับ! เป็นเพราะระบบเปิดโหมด Record (บันทึกการเปลี่ยนแปลง) ไว้ เพื่อให้อาจารย์และเพื่อนในกลุ่มเห็นประวัติการแก้ทุกจุด:',
                        'items' => [
                            ['label' => 'ขีดเส้นใต้สีๆ', 'text' => 'คือข้อความที่ถูกพิมพ์เพิ่มเข้ามาใหม่ (เพื่อนและอาจารย์จะเห็นชื่อผู้แก้และสีแยกตามคน)'],
                            ['label' => 'เส้นขีดฆ่าสีๆ (ลบไม่หาย)', 'text' => 'คือข้อความที่กดลบไปแล้ว แต่ระบบเก็บประวัติไว้ให้เพื่อนร่วมกลุ่มและอาจารย์ดูย้อนหลัง'],
                            ['label' => 'ทำยังไงถึงจะหายขาด (มีผลกับทั้งกลุ่ม)', 'text' => 'ไปที่แท็บ Review → กด Accept เพื่อยืนยันการแก้ (คำที่ขีดฆ่าจะหายถาวร) หรือ Reject เพื่อย้อนกลับ ⚠️ ข้อควรระวัง: เมื่อกด Accept/Reject แล้ว เพื่อนร่วมกลุ่มและอาจารย์จะไม่เห็นรอยแก้ไขจุดนั้นอีก ควรตกลงกับเพื่อนก่อนกด'],
                            ['label' => 'ซ่อนรอยชั่วคราว / ปิด Record', 'text' => 'กดปิดปุ่ม Show เพื่อซ่อนรอยขีดฆ่าบนหน้าจอชั่วคราว (ประวัติยังอยู่ครบ) ⚠️ แต่หากกดปิดปุ่ม Record จะเป็นการปิดบันทึกประวัติของไฟล์นี้ เพื่อนที่เข้ามาแก้ต่อจะไม่มีประวัติรอยแก้ให้ดูเช่นกัน'],
                        ],
                    ],
                    [
                        'id' => 'faqTocUpdate',
                        'question' => 'เพิ่มบทใหม่แล้วทำไมไม่ขึ้นในสารบัญ? วิธีอัปเดตสารบัญทำยังไง?',
                        'tag' => 'Styles & Update Index',
                        'icon' => 'fas fa-list-ol',
                        'badge_class' => 'bg-primary-subtle text-primary',
                        'type' => 'list',
                        'description' => 'สารบัญอัตโนมัติจะดึงเฉพาะข้อความที่ตั้ง Style เป็น Heading 1–3 เท่านั้น (ไม่ดึงข้อความที่ปรับตัวหนาเอง):',
                        'items' => [
                            ['label' => '1. ตั้ง Style หัวข้อ', 'text' => 'คลุมชื่อบทเลือก Heading 1, หัวข้อรองเลือก Heading 2, หัวข้อย่อยเลือก Heading 3 ส่วนเนื้อหาเลือก Text Body'],
                            ['label' => '2. อัปเดตสารบัญ', 'text' => 'เลื่อนไปหน้าสารบัญ → คลิกขวาลงบนรายการสารบัญ → กด Update Index เลขหน้าและชื่อบทจะอัปเดตทันที'],
                        ],
                    ],
                    [
                        'id' => 'faqCommentsMenu',
                        'question' => 'เมนูจุด 3 จุด (⋮) ในกล่องคอมเมนต์ของอาจารย์แต่ละอันทำอะไรได้บ้าง?',
                        'tag' => 'Comment & Review',
                        'icon' => 'fas fa-comment-dots',
                        'badge_class' => 'bg-danger-subtle text-danger',
                        'type' => 'list',
                        'description' => 'เมื่ออาจารย์ใส่คอมเมนต์ไว้ด้านขวา นักศึกษาสามารถจัดการได้ดังนี้:',
                        'items' => [
                            ['label' => 'Reply / Modify', 'text' => 'ตอบกลับแจ้งอาจารย์ในชุดสนทนาเดียวกัน (เช่น "แก้ไขแล้วครับ") หรือแก้ไขข้อความตัวเอง'],
                            ['label' => 'Resolve / Resolve Thread', 'text' => 'แนะนำให้กดเมื่อแก้ไขจุดนั้นเสร็จแล้ว เพื่อปิดงานโดยยังเก็บประวัติให้เพื่อนและอาจารย์เห็น ⚠️ ห้ามกด Remove / Remove Thread ลบคอมเมนต์อาจารย์ทิ้ง เพราะจะหายไปจากหน้าจอของเพื่อนร่วมกลุ่มและอาจารย์ทุกคนทันที'],
                            ['label' => 'Show in navigator', 'text' => 'เปิดแถบ Navigator ด้านข้างเพื่อกระโดดไล่ดูคอมเมนต์ทั้งหมดในเล่มไม่ให้ตกหล่น'],
                        ],
                    ],
                    [
                        'id' => 'faqExportPdfWord',
                        'question' => 'ส่งออกเป็น PDF กับดาวน์โหลด .docx (Word) ต่างกันยังไง? ทำไม Word บางบรรทัดช่องไฟเพี้ยน?',
                        'tag' => 'Export PDF / Word',
                        'icon' => 'fas fa-file-export',
                        'badge_class' => 'bg-secondary-subtle text-secondary',
                        'type' => 'list',
                        'description' => 'เนื่องจากเอนจิน LibreOffice/Collabora กับ Microsoft Word คำนวณช่องไฟภาษาไทยต่างกัน:',
                        'items' => [
                            ['label' => 'Export as PDF (แนะนำที่สุด)', 'text' => 'หน้าตา ฟอนต์ TH Sarabun New และระยะห่างภาษาไทยตรงกับบนเว็บ 100% ใช้สำหรับส่งตรวจและพิมพ์เล่มจริง'],
                            ['label' => 'ดาวน์โหลด .docx', 'text' => 'ใช้สำหรับนำไปเปิดต่อใน Microsoft Word (หากบางย่อหน้าดูห่าง/ชิดเกินไป สามารถกดจัด Justify ใน Word เพิ่มเติมได้)'],
                        ],
                    ],
                    [
                        'id' => 'faqShortcuts',
                        'question' => 'คีย์ลัดแป้นพิมพ์ที่ใช้บ่อยใน Collabora Online มีอะไรบ้าง?',
                        'tag' => 'Keyboard Shortcuts',
                        'icon' => 'fas fa-keyboard',
                        'badge_class' => 'bg-secondary-subtle text-secondary',
                        'type' => 'shortcuts',
                        'items' => [
                            ['label' => 'Ctrl + S', 'text' => 'บันทึกทันที'],
                            ['label' => 'Ctrl + Z', 'text' => 'ย้อนกลับ (Undo)'],
                            ['label' => 'Ctrl + Y', 'text' => 'ทำซ้ำ (Redo)'],
                            ['label' => 'Ctrl + B', 'text' => 'ตัวหนา (Bold)'],
                            ['label' => 'Ctrl + I', 'text' => 'ตัวเอียง (Italic)'],
                            ['label' => 'Ctrl + U', 'text' => 'ขีดเส้นใต้'],
                            ['label' => 'Ctrl + J', 'text' => 'จัดชิดขอบสองข้าง'],
                        ],
                    ],
                ];
            @endphp

            <!-- แถบค้นหา SearchBox -->
            <div class="bg-white px-3 px-md-4 pt-2.5 pb-0 border-bottom" style="border-color: #e2e8f0 !important;">
                <div class="position-relative mb-2">
                    <div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm w-100"
                        style="height: 38px; border-color: #cbd5e1 !important; transition: border-color 0.2s, box-shadow 0.2s;">
                        <div class="position-relative flex-grow-1 h-100 d-flex align-items-center">
                            <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted"
                                style="left: 10px; font-size: 12px;"></i>
                            <input type="text" id="inputCollaboraGuideSearch" autocomplete="off"
                                class="form-control form-control-sm border-0 shadow-none bg-transparent ps-4 pe-4 h-100"
                                placeholder="ค้นหาหัวข้อคู่มือ เช่น ลบไม่หาย, สารบัญ, รูปภาพ, คีย์ลัด..."
                                style="font-size: 13.5px; padding-left: 28px !important;">
                            <button type="button" id="btnClearCollaboraGuideSearch"
                                class="btn btn-link position-absolute top-50 translate-middle-y end-0 p-0 pe-2 d-none"
                                style="border: none; text-decoration: none; z-index: 4; color: #64748b;" title="ล้างคำค้นหา">
                                <i class="fas fa-times" style="font-size: 13px;"></i>
                            </button>
                        </div>
                        <div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>
                        <label for="checkHighlightCollaboraGuideSearch"
                            class="d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100"
                            style="cursor: pointer; padding-left: 8px; padding-right: 8px; gap: 5px; border-top-right-radius: 0.5rem; border-bottom-right-radius: 0.5rem;"
                            title="เปิด/ปิดไฮไลต์คำที่ค้นหาในคู่มือ">
                            <span class="text-secondary fw-medium" style="font-size: 11.5px;">ไฮไลต์</span>
                            <input class="form-check-input mt-0" type="checkbox" id="checkHighlightCollaboraGuideSearch" checked
                                style="cursor: pointer; width: 1.05em; height: 1.05em;">
                        </label>
                    </div>
                </div>

                <!-- แถบแท็บมาตรฐานระบบ (steppage.js) -->
                <div class="step-tabs mb-0 border-bottom-0">
                    <button type="button" class="step-btn active" data-step="1">
                        <i class="fas fa-laptop-code me-1.5"></i> ระบบเอกสารของเรา
                    </button>
                    <span class="tab-divider"></span>
                    <button type="button" class="step-btn" data-step="2">
                        <i class="fas fa-tools me-1.5"></i> เครื่องมือ &amp; คำถามที่พบบ่อย
                    </button>
                </div>
            </div>

            <!-- เนื้อหา Modal (แบ่งเป็น 2 แท็บตาม steppage.js) -->
            <div class="modal-body p-3 p-md-4 bg-light" style="max-height: 60vh;">
                <!-- แท็บที่ 1: ระบบเอกสารของเรา -->
                <div class="step-pane active" data-step="1">
                    <div id="collaboraGuideTab1Container" class="row g-3">
                        @foreach($systemGuideItems as $guide)
                            <div class="col-12 guide-card-item">
                                <div class="bg-white p-3 rounded-3 border {{ $guide['border_class'] ?? '' }} shadow-2xs">
                                    <div class="d-flex align-items-center gap-2 mb-1.5">
                                        <span class="badge {{ $guide['badge_class'] ?? 'bg-primary-subtle text-primary' }} p-1.5 rounded-circle d-inline-flex flex-shrink-0">
                                            <i class="{{ $guide['icon'] ?? 'fas fa-info-circle' }}"></i>
                                        </span>
                                        <strong class="text-dark" style="font-size: 13.5px;">{{ $guide['title'] ?? '' }}</strong>
                                    </div>
                                    <p class="text-secondary small {{ !empty($guide['items']) ? 'mb-2' : 'mb-0' }} ps-4" style="line-height: 1.55;">
                                        {{ $guide['description'] ?? '' }}
                                    </p>
                                    @if(($guide['type'] ?? 'text') === 'list' && !empty($guide['items']))
                                        <ul class="text-secondary small mb-0 ps-4 ms-2" style="line-height: 1.6;">
                                            @foreach($guide['items'] as $sub)
                                                <li class="mb-1">
                                                    <b class="text-dark">{{ $sub['label'] ?? '' }}:</b> {{ $sub['text'] ?? '' }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- แท็บที่ 2: เครื่องมือ Collabora & คำถามที่พบบ่อย (กดขยายดูคำตอบได้) -->
                <div class="step-pane" data-step="2" style="display: none;">
                    <div id="collaboraGuideTab2Container" class="row g-2.5">
                        @foreach($toolFaqItems as $idx => $faq)
                            @php $collapseId = $faq['id'] ?? ('guideFaq_' . $idx); @endphp
                            <div class="col-12 guide-card-item">
                                <div class="bg-white rounded-3 border {{ $faq['border_class'] ?? '' }} shadow-2xs overflow-hidden">
                                    <button type="button"
                                        class="btn w-100 text-start p-3 d-flex align-items-center justify-content-between gap-2 bg-white border-0 shadow-none guide-faq-toggle"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#{{ $collapseId }}"
                                        aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}"
                                        aria-controls="{{ $collapseId }}">
                                        <span class="d-flex align-items-start gap-2">
                                            <span class="badge {{ $faq['badge_class'] ?? 'bg-primary-subtle text-primary' }} p-1.5 rounded-circle d-inline-flex flex-shrink-0 mt-0.5">
                                                <i class="{{ $faq['icon'] ?? 'fas fa-question-circle' }}"></i>
                                            </span>
                                            <span>
                                                <strong class="text-dark d-block" style="font-size: 13.5px; line-height: 1.4;">{{ $faq['question'] }}</strong>
                                                @if(!empty($faq['tag']))
                                                    <span class="badge bg-light text-secondary border mt-1" style="font-size: 10.5px;">{{ $faq['tag'] }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        <i class="fas fa-chevron-down text-muted flex-shrink-0" style="font-size: 12px;"></i>
                                    </button>

                                    <div id="{{ $collapseId }}" class="collapse {{ $idx === 0 ? 'show' : '' }} guide-faq-collapse">
                                        <div class="px-3 pb-3 pt-1 border-top" style="border-color: #f1f5f9 !important;">
                                            @if(!empty($faq['description']))
                                                <p class="text-secondary small {{ !empty($faq['items']) ? 'mb-2' : 'mb-0' }} ps-4" style="line-height: 1.55;">
                                                    {{ $faq['description'] }}
                                                </p>
                                            @endif

                                            @if(($faq['type'] ?? 'list') === 'list' && !empty($faq['items']))
                                                <ul class="text-secondary small mb-0 ps-4 ms-2" style="line-height: 1.6;">
                                                    @foreach($faq['items'] as $sub)
                                                        <li class="mb-1">
                                                            <b class="text-dark">{{ $sub['label'] ?? '' }}:</b> {{ $sub['text'] ?? '' }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @elseif(($faq['type'] ?? '') === 'shortcuts' && !empty($faq['items']))
                                                <div class="row g-2 ps-4" style="font-size: 12px;">
                                                    @foreach($faq['items'] as $sc)
                                                        <div class="col-6 col-md-4">
                                                            <span class="badge bg-light text-dark border me-1 font-monospace">{{ $sc['label'] ?? '' }}</span> {{ $sc['text'] ?? '' }}
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- ท้าย Modal -->
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex justify-content-end" style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-sm btn-primary rounded-3 px-4 shadow-sm" data-bs-dismiss="modal">
                    <i class="fas fa-check me-1"></i> รับทราบและเข้าใจแล้ว
                </button>
            </div>
        </div>
    </div>
</div>



<script>
    // รหัสคีย์เอกสารปัจจุบันสำหรับอ้างอิงกับระบบหลังบ้าน
    const documentKey = '{{ bin2hex($docInfo["relative_path"] ?? "") }}';

    // ซ่อน Loading Overlay อัตโนมัติเมื่อครบ 4.5 วินาที เพื่อป้องกันหน้าจอค้าง
    setTimeout(function () {
        const loader = document.getElementById('collabora-loading');
        if (loader) loader.classList.add('is-hidden');
    }, 4500);

    // ตรวจสอบรูปภาพขนาดใหญ่ที่มีอยู่เดิมในเอกสารหลังจากเปิดหน้าจอขึ้นมา 2.5 วินาที (แบบ Debounce)
    scheduleWarningCheck(2500);

    /*
    |--------------------------------------------------------------------------
    | Handshake เชื่อมต่อกับ Collabora Online PostMessage API
    |--------------------------------------------------------------------------
    | ก่อนหน้า: iframe Collabora กำลังโหลดเข้าสู่หน้าเว็บ
    | การทำงาน: ส่งสัญญาณ Host_PostmessageReady (ทั้ง JSON และ Plain Text) เพื่อปลดล็อก Events
    | ถัดไป: Collabora Online จะส่ง Doc_ModifiedStatus และ App_LoadingStatus ตอบกลับมา
    */
    function sendHostPostmessageReady() {
        const frame = document.getElementById('collabora-frame');
        if (frame && frame.contentWindow) {
            const readyJson = JSON.stringify({
                MessageId: 'Host_PostmessageReady',
                SendTime: Date.now()
            });
            frame.contentWindow.postMessage(readyJson, '*');
            frame.contentWindow.postMessage('Host_PostmessageReady', '*');
        }
    }

    const frameEl = document.getElementById('collabora-frame');
    if (frameEl) {
        frameEl.addEventListener('load', sendHostPostmessageReady);
    }
    setTimeout(sendHostPostmessageReady, 500);
    setTimeout(sendHostPostmessageReady, 1200);
    setTimeout(sendHostPostmessageReady, 2500);
    setTimeout(sendHostPostmessageReady, 4000);

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันบันทึกเอกสารเข้า Collabora (Auto-Save เบื้องหลัง)
    |--------------------------------------------------------------------------
    */
    let isSaving = false;
    let autoSaveTimer = null;

    function triggerCollaboraSave() {
        if (isSaving) return;

        const frame = document.getElementById('collabora-frame');
        if (!frame || !frame.contentWindow) return;

        isSaving = true;

        // 1. ส่งสัญญาณ Action_Save สั่งให้ Collabora เซฟเข้า WOPI Host
        frame.contentWindow.postMessage(JSON.stringify({
            MessageId: 'Action_Save',
            Values: { DontTerminateEdit: true }
        }), '*');

        // 2. ส่งคำสั่ง UNO Command (.uno:Save) เสริมความมั่นใจ
        frame.contentWindow.postMessage(JSON.stringify({
            MessageId: 'Send_UNO_Command',
            Values: {
                Command: '.uno:Save',
                Args: {}
            }
        }), '*');

        // สำรองเผื่อ Collabora ไม่ตอบกลับ Action_Save_Resp ทันที
        setTimeout(function() {
            if (isSaving) {
                finalizeSaveState(true);
            }
        }, 1500);
    }

    function finalizeSaveState(success) {
        if (success) {
            // ตรวจสอบ Warning รูปภาพขนาดใหญ่หลังเซฟเสร็จ (รวบจังหวะเซฟผ่าน scheduleWarningCheck)
            scheduleWarningCheck(1200);
        }
        isSaving = false;
    }

    /*
    |--------------------------------------------------------------------------
    | ดักฟัง Events ตอบกลับจาก Collabora Online Iframe
    |--------------------------------------------------------------------------
    | ก่อนหน้า: Collabora Online ส่ง PostMessage เมื่อเอกสารโหลดเสร็จ, มีการพิมพ์, หรือเซฟเสร็จ
    | การทำงาน: แปลง MessageId และคำสั่งเพื่อรัน Auto-Save ในเบื้องหลังแบบเงียบ (Silent Auto-Save)
    | ถัดไป: เมื่อหยุดพิมพ์จะสั่ง triggerCollaboraSave() และ finalizeSaveState() อัตโนมัติ
    */
    window.addEventListener('message', function (event) {
        if (!event.data) return;
        let msgId = '';
        let msgValues = {};

        try {
            if (typeof event.data === 'object' && event.data !== null) {
                msgId = event.data.MessageId || '';
                msgValues = event.data.Values || {};
            } else if (typeof event.data === 'string') {
                try {
                    const parsed = JSON.parse(event.data);
                    msgId = parsed.MessageId || '';
                    msgValues = parsed.Values || {};
                } catch (e) {
                    // รองรับรูปแบบ string เช่น "Doc_ModifiedStatus { ... }" ของ Collabora
                    const spaceIdx = event.data.indexOf(' ');
                    if (spaceIdx > 0) {
                        msgId = event.data.substring(0, spaceIdx).trim();
                        try {
                            msgValues = JSON.parse(event.data.substring(spaceIdx + 1));
                        } catch (err) {}
                    } else {
                        msgId = event.data.trim();
                    }
                }
            }

            if (msgId) {
                console.log('[Collabora Event]:', msgId, msgValues);
            }

            // เมื่อ Collabora รายงานสถานะการโหลด
            if (msgId === 'App_LoadingStatus') {
                sendHostPostmessageReady();
                if (msgValues && msgValues.Status === 'Document_Loaded') {
                    const loader = document.getElementById('collabora-loading');
                    if (loader) loader.classList.add('is-hidden');
                }
            }

            // บันทึกไฟล์เข้า WOPI สำเร็จ
            if (msgId === 'Action_Save_Resp') {
                finalizeSaveState(msgValues && msgValues.success !== false);
            }

            // ตรวจจับสถานะเอกสารถูกพิมพ์แก้ไข (Doc_ModifiedStatus)
            if (msgId === 'Doc_ModifiedStatus') {
                const isModified = msgValues && (msgValues.Modified === true || msgValues.Modified === 'true' || msgValues.Modified === 1);

                if (isModified) {
                    // [ระบบ Auto-save อัตโนมัติเมื่อหยุดพิมพ์]:
                    // เมื่อหยุดพิมพ์ครบ 2.5 วินาที สั่งเซฟทันทีโดยไม่ต้องกดปุ่ม (ทำงานเงียบๆ ในเบื้องหลัง)
                    if (autoSaveTimer) clearTimeout(autoSaveTimer);
                    autoSaveTimer = setTimeout(function () {
                        triggerCollaboraSave();
                    }, 2500);
                } else {
                    finalizeSaveState(true);
                }
            }

        } catch (e) {
            // ละเว้นกรณีข้อความภายนอกที่ไม่เกี่ยวข้อง
        }
    });

    /*
    |--------------------------------------------------------------------------
    | ตรวจสอบ Warning รูปภาพขนาดใหญ่ (รวบการทำงานด้วย Debounce ป้องกันเด้งซ้ำ)
    |--------------------------------------------------------------------------
    */
    let warningChecking = false;
    let warningCheckTimer = null;
    let lastWarningToastTime = 0;

    // รวบคำสั่งตรวจสอบไม่ให้ยิงตรวจซ้อนกันหลายรอบในจังหวะเซฟเดียว
    function scheduleWarningCheck(delay = 1200) {
        if (warningCheckTimer) clearTimeout(warningCheckTimer);
        warningCheckTimer = setTimeout(checkCollaboraWarning, delay);
    }

    function checkCollaboraWarning() {
        if (warningChecking) return;
        warningChecking = true;

        const checkUrl = '{{ route("collabora.check.warning") }}' + (typeof documentKey !== 'undefined' && documentKey ? '?id=' + encodeURIComponent(documentKey) : '');

        fetch(checkUrl)
        .then(response => response.json())
        .then(data => {
            if (data.warnings && data.warnings.length > 0) {
                showWarning(data.warnings);
                updateImageWarningState(true, data.warnings);
            } else {
                closeWarning();
                updateImageWarningState(false, []);
            }
        })
        .catch(error => {
            console.error('Collabora warning check error:', error);
        })
        .finally(() => {
            warningChecking = false;
        });
    }

    // [บล็อก 6.1: อัปเดตสิทธิ์การส่งตรวจและแถบเตือนรูปภาพเกิน 5 MB แบบ Real-time]
    // • ก่อนหน้า: ได้รับผลลัพธ์การสแกนรูปภาพจาก checkWarning หรือ checkSubmissionStatus
    // • ทำงาน: แสดง/ซ่อนแถบเตือนสีแดงใน Modal และสลับสถานะปุ่มยืนยันส่งเล่มเป็น Disabled ทันทีหากมีรูปเกิน 5 MB
    // • ถัดไป: ป้องกันไม่ให้นักศึกษากดยืนยันส่งเล่มขณะที่เอกสารยังมีรูปขนาดใหญ่
    function updateImageWarningState(hasWarnings, warnings) {
        window.hasImageWarnings = hasWarnings;
        const alertBox = document.getElementById('subImageWarningAlert');
        const alertText = document.getElementById('subImageWarningText');

        if (alertBox) {
            if (hasWarnings) {
                alertBox.classList.remove('d-none');
                if (alertText && warnings && warnings.length > 0) {
                    alertText.innerText = `พบรูปภาพขนาดเกิน 5 MB ในเอกสาร (${warnings.length} รูป: ${warnings[0].name} ${warnings[0].size_mb} MB) ไม่สามารถกดยืนยันส่งเล่มตรวจได้ กรุณาบีบอัดรูปภาพก่อนส่ง`;
                }
            } else {
                alertBox.classList.add('d-none');
            }
        }

        const btnToggle = document.getElementById('btnToggleMyApproval');
        if (btnToggle && (btnToggle.innerText.includes('ยืนยันส่งเล่มตรวจ') || btnToggle.innerText.includes('มีรูปภาพเกิน'))) {
            if (hasWarnings) {
                btnToggle.disabled = true;
                btnToggle.className = 'btn btn-sm btn-secondary rounded-3 px-4 shadow-sm';
                btnToggle.innerHTML = '<i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)';
            } else {
                btnToggle.disabled = false;
                btnToggle.className = 'btn btn-sm btn-primary rounded-3 px-4 shadow-sm';
                btnToggle.innerHTML = '<i class="fas fa-paper-plane me-1"></i> ยืนยันส่งเล่มตรวจ';
            }
        }
    }

    function showWarning(warnings) {
        const now = Date.now();
        // ป้องกันการเด้งแจ้งเตือนซ้ำซ้อนภายใน 5 วินาที
        if (now - lastWarningToastTime < 5000) return;
        lastWarningToastTime = now;

        // เรียกใช้โมดูลแจ้งเตือนกลาง (theme/notify.blade.php) แบบไม่มีเสียง และใช้ข้อความเชิงบังคับ
        if (typeof window.showNotify === 'function' && warnings.length > 0) {
            const first = warnings[0];
            const msg = `พบ ${first.name} (${first.size_mb} MB) เกิน 5 MB! กรุณาลดขนาดรูปภาพทันที`;
            window.showNotify('warning', msg, 'คำเตือนรูปภาพในเอกสาร');
        }
    }

    function closeWarning() {
        // จัดการปิดแจ้งเตือนอัตโนมัติผ่าน iziToast
    }

    /*
    |--------------------------------------------------------------------------
    | ระบบสลับโหมดเต็มหน้าต่างเบราว์เซอร์ (In-Window Fullscreen สไตล์ Word Online)
    |--------------------------------------------------------------------------
    */
    function toggleFullscreen() {
        const wrapper = document.getElementById('editorWrapper');
        if (!wrapper) return;

        const isFs = wrapper.classList.toggle('is-fullscreen');

        if (isFs) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }

        updateFsButton(isFs);

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 120);
    }

    function updateFsButton(isFs) {
        const icon = document.getElementById('fsIcon');
        const text = document.getElementById('fsText');
        if (icon && text) {
            if (isFs) {
                icon.innerHTML = '<i class="fas fa-compress"></i>';
                text.textContent = 'ย่อขนาด';
            } else {
                icon.innerHTML = '<i class="fas fa-expand"></i>';
                text.textContent = 'เต็มจอ';
            }   
        }
    }

    // กดปุ่ม Esc เพื่อออกจากโหมดเต็มหน้าต่าง
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            const wrapper = document.getElementById('editorWrapper');
            if (wrapper && wrapper.classList.contains('is-fullscreen')) {
                toggleFullscreen();
            }
        }
    });

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันควบคุม Custom Right Sidebar และการสั่งงาน Collabora UNO
    |--------------------------------------------------------------------------
    */

    // [บล็อก 1: สลับเปิด-ปิดแถบเครื่องมือรวมฝั่งขวา (Unified Right Workspace Sidebar)]
    // ก่อนหน้า: ผู้ใช้คลิกปุ่ม #btnStudentComments หรือ #btnToggleSidebar บน Header Bar หรือกดปุ่มปิดใน Sidebar
    // ทำงาน: ควบคุมการเปิด-ปิด และสลับแท็บระหว่าง 'comments' (ติชม & สั่งแก้) กับ 'styles' (สไตล์ด่วน)
    /*
    |--------------------------------------------------------------------------
    | บล็อก: ควบคุมการเปิด-ปิดแถบสไตล์ด่วนฝั่งขวา (Right Sidebar Styles)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: ผู้ใช้คลิกปุ่ม #btnToggleSidebar บน Header Bar หรือกดปุ่มปิดใน Sidebar
    | • การทำงาน: สลับคลาส is-collapsed เพื่อเปิด/ปิดแถบเครื่องมือสไตล์ด่วน
    | • ทำงานต่อ: ส่ง Event resize ให้หน้าต่าง Collabora ปรับขนาดตามหน้าจอทันที
    */
    function openRightSidebar() {
        const sidebar = document.getElementById('custom-sidebar');
        const btnStyles = document.getElementById('btnToggleSidebar');
        if (!sidebar) return;

        sidebar.classList.remove('is-collapsed');
        if (btnStyles) btnStyles.classList.add('is-active');

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
    }

    function closeRightSidebar() {
        const sidebar = document.getElementById('custom-sidebar');
        const btnStyles = document.getElementById('btnToggleSidebar');

        if (sidebar) sidebar.classList.add('is-collapsed');
        if (btnStyles) btnStyles.classList.remove('is-active');

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
    }

    function toggleSidebar(forceOpen = null) {
        const sidebar = document.getElementById('custom-sidebar');
        if (!sidebar) return;

        const isCurrentlyOpen = !sidebar.classList.contains('is-collapsed');

        if (forceOpen === true) {
            openRightSidebar();
        } else if (forceOpen === false) {
            closeRightSidebar();
        } else {
            if (isCurrentlyOpen) {
                closeRightSidebar();
            } else {
                openRightSidebar();
            }
        }
    }

    function toggleCommentsSidebar() {
        toggleSidebar();
    }

    function switchSidebarTab(tabName) {
        // แถบสไตล์ด่วนเป็นโหมดหลักที่ใช้งาน
    }

    // [บล็อก 2: ส่งคำสั่ง UNO Command ไปยัง Collabora Online]
    // ก่อนหน้า: มีการเรียกใช้งานฟังก์ชันตกแต่งข้อความ ตาราง หรือสไตล์จากปุ่มต่างๆ
    // ทำงาน: ประกอบ JSON Format MessageId: 'Send_UNO_Command' แล้วส่งผ่าน HTML5 postMessage
    // ถัดไป: Collabora Online นำคำสั่ง UNO ไปประมวลผลบนเครื่องมือแก้ไขเอกสารทันที
    function sendCollaboraUno(command, args = {}) {
        const frame = document.getElementById('collabora-frame');
        if (!frame || !frame.contentWindow) return;

        frame.contentWindow.postMessage(JSON.stringify({
            MessageId: 'Send_UNO_Command',
            Values: {
                Command: command,
                Args: args
            }
        }), '*');
    }

    // [บล็อก 3: นำสไตล์ด่วนราชการไปใช้กับข้อความ (Preset Styles)]
    // ก่อนหน้า: ผู้ใช้ไฮไลต์ข้อความในเอกสาร แล้วคลิกปุ่มสไตล์ด่วนใน Sidebar
    // ทำงาน: ส่งคำสั่งปรับชื่อฟอนต์, ขนาดตัวอักษร, ตัวหนา, ตัวเอียง, ระยะเยื้องบรรทัดแรก และการจัดชิดขอบสองข้าง (Justify)
    // ถัดไป: เอกสารเปลี่ยนรูปแบบตามค่าที่เลือกทันทีใน iframe
    function applyPresetStyle(font, size, bold, italic, indent, justify = false) {
        if (font) {
            sendCollaboraUno('.uno:CharFontName', {
                'CharFontName.FamilyName': { type: 'string', value: font }
            });
        }
        if (size) {
            sendCollaboraUno('.uno:FontHeight', {
                'FontHeight.Height': { type: 'float', value: size }
            });
        }
        if (bold) {
            sendCollaboraUno('.uno:Bold', {});
        }
        if (italic) {
            sendCollaboraUno('.uno:Italic', {});
        }
        if (indent && indent > 0) {
            sendCollaboraUno('.uno:FirstLineIndent', {
                'FirstLineIndent': { type: 'float', value: indent }
            });
        }
        if (justify) {
            sendCollaboraUno('.uno:Justify', {});
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ระบบยินยอมส่งเล่มตรวจร่วมกันของสมาชิกในกลุ่ม (Group Co-Approval System)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาคลิกปุ่ม "ยืนยันส่งเล่มตรวจ" หรือ "ยกเลิกการยืนยันของฉัน" ใน Modal
    | • ทำงาน: ส่ง AJAX POST ไปยัง route /collabora/toggle-approval เพื่อสลับสถานะ
    | • ทำงานต่อ: อัปเดตสถานะปุ่มและ Modal แบบ Real-time และรีโหลดหน้าจอหากครบทุกคน
    */
    window.isSubmittingApproval = false;

    function toggleMyApproval() {
        const btn = document.getElementById('btnToggleMyApproval');

        // หากตรวจพบรูปภาพขนาดเกิน 5 MB และไม่ใช่การกดยกเลิกการยืนยัน ให้ระงับการส่งทันที
        if (window.hasImageWarnings && btn && !btn.innerText.includes('ยกเลิก')) {
            if (typeof iziToast !== 'undefined') {
                iziToast.warning({
                    title: 'ไม่สามารถส่งตรวจได้',
                    message: 'พบรูปภาพขนาดเกิน 5 MB ในเอกสาร กรุณาลดขนาดรูปภาพก่อนส่งตรวจ',
                    position: 'topRight'
                });
            }
            return;
        }

        if (window.isSubmittingApproval) return;
        window.isSubmittingApproval = true;

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...';
        }

        fetch('{{ route("collabora.toggle.approval") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                document_id: '{{ $docInfo["document_id"] ?? "" }}',
                project_id: '{{ $docInfo["project_id"] ?? "" }}'
            })
        })
        .then(res => res.json())
        .then(data => {
            window.isSubmittingApproval = false;
            if (btn) btn.disabled = false;

            if (!data.success) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'เกิดข้อผิดพลาด',
                        message: data.message || 'เกิดข้อผิดพลาดในการบันทึก กรุณาลองใหม่อีกครั้ง',
                        position: 'topRight'
                    });
                }
                if (btn) {
                    btn.innerHTML = 'ลองใหม่อีกครั้ง';
                }
                return;
            }

            // หากครบทุกคนแล้ว -> อัปเดต UI และรีโหลดหน้าจอหลัง 1.2 วินาที เพื่อให้สถานะสมบูรณ์
            if (data.action === 'completed') {
                applyApprovalState(data);
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({
                        title: 'ส่งตรวจสำเร็จ',
                        message: data.message || 'สมาชิกทุกคนยืนยันครบแล้ว ส่งเล่มให้อาจารย์ที่ปรึกษาตรวจเรียบร้อยแล้ว',
                        position: 'topRight'
                    });
                }
                setTimeout(() => {
                    window.location.reload();
                }, 1200);
                return;
            }

            // แจ้งเตือนสถานะเมื่อกดยืนยันหรือยกเลิก
            if (typeof iziToast !== 'undefined') {
                if (data.action === 'approved') {
                    iziToast.success({
                        title: 'ยืนยันสำเร็จ',
                        message: data.message,
                        position: 'topRight'
                    });
                } else if (data.action === 'revoked') {
                    iziToast.success({
                        title: 'สำเร็จ',
                        message: data.message,
                        position: 'topRight'
                    });
                }
            }

            // นำผลลัพธ์ไปอัปเดต UI ทั้งหมด
            applyApprovalState(data);
        })
        .catch(err => {
            window.isSubmittingApproval = false;
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = 'ลองใหม่อีกครั้ง';
            }
            console.error('Error toggling approval:', err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'เชื่อมต่อไม่สำเร็จ',
                    message: 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์ กรุณาลองใหม่อีกครั้ง',
                    position: 'topRight'
                });
            }
        });
    }

    // [บล็อก 8.1: อัปเดต UI ของแถบหัวกระดาษและ Modal สถานะการส่งเล่มตรวจ]
    // • ก่อนหน้า: ได้รับข้อมูล JSON (data) จากการ Toggle หรือจากการดึงสถานะล่าสุด (Check)
    // • ทำงาน: วนลูปเปลี่ยน Badge ของสมาชิกทุกคน, ปรับปรุงหลอดความคืบหน้า, และปรับเปลี่ยนปุ่ม Action
    // • ถัดไป: แสดงผลสถานะล่าสุดให้สมาชิกในกลุ่มเห็นตรงกันแบบเรียลไทม์
    function applyApprovalState(data) {
        if (!data || !data.success) return;

        // ซิงค์สถานะรูปภาพเกิน 5 MB หากมีส่งกลับมา
        if (typeof data.has_image_warnings !== 'undefined') {
            updateImageWarningState(data.has_image_warnings, data.image_warnings || []);
        }

        // 1. อัปเดตปุ่มใน Header ด้านบน
        const btnStatus = document.getElementById('btnSubmissionStatus');
        const btnIcon = document.getElementById('btnSubIcon');
        const btnText = document.getElementById('btnSubText');

        if (btnStatus && btnIcon && btnText) {
            btnStatus.className = 'btn-submission-approval ' + (data.is_fully_submitted ? 'is-submitted' : (data.has_current_approved ? 'is-pending' : 'is-action-needed'));
            const isPassed50Round = {{ ($curProjStatus === 'passed_50') ? 'true' : 'false' }};
            const isRevision = typeof data.has_revision_history !== 'undefined' ? data.has_revision_history : {{ !empty($isRevisionDoc) ? 'true' : 'false' }};
            const sendLabel = isPassed50Round ? 'ส่งตรวจ (รอบ 100%)' : (isRevision ? 'ส่งที่แก้ไข' : 'ส่งตรวจ');
            const sentLabel = isPassed50Round ? 'ส่งให้อาจารย์แล้ว (รอบ 100%)' : (isRevision ? 'ส่งที่แก้ไขแล้ว' : 'ส่งให้อาจารย์แล้ว');
            const confirmedLabel = isPassed50Round ? 'คุณยืนยันแล้ว (รอบ 100%)' : 'คุณยืนยันแล้ว';

            if (data.is_fully_submitted) {
                btnIcon.className = 'fas fa-check-circle text-success';
                btnText.innerText = `${sentLabel} (${data.approved_count}/${data.total_members})`;
            } else if (data.has_current_approved) {
                btnIcon.className = 'fas fa-clock text-warning';
                btnText.innerText = `${confirmedLabel} (${data.approved_count}/${data.total_members})`;
            } else {
                btnIcon.className = 'fas fa-paper-plane text-primary';
                btnText.innerText = `${sendLabel} (${data.approved_count}/${data.total_members})`;
            }
        }

        // 2. อัปเดต Progress Badge ใน Modal
        const badgeProg = document.getElementById('subProgressBadge');
        if (badgeProg) badgeProg.innerText = `${data.approved_count}/${data.total_members} คน`;

        // 3. อัปเดตกล่องสถานะของสมาชิกทุกคนใน Modal
        const approvals = data.approvals || {};
        document.querySelectorAll('[id^="statusBox-"]').forEach(box => {
            if (box.dataset.inactive === '1') return;
            const studentId = box.id.replace('statusBox-', '');
            if (approvals[studentId]) {
                const timeStr = approvals[studentId];
                let displayTime = '';
                if (timeStr && typeof timeStr === 'string' && timeStr.includes(':')) {
                    const parts = timeStr.split(' ');
                    const timePart = parts[1] || parts[0];
                    const hm = timePart.substring(0, 5);
                    displayTime = `<span class="opacity-75 ms-1" style="font-size: 10px;">${hm} น.</span>`;
                }
                box.innerHTML = `
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                        <i class="fas fa-check-circle"></i> ยืนยันแล้ว ${displayTime}
                    </span>
                `;
            } else {
                box.innerHTML = `
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1.5 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                        <i class="fas fa-clock"></i> รอยืนยัน
                    </span>
                `;
            }
        });

        // 4. อัปเดตปุ่ม Action และหมายเหตุด้านล่างใน Modal Footer
        const btnContainer = document.getElementById('subActionBtnContainer');
        const footerNote = document.getElementById('subFooterNote');
        const isCompleted = (data.is_fully_submitted || (typeof data.approved_count !== 'undefined' && data.total_members > 0 && data.approved_count >= data.total_members));
        const isReturnedByOfficer = {{ !empty($isReturnedByOfficer) ? 'true' : 'false' }};

        if (footerNote) {
            if (isCompleted) {
                footerNote.innerHTML = isReturnedByOfficer
                    ? '<i class="fas fa-info-circle me-1 text-primary"></i> สมาชิกทุกคนยืนยันส่งเล่มกลับไปยังเจ้าหน้าที่เรียบร้อยแล้ว (สามารถกดยกเลิกการส่งได้ตราบใดที่เจ้าหน้าที่ยังไม่อนุมัติ)'
                    : '<i class="fas fa-info-circle me-1 text-primary"></i> สมาชิกทุกคนยืนยันส่งเล่มเรียบร้อยแล้ว (สามารถกดยกเลิกการส่งเพื่อดึงเล่มกลับมาแก้ไขได้)';
            } else {
                footerNote.innerHTML = isReturnedByOfficer
                    ? '<i class="fas fa-info-circle me-1 text-primary"></i> เมื่อสมาชิกทุกคนกดยืนยันครบ ระบบจะ<b>ส่งเล่มที่แก้ไขกลับไปยังเจ้าหน้าที่โดยตรง</b> (สามารถยกเลิกการยืนยันได้ตลอดเวลาตราบใดที่ยังกดไม่ครบทุกคน)'
                    : '<i class="fas fa-info-circle me-1 text-primary"></i> สามารถยกเลิกการยืนยันได้ตลอดเวลา ตราบใดที่เพื่อนในกลุ่มยังกดยืนยันไม่ครบทุกคน';
            }
        }

        if (btnContainer) {
            if (isCompleted) {
                btnContainer.innerHTML = `
                    <button type="button" id="btnRecallSubmission" class="btn btn-sm btn-outline-danger rounded-3 px-4 shadow-2xs" onclick="recallSubmission()">
                        <i class="fas fa-undo me-1"></i> ยกเลิกการส่งเล่ม เพื่อขอแก้ไข
                    </button>
                `;
            } else if (data.has_current_approved) {
                btnContainer.innerHTML = `
                    <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-outline-danger rounded-3 px-4 shadow-2xs" onclick="toggleMyApproval()">
                        <i class="fas fa-undo me-1"></i> ยกเลิกการยืนยันของฉัน
                    </button>
                `;
            } else {
                if (window.hasImageWarnings) {
                    btnContainer.innerHTML = `
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-secondary rounded-3 px-4 shadow-sm" onclick="toggleMyApproval()" disabled>
                            <i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)
                        </button>
                    `;
                } else {
                    const isPassed50Round = {{ ($curProjStatus === 'passed_50') ? 'true' : 'false' }};
                    const isRevision = typeof data.has_revision_history !== 'undefined' ? data.has_revision_history : {{ !empty($isRevisionDoc) ? 'true' : 'false' }};
                    const confirmLabel = isPassed50Round ? 'ยืนยันส่งเล่มตรวจ (รอบ 100%)' : (isRevision ? 'ยืนยันส่งเอกสารที่แก้ไข' : 'ยืนยันส่งเล่มตรวจ');
                    btnContainer.innerHTML = `
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-primary rounded-3 px-4 shadow-sm" onclick="toggleMyApproval()">
                            <i class="fas fa-paper-plane me-1"></i> ${confirmLabel}
                        </button>
                    `;
                }
            }
        }
    }

    // [บล็อก 8.2: ดึงสถานะการยืนยันล่าสุดจากเซิร์ฟเวอร์แบบ Real-time]
    // • ก่อนหน้า: หน้าจอเปิดขึ้นมา หรือผู้ใช้เปิด Modal หรือถึงรอบ Polling
    // • ทำงาน: ยิง POST ไปยัง Route เดิมพร้อม action='check' เพื่อขอข้อมูลล่าสุดโดยไม่สลับสถานะ
    // • ถัดไป: ส่งผลลัพธ์ให้ applyApprovalState() ไปอัปเดตหน้าจอทันที
    function checkSubmissionStatus() {
        fetch('{{ route("collabora.toggle.approval") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                document_id: '{{ $docInfo["document_id"] ?? "" }}',
                project_id: '{{ $docInfo["project_id"] ?? "" }}',
                action: 'check'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                applyApprovalState(data);
            }
        })
        .catch(err => {
            console.warn('Could not sync approval status:', err);
        });
    }

    // [บล็อก 8.3: จัดการ Event Modal และ Auto-Sync เมื่อเปิดดูสถานะ]
    // • ก่อนหน้า: มีฟังก์ชัน checkSubmissionStatus และ DOM element modalSubmissionApproval
    // • ทำงาน: สั่งดึงข้อมูลทันทีเมื่อเปิด Modal และตั้ง Polling ทุก 6 วินาทีขณะเปิด Modal ค้างไว้
    // • ถัดไป: ล้าง Timer เมื่อปิด Modal เพื่อประหยัดทรัพยากร
    let approvalPollingTimer = null;
    const modalApprovalEl = document.getElementById('modalSubmissionApproval');
    if (modalApprovalEl) {
        modalApprovalEl.addEventListener('show.bs.modal', function () {
            checkSubmissionStatus();
            if (approvalPollingTimer) clearInterval(approvalPollingTimer);
            approvalPollingTimer = setInterval(checkSubmissionStatus, 6000);
        });

        modalApprovalEl.addEventListener('hidden.bs.modal', function () {
            if (approvalPollingTimer) {
                clearInterval(approvalPollingTimer);
                approvalPollingTimer = null;
            }
        });
    }

    // [บล็อก 8.4: ยกเลิกการส่งเล่มตรวจเพื่อขอแก้ไข (Recall Submission)]
    // • ก่อนหน้า: เอกสารอยู่ในสถานะ submitted และผู้ใช้คลิกปุ่ม "ยกเลิกการส่งเล่ม เพื่อขอแก้ไข"
    // • ทำงาน: แสดง Modal ยืนยันสไตล์ alertmodal (showConfirmActionModal) เมื่อกดยืนยันจึงส่ง AJAX action='recall'
    // • ถัดไป: ดีดสถานะกลับเป็น draft, แจ้งเตือน iziToast และรีโหลด Collabora กลับเป็นโหมดพิมพ์แก้ไข
    window.isRecallingSubmission = false;
    function recallSubmission() {
        if (window.isRecallingSubmission) return;

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันยกเลิกการส่งเล่มตรวจ?',
                message: 'เมื่อยกเลิกแล้ว การยืนยันของคุณจะถูกยกเลิก (เพื่อนในกลุ่มยังคงสถานะยืนยันเหมือนเดิม) และเอกสารจะปลดล็อคกลับเป็นโหมดแก้ไข ให้สามารถพิมพ์ต่อได้',
                btnText: '<i class="fas fa-undo me-1"></i> ยืนยันยกเลิกส่ง',
                btnClass: 'btn-danger',
                iconClass: 'fas fa-undo',
                iconBoxClass: 'bg-danger-subtle text-danger',
                onConfirm: function() {
                    executeRecallSubmission();
                }
            });
        } else {
            executeRecallSubmission();
        }
    }

    function executeRecallSubmission() {
        window.isRecallingSubmission = true;
        const btn = document.getElementById('btnRecallSubmission');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังดำเนินการ...';
        }

        fetch('{{ route("collabora.toggle.approval") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                document_id: '{{ $docInfo["document_id"] ?? "" }}',
                project_id: '{{ $docInfo["project_id"] ?? "" }}',
                action: 'recall'
            })
        })
        .then(res => res.json())
        .then(data => {
            window.isRecallingSubmission = false;
            if (data.success) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.success({
                        title: 'สำเร็จ',
                        message: data.message || 'ยกเลิกการส่งเล่มตรวจเรียบร้อยแล้ว',
                        position: 'topRight'
                    });
                }
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'เกิดข้อผิดพลาด',
                        message: data.message || 'เกิดข้อผิดพลาดในการยกเลิกการส่งเล่ม',
                        position: 'topRight'
                    });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-undo me-1"></i> ยกเลิกการส่งเล่ม เพื่อขอแก้ไข';
                }
            }
        })
        .catch(err => {
            window.isRecallingSubmission = false;
            console.error('Error recalling submission:', err);
            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'เชื่อมต่อไม่สำเร็จ',
                    message: 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์ กรุณาลองใหม่อีกครั้ง',
                    position: 'topRight'
                });
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-undo me-1"></i> ยกเลิกการส่งเล่ม เพื่อขอแก้ไข';
            }
        });
    }

    // กำหนดสถานะส่งตรวจเริ่มต้นสำหรับเปรียบเทียบการเปลี่ยนสถานะแบบ Real-time
    window.lastKnownSubmittedState = {{ $isFullySubmitted ? 'true' : 'false' }};
    window.hasImageWarnings = {{ !empty($hasImageWarnings) ? 'true' : 'false' }};
</script>

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อก: สร้างเวอร์ชันใหม่จากหน้าพรีวิว Snapshot Version (Collabora Header)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: นักศึกษาเปิดดูเนื้อหาเวอร์ชันย้อนหลัง แล้วกดปุ่ม "สร้างเวอร์ชันใหม่จากเวอร์ชันนี้"
    | • การทำงาน: ถามยืนยัน และส่ง POST AJAX ไปที่ /collabora/create-from-version/{version}
    | • ทำงานต่อ: นำทางไปยังหน้า Collabora เวอร์ชันใหม่ เพื่อให้นักศึกษาแก้ไขเนื้อหาต่อทันที
    */
    function confirmCreateVersionFromCollab(version) {
        const executeCreateVersion = function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            fetch(`{{ url('/collabora/create-from-version') }}/${version}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ note: `สร้างเวอร์ชันใหม่จากหน้าพรีวิวเวอร์ชัน ${version}` })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const okMsg = data.message || 'สร้างเวอร์ชันใหม่สำเร็จ!';
                    if (typeof window.showNotify === 'function') {
                        window.showNotify('success', 'สร้างเวอร์ชันใหม่สำเร็จ', okMsg);
                    } else {
                        alert(okMsg);
                    }
                    window.location.href = data.redirect_url || '{{ route("collabora.index") }}';
                } else {
                    const errMsg = data.message || 'เกิดข้อผิดพลาดในการสร้างเวอร์ชันใหม่';
                    if (typeof window.showNotify === 'function') {
                        window.showNotify('error', 'เกิดข้อผิดพลาด', errMsg);
                    } else {
                        alert(errMsg);
                    }
                }
            })
            .catch(err => {
                const connMsg = 'เกิดข้อผิดพลาดในการเชื่อมต่อ: ' + err.message;
                if (typeof window.showNotify === 'function') {
                    window.showNotify('error', 'เชื่อมต่อไม่สำเร็จ', connMsg);
                } else {
                    alert(connMsg);
                }
            });
        };

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal({
                title: 'ยืนยันสร้างเวอร์ชันใหม่?',
                message: `คุณต้องการสร้างเอกสารเวอร์ชันใหม่ โดยนำเนื้อหาจากเวอร์ชัน <b>${version}</b> นี้มาเป็นต้นแบบใช่หรือไม่?`,
                btnText: '<i class="fas fa-code-branch me-1"></i> สร้างเวอร์ชันใหม่',
                btnClass: 'btn-primary',
                iconClass: 'fas fa-code-branch',
                iconBoxClass: 'bg-primary-subtle text-primary',
                onConfirm: executeCreateVersion
            });
        } else if (confirm(`คุณต้องการสร้างเอกสารเวอร์ชันใหม่ โดยนำเนื้อหาจากเวอร์ชัน ${version} นี้มาเป็นต้นแบบใช่หรือไม่?`)) {
            executeCreateVersion();
        }
    }
</script>

{{-- โหลดและผูกระบบค้นหาส่วนกลาง (public/js/searchbox.js) สำหรับ Modal คู่มือ Collabora --}}
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>
<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อก: ผูกกล่องค้นหา SearchBox + คำแนะนำเลื่อนลง + แท็บคู่มือ (steppage.js)
    |--------------------------------------------------------------------------
    | • ก่อนหน้า: เปิด Modal #modalCollaboraGuide ที่มี 2 แท็บ (ระบบของเรา / เครื่องมือ & FAQ)
    | • ทำงาน: 1. คลิกช่องค้นหา -> แสดงรายการคำถามยอดฮิตเลื่อนลงมาด้านล่างให้เลือก
    |          2. พิมพ์หรือเลือกคำค้นหา -> กรองการ์ดทั้ง 2 แท็บด้วย SearchBox และกางคำตอบที่ตรงกันอัตโนมัติ
    | • ถัดไป: สลับแท็บไปยังแท็บที่พบคำตอบ (หากแท็บปัจจุบันไม่พบ) พร้อมไฮไลต์คำค้นหา
    */
    if (window.SearchBox && document.getElementById('inputCollaboraGuideSearch')) {
        function runGuideFilter(query) {
            const clean = (query || '').trim();

            // กรองการ์ดในแท็บที่ 1 และแท็บที่ 2 ด้วย SearchBox ส่วนกลาง
            const count1 = window.SearchBox.filterCards('#collaboraGuideTab1Container', '.guide-card-item', query, {
                highlightToggle: '#checkHighlightCollaboraGuideSearch',
                noResultText: 'ไม่พบข้อมูลในแท็บ "ระบบเอกสารของเรา"',
                noResultSubText: 'ลองสลับไปดูแท็บ "เครื่องมือ & คำถามที่พบบ่อย" หรือค้นหาคำอื่น',
                notFoundId: 'collaboraGuideNotFoundTab1'
            });

            const count2 = window.SearchBox.filterCards('#collaboraGuideTab2Container', '.guide-card-item', query, {
                highlightToggle: '#checkHighlightCollaboraGuideSearch',
                noResultText: 'ไม่พบคำถามที่ตรงกับคำค้นหา',
                noResultSubText: 'ลองพิมพ์คำอื่น เช่น สารบัญ, Record, ลบไม่หาย, คอมเมนต์',
                notFoundId: 'collaboraGuideNotFoundTab2'
            });

            // เมื่อมีการค้นหา ให้กางกล่องคำตอบ FAQ ที่ตรงคำค้นหาในแท็บ 2 ให้อัตโนมัติ
            if (clean !== '') {
                $('#collaboraGuideTab2Container .guide-card-item:visible .guide-faq-collapse').addClass('show');
            }

            // สลับแท็บอัตโนมัติเมื่อแท็บปัจจุบันไม่พบแต่แท็บอื่นพบ
            if (clean !== '' && typeof window.switchStep === 'function') {
                const activeStep = String($('.step-btn.active').data('step') || '1');
                if (activeStep === '1' && count1 === 0 && count2 > 0) {
                    window.switchStep('2');
                } else if (activeStep === '2' && count2 === 0 && count1 > 0) {
                    window.switchStep('1');
                }
            }
        }

        window.SearchBox.bind({
            input: '#inputCollaboraGuideSearch',
            clearBtn: '#btnClearCollaboraGuideSearch',
            highlight: '#checkHighlightCollaboraGuideSearch',
            autoUnify: false,
            onSearch: function (query) {
                runGuideFilter(query);
            }
        });
    }
</script>
