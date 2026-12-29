/**
 * ==============================================================================
 * ไฟล์สคริปต์: page_preview_info_add_studentandproject.js
 * ที่ตั้ง: public/js/student/page_preview_info_add_studentandproject.js
 * คำอธิบาย: จัดการระบบอัปโหลดไฟล์ CSV นักศึกษา, ตรวจสอบ (Live Preview),
 *           และบันทึกข้อมูลนักศึกษาพร้อมกลุ่มโครงงานเข้าสู่ฐานข้อมูล
 * ==============================================================================
 */

// ==============================================================================
// ก้อนที่ 1: การตั้งค่า (CONFIG) และตัวแปรสถานะระบบ (STATE MANAGEMENT)
// ==============================================================================
// อ่านค่า Config ที่ส่งต่อมาจาก Blade (ถ้าไม่มีให้ใช้ค่า URL มาตรฐานของระบบ)
const studentPreviewConfig = window.STUDENT_PREVIEW_CONFIG || {
    previewUrl: '/pc-csmju/admin/student/import/preview',
    storeUrl: '/pc-csmju/admin/student/import/store',
    redirectUrl: '/pc-csmju/admin/student',
    csrfToken: $('meta[name="csrf-token"]').attr('content') || ''
};

// ตัวแปรเก็บไฟล์และข้อมูลที่อ่านได้จากไฟล์ CSV
let selectedCsvFile = null;      // เก็บ Object File ที่ผู้ใช้เลือก
let globalParsedData = null;     // เก็บก้อน JSON ข้อมูลนักศึกษาและโครงงานที่แปลงแล้ว
window.globalParsedData = null;

// คีย์สำหรับจัดการ Session ใน Browser ป้องกันข้อมูลหายเมื่อกด Refresh (F5)
    const PREVIEW_SESSION_KEY = 'STUDENT_PREVIEW_SESSION_DATA';
    const PREVIEW_TAB_KEY = 'STUDENT_PREVIEW_ACTIVE_TAB';

    /**
     * ฟังก์ชันบันทึกสถานะพรีวิวลง sessionStorage ในเบราว์เซอร์
     * (คงอยู่ตลอดการรีเฟรชหน้าจอ F5 แต่จะถูกล้างเมื่อปิดแท็บ หรือกดเลือกไฟล์ใหม่ หรือคลิกไปหน้าอื่น)
     */
    function persistPreviewSession() {
        const dataToSave = globalParsedData || window.globalParsedData;
        if (dataToSave) {
            try {
                sessionStorage.setItem(PREVIEW_SESSION_KEY, JSON.stringify(dataToSave));
                window.globalParsedData = dataToSave;
            } catch (e) {
                console.warn('Cannot persist preview session to sessionStorage:', e);
            }
        } else {
            sessionStorage.removeItem(PREVIEW_SESSION_KEY);
            window.globalParsedData = null;
        }
    }
    window.persistPreviewSession = persistPreviewSession;

    /**
     * ฟังก์ชันล้างข้อมูลพรีวิวออกจาก Session
     */
    function clearPreviewSession() {
        sessionStorage.removeItem(PREVIEW_SESSION_KEY);
        sessionStorage.removeItem(PREVIEW_TAB_KEY);
        globalParsedData = null;
        window.globalParsedData = null;
        selectedCsvFile = null;
    }
    window.clearPreviewSession = clearPreviewSession;

    /**
     * ตรวจสอบและกู้คืนข้อมูลพรีวิวจาก sessionStorage เมื่อเปิดหรือรีเฟรชหน้าจอ
     */
    function restorePreviewSessionIfExists() {
        const saved = sessionStorage.getItem(PREVIEW_SESSION_KEY);
        if (!saved) return false;

        try {
            const parsed = JSON.parse(saved);
            if (parsed && (parsed.projects || parsed.students)) {
                globalParsedData = parsed;
                window.globalParsedData = parsed;
                const savedTab = sessionStorage.getItem(PREVIEW_TAB_KEY);
                if (savedTab) {
                    window.currentPreviewTab = savedTab;
                }
                renderLivePreview(globalParsedData);
                return true;
            }
        } catch (e) {
            console.warn('Failed to parse saved preview session:', e);
            clearPreviewSession();
        }
        return false;
    }
    window.restorePreviewSessionIfExists = restorePreviewSessionIfExists;

// ==============================================================================
// ก้อนที่ 2: สลับโหมดการเพิ่มข้อมูล (CSV Import VS กรอกข้อมูลทีละคน)
// ==============================================================================
/**
 * ฟังก์ชันสลับโหมดระหว่าง 'csv' (นำเข้าไฟล์), 'manual' (นักศึกษาใหม่), และ 'existing_student' (นักศึกษาเก่า)
 * @param {string} mode - 'csv', 'manual', หรือ 'existing_student'
 */
function switchAddMode(mode) {
    $('#mainStepTabs').removeClass('d-none');
    $('#btnBackPage').removeClass('d-none');
    $('#tabModeCsv, #tabModeManual, #tabModeExistingStudent').removeClass('active');
    $('#modeCsvContainer, #modeManualContainer, #modeExistingStudentContainer').addClass('d-none');

    if (mode === 'csv') {
        $('#tabModeCsv').addClass('active');
        $('#modeCsvContainer').removeClass('d-none');
    } else if (mode === 'existing_student') {
        $('#tabModeExistingStudent').addClass('active');
        $('#modeExistingStudentContainer').removeClass('d-none');
        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth(document.getElementById('modeExistingStudentContainer'));
        }
    } else {
        $('#tabModeManual').addClass('active');
        $('#modeManualContainer').removeClass('d-none');
    }
}
window.switchAddMode = switchAddMode; // เผื่อเรียกจาก onclick ใน Blade

