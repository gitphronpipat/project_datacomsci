<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร Collabora Online ในหน้า Dashboard นักศึกษา
    | (โครงสร้างและสไตล์เดียวกันกับ OnlyOffice เพื่อความต่อเนื่องและกลมกลืน)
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

    /* โหมดแสดงผลเต็มหน้าต่างเบราว์เซอร์ (In-Window Fullscreen แบบ Word Online) */
    .doc-editor-wrapper.is-fullscreen {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        max-width: 100vw !important;
        max-height: 100vh !important;
        z-index: 99999 !important;
        border-radius: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: #ffffff !important;
    }

    /* แถบด้านบนแบบ Compact / Slim ประหยัดพื้นที่เมื่ออยู่ในโหมดเต็มจอ */
    .doc-editor-wrapper.is-fullscreen .doc-header-bar {
        border-radius: 0 !important;
        padding: 3px 14px !important;
        min-height: 34px !important;
        height: 34px !important;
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
        height: calc(100vh - 34px) !important;
        min-height: calc(100vh - 34px) !important;
        max-height: calc(100vh - 34px) !important;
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
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .btn-submission-approval.is-action-needed:hover {
        background: #dbeafe;
    }

    .btn-submission-approval.is-pending {
        border-color: #fde68a;
        background: #fffbeb;
        color: #b45309;
    }

    .btn-submission-approval.is-pending:hover {
        background: #fef3c7;
    }

    .btn-submission-approval.is-submitted {
        border-color: #bbf7d0;
        background: #f0fdf4;
        color: #15803d;
    }

    .btn-submission-approval.is-submitted:hover {
        background: #dcfce7;
    }

    /* ปุ่มขยายเต็มจอ */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        color: #475569;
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
        color: #0f172a;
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
    @media (max-width: 768px) {
        .doc-header-bar {
            padding: 10px 14px;
        }

        .doc-title-text {
            max-width: 160px;
            font-size: 14px;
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
            height: calc(100vh - 230px);
            min-height: 480px;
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
        align-items: center;
        justify-content: center;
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
    <!-- แถบด้านบน (Header Bar ดีไซน์มาตรฐานเดียวกับ OnlyOffice) -->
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
            @php
                $curProjStatus = $projectStatus ?? ($project->status_project ?? (\Illuminate\Support\Facades\DB::table('projects')->where('id', $docInfo['project_id'] ?? 0)->value('status_project') ?? 'wait'));
                $isDocApproved = in_array($curProjStatus, ['passed_50', 'success']) || (($docInfo['status'] ?? '') === 'approved');
            @endphp
            @if($curProjStatus === 'passed_50')
                <span class="badge bg-info-subtle text-info border border-info d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="ผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว กำลังจัดทำรอบ 100%">
                    <i class="fas fa-check-circle"></i> ผ่าน 50 แล้ว
                </span>
            @elseif($curProjStatus === 'success')
                <span class="badge bg-success-subtle text-success border border-success d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="ผ่านโครงงานสมบูรณ์เรียบร้อยแล้ว">
                    <i class="fas fa-award"></i> ผ่านโครงงานแล้ว
                </span>
            @elseif(($docInfo['status'] ?? '') === 'approved')
                <span class="badge bg-success-subtle text-success border border-success d-inline-flex align-items-center gap-1 shadow-2xs rounded-pill" style="font-size: 11.5px; padding: 4px 10px;" title="เล่มเอกสารได้รับการอนุมัติเรียบร้อยแล้ว">
                    <i class="fas fa-check-circle"></i> อนุมัติผ่านแล้ว
                </span>
            @endif
            @if(!empty($isSnapshotVersion))
                <span class="badge bg-warning text-dark border border-warning d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 11px; padding: 4px 9px;">
                    <i class="fas fa-history text-danger"></i> ประวัติเวอร์ชัน {{ $viewVersion }} (โหมดอ่านอย่างเดียว)
                </span>
                <a href="{{ route('collabora.index') }}" class="btn btn-xs btn-primary rounded-pill px-2.5 py-1 text-decoration-none shadow-2xs" style="font-size: 11px;">
                    <i class="fas fa-arrow-left me-1"></i> กลับสู่เวอร์ชันปัจจุบัน (v{{ $currentVersion ?? 1 }})
                </a>
            @else
                @if($isFullySubmitted && !$isDocApproved)
                    <span id="badgeViewOnlyMode" class="badge bg-light text-secondary border d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 11px; padding: 4px 9px;">
                        <i class="fas fa-eye text-primary"></i> โหมดดูอย่างเดียว (ส่งตรวจแล้ว)
                    </span>
                @endif
            @endif

        </div>

        <div class="doc-actions-section">
            @php
                $isRevisionDoc = !empty($hasRevisionHistory) 
                    || ((int)($docInfo['current_version'] ?? 1) > 1) 
                    || (!empty($docInfo['revision_requests']) && $docInfo['revision_requests'] !== '[]' && $docInfo['revision_requests'] !== '{}')
                    || (!empty($docInfo['version_history']) && $docInfo['version_history'] !== '[]');
                $sendBtnLabel = $isRevisionDoc ? 'ส่งที่แก้ไข' : 'ส่งตรวจ';
                $sentBtnLabel = $isRevisionDoc ? 'ส่งที่แก้ไขแล้ว' : 'ส่งให้อาจารย์แล้ว';
            @endphp

            {{--
            |--------------------------------------------------------------------------
            | บล็อกปุ่มสถานะและยินยอมส่งเล่มตรวจร่วมกันของสมาชิกในกลุ่ม
            |--------------------------------------------------------------------------
            | • ทำงานก่อน: ตรวจสอบ $isDocApproved ว่าเล่มได้รับการอนุมัติหรือผ่าน 50/100 แล้วหรือไม่
            | • ทำงาน: หากอนุมัติ/ผ่านแล้ว ให้ซ่อนปุ่มส่งเล่มออกไปทันที ไม่ต้องแสดงผล
            | • ส่งต่อ: สมาชิกในกลุ่มจะเห็นปุ่มนี้เฉพาะเมื่อเล่มอยู่ในสถานะร่าง หรือกำลังส่งตรวจเท่านั้น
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
                        <span id="btnSubText">คุณยืนยันแล้ว ({{ $approvedCount }}/{{ $totalMembers }})</span>
                    @else
                        <i class="fas fa-paper-plane text-primary" id="btnSubIcon"></i>
                        <span id="btnSubText">{{ $sendBtnLabel }} ({{ $approvedCount }}/{{ $totalMembers }})</span>
                    @endif
                </button>
            @endif

            @php
                $rawComments = json_decode($docInfo['comments'] ?? '[]', true);
                $initialPendingCount = 0;
                if (is_array($rawComments)) {
                    foreach ($rawComments as $cItem) {
                        if (($cItem['type'] ?? '') === 'revision_request' && empty($cItem['resolved'])) {
                            $initialPendingCount++;
                        }
                    }
                }
            @endphp

            <!-- ปุ่มขยายเต็มจอ -->
            <button id="btnFullscreen" class="btn-fullscreen" onclick="toggleFullscreen()" title="ขยายเต็มจอ / ย่อขนาด">
                <span id="fsIcon"><i class="fas fa-expand"></i></span>
                <span id="fsText">เต็มจอ</span>
            </button>

            <!-- ปุ่มเปิด/ปิด แถบติชมและข้อเสนอแนะฝั่งขวา -->
            <button type="button" 
                    id="btnStudentComments" 
                    class="btn-sidebar-toggle position-relative" 
                    onclick="toggleCommentsSidebar()" 
                    title="เปิด/ปิด แถบติชมและข้อเสนอแนะจากอาจารย์">
                <i class="fas fa-comment-dots text-primary"></i>
                <span id="commentsBtnText">ติชม & แก้ไข</span>
                <span id="badgePendingCommentsCount" 
                      class="badge rounded-pill bg-danger {{ $initialPendingCount > 0 ? 'badge-pending-pulse' : 'd-none' }} px-1.5 py-0.5 ms-1" 
                      style="font-size: 10px; line-height: 1; min-width: 18px; box-shadow: 0 1px 3px rgba(220, 38, 38, 0.4);">
                    {{ $initialPendingCount }}
                </span>
            </button>

            <!-- ปุ่มเปิด-ปิดแถบสไตล์ด่วนฝั่งขวา -->
            <button id="btnToggleSidebar" class="btn-sidebar-toggle" onclick="toggleSidebar()" title="เปิด/ปิด แถบสไตล์ด่วน">
                <i class="fas fa-bolt text-warning"></i>
                <span id="sidebarBtnText">สไตล์ด่วน</span>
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

        <!-- แถบเครื่องมือรวมฝั่งขวา (Unified Right Workspace Sidebar: ติชม & แก้ไข + สไตล์ด่วน) -->
        <aside id="custom-sidebar" class="custom-sidebar is-collapsed">
            <!-- ส่วนหัวพร้อมปุ่มสลับแท็บ Segmented Control สไตล์โมเดิร์น -->
            <div class="sidebar-header-unified">
                <div class="sidebar-segmented-tabs" role="tablist">
                    <button type="button" 
                            class="segmented-tab-btn active" 
                            id="tabBtnComments" 
                            onclick="switchSidebarTab('comments')"
                            title="ดูข้อเสนอแนะและข้อความสั่งแก้จากอาจารย์">
                        <i class="fas fa-comment-dots text-primary"></i>
                        <span>ติชม & แก้ไข</span>
                        <span id="badgeTabComments" class="badge-tab-count {{ $initialPendingCount > 0 ? '' : 'd-none' }}">
                            {{ $initialPendingCount }}
                        </span>
                    </button>
                    <button type="button" 
                            class="segmented-tab-btn" 
                            id="tabBtnStyles" 
                            onclick="switchSidebarTab('styles')"
                            title="จัดรูปแบบฟอนต์และย่อหน้าสไตล์ด่วน">
                        <i class="fas fa-bolt text-warning"></i>
                        <span>สไตล์ด่วน</span>
                    </button>
                </div>
                <button type="button" class="sidebar-close-btn" onclick="closeRightSidebar()" title="ปิดแถบด้านข้าง">&times;</button>
            </div>

            <!-- ================= แท็บที่ 1: ติชม & สั่งแก้ไขเล่ม ================= -->
            <div id="panelTabComments" class="d-flex flex-column h-100 overflow-hidden">
                <!-- แถบฟิลเตอร์แบบ Chips สไตล์มินิมอล -->
                <div class="comments-filter-bar">
                    <button type="button" class="filter-chip active" id="btnFilterAll" onclick="window.CommentDoc.setFilter('all', this)">
                        <span>ทั้งหมด</span>
                        <span class="chip-count" id="tabCountAll">0</span>
                    </button>
                    <button type="button" class="filter-chip chip-pending" id="btnFilterPending" onclick="window.CommentDoc.setFilter('pending', this)">
                        <span class="chip-dot dot-pending"></span>
                        <span>รอแก้ไข</span>
                        <span class="chip-count" id="tabCountPending">0</span>
                    </button>
                    <button type="button" class="filter-chip chip-resolved" id="btnFilterResolved" onclick="window.CommentDoc.setFilter('resolved', this)">
                        <span class="chip-dot dot-resolved"></span>
                        <span>แก้แล้ว</span>
                        <span class="chip-count" id="tabCountResolved">0</span>
                    </button>
                    <button type="button" class="filter-chip chip-feedback" id="btnFilterFeedback" onclick="window.CommentDoc.setFilter('feedback', this)">
                        <span>ความเห็น</span>
                        <span class="chip-count" id="tabCountFeedback">0</span>
                    </button>
                </div>

                <!-- Elements ซ่อนไว้สำหรับรองรับตัวแปรของ CommentDoc ไม่ให้เกิดข้อผิดพลาด -->
                <span class="d-none" id="summaryPendingCount">0</span>
                <span class="d-none" id="summaryResolvedCount">0</span>
                <span class="d-none" id="summaryFeedbackCount">0</span>

                <!-- ส่วนเนื้อหารายการคอมเมนต์ (Comments Stream) -->
                <div class="comments-stream-wrap bg-light" id="commentsStreamContainer">
                    <div class="text-center py-5 text-muted" id="commentsLoadingState">
                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                        <div class="small">กำลังโหลดข้อเสนอแนะ...</div>
                    </div>
                </div>

                <!-- ส่วนท้าย: กล่องพิมพ์ข้อความสไตล์แชทโมเดิร์น -->
                <div class="sidebar-chat-footer shadow-sm">
                    <form id="formAddMainComment" onsubmit="return false;">
                        <div class="chat-input-wrapper">
                            <textarea 
                                class="chat-textarea" 
                                id="inputNewCommentMessage" 
                                rows="2" 
                                placeholder="พิมพ์ข้อความ / สอบถามจุดที่สั่งแก้..." 
                                required></textarea>
                            <div class="chat-input-actions">
                                <span class="chat-hint">
                                    <i class="fas fa-info-circle me-1"></i>Enter ส่ง
                                </span>
                                <button type="submit" class="btn-chat-send" id="btnSubmitNewComment" title="ส่งข้อความ">
                                    <i class="fas fa-paper-plane me-1"></i>ส่งข้อความ
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ================= แท็บที่ 2: สไตล์ด่วน (คลิกเดียวติด) ================= -->
            <div id="panelTabStyles" class="sidebar-body d-none">
                <div class="sidebar-card">
                    <div class="sidebar-card-title">
                        <i class="fas fa-magic text-warning"></i> สไตล์มาตรฐานราชการด่วน
                    </div>
                    <div class="preset-list">
                        <button type="button" class="preset-btn" onclick="applyPresetStyle('TH Sarabun New', 18, true, false, 0)">
                            <span class="preset-name">หัวเรื่องหลัก (บทที่)</span>
                            <span class="preset-desc">TH Sarabun New 18pt ตัวหนา</span>
                        </button>
                        <button type="button" class="preset-btn" onclick="applyPresetStyle('TH Sarabun New', 16, true, false, 0)">
                            <span class="preset-name">หัวเรื่องรอง (ข้อ 1.1)</span>
                            <span class="preset-desc">TH Sarabun New 16pt ตัวหนา</span>
                        </button>
                        <button type="button" class="preset-btn" onclick="applyPresetStyle('TH Sarabun New', 16, false, false, 1.5, true)">
                            <span class="preset-name">เนื้อหาปกติ (เยื้องหน้า + ชิดขอบ)</span>
                            <span class="preset-desc">TH Sarabun New 16pt ปกติ เต็มแนวสองข้าง</span>
                        </button>
                        <button type="button" class="preset-btn" onclick="applyPresetStyle(null, null, false, false, 0, true)">
                            <span class="preset-name">จัดเต็มแนว / ชิดขอบ (Justify)</span>
                            <span class="preset-desc">จัดกระจายชิดขอบสองข้างแบบไทย</span>
                        </button>
                        <button type="button" class="preset-btn" onclick="applyPresetStyle('TH Sarabun New', 14, false, true, 0)">
                            <span class="preset-name">คำอธิบาย / เชิงอรรถ</span>
                            <span class="preset-desc">TH Sarabun New 14pt ตัวเอียง</span>
                        </button>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<!-- Modal แสดงรายชื่อและยินยอมส่งเล่มเอกสารของสมาชิกในกลุ่ม (Group Co-Approval Modal) -->
<div class="modal fade" id="modalSubmissionApproval" tabindex="-1" aria-labelledby="modalSubmissionApprovalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 490px;">
        <div class="modal-content rounded-4 border-0 shadow overflow-hidden">
            <!-- หัว Modal -->
            <div class="modal-header bg-white py-3 px-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark d-flex align-items-center" id="modalSubmissionApprovalLabel">
                    <i class="fas fa-file-signature me-2 text-primary"></i> {{ $hasRevisionHistory ? 'ยินยอมส่งเล่มฉบับแก้ไขให้อาจารย์ที่ปรึกษา' : 'ยินยอมส่งเล่มตรวจให้อาจารย์ที่ปรึกษา' }}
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
                        <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle text-success d-flex align-items-center gap-2">
                            <i class="fas fa-check-circle fa-lg flex-shrink-0"></i>
                            <div class="small fw-medium">
                                @if(!empty($canRecall))
                                    สมาชิกทุกคนยืนยันส่งเล่มแล้ว ({{ $approvedCount }}/{{ $totalMembers }} คน) เอกสารถูกล็อคเป็น <b>โหมดดูอย่างเดียว</b> หากต้องการแก้ไข สามารถกดยกเลิกการส่งเล่มด้านล่างได้
                                @else
                                    สมาชิกทุกคนยืนยันส่งเล่มแล้ว และอาจารย์ได้ส่งต่อเอกสารให้เจ้าหน้าที่แล้ว เอกสารอยู่ในโหมดดูอย่างเดียว
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-3 bg-white border border-primary-subtle text-secondary shadow-2xs">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="small fw-semibold text-dark"><i class="fas fa-users text-primary me-1"></i> ความคืบหน้าการยินยอมส่งเล่ม</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" id="subProgressBadge">
                                    {{ $approvedCount }}/{{ $totalMembers }} คน
                                </span>
                            </div>
                            <p class="text-muted small m-0" style="font-size: 12px; line-height: 1.5;">
                                เล่มโครงงานจะถูกส่งให้อาจารย์ที่ปรึกษาตรวจก็ต่อเมื่อ <b>สมาชิกในกลุ่มทุกคนกดยืนยันครบแล้ว</b> เท่านั้น
                            </p>
                        </div>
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
                            <div class="list-group-item d-flex align-items-center justify-content-between py-2.5 px-3 bg-white border-bottom member-item-{{ $mIdStr }}" style="border-color: #f1f5f9 !important;">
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

                                <div class="member-status-box ms-2 flex-shrink-0" id="statusBox-{{ $mIdStr }}">
                                    @if($isApproved)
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
                <div class="text-muted small text-center" style="font-size: 11.5px;" id="subFooterNote">
                    @if($isFullySubmitted)
                        <i class="fas fa-lock me-1 text-success"></i> สมาชิกทุกคนยืนยันส่งเล่มเรียบร้อยแล้ว เอกสารถูกส่งให้อาจารย์ที่ปรึกษาแล้ว ไม่สามารถยกเลิกได้
                    @else
                        <i class="fas fa-info-circle me-1 text-primary"></i> สามารถยกเลิกการยืนยันได้ตลอดเวลา ตราบใดที่เพื่อนในกลุ่มยังกดยืนยันไม่ครบทุกคน
                    @endif
                </div>
            </div>

            <!-- ท้าย Modal -->
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex align-items-center justify-content-between" style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">
                    ปิดหน้าต่าง
                </button>

                <div id="subActionBtnContainer">
                    @if($isFullySubmitted)
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-4 shadow-sm" disabled>
                            <i class="fas fa-check-circle me-1"></i> ยืนยันส่งเล่มให้อาจารย์แล้ว (ไม่สามารถยกเลิกได้)
                        </button>
                    @elseif($hasCurrentApproved)
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-outline-danger rounded-pill px-4 shadow-sm" onclick="toggleMyApproval()">
                            <i class="fas fa-undo me-1"></i> ยกเลิกการยืนยันของฉัน
                        </button>
                    @else
                        <button type="button" 
                                id="btnToggleMyApproval" 
                                class="btn btn-sm {{ !empty($hasImageWarnings) ? 'btn-secondary' : 'btn-primary' }} rounded-pill px-4 shadow-sm" 
                                onclick="toggleMyApproval()"
                                {{ !empty($hasImageWarnings) ? 'disabled' : '' }}>
                            @if(!empty($hasImageWarnings))
                                <i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)
                            @else
                                <i class="fas fa-paper-plane me-1"></i> {{ $isRevisionDoc ? 'ยืนยันส่งที่แก้ไข' : 'ยืนยันส่งเล่มตรวจ' }}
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
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 620px;">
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

            <!-- เนื้อหา Modal -->
            <div class="modal-body p-4 bg-light" style="max-height: 70vh;">
                <!-- การ์ด 1: บันทึกอัตโนมัติ -->
                <div class="bg-white p-3 rounded-3 border mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-success-subtle text-success p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-cloud-check"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">ระบบบันทึกอัตโนมัติ (Auto-Save)</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        Collabora จะบันทึกการพิมพ์และแก้ไขเอกสารขึ้นสู่เซิร์ฟเวอร์โดยอัตโนมัติทุกครั้ง ไม่จำเป็นต้องกดเซฟด้วยตนเอง ระบบพร้อมรองรับการปิดแท็บได้ทันทีหลังพิมพ์เสร็จ
                    </p>
                </div>

                <!-- การ์ด 2: พิมพ์ร่วมกันแบบเรียลไทม์ -->
                <div class="bg-white p-3 rounded-3 border mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-primary-subtle text-primary p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-users"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">พิมพ์และแก้ไขร่วมกันได้พร้อมกัน (Real-time Co-editing)</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        สมาชิกในกลุ่มโครงงานทุกคนและอาจารย์ที่ปรึกษาสามารถเปิดเข้าใช้งานเอกสารเดียวกันได้ในเวลาเดียวกัน โดยจะมองเห็นแถบเคอร์เซอร์สีของเพื่อนที่กำลังพิมพ์อยู่แบบสดๆ
                    </p>
                </div>

                <!-- การ์ด 3: สไตล์ด่วนราชการ -->
                <div class="bg-white p-3 rounded-3 border mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-warning-subtle text-warning-emphasis p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-bolt"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">แถบ "⚡ สไตล์ด่วน" (คลิกเดียวติด)</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        ใช้เมาส์ <b>ไฮไลต์คลุมข้อความ</b> ในเอกสาร แล้วคลิกปุ่มสไตล์ที่ต้องการในแถบขวา เช่น <i>หัวเรื่องหลัก (18pt หนา)</i>, <i>หัวเรื่องรอง (16pt หนา)</i> หรือ <i>เนื้อหาปกติ (เยื้องหน้า 1.5 ซม. + ชิดขอบ Justify)</i> เพื่อจัดรูปเล่มให้ถูกระเบียบทันที
                    </p>
                </div>

                <!-- การ์ด 4: ติชม & ข้อความสั่งแก้ -->
                <div class="bg-white p-3 rounded-3 border mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-danger-subtle text-danger p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-comment-dots"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">แถบ "💬 ติชม & แก้ไข" จากอาจารย์</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        สามารถคลิกปุ่มด้านบนหรือในแถบขวาเพื่อดูข้อความที่อาจารย์ติชมหรือสั่งแก้ เมื่อนักศึกษาทำการปรับแก้ในเอกสารตรงจุดนั้นเสร็จแล้ว ให้กดปุ่ม <b>"✓ แก้ไขแล้วส่วนนี้"</b> เพื่อบันทึกสถานะให้อาจารย์ทราบ
                    </p>
                </div>

                <!-- การ์ด 5: ยินยอมส่งเล่มตรวจร่วมกัน -->
                <div class="bg-white p-3 rounded-3 border mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-info-subtle text-info p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-file-signature"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">การยืนยันส่งเล่มตรวจร่วมกัน (Group Co-Approval)</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        เมื่อเล่มพร้อมส่งตรวจ สมาชิกในกลุ่มต้องคลิกปุ่ม <b>"ส่งตรวจ"</b> เพื่อยินยอมส่งเล่ม เมื่อสมาชิกทุกคนกดยืนยันครบแล้ว เล่มจะถูกล็อคเป็นโหมดอ่านอย่างเดียวและส่งถึงอาจารย์ที่ปรึกษาโดยอัตโนมัติ
                    </p>
                </div>

                <!-- การ์ด 6: ข้อควรระวังรูปภาพเกิน 5 MB -->
                <div class="bg-white p-3 rounded-3 border border-warning-subtle mb-3 shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <span class="badge bg-warning text-dark p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-exclamation-triangle"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">ข้อควรระวัง: ห้ามแทรกรูปภาพเกิน 5 MB</strong>
                    </div>
                    <p class="text-secondary small mb-0 ps-4" style="line-height: 1.5;">
                        รูปภาพแต่ละรูปที่นำมาวางในเอกสารต้องมีขนาดไฟล์ไม่เกิน <b>5 MB</b> หากระบบตรวจพบรูปภาพขนาดเกิน จะไม่อนุญาตให้กดยืนยันส่งเล่มตรวจเพื่อความเสถียรของไฟล์เอกสาร
                    </p>
                </div>

                <!-- การ์ด 7: คีย์ลัดแป้นพิมพ์ -->
                <div class="bg-white p-3 rounded-3 border shadow-2xs">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-secondary-subtle text-secondary p-1.5 rounded-circle d-inline-flex">
                            <i class="fas fa-keyboard"></i>
                        </span>
                        <strong class="text-dark" style="font-size: 13.5px;">คีย์ลัดที่มีประโยชน์ (Keyboard Shortcuts)</strong>
                    </div>
                    <div class="row g-2 ps-4" style="font-size: 12px;">
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + Z</span> ย้อนกลับ (Undo)</div>
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + Y</span> ทำซ้ำ (Redo)</div>
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + B</span> ตัวหนา (Bold)</div>
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + I</span> ตัวเอียง (Italic)</div>
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + U</span> ขีดเส้นใต้</div>
                        <div class="col-6 col-md-4"><span class="badge bg-light text-dark border me-1 font-monospace">Ctrl + J</span> จัดชิดขอบสองข้าง</div>
                    </div>
                </div>
            </div>

            <!-- ท้าย Modal -->
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex justify-content-end" style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 shadow-sm" data-bs-dismiss="modal">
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
                btnToggle.className = 'btn btn-sm btn-secondary rounded-pill px-4 shadow-sm';
                btnToggle.innerHTML = '<i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)';
            } else {
                btnToggle.disabled = false;
                btnToggle.className = 'btn btn-sm btn-primary rounded-pill px-4 shadow-sm';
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
    // ถัดไป: iframe ของ Collabora ปรับขนาดอัตโนมัติ และดึงข้อมูลคอมเมนต์ล่าสุดหากเปิดแท็บติชม
    function openRightSidebar(tab = 'comments') {
        const sidebar = document.getElementById('custom-sidebar');
        if (!sidebar) return;

        sidebar.classList.remove('is-collapsed');
        switchSidebarTab(tab);

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
    }

    function closeRightSidebar() {
        const sidebar = document.getElementById('custom-sidebar');
        const btnComments = document.getElementById('btnStudentComments');
        const btnStyles = document.getElementById('btnToggleSidebar');

        if (sidebar) sidebar.classList.add('is-collapsed');
        if (btnComments) btnComments.classList.remove('is-active');
        if (btnStyles) btnStyles.classList.remove('is-active');

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
    }

    function toggleCommentsSidebar(forceOpen = null) {
        const sidebar = document.getElementById('custom-sidebar');
        const panelComments = document.getElementById('panelTabComments');
        if (!sidebar) return;

        const isCurrentlyOpen = !sidebar.classList.contains('is-collapsed');
        const isCommentsTabActive = panelComments && !panelComments.classList.contains('d-none');

        if (forceOpen === true) {
            openRightSidebar('comments');
        } else if (forceOpen === false) {
            closeRightSidebar();
        } else {
            if (isCurrentlyOpen && isCommentsTabActive) {
                closeRightSidebar();
            } else {
                openRightSidebar('comments');
            }
        }
    }

    function toggleSidebar(forceOpen = null) {
        const sidebar = document.getElementById('custom-sidebar');
        const panelStyles = document.getElementById('panelTabStyles');
        if (!sidebar) return;

        const isCurrentlyOpen = !sidebar.classList.contains('is-collapsed');
        const isStylesTabActive = panelStyles && !panelStyles.classList.contains('d-none');

        if (forceOpen === true) {
            openRightSidebar('styles');
        } else if (forceOpen === false) {
            closeRightSidebar();
        } else {
            if (isCurrentlyOpen && isStylesTabActive) {
                closeRightSidebar();
            } else {
                openRightSidebar('styles');
            }
        }
    }

    function switchSidebarTab(tabName) {
        const tabBtnComments = document.getElementById('tabBtnComments');
        const tabBtnStyles = document.getElementById('tabBtnStyles');
        const panelComments = document.getElementById('panelTabComments');
        const panelStyles = document.getElementById('panelTabStyles');
        const btnComments = document.getElementById('btnStudentComments');
        const btnStyles = document.getElementById('btnToggleSidebar');

        if (tabName === 'comments') {
            if (tabBtnComments) tabBtnComments.classList.add('active');
            if (tabBtnStyles) tabBtnStyles.classList.remove('active');
            if (panelComments) panelComments.classList.remove('d-none');
            if (panelStyles) panelStyles.classList.add('d-none');
            if (btnComments) btnComments.classList.add('is-active');
            if (btnStyles) btnStyles.classList.remove('is-active');

            if (window.CommentDoc) {
                window.CommentDoc.fetchComments();
            }
        } else {
            if (tabBtnStyles) tabBtnStyles.classList.add('active');
            if (tabBtnComments) tabBtnComments.classList.remove('active');
            if (panelStyles) panelStyles.classList.remove('d-none');
            if (panelComments) panelComments.classList.add('d-none');
            if (btnStyles) btnStyles.classList.add('is-active');
            if (btnComments) btnComments.classList.remove('is-active');
        }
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
                    iziToast.info({
                        title: 'ยกเลิกสำเร็จ',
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
            const isRevision = typeof data.has_revision_history !== 'undefined' ? data.has_revision_history : {{ !empty($isRevisionDoc) ? 'true' : 'false' }};
            const sendLabel = isRevision ? 'ส่งที่แก้ไข' : 'ส่งตรวจ';
            const sentLabel = isRevision ? 'ส่งที่แก้ไขแล้ว' : 'ส่งให้อาจารย์แล้ว';

            if (data.is_fully_submitted) {
                btnIcon.className = 'fas fa-check-circle text-success';
                btnText.innerText = `${sentLabel} (${data.approved_count}/${data.total_members})`;
            } else if (data.has_current_approved) {
                btnIcon.className = 'fas fa-clock text-warning';
                btnText.innerText = `คุณยืนยันแล้ว (${data.approved_count}/${data.total_members})`;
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

        if (footerNote) {
            if (isCompleted) {
                footerNote.innerHTML = '<i class="fas fa-lock me-1 text-success"></i> สมาชิกทุกคนยืนยันส่งเล่มเรียบร้อยแล้ว เอกสารถูกส่งให้อาจารย์ที่ปรึกษาแล้ว ไม่สามารถยกเลิกได้';
            } else {
                footerNote.innerHTML = '<i class="fas fa-info-circle me-1 text-primary"></i> สามารถยกเลิกการยืนยันได้ตลอดเวลา ตราบใดที่เพื่อนในกลุ่มยังกดยืนยันไม่ครบทุกคน';
            }
        }

        if (btnContainer) {
            if (isCompleted) {
                btnContainer.innerHTML = `
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-4 shadow-sm" disabled>
                        <i class="fas fa-check-circle me-1"></i> ยืนยันส่งเล่มให้อาจารย์แล้ว (ไม่สามารถยกเลิกได้)
                    </button>
                `;
            } else if (data.has_current_approved) {
                btnContainer.innerHTML = `
                    <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-outline-danger rounded-pill px-4 shadow-sm" onclick="toggleMyApproval()">
                        <i class="fas fa-undo me-1"></i> ยกเลิกการยืนยันของฉัน
                    </button>
                `;
            } else {
                if (window.hasImageWarnings) {
                    btnContainer.innerHTML = `
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-secondary rounded-pill px-4 shadow-sm" onclick="toggleMyApproval()" disabled>
                            <i class="fas fa-exclamation-triangle me-1 text-warning"></i> มีรูปภาพเกิน 5 MB (ส่งไม่ได้)
                        </button>
                    `;
                } else {
                    const isRevision = typeof data.has_revision_history !== 'undefined' ? data.has_revision_history : {{ !empty($isRevisionDoc) ? 'true' : 'false' }};
                    const confirmLabel = isRevision ? 'ยืนยันส่งที่แก้ไข' : 'ยืนยันส่งเล่มตรวจ';
                    btnContainer.innerHTML = `
                        <button type="button" id="btnToggleMyApproval" class="btn btn-sm btn-primary rounded-pill px-4 shadow-sm" onclick="toggleMyApproval()">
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

{{-- โหลดโมดูลระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (BackToEdit & Comment Module) --}}
<script src="{{ asset('js/backtoedit_and_commentdoc.js') }}?v={{ time() }}"></script>
<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกที่ 11: เชื่อมต่อระบบข้อเสนอแนะและการตรวจเล่มส่วนกลาง (CommentDoc Module)
    |--------------------------------------------------------------------------
    | • ทำงานก่อน: หน้าเว็บและ commentdoc.js โหลดเสร็จสมบูรณ์
    | • ทำงาน: กำหนดค่า projectId, endpoint และ token ให้ CommentDoc เริ่มต้นทำงาน
    | • ทำงานต่อ: ผูก Event ของ Offcanvas และ Form พร้อมเรนเดอร์คอมเมนต์แบบ AJAX
    */
    $(document).ready(function() {
        if (window.CommentDoc) {
            // [บล็อก: ครอบ updateCounts เพื่อแจ้งเตือนนักศึกษาเมื่อมีข้อความสั่งแก้ไข]
            const originalUpdateCounts = window.CommentDoc.updateCounts;
            window.CommentDoc.updateCounts = function(pending, resolved, total, feedback) {
                if (typeof originalUpdateCounts === 'function') {
                    originalUpdateCounts.apply(this, arguments);
                }

                // ควบคุมแอนิเมชันกระพริบของ Badge สีแดง บนปุ่ม Header Bar
                const $badge = $('#badgePendingCommentsCount');
                const $tabBadge = $('#badgeTabComments');
                if (pending > 0) {
                    $badge.text(pending).removeClass('d-none').addClass('badge-pending-pulse');
                    if ($tabBadge.length) $tabBadge.text(pending).removeClass('d-none');

                    // แจ้งเตือนเฉพาะฝั่งนักศึกษา ครั้งแรกที่โหลดพบข้อความสั่งแก้ไขที่ค้างอยู่
                    if (typeof iziToast !== 'undefined' && !window._hasShownPendingCommentToast) {
                        window._hasShownPendingCommentToast = true;
                        iziToast.warning({
                            title: 'มีข้อความสั่งแก้ไข (' + pending + ' ข้อ)',
                            message: 'อาจารย์หรือเจ้าหน้าที่ได้ส่งข้อเสนอแนะ/สั่งแก้ไขเล่มโครงงาน กรุณาตรวจสอบที่ปุ่ม "ติชม & แก้ไข"',
                            position: 'topRight',
                            timeout: 9000,
                            icon: 'fas fa-exclamation-circle',
                            buttons: [
                                ['<button class="btn btn-xs btn-primary fw-bold px-2 py-1 ms-2" style="font-size: 11px;">เปิดดูข้อความสั่งแก้</button>', function (instance, toast) {
                                    instance.hide({ transitionOut: 'fadeOut' }, toast, 'button');
                                    toggleCommentsSidebar(true);
                                }, true]
                            ]
                        });
                    }
                } else {
                    $badge.text('0').addClass('d-none').removeClass('badge-pending-pulse');
                    if ($tabBadge.length) $tabBadge.text('0').addClass('d-none');
                }
            };

            window.CommentDoc.init({
                projectId: {{ $docInfo['project_id'] ?? 'null' }},
                endpoint: '{{ url("/collabora/comments") }}',
                csrfToken: '{{ csrf_token() }}',
                offcanvasSelector: '#custom-sidebar'
            });

            // ดึงข้อมูลข้อความสั่งแก้ล่าสุดทันทีที่เปิดหน้าจอ เพื่ออัปเดต Badge และแจ้งเตือนนักศึกษา
            window.CommentDoc.fetchComments();
        }
    });
</script>
