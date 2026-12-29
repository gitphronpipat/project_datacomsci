<style>
    @media (min-width: 768px) and (max-width: 991.98px) {
        #modalEditProject .modal-dialog,
        #modalEditStudent .modal-dialog {
            max-width: 92vw;
        }
    }
    @media (max-width: 575.98px) {
        #cropperArea .cropper-stage-box {
            max-height: min(320px, 45dvh) !important;
            min-height: 210px !important;
        }
        #cropperArea .btn-sm {
            min-height: 36px;
        }
    }
    #modalViewImage .btn-view-img-close {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: rgba(15, 23, 42, 0.65);
        opacity: 0.95;
    }
</style>

<div class="modal fade" id="modalCropImage" tabindex="-1" aria-labelledby="modalCropImageLabel" aria-hidden="true"
    data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg justify-content-center">
        <div class="modal-content"
            style="width: 100%; max-width: 650px; margin: 0 auto; border-radius: 12px; overflow: hidden; border: 1px solid #e4e4e7; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">

            <!-- 1. หัว Modal: สีขาวคลีน ตัวหนังสือดำคม ไอคอนเทาสุภาพ -->
            <div class="modal-header bg-white py-3 px-3 px-sm-4 border-bottom" style="border-color: #e4e4e7 !important;">
                <h5 class="modal-title fs-6 fw-semibold" id="modalCropImageLabel" style="color: #09090b;">
                    <i class="fas fa-camera me-2" style="color: #71717a;"></i>อัปโหลดและปรับขนาดรูปโปรไฟล์ (1:1)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-sm-4 bg-white">

                <!-- 2. กล่องลากวางรูป (Dropzone Area): เส้นประเทาอ่อน สุภาพตา รองรับ drag & drop -->
                <div id="dropzoneArea" class="text-center p-4 border border-2 border-dashed rounded-3"
                    style="border-color: #d4d4d8 !important; background-color: #fafafa !important; cursor: pointer; transition: all 0.25s ease;">
                    <div class="my-3">
                        <i class="fas fa-cloud-upload-alt fa-4x mb-3" style="color: #71717a;"></i>
                        <h5 class="fw-bold" style="color: #09090b;">ลากรูปภาพมาวางที่นี่</h5>
                        <p class="small mb-3" style="color: #71717a;">
                            สามารถลากรูปจาก Google / เว็บไซต์<br>
                            หรือกดปุ่มด้านล่างเพื่อเลือกรูปภาพ
                        </p>
                        <button type="button" class="btn btn-primary px-4 py-2 shadow-sm" id="btnSelectLocalFile"
                            style="border-radius: 8px; font-weight: 500;">
                            <i class="fas fa-folder-open me-1"></i> เลือกรูปภาพจากเครื่อง
                        </button>
                    </div>
                </div>

                <!-- ส่วนที่ 2: หน้าจอตัดรูป (Cropper Area จะแสดงเมื่อได้รูปแล้ว) -->
                <div id="cropperArea" style="display: none;">
                    <div class="d-flex justify-content-center align-items-center bg-dark rounded overflow-hidden cropper-stage-box"
                        style="max-height: 420px; min-height: 280px;">
                        <img id="cropImageSource" src="" alt="Source Image"
                            style="max-width: 100%; display: block;">
                    </div>
                    <!-- ปุ่มเครื่องมือเสริม หมุน/ซูม/รีเซ็ต -->
                    <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCropRotateLeft"
                            title="หมุนซ้าย">
                            <i class="fas fa-undo"></i> หมุนซ้าย
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCropRotateRight"
                            title="หมุนขวา">
                            <i class="fas fa-redo"></i> หมุนขวา
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCropZoomIn"
                            title="ซูมเข้า">
                            <i class="fas fa-search-plus"></i> ซูมเข้า
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCropZoomOut"
                            title="ซูมออก">
                            <i class="fas fa-search-minus"></i> ซูมออก
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCropReset"
                            title="รีเซ็ต">
                            <i class="fas fa-sync-alt"></i> รีเซ็ต
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="btnCropChangeImage"
                            title="เลือกรูปใหม่">
                            <i class="fas fa-exchange-alt"></i> เปลี่ยนรูปใหม่
                        </button>
                    </div>
                </div>

            </div>

            <!-- 3. ท้าย Modal: ยกเลิกสีเทาสุภาพ + ใช้รูปนี้สีเขียวมรกต -->
            <div class="modal-footer bg-white border-top py-2 px-3 px-sm-4" style="border-color: #e4e4e7 !important;">
                <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal"
                    style="border-radius: 8px; color: #3f3f46;">ยกเลิก</button>
                <button type="button" class="btn text-white px-4" id="btnCropApply"
                    style="background-color: #10b981; border: 1px solid #10b981; border-radius: 8px; display: none;">
                    <i class="fas fa-check me-1"></i> ใช้รูปนี้
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Modal สำหรับดูรูปภาพขนาดใหญ่ (View Image Modal กลาง) -->

<div class="modal fade" id="modalViewImage" tabindex="-1" aria-labelledby="modalViewImageLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-header border-0 pb-0 justify-content-end">
                <button type="button" class="btn-close btn-close-white shadow btn-view-img-close" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="viewImageTarget" src="" alt="Full Image"
                    class="img-fluid rounded shadow-lg border border-3 border-white"
                    style="max-height: 80vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>


