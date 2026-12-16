/**
 * =========================================================
 * จัดการตัวกรองตารางและการ์ดสถิติของหน้านักศึกษา (2 ขั้นตอน: กลุ่มโครงงาน & บัญชีนักศึกษา)
 * ที่ตั้งไฟล์: public/js/student/page_student_table_and_card.js
 * =========================================================
 */
$(document).ready(function () {
    'use strict';

    // เปิดแท็บ Step 2 อัตโนมัติเมื่อเปลี่ยนปีการศึกษาจากแท็บบัญชีนักศึกษา (?step=2)
    try {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('step') === '2') {
            $('.step-btn[data-step="2"]').trigger('click');
        }
    } catch (e) {}

    // 1. ฟังก์ชันอัปเดตตัวเลขในการ์ดสรุปทั้ง 4 ใบให้สะท้อนเฉพาะปีการศึกษาที่เลือก
    function updateCardStats(year) {
        if (!window.YEAR_STATS || !window.YEAR_STATS[year]) return;
        const stat = window.YEAR_STATS[year];

        // 1. การ์ดนักศึกษา
        $('#cardTotalStudents').text((stat.total_students || 0) + ' คน');
        let batchHtml = '';
        if (stat.student_batches && Object.keys(stat.student_batches).length > 0) {
            for (const [batch, count] of Object.entries(stat.student_batches)) {
                batchHtml += '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">รหัส ' + batch + ': ' + count + ' คน</span> ';
            }
        } else {
            batchHtml = '<span class="text-muted small">-</span>';
        }
        $('#cardStudentBatches').html(batchHtml);

        // 2. การ์ดกลุ่มโครงงาน
        $('#cardTotalProjects').text((stat.total_projects || 0) + ' กลุ่ม');
        $('#cardProjectSubtext').text('โครงงาน ' + (stat.project_course || 0) + ' / สหกิจ ' + (stat.coop_course || 0));
        $('#badgeProjCourse').html('<i class="fas fa-project-diagram me-1"></i>โครงงาน 498: ' + (stat.project_course || 0));
        $('#badgeCoopCourse').html('<i class="fas fa-building me-1"></i>สหกิจ 497: ' + (stat.coop_course || 0));

        // 3. การ์ดสถานะนักศึกษา (ครบ 5 สถานะ: doing, passed, missing, cancelled, no_project)
        $('#cardStudentDoingCount').text((stat.student_doing || 0) + ' คนกำลังทำ');
        $('#cardStudentStatusSubtext').text('ผ่านแล้ว ' + (stat.student_passed || 0) + ' / ขาดติดต่อ ' + (stat.student_missing || 0) + ' / ยกเลิก ' + (stat.student_cancelled || 0) + ' / รอจัดกลุ่ม ' + (stat.student_no_project || 0));
        $('#badgeStudentDoingStatus').html('<i class="fas fa-clock me-1"></i>กำลังทำ: ' + (stat.student_doing || 0));
        $('#badgeStudentPassedStatus').html('<i class="fas fa-check-circle me-1"></i>ผ่านแล้ว: ' + (stat.student_passed || 0));
        $('#badgeStudentMissingStatus').html('<i class="fas fa-times-circle me-1"></i>ขาดการติดต่อ: ' + (stat.student_missing || 0));
        $('#badgeStudentCancelledStatus').html('<i class="fas fa-ban me-1"></i>ยกเลิกโครงงาน: ' + (stat.student_cancelled || 0));
        $('#badgeStudentNoProjectStatus').html('<i class="fas fa-user-clock me-1"></i>ยังไม่มีโครงงาน: ' + (stat.student_no_project || 0));

        // 4. การ์ดสถานะโครงงาน (ครบ 5 สถานะ: wait, passed_50, success, publish, cancel)
        $('#cardWaitProjects').text((stat.status_wait || 0) + ' กลุ่มดำเนินการ');
        $('#cardStatusSubtext').text('ผ่าน 50%: ' + (stat.status_passed_50 || 0) + ' / สำเร็จ ' + (stat.status_success || 0) + ' / เผยแพร่ ' + (stat.status_publish || 0) + ' / ยกเลิก ' + (stat.status_cancel || 0));
        $('#badgeWaitStatus').html('<i class="fas fa-clock me-1"></i>ดำเนินการ: ' + (stat.status_wait || 0));
        $('#badgePassed50Status').html('<i class="fas fa-hourglass-half me-1"></i>ผ่าน 50%: ' + (stat.status_passed_50 || 0));
        $('#badgeSuccessStatus').html('<i class="fas fa-check-circle me-1"></i>สำเร็จ: ' + (stat.status_success || 0));
        $('#badgePublishStatus').html('<i class="fas fa-globe me-1"></i>เผยแพร่: ' + (stat.status_publish || 0));
        $('#badgeCancelStatus').html('<i class="fas fa-times-circle me-1"></i>ยกเลิก: ' + (stat.status_cancel || 0));

        // 5. การ์ดปีที่ทำโครงงาน
        $('#cardCurrentYearDisplay').text('ปี พ.ศ. ' + year);
        $('#cardYearSubtext').text(year === window.LATEST_YEAR ? 'ปีล่าสุดที่มีข้อมูลในระบบ' : 'ข้อมูลย้อนหลังปีการศึกษา ' + year);
        $('#cardYearBadge').html('<i class="fas fa-calendar-alt me-1"></i>ข้อมูลปี ' + year + (year === window.LATEST_YEAR ? ' (ล่าสุด)' : ''));
    }

    // 2. ฟังก์ชันอ่านว่าปัจจุบันเปิดอยู่ที่ Step ไหน (1 หรือ 2)
    function getActiveStep() {
        const $activePane = $('.step-pane.active');
        if ($activePane.length > 0) {
            return String($activePane.data('step') || '1');
        }
        try {
            return String(sessionStorage.getItem('active_student_step') || '1');
        } catch (e) {
            return '1';
        }
    }

    // 3. ฟังก์ชันซิงค์การ์ดสถิติ 4 ใบให้ตรงกับปีการศึกษาที่เลือกของ Step นั้นๆ
    function syncCardStatsByStep(step) {
        step = String(step || getActiveStep());
        let targetYear = '';
        if (step === '1') {
            targetYear = $('#selectFilterProjectGroupYear').val();
        } else if (step === '2') {
            targetYear = $('#selectFilterStudentYear').val();
        }

        if (!targetYear) {
            targetYear = window.LATEST_YEAR;
        }

        if (targetYear) {
            updateCardStats(targetYear);
        }
    }

    // 4. ลงทะเบียนระบบกรองข้อมูล DataTables สำหรับทั้ง 2 ตาราง
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        // 1. ตารางข้อมูลกลุ่มโครงงาน (#tableProjectGroups - Step 1)
        if (settings.nTable.id === 'tableProjectGroups') {
            const $row = $(settings.aoData[dataIndex].nTr);
            const rowYear = $row.attr('data-year') || '';
            const rowType = $row.attr('data-type') || '';
            const rowStatus = $row.attr('data-status') || '';

            const filterYear = $('#selectFilterProjectGroupYear').val();
            const filterType = $('#selectFilterProjectGroupType').val();
            const filterStatus = $('#selectFilterProjectGroupStatus').val();

            if (filterYear && rowYear !== filterYear) return false;
            if (filterType && rowType !== filterType) return false;
            if (filterStatus && rowStatus !== filterStatus) return false;

            return true;
        }

        // 2. ตารางบัญชีนักศึกษา (#tableStudentAccounts - Step 2)
        if (settings.nTable.id === 'tableStudentAccounts') {
            const $row = $(settings.aoData[dataIndex].nTr);
            const rowYear = $row.attr('data-year') || '';
            const rowStatus = $row.attr('data-status-student') || '';

            const filterYear = $('#selectFilterStudentYear').val();
            const filterStatus = $('#selectFilterStudentStatus').val();

            if (filterYear && rowYear !== filterYear) return false;
            if (filterStatus && rowStatus !== filterStatus) return false;

            return true;
        }

        return true;
    });

    // 5. ดักฟังเมื่อเปลี่ยนตัวกรองของตารางกลุ่มโครงงาน (#selectFilterProjectGroupYear) — โหลดใหม่เฉพาะปีที่เลือกจาก SQL
    $(document).on('change', '#selectFilterProjectGroupYear', function () {
        const selectedYear = $(this).val().trim();
        if (selectedYear && String(selectedYear) !== String(window.SELECTED_YEAR || '')) {
            window.location.href = window.location.pathname + '?year=' + encodeURIComponent(selectedYear);
            return;
        }
        updateCardStats(selectedYear);
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableProjectGroups')) {
            $('#tableProjectGroups').DataTable().draw();
        }
    });

    // [บล็อก: ซ่อนตัวเลือก "ผ่านสอบ 50%" ในตัวกรองสถานะ เมื่อเลือกประเภทวิชาเป็น สหกิจศึกษา (coop)]
    // • ก่อนหน้า: ผู้ใช้เลือกประเภทวิชา (#selectFilterProjectGroupType) ในแถบตัวกรองตารางกลุ่มโครงงาน
    // • การทำงาน: หากเลือก coop ให้ซ่อน option[value="passed_50"] ทั้งใน select แท้และ Custom Select Wrapper และดีดค่ากลับเป็น "ทุกสถานะ" หากเลือก 50% ค้างไว้
    // • ถัดไป: รอให้ DataTables วาดตารางใหม่ตามค่าที่กรองล่าสุด
    function syncProjectFilterStatusOptions(typeVal) {
        const isCoop = (typeVal === 'coop');
        const $statusSelect = $('#selectFilterProjectGroupStatus');
        if ($statusSelect.length === 0) return;

        const $opt50 = $statusSelect.find('option[value="passed_50"]');
        if (isCoop) {
            // รีเซ็ตค่ากลับเป็นทุกสถานะก่อนสั่ง disabled
            if ($statusSelect.val() === 'passed_50' || $opt50.is(':selected')) {
                $statusSelect.val('');
            }
            $opt50.prop('disabled', true).hide();
        } else {
            $opt50.prop('disabled', false).show();
        }

        const $wrapper = $statusSelect.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $customOpt50 = $wrapper.find('.custom-select-option[data-val="passed_50"]');
            // ต้องสลับคลาส d-none/d-flex เพราะ d-flex ใช้ !important ทำให้ .hide() เดิมไม่ทำงาน
            $customOpt50.toggleClass('d-none', isCoop).toggleClass('d-flex', !isCoop);
        }

        if (window.syncCustomSelect) {
            window.syncCustomSelect($statusSelect);
        }
    }

    // ซิงค์ตัวกรองสถานะทันทีเมื่อโหลดหน้า (รองรับกรณีเบราว์เซอร์จำค่า coop ค้างไว้)
    if ($('#selectFilterProjectGroupType').length > 0) {
        syncProjectFilterStatusOptions($('#selectFilterProjectGroupType').val());
    }

    // 6. ดักฟังเมื่อเปลี่ยนประเภทวิชา หรือ สถานะโครงงาน (#selectFilterProjectGroupType, #selectFilterProjectGroupStatus)
    $(document).on('change', '#selectFilterProjectGroupType', function () {
        syncProjectFilterStatusOptions($(this).val());
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableProjectGroups')) {
            $('#tableProjectGroups').DataTable().draw();
        }
    });

    $(document).on('change', '#selectFilterProjectGroupStatus', function () {
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableProjectGroups')) {
            $('#tableProjectGroups').DataTable().draw();
        }
    });

    // 7. ปุ่ม 'คืนค่ารายการ' ของตารางกลุ่มโครงงาน (#tableProjectGroups_wrapper .btn-reset-filter)
    $(document).on('click', '#tableProjectGroups_wrapper .btn-reset-filter', function () {
        if (window.LATEST_YEAR && String(window.SELECTED_YEAR || '') !== String(window.LATEST_YEAR)) {
            window.location.href = window.location.pathname + '?year=' + encodeURIComponent(window.LATEST_YEAR);
            return;
        }
        $('#selectFilterProjectGroupYear').val(window.LATEST_YEAR);
        $('#selectFilterProjectGroupType').val('');
        $('#selectFilterProjectGroupStatus').val('');
        syncProjectFilterStatusOptions('');

        if (window.syncCustomSelect) {
            window.syncCustomSelect('#selectFilterProjectGroupYear');
            window.syncCustomSelect('#selectFilterProjectGroupType');
            window.syncCustomSelect('#selectFilterProjectGroupStatus');
        }

        $('#tableProjectGroups_wrapper .dataTables_filter input').val('');
        updateCardStats(window.LATEST_YEAR);
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableProjectGroups')) {
            const dt = $('#tableProjectGroups').DataTable();
            dt.search('').order([[0, 'asc']]).draw();
        }
    });

    // 8. ดักฟังเมื่อเปลี่ยนปีการศึกษาในหัวตารางบัญชีนักศึกษา (#selectFilterStudentYear) — โหลดใหม่เฉพาะปีที่เลือกจาก SQL
    $(document).on('change', '#selectFilterStudentYear', function () {
        const selectedYear = $(this).val().trim();
        if (selectedYear && String(selectedYear) !== String(window.SELECTED_YEAR || '')) {
            window.location.href = window.location.pathname + '?year=' + encodeURIComponent(selectedYear) + '&step=2';
            return;
        }
        updateCardStats(selectedYear);
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableStudentAccounts')) {
            $('#tableStudentAccounts').DataTable().draw();
        }
    });

    // 9. ดักฟังเมื่อเปลี่ยนสถานะนักศึกษาในหัวตารางบัญชีนักศึกษา (#selectFilterStudentStatus)
    $(document).on('change', '#selectFilterStudentStatus', function () {
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableStudentAccounts')) {
            $('#tableStudentAccounts').DataTable().draw();
        }
    });

    // 10. ปุ่ม 'คืนค่ารายการ' ของตารางบัญชีนักศึกษา (#tableStudentAccounts_wrapper .btn-reset-filter)
    $(document).on('click', '#tableStudentAccounts_wrapper .btn-reset-filter', function () {
        if (window.LATEST_YEAR && String(window.SELECTED_YEAR || '') !== String(window.LATEST_YEAR)) {
            window.location.href = window.location.pathname + '?year=' + encodeURIComponent(window.LATEST_YEAR) + '&step=2';
            return;
        }
        $('#selectFilterStudentYear').val(window.LATEST_YEAR);
        $('#selectFilterStudentStatus').val('');
        if (window.syncCustomSelect) {
            window.syncCustomSelect('#selectFilterStudentYear');
            window.syncCustomSelect('#selectFilterStudentStatus');
        }

        $('#tableStudentAccounts_wrapper .dataTables_filter input').val('');
        updateCardStats(window.LATEST_YEAR);
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableStudentAccounts')) {
            const dt = $('#tableStudentAccounts').DataTable();
            dt.search('').order([[0, 'asc']]).draw();
        }
    });

    // 10. เมื่อคลิกสลับแท็บ Step (Step 1 <-> Step 2): สลับข้อมูลการ์ดสถิติตามปีที่ถูกกรองค้างไว้ของ Step นั้นทันที
    $(document).on('click', '.step-btn', function () {
        const step = $(this).data('step');
        if (step) {
            syncCardStatsByStep(step);
        }
    });

    // 11. บังคับกรอง จัด Toolbar แถวเดียว และอัปเดตสถิติการ์ดเริ่มต้นทันทีที่หน้าเว็บพร้อม
    function initProjectFilter() {
        let ready = true;

        // ตารางที่ 1: ข้อมูลกลุ่มโครงงาน (Step 1)
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableProjectGroups') && $('#tableProjectGroups_wrapper .dataTables_length').length > 0) {
            if (window.setupSingleRowToolbar) {
                window.setupSingleRowToolbar('tableProjectGroups', 'projectGroupsTableFilters');
            }
            $('#tableProjectGroups').DataTable().draw();
        } else {
            ready = false;
        }

        // ตารางที่ 2: บัญชีนักศึกษา (Step 2)
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableStudentAccounts') && $('#tableStudentAccounts_wrapper .dataTables_length').length > 0) {
            if (window.setupSingleRowToolbar) {
                window.setupSingleRowToolbar('tableStudentAccounts', 'studentTableFilters');
            }
            $('#tableStudentAccounts').DataTable().draw();
        } else {
            ready = false;
        }

        if (ready) {
            syncCardStatsByStep(getActiveStep());
        } else {
            setTimeout(initProjectFilter, 50);
        }
    }
    initProjectFilter();
});