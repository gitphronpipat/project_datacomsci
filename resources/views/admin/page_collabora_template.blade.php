{{--
    หน้าจอเปิดเอกสาร Collabora Online สำหรับผู้ดูแลระบบ (Admin Template Editor & Viewer)
    - มี Dropdown เลือกเวอร์ชันที่จะเปิด เหมือนของอาจารย์:
      • เลือกเวอร์ชันหลักปัจจุบัน (v{{ $activeVersion }}): เปิดโหมดแก้ไข มีปุ่มบันทึก และปุ่มบันทึกเวอร์ชันใหม่
      • เลือกเวอร์ชันย้อนหลัง (v1, v2...): เปิดโหมดดูอย่างเดียว มีปุ่มเลือกนำเวอร์ชันนี้มาใช้งานเป็นแม่แบบหลัก
--}}

<style>
    .editor-container {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 85px);
        height: calc(100dvh - 85px);
        min-height: 500px;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.05);
    }

    .editor-container.is-fullscreen {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        height: 100dvh;
        z-index: 1045 !important;
        border-radius: 0;
        border: none;
    }

    /* ปุ่มแสดงผลเต็มหน้าจอ (Soft Tint Darken Hover) */
    .btn-fullscreen {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 0 14px;
        border-radius: 8px;
        height: 32px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .btn-fullscreen:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* ปุ่มมาตรฐานระบบแบบ Muted-Classic Solid + ตัวอักษรขาว + Darken Hover สำหรับแถบหัวข้อและ Modal */
    .editor-header-bar .btn-outline-primary:not(:disabled) {
        background-color: #2b63d4 !important;
        border: 1.5px solid #2b63d4 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .editor-header-bar .btn-outline-primary:not(:disabled) i {
        color: #ffffff !important;
    }
    .editor-header-bar .btn-outline-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
        color: #ffffff !important;
    }
    .editor-header-bar .btn-outline-primary:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    .editor-header-bar .btn-outline-success:not(:disabled) {
        background-color: #239460 !important;
        border: 1.5px solid #239460 !important;
        color: #ffffff !important;
        font-weight: 500;
    }
    .editor-header-bar .btn-outline-success:not(:disabled) i {
        color: #ffffff !important;
    }
    .editor-header-bar .btn-outline-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
    }
    .editor-header-bar .btn-outline-success:hover:not(:disabled) i {
        color: #ffffff !important;
    }

    /* ปุ่มยืนยันหลักภายใน Modal (โทน Muted-Classic + Darken Hover) */
    #modalSelectThisVersion .btn-primary {
        background-color: #2b63d4 !important;
        border-color: #2b63d4 !important;
        color: #ffffff !important;
    }
    #modalSelectThisVersion .btn-primary:hover:not(:disabled) {
        background-color: #1f55c9 !important;
        border-color: #1f55c9 !important;
    }
    #modalSaveVersion .btn-success {
        background-color: #239460 !important;
        border-color: #239460 !important;
        color: #ffffff !important;
    }
    #modalSaveVersion .btn-success:hover:not(:disabled) {
        background-color: #198754 !important;
        border-color: #198754 !important;
    }

    .editor-header-bar {
        padding: 8px 16px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        z-index: 10;
    }

    .editor-frame-wrapper {
        flex: 1;
        width: 100%;
        height: 100%;
        min-height: 0;
        position: relative;
        background: #f1f5f9;
    }

    #collabora-frame {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    .status-indicator {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        color: #15803d;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        padding: 3px 10px;
        border-radius: 20px;
    }

    .status-readonly-indicator {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        color: #0369a1;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        padding: 3px 10px;
        border-radius: 20px;
    }

    .pulse-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16a34a;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7);
        animation: pulseAnimation 1.8s infinite;
    }

    @keyframes pulseAnimation {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(22, 163, 74, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
    }

    /* สไตล์ Dropdown เลือกเวอร์ชัน */
    .dropdown-version-menu {
        min-width: 310px;
        max-height: 420px;
        overflow-y: auto;
    }
    .dropdown-version-menu::-webkit-scrollbar {
        width: 4px;
    }
    .dropdown-version-menu::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    @media (max-width: 767.98px) {
        .editor-container {
            height: calc(100vh - 150px);
            height: calc(100dvh - 150px);
            min-height: 450px;
        }
        .editor-header-bar {
            padding: 8px 10px;
            gap: 8px;
            flex-direction: column;
            align-items: stretch;
        }
        .editor-header-bar > div {
            width: 100%;
        }
        .editor-header-bar .filter-input-group {
            width: 100%;
            max-width: 100%;
        }
        .dropdown-version-menu {
            min-width: 240px;
            max-width: calc(100vw - 32px);
        }
    }

    @media (max-width: 575.98px) {
        #modalSaveVersion .modal-footer .btn {
            flex: 1 1 auto;
        }
    }