{{-- =========================================================
     Modal กลางสำหรับแก้ไขข้อมูลกลุ่มโครงงาน และ ข้อมูลนักศึกษา
     ========================================================= --}}

<!-- =========================================================
     1. Modal แก้ไขข้อมูลกลุ่มโครงงาน (Edit Project Modal)
     ========================================================= -->
<div class="modal fade" id="modalEditProject" tabindex="-1" aria-labelledby="modalEditProjectLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-white py-3 px-3 px-sm-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark" id="modalEditProjectLabel">
                    <i class="fas fa-edit me-2 text-secondary"></i>แก้ไขข้อมูลกลุ่มโครงงานทั้งหมด
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4">
                <input type="hidden" id="editProjectIndex">

                <!-- โครงสร้างแบบ Wide 2-Column Split Layout (ซ้าย: ข้อมูลโครงงาน / ขวา: บุคคลที่เกี่ยวข้อง) -->
                <div class="row g-4">
                    <!-- ================= ฝั่งซ้าย: ข้อมูลโครงงาน ================= -->
                    <div class="col-12 col-lg-6 border-end-lg pe-lg-4" style="border-color: #f1f5f9 !important;">
                        <div class="d-flex align-items-center border-bottom pb-2 mb-3"
                            style="border-color: #e2e8f0 !important;">
                            <span
                                class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2"
                                style="width: 24px; height: 24px; font-size: 11px;">
                                <i class="fas fa-folder-open"></i>
                            </span>
                            <h6 class="fw-bold text-dark mb-0">ข้อมูลโครงงาน</h6>
                        </div>

                        <div class="row g-3">
                            <!-- ประเภทวิชา & ลำดับกลุ่มโครงงาน -->
                            <div class="col-12 col-sm-6">
                                <label for="editProjectType" class="form-label fw-medium">ประเภทวิชา <span
                                        class="text-danger">*</span></label>
                                <select class="form-select custom-select-smooth" id="editProjectType" required>
                                    <option value="project">การเรียนรู้อิสระ</option>
                                    <option value="coop">สหกิจศึกษา</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="editProjectNo" class="form-label fw-medium">ลำดับกลุ่มโครงงาน</label>
                                <input type="text" class="form-control" id="editProjectNo">
                            </div>

                            <!-- สถานะโครงงาน -->
                            <div class="col-12">
                                <label for="editProjectStatus" class="form-label fw-medium">สถานะโครงงาน <span
                                        class="text-danger">*</span></label>
                                <select class="form-select custom-select-smooth" id="editProjectStatus" required>
                                    <option value="wait">กำลังดำเนินการ (wait)</option>
                                    <option value="waiting_exam_50" id="optWaitingExam50">รอสอบ 50% (waiting_exam_50)</option>
                                    <option value="passed_50" id="optPassed50">ผ่านสอบ 50% (passed_50)</option>
                                    <option value="waiting_exam_100">รอสอบ 100% (waiting_exam_100)</option>
                                    <option value="success">ผ่านสอบ 100% / สำเร็จ (success)</option>
                                    <option value="publish">เผยแพร่ (publish)</option>
                                    <option value="cancel">ยกเลิกโครงงาน (cancel)</option>
                                </select>
                            </div>

                            <!-- ชื่อโครงงานภาษาไทย -->
                            <div class="col-12">
                                <label for="editProjectTitleTh" class="form-label fw-medium">ชื่อโครงงาน
                                    (ภาษาไทย)</label>
                                <textarea class="form-control" id="editProjectTitleTh" rows="2"
                                    style="resize: vertical;"></textarea>
                            </div>

                            <!-- ชื่อโครงงานภาษาอังกฤษ -->
                            <div class="col-12">
                                <label for="editProjectTitleEn" class="form-label fw-medium">ชื่อโครงงาน
                                    (ภาษาอังกฤษ)</label>
                                <textarea class="form-control" id="editProjectTitleEn" rows="2"
                                    style="resize: vertical;"></textarea>
                            </div>

                            <!-- สถานที่ฝึกงาน / บริษัท (สำหรับสหกิจ) -->
                            <div class="col-12" id="editProjectCompanyContainer">
                                <label for="editProjectCompany" class="form-label fw-medium">สถานที่ฝึกงาน / สหกิจศึกษา
                                    (ถ้ามี)</label>
                                <input type="text" class="form-control" id="editProjectCompany">
                            </div>

                            <!-- หมายเหตุ -->
                            <div class="col-12">
                                <label for="editProjectRemark" class="form-label fw-medium">หมายเหตุ</label>
                                <input type="text" class="form-control" id="editProjectRemark">
                            </div>
                        </div>
                    </div>

                    <!-- ================= ฝั่งขวา: บุคคล (สมาชิก + อาจารย์ที่ปรึกษา) ================= -->
                    <div class="col-12 col-lg-6 ps-lg-4">
                        <!-- หมวด: สมาชิกในกลุ่มโครงงาน -->
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3"
                            style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center">
                                <span
                                    class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2"
                                    style="width: 24px; height: 24px; font-size: 11px;">
                                    <i class="fas fa-users"></i>
                                </span>
                                <h6 class="fw-bold text-dark mb-0">สมาชิกในกลุ่มโครงงาน</h6>
                            </div>
                            <span class="badge badge-soft-neutral" id="projectMembersCountBadge">0 คน</span>
                        </div>

                        <div id="projectMembersContainer" class="project-members-card mb-3">
                            <!-- รายชื่อสมาชิกจะแสดงที่นี่แบบไดนามิก -->
                        </div>

                        <!-- เพิ่มสมาชิกใหม่เข้ากลุ่ม -->
                        <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 mb-4">
                            <div class="flex-grow-1" style="min-width: 0; overflow: visible;">
                                <select id="selectAddProjectMember" class="custom-select-smooth w-100"
                                    title="เพิ่มนักศึกษาที่ไม่มีโครงงานเข้ากลุ่ม">
                                    <option value="">เพิ่มนักศึกษาที่ไม่มีโครงงานเข้ากลุ่ม</option>
                                </select>
                            </div>
                            <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-3 shadow-sm text-nowrap flex-shrink-0 px-3"
                                style="height: 38px;"
                                onclick="addSelectedProjectMember()">
                                <i class="fas fa-plus me-1"></i>เพิ่มเข้ากลุ่ม
                            </button>
                        </div>

                        <!-- หมวด: อาจารย์ที่ปรึกษาและกรรมการ -->
                        <div class="d-flex align-items-center border-bottom pb-2 mb-3 mt-2"
                            style="border-color: #e2e8f0 !important;">
                            <span
                                class="d-inline-flex justify-content-center align-items-center bg-primary-subtle text-primary rounded-circle me-2"
                                style="width: 24px; height: 24px; font-size: 11px;">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </span>
                            <h6 class="fw-bold text-dark mb-0">อาจารย์ที่ปรึกษาและกรรมการ</h6>
                        </div>

                        <div class="row g-3">
                            <!-- ประธานอาจารย์ที่ปรึกษา -->
                            <div class="col-12">
                                <label for="editProjectAdvisorPresident"
                                    class="form-label fw-medium">ประธานอาจารย์ที่ปรึกษา <span
                                        class="text-danger">*</span></label>
                                <div class="d-flex flex-column gap-1">
                                    <select class="custom-select-smooth edit-advisor-select"
                                        id="editProjectAdvisorPresidentSelect">
                                        <option value="">เลือกอาจารย์ในระบบ</option>
                                        @if (!empty($teachers))
                                            @foreach ($teachers->where('role', 'teacher') as $t)
                                                <option value="{{ $t->name }}" data-id="{{ $t->id }}">
                                                    {{ $t->name }} (อาจารย์)</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <input type="text" class="form-control" id="editProjectAdvisorPresident">
                                    <input type="hidden" id="editProjectAdvisorPresidentId">
                                </div>
                            </div>

                            <!-- กรรมการ 1 & กรรมการ 2 -->
                            <div class="col-12">
                                <label for="editProjectAdvisorCommittee1" class="form-label fw-medium">กรรมการ
                                    1</label>
                                <div class="d-flex flex-column gap-1">
                                    <select class="custom-select-smooth edit-advisor-select"
                                        id="editProjectAdvisorCommittee1Select">
                                        <option value="">เลือกอาจารย์ในระบบ</option>
                                        @if (!empty($teachers))
                                            @foreach ($teachers->where('role', 'teacher') as $t)
                                                <option value="{{ $t->name }}" data-id="{{ $t->id }}">
                                                    {{ $t->name }} (อาจารย์)</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <input type="text" class="form-control" id="editProjectAdvisorCommittee1">
                                    <input type="hidden" id="editProjectAdvisorCommittee1Id">
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="editProjectAdvisorCommittee2" class="form-label fw-medium">กรรมการ
                                    2</label>
                                <div class="d-flex flex-column gap-1">
                                    <select class="custom-select-smooth edit-advisor-select"
                                        id="editProjectAdvisorCommittee2Select">
                                        <option value="">เลือกอาจารย์ในระบบ</option>
                                        @if (!empty($teachers))
                                            @foreach ($teachers->where('role', 'teacher') as $t)
                                                <option value="{{ $t->name }}" data-id="{{ $t->id }}">
                                                    {{ $t->name }} (อาจารย์)</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <input type="text" class="form-control" id="editProjectAdvisorCommittee2">
                                    <input type="hidden" id="editProjectAdvisorCommittee2Id">
                                </div>
                            </div>

                            <!-- ที่ปรึกษาพิเศษ -->
                            <div class="col-12">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label fw-medium mb-0">อาจารย์ที่ปรึกษาพิเศษ</label>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary shadow-sm text-nowrap"
                                        onclick="addSpecialAdvisorRow()">
                                        <i class="fas fa-plus me-1"></i>เพิ่มที่ปรึกษาพิเศษ
                                    </button>
                                </div>
                                <div class="row g-3" id="specialAdvisorsContainer">
                                    <!-- แถวที่ปรึกษาพิเศษจะถูกสร้างแบบไดนามิกที่นี่ -->
                                </div>
                                <input type="hidden" id="editProjectAdvisorSpecial">
                                <input type="hidden" id="editProjectAdvisorSpecialId">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-3 px-sm-4 py-3" style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success px-4 shadow-sm" onclick="saveEditProject()">
                    <i class="fas fa-save me-1"></i> บันทึกการแก้ไข
                </button>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     1.1 Modal ยืนยันเมื่อปลดสมาชิกคนสุดท้ายออกจากโครงงาน
     ========================================================= -->
