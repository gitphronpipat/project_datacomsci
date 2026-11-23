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
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.05);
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
</style>

<section class="py-2">
    <div class="container-fluid">
        <div class="editor-container">

            {{-- แถบเครื่องมือด้านบน (Editor Header Bar) --}}
            <div class="editor-header-bar">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    {{-- ปุ่มย้อนกลับไปหน้ารายละเอียด --}}
                    <a href="{{ url('/pc-csmju/admin/infoword') }}" 
                       class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 text-secondary"
                       style="font-size: 12.5px;" title="กลับไปยังหน้ารายละเอียดแม่แบบ">
                        <i class="fas fa-arrow-left"></i>
                        <span class="d-none d-sm-inline">กลับหน้ารายละเอียด</span>
                    </a>

                    <div class="vr mx-1 my-1 text-muted opacity-50 d-none d-md-block"></div>

                    {{-- =========================================================================
                         ตัวเลือกเวอร์ชันที่จะเปิด (Version Selector Dropdown) เหมือนของอาจารย์
                         ========================================================================= --}}
                    <div class="dropdown">
                        <button class="btn btn-sm btn-white border shadow-sm rounded-pill px-3 py-1.5 d-flex align-items-center gap-2 dropdown-toggle" 
                                type="button" id="versionSelectorDropdown" data-bs-toggle="dropdown" aria-expanded="false" 
                                style="font-size: 13px; background: #ffffff; border-color: #cbd5e1 !important;"
                                title="คลิกเพื่อเลือกเวอร์ชันที่จะเปิด">
                            @if(!empty($isReadOnly))
                                <i class="fas fa-history text-warning"></i>
                                <span class="fw-bold text-dark">เวอร์ชัน v{{ $selectedVersion }}</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 10px;">
                                    ดูย้อนหลัง
                                </span>
                            @else
                                <i class="fas fa-check-circle text-success"></i>
                                <span class="fw-bold text-dark">เวอร์ชัน v{{ $activeVersion }}</span>
                                <span class="badge bg-success text-white rounded-pill" style="font-size: 9.5px;">
                                    แม่แบบหลัก (แก้ไขได้)
                                </span>
                            @endif
                        </button>

                        <ul class="dropdown-menu shadow-lg border-0 rounded-4 p-2 mt-1 dropdown-version-menu" aria-labelledby="versionSelectorDropdown">
                            <li class="dropdown-header text-muted small fw-semibold px-3 py-1" style="font-size: 11px;">
                                <i class="fas fa-layer-group me-1 text-primary"></i> เลือกเวอร์ชันแม่แบบที่จะเปิด
                            </li>

                            {{-- ตัวเลือก: เวอร์ชันหลักปัจจุบัน (เปิดโหมดแก้ไข Collabora Editor) --}}
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ empty($isReadOnly) ? 'active bg-primary-subtle text-primary fw-bold' : '' }}" 
                                   href="{{ url('/pc-csmju/admin/document') }}">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-edit text-primary"></i>
                                        <div>
                                            <div class="d-flex align-items-center gap-1.5">
                                                <span>เวอร์ชัน v{{ $activeVersion }}</span>
                                                <span class="badge bg-success text-white rounded-pill" style="font-size: 9.5px;">กำลังใช้งาน</span>
                                            </div>
                                            <span class="text-muted small d-block" style="font-size: 11px;">เปิดโหมดแก้ไข (Collabora Editor)</span>
                                        </div>
                                    </div>
                                    @if(empty($isReadOnly))
                                        <i class="fas fa-check text-primary"></i>
                                    @endif
                                </a>
                            </li>

                            {{-- ตัวเลือก: รายการเวอร์ชันย้อนหลังที่เคยบันทึกไว้ --}}
                            @if(!empty($versionHistory) && count($versionHistory) > 1)
                                <li><hr class="dropdown-divider my-1.5 opacity-50"></li>
                                <li class="dropdown-header text-muted small fw-semibold px-3 py-1" style="font-size: 11px;">
                                    <i class="fas fa-history me-1 text-secondary"></i> ประวัติเวอร์ชันที่บันทึกไว้ (เปิดดูย้อนหลัง)
                                </li>

                                @foreach($versionHistory as $vh)
                                    @php
                                        $vItem = ltrim(str_replace('.0', '', (string)($vh['version'] ?? '1')), 'vV');
                                        $isItemActive = ((string)$vItem === (string)$activeVersion);
                                        $isItemSelected = (!empty($isReadOnly) && (string)$vItem === (string)$selectedVersion);
                                        $vDate = !empty($vh['created_at']) ? date('d/m/Y H:i', strtotime($vh['created_at'])) : '-';
                                        $vNote = $vh['note'] ?? '-';
                                    @endphp
                                    @if(!$isItemActive)
                                        <li>
                                            <a class="dropdown-item py-2 px-3 rounded-3 d-flex align-items-center justify-content-between {{ $isItemSelected ? 'active bg-warning-subtle text-dark fw-bold' : '' }}" 
                                               href="{{ url('/pc-csmju/admin/document?version=' . $vItem) }}">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="fas fa-eye text-secondary"></i>
                                                    <div>
                                                        <div class="d-flex align-items-center gap-1.5">
                                                            <span>เวอร์ชัน v{{ $vItem }}</span>
                                                            <span class="text-muted" style="font-size: 10.5px;">({{ $vDate }})</span>
                                                        </div>
                                                        <span class="text-muted small d-block text-truncate" style="max-width: 190px; font-size: 11px;" title="{{ $vNote }}">
                                                            {{ $vNote }}
                                                        </span>
                                                    </div>
                                                </div>
                                                @if($isItemSelected)
                                                    <i class="fas fa-check text-warning"></i>
                                                @endif
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            @endif
                        </ul>
                    </div>
                </div>

                {{-- ฝั่งขวา: ปุ่มบันทึกเอกสาร หรือ ปุ่มเลือกใช้งานเวอร์ชัน --}}
                <div class="d-flex align-items-center gap-2">
                    @if(!empty($isReadOnly))
                        {{-- ป้ายโหมดดูอย่างเดียว --}}
                        <div class="status-readonly-indicator d-none d-sm-inline-flex">
                            <i class="fas fa-lock"></i>
                            <span>โหมดดูอย่างเดียว</span>
                        </div>

                        {{-- ปุ่มเลือกนำเวอร์ชันนี้มาใช้งานเป็นแม่แบบหลัก --}}
                        <button type="button" 
                                class="btn btn-sm btn-primary rounded-pill px-3.5 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-medium"
                                style="font-size: 13px;" onclick="confirmSelectThisVersion('{{ $selectedVersion }}')">
                            <i class="fas fa-check-circle"></i>
                            <span>เลือกใช้งานเวอร์ชัน v{{ $selectedVersion }} นี้</span>
                        </button>
                    @else
                        {{-- ไฟสถานะ Collabora พร้อมทำงาน --}}
                        <div class="status-indicator d-none d-sm-inline-flex">
                            <div class="pulse-dot"></div>
                            <span>Collabora เชื่อมต่อแล้ว</span>
                        </div>

                        {{-- ปุ่มสั่งเซฟเข้าดิสก์ทันที --}}
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5"
                                style="font-size: 13px;" onclick="triggerCollaboraSave()" id="btnQuickSave">
                            <i class="fas fa-save"></i>
                            <span id="saveBtnText">บันทึกเอกสาร</span>
                        </button>

                        {{-- ปุ่มบันทึกเวอร์ชันใหม่ (Snapshot) --}}
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3.5 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-medium"
                                style="font-size: 13px;" onclick="openSaveVersionModal()">
                            <i class="fas fa-bookmark"></i>
                            <span>บันทึกเวอร์ชันใหม่</span>
                        </button>
                    @endif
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

