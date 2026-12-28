<section>
    <div class="container-fluid">
        <!-- ส่วนหัว (Page Heading & Breadcrumb) เหมือนหน้าอื่นในระบบเป๊ะ -->
        <div class="page-heading mb-3 py-2">
            <div class="row align-items-center gy-2">
                <div class="col-12 col-sm-6">
                    <h3 class="m-0">
                        <i class="fas fa-user-plus me-2"></i>เพิ่มข้อมูลโครงงานและนักศึกษา
                    </h3>
                    <p class="text-muted small m-0 mt-1">นำเข้าข้อมูลนักศึกษาและกลุ่มโครงงานจากไฟล์ CSV
                        หรือกรอกเพิ่มรายคน</p>
                </div>
                <div class="col-12 col-sm-6 text-sm-end">
                    <a href="{{ url('/pc-csmju/admin/student') }}"
                        class="btn btn-back-page btn-sm px-3 shadow-sm rounded-pill" id="btnBackPage">
                        <i class="fas fa-arrow-left me-1"></i> ย้อนกลับ
                    </a>
                </div>
            </div>
        </div>

        <div class="page-content">
            <!-- แท็บสลับโหมดการเพิ่มข้อมูล (Step Tabs) -->
            <div class="step-tabs mb-4" id="mainStepTabs">
                <button type="button" class="step-btn active" id="tabModeCsv" onclick="switchAddMode('csv')">
                    <i class="fas fa-file-csv me-2 text-success"></i>1. นำเข้าจากไฟล์ CSV (ทั้งกลุ่มโครงงาน)
                </button>
                <span class="tab-divider">|</span>
                <button type="button" class="step-btn" id="tabModeManual" onclick="switchAddMode('manual')">
                    <i class="fas fa-user-plus me-2 text-primary"></i>2. เพิ่มนักศึกษาใหม่เข้าโครงงาน
                </button>
                <span class="tab-divider">|</span>
                <button type="button" class="step-btn" id="tabModeExistingStudent" onclick="switchAddMode('existing_student')">
                    <i class="fas fa-folder-plus me-2 text-info"></i>3. เพิ่มกลุ่มโครงงานและดึงนักศึกษาเข้ากลุ่ม
                </button>
            </div>

            <!-- =========================================================
                 โหมดที่ 1: นำเข้าจากไฟล์ CSV (พร้อมระบบ Step และ Live Preview ทันที)
                 ========================================================= -->
            <div id="modeCsvContainer">

                <!-- -----------------------------------------------------
                     Step 1: กล่องอัปโหลด / ลากไฟล์ CSV มาวาง (Upload Area)
                     ----------------------------------------------------- -->
                <div id="stepUploadBox" class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4"
                    style="border: 1px solid #e2e8f0 !important;">
                    <div class="card-body p-3 p-md-5">
                        <div class="row justify-content-center">
                            <div class="col-12 col-lg-10">

                                <!-- คำแนะนำโครงสร้างไฟล์ (Info Box แยกสไตล์เฉพาะ ไม่ผูกกับคลาสกลาง) -->
                                <div class="card rounded-3 border-0" style="background-color: #f0f7ff; border: 1px solid #dbeafe !important;">
                                    <div class="card-body p-3 p-md-4 small" style="color: #374151; font-size: 13.5px; line-height: 1.6;">
                                        <div class="fw-bold mb-2" style="color: #64748b; font-size: 14px;">
                                            <i class="fas fa-info-circle me-1" style="color: #2563eb;"></i>รูปแบบและข้อกำหนดของไฟล์ CSV:
                                        </div>
                                        <ul class="mb-0 ps-3" style="color: #374151;">
                                            <li>รองรับทั้ง <strong style="color: #0f172a;">การเรียนรู้อิสระ</strong> และ <strong style="color: #0f172a;">สหกิจศึกษา</strong> รวมกันได้ในไฟล์เดียว</li>
                                            <li>หัวตารางจะถูกตรวจจับอัตโนมัติ: ลำดับ, รหัสนักศึกษา, ชื่อ-สกุล, ชื่อโครงงาน, ประธาน, กรรมการ</li>
                                            <li><strong style="color: #0f172a;">นักศึกษาที่ยังไม่มีกลุ่มโครงงาน</strong> ระบบจะแยกออกมาให้อัตโนมัติ เพื่อไม่ให้ไปปนกับกลุ่มอื่น</li>
                                            <li><strong style="color: #0f172a;">อาจารย์ที่ปรึกษา</strong> ระบบจะค้นหาและจับคู่ ID อาจารย์ในระบบให้โดยอัตโนมัติ</li>
                                        </ul>
                                    </div>
                                </div>

                                <h5 class="fw-semibold border-bottom pb-2 mb-4 mt-4" style="color: #64748b;">
                                    <i class="fas fa-cloud-arrow-up me-2"></i>เลือกหรือลากไฟล์ CSV
                                    เพื่อตรวจสอบข้อมูลก่อนบันทึก
                                </h5>

                                <!-- กล่องลากวางและเลือกไฟล์ CSV (ปรับขนาดให้กะทัดรัด สบายตา สมส่วนกับทุกอุปกรณ์) -->
                                <div id="csvDropzoneBox"
                                    class="text-center py-3 px-3 py-md-4 px-md-4 border border-2 border-dashed rounded-4 bg-light mb-4"
                                    style="border-color: #3b82f6 !important; cursor: pointer; transition: all 0.3s ease; max-width: 620px; margin-left: auto; margin-right: auto;">
                                    <input type="file" id="csvFileInput" class="d-none"
                                        accept=".csv,text/csv,text/plain">

                                    <div class="my-2" id="dropzonePrompt">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                                        <div class="fw-bold text-dark fs-6 mb-1">ลากไฟล์ CSV มาวางที่นี่</div>
                                        <p class="text-muted small mb-2" style="font-size: 0.85rem;">
                                            รองรับไฟล์ <code>.csv</code> จาก Excel (ตรวจจับภาษาไทยและปีการศึกษาให้อัตโนมัติ)<br>
                                            หรือกดปุ่มด้านล่างเพื่อเลือกไฟล์จากคอมพิวเตอร์
                                        </p>
                                        <label for="csvFileInput" class="btn btn-primary btn-sm px-3 py-1.5 shadow-sm mb-0 rounded-pill"
                                            id="btnSelectCsvFile" style="cursor: pointer;">
                                            <i class="fas fa-folder-open me-1"></i> เลือกไฟล์ CSV จากเครื่อง
                                        </label>
                                    </div>

                                    <!-- ส่วนแสดงข้อมูลเมื่อเลือกไฟล์แล้ว -->
                                    <div id="fileSelectedBadge" class="my-2 d-none">
                                        <div
                                            class="alert alert-success d-inline-flex align-items-center gap-3 py-2 px-3 shadow-sm mb-2 rounded-3 text-start">
                                            <i class="fas fa-file-csv fa-2x text-success"></i>
                                            <div>
                                                <div class="fw-bold fs-6 text-dark" id="fileNameText">ชื่อไฟล์.csv</div>
                                                <small class="text-muted" id="fileSizeText">0 KB</small>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="csvFileInput"
                                                class="btn btn-outline-secondary btn-sm px-3 py-1 shadow-sm rounded-pill mb-0"
                                                id="btnChangeCsvFile" style="cursor: pointer;">
                                                <i class="fas fa-sync-alt me-1"></i> เปลี่ยนไฟล์อื่น
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ส่วนปุ่มกด (Card Footer) เหมือนหน้าอื่น -->
                    <div class="card-footer bg-light px-4 py-3 border-0 d-flex flex-wrap justify-content-end gap-2">
                        <button type="button" class="btn btn-primary px-4 shadow-sm" id="btnParseCsv" disabled>
                            <i class="fas fa-search me-1"></i> ตรวจสอบและดูตัวอย่างข้อมูล
                        </button>
                    </div>
                </div>

                <!-- -----------------------------------------------------
                     Step 2: กล่อง Live Preview ข้อมูลทั้งหมด (ซ่อนไว้ก่อน)
                     ----------------------------------------------------- -->
                <div id="stepPreviewBox" class="d-none">

                    <!-- สรุปตัวเลขสถิติภาพรวม (Summary Stats Cards) สไตล์ Minimal คลีนสากล -->
                    <div class="row g-3 mb-4">
                        <!-- 1. จำนวนนักศึกษาทั้งหมด -->
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card stat-card-clean h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="stat-card-title">จำนวนนักศึกษาทั้งหมด</span>
                                        <div class="stat-icon-box stat-icon-blue">
                                            <i class="fas fa-users"></i>
                                        </div>
                                    </div>
                                    <div class="stat-metric-value" id="statTotalStudents">0 <span class="fs-6 fw-normal stat-card-unit">คน</span></div>
                                    <div class="stat-metric-subtext" id="statStudentsDetail">มีกลุ่ม 0 / ไม่มีกลุ่ม 0</div>
                                    <div class="stat-badge-grid" id="statStudentBatches">
                                        <!-- สถิตินับแยกตามรหัส 2 ตัวหน้า (เช่น รหัส 66, 65) จะแสดงที่นี่ -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. กลุ่มโครงงานทั้งหมด -->
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card stat-card-clean h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="stat-card-title">กลุ่มโครงงานทั้งหมด</span>
                                        <div class="stat-icon-box stat-icon-emerald">
                                            <i class="fas fa-project-diagram"></i>
                                        </div>
                                    </div>
                                    <div class="stat-metric-value" id="statTotalProjects">0 <span class="fs-6 fw-normal stat-card-unit">กลุ่ม</span></div>
                                    <div class="stat-metric-subtext" id="statProjectsDetail">การเรียนรู้อิสระ 0 / สหกิจศึกษา 0</div>
                                    <div class="stat-footer-bar d-block" id="statProjectBatches">
                                        <!-- สถิตินับแยกตามรหัส 2 ตัวหน้าของโครงงานและสหกิจจะแสดงที่นี่ -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. ยังไม่มีกลุ่มโครงงาน -->
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card stat-card-clean h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="stat-card-title">ยังไม่มีกลุ่มโครงงาน</span>
                                        <div class="stat-icon-box stat-icon-amber">
                                            <i class="fas fa-user-clock"></i>
                                        </div>
                                    </div>
                                    <div class="stat-metric-value" id="statNoProjectStudents">0 <span class="fs-6 fw-normal stat-card-unit">คน</span></div>
                                    <div class="stat-metric-subtext">จะไม่ถูกนำเข้า (ไม่มีกลุ่มโครงงาน)</div>
                                    <div class="stat-badge-grid" id="statNoProjectBatches">
                                        <!-- สถิตินับแยกตามรหัส 2 ตัวหน้าของคนที่ยังไม่มีโครงงานจะแสดงที่นี่ -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. ปีที่ทำโครงงาน / ตรวจสอบประวัติตกค้าง -->
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card stat-card-clean h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="stat-card-title">ปีที่ทำโครงงาน</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-0.5 rounded-pill d-none" id="badgeDuplicateHistoryCount" style="font-size: 0.72rem;">
                                                <i class="fas fa-history me-1"></i>เคยทำ 0 คน
                                            </span>
                                            <div class="stat-icon-box stat-icon-sky">
                                                <i class="fas fa-calendar-alt"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="stat-metric-value" id="previewProjectYearDisplay">-</div>
                                    <div class="stat-metric-subtext">ปีการศึกษาที่ตรวจพบจากไฟล์</div>
                                    <input type="hidden" id="previewProjectYearInput">
                                    <div class="stat-footer-bar d-block" id="statDuplicateHistoryContainer">
                                        <!-- รายการนักศึกษาที่เคยทำโครงงานปีก่อนหน้าจะแสดงที่นี่ -->
                                        <span class="text-muted small"><i class="fas fa-check-circle text-success me-1"></i>ไม่พบประวัติตกค้างปีก่อนหน้า</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        .preview-tab-btn {
                            position: relative;
                            border: none;
                            background: transparent;
                            color: #64748b;
                            font-size: 15px;
                            font-weight: 500;
                            padding: 0.5rem 0.85rem 0.75rem 0.85rem;
                            cursor: pointer;
                            transition: all 0.2s ease;
                            border-bottom: 3px solid transparent;
                            margin-bottom: -1.5px;
                            display: inline-flex;
                            align-items: center;
                            white-space: nowrap;
                            text-decoration: none;
                        }

                        .preview-tab-btn:hover {
                            color: #1e293b;
                        }

                        .preview-tab-btn.active {
                            color: #1a56db !important;
                            font-weight: 600 !important;
                            border-bottom: 3px solid #1a56db !important;
                            background: transparent !important;
                            box-shadow: none !important;
                        }

                        /* ==============================================================
                           ปรับแต่งขนาดฟอนต์และระยะห่างของตาราง Live Preview
                           ให้เท่ากับตารางในหน้าข้อมูลโครงงาน (รูปที่ 2: 13px, font-weight: 600)
                           ============================================================== */
                        #stepPreviewBox table tbody td,
                        #stepPreviewBox table thead th {
                            padding: 10px 12px !important;
                            vertical-align: middle !important;
                            font-family: inherit !important;
                            color: #505050 !important;
                            font-size: 13px !important;
                            font-weight: 600 !important;
                            line-height: 1.45;
                        }

                        #stepPreviewBox table thead th {
                            white-space: nowrap;
                        }

                        #stepPreviewBox table .project-title-th {
                            font-size: 13px !important;
                            font-weight: 600 !important;
                            color: #212529 !important;
                            line-height: 1.4 !important;
                            word-break: break-word !important;
                        }

                        #stepPreviewBox table .project-title-en {
                            font-size: 12.8px !important;
                            font-weight: 600 !important;
                            color: #64748b !important;
                            line-height: 1.35 !important;
                            word-break: break-word !important;
                            font-style: normal !important;
                            margin-top: 4px;
                        }

                        #stepPreviewBox table tbody td .badge {
                            font-size: 0.75rem !important;
                            font-weight: 500;
                        }

                        #stepPreviewBox table tbody td .btn-sm {
                            padding: 0.25rem 0.5rem;
                            font-size: 12px;
                        }

                        /* ไฮไลต์แถวที่พบข้อมูลผิดปกติ (สีแดงพาสเทลอ่อนๆ สบายตา) */
                        tr.row-anomaly > td {
                            background-color: #fff1f2 !important;
                        }
                        tr.row-anomaly:hover > td {
                            background-color: #ffe4e6 !important;
                        }

                        /* ==============================================================
                           บล็อก: ปุ่มเลือกประเภทรายวิชา (Segmented Pill Buttons)
                           • Inactive: พื้นหลังขาว กรอบสีชัดเจน ตัวหนังสือ/ไอคอนมีสี (เหมือนปุ่มสหกิจ)
                           • Active: พื้นหลังทึบเด่นชัด ตัวหนังสือ/ไอคอนสีขาวบริสุทธิ์ (เหมือนปุ่มโครงงาน)
                           • สองปุ่มกว้าง 50% เท่ากันเป๊ะ มนรอบตัว 8px รองรับทุกหน้าจอ (มือถือ, ไอแพด, คอม)
                           ============================================================== */
                        .btn-subject-type-project {
                            flex: 1 1 50%;
                            border: 1.5px solid #3b82f6 !important;
                            background-color: #ffffff !important;
                            color: #1d4ed8 !important;
                            border-radius: 8px !important;
                            font-weight: 500;
                            transition: all 0.2s ease;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            cursor: pointer;
                        }
                        .btn-check:checked + .btn-subject-type-project {
                            background-color: #2563eb !important;
                            border-color: #2563eb !important;
                            color: #ffffff !important;
                            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.25);
                        }
                        .btn-subject-type-coop {
                            flex: 1 1 50%;
                            border: 1.5px solid #10b981 !important;
                            background-color: #ffffff !important;
                            color: #047857 !important;
                            border-radius: 8px !important;
                            font-weight: 500;
                            transition: all 0.2s ease;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            cursor: pointer;
                        }
                        .btn-check:checked + .btn-subject-type-coop {
                            background-color: #059669 !important;
                            border-color: #059669 !important;
                            color: #ffffff !important;
                            box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.25);
                        }

                        #stepPreviewBox .step-tabs {
                            max-width: 100%;
                            overflow-x: auto;
                            -webkit-overflow-scrolling: touch;
                        }

                        @media (max-width: 991.98px) {
                            .preview-search-bar {
                                width: 100%;
                                justify-content: stretch !important;
                            }
                            .preview-search-wrapper {
                                width: auto !important;
                                flex: 1 1 200px;
                            }
                        }
                    </style>

                    <!-- แถบสลับดูข้อมูล Live Preview แต่ละส่วน (Step Tabs) พร้อมช่องค้นหาทางขวา -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3 border-bottom pb-2">
                        <div class="step-tabs border-0 mb-0 p-0" style="margin-bottom: -10px !important;">
                            <button type="button" class="preview-tab-btn active" id="btnPreviewTabProjects498"
                                onclick="switchPreviewSubTab('projects498')">
                                <i class="fas fa-project-diagram me-2 text-primary"></i>การเรียนรู้อิสระ (<span
                                    id="tabCountProjects498">0</span>)
                            </button>
                            <span class="tab-divider">|</span>
                            <button type="button" class="preview-tab-btn" id="btnPreviewTabProjectsCoop"
                                onclick="switchPreviewSubTab('projectsCoop')">
                                <i class="fas fa-building me-2 text-success"></i>สหกิจศึกษา (<span
                                    id="tabCountProjectsCoop">0</span>)
                            </button>
                            <span class="tab-divider">|</span>
                            <button type="button" class="preview-tab-btn" id="btnPreviewTabStudents"
                                onclick="switchPreviewSubTab('students')">
                                <i class="fas fa-user-graduate me-2 text-info"></i>บัญชีนักศึกษา (<span
                                    id="tabCountStudents">0</span>)
                            </button>
                            <span class="tab-divider">|</span>
                            <button type="button" class="preview-tab-btn" id="btnPreviewTabNoProject"
                                onclick="switchPreviewSubTab('noProject')">
                                <i class="fas fa-user-clock me-2 text-secondary"></i>ยังไม่มีกลุ่มโครงงาน (<span
                                    id="tabCountNoProject">0</span>)
                            </button>
                            <span class="tab-divider">|</span>
                            <button type="button" class="preview-tab-btn" id="btnPreviewTabAnomalies"
                                onclick="switchPreviewSubTab('anomalies')">
                                <i class="fas fa-exclamation-triangle me-2 text-warning"></i>ข้อมูลผิดปกติ (บันทึกได้) (<span
                                    id="tabCountAnomalies">0</span>)
                            </button>
                            <span class="tab-divider">|</span>
                            <button type="button" class="preview-tab-btn" id="btnPreviewTabCriticalErrors"
                                onclick="switchPreviewSubTab('criticalErrors')">
                                <i class="fas fa-ban me-2 text-danger"></i>ข้อมูลสูญหาย / ห้ามนำเข้า (<span
                                    id="tabCountCriticalErrors">0</span>)
                            </button>
                        </div>

                        <!-- ช่องค้นหาข้อมูลแบบ Real-time พร้อม Checkbox ไฮไลต์คำค้นหา -->
                        <div class="d-flex align-items-center gap-2 ms-auto flex-wrap justify-content-end preview-search-bar">
                            <div class="preview-search-wrapper position-relative" style="width: 250px;">
                                <i class="fas fa-search position-absolute top-50 translate-middle-y text-muted" style="left: 14px; font-size: 13px;"></i>
                                <input type="text" id="inputPreviewSearch" class="form-control form-control-sm ps-5 pe-4 rounded-3 shadow-none"
                                       placeholder="ค้นหาในตารางนี้..." style="height: 38px; font-size: 13.5px; border-color: #cbd5e1; background-color: #ffffff;">
                                <button type="button" id="btnClearPreviewSearch" class="btn btn-link position-absolute top-50 translate-middle-y end-0 text-muted p-0 pe-3 d-none"
                                        style="border: none; text-decoration: none;" title="ล้างคำค้นหา">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </div>

                            <!-- Checkbox เปิด/ปิดไฮไลต์: ข้อความ "ไฮไลต์" อยู่หน้า กล่องเช็คอยู่หลัง (ค่าเริ่มต้นไม่ติ๊ก) -->
                            <label for="checkHighlightSearch" class="d-flex align-items-center gap-2 user-select-none bg-white border px-2 rounded-3 shadow-sm mb-0 text-nowrap"
                                 style="border-color: #cbd5e1 !important; height: 38px; cursor: pointer;" title="เปิด/ปิดการไฮไลต์คำที่ค้นหาในตาราง">
                                <span class="small text-secondary fw-medium" style="font-size: 12px;">ไฮไลต์คำค้นหา</span>
                                <input class="form-check-input mt-0" type="checkbox" id="checkHighlightSearch" style="cursor: pointer; width: 1.15em; height: 1.15em;">
                            </label>
                        </div>
                    </div>

                    <!-- กล่อง Card แสดงตารางข้อมูลพรีวิว สไตล์เดียวกับหน้าอื่น -->
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4"
                        style="border: 1px solid #e2e8f0 !important;">
                        <div class="card-body px-3 px-md-4 py-4">

                            <!-- แท็บย่อย 1: ตารางกลุ่มโครงงาน (498) -->
                            <div id="subTabPaneProjects498">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewProjects498">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="9%">ประเภท</th>
                                                <th scope="col" width="28%">ชื่อโครงงาน</th>
                                                <th scope="col" width="22%">สมาชิกในกลุ่ม (นักศึกษา)</th>
                                                <th scope="col" width="20%">อาจารย์ที่ปรึกษา</th>
                                                <th scope="col" class="text-center" width="8%">หมายเหตุ</th>
                                                <th scope="col" class="text-center" width="9%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewProjects498">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- แท็บย่อย 2: ตารางกลุ่มสหกิจศึกษา (497) -->
                            <div id="subTabPaneProjectsCoop" class="d-none">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewProjectsCoop">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="9%">ประเภท</th>
                                                <th scope="col" width="22%">ชื่อโครงงาน / หัวข้องานสหกิจศึกษา</th>
                                                <th scope="col" width="19%">สมาชิกในกลุ่ม (นักศึกษา)</th>
                                                <th scope="col" width="16%">อาจารย์ที่ปรึกษา</th>
                                                <th scope="col" class="text-center" width="10%">สถานที่ฝึก /
                                                    บริษัท</th>
                                                <th scope="col" class="text-center" width="8%">หมายเหตุ</th>
                                                <th scope="col" class="text-center" width="12%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewProjectsCoop">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- แท็บย่อย 2: ตารางบัญชีนักศึกษาทั้งหมด -->
                            <div id="subTabPaneStudents" class="d-none">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewStudents">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="14%">รหัสนักศึกษา</th>
                                                <th scope="col" class="text-center" width="8%">ชื่อเล่น</th>
                                                <th scope="col" width="22%">ชื่อ-นามสกุล</th>
                                                <th scope="col" class="text-center" width="9%">วิชา</th>
                                                <th scope="col" class="text-center" width="13%">สถานะนักศึกษา</th>
                                                <th scope="col" class="text-center" width="8%">สถานะในระบบ</th>
                                                <th scope="col" class="text-center" width="12%">หมายเหตุ</th>
                                                <th scope="col" class="text-center" width="10%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewStudents">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- แท็บย่อย 3: ตารางนักศึกษาที่ยังไม่มีโครงงาน -->
                            <div id="subTabPaneNoProject" class="d-none">
                                <div class="alert alert-warning border-0 d-flex align-items-center gap-3 mb-3">
                                    <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                    <div>
                                        <div class="fw-bold text-dark">นักศึกษากลุ่มนี้จะไม่ถูกสร้างบัญชีหรือบันทึกลงสู่ระบบ</div>
                                        <div class="small text-secondary">เนื่องจากยังไม่มีการระบุกลุ่มโครงงานในไฟล์นำเข้า ระบบจึงแสดงรายชื่อไว้เพื่อแจ้งเตือนให้ทราบเท่านั้น (จะไม่ถูกบันทึกลงฐานข้อมูล) หากต้องการนำเข้าข้อมูลนักศึกษาเหล่านี้ กรุณาระบุกลุ่มโครงงานในไฟล์นำเข้าให้ครบถ้วนก่อน หรือเพิ่มรายบุคคลภายหลัง</div>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewNoProject">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="5%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="14%">รหัสนักศึกษา
                                                </th>
                                                <th scope="col" class="text-center" width="7%">ชื่อเล่น</th>
                                                <th scope="col">ชื่อ-นามสกุล</th>
                                                <th scope="col" class="text-center" width="10%">วิชา</th>
                                                <th scope="col" class="text-center" width="14%">สถานะที่กำหนด
                                                </th>
                                                <th scope="col" class="text-center" width="12%">หมายเหตุ</th>
                                                <th scope="col" class="text-center" width="12%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewNoProject">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- แท็บย่อย 5: ตารางรายการที่พบข้อมูลผิดปกติ (บันทึกได้) -->
                            <div id="subTabPaneAnomalies" class="d-none">
                                <div class="alert alert-warning border-0 d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 rounded-3 py-2.5 px-3"
                                    style="background-color: #fef3c7; color: #92400e;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                        <div>
                                            <div class="fw-bold fs-6">พบข้อมูลผิดปกติหรือยังไม่สมบูรณ์ (ยังสามารถบันทึกได้)</div>
                                            <div class="small" style="color: #78350f;">รวบรวมรายการที่ควรตรวจสอบ เช่น รหัสไม่ใช่สาขา 04101, ไม่พบชื่ออาจารย์ในระบบ, สหกิจศึกษาไม่ระบุบริษัท หรืออีเมลไม่ถูกต้อง สามารถกดแก้ไขก่อนบันทึก หรือยืนยันบันทึกแล้วไปปรับปรุงภายหลังได้</div>
                                        </div>
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1.5 fs-6" id="badgeTotalAnomalies">0 รายการ</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewAnomalies">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="12%">ประเภท</th>
                                                <th scope="col" width="28%">ชื่อรายการ (นักศึกษา / โครงงาน)</th>
                                                <th scope="col" width="44%">ปัญหา / ข้อผิดปกติที่ตรวจพบ</th>
                                                <th scope="col" class="text-center" width="12%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewAnomalies">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- แท็บย่อย 6: ตารางข้อมูลสูญหาย / ผิดพลาดร้ายแรง (ห้ามนำเข้า) -->
                            <div id="subTabPaneCriticalErrors" class="d-none">
                                <div class="alert alert-danger border-0 d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 rounded-3 py-2.5 px-3"
                                    style="background-color: #fee2e2; color: #991b1b;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-ban fa-2x text-danger"></i>
                                        <div>
                                            <div class="fw-bold fs-6">พบข้อมูลสูญหายหรือผิดพลาดร้ายแรง — ไม่สามารถอัปโหลด/บันทึกข้อมูลได้</div>
                                            <div class="small" style="color: #7f1d1d;">เช่น รหัสนักศึกษาว่าง/ไม่ครบ 10 หลัก, ชื่อ-นามสกุลนักศึกษาหาย, รหัสซ้ำกันในไฟล์, ไม่มีชื่อโครงงาน, ปีการศึกษาผิดรูปแบบ หรือกลุ่มไม่มีสมาชิก — กรุณาแก้ไขข้อมูลให้ถูกต้องก่อนบันทึก</div>
                                        </div>
                                    </div>
                                    <span class="badge bg-danger text-white rounded-pill px-3 py-1.5 fs-6" id="badgeTotalCriticalErrors">0 รายการ</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover align-middle w-100"
                                        id="tablePreviewCriticalErrors">
                                        <thead class="table-light text-nowrap">
                                            <tr>
                                                <th scope="col" class="text-center" width="4%">ลำดับ</th>
                                                <th scope="col" class="text-center" width="12%">ประเภท</th>
                                                <th scope="col" width="28%">ชื่อรายการ (นักศึกษา / โครงงาน)</th>
                                                <th scope="col" width="44%">ข้อผิดพลาดร้ายแรงที่ตรวจพบ</th>
                                                <th scope="col" class="text-center" width="12%">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyPreviewCriticalErrors">
                                            <!-- เติมข้อมูลด้วย JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>

                        <!-- แถบปุ่มกดยืนยันบันทึกข้อมูล (Card Footer) สไตล์มาตรฐานหน้าอื่น -->
                        <div
                            class="card-footer bg-light px-4 py-3 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <button type="button" class="btn btn-secondary px-3 shadow-sm"
                                onclick="backToUploadStep()">
                                <i class="fas fa-arrow-left me-1"></i> เลือกไฟล์ใหม่
                            </button>
                            <button type="button" class="btn btn-success px-4 shadow-sm" id="btnConfirmSave">
                                <i class="fas fa-save me-1"></i> บันทึกข้อมูลลงระบบ
                            </button>
                        </div>
                    </div>


                </div>

            </div>

            <!-- =========================================================
                 โหมดที่ 2: กรอกเพิ่มรายคนด้วยตนเอง (Manual Single Add Form)
                 เหมือนหน้า page_teacherandofficer_add.blade.php ทุกประการ
                 ========================================================= -->
            <div id="modeManualContainer" class="d-none">
                <form action="{{ url('pc-csmju/admin/student/create') }}" method="POST"
                    enctype="multipart/form-data" id="studentManualForm">
                    @csrf
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4"
                        style="border: 1px solid #e2e8f0 !important;">
                        <div class="card-body p-3 p-md-5">

                            <div class="row g-4">
                                <!-- คอลัมน์ซ้าย: รูปโปรไฟล์ (Avatar Upload & Preview) เหมือนหน้าเพิ่มอาจารย์ -->
                                <div class="col-12 col-lg-3 text-center border-end-lg pe-lg-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold d-block">รูปโปรไฟล์ <br><sup> (ไม่บังคับ)
                                            </sup></label>

                                        <div class="position-relative d-inline-block">
                                            <div class="rounded-circle overflow-hidden bg-light border border-2 border-secondary-subtle d-flex align-items-center justify-content-center mx-auto shadow-sm"
                                                style="width: 140px; height: 140px; cursor: pointer;"
                                                id="avatarContainer" title="คลิกเพื่อเลือกรูปภาพ">
                                                <i class="fas fa-user-graduate fa-4x text-secondary"
                                                    id="avatarPlaceholder"></i>
                                                <img id="imagePreview" src="#" alt="Preview"
                                                    class="w-100 h-100 rounded-circle"
                                                    style="object-fit: cover; display: none;">
                                            </div>
                                            <button type="button" id="btnTriggerUpload"
                                                class="btn btn-sm btn-primary rounded-circle position-absolute bottom-0 end-0 p-2 shadow"
                                                style="width: 38px; height: 38px; cursor: pointer;"
                                                title="เลือกรูปภาพ">
                                                <i class="fas fa-camera"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <input type="file" id="profile_picture" name="profile_picture"
                                        class="form-control form-control-sm d-none image-crop" accept="image/*">
                                    <div class="form-text small text-muted">
                                        เลือกรูปภาพ<br>ระบบจะตัดรูปเป็น 1:1
                                    </div>
                                </div>

                                <!-- คอลัมน์ขวา: รายละเอียดข้อมูลต่างๆ -->
                                <div class="col-12 col-lg-9 ps-lg-4">

                                    <!-- หมวดที่ 1: ข้อมูลทั่วไป -->
                                    <div class="mb-4">
                                        <h5 class="fw-semibold border-bottom pb-2 mb-3" style="color: #64748b;">
                                            <i class="fas fa-id-card me-2"></i>ข้อมูลส่วนตัวและการศึกษา
                                        </h5>
                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <label for="student_id" class="form-label fw-medium">รหัสนักศึกษา
                                                    <span class="text-danger">*</span></label>
                                                <input type="text" id="student_id" name="student_id"
                                                    class="form-control" placeholder="เช่น 6604101306" maxlength="15"
                                                    value="{{ old('student_id') }}" required>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_student_id">15/15</div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label for="name" class="form-label fw-medium">ชื่อ-นามสกุล <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" id="name" name="name"
                                                    class="form-control" placeholder="เช่น นายสมชาย ใจดี"
                                                    maxlength="50" value="{{ old('name') }}" required>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="form-text small text-muted"></div>
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_name">50/50</div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label for="nickname" class="form-label fw-medium">ชื่อเล่น</label>
                                                <input type="text" id="nickname" name="nickname"
                                                    class="form-control" placeholder="เช่น กาย, บอส, แนน"
                                                    maxlength="30" value="{{ old('nickname') }}">
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="form-text small text-muted"></div>
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_nickname">30/30</div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label for="email" class="form-label fw-medium">อีเมล</label>
                                                <input type="email" id="email" name="email"
                                                    class="form-control" placeholder="เช่น somchai@mju.ac.th"
                                                    maxlength="50" value="{{ old('email') }}">
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="form-text small text-muted"></div>
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_email">50/50</div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label for="phone"
                                                    class="form-label fw-medium">เบอร์โทรศัพท์ (10 หลัก)</label>
                                                <input type="tel" id="phone" name="phone"
                                                    class="form-control" placeholder="เช่น 0812345678"
                                                    maxlength="10" inputmode="numeric"
                                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)"
                                                    value="{{ old('phone') }}">
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="form-text small text-muted"></div>
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_phone">10/10</div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label for="status_student" class="form-label fw-medium">สถานะนักศึกษา
                                                    <span class="text-danger">*</span></label>
                                                <select name="status_student" id="status_student"
                                                    class="custom-select-smooth" required>
                                                    <option value="doing"
                                                        {{ old('status_student', 'doing') == 'doing' ? 'selected' : '' }}>
                                                        กำลังทำโครงงาน (doing)</option>
                                                    <option value="passed"
                                                        {{ old('status_student') == 'passed' ? 'selected' : '' }}>
                                                        ผ่านโครงงานแล้ว (passed)</option>
                                                    <option value="missing"
                                                        {{ old('status_student') == 'missing' ? 'selected' : '' }}>
                                                        ขาดการติดต่อ/พ้นสภาพ (missing)</option>
                                                    <option value="no_project"
                                                        {{ old('status_student') == 'no_project' ? 'selected' : '' }}>
                                                        ยังไม่มีโครงงาน (no_project)</option>
                                                    <option value="cancelled" disabled>
                                                        ยกเลิกโครงงาน (cancelled — เปลี่ยนอัตโนมัติตามสถานะโครงงาน)</option>
                                                </select>
                                            </div>

                                            <div class="col-12">
                                                <label for="remark" class="form-label fw-medium">หมายเหตุ</label>
                                                <textarea id="remark" name="remark" class="form-control" rows="2"
                                                    placeholder="ระบุหมายเหตุเพิ่มเติมของนักศึกษา (ถ้ามี)" maxlength="255">{{ old('remark') }}</textarea>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="form-text small text-muted"></div>
                                                    <div class="form-text small text-muted ms-auto text-end"
                                                        id="counter_remark">255/255</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- หมวดที่ 2: ข้อมูลกลุ่มและโครงงาน (Project & Group Association) -->
                                    <div class="mb-4" id="sectionProjectGroup">
                                        <h5 class="fw-semibold border-bottom pb-2 mb-3" style="color: #64748b;">
                                            <i class="fas fa-project-diagram me-2"></i>ข้อมูลกลุ่มและโครงงาน
                                        </h5>

                                        <!-- ตัวเลือกรูปแบบการจัดกลุ่ม (2 Interactive Mode Cards) -->
                                        <div class="row g-2 mb-3">
                                            <div class="col-12 col-md-6">
                                                <div class="card h-100 border p-3 rounded-3 project-mode-card {{ old('project_mode', 'join_existing') == 'join_existing' ? 'active-mode' : '' }}" id="cardModeJoin" style="cursor: pointer; border-color: {{ old('project_mode', 'join_existing') == 'join_existing' ? '#3b82f6 !important; background-color: #eff6ff;' : '#cbd5e1;' }} transition: all 0.2s ease;">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="project_mode" id="modeJoin" value="join_existing" {{ old('project_mode', 'join_existing') == 'join_existing' ? 'checked' : '' }} style="cursor: pointer;">
                                                        <label class="form-check-label fw-bold text-dark d-block" for="modeJoin" style="cursor: pointer;">
                                                            <i class="fas fa-users text-primary me-1"></i> เพิ่มเข้ากลุ่มเดิมในระบบ
                                                        </label>
                                                        <small class="text-muted d-block mt-1">เลือกปีและดึงเข้ากลุ่มโครงงานที่มีอยู่แล้ว</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <div class="card h-100 border p-3 rounded-3 project-mode-card {{ old('project_mode') == 'create_new' ? 'active-mode' : '' }}" id="cardModeCreate" style="cursor: pointer; border-color: {{ old('project_mode') == 'create_new' ? '#3b82f6 !important; background-color: #eff6ff;' : '#cbd5e1;' }} transition: all 0.2s ease;">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="project_mode" id="modeCreate" value="create_new" {{ old('project_mode') == 'create_new' ? 'checked' : '' }} style="cursor: pointer;">
                                                        <label class="form-check-label fw-bold text-dark d-block" for="modeCreate" style="cursor: pointer;">
                                                            <i class="fas fa-plus-circle text-success me-1"></i> สร้างกลุ่มโครงงานใหม่
                                                        </label>
                                                        <small class="text-muted d-block mt-1">เปิดกลุ่มใหม่และเป็นสมาชิกคนแรกของกลุ่ม</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- กล่องฟอร์มย่อยเมื่อเลือก "เพิ่มเข้ากลุ่มที่มีอยู่แล้ว" -->
                                        <div id="boxJoinExisting" class="p-3 p-md-4 rounded-3 border bg-light mb-3 d-none">
                                            <h6 class="fw-bold mb-3" style="color: #64748b;">
                                                <i class="fas fa-search me-1"></i> ค้นหาและเลือกกลุ่มโครงงานในระบบ
                                            </h6>
                                            <div class="row g-3">
                                                <!-- ปีที่ทำโครงงาน (เลือกได้อิสระ ไม่ผูกกับรหัสนักศึกษา รองรับนักศึกษาตกค้าง) -->
                                                <div class="col-12 col-md-4">
                                                    <label for="filter_project_year" class="form-label fw-medium">
                                                        ปีที่ทำโครงงาน <span class="text-danger">*</span>
                                                    </label>
                                                    <select id="filter_project_year" name="filter_project_year" class="custom-select-smooth">
                                                        @if(isset($existingYears) && count($existingYears) > 0)
                                                            @foreach($existingYears as $yr)
                                                                <option value="{{ $yr }}" {{ $yr == $currentYear ? 'selected' : '' }}>ปี พ.ศ. {{ $yr }}</option>
                                                            @endforeach
                                                        @else
                                                            <option value="{{ $currentYear }}">ปี พ.ศ. {{ $currentYear }}</option>
                                                        @endif
                                                    </select>
                                                    <small class="text-muted">เลือกปีการศึกษาที่ลงทำโครงงาน (รองรับตกค้าง)</small>
                                                </div>

                                                <!-- ประเภทวิชา -->
                                                <div class="col-12 col-md-5">
                                                    <label class="form-label fw-medium d-block">ประเภทรายวิชา <span class="text-danger">*</span></label>
                                                    <div class="d-flex gap-2 w-100" role="group">
                                                        <input type="radio" class="btn-check" name="filter_project_type" id="filterTypeProject" value="project" checked autocomplete="off">
                                                        <label class="btn btn-subject-type-project py-2" for="filterTypeProject">
                                                            <i class="fas fa-project-diagram me-1"></i> การเรียนรู้อิสระ
                                                        </label>

                                                        <input type="radio" class="btn-check" name="filter_project_type" id="filterTypeCoop" value="coop" autocomplete="off">
                                                        <label class="btn btn-subject-type-coop py-2" for="filterTypeCoop">
                                                            <i class="fas fa-building me-1"></i> สหกิจศึกษา
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Dropdown รายชื่อกลุ่มโครงงานเป้าหมาย -->
                                                <div class="col-12">
                                                    <label for="existing_project_id" class="form-label fw-medium">
                                                        เลือกกลุ่มโครงงานที่ต้องการเพิ่มนักศึกษาเข้าไป <span class="text-danger">*</span>
                                                    </label>
                                                    <select id="existing_project_id" name="existing_project_id" class="custom-select-smooth">
                                                        <option value="">กรุณาเลือกกลุ่มโครงงาน</option>
                                                    </select>
                                                    <div id="selectedProjectInfo" class="mt-2 small text-muted d-none p-2 rounded bg-white border">
                                                        <!-- แสดงพรีวิวสมาชิกเดิม -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- กล่องฟอร์มย่อยเมื่อเลือก "สร้างกลุ่มใหม่" -->
                                        <div id="boxCreateNew" class="p-3 p-md-4 rounded-3 border bg-light mb-3 d-none">
                                            <h6 class="fw-bold mb-3" style="color: #64748b;">
                                                <i class="fas fa-folder-plus me-1"></i> กำหนดข้อมูลกลุ่มโครงงานใหม่
                                            </h6>
                                            <div class="row g-3">
                                                <div class="col-12 col-md-6">
                                                    <label for="new_project_year" class="form-label fw-medium">
                                                        ปีที่ทำโครงงาน <span class="text-danger">*</span>
                                                    </label>
                                                    <select id="new_project_year" name="new_project_year" class="custom-select-smooth">
                                                        @php $targetNewYears = $newProjectYears ?? $existingYears ?? [$currentYear]; @endphp
                                                        @foreach($targetNewYears as $yr)
                                                            <option value="{{ $yr }}" {{ $yr == $currentYear ? 'selected' : '' }}>ปี พ.ศ. {{ $yr }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <label class="form-label fw-medium d-block">ประเภทรายวิชา <span class="text-danger">*</span></label>
                                                    <div class="d-flex gap-2 w-100" role="group">
                                                        <input type="radio" class="btn-check" name="new_project_type" id="newTypeProject" value="project" checked autocomplete="off">
                                                        <label class="btn btn-subject-type-project py-2" for="newTypeProject">
                                                            <i class="fas fa-project-diagram me-1"></i> การเรียนรู้อิสระ
                                                        </label>

                                                        <input type="radio" class="btn-check" name="new_project_type" id="newTypeCoop" value="coop" autocomplete="off">
                                                        <label class="btn btn-subject-type-coop py-2" for="newTypeCoop">
                                                            <i class="fas fa-building me-1"></i> สหกิจศึกษา
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- คณะกรรมการที่ปรึกษาหลัก (3 ท่าน) -->
                                                <div class="col-12 col-md-4">
                                                    <label for="new_advisor_president_id" class="form-label fw-medium">อาจารย์ที่ปรึกษาประธาน</label>
                                                    <select id="new_advisor_president_id" name="new_advisor_president_id" class="custom-select-smooth">
                                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                                        @foreach($teachers->where('role', 'teacher') as $t)
                                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <label for="new_advisor_committee_1_id" class="form-label fw-medium">กรรมการ 1</label>
                                                    <select id="new_advisor_committee_1_id" name="new_advisor_committee_1_id" class="custom-select-smooth">
                                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                                        @foreach($teachers->where('role', 'teacher') as $t)
                                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <label for="new_advisor_committee_2_id" class="form-label fw-medium">กรรมการ 2</label>
                                                    <select id="new_advisor_committee_2_id" name="new_advisor_committee_2_id" class="custom-select-smooth">
                                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                                        @foreach($teachers->where('role', 'teacher') as $t)
                                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <!-- อาจารย์ที่ปรึกษาพิเศษ (เพิ่มได้เรื่อยๆ สไตล์เดียวกับหน้าแก้ไข Modal) -->
                                                <div class="col-12 mt-4 mb-2">
                                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                        <div>
                                                            <label class="form-label fw-medium mb-0">อาจารย์ที่ปรึกษาพิเศษ (ถ้ามี)</label>
                                                            <div class="small text-muted mt-1" style="font-size: 12px;">สามารถเลือกอาจารย์/เจ้าหน้าที่ในระบบ หรือระบุบุคคลภายนอกได้</div>
                                                        </div>
                                                        <button type="button" class="btn btn-sm btn-outline-primary shadow-sm text-nowrap" id="btnAddNewSpecialAdvisor" onclick="addNewSpecialAdvisorRow()">
                                                            <i class="fas fa-plus me-1"></i>เพิ่มที่ปรึกษาพิเศษ
                                                        </button>
                                                    </div>
                                                    <div class="row g-3" id="newSpecialAdvisorsContainer">
                                                        <!-- แถวที่ปรึกษาพิเศษแบบไดนามิกจะถูกสร้างที่นี่ -->
                                                    </div>
                                                    <div id="emptyNewSpecialAdvisorAlert" class="text-secondary small py-3 px-3 border rounded-3 bg-white mt-2" style="font-size: 13px;">
                                                        <i class="fas fa-info-circle me-1 text-muted"></i>ยังไม่มีอาจารย์ที่ปรึกษาพิเศษ (กดปุ่ม &quot;+ เพิ่มที่ปรึกษาพิเศษ&quot; เพื่อระบุ)
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <label for="new_project_title_th" class="form-label fw-medium">ชื่อโครงงาน (ภาษาไทย) <span class="text-danger">*</span></label>
                                                    <input type="text" id="new_project_title_th" name="new_project_title_th" class="form-control" placeholder="เช่น ระบบจัดการคลังสินค้าอัจฉริยะ" maxlength="255">
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <label for="new_project_title_en" class="form-label fw-medium">ชื่อโครงงาน (ภาษาอังกฤษ)</label>
                                                    <input type="text" id="new_project_title_en" name="new_project_title_en" class="form-control" placeholder="เช่น Smart Inventory Management System" maxlength="255">
                                                </div>

                                                <div class="col-12 d-none" id="boxNewCompany">
                                                    <label for="new_company_name" class="form-label fw-medium">ชื่อสถานประกอบการ / บริษัท (สหกิจศึกษา)</label>
                                                    <input type="text" id="new_company_name" name="new_company_name" class="form-control" placeholder="เช่น บริษัท เอไอ โซลูชั่น จำกัด" maxlength="255">
                                                </div>

                                                <div class="col-12">
                                                    <label for="new_project_remark" class="form-label fw-medium">หมายเหตุโครงงาน</label>
                                                    <textarea id="new_project_remark" name="new_project_remark" class="form-control" rows="2" placeholder="ระบุหมายเหตุเพิ่มเติมเกี่ยวกับกลุ่มโครงงานนี้ (ถ้ามี)"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- หมวดที่ 3: บัญชีผู้ใช้และความปลอดภัย -->
                                    <div class="mb-4">
                                        <h5 class="fw-semibold border-bottom pb-2 mb-3" style="color: #64748b;">
                                            <i class="fas fa-lock me-2"></i>ข้อมูลบัญชีเข้าสู่ระบบ
                                        </h5>
                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <label for="username" class="form-label fw-medium">ชื่อผู้ใช้งานสำหรับเข้าสู่ระบบ (Username)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light text-muted"><i class="fas fa-id-card"></i></span>
                                                    <input type="text" id="username" class="form-control bg-light text-muted"
                                                        placeholder="ระบบใช้รหัสนักศึกษาล็อกอินอัตโนมัติ" readonly>
                                                </div>
                                                <div class="form-text small text-muted mt-1">
                                                    <i class="fas fa-info-circle me-1"></i>ระบบจะใช้ <strong>รหัสนักศึกษา</strong> เป็นชื่อบัญชีล็อกอินเข้าใช้งานโดยตรง
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-medium text-dark">
                                                    <i class="fas fa-key text-primary me-1"></i>การกำหนดรหัสผ่านเข้าใช้งาน
                                                </label>
                                                <div class="p-3 border rounded-3 bg-light d-flex align-items-center gap-3">
                                                    <div class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle flex-shrink-0" style="width: 38px; height: 38px; font-size: 16px;">
                                                        <i class="fas fa-envelope-open-text"></i>
                                                    </div>
                                                    <div style="font-size: 13px; line-height: 1.5;" class="text-secondary">
                                                        <strong class="text-dark d-block">ส่งลิงก์ตั้งรหัสผ่านอัตโนมัติ</strong>
                                                        ระบบไม่มีการกำหนดรหัสผ่านเริ่มต้น โดยจะส่งอีเมลแจ้งเตือนพร้อมลิงก์ให้นักศึกษาเข้าไปกำหนดรหัสผ่านด้วยตนเอง
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>

                        <!-- ส่วนปุ่มกดบันทึก (Card Footer) เหมือนหน้าอื่น -->
                        <div
                            class="card-footer bg-light px-4 py-3 border-0 d-flex flex-wrap justify-content-end gap-2">
                            <button type="submit" class="btn btn-success px-4 shadow-sm" id="btnSubmit">
                                <i class="fas fa-save me-1"></i> บันทึกข้อมูล
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- =========================================================
                 โหมดที่ 3: เพิ่มกลุ่มโครงงานและดึงนักศึกษาเข้ากลุ่ม
                 ========================================================= -->
            <div id="modeExistingStudentContainer" class="d-none">
                <form action="{{ url('pc-csmju/admin/student/existing-project') }}" method="POST" id="formAddProjectWithMembers">
                    @csrf
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" style="border: 1px solid #e2e8f0 !important;">
                        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-color: #e2e8f0 !important;">
                            <div>
                                <h5 class="fw-bold text-dark mb-1">
                                    <i class="fas fa-folder-plus text-info me-2"></i> เพิ่มกลุ่มโครงงานใหม่และดึงนักศึกษาเข้ากลุ่ม
                                </h5>
                                <span class="text-muted small">
                                    กำหนดรายละเอียดกลุ่มโครงงาน และเลือกดึงนักศึกษาที่มีสถานะขาดการติดต่อ หรือยกเลิกโครงงาน เข้ามาร่วมกลุ่มใหม่
                                </span>
                            </div>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2 rounded-pill">
                                นักศึกษาที่พร้อมดึงเข้ากลุ่ม: {{ count($availableExistingStudents ?? []) }} คน
                            </span>
                        </div>

                        <div class="card-body p-4">
                            <!-- หมวดที่ 1: ข้อมูลโครงงาน (Project Info ตามแบบรูปที่ผู้ใช้ส่งมา) -->
                            <div class="d-flex align-items-center border-bottom pb-2 mb-3" style="border-color: #e2e8f0 !important;">
                                <span class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 28px; height: 28px; font-size: 13px;">
                                    <i class="fas fa-folder"></i>
                                </span>
                                <h6 class="fw-bold text-dark mb-0">ข้อมูลโครงงาน</h6>
                            </div>

                            <div class="row g-3 mb-4">
                                <!-- ประเภทวิชา -->
                                <div class="col-12 col-md-4">
                                    <label for="exist_new_project_type" class="form-label fw-medium">
                                        ประเภทวิชา <span class="text-danger">*</span>
                                    </label>
                                    <select class="custom-select-smooth" id="exist_new_project_type" name="new_project_type" onchange="toggleExistCompanyBox(this.value)">
                                        <option value="project" selected>การเรียนรู้อิสระ</option>
                                        <option value="coop">สหกิจศึกษา</option>
                                    </select>
                                </div>

                                <!-- ปีที่ทำโครงงาน -->
                                <div class="col-12 col-md-4">
                                    <label for="exist_new_project_year" class="form-label fw-medium">
                                        ปีที่ทำโครงงาน <span class="text-danger">*</span>
                                    </label>
                                    <select id="exist_new_project_year" name="new_project_year" class="custom-select-smooth">
                                        @php $targetNewYears = $newProjectYears ?? $existingYears ?? [$currentYear]; @endphp
                                        @foreach($targetNewYears as $yr)
                                            <option value="{{ $yr }}" {{ $yr == $currentYear ? 'selected' : '' }}>ปี พ.ศ. {{ $yr }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- สถานะโครงงาน -->
                                <div class="col-12 col-md-4">
                                    <label for="exist_new_project_status" class="form-label fw-medium">
                                        สถานะโครงงาน <span class="text-danger">*</span>
                                    </label>
                                    <select id="exist_new_project_status" name="new_project_status" class="custom-select-smooth">
                                        <option value="wait" selected>กำลังดำเนินการ (wait)</option>
                                        <option value="waiting_exam_50" disabled>รอสอบก้าวหน้า 50% (waiting exam 50% — ต้องอนุมัติเอกสารผ่าน Collabora ก่อน)</option>
                                        <option value="passed_50">ผ่านสอบ 50% (passed 50%)</option>
                                        <option value="waiting_exam_100" disabled>รอสอบเล่มสมบูรณ์ 100% (waiting exam 100% — ต้องอนุมัติเอกสารผ่าน Collabora ก่อน)</option>
                                        <option value="success">ผ่านสอบ 100% / สำเร็จ (success)</option>
                                        <option value="publish" disabled>เผยแพร่สู่สาธารณะ (publish — ต้องผ่าน 100% และมีไฟล์เอกสารสมบูรณ์ก่อน)</option>
                                        <option value="cancel" disabled>ยกเลิกโครงงาน (cancel — ไม่สามารถสร้างกลุ่มใหม่เป็นสถานะยกเลิกได้)</option>
                                    </select>
                                </div>

                                <!-- ชื่อโครงงาน (ภาษาไทย) -->
                                <div class="col-12 col-md-6">
                                    <label for="exist_new_project_title_th" class="form-label fw-medium">
                                        ชื่อโครงงาน (ภาษาไทย) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="exist_new_project_title_th" name="new_project_title_th" class="form-control" placeholder="เช่น ระบบจัดการคลังสินค้าอัจฉริยะ" maxlength="255" required>
                                </div>

                                <!-- ชื่อโครงงาน (ภาษาอังกฤษ) -->
                                <div class="col-12 col-md-6">
                                    <label for="exist_new_project_title_en" class="form-label fw-medium">
                                        ชื่อโครงงาน (ภาษาอังกฤษ)
                                    </label>
                                    <input type="text" id="exist_new_project_title_en" name="new_project_title_en" class="form-control" placeholder="เช่น Smart Inventory Management System" maxlength="255">
                                </div>

                                <!-- ข้อมูลสถานที่ฝึก/บริษัท (กรณีเลือกสหกิจ) -->
                                <div class="col-12 d-none" id="existBoxNewCompany">
                                    <label for="exist_new_company_name" class="form-label fw-medium text-success">
                                        <i class="fas fa-building me-1"></i> สถานที่ฝึก / บริษัท / หน่วยงาน (สำหรับสหกิจศึกษา) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="exist_new_company_name" name="new_company_name" class="form-control" placeholder="เช่น บริษัท บีทีเอส กรุ๊ป โฮลดิ้งส์ จำกัด (มหาชน)">
                                </div>

                                <!-- หมายเหตุโครงงาน -->
                                <div class="col-12">
                                    <label for="exist_new_project_remark" class="form-label fw-medium">หมายเหตุโครงงาน</label>
                                    <textarea id="exist_new_project_remark" name="new_project_remark" class="form-control" rows="2" placeholder="ระบุหมายเหตุเพิ่มเติมของกลุ่มโครงงาน (ถ้ามี)"></textarea>
                                </div>
                            </div>

                            <!-- หมวดที่ 2: อาจารย์ที่ปรึกษาและกรรมการ -->
                            <div class="d-flex align-items-center border-bottom pb-2 mb-3 mt-4" style="border-color: #e2e8f0 !important;">
                                <span class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 28px; height: 28px; font-size: 13px;">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </span>
                                <h6 class="fw-bold text-dark mb-0">อาจารย์ที่ปรึกษาและกรรมการ</h6>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-4">
                                    <label for="exist_new_advisor_president_id" class="form-label fw-medium">อาจารย์ที่ปรึกษาประธาน</label>
                                    <select id="exist_new_advisor_president_id" name="new_advisor_president_id" class="custom-select-smooth">
                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                        @foreach($teachers->where('role', 'teacher') as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="exist_new_advisor_committee_1_id" class="form-label fw-medium">กรรมการ 1</label>
                                    <select id="exist_new_advisor_committee_1_id" name="new_advisor_committee_1_id" class="custom-select-smooth">
                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                        @foreach($teachers->where('role', 'teacher') as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="exist_new_advisor_committee_2_id" class="form-label fw-medium">กรรมการ 2</label>
                                    <select id="exist_new_advisor_committee_2_id" name="new_advisor_committee_2_id" class="custom-select-smooth">
                                        <option value="">ไม่ระบุ / ระบุภายหลัง</option>
                                        @foreach($teachers->where('role', 'teacher') as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }} (อาจารย์)</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- ที่ปรึกษาพิเศษ -->
                                <div class="col-12 mt-4 mb-2">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                        <div>
                                            <label class="form-label fw-medium mb-0">อาจารย์ที่ปรึกษาพิเศษ (ถ้ามี)</label>
                                            <div class="small text-muted mt-1" style="font-size: 12px;">สามารถเลือกอาจารย์/เจ้าหน้าที่ในระบบ หรือระบุบุคคลภายนอกได้</div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary shadow-sm text-nowrap" onclick="addNewSpecialAdvisorRowToContainer('#existSpecialAdvisorsContainer', '#emptyExistSpecialAdvisorAlert')">
                                            <i class="fas fa-plus me-1"></i>เพิ่มที่ปรึกษาพิเศษ
                                        </button>
                                    </div>
                                    <div class="row g-3" id="existSpecialAdvisorsContainer">
                                        <!-- แถวที่ปรึกษาพิเศษแบบไดนามิกจะถูกสร้างที่นี่ -->
                                    </div>
                                    <div id="emptyExistSpecialAdvisorAlert" class="text-secondary small py-3 px-3 border rounded-3 bg-white mt-2" style="font-size: 13px;">
                                        <i class="fas fa-info-circle me-1 text-muted"></i>ยังไม่มีอาจารย์ที่ปรึกษาพิเศษ (กดปุ่ม &quot;+ เพิ่มที่ปรึกษาพิเศษ&quot; เพื่อระบุ)
                                    </div>
                                </div>
                            </div>

                            <!-- หมวดที่ 3: สมาชิกในกลุ่มโครงงาน (นักศึกษา) -->
                            <div class="d-flex align-items-center border-bottom pb-2 mb-3 mt-4" style="border-color: #e2e8f0 !important;">
                                <span class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 28px; height: 28px; font-size: 13px;">
                                    <i class="fas fa-users"></i>
                                </span>
                                <h6 class="fw-bold text-dark mb-0">สมาชิกในกลุ่มโครงงาน (นักศึกษา)</h6>
                            </div>

                            <p class="text-muted small mb-3">
                                <i class="fas fa-info-circle text-info me-1"></i>
                                เลือกดึงนักศึกษาที่มีสถานะ <strong>ขาดการติดต่อ (missing)</strong> หรือ <strong>ยกเลิกโครงงาน (cancelled)</strong> หรือยังไม่มีกลุ่ม เข้ามาเป็นสมาชิกในโครงงานนี้ (ประวัติเดิมของนักศึกษาจะยังคงอยู่ และสถานะจะถูกปรับให้สอดคล้องกับโครงงานอัตโนมัติ)
                            </p>

                            <!-- กล่องเพิ่มสมาชิกเข้ากลุ่มใหม่ -->
                            <div class="p-3 border rounded-3 bg-light mb-3">
                                <div class="row g-2 align-items-center">
                                    <div class="col-12 col-md-9">
                                        <label for="selectAddExistingMember" class="form-label fw-medium small mb-1">
                                            เลือกนักศึกษาเพื่อเพิ่มเข้ากลุ่ม (ไม่มีโครงงาน / ขาดการติดต่อ / ยกเลิกโครงงาน):
                                        </label>
                                        <select id="selectAddExistingMember" class="custom-select-smooth">
                                            <option value="">-- เลือกนักศึกษาเพื่อดึงเข้ากลุ่ม --</option>
                                            @foreach($availableExistingStudents ?? [] as $st)
                                                @php
                                                    /** @var object $st */
                                                    $stId = data_get($st, 'student_id', '');
                                                    $stName = data_get($st, 'name', '');
                                                    $stStatus = data_get($st, 'computed_status') ?? data_get($st, 'status_student') ?? 'no_project';
                                                    $stStatusText = data_get($st, 'computed_status_text') ?? match($stStatus) {
                                                        'passed' => 'ผ่านแล้ว',
                                                        'doing' => 'กำลังทำ',
                                                        'missing' => 'ขาดการติดต่อ',
                                                        'cancelled' => 'ยกเลิกโครงงาน',
                                                        default => 'ยังไม่มีโครงงาน'
                                                    };
                                                @endphp
                                                <option value="{{ $stId }}"
                                                    data-name="{{ $stName }}"
                                                    data-status="{{ $stStatus }}"
                                                    data-status-text="{{ $stStatusText }}">
                                                    {{ $stId }} - {{ $stName }} [สถานะ: {{ $stStatusText }}]
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3 d-flex align-items-end mt-md-4">
                                        <button type="button" class="btn btn-primary w-100 shadow-sm" onclick="addSelectedMemberToNewProject()">
                                            <i class="fas fa-user-plus me-1"></i> เพิ่มเข้ากลุ่ม
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- ตารางแสดงสมาชิกที่เลือกเข้ากลุ่ม -->
                            <div class="table-responsive mb-2">
                                <table class="table table-bordered table-hover align-middle mb-0" id="tableNewProjectMembers">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="8%" class="text-center">ลำดับ</th>
                                            <th width="25%">รหัสนักศึกษา</th>
                                            <th width="35%">ชื่อ-นามสกุล</th>
                                            <th width="20%" class="text-center">สถานะเดิมในระบบ</th>
                                            <th width="12%" class="text-center">จัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody id="newProjectMembersContainer">
                                        <!-- สมาชิกที่เลือกจะแสดงที่นี่แบบไดนามิก -->
                                    </tbody>
                                </table>
                            </div>
                            <div id="emptyNewProjectMembersAlert" class="text-secondary small py-2 px-3 border rounded bg-white mt-1 text-center" style="font-size: 13px;">
                                <i class="fas fa-exclamation-circle me-1 text-warning"></i>ยังไม่มีสมาชิกในกลุ่ม (กรุณาเลือกนักศึกษาจาก Dropdown ด้านบนแล้วกด &quot;+ เพิ่มเข้ากลุ่ม&quot;)
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="card-footer bg-light px-4 py-3 border-0 d-flex flex-wrap justify-content-end gap-2">
                            <button type="submit" class="btn btn-success px-4 shadow-sm" id="btnSubmitNewProjectWithMembers">
                                <i class="fas fa-save me-1"></i> บันทึกกลุ่มโครงงานและเชื่อมโยงสมาชิก
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</section>

<!-- ==============================================================================
     คำแนะนำสำหรับนักพัฒนา (DEVELOPER DOCUMENTATION & SCRIPT ARCHITECTURE)
     ==============================================================================
     * สคริปต์ควบคุมการทำงานทั้งหมดของหน้านี้ (Drag & Drop, CSV Live Preview,
       การสลับโหมด, และการบันทึกข้อมูลเข้าฐานข้อมูล) ถูกแยกเป็นโมดูลไฟล์ภายนอกไว้ที่:
       👉 public/js/student/page_preview_info_add_studentandproject.js

     * เหตุผลที่แยกไฟล์:
       1. Browser Caching: เบราว์เซอร์จะจำไฟล์ไว้ ทำให้เปิดหน้าเว็บครั้งต่อไปเร็วขึ้นทันที
       2. Clean View: หน้า Blade นี้จะกระชับ ดูแลส่วน UI ได้ง่าย ไม่ปะปนกับโค้ด JavaScript

     * โครงสร้างของสคริปต์แบ่งออกเป็น 8 ก้อน (BLOCKS) อย่างชัดเจน:
       - ก้อนที่ 1: CONFIG & STATE MANAGEMENT (ตั้งค่า URL และตัวแปรจำสถานะไฟล์)
       - ก้อนที่ 2: MODE SWITCHER (ฟังก์ชัน switchAddMode สลับระหว่างโหมด CSV กับ Manual)
       - ก้อนที่ 3: DRAG & DROP / FILE SELECTION (จัดการกล่องลากไฟล์และปุ่มเลือกไฟล์)
       - ก้อนที่ 4: AJAX PREVIEW (ส่งไฟล์ CSV ไปแกะโครงสร้างที่ Controller)
       - ก้อนที่ 5: LIVE PREVIEW RENDERER (ฟังก์ชัน renderLivePreview สร้าง HTML ตารางโครงการ/นักศึกษา)
       - ก้อนที่ 6: SUB-TAB SWITCHER & NAVIGATION (สลับแท็บย่อยและปุ่มย้อนกลับไปหน้าเลือกไฟล์)
       - ก้อนที่ 7: CONFIRM & STORE (ส่งข้อมูล JSON ไปบันทึกลงฐานข้อมูลจริง)
       - ก้อนที่ 8: MANUAL FORM HELPERS (ซิงค์ Username จากรหัสนักศึกษา และพรีวิวรูปภาพโปรไฟล์)

     * วิธีการส่งข้อมูล (Configuration Bridge) จาก Blade ไปยัง JavaScript:
       เราส่ง Endpoint Route และ CSRF Token ผ่านตัวแปร Global Object 'window.STUDENT_PREVIEW_CONFIG'
       เพื่อให้ไฟล์ JavaScript ภายนอกสามารถเรียกใช้ได้อย่างปลอดภัยและตรงกับ Route ของ Laravel 100%
     ============================================================================== -->

<!-- ส่งค่า Route URLs, CSRF Token และรายชื่อกลุ่มโครงงานเดิม จาก Laravel ไปให้ไฟล์ JS ภายนอก -->
<script>
    window.STUDENT_PREVIEW_CONFIG = {
        previewUrl: '{{ url('/pc-csmju/admin/student/import/preview') }}',
        storeUrl: '{{ url('/pc-csmju/admin/student/import/store') }}',
        redirectUrl: '{{ url('/pc-csmju/admin/student') }}',
        csrfToken: '{{ csrf_token() }}'
    };
    window.EXISTING_PROJECTS = @json($existingProjects ?? []);
    window.TEACHERS_LIST = @json($teachers ?? []);
</script>

<!-- เรียกใช้โมดูลกล่องค้นหาส่วนกลาง (SearchBox), โมดูลตรวจจับข้อผิดพลาด (StudentVerify), โมดูล Modal แก้ไขข้อมูล และสคริปต์ควบคุมหน้าจอ -->
<script src="{{ asset('js/searchbox.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/admin/student_verify_add.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/admin/modal_edit_studentandproject.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/admin/page_preview_info_add_studentandproject.js') }}?v={{ time() }}"></script>
