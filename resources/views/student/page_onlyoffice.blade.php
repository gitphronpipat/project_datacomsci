<!-- OnlyOffice Docs API -->
<script src="http://localhost:8080/web-apps/apps/api/documents/api.js"></script>

<style>
    /*
    |--------------------------------------------------------------------------
    | กล่องควบคุมเอกสาร OnlyOffice ในหน้า Dashboard นักศึกษา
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
        height: 34px    !important;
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

    .doc-editor-wrapper.is-fullscreen .btn-manual-save,
    .doc-editor-wrapper.is-fullscreen .btn-fullscreen {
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

    .doc-editor-wrapper.is-fullscreen #onlyoffice-editor {
        width: 100% !important;
        height: 100% !important;
    }

    /* แถบหัวเอกสาร (Editor Header Bar) */
    .doc-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 4px 20px;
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
        background: #eff6ff;
        color: #2563eb;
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

    /* ปุ่มบันทึกเอกสาร */
    .btn-manual-save {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #ffffff;
        border: none;
        padding: 7px 18px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.3);
    }

    .btn-manual-save:hover:not(:disabled) {
        background: linear-gradient(135deg, #1d4ed8, #1e40af);
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.4);
    }

    .btn-manual-save:disabled {
        background: #94a3b8;
        cursor: not-allowed;
        box-shadow: none;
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

    /* Spinner หมุนตอนเซฟ */
    .save-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-radius: 50%;
        border-top-color: #ffffff;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* พื้นที่ iframe ของ OnlyOffice */
    .editor-container {
        width: 100%;
        height: calc(100vh - 180px);
        min-height: 600px;
        background: #f1f5f9;
        position: relative;
    }

    #onlyoffice-editor {
        width: 100%;
        height: 100%;
    }

    /*
    |--------------------------------------------------------------------------
    | Notification แจ้งเตือนรูปภาพขนาดใหญ่
    |--------------------------------------------------------------------------
    */
    #image-warning {
        display: none;
        position: fixed;
        top: 80px;
        right: 24px;
        width: 380px;
        max-width: 90vw;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 5px solid #f59e0b;
        border-radius: 10px;
        padding: 16px 18px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
        z-index: 9999999;
        animation: slideDown 0.3s ease-out;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    #image-warning-title {
        font-weight: 600;
        margin-bottom: 6px;
        font-size: 14px;
        color: #b45309;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    #image-warning-list {
        margin: 0;
        padding-left: 18px;
        font-size: 13px;
        color: #78350f;
        line-height: 1.5;
    }

    #image-warning-close {
        position: absolute;
        top: 10px;
        right: 12px;
        border: none;
        background: transparent;
        font-size: 18px;
        color: #92400e;
        cursor: pointer;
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
            max-width: 200px;
            font-size: 14px;
        }

        .save-indicator {
            display: none;
        }

        .btn-manual-save {
            padding: 6px 12px;
            font-size: 12.5px;
        }

        .btn-fullscreen {
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .editor-container {
            height: calc(100vh - 230px);
            min-height: 480px;
        }
    }
</style>

<!-- กรอบพื้นที่แสดงเอกสาร ONLYOFFICE -->
<div class="doc-editor-wrapper" id="editorWrapper">
    <!-- แถบด้านบน (Header Bar) -->
    <div class="doc-header-bar">
        <div class="doc-title-section">
            <div class="doc-icon-badge">
                <i class="fas fa-file-word"></i>
            </div>
            <div>
                <div class="doc-title-text" title="{{ $docInfo['display_title'] ?? 'เอกสารโครงงาน' }}">
                    {{ $docInfo['display_title'] ?? 'เอกสารโครงงาน' }}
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

            <!-- ปุ่มบันทึกเอกสาร -->
            <button id="btnManualSave" class="btn-manual-save" onclick="triggerManualSave()">
                <span id="saveIcon"><i class="fas fa-save"></i></span>
                <span id="saveBtnText">บันทึกเอกสาร</span>
            </button>

            <!-- ปุ่มขยายเต็มจอ -->
            <button id="btnFullscreen" class="btn-fullscreen" onclick="toggleFullscreen()" title="ขยายเต็มจอ / ย่อขนาด">
                <span id="fsIcon"><i class="fas fa-expand"></i></span>
                <span id="fsText">เต็มจอ</span>
            </button>
        </div>
    </div>

    <!-- พื้นที่แสดง OnlyOffice Editor -->
    <div class="editor-container">
        <div id="onlyoffice-editor"></div>
    </div>
</div>

<!-- กล่องแจ้งเตือนรูปภาพขนาดเกิน 5MB -->
<div id="image-warning">
    <button id="image-warning-close" onclick="closeWarning()">×</button>
    <div id="image-warning-title">
        <span>⚠️</span>
        <span>พบรูปภาพขนาดใหญ่ในเอกสาร</span>
    </div>
    <ul id="image-warning-list"></ul>
</div>

<!-- Toast แจ้งเตือนสั้นๆ -->
<div id="save-toast">
    <span id="toastIcon">✅</span>
    <span id="toastMessage">บันทึกเอกสารเรียบร้อยแล้ว</span>
</div>

