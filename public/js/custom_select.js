/**
 * Custom Smooth Select (เรียกใช้งานผ่าน class="custom-select-smooth")
 * โค้ดสั้น กระชับ อ่านง่าย และใช้ซ้ำได้กับทุก Select ในระบบ
 * สไตล์คลีน โมเดิร์น ไม่มีแถบแยกย่อย พร้อมเช็คถูกฝั่งขวา
 */
(function (window, $) {
    'use strict';

    // 1. ไอคอนกำกับเฉพาะค่าที่เป็น Role
    const icons = {
        officer: '<i class="fas fa-user-tie text-primary me-2"></i>',
        teacher: '<i class="fas fa-chalkboard-teacher text-success me-2"></i>',
        admin:   '<i class="fas fa-user-shield text-danger me-2"></i>'
    };

    function getOptionIcon($opt) {
        if (!$opt || $opt.length === 0) return '';
        const val = $opt.val();
        return icons[val] || '';
    }

    /**
     * ซิงค์การแสดงผลของ UI กับค่าจริงใน <select>
     * รองรับกรณีมีการเติม option แบบไดนามิกใน Modal หรือสลับตัวเลือก
     */
    function syncCustomSelect(selectEl) {
        const $select = $(selectEl);
        const $wrapper = $select.next('.custom-select-wrapper');
        if ($wrapper.length === 0) return;

        // ตรวจสอบว่าจำนวน option ใน select จริงตรงกับใน menu หรือไม่ ถ้าไม่ตรง ให้สร้าง menu ใหม่
        const $menu = $wrapper.find('.custom-select-menu');
        const $options = $select.find('option');
        const $menuItems = $menu.find('.custom-select-option');

        if ($options.length !== $menuItems.length) {
            $menu.empty();
            $options.each(function () {
                const val = $(this).val();
                const text = $(this).text();
                const icon = icons[val] || '';
                const isActive = $(this).is(':selected') ? 'active' : '';
                const isHidden = $(this).is(':disabled') || $(this).hasClass('d-none') || this.style.display === 'none';
                const displayCls = isHidden ? 'd-none' : 'd-flex';

                const $item = $(`
                    <li class="custom-select-option ${displayCls} align-items-center ${isActive}" data-val="${val}">
                        ${icon}<span>${text}</span>
                    </li>
                `);

                $item.on('click', function (e) {
                    e.stopPropagation();
                    $wrapper.find('.current-text').html(icon + text);
                    $menu.find('.custom-select-option').removeClass('active');
                    $item.addClass('active');

                    $select.val(val).trigger('change');
                    if ($select[0]) {
                        $select[0].dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    $wrapper.removeClass('open');
                });

                $menu.append($item);
            });
        }

        let $selected = $select.find('option:selected');
        // หากตัวเลือกที่ค้างอยู่ถูกปิดใช้งาน (disabled) หรือซ่อน ให้ดีดกลับไปยังตัวเลือกแรกที่ใช้งานได้อัตโนมัติ
        if ($selected.length === 0 || $selected.is(':disabled')) {
            const $firstEnabled = $select.find('option:not(:disabled)').first();
            if ($firstEnabled.length > 0) {
                $select.val($firstEnabled.val());
                $selected = $firstEnabled;
            }
        }
        const text = $selected.length > 0 ? $selected.text() : ($select.find('option').first().text() || '-- เลือก --');
        const icon = getOptionIcon($selected);

        $wrapper.find('.current-text').html(icon + text);
        $wrapper.find('.custom-select-option').removeClass('active');

        // ซิงค์สถานะซ่อน/แสดงจาก <option> จริงไปยัง <li> (สลับ d-none/d-flex เพราะ Bootstrap d-flex มี !important)
        $options.each(function () {
            const optVal = $(this).val();
            const isHidden = $(this).is(':disabled') || $(this).hasClass('d-none') || this.style.display === 'none';
            const $li = $menu.find(`.custom-select-option[data-val="${optVal}"]`);
            if ($li.length > 0) {
                $li.toggleClass('d-none', isHidden).toggleClass('d-flex', !isHidden);
            }
        });

        const currentVal = $select.val();
        const $matched = $wrapper.find(`.custom-select-option[data-val="${currentVal}"]`);
        if ($matched.length > 0) {
            $matched.addClass('active');
        }
    }

    /**
     * เริ่มต้นแปลง <select class="custom-select-smooth"> ในบริบทที่ระบุ
     */
    function initCustomSelectSmooth(context) {
        const $targets = context 
            ? ($(context).hasClass('custom-select-smooth') ? $(context) : $(context).find('.custom-select-smooth'))
            : $('.custom-select-smooth');

        $targets.each(function () {
            const $select = $(this);
            // หากมี wrapper อยู่แล้วให้ข้าม เพื่อไม่ให้สร้างซ้อน
            if ($select.next('.custom-select-wrapper').length > 0) {
                syncCustomSelect($select);
                return;
            }

            $select.addClass('d-none'); // ซ่อน select ดั้งเดิมไว้ส่งฟอร์ม
            const $selected = $select.find('option:selected');
            const initialText = $selected.length > 0 ? $selected.text() : ($select.find('option').first().text() || '-- เลือก --');
            const initialIcon = getOptionIcon($selected);

            // สร้างกล่องแสดงผลภายนอก (Trigger)
            const $trigger = $(`
                <div class="custom-select-trigger d-flex align-items-center justify-content-between" tabindex="0">
                    <span class="current-text">${initialIcon + initialText}</span>
                    <i class="fas fa-chevron-down custom-select-arrow ms-2"></i>
                </div>
            `);

            // สร้างแผงตัวเลือกที่สไลด์ลงมา (Dropdown Menu)
            const $menu = $('<ul class="custom-select-menu list-unstyled m-0 p-1" style="max-height: 280px; overflow-y: auto;"></ul>');

            // วนลูปสร้างตัวเลือกทุก option แบบเรียบง่าย ไม่มีแถบแยก
            $select.find('option').each(function () {
                const val = $(this).val();
                const text = $(this).text();
                const icon = icons[val] || '';
                const isActive = $(this).is(':selected') ? 'active' : '';
                const isHidden = $(this).is(':disabled') || $(this).hasClass('d-none') || this.style.display === 'none';
                const displayCls = isHidden ? 'd-none' : 'd-flex';

                const $item = $(`
                    <li class="custom-select-option ${displayCls} align-items-center ${isActive}" data-val="${val}">
                        ${icon}<span>${text}</span>
                    </li>
                `);

                // เมื่อกดเลือกรายการ
                $item.on('click', function (e) {
                    e.stopPropagation();
                    $trigger.find('.current-text').html(icon + text);
                    $menu.find('.custom-select-option').removeClass('active');
                    $item.addClass('active');

                    $select.val(val).trigger('change'); // ซิงค์ค่าไปยัง select จริง
                    if ($select[0]) {
                        $select[0].dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    $wrapper.removeClass('open');       // ปิดเมนู
                });

                $menu.append($item);
            });

            // ประกอบร่าง HTML และผูก Event คลิกเปิด/ปิด
            const $wrapper = $('<div class="custom-select-wrapper position-relative"></div>');
            $trigger.on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $('.custom-select-wrapper').not($wrapper).removeClass('open');
                $wrapper.toggleClass('open');
            });

            // ป้องกันคลิกภายใน wrapper หลุดออกไป trigger document click ปิดเมนู
            $wrapper.on('click', function (e) {
                e.stopPropagation();
            });

            $wrapper.append($trigger, $menu);
            $select.after($wrapper);
        });
    }

    // ส่งออกเป็น Global ฟังก์ชัน
    window.initCustomSelectSmooth = initCustomSelectSmooth;
    window.syncCustomSelect = syncCustomSelect;

    $(document).ready(function () {
        initCustomSelectSmooth();

        // ปิดเมนูอัตโนมัติเมื่อคลิกนอกพื้นที่ หรือกดปุ่ม Escape
        $(document).on('click', () => $('.custom-select-wrapper').removeClass('open'));
        $(document).on('keydown', (e) => { if (e.key === 'Escape') $('.custom-select-wrapper').removeClass('open'); });

        // ตรวจจับและแปลง Dropdown ในทุก Modal อัตโนมัติเมื่อเปิดขึ้นมา (Auto-init for all Modals)
        $(document).on('shown.bs.modal', function (e) {
            initCustomSelectSmooth(e.target);
        });
    });
})(window, jQuery);