<div class="modal fade" id="modalConfirmLastMemberRemove" tabindex="-1"
    aria-labelledby="modalConfirmLastMemberRemoveLabel" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-white py-3 px-3 px-sm-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark d-flex align-items-center gap-2"
                    id="modalConfirmLastMemberRemoveLabel">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 text-danger"
                        style="width: 32px; height: 32px;">
                        <i class="fas fa-user-minus"></i>
                    </span>
                    <span>ยืนยันการปลดสมาชิกคนสุดท้ายออกจากโครงงาน</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4">
                <div class="p-3 rounded-3 border bg-light mb-3" style="border-color: #e2e8f0 !important;">
                    <div class="small text-secondary mb-1">นักศึกษาที่จะถูกปลดออกจากกลุ่ม:</div>
                    <div class="fw-semibold text-dark" id="lastMemberRemoveTargetText">-</div>
                </div>
                <p class="mb-2 text-dark small" id="lastMemberRemoveDesc" style="line-height: 1.65;"></p>
                <div class="text-secondary" style="font-size: 12px;">
                    <i class="fas fa-info-circle me-1"></i>การเปลี่ยนแปลงจะมีผลในฐานข้อมูลเมื่อกดปุ่ม <strong>"บันทึกการแก้ไข"</strong>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-3 px-sm-4 py-3 d-flex flex-column flex-sm-row flex-sm-nowrap align-items-stretch gap-2"
                style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-primary px-3 m-0 w-100"
                    id="btnLastMemberKeepStatus">ปลดออก (คงสถานะเดิม)</button>
                <button type="button" class="btn btn-danger px-3 m-0 w-100"
                    id="btnLastMemberAndCancel">ปลดออกและยกเลิกโครงงาน</button>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     2. Modal แก้ไขข้อมูลนักศึกษา (Edit Student Modal)
     ========================================================= -->
