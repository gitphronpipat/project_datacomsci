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
        $('#cardTotalStudents').html(Number(stat.total_students || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">คน</span>');
        let batchHtml = '';
        const batchEntries = stat.student_batches ? Object.entries(stat.student_batches) : [];
        if (batchEntries.length > 0) {
            const spanClass = batchEntries.length === 1 ? ' stat-badge-span-2' : '';
            for (const [batch, count] of batchEntries) {
                batchHtml += '<span class="badge stat-pill-primary' + spanClass + '"><span class="stat-badge-label">รหัส ' + batch + '</span><span class="stat-badge-val">' + count + ' คน</span></span>';
            }
        } else {
            batchHtml = '<span class="text-muted small stat-badge-span-2">-</span>';
        }
        $('#cardStudentBatches').html(batchHtml);

        // 2. การ์ดกลุ่มโครงงาน
        $('#cardTotalProjects').html(Number(stat.total_projects || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">กลุ่ม</span>');
        $('#badgeProjCourse').html('<span class="stat-badge-label"><i class="fas fa-project-diagram me-1"></i>การเรียนรู้อิสระ</span><span class="stat-badge-val">' + (stat.project_course || 0) + '</span>');
        $('#badgeCoopCourse').html('<span class="stat-badge-label"><i class="fas fa-building me-1"></i>สหกิจศึกษา</span><span class="stat-badge-val">' + (stat.coop_course || 0) + '</span>');

        // 3. การ์ดสถานะนักศึกษา (ครบ 5 สถานะ: doing, passed, missing, cancelled, no_project)
        $('#cardStudentDoingCount').html(Number(stat.student_doing || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">คนกำลังทำ</span>');
        $('#badgeStudentDoingStatus').html('<span class="stat-badge-label"><i class="fas fa-clock me-1"></i>กำลังทำ</span><span class="stat-badge-val">' + (stat.student_doing || 0) + '</span>');
        $('#badgeStudentPassedStatus').html('<span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>ผ่านแล้ว</span><span class="stat-badge-val">' + (stat.student_passed || 0) + '</span>');
        $('#badgeStudentMissingStatus').html('<span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ขาดการติดต่อ</span><span class="stat-badge-val">' + (stat.student_missing || 0) + '</span>');
        $('#badgeStudentCancelledStatus').html('<span class="stat-badge-label"><i class="fas fa-ban me-1"></i>ยกเลิกโครงงาน</span><span class="stat-badge-val">' + (stat.student_cancelled || 0) + '</span>');
        $('#badgeStudentNoProjectStatus').html('<span class="stat-badge-label"><i class="fas fa-user-clock me-1"></i>ยังไม่มีโครงงาน</span><span class="stat-badge-val">' + (stat.student_no_project || 0) + '</span>');

        // 4. การ์ดสถานะโครงงาน (ครบ 7 สถานะ: wait, waiting_exam_50, passed_50, waiting_exam_100, success, publish, cancel)
        $('#cardWaitProjects').html(Number(stat.status_wait || 0).toLocaleString('en-US') + ' <span class="fs-6 fw-normal stat-card-unit">กลุ่มดำเนินการ</span>');
        $('#badgeWaitStatus').html('<span class="stat-badge-label"><i class="fas fa-clock me-1"></i>ดำเนินการ</span><span class="stat-badge-val">' + (stat.status_wait || 0) + '</span>');
        $('#badgeWaitingExam50Status').html('<span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 50%</span><span class="stat-badge-val">' + (stat.status_waiting_exam_50 || 0) + '</span>');
        $('#badgePassed50Status').html('<span class="stat-badge-label"><i class="fas fa-hourglass-half me-1"></i>ผ่าน 50%</span><span class="stat-badge-val">' + (stat.status_passed_50 || 0) + '</span>');
        $('#badgeWaitingExam100Status').html('<span class="stat-badge-label"><i class="fas fa-calendar-check me-1"></i>รอสอบ 100%</span><span class="stat-badge-val">' + (stat.status_waiting_exam_100 || 0) + '</span>');
        $('#badgeSuccessStatus').html('<span class="stat-badge-label"><i class="fas fa-check-circle me-1"></i>สำเร็จ</span><span class="stat-badge-val">' + (stat.status_success || 0) + '</span>');
        $('#badgePublishStatus').html('<span class="stat-badge-label"><i class="fas fa-globe me-1"></i>เผยแพร่</span><span class="stat-badge-val">' + (stat.status_publish || 0) + '</span>');
        $('#badgeCancelStatus').html('<span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ยกเลิก</span><span class="stat-badge-val">' + (stat.status_cancel || 0) + '</span>');

        // 5. การ์ดปีที่ทำโครงงาน
        const rawYear = String(year || '').trim().replace(/^ปี\s*พ\.ศ\.\s*/, '').replace(/^พ\.ศ\.\s*/, '');
        const safeYear = $('<div>').text(rawYear).html();
        $('#cardCurrentYearDisplay').html(
            rawYear
                ? '<span class="fs-6 fw-normal stat-card-unit">ปี พ.ศ.</span> ' + safeYear
                : '-'
        );
        $('#cardYearBadge').html('<span class="stat-badge-label"><i class="fas fa-calendar-alt me-1"></i>ข้อมูลปี ' + year + (year === window.LATEST_YEAR ? ' (ล่าสุด)' : '') + '</span>');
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

            // แสดงนักศึกษาที่ยังไม่มีกลุ่ม (no_project หรือ data-year ว่าง) ไว้เสมอไม่ว่าจะเลือกปีใด
            if (filterYear && rowYear !== '' && rowStatus !== 'no_project' && rowYear !== filterYear) return false;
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

            // แสดงนักศึกษาที่ยังไม่มีกลุ่ม (no_project หรือ data-year ว่าง) ไว้เสมอไม่ว่าจะเลือกปีใด
            if (filterYear && rowYear !== '' && rowStatus !== 'no_project' && rowYear !== filterYear) return false;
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

        const $opt50 = $statusSelect.find('option[value="waiting_exam_50"], option[value="passed_50"]');
        if (isCoop) {
            // รีเซ็ตค่ากลับเป็นทุกสถานะก่อนสั่งซ่อน
            if (['waiting_exam_50', 'passed_50'].includes($statusSelect.val()) || $opt50.is(':selected')) {
                $statusSelect.val('');
            }
            $opt50.prop('disabled', true).addClass('d-none').hide();
        } else {
            $opt50.prop('disabled', false).removeClass('d-none').show();
        }

        const $wrapper = $statusSelect.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $customOpt50 = $wrapper.find('.custom-select-option[data-val="waiting_exam_50"], .custom-select-option[data-val="passed_50"]');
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