</style>

<section class="py-2">
    <div class="container-fluid">
        <div class="editor-container">

            {{-- แถบเครื่องมือด้านบน (Editor Header Bar) --}}
            <div class="editor-header-bar">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    {{-- ชื่อเอกสารแม่แบบที่เปิดอยู่ --}}
                    <div class="d-none d-md-flex align-items-center gap-2">
                        <i class="fas fa-file-word text-primary"></i>
                        <span class="fw-bold text-dark" style="font-size: 13.5px;">{{ $docTitle ?? 'testtemplate' }}</span>
                    </div>

                    <div class="vr mx-1 my-1 text-muted opacity-50 d-none d-md-block"></div>

                    {{--
                    |--------------------------------------------------------------------------
                    | [บล็อก: ตัวเลือกเวอร์ชันแม่แบบเอกสารแบบ Custom Smooth Select มาตรฐานระบบ]
                    |--------------------------------------------------------------------------
                    | • ทำงานก่อน: โหลดประวัติเวอร์ชันของเทมเพลต Word
                    | • ทำงาน: แสดงไอคอนเวอร์ชันและดรอปดาวน์ทรงมน 8px เลือกเปิดเวอร์ชันหลักหรือย้อนหลัง
                    | • ทำงานต่อ: เมื่อเปลี่ยนตัวเลือก จะ redirect ไปยัง URL ของเวอร์ชันที่เลือก
                    --}}
                    <div class="filter-input-group">
                        <span class="input-group-text bg-light border-end-0 text-primary" title="เลือกเวอร์ชันแม่แบบที่จะเปิด">
                            <i class="fas fa-layer-group"></i>
                        </span>
                        <select id="selectTemplateVersion" class="custom-select-smooth" title="เลือกเวอร์ชันแม่แบบ" onchange="window.location.href = this.value">
                            <option value="{{ url('/pc-csmju/admin/document') }}" {{ empty($isReadOnly) ? 'selected' : '' }}>
                                เวอร์ชัน v{{ $activeVersion }} (แม่แบบหลักแก้ไขได้)
                            </option>
                            @if(!empty($versionHistory) && count($versionHistory) > 1)
                                @foreach($versionHistory as $vh)
                                    @php
                                        $vItem = ltrim(str_replace('.0', '', (string)($vh['version'] ?? '1')), 'vV');
                                        $isItemActive = ((string)$vItem === (string)$activeVersion);
                                        $isItemSelected = (!empty($isReadOnly) && (string)$vItem === (string)$selectedVersion);
                                        $vDate = !empty($vh['created_at']) ? date('d/m/Y H:i', strtotime($vh['created_at'])) : '-';
                                    @endphp
                                    @if(!$isItemActive)
                                        <option value="{{ url('/pc-csmju/admin/document?version=' . $vItem) }}" {{ $isItemSelected ? 'selected' : '' }}>
                                            เวอร์ชัน v{{ $vItem }} ({{ $vDate }}) - ดูย้อนหลัง
                                        </option>
                                    @endif
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                {{-- ฝั่งขวา: ปุ่มบันทึกเอกสาร หรือ ปุ่มเลือกใช้งานเวอร์ชัน --}}
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if(!empty($isReadOnly))
                        {{-- ป้ายโหมดดูอย่างเดียว --}}
                        <div class="status-readonly-indicator d-none d-sm-inline-flex">
                            <i class="fas fa-lock"></i>
                            <span>โหมดดูอย่างเดียว</span>
                        </div>

                        {{-- ปุ่มเลือกนำเวอร์ชันนี้มาใช้งานเป็นแม่แบบหลัก (ทรงมาตรฐานระบบ) --}}
                        <button type="button" 
                                class="btn btn-sm btn-outline-primary rounded-3 px-3.5 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5 fw-medium"
                                style="font-size: 13px;" onclick="confirmSelectThisVersion('{{ $selectedVersion }}')">
                            <i class="fas fa-check-circle"></i>
                            <span>เลือกใช้งานเวอร์ชัน v{{ $selectedVersion }} นี้</span>
                        </button>
                    @else
                        {{-- ไฟสถานะ Collabora (โหมดบันทึกด้วยตนเอง - ไม่เซฟอัตโนมัติ) --}}
                        <div class="status-indicator d-none d-sm-inline-flex" id="templateStatusBadge">
                            <div class="pulse-dot" id="templatePulseDot"></div>
                            <span id="templateStatusText">ไม่เซฟอัตโนมัติ (กดบันทึกเอง)</span>
                        </div>

                        {{-- ปุ่มสั่งเซฟเข้าดิสก์ทันที (ทรงมาตรฐานระบบ) --}}
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5"
                                style="font-size: 13px;" onclick="triggerCollaboraSave()" id="btnQuickSave">
                            <i class="fas fa-save"></i>
                            <span id="saveBtnText">บันทึกเอกสาร</span>
                        </button>

                        {{-- ปุ่มบันทึกเวอร์ชันใหม่ (ทรงมาตรฐานระบบ) --}}
                        <button type="button" class="btn btn-sm btn-outline-success rounded-3 px-3.5 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5 fw-medium"
                                style="font-size: 13px;" onclick="openSaveVersionModal()">
                            <i class="fas fa-bookmark"></i>
                            <span>บันทึกเวอร์ชันใหม่</span>
                        </button>
                    @endif

                    {{-- ปุ่มแสดงผลเต็มหน้าต่างเบราว์เซอร์ (ทรงมาตรฐานระบบตามรูปที่ 2) --}}
                    <button type="button" 
                            class="btn-fullscreen shadow-2xs" 
                            id="btnToggleFullscreen"
                            onclick="toggleFullscreen()"
                            title="แสดงผลเต็มหน้าต่างเบราว์เซอร์">
                        <i class="fas fa-expand" id="iconFullscreen"></i>
                        <span id="textFullscreen">เต็มจอ</span>
                    </button>
                </div>
            </div>

            {{-- กรอบ iframe แสดงผลโปรแกรม Collabora Online --}}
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
</section>

