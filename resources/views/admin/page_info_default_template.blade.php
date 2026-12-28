{{--
    หน้ารายละเอียดแม่แบบเอกสาร Word สำหรับผู้ดูแลระบบ (Admin Template Info Dashboard)
    เลย์เอาต์สไตล์เดียวกับ Dashboard นักศึกษา:
    - ด้านซ้าย: ข้อมูลแม่แบบปัจจุบัน, ปุ่มเข้า Collabora, การ์ดประวัติเวอร์ชัน (v1, v2...) พร้อมปุ่มเปิดดูและปุ่มเลือกใช้งาน
    - ด้านขวา: ตัวอย่างหน้าเอกสาร A4 สดๆ ผ่าน Collabora Engine
--}}

<style>
    /* [บล็อกสไตล์โครงสร้างการ์ด Dashboard] */
    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        margin-bottom: 0.85rem;
        transition: all 0.2s ease;
        overflow: hidden;
    }

    .dash-card-header {
        padding: 0.5rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        background: #ffffff;
    }

    .dash-card-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dash-card-body {
        padding: 1.15rem;
    }

    /* [บล็อกกรอบแสดงตัวอย่างเอกสาร A4 (Collabora Preview)] */
    .pdf-preview-viewport {
        position: relative;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        min-height: 520px;
        height: 100%;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.03);
    }

    .pdf-preview-iframe {
        width: 100%;
        height: 100%;
        min-height: 520px;
        border: none;
        background: #ffffff;
    }

    /* [บล็อกจัดระยะความสูงเต็มหน้าจอ สำหรับ Desktop] */
    @media (min-width: 992px) {
        .template-dashboard-wrapper {
            min-height: calc(100vh - 115px);
            display: flex;
            flex-direction: column;
        }

        .main-dashboard-row {
            flex: 1;
            display: flex;
            align-items: stretch;
        }

        .template-dashboard-left {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .template-dashboard-left .dash-card {
            margin-bottom: 0;
        }

        .template-dashboard-right {
            display: flex;
            flex-direction: column;
        }

        .template-dashboard-right .dash-card {
            flex: 1;
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }

        .template-dashboard-right .dash-card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .pdf-preview-viewport {
            flex: 1;
            min-height: 600px;
            height: 100% !important;
        }

        .pdf-preview-iframe {
            height: 100% !important;
            min-height: 600px;
        }
    }

    /* [บล็อกหัวเรื่องและป้ายกำกับแม่แบบ - ปรับลดขนาดให้กะทัดรัด สบายตา] */
    .template-header-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 20px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        margin-bottom: 5px;
    }

    .template-title-th {
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
        margin-bottom: 2px;
    }

    .template-title-en {
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.35;
        margin-bottom: 9px;
    }

    /* [บล็อกกล่องข้อมูลสถานะไฟล์แม่แบบ] */
    .template-status-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 7px 11px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .status-active { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .status-missing { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

    /* [บล็อกสไลเดอร์การ์ดเวอร์ชัน สไตล์เดียวกับ Dashboard นักศึกษา] */
    .revision-slider-track {
        display: flex;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        gap: 12px;
        padding: 4px 2px 10px 2px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .revision-slider-track::-webkit-scrollbar {
        height: 5px;
    }
    .revision-slider-track::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    .revision-card-item {
        flex: 0 0 calc((100% - 12px) / 2);
        min-width: 235px;
        scroll-snap-align: start;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        transition: all 0.2s ease;
    }
    .revision-card-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .revision-card-item.is-active-card {
        border-color: #86efac;
        background: #fcfdfc;
        box-shadow: 0 0 0 1px #86efac;
    }

    /* ปุ่มเปิดดูรายละเอียดแบบของนักศึกษา */
    .btn-rev-detail {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 5px 12px;
        font-size: 11.5px;
        color: #334155;
        transition: all 0.15s ease;
    }
    .btn-rev-detail:hover {
        background: #eff6ff;
        border-color: #bfdbfe !important;
        color: #1d4ed8;
    }

    .btn-nav-slider {
        width: 28px;
        height: 28px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 11px;
        transition: all 0.15s ease;
    }
    .btn-nav-slider:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* =========================================================
       ปุ่มไอคอนวงกลมในส่วนหัวการ์ดเวอร์ชัน (ดูตัวอย่าง / ดาวน์โหลด / ลบ)
       =========================================================
       • ก่อนหน้า: ปุ่มในหัวการ์ดใช้ inline style และ btn-outline-* ของ Bootstrap
       • การทำงาน: กำหนดขนาดวงกลม 28x28px และสีพาสเทลขอบบางเข้าธีมเดียวกัน
       • ถัดไป: ใช้คลาส .btn-rev-circle คู่กับสีแต่ละปุ่มในส่วนหัวการ์ดเวอร์ชัน
    */
    .btn-rev-circle {
        width: 28px;
        height: 28px;
        padding: 0;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        line-height: 1;
        transition: all 0.15s ease;
        text-decoration: none;
        cursor: pointer;
        flex-shrink: 0;
    }
    .btn-rev-circle-view {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #2563eb;
    }
    .btn-rev-circle-view:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .btn-rev-circle-download {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #475569;
    }
    .btn-rev-circle-download:hover {
        background: #475569;
        border-color: #475569;
        color: #ffffff;
    }
    .btn-rev-circle-delete {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #e11d48;
    }
    .btn-rev-circle-delete:hover {
        background: #e11d48;
        border-color: #e11d48;
        color: #ffffff;
    }
    .btn-rev-circle-edit {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #d97706;
    }
    .btn-rev-circle-edit:hover {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }

    .shadow-2xs {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }

    @media (max-width: 991.98px) {
        .pdf-preview-viewport,
        .pdf-preview-iframe {
            min-height: 440px;
            height: 440px;
        }
    }

    @media (max-width: 575.98px) {
        .revision-card-item {
            flex: 0 0 88%;
            min-width: 220px;
        }
        #modalEditVersion .modal-footer .btn {
            flex: 1 1 auto;
            justify-content: center;
        }
    }
</style>

<section>
    <div class="container-fluid py-2 template-dashboard-wrapper">
        <div class="row g-3 main-dashboard-row align-items-stretch">

            {{-- =========================================================================
                 ฝั่งซ้าย: หัวข้อหน้า, ข้อมูลแม่แบบ, ปุ่มเข้า Collabora และ การ์ดประวัติเวอร์ชัน
                 ========================================================================= --}}
            <div class="col-12 col-lg-6 template-dashboard-left">

                {{-- หัวข้อหน้ามาตรฐานระบบ (.page-heading h3) วางในคอลัมน์ซ้ายเพื่อไม่ให้ดัน A4 Preview ด้านขวาลง --}}
                <div class="page-heading py-1 mb-0">
                    <h3 class="m-0">
                        <i class="fas fa-file-word me-2"></i>รายละเอียดแม่แบบเอกสาร (Template)
                    </h3>
                    <p class="m-0 mt-1">จัดการไฟล์แม่แบบเอกสาร Word ส่วนกลาง ประวัติเวอร์ชัน และดูตัวอย่างเอกสารล่าสุด</p>
                </div>

                {{-- การ์ด 1: ข้อมูลแม่แบบหลักและปุ่มทางลัดเข้าพิมพ์งาน (ปรับลดขนาดกะทัดรัด สบายตา) --}}
                <div class="dash-card">
                    <div class="dash-card-header py-2 px-3">
                        <div class="dash-card-title" style="font-size: 13.5px;">
                            <i class="fas fa-file-word text-primary"></i>
                            <span> เอกสารที่ใช้เป็นตัวต้นแบบของนักศึกษา</span>
                        </div>

                    </div>

                    <div class="dash-card-body p-3">
                        {{-- ชื่อเอกสารของเวอร์ชันที่กำลังใช้งานอยู่ (ดึงจากชื่อไฟล์) --}}
                        <div class="template-title-th">
                            {{ $activeDocTitle ?? 'testtemplate' }}
                        </div>
                        <div class="template-title-en">
                            ที่อยู่ไฟล์เอกสารตัวต้นแบบ: {{ $fileName ?? 'testtemplate.docx' }} (public/document/template/{{ $fileName ?? 'testtemplate.docx' }})
                        </div>

                        {{-- กล่องสรุปสถานะเอกสารเล่ม --}}
                        <div class="template-status-box" style="margin-bottom: 9px;">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="status-pill {{ $hasMaster ? 'status-active' : 'status-missing' }}">
                                    <i class="fas {{ $hasMaster ? 'fa-check-circle' : 'fa-exclamation-triangle' }}"></i>
                                    <span>{{ $hasMaster ? 'กำลังใช้งานในเวอร์ชั่น v' . ($activeVersion ?? '1') : 'ไม่พบไฟล์แม่แบบ' }}</span>
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-white text-secondary border rounded-pill px-2 py-1" style="font-size: 11px;" title="ขนาดไฟล์">
                                    <i class="fas fa-hdd me-1 text-muted"></i>ขนาดไฟล์: {{ $fileSizeFormatted ?? '0 KB' }}
                                </span>
                                <span class="badge bg-white text-secondary border rounded-pill px-2 py-1" style="font-size: 11px;" title="เวลาแก้ไขล่าสุด">
                                    <i class="fas fa-clock me-1 text-muted"></i>เวลาแก้ไขล่าสุด: {{ $lastModifiedText ?? '-' }}
                                </span>
                            </div>
                        </div>

                        {{-- กลุ่มปุ่ม Action หลัก: เข้าสู่ Collabora Editor & ดาวน์โหลดไฟล์แม่แบบ --}}
                        @php
                            $masterExt = strtolower(pathinfo($fileName ?? 'testtemplate.odt', PATHINFO_EXTENSION) ?: 'odt');
                        @endphp
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            {{-- ปุ่มใหญ่เข้า Collabora Editor แก้ไขแม่แบบหลัก --}}
                            <a href="{{ url('/pc-csmju/admin/document') }}" 
                               class="btn btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-2 flex-grow-1 justify-content-center"
                               style="font-size: 12.5px; font-weight: 600;">
                                <i class="fas fa-edit"></i>
                                <span>เปิดแก้ไขเอกสารแม่แบบ (Collabora Editor)</span>
                            </a>

                            {{-- ปุ่มดาวน์โหลดไฟล์แม่แบบลงเครื่อง (แสดงนามสกุลจริง .odt/.docx) --}}
                            <a href="{{ url('/pc-csmju/admin/infoword/download') }}" 
                               class="btn btn-outline-secondary rounded-pill px-3 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5"
                               style="font-size: 12px;" title="ดาวน์โหลดไฟล์ .{{ $masterExt }} เพื่อเปิดตรวจเอกสาร">
                                <i class="fas fa-download"></i>
                                <span>ดาวน์โหลด .{{ $masterExt }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- การ์ด 2: รายการเวอร์ชันแม่แบบ (Version History Cards - รูปแบบ v1, v2, v3) --}}
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div class="dash-card-title">
                            <i class="fas fa-history text-primary"></i>
                            <span>ประวัติเวอร์ชันแม่แบบเอกสาร</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill ms-1" style="font-size: 11px;">
                                {{ count($versionHistory ?? []) }} เวอร์ชัน
                            </span>
                        </div>

                        {{-- ปุ่มเลื่อนสไลเดอร์ซ้าย-ขวา --}}
                        @if(count($versionHistory ?? []) > 2)
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn-nav-slider" onclick="slideRevisions('left')" title="เลื่อนซ้าย">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button" class="btn-nav-slider" onclick="slideRevisions('right')" title="เลื่อนขวา">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="dash-card-body">
                        @if(empty($versionHistory) || count($versionHistory) === 0)
                            <div class="text-center py-4 text-muted small">
                                <i class="fas fa-info-circle mb-2" style="font-size: 24px;"></i>
                                <p class="mb-0">ยังไม่มีบันทึกประวัติเวอร์ชัน</p>
                            </div>
                        @else
                            <div class="revision-slider-track" id="revisionSliderTrack">
                                @foreach($versionHistory as $idx => $vh)
                                    @php
                                        $vNum = ltrim(str_replace('.0', '', (string)($vh['version'] ?? '1')), 'vV');
                                        $isActive = !empty($vh['is_active']) || ((string)$vNum === (string)$activeVersion);
                                        $note = $vh['note'] ?? '-';
                                        $isInitial = ($vNum === '1') || (($vh['file_name'] ?? '') === 'template_v1_initial.docx') || ($note === 'แม่แบบเอกสารโครงงานตั้งต้นของระบบ');
                                        $editor = $vh['edited_by'] ?? 'ผู้ดูแลระบบ';
                                        $date = !empty($vh['created_at']) ? date('d/m/Y H:i', strtotime($vh['created_at'])) . ' น.' : '-';
                                        $vBytes = $vh['file_size'] ?? 0;
                                        $vSize = ($vBytes >= 1048576) ? number_format($vBytes / 1048576, 2) . ' MB' : number_format($vBytes / 1024, 1) . ' KB';
                                        $vExt = strtolower(pathinfo($vh['file_name'] ?? ('file.' . $masterExt), PATHINFO_EXTENSION) ?: $masterExt);
                                    @endphp
                                    <div class="revision-card-item {{ $isActive ? 'is-active-card' : '' }}">
                                        <div>
                                            {{-- ส่วนหัวการ์ด: แสดงเลขเวอร์ชัน v1, v2 และปุ่มไอคอนเปิดดู + โหลด (เหมือนของนักศึกษา) --}}
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="fw-bold text-dark" style="font-size: 13.5px;">เวอร์ชัน v{{ $vNum }}</span>
                                                    @if($isActive)
                                                        <span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 10px;">ใช้งานอยู่</span>
                                                    @endif
                                                </div>

                                                <div class="d-flex align-items-center gap-1">
                                                    {{-- ปุ่มเปิดดูเอกสารของเวอร์ชันนี้ใน Collabora --}}
                                                    <a href="{{ url('/pc-csmju/admin/document?version=' . $vNum) }}" 
                                                       class="btn-rev-circle btn-rev-circle-view shadow-2xs" 
                                                       title="เปิดดูเนื้อหาเอกสารเวอร์ชัน v{{ $vNum }} ใน Collabora (โหมดดูอย่างเดียว)">
                                                        <i class="fas fa-eye"></i>
                                                    </a>

                                                    {{-- ปุ่มดาวน์โหลดไฟล์สำเนาตามนามสกุลจริง --}}
                                                    <a href="{{ url('/pc-csmju/admin/infoword/download-version/' . $vNum) }}" 
                                                       class="btn-rev-circle btn-rev-circle-download shadow-2xs" 
                                                       title="ดาวน์โหลดไฟล์ .{{ $vExt }} (เวอร์ชัน v{{ $vNum }})">
                                                        <i class="fas fa-download"></i>
                                                    </a>

                                                    {{-- ปุ่มแก้ไขชื่อไฟล์ / บันทึกช่วยจำ --}}
                                                    <button type="button"
                                                            onclick="openEditVersionModal('{{ $vNum }}', {{ json_encode(pathinfo($vh['file_name'] ?? '', PATHINFO_FILENAME)) }}, {{ json_encode($note) }})"
                                                            class="btn-rev-circle btn-rev-circle-edit shadow-2xs"
                                                            title="แก้ไขชื่อไฟล์ / บันทึกช่วยจำ (เวอร์ชัน v{{ $vNum }})">
                                                        <i class="fas fa-pen"></i>
                                                    </button>

                                                    @if(!$isActive && !$isInitial)
                                                        {{-- ปุ่มลบเวอร์ชัน (เฉพาะเวอร์ชันที่ไม่ได้ใช้งานอยู่ และไม่ใช่แม่แบบตั้งต้นของระบบ) --}}
                                                        <button type="button"
                                                                onclick="confirmDeleteVersion('{{ $vNum }}')"
                                                                class="btn-rev-circle btn-rev-circle-delete shadow-2xs"
                                                                title="ลบเวอร์ชัน v{{ $vNum }}">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- หมายเหตุย่อ และผู้บันทึก --}}
                                            <div class="text-dark small fw-medium mb-1 text-truncate" title="{{ $note }}" style="font-size: 12.5px;">
                                                <i class="fas fa-comment-alt text-muted me-1" style="font-size: 10.5px;"></i>{{ $note }}
                                            </div>

                                            <div class="text-muted small d-flex align-items-center justify-content-between flex-wrap gap-1 mb-2" style="font-size: 11px;">
                                                <span><i class="far fa-clock me-1"></i>สร้างเอกสาร: {{ $date }}</span>
                                                <span><i class="fas fa-user-edit me-1 text-muted"></i>{{ $editor }}</span>
                                            </div>

                                            {{-- ปุ่มเปิดดูรายละเอียด Modal แบบของนักศึกษา --}}
                                            <div class="mb-2">
                                                <button type="button" 
                                                        class="btn btn-sm btn-rev-detail w-100 d-flex align-items-center justify-content-between px-2.5 shadow-2xs" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#versionDetailModal_{{ $vNum }}" 
                                                        title="คลิกเพื่อดูรายละเอียดเวอร์ชัน v{{ $vNum }}">
                                                    <span class="d-flex align-items-center gap-2">
                                                        <i class="fas fa-clipboard-list text-primary"></i>
                                                        <span class="fw-medium text-dark">ดูรายละเอียด</span>
                                                    </span>
                                                    <i class="fas fa-chevron-right text-muted" style="font-size: 9px;"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- ปุ่มด้านล่าง: เลือกใช้งานเวอร์ชันนี้ (แทนคำว่ากู้คืน) --}}
                                        <div class="pt-2 border-top mt-auto">
                                            @if($isActive)
                                                <div class="text-center py-1">
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill py-1.5 px-3 w-100 fw-semibold" style="font-size: 11.5px;">
                                                        <i class="fas fa-check-circle me-1"></i>กำลังใช้งานปัจจุบัน
                                                    </span>
                                                </div>
                                            @else
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-primary rounded-pill py-1.5 px-3 w-100 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs fw-medium"
                                                        style="font-size: 12px;" 
                                                        onclick="confirmSelectVersion('{{ $vNum }}')">
                                                    <i class="fas fa-check"></i>
                                                    <span>เลือกใช้งานเวอร์ชันนี้</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Modal ดูรายละเอียดของเวอร์ชันนี้ --}}
                                    <div class="modal fade" id="versionDetailModal_{{ $vNum }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 480px;">
                                            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                <div class="modal-header border-bottom py-3 px-4 bg-light">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex">
                                                            <i class="fas fa-file-word fs-5"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title fw-bold text-dark mb-1" style="font-size: 16px;">
                                                                รายละเอียดแม่แบบเอกสาร เวอร์ชัน v{{ $vNum }}
                                                            </h5>
                                                            <div class="text-secondary small" style="font-size: 12px; line-height: 1.5;">
                                                                <div>บันทึกเมื่อ: {{ $date }}</div>
                                                                <div>ขนาดไฟล์: {{ $vSize }}</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>

                                                <div class="modal-body px-4 py-3">
                                                    {{-- กล่องข้อความสิ่งที่แก้ไข (Changelog) --}}
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">
                                                            <i class="fas fa-comment-alt text-primary me-2"></i>บันทึกช่วยจำ / สิ่งที่แก้ไข:
                                                        </label>
                                                        <div class="p-3 rounded-3 bg-white border small text-dark" style="font-size: 13px; line-height: 1.5; white-space: pre-wrap;">{{ trim($note) }}</div>
                                                    </div>

                                                    {{-- ผู้บันทึกและไฟล์ --}}
                                                    <div class="small text-secondary" style="font-size: 12px;">
                                                        <div class="mb-1"><i class="fas fa-user-edit me-2 text-secondary"></i>ผู้บันทึก: <strong class="text-dark">{{ $editor }}</strong></div>
                                                        <div><i class="fas fa-file me-2 text-secondary"></i>ชื่อไฟล์สำรอง: <code>{{ $vh['file_name'] ?? '-' }}</code></div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer border-top py-3 px-4 gap-2 flex-wrap bg-light">
                                                    {{-- ปุ่มเปิดดูใน Collabora --}}
                                                    <a href="{{ url('/pc-csmju/admin/document?version=' . $vNum) }}" 
                                                       class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-2"
                                                       style="font-size: 12.5px;">
                                                        <i class="fas fa-eye"></i>
                                                        <span>เปิดดูเอกสาร</span>
                                                    </a>

                                                    {{-- ปุ่มโหลดไฟล์ --}}
                                                    <a href="{{ url('/pc-csmju/admin/infoword/download-version/' . $vNum) }}" 
                                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5"
                                                       style="font-size: 12.5px;">
                                                        <i class="fas fa-download me-1"></i>ดาวน์โหลด .{{ $vExt }}
                                                    </a>

                                                    {{-- ปุ่มเลือกใช้งาน --}}
                                                    @if(!$isActive)
                                                        <button type="button" 
                                                                class="btn btn-sm btn-success rounded-pill px-3 py-1.5 ms-auto fw-medium"
                                                                style="font-size: 12.5px;"
                                                                data-bs-dismiss="modal"
                                                                onclick="confirmSelectVersion('{{ $vNum }}')">
                                                            <i class="fas fa-check me-1"></i>เลือกใช้งานเวอร์ชันนี้
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- การ์ด 3: คำแนะนำและข้อควรระวัง (Notice / Guidelines) --}}
                <div class="dash-card bg-light border-0">
                    <div class="dash-card-body p-3">
                        <div class="d-flex align-items-start gap-2.5">
                            <i class="fas fa-shield-alt text-primary mt-1" style="font-size: 18px;"></i>
                            <div class="small text-secondary" style="font-size: 12.5px; line-height: 1.5;">
                                <strong class="text-dark d-block mb-0.5">ข้อแนะนำในการจัดการแม่แบบเอกสาร:</strong>
                                • การเลือกใช้งานแม่แบบเวอร์ชันใด จะมีผลให้โครงงานที่<strong>เพิ่งเริ่มต้นสร้างเอกสารใหม่</strong>ได้รับแม่แบบเวอร์ชันนั้นทันที<br>
                                • โครงงานเดิมที่กำลังดำเนินการอยู่จะไม่ได้รับผลกระทบ เพื่อป้องกันไม่ให้ข้อมูลที่นักศึกษาพิมพ์ไว้สูญหาย
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- =========================================================================
                 ฝั่งขวา: ตัวอย่างหน้าเอกสาร A4 แบบสดๆ (Live Collabora A4 Preview)
                 ========================================================================= --}}
            <div class="col-12 col-lg-6 template-dashboard-right">
                <div class="dash-card mb-0 h-100 d-flex flex-column flex-grow-1">
                    <div class="dash-card-header">
                        <div class="dash-card-title">
                            <i class="fas fa-file-alt text-primary"></i>
                            <span>ตัวอย่างเอกสารแม่แบบล่าสุด (A4 Preview)</span>
                        </div>
                        @if($hasMaster)
                            <a href="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}"
                               target="_blank"
                               rel="noopener"
                               class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 shadow-2xs d-none d-md-inline-flex align-items-center gap-1.5"
                               style="font-size: 11.5px; height: 28px;"
                               title="เปิดดูเอกสาร PDF เต็มหน้าจอ (แท็บใหม่)">
                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                <span>เปิด PDF</span>
                            </a>
                        @endif
                    </div>

                    <div class="dash-card-body p-2 d-flex flex-column flex-grow-1">
                        @if($hasMaster)
                            <div class="pdf-preview-viewport flex-grow-1 w-100 d-none d-md-block">
                                <iframe id="pdfPreviewIframe"
                                        src="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}#view=FitH&navpanes=0"
                                        class="pdf-preview-iframe"
                                        title="ตัวอย่างเอกสารแม่แบบ A4">
                                </iframe>
                            </div>
                            {{-- ตัวแสดงตัวอย่าง PDF สดสำหรับมือถือ (< 768px) ด้วย PDF.js (Lazy-load) --}}
                            <div id="mobilePdfViewer"
                                 class="d-flex d-md-none flex-column w-100"
                                 data-mobile-pdf-viewer
                                 data-pdf-url="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2 px-1">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="เปลี่ยนหน้าเอกสาร">
                                        <button type="button" class="btn btn-outline-secondary px-2.5" data-pdf-prev disabled title="หน้าก่อนหน้า">
                                            <i class="bi bi-chevron-left"></i>
                                        </button>
                                        <span class="btn btn-light border disabled text-dark fw-semibold px-2.5" style="font-size: 11.5px; opacity: 1;" data-pdf-page-info>
                                            หน้า - / -
                                        </span>
                                        <button type="button" class="btn btn-outline-secondary px-2.5" data-pdf-next disabled title="หน้าถัดไป">
                                            <i class="bi bi-chevron-right"></i>
                                        </button>
                                    </div>
                                    <a href="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1"
                                       style="font-size: 11.5px;">
                                        <i class="bi bi-arrows-fullscreen"></i>
                                        <span>เปิดเต็มจอ</span>
                                    </a>
                                </div>

                                <div class="d-flex flex-column align-items-center justify-content-center py-5 rounded-3 border bg-light-subtle text-muted" data-pdf-loading>
                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" aria-hidden="true"></div>
                                    <span class="small">กำลังโหลดตัวอย่างเอกสาร...</span>
                                </div>

                                <div class="d-none p-2 rounded-3 border overflow-auto" style="background: #f1f5f9; max-height: 70vh;" data-pdf-canvas-wrap>
                                    <canvas class="w-100 d-block rounded-2 shadow-sm bg-white" data-pdf-canvas></canvas>
                                </div>

                                <div class="d-none flex-column align-items-center justify-content-center text-center p-4 rounded-3 border bg-light-subtle" data-pdf-error>
                                    <i class="bi bi-file-earmark-pdf-fill text-danger mb-2" style="font-size: 2rem;"></i>
                                    <div class="fw-bold text-dark mb-1" style="font-size: 13.5px;">ไม่สามารถแสดงตัวอย่างในหน้านี้ได้</div>
                                    <p class="text-muted small mb-3">กรุณากดปุ่มด้านล่างเพื่อเปิดอ่านไฟล์ PDF แบบเต็มหน้าจอ</p>
                                    <a href="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-primary w-100 rounded-3 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                        <span>เปิดดูเอกสาร PDF เต็มหน้าจอ</span>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="text-center py-5 my-auto text-muted">
                                <i class="fas fa-file-word mb-3 text-secondary" style="font-size: 48px;"></i>
                                <h6 class="fw-bold text-dark">ยังไม่มีไฟล์แม่แบบ testtemplate.docx</h6>
                                <p class="small text-muted mb-0">กรุณาเพิ่มไฟล์แม่แบบลงใน public/document/template/ เพื่อเปิดพรีวิว</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- Modal แก้ไขชื่อไฟล์เอกสารและบันทึกช่วยจำของเวอร์ชัน --}}
