{{-- 
    หน้าหลัก Dashboard นักศึกษา (Student Dashboard)
    แบ่งเลย์เอาต์ 2 ฝั่ง: 
    - ด้านซ้าย: ตัวอย่างหน้าเอกสาร A4 ล่าสุด (docx-preview.js)
    - ด้านขวา: ข้อมูลรายละเอียดโครงงาน, สมาชิกกลุ่ม, อาจารย์ที่ปรึกษา และปุ่มทางลัดเข้าพิมพ์งาน
--}}

<style>


    /* การ์ดทั่วไปใน Dashboard */
    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
        margin-bottom: 1.5rem;
        transition: all 0.2s ease;
        overflow: hidden;
    }

    .dash-card-header {
        padding: 0.85rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        background: #ffffff;
    }

    .dash-card-title {
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dash-card-body {
        padding: 1.25rem;
    }

    /* กรอบแสดงตัวอย่างเอกสาร A4 ผ่าน PDF Preview (Collabora Engine) */
    .pdf-preview-viewport {
        position: relative;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        height: 600px;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.03);
    }

    .pdf-preview-iframe {
        width: 100%;
        height: 100%;
        border: none;
        background: #ffffff;
    }

    @media (max-width: 991px) {
        .pdf-preview-viewport {
            height: 440px;
        }
    }

    /* กล่องข้อมูลโครงงานฝั่งขวา */
    .project-header-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 20px;
        background: #e0f2fe;
        color: #0369a1;
        margin-bottom: 10px;
    }

    .project-title-th {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.45;
        margin-bottom: 6px;
    }

    .project-title-en {
        font-size: 13.5px;
        color: #64748b;
        line-height: 1.4;
        margin-bottom: 16px;
    }

    /* การ์ดสถานะเอกสาร */
    .doc-status-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 600;
    }
    .status-draft { background: #e0f2fe; color: #0284c7; }
    .status-submitted { background: #fef3c7; color: #d97706; }
    .status-approved { background: #dcfce7; color: #16a34a; }

    /* รายการสมาชิกกลุ่ม */
    .member-list-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px dashed #f1f5f9;
    }
    .member-list-item:last-child {
        border-bottom: none;
    }

    .member-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: #0284c7;
        font-size: 14px;
        flex-shrink: 0;
    }

    .member-info-name {
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
    }

    .member-info-id {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }

    /* อาจารย์ที่ปรึกษา */
    .advisor-item {
        padding: 8px 12px;
        background: #f8fafc;
        border-radius: 8px;
        margin-bottom: 6px;
        font-size: 13px;
    }

</style>

<section>
    {{-- แถบหัวเรื่องต้อนรับ --}}
    <div class="mb-3">
        <h4 class="fw-bold mb-1" style="color: #0f172a;">ภาพรวมเอกสารและโครงงาน</h4>
        <p class="text-muted small mb-0">ระบบจัดการเอกสารเล่มปริญญานิพนธ์ สาขาวิชาวิทยาการคอมพิวเตอร์</p>
    </div>

    @if(empty($project))
        {{-- กรณีนักศึกษายังไม่มีกลุ่มโครงงาน --}}
        <div class="dash-card text-center py-5">
            <div class="dash-card-body">
                <i class="fas fa-folder-open text-muted mb-3" style="font-size: 56px;"></i>
                <h5 class="fw-bold text-dark">ยังไม่พบข้อมูลโครงงาน</h5>
                <p class="text-muted small mb-4">คุณยังไม่ได้สังกัดกลุ่มโครงงานใดๆ ในระบบ กรุณาติดต่ออาจารย์ที่ปรึกษาหรือเจ้าหน้าที่</p>
            </div>
        </div>
    @else

        {{-- เลย์เอาต์ 2 ฝั่ง (ซ้าย: ข้อมูลกลุ่ม/อาจารย์ / ขวา: Preview กระดาษ A4) --}}
        <div class="row g-4">
            {{-- ฝั่งซ้าย: รายละเอียดข้อมูลโครงงาน และข้อมูลสมาชิก/อาจารย์ --}}
            <div class="col-lg-6 col-xl-6">
                {{-- การ์ดที่ 1: สรุปข้อมูลโครงงานและสถานะเอกสาร --}}
                <div class="dash-card mb-3">
                    <div class="dash-card-body">
                        <span class="project-header-badge">
                            <i class="fas fa-layer-group"></i> 
                            ปีการศึกษา {{ $project->project_year ?? '-' }} • {{ $project->type === 'coop' ? 'สหกิจศึกษา' : 'โครงงานทั่วไป' }}
                        </span>

                        <h5 class="project-title-th">{{ $project->title_th ?: 'ยังไม่ได้ระบุชื่อโครงงานภาษาไทย' }}</h5>
                        <p class="project-title-en">{{ $project->title_en ?: '-' }}</p>

                        {{-- กล่องแสดงสถานะเอกสาร --}}
                        <div class="doc-status-box">
                            <div>
                                <small class="text-muted d-block mb-1">สถานะเล่มเอกสาร</small>
                                @php
                                    $st = $docRecord->status ?? 'draft';
                                    $label = 'กำลังยกร่าง (Draft)';
                                    $cls = 'status-draft';
                                    if ($st === 'submitted') { $label = 'ส่งตรวจแล้ว'; $cls = 'status-submitted'; }
                                    elseif ($st === 'approved') { $label = 'อนุมัติแล้ว'; $cls = 'status-approved'; }
                                @endphp
                                <span class="status-pill {{ $cls }}">
                                    <i class="fas fa-circle" style="font-size: 8px;"></i> {{ $label }}
                                </span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block mb-1">เวอร์ชันล่าสุด</small>
                                <span class="badge bg-light text-dark border">Version {{ $docRecord->current_version ?? 1 }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- แถวข้อมูลสมาชิกกลุ่ม และ อาจารย์ที่ปรึกษา (2 กล่องเคียงข้างกันในแถวเดียวกัน) --}}
                <div class="row g-3">
                    {{-- กล่องซ้ายย่อย: สมาชิกกลุ่มโครงงาน --}}
                    <div class="col-12 col-sm-6">
                        <div class="dash-card mb-0 h-100 d-flex flex-column">
                            <div class="dash-card-header py-2 px-3">
                                <div class="dash-card-title fs-6">
                                    <i class="fas fa-users text-primary"></i> 
                                    <span>สมาชิกกลุ่ม</span>
                                </div>
                                <span class="badge bg-light text-muted border">{{ count($members) }} คน</span>
                            </div>
                            <div class="dash-card-body p-3 flex-grow-1">
                                @forelse($members as $m)
                                    @php
                                        $picPath = $m->profile_picture ?? '';
                                        if ($picPath && !str_contains($picPath, 'student')) {
                                            $picPath = str_replace('profile_image/', 'profile_image/student/', $picPath);
                                        }
                                        $hasPic = !empty($picPath) && file_exists(public_path($picPath));
                                        $initial = mb_substr(trim($m->name ?? 'น'), 0, 1);
                                    @endphp
                                    <div class="member-list-item">
                                        @if($hasPic)
                                            <img src="{{ asset($picPath) }}" alt="{{ $m->name }}" class="member-avatar">
                                        @else
                                            <div class="member-avatar">{{ $initial }}</div>
                                        @endif
                                        <div class="min-w-0 flex-grow-1">
                                            <p class="member-info-name text-truncate" title="{{ $m->name }}">{{ $m->name ?? '-' }}</p>
                                            <p class="member-info-id">{{ $m->student_id }}</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted small mb-0 text-center py-3">ไม่มีข้อมูลสมาชิกในกลุ่ม</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- กล่องขวาย่อย: อาจารย์ที่ปรึกษา และ ที่ปรึกษาพิเศษ --}}
                    <div class="col-12 col-sm-6">
                        <div class="dash-card mb-0 h-100 d-flex flex-column">
                            <div class="dash-card-header py-2 px-3">
                                <div class="dash-card-title fs-6">
                                    <i class="fas fa-user-tie text-secondary"></i> 
                                    <span>อาจารย์ที่ปรึกษา</span>
                                </div>
                            </div>
                            <div class="dash-card-body p-3 flex-grow-1">
                                @php
                                    $hasAdvisor = false;

                                    // ดึงรายชื่อที่ปรึกษาพิเศษจากตาราง project_special_advisors (ตรงตามหน้าจัดการโครงงานของ Admin)
                                    $specialAdvisors = [];
                                    if (!empty($project->id)) {
                                        if (\Illuminate\Support\Facades\Schema::hasTable('project_special_advisors')) {
                                            $specialAdvisors = \Illuminate\Support\Facades\DB::table('project_special_advisors')
                                                ->where('project_id', $project->id)
                                                ->pluck('name')
                                                ->toArray();
                                        }

                                        // กรณีสำรอง: หากไม่มีในตารางแยก แต่มีในคอลัมน์ projects.advisor_special
                                        if (empty($specialAdvisors) && !empty($project->advisor_special)) {
                                            if (is_numeric($project->advisor_special)) {
                                                // หากเป็นตัวเลข ID ให้ดึงชื่อจริงจากตาราง admins
                                                $admName = \Illuminate\Support\Facades\DB::table('admins')
                                                    ->where('id', $project->advisor_special)
                                                    ->value('name');
                                                if ($admName) {
                                                    $specialAdvisors[] = $admName;
                                                }
                                            } else {
                                                $specialAdvisors[] = $project->advisor_special;
                                            }
                                        }
                                    }
                                @endphp

                                {{-- ประธานที่ปรึกษา --}}
                                @if(!empty($project->advisor_president_name))
                                    @php $hasAdvisor = true; @endphp
                                    <div class="advisor-item d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-truncate me-1 small fw-medium" title="{{ $project->advisor_president_name }}">{{ $project->advisor_president_name }}</span>
                                        <span class="badge bg-primary-subtle text-primary flex-shrink-0" style="font-size: 11px;">ประธาน</span>
                                    </div>
                                @endif

                                {{-- กรรมการที่ปรึกษา 1 --}}
                                @if(!empty($project->advisor_committee_1_name))
                                    @php $hasAdvisor = true; @endphp
                                    <div class="advisor-item d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-truncate me-1 small fw-medium" title="{{ $project->advisor_committee_1_name }}">{{ $project->advisor_committee_1_name }}</span>
                                        <span class="badge bg-secondary-subtle text-secondary flex-shrink-0" style="font-size: 11px;">กรรมการ</span>
                                    </div>
                                @endif

                                {{-- กรรมการที่ปรึกษา 2 --}}
                                @if(!empty($project->advisor_committee_2_name))
                                    @php $hasAdvisor = true; @endphp
                                    <div class="advisor-item d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-truncate me-1 small fw-medium" title="{{ $project->advisor_committee_2_name }}">{{ $project->advisor_committee_2_name }}</span>
                                        <span class="badge bg-secondary-subtle text-secondary flex-shrink-0" style="font-size: 11px;">กรรมการ</span>
                                    </div>
                                @endif

                                {{-- ที่ปรึกษาพิเศษ (รองรับหลายคนตามตาราง project_special_advisors) --}}
                                @if(!empty($specialAdvisors))
                                    @foreach($specialAdvisors as $sa)
                                        @php $hasAdvisor = true; @endphp
                                        <div class="advisor-item d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-truncate me-1 small fw-medium" title="{{ $sa }}">{{ $sa }}</span>
                                            <span class="badge bg-warning-subtle text-warning-emphasis flex-shrink-0" style="font-size: 11px;">ที่ปรึกษาพิเศษ</span>
                                        </div>
                                    @endforeach
                                @endif

                                @if(!$hasAdvisor)
                                    <p class="text-muted small mb-0 text-center py-3">ยังไม่มีข้อมูลอาจารย์ที่ปรึกษา</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ฝั่งขวา: ตัวอย่างหน้าเอกสาร A4 (Collabora PDF Preview) --}}
            <div class="col-lg-6 col-xl-6">
                <div class="dash-card mb-0 h-100 d-flex flex-column">
                    <div class="dash-card-header">
                        <div class="dash-card-title">
                            <i class="fas fa-file-alt text-primary"></i>
                            <span>ตัวอย่างหน้าเอกสารล่าสุด (A4 Preview)</span>
                        </div>
                    </div>

                    <div class="dash-card-body p-2 flex-grow-1">
                        @if($hasDocFile)
                            {{-- กรอบแสดงตัวอย่างเอกสาร A4: ความสูงควบคุมที่ class .pdf-preview-viewport ในแท็ก <style> --}}
                            <div class="pdf-preview-viewport">
                                <iframe id="pdfPreviewIframe"
                                        src="{{ url('/student/preview-pdf') }}#zoom=48&navpanes=0"
                                        class="pdf-preview-iframe"
                                        title="ตัวอย่างเอกสาร A4">
                                </iframe>
                            </div>
                        @else
                            <div class="preview-loading text-center py-5">
                                <i class="fas fa-file-word text-secondary mb-3" style="font-size: 48px;"></i>
                                <h6 class="fw-bold text-dark">ยังไม่มีไฟล์เอกสารที่บันทึก</h6>
                                <p class="text-muted small mb-0">เมื่อคุณเริ่มพิมพ์งานในระบบ เอกสารจะแสดงตัวอย่างที่นี่โดยอัตโนมัติ</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>


        {{-- แถบแจ้งเตือนรูปภาพขนาดใหญ่ (>5MB) ภายในเล่มโครงงาน --}}
        <div id="dash-image-warning-banner" class="alert alert-warning border-0 shadow-sm d-none mb-3" style="background: #fffbeb; border-left: 4px solid #f59e0b !important; border-radius: 12px; padding: 12px 18px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 36px; height: 36px; background: rgba(245, 158, 11, 0.15); color: #d97706; flex-shrink: 0;">
                        <i class="fas fa-exclamation-triangle fs-5"></i>
                    </span>
                    <div>
                        <strong class="text-dark d-block" style="font-size: 13.5px;">พบรูปภาพขนาดใหญ่ในเอกสารโครงงาน (เกิน 5 MB)</strong>
                        <span id="dash-image-warning-desc" class="text-muted small"></span>
                    </div>
                </div>

            </div>
        </div>

