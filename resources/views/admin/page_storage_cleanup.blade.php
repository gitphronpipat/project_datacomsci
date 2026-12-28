{{--
    ==============================================================================
    หน้าจัดการพื้นที่และล้างแคชระบบ (Storage & Cache Cleanup)
    ==============================================================================
    • ทำงานก่อน: แอดมินคลิกเมนู "จัดการพื้นที่และล้างแคช" (/pc-csmju/admin/storage)
    • การทำงาน: 1. ใช้ตารางมาตรฐานระบบ public/js/table.js (.dataTable + setupSingleRowToolbar)
                2. แสดงการ์ดสรุป 4 ใบ (เอกสารเก่า, รูปโปรไฟล์เก่า, แคช/laravel.log, สถานะตั้งเวลาลบอัตโนมัติ)
                3. แบ่ง 3 แท็บ (.step-tabs): เอกสารเวอร์ชันเก่า (+ตั้งเวลาลบ), รูปโปรไฟล์นักศึกษาเก่า (+ตั้งเวลาลบ), แคชระบบ
                4. ใช้ Modal ยืนยัน + Toast แจ้งผล (ไม่ใช้ alert/confirm ของเบราว์เซอร์) และรองรับทุกอุปกรณ์
    • ทำงานต่อ: StorageCleanupController
--}}

<style>
    .sc-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem 1.2rem;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 100%;
    }
    .sc-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
    }
    .sc-schedule-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-top: 16px;
    }
    @media (max-width: 768px) {
        .sc-stat-card { padding: 0.95rem; }
    }
    @media (max-width: 575.98px) {
        .sc-schedule-bar .filter-input-group,
        .sc-schedule-bar .btn {
            width: 100%;
        }
    }
</style>

@php
    $cs = $cleanupSettings ?? [
        'auto_doc_versions_enabled' => false,
        'auto_doc_versions_days'    => 180,
        'auto_profiles_enabled'     => false,
        'auto_profiles_days'        => 365,
        'last_doc_auto_run_at'      => null,
        'last_profile_auto_run_at'  => null,
    ];
    $yearsList  = $availableYears ?? [];
    $vItems     = $versionItems ?? [];
    $pItems     = $profileItems ?? [];
    $cSum       = $cacheSummary ?? ['laravel_log' => ['size_text' => '0 B', 'updated_at' => '-'], 'views' => ['files' => 0, 'bytes' => 0], 'cache' => ['files' => 0, 'bytes' => 0], 'total_size' => '0 B', 'total_files' => 0];
    $fwFiles    = (int)($cSum['views']['files'] ?? 0) + (int)($cSum['cache']['files'] ?? 0);
    $fwBytes    = (int)($cSum['views']['bytes'] ?? 0) + (int)($cSum['cache']['bytes'] ?? 0);
    $fwSizeText = \App\Http\Controllers\admin\StorageCleanupController::formatBytes($fwBytes);
    $lastDocRunTxt = !empty($cs['last_doc_auto_run_at'])
        ? \Carbon\Carbon::parse($cs['last_doc_auto_run_at'])->format('d/m/Y H:i')
        : 'ยังไม่เคยรัน';
    $lastProfileRunTxt = !empty($cs['last_profile_auto_run_at'])
        ? \Carbon\Carbon::parse($cs['last_profile_auto_run_at'])->format('d/m/Y H:i')
        : 'ยังไม่เคยรัน';
@endphp