<div class="modal fade" id="modalEditVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 460px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form id="formEditVersion" method="POST" action="">
                @csrf
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-warning-subtle text-warning rounded-3 p-2 d-inline-flex">
                            <i class="fas fa-pen fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 15.5px;">
                                แก้ไขข้อมูลแม่แบบ <span id="lblEditVersion" class="text-primary"></span>
                            </h5>
                            <span class="text-secondary small" style="font-size: 11.5px;">
                                เปลี่ยนชื่อไฟล์สำรอง (.{{ $masterExt }}) และบันทึกช่วยจำ
                            </span>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="inputEditDocName" class="form-label small fw-semibold text-dark">
                            ชื่อไฟล์เอกสาร:
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="doc_name" id="inputEditDocName" class="form-control rounded-start-3"
                                   required style="font-size: 13px;">
                            <span class="input-group-text bg-light text-secondary rounded-end-3" style="font-size: 12px;">.docx</span>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="inputEditNote" class="form-label small fw-semibold text-dark">
                            บันทึกช่วยจำ / สิ่งที่แก้ไข:
                        </label>
                        <textarea name="note" id="inputEditNote" class="form-control rounded-3" rows="3"
                                  style="font-size: 13px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-3 px-4 gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 12.5px;">
                        ยกเลิก
                    </button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark rounded-pill px-4 py-1.5 fw-medium shadow-sm" style="font-size: 12.5px;">
                        <i class="fas fa-save me-1"></i> บันทึกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal ยืนยันการ "เลือกใช้งานเวอร์ชันนี้" (อิงสไตล์ theme/alertmodal.blade.php) --}}
