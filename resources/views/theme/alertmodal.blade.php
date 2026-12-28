<!-- =========================================================
     ระบบ Modal กล่องแจ้งเตือนยืนยันการตัดสินใจ (theme/alert.blade.php)
     ครอบคลุม: ยืนยันออกจากระบบ, ยืนยันลบข้อมูล, และยืนยันเปลี่ยนสถานะ/การกระทำสำคัญ
     ดีไซน์: สบายตา โปร่งโล่ง ข้อความกระชับ อยู่ตรงกลางจอเด่นชัด
     ========================================================= -->
<style>
    .alert-i-con {
        margin-bottom: 2rem !important;
    }
    .alert-btn {
        gap: 1rem !important;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
    }
    .alert-btn .btn {
        min-width: 130px;
        white-space: nowrap;
        height: auto !important;
        font-weight: 500;
    }
    @media (max-width: 575.98px) {
        .alert-i-con {
            margin-bottom: 1.25rem !important;
        }
        #modalLogout .modal-body,
        #modalDel .modal-body,
        #modalConfirmAction .modal-body,
        #modalConfirmSaveData .modal-body {
            padding: 1.25rem 1rem 1.5rem !important;
        }
        .alert-btn {
            gap: 0.6rem !important;
        }
        .alert-btn .btn {
            flex: 1 1 0;
            min-width: 0;
            white-space: normal;
            min-height: 44px;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
        }
    }