<div class="modal fade" id="modalEditStudent" tabindex="-1" aria-labelledby="modalEditStudentLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-white py-3 px-3 px-sm-4 border-bottom" style="border-color: #e2e8f0 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark" id="modalEditStudentLabel">
                    <i class="fas fa-user-edit me-2 text-secondary"></i>แก้ไขข้อมูลนักศึกษาทั้งหมด
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4">
                <input type="hidden" id="editStudentOriginalId">

                <div class="row g-3">
                    <!-- รหัสนักศึกษา -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentId" class="form-label fw-medium">รหัสนักศึกษา <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editStudentId" maxlength="15" required>
                    </div>

                    <!-- ชื่อเล่น -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentNickname" class="form-label fw-medium">ชื่อเล่น
                            (ถ้ามี)</label>
                        <input type="text" class="form-control" id="editStudentNickname">
                    </div>

                    <!-- ชื่อ-นามสกุล -->
                    <div class="col-12">
                        <label for="editStudentName" class="form-label fw-medium">ชื่อ-นามสกุล
                            <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editStudentName" required>
                    </div>

                    <!-- สถานะนักศึกษา -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentStatus" class="form-label fw-medium">สถานะนักศึกษา
                            <span class="text-danger">*</span></label>
                        <select class="form-select custom-select-smooth" id="editStudentStatus" required>
                            <option value="doing">กำลังทำโครงงาน (doing)</option>
                            <option value="passed">ผ่านโครงงานแล้ว (passed)</option>
                            <option value="missing">ขาดการติดต่อ/พ้นสภาพ (missing)</option>
                            <option value="cancelled" disabled>ยกเลิกโครงงาน (cancelled — กดไม่ได้: ปรับอัตโนมัติเมื่อโครงงานถูกยกเลิก)</option>
                            <option value="no_project" disabled>ยังไม่มีโครงงาน (no_project — กดไม่ได้: ปรับอัตโนมัติเมื่อยังไม่มีกลุ่ม/ถูกลบกลุ่ม)</option>
                        </select>
                    </div>

                    <!-- อีเมล -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentEmail" class="form-label fw-medium">อีเมล</label>
                        <input type="email" class="form-control" id="editStudentEmail">
                    </div>

                    <!-- เบอร์โทรศัพท์ -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentPhone" class="form-label fw-medium">เบอร์โทรศัพท์</label>
                        <input type="tel" class="form-control" id="editStudentPhone">
                    </div>

                    <!-- หมายเหตุ -->
                    <div class="col-12 col-md-6">
                        <label for="editStudentRemark" class="form-label fw-medium">หมายเหตุ</label>
                        <input type="text" class="form-control" id="editStudentRemark">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-3 px-sm-4 py-3" style="border-color: #e2e8f0 !important;">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success px-4 shadow-sm" onclick="saveEditStudent()">
                    <i class="fas fa-save me-1"></i> บันทึกการแก้ไข
                </button>
            </div>
        </div>
    </div>
