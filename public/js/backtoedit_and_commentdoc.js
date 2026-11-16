/**
 * ==============================================================================
 * สคริปต์ระบบข้อเสนอแนะและการตรวจเล่มโครงงาน (Document Threaded Comments System)
 * ตำแหน่งไฟล์: public/js/commentdoc.js
 * ==============================================================================
 * คำอธิบาย:
 * โมดูลจัดการข้อเสนอแนะแบบ Threaded Comments, การตอบกลับ (Reply), และสลับสถานะ
 * "แก้ไขแล้วส่วนนี้" (Resolve / Reopen) เชื่อมต่อ API /collabora/comments ผ่าน AJAX
 * ใช้งานร่วมกันได้ทั้งฝั่งอาจารย์และนักศึกษา (Single Source of Truth)
 * ==============================================================================
 */

(function (window, $) {
    'use strict';

    if (typeof $ === 'undefined') {
        console.warn('[CommentDoc] จำเป็นต้องโหลด jQuery ก่อนใช้งาน commentdoc.js');
        return;
    }

    const CommentDoc = {
        config: {
            projectId: null,
            endpoint: '/collabora/comments',
            csrfToken: '',
            containerSelector: '#commentsStreamContainer',
            badgeSelector: '#badgePendingCommentsCount',
            offcanvasSelector: '#offcanvasDocComments',
            formSelector: '#formAddMainComment',
            inputSelector: '#inputNewCommentMessage',
            submitBtnSelector: '#btnSubmitNewComment',
            filterBtns: {
                all: '#btnFilterAll',
                pending: '#btnFilterPending',
                resolved: '#btnFilterResolved',
                feedback: '#btnFilterFeedback'
            },
            counts: {
                all: '#tabCountAll',
                pending: '#tabCountPending',
                resolved: '#tabCountResolved',
                feedback: '#tabCountFeedback',
                summaryPending: '#summaryPendingCount',
                summaryResolved: '#summaryResolvedCount',
                summaryFeedback: '#summaryFeedbackCount'
            }
        },

        cachedComments: [],
        currentFilter: 'all',
        currentUser: null,
        isInitialized: false,
        isSubmitting: false,

        /**
         * กำหนดค่าเริ่มต้นและผูก Event
         * @param {Object} options - อ็อบเจกต์การตั้งค่า
         */
        init: function (options) {
            this.config = $.extend(true, {}, this.config, options);
            if (!this.config.projectId) {
                console.warn('[CommentDoc] ไม่พบ projectId ข้ามการทำงาน');
                return;
            }

            this.bindEvents();
            this.isInitialized = true;
        },

        /**
         * ผูก Event ของ Offcanvas และ Form ส่งข้อความ
         */
        bindEvents: function () {
            const self = this;

            // เมื่อเปิดแผง Offcanvas ให้ดึงข้อมูลล่าสุดทันที
            $(self.config.offcanvasSelector).off('show.bs.offcanvas').on('show.bs.offcanvas', function () {
                self.fetchComments();
            });

            // ดักจับการกดส่งข้อเสนอแนะใหม่
            $(self.config.formSelector).off('submit').on('submit', function (e) {
                e.preventDefault();
                self.submitNewComment();
                return false;
            });

            /*
            |--------------------------------------------------------------------------
            | บล็อก: ดักจับการกดปุ่ม Enter ใน Textarea เพื่อส่งข้อความทันที
            |--------------------------------------------------------------------------
            | • ทำงานก่อน: ผู้ใช้กำลังพิมพ์ข้อความในกล่อง textarea #inputNewCommentMessage
            | • ทำงาน: ถ้ากด Enter ปกติ (ไม่กด Shift) จะสั่งส่งข้อความทันที
            |          ถ้ากด Shift + Enter จะยอมให้ขึ้นบรรทัดใหม่ได้ตามปกติ
            | • ทำงานต่อ: เรียกเมธอด submitNewComment() เพื่อส่ง AJAX ไปยัง backend
            */
            $(self.config.inputSelector).off('keydown').on('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    self.submitNewComment();
                }
            });
        },

        /**
         * กรองแสดงผลตามแท็บ: ทั้งหมด / รอแก้ไข / แก้ไขแล้ว / ความคิดเห็น
         */
        setFilter: function (filterType, btn) {
            this.currentFilter = filterType;
            const btns = this.config.filterBtns;
            $(btns.all + ', ' + btns.pending + ', ' + btns.resolved + ', ' + btns.feedback).removeClass('active');
            if (btn) $(btn).addClass('active');
            this.render();
        },

        /**
         * ดึงรายการข้อเสนอแนะล่าสุดจากเซิร์ฟเวอร์
         */
        fetchComments: function () {
            const self = this;
            if (!self.config.projectId) return;

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'list',
                    project_id: self.config.projectId
                },
                success: function (res) {
                    if (res.success) {
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                    }
                },
                error: function (err) {
                    console.error('[CommentDoc] Fetch error:', err);
                    $(self.config.containerSelector).html(
                        '<div class="text-center py-4 text-danger small"><i class="fas fa-exclamation-circle me-1"></i>ไม่สามารถโหลดข้อเสนอแนะได้ กรุณาลองใหม่</div>'
                    );
                }
            });
        },

        /**
         * อัปเดตตัวเลขแสดงผลบน Badge และแท็บสรุป
         */
        updateCounts: function (pending, resolved, total, feedback) {
            const c = this.config.counts;
            const fbCount = feedback !== undefined ? feedback : Math.max(0, total - pending - resolved);
            $(c.summaryPending).text(pending);
            $(c.summaryResolved).text(resolved);
            $(c.summaryFeedback).text(fbCount);
            $(c.all).text(total);
            $(c.pending).text(pending);
            $(c.resolved).text(resolved);
            $(c.feedback).text(fbCount);

            const $badge = $(this.config.badgeSelector);
            if (pending > 0) {
                $badge.text(pending).removeClass('d-none');
            } else {
                $badge.text('0').addClass('d-none');
            }
        },

        /**
         * ป้องกัน XSS Injection
         */
        escapeHtml: function (str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        /**
         * เรนเดอร์การ์ดรายการความคิดเห็นและตอบกลับ
         */
        render: function () {
            const self = this;
            const container = $(self.config.containerSelector);
            container.empty();

            let filtered = self.cachedComments;
            if (self.currentFilter === 'pending') {
                filtered = self.cachedComments.filter(function (c) {
                    return (c.type === 'revision_request') && ((c.status || 'pending') === 'pending');
                });
            } else if (self.currentFilter === 'resolved') {
                filtered = self.cachedComments.filter(function (c) {
                    return (c.type === 'revision_request') && ((c.status || 'pending') === 'resolved');
                });
            } else if (self.currentFilter === 'feedback') {
                filtered = self.cachedComments.filter(function (c) {
                    return (c.type === 'feedback' || !c.type);
                });
            }

            if (filtered.length === 0) {
                let emptyMsg = 'ยังไม่มีรายการในหมวดนี้';
                if (self.currentFilter === 'pending') emptyMsg = 'ไม่มีรายการที่ค้างแก้ไข ทุกข้อถูกแก้ไขเรียบร้อยแล้ว';
                else if (self.currentFilter === 'resolved') emptyMsg = 'ยังไม่มีรายการที่ทำเครื่องหมายว่าแก้ไขแล้ว';
                else if (self.currentFilter === 'feedback') emptyMsg = 'ยังไม่มีรายการความคิดเห็นหรือคำติชมทั่วไป';

                container.html(`
                    <div class="text-center py-5 text-muted">
                        <div class="d-inline-flex align-items-center justify-content-center bg-white border rounded-circle shadow-sm mb-3" style="width: 56px; height: 56px; font-size: 22px; color: #94a3b8;">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="fw-medium text-dark small mb-1">${emptyMsg}</div>
                        <div class="text-muted" style="font-size: 11px;">อาจารย์และนักศึกษาสามารถเพิ่มข้อเสนอแนะหรือพิมพ์ตอบกลับได้ที่นี่</div>
                    </div>
                `);
                return;
            }

            filtered.forEach(function (c) {
                const isResolved = (c.status || 'pending') === 'resolved';
                const isRevisionReq = (c.type === 'revision_request');
                const isAuthor = self.currentUser && String(c.user_id) === String(self.currentUser.id);
                const isTeacher = self.currentUser && (self.currentUser.role === 'teacher' || self.currentUser.role === 'officer' || self.currentUser.role === 'admin');

                const roleBadge = c.user_role === 'teacher'
                    ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 9.5px;">อาจารย์</span>'
                    : (c.user_role === 'officer'
                        ? '<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 9.5px;">เจ้าหน้าที่</span>'
                        : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 9.5px;">นักศึกษา</span>');

                // ป้ายประเภทข้อความ: นำป้าย "ส่งให้กลับไปแก้" สีแดงออก เพื่อลดความซ้ำซ้อนกับป้ายสถานะ "รอแก้ไข/แก้ไขแล้ว"
                const typeBadge = isRevisionReq
                    ? ''
                    : '<span class="badge bg-secondary-subtle text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 10px;"><i class="fas fa-comment-dots me-1"></i>ความคิดเห็น</span>';

                // ป้ายสถานะ: แสดงเฉพาะข้อความที่เป็นคำสั่งแก้ (revision_request) เท่านั้น ส่วนความคิดเห็นจะไม่ขึ้นป้ายรอแก้ไข
                let statusBadge = '';
                if (isRevisionReq) {
                    statusBadge = isResolved
                        ? '<span class="badge bg-success-subtle text-success border border-success px-2 py-0.5 rounded-pill" style="font-size: 10px;"><i class="fas fa-check-circle me-1"></i>แก้ไขแล้ว</span>'
                        : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2 py-0.5 rounded-pill" style="font-size: 10px;"><i class="fas fa-clock me-1"></i>รอแก้ไข</span>';
                }

                const avatarHtml = c.user_avatar 
                    ? `<img src="${c.user_avatar}" class="comment-avatar me-2" alt="Avatar">`
                    : `<div class="comment-avatar-fallback me-2">${self.escapeHtml((c.user_name || 'U').substring(0, 1))}</div>`;

                let resolvedInfoHtml = '';
                if (isResolved && c.resolved_by) {
                    resolvedInfoHtml = `
                        <div class="bg-success-subtle text-success px-2 py-1 rounded small mb-2 d-flex align-items-center gap-1" style="font-size: 10.5px;">
                            <i class="fas fa-check-double"></i>
                            <span>ทำเครื่องหมายว่าแก้ไขแล้ว โดย <strong>${self.escapeHtml(c.resolved_by.name)}</strong> (${self.escapeHtml(c.resolved_by.at)})</span>
                        </div>
                    `;
                }

                // ปุ่มจัดการข้อความสำหรับเจ้าของข้อความ (แก้ไข, ลบ, ยกเลิกคำสั่งแก้)
                let authorActionsHtml = '';
                if (isAuthor) {
                    authorActionsHtml = `
                        <div class="d-inline-flex align-items-center gap-1 ms-auto">
                            <button type="button" class="btn btn-sm btn-link text-secondary p-0 px-1" title="แก้ไขข้อความ" onclick="window.CommentDoc.startEdit('${c.id}')" style="font-size: 11px; text-decoration: none;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0 px-1" title="ลบข้อความนี้" onclick="window.CommentDoc.deleteComment('${c.id}')" style="font-size: 11px; text-decoration: none;">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                            ${(isRevisionReq && !isResolved) ? `
                                <button type="button" class="btn btn-sm btn-link text-warning-emphasis p-0 px-1" title="ยกเลิกคำสั่งให้กลับไปแก้" onclick="window.CommentDoc.cancelRevision('${c.id}')" style="font-size: 11px; text-decoration: none;">
                                    <i class="fas fa-undo"></i> ยกเลิกสั่งแก้
                                </button>
                            ` : ''}
                        </div>
                    `;
                }

                // Replies HTML
                let repliesHtml = '';
                if (c.replies && c.replies.length > 0) {
                    repliesHtml += '<div class="mt-2 pt-2 border-top d-flex flex-column gap-2">';
                    c.replies.forEach(function (r) {
                        const rRoleBadge = r.user_role === 'teacher'
                            ? '<span class="badge bg-primary-subtle text-primary border" style="font-size: 9px;">อาจารย์</span>'
                            : (r.user_role === 'officer'
                                ? '<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 9px;">เจ้าหน้าที่</span>'
                                : '<span class="badge bg-secondary-subtle text-secondary border" style="font-size: 9px;">นักศึกษา</span>');
                        const rAvatar = r.user_avatar 
                            ? `<img src="${r.user_avatar}" style="width: 22px; height: 22px; border-radius: 50%; object-fit: cover;" class="me-1">`
                            : `<div style="width: 22px; height: 22px; border-radius: 50%; background: #cbd5e1; font-size: 10px; font-weight: 600;" class="d-inline-flex align-items-center justify-content-center text-secondary me-1">${self.escapeHtml((r.user_name || 'U').substring(0, 1))}</div>`;
                        const isReplyAuthor = self.currentUser && String(r.user_id) === String(self.currentUser.id);

                        repliesHtml += `
                            <div class="comment-reply-item" id="card_${r.id}">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <div class="d-flex align-items-center gap-1">
                                        ${rAvatar}
                                        <strong class="text-dark" style="font-size: 11.5px;">${self.escapeHtml(r.user_name)}</strong>
                                        ${rRoleBadge}
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="text-muted" style="font-size: 10px;">${self.escapeHtml(r.created_at)}</span>
                                        ${isReplyAuthor ? `
                                            <button type="button" class="btn btn-sm btn-link text-secondary p-0 px-1" title="แก้ไข" onclick="window.CommentDoc.startEdit('${r.id}')" style="font-size: 10px; text-decoration: none;"><i class="fas fa-edit"></i></button>
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0 px-1" title="ลบ" onclick="window.CommentDoc.deleteComment('${r.id}')" style="font-size: 10px; text-decoration: none;"><i class="fas fa-trash-alt"></i></button>
                                        ` : ''}
                                    </div>
                                </div>
                                <div class="text-secondary" id="msgContent_${r.id}" style="font-size: 11.5px; white-space: pre-wrap; line-height: 1.4;">${self.escapeHtml(r.message)}</div>
                                <div id="editBox_${r.id}" class="d-none mt-1 p-2 bg-white rounded border">
                                    <textarea id="editInput_${r.id}" class="form-control mb-1" rows="2" style="font-size: 11.5px; resize: none;"></textarea>
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 10.5px;" onclick="window.CommentDoc.cancelEdit('${r.id}')">ยกเลิก</button>
                                        <button type="button" class="btn btn-sm btn-primary py-0 px-2" style="font-size: 10.5px;" onclick="window.CommentDoc.saveEdit('${r.id}')">บันทึก</button>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    repliesHtml += '</div>';
                }

                // ปุ่มสลับสถานะ:
                // 1. แสดงเฉพาะข้อความที่เป็นคำสั่งสั่งแก้ (revision_request) เท่านั้น
                // 2. อาจารย์จะไม่สามารถกดได้ (เฉพาะนักศึกษาเท่านั้นที่จะเห็นและกดปุ่มนี้)
                let toggleResolveBtnHtml = '';
                if (isRevisionReq && !isTeacher) {
                    const toggleBtnText = isResolved
                        ? '<i class="fas fa-undo me-1"></i>เปิดแก้ไขใหม่'
                        : '<i class="fas fa-check me-1"></i>แก้ไขแล้วส่วนนี้';
                    const toggleBtnClass = isResolved ? 'btn-outline-secondary' : 'btn-outline-success';

                    toggleResolveBtnHtml = `
                        <button type="button" class="btn btn-sm ${toggleBtnClass} rounded-pill py-0.5 px-2" style="font-size: 11px;" onclick="window.CommentDoc.toggleResolve('${c.id}')">
                            ${toggleBtnText}
                        </button>
                    `;
                }

                const cardHtml = `
                    <div class="comment-card ${isResolved ? 'is-resolved' : ''} ${isRevisionReq ? 'border-danger-subtle' : ''}" id="card_${c.id}" style="${isRevisionReq && !isResolved ? 'border-left: 4px solid #dc3545 !important;' : ''}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center">
                                ${avatarHtml}
                                <div>
                                    <div class="d-flex align-items-center gap-1">
                                        <strong class="text-dark small" style="font-size: 12px;">${self.escapeHtml(c.user_name)}</strong>
                                        ${roleBadge}
                                    </div>
                                    <div class="text-muted" style="font-size: 10px;">${self.escapeHtml(c.created_at)}</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                ${typeBadge}
                                ${statusBadge}
                                ${authorActionsHtml}
                            </div>
                        </div>

                        ${resolvedInfoHtml}

                        <div class="text-dark mb-2" id="msgContent_${c.id}" style="font-size: 12.5px; line-height: 1.5; white-space: pre-wrap;">${self.escapeHtml(c.message)}</div>

                        <!-- กล่องฟอร์มแก้ไขข้อความ (ซ่อนอยู่) -->
                        <div id="editBox_${c.id}" class="d-none mb-2 p-2 bg-light rounded-3 border">
                            <textarea id="editInput_${c.id}" class="form-control mb-2" rows="2" style="font-size: 12px; resize: none;"></textarea>
                            <div class="d-flex justify-content-end gap-1">
                                <button type="button" class="btn btn-sm btn-light border py-0.5 px-2" style="font-size: 11px;" onclick="window.CommentDoc.cancelEdit('${c.id}')">ยกเลิก</button>
                                <button type="button" class="btn btn-sm btn-primary py-0.5 px-2 shadow-sm" style="font-size: 11px;" onclick="window.CommentDoc.saveEdit('${c.id}')">บันทึก</button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-1">
                            <div>
                                ${toggleResolveBtnHtml}
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-primary text-decoration-none p-0" style="font-size: 11.5px;" onclick="window.CommentDoc.toggleReplyBox('${c.id}')">
                                <i class="fas fa-reply me-1"></i>ตอบกลับ
                            </button>
                        </div>

                        ${repliesHtml}

                        <!-- กล่องฟอร์มตอบกลับ (ซ่อนอยู่) -->
                        <div class="mt-2 pt-2 border-top d-none" id="replyBox_${c.id}">
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="replyInput_${c.id}" placeholder="พิมพ์ข้อความตอบกลับ... (กด Enter เพื่อส่ง)" style="font-size: 11.5px; border-radius: 8px 0 0 8px;" onkeydown="if(event.key === 'Enter') { event.preventDefault(); window.CommentDoc.submitReply('${c.id}'); }">
                                <button class="btn btn-primary px-3" type="button" onclick="window.CommentDoc.submitReply('${c.id}')" style="font-size: 11.5px; border-radius: 0 8px 8px 0;">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                container.append(cardHtml);
            });
        },

        /**
         * เปิด/ปิด กล่องตอบกลับข้อความ
         */
        toggleReplyBox: function (commentId) {
            const box = $(`#replyBox_${commentId}`);
            box.toggleClass('d-none');
            if (!box.hasClass('d-none')) {
                $(`#replyInput_${commentId}`).focus();
            }
        },

        /**
         * ส่งข้อความใหม่ (ติชม หรือ สั่งส่งกลับไปแก้)
         */
        submitNewComment: function () {
            const self = this;
            if (self.isSubmitting) return false;

            const input = $(self.config.inputSelector);
            const msg = input.val().trim();
            if (!msg) return false;

            self.isSubmitting = true;
            const commentType = $('input[name="commentType"]:checked').val() || 'feedback';

            const btn = $(self.config.submitBtnSelector);
            const origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังส่ง...');

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'add',
                    project_id: self.config.projectId,
                    type: commentType,
                    message: msg
                },
                success: function (res) {
                    self.isSubmitting = false;
                    btn.prop('disabled', false).html(origHtml);
                    if (res.success) {
                        input.val('');
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            const successMsg = commentType === 'revision_request'
                                ? 'บันทึกคำสั่งส่งกลับไปแก้ไข และปลดล็อกเอกสารให้นักศึกษาแล้ว'
                                : 'เพิ่มความคิดเห็นเรียบร้อยแล้ว';
                            iziToast.success({ title: 'สำเร็จ', message: successMsg, position: 'topRight' });
                        }

                        // [บล็อก: รีโหลดหน้าจอเมื่อสั่งแก้ไขเล่มสำเร็จ]
                        // • ก่อนหน้า: บันทึก revision_request ลงฐานข้อมูล ปรับสถานะเป็น draft และส่ง toast แจ้งเตือนสำเร็จ
                        // • ทำงาน: หากเป็นคำสั่งส่งกลับไปแก้ไข ให้รีโหลดหน้าจอเพื่ออัปเดตป้ายสถานะและปุ่มอนุมัติของอาจารย์
                        // • ถัดไป: ระบบแสดงสถานะ "ส่งกลับไปแก้ไข" บน Header Bar และ Modal ทันที
                        if (commentType === 'revision_request') {
                            setTimeout(function () {
                                window.location.reload();
                            }, 1200);
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    self.isSubmitting = false;
                    btn.prop('disabled', false).html(origHtml);
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถบันทึกข้อความได้', position: 'topRight' });
                    }
                }
            });
        },

        /**
         * เริ่มแก้ไขข้อความ
         */
        startEdit: function (id) {
            let text = '';
            this.cachedComments.forEach(function (c) {
                if (c.id === id) text = c.message;
                if (c.replies) {
                    c.replies.forEach(function (r) {
                        if (r.id === id) text = r.message;
                    });
                }
            });
            $(`#msgContent_${id}`).addClass('d-none');
            $(`#editBox_${id}`).removeClass('d-none');
            $(`#editInput_${id}`).val(text).focus();
        },

        /**
         * ยกเลิกการแก้ไขข้อความ
         */
        cancelEdit: function (id) {
            $(`#editBox_${id}`).addClass('d-none');
            $(`#msgContent_${id}`).removeClass('d-none');
        },

        /**
         * บันทึกข้อความที่แก้ไขแล้ว
         */
        saveEdit: function (id) {
            const self = this;
            const newMsg = $(`#editInput_${id}`).val().trim();
            if (!newMsg) return;

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'edit',
                    project_id: self.config.projectId,
                    comment_id: id,
                    message: newMsg
                },
                success: function (res) {
                    if (res.success) {
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            iziToast.success({ title: 'สำเร็จ', message: 'แก้ไขข้อความเรียบร้อยแล้ว', position: 'topRight' });
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถบันทึกข้อความที่แก้ไขได้', position: 'topRight' });
                    }
                }
            });
        },

        /**
         * ลบข้อความ (ความคิดเห็น หรือ คำสั่งแก้)
         */
        deleteComment: function (id) {
            const self = this;
            if (!confirm('คุณแน่ใจหรือไม่ว่าต้องการลบข้อความนี้?')) return;

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'delete',
                    project_id: self.config.projectId,
                    comment_id: id
                },
                success: function (res) {
                    if (res.success) {
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            iziToast.success({ title: 'สำเร็จ', message: 'ลบข้อความเรียบร้อยแล้ว', position: 'topRight' });
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถลบข้อความได้', position: 'topRight' });
                    }
                }
            });
        },

        /**
         * ยกเลิกคำสั่งให้ส่งกลับไปแก้ (Cancel Revision Request)
         */
        cancelRevision: function (id) {
            const self = this;
            if (!confirm('ยืนยันยกเลิกคำสั่งให้กลับไปแก้ไขใช่หรือไม่? เล่มจะเปลี่ยนกลับเป็นสถานะส่งตรวจตามปกติ')) return;

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'cancel_revision',
                    project_id: self.config.projectId,
                    comment_id: id
                },
                success: function (res) {
                    if (res.success) {
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            iziToast.info({ title: 'อัปเดตแล้ว', message: 'ยกเลิกคำสั่งส่งกลับไปแก้ไขเรียบร้อยแล้ว', position: 'topRight' });
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถยกเลิกคำสั่งแก้ได้', position: 'topRight' });
                    }
                }
            });
        },

        /**
         * ส่งข้อความตอบกลับ
         */
        submitReply: function (commentId) {
            const self = this;
            const input = $(`#replyInput_${commentId}`);
            const msg = input.val().trim();
            if (!msg) return;

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'reply',
                    project_id: self.config.projectId,
                    comment_id: commentId,
                    message: msg
                },
                success: function (res) {
                    if (res.success) {
                        input.val('');
                        $(`#replyBox_${commentId}`).addClass('d-none');
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            iziToast.success({ title: 'สำเร็จ', message: 'ตอบกลับข้อความเรียบร้อยแล้ว', position: 'topRight' });
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถส่งข้อความตอบกลับได้', position: 'topRight' });
                    }
                }
            });
        },

        /*
        |--------------------------------------------------------------------------
        | บล็อก: สลับสถานะข้อเสนอแนะ (แก้ไขแล้วส่วนนี้ <-> เปิดแก้ไขใหม่)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: นักศึกษาคลิกปุ่ม "แก้ไขแล้วส่วนนี้" หรือ "เปิดแก้ไขใหม่" บนการ์ดคำสั่งแก้
        | • ทำงาน: ตรวจสอบสิทธิ์ว่าไม่ใช่ role อาจารย์ แล้วส่ง AJAX ไปยัง backend
        | • ทำงานต่อ: อัปเดตรายการความคิดเห็นและปรับตัวเลขข้อค้างแก้ไขในแถบสรุป
        */
        toggleResolve: function (commentId) {
            const self = this;

            // ตรวจสอบสิทธิ์: อาจารย์หรือเจ้าหน้าที่ไม่สามารถกดทำเครื่องหมายว่าแก้ไขแล้วได้
            if (self.currentUser && (self.currentUser.role === 'teacher' || self.currentUser.role === 'officer' || self.currentUser.role === 'admin')) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.warning({
                        title: 'ไม่มีสิทธิ์ทำรายการ',
                        message: 'เฉพาะนักศึกษาเท่านั้นที่สามารถกดทำเครื่องหมายว่าแก้ไขแล้วได้',
                        position: 'topRight'
                    });
                }
                return;
            }

            $.ajax({
                url: self.config.endpoint,
                type: 'POST',
                data: {
                    _token: self.config.csrfToken,
                    action: 'toggle_resolve',
                    project_id: self.config.projectId,
                    comment_id: commentId
                },
                success: function (res) {
                    if (res.success) {
                        self.cachedComments = res.comments || [];
                        self.currentUser = res.current_user || self.currentUser;
                        self.updateCounts(res.pending_count, res.resolved_count, res.total_count, res.feedback_count);
                        self.render();
                        if (typeof iziToast !== 'undefined') {
                            iziToast.info({ title: 'อัปเดตแล้ว', message: 'เปลี่ยนสถานะข้อเสนอแนะเรียบร้อยแล้ว', position: 'topRight' });
                        }
                    } else {
                        if (typeof iziToast !== 'undefined') {
                            iziToast.error({ title: 'เกิดข้อผิดพลาด', message: res.message, position: 'topRight' });
                        }
                    }
                },
                error: function () {
                    if (typeof iziToast !== 'undefined') {
                        iziToast.error({ title: 'เชื่อมต่อไม่สำเร็จ', message: 'ไม่สามารถเปลี่ยนสถานะได้', position: 'topRight' });
                    }
                }
            });
        }
    };

    window.CommentDoc = CommentDoc;
    window.BackToEditAndCommentDoc = CommentDoc;

    // Global fallback สำหรับ form onsubmit
    window.submitNewComment = function (e) {
        if (e && e.preventDefault) e.preventDefault();
        if (window.CommentDoc) window.CommentDoc.submitNewComment();
        return false;
    };

})(window, jQuery);