// ==============================================================================
// ก้อนที่ 3: จัดการเลือกและลากวางไฟล์ CSV (แบบเรียบง่าย สไตล์เดียวกับอัปโหลดรูปภาพ)
// ==============================================================================
$(document).ready(function () {
    // กำหนดให้โหมดเริ่มต้นเป็น 'csv' (นำเข้าจากไฟล์) ให้มีเส้นใต้ Active สีน้ำเงินเสมอ
    switchAddMode('csv');

    // ตรวจสอบและกู้คืนข้อมูลพรีวิวอัตโนมัติหากมีการรีเฟรชหน้าจอ (F5) ข้อมูลจะไม่สูญหาย
    restorePreviewSessionIfExists();

    // 1. เคลียร์ค่า input file เมื่อถูกคลิก เพื่อให้เลือกไฟล์เดิมซ้ำได้เสมอ
    $(document).on('click', '#csvFileInput', function () {
        this.value = '';
    });

    // คลิกที่พื้นที่ว่างในกล่องเพื่อเปิด File Dialog
    $(document).on('click', '#csvDropzoneBox', function (e) {
        if ($(e.target).closest('label, button, a, input').length > 0) return;
        const input = document.getElementById('csvFileInput');
        if (input) input.click();
    });

    // 2. ดักฟังเมื่อเลือกไฟล์ผ่าน File Dialog ปกติ
    $(document).on('change', '#csvFileInput', function () {
        if (this.files && this.files.length > 0) {
            handleFileSelected(this.files[0]);
        }
    });

    // 3. ระบบ Drag & Drop เรียบง่าย (ต้อง e.preventDefault() ทุก event เพื่อกันเบราว์เซอร์เปิดไฟล์เอง)
    $(document).on('dragover dragenter', '#csvDropzoneBox', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('bg-white border-primary shadow');
    });

    $(document).on('dragleave', '#csvDropzoneBox', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('bg-white border-primary shadow');
    });

    $(document).on('drop', '#csvDropzoneBox', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('bg-white border-primary shadow');

        const dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length > 0) {
            handleFileSelected(dt.files[0]);
        }
    });

    /**
     * ตรวจสอบชนิดไฟล์ และอัปเดต UI แสดงชื่อไฟล์พร้อมขนาด
     * @param {File} file 
     */
    function handleFileSelected(file) {
        if (!file) return;
        const fileName = file.name.toLowerCase();
        if (!fileName.endsWith('.csv') && !fileName.endsWith('.txt')) {
            alert('กรุณาเลือกไฟล์ .csv หรือ .txt เท่านั้นครับ');
            const input = document.getElementById('csvFileInput');
            if (input) input.value = '';
            selectedCsvFile = null;
            $('#btnParseCsv').prop('disabled', true);
            return;
        }

        selectedCsvFile = file;
        $('#fileNameText').text(file.name);
        $('#fileSizeText').text((file.size / 1024).toFixed(1) + ' KB');
        $('#dropzonePrompt').addClass('d-none');
        $('#fileSelectedBadge').removeClass('d-none');
        $('#btnParseCsv').prop('disabled', false);
    }

    // ==============================================================================
    // ก้อนที่ 4: ส่งไฟล์ CSV ไปให้ CONTROLLER ทำการ PREVIEW ข้อมูล (AJAX)
    // ==============================================================================
    $(document).on('click', '#btnParseCsv', function () {
        const input = document.getElementById('csvFileInput');
        const fileToSend = selectedCsvFile || 
            (input && input.files && input.files.length > 0 ? input.files[0] : null);

        if (!fileToSend) {
            alert('กรุณาเลือกไฟล์ CSV ก่อนครับ');
            return;
        }

        // เตรียมข้อมูลส่งแบบ Multipart Form Data
        const formData = new FormData();
        formData.append('csv_file', fileToSend);
        formData.append('_token', studentPreviewConfig.csrfToken);

        // แสดงสถานะ Loading ให้ผู้ใช้เห็นชัดเจน
        const $btn = $(this);
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังอ่านและประมวลผลข้อมูล...');

        $.ajax({
            url: studentPreviewConfig.previewUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $btn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    globalParsedData = res;
                    window.globalParsedData = res;
                    renderLivePreview(res);
                } else {
                    alert(res.message || 'เกิดข้อผิดพลาดในการประมวลผลไฟล์');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(originalHtml);
                const msg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                alert(msg);
            }
        });
    });

    // ==============================================================================
    // ก้อนที่ 8: ฟังก์ชันช่วยเหลือในโหมดกรอกข้อมูลทีละคน (MANUAL FORM HELPERS)
    // ==============================================================================
    // 1. ซิงค์รหัสนักศึกษาเป็น Username และ Password ให้อัตโนมัติ (แต่ไม่ไปแตะปีที่ทำโครงงาน เพื่อรองรับนักศึกษาตกค้าง)
    $('#student_id').on('input', function () {
        const val = $(this).val();
        $('#username').val(val);
        $('#password').val(val);
        if (typeof updateCharCounter === 'function') {
            const usernameEl = document.getElementById('username');
            const passwordEl = document.getElementById('password');
            if (usernameEl) updateCharCounter(usernameEl);
            if (passwordEl) updateCharCounter(passwordEl);
        }
    });

    // 2. อัปโหลดรูปภาพโปรไฟล์ (รองรับทั้งคลิกปุ่มและคลิกพื้นที่กล่องรูป)
    $('#btnTriggerUpload, #avatarContainer').on('click', function (e) {
        e.stopPropagation();
        $('#profile_picture').click();
    });

    $('#profile_picture').on('change', function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                $('#imagePreview').attr('src', e.target.result).show();
                $('#avatarPlaceholder').hide();
            };
            reader.readAsDataURL(file);
        }
    });

    // 3. จัดการสลับโหมดกลุ่มโครงงาน (2 โหมด: เพิ่มเข้ากลุ่มเดิม / สร้างกลุ่มใหม่)
    function switchProjectMode(mode) {
        $('.project-mode-card').css({
            'border-color': '#cbd5e1',
            'background-color': '#ffffff'
        }).removeClass('active-mode');

        if (mode === 'create_new') {
            $('#cardModeCreate').css({
                'border-color': '#3b82f6',
                'background-color': '#eff6ff'
            }).addClass('active-mode');
            $('#boxJoinExisting').addClass('d-none');
            $('#boxCreateNew').removeClass('d-none');
        } else {
            // โหมดเริ่มต้น: join_existing
            $('#cardModeJoin').css({
                'border-color': '#3b82f6',
                'background-color': '#eff6ff'
            }).addClass('active-mode');
            $('#boxJoinExisting').removeClass('d-none');
            $('#boxCreateNew').addClass('d-none');
            updateExistingProjectsDropdown();
        }
    }

    // คลิกที่การ์ดเพื่อเลือกโหมด
    $('.project-mode-card').on('click', function (e) {
        if (!$(e.target).is('input[type="radio"]')) {
            const radio = $(this).find('input[name="project_mode"]');
            if (!radio.prop('checked')) {
                radio.prop('checked', true).trigger('change');
            }
        }
    });

    $('input[name="project_mode"]').on('change', function () {
        switchProjectMode($(this).val());
    });

    // [บล็อก: ซิงค์สถานะนักศึกษากับการเข้าถึงกลุ่มโครงงาน]
    // ทำงานก่อน: เมื่อโหลดหน้าเว็บหรือเมื่อผู้ใช้เปลี่ยนสถานะนักศึกษา
    // ทำงานต่อ: ปิด/เปิดโหมดสร้างกลุ่มใหม่ และกรองรายชื่อกลุ่มโครงงานเดิมให้ตรงตามสถานะ
    function syncProjectSectionWithStudentStatus() {
        const status = $('#status_student').val();
        const $section = $('#sectionProjectGroup');
        const $cardModeCreate = $('#cardModeCreate');
        const $modeCreateInput = $('#modeCreate');

        // แสดงหมวดข้อมูลกลุ่มและโครงงานเสมอ (นักศึกษาทุกสถานะรวมถึงขาดการติดต่อ สามารถเข้ากลุ่มโครงงานได้)
        $section.removeClass('d-none');

        if (status === 'passed') {
            // นักศึกษาที่ผ่านโครงงานแล้ว: ปิดโหมดสร้างกลุ่มใหม่ และบังคับเข้ากลุ่มเดิมที่สำเร็จแล้วเท่านั้น
            $cardModeCreate.addClass('opacity-50 pe-none');
            $modeCreateInput.prop('disabled', true);
            $('#modeJoin').prop('checked', true);
            switchProjectMode('join_existing');
        } else {
            // นักศึกษาที่กำลังทำโครงงาน หรือ ขาดการติดต่อ (missing): เปิดให้เข้ากลุ่มเดิมหรือเปิดกลุ่มได้ตามปกติ
            $cardModeCreate.removeClass('opacity-50 pe-none');
            $modeCreateInput.prop('disabled', false);
            let currentMode = $('input[name="project_mode"]:checked').val();
            if (currentMode !== 'create_new' && currentMode !== 'join_existing') {
                $('#modeJoin').prop('checked', true);
                currentMode = 'join_existing';
            }
            switchProjectMode(currentMode);
        }

        updateExistingProjectsDropdown();
    }

    // ผูก Event เมื่อเปลี่ยนสถานะนักศึกษา
    $('#status_student').on('change', function () {
        syncProjectSectionWithStudentStatus();
    });

    // ตรวจสอบและซิงค์การแสดงผลทันทีเมื่อโหลดหน้าเว็บ
    syncProjectSectionWithStudentStatus();

    // 4. ตัวกรองและแสดงรายชื่อกลุ่มโครงงานในโหมด "เพิ่มเข้ากลุ่มเดิม"
    function updateExistingProjectsDropdown() {
        const selectedYear = String($('#filter_project_year').val() || '').trim();
        const selectedType = String($('input[name="filter_project_type"]:checked').val() || 'project').trim().toLowerCase();
        const studentStatus = String($('#status_student').val() || 'doing').trim().toLowerCase();
        const $select = $('#existing_project_id');
        const $infoBox = $('#selectedProjectInfo');

        $select.empty();
        $infoBox.addClass('d-none').html('');

        const allProjects = Array.isArray(window.EXISTING_PROJECTS) ? window.EXISTING_PROJECTS : [];

        // กรองตามปี, ประเภทวิชา และความสอดคล้องกับสถานะนักศึกษา
        const filtered = allProjects.filter(function (p) {
            const pYear = String(p.project_year || '').trim();
            const pType = String(p.type || p.project_type || p.type_project || 'project').trim().toLowerCase();
            const pStatus = String(p.status_project || p.status || 'wait').trim().toLowerCase();

            const matchesYearAndType = (pYear === selectedYear) && (pType === selectedType);
            if (!matchesYearAndType) return false;

            if (studentStatus === 'passed') {
                // นักศึกษาที่ผ่านแล้ว: แสดงเฉพาะกลุ่มที่ผ่านแล้วเท่านั้น
                return ['success', 'completed', 'publish'].includes(pStatus);
            } else {
                // นักศึกษาที่กำลังทำ: แสดงเฉพาะกลุ่มที่กำลังทำอยู่ (ไม่รวมกลุ่มสำเร็จหรือยกเลิก)
                return ['wait', 'passed_50'].includes(pStatus) && pStatus !== 'cancel';
            }
        });

        if (filtered.length === 0) {
            $select.append('<option value="">ไม่พบกลุ่มโครงงานในปี พ.ศ. ' + selectedYear + ' สำหรับประเภทนี้</option>');
            if (window.initCustomSelectSmooth) {
                $select.next('.custom-select-wrapper').remove();
                window.initCustomSelectSmooth($select);
            }
            return;
        }

        $select.append('<option value="">กรุณาเลือกกลุ่มโครงงาน (' + filtered.length + ' กลุ่ม)</option>');

        filtered.forEach(function (p) {
            const titleTh = p.title_th || p.project_name_th || '';
            const titleEn = p.title_en || p.project_name_en || '';
            let displayTitle = titleTh || titleEn || ('กลุ่มโครงงานที่ ' + (p.project_no || p.id));
            if (displayTitle.length > 60) {
                displayTitle = displayTitle.substring(0, 57) + '...';
            }
            const count = p.members_count || p.member_count || 0;
            const optText = displayTitle + ' (สมาชิก ' + count + ' คน)';
            $select.append($('<option>', {
                value: p.id,
                text: optText
            }));
        });

        if (window.initCustomSelectSmooth) {
            $select.next('.custom-select-wrapper').remove();
            window.initCustomSelectSmooth($select);
        }
    }

    // เมื่อเปลี่ยนปีหรือเปลี่ยนประเภทวิชา ให้กรองรายชื่อกลุ่มโครงงานใหม่ทันที
    $('#filter_project_year').on('change', function () {
        updateExistingProjectsDropdown();
    });

    $('input[name="filter_project_type"]').on('change', function () {
        updateExistingProjectsDropdown();
    });

    // แสดงพรีวิวรายละเอียดสมาชิกเมื่อเลือกกลุ่มโครงงาน
    $('#existing_project_id').on('change', function () {
        const projectId = $(this).val();
        const $infoBox = $('#selectedProjectInfo');

        if (!projectId) {
            $infoBox.addClass('d-none').html('');
            return;
        }

        const allProjects = Array.isArray(window.EXISTING_PROJECTS) ? window.EXISTING_PROJECTS : [];
        const project = allProjects.find(p => String(p.id) === String(projectId));

        if (project) {
            const titleTh = (project.title_th || project.project_name_th) ? '<div><strong>ชื่อไทย:</strong> ' + (project.title_th || project.project_name_th) + '</div>' : '';
            const titleEn = (project.title_en || project.project_name_en) ? '<div><strong>ชื่ออังกฤษ:</strong> ' + (project.title_en || project.project_name_en) + '</div>' : '';
            const advisor = project.advisor_name ? '<div><strong>อาจารย์ที่ปรึกษา:</strong> ' + project.advisor_name + '</div>' : '';
            let membersList = 'ยังไม่มีสมาชิกในกลุ่ม';
            if (project.member_names && project.member_names.length > 0) {
                membersList = project.member_names.join(', ');
            }
            const count = project.members_count || project.member_count || 0;
            const members = '<div><strong>สมาชิกเดิม (' + count + ' คน):</strong> ' + membersList + '</div>';

            $infoBox.html(
                '<div class="text-primary fw-bold mb-1"><i class="fas fa-info-circle me-1"></i> รายละเอียดกลุ่มโครงงานเป้าหมาย</div>' +
                '<div class="text-secondary small ps-3" style="line-height: 1.6;">' +
                    titleTh + titleEn + advisor + members +
                '</div>'
            ).removeClass('d-none');
        } else {
            $infoBox.addClass('d-none').html('');
        }
    });

    // 5. สลับแสดงกล่องสถานประกอบการในโหมด "สร้างกลุ่มใหม่" เมื่อเลือกเป็นสหกิจ
    $('input[name="new_project_type"]').on('change', function () {
        if ($(this).val() === 'coop') {
            $('#boxNewCompany').removeClass('d-none');
        } else {
            $('#boxNewCompany').addClass('d-none');
        }
    });

    // [บล็อก: ป้องกันการเลือกอาจารย์ที่ปรึกษาซ้ำในตำแหน่งประธานและกรรมการ]
    // ทำงานก่อน: เมื่อผู้ใช้เลือก dropdown อาจารย์ในฟอร์มสร้างกลุ่มใหม่
    // ทำงานต่อ: หากพบว่าซ้ำจะแจ้งเตือนและรีเซ็ตค่ากลับเป็นค่าว่าง
    function validateTeacherSelection($changedEl) {
        const pres = $('#new_advisor_president_id').val();
        const com1 = $('#new_advisor_committee_1_id').val();
        const com2 = $('#new_advisor_committee_2_id').val();

        let isDuplicate = false;
        let duplicateMessage = '';

        if (pres && (pres === com1 || pres === com2)) {
            isDuplicate = true;
            duplicateMessage = 'อาจารย์ที่ปรึกษาประธานและกรรมการต้องไม่เป็นบุคคลเดียวกัน';
        } else if (com1 && com2 && com1 === com2) {
            isDuplicate = true;
            duplicateMessage = 'อาจารย์กรรมการ 1 และกรรมการ 2 ต้องไม่เป็นบุคคลเดียวกัน';
        }

        if (isDuplicate) {
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'อาจารย์ซ้ำกัน',
                    text: duplicateMessage,
                    confirmButtonColor: '#6366f1',
                    confirmButtonText: 'เข้าใจแล้ว'
                });
            } else {
                alert(duplicateMessage);
            }
            $changedEl.val('').trigger('change');
            if (window.initCustomSelectSmooth) {
                $changedEl.next('.custom-select-wrapper').remove();
                window.initCustomSelectSmooth($changedEl);
            }
        }
    }

    $('#new_advisor_president_id, #new_advisor_committee_1_id, #new_advisor_committee_2_id').on('change', function () {
        validateTeacherSelection($(this));
    });

    // ตรวจสอบอาจารย์ซ้ำในฟอร์มแท็บ 3 (สร้างกลุ่มโครงงานใหม่และดึงสมาชิก)
    function validateExistTeacherSelection($changedEl) {
        const pres = $('#exist_new_advisor_president_id').val();
        const com1 = $('#exist_new_advisor_committee_1_id').val();
        const com2 = $('#exist_new_advisor_committee_2_id').val();

        let isDuplicate = false;
        let duplicateMessage = '';

        if (pres && (pres === com1 || pres === com2)) {
            isDuplicate = true;
            duplicateMessage = 'อาจารย์ที่ปรึกษาประธานและกรรมการต้องไม่เป็นบุคคลเดียวกัน';
        } else if (com1 && com2 && com1 === com2) {
            isDuplicate = true;
            duplicateMessage = 'อาจารย์กรรมการ 1 และกรรมการ 2 ต้องไม่เป็นบุคคลเดียวกัน';
        }

        if (isDuplicate) {
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'อาจารย์ซ้ำกัน',
                    text: duplicateMessage,
                    confirmButtonColor: '#6366f1',
                    confirmButtonText: 'เข้าใจแล้ว'
                });
            } else {
                alert(duplicateMessage);
            }
            $changedEl.val('').trigger('change');
            if (window.initCustomSelectSmooth) {
                $changedEl.next('.custom-select-wrapper').remove();
                window.initCustomSelectSmooth($changedEl);
            }
        }
    }

    $('#exist_new_advisor_president_id, #exist_new_advisor_committee_1_id, #exist_new_advisor_committee_2_id').on('change', function () {
        validateExistTeacherSelection($(this));
    });

    // [บล็อก: ตรวจสอบความถูกต้องก่อนส่งฟอร์มแท็บ 3 (สร้างกลุ่มโครงงานและดึงสมาชิก)]
    // ทำงานก่อน: เมื่อผู้ใช้กดปุ่มบันทึกในแท็บ 3
    // ทำงานต่อ: ตรวจสอบชื่อโครงงานและต้องมีสมาชิกในตารางอย่างน้อย 1 คน
    $('#formAddProjectWithMembers').on('submit', function (e) {
        const titleTh = ($('#exist_new_project_title_th').val() || '').trim();
        if (!titleTh) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณากรอกชื่อโครงงาน',
                    text: 'กรุณาระบุชื่อโครงงาน (ภาษาไทย)',
                    confirmButtonText: 'ตกลง'
                });
            } else {
                alert('กรุณาระบุชื่อโครงงาน (ภาษาไทย)');
            }
            $('#exist_new_project_title_th').focus();
            return false;
        }

        const memberCount = $('#newProjectMembersContainer tr.project-member-row').length;
        if (memberCount === 0) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'ยังไม่มีสมาชิกในกลุ่มโครงงาน',
                    text: 'กรุณาเลือกนักศึกษาจาก Dropdown แล้วกดปุ่ม "+ เพิ่มเข้ากลุ่ม" อย่างน้อย 1 คน',
                    confirmButtonText: 'ตกลง'
                });
            } else {
                alert('กรุณาเลือกนักศึกษาจาก Dropdown แล้วกดปุ่ม "+ เพิ่มเข้ากลุ่ม" อย่างน้อย 1 คน');
            }
            return false;
        }
    });
});

