/**
 * ==============================================================================
 * สคริปต์ควบคุม Modal แก้ไขข้อมูลกลุ่มโครงงาน และ ข้อมูลนักศึกษา (ฉบับแยกโมดูลกลาง)
 * ตำแหน่งไฟล์: public/js/student/modal_edit_studentandproject.js
 * ==============================================================================
 * ออกแบบเพื่อรองรับการใช้งานซ้ำ (Reusability):
 * 1. หน้าเพิ่มข้อมูล/พรีวิว CSV (page_student_add.blade.php): แก้ไขข้อมูลใน Memory ก่อนบันทึก
 * 2. หน้ารายการนักศึกษาหลัก (page_student.blade.php): แก้ไขข้อมูลและบันทึกลงฐานข้อมูลจริง
 * ==============================================================================
 */

(function (window, $) {
    'use strict';

    // ออบเจกต์เก็บ Callback ฟังก์ชันสำหรับแต่ละหน้าที่เรียกใช้งาน
    window.ModalEditCallbacks = window.ModalEditCallbacks || {
        onSaveProject: null,
        onSaveStudent: null
    };

    // ==============================================================================
    // 1. ฟังก์ชันซิงค์และเชื่อมโยงอาจารย์ในระบบกับ Custom Select Smooth
    // ==============================================================================

    /**
     * ค้นหาและจับคู่อาจารย์/เจ้าหน้าที่ในระบบอย่างแม่นยำ
     * รองรับทั้งค้นหาด้วย ID, ค้นหาด้วยชื่อตรงเป๊ะ, ค้นหาแบบตัดคำนำหน้า (ผศ.ดร./อ./ฯลฯ)
     * ทำงานได้ทันทีโดยไม่ต้องพึ่งพา StudentVerify และใช้ได้กับทุกหน้าในระบบ
     * @param {string} name - ชื่ออาจารย์/เจ้าหน้าที่
     * @param {string|Array|null} roleFilter - กรองบทบาท ('teacher', 'officer', หรือ null)
     * @param {number|string|null} targetId - รหัส ID จากฐานข้อมูล
     * @param {jQuery|null} $select - Dropdown select element (เพื่อค้นหา option ที่มีอยู่จริง)
     * @returns {Object|null} { id, name, role, text }
     */
    function findTeacherMatch(name, roleFilter, targetId, $select) {
        // 1. ตรวจสอบด้วย targetId ก่อนเสมอถ้ามี (แม่นยำที่สุด)
        if (targetId !== undefined && targetId !== null && String(targetId).trim() !== '') {
            const strId = String(targetId).trim();
            if ($select && $select.length > 0) {
                const $optById = $select.find(`option[data-id="${strId}"]`);
                if ($optById.length > 0) {
                    return {
                        id: strId,
                        name: $optById.val(),
                        role: $optById.data('role') || 'teacher',
                        text: $optById.text()
                    };
                }
            }
            if (window.TEACHERS_LIST && Array.isArray(window.TEACHERS_LIST)) {
                const t = window.TEACHERS_LIST.find(x => String(x.id) === strId);
                if (t) {
                    return { id: t.id, name: t.name, role: t.role, text: t.name };
                }
            }
        }

        // 2. ถ้าไม่มี ID หรือหาด้วย ID ไม่พบ ให้ค้นหาด้วยชื่อ
        if (!name) return null;
        const clean = String(name).replace(/\s+/g, ' ').trim().toLowerCase();
        if (!clean || clean === '-' || clean === 'ไม่มี') return null;

        // ถ้าหน้าไหนโหลด StudentVerify ไว้ ก็สามารถเรียกใช้ร่วมกันได้
        if (window.StudentVerify && typeof window.StudentVerify.findTeacher === 'function') {
            const svFound = window.StudentVerify.findTeacher(name, roleFilter);
            if (svFound) return svFound;
        }

        const stripPrefix = function (str) {
            return String(str || '').replace(/^(ผศ\.ดร\.|รศ\.ดร\.|ศ\.ดร\.|ผศ\.|รศ\.|ศ\.|ดร\.|อ\.|อาจารย์|นาย|นาง|นางสาว|น\.ส\.)\s*/i, '').trim();
        };
        const cleanNoPrefix = stripPrefix(clean);

        // 2.1 ค้นหาจาก options ใน <select> โดยตรง
        if ($select && $select.length > 0) {
            let matched = null;
            // 2.1.1 ตรงกัน 100% กับ option value
            $select.find('option').each(function () {
                if (matched) return;
                const val = $(this).val();
                if (!val || val === '_EXTERNAL_') return;
                const valClean = val.replace(/\s+/g, ' ').trim().toLowerCase();
                if (valClean === clean) {
                    matched = {
                        id: $(this).data('id') || '',
                        name: val,
                        role: $(this).data('role') || 'teacher',
                        text: $(this).text()
                    };
                }
            });
            if (matched) return matched;

            // 2.1.2 ค้นหาแบบตัดคำนำหน้าออก
            if (cleanNoPrefix.length >= 3) {
                $select.find('option').each(function () {
                    if (matched) return;
                    const val = $(this).val();
                    if (!val || val === '_EXTERNAL_') return;
                    const valNoPrefix = stripPrefix(val.toLowerCase());
                    if (valNoPrefix === cleanNoPrefix || valNoPrefix.includes(cleanNoPrefix) || cleanNoPrefix.includes(valNoPrefix)) {
                        matched = {
                            id: $(this).data('id') || '',
                            name: val,
                            role: $(this).data('role') || 'teacher',
                            text: $(this).text()
                        };
                    }
                });
                if (matched) return matched;
            }
        }

        // 2.2 ค้นหาจาก window.TEACHERS_LIST
        if (window.TEACHERS_LIST && Array.isArray(window.TEACHERS_LIST)) {
            const matchesRole = function (t) {
                if (!roleFilter) return true;
                if (Array.isArray(roleFilter)) return roleFilter.includes(t.role);
                return t.role === roleFilter;
            };

            // ตรงกัน 100%
            let tFound = window.TEACHERS_LIST.find(function (t) {
                if (!matchesRole(t)) return false;
                const tName = (t.name || '').replace(/\s+/g, ' ').trim().toLowerCase();
                return tName === clean;
            });
            if (tFound) return { id: tFound.id, name: tFound.name, role: tFound.role, text: tFound.name };

            // ตัดคำนำหน้าออก
            if (cleanNoPrefix.length >= 3) {
                tFound = window.TEACHERS_LIST.find(function (t) {
                    if (!matchesRole(t)) return false;
                    const tNoPrefix = stripPrefix((t.name || '').toLowerCase());
                    return tNoPrefix === cleanNoPrefix || tNoPrefix.includes(cleanNoPrefix) || cleanNoPrefix.includes(tNoPrefix);
                });
                if (tFound) return { id: tFound.id, name: tFound.name, role: tFound.role, text: tFound.name };
            }
        }

        return null;
    }

    /**
     * ซิงค์ค่าระหว่าง Input ข้อความ และ Dropdown อาจารย์ในระบบ
     * @param {string} inputId - ID ช่อง Input ข้อความ
     * @param {string} selectId - ID ของ Dropdown Select
     * @param {string} hiddenId - ID ช่อง Hidden เก็บ ID อาจารย์
     * @param {string} rawName - ชื่ออาจารย์
     * @param {string|Array|null} roleFilter - กรองบทบาทอาจารย์
     * @param {number|string|null} targetId - ID อาจารย์จากฐานข้อมูล
     */
    function syncAdvisorField(inputId, selectId, hiddenId, rawName, roleFilter, targetId) {
        const $input = $(inputId);
        const $select = $(selectId);
        const $hidden = $(hiddenId);

        $input.val(rawName || '');
        $select.val('');
        $hidden.val(targetId || '');

        const found = findTeacherMatch(rawName, roleFilter, targetId, $select);
        if (found) {
            $select.val(found.name);
            $hidden.val(found.id || targetId || '');
            if (!$input.val()) {
                $input.val(found.name);
            }
        }

        // ซิงค์ข้อความแสดงผลใน custom-select-smooth
        if (window.syncCustomSelect && $select.length > 0) {
            window.syncCustomSelect($select[0]);
        }

        // อัปเดตข้อความใน UI wrapper เพิ่มเติม เพื่อความชัวร์ 100%
        const $wrapper = $select.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $selectedOpt = $select.find('option:selected');
            const displayText = ($selectedOpt.length > 0 && $selectedOpt.val())
                ? $selectedOpt.text()
                : ($select.find('option').first().text() || 'เลือกอาจารย์ในระบบ');
            $wrapper.find('.current-text').text(displayText);
            $wrapper.find('.custom-select-option').removeClass('active');
            const curVal = $select.val();
            if (curVal) {
                $wrapper.find('.custom-select-option').filter(function () {
                    return $(this).attr('data-val') === curVal;
                }).addClass('active');
            }
        }
    }

    /**
     * เมื่อพิมพ์ในช่อง Input ข้อความ ให้ค้นหาและซิงค์ตัวเลือกใน Dropdown อัตโนมัติ
     */
    function syncCustomSelectFromInput(selectId, hiddenId, val, roleFilter) {
        const $select = $(selectId);
        const $hidden = $(hiddenId);
        const found = findTeacherMatch(val, roleFilter, null, $select);
        const matchedName = found ? found.name : '';
        const matchedId = found ? found.id : '';

        $select.val(matchedName);
        $hidden.val(matchedId);

        if (window.syncCustomSelect && $select.length > 0) {
            window.syncCustomSelect($select[0]);
        }

        const $wrapper = $select.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $selectedOpt = $select.find('option:selected');
            const displayText = ($selectedOpt.length > 0 && $selectedOpt.val())
                ? $selectedOpt.text()
                : ($select.find('option').first().text() || 'เลือกอาจารย์ในระบบ');
            $wrapper.find('.current-text').text(displayText);
            $wrapper.find('.custom-select-option').removeClass('active');
            if (matchedName) {
                $wrapper.find('.custom-select-option').filter(function () {
                    return $(this).attr('data-val') === matchedName;
                }).addClass('active');
            }
        }
    }

    // ==============================================================================
    // 2. จัดการที่ปรึกษาพิเศษ (Special Advisors Management)
    // ==============================================================================

    /**
     * แสดงข้อความแจ้งเตือนเมื่อยังไม่มีที่ปรึกษาพิเศษ
     */
    function showEmptySpecialAdvisorNotice() {
        if ($('#specialAdvisorsContainer .special-advisor-row').length === 0) {
            $('#specialAdvisorsContainer').empty();
        }
    }

    /**
     * เพิ่มแถวที่ปรึกษาพิเศษใหม่ (รองรับ อาจารย์, เจ้าหน้าที่, บุคคลภายนอก พร้อม custom-select-smooth)
     * @param {Object} data - { name: '', admin_id: null, role: 'external', is_external: true }
     */
    function addSpecialAdvisorRow(data) {
        data = data || { name: '', admin_id: null, role: 'external', is_external: true };
        const container = document.getElementById('specialAdvisorsContainer');
        if (!container) return;

        $('#emptySpecialAdvisorAlert').remove();

        // ตรวจสอบและค้นหาอาจารย์หรือเจ้าหน้าที่ในระบบอัตโนมัติหากยังไม่มี admin_id
        if (!data.admin_id && data.name) {
            const found = findTeacherMatch(data.name, ['teacher', 'officer']);
            if (found) {
                data.admin_id = found.id;
                data.role = found.role;
                data.is_external = false;
            }
        }

        const rowId = 'sa_row_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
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

        const isExternal = (data.role === 'external' || data.is_external || !data.admin_id) && data.name;
        const isSelectedExternal = isExternal && !data.admin_id;

        const rowHtml = `
            <div class="col-12 special-advisor-row" id="${rowId}">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-medium mb-0">ที่ปรึกษาพิเศษ</label>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" onclick="removeSpecialAdvisorRow(this)" title="ลบที่ปรึกษาท่านนี้">
                        <i class="fas fa-trash-alt me-1"></i><span class="small">ลบ</span>
                    </button>
                </div>
                <div class="d-flex flex-column gap-1">
                    <select class="custom-select-smooth special-advisor-select" onchange="onSpecialAdvisorSelectChange(this)">
                        <option value="">เลือกอาจารย์/เจ้าหน้าที่ในระบบ</option>
                        <option value="_EXTERNAL_" data-id="" data-role="external" ${isSelectedExternal ? 'selected' : ''}>บุคคลภายนอก (พิมพ์ชื่อระบุเอง)</option>
                        ${teacherOptions}
                        ${officerOptions}
                    </select>
                    <input type="text" class="form-control special-advisor-name" value="${data.name || ''}" oninput="onSpecialAdvisorNameInput(this)">
                    <input type="hidden" class="special-advisor-id" value="${data.admin_id || ''}">
                    <input type="hidden" class="special-advisor-role" value="${data.role || 'external'}">
                </div>
            </div>
        `;

        $(container).append(rowHtml);

        // แปลง Select เป็น custom-select-smooth
        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth(document.getElementById(rowId));
        }
    }

    /**
     * ลบแถวที่ปรึกษาพิเศษ
     */
    function removeSpecialAdvisorRow(btn) {
        $(btn).closest('.special-advisor-row').fadeOut(150, function () {
            $(this).remove();
            if ($('#specialAdvisorsContainer .special-advisor-row').length === 0) {
                showEmptySpecialAdvisorNotice();
            }
        });
    }

    /**
     * เมื่อผู้ใช้เปลี่ยนตัวเลือกใน Dropdown ที่ปรึกษาพิเศษ
     */
    function onSpecialAdvisorSelectChange(selectEl) {
        const $row = $(selectEl).closest('.special-advisor-row');
        const $opt = $(selectEl).find('option:selected');
        const val = selectEl.value;
        const role = $opt.attr('data-role') || 'external';
        const id = $opt.attr('data-id') || '';
        const $nameInput = $row.find('.special-advisor-name');
        const $idInput = $row.find('.special-advisor-id');
        const $roleInput = $row.find('.special-advisor-role');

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

    /**
     * เมื่อผู้ใช้พิมพ์ชื่อที่ปรึกษาพิเศษเองในช่อง Input
     * [บล็อก: ป้องกันการจับคู่กับอาจารย์/เจ้าหน้าที่ในระบบ เมื่อผู้ใช้เลือก "บุคคลภายนอก" (_EXTERNAL_) ไว้]
     * • ก่อนหน้า: ผู้ใช้พิมพ์ข้อความลงในช่องชื่อที่ปรึกษาพิเศษ
     * • การทำงาน: หาก Dropdown ถูกตั้งค่าเป็น _EXTERNAL_ ให้คงสถานะ external (admin_id ว่าง) และข้ามการค้นหาชื่อในระบบทันที
     *             หากยังไม่ได้ล็อกเป็น _EXTERNAL_ จึงจะค้นหาชื่อในระบบเพื่อจับคู่อัตโนมัติ
     * • ถัดไป: ซิงค์ Dropdown ตามผลลัพธ์
     */
    function onSpecialAdvisorNameInput(inputEl) {
        const $row = $(inputEl).closest('.special-advisor-row');
        const nameVal = inputEl.value.trim();
        const $idInput = $row.find('.special-advisor-id');
        const $roleInput = $row.find('.special-advisor-role');
        const $select = $row.find('.special-advisor-select');

        // ถ้าผู้ใช้เลือก "บุคคลภายนอก" ไว้โดยตรง ห้าม auto-link กับอาจารย์/เจ้าหน้าที่ในระบบเด็ดขาด
        if ($select.val() === '_EXTERNAL_') {
            $idInput.val('');
            $roleInput.val('external');
            return;
        }

        if (nameVal) {
            const found = findTeacherMatch(nameVal, ['teacher', 'officer'], null, $select);
            if (found) {
                $idInput.val(found.id);
                $roleInput.val(found.role);
                $select.val(found.name);
                if (window.syncCustomSelect) {
                    window.syncCustomSelect($select[0]);
                }
                return;
            }
        }

        if (!$idInput.val() && nameVal) {
            $roleInput.val('external');
            $select.val('_EXTERNAL_');
            if (window.syncCustomSelect) {
                window.syncCustomSelect($select[0]);
            }
        }
    }

    // ==============================================================================
    // 3. ควบคุม Modal แก้ไขข้อมูลกลุ่มโครงงาน (Project Edit Modal)
    // ==============================================================================

    /**
     * [บล็อก: เติมตัวเลือกรายชื่อนักศึกษาลงใน Dropdown เพิ่มสมาชิก (#selectAddProjectMember)]
     * • ก่อนหน้า: เปิด Modal แก้ไขกลุ่มโครงงาน หรือมีการเพิ่ม/ปลดสมาชิกในกลุ่ม
     * • การทำงาน: ดึงรายชื่อนักศึกษาที่ยังไม่มีกลุ่ม (!project_id หรือ no_project) รวมถึงผู้ที่โครงงานเดิมถูกยกเลิก (cancelled / cancel) และผู้ที่ถูกปลดออกในรอบนี้ โดยไม่ให้ซ้ำกับสมาชิกปัจจุบัน
     * • ถัดไป: รีเฟรช Custom Select Smooth เพื่อให้กดเลือกเพิ่มเข้ากลุ่มได้ทันที
     */
    function populateAddMemberDropdown() {
        const $select = $('#selectAddProjectMember');
        if ($select.length === 0) return;

        // ดึงรหัสนักศึกษาที่อยู่ในกลุ่มปัจจุบัน เพื่อไม่ให้แสดงซ้ำใน Dropdown
        const currentMemberIds = [];
        $('#projectMembersContainer .project-member-row').each(function () {
            const sid = $(this).attr('data-student-id');
            if (sid) currentMemberIds.push(String(sid));
        });

        const students = Array.isArray(window.AVAILABLE_PROJECT_STUDENTS)
            ? window.AVAILABLE_PROJECT_STUDENTS
            : (window.ALL_STUDENTS || []);
        $select.empty().append('<option value="">เลือกนักศึกษาที่ไม่มีกลุ่ม / ยกเลิกโครงงานเข้ากลุ่ม</option>');

        let countAvailable = 0;
        const addedOptionIds = {};

        if (Array.isArray(students)) {
            students.forEach(function (s) {
                const sid = String(s.student_id || '');
                const sname = s.name || '';
                if (!sid || currentMemberIds.includes(sid)) return;

                // รองรับทั้งคนที่ยังไม่มีโครงงาน, คนที่เพิ่งถูกปลดออก (no_project), และคนที่โครงงานเดิมถูกยกเลิก (cancelled / cancel)
                const isNoProject = !s.project_id || s.project_id === 'null' || s.project_id === '' || s.status_student === 'no_project';
                const isCancelled = (s.status_student === 'cancelled' || s.project_status === 'cancel');

                if (isNoProject || isCancelled) {
                    countAvailable++;
                    addedOptionIds[sid] = true;
                    const tagLabel = isCancelled ? ' [โครงงานเดิมยกเลิก]' : ' [ไม่มีกลุ่ม]';
                    $select.append(`<option value="${s.student_id}" data-name="${sname}">${s.student_id} - ${sname}${tagLabel}</option>`);
                }
            });
        }

        // เผื่อกรณีเพิ่งกดปลดสมาชิกใน Modal หรือเป็นอดีตสมาชิก (ให้เลือกกลับมาใน Dropdown ได้ด้วย)
        const pendingRemoved = [].concat(window.historicalFormerMembers || [], window.removedProjectMembers || []);
        if (pendingRemoved.length > 0) {
            pendingRemoved.forEach(function (rm) {
                const sid = String(rm.student_id || '');
                const sname = rm.name || sid;
                if (!sid || currentMemberIds.includes(sid) || addedOptionIds[sid]) return;
                countAvailable++;
                addedOptionIds[sid] = true;
                $select.append(`<option value="${sid}" data-name="${sname}">${sid} - ${sname} [ไม่มีกลุ่ม/ถูกปลด]</option>`);
            });
        }

        if (countAvailable === 0) {
            $select.append('<option value="" disabled>(ไม่มีนักศึกษาที่ยังไม่มีกลุ่มหรือยกเลิกโครงงาน)</option>');
        }

        // ลบ Custom Select Wrapper เก่าที่แคชรายการเดิมไว้ทิ้ง แล้วสร้างเมนูตัวเลือกสดใหม่ทันที
        $select.next('.custom-select-wrapper').remove();
        $select.removeClass('d-none');

        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth($select.parent());
        }
    }

    /**
     * แสดงรายการสมาชิกในกลุ่มโครงงาน
     * @param {Array} members รายการสมาชิก
     */
    function renderProjectMembers(members) {
        const $container = $('#projectMembersContainer');
        $container.empty();

        const memberList = Array.isArray(members) ? members : [];
        let count = 0;

        memberList.forEach(function (m) {
            const sid = typeof m === 'object' ? (m.student_id || '') : String(m);
            const sname = typeof m === 'object' ? (m.name || sid) : sid;
            if (sid && sid !== '-' && sid !== 'ไม่มี') {
                count++;
                const rowHtml = `
                    <div class="project-member-row d-flex align-items-center justify-content-between" data-student-id="${sid}">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex justify-content-center align-items-center flex-shrink-0" style="width: 30px; height: 30px; font-size: 13px;">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="text-truncate">
                                <span class="text-dark me-2 fw-medium" style="font-size: 13.5px;">${sid}</span>
                                <span class="fw-medium text-dark small member-name">${sname}</span>
                            </div>
                        </div>
                        <button type="button" class="btn-member-remove flex-shrink-0" onclick="removeProjectMemberRow(this)" title="ปลดออกจากกลุ่ม">
                            <i class="fas fa-times me-1"></i>ปลดออก
                        </button>
                    </div>
                `;
                $container.append(rowHtml);
            }
        });

        $('#projectMembersCountBadge').text(count + ' คน');

        if (count === 0) {
            $container.html(`
                <div class="empty-members-notice text-secondary small text-center py-3" style="font-size: 12px; background: #fafafa;">
                    <i class="fas fa-info-circle me-1 text-secondary"></i>ยังไม่มีสมาชิกในกลุ่มนี้ (สามารถเลือกเพิ่มด้านล่างได้)
                </div>
            `);
        }
    }

    // ==============================================================================
    // ระบบจัดการกล่องแจ้งเตือน: นักศึกษาที่ถูกปลดออกจากโครงงาน (สถานะ: ไม่มีโครงงาน)
    // ==============================================================================

    /**
     * รีเซ็ตกล่องแจ้งเตือนนักศึกษาที่ถูกปลดออก
     */
    function resetRemovedMembersBox() {
        window.historicalFormerMembers = [];
        window.removedProjectMembers = [];
        $('#removedMembersNoticeBox').remove();
    }

    /**
     * วาดกล่องแจ้งเตือนนักศึกษาที่ถูกปลดออกจากโครงงาน
    /**
     * วาดรายการแจ้งเตือนนักศึกษาที่ถูกปลดออกจากโครงงาน (สถานะ: ไม่มีโครงงาน)
     * แสดงแบบเรียบง่าย ไม่มีกล่องสีเหลือง
     */
    function renderRemovedMembersBox() {
        let $box = $('#removedMembersNoticeBox');
        if ($box.length === 0) {
            const boxHtml = `
                <div id="removedMembersNoticeBox" class="d-none mb-3 pt-2">
                    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                        <span class="small fw-semibold text-secondary" style="font-size: 13px;">
                            <i class="fas fa-history me-1 text-secondary"></i>ประวัติสมาชิกที่เคยถูกปลดออกจากโครงงานนี้:
                        </span>
                        <span class="badge bg-secondary" id="removedMembersCountBadge" style="font-size: 11px;">0 คน</span>
                    </div>
                    <div id="removedMembersList" class="d-flex flex-column gap-2"></div>
                </div>
            `;
            $('#projectMembersContainer').after(boxHtml);
            $box = $('#removedMembersNoticeBox');
        }

        const combined = [];
        const seenIds = {};
        [].concat(window.historicalFormerMembers || [], window.removedProjectMembers || []).forEach(function (stu) {
            const sid = String(stu.student_id || '');
            if (sid && !seenIds[sid]) {
                seenIds[sid] = true;
                combined.push(stu);
            }
        });
        const list = combined;
        const $listEl = $('#removedMembersList');
        $listEl.empty();

        if (list.length === 0) {
            $box.addClass('d-none');
            $('#removedMembersCountBadge').text('0 คน');
            return;
        }

        $box.removeClass('d-none');
        $('#removedMembersCountBadge').text(list.length + ' คน');

        list.forEach(function (stu) {
            const sid = stu.student_id;
            const sname = stu.name || sid;
            const itemHtml = `
                <div class="d-flex align-items-center justify-content-between py-1" data-removed-sid="${sid}">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-danger-subtle text-danger" style="font-size: 13px;">ถูกปลดออกแล้ว</span>
                        <span class="fw-bold text-dark" style="font-size: 14px;">${sid}</span>
                        <span class="text-secondary" style="font-size: 14px;">${sname}</span>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 13px;" onclick="undoRemoveMember('${sid}', '${sname}')" title="ดึงกลับเข้ากลุ่มนี้">
                        <i class="fas fa-undo me-1"></i>ดึงกลับ
                    </button>
                </div>
            `;
            $listEl.append(itemHtml);
        });
    }

    /**
     * ดึงนักศึกษาที่ถูกปลดออกกลับเข้ากลุ่มเดิม
     */
    function undoRemoveMember(sid, sname) {
        if (window.removedProjectMembers) {
            window.removedProjectMembers = window.removedProjectMembers.filter(m => String(m.student_id) !== String(sid));
        }
        if (window.historicalFormerMembers) {
            window.historicalFormerMembers = window.historicalFormerMembers.filter(m => String(m.student_id) !== String(sid));
        }

        $('#projectMembersContainer .empty-members-notice, #projectMembersContainer .border-dashed').remove();
        const rowHtml = `
            <div class="project-member-row d-flex align-items-center justify-content-between" data-student-id="${sid}">
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex justify-content-center align-items-center flex-shrink-0" style="width: 30px; height: 30px; font-size: 13px;">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="text-truncate">
                        <span class="text-dark me-2 fw-medium" style="font-size: 13.5px;">${sid}</span>
                        <span class="fw-medium text-dark small member-name">${sname}</span>
                    </div>
                </div>
                <button type="button" class="btn-member-remove flex-shrink-0" onclick="removeProjectMemberRow(this)" title="ปลดออกจากกลุ่ม">
                    <i class="fas fa-times me-1"></i>ปลดออก
                </button>
            </div>
        `;
        $('#projectMembersContainer').append(rowHtml);

        const newCount = $('#projectMembersContainer .project-member-row').length;
        $('#projectMembersCountBadge').text(newCount + ' คน');

        renderRemovedMembersBox();
        populateAddMemberDropdown();
    }
    window.undoRemoveMember = undoRemoveMember;

    /**
     * เพิ่มนักศึกษาที่เลือกจาก Dropdown เข้ากลุ่มโครงงาน
     */
    function addSelectedProjectMember() {
        const $select = $('#selectAddProjectMember');
        const sid = $select.val();
        if (!sid) {
            if (typeof iziToast !== 'undefined') {
                iziToast.warning({ title: 'แจ้งเตือน', message: 'กรุณาเลือกนักศึกษาที่ต้องการเพิ่มเข้ากลุ่ม', position: 'topRight' });
            } else {
                alert('กรุณาเลือกนักศึกษาที่ต้องการเพิ่มเข้ากลุ่ม');
            }
            return;
        }

        const sname = $select.find('option:selected').data('name') || sid;

        // ตรวจสอบว่ามีอยู่ในกลุ่มแล้วหรือไม่
        const exists = $(`#projectMembersContainer .project-member-row[data-student-id="${sid}"]`).length > 0;
        if (exists) {
            if (typeof iziToast !== 'undefined') {
                iziToast.warning({ title: 'แจ้งเตือน', message: 'นักศึกษาคนนี้อยู่ในกลุ่มนี้แล้ว', position: 'topRight' });
            } else {
                alert('นักศึกษาคนนี้อยู่ในกลุ่มนี้แล้ว');
            }
            return;
        }

        // ลบข้อความ empty notice ออกถ้ามี
        $('#projectMembersContainer .empty-members-notice, #projectMembersContainer .border-dashed').remove();

        const rowHtml = `
            <div class="project-member-row d-flex align-items-center justify-content-between" data-student-id="${sid}">
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex justify-content-center align-items-center flex-shrink-0" style="width: 30px; height: 30px; font-size: 13px;">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="text-truncate">
                        <span class="text-dark me-2 fw-medium" style="font-size: 13.5px;">${sid}</span>
                        <span class="fw-medium text-dark small member-name">${sname}</span>
                    </div>
                </div>
                <button type="button" class="btn-member-remove flex-shrink-0" onclick="removeProjectMemberRow(this)" title="ปลดออกจากกลุ่ม">
                    <i class="fas fa-times me-1"></i>ปลดออก
                </button>
            </div>
        `;
        $('#projectMembersContainer').append(rowHtml);

        const newCount = $('#projectMembersContainer .project-member-row').length;
        $('#projectMembersCountBadge').text(newCount + ' คน');

        // ถ้านักศึกษาคนนี้เคยอยู่ในรายการปลดออก ให้ลบออกจากรายการปลดออก
        if (window.removedProjectMembers) {
            window.removedProjectMembers = window.removedProjectMembers.filter(m => String(m.student_id) !== String(sid));
            renderRemovedMembersBox();
        }

        $select.val('');
        populateAddMemberDropdown();
    }

    /**
     * อัปเดตสถานะปุ่มปลดสมาชิก (อนุญาตให้ปลดสมาชิกได้ทุกสถานะ รวมถึงโครงงานที่ยกเลิก)
     */
    function updateRemoveButtonsStateByStatus() {
        const $removeBtns = $('#projectMembersContainer .btn-member-remove');
        $removeBtns.removeClass('opacity-50').attr('title', 'ปลดออกจากกลุ่ม');
    }

    /**
     * [บล็อก: ดำเนินการปลดแถวสมาชิกออกจากรายการใน Modal (ยังไม่บันทึก DB จนกว่าจะกดบันทึก)]
     * • ก่อนหน้า: ผู้ใช้กดปลดสมาชิก (และยืนยันผ่าน Modal หากเป็นสมาชิกคนสุดท้าย)
     * • การทำงาน: ลบแถว, อัปเดตตัวนับจำนวนสมาชิก, แสดงข้อความเมื่อเหลือ 0 คน, เก็บเข้า window.removedProjectMembers
     * • ถัดไป: อัปเดตรายการอดีตสมาชิกและ Dropdown เพิ่มสมาชิก
     */
    function executeRemoveProjectMemberRow($row) {
        if (!$row || $row.length === 0) return;

        const removedSid = $row.attr('data-student-id');
        const removedName = $row.find('.member-name').text().trim() || $row.find('strong').text().trim() || removedSid;

        $row.remove();

        const newCount = $('#projectMembersContainer .project-member-row').length;
        $('#projectMembersCountBadge').text(newCount + ' คน');

        if (newCount === 0) {
            $('#projectMembersContainer').html(`
                <div class="empty-members-notice text-secondary small text-center py-3" style="font-size: 12px; background: #fafafa;">
                    <i class="fas fa-info-circle me-1 text-secondary"></i>ยังไม่มีสมาชิกในกลุ่มนี้ (สามารถเลือกเพิ่มด้านล่างได้)
                </div>
            `);
        }

        // เก็บข้อมูลนักศึกษาที่ถูกปลดออกเฉพาะในตัวแปรชั่วคราวของ Modal (ยังไม่เปลี่ยนสถานะจริง)
        if (removedSid) {
            if (!window.removedProjectMembers) {
                window.removedProjectMembers = [];
            }
            if (!window.removedProjectMembers.some(m => String(m.student_id) === String(removedSid))) {
                window.removedProjectMembers.push({ student_id: removedSid, name: removedName });
            }

            // แสดงรายการแจ้งเตือนว่าคนนี้ถูกปลดออกจากโครงงานนี้แล้ว
            renderRemovedMembersBox();

            // ซิงค์ตัวเลือกใน Dropdown
            populateAddMemberDropdown();
        }
    }

    /**
     * [บล็อก: ผูก Event ให้ Modal ยืนยันปลดสมาชิกคนสุดท้าย (#modalConfirmLastMemberRemove)]
     * • ก่อนหน้า: มีการเรียกเปิด Modal ยืนยันปลดสมาชิกคนสุดท้ายจากหน้าแก้ไขโครงงาน
     * • การทำงาน: จัดการ z-index ของ backdrop ซ้อน Modal, คืนค่า modal-open ให้ body เมื่อปิด และผูกปุ่มยืนยันทั้ง 2 รูปแบบ
     * • ถัดไป: ปรับแถวสมาชิกและสถานะโครงงานใน #modalEditProject ตามตัวเลือกที่ผู้ใช้กด
     */
    function bindLastMemberConfirmModalEvents() {
        const modalEl = document.getElementById('modalConfirmLastMemberRemove');
        if (!modalEl || modalEl.dataset.bound === '1') return;
        modalEl.dataset.bound = '1';

        $(modalEl).on('shown.bs.modal', function () {
            const $backdrops = $('.modal-backdrop');
            if ($backdrops.length > 1) {
                $backdrops.last().css('z-index', 1060);
            }
        });

        $(modalEl).on('hidden.bs.modal', function () {
            window._pendingLastMemberRow = null;
            if ($('#modalEditProject').hasClass('show')) {
                document.body.classList.add('modal-open');
            }
        });

        $('#btnLastMemberKeepStatus').on('click', function () {
            const $row = window._pendingLastMemberRow;
            executeRemoveProjectMemberRow($row);
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            } else {
                $(modalEl).modal('hide');
            }
        });

        $('#btnLastMemberAndCancel').on('click', function () {
            const $row = window._pendingLastMemberRow;
            executeRemoveProjectMemberRow($row);

            const statusEl = document.getElementById('editProjectStatus');
            if (statusEl) {
                $(statusEl).val('cancel').trigger('change');
                if (window.syncCustomSelect) {
                    window.syncCustomSelect(statusEl);
                }
            }

            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            } else {
                $(modalEl).modal('hide');
            }
        });
    }

    /**
     * ปลดนักศึกษาออกจากกลุ่มใน Modal
     * • กรณีสมาชิกเหลือ > 1 คน: ปลดออกทันที
     * • กรณีสมาชิกเหลือ 1 คน (คนสุดท้าย): เปิด Modal ยืนยันเพื่อเลือกคงสถานะเดิม หรือยกเลิกโครงงาน
     */
    function removeProjectMemberRow(btn) {
        const $row = $(btn).closest('.project-member-row');
        const currentCount = $('#projectMembersContainer .project-member-row').length;

        if (currentCount > 1) {
            executeRemoveProjectMemberRow($row);
            return;
        }

        // สมาชิกคนสุดท้าย (1 -> 0): เปิด Modal ยืนยันตามสถานะปัจจุบันของโครงงาน
        bindLastMemberConfirmModalEvents();
        window._pendingLastMemberRow = $row;

        const targetSid = $row.attr('data-student-id') || '';
        const targetName = $row.find('.member-name').text().trim() || $row.find('strong').text().trim() || targetSid;
        const currentStatus = $('#editProjectStatus').val() || 'wait';

        $('#lastMemberRemoveTargetText').text(
            targetSid && targetName !== targetSid ? `${targetSid} — ${targetName}` : (targetName || '-')
        );

        const $btnKeep = $('#btnLastMemberKeepStatus');
        const $btnAndCancel = $('#btnLastMemberAndCancel');

        if (currentStatus === 'cancel') {
            $('#lastMemberRemoveDesc').html(
                'นักศึกษาท่านนี้เป็น<strong>สมาชิกคนสุดท้าย</strong>ของโครงงานที่ถูกยกเลิกอยู่แล้ว หากปลดออก โครงงานนี้จะเหลือสมาชิก 0 คน (คงสถานะยกเลิกโครงงาน) และนักศึกษาจะถูกปรับเป็นไม่มีกลุ่ม'
            );
            $btnKeep.text('ยืนยันปลดออก').removeClass('btn-primary').addClass('btn-danger');
            $btnAndCancel.addClass('d-none');
        } else if (currentStatus === 'success' || currentStatus === 'publish') {
            $('#lastMemberRemoveDesc').html(
                'นักศึกษาท่านนี้เป็น<strong>สมาชิกคนสุดท้าย</strong>ของโครงงานที่ผ่าน/เผยแพร่แล้ว หากปลดออก โครงงานจะยังคงสถานะเดิมไว้ (ไม่แนะนำให้ยกเลิกโครงงานที่เสร็จสมบูรณ์แล้ว)'
            );
            $btnKeep.text('ยืนยันปลดออก (คงสถานะเดิม)').removeClass('btn-danger').addClass('btn-primary');
            $btnAndCancel.addClass('d-none');
        } else {
            $('#lastMemberRemoveDesc').html(
                'นักศึกษาท่านนี้เป็น<strong>สมาชิกคนสุดท้าย</strong>ของโครงงาน หากปลดออก โครงงานจะไม่เหลือสมาชิกในกลุ่ม กรุณาเลือกว่าต้องการ<strong>คงสถานะโครงงานเดิม</strong>ไว้ หรือ<strong>ยกเลิกโครงงานนี้</strong>ด้วย'
            );
            $btnKeep.text('ปลดออก (คงสถานะเดิม)').removeClass('btn-danger').addClass('btn-primary');
            $btnAndCancel.removeClass('d-none');
        }

        const modalEl = document.getElementById('modalConfirmLastMemberRemove');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            $(modalEl).modal('show');
        }
    }

    /**
     * สลับการแสดงผลตัวเลือกสถานะ 'passed_50' (ผ่านสอบ 50%) ตามประเภทโครงงาน/สหกิจ
     * @param {string} type - 'project' หรือ 'coop'
     */
    function syncProjectStatusOptions(type) {
        const isCoop = (type === 'coop');
        const $opt50 = $('#optWaitingExam50, #optPassed50');
        const $select = $('#editProjectStatus');

        if (isCoop) {
            // รีเซ็ตค่าก่อนซ่อน เพื่อไม่ให้ค่าค้างเป็น waiting_exam_50 หรือ passed_50
            if (['waiting_exam_50', 'passed_50'].includes($select.val()) || $opt50.is(':selected')) {
                $select.val('wait');
            }
            $opt50.prop('disabled', true).addClass('d-none').hide();
        } else {
            $opt50.prop('disabled', false).removeClass('d-none').show();
        }

        // ซ่อน/แสดงตัวเลือกสอบ 50% ในเมนู Custom Select Dropdown (สลับ d-none/d-flex)
        const $wrapper = $select.next('.custom-select-wrapper');
        if ($wrapper.length > 0) {
            const $customOpt = $wrapper.find('.custom-select-option[data-val="waiting_exam_50"], .custom-select-option[data-val="passed_50"]');
            $customOpt.toggleClass('d-none', isCoop).toggleClass('d-flex', !isCoop);
        }

        if (window.syncCustomSelect) {
            window.syncCustomSelect($select);
        }
    }

    /**
     * เปิด Modal แก้ไขข้อมูลกลุ่มโครงงาน
     * @param {number|Object} target - Index หรือ Object ข้อมูลโครงงาน
     */
    function openEditProjectModal(target) {
        let p = null;
        let idx = null;

        if (typeof target === 'number' || !isNaN(parseInt(target, 10))) {
            idx = parseInt(target, 10);
            if (window.globalParsedData && window.globalParsedData.projects && window.globalParsedData.projects[idx]) {
                p = window.globalParsedData.projects[idx];
            }
        } else if (typeof target === 'object' && target !== null) {
            p = target;
            idx = target.id || target.project_no || 0;
        }

        if (!p) return;

        const pType = p.type || 'project';
        $('#editProjectIndex').val(idx !== null ? idx : '');
        $('#editProjectType').val(pType);
        $('#editProjectNo').val(p.project_no !== undefined && p.project_no !== null ? p.project_no : '');
        syncProjectStatusOptions(pType);
        const pStatus = p.status_project || p.status || 'wait';
        $('#modalEditProject').data('original-status', pStatus);
        $('#editProjectStatus').val(pStatus);
        if (typeof syncCustomSelect === 'function') {
            syncCustomSelect($('#editProjectStatus'));
        }
        $('#editProjectTitleTh').val(p.title_th || '');
        $('#editProjectTitleEn').val(p.title_en || '');
        $('#editProjectCompany').val(p.company_name || '');
        $('#editProjectRemark').val(p.remark || '');

        syncAdvisorField('#editProjectAdvisorPresident', '#editProjectAdvisorPresidentSelect', '#editProjectAdvisorPresidentId', p.advisor_president || p.advisor_president_name, 'teacher', p.advisor_president_id);
        syncAdvisorField('#editProjectAdvisorCommittee1', '#editProjectAdvisorCommittee1Select', '#editProjectAdvisorCommittee1Id', p.advisor_committee_1 || p.advisor_committee_1_name, 'teacher', p.advisor_committee_1_id);
        syncAdvisorField('#editProjectAdvisorCommittee2', '#editProjectAdvisorCommittee2Select', '#editProjectAdvisorCommittee2Id', p.advisor_committee_2 || p.advisor_committee_2_name, 'teacher', p.advisor_committee_2_id);

        // จัดการรายการที่ปรึกษาพิเศษ
        $('#specialAdvisorsContainer').empty();
        let hasSpecialAdvisors = false;

        if (p.special_advisors && Array.isArray(p.special_advisors) && p.special_advisors.length > 0) {
            p.special_advisors.forEach(function (sa) {
                const saName = (typeof sa === 'string' ? sa : (sa && sa.name ? sa.name : '')).trim();
                if (saName && saName !== '-' && saName !== 'ไม่มี') {
                    addSpecialAdvisorRow(typeof sa === 'object' ? sa : { name: saName, admin_id: null, role: 'external', is_external: true });
                    hasSpecialAdvisors = true;
                }
            });
        } else if (p.advisor_special && p.advisor_special.trim() && p.advisor_special.trim() !== '-' && p.advisor_special.trim() !== 'ไม่มี') {
            const rawSpecial = p.advisor_special.trim();
            const found = findTeacherMatch(rawSpecial, ['teacher', 'officer']);
            if (found) {
                addSpecialAdvisorRow({ name: found.name, admin_id: found.id, role: found.role, is_external: false });
            } else {
                addSpecialAdvisorRow({ name: rawSpecial, admin_id: null, role: 'external', is_external: true });
            }
            hasSpecialAdvisors = true;
        }

        if (!hasSpecialAdvisors) {
            showEmptySpecialAdvisorNotice();
        }

        // แสดง/ซ่อนช่องบริษัท
        if (p.type === 'coop') {
            $('#editProjectCompanyContainer').removeClass('d-none');
        } else {
            $('#editProjectCompanyContainer').addClass('d-none');
        }

        // โหลดประวัติสมาชิกที่เคยถูกปลดออกในอดีต (former_members) แยกจากสมาชิกที่เพิ่งกดปลดในรอบการแก้ไขปัจจุบัน
        resetRemovedMembersBox();
        if (Array.isArray(p.former_members) && p.former_members.length > 0) {
            window.historicalFormerMembers = p.former_members.map(function (fm) {
                return {
                    student_id: fm.student_id || '',
                    name: fm.name || fm.student_id || '-',
                    removed_at: fm.removed_at || ''
                };
            }).filter(function (fm) { return fm.student_id !== ''; });
        }

        // โหลดสมาชิกปัจจุบันในกลุ่มก่อน แล้วจึงเติมตัวเลือกใน Dropdown และกล่องประวัติ
        renderProjectMembers(p.members || []);
        renderRemovedMembersBox();
        populateAddMemberDropdown();
        updateRemoveButtonsStateByStatus();

        // ซิงค์ Custom Select ใน Modal ทั้งหมด
        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth(document.getElementById('modalEditProject'));
        }
        ['#editProjectAdvisorPresidentSelect', '#editProjectAdvisorCommittee1Select', '#editProjectAdvisorCommittee2Select'].forEach(function (selId) {
            const el = $(selId)[0];
            if (window.syncCustomSelect && el) {
                window.syncCustomSelect(el);
            }
        });

        const modalEl = document.getElementById('modalEditProject');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            $('#modalEditProject').modal('show');
        }
    }

    /**
     * บันทึกการแก้ไขข้อมูลกลุ่มโครงงาน
     */
    function saveEditProject() {
        const rawIdx = $('#editProjectIndex').val();
        const idx = parseInt(rawIdx, 10);

        const newType = $('#editProjectType').val();
        const newProjectNo = $('#editProjectNo').val().trim();
        const newStatus = $('#editProjectStatus').val() || 'wait';
        const titleTh = $('#editProjectTitleTh').val().trim();
        const titleEn = $('#editProjectTitleEn').val().trim();
        const companyName = (newType === 'coop') ? $('#editProjectCompany').val().trim() : '';

        const presName = $('#editProjectAdvisorPresident').val().trim();
        const com1Name = $('#editProjectAdvisorCommittee1').val().trim();
        const com2Name = $('#editProjectAdvisorCommittee2').val().trim();

        // รวบรวมข้อมูลที่ปรึกษาพิเศษ
        const specialAdvisors = [];
        $('#specialAdvisorsContainer .special-advisor-row').each(function () {
            const name = $(this).find('.special-advisor-name').val().trim();
            const idVal = $(this).find('.special-advisor-id').val();
            const roleVal = $(this).find('.special-advisor-role').val() || 'external';
            if (name) {
                specialAdvisors.push({
                    name: name,
                    admin_id: idVal ? parseInt(idVal, 10) : null,
                    role: roleVal,
                    is_external: (roleVal === 'external' || !idVal)
                });
            }
        });

        // รวบรวมข้อมูลสมาชิกในกลุ่มโครงงาน
        const projectMembers = [];
        $('#projectMembersContainer .project-member-row').each(function () {
            const sid = $(this).attr('data-student-id');
            const sname = $(this).find('.member-name').text().trim() || $(this).find('strong').text().trim() || $(this).find('.text-truncate span:last-child').text().trim() || sid;
            if (sid) {
                projectMembers.push({ student_id: sid, name: sname });
            }
        });

        const projectData = {
            id: rawIdx,
            index: idx,
            type: newType,
            status_project: newStatus,
            project_no: newProjectNo,
            title_th: titleTh,
            title_en: titleEn,
            company_name: companyName,
            members: projectMembers,
            advisor_president: presName,
            advisor_president_id: $('#editProjectAdvisorPresidentId').val() || null,
            advisor_committee_1: com1Name,
            advisor_committee_1_id: $('#editProjectAdvisorCommittee1Id').val() || null,
            advisor_committee_2: com2Name,
            advisor_committee_2_id: $('#editProjectAdvisorCommittee2Id').val() || null,
            special_advisors: specialAdvisors,
            advisor_special: specialAdvisors.map(sa => sa.name).join(', '),
            remark: $('#editProjectRemark').val().trim(),
            is_edited: true
        };

        // ตรวจสอบและค้นหา ID อาจารย์ในระบบเพิ่มเติมหากยังว่างอยู่
        if (!projectData.advisor_president_id && presName) {
            const tPres = findTeacherMatch(presName, 'teacher', null, $('#editProjectAdvisorPresidentSelect'));
            if (tPres) projectData.advisor_president_id = tPres.id;
        }
        if (!projectData.advisor_committee_1_id && com1Name) {
            const tCom1 = findTeacherMatch(com1Name, 'teacher', null, $('#editProjectAdvisorCommittee1Select'));
            if (tCom1) projectData.advisor_committee_1_id = tCom1.id;
        }
        if (!projectData.advisor_committee_2_id && com2Name) {
            const tCom2 = findTeacherMatch(com2Name, 'teacher', null, $('#editProjectAdvisorCommittee2Select'));
            if (tCom2) projectData.advisor_committee_2_id = tCom2.id;
        }

        // ปิด Modal
        const modalEl = document.getElementById('modalEditProject');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        } else {
            $('#modalEditProject').modal('hide');
        }

        // อัปเดตสถานะนักศึกษาที่ถูกปลดออกให้กลายเป็น 'ไม่มีโครงงาน' เมื่อผู้ใช้กดปุ่ม 'บันทึกการแก้ไข' แล้วเท่านั้น
        if (window.removedProjectMembers && window.removedProjectMembers.length > 0) {
            window.removedProjectMembers.forEach(function (rm) {
                const sid = String(rm.student_id);
                if (window.ALL_STUDENTS && Array.isArray(window.ALL_STUDENTS)) {
                    const found = window.ALL_STUDENTS.find(s => String(s.student_id) === sid);
                    if (found) {
                        found.project_id = null;
                        found.status_student = 'no_project';
                    }
                }
                if (window.globalParsedData && Array.isArray(window.globalParsedData.students)) {
                    const stu = window.globalParsedData.students.find(s => String(s.student_id) === sid);
                    if (stu) {
                        stu.status_student = 'no_project';
                        stu.project_id = null;
                        stu.project_no = '';
                    }
                }
            });
        }

        // ถ้าหน้าเว็บลงทะเบียน Callback ไว้ ให้ส่งไปจัดการต่อ
        if (window.ModalEditCallbacks && typeof window.ModalEditCallbacks.onSaveProject === 'function') {
            window.ModalEditCallbacks.onSaveProject(projectData, idx);
            return;
        }

        // Fallback ค่าเริ่มต้นสำหรับหน้า Preview CSV (Memory Mode)
        if (window.globalParsedData && window.globalParsedData.projects && !isNaN(idx) && window.globalParsedData.projects[idx]) {
            const p = window.globalParsedData.projects[idx];
            Object.assign(p, projectData);

            if (p.student_ids && p.student_ids.length > 0) {
                p.student_ids.forEach(function (sid) {
                    let studentObj = null;
                    if (Array.isArray(window.globalParsedData.students)) {
                        studentObj = window.globalParsedData.students.find(s => String(s.student_id) === String(sid));
                    } else if (window.globalParsedData.students && window.globalParsedData.students[sid]) {
                        studentObj = window.globalParsedData.students[sid];
                    }
                    if (studentObj) {
                        studentObj.type = newType;
                        studentObj.project_no = newProjectNo;
                        if (newStatus === 'success') {
                            if (studentObj.status_student !== 'missing') {
                                studentObj.status_student = 'passed';
                            }
                        } else if (newStatus === 'cancel') {
                            studentObj.status_student = 'cancelled';
                        } else if (studentObj.status_student === 'cancelled') {
                            studentObj.status_student = 'doing';
                        }
                        studentObj.is_edited = true;
                    }
                });
            }

            if (typeof window.recalculateSummary === 'function') window.recalculateSummary();
            if (typeof window.renderLivePreview === 'function') window.renderLivePreview(window.globalParsedData);
            return;
        }

        // โหมดฐานข้อมูลจริง (สำหรับหน้ารายการข้อมูลหลัก page_student.blade.php)
        const projectId = projectData.id || rawIdx;
        if (projectId) {
            const csrfToken = $('meta[name="csrf-token"]').attr('content') || window.CSRF_TOKEN || '';
            const btnSave = $('#modalEditProject button[onclick="saveEditProject()"]');
            btnSave.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...');

            $.ajax({
                url: '/pc-csmju/admin/student/project/update/' + projectId,
                type: 'POST',
                data: JSON.stringify(projectData),
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function (res) {
                    btnSave.prop('disabled', false).html('<i class="fas fa-check me-1"></i> บันทึกการแก้ไข');
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({
                            title: 'สำเร็จ',
                            message: res.message || 'บันทึกการแก้ไขข้อมูลโครงงานเรียบร้อยแล้ว',
                            position: 'topRight'
                        });
                    }
                    setTimeout(function () { location.reload(); }, 700);
                },
                error: function (xhr) {
                    btnSave.prop('disabled', false).html('<i class="fas fa-check me-1"></i> บันทึกการแก้ไข');
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'เกิดข้อผิดพลาดในการบันทึกข้อมูลโครงงาน';
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'ไม่สำเร็จ', message: msg, position: 'topRight' });
                    } else {
                        alert(msg);
                    }
                }
            });
        }
    }

    // ==============================================================================
    // 4. ควบคุม Modal แก้ไขข้อมูลนักศึกษา (Student Edit Modal)
    // ==============================================================================

    /**
     * เปิด Modal แก้ไขข้อมูลนักศึกษา
     * @param {string|Object} target - รหัสนักศึกษา หรือ Object ข้อมูลนักศึกษา
     */
    function openEditStudentModal(target) {
        let s = null;

        if (typeof target === 'string' || typeof target === 'number') {
            const studentId = String(target);
            if (window.globalParsedData) {
                if (Array.isArray(window.globalParsedData.students)) {
                    s = window.globalParsedData.students.find(item => String(item.student_id) === studentId);
                } else if (window.globalParsedData.students && window.globalParsedData.students[studentId]) {
                    s = window.globalParsedData.students[studentId];
                } else if (window.globalParsedData.students_without_project) {
                    s = window.globalParsedData.students_without_project.find(item => String(item.student_id) === studentId);
                }
            }
        } else if (typeof target === 'object' && target !== null) {
            s = target;
        }

        if (!s) return;

        $('#editStudentOriginalId').val(s.student_id || '');
        $('#editStudentId').val(s.student_id || '');
        $('#editStudentNickname').val(s.nickname || '');
        $('#editStudentName').val(s.name || '');
        $('#editStudentStatus').val(s.status_student || 'doing');
        $('#editStudentEmail').val(s.email || '');
        $('#editStudentPhone').val(s.phone || '');
        $('#editStudentRemark').val(s.remark || '');

        // ซิงค์ Custom Select ใน Modal
        if (window.initCustomSelectSmooth) {
            window.initCustomSelectSmooth(document.getElementById('modalEditStudent'));
        }

        const modalEl = document.getElementById('modalEditStudent');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            $('#modalEditStudent').modal('show');
        }
    }

    /**
     * บันทึกการแก้ไขข้อมูลนักศึกษา
     */
    function saveEditStudent() {
        const originalId = $('#editStudentOriginalId').val();
        const newId = $('#editStudentId').val().trim();
        const newNickname = $('#editStudentNickname').val().trim();
        const newName = $('#editStudentName').val().trim();
        const newStatus = $('#editStudentStatus').val();
        const newEmail = $('#editStudentEmail').val().trim();
        const newPhone = $('#editStudentPhone').val().trim();
        const newRemark = $('#editStudentRemark').val().trim();

        if (!newId) {
            alert('กรุณากรอกรหัสนักศึกษา');
            $('#editStudentId').focus();
            return;
        }
        if (!newName) {
            alert('กรุณากรอกชื่อ-นามสกุลนักศึกษา');
            $('#editStudentName').focus();
            return;
        }

        const studentData = {
            original_student_id: originalId,
            student_id: newId,
            nickname: newNickname,
            name: newName,
            status_student: newStatus,
            email: newEmail,
            phone: newPhone,
            remark: newRemark,
            is_edited: true
        };

        // ปิด Modal
        const modalEl = document.getElementById('modalEditStudent');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        } else {
            $('#modalEditStudent').modal('hide');
        }

        // ถ้าหน้าเว็บลงทะเบียน Callback ไว้ ให้ส่งไปจัดการต่อ
        if (window.ModalEditCallbacks && typeof window.ModalEditCallbacks.onSaveStudent === 'function') {
            window.ModalEditCallbacks.onSaveStudent(studentData, originalId);
            return;
        }

        // Fallback ค่าเริ่มต้นสำหรับหน้า Preview CSV (Memory Mode)
        if (window.globalParsedData) {
            let s = null;
            if (Array.isArray(window.globalParsedData.students)) {
                s = window.globalParsedData.students.find(item => String(item.student_id) === String(originalId));
            } else if (window.globalParsedData.students && window.globalParsedData.students[originalId]) {
                s = window.globalParsedData.students[originalId];
            } else if (window.globalParsedData.students_without_project) {
                s = window.globalParsedData.students_without_project.find(item => String(item.student_id) === String(originalId));
            }

            if (s) {
                Object.assign(s, studentData);

                if (newId !== originalId && !Array.isArray(window.globalParsedData.students) && window.globalParsedData.students[originalId]) {
                    delete window.globalParsedData.students[originalId];
                    window.globalParsedData.students[newId] = s;
                }

                // ซิงค์รหัสและชื่อในกลุ่มโครงงาน
                if (window.globalParsedData.projects && window.globalParsedData.projects.length > 0) {
                    window.globalParsedData.projects.forEach(function (p) {
                        if (p.student_ids && p.student_ids.length > 0) {
                            for (let i = 0; i < p.student_ids.length; i++) {
                                if (String(p.student_ids[i]) === String(originalId)) {
                                    p.student_ids[i] = newId;
                                }
                            }
                        }
                        if (p.members && p.members.length > 0) {
                            p.members.forEach(function (m) {
                                if (String(m.student_id) === String(originalId)) {
                                    m.student_id = newId;
                                    m.name = newName;
                                    m.nickname = newNickname;
                                }
                            });
                        }
                        if (s.status_student === 'no_project') {
                            if (p.student_ids) {
                                p.student_ids = p.student_ids.filter(id => String(id) !== String(newId) && String(id) !== String(originalId));
                            }
                            if (p.members) {
                                p.members = p.members.filter(m => String(m.student_id) !== String(newId) && String(m.student_id) !== String(originalId));
                            }
                        }
                    });
                }

                if (typeof window.recalculateSummary === 'function') window.recalculateSummary();
                if (typeof window.renderLivePreview === 'function') window.renderLivePreview(window.globalParsedData);
                return;
            }
        }

        // โหมดฐานข้อมูลจริง (สำหรับหน้ารายการข้อมูลหลัก page_student.blade.php)
        const studentIdTarget = originalId || studentData.student_id;
        if (studentIdTarget) {
            const csrfToken = $('meta[name="csrf-token"]').attr('content') || window.CSRF_TOKEN || '';
            const btnSave = $('#modalEditStudent button[onclick="saveEditStudent()"]');
            btnSave.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...');

            $.ajax({
                url: '/pc-csmju/admin/student/update/' + studentIdTarget,
                type: 'POST',
                data: JSON.stringify(studentData),
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function (res) {
                    btnSave.prop('disabled', false).html('<i class="fas fa-check me-1"></i> บันทึกการแก้ไข');
                    if (typeof iziToast !== 'undefined') {
                        iziToast.success({
                            title: 'สำเร็จ',
                            message: res.message || 'บันทึกการแก้ไขข้อมูลนักศึกษาเรียบร้อยแล้ว',
                            position: 'topRight'
                        });
                    }
                    setTimeout(function () { location.reload(); }, 700);
                },
                error: function (xhr) {
                    btnSave.prop('disabled', false).html('<i class="fas fa-check me-1"></i> บันทึกการแก้ไข');
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'เกิดข้อผิดพลาดในการบันทึกข้อมูลนักศึกษา';
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'ไม่สำเร็จ', message: msg, position: 'topRight' });
                    } else {
                        alert(msg);
                    }
                }
            });
        }
    }

    // ==============================================================================
    // 5. ลงทะเบียน Event Listeners สำหรับ Dropdown ใน Modal และปุ่มแก้ไขในตาราง
    // ==============================================================================
    $(document).ready(function () {
        // ดักฟังการคลิกปุ่มแก้ไขโครงงานในตาราง (.btn-edit-project)
        $(document).on('click', '.btn-edit-project', function () {
            const $btn = $(this);
            // อ่านค่าจาก data-* ทีละตัวแบบ HTML ธรรมดา ไม่ต้องใช้ json_encode
            let projectData = $btn.data('project');
            if (!projectData || typeof projectData !== 'object') {
                const rawSpecial = $btn.attr('data-special-advisors') || '';
                const specialList = rawSpecial ? rawSpecial.split(',').map(s => s.trim()).filter(s => s.length > 0) : [];

                let membersList = [];
                const rawMembers = $btn.attr('data-members');
                if (rawMembers) {
                    try {
                        membersList = JSON.parse(rawMembers);
                    } catch (e) {
                        membersList = [];
                    }
                }

                let formerMembersList = [];
                const rawFormerMembers = $btn.attr('data-former-members');
                if (rawFormerMembers) {
                    try {
                        formerMembersList = JSON.parse(rawFormerMembers);
                    } catch (e) {
                        formerMembersList = [];
                    }
                }

                projectData = {
                    id: $btn.attr('data-id'),
                    type: $btn.attr('data-type') || 'project',
                    status_project: $btn.attr('data-status') || 'wait',
                    title_th: $btn.attr('data-title-th') || '',
                    title_en: $btn.attr('data-title-en') || '',
                    company_name: $btn.attr('data-company') || '',
                    remark: $btn.attr('data-remark') || '',
                    members: membersList,
                    former_members: formerMembersList,
                    advisor_president: $btn.attr('data-advisor-president') || '',
                    advisor_president_id: $btn.attr('data-advisor-president-id') || null,
                    advisor_committee_1: $btn.attr('data-advisor-committee1') || '',
                    advisor_committee_1_id: $btn.attr('data-advisor-committee1-id') || null,
                    advisor_committee_2: $btn.attr('data-advisor-committee2') || '',
                    advisor_committee_2_id: $btn.attr('data-advisor-committee2-id') || null,
                    special_advisors: specialList
                };
            }
            openEditProjectModal(projectData);
        });

        // ดักฟังการคลิกปุ่มแก้ไขนักศึกษาในตาราง (.btn-edit-student)
        $(document).on('click', '.btn-edit-student', function () {
            const $btn = $(this);
            // อ่านค่าจาก data-* ทีละตัวแบบ HTML ธรรมดา ไม่ต้องใช้ json_encode
            let studentData = $btn.data('student');
            if (!studentData || typeof studentData !== 'object') {
                studentData = {
                    id: $btn.attr('data-id'),
                    student_id: $btn.attr('data-student-id'),
                    name: $btn.attr('data-name') || '',
                    nickname: $btn.attr('data-nickname') || '',
                    type: $btn.attr('data-type') || 'project',
                    status_student: $btn.attr('data-status') || 'doing',
                    email: $btn.attr('data-email') || '',
                    phone: $btn.attr('data-phone') || '',
                    remark: $btn.attr('data-remark') || ''
                };
            }
            openEditStudentModal(studentData);
        });
        $(document).on('change', '#editProjectAdvisorPresidentSelect', function () {
            const val = $(this).val();
            const opt = $(this).find('option:selected');
            const id = opt.data('id') || '';
            if (val) {
                $('#editProjectAdvisorPresident').val(val);
                $('#editProjectAdvisorPresidentId').val(id);
            } else {
                $('#editProjectAdvisorPresidentId').val('');
            }
        });

        $(document).on('change', '#editProjectAdvisorCommittee1Select', function () {
            const val = $(this).val();
            const opt = $(this).find('option:selected');
            const id = opt.data('id') || '';
            if (val) {
                $('#editProjectAdvisorCommittee1').val(val);
                $('#editProjectAdvisorCommittee1Id').val(id);
            } else {
                $('#editProjectAdvisorCommittee1Id').val('');
            }
        });

        $(document).on('change', '#editProjectAdvisorCommittee2Select', function () {
            const val = $(this).val();
            const opt = $(this).find('option:selected');
            const id = opt.data('id') || '';
            if (val) {
                $('#editProjectAdvisorCommittee2').val(val);
                $('#editProjectAdvisorCommittee2Id').val(id);
            } else {
                $('#editProjectAdvisorCommittee2Id').val('');
            }
        });

        $(document).on('change', '#editProjectAdvisorSpecialSelect', function () {
            const val = $(this).val();
            const opt = $(this).find('option:selected');
            const id = opt.data('id') || '';
            if (val) {
                $('#editProjectAdvisorSpecial').val(val);
                $('#editProjectAdvisorSpecialId').val(id);
            }
        });

        $(document).on('change', '#editProjectStatus', function () {
            updateRemoveButtonsStateByStatus();
        });

        $(document).on('input', '#editProjectAdvisorPresident', function () {
            syncCustomSelectFromInput('#editProjectAdvisorPresidentSelect', '#editProjectAdvisorPresidentId', $(this).val(), 'teacher');
        });
        $(document).on('input', '#editProjectAdvisorCommittee1', function () {
            syncCustomSelectFromInput('#editProjectAdvisorCommittee1Select', '#editProjectAdvisorCommittee1Id', $(this).val(), 'teacher');
        });
        $(document).on('input', '#editProjectAdvisorCommittee2', function () {
            syncCustomSelectFromInput('#editProjectAdvisorCommittee2Select', '#editProjectAdvisorCommittee2Id', $(this).val(), 'teacher');
        });
        $(document).on('input', '#editProjectAdvisorSpecial', function () {
            syncCustomSelectFromInput('#editProjectAdvisorSpecialSelect', '#editProjectAdvisorSpecialId', $(this).val(), null);
        });

        $(document).on('change', '#editProjectType', function () {
            const currentType = $(this).val();
            if (currentType === 'coop') {
                $('#editProjectCompanyContainer').removeClass('d-none');
            } else {
                $('#editProjectCompanyContainer').addClass('d-none');
            }
            syncProjectStatusOptions(currentType);
        });
    });

    // ส่งออกฟังก์ชันสู่ Global Scope เพื่อให้หน้าต่างอื่นเรียกใช้ได้โดยตรง
    window.openEditProjectModal = openEditProjectModal;
    window.saveEditProject = saveEditProject;
    window.openEditStudentModal = openEditStudentModal;
    window.saveEditStudent = saveEditStudent;
    window.addSpecialAdvisorRow = addSpecialAdvisorRow;
    window.removeSpecialAdvisorRow = removeSpecialAdvisorRow;
    window.onSpecialAdvisorSelectChange = onSpecialAdvisorSelectChange;
    window.onSpecialAdvisorNameInput = onSpecialAdvisorNameInput;
    window.showEmptySpecialAdvisorNotice = showEmptySpecialAdvisorNotice;
    window.findTeacherMatch = findTeacherMatch;
    window.syncAdvisorField = syncAdvisorField;
    window.syncCustomSelectFromInput = syncCustomSelectFromInput;
    window.renderProjectMembers = renderProjectMembers;
    window.addSelectedProjectMember = addSelectedProjectMember;
    window.removeProjectMemberRow = removeProjectMemberRow;
    window.populateAddMemberDropdown = populateAddMemberDropdown;

})(window, window.jQuery);