<script>
    /*
    |--------------------------------------------------------------------------
    | การเริ่มต้น ONLYOFFICE DocsAPI
    |--------------------------------------------------------------------------
    */
    const config = @json($config ?? []);
    config.token = @json($token ?? '');

    // ดักจับ Event สถานะเอกสารถูกเปลี่ยนแปลง
    config.events = config.events || {};
    config.events.onDocumentStateChange = function(event) {
        const statusText = document.getElementById('saveStatusText');
        const dot = document.getElementById('saveDot');
        if (event && event.data) {
            statusText.textContent = 'มีข้อมูลยังไม่ได้เซฟ';
            dot.style.background = '#f59e0b';
        } else {
            statusText.textContent = 'บันทึกแล้ว';
            dot.style.background = '#10b981';
        }
    };

    const editor = new DocsAPI.DocEditor("onlyoffice-editor", config);
    const documentKey = config.document ? config.document.key : '';

    /*
    |--------------------------------------------------------------------------
    | [โค้ดเดิม - สั่ง Force Save ทุก 5 วินาที]:
    | คอมเมนต์เก็บไว้ตามที่ต้องการ หากต้องการเปิดใช้งานรอบเดิมให้ uncomment ได้ทันที
    |--------------------------------------------------------------------------
    */
    /*
    setInterval(() => {
        fetch('/onlyoffice/force-save', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ key: documentKey })
        })
        .then(response => response.json())
        .then(data => { console.log('Force Save:', data); })
        .catch(error => { console.error('Force Save Error:', error); });
    }, 5000);
    */

    /*
    |--------------------------------------------------------------------------
    | ฟังก์ชันบันทึกเอกสาร (Manual Save เมื่อผู้ใช้กดปุ่ม)
    |--------------------------------------------------------------------------
    */
    let isSaving = false;

    function triggerManualSave() {
        if (isSaving || !documentKey) return;

        isSaving = true;
        const btn = document.getElementById('btnManualSave');
        const icon = document.getElementById('saveIcon');
        const text = document.getElementById('saveBtnText');
        const statusText = document.getElementById('saveStatusText');
        const dot = document.getElementById('saveDot');

        btn.disabled = true;
        icon.innerHTML = '<span class="save-spinner"></span>';
        text.textContent = 'กำลังบันทึก...';
        statusText.textContent = 'กำลังบันทึก...';
        dot.style.background = '#3b82f6';

        fetch('/onlyoffice/force-save', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ key: documentKey })
        })
        .then(response => response.json())
        .then(data => {
            console.log('Force Save Success:', data);
            showToast('✅ บันทึกเอกสารเรียบร้อยแล้ว');
            const now = new Date();
            const timeStr = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
            statusText.textContent = `บันทึกแล้ว (${timeStr})`;
            dot.style.background = '#10b981';

            // ตรวจสอบ Warning รูปภาพเฉพาะจังหวะหลังเซฟเสร็จ
            setTimeout(checkWarning, 1200);
        })
        .catch(error => {
            console.error('Save Error:', error);
            showToast('❌ บันทึกล้มเหลว กรุณาลองใหม่');
            statusText.textContent = 'บันทึกล้มเหลว';
            dot.style.background = '#ef4444';
        })
        .finally(() => {
            setTimeout(() => {
                btn.disabled = false;
                icon.innerHTML = '<i class="fas fa-save"></i>';
                text.textContent = 'บันทึกเอกสาร';
                isSaving = false;
            }, 800);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ตรวจสอบ Warning รูปภาพขนาดใหญ่ (เรียกเฉพาะหลังเซฟเสร็จ)
    |--------------------------------------------------------------------------
    */
    let warningChecking = false;

    function checkWarning() {
        if (warningChecking) return;
        warningChecking = true;

        fetch('/onlyoffice/check-warning')
        .then(response => response.json())
        .then(data => {
            if (data.warnings && data.warnings.length > 0) {
                showWarning(data.warnings);
            }
        })
        .catch(error => {
            console.error('Warning check error:', error);
        })
        .finally(() => {
            warningChecking = false;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | [โค้ดเดิม - ตรวจสอบ Warning ทุก 3 วินาที]:
    | คอมเมนต์เก็บไว้ตามที่ต้องการ หากต้องการเปิดใช้งานรอบเดิมให้ uncomment ได้ทันที
    |--------------------------------------------------------------------------
    */
    /*
    setInterval(checkWarning, 3000);
    */

    function showWarning(warnings) {
        const list = document.getElementById('image-warning-list');
        list.innerHTML = '';
        warnings.forEach(image => {
            const li = document.createElement('li');
            li.textContent = `${image.name} มีขนาด ${image.size_mb} MB (แนะนำไม่เกิน 5 MB)`;
            list.appendChild(li);
        });
        document.getElementById('image-warning').style.display = 'block';
    }

    function closeWarning() {
        document.getElementById('image-warning').style.display = 'none';
    }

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
    | ทำงานเต็มพื้นที่ภายในแท็บหน้าเว็บ โดยคงแถบเบราว์เซอร์และ Taskbar ของระบบไว้
    */
    function toggleFullscreen() {
        const wrapper = document.getElementById('editorWrapper');
        if (!wrapper) return;

        const isFs = wrapper.classList.toggle('is-fullscreen');

        // ล็อก scroll ของ body เมื่อเปิดเต็มจอ เพื่อไม่ให้หน้าเว็บด้านหลังเลื่อน
        if (isFs) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }

        updateFsButton(isFs);

        // กระตุ้นให้ OnlyOffice คำนวณขนาดและวาดหน้าเอกสารใหม่เต็มพื้นที่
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

    // กดปุ่ม Esc บนคีย์บอร์ดเพื่อออกจากโหมดเต็มหน้าต่าง
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            const wrapper = document.getElementById('editorWrapper');
            if (wrapper && wrapper.classList.contains('is-fullscreen')) {
                toggleFullscreen();
            }
        }
    });
</script>