// ==============================================================================
// ก้อนที่ 9: จัดการอาจารย์ที่ปรึกษาพิเศษในโหมดกรอกข้อมูล (DYNAMIC SPECIAL ADVISORS)
// ==============================================================================

/**
 * [บล็อก: ฟังก์ชันแสดง/ซ่อนกล่องแจ้งเตือนเมื่อไม่มีที่ปรึกษาพิเศษ]
 * ก่อนหน้า: มีการเพิ่มหรือลบแถวที่ปรึกษาพิเศษ
 * การทำงาน: นับจำนวนแถวใน #newSpecialAdvisorsContainer ถ้าเป็น 0 ให้แสดงกล่องแจ้งเตือนสีขาว/เทา
 * ถัดไป: อัปเดต UI ให้สอดคล้องกับสถานะปัจจุบัน
 */
function updateNewSpecialAdvisorEmptyNotice() {
    const rowCount = $('#newSpecialAdvisorsContainer .new-special-advisor-row').length;
    if (rowCount === 0) {
        $('#emptyNewSpecialAdvisorAlert').removeClass('d-none');
    } else {
        $('#emptyNewSpecialAdvisorAlert').addClass('d-none');
    }
}
window.updateNewSpecialAdvisorEmptyNotice = updateNewSpecialAdvisorEmptyNotice;

/**
 * [บล็อก: ฟังก์ชันเพิ่มแถวอาจารย์ที่ปรึกษาพิเศษแบบไดนามิก]
 * ก่อนหน้า: ผู้ใช้กดปุ่ม "+ เพิ่มที่ปรึกษาพิเศษ"
 * การทำงาน: สร้างการ์ดแถวใหม่ (รองรับ Responsive: มือถือเต็มกว้าง, ไอแพด/เดสก์ท็อป 2 คอลัมน์)
 *          ประกอบด้วย Dropdown รายชื่ออาจารย์และเจ้าหน้าที่ + ตัวเลือกบุคคลภายนอก, ช่องกรอกชื่อ และปุ่มลบ
 * ถัดไป: แปลงเป็น custom-select-smooth และรอรับค่า input
 */
function addNewSpecialAdvisorRow(data) {
    data = data || { name: '', admin_id: null, role: 'external' };
    const container = document.getElementById('newSpecialAdvisorsContainer');
    if (!container) return;

    $('#emptyNewSpecialAdvisorAlert').addClass('d-none');

    const rowId = 'new_sa_row_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
    const teachers = (window.TEACHERS_LIST && Array.isArray(window.TEACHERS_LIST)) ? window.TEACHERS_LIST : [];
    const teacherList = teachers.filter(t => t.role === 'teacher');
    const officerList = teachers.filter(t => t.role === 'officer');

    let teacherOptions = '';
    teacherList.forEach(function (t) {
        const isSel = (data.admin_id && String(data.admin_id) === String(t.id)) || (data.name && data.name === t.name);
        teacherOptions += `<option value="${t.name}" data-id="${t.id}" data-role="teacher" ${isSel ? 'selected' : ''}>${t.name} (อาจารย์)</option>`;
    });

    let officerOptions = '';
    officerList.forEach(function (t) {
        const isSel = (data.admin_id && String(data.admin_id) === String(t.id)) || (data.name && data.name === t.name);
        officerOptions += `<option value="${t.name}" data-id="${t.id}" data-role="officer" ${isSel ? 'selected' : ''}>${t.name} (เจ้าหน้าที่)</option>`;
    });

    const isExternal = (data.role === 'external' || !data.admin_id) && data.name;

    const rowHtml = `
        <div class="col-12 col-md-6 new-special-advisor-row" id="${rowId}">
            <div class="p-2 border rounded bg-white shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-secondary">
                        <i class="fas fa-user-tie me-1 text-primary"></i>ที่ปรึกษาพิเศษ
                    </span>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" onclick="removeNewSpecialAdvisorRow(this)" title="ลบที่ปรึกษาท่านนี้">
                        <i class="fas fa-trash-alt me-1"></i><span class="small">ลบ</span>
                    </button>
                </div>
                <div class="d-flex flex-column gap-2">
                    <select class="custom-select-smooth new-special-advisor-select" onchange="onNewSpecialAdvisorSelectChange(this)">
                        <option value="">เลือกอาจารย์/เจ้าหน้าที่ในระบบ</option>
                        <option value="_EXTERNAL_" data-id="" data-role="external" ${isExternal ? 'selected' : ''}>บุคคลภายนอก (พิมพ์ชื่อระบุเอง)</option>
                        <optgroup label="อาจารย์ในระบบ">
                            ${teacherOptions}
                        </optgroup>
                        <optgroup label="เจ้าหน้าที่ในระบบ">
                            ${officerOptions}
                        </optgroup>
                    </select>
                    <input type="text" name="new_special_advisor_name[]" class="form-control form-control-sm new-special-advisor-name" value="${data.name || ''}" oninput="onNewSpecialAdvisorNameInput(this)">
                    <input type="hidden" name="new_special_advisor_id[]" class="new-special-advisor-id" value="${data.admin_id || ''}">
                    <input type="hidden" name="new_special_advisor_role[]" class="new-special-advisor-role" value="${data.role || 'external'}">
                </div>
            </div>
        </div>
    `;

    $(container).append(rowHtml);

    // แปลง Select เป็น custom-select-smooth
    if (window.initCustomSelectSmooth) {
        window.initCustomSelectSmooth(document.getElementById(rowId));
    }
}
window.addNewSpecialAdvisorRow = addNewSpecialAdvisorRow;

/**
 * [บล็อก: ฟังก์ชันลบแถวอาจารย์ที่ปรึกษาพิเศษ]
 * ก่อนหน้า: ผู้ใช้กดปุ่มลบ (trash icon)
 * การทำงาน: ลบแถวออกจาก DOM พร้อม Animation จางหาย
 * ถัดไป: อัปเดตกล่องแจ้งเตือนสถานะว่างหากไม่มีที่ปรึกษาเหลืออยู่
 */
function removeNewSpecialAdvisorRow(btn) {
    $(btn).closest('.new-special-advisor-row').fadeOut(150, function () {
        $(this).remove();
        updateNewSpecialAdvisorEmptyNotice();
    });
}
window.removeNewSpecialAdvisorRow = removeNewSpecialAdvisorRow;

/**
 * [บล็อก: จัดการเมื่อเปลี่ยน Dropdown ที่ปรึกษาพิเศษ]
 * ก่อนหน้า: ผู้ใช้เลือกตัวเลือกใน Dropdown
 * การทำงาน: ซิงค์ค่าชื่อ, ID และ Role ใน input ซ่อน
 * ถัดไป: ซิงค์ Custom Select Wrapper ให้ไฮไลต์ตัวเลือกถูกต้อง
 */
function onNewSpecialAdvisorSelectChange(selectEl) {
    const $row = $(selectEl).closest('.new-special-advisor-row');
    const $opt = $(selectEl).find('option:selected');
    const val = selectEl.value;
    const role = $opt.attr('data-role') || 'external';
    const id = $opt.attr('data-id') || '';
    const $nameInput = $row.find('.new-special-advisor-name');
    const $idInput = $row.find('.new-special-advisor-id');
    const $roleInput = $row.find('.new-special-advisor-role');

    if (val === '_EXTERNAL_') {
        $idInput.val('');
        $roleInput.val('external');
        $nameInput.focus();
    } else if (val && id) {
        $nameInput.val(val);
        $idInput.val(id);
        $roleInput.val(role);
    } else {
        $idInput.val('');
        $roleInput.val('external');
    }

    if (window.syncCustomSelect) {
        window.syncCustomSelect(selectEl);
    }
}
window.onNewSpecialAdvisorSelectChange = onNewSpecialAdvisorSelectChange;

/**
 * [บล็อก: ตรวจจับเมื่อผู้ใช้พิมพ์ชื่อที่ปรึกษาพิเศษเอง]
 * ก่อนหน้า: ผู้ใช้พิมพ์ชื่อในช่อง Input
 * การทำงาน: ค้นหาชื่อใน TEACHERS_LIST อัตโนมัติ (ผ่าน findTeacherMatch)
 *          หากตรงกับอาจารย์ในระบบ จะผูก ID และเปลี่ยน Dropdown ให้อัตโนมัติ
 * ถัดไป: หากไม่ตรง จะกำหนดเป็นบุคคลภายนอก (role = 'external')
 */
function onNewSpecialAdvisorNameInput(inputEl) {
    const $row = $(inputEl).closest('.new-special-advisor-row');
    const nameVal = inputEl.value.trim();
    const $idInput = $row.find('.new-special-advisor-id');
    const $roleInput = $row.find('.new-special-advisor-role');
    const $select = $row.find('.new-special-advisor-select');

    // [บล็อก: ป้องกันการจับคู่กับอาจารย์/เจ้าหน้าที่ในระบบ เมื่อผู้ใช้เลือก "บุคคลภายนอก" (_EXTERNAL_) ไว้]
    if ($select.val() === '_EXTERNAL_') {
        $idInput.val('');
        $roleInput.val('external');
        return;
    }

    if (!nameVal) {
        $idInput.val('');
        $roleInput.val('external');
        $select.val('');
        if (window.syncCustomSelect) window.syncCustomSelect($select[0]);
        return;
    }

    if (typeof window.findTeacherMatch === 'function') {
        const found = window.findTeacherMatch(nameVal, ['teacher', 'officer']);
        if (found) {
            $idInput.val(found.id);
            $roleInput.val(found.role);
            $select.val(found.name);
            if (window.syncCustomSelect) window.syncCustomSelect($select[0]);
            return;
        }
    }

    $idInput.val('');
    $roleInput.val('external');
    $select.val('_EXTERNAL_');
    if (window.syncCustomSelect) window.syncCustomSelect($select[0]);
}
window.onNewSpecialAdvisorNameInput = onNewSpecialAdvisorNameInput;

// ==============================================================================
// ก้อนที่ 10: จัดการฟอร์มเพิ่มนักศึกษาเก่าเข้าโครงงาน (EXISTING STUDENT FORM - TAB 3)
// ==============================================================================

/**
 * [บล็อก: เพิ่มนักศึกษาเดิมที่เลือกเข้าสู่ตารางสมาชิกกลุ่มโครงงานใหม่ - แท็บ 3]
 * ก่อนหน้า: ผู้ใช้เลือกนักศึกษาจาก Dropdown #selectAddExistingMember แล้วกดปุ่ม "+ เพิ่มเข้ากลุ่ม"
 * การทำงาน: ตรวจสอบความถูกต้อง, ป้องกันการเลือกซ้ำ, เพิ่มแถวใหม่ลงใน #newProjectMembersContainer และจัดลำดับที่
 * ถัดไป: แสดงรายชื่อในตาราง และเปิดให้ลบออกได้หากต้องการเปลี่ยนใจ
 */
function addSelectedMemberToNewProject() {
    const $select = $('#selectAddExistingMember');
    const sid = $select.val();
    if (!sid) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณาเลือกนักศึกษา',
                text: 'โปรดเลือกนักศึกษาจาก Dropdown ก่อนกดเพิ่มเข้ากลุ่ม',
                confirmButtonText: 'ตกลง'
            });
        } else {
            alert('กรุณาเลือกนักศึกษาจาก Dropdown ก่อนกดเพิ่มเข้ากลุ่ม');
        }
        return;
    }

    const $opt = $select.find('option:selected');
    const name = $opt.attr('data-name') || '-';
    const status = $opt.attr('data-status') || '';
    const statusText = $opt.attr('data-status-text') || '-';

    // ตรวจสอบว่ามีนักศึกษาคนนี้ในตารางแล้วหรือไม่
    let isDuplicate = false;
    $('#newProjectMembersContainer input[name="member_student_ids[]"]').each(function() {
        if ($(this).val() === sid) {
            isDuplicate = true;
            return false;
        }
    });

    if (isDuplicate) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'มีนักศึกษาคนนี้ในกลุ่มแล้ว',
                text: 'นักศึกษารหัส ' + sid + ' (' + name + ') ถูกเพิ่มเข้าในตารางแล้ว',
                confirmButtonText: 'ตกลง'
            });
        } else {
            alert('นักศึกษารหัส ' + sid + ' (' + name + ') ถูกเพิ่มเข้าในตารางแล้ว');
        }
        return;
    }

    // กำหนด badge สีสถานะเดิม
    let badgeClass = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
    if (status === 'missing') {
        badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
    } else if (status === 'cancelled') {
        badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
    } else if (status === 'no_project') {
        badgeClass = 'bg-info-subtle text-info border border-info-subtle';
    } else if (status === 'doing') {
        badgeClass = 'bg-primary-subtle text-primary border border-primary-subtle';
    } else if (status === 'passed') {
        badgeClass = 'bg-success-subtle text-success border border-success-subtle';
    }

    const rowHtml = `
        <tr class="project-member-row">
            <td class="text-center fw-bold member-idx"></td>
            <td>
                <input type="hidden" name="member_student_ids[]" value="${sid}">
                <div class="fw-semibold text-dark">${sid}</div>
            </td>
            <td>
                <div class="fw-medium text-dark">${name}</div>
            </td>
            <td class="text-center">
                <span class="badge ${badgeClass} px-2 py-1 rounded-pill" style="font-size: 12px;">${statusText}</span>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-2 py-0.5" onclick="removeMemberFromNewProject(this)" title="ลบออกจากกลุ่ม">
                    <i class="fas fa-trash-alt me-1"></i>ลบ
                </button>
            </td>
        </tr>
    `;

    $('#newProjectMembersContainer').append(rowHtml);
    updateNewProjectMembersIndices();
    $('#emptyNewProjectMembersAlert').addClass('d-none');

    // รีเซ็ต Dropdown
    $select.val('');
    if (window.syncCustomSelect) {
        window.syncCustomSelect($select[0]);
    }
}
window.addSelectedMemberToNewProject = addSelectedMemberToNewProject;