<div class="container-fluid">

    {{-- หัวเรื่อง --}}
    <div class="page-heading mb-3 py-2">
        <h3 class="m-0">
            <i class="fas fa-broom me-2"></i>จัดการพื้นที่และล้างแคชระบบ
        </h3>
        <p class="m-0 mt-1" style="color: #64748b;">
            ล้างไฟล์เอกสารเวอร์ชันเก่า รูปโปรไฟล์นักศึกษาที่จบ/ยกเลิกแล้ว และแคชระบบที่ไม่กระทบข้อมูลผู้ใช้งาน
        </p>
    </div>

    {{-- การ์ดสรุป 4 ใบ (รวมการ์ดแสดงสถานะตั้งเวลาลบอัตโนมัติ) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sc-stat-card">
                <div>
                    <div class="small fw-medium mb-1" style="color: #64748b;">ไฟล์เอกสารเวอร์ชันเก่า</div>
                    <h4 class="fw-bold mb-0" style="color: #2563eb;">{{ $docTotalSize ?? '0 B' }}</h4>
                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">{{ count($vItems) }} โครงงาน / {{ $docTotalFiles ?? 0 }} ไฟล์</div>
                </div>
                <div class="sc-stat-icon" style="background: #eff6ff; color: #2563eb;">
                    <i class="fas fa-file-word"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sc-stat-card">
                <div>
                    <div class="small fw-medium mb-1" style="color: #64748b;">รูปโปรไฟล์นักศึกษาเก่า</div>
                    <h4 class="fw-bold mb-0" style="color: #d97706;">{{ $profTotalSize ?? '0 B' }}</h4>
                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">{{ count($pItems) }} คน (ผ่าน/ยกเลิกแล้ว)</div>
                </div>
                <div class="sc-stat-icon" style="background: #fffbeb; color: #d97706;">
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sc-stat-card">
                <div>
                    <div class="small fw-medium mb-1" style="color: #64748b;">แคชระบบ &amp; laravel.log</div>
                    <h4 class="fw-bold mb-0" id="statCacheSize" style="color: #dc2626;">{{ $cSum['total_size'] ?? '0 B' }}</h4>
                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;" id="statCacheCount">{{ $cSum['total_files'] ?? 0 }} ไฟล์</div>
                </div>
                <div class="sc-stat-icon" style="background: #fef2f2; color: #dc2626;">
                    <i class="fas fa-database"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sc-stat-card">
                <div style="min-width: 0;">
                    <div class="small fw-medium mb-1" style="color: #64748b;">สถานะตั้งเวลาลบอัตโนมัติ</div>
                    <div class="d-flex align-items-center gap-1 mb-1" style="font-size: 12px;">
                        <span style="color: #475569;">เอกสาร:</span>
                        <span id="cardAutoDocBadge" class="badge rounded-pill {{ $cs['auto_doc_versions_enabled'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                            {{ $cs['auto_doc_versions_enabled'] ? 'เปิด (' . $cs['auto_doc_versions_days'] . ' วัน)' : 'ปิด' }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-1" style="font-size: 12px;">
                        <span style="color: #475569;">โปรไฟล์:</span>
                        <span id="cardAutoProfBadge" class="badge rounded-pill {{ $cs['auto_profiles_enabled'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                            {{ $cs['auto_profiles_enabled'] ? 'เปิด (' . $cs['auto_profiles_days'] . ' วัน)' : 'ปิด' }}
                        </span>
                    </div>
                </div>
                <div class="sc-stat-icon" style="background: #ecfdf5; color: #059669;">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- การ์ดหลัก 3 แท็บมาตรฐาน (.step-tabs + public/js/table.js) --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body px-3 px-md-4">

            <div class="step-tabs" id="storageStepTabs" role="tablist">
                <button type="button" class="step-btn active" data-step="1">
                    <i class="fas fa-copy me-2"></i>ไฟล์เอกสารเวอร์ชันเก่า
                </button>
                <span class="tab-divider">|</span>
                <button type="button" class="step-btn" data-step="2">
                    <i class="fas fa-portrait me-2"></i>รูปโปรไฟล์นักศึกษาเก่า
                </button>
                <span class="tab-divider">|</span>
                <button type="button" class="step-btn" data-step="3">
                    <i class="fas fa-bolt me-2"></i>แคชระบบ &amp; laravel.log
                </button>
            </div>

            {{-- ============================================================ --}}
            {{-- แท็บที่ 1: ไฟล์เอกสารเวอร์ชันเก่า (ใช้ public/js/table.js) --}}
            {{-- ============================================================ --}}
            <div class="step-pane active" id="paneVersions" data-step="1">
                {{-- ตัวกรองที่จะถูก setupSingleRowToolbar ย้ายเข้าแถวเดียวกับช่องค้นหาของ table.js --}}
                <div id="verTableFilters" class="d-none">
                    <div class="filter-input-group">
                        <span class="input-group-text"><i class="fas fa-filter" style="color: #2563eb;"></i></span>
                        <select id="verFilterStatus" class="custom-select-smooth" onchange="redrawCleanupTable('tableCleanupVersions')">
                            <option value="all">ทุกสถานะ</option>
                            <option value="success">ผ่านสมบูรณ์ 100%</option>
                            <option value="published">เผยแพร่แล้ว</option>
                            <option value="cancel">ยกเลิกแล้ว</option>
                        </select>
                    </div>
                    <div class="filter-input-group">
                        <span class="input-group-text"><i class="fas fa-calendar" style="color: #0284c7;"></i></span>
                        <select id="verFilterYear" class="custom-select-smooth" onchange="redrawCleanupTable('tableCleanupVersions')">
                            <option value="">ทุกปีการศึกษา</option>
                            @foreach($yearsList as $yr)
                                <option value="{{ $yr }}">ปี {{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-input-group">
                        <span class="input-group-text"><i class="fas fa-clock" style="color: #d97706;"></i></span>
                        <select id="verFilterDays" class="custom-select-smooth" onchange="redrawCleanupTable('tableCleanupVersions')">
                            <option value="0">ทุกช่วงเวลา</option>
                            <option value="30">เกิน 30 วัน</option>
                            <option value="90">เกิน 90 วัน</option>
                            <option value="180">เกิน 180 วัน</option>
                            <option value="365">เกิน 1 ปี</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small" style="color: #64748b;">
                        <i class="fas fa-shield-alt text-primary me-1"></i>
                        ลบไฟล์ <code>versions</code> เก่าของนักศึกษาที่ไม่ได้ใช้งาน
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-danger btn-sm px-3" onclick="openConfirmModal('versions', 'selected')">
                            <i class="fas fa-trash-alt me-1"></i> ลบ (<span id="verSelectedCount">0</span>)
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle dataTable w-100" id="tableCleanupVersions">
                        <thead class="table-light text-nowrap">
                            <tr>
                                <th class="text-center no-sort" style="width: 44px;">
                                    <input type="checkbox" id="chkAllVersions" class="form-check-input" onchange="toggleSelectAllCleanup('versions', this.checked)">
                                </th>
                                <th>ชื่อโครงงาน</th>
                                <th class="text-center" style="width: 100px;">ปีการศึกษา</th>
                                <th class="text-center" style="width: 135px;">สถานะ</th>
                                <th class="text-center" style="width: 110px;">อัปเดตล่าสุด</th>
                                <th class="text-center" style="width: 95px;">จำนวนไฟล์</th>
                                <th class="text-end" style="width: 115px;">พื้นที่ที่ใช้</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($vItems as $it)
                                @php
                                    $vRowStatus = ($it['status_project'] === 'cancel') ? 'cancel' : (($it['doc_status'] === 'publish') ? 'published' : 'success');
                                @endphp
                                <tr data-status="{{ $vRowStatus }}" data-year="{{ $it['project_year'] }}" data-age-days="{{ $it['age_days'] }}">
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input chk-ver-item" value="{{ $it['project_id'] }}" onchange="updateSelectedCount('versions')">
                                    </td>
                                    <td style="white-space: normal; min-width: 220px;">{{ $it['title_th'] }}</td>
                                    <td class="text-center">{{ $it['project_year'] }}</td>
                                    <td class="text-center">
                                        @if($vRowStatus === 'cancel')
                                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">ยกเลิก</span>
                                        @elseif($vRowStatus === 'published')
                                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">เผยแพร่แล้ว</span>
                                        @else
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1">ผ่าน 100%</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $it['updated_at'] }}</td>
                                    <td class="text-center fw-semibold">{{ $it['file_count'] }}</td>
                                    <td class="text-end fw-semibold" style="color: #2563eb;" data-order="{{ $it['total_bytes'] }}">{{ $it['size_text'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- แถบตั้งเวลาลบอัตโนมัติ (เฉพาะไฟล์เอกสารเวอร์ชันเก่า) --}}
                <div class="sc-schedule-bar">
                    <div class="row align-items-center gy-2">
                        <div class="col-12 col-lg-5">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" id="swAutoDoc" {{ $cs['auto_doc_versions_enabled'] ? 'checked' : '' }}>
                                </div>
                                <div>
                                    <div class="fw-semibold small" style="color: #0f172a;">ตั้งเวลาลบเวอร์ชันเอกสารเก่าอัตโนมัติ</div>
                                    <div style="font-size: 11.5px; color: #64748b;">รันล่าสุด: <span id="docAutoLastRunLbl">{{ $lastDocRunTxt }}</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <div class="filter-input-group">
                                <span class="input-group-text"><i class="fas fa-hourglass-half" style="color: #2563eb;"></i></span>
                                <select id="selAutoDocDays" class="custom-select-smooth">
                                    <option value="30"  {{ (int)$cs['auto_doc_versions_days'] === 30  ? 'selected' : '' }}>เกิน 30 วัน</option>
                                    <option value="90"  {{ (int)$cs['auto_doc_versions_days'] === 90  ? 'selected' : '' }}>เกิน 90 วัน</option>
                                    <option value="180" {{ (int)$cs['auto_doc_versions_days'] === 180 ? 'selected' : '' }}>เกิน 180 วัน (แนะนำ)</option>
                                    <option value="365" {{ (int)$cs['auto_doc_versions_days'] === 365 ? 'selected' : '' }}>เกิน 1 ปี</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm px-3" onclick="saveRuleSettings('doc')">
                                <i class="fas fa-save me-1"></i> บันทึกเวลาลบ
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- แท็บที่ 2: รูปโปรไฟล์นักศึกษาเก่า (ใช้ public/js/table.js) --}}
            {{-- ============================================================ --}}
            <div class="step-pane" id="paneProfiles" data-step="2">
                <div id="profTableFilters" class="d-none">
                    <div class="filter-input-group">
                        <span class="input-group-text"><i class="fas fa-user-check" style="color: #d97706;"></i></span>
                        <select id="profFilterStatus" class="custom-select-smooth" onchange="redrawCleanupTable('tableCleanupProfiles')">
                            <option value="all">ทุกสถานะ</option>
                            <option value="passed">ผ่านโครงงานแล้ว</option>
                            <option value="cancelled">ยกเลิกโครงงาน</option>
                            <option value="missing">ขาดการติดต่อ</option>
                        </select>
                    </div>
                    <div class="filter-input-group">
                        <span class="input-group-text"><i class="fas fa-clock" style="color: #0284c7;"></i></span>
                        <select id="profFilterDays" class="custom-select-smooth" onchange="redrawCleanupTable('tableCleanupProfiles')">
                            <option value="0">ทุกช่วงเวลา</option>
                            <option value="90">เกิน 90 วัน</option>
                            <option value="180">เกิน 180 วัน</option>
                            <option value="365">เกิน 1 ปี</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small" style="color: #64748b;">
                        <i class="fas fa-user-shield text-warning me-1"></i>
                        ลบรูปภาพโปรไฟล์ของนักศึกษา
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-danger btn-sm px-3" onclick="openConfirmModal('profiles', 'selected')">
                            <i class="fas fa-trash-alt me-1"></i> ลบ (<span id="profSelectedCount">0</span>)
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle dataTable w-100" id="tableCleanupProfiles">
                        <thead class="table-light text-nowrap">
                            <tr>
                                <th class="text-center no-sort" style="width: 44px;">
                                    <input type="checkbox" id="chkAllProfiles" class="form-check-input" onchange="toggleSelectAllCleanup('profiles', this.checked)">
                                </th>
                                <th class="text-center no-sort" style="width: 65px;">รูป</th>
                                <th style="width: 135px;">รหัสนักศึกษา</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th class="text-center" style="width: 135px;">สถานะ</th>
                                <th class="text-center" style="width: 110px;">อัปเดตล่าสุด</th>
                                <th class="text-end" style="width: 115px;">ขนาดไฟล์</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pItems as $p)
                                <tr data-status="{{ $p['status_student'] }}" data-age-days="{{ $p['age_days'] }}">
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input chk-prof-item" value="{{ $p['id'] }}" onchange="updateSelectedCount('profiles')">
                                    </td>
                                    <td class="text-center">
                                        @if(!empty($p['avatar_url']))
                                            <img src="{{ $p['avatar_url'] }}" alt="Profile" class="rounded-circle view-image-trigger shadow-sm" width="36" height="36" style="object-fit: cover; cursor: pointer;" title="คลิกเพื่อดูรูปขนาดใหญ่">
                                        @else
                                            <span style="color: #94a3b8;"><i class="fas fa-user-circle fa-lg"></i></span>
                                        @endif
                                    </td>
                                    <td class="font-monospace">{{ $p['student_id'] }}</td>
                                    <td>{{ $p['name'] }}</td>
                                    <td class="text-center">
                                        @if($p['status_student'] === 'cancelled')
                                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">ยกเลิก</span>
                                        @elseif($p['status_student'] === 'missing')
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary border px-2 py-1">ขาดการติดต่อ</span>
                                        @else
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1">ผ่านแล้ว</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $p['updated_at'] }}</td>
                                    <td class="text-end fw-semibold" style="color: #d97706;" data-order="{{ $p['file_bytes'] }}">{{ $p['size_text'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- แถบตั้งเวลาลบอัตโนมัติ (เฉพาะรูปโปรไฟล์นักศึกษาเก่า) --}}
                <div class="sc-schedule-bar">
                    <div class="row align-items-center gy-2">
                        <div class="col-12 col-lg-5">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" id="swAutoProfile" {{ $cs['auto_profiles_enabled'] ? 'checked' : '' }}>
                                </div>
                                <div>
                                    <div class="fw-semibold small" style="color: #0f172a;">ตั้งเวลาลบรูปโปรไฟล์นักศึกษาเก่าอัตโนมัติ</div>
                                    <div style="font-size: 11.5px; color: #64748b;">รันล่าสุด: <span id="profAutoLastRunLbl">{{ $lastProfileRunTxt }}</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <div class="filter-input-group">
                                <span class="input-group-text"><i class="fas fa-hourglass-half" style="color: #d97706;"></i></span>
                                <select id="selAutoProfileDays" class="custom-select-smooth">
                                    <option value="90"  {{ (int)$cs['auto_profiles_days'] === 90  ? 'selected' : '' }}>เกิน 90 วัน</option>
                                    <option value="180" {{ (int)$cs['auto_profiles_days'] === 180 ? 'selected' : '' }}>เกิน 180 วัน</option>
                                    <option value="365" {{ (int)$cs['auto_profiles_days'] === 365 ? 'selected' : '' }}>เกิน 1 ปี (แนะนำ)</option>
                                    <option value="730" {{ (int)$cs['auto_profiles_days'] === 730 ? 'selected' : '' }}>เกิน 2 ปี</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm px-3" onclick="saveRuleSettings('profile')">
                                <i class="fas fa-save me-1"></i> บันทึกเวลาลบ
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- แท็บที่ 3: แคชระบบ & laravel.log --}}
            {{-- ============================================================ --}}
            <div class="step-pane" id="paneCache" data-step="3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="small" style="color: #64748b;">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        ล้าง <code>laravel.log</code> และแคชระบบจะไม่ทำให้ผู้ใช้หลุดออกจากระบบ และไม่กระทบข้อมูลในฐานข้อมูล
                    </div>
                    <button type="button" class="btn btn-danger btn-sm px-3" onclick="openConfirmModal('cache', 'all')">
                        <i class="fas fa-trash-alt me-1"></i> ล้างแคช &amp; Log ทั้งหมด
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle w-100">
                        <thead class="table-light text-nowrap">
                            <tr>
                                <th>รายการ</th>
                                <th>ตำแหน่งไฟล์</th>
                                <th class="text-center" style="width: 140px;">จำนวน / อัปเดต</th>
                                <th class="text-end" style="width: 120px;">ขนาดปัจจุบัน</th>
                                <th class="text-center" style="width: 140px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="white-space: normal; min-width: 200px;">
                                    <div class="fw-semibold" style="color: #0f172a;">ไฟล์ Log หลังบ้าน (laravel.log)</div>
                                    <div style="font-size: 12px; color: #64748b;">เคลียร์ข้อความสะสมในไฟล์ให้เหลือ 0 B โดยคงตัวไฟล์ไว้</div>
                                </td>
                                <td><code>storage/logs/laravel.log</code></td>
                                <td class="text-center" id="cacheLogUpdated">{{ $cSum['laravel_log']['updated_at'] ?? '-' }}</td>
                                <td class="text-end fw-semibold" style="color: #dc2626;" id="cacheLogSize">{{ $cSum['laravel_log']['size_text'] ?? '0 B' }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm text-nowrap" onclick="openConfirmModal('cache', 'laravel_log')">
                                        <i class="fas fa-eraser me-1"></i> ล้าง Log
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td style="white-space: normal; min-width: 200px;">
                                    <div class="fw-semibold" style="color: #0f172a;">Compiled Views &amp; App Cache</div>
                                    <div style="font-size: 12px; color: #64748b;">ไฟล์แคชหน้าเว็บชั่วคราว (ระบบจะสร้างใหม่ให้อัตโนมัติ)</div>
                                </td>
                                <td><code>storage/framework/views, cache</code></td>
                                <td class="text-center" id="cacheFrameworkFiles">{{ $fwFiles }} ไฟล์</td>
                                <td class="text-end fw-semibold" style="color: #2563eb;" id="cacheFrameworkSize">{{ $fwSizeText }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" onclick="openConfirmModal('cache', 'framework_cache')">
                                        <i class="fas fa-broom me-1"></i> ล้างแคช
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</div>

<script>
    const STORAGE_URLS = {
        deleteVersions: "{{ route('admin.storage.delete_versions') }}",
        deleteProfiles: "{{ route('admin.storage.delete_profiles') }}",
        scanCache:      "{{ route('admin.storage.scan_cache') }}",
        clearCache:     "{{ route('admin.storage.clear_cache') }}",
        saveSettings:   "{{ route('admin.storage.save_settings') }}",
        runAuto:        "{{ route('admin.storage.run_auto') }}",
    };
    const CSRF_TOKEN = "{{ csrf_token() }}";

    $(document).ready(function () {
        // จัดเรียง Toolbar แถวเดียวมาตรฐานของ public/js/table.js
        setTimeout(function () {
            if (window.setupSingleRowToolbar) {
                window.setupSingleRowToolbar('tableCleanupVersions', 'verTableFilters');
                window.setupSingleRowToolbar('tableCleanupProfiles', 'profTableFilters');
            }
        }, 60);

        // เชื่อมตัวกรอง Dropdown เข้ากับ DataTables ext.search
        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            const tableId = settings.nTable.id;
            const rowNode = settings.aoData[dataIndex]?.nTr;
            if (!rowNode) return true;

            if (tableId === 'tableCleanupVersions') {
                const st   = $('#verFilterStatus').val() || 'all';
                const yr   = $('#verFilterYear').val() || '';
                const days = parseInt($('#verFilterDays').val() || '0', 10);

                const rSt   = rowNode.getAttribute('data-status') || '';
                const rYr   = rowNode.getAttribute('data-year') || '';
                const rDays = parseInt(rowNode.getAttribute('data-age-days') || '0', 10);

                if (st !== 'all') {
                    if (st === 'success' && rSt !== 'success' && rSt !== 'published') return false;
                    if (st !== 'success' && rSt !== st) return false;
                }
                if (yr !== '' && rYr !== yr) return false;
                if (days > 0 && rDays < days) return false;
            } else if (tableId === 'tableCleanupProfiles') {
                const st   = $('#profFilterStatus').val() || 'all';
                const days = parseInt($('#profFilterDays').val() || '0', 10);

                const rSt   = rowNode.getAttribute('data-status') || '';
                const rDays = parseInt(rowNode.getAttribute('data-age-days') || '0', 10);

                if (st !== 'all' && rSt !== st) return false;
                if (days > 0 && rDays < days) return false;
            }
            return true;
        });

        // รีเซ็ตตัวกรองเสริมเมื่อกดปุ่มคืนค่ารายการ (.btn-reset-filter) ของ table.js
        $(document).on('click', '.btn-reset-filter, .btn-reset-table', function () {
            const $wrap = $(this).closest('.dataTables_wrapper');
            $wrap.find('select.custom-select-smooth').each(function () {
                const firstVal = $(this).find('option:first').val();
                $(this).val(firstVal);
                if (window.initCustomSelectSmooth) {
                    const $triggerTxt = $(this).siblings('.custom-select-wrapper').find('.current-text');
                    if ($triggerTxt.length) $triggerTxt.text($(this).find('option:first').text());
                }
            });
            const tblId = $wrap.find('table').attr('id');
            if (tblId) redrawCleanupTable(tblId);
        });
    });

    function redrawCleanupTable(tableId) {
        if ($.fn.DataTable.isDataTable('#' + tableId)) {
            $('#' + tableId).DataTable().draw();
        }
    }

    // ใช้ระบบแจ้งเตือนกลางของระบบ (resources/views/theme/notify.blade.php)
    function showStorageToast(message, isSuccess = true, key = null) {
        const resultKey = key || (isSuccess ? 'true' : 'false');
        if (typeof window.showNotify === 'function') {
            window.showNotify(resultKey, message);
        }
    }

    function toggleSelectAllCleanup(type, checked) {
        const tableId = type === 'versions' ? '#tableCleanupVersions' : '#tableCleanupProfiles';
        const cls     = type === 'versions' ? '.chk-ver-item' : '.chk-prof-item';
        if ($.fn.DataTable.isDataTable(tableId)) {
            const rows = $(tableId).DataTable().rows({ filter: 'applied' }).nodes();
            $(rows).find(cls).prop('checked', checked);
        } else {
            document.querySelectorAll(cls).forEach(el => { el.checked = checked; });
        }
        updateSelectedCount(type);
    }

    function updateSelectedCount(type) {
        const cls = type === 'versions' ? '.chk-ver-item:checked' : '.chk-prof-item:checked';
        const cnt = document.querySelectorAll(cls).length;
        const el  = document.getElementById(type === 'versions' ? 'verSelectedCount' : 'profSelectedCount');
        if (el) el.innerText = cnt;
    }

    // ใช้ Modal ยืนยันกลางของระบบ (resources/views/theme/alertmodal.blade.php)
    function openConfirmModal(type, mode) {
        let ids = [];
        if ((type === 'versions' || type === 'profiles') && mode === 'selected') {
            const cls = type === 'versions' ? '.chk-ver-item:checked' : '.chk-prof-item:checked';
            ids = Array.from(document.querySelectorAll(cls)).map(el => el.value);
            if (ids.length === 0) {
                showStorageToast('กรุณาติ๊กเลือกรายการที่ต้องการลบอย่างน้อย 1 รายการ', false, 'warning');
                return;
            }
        }

        let modalOpts = {
            title: 'ยืนยันการดำเนินการ?',
            message: '',
            btnText: '<i class="fas fa-trash-alt me-1"></i> ยืนยันการลบ',
            btnClass: 'btn-danger',
            iconClass: 'fas fa-exclamation-triangle fa-2x',
            iconBoxClass: 'bg-danger-subtle text-danger',
            onConfirm: () => executeCleanupAction(type, mode, ids),
        };

        if (type === 'versions') {
            modalOpts.title = 'ยืนยันการลบไฟล์เอกสารเวอร์ชันเก่า';
            modalOpts.message = (mode === 'selected'
                ? `ต้องการลบไฟล์เอกสารเวอร์ชันเก่าของโครงงานที่เลือก <strong>${ids.length} โครงงาน</strong> ใช่หรือไม่?`
                : 'ต้องการลบไฟล์เอกสารเวอร์ชันเก่าทั้งหมดตามตัวกรองปัจจุบันใช่หรือไม่?')
                + '<br><span class="text-muted small">ลบเฉพาะไฟล์ Snapshot ในโฟลเดอร์ versions/ เท่านั้น ไฟล์เล่มล่าสุดที่ใช้งานอยู่จะยังคงอยู่ครบ</span>';
        } else if (type === 'profiles') {
            modalOpts.title = 'ยืนยันการลบรูปโปรไฟล์นักศึกษาเก่า';
            modalOpts.message = (mode === 'selected'
                ? `ต้องการลบรูปโปรไฟล์นักศึกษาที่เลือก <strong>${ids.length} คน</strong> ใช่หรือไม่?`
                : 'ต้องการลบรูปโปรไฟล์นักศึกษาเก่าทั้งหมดตามตัวกรองปัจจุบันใช่หรือไม่?')
                + '<br><span class="text-muted small">ลบเฉพาะไฟล์รูปภาพออกจากเครื่อง ชื่อและประวัตินักศึกษาในฐานข้อมูลจะยังคงอยู่ครบถ้วน</span>';
        } else if (type === 'cache') {
            modalOpts.title = 'ยืนยันการล้างแคชระบบ';
            modalOpts.message = (mode === 'laravel_log'
                ? 'ต้องการล้างข้อความในไฟล์ <code>laravel.log</code> ใช่หรือไม่?'
                : (mode === 'framework_cache'
                    ? 'ต้องการล้าง Compiled Views &amp; Application Cache ใช่หรือไม่?'
                    : 'ต้องการล้างทั้ง <code>laravel.log</code> และแคชระบบทั้งหมดใช่หรือไม่?'))
                + '<br><span class="text-muted small">ไม่กระทบผู้ใช้งานที่กำลังล็อกอินอยู่ และไม่ลบข้อมูลในฐานข้อมูล</span>';
        }

        if (typeof window.showConfirmActionModal === 'function') {
            window.showConfirmActionModal(modalOpts);
        }
    }

    function executeCleanupAction(type, mode, ids) {
        let url = '';
        let payload = {};

        if (type === 'versions') {
            url = STORAGE_URLS.deleteVersions;
            payload = mode === 'selected'
                ? { mode, project_ids: ids }
                : {
                    mode,
                    status:     document.getElementById('verFilterStatus').value,
                    year:       document.getElementById('verFilterYear').value,
                    older_days: document.getElementById('verFilterDays').value,
                    search:     $('#tableCleanupVersions_filter input').val() || '',
                };
        } else if (type === 'profiles') {
            url = STORAGE_URLS.deleteProfiles;
            payload = mode === 'selected'
                ? { mode, student_ids: ids }
                : {
                    mode,
                    status_student: document.getElementById('profFilterStatus').value,
                    older_days:     document.getElementById('profFilterDays').value,
                    search:         $('#tableCleanupProfiles_filter input').val() || '',
                };
        } else if (type === 'cache') {
            url = STORAGE_URLS.clearCache;
            payload = { target: mode };
        }

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(res => {
            showStorageToast(res.message || 'ดำเนินการเรียบร้อยแล้ว', res.success !== false);
            if (type === 'cache') {
                loadCacheScan();
            } else {
                setTimeout(() => location.reload(), 1000);
            }
        })
        .catch(() => showStorageToast('เกิดข้อผิดพลาดในการดำเนินการ', false));
    }

    function loadCacheScan() {
        fetch(STORAGE_URLS.scanCache)
            .then(r => r.json())
            .then(res => {
                document.getElementById('statCacheSize').innerText  = res.total_size || '0 B';
                document.getElementById('statCacheCount').innerText = `${res.total_files || 0} ไฟล์`;
                document.getElementById('cacheLogSize').innerText    = res.laravel_log?.size_text || '0 B';
                document.getElementById('cacheLogUpdated').innerText = res.laravel_log?.updated_at || '-';

                const fwFiles = (res.views?.files || 0) + (res.cache?.files || 0);
                const fwBytes = (res.views?.bytes || 0) + (res.cache?.bytes || 0);
                document.getElementById('cacheFrameworkFiles').innerText = `${fwFiles} ไฟล์`;
                document.getElementById('cacheFrameworkSize').innerText  = formatBytesJs(fwBytes);
            })
            .catch(() => {});
    }

    function formatBytesJs(bytes) {
        if (!bytes || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
        return (bytes / Math.pow(1024, i)).toFixed(2) + ' ' + units[i];
    }

    function saveRuleSettings(kind) {
        const isDoc = (kind === 'doc');
        const payload = isDoc
            ? {
                auto_doc_versions_enabled: document.getElementById('swAutoDoc').checked,
                auto_doc_versions_days:    document.getElementById('selAutoDocDays').value,
            }
            : {
                auto_profiles_enabled: document.getElementById('swAutoProfile').checked,
                auto_profiles_days:    document.getElementById('selAutoProfileDays').value,
            };

        fetch(STORAGE_URLS.saveSettings, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(res => {
            showStorageToast(res.message || 'บันทึกการตั้งเวลาเรียบร้อยแล้ว', res.success !== false);
            if (res.settings) {
                updateAutoCardBadges(res.settings);
            }
        })
        .catch(() => showStorageToast('เกิดข้อผิดพลาดในการบันทึกการตั้งเวลา', false));
    }

    function updateAutoCardBadges(s) {
        const docBadge  = document.getElementById('cardAutoDocBadge');
        const profBadge = document.getElementById('cardAutoProfBadge');
        if (docBadge) {
            docBadge.className = 'badge rounded-pill ' + (s.auto_doc_versions_enabled
                ? 'bg-success-subtle text-success border border-success-subtle'
                : 'bg-secondary-subtle text-secondary border');
            docBadge.innerText = s.auto_doc_versions_enabled ? `เปิด (${s.auto_doc_versions_days} วัน)` : 'ปิด';
        }
        if (profBadge) {
            profBadge.className = 'badge rounded-pill ' + (s.auto_profiles_enabled
                ? 'bg-success-subtle text-success border border-success-subtle'
                : 'bg-secondary-subtle text-secondary border');
            profBadge.innerText = s.auto_profiles_enabled ? `เปิด (${s.auto_profiles_days} วัน)` : 'ปิด';
        }
    }
</script>