</div>


<!-- =========================================================
     3. Modal ตั้งค่าบัญชีผู้ใช้ส่วนตัว (Account Settings Modal)
     ========================================================= -->
<div class="modal fade" id="modalEditProfile" tabindex="-1" aria-labelledby="modalEditProfileLabel"
    aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down mx-auto" style="max-width: 520px;">
        <div class="modal-content rounded-4 border-0 shadow overflow-hidden">
            <!-- หัว Modal -->
            <div class="modal-header bg-white py-3 px-3 px-sm-4 border-bottom" style="border-color: #e4e4e7 !important;">
                <h5 class="modal-title fs-6 fw-bold text-dark d-flex align-items-center" id="modalEditProfileLabel">
                    <i class="fas fa-user-cog me-2 text-primary"></i>ตั้งค่าบัญชีผู้ใช้งาน
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- ฟอร์มแก้ไขข้อมูล -->
            <form action="{{ url('/auth/profile/update') }}" method="POST" enctype="multipart/form-data"
                id="formEditProfile">
                @csrf
                <div class="modal-body p-3 p-sm-4 bg-white">
                    <!-- ส่วนที่ 1: รูปโปรไฟล์ (Circular Avatar + Camera Upload Button) -->
                    <div class="text-center mb-3">
                        <div class="position-relative d-inline-block">
                            @php
                                $userAvatar = session('profile_picture');
                                if ($userAvatar) {
                                    if (session('role') === 'student') {
                                        if (!str_contains($userAvatar, 'student')) {
                                            $userAvatar = str_replace(
                                                'profile_image/',
                                                'profile_image/student/',
                                                $userAvatar,
                                            );
                                        }
                                    } elseif (!str_contains($userAvatar, 'teacherandofficer')) {
                                        $userAvatar = str_replace(
                                            'profile_image/',
                                            'profile_image/teacherandofficer/',
                                            $userAvatar,
                                        );
                                    }
                                }
                                $hasRealAvatar = !empty($userAvatar) && file_exists(public_path($userAvatar));
                            @endphp
                            <div class="rounded-circle overflow-hidden border border-2 border-primary-subtle shadow-sm mx-auto"
                                style="width: 96px; height: 96px; background-color: #f8fafc;">
                                <img id="editProfilePreview" src="{{ $hasRealAvatar ? asset($userAvatar) : '#' }}"
                                    alt="Avatar" class="w-100 h-100"
                                    style="object-fit: cover; {{ $hasRealAvatar ? '' : 'display: none;' }}">
                                <div id="editProfilePlaceholder"
                                    class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary"
                                    style="{{ $hasRealAvatar ? 'display: none;' : '' }}">
                                    <i class="fas fa-user fa-3x" style="color: #94a3b8;"></i>
                                </div>
                            </div>
                            <button type="button" id="btnEditProfileTriggerUpload"
                                class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 shadow d-flex align-items-center justify-content-center"
                                style="width: 36px; height: 36px; cursor: pointer; border: 2px solid #ffffff;"
                                title="เปลี่ยนรูปโปรไฟล์">
                                <i class="fas fa-camera text-white" style="font-size: 13px;"></i>
                            </button>
                            <input type="file" id="editProfileFileInput" name="profile_picture" accept="image/*"
                                class="d-none image-crop">
                            <input type="hidden" id="editProfileRemovePic" name="remove_profile_picture"
                                value="0">
                        </div>

                        <!-- ปุ่มล้างรูปภาพโปรไฟล์ (จะแสดงเมื่อมีรูปภาพอยู่เท่านั้น) -->
                        <div class="mt-2" id="editProfileClearPicWrapper"
                            style="{{ $hasRealAvatar ? '' : 'display: none;' }}">
                            <button type="button" id="btnEditProfileClearPic"
                                class="btn btn-sm btn-outline-danger rounded-3 px-3 py-1 shadow-2xs"
                                style="font-size: 12px; font-weight: 500;">
                                <i class="fas fa-trash-alt me-1"></i> ล้างรูปภาพ
                            </button>
                        </div>
                        <div class="small text-muted mt-2" style="font-size: 11.5px;">
                            <i class="fas fa-info-circle me-1"></i>แตะที่ไอคอนกล้องเพื่อเปลี่ยนรูปโปรไฟล์ (JPG, PNG,
                            WebP ไม่เกิน 5MB)
                        </div>
                    </div>

                    <!-- ส่วนที่ 2: ฟิลด์ข้อมูลบัญชี -->
                    <div class="row g-3">
                        <!-- ชื่อผู้ใช้งาน (Username) -->
                        <div class="col-12">
                            @if (session('role') === 'student')
                                <label for="profileUsernameInput"
                                    class="form-label fw-medium small mb-1 text-secondary">
                                    <i class="fas fa-id-card me-1 text-primary"></i>รหัสนักศึกษา (Student ID)
                                </label>
                                <input type="text" class="form-control bg-light text-muted"
                                    id="profileUsernameInput"
                                    value="{{ session('student_id') ?? session('username') }}" readonly
                                    style="cursor: not-allowed;">
                                <span class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-lock me-1"></i>รหัสนักศึกษาใช้สำหรับเข้าสู่ระบบ
                                    (ไม่สามารถแก้ไขได้)
                                </span>
                            @else
                                <label for="profileUsernameInput"
                                    class="form-label fw-medium small mb-1 text-secondary">
                                    <i class="fas fa-user me-1 text-primary"></i>ชื่อผู้ใช้งาน (Username) <span
                                        class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="profileUsernameInput" name="username"
                                    value="{{ session('username') }}" required maxlength="50">
                                <span class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>สามารถตั้งชื่อผู้ใช้ใหม่ได้
                                    (ห้ามซ้ำกับผู้อื่น)
                                </span>
                            @endif
                        </div>

                        <!-- เบอร์โทรศัพท์ (Phone) -->
                        <div class="col-12">
                            <label for="profilePhoneInput" class="form-label fw-medium small mb-1">
                                <i class="fas fa-phone-alt me-1 text-primary"></i>เบอร์โทรศัพท์ (10 หลัก)
                            </label>
                            @php
                                $cleanPhone = preg_replace('/[^0-9]/', '', session('phone', ''));
                                if (strlen($cleanPhone) > 10) {
                                    $cleanPhone = substr($cleanPhone, 0, 10);
                                }
                            @endphp
                            <input type="tel" class="form-control" id="profilePhoneInput" name="phone"
                                value="{{ $cleanPhone }}" maxlength="10"
                                inputmode="numeric"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                        </div>

                        <!-- อีเมล (Email) - นักศึกษาห้ามแก้ / อาจารย์และเจ้าหน้าที่แก้ได้ -->
                        <div class="col-12" id="boxProfileEmail">
                            <label for="profileEmailInput" class="form-label fw-medium small mb-1">
                                <i class="fas fa-envelope me-1 text-primary"></i>อีเมล
                            </label>
                            @if (session('role') === 'student')
                                <input type="email" class="form-control bg-light text-muted" id="profileEmailInput"
                                    value="{{ session('email') }}" readonly style="cursor: not-allowed;">
                                <div class="text-danger mt-1 d-flex align-items-center gap-1"
                                    style="font-size: 11.5px;">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>นักศึกษาไม่สามารถแก้ไขอีเมลได้
                                        หากต้องการเปลี่ยนแปลงกรุณาติดต่อเจ้าหน้าที่</span>
                                </div>
                            @else
                                <input type="email"
                                    class="form-control @if (session('profile_error') && session('result') === 'duplicate' && str_contains(session('message') ?? '', 'อีเมล')) is-invalid @endif"
                                    id="profileEmailInput" name="email"
                                    value="{{ session('profile_error') ? old('email', session('email')) : session('email') }}">
                                <div id="profileEmailFeedback">
                                    @if (session('profile_error') && session('result') === 'duplicate' && str_contains(session('message') ?? '', 'อีเมล'))
                                        <div class="invalid-feedback d-block fw-semibold mt-1"
                                            id="profileEmailErrorMsg" style="font-size: 11.5px;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ session('message') }}
                                        </div>
                                    @else
                                        <span class="text-muted" id="profileEmailHelpText" style="font-size: 11px;">
                                            <i class="fas fa-check-circle text-success me-1"></i>อาจารย์ เจ้าหน้าที่
                                            และผู้ดูแลระบบ สามารถแก้ไขอีเมลติดต่อได้ (ห้ามใช้อีเมลซ้ำกับผู้อื่น)
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- [บล็อกการตั้งค่าแจ้งเตือน: ปุ่มเปิด-ปิด อีเมลแจ้งเตือนเมื่อเข้าสู่ระบบสำหรับนักศึกษา] --}}
                        {{-- • ออกแบบรองรับการแสดงผลทุกหน้าจอ (Responsive: มือถือ ไอแพด คอมพิวเตอร์) --}}
                        @if (session('role') === 'student')
                            <div class="col-12">
                                <div class="p-2 p-sm-3 rounded-3 border bg-light d-flex align-items-center justify-content-between gap-3"
                                    style="border-color: #e2e8f0 !important;">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center"
                                            style="width: 38px; height: 38px; font-size: 16px; flex-shrink: 0;">
                                            <i class="fas fa-shield-alt"></i>
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-semibold text-dark small d-block mb-0"
                                                for="switchNotifyLoginMail" style="cursor: pointer; font-size: 13px;">
                                                แจ้งเตือนทางอีเมลเมื่อเข้าสู่ระบบ
                                            </label>
                                            <span class="text-muted d-block"
                                                style="font-size: 11px; line-height: 1.35;">
                                                ส่งอีเมลแจ้งเตือนทุกครั้งที่มีการเข้าสู่ระบบเพื่อความปลอดภัย
                                            </span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 fs-5">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            id="switchNotifyLoginMail" name="notify_login_mail" value="1"
                                            {{ session('notify_login_mail', 1) == 1 ? 'checked' : '' }}
                                            style="cursor: pointer;">
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- ส่วนที่ 3: แถบพับเปลี่ยนรหัสผ่าน (Password Accordion) -->
                        <div class="col-12">
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center"
                                    data-bs-toggle="collapse" data-bs-target="#profilePasswordCollapse"
                                    style="cursor: pointer;" aria-expanded="false">
                                    <div class="fw-semibold text-dark small">
                                        <i class="fas fa-key text-warning me-1"></i> เปลี่ยนรหัสผ่าน
                                        (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)
                                    </div>
                                    <i class="fas fa-chevron-down text-secondary" style="font-size: 12px;"></i>
                                </div>

                                <div class="collapse mt-3" id="profilePasswordCollapse">
                                    <div class="row g-2">
                                        <div class="col-12 col-sm-6">
                                            <label for="profileNewPass"
                                                class="form-label small fw-medium text-secondary mb-1">รหัสผ่านใหม่</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="profileNewPass"
                                                    name="password"
                                                    minlength="8" autocomplete="new-password">
                                                <button type="button"
                                                    class="btn btn-outline-secondary btn-toggle-pass"
                                                    data-target="#profileNewPass" tabindex="-1">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label for="profileConfirmPass"
                                                class="form-label small fw-medium text-secondary mb-1">ยืนยันรหัสผ่านใหม่</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="profileConfirmPass"
                                                    name="password_confirmation"
                                                    minlength="8" autocomplete="new-password">
                                                <button type="button"
                                                    class="btn btn-outline-secondary btn-toggle-pass"
                                                    data-target="#profileConfirmPass" tabindex="-1">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- แถบตรวจสอบเงื่อนไขความปลอดภัยของรหัสผ่านแบบ Real-time (ดีไซน์มินิมอล ชิปเรียบหรู ไม่ซ้อนกล่อง) --}}
                                        <div class="col-12 mt-2 pt-1">
                                            <div class="d-flex flex-wrap gap-2 align-items-center"
                                                id="profilePassCriteria">
                                                <span class="pw-crit-chip" id="critLength">
                                                    <i class="far fa-circle me-1"></i>8 ตัวขึ้นไป
                                                </span>
                                                <span class="pw-crit-chip" id="critNumber">
                                                    <i class="far fa-circle me-1"></i>มีตัวเลข
                                                </span>
                                                <span class="pw-crit-chip" id="critSpecial">
                                                    <i class="far fa-circle me-1"></i>มีอักขระพิเศษ
                                                </span>
                                                <span class="pw-crit-chip" id="critMatch">
                                                    <i class="far fa-circle me-1"></i>รหัสผ่านตรงกัน
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ท้าย Modal -->
                <div class="modal-footer bg-light border-top py-2 px-3 px-sm-4" style="border-color: #e4e4e7 !important;">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal"
                        style="border-radius: 8px; color: #3f3f46;">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm"
                        style="border-radius: 8px; font-weight: 500;">
                        <i class="fas fa-save me-1"></i> บันทึกข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    /* ========================================================
 * บล็อกการทำงาน: สไตล์ชิปเงื่อนไขความปลอดภัยรหัสผ่าน (Password Criteria Chips)
 * ลำดับการทำงาน:
 * 1. แสดงเป็นชิปเม็ดมนแบบ Modern Tag (Pill) สบายตา กลืนไปกับฟอร์ม ไม่ซ้อนกรอบกล่อง
 * 2. เมื่อผ่านเงื่อนไข (.valid) จะเปลี่ยนสีพื้นเป็นเขียวมิ้นต์ (#ecfdf5) และขอบ/ตัวหนังสือเป็นเขียวเข้ม (#059669)
 * ======================================================== */
    .pw-crit-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 20px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 500;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease;
        line-height: 1.4;
    }

    .pw-crit-chip i {
        font-size: 10px;
        transition: transform 0.2s ease;
    }

    .pw-crit-chip.valid {
        background-color: #ecfdf5 !important;
        border-color: #a7f3d0 !important;
        color: #059669 !important;
        box-shadow: 0 1px 3px rgba(16, 185, 129, 0.12);
    }

    .pw-crit-chip.valid i {
        color: #059669 !important;
    }