</style>
<!-- 1. Modal ยืนยันออกจากระบบ -->
<div class="modal fade" id="modalLogout" tabindex="-1" aria-labelledby="modalLogoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-body text-center p-4 pt-4 pb-5">
                <div class="alert-i-con">
                    <div class="d-inline-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle shadow-sm"
                         style="width: 76px; height: 76px; font-size: 30px;">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-3 fs-5" id="modalLogoutLabel">
                    ยืนยันการออกจากระบบ?
                </h4>
                <p class="text-muted small" style="margin-bottom: 2rem !important">
                    คุณต้องการออกจากระบบใช่หรือไม่
                </p>
                <div class="d-flex justify-content-center alert-btn">
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal">
                        ยกเลิก
                    </button>
                    <a href="{{ url('auth/logout') }}" class="btn btn-danger rounded-3 px-4 py-2 shadow-sm">
                        <i class="fas fa-sign-out-alt me-1"></i> ออก
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal ยืนยันการลบข้อมูล (เชื่อมกับ deleteinfotable.js อัตโนมัติ) -->
<div class="modal fade" id="modalDel" tabindex="-1" aria-labelledby="modalDelLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-body text-center p-4 pt-4 pb-5">
                <div class="alert-i-con">
                    <div class="d-inline-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle shadow-sm"
                         style="width: 76px; height: 76px; font-size: 30px;">
                         <i class="fas fa-trash-alt"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-3 fs-5" id="modalDelLabel">
                    ยืนยันการลบข้อมูล?
                </h4>
                <p class="text-muted small text-break" style="margin-bottom: 2rem !important">
                    ต้องการลบข้อมูล <strong class="text-danger text-break" id="del_name"></strong> ใช่หรือไม่
                </p>
                <div class="d-flex justify-content-center alert-btn">
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal">
                        ยกเลิก
                    </button>
                    <a id="btnConfirmDelete" href="#" class="btn btn-danger rounded-3 px-4 py-2 shadow-sm">
                        <i class="fas fa-trash-alt me-1"></i> ลบ
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. Modal กลางยืนยันการกระทำสำคัญ / เปิด-ปิดสถานะ (Action Confirmation Modal) -->
<div class="modal fade" id="modalConfirmAction" tabindex="-1" aria-labelledby="modalConfirmActionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-body text-center p-4 pt-4 pb-5">
                <div class="alert-i-con">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle shadow-sm"
                         id="confirmActionIconBox"
                         style="width: 76px; height: 76px; font-size: 30px;">
                        <i class="fas fa-question-circle" id="confirmActionIcon"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-3 fs-5" id="modalConfirmActionLabel">
                    ยืนยันการทำรายการ?
                </h4>
                <p class="text-muted small text-break" style="margin-bottom: 2rem !important" id="confirmActionMessage">
                    คุณต้องการดำเนินการใช่หรือไม่
                </p>
                <div class="d-flex justify-content-center alert-btn">
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal">
                        ยกเลิก
                    </button>
                    <a id="btnConfirmActionSubmit" href="#" class="btn btn-primary rounded-3 px-4 py-2 shadow-sm">
                        ยืนยัน
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. Modal กลางยืนยันการบันทึกข้อมูลนำเข้าสู่ระบบ (Data Import Confirmation Modal) -->
<div class="modal fade" id="modalConfirmSaveData" tabindex="-1" aria-labelledby="modalConfirmSaveDataLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-body text-center p-4 pt-4 pb-5">
                <div class="alert-i-con">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm"
                         id="confirmSaveDataIconBox"
                         style="width: 76px; height: 76px; font-size: 32px;">
                        <i id="confirmSaveDataIcon" class="fas fa-check-circle"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-2 fs-5" id="modalConfirmSaveDataLabel">
                    ยืนยันการบันทึกข้อมูล?
                </h4>
                <div class="text-muted small mb-4 text-break" id="confirmSaveDataMessage" style="margin-bottom: 2rem !important">
                    <!-- ข้อความและคำเตือนจำนวนข้อผิดพลาดจะถูกเติมผ่าน JavaScript -->
                </div>
                <div class="d-flex justify-content-center alert-btn">
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2" data-bs-dismiss="modal" id="btnCancelSaveData">
                        ยกเลิก
                    </button>
                    <button type="button" id="btnExecuteSaveData" class="btn btn-success rounded-3 px-4 py-2 shadow-sm">
                        <i class="fas fa-save me-1"></i> ยืนยันการบันทึก
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // ดักฟังการเรียกใช้ Modal ยืนยันการกระทำทั่วไป (modalConfirmAction)
    $(document).ready(function() {
        $('#modalConfirmAction').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            if (!button.length) return;

            const title = button.data('title') || 'ยืนยันการทำรายการ?';
            const message = button.data('message') || 'คุณต้องการดำเนินการใช่หรือไม่';
            const url = button.data('url') || '#';
            const btnText = button.data('btn-text') || 'ยืนยัน';
            const btnClass = button.data('btn-class') || 'btn-primary';
            const iconClass = button.data('icon') || 'fas fa-question-circle';
            const iconBoxClass = button.data('icon-box') || 'bg-primary-subtle text-primary';

            $('#modalConfirmActionLabel').text(title);
            $('#confirmActionMessage').html(message);
            $('#btnConfirmActionSubmit')
                .attr('href', url)
                .html(btnText)
                .removeClass()
                .addClass('btn rounded-3 px-4 py-2 shadow-sm ' + btnClass);

            $('#confirmActionIcon').removeClass().addClass(iconClass);
            $('#confirmActionIconBox').removeClass().addClass('d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm ' + iconBoxClass);
        });

        // [บล็อก ฟังก์ชันเรียกใช้ Modal ยืนยันการทำรายการแบบ Callback (แทน confirm() ดั้งเดิม)]
        // • ทำงาน: ตั้งค่าหัวข้อ, ข้อความ, ปุ่ม, และสีไอคอน จากนั้นแสดง Modal สวยงามแทน Alert สีเทาของเบราว์เซอร์
        // • ถัดไป: เมื่อผู้ใช้กดปุ่มยืนยัน จะรันฟังก์ชัน onConfirm() ที่ส่งเข้ามา
        window.showConfirmActionModal = function(options) {
            options = options || {};
            const title = options.title || 'ยืนยันการทำรายการ?';
            const message = options.message || 'คุณต้องการดำเนินการใช่หรือไม่';
            const btnText = options.btnText || 'ยืนยัน';
            const btnClass = options.btnClass || 'btn-primary';
            const iconClass = options.iconClass || 'fas fa-question-circle';
            const iconBoxClass = options.iconBoxClass || 'bg-primary-subtle text-primary';
            const onConfirm = options.onConfirm || null;

            $('#modalConfirmActionLabel').text(title);
            $('#confirmActionMessage').html(message);

            const $btn = $('#btnConfirmActionSubmit');
            $btn.html(btnText)
                .removeClass()
                .addClass('btn rounded-3 px-4 py-2 shadow-sm ' + btnClass)
                .removeAttr('href')
                .off('click');

            if (typeof onConfirm === 'function') {
                $btn.on('click', function(e) {
                    e.preventDefault();
                    const modalEl = document.getElementById('modalConfirmAction');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modalInstance.hide();
                    onConfirm();
                });
            }

            $('#confirmActionIcon').removeClass().addClass(iconClass);
            $('#confirmActionIconBox').removeClass().addClass('d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm ' + iconBoxClass);

            const modalEl = document.getElementById('modalConfirmAction');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        };
    });
</script>
