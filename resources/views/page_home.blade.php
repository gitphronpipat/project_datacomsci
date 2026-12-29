{{-- 
    ==============================================================================
    หน้าคลังโครงงานวิทยาการคอมพิวเตอร์ (Landing Page & Public Search Portal)
    ที่ตั้งไฟล์: resources/views/page_home.blade.php
    ==============================================================================
    • ทำงานก่อน: เรียกจาก HomeController@index และส่งผ่าน resources/views/index.blade.php
    • ดีไซน์ซิสเต็ม:
      - อิงตาม component.blade.php (ฟอนต์ Sarabun + Bootstrap 5 + Font Awesome 6)
      - โทนสีมาตรฐานระบบ: สีกรมท่า #0A2540, ขาว, และเทาสะอาด
      - กล่องตัวกรอง: .filter-input-group + .custom-select-smooth
      - กล่องค้นหา: .search-input-group (rounded-3 / 8px)
      - การ์ดโครงงาน: Clean Minimal Card ขอบมน 12px นุ่มนวล
    • รองรับ: PC, iPad, มือถือ ทุกขนาดหน้าจอ (Responsive 100%)
--}}

<style>
    /* ล็อกความสูงขั้นต่ำของ Dropdown ก่อน custom_select.js แปลง DOM เพื่อลดการขยับหน้าจอ (CLS) */
    .filter-input-group,
    .home-sort-wrap {
        min-height: 38px;
    }
    select.custom-select-smooth {
        height: 38px;
        min-height: 38px;
    }

    /* ══════════════ HERO SECTION ══════════════ */
    .hero-search-wrapper {
        background: radial-gradient(circle at 50% 0%, #eff6ff 0%, #f8fafc 70%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        padding: 2.5rem 1rem 2rem 1rem;
        position: relative;
        overflow: hidden;
    }
    .hero-title {
        color: #0A2540;
        font-weight: 700;
        font-size: 2.1rem;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }
    .hero-subtitle {
        color: #64748b;
        font-size: 0.95rem;
        max-width: 600px;
        margin: 0.5rem auto 1.8rem auto;
        line-height: 1.5;
    }

    /* กล่องค้นหาหลักใน Hero */
    .hero-search-box {
        max-width: 680px;
        margin: 0 auto;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.35rem 0.45rem 0.35rem 1rem;
        box-shadow: 0 8px 24px -4px rgba(10, 37, 64, 0.08);
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .hero-search-box:focus-within {
        border-color: #2563eb;
        box-shadow: 0 10px 30px -4px rgba(37, 99, 235, 0.16);
    }
    .hero-search-input {
        border: none;
        outline: none;
        font-size: 0.95rem;
        color: #1e293b;
        width: 100%;
        background: transparent;
        padding: 0.45rem 0;
    }
    .hero-search-input::placeholder {
        color: #94a3b8;
    }

    /* แท็กคำค้นหายอดนิยม */
    .trending-tag {
        display: inline-flex;
        align-items: center;
        font-size: 0.78rem;
        color: #64748b;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .trending-tag:hover {
        color: #2563eb;
        background: #eff6ff;
        border-color: #bfdbfe;
        transform: translateY(-1px);
    }

    /* ══════════════ FILTER BAR ══════════════ */
    .filter-card-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        margin-bottom: 2rem;
    }

    /* ══════════════ PROJECT CARD (Horizontal Showcase Card) ══════════════ */
    .public-project-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    .public-project-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 10px 26px -6px rgba(37, 99, 235, 0.12);
        transform: translateY(-2px);
    }
    .project-card-title {
        color: #2563eb;
        font-weight: 700;
        font-size: 1.15rem;
        line-height: 1.45;
        margin-bottom: 0.2rem;
        transition: color 0.15s ease;
        text-decoration: none;
        display: block;
    }
    .public-project-card:hover .project-card-title {
        color: #1d4ed8;
    }
    .project-card-en {
        color: #94a3b8;
        font-size: 0.875rem;
        line-height: 1.4;
        margin-bottom: 0.25rem;
    }

    /* ป้ายข้อมูล Metadata ในการ์ด */
    .card-meta-row {
        font-size: 0.875rem;
        color: #334155;
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 0.45rem;
    }
    .card-meta-label {
        color: #64748b;
        width: 125px;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .card-meta-value {
        color: #1e293b;
        font-weight: 500;
        word-break: break-word;
    }
    .project-tag-pill {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
        border-radius: 999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.78rem;
        font-weight: 500;
    }
    @media (max-width: 575.98px) {
        .public-project-card {
            padding: 1.15rem;
        }
        .card-meta-row {
            flex-direction: column;
            gap: 2px;
        }
        .card-meta-label {
            width: auto;
        }
    }

    /* สไตล์ Badge ประเภทโครงงาน */
    .badge-type-project {
        background-color: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #dbeafe;
        font-weight: 500;
        font-size: 0.75rem;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
    }
    .badge-type-coop {
        background-color: #ecfdf5;
        color: #047857;
        border: 1px solid #d1fae5;
        font-weight: 500;
        font-size: 0.75rem;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
    }

    /* ปุ่มดาวน์โหลด PDF */
    .btn-download-pdf {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 500;
        padding: 0.35rem 0.8rem;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .btn-download-pdf:hover {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .hero-title {
            font-size: 1.65rem;
        }
        .hero-search-wrapper {
            padding: 2rem 1rem 1.75rem 1rem;
        }
        .hero-search-input {
            font-size: 16px;
        }
        .pagination {
            flex-wrap: wrap;
            justify-content: center;
            gap: 4px;
        }
    }

    @media (max-width: 575.98px) {
        .hero-title {
            font-size: 1.45rem;
        }
        .hero-search-box {
            padding: 0.3rem 0.35rem 0.3rem 0.75rem;
        }
        .hero-search-box button {
            padding-left: 1rem !important;
            padding-right: 1rem !important;
        }
        .home-sort-wrap {
            width: 100%;
        }
        .home-sort-wrap > div {
            flex: 1 1 auto;
            min-width: 0 !important;
        }
    }
</style>

{{-- ══════════════ HERO SEARCH SECTION ══════════════ --}}
<section class="hero-search-wrapper text-center">
    <div class="container" style="max-width: 860px;">
        <h1 class="hero-title mb-2">
            <i class="fas fa-book-reader text-primary me-2"></i>คลังโครงงานวิทยาการคอมพิวเตอร์
        </h1>
        <p class="hero-subtitle">
            สืบค้นผลงานโครงงานและการวิจัยของนักศึกษาสาขาวิชาวิทยาการคอมพิวเตอร์ คณะวิทยาศาสตร์ มหาวิทยาลัยแม่โจ้
        </p>

        <!-- ฟอร์มค้นหา -->
        <form action="{{ url('/') }}" method="GET" id="searchForm" class="my-1">
            <input type="hidden" name="year" value="{{ $yearFilter }}">
            <input type="hidden" name="type" value="{{ $typeFilter }}">
            <input type="hidden" name="advisor" value="{{ $advisorFilter }}">
            <input type="hidden" name="committee" value="{{ $committeeFilter ?? 'all' }}">
            <input type="hidden" name="sort" value="{{ $sortBy }}">

            <div class="hero-search-box">
                <i class="fas fa-search text-muted ps-1"></i>
                <input type="text" 
                       name="q" 
                       value="{{ $search }}" 
                       class="hero-search-input"
                       aria-label="ค้นหาโครงงาน">
                <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-medium shadow-sm flex-shrink-0" style="background-color: #2563eb; border-color: #2563eb;">
                    ค้นหา
                </button>
            </div>
        </form>
    </div>
</section>

{{-- ══════════════ MAIN CONTENT & FILTER BAR ══════════════ --}}
<main class="container py-4 my-2" style="max-width: 1140px;">

    <!-- แถบตัวกรอง (Filter Bar) สไตล์มาตรฐานระบบเรา -->
    <div class="filter-card-bar">
        <form action="{{ url('/') }}" method="GET" id="filterForm">
            <input type="hidden" name="q" value="{{ $search }}">
            <input type="hidden" name="sort" value="{{ $sortBy }}">

            <div class="row g-3 align-items-end">
                <!-- 1. กรองปีที่เผยแพร่ -->
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label text-muted small fw-semibold mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-calendar-alt text-primary me-1"></i> ปีที่เผยแพร่:
                    </label>
                    <div class="filter-input-group w-100">
                        <span class="input-group-text bg-light border-end-0 text-primary">
                            <i class="fas fa-calendar"></i>
                        </span>
                        <select name="year" class="custom-select-smooth w-100" onchange="this.form.submit()">
                            <option value="all" {{ $yearFilter === 'all' ? 'selected' : '' }}>ทุกปีการศึกษา</option>
                            @foreach($years as $yr)
                                <option value="{{ $yr }}" {{ (string)$yearFilter === (string)$yr ? 'selected' : '' }}>ปี พ.ศ. {{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 2. กรองประเภทโครงงาน -->
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label text-muted small fw-semibold mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-layer-group text-success me-1"></i> ประเภทโครงงาน:
                    </label>
                    <div class="filter-input-group w-100">
                        <span class="input-group-text bg-light border-end-0 text-success">
                            <i class="fas fa-th-large"></i>
                        </span>
                        <select name="type" class="custom-select-smooth w-100" onchange="this.form.submit()">
                            <option value="all" {{ $typeFilter === 'all' ? 'selected' : '' }}>ทุกประเภทโครงงาน</option>
                            <option value="project" {{ $typeFilter === 'project' ? 'selected' : '' }}>การเรียนรู้อิสระ</option>
                            <option value="coop" {{ $typeFilter === 'coop' ? 'selected' : '' }}>สหกิจศึกษา</option>
                        </select>
                    </div>
                </div>

                <!-- 3. กรองอาจารย์ที่ปรึกษา (ประธาน) -->
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label text-muted small fw-semibold mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-user-tie text-info me-1"></i> อาจารย์ที่ปรึกษา:
                    </label>
                    <div class="filter-input-group w-100">
                        <span class="input-group-text bg-light border-end-0 text-info">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </span>
                        <select name="advisor" class="custom-select-smooth w-100" onchange="this.form.submit()">
                            <option value="all" {{ $advisorFilter === 'all' ? 'selected' : '' }}>อาจารย์ที่ปรึกษาทั้งหมด</option>
                            @foreach($advisors as $advId => $advName)
                                <option value="{{ $advId }}" {{ (string)$advisorFilter === (string)$advId ? 'selected' : '' }}>{{ $advName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 4. กรองกรรมการ -->
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label text-muted small fw-semibold mb-1" style="font-size: 0.78rem;">
                        <i class="fas fa-users text-secondary me-1"></i> กรรมการ:
                    </label>
                    <div class="filter-input-group w-100">
                        <span class="input-group-text bg-light border-end-0 text-secondary">
                            <i class="fas fa-user-friends"></i>
                        </span>
                        <select name="committee" class="custom-select-smooth w-100" onchange="this.form.submit()">
                            <option value="all" {{ ($committeeFilter ?? 'all') === 'all' ? 'selected' : '' }}>กรรมการทั้งหมด</option>
                            @foreach($advisors as $advId => $advName)
                                <option value="{{ $advId }}" {{ (string)($committeeFilter ?? 'all') === (string)$advId ? 'selected' : '' }}>{{ $advName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 5. ปุ่มล้างตัวกรอง -->
                <div class="col-12 col-lg-auto text-lg-end">
                    <a href="{{ url('/') }}" class="btn btn-light border rounded-3 d-inline-flex align-items-center justify-content-center w-100 px-3 text-muted fw-medium text-nowrap" style="height: 38px; font-size: 0.85rem;" title="ล้างตัวกรองทั้งหมด">
                        <i class="fas fa-redo-alt me-1.5"></i>
                        <span>ล้างตัวกรอง</span>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- แถบสรุปจำนวนผลลัพธ์และการเรียงลำดับ -->
    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-3">
        <h2 class="fw-bold text-dark mb-0 fs-6">
            พบโครงงานทั้งหมด <span class="text-primary fw-bold">{{ number_format($projects->total()) }}</span> รายการ
            @if(!empty($search))
                <span class="text-muted fw-normal" style="font-size: 0.85rem;">(คำค้น: "{{ $search }}")</span>
            @endif
        </h2>

        <!-- ตัวเลือกเรียงลำดับ -->
        <div class="d-flex align-items-center gap-2 home-sort-wrap">
            <span class="text-muted small text-nowrap" style="font-size: 0.8rem;">เรียงตาม:</span>
            <div style="min-width: 175px;">
                <select name="sort" class="custom-select-smooth" onchange="location.href = updateQueryString('sort', this.value)">
                    <option value="latest" {{ $sortBy === 'latest' ? 'selected' : '' }}>ปีการศึกษา (ล่าสุด)</option>
                    <option value="oldest" {{ $sortBy === 'oldest' ? 'selected' : '' }}>ปีการศึกษา (เก่าสุด)</option>
                    <option value="title" {{ $sortBy === 'title' ? 'selected' : '' }}>ชื่อโครงงาน (ก-ฮ)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- ตารางการ์ดโครงงาน (Project Cards Grid) -->
    @if($projects->count() > 0)
        <div class="row g-3 g-md-4">
            @foreach($projects as $proj)
                @php
                    $isCoop = ($proj->type ?? '') === 'coop';
                    $yearVal = $proj->project_year ?? $proj->academic_year ?? '-';
                    $members = $membersByProject[$proj->id] ?? [];
                    $presidentName = $allAdvisorsMap[$proj->advisor_president_id ?? 0] ?? '-';
                    
                    // กรรมการ
                    $committees = [];
                    if (!empty($proj->advisor_committee_1_id) && isset($allAdvisorsMap[$proj->advisor_committee_1_id])) {
                        $committees[] = $allAdvisorsMap[$proj->advisor_committee_1_id];
                    }
                    if (!empty($proj->advisor_committee_2_id) && isset($allAdvisorsMap[$proj->advisor_committee_2_id])) {
                        $committees[] = $allAdvisorsMap[$proj->advisor_committee_2_id];
                    }
                    $committeeStr = !empty($committees) ? implode(', ', $committees) : '-';
                @endphp
                <div class="col-12">
                    <article class="public-project-card">
                        <!-- แถวบน: Badge ประเภทโครงงาน -->
                        <div>
                            <span class="{{ $isCoop ? 'badge-type-coop' : 'badge-type-project' }}">
                                {{ $isCoop ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}
                            </span>
                        </div>

                        <!-- แถวชื่อโครงงาน + ลูกศรขวา -->
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div>
                                <a href="#" class="project-card-title" title="{{ $proj->title_th }}">
                                    {{ $proj->title_th ?: 'ยังไม่มีชื่อโครงงานภาษาไทย' }}
                                </a>
                                <div class="project-card-en" title="{{ $proj->title_en }}">
                                    {{ $proj->title_en ?: '-' }}
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-primary mt-1 flex-shrink-0" style="font-size: 0.9rem;"></i>
                        </div>

                        <!-- รายละเอียด Metadata -->
                        <div class="pt-3 border-top border-light-subtle">
                            <div class="card-meta-row">
                                <span class="card-meta-label"><i class="far fa-calendar-alt text-muted"></i> ปีที่เผยแพร่:</span>
                                <span class="card-meta-value">{{ $yearVal }}</span>
                            </div>

                            @if($isCoop && !empty($proj->company_name))
                                <div class="card-meta-row">
                                    <span class="card-meta-label"><i class="far fa-building text-muted"></i> สถานประกอบการ:</span>
                                    <span class="card-meta-value">{{ $proj->company_name }}</span>
                                </div>
                            @endif

                            <div class="card-meta-row">
                                <span class="card-meta-label"><i class="fas fa-users text-muted"></i> ผู้จัดทำ:</span>
                                <span class="card-meta-value">{{ !empty($members) ? implode(', ', $members) : 'ยังไม่มีสมาชิก' }}</span>
                            </div>

                            <div class="card-meta-row">
                                <span class="card-meta-label"><i class="far fa-user text-muted"></i> ประธาน:</span>
                                <span class="card-meta-value">{{ $presidentName }}</span>
                            </div>

                            @if(!$isCoop)
                                <div class="card-meta-row mb-0">
                                    <span class="card-meta-label"><i class="fas fa-user-friends text-muted"></i> กรรมการ:</span>
                                    <span class="card-meta-value">{{ $committeeStr }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- แถวล่าง: Tag ด้านซ้าย + ปุ่มดาวน์โหลดรูปเล่ม PDF ด้านขวา -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                            <div class="d-flex flex-wrap gap-2">
                                <span class="project-tag-pill">{{ $isCoop ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ' }}</span>
                                <span class="project-tag-pill">ปี {{ $yearVal }}</span>
                            </div>
                            <a href="#" class="btn-download-pdf" onclick="if(typeof window.showNotify==='function'){window.showNotify('info','ดาวน์โหลดเอกสารรูปเล่มโครงงานฉบับสมบูรณ์','ระบบกำลังเตรียมไฟล์รูปเล่ม');}else{alert('ดาวน์โหลดเอกสารรูปเล่มโครงงานฉบับสมบูรณ์');} return false;">
                                <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                                <span>ดาวน์โหลดรูปเล่ม (PDF)</span>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <!-- การแบ่งหน้า (Pagination) -->
        <div class="d-flex justify-content-center mt-5">
            {{ $projects->links('pagination::bootstrap-5') }}
        </div>
    @else
        @php
            $hasActiveFilter = !empty($search)
                || ($yearFilter ?? 'all') !== 'all'
                || ($typeFilter ?? 'all') !== 'all'
                || ($advisorFilter ?? 'all') !== 'all'
                || ($committeeFilter ?? 'all') !== 'all';
        @endphp
        <!-- ไม่พบข้อมูลโครงงาน -->
        <div class="text-center py-5 bg-white rounded-3 border p-4 my-3">
            <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted rounded-circle mb-3" style="width: 64px; height: 64px; font-size: 26px;">
                <i class="fas fa-folder-open"></i>
            </div>
            @if($hasActiveFilter)
                <h3 class="fw-bold text-dark mb-1 fs-5">ไม่พบข้อมูลโครงงานตามเงื่อนไขที่ค้นหา</h3>
                <p class="text-muted small mb-3">ลองเปลี่ยนคำค้นหา หรือกดปุ่ม "ล้างตัวกรอง" เพื่อดูรายการโครงงานทั้งหมด</p>
                <a href="{{ url('/') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                    <i class="fas fa-redo-alt me-1"></i> ล้างตัวกรองทั้งหมด
                </a>
            @else
                <h3 class="fw-bold text-dark mb-1 fs-5">ยังไม่มีโครงงานที่เผยแพร่ในขณะนี้</h3>
                <p class="text-muted small mb-0">โครงงานและสหกิจศึกษาที่ได้รับการเผยแพร่แล้วจะปรากฏในหน้านี้</p>
            @endif
        </div>
    @endif

</main>

{{-- ══════════════ FOOTER ══════════════ --}}
<footer class="bg-white border-top border-slate-200 mt-5 py-5" style="border-top: 1px solid #e2e8f0;">
    <div class="container" style="max-width: 1140px;">
        <div class="row g-4 mb-4">
            <div class="col-12 col-md-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="bg-primary text-white rounded-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #0A2540 !important;">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <span class="fw-bold text-dark fs-6" style="letter-spacing: -0.01em;">CS-DocProject</span>
                </div>
                <p class="text-muted small leading-relaxed mb-0">
                    ระบบฐานข้อมูลโครงงานและจัดทำรูปเล่ม<br>
                    สาขาวิชาวิทยาการคอมพิวเตอร์<br>
                    คณะวิทยาศาสตร์ มหาวิทยาลัยแม่โจ้
                </p>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <h2 class="fw-bold text-dark small text-uppercase mb-2">เว็บไซต์ที่เกี่ยวข้อง</h2>
                <ul class="list-unstyled text-muted small d-flex flex-column gap-2 mb-0">
                    <li><a href="https://csmju.jowave.com" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none hover-primary d-inline-block py-1">สาขาวิชาวิทยาการคอมพิวเตอร์</a></li>
                    <li><a href="https://science.mju.ac.th" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none hover-primary d-inline-block py-1">คณะวิทยาศาสตร์</a></li>
                    <li><a href="https://www.mju.ac.th" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none hover-primary d-inline-block py-1">มหาวิทยาลัยแม่โจ้</a></li>
                </ul>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <h2 class="fw-bold text-dark small text-uppercase mb-2">ที่อยู่</h2>
                <p class="text-muted small mb-0 leading-relaxed">
                    สาขาวิชาวิทยาการคอมพิวเตอร์<br>
                    คณะวิทยาศาสตร์ มหาวิทยาลัยแม่โจ้<br>
                    63 หมู่ 4 ต.หนองหาร อ.สันทราย<br>
                    จ.เชียงใหม่ 50290
                </p>
            </div>

            <div class="col-12 col-md-2">
                <h2 class="fw-bold text-dark small text-uppercase mb-2">ติดต่อเรา</h2>
                <div class="text-muted small d-flex flex-column gap-1">
                    <div><i class="fas fa-envelope text-secondary me-1"></i> cs@mju.ac.th</div>
                    <div><i class="fas fa-phone-alt text-secondary me-1"></i> 053-873820-22</div>
                    <div><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 512 512" fill="#2563eb" class="me-1 align-text-bottom" aria-hidden="true"><path d="M512 256C512 114.6 397.4 0 256 0S0 114.6 0 256C0 376 82.7 476.8 194.2 504.5V334.2H141.4V256h52.8V222.3c0-87.1 39.4-127.5 125-127.5c16.2 0 44.2 3.2 55.7 6.4V172c-6-.6-16.5-1-29.6-1c-42 0-58.2 15.9-58.2 57.2V256h83.6l-14.4 78.2H287V510.1C413.8 494.8 512 386.9 512 256z"/></svg> CS Maejo</div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-top border-light-subtle d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 text-muted small" style="font-size: 0.78rem;">
            <span>สงวนลิขสิทธิ์ &copy; 2569 สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้</span>
            <span class="text-secondary">Project Database and Document Formatting System</span>
        </div>
    </div>
</footer>

<script>
    // สคริปต์ช่วยอัปเดต Query String ใน URL เมื่อสลับตัวเลือก
    function updateQueryString(key, value) {
        const url = new URL(window.location.href);
        url.searchParams.set(key, value);
        url.searchParams.delete('page'); // รีเซ็ตหน้ากลับเป็น 1 เสมอเมื่อเปลี่ยนตัวกรอง
        return url.toString();
    }
</script>