/**
 * [บล็อก: ลบแถวนักศึกษาออกจากกลุ่มโครงงานใหม่ - แท็บ 3]
 * ก่อนหน้า: ผู้ใช้กดปุ่ม "ลบ" ในแถวของตารางสมาชิก
 * การทำงาน: ลบแถวนั้นออกจาก DOM และรันเลขลำดับในตารางใหม่
 * ถัดไป: หากไม่มีสมาชิกเหลืออยู่เลย จะแสดงกล่องแจ้งเตือนสีเหลือง
 */
function removeMemberFromNewProject(btn) {
    $(btn).closest('tr.project-member-row').remove();
    updateNewProjectMembersIndices();
}
window.removeMemberFromNewProject = removeMemberFromNewProject;

/**
 * [บล็อก: อัปเดตเลขลำดับสมาชิกในตารางแท็บ 3]
 * ก่อนหน้า: มีการเพิ่มหรือลบสมาชิกในตาราง #tableNewProjectMembers
 * การทำงาน: วนลูปนับ index 1, 2, 3... ใส่ในแต่ละแถว และเช็กสถานะกล่องว่างเปล่า
 * ถัดไป: แสดงผลเลขลำดับที่ถูกต้องในหน้าจอ
 */
function updateNewProjectMembersIndices() {
    const $rows = $('#newProjectMembersContainer tr.project-member-row');
    if ($rows.length === 0) {
        $('#emptyNewProjectMembersAlert').removeClass('d-none');
    } else {
        $('#emptyNewProjectMembersAlert').addClass('d-none');
        $rows.each(function(idx) {
            $(this).find('.member-idx').text(idx + 1);
        });
    }
}
window.updateNewProjectMembersIndices = updateNewProjectMembersIndices;

/**
 * [บล็อก: สลับแสดงกล่องสถานประกอบการสหกิจ และซ่อนตัวเลือก "ผ่านสอบ 50%" ในแท็บ 3]
 * ก่อนหน้า: ผู้ใช้เลือกประเภทวิชาในแท็บ 3 (#exist_new_project_type)
 * การทำงาน: แสดง/ซ่อน #existBoxNewCompany และซ่อนตัวเลือก passed_50 ใน #exist_new_project_status เมื่อเลือกสหกิจ
 * ถัดไป: ควบคุมการกรอกชื่อบริษัทและสถานะให้ถูกต้องตามหลักสูตรสหกิจ
 */
function toggleExistCompanyBox(typeVal) {
    const isCoop = (typeVal === 'coop');
    if (isCoop) {
        $('#existBoxNewCompany').removeClass('d-none');
    } else {
        $('#existBoxNewCompany').addClass('d-none');
    }

    const $statusSel = $('#exist_new_project_status');
    if ($statusSel.length > 0) {
        const $opt50 = $statusSel.find('option[value="passed_50"]');
        if (isCoop) {
            // ต้องรีเซ็ตค่าก่อนสั่ง disabled มิฉะนั้นบางเบราว์เซอร์จะอ่าน val() จาก option ที่ disabled ไม่ได้
            if ($statusSel.val() === 'passed_50' || $opt50.is(':selected')) {
                $statusSel.val('wait');
            }
            $opt50.prop('disabled', true).hide();
        } else {
            $opt50.prop('disabled', false).show();
        }

        const $wrapper = $statusSel.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $customOpt50 = $wrapper.find('.custom-select-option[data-val="passed_50"]');
            $customOpt50.toggleClass('d-none', isCoop).toggleClass('d-flex', !isCoop);
        }

        if (window.syncCustomSelect) {
            window.syncCustomSelect($statusSel[0]);
        }
    }
}
window.toggleExistCompanyBox = toggleExistCompanyBox;

/**
 * [บล็อก: ฟังก์ชันเพิ่มแถวอาจารย์ที่ปรึกษาพิเศษแบบระบุ Container]
 * ก่อนหน้า: ผู้ใช้กดปุ่ม "+ เพิ่มที่ปรึกษาพิเศษ" ในแท็บ 2 หรือแท็บ 3
 * การทำงาน: สร้างการ์ดแถวไดนามิกใน Container ที่ระบุ รองรับทั้งสองฟอร์มอย่างยืดหยุ่น
 * ถัดไป: แปลงเป็น custom-select-smooth
 */
function addNewSpecialAdvisorRowToContainer(containerSelector, noticeSelector) {
    const container = document.querySelector(containerSelector);
    if (!container) return;

    if (noticeSelector) $(noticeSelector).addClass('d-none');

    const rowId = 'dyn_sa_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
    const teachers = (window.TEACHERS_LIST && Array.isArray(window.TEACHERS_LIST)) ? window.TEACHERS_LIST : [];
    const teacherList = teachers.filter(t => t.role === 'teacher');
    const officerList = teachers.filter(t => t.role === 'officer');

    let teacherOptions = '';
    teacherList.forEach(function (t) {
        teacherOptions += `<option value="${t.name}" data-id="${t.id}" data-role="teacher">${t.name} (อาจารย์)</option>`;
    });

    let officerOptions = '';
    officerList.forEach(function (t) {
        officerOptions += `<option value="${t.name}" data-id="${t.id}" data-role="officer">${t.name} (เจ้าหน้าที่)</option>`;
    });

    const rowHtml = `
        <div class="col-12 col-md-6 new-special-advisor-row" id="${rowId}">
            <div class="p-2 border rounded bg-white shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-secondary">
                        <i class="fas fa-user-tie me-1 text-primary"></i>ที่ปรึกษาพิเศษ
                    </span>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" onclick="removeDynamicSpecialAdvisorRow(this, '${containerSelector}', '${noticeSelector || ''}')" title="ลบที่ปรึกษาท่านนี้">
                        <i class="fas fa-trash-alt me-1"></i><span class="small">ลบ</span>
                    </button>
                </div>
                <div class="d-flex flex-column gap-2">
                    <select class="custom-select-smooth new-special-advisor-select" onchange="onNewSpecialAdvisorSelectChange(this)">
                        <option value="">เลือกอาจารย์/เจ้าหน้าที่ในระบบ</option>
                        <option value="_EXTERNAL_" data-id="" data-role="external">บุคคลภายนอก (พิมพ์ชื่อระบุเอง)</option>
                        <optgroup label="อาจารย์ในระบบ">
                            ${teacherOptions}
                        </optgroup>
                        <optgroup label="เจ้าหน้าที่ในระบบ">
                            ${officerOptions}
                        </optgroup>
                    </select>
                    <input type="text" name="new_special_advisor_name[]" class="form-control form-control-sm new-special-advisor-name" oninput="onNewSpecialAdvisorNameInput(this)">
                    <input type="hidden" name="new_special_advisor_id[]" class="new-special-advisor-id" value="">
                    <input type="hidden" name="new_special_advisor_role[]" class="new-special-advisor-role" value="external">
                </div>
            </div>
        </div>
    `;

    $(container).append(rowHtml);

    if (window.initCustomSelectSmooth) {
        window.initCustomSelectSmooth(document.getElementById(rowId));
    }
}
window.addNewSpecialAdvisorRowToContainer = addNewSpecialAdvisorRowToContainer;

/**
 * [บล็อก: ฟังก์ชันลบแถวอาจารย์ที่ปรึกษาพิเศษพร้อมตรวจเช็กกล่องแจ้งเตือน]
 */
function removeDynamicSpecialAdvisorRow(btn, containerSelector, noticeSelector) {
    $(btn).closest('.new-special-advisor-row').fadeOut(150, function () {
        $(this).remove();
        if (containerSelector && noticeSelector) {
            if ($(containerSelector + ' .new-special-advisor-row').length === 0) {
                $(noticeSelector).removeClass('d-none');
            }
        }
    });
}
window.removeDynamicSpecialAdvisorRow = removeDynamicSpecialAdvisorRow;

// ==============================================================================
// ก้อนที่ 5: ฟังก์ชันสร้างตารางตรวจสอบและสถิติ (LIVE PREVIEW RENDERER)
// ==============================================================================
/**
 * เรนเดอร์ข้อมูล JSON ที่ได้จาก Controller ออกมาเป็นตาราง HTML
 * @param {Object} data - ก้อนข้อมูลตอบกลับจาก Controller (summary, projects, students, ...)
 */
