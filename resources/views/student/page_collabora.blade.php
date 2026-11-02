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

    .doc-editor-wrapper.is-fullscreen .doc-group-badge {
        font-size: 11px !important;
        padding: 1px 7px !important;
        border-radius: 12px !important;
    }

    .doc-editor-wrapper.is-fullscreen .doc-actions-section {
        gap: 8px !important;
    }

    .doc-editor-wrapper.is-fullscreen .save-indicator {
        font-size: 12px !important;
        gap: 5px !important;
    }

    .doc-editor-wrapper.is-fullscreen .save-indicator-dot {
        width: 7px !important;
        height: 7px !important;
    }



    .doc-editor-wrapper.is-fullscreen .btn-fullscreen,
    .doc-editor-wrapper.is-fullscreen .btn-sidebar-toggle {
        padding: 3px 10px !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        gap: 5px !important;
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


    .doc-actions-section {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .save-indicator {
        font-size: 13px;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .save-indicator-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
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

    /* แถบเครื่องมือและจัดการสไตล์ฝั่งขวา (Custom Right Sidebar) */
    .custom-sidebar {
        width: 275px;
        height: 100%;
        background: #f8fafc;
        border-left: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: all 0.25s ease;
        z-index: 20;
    }

    .custom-sidebar.is-collapsed {
        display: none;
    }

    .sidebar-header {
        padding: 10px 14px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .sidebar-header h3 {
        margin: 0;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sidebar-close {
        background: transparent;
        border: none;
        font-size: 18px;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
        padding: 3px 6px;
        border-radius: 6px;
        transition: all 0.15s ease;
    }

    .sidebar-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .sidebar-body {
        flex: 1;
        overflow-y: auto;
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    /* การ์ดใน Sidebar */
    .sidebar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 10px 11px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .sidebar-card-title {
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 5px;
    }



    /* รายการสไตล์ด่วน */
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

    /* Toast แจ้งเตือนสถานะบันทึก */
    #save-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #0f172a;
        color: #f8fafc;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 500;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        z-index: 9999999;
        display: none;
        align-items: center;
        gap: 8px;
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
            width: 86%;
            max-width: 275px;
            box-shadow: -6px 0 24px rgba(0, 0, 0, 0.18);
            z-index: 50;
        }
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

        </div>

        <div class="doc-actions-section">
            <!-- สถานะการบันทึก -->
            <div class="save-indicator">
                <span class="save-indicator-dot" id="saveDot"></span>
                <span id="saveStatusText">พร้อมใช้งาน</span>
            </div>




            <!-- ปุ่มขยายเต็มจอ -->
            <button id="btnFullscreen" class="btn-fullscreen" onclick="toggleFullscreen()" title="ขยายเต็มจอ / ย่อขนาด">
                <span id="fsIcon"><i class="fas fa-expand"></i></span>
                <span id="fsText">เต็มจอ</span>
            </button>

            <!-- ปุ่มเปิด-ปิดแถบสไตล์ด่วน -->
            <button id="btnToggleSidebar" class="btn-sidebar-toggle" onclick="toggleSidebar()" title="เปิด/ปิด แถบสไตล์ด่วน">
                <i class="fas fa-bolt"></i>
                <span id="sidebarBtnText">สไตล์ด่วน</span>
            </button>
        </div>
    </div>

    <!-- พื้นที่แสดง Collabora Online Frame และแถบสไตล์ด่วน -->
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

        <!-- Custom Right Sidebar Panel (สไตล์ด่วน คลิกเดียวติด) -->
        <aside id="custom-sidebar" class="custom-sidebar is-collapsed">
            <div class="sidebar-header">
                <h3>⚡ สไตล์ด่วน (คลิกเดียวติด)</h3>
                <button type="button" class="sidebar-close" onclick="toggleSidebar()" title="ปิดแถบ">&times;</button>
            </div>

            <div class="sidebar-body">
                <!-- สไตล์มาตรฐานราชการด่วน -->
                <div class="sidebar-card">
                    <div class="sidebar-card-title">⚡ สไตล์ด่วน (คลิกเดียวติด)</div>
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

<!-- Toast แจ้งเตือนสั้นๆ -->
<div id="save-toast">
    <span id="toastIcon">✅</span>
    <span id="toastMessage">บันทึกเอกสารเรียบร้อยแล้ว</span>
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
        const statusText = document.getElementById('saveStatusText');
        const dot = document.getElementById('saveDot');

        if (statusText) statusText.textContent = 'กำลังบันทึก...';
        if (dot) dot.style.background = '#0284c7';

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
        const statusText = document.getElementById('saveStatusText');
        const dot = document.getElementById('saveDot');

        if (success) {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
            if (statusText) statusText.textContent = `บันทึกแล้ว (${timeStr})`;
            if (dot) dot.style.background = '#10b981';

            // ตรวจสอบ Warning รูปภาพขนาดใหญ่หลังเซฟเสร็จ (รวบจังหวะเซฟผ่าน scheduleWarningCheck)
            scheduleWarningCheck(1200);
        } else {
            if (statusText) statusText.textContent = 'บันทึกล้มเหลว';
            if (dot) dot.style.background = '#ef4444';
        }

        isSaving = false;
    }

    /*
    |--------------------------------------------------------------------------
    | ดักฟัง Events ตอบกลับจาก Collabora Online Iframe
    |--------------------------------------------------------------------------
    */
    window.addEventListener('message', function (event) {
        if (!event.data) return;
        try {
            const data = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;

            // ซ่อน Loading Overlay ทันทีที่เอกสารโหลดเสร็จสมบูรณ์
            if (data.MessageId === 'App_LoadingStatus' && data.Values && data.Values.Status === 'Document_Loaded') {
                const loader = document.getElementById('collabora-loading');
                if (loader) loader.classList.add('is-hidden');
            }

            // บันทึกไฟล์เข้า WOPI สำเร็จ
            if (data.MessageId === 'Action_Save_Resp') {
                finalizeSaveState(data.Values && data.Values.success !== false);
            }

            // ตรวจจับสถานะเอกสารถูกพิมพ์แก้ไข (Doc_ModifiedStatus)
            if (data.MessageId === 'Doc_ModifiedStatus') {
                const statusText = document.getElementById('saveStatusText');
                const dot = document.getElementById('saveDot');
                if (data.Values && data.Values.Modified) {
                    statusText.textContent = 'กำลังพิมพ์...';
                    dot.style.background = '#f59e0b';

                    // [ระบบ Auto-save อัตโนมัติเมื่อหยุดพิมพ์]:
                    // เมื่อหยุดพิมพ์ครบ 2.5 วินาที สั่งเซฟทันทีโดยไม่ต้องกดปุ่ม
                    if (autoSaveTimer) clearTimeout(autoSaveTimer);
                    autoSaveTimer = setTimeout(function () {
                        triggerCollaboraSave(true);
                    }, 2500);
                } else {
                    const now = new Date();
                    const timeStr = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
                    statusText.textContent = `บันทึกแล้ว (${timeStr})`;
                    dot.style.background = '#10b981';

                    // ตรวจสอบ Warning รูปภาพขนาดใหญ่หลังจาก Collabora บันทึกเสร็จ
                    scheduleWarningCheck(1200);
                }
            }

        } catch (e) {
            // ละเว้นกรณี message อื่นๆ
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
            } else {
                closeWarning();
            }
        })
        .catch(error => {
            console.error('Collabora warning check error:', error);
        })
        .finally(() => {
            warningChecking = false;
        });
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
    | Toast แจ้งเตือนสั้นๆ
    |--------------------------------------------------------------------------
    */
    function showToast(message) {
        const toast = document.getElementById('save-toast');
        document.getElementById('toastMessage').textContent = message;
        toast.style.display = 'flex';
        setTimeout(() => {
            toast.style.display = 'none';
        }, 3000);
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

    // [บล็อก 1: สลับเปิด-ปิดแถบด้านข้าง (Toggle Sidebar)]
    // ก่อนหน้า: ผู้ใช้คลิกปุ่ม #btnToggleSidebar บน Header Bar หรือปุ่มปิดบน Sidebar
    // ทำงาน: สลับคลาส is-collapsed และกระตุ้น window resize event ให้เบราว์เซอร์จัดสัดส่วนใหม่
    // ถัดไป: iframe ของ Collabora ขยายหรือหดความกว้างอัตโนมัติให้พอดีกับหน้าจอ
    function toggleSidebar() {
        const sidebar = document.getElementById('custom-sidebar');
        const btn = document.getElementById('btnToggleSidebar');
        if (!sidebar) return;

        const isCollapsed = sidebar.classList.toggle('is-collapsed');
        if (btn) {
            btn.classList.toggle('is-active', !isCollapsed);
        }

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 150);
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
    // ถัดไป: เอกสารเปลี่ยนรูปแบบตามค่าที่เลือก พร้อมแสดง Toast แจ้งเตือน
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
        const label = size ? ` (${size}pt)` : (justify ? ' (Justify)' : '');
        showToast(`✨ นำสไตล์ไปใช้แล้ว${label}`);
    }

</script>
