/**
 * ==============================================================================
 * สคริปต์แบ่งหน้าการ์ดและรายการส่วนกลาง (Universal Card & Grid Pagination)
 * ตำแหน่งไฟล์: public/js/paging.js
 * ==============================================================================
 * • ออกแบบเพื่อแบ่งหน้าการ์ด (เช่น การ์ดโครงงาน) เป็นชุดๆ ทีละ 15 รายการ (หรือตามที่กำหนด)
 * • ลดภาระการเรนเดอร์ของเบราว์เซอร์ ทำให้หน้าเว็บโหลดลื่นไหล ไม่หน่วง
 * • ดีไซน์ปุ่มแบ่งหน้าตรงตาม UI ระบบ: [ < ก่อนหน้า ] [ 1 ] [ 2 ] ... [ ถัดไป > ]
 * • รองรับโหมด Compact สำหรับย่อขนาดและวางไว้ที่มุมบนขวา (Top-Right)
 * • รองรับการทำงานร่วมกับระบบค้นหา (SearchBox), ตัวกรองประเภท, และตัวกรองอาจารย์
 * ==============================================================================
 */

(function (window, $) {
    'use strict';

    // 1. ฝัง CSS ตกแต่งปุ่มแบ่งหน้า (Pagination) ลงใน <head> อัตโนมัติ
    const paginationStyles = `
        <style id="card-paging-custom-styles">
            /* คอนเทนเนอร์แถบแบ่งหน้าด้านล่าง (โหมดมาตรฐาน) */
            .card-pagination-wrapper {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
                margin-top: 1.75rem;
                padding-top: 1.25rem;
                border-top: 1px solid #f1f5f9;
            }

            /* ข้อความบอกจำนวนรายการ (Info) */
            .card-pagination-info {
                font-size: 13px;
                color: #64748b;
                font-weight: 500;
                user-select: none;
            }

            /* แถวปุ่มนำทาง (Navigation Buttons) */
            .card-pagination-nav {
                display: inline-flex;
                align-items: center;
                flex-wrap: wrap;
                justify-content: center;
                max-width: 100%;
                gap: 6px;
                user-select: none;
            }

            /* ปุ่มตัวเลขและปุ่มก่อนหน้า/ถัดไป */
            .card-page-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 38px;
                height: 38px;
                padding: 0 12px;
                border-radius: 8px;
                border: 1px solid #e2e8f0;
                background-color: #ffffff;
                color: #475569;
                font-size: 13.5px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
                text-decoration: none;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            }

            /* สไตล์ปุ่ม ก่อนหน้า และ ถัดไป */
            .card-page-btn.btn-prev,
            .card-page-btn.btn-next {
                padding: 0 14px;
                gap: 6px;
                font-size: 13px;
                background-color: #ffffff;
            }

            /* สถานะ Hover */
            .card-page-btn:hover:not(.disabled):not(.active) {
                background-color: #eff6ff;
                color: #2563eb;
                border-color: #bfdbfe;
                transform: translateY(-1px);
            }

            /* สถานะเมื่อปุ่ม Active (หน้าที่กำลังเลือก - กล่องสีน้ำเงินเด่นชัด) */
            .card-page-btn.active {
                background-color: #2563eb !important;
                border-color: #2563eb !important;
                color: #ffffff !important;
                font-weight: 600;
                box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
                cursor: default;
            }

            /* สถานะปุ่มที่กดไม่ได้ (Disabled เช่น อยู่หน้าแรกแล้วกดก่อนหน้าไม่ได้) */
            .card-page-btn.disabled {
                background-color: #f8fafc !important;
                border-color: #f1f5f9 !important;
                color: #cbd5e1 !important;
                cursor: not-allowed !important;
                box-shadow: none !important;
                transform: none !important;
            }

            /* เครื่องหมายจุดไข่ปลา (...) */
            .card-page-ellipsis {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 28px;
                height: 38px;
                color: #94a3b8;
                font-size: 14px;
                font-weight: bold;
                user-select: none;
            }

            /* =========================================================
               โหมด Compact (ย่อขนาดสำหรับวางไว้ที่มุมบนขวา Top-Right)
               ========================================================= */
            .card-pagination-compact {
                display: inline-flex;
                align-items: center;
                flex-wrap: wrap;
                justify-content: center;
                max-width: 100%;
                gap: 8px;
                user-select: none;
            }

            .card-pagination-compact .card-pagination-nav {
                gap: 4px;
            }

            .card-pagination-compact .card-page-btn {
                min-width: 32px;
                height: 32px;
                padding: 0 8px;
                font-size: 12.5px;
                border-radius: 7px;
            }

            .card-pagination-compact .card-page-btn.btn-prev,
            .card-pagination-compact .card-page-btn.btn-next {
                padding: 0 10px;
                font-size: 12px;
                gap: 4px;
            }

            .card-pagination-compact .card-page-ellipsis {
                width: 20px;
                height: 32px;
                font-size: 12px;
            }

            @media (max-width: 576px) {
                .card-pagination-wrapper {
                    justify-content: center;
                    text-align: center;
                }
                .card-pagination-info {
                    width: 100%;
                }
                .card-pagination-compact {
                    width: 100%;
                    flex-direction: column;
                    justify-content: center;
                    gap: 6px;
                }
                .card-page-btn {
                    min-width: 34px;
                    height: 36px;
                    padding: 0 8px;
                    font-size: 13px;
                }
                .card-page-btn.btn-prev,
                .card-page-btn.btn-next {
                    padding: 0 10px;
                }
            }
        </style>
    `;

    if (!document.getElementById('card-paging-custom-styles')) {
        document.head.insertAdjacentHTML('beforeend', paginationStyles);
    }

    /**
     * คลาสจัดการแบ่งหน้าการ์ด (CardPaginator)
     * @param {Object} options การตั้งค่าระบบแบ่งหน้า
     */
    function CardPaginator(options) {
        this.options = $.extend({
            gridSelector: '#projectGrid',             // ตัวครอบกริดการ์ด
            itemSelector: '.project-card-item',       // คลาสของการ์ดแต่ละใบ
            paginationSelector: '#projectPagination', // คอนเทนเนอร์สำหรับเรนเดอร์ปุ่มแบ่งหน้า
            countDisplaySelector: '#displayFilteredCount', // Element แสดงตัวเลขจำนวนรวม
            perPage: 15,                              // แสดงหน้าละ 15 รายการตามคำสั่ง
            currentPage: 1,                           // หน้าเริ่มต้น (Default: 1)
            compact: false,                           // โหมด Compact ย่อไว้บนขวา (Default: false)
            showInfo: true,                           // แสดงข้อความสรุปจำนวนรายการ
            scrollToTop: true,                        // เลื่อนหน้าจอกลับขึ้นไปด้านบนเมื่อเปลี่ยนหน้า
            scrollTarget: null,                       // Element เป้าหมายที่ต้องการเลื่อนไป
            infoText: 'แสดง {start} - {end} จากทั้งหมด {total} รายการ',
            compactInfoText: 'แสดง {start} - {end} จากทั้งหมด {total} รายการ',
            filterFn: null,                           // ฟังก์ชันเงื่อนไขตัวกรอง
            onPageChange: null                        // Callback เมื่อหน้าเปลี่ยน
        }, options || {});

        this.currentPage = this.options.currentPage;
        this.visibleItems = [];
        this.totalPages = 1;

        this.init();
    }

    /**
     * [บล็อก 1: เริ่มต้นผูก Event และคำนวณการแสดงผล]
     */
    CardPaginator.prototype.init = function () {
        const self = this;
        this.refresh(false);

        // ดักจับการคลิกปุ่มแบ่งหน้า (Delegated Event)
        $(document).on('click', self.options.paginationSelector + ' .card-page-btn', function (e) {
            e.preventDefault();
            const $btn = $(this);
            if ($btn.hasClass('disabled') || $btn.hasClass('active')) return;

            const targetPage = parseInt($btn.attr('data-page'), 10);
            if (!isNaN(targetPage)) {
                self.goToPage(targetPage);
            }
        });
    };

    /**
     * [บล็อก 2: รีเฟรชและคำนวณการแสดงผลใหม่]
     * • ทำงานเมื่อ: มีการพิมพ์ค้นหา, กดปุ่มกรองประเภท หรือเปลี่ยนอาจารย์
     */
    CardPaginator.prototype.refresh = function (resetToPageOne) {
        if (resetToPageOne) {
            this.currentPage = 1;
        }

        const $grid = $(this.options.gridSelector);
        if ($grid.length === 0) return;

        const $allItems = $grid.find(this.options.itemSelector);
        const self = this;

        // 1. คัดกรองการ์ดที่ผ่านเงื่อนไข (Matching Items)
        this.visibleItems = [];
        $allItems.each(function () {
            const item = this;
            let isMatch = true;

            if (typeof self.options.filterFn === 'function') {
                isMatch = self.options.filterFn(item);
            }

            if (isMatch) {
                self.visibleItems.push(item);
            }
        });

        // 2. คำนวณจำนวนหน้าทั้งหมด (ขั้นต่ำ 1 หน้า)
        const totalItems = this.visibleItems.length;
        this.totalPages = Math.max(1, Math.ceil(totalItems / this.options.perPage));

        if (this.currentPage > this.totalPages) {
            this.currentPage = this.totalPages;
        }

        // 3. แสดงเฉพาะ 15 การ์ดของหน้าปัจจุบัน
        this.renderItems();

        // 4. วาดปุ่มแบ่งหน้า HTML
        this.renderPagination();

        // 5. อัปเดตตัวเลขแสดงผลรวม
        if (this.options.countDisplaySelector) {
            $(this.options.countDisplaySelector).text(totalItems);
        }
    };

    /**
     * [บล็อก 3: สลับการ์ดเฉพาะ 15 ใบของหน้านี้ขึ้นมาแสดง]
     */
    CardPaginator.prototype.renderItems = function () {
        const $grid = $(this.options.gridSelector);
        const $allItems = $grid.find(this.options.itemSelector);

        // ซ่อนการ์ดทั้งหมดออกก่อน
        $allItems.hide();

        const total = this.visibleItems.length;
        if (total === 0) return;

        const startIndex = (this.currentPage - 1) * this.options.perPage;
        const endIndex = Math.min(startIndex + this.options.perPage, total);

        // ดึงมาแสดงทีละ 15 ใบอย่างราบรื่น
        for (let i = startIndex; i < endIndex; i++) {
            $(this.visibleItems[i]).show();
        }
    };

    /**
     * [บล็อก 4: เรนเดอร์แถบปุ่มแบ่งหน้า HTML]
     */
    CardPaginator.prototype.renderPagination = function () {
        const $paginationBox = $(this.options.paginationSelector);
        if ($paginationBox.length === 0) return;

        const total = this.visibleItems.length;

        // ถ้าไม่มีข้อมูลที่ตรงเงื่อนไข ล้างแถบแบ่งหน้าออก
        if (total === 0) {
            $paginationBox.empty();
            return;
        }

        const startIndex = (this.currentPage - 1) * this.options.perPage + 1;
        const endIndex = Math.min(this.currentPage * this.options.perPage, total);
        const pageCount = (endIndex - startIndex + 1);

        let infoHtml = this.options.infoText
            .replace('{start}', '<strong>' + startIndex + '</strong>')
            .replace('{end}', '<strong>' + endIndex + '</strong>')
            .replace('{count}', '<strong>' + pageCount + '</strong>')
            .replace('{total}', '<strong>' + total + '</strong>');

        // 1. ปุ่ม "ก่อนหน้า"
        const prevDisabled = (this.currentPage <= 1);
        let navHtml = `
            <div class="card-pagination-nav">
                <button type="button" class="card-page-btn btn-prev ${prevDisabled ? 'disabled' : ''}" 
                        data-page="${this.currentPage - 1}" 
                        ${prevDisabled ? 'disabled' : ''} 
                        aria-label="ก่อนหน้า"
                        title="ย้อนกลับไปหน้าก่อนหน้า">
                    <i class="fas fa-chevron-left" style="font-size: 10.5px;"></i>
                    <span class="d-none d-sm-inline">ก่อนหน้า</span>
                </button>
        `;

        // 2. ปุ่มหมายเลขหน้า (Smart Ellipsis แสดงตัวเลขแบบย่อเมื่อมีหลายหน้า)
        const totalP = this.totalPages;
        const current = this.currentPage;

        function addPageBtn(p) {
            const isActive = (p === current);
            navHtml += `
                <button type="button" class="card-page-btn ${isActive ? 'active' : ''}" 
                        data-page="${p}" 
                        ${isActive ? 'disabled' : ''} 
                        title="หน้าที่ ${p}">
                    ${p}
                </button>
            `;
        }

        function addEllipsis() {
            navHtml += `<span class="card-page-ellipsis">&hellip;</span>`;
        }

        if (totalP <= 7) {
            for (let i = 1; i <= totalP; i++) {
                addPageBtn(i);
            }
        } else {
            addPageBtn(1);

            if (current > 3) {
                addEllipsis();
            }

            const startP = Math.max(2, current - 1);
            const endP = Math.min(totalP - 1, current + 1);

            for (let i = startP; i <= endP; i++) {
                addPageBtn(i);
            }

            if (current < totalP - 2) {
                addEllipsis();
            }

            addPageBtn(totalP);
        }

        // 3. ปุ่ม "ถัดไป"
        const nextDisabled = (this.currentPage >= this.totalPages);
        navHtml += `
                <button type="button" class="card-page-btn btn-next ${nextDisabled ? 'disabled' : ''}" 
                        data-page="${this.currentPage + 1}" 
                        ${nextDisabled ? 'disabled' : ''} 
                        aria-label="ถัดไป"
                        title="ไปยังหน้าถัดไป">
                    <span class="d-none d-sm-inline">ถัดไป</span>
                    <i class="fas fa-chevron-right" style="font-size: 10.5px;"></i>
                </button>
            </div>
        `;

        const self = this;
        $paginationBox.each(function () {
            const isCompact = self.options.compact || $(this).hasClass('compact') || $(this).data('compact') === true;
            if (isCompact) {
                const compactTpl = self.options.compactInfoText || self.options.infoText;
                const formattedCompactInfo = compactTpl
                    .replace('{start}', '<strong>' + startIndex + '</strong>')
                    .replace('{end}', '<strong>' + endIndex + '</strong>')
                    .replace('{count}', '<strong>' + pageCount + '</strong>')
                    .replace('{total}', '<strong>' + total + '</strong>');

                let compactInfo = self.options.showInfo 
                    ? `<span class="card-pagination-info small text-muted me-2" style="font-size: 12.5px;">${formattedCompactInfo}</span>`
                    : '';
                const compactHtml = `
                    <div class="card-pagination-compact">
                        ${compactInfo}
                        ${navHtml}
                    </div>
                `;
                $(this).html(compactHtml);
            } else {
                const fullPaginationHtml = `
                    <div class="card-pagination-wrapper">
                        <div class="card-pagination-info">
                            ${infoHtml}
                        </div>
                        ${navHtml}
                    </div>
                `;
                $(this).html(fullPaginationHtml);
            }
        });
    };

    /**
     * [บล็อก 5: เปลี่ยนไปยังหน้าที่กำหนด]
     */
    CardPaginator.prototype.goToPage = function (pageNumber) {
        if (pageNumber < 1 || pageNumber > this.totalPages) return;
        this.currentPage = pageNumber;
        this.renderItems();
        this.renderPagination();

        if (typeof this.options.onPageChange === 'function') {
            this.options.onPageChange(this.currentPage);
        }

        // เลื่อนจอกลับขึ้นไปที่หัวตารางการ์ดอย่างนุ่มนวล
        if (this.options.scrollToTop) {
            const target = this.options.scrollTarget || this.options.gridSelector;
            const $target = $(target);
            if ($target.length > 0) {
                $('html, body').animate({
                    scrollTop: $target.offset().top - 90
                }, 200);
            }
        }
    };

    /**
     * [บล็อก 6: กำหนดเงื่อนไขตัวกรองใหม่และคำนวณหน้า]
     */
    CardPaginator.prototype.filter = function (filterFn) {
        this.options.filterFn = filterFn;
        this.refresh(true);
    };

    /**
     * Global Module Export (window.CardPaging)
     */
    window.CardPaging = {
        init: function (options) {
            return new CardPaginator(options);
        }
    };

})(window, window.jQuery || window.$);