function renderLivePreview(data) {
    if (data) {
        globalParsedData = data;
        window.globalParsedData = data;
    }
    // 1. สลับกล่องแสดงผล: ซ่อนปุ่มย้อนกลับ, ซ่อนแท็บสลับโหมดหลัก, ซ่อนกล่องอัปโหลด แล้วแสดงกล่องพรีวิว
    $('#btnBackPage').addClass('d-none');
    $('#mainStepTabs').addClass('d-none');
    $('#stepUploadBox').addClass('d-none');
    $('#stepPreviewBox').removeClass('d-none');


    // 2. เติมตัวเลขสถิติลงใน Card ด้านบน
    $('#statTotalStudents').html(Number(data.summary.total_students || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">คน</span>');
    $('#statStudentsDetail').text('มีกลุ่ม ' + data.summary.students_with_project_count + ' / ไม่มีกลุ่ม ' + data.summary.students_without_project_count);

    // 2.1 คำนวณและแสดงสถิตินักศึกษาแยกตาม 2 ตัวหน้าของรหัส (เช่น รหัส 66, 65)
    const studentsList = Array.isArray(data.students)
        ? data.students
        : Object.values(data.students || {});

    const batchCounts = {};
    studentsList.forEach(function (s) {
        if (s.student_id) {
            const sidStr = String(s.student_id).trim();
            const batch = sidStr.length >= 2 ? sidStr.substring(0, 2) : 'อื่นๆ';
            batchCounts[batch] = (batchCounts[batch] || 0) + 1;
        }
    });

    const sortedBatches = Object.keys(batchCounts).sort().reverse();
    let batchBadgesHtml = '';
    sortedBatches.forEach(function (batch, bIdx) {
        const count = batchCounts[batch];
        const isMain = (bIdx === 0);
        const badgeClass = isMain 
            ? 'badge stat-pill-primary' 
            : 'badge stat-pill-secondary';
        batchBadgesHtml += '<span class="' + badgeClass + '">' +
            'รหัส ' + batch + ': ' + count + ' คน' +
            '</span>';
    });
    $('#statStudentBatches').html(batchBadgesHtml || '<span class="text-muted small">-</span>');

    $('#statTotalProjects').html(Number(data.summary.total_projects || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">กลุ่ม</span>');
    $('#statProjectsDetail').text('การเรียนรู้อิสระ ' + data.summary.project_498_count + ' / สหกิจศึกษา ' + data.summary.coop_497_count);

    // 2.2 คำนวณและแสดงสถิตินักศึกษาแยกรหัส 2 ตัวหน้าสำหรับ โครงงาน vs สหกิจ
    const projectBatchCounts = {};
    const coopBatchCounts = {};

    if (data.projects && data.projects.length > 0) {
        data.projects.forEach(function (p) {
            const isCoop = (p.type === 'coop');
            const targetCounts = isCoop ? coopBatchCounts : projectBatchCounts;
            if (p.members && p.members.length > 0) {
                p.members.forEach(function (m) {
                    if (m.student_id) {
                        const sidStr = String(m.student_id).trim();
                        const batch = sidStr.length >= 2 ? sidStr.substring(0, 2) : 'อื่นๆ';
                        targetCounts[batch] = (targetCounts[batch] || 0) + 1;
                    }
                });
            } else if (p.student_ids && p.student_ids.length > 0) {
                p.student_ids.forEach(function (sid) {
                    const sidStr = String(sid).trim();
                    const batch = sidStr.length >= 2 ? sidStr.substring(0, 2) : 'อื่นๆ';
                    targetCounts[batch] = (targetCounts[batch] || 0) + 1;
                });
            }
        });
    }

    function buildBatchBadges(countsObj, colorClass) {
        const batches = Object.keys(countsObj).sort().reverse();
        if (batches.length === 0) return '<span class="text-muted small">-</span>';
        let html = '';
        batches.forEach(function (b) {
            html += '<span class="badge stat-pill-' + colorClass + ' me-1">' +
                'รหัส ' + b + ': ' + countsObj[b] + ' คน' +
                '</span>';
        });
        return html;
    }

    const projBadgesHtml = buildBatchBadges(projectBatchCounts, 'primary');
    const coopBadgesHtml = buildBatchBadges(coopBatchCounts, 'success');

    const projectBatchesHtml = '<div class="d-flex flex-column gap-1" style="font-size: 0.72rem;">' +
        '<div class="d-flex flex-wrap align-items-center gap-1">' +
            '<span class="fw-semibold text-primary" style="font-size: 0.72rem;"><i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ:</span>' +
            projBadgesHtml +
        '</div>' +
        '<div class="d-flex flex-wrap align-items-center gap-1 mt-1">' +
            '<span class="fw-semibold text-success" style="font-size: 0.72rem;"><i class="fas fa-building me-1"></i>สหกิจศึกษา:</span>' +
            coopBadgesHtml +
        '</div>' +
    '</div>';

    $('#statProjectBatches').html(projectBatchesHtml);
    $('#statNoProjectStudents').html(Number(data.summary.students_without_project_count || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">คน</span>');

    // 2.3 คำนวณและแสดงสถิตินักศึกษาที่ยังไม่มีโครงงานแยกตามรหัส 2 ตัวหน้า (เช่น 66, 65)
    const noProjBatchCounts = {};
    if (data.students_without_project && data.students_without_project.length > 0) {
        data.students_without_project.forEach(function (s) {
            if (s.student_id) {
                const sidStr = String(s.student_id).trim();
                const batch = sidStr.length >= 2 ? sidStr.substring(0, 2) : 'อื่นๆ';
                noProjBatchCounts[batch] = (noProjBatchCounts[batch] || 0) + 1;
            }
        });
    }

    const noProjBatches = Object.keys(noProjBatchCounts).sort().reverse();
    let noProjBadgesHtml = '';
    if (noProjBatches.length > 0) {
        noProjBatches.forEach(function (b) {
            noProjBadgesHtml += '<span class="badge stat-pill-warning me-1">' +
                'รหัส ' + b + ': ' + noProjBatchCounts[b] + ' คน' +
                '</span>';
        });
    } else {
        noProjBadgesHtml = '<span class="text-muted small"><i class="fas fa-check-circle text-success me-1"></i>ไม่มีตกค้าง</span>';
    }
    $('#statNoProjectBatches').html(noProjBadgesHtml);

    $('#previewProjectYearInput').val(data.project_year);
    const rawPreviewYear = String(data.project_year || '').trim().replace(/^ปี\s*พ\.ศ\.\s*/, '').replace(/^พ\.ศ\.\s*/, '');
    const safePreviewYear = $('<div>').text(rawPreviewYear).html();
    $('#previewProjectYearDisplay').html(
        rawPreviewYear
            ? '<span class="fs-6 fw-normal stat-card-unit">ปี พ.ศ.</span> ' + safePreviewYear
            : '-'
    );

    // 2.3 จัดการแสดงผลประวัติการทำโครงงานปีก่อนหน้าของนักศึกษาในการ์ดใบที่ 4
    const existingHistory = (data.existing_history && Array.isArray(data.existing_history)) ? data.existing_history : [];
    const historyMap = {};
    existingHistory.forEach(function (h) {
        if (h.student_id) {
            historyMap[String(h.student_id).trim()] = h;
        }
    });

    const $historyContainer = $('#statDuplicateHistoryContainer');
    const $historyBadgeCount = $('#badgeDuplicateHistoryCount');

    if (existingHistory.length > 0) {
        $historyBadgeCount.removeClass('d-none').html('<i class="fas fa-history me-1"></i>เคยทำ ' + existingHistory.length + ' คน');

        let historyHtml = '<div class="d-flex flex-column gap-1 w-100" style="max-height: 110px; overflow-y: auto; padding-right: 2px;">';
        existingHistory.forEach(function (h) {
            const sid = h.student_id;
            const sNickname = h.nickname ? ' (' + h.nickname + ')' : '';
            const pastYearsStr = (h.past_years && h.past_years.length > 0) ? h.past_years.join(', ') : (h.latest_year || '');
            const projTitles = (h.projects && h.projects.length > 0)
                ? h.projects.map(p => (p.project_year ? '[' + p.project_year + '] ' : '') + (p.title_th || p.title_en || 'โครงงานเดิม')).join('\n')
                : 'เคยทำโครงงานปี ' + pastYearsStr;

            historyHtml += '<div class="d-flex align-items-center justify-content-between p-1.5 px-2 rounded-2" ' +
                'style="font-size: 0.73rem; background-color: #f8fafc; border: 1px solid #f1f5f9; transition: background 0.15s ease;" ' +
                'title="' + projTitles.replace(/"/g, '&quot;') + '">' +
                '<div class="d-flex align-items-center gap-1 text-truncate me-1">' +
                    '<i class="fas fa-user-clock" style="color: #0284c7;"></i>' +
                    '<span class="fw-bold text-dark">' + sid + '</span>' +
                    (sNickname ? '<span class="text-muted text-truncate" style="max-width: 65px;">' + sNickname + '</span>' : '') +
                '</div>' +
                '<span class="badge bg-info-subtle text-info border border-info-subtle text-nowrap" style="font-size: 0.68rem;">' +
                    'เคยทำปี ' + pastYearsStr +
                '</span>' +
            '</div>';
        });
        historyHtml += '</div>';
        $historyContainer.html(historyHtml);
    } else {
        $historyBadgeCount.addClass('d-none');
        $historyContainer.html('<span class="text-muted small"><i class="fas fa-check-circle text-success me-1"></i>ไม่พบประวัติตกค้างปีก่อนหน้า</span>');
    }

    // ปรับตัวเลข Badge บนแท็บ
    $('#tabCountProjects498').text(data.summary.project_498_count || 0);
    $('#tabCountProjectsCoop').text(data.summary.coop_497_count || 0);
    $('#tabCountStudents').text(data.summary.total_students || 0);
    $('#tabCountNoProject').text(data.summary.students_without_project_count || 0);

    // --------------------------------------------------------------------------
    // เรียกใช้โมดูล StudentVerify สแกนหาข้อผิดปกติทั้งหมดจากไฟล์ student_verify_add.js
    // --------------------------------------------------------------------------
    const verificationResult = (window.StudentVerify && typeof window.StudentVerify.scanAll === 'function')
        ? window.StudentVerify.scanAll(data)
        : { anomaliesList: [], warningList: [], criticalList: [], totalCount: 0 };
    const warningList = verificationResult.warningList || verificationResult.anomaliesList || [];
    const criticalList = verificationResult.criticalList || [];

    // --------------------------------------------------------------------------
    // ตาราง โครงงานกับสหกิจ
    // --------------------------------------------------------------------------
    let htmlProjects498 = '';
    let htmlProjectsCoop = '';
    let count498 = 0;
    let countCoop = 0;

    if (data.projects && data.projects.length > 0) {
        data.projects.forEach(function (p, idx) {
            const isCoop = (p.type === 'coop');
           
            const editedBadge = p.is_edited 
                ? '<div class="mb-1"><span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1 small"><i class="fas fa-pen me-1"></i>แก้ไขแล้ว</span></div>' 
                : '';

            // ตรวจสอบความผิดปกติของกลุ่มโครงงานผ่านโมดูล StudentVerify
            const projVerify = (window.StudentVerify && typeof window.StudentVerify.verifyProject === 'function')
                ? window.StudentVerify.verifyProject(p)
                : { hasAnomaly: false, issues: [] };
            const projectHasAnomaly = projVerify.hasAnomaly;

            const rowAnomalyClass = projectHasAnomaly ? ' class="row-anomaly"' : '';
            const anomalyAlertBadge = projectHasAnomaly && projVerify.issues && projVerify.issues.length > 0
                ? '<div class="mt-1 d-flex flex-wrap gap-1">' + projVerify.issues.map(function (iss) { return iss.badge; }).join(' ') + '</div>'
                : '';

            // ประเภท
            const typeBadge = isCoop    
                ? '<span class="badge bg-success-subtle text-success border px-2 py-1"><i class="fas fa-building me-1"></i>สหกิจศึกษา</span>'
                : '<span class="badge bg-primary-subtle text-primary border px-2 py-1"><i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ</span>';

            // รายชื่อสมาชิกในกลุ่ม (สไตล์คลีน ไร้กรอบ ไร้ไอคอน รหัสอยู่หน้าชื่อ ตามแบบรูปที่ 2)
            let membersList = '<div class="d-flex flex-column gap-1">';
            if (p.members && p.members.length > 0) {
                p.members.forEach(function (m) {
                    const memberIsCs = isComputerScienceMajor(m.student_id);
                    if (!memberIsCs) {
                        membersList += '<div class="d-flex align-items-baseline gap-2 py-0.5">' +
                            '<span class="badge bg-danger text-white" style="font-size: 12px;" title="รหัสสาขาไม่ใช่ 04101"><i class="fas fa-exclamation-triangle me-1"></i>' + m.student_id + '</span>' +
                            '<span class="text-danger fw-semibold" style="font-size: 13px;">' + m.name + '</span>' +
                            '</div>';
                    } else {
                        membersList += '<div class="d-flex align-items-baseline gap-2 py-0.5">' +
                            '<span class="text-dark" style="font-size: 13px; font-weight: 500;">' + m.student_id + '</span>' +
                            '<span class="text-dark fw-semibold" style="font-size: 13px;">' + m.name + '</span>' +
                            '</div>';
                    }
                });
            } else {
                membersList += '<span class="text-muted small">-</span>';
            }
            membersList += '</div>';

            // รายชื่ออาจารย์ที่ปรึกษา/กรรมการ (สไตล์คลีน ไร้ไอคอน หัวข้อเข้ม ชื่ออาจารย์จางลงเล็กน้อยเพื่อความชัดเจน)
            let advisorsInfo = '<div class="d-flex flex-column gap-1" style="font-size: 13px; line-height: 1.45;">' +
                '<div><span class="fw-semibold text-dark">ประธาน:</span> <span style="color: #475569; font-weight: 500;">' + (p.advisor_president || '-') + '</span></div>';
            if (p.advisor_committee_1) {
                advisorsInfo += '<div><span class="fw-semibold text-dark">กรรมการ 1:</span> <span style="color: #475569; font-weight: 500;">' + p.advisor_committee_1 + '</span></div>';
            }
            if (p.advisor_committee_2) {
                advisorsInfo += '<div><span class="fw-semibold text-dark">กรรมการ 2:</span> <span style="color: #475569; font-weight: 500;">' + p.advisor_committee_2 + '</span></div>';
            }
            if (p.special_advisors && Array.isArray(p.special_advisors) && p.special_advisors.length > 0) {
                if (p.special_advisors.length === 1) {
                    const sa = p.special_advisors[0];
                    const saName = (typeof sa === 'object' && sa !== null) ? (sa.name || '-') : String(sa || '-');
                    advisorsInfo += '<div><span class="fw-semibold text-dark">ที่ปรึกษาพิเศษ:</span> <span style="color: #475569; font-weight: 500;">' + saName + '</span></div>';
                } else {
                    advisorsInfo += '<div><span class="fw-semibold text-dark">ที่ปรึกษาพิเศษ:</span></div>' +
                        '<div class="d-flex flex-column gap-0.5 ps-2">';
                    p.special_advisors.forEach(function (sa) {
                        const saName = (typeof sa === 'object' && sa !== null) ? (sa.name || '-') : String(sa || '-');
                        advisorsInfo += '<div><span style="color: #475569; font-weight: 500;">' + saName + '</span></div>';
                    });
                    advisorsInfo += '</div>';
                }
            } else if (p.advisor_special && p.advisor_special !== '-') {
                advisorsInfo += '<div><span class="fw-semibold text-dark">ที่ปรึกษาพิเศษ:</span> <span style="color: #475569; font-weight: 500;">' + p.advisor_special + '</span></div>';
            }
            advisorsInfo += '</div>';

            //หมายเหตุ
            const remarkTd = p.remark 
                ? '<td><span class="small text-muted">' + p.remark + '</span></td>' 
                : '<td class="text-center text-muted small">-</td>';

            // ปุ่มแก้ไข ลบ (ไอคอนเดี่ยว สไตล์เดียวกับตารางหน้าจัดการโครงงาน)
            const actionBtns = '<div class="btn-group" role="group">' +
                '<button type="button" class="btn btn-warning btn-sm" onclick="openEditProjectModal(' + idx + ')" title="แก้ไขข้อมูลกลุ่มโครงงาน">' +
                    '<i class="fas fa-edit"></i>' +
                '</button>' +
                '<button type="button" class="btn btn-danger btn-sm" onclick="removeProject(' + idx + ')" title="ลบข้อมูลกลุ่มโครงงาน">' +
                    '<i class="fas fa-trash-alt"></i>' +
                '</button>' +
                '</div>';

            // รูปแบบชื่อโครงงาน (ภาษาไทย fw-semibold และภาษาอังกฤษ text-secondary ตัวตรง เป๊ะตามตารางรูปที่ 2)
            const titleThHtml = '<div class="project-title-th fw-semibold text-dark">' + (p.title_th || '-') + '</div>';
            const titleEnHtml = (p.title_en && p.title_en !== '-' && String(p.title_en).trim() !== '')
                ? '<div class="project-title-en text-secondary">' + p.title_en + '</div>'
                : '';
            const projectTitleCell = '<td class="text-wrap" style="white-space: normal !important; min-width: 220px; max-width: 320px;">' + titleThHtml + titleEnHtml + '</td>';

            //สหกิจโปเจค
            if (isCoop) {
                countCoop++;
                htmlProjectsCoop += '<tr' + rowAnomalyClass + '>' +
                    '<td class="text-center">' + countCoop + '</td>' +
                    '<td class="text-center">' + typeBadge + anomalyAlertBadge + '</td>' +
                    projectTitleCell +
                    '<td>' + membersList + '</td>' +
                    '<td>' + advisorsInfo + '</td>' +
                    '<td class="text-center small text-muted">' + (p.company_name || '-') + '</td>' +
                    remarkTd +
                    '<td class="text-center text-nowrap">' + editedBadge + actionBtns + '</td>' +
                    '</tr>';
            } else {
                count498++;
                htmlProjects498 += '<tr' + rowAnomalyClass + '>' +
                    '<td class="text-center">' + count498 + '</td>' +
                    '<td class="text-center">' + typeBadge + anomalyAlertBadge + '</td>' +
                    projectTitleCell +
                    '<td>' + membersList + '</td>' +
                    '<td>' + advisorsInfo + '</td>' +
                    remarkTd +
                    '<td class="text-center text-nowrap">' + editedBadge + actionBtns + '</td>' +
                    '</tr>';
            }
        });
    }

    if (!htmlProjects498) {
        htmlProjects498 = '<tr><td colspan="7" class="text-center py-4 text-muted">ไม่พบข้อมูลกลุ่มการเรียนรู้อิสระในไฟล์นี้</td></tr>';
    }
    if (!htmlProjectsCoop) {
        htmlProjectsCoop = '<tr><td colspan="8" class="text-center py-4 text-muted">ไม่พบข้อมูลกลุ่มสหกิจศึกษาในไฟล์นี้</td></tr>';
    }

    $('#tbodyPreviewProjects498').html(htmlProjects498);
    $('#tbodyPreviewProjectsCoop').html(htmlProjectsCoop);

    // --------------------------------------------------------------------------
    // 5.2 เรนเดอร์ตารางบัญชีรายชื่อนักศึกษาทั้งหมด (Students Table)
    // --------------------------------------------------------------------------
    let htmlStudents = '';

    if (studentsList && studentsList.length > 0) {
        studentsList.forEach(function (s, idx) {
            const isCs = isComputerScienceMajor(s.student_id);
            const sIssues = (window.StudentVerify && typeof window.StudentVerify.verifyStudent === 'function')
                ? window.StudentVerify.verifyStudent(s)
                : [];
            const studentRowClass = (!isCs || sIssues.length > 0) ? ' class="row-anomaly"' : '';
            const typeText = s.type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ';
            const statusBadge = s.status_student === 'doing'
                ? '<span class="badge bg-primary-subtle text-primary px-2 py-1">กำลังทำโครงงาน</span>'
                : (s.status_student === 'submitted'
                    ? '<span class="badge bg-info-subtle text-info px-2 py-1">ส่งแล้ว</span>'
                    : (s.status_student === 'passed'
                        ? '<span class="badge bg-success-subtle text-success px-2 py-1">ผ่านแล้ว</span>'
                        : (s.status_student === 'missing'
                            ? '<span class="badge bg-danger-subtle text-danger px-2 py-1">ขาดการติดต่อ</span>'
                            : '<span class="badge px-2 py-1" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-weight: 600;">ยังไม่มีโครงงาน</span>')));

            const existsBadge = s.exists_in_db
                ? '<span class="badge bg-secondary text-white" title="มีในระบบแล้ว จะข้ามไป">มีอยู่ในระบบ</span>'
                : '<span class="badge bg-success-subtle text-success">ใหม่</span>';

            const editedBadge = s.is_edited 
                ? '<div class="mb-1"><span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1 small"><i class="fas fa-pen me-1"></i>แก้ไขแล้ว</span></div>' 
                : '';

            const studentRemarkTd = s.remark 
                ? '<td><span class="small text-muted">' + s.remark + '</span></td>' 
                : '<td class="text-center text-muted small">-</td>';

            const actionBtns = '<div class="btn-group" role="group">' +
                '<button type="button" class="btn btn-warning btn-sm" onclick="openEditStudentModal(\'' + s.student_id + '\')" title="แก้ไขข้อมูลนักศึกษา">' +
                    '<i class="fas fa-edit"></i>' +
                '</button>' +
                '<button type="button" class="btn btn-danger btn-sm" onclick="removeStudent(\'' + s.student_id + '\')" title="ลบข้อมูลนักศึกษา">' +
                    '<i class="fas fa-trash-alt"></i>' +
                '</button>' +
                '</div>';

            const nickTd = s.nickname 
                ? '<td class="text-center fw-semibold text-primary">' + s.nickname + '</td>' 
                : '<td class="text-center text-muted small">-</td>';

            const pastHistory = historyMap[s.student_id];
            const pastHistoryBadge = pastHistory
                ? '<div class="mt-1"><span class="badge bg-info-subtle text-info border border-info-subtle px-1.5 py-0.5" style="font-size: 0.7rem;" title="เคยทำโครงงานปี ' + pastHistory.past_years.join(', ') + '"><i class="fas fa-history me-1"></i>เคยทำปี ' + pastHistory.past_years.join(', ') + '</span></div>'
                : '';

            const studentIdTd = !isCs
                ? '<td class="text-center">' +
                    '<span class="badge bg-danger text-white border border-danger px-2 py-1" style="font-size: 12px;" title="รหัสสาขาไม่ใช่ 04101"><i class="fas fa-exclamation-triangle me-1"></i>' + s.student_id + '</span>' +
                    '<div class="text-danger small mt-1 fw-bold" style="font-size: 0.72rem;"><i class="fas fa-exclamation-circle me-1"></i>ไม่ใช่สาขา 04101</div>' +
                    pastHistoryBadge +
                  '</td>'
                : '<td class="text-center"><span class="text-dark fw-semibold" style="font-size: 13px;">' + s.student_id + '</span>' + pastHistoryBadge + '</td>';

            htmlStudents += '<tr' + studentRowClass + '>' +
                '<td class="text-center">' + (idx + 1) + '</td>' +
                studentIdTd +
                nickTd +
                '<td><strong>' + s.name + '</strong></td>' +
                '<td class="text-center">' + typeText + '</td>' +
                '<td class="text-center">' + statusBadge + '</td>' +
                '<td class="text-center">' + existsBadge + '</td>' +
                studentRemarkTd +
                '<td class="text-center text-nowrap">' + editedBadge + actionBtns + '</td>' +
                '</tr>';
        });
    } else {
        htmlStudents = '<tr><td colspan="9" class="text-center py-4 text-muted">ไม่พบข้อมูลนักศึกษาในไฟล์นี้</td></tr>';
    }
    $('#tbodyPreviewStudents').html(htmlStudents);

    // --------------------------------------------------------------------------
    // 5.3 เรนเดอร์ตารางนักศึกษาที่ยังไม่มีโครงงาน (No Project Students Table)
    // --------------------------------------------------------------------------
    let htmlNoProj = '';
    if (data.students_without_project && data.students_without_project.length > 0) {
        data.students_without_project.forEach(function (s, idx) {
            const isCs = isComputerScienceMajor(s.student_id);
            const noProjRowClass = !isCs ? ' class="row-anomaly"' : '';
            const editedBadge = s.is_edited 
                ? '<div class="mb-1"><span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1 small"><i class="fas fa-pen me-1"></i>แก้ไขแล้ว</span></div>' 
                : '';
            const typeText = s.type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ';
            const studentRemarkTd = s.remark 
                ? '<td><span class="small text-muted">' + s.remark + '</span></td>' 
                : '<td class="text-center text-muted small">-</td>';

            const actionBtns = '<div class="btn-group" role="group">' +
                '<button type="button" class="btn btn-warning btn-sm" onclick="openEditStudentModal(\'' + s.student_id + '\')" title="แก้ไขข้อมูลนักศึกษา">' +
                    '<i class="fas fa-edit"></i>' +
                '</button>' +
                '<button type="button" class="btn btn-danger btn-sm" onclick="removeStudent(\'' + s.student_id + '\')" title="ลบข้อมูลนักศึกษา">' +
                    '<i class="fas fa-trash-alt"></i>' +
                '</button>' +
                '</div>';

            const nickTd = s.nickname 
                ? '<td class="text-center fw-semibold text-primary">' + s.nickname + '</td>' 
                : '<td class="text-center text-muted small">-</td>';

            const pastHistoryNoProj = historyMap[s.student_id];
            const pastHistoryNoProjBadge = pastHistoryNoProj
                ? '<div class="mt-1"><span class="badge bg-info-subtle text-info border border-info-subtle px-1.5 py-0.5" style="font-size: 0.7rem;" title="เคยทำโครงงานปี ' + pastHistoryNoProj.past_years.join(', ') + '"><i class="fas fa-history me-1"></i>เคยทำปี ' + pastHistoryNoProj.past_years.join(', ') + '</span></div>'
                : '';

            const studentIdTd = !isCs
                ? '<td class="text-center">' +
                    '<span class="badge bg-danger text-white border border-danger px-2 py-1" style="font-size: 12px;" title="รหัสสาขาไม่ใช่ 04101"><i class="fas fa-exclamation-triangle me-1"></i>' + s.student_id + '</span>' +
                    '<div class="text-danger small mt-1 fw-bold" style="font-size: 0.72rem;"><i class="fas fa-exclamation-circle me-1"></i>ไม่ใช่สาขา 04101</div>' +
                    pastHistoryNoProjBadge +
                  '</td>'
                : '<td class="text-center"><span class="text-dark fw-semibold" style="font-size: 13px;">' + s.student_id + '</span>' + pastHistoryNoProjBadge + '</td>';

            htmlNoProj += '<tr' + noProjRowClass + '>' +
                '<td class="text-center">' + (idx + 1) + '</td>' +
                studentIdTd +
                nickTd +
                '<td><strong>' + s.name + '</strong></td>' +
                '<td class="text-center">' + typeText + '</td>' +
                '<td class="text-center"><span class="badge px-2.5 py-1" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-size: 12.5px; font-weight: 600;">ยังไม่มีโครงงาน</span></td>' +
                studentRemarkTd +
                '<td class="text-center text-nowrap">' + editedBadge + actionBtns + '</td>' +
                '</tr>';
        });
    } else {
        htmlNoProj = '<tr><td colspan="8" class="text-center py-4 text-muted">ไม่มีนักศึกษาที่ตกค้าง ทุกคนมีกลุ่มครบถ้วน</td></tr>';
    }
    $('#tbodyPreviewNoProject').html(htmlNoProj);

    // --------------------------------------------------------------------------
    // 5.4 เรนเดอร์ตารางแท็บที่ 5 (ข้อมูลผิดปกติ - บันทึกได้) และแท็บที่ 6 (ข้อมูลสูญหาย / ห้ามนำเข้า)
    // --------------------------------------------------------------------------
    const buildVerifyTableRows = function (list, emptyTitle, emptyDesc, isCriticalTable) {
        if (!list || list.length === 0) {
            return '<tr><td colspan="5" class="text-center py-5 text-success">' +
                '<i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>' +
                '<strong class="fs-6">' + emptyTitle + '</strong>' +
                '<div class="small text-muted mt-1">' + emptyDesc + '</div>' +
                '</td></tr>';
        }
        let rowsHtml = '';
        list.forEach(function (a, aIdx) {
            const isProject = (a.target_type === 'project');

            const typeBadge = isProject
                ? (a.project_type === 'coop'
                    ? '<span class="badge bg-success-subtle text-success border"><i class="fas fa-building me-1"></i>สหกิจศึกษา</span>'
                    : '<span class="badge bg-primary-subtle text-primary border"><i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ</span>')
                : '<span class="badge bg-info-subtle text-dark border"><i class="fas fa-user-graduate me-1"></i>นักศึกษา</span>';

            let titleCol = '';
            if (isProject) {
                titleCol = '<div class="fw-bold text-dark fs-6">' + a.title + '</div>';
            } else {
                const displayName = (a.name && String(a.name).trim())
                    ? a.name
                    : '<span class="text-danger fst-italic">ไม่มีชื่อ-นามสกุล</span>';
                const nickBadge = a.nickname
                    ? ' <span class="badge bg-primary-subtle text-primary ms-1">(' + a.nickname + ')</span>'
                    : '';
                const studentIdBadge = (a.student_id && String(a.student_id).trim())
                    ? '<div class="mt-1"><span class="badge bg-danger text-white border border-danger px-2 py-0.5" style="font-size: 11px;"><i class="fas fa-id-card me-1"></i>' + a.student_id + '</span></div>'
                    : '<div class="mt-1"><span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0.5" style="font-size: 11px;"><i class="fas fa-ban me-1"></i>ไม่มีรหัสนักศึกษา</span></div>';
                titleCol = '<div><strong class="text-dark">' + displayName + '</strong>' + nickBadge + '</div>' + studentIdBadge;
            }

            let issuesHtml = '';
            if (a.issues && a.issues.length > 0) {
                issuesHtml = '<div class="d-flex flex-column gap-2 py-1">' +
                    a.issues.map(function (iss) {
                        return '<div class="d-flex flex-column gap-1">' +
                            '<div>' + iss.badge + '</div>' +
                            '<div style="font-size: 13px; color: #212529; line-height: 1.45;">' + iss.desc + '</div>' +
                            '</div>';
                    }).join('') +
                    '</div>';
            } else {
                issuesHtml = a.issue_badge || '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5">พบข้อผิดปกติ</span>';
            }

            let actionCol = '';
            if (isProject) {
                actionCol = '<button type="button" class="btn btn-warning btn-sm" onclick="openEditProjectModal(' + a.project_idx + ')" title="แก้ไขข้อมูลโครงงาน">' +
                    '<i class="fas fa-edit"></i>' +
                    '</button>';
            } else if (a.student_id && String(a.student_id).trim()) {
                actionCol = '<button type="button" class="btn btn-warning btn-sm" onclick="openEditStudentModal(\'' + a.student_id + '\')" title="แก้ไขข้อมูลนักศึกษา">' +
                    '<i class="fas fa-edit"></i>' +
                    '</button>';
            } else {
                actionCol = '<span class="badge bg-secondary-subtle text-secondary border" title="กรุณาเติมรหัสนักศึกษาในไฟล์ CSV แล้วอัปโหลดใหม่">แก้ในไฟล์</span>';
            }

            const numClass = isCriticalTable ? 'text-danger' : 'text-warning-emphasis';
            rowsHtml += '<tr class="row-anomaly">' +
                '<td class="text-center fw-bold ' + numClass + '">' + (aIdx + 1) + '</td>' +
                '<td class="text-center text-nowrap">' + typeBadge + '</td>' +
                '<td>' + titleCol + '</td>' +
                '<td>' + issuesHtml + '</td>' +
                '<td class="text-center text-nowrap">' + actionCol + '</td>' +
                '</tr>';
        });
        return rowsHtml;
    };

    $('#tbodyPreviewAnomalies').html(buildVerifyTableRows(
        warningList,
        'ไม่พบข้อมูลผิดปกติในไฟล์นี้',
        'ข้อมูลทั้งหมดอยู่ในเกณฑ์ปกติ',
        false
    ));
    $('#tabCountAnomalies').text(warningList.length).removeClass('badge bg-danger text-white');
    $('#badgeTotalAnomalies').text(warningList.length + ' รายการ');
    $('#btnPreviewTabAnomalies').removeClass('text-danger fw-bold');

    $('#tbodyPreviewCriticalErrors').html(buildVerifyTableRows(
        criticalList,
        'ไม่พบข้อมูลสูญหายหรือข้อผิดพลาดร้ายแรง',
        'ข้อมูลสำคัญครบถ้วน พร้อมสำหรับนำเข้าสู่ระบบ',
        true
    ));
    $('#tabCountCriticalErrors').text(criticalList.length);
    $('#badgeTotalCriticalErrors').text(criticalList.length + ' รายการ');

    // อัปเดตสถานะปุ่มบันทึกข้อมูล (ล็อกการอัปโหลดหากพบข้อมูลสูญหาย/ผิดพลาดร้ายแรง)
    const $btnSave = $('#btnConfirmSave');
    if (criticalList.length > 0) {
        $btnSave
            .removeClass('btn-success')
            .addClass('btn-danger')
            .html('<i class="fas fa-ban me-1"></i> ห้ามนำเข้า (พบข้อมูลสูญหาย ' + criticalList.length + ' รายการ)');
    } else {
        $btnSave
            .removeClass('btn-danger')
            .addClass('btn-success')
            .html('<i class="fas fa-save me-1"></i> บันทึกข้อมูลลงระบบ');
    }

    // เปิดแท็บเริ่มต้น (หากมีข้อผิดพลาดร้ายแรงและยังไม่ได้เลือกแท็บอื่น ให้เปิดแท็บห้ามนำเข้าก่อนทันที)
    const activeSubTab = window.currentPreviewTab || (criticalList.length > 0 ? 'criticalErrors' : 'projects498');
    switchPreviewSubTab(activeSubTab);
    applyPreviewSearch();

    // บันทึกสถานะล่าสุดลง sessionStorage อัตโนมัติทุกครั้งที่มีการเรนเดอร์พรีวิว
    persistPreviewSession();
}
window.renderLivePreview = renderLivePreview;

// ==============================================================================
// ก้อนที่ 6: สลับแท็บย่อยในกล่อง Preview, ระบบค้นหาตาราง, และปุ่มย้อนกลับ
// ==============================================================================
/**
 * ค้นหาและกรองแถวในตารางที่กำลังเปิดอยู่แบบ Real-time พร้อมไฮไลต์คำที่ค้นหาผ่านโมดูล SearchBox
 */
function applyPreviewSearch() {
    const query = $('#inputPreviewSearch').val() || '';
    const $clearBtn = $('#btnClearPreviewSearch');

    if (query.trim().length > 0) {
        $clearBtn.removeClass('d-none');
    } else {
        $clearBtn.addClass('d-none');
    }

    // หาตารางในแท็บย่อยที่กำลังเปิดอยู่
    const activeSubTab = window.currentPreviewTab || 'projects498';
    const capitalized = activeSubTab.charAt(0).toUpperCase() + activeSubTab.slice(1);
    const $activePane = $('#subTabPane' + capitalized);
    const $table = $activePane.find('table');

    if ($table.length === 0) return;

    if (window.SearchBox && typeof window.SearchBox.filterTable === 'function') {
        window.SearchBox.filterTable($table, query, {
            highlightToggle: '#checkHighlightSearch'
        });
    }
}
window.applyPreviewSearch = applyPreviewSearch;

/**
 * สลับแท็บย่อยในหน้าตรวจสอบข้อมูล (projects498 / projectsCoop / students / noProject)
 * @param {string} tab 
 */
function switchPreviewSubTab(tab) {
    window.currentPreviewTab = tab;
    sessionStorage.setItem(PREVIEW_TAB_KEY, tab);

    $('.preview-tab-btn').removeClass('active');
    $('[id^="subTabPane"]').addClass('d-none');

    // แมปชื่อแท็บเข้ากับ ID ปุ่มและ Pane อัตโนมัติ
    const capitalized = tab.charAt(0).toUpperCase() + tab.slice(1);
    $('#btnPreviewTab' + capitalized).addClass('active');
    $('#subTabPane' + capitalized).removeClass('d-none');

    // กรองคำค้นหาต่อในแท็บที่เพิ่งเปิดใหม่ทันที
    applyPreviewSearch();
}
window.switchPreviewSubTab = switchPreviewSubTab;

/**
 * ปุ่มย้อนกลับจากหน้าพรีวิวไปหน้าเลือกไฟล์
 */
function backToUploadStep() {
    // ล้างข้อมูล Session ออกทั้งหมดทันทีที่ผู้ใช้กดเลือกไฟล์ใหม่
    clearPreviewSession();

    $('#stepPreviewBox').addClass('d-none');
    $('#stepUploadBox').removeClass('d-none');
    $('#mainStepTabs').removeClass('d-none');
    $('#btnBackPage').removeClass('d-none');
    
    // เคลียร์ช่องเลือกไฟล์เดิมและสถานะ Dropzone
    const input = document.getElementById('csvFileInput');
    if (input) input.value = '';
    $('#dropzonePrompt').removeClass('d-none');
    $('#fileSelectedBadge').addClass('d-none');
    $('#btnParseCsv').prop('disabled', true);

    // ล้างค่าคำค้นหาและไฮไลต์
    $('#inputPreviewSearch').val('');
    $('#btnClearPreviewSearch').addClass('d-none');
    if (window.SearchBox && typeof window.SearchBox.removeHighlight === 'function') {
        const previewBox = document.getElementById('stepPreviewBox');
        if (previewBox) window.SearchBox.removeHighlight(previewBox);
    }

    window.currentPreviewTab = 'projects498';
    switchPreviewSubTab('projects498');
    
    // เลื่อนกลับขึ้นไปบนสุดของกล่องอัปโหลด
    $('html, body').animate({
        scrollTop: $('#stepUploadBox').offset().top - 80
    }, 300);
}
window.backToUploadStep = backToUploadStep;

// ผูก Event ค้นหาเมื่อพิมพ์ หรือคลิกล้างคำค้นหา หรือติ๊กเปิด/ปิดไฮไลต์
$(document).on('input keyup search', '#inputPreviewSearch', function () {
    applyPreviewSearch();
});

$(document).on('click', '#btnClearPreviewSearch', function () {
    $('#inputPreviewSearch').val('').focus();
    applyPreviewSearch();
});

$(document).on('change', '#checkHighlightSearch', function () {
    applyPreviewSearch();
});

// ==============================================================================
// ก้อนที่ 7: ส่งข้อมูลบันทึกลงฐานข้อมูลจริง (CONFIRM & STORE TO DATABASE)
// ==============================================================================
$(document).on('click', '#btnConfirmSave', function () {
    if (!globalParsedData) {
        alert('ไม่พบข้อมูลที่ต้องบันทึก กรุณาเลือกไฟล์ CSV แล้วตรวจสอบข้อมูลใหม่อีกครั้ง');
        return;
    }

    // ตรวจสอบข้อผิดพลาดทั้ง 2 ระดับจากโมดูล StudentVerify
    const verificationResult = (window.StudentVerify && typeof window.StudentVerify.scanAll === 'function')
        ? window.StudentVerify.scanAll(globalParsedData)
        : { anomaliesList: [], warningList: [], criticalList: [], totalCount: 0 };
    const criticalList = verificationResult.criticalList || [];
    const warningList = verificationResult.warningList || verificationResult.anomaliesList || [];
    const anomalyCount = warningList.length;

    // หากพบข้อมูลสูญหาย / ผิดพลาดร้ายแรง (Critical) ให้บล็อกการอัปโหลดทันที
    if (criticalList.length > 0) {
        if (typeof window.showNotify === 'function') {
            window.showNotify(
                'error',
                'ไม่สามารถบันทึกข้อมูลได้',
                'พบข้อมูลสูญหายหรือผิดพลาดร้ายแรง ' + criticalList.length + ' รายการ กรุณาแก้ไขในแท็บ "ข้อมูลสูญหาย / ห้ามนำเข้า" ก่อน'
            );
        } else {
            alert('ไม่สามารถบันทึกข้อมูลได้: พบข้อมูลสูญหายหรือผิดพลาดร้ายแรง ' + criticalList.length + ' รายการ');
        }
        switchPreviewSubTab('criticalErrors');
        return;
    }

    const modalEl = document.getElementById('modalConfirmSaveData');
    if (!modalEl) {
        if (!confirm(anomalyCount > 0 
            ? 'พบข้อมูลผิดปกติในไฟล์ ' + anomalyCount + ' รายการ คุณแน่ใจหรือไม่ว่าต้องการบันทึกข้อมูล?'
            : 'ยืนยันการนำเข้าข้อมูลนักศึกษาและกลุ่มโครงงานทั้งหมดเข้าสู่ฐานข้อมูลจริง?')) {
            return;
        }
        executeSaveData();
        return;
    }

    const $iconBox = $('#confirmSaveDataIconBox');
    const $icon = $('#confirmSaveDataIcon');
    const $label = $('#modalConfirmSaveDataLabel');
    const $msg = $('#confirmSaveDataMessage');
    const $btnExec = $('#btnExecuteSaveData');
    const $btnCancel = $('#btnCancelSaveData');

    // สร้างกล่องแจ้งเตือนนักศึกษาที่มีโครงงานเดิมในระบบ (ถ้ามี)
    const existingHistory = (globalParsedData.existing_history && Array.isArray(globalParsedData.existing_history)) 
        ? globalParsedData.existing_history 
        : [];

    let historyNoticeHtml = '';
    if (existingHistory.length > 0) {
        let historyListHtml = '<ul class="mb-0 ps-3 mt-1.5 text-dark" style="max-height: 130px; overflow-y: auto;">';
        existingHistory.forEach(function (h) {
            const sid = h.student_id;
            const sName = h.name ? h.name : '';
            const sNick = h.nickname ? ' (' + h.nickname + ')' : '';
            const pastYears = (h.past_years && h.past_years.length > 0) ? h.past_years.join(', ') : (h.latest_year || '');
            const projTitle = (h.projects && h.projects.length > 0) 
                ? (h.projects[0].title_th || h.projects[0].title_en || 'โครงงานเดิม')
                : 'โครงงานเดิม';

            let actionText = 'ย้ายจากโครงงานเดิมมาเข้าโครงงานใหม่นี้ (บันทึกปลดออกในโครงงานเดิม)';
            if (h.action_category === 'active_will_cancel') {
                actionText = 'โครงงานเดิมที่ค้างอยู่จะถูกปรับเป็นยกเลิก และย้ายนักศึกษาไปโครงงานใหม่';
            } else if (h.action_category === 'completed_keep') {
                actionText = 'เคยผ่านโครงงานเดิมแล้ว — เพิ่มเข้าโครงงานใหม่โดยไม่กระทบโครงงานเดิม';
            }

            historyListHtml += `<li class="mb-1">
                <strong>${sid}</strong> ${sName}${sNick} 
                <span class="text-muted small">(ปี ${pastYears}: <em>"${projTitle}"</em>)</span>
                <div class="text-secondary small" style="font-size: 0.75rem;">• ${actionText}</div>
            </li>`;
        });
        historyListHtml += '</ul>';

        historyNoticeHtml = `
            <div class="alert border-0 py-2.5 px-3 rounded-3 text-start small mb-2.5 shadow-sm" style="border-left: 4px solid #0284c7 !important; background: #f0f9ff; color: #0c4a6e;">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="fw-bold text-dark"><i class="fas fa-history text-info me-1.5"></i> ตรวจพบนักศึกษาที่มีโครงงานเดิมในระบบ (${existingHistory.length} คน)</span>
                </div>
                ${historyListHtml}
                <div class="small text-muted border-top border-info-subtle pt-1 mt-1.5" style="font-size: 0.76rem;">
                    <i class="fas fa-info-circle text-info me-1"></i>หมายเหตุ: เฉพาะโครงงานที่ค้างอยู่เท่านั้นที่จะถูกปรับเป็นยกเลิก (โครงงานที่ยกเลิกแล้วจะบันทึกปลดออก และโครงงานที่ผ่านสมบูรณ์แล้วจะไม่ถูกเปลี่ยนแปลง)
                </div>
            </div>
        `;
    }

    if (anomalyCount > 0) {
        // กรณีพบข้อมูลผิดปกติในไฟล์ (เช่น รหัสไม่ครบ 10 หลัก, ไม่มีชื่อโครงงาน)
        $iconBox.removeClass().addClass('d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm bg-warning-subtle text-warning');
        $icon.removeClass().addClass('fas fa-exclamation-triangle');
        $label.text('พบข้อมูลที่ต้องตรวจสอบ!');
        $msg.html(`
            ${historyNoticeHtml}
            <div class="alert alert-warning border-0 py-2 px-3 rounded-3 text-start small mb-2" style="background-color: #fef3c7; color: #92400e;">
                <i class="fas fa-exclamation-circle me-1 text-warning"></i>
                ตรวจพบข้อมูลผิดปกติหรือยังไม่สมบูรณ์ <strong>${anomalyCount} รายการ</strong>
            </div>
            <div class="text-dark fw-medium">คุณแน่ใจหรือไม่ว่าต้องการยืนยันบันทึกข้อมูลนี้?</div>
            <div class="text-muted mt-1" style="font-size: 0.78rem;">(แนะนำ: สามารถกด "กลับไปแก้ไข" เพื่อปรับปรุงข้อมูลให้เรียบร้อยก่อนได้)</div>
        `);
        $btnExec
            .removeClass('btn-success')
            .addClass('btn-warning text-dark')
            .html('<i class="fas fa-exclamation-triangle me-1"></i> ยืนยันบันทึกข้อมูล');
        $btnCancel.text('กลับไปแก้ไข');
    } else {
        // กรณีไม่มีข้อมูลผิดปกติเลย ข้อมูลสมบูรณ์ 100%
        $iconBox.removeClass().addClass('d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm bg-success-subtle text-success');
        $icon.removeClass().addClass('fas fa-check-circle');
        $label.text('ยืนยันการบันทึกข้อมูล?');
        $msg.html(`
            ${historyNoticeHtml}
            <div class="text-dark fw-medium">ข้อมูลนักศึกษาและกลุ่มโครงงานถูกต้องครบถ้วน</div>
            <div class="text-muted mt-1">กรุณาตรวจสอบความถูกต้องก่อนยืนยันนำเข้าสู่ระบบจริง</div>
        `);
        $btnExec
            .removeClass('btn-warning text-dark')
            .addClass('btn-success')
            .html('<i class="fas fa-save me-1"></i> ยืนยันการบันทึก');
        $btnCancel.text('ยกเลิก');
    }

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        $('#modalConfirmSaveData').modal('show');
    }
});

// ดักจับการกดยืนยันใน Modal
$(document).on('click', '#btnExecuteSaveData', function () {
    const modalEl = document.getElementById('modalConfirmSaveData');
    if (modalEl) {
        if (window.bootstrap && bootstrap.Modal) {
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        } else {
            $('#modalConfirmSaveData').modal('hide');
        }
    }
    executeSaveData();
});

/**
 * ฟังก์ชันส่ง AJAX บันทึกข้อมูลลงฐานข้อมูลจริง
 */
function executeSaveData() {
    const $btn = $('#btnConfirmSave');
    const originalHtml = $btn.html();
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึกข้อมูลเข้าสู่ฐานข้อมูล...');

    const finalProjectYear = $('#previewProjectYearInput').val() || globalParsedData.project_year;

    $.ajax({
        url: studentPreviewConfig.storeUrl,
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            _token: studentPreviewConfig.csrfToken,
            project_year: finalProjectYear,
            students: globalParsedData.students,
            projects: globalParsedData.projects
        }),
        success: function (res) {
            $btn.prop('disabled', false).html(originalHtml);
            if (res.status === 'success') {
                // บันทึกสำเร็จ: ล้าง Session ออก
                clearPreviewSession();
                window.location.href = studentPreviewConfig.redirectUrl;
            } else {
                alert(res.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
            }
        },
        error: function (xhr) {
            $btn.prop('disabled', false).html(originalHtml);
            const msg = xhr.responseJSON && xhr.responseJSON.message 
                ? xhr.responseJSON.message 
                : 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
            alert(msg);
        }
    });
}

// หมายเหตุ: Event Listeners สำหรับ Modal แก้ไขโครงงานและนักศึกษา ถูกย้ายไปจัดการใน modal_edit_studentandproject.js เรียบร้อยแล้ว

// เมื่อมีการเปลี่ยนปีโครงงาน ให้บันทึกการเปลี่ยนแปลงลงใน Session ทันที
$(document).on('input change', '#previewProjectYearInput', function () {
    if (globalParsedData) {
        globalParsedData.project_year = $(this).val();
        persistPreviewSession();
    }
});

// เมื่อผู้ใช้คลิกลิงก์เมนูเพื่อออกจากหน้านี้ ให้ล้าง Session ทิ้งเพื่อไม่ให้ค้างเมื่อกลับเข้ามาใหม่ในภายหลัง
$(document).on('click', 'a[href]:not([href^="#"]):not([href^="javascript:"])', function () {
    const href = $(this).attr('href');
    if (href && $(this).attr('target') !== '_blank') {
        clearPreviewSession();
    }
});

// ==============================================================================
// ก้อนที่ 9: ฟังก์ชันจัดการแก้ไขและลบข้อมูลในพรีวิว (LIVE PREVIEW EDIT & REMOVE)
// ==============================================================================

/**
 * คำนวณตัวเลขสถิติภาพรวมใหม่ทุกครั้งที่มีการแก้ไขหรือลบแถว
 */
function recalculateSummary() {
    if (!globalParsedData && window.globalParsedData) {
        globalParsedData = window.globalParsedData;
    }
    if (!globalParsedData) return;

    let p498Count = 0;
    let coop497Count = 0;
    if (globalParsedData.projects) {
        globalParsedData.projects.forEach(function (p) {
            if (p.type === 'coop') coop497Count++;
            else p498Count++;
        });
    }

    const studentsList = Array.isArray(globalParsedData.students)
        ? globalParsedData.students
        : Object.values(globalParsedData.students || {});

    let withProjCount = 0;
    let withoutProjCount = 0;
    studentsList.forEach(function (s) {
        if (s.status_student === 'no_project' || !s.project_no) {
            withoutProjCount++;
        } else {
            withProjCount++;
        }
    });

    globalParsedData.summary = {
        total_students: studentsList.length,
        total_projects: (globalParsedData.projects ? globalParsedData.projects.length : 0),
        project_498_count: p498Count,
        coop_497_count: coop497Count,
        students_with_project_count: withProjCount,
        students_without_project_count: withoutProjCount
    };
    persistPreviewSession();
}
window.recalculateSummary = recalculateSummary;

// หมายเหตุ: ฟังก์ชัน openEditProjectModal, showEmptySpecialAdvisorNotice, addSpecialAdvisorRow, removeSpecialAdvisorRow, onSpecialAdvisorSelectChange, onSpecialAdvisorNameInput, saveEditProject ถูกย้ายไปอยู่ใน modal_edit_studentandproject.js เรียบร้อยแล้ว



/**
 * 9.3 ลบกลุ่มโครงงานออกจากการนำเข้า
 * @param {number} idx - ลำดับ Index ของโครงการ
 */
function removeProject(idx) {
    if (!globalParsedData || !globalParsedData.projects[idx]) return;

    const p = globalParsedData.projects[idx];
    const groupName = p.title_th || ('กลุ่มที่ ' + (p.project_no || (idx + 1)));

    if (!confirm('ยืนยันการนำโครงงาน "' + groupName + '" ออกจากรายการนำเข้าหรือไม่?\n(สมาชิกในกลุ่มนี้จะถูกปรับสถานะเป็น "ยังไม่มีโครงงาน" อัตโนมัติ)')) {
        return;
    }

    // ปรับสถานะสมาชิกในกลุ่มให้กลายเป็น no_project
    if (p.student_ids && p.student_ids.length > 0) {
        p.student_ids.forEach(function (sid) {
            let studentObj = null;
            if (Array.isArray(globalParsedData.students)) {
                studentObj = globalParsedData.students.find(s => s.student_id === sid);
            } else if (globalParsedData.students && globalParsedData.students[sid]) {
                studentObj = globalParsedData.students[sid];
            }

            if (studentObj) {
                studentObj.project_no = null;
                studentObj.status_student = 'no_project';
                studentObj.is_edited = true;

                // ตรวจสอบว่ามีใน students_without_project แล้วหรือยัง
                if (!globalParsedData.students_without_project) {
                    globalParsedData.students_without_project = [];
                }
                const alreadyInNoProj = globalParsedData.students_without_project.some(s => s.student_id === sid);
                if (!alreadyInNoProj) {
                    globalParsedData.students_without_project.push(studentObj);
                }
            }
        });
    }

    // ลบกลุ่มออกจาก Array
    globalParsedData.projects.splice(idx, 1);

    // คำนวณสรุปใหม่และรีเรนเดอร์
    recalculateSummary();
    renderLivePreview(globalParsedData);
}
window.removeProject = removeProject;

// หมายเหตุ: ฟังก์ชัน openEditStudentModal และ saveEditStudent ถูกย้ายไปอยู่ใน modal_edit_studentandproject.js เรียบร้อยแล้ว

/**
 * 9.6 ลบนักศึกษาออกจากการนำเข้า
 * @param {string} studentId - รหัสนักศึกษา
 */
function removeStudent(studentId) {
    if (!confirm('ยืนยันการนำนักศึกษารหัส ' + studentId + ' ออกจากรายการนำเข้าทั้งหมดหรือไม่?')) {
        return;
    }

    // 1. ลบจากก้อน students
    if (Array.isArray(globalParsedData.students)) {
        globalParsedData.students = globalParsedData.students.filter(s => s.student_id !== studentId);
    } else if (globalParsedData.students && globalParsedData.students[studentId]) {
        delete globalParsedData.students[studentId];
    }

    // 2. ลบจาก students_without_project
    if (globalParsedData.students_without_project) {
        globalParsedData.students_without_project = globalParsedData.students_without_project.filter(s => s.student_id !== studentId);
    }

    // 3. ลบออกจากสมาชิกในโครงงาน
    if (globalParsedData.projects && globalParsedData.projects.length > 0) {
        globalParsedData.projects.forEach(function (p) {
            if (p.student_ids) {
                p.student_ids = p.student_ids.filter(id => id !== studentId);
            }
            if (p.members) {
                p.members = p.members.filter(m => m.student_id !== studentId);
            }
        });
    }

    recalculateSummary();
    renderLivePreview(globalParsedData);
}
window.removeStudent = removeStudent;