</style>

<script>
    /* ========================================================
     * บล็อกการทำงาน: สคริปต์จัดการ Modal แก้ไขโปรไฟล์และระบบรหัสผ่าน
     * ลำดับการทำงาน:
     * 1. ฟังก์ชันคลิกปุ่มสลับการมองเห็นรหัสผ่าน (Show/Hide Password Toggle)
     * 2. ตรวจสอบเงื่อนไขความปลอดภัยรหัสผ่านแบบ Real-time (ความยาว 8 ตัว, ตัวเลข, อักขระพิเศษ, ตรงกัน)
     * 3. เปิด Modal และกางแถบเปลี่ยนรหัสผ่านให้อัตโนมัติหากมีข้อผิดพลาดส่งกลับมาจากระบบ
     * ======================================================== */
    document.addEventListener("DOMContentLoaded", function() {
        // 1. ปุ่มเปิด/ปิดการมองเห็นรหัสผ่าน
        document.querySelectorAll('.btn-toggle-pass').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const targetSelector = this.getAttribute('data-target');
                const targetInput = document.querySelector(targetSelector);
                if (!targetInput) return;
                const icon = this.querySelector('i');
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    if (icon) {
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    }
                } else {
                    targetInput.type = 'password';
                    if (icon) {
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                }
            });
        });

        // 2. Real-time Password Checklist
        const newPassInput = document.getElementById('profileNewPass');
        const confirmPassInput = document.getElementById('profileConfirmPass');
        const badgeLength = document.getElementById('critLength');
        const badgeNumber = document.getElementById('critNumber');
        const badgeSpecial = document.getElementById('critSpecial');
        const badgeMatch = document.getElementById('critMatch');

        function updateBadgeStatus(badge, isValid) {
            if (!badge) return;
            const icon = badge.querySelector('i');
            if (isValid) {
                badge.className = 'pw-crit-chip valid';
                if (icon) {
                    icon.className = 'fas fa-check-circle me-1';
                }
            } else {
                badge.className = 'pw-crit-chip';
                if (icon) {
                    icon.className = 'far fa-circle me-1';
                }
            }
        }

        function evaluatePasswordSecurity() {
            if (!newPassInput) return;
            const val = newPassInput.value;
            const confirmVal = confirmPassInput ? confirmPassInput.value : '';

            const hasLength = val.length >= 8;
            const hasNumber = /[0-9]/.test(val);
            const hasSpecial = /[\W_]/.test(val);
            const hasMatch = val.length > 0 && val === confirmVal;

            updateBadgeStatus(badgeLength, hasLength);
            updateBadgeStatus(badgeNumber, hasNumber);
            updateBadgeStatus(badgeSpecial, hasSpecial);
            updateBadgeStatus(badgeMatch, hasMatch);
        }

        if (newPassInput) newPassInput.addEventListener('input', evaluatePasswordSecurity);
        if (confirmPassInput) confirmPassInput.addEventListener('input', evaluatePasswordSecurity);

        const editModalEl = document.getElementById('modalEditProfile');

        // [บล็อก: รีเซ็ตค่าและลบข้อความ Error ใน Modal ตั้งค่าโปรไฟล์เมื่อกดปิดหรือเริ่มพิมพ์ใหม่]
        // ทำงานก่อน: เมื่อผู้ใช้กดปิด Modal หรือพิมพ์แก้ไขข้อมูล
        // ทำงานต่อ: ลบก้อนข้อความ Error สีแดงทิ้ง และนำข้อความแนะนำสีเขียวกลับมาแสดง
        function resetProfileEmailFeedback() {
            const emailInput = document.getElementById('profileEmailInput');
            if (emailInput) {
                emailInput.classList.remove('is-invalid');
            }
            const errorMsg = document.getElementById('profileEmailErrorMsg');
            if (errorMsg) {
                errorMsg.remove();
            }
            const feedbackBox = document.getElementById('profileEmailFeedback');
            if (feedbackBox && !document.getElementById('profileEmailHelpText')) {
                feedbackBox.innerHTML =
                    '<span class="text-muted" id="profileEmailHelpText" style="font-size: 11px;"><i class="fas fa-check-circle text-success me-1"></i>อาจารย์ เจ้าหน้าที่ และผู้ดูแลระบบ สามารถแก้ไขอีเมลติดต่อได้ (ห้ามใช้อีเมลซ้ำกับผู้อื่น)</span>';
            }
        }

        const emailInputEl = document.getElementById('profileEmailInput');
        if (emailInputEl && !emailInputEl.hasAttribute('readonly')) {
            emailInputEl.addEventListener('input', function() {
                resetProfileEmailFeedback();
            });
        }

        if (editModalEl) {
            editModalEl.addEventListener('hidden.bs.modal', function() {
                const emailInput = document.getElementById('profileEmailInput');
                if (emailInput && !emailInput.hasAttribute('readonly')) {
                    emailInput.value = "{{ session('email') }}";
                    resetProfileEmailFeedback();
                }
                const phoneInput = document.getElementById('profilePhoneInput');
                if (phoneInput) {
                    let cleanPhone = "{{ session('phone') }}".replace(/[^0-9]/g, '').slice(0, 10);
                    phoneInput.value = cleanPhone;
                    phoneInput.classList.remove('is-invalid');
                }
                const usernameInput = document.getElementById('profileUsernameInput');
                if (usernameInput) {
                    usernameInput.value = "{{ session('username') }}";
                    usernameInput.classList.remove('is-invalid');
                }
            });
        }

        // [บล็อก: เปิด Modal ตั้งค่าโปรไฟล์อัตโนมัติเฉพาะเมื่อเกิด Error จากฟอร์มโปรไฟล์เท่านั้น (ไม่เด้งชนกับหน้าจัดการอาจารย์)]
        @if (session('profile_error') && (session('result') === 'duplicate' || session('result') === 'false'))
            if (editModalEl && typeof bootstrap !== 'undefined') {
                const modalInstance = new bootstrap.Modal(editModalEl);
                modalInstance.show();

                @if (str_contains(session('message') ?? '', 'รหัสผ่าน'))
                    const collapseEl = document.getElementById('profilePasswordCollapse');
                    if (collapseEl) {
                        const bsCollapse = new bootstrap.Collapse(collapseEl, {
                            show: true
                        });
                    }
                @endif
            }
        @endif
    });
</script>