{{-- Modal ยืนยันการเลือกใช้งานเวอร์ชันนี้ (กรณีเปิดดูในโหมด Read-only) --}}
@if(!empty($isReadOnly))
<div class="modal fade" id="modalSelectThisVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="{{ url('/pc-csmju/admin/infoword/select-version/' . $selectedVersion) }}">
                @csrf
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 16px;">
                        <i class="fas fa-check-circle text-primary"></i> ยืนยันการเลือกใช้งานแม่แบบ
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="text-muted small mb-0" style="font-size: 13px; line-height: 1.5;">
                        ท่านต้องการนำเอกสาร <strong class="text-primary">เวอร์ชัน v{{ $selectedVersion }}</strong> นี้มาตั้งเป็นแม่แบบหลัก (<code class="text-primary">testtemplate.docx</code>) สำหรับโครงงานใหม่ใช่หรือไม่?
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 13px;">
                        ยกเลิก
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3.5 py-1.5 fw-medium shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-check me-1"></i> ยืนยันเลือกใช้งาน
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal บันทึกเวอร์ชันใหม่ (Save Version Snapshot) --}}
<div class="modal fade" id="modalSaveVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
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
                    <label for="inputVersionNote" class="form-label small fw-semibold text-dark">
                        บันทึกช่วยจำ / สิ่งที่แก้ไขในรอบนี้ (Changelog):
                    </label>
                    <textarea id="inputVersionNote" class="form-control rounded-3" rows="3" 
                              placeholder="เช่น ปรับแก้หน้าปก, อัปเดตรายชื่ออาจารย์, ปรับระยะขอบบทที่ 1..." style="font-size: 13px;"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 pb-4 px-4 gap-2">
                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 13px;">
                    ยกเลิก
                </button>
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3.5 py-1.5 fw-medium shadow-sm" style="font-size: 13px;" onclick="submitNewVersion()">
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

    // ดักฟังข้อความตอบกลับจาก Collabora Online
    window.addEventListener('message', function(event) {
        if (!event.data) return;
        var msg = null;
        try {
            msg = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
        } catch(e) {
            return;
        }

        if (msg && msg.MessageId === 'Action_Save_Resp') {
            var btnText = document.getElementById('saveBtnText');
            if (btnText) {
                btnText.textContent = 'บันทึกสำเร็จ!';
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

        frame.contentWindow.postMessage(JSON.stringify({
            MessageId: 'Action_Save',
            Values: { DontTerminateEdit: true }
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
        var note = document.getElementById('inputVersionNote').value.trim();

        fetch('{{ url("/pc-csmju/admin/document/save-version") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ note: note })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                window.location.href = data.redirectUrl || '{{ url("/pc-csmju/admin/infoword") }}';
            } else {
                alert(data.message || 'เกิดข้อผิดพลาดในการบันทึกเวอร์ชัน');
            }
        })
        .catch(function(err) {
            alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อบันทึกเวอร์ชันได้');
        });
    }

    function confirmSelectThisVersion(version) {
        var modalEl = document.getElementById('modalSelectThisVersion');
        if (!modalEl) return;
        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }
</script>