<script>
    // [บล็อกระบบแจ้งเตือนรูปภาพเกิน 5MB บน Dashboard]:
    // ก่อนหน้า: หน้าจอ Dashboard โหลดข้อมูลโครงงานและสมาชิกครบถ้วน
    // ทำงาน: ส่ง Asynchronous Fetch ตรวจหาขนาดรูปภาพใน DOCX โดยไม่หน่วงหน้าจอ
    // ผลลัพธ์: หากพบรูปเกิน 5MB แสดง Alert Banner บน Dashboard และเรียก window.showNotify (iziToast แบบไม่มีเสียง)
    document.addEventListener('DOMContentLoaded', function () {
        fetch('{{ route("collabora.check.warning") }}')
            .then(res => res.json())
            .then(data => {
                if (data.warnings && data.warnings.length > 0) {
                    const banner = document.getElementById('dash-image-warning-banner');
                    const desc = document.getElementById('dash-image-warning-desc');
                    if (banner && desc) {
                        const imgNames = data.warnings.map(w => `${w.name} (${w.size_mb} MB)`).join(', ');
                        desc.textContent = `พบ ${imgNames} - กรุณาลดขนาดรูปภาพทันทีก่อนส่งเล่มให้อาจารย์ (ระบบไม่อนุญาตให้ใช้รูปภาพเกิน 5 MB)`;
                        banner.classList.remove('d-none');
                    }
                    if (typeof window.showNotify === 'function') {
                        const first = data.warnings[0];
                        const msg = `พบ ${first.name} (${first.size_mb} MB) เกิน 5 MB! กรุณาลดขนาดรูปภาพทันที`;
                        window.showNotify('warning', msg, 'คำเตือนรูปภาพในเอกสาร');
                    }
                }
            })
            .catch(() => {});
    });
</script>