<div class="modal fade" id="modalSelectVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <form id="formSelectVersion" method="POST" action="">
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
                        ต้องการเลือกใช้งาน <strong id="lblSelectVersion" class="text-primary"></strong> เป็นแม่แบบหลักของระบบ (<code class="text-primary">testtemplate.docx</code>) ใช่หรือไม่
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

{{-- Modal ยืนยันการ "ลบเวอร์ชันแม่แบบเอกสาร" (อิงสไตล์ theme/alertmodal.blade.php) --}}
<div class="modal fade" id="modalDeleteVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <form id="formDeleteVersion" method="POST" action="">
                @csrf
                <div class="modal-body text-center p-4 pt-4 pb-5">
                    <div class="alert-i-con">
                        <div class="d-inline-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle shadow-sm"
                             style="width: 76px; height: 76px; font-size: 30px;">
                            <i class="fas fa-trash-alt"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-3 fs-5">
                        ยืนยันการลบข้อมูล?
                    </h4>
                    <p class="text-muted small" style="margin-bottom: 2rem !important; line-height: 1.6;">
                        ต้องการลบแม่แบบ <strong id="lblDeleteVersion" class="text-danger"></strong> ออกจากระบบถาวรใช่หรือไม่
                    </p>
                    <div class="d-flex justify-content-center alert-btn">
                        <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal">
                            ยกเลิก
                        </button>
                        <button type="submit" class="btn btn-danger rounded-3 px-4 py-2 shadow-sm">
                            <i class="fas fa-trash-alt me-1"></i> ลบ
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกสคริปต์ควบคุมหน้าจอ Info Dashboard แม่แบบเอกสาร
    |--------------------------------------------------------------------------
    | • slideRevisions: เลื่อนสไลเดอร์การ์ดประวัติเวอร์ชันซ้าย-ขวา
    | • refreshA4Preview: รีโหลดตัวอย่างหน้ากระดาษ A4 ใน iframe
    | • confirmSelectVersion: เปิด Modal ยืนยันการเลือกใช้งานเวอร์ชัน
    | • confirmDeleteVersion: เปิด Modal ยืนยันการลบเวอร์ชัน
    */
    function slideRevisions(direction) {
        var track = document.getElementById('revisionSliderTrack');
        if (!track) return;
        var card = track.querySelector('.revision-card-item');
        var scrollAmount = card ? (card.offsetWidth + 12) : 240;
        if (direction === 'left') {
            track.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        } else {
            track.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }
    }

    function refreshA4Preview() {
        var iframe = document.getElementById('pdfPreviewIframe');
        if (iframe) {
            var currentSrc = iframe.src.split('#')[0];
            iframe.src = currentSrc + '?t=' + new Date().getTime() + '#view=FitH&navpanes=0';
        }
        if (typeof window.reloadMobilePdfPreview === 'function') {
            window.reloadMobilePdfPreview('mobilePdfViewer');
        }
    }

    function confirmSelectVersion(version) {
        var modalEl = document.getElementById('modalSelectVersion');
        var form = document.getElementById('formSelectVersion');
        var label = document.getElementById('lblSelectVersion');
        if (!modalEl || !form || !label) return;

        label.textContent = 'เวอร์ชัน v' + version;
        form.action = '{{ url("/pc-csmju/admin/infoword/select-version") }}/' + version;

        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }

    function confirmDeleteVersion(version) {
        var modalEl = document.getElementById('modalDeleteVersion');
        var form = document.getElementById('formDeleteVersion');
        var label = document.getElementById('lblDeleteVersion');
        if (!modalEl || !form || !label) return;

        label.textContent = 'เวอร์ชัน v' + version;
        form.action = '{{ url("/pc-csmju/admin/infoword/delete-version") }}/' + version;

        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }

    function openEditVersionModal(version, docName, note) {
        var modalEl = document.getElementById('modalEditVersion');
        var form = document.getElementById('formEditVersion');
        var label = document.getElementById('lblEditVersion');
        var inputName = document.getElementById('inputEditDocName');
        var inputNote = document.getElementById('inputEditNote');
        if (!modalEl || !form || !label || !inputName || !inputNote) return;

        label.textContent = 'เวอร์ชัน v' + version;
        inputName.value = docName || '';
        inputNote.value = (note && note !== '-') ? note : '';
        form.action = '{{ url("/pc-csmju/admin/infoword/rename-version") }}/' + version;

        var bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }
</script>
<script src="{{ asset('js/mobile_pdf_preview.js') }}" defer></script>
