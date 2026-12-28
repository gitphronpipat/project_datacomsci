/**
 * ==============================================================================
 * สคริปต์แสดงรายละเอียดขั้นตอนการดำเนินงาน (Turtle Stepper Hover Popover)
 * ตำแหน่งไฟล์: public/js/turtle_stepper.js
 * ==============================================================================
 * • ก่อนหน้า: การ์ดโครงงานแสดงแถบเส้นทาง 🐢 (การดำเนินงาน) แบบคงที่
 * • การทำงาน: เมื่อชี้เมาส์บนคอม (หรือแตะบนมือถือ/ไอแพด) ที่กล่อง .turtle-track-wrapper
 *             ที่มี data-turtle-detail จะสร้าง Popover แสดงสถานะย่อยทีละขั้น:
 *             นักศึกษา -> อาจารย์แต่ละคน -> เจ้าหน้าที่ -> การสอบ -> เผยแพร่
 * • ถัดไป: โหลดไฟล์นี้ด้วย <script src="{{ asset('js/turtle_stepper.js') }}"></script> ในหน้าที่ใช้
 */
(function (window, document) {
    'use strict';

    if (window.__turtleStepperInitialized) return;
    window.__turtleStepperInitialized = true;

    let activePopover = null;
    let activeTarget = null;
    let hideTimer = null;

    function injectStyles() {
        if (document.getElementById('turtle-stepper-popover-styles')) return;
        const style = document.createElement('style');
        style.id = 'turtle-stepper-popover-styles';
        style.textContent = `
            .turtle-track-wrapper[data-turtle-detail] .stepper-bar-container .rounded-circle {
                cursor: pointer;
                transition: transform 0.15s ease, box-shadow 0.15s ease;
            }
            .turtle-track-wrapper[data-turtle-detail] .stepper-bar-container .rounded-circle:hover {
                transform: scale(1.12);
            }
            .turtle-popover {
                position: fixed;
                z-index: 1080;
                width: 310px;
                max-width: calc(100vw - 24px);
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 12px;
                box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.16);
                padding: 12px 14px;
                font-size: 12px;
                color: #334155;
                pointer-events: auto;
                animation: turtlePopoverFade 0.14s ease-out;
            }
            @keyframes turtlePopoverFade {
                from { opacity: 0; transform: translateY(4px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .turtle-pop-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                border-bottom: 1px solid #f1f5f9;
                padding-bottom: 7px;
                margin-bottom: 8px;
                font-weight: 700;
                color: #0f172a;
                font-size: 12.5px;
            }
            .turtle-pop-section {
                margin-bottom: 8px;
            }
            .turtle-pop-section:last-child {
                margin-bottom: 0;
            }
            .turtle-pop-label {
                font-size: 11px;
                font-weight: 700;
                color: #64748b;
                margin-bottom: 4px;
                display: flex;
                align-items: center;
                gap: 5px;
            }
            .turtle-pop-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 3px 0;
                font-size: 11.5px;
            }
            .turtle-pop-name {
                color: #1e293b;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .turtle-pop-pill {
                font-size: 10.5px;
                font-weight: 600;
                padding: 2px 7px;
                border-radius: 999px;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .turtle-pill-done    { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
            .turtle-pill-wait    { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
            .turtle-pill-exam    { background: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; }
            .turtle-pill-exam100 { background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }
            .turtle-pill-fix     { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
            .turtle-pill-idle    { background: #f8fafc; color: #64748b; border: 1px solid #cbd5e1; }
        `;
        document.head.appendChild(style);
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildTeachersHtml(teachers) {
        if (!teachers || teachers.length === 0) {
            return '<div class="text-muted" style="font-size: 11px;">ไม่มีข้อมูลอาจารย์ที่ปรึกษา</div>';
        }
        return teachers.map(function (t) {
            let cls = 'turtle-pill-idle';
            if (t.state === 'approved') cls = 'turtle-pill-done';
            else if (t.state === 'waiting') cls = 'turtle-pill-wait';
            else if (t.state === 'revision') cls = 'turtle-pill-fix';
            return `
                <div class="turtle-pop-row">
                    <span class="turtle-pop-name" title="${escapeHtml(t.role + ': ' + t.name)}">${escapeHtml(t.role)}: ${escapeHtml(t.name)}</span>
                    <span class="turtle-pop-pill ${cls}">${escapeHtml(t.label)}</span>
                </div>`;
        }).join('');
    }

    function renderPopoverContent(data, stepKey, stepLabel) {
        const stProj = data.status_project || 'wait';
        const docSt = data.doc_status || 'none';
        const hasDoc = !!data.has_doc;
        const isCoop = !!data.is_coop;
        let headerTitle = stepLabel || 'รายละเอียดขั้นตอน';

        let bodyHtml = '';

        if (stProj === 'cancel') {
            bodyHtml = `
                <div class="turtle-pop-row">
                    <span class="turtle-pop-name">สถานะโครงงาน</span>
                    <span class="turtle-pop-pill turtle-pill-fix">ยกเลิกโครงงานแล้ว</span>
                </div>`;
        } else if (stepKey === 'draft') {
            const label = !hasDoc ? 'ยังไม่เริ่มสร้างเอกสาร' : (docSt === 'draft' ? 'กำลังยกร่าง / แก้ไขเอกสาร' : 'สร้างและส่งเอกสารแล้ว');
            const cls = !hasDoc ? 'turtle-pill-idle' : (docSt === 'draft' ? 'turtle-pill-wait' : 'turtle-pill-done');
            bodyHtml = `
                <div class="turtle-pop-row">
                    <span class="turtle-pop-name">สถานะเริ่มต้น</span>
                    <span class="turtle-pop-pill ${cls}">${label}</span>
                </div>`;
        } else if (stepKey === 'exam_50') {
            if (['passed_50', 'waiting_exam_100', 'success', 'publish'].includes(stProj)) {
                headerTitle = `${headerTitle} (ผ่านแล้ว)`;
                bodyHtml = `
                    <div class="turtle-pop-row">
                        <span class="turtle-pop-name">ผลการสอบ 50%</span>
                        <span class="turtle-pop-pill turtle-pill-done">สอบ 50% ผ่านแล้ว</span>
                    </div>`;
            } else if (!hasDoc || docSt === 'draft') {
                headerTitle = `${headerTitle} (ยังไม่ส่งตรวจ)`;
                bodyHtml = `
                    <div class="turtle-pop-row">
                        <span class="turtle-pop-name">สถานะส่งตรวจ 50%</span>
                        <span class="turtle-pop-pill turtle-pill-idle">นักศึกษายังไม่ส่งตรวจ</span>
                    </div>`;
            } else {
                headerTitle = `${headerTitle} (${(stProj === 'waiting_exam_50' || docSt === 'waiting_exam') ? 'รอสอบ 50%' : 'กำลังตรวจเอกสาร'})`;
                bodyHtml = `
                    <div class="turtle-pop-section">
                        <div class="turtle-pop-label"><i class="fas fa-chalkboard-teacher text-info"></i> คณะกรรมการที่ปรึกษา</div>
                        ${buildTeachersHtml(data.teachers)}
                    </div>
                    <div class="turtle-pop-section">
                        <div class="turtle-pop-label"><i class="fas fa-user-shield text-success"></i> เจ้าหน้าที่ &amp; การสอบ 50%</div>
                        <div class="turtle-pop-row">
                            <span class="turtle-pop-name">ตรวจเอกสาร</span>
                            <span class="turtle-pop-pill ${data.officer_cls || 'turtle-pill-idle'}">${escapeHtml(data.officer_label || '-')}</span>
                        </div>
                        <div class="turtle-pop-row">
                            <span class="turtle-pop-name">สอบ 50% เสร็จ</span>
                            <span class="turtle-pop-pill ${data.exam_cls || 'turtle-pill-idle'}">${escapeHtml(data.exam_label || '-')}</span>
                        </div>
                    </div>`;
            }
        } else if (stepKey === 'exam_100' || stepKey === 'exam_coop') {
            const roundName = isCoop ? 'สหกิจศึกษา' : 'รอบ 100%';
            if (['success', 'publish'].includes(stProj)) {
                headerTitle = `${headerTitle} (ผ่านแล้ว)`;
                bodyHtml = `
                    <div class="turtle-pop-row">
                        <span class="turtle-pop-name">ผลการสอบ${roundName}</span>
                        <span class="turtle-pop-pill turtle-pill-done">สอบผ่านสมบูรณ์แล้ว</span>
                    </div>`;
            } else if (!isCoop && ['wait', 'waiting_exam_50'].includes(stProj)) {
                headerTitle = `${headerTitle} (รอผ่าน 50% ก่อน)`;
                bodyHtml = `
                    <div class="turtle-pop-row">
                        <span class="turtle-pop-name">สถานะ${roundName}</span>
                        <span class="turtle-pop-pill turtle-pill-idle">ยังไม่ถึงขั้นตอน (ต้องผ่าน 50% ก่อน)</span>
                    </div>`;
            } else if (!hasDoc || docSt === 'draft') {
                headerTitle = `${headerTitle} (ยังไม่ส่งตรวจ)`;
                bodyHtml = `
                    <div class="turtle-pop-row">
                        <span class="turtle-pop-name">สถานะส่งตรวจ${roundName}</span>
                        <span class="turtle-pop-pill turtle-pill-idle">นักศึกษายังไม่ส่งตรวจ</span>
                    </div>`;
            } else {
                const examWaitLabel = isCoop ? 'รอสอบสหกิจศึกษา' : 'รอสอบ 100%';
                headerTitle = `${headerTitle} (${(stProj === 'waiting_exam_100' || docSt === 'waiting_exam') ? examWaitLabel : 'กำลังตรวจเอกสาร'})`;
                bodyHtml = `
                    <div class="turtle-pop-section">
                        <div class="turtle-pop-label"><i class="fas fa-chalkboard-teacher text-info"></i> คณะกรรมการที่ปรึกษา</div>
                        ${buildTeachersHtml(data.teachers)}
                    </div>
                    <div class="turtle-pop-section">
                        <div class="turtle-pop-label"><i class="fas fa-user-shield text-success"></i> เจ้าหน้าที่ &amp; การสอบ${roundName}</div>
                        <div class="turtle-pop-row">
                            <span class="turtle-pop-name">ตรวจเอกสาร</span>
                            <span class="turtle-pop-pill ${data.officer_cls || 'turtle-pill-idle'}">${escapeHtml(data.officer_label || '-')}</span>
                        </div>
                        <div class="turtle-pop-row">
                            <span class="turtle-pop-name">${isCoop ? 'สอบสหกิจศึกษาเสร็จ' : 'สอบ 100% เสร็จ'}</span>
                            <span class="turtle-pop-pill ${data.exam_cls || 'turtle-pill-idle'}">${escapeHtml(data.exam_label || '-')}</span>
                        </div>
                    </div>`;
            }
        } else if (stepKey === 'success') {
            const isDone = ['success', 'publish'].includes(stProj);
            bodyHtml = `
                <div class="turtle-pop-row">
                    <span class="turtle-pop-name">สถานะความสำเร็จ</span>
                    <span class="turtle-pop-pill ${isDone ? 'turtle-pill-done' : 'turtle-pill-idle'}">${isDone ? 'ผ่านสมบูรณ์ 100% แล้ว' : 'ยังไม่ถึงขั้นตอนผ่านสมบูรณ์'}</span>
                </div>`;
        } else if (stepKey === 'publish') {
            const isPub = (stProj === 'publish');
            bodyHtml = `
                <div class="turtle-pop-row">
                    <span class="turtle-pop-name">การเผยแพร่</span>
                    <span class="turtle-pop-pill ${isPub ? 'turtle-pill-done' : 'turtle-pill-idle'}">${isPub ? 'เผยแพร่สู่คลังสาธารณะแล้ว' : 'ยังไม่เผยแพร่โครงงาน'}</span>
                </div>`;
        }

        return `
            <div class="turtle-pop-header">
                <span><i class="fas fa-circle-dot text-primary me-1"></i>ขั้นตอน: ${escapeHtml(headerTitle)}</span>
            </div>
            ${bodyHtml}
        `;
    }

    function removePopover() {
        if (activePopover && activePopover.parentNode) {
            activePopover.parentNode.removeChild(activePopover);
        }
        activePopover = null;
        activeTarget = null;
    }

    function showPopover(circleTarget) {
        if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
        }
        if (activeTarget === circleTarget && activePopover) return;
        removePopover();

        const wrapper = circleTarget.closest('.turtle-track-wrapper[data-turtle-detail]');
        if (!wrapper) return;

        let data = null;
        try {
            data = JSON.parse(wrapper.getAttribute('data-turtle-detail') || '{}');
        } catch (e) {
            return;
        }

        const stepKey = circleTarget.getAttribute('data-step-key') || 'draft';
        const stepLabel = circleTarget.getAttribute('data-step-label') || '';

        injectStyles();
        const pop = document.createElement('div');
        pop.className = 'turtle-popover';
        pop.innerHTML = renderPopoverContent(data, stepKey, stepLabel);
        document.body.appendChild(pop);

        const rect = circleTarget.getBoundingClientRect();
        const popRect = pop.getBoundingClientRect();
        let left = rect.left + (rect.width / 2) - (popRect.width / 2);
        if (left < 12) left = 12;
        if (left + popRect.width > window.innerWidth - 12) {
            left = window.innerWidth - popRect.width - 12;
        }

        let top = rect.top - popRect.height - 10;
        if (top < 12) {
            top = rect.bottom + 10;
        }

        pop.style.left = left + 'px';
        pop.style.top = top + 'px';

        pop.addEventListener('mouseenter', function () {
            if (hideTimer) {
                clearTimeout(hideTimer);
                hideTimer = null;
            }
        });
        pop.addEventListener('mouseleave', function () {
            scheduleHide();
        });

        activePopover = pop;
        activeTarget = circleTarget;
    }

    function scheduleHide() {
        if (hideTimer) clearTimeout(hideTimer);
        hideTimer = setTimeout(removePopover, 140);
    }

    const CIRCLE_SELECTOR = '.turtle-track-wrapper[data-turtle-detail] .stepper-bar-container .rounded-circle';

    document.addEventListener('DOMContentLoaded', function () {
        injectStyles();

        let lastTouchTime = 0;
        document.addEventListener('touchstart', function () {
            lastTouchTime = Date.now();
        }, { passive: true });

        document.addEventListener('mouseover', function (e) {
            if (Date.now() - lastTouchTime < 700) return;
            const target = e.target.closest(CIRCLE_SELECTOR);
            if (target) {
                showPopover(target);
            }
        });

        document.addEventListener('mouseout', function (e) {
            if (Date.now() - lastTouchTime < 700) return;
            const target = e.target.closest(CIRCLE_SELECTOR);
            if (target && (!e.relatedTarget || !target.contains(e.relatedTarget))) {
                scheduleHide();
            }
        });

        document.addEventListener('click', function (e) {
            const target = e.target.closest(CIRCLE_SELECTOR);
            if (target) {
                if (activeTarget === target && activePopover) {
                    removePopover();
                } else {
                    showPopover(target);
                }
            } else if (activePopover && !e.target.closest('.turtle-popover')) {
                removePopover();
            }
        });

        window.addEventListener('scroll', removePopover, true);
    });
})(window, document);
