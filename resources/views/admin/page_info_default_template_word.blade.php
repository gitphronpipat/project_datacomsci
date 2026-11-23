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
        padding: 0.85rem 1.15rem;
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

    .shadow-2xs {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }
</style>

<section>
    <div class="container-fluid py-2 template-dashboard-wrapper">
        <div class="row g-3 main-dashboard-row align-items-stretch">

            {{-- =========================================================================
                 ฝั่งซ้าย: ข้อมูลแม่แบบ, ปุ่มเข้า Collabora และ การ์ดประวัติเวอร์ชัน (v1, v2...)
                 ========================================================================= --}}
            <div class="col-12 col-lg-6 template-dashboard-left">

                {{-- การ์ด 1: ข้อมูลแม่แบบหลักและปุ่มทางลัดเข้าพิมพ์งาน (ปรับลดขนาดกะทัดรัด สบายตา) --}}
                <div class="dash-card">
                    <div class="dash-card-header py-2 px-3">
                        <div class="dash-card-title" style="font-size: 13.5px;">
                            <i class="fas fa-file-word text-primary"></i>
                            <span>แม่แบบเอกสารหลัก (Master Template Word)</span>
                        </div>
                        <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 11px;">
                            {{ $fileName ?? 'testtemplate.docx' }}
                        </span>
                    </div>

                    <div class="dash-card-body p-3">
                        {{-- ป้ายประเภทแม่แบบ --}}
                        <div class="template-header-badge">
                            <i class="fas fa-layer-group"></i>
                            <span>แม่แบบหลักของระบบ • ปริญญานิพนธ์</span>
                        </div>

                        {{-- ชื่อหัวข้อแม่แบบ --}}
                        <div class="template-title-th">
                            แม่แบบเอกสารปริญญานิพนธ์ (ต้นฉบับบทที่ 1-5)
                        </div>
                        <div class="template-title-en">
                            Master Template Document (public/document/template/{{ $fileName ?? 'testtemplate.docx' }})
                        </div>

                        {{-- กล่องสรุปสถานะเอกสารเล่ม --}}
                        <div class="template-status-box mb-2.5">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="status-pill {{ $hasMaster ? 'status-active' : 'status-missing' }}">
                                    <i class="fas {{ $hasMaster ? 'fa-check-circle' : 'fa-exclamation-triangle' }}"></i>
                                    <span>{{ $hasMaster ? 'พร้อมใช้งานในระบบ' : 'ไม่พบไฟล์แม่แบบ' }}</span>
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5 ms-1" style="font-size: 11px; font-weight: 600;">
                                    เวอร์ชัน v{{ $activeVersion ?? '1' }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="badge bg-white text-secondary border rounded-pill px-2 py-1" style="font-size: 11px;" title="ขนาดไฟล์">
                                    <i class="fas fa-hdd me-1 text-muted"></i>{{ $fileSizeFormatted ?? '0 KB' }}
                                </span>
                                <span class="badge bg-white text-secondary border rounded-pill px-2 py-1" style="font-size: 11px;" title="เวลาแก้ไขล่าสุด">
                                    <i class="fas fa-clock me-1 text-muted"></i>{{ $lastModifiedText ?? '-' }}
                                </span>
                            </div>
                        </div>

                        {{-- กลุ่มปุ่ม Action หลัก: เข้าสู่ Collabora Editor & ดาวน์โหลด .docx --}}
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            {{-- ปุ่มใหญ่เข้า Collabora Editor แก้ไขแม่แบบหลัก --}}
                            <a href="{{ url('/pc-csmju/admin/document') }}" 
                               class="btn btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-2 flex-grow-1 justify-content-center"
                               style="font-size: 12.5px; font-weight: 600;">
                                <i class="fas fa-edit"></i>
                                <span>เปิดแก้ไขเอกสารแม่แบบ (Collabora Editor)</span>
                            </a>

                            {{-- ปุ่มดาวน์โหลดไฟล์ .docx ลงเครื่อง --}}
                            <a href="{{ url('/pc-csmju/admin/infoword/download') }}" 
                               class="btn btn-outline-secondary rounded-pill px-3 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5"
                               style="font-size: 12px;" title="ดาวน์โหลดไฟล์ .docx เพื่อเปิดตรวจใน Microsoft Word">
                                <i class="fas fa-download"></i>
                                <span>ดาวน์โหลด .docx</span>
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
                                        $editor = $vh['edited_by'] ?? 'ผู้ดูแลระบบ';
                                        $date = !empty($vh['created_at']) ? date('d/m/Y H:i', strtotime($vh['created_at'])) : '-';
                                        $vBytes = $vh['file_size'] ?? 0;
                                        $vSize = ($vBytes >= 1048576) ? number_format($vBytes / 1048576, 2) . ' MB' : number_format($vBytes / 1024, 1) . ' KB';
                                    @endphp
                                    <div class="revision-card-item {{ $isActive ? 'is-active-card' : '' }}">
                                        <div>
                                            {{-- ส่วนหัวการ์ด: แสดงเลขเวอร์ชัน v1, v2 และปุ่มไอคอนเปิดดู + โหลด (เหมือนของนักศึกษา) --}}
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <div class="d-flex align-items-center gap-1.5">
                                                    <span class="fw-bold text-dark" style="font-size: 13.5px;">เวอร์ชัน v{{ $vNum }}</span>
                                                    @if($isActive)
                                                        <span class="badge bg-success text-white rounded-pill" style="font-size: 10px;">ใช้งานอยู่</span>
                                                    @endif
                                                </div>

                                                <div class="d-flex align-items-center gap-1">
                                                    {{-- ปุ่มเปิดดูเอกสารของเวอร์ชันนี้ใน Collabora --}}
                                                    <a href="{{ url('/pc-csmju/admin/document?version=' . $vNum) }}" 
                                                       class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                                       style="width: 28px; height: 28px; padding: 0; font-size: 12px;"
                                                       title="เปิดดูเนื้อหาเอกสารเวอร์ชัน v{{ $vNum }} ใน Collabora (โหมดดูอย่างเดียว)">
                                                        <i class="fas fa-eye"></i>
                                                    </a>

                                                    {{-- ปุ่มดาวน์โหลดไฟล์สำเนา .docx --}}
                                                    <a href="{{ url('/pc-csmju/admin/infoword/download-version/' . $vNum) }}" 
                                                       class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center shadow-2xs" 
                                                       style="width: 28px; height: 28px; padding: 0; font-size: 11px;"
                                                       title="ดาวน์โหลดไฟล์ .docx (เวอร์ชัน v{{ $vNum }})">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                </div>
                                            </div>

                                            {{-- หมายเหตุย่อ และผู้บันทึก --}}
                                            <div class="text-dark small fw-medium mb-1 text-truncate" title="{{ $note }}" style="font-size: 12.5px;">
                                                <i class="fas fa-comment-alt text-muted me-1" style="font-size: 10.5px;"></i>{{ $note }}
                                            </div>

                                            <div class="text-muted small d-flex align-items-center justify-content-between mb-2" style="font-size: 11px;">
                                                <span><i class="far fa-clock me-1"></i>{{ $date }}</span>
                                                <span><i class="fas fa-user-edit me-1 text-muted"></i>{{ $editor }}</span>
                                            </div>

                                            {{-- ปุ่มเปิดดูรายละเอียด Modal แบบของนักศึกษา --}}
                                            <div class="mb-2">
                                                <button type="button" 
                                                        class="btn btn-sm btn-rev-detail w-100 d-flex align-items-center justify-content-between px-2.5 shadow-2xs" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#versionDetailModal_{{ $vNum }}" 
                                                        title="คลิกเพื่อดูรายละเอียดเวอร์ชัน v{{ $vNum }}">
                                                    <span class="d-flex align-items-center gap-1.5">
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
                                        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
                                            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                <div class="modal-header border-0 pb-0 pt-4 px-4 bg-light">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex">
                                                            <i class="fas fa-file-word fs-5"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 16px;">
                                                                รายละเอียดแม่แบบเอกสาร เวอร์ชัน v{{ $vNum }}
                                                            </h5>
                                                            <span class="text-muted small" style="font-size: 11.5px;">
                                                                บันทึกเมื่อ: {{ $date }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>

                                                <div class="modal-body px-4 py-3">
                                                    {{-- ข้อมูลสถานะและขนาด --}}
                                                    <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 bg-light border mb-3">
                                                        <span class="small text-secondary">
                                                            สถานะ: 
                                                            @if($isActive)
                                                                <span class="badge bg-success text-white rounded-pill ms-1">กำลังใช้งานปัจจุบัน</span>
                                                            @else
                                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">เวอร์ชันที่บันทึกไว้</span>
                                                            @endif
                                                        </span>
                                                        <span class="small text-secondary">
                                                            <i class="fas fa-hdd me-1 text-muted"></i>{{ $vSize }}
                                                        </span>
                                                    </div>

                                                    {{-- กล่องข้อความสิ่งที่แก้ไข (Changelog) --}}
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">
                                                            <i class="fas fa-comment-alt text-primary me-1"></i>บันทึกช่วยจำ / สิ่งที่แก้ไข:
                                                        </label>
                                                        <div class="p-3 rounded-3 bg-white border small text-dark" style="font-size: 13px; line-height: 1.5; white-space: pre-wrap;">
                                                            {{ $note }}
                                                        </div>
                                                    </div>

                                                    {{-- ผู้บันทึกและไฟล์ --}}
                                                    <div class="small text-muted" style="font-size: 12px;">
                                                        <div class="mb-1"><i class="fas fa-user-edit me-1.5 text-secondary"></i>ผู้บันทึก: <strong class="text-dark">{{ $editor }}</strong></div>
                                                        <div><i class="fas fa-file me-1.5 text-secondary"></i>ชื่อไฟล์สำรอง: <code>{{ $vh['file_name'] ?? '-' }}</code></div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer border-0 pt-0 pb-4 px-4 gap-2 bg-light">
                                                    {{-- ปุ่มเปิดดูใน Collabora --}}
                                                    <a href="{{ url('/pc-csmju/admin/document?version=' . $vNum) }}" 
                                                       class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5"
                                                       style="font-size: 12.5px;">
                                                        <i class="fas fa-eye"></i>
                                                        <span>เปิดดูเอกสาร</span>
                                                    </a>

                                                    {{-- ปุ่มโหลดไฟล์ --}}
                                                    <a href="{{ url('/pc-csmju/admin/infoword/download-version/' . $vNum) }}" 
                                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5"
                                                       style="font-size: 12.5px;">
                                                        <i class="fas fa-download me-1"></i>ดาวน์โหลด .docx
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
                            <span>ตัวอย่างหน้าเอกสารแม่แบบล่าสุด (A4 Preview)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 text-secondary" 
                                    style="font-size: 11.5px;" onclick="refreshA4Preview()" title="รีเฟรชหน้าตัวอย่าง A4">
                                <i class="fas fa-sync-alt me-1"></i>รีเฟรช
                            </button>
                        </div>
                    </div>

                    <div class="dash-card-body p-2 d-flex flex-column flex-grow-1">
                        @if($hasMaster)
                            <div class="pdf-preview-viewport flex-grow-1 w-100">
                                <iframe id="pdfPreviewIframe"
                                        src="{{ url('/pc-csmju/admin/infoword/preview-pdf') }}#zoom=55&navpanes=0"
                                        class="pdf-preview-iframe"
                                        title="ตัวอย่างเอกสารแม่แบบ A4">
                                </iframe>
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

{{-- Modal ยืนยันการ "เลือกใช้งานเวอร์ชันนี้" (แทนคำว่ากู้คืน) --}}
<div class="modal fade" id="modalSelectVersion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow rounded-4">
            <form id="formSelectVersion" method="POST" action="">
                @csrf
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 16px;">
                        <i class="fas fa-check-circle text-primary"></i> ยืนยันการเลือกใช้งานแม่แบบเอกสาร
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="text-muted small mb-0" style="font-size: 13px; line-height: 1.5;">
                        ท่านต้องการเลือกใช้งานแม่แบบเอกสาร <strong id="lblSelectVersion" class="text-primary fw-bold"></strong> เป็นแม่แบบหลักของระบบใช่หรือไม่?<br>
                        ระบบจะนำเอกสารของเวอร์ชันดังกล่าวมาใช้เป็นไฟล์หลัก (<code class="text-primary">testtemplate.docx</code>) สำหรับโครงงานใหม่ทันที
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

<script>
    /*
    |--------------------------------------------------------------------------
    | บล็อกสคริปต์ควบคุมหน้าจอ Info Dashboard แม่แบบเอกสาร
    |--------------------------------------------------------------------------
    | • slideRevisions: เลื่อนสไลเดอร์การ์ดประวัติเวอร์ชันซ้าย-ขวา
    | • refreshA4Preview: รีโหลดตัวอย่างหน้ากระดาษ A4 ใน iframe
    | • confirmSelectVersion: เปิด Modal ยืนยันการเลือกใช้งานเวอร์ชัน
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
        if (!iframe) return;
        var currentSrc = iframe.src.split('#')[0];
        iframe.src = currentSrc + '?t=' + new Date().getTime() + '#zoom=55&navpanes=0';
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
</script>