{{-- Modal ยืนยันการเลือกใช้งานเวอร์ชันนี้ (อิงสไตล์ theme/alertmodal.blade.php) --}}
@if(!empty($isReadOnly))
<div class="modal fade" id="modalSelectThisVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <form method="POST" action="{{ url('/pc-csmju/admin/infoword/select-version/' . $selectedVersion) }}">
                @csrf
                <div class="modal-body text-center p-4 pt-4 pb-5">
                    <div class="alert-i-con">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle shadow-sm"
                             style="width: 76px; height: 76px; font-size: 30px;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-3 fs-5">
                        ยืนยันการเลือกใช้งานแม่แบบ?
                    </h4>
                    <p class="text-muted small" style="margin-bottom: 2rem !important; line-height: 1.6;">
                        ต้องการนำเอกสาร <strong class="text-primary">เวอร์ชัน v{{ $selectedVersion }}</strong> มาตั้งเป็นแม่แบบหลัก (<code class="text-primary">testtemplate.docx</code>) ใช่หรือไม่
                    </p>
                    <div class="d-flex justify-content-center alert-btn">
                        <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal">
                            ยกเลิก
                        </button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 shadow-sm">
                            <i class="fas fa-check me-1"></i> ยืนยัน
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal บันทึกเวอร์ชันใหม่ (Save Version Snapshot) --}}
<div class="modal fade" id="modalSaveVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 460px;">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 16px;">
                    <i class="fas fa-bookmark text-success"></i> บันทึกเวอร์ชันใหม่ (Version Snapshot)
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <p class="text-muted small mb-3" style="font-size: 12.5px; line-height: 1.5;">
                    ระบบจะทำการสำรองไฟล์แม่แบบล่าสุดเก็บไว้เป็นเวอร์ชันใหม่ในประวัติ และตั้งเป็นแม่แบบตั้งต้นสำหรับนักศึกษากลุ่มใหม่ทันที
                </p>
                <div class="mb-3">
                    <label for="inputVersionDocName" class="form-label small fw-semibold text-dark">
                        ชื่อเอกสาร (ชื่อไฟล์แม่แบบ):
                    </label>
                    <input type="text" id="inputVersionDocName" class="form-control rounded-3"
                           value="{{ $docTitle ?? '' }}"
                           placeholder="เช่น โครงงานวิจัย_2569_ฉบับปรับปรุง (เว้นว่างเพื่อตั้งชื่ออัตโนมัติ)"
                           style="font-size: 13px;">
                </div>
                <div class="mb-3">
                    <label for="inputVersionNote" class="form-label small fw-semibold text-dark">
                        บันทึกช่วยจำ / สิ่งที่แก้ไขในรอบนี้ (Changelog):
                    </label>
                    <textarea id="inputVersionNote" class="form-control rounded-3" rows="3" 
                              placeholder="เช่น ปรับแก้หน้าปก, อัปเดตรายชื่ออาจารย์, ปรับระยะขอบบทที่ 1..." style="font-size: 13px;"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 pb-4 px-4 gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-light border rounded-3 px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 13px;">
                    ยกเลิก
                </button>
                <button type="submit" class="btn btn-sm btn-success rounded-3 px-3.5 py-1.5 fw-medium shadow-sm" style="font-size: 13px;" onclick="submitNewVersion()">
                    <i class="fas fa-check me-1"></i> ยืนยันบันทึกเวอร์ชัน
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกสคริปต์เชื่อมต่อ Collabora Online PostMessage API
    |--------------------------------------------------------------------------
    | • sendHostPostmessageReady: ส่งสัญญาณยืนยันความพร้อมไปยัง Collabora
    | • triggerCollaboraSave: สั่งเซฟเอกสารลง WOPI Storage ผ่าน Action_Save
    | • submitNewVersion: สั่งบันทึกเวอร์ชันใหม่พร้อมบันทึก Changelog
    | • confirmSelectThisVersion: เปิด Modal ยืนยันเลือกเวอร์ชันที่กำลังเปิดดูอยู่
    */
    function sendHostPostmessageReady() {
        var frame = document.getElementById('collabora-frame');
        if (frame && frame.contentWindow) {
            var readyJson = JSON.stringify({
                MessageId: 'Host_PostmessageReady',
                SendTime: Date.now()
            });
            frame.contentWindow.postMessage(readyJson, '*');
            frame.contentWindow.postMessage('Host_PostmessageReady', '*');
        }
    }

    var frameEl = document.getElementById('collabora-frame');
    if (frameEl) {
        frameEl.addEventListener('load', sendHostPostmessageReady);
    }
    setTimeout(sendHostPostmessageReady, 500);
    setTimeout(sendHostPostmessageReady, 1200);
    setTimeout(sendHostPostmessageReady, 2500);

    // [บล็อก: จัดการสถานะการแก้ไขและการบันทึกด้วยตนเอง (ไม่เซฟอัตโนมัติ)]
    // • ก่อนหน้า: Collabora ส่ง Event ผ่าน window.postMessage กลับมาที่หน้าหลัก
    // • การทำงาน: 1. หากมีการพิมพ์แก้ไข (Doc_ModifiedStatus = true) ให้เปลี่ยนป้ายแจ้งเตือนเป็น "มีการแก้ไข (ยังไม่บันทึก)" โดยไม่สั่งเซฟอัตโนมัติ
    //             2. เมื่อแอดมินกดปุ่ม "บันทึกเอกสาร" หรือ Ctrl+S และได้รับ Action_Save_Resp ให้รีเซ็ตสถานะกลับเป็นบันทึกแล้ว
    // • ถัดไป: ป้องกันไม่ให้มือเผลอแก้ไขแล้วระบบเซฟทับแม่แบบหลักโดยไม่รู้ตัว
    var isTemplateDirty = false;

    function updateTemplateStatusBadge(dirty) {
        isTemplateDirty = dirty;
        var badge = document.getElementById('templateStatusBadge');
        var dot = document.getElementById('templatePulseDot');
        var text = document.getElementById('templateStatusText');
        if (!badge || !text) return;

        if (dirty) {
            badge.style.color = '#b45309';
            badge.style.background = '#fffbeb';
            badge.style.borderColor = '#fde68a';
            if (dot) dot.style.background = '#f59e0b';
            text.textContent = 'มีการแก้ไข (ยังไม่บันทึก)';
        } else {
            badge.style.color = '#15803d';
            badge.style.background = '#f0fdf4';
            badge.style.borderColor = '#bbf7d0';
            if (dot) dot.style.background = '#16a34a';
            text.textContent = 'ไม่เซฟอัตโนมัติ (กดบันทึกเอง)';
        }
    }

    // ดักฟังข้อความตอบกลับจาก Collabora Online
    window.addEventListener('message', function(event) {
        if (!event.data) return;
        var msg = null;
        try {
            msg = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
        } catch(e) {
            return;
        }

        if (msg && msg.MessageId === 'Doc_ModifiedStatus' && msg.Values) {
            var isMod = (msg.Values.Modified === true || msg.Values.Modified === 'true' || msg.Values.Modified === 1);
            updateTemplateStatusBadge(isMod);
        }

        if (msg && msg.MessageId === 'Action_Save_Resp') {
            var isOk = !(msg.Values && msg.Values.success === false);
            if (isOk) {
                updateTemplateStatusBadge(false);
            }
            var btnText = document.getElementById('saveBtnText');
            if (btnText) {
                btnText.textContent = isOk ? 'บันทึกสำเร็จ!' : 'บันทึกล้มเหลว';
                setTimeout(function() {
                    btnText.textContent = 'บันทึกเอกสาร';
                }, 2000);
            }
        }
    });

    function triggerCollaboraSave() {
        var frame = document.getElementById('collabora-frame');
        if (!frame || !frame.contentWindow) return;

        var btnText = document.getElementById('saveBtnText');
        if (btnText) btnText.textContent = 'กำลังบันทึก...';

        // ส่ง DontSaveIfUnmodified: false เพื่อให้สั่งเซฟจริงลงไฟล์แม้ Collabora เคยส่ง Autosave ที่ถูกข้ามมาก่อน
        frame.contentWindow.postMessage(JSON.stringify({
            MessageId: 'Action_Save',
            Values: {
                DontTerminateEdit: true,
                DontSaveIfUnmodified: false,
                Notify: true
            }
        }), '*');
    }

    function openSaveVersionModal() {
        triggerCollaboraSave();

        var modalEl = document.getElementById('modalSaveVersion');
        if (!modalEl) return;
        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }

    function submitNewVersion() {
        var docName = document.getElementById('inputVersionDocName') ? document.getElementById('inputVersionDocName').value.trim() : '';
        var note = document.getElementById('inputVersionNote').value.trim();

        fetch('{{ url("/pc-csmju/admin/document/save-version") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ doc_name: docName, note: note })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                window.location.href = data.redirectUrl || '{{ url("/pc-csmju/admin/infoword") }}';
            } else {
                const msg = data.message || 'เกิดข้อผิดพลาดในการบันทึกเวอร์ชัน';
                if (typeof window.showNotify === 'function') {
                    window.showNotify('error', 'บันทึกเวอร์ชันไม่สำเร็จ', msg);
                } else {
                    alert(msg);
                }
            }
        })
        .catch(function(err) {
            const msg = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อบันทึกเวอร์ชันได้';
            if (typeof window.showNotify === 'function') {
                window.showNotify('error', 'เชื่อมต่อไม่สำเร็จ', msg);
            } else {
                alert(msg);
            }
        });
    }

    function confirmSelectThisVersion(version) {
        var modalEl = document.getElementById('modalSelectThisVersion');
        if (!modalEl) return;
        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }

    /**
     * สลับการแสดงผลเต็มหน้าต่างเบราว์เซอร์ (Fullscreen Toggle)
     */
    function toggleFullscreen() {
        const wrapper = document.querySelector('.editor-container');
        const icon = document.getElementById('iconFullscreen');
        const text = document.getElementById('textFullscreen');
        if (!wrapper) return;

        wrapper.classList.toggle('is-fullscreen');
        const isFull = wrapper.classList.contains('is-fullscreen');

        if (icon) {
            icon.className = isFull ? 'fas fa-compress' : 'fas fa-expand';
        }
        if (text) {
            text.innerText = isFull ? 'ย่อขนาด' : 'เต็มจอ';
        }
        document.body.style.overflow = isFull ? 'hidden' : '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const wrapper = document.querySelector('.editor-container');
            if (wrapper && wrapper.classList.contains('is-fullscreen')) {
                toggleFullscreen();
            }
        }
    });
</script>
