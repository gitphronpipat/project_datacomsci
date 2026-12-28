/**
 * ==============================================================================
 * สคริปต์กล่องค้นหาตารางและไฮไลต์คำค้นหา (Universal Table Search & Highlighter)
 * ตำแหน่งไฟล์: public/js/searchbox.js
 * ==============================================================================
 * คำอธิบาย:
 * โมดูลค้นหา กรองแถวในตาราง และไฮไลต์คำค้นหาแบบ Real-Time ฉบับปรับปรุงกระชับ (Clean & Fast)
 * ตัดโค้ดขยะและฟังก์ชันที่ไม่ได้ใช้งานออก เพื่อความเร็วสูงสุดและไม่กินหน่วยความจำเครื่อง
 * ==============================================================================
 */

(function (window, $) {
    'use strict';

    if (typeof $ === 'undefined') {
        console.warn('[SearchBox] จำเป็นต้องโหลด jQuery ก่อนใช้งาน searchbox.js');
        return;
    }

    /**
     * ไฮไลต์คำค้นหาเฉพาะข้อความจริง (Text Node) อย่างปลอดภัย ไม่กระทบปุ่มกดหรือแท็ก HTML
     * @param {HTMLElement} element - โหนดแม่ใน DOM (เช่น ตาราง หรือ แถว)
     * @param {string[]} terms - รายการคำค้นหาที่ต้องการไฮไลต์
     */
    function highlightInNode(element, terms, excludeSelector) {
        if (!element || !terms || terms.length === 0) return;

        // Escape อักขระพิเศษสำหรับ RegExp ป้องกันข้อผิดพลาดทางไวยากรณ์
        const escapedTerms = terms.map(function (t) {
            return t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        });
        const regex = new RegExp('(' + escapedTerms.join('|') + ')', 'gi');

        // สำรวจเฉพาะ Text Node โดยข้ามปุ่มกดและคลาสที่ไม่ต้องการค้นหา
        const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (node.parentElement && node.parentElement.closest('button, .btn, script, style, .no-highlight, .no-search')) {
                    return NodeFilter.FILTER_REJECT;
                }
                if (excludeSelector && node.parentElement && node.parentElement.closest(excludeSelector)) {
                    return NodeFilter.FILTER_REJECT;
                }
                return node.nodeValue && node.nodeValue.trim().length > 0
                    ? NodeFilter.FILTER_ACCEPT
                    : NodeFilter.FILTER_REJECT;
            }
        });

        const textNodes = [];
        while (walker.nextNode()) {
            if (regex.test(walker.currentNode.nodeValue)) {
                textNodes.push(walker.currentNode);
            }
            regex.lastIndex = 0;
        }

        textNodes.forEach(function (node) {
            const parent = node.parentNode;
            if (!parent) return;

            const val = node.nodeValue;
            const frag = document.createDocumentFragment();
            let lastIdx = 0;

            val.replace(regex, function (match, p1, offset) {
                if (offset > lastIdx) {
                    frag.appendChild(document.createTextNode(val.substring(lastIdx, offset)));
                }
                const mark = document.createElement('mark');
                mark.className = 'search-highlight';
                mark.style.backgroundColor = '#fff39bff';
                mark.style.color = '#854d0e';
                mark.style.padding = '0.08em 0.25em';
                mark.style.borderRadius = '3px';
                mark.style.fontWeight = '600';
                mark.textContent = match;
                frag.appendChild(mark);
                lastIdx = offset + match.length;
                return match;
            });

            if (lastIdx < val.length) {
                frag.appendChild(document.createTextNode(val.substring(lastIdx)));
            }
            parent.replaceChild(frag, node);
        });
    }

    /**
     * ล้างแท็ก <mark class="search-highlight"> ออกทั้งหมด คืนสภาพข้อความปกติ
     * @param {HTMLElement} element - โหนดแม่ใน DOM
     */
    function removeHighlight(element) {
        if (!element) return;
        const marks = element.querySelectorAll('mark.search-highlight');
        for (let i = 0; i < marks.length; i++) {
            const mark = marks[i];
            const parent = mark.parentNode;
            if (parent) {
                parent.replaceChild(document.createTextNode(mark.textContent), mark);
                parent.normalize(); // รวม Text Node ที่ติดกันกลับเป็นก้อนเดียว
            }
        }
    }

    /**
     * กรองแถวในตารางตามคำค้นหา พร้อมจัดการไฮไลต์คำและแถวแจ้งเตือน
     * @param {string|jQuery} tableSelector - ตัวเลือกตารางเป้าหมาย
     * @param {string} query - คำค้นหา
     * @param {Object} [options] - ตัวเลือกเสริม เช่น highlightToggle, noResultText
     * @returns {number} จำนวนแถวที่ค้นพบ
     */
    function filterTableRows(tableSelector, query, options) {
        options = $.extend({
            noResultText: 'ไม่พบข้อมูลที่ตรงกับคำค้นหา',
            noResultSubText: 'ลองตรวจสอบตัวสะกด หรือกดปุ่มล้างคำค้นหาเพื่อดูข้อมูลทั้งหมด',
            ignoreSelector: '.no-search, .row-empty-placeholder',
            highlightToggle: null
        }, options || {});

        const $table = $(tableSelector);
        if ($table.length === 0) return 0;

        const $tbody = $table.find('tbody');
        if ($tbody.length === 0) return 0;

        // 1. ล้างไฮไลต์เก่าทั้งหมดในตารางออกก่อนเสมอ เพื่อให้คำนวณข้อความได้ถูกต้อง 100%
        removeHighlight($table[0]);

        // 2. ลบแถวแจ้งเตือนผลการค้นหาเดิมออก
        $tbody.find('.row-search-not-found').remove();

        const $rows = $tbody.find('tr').not(options.ignoreSelector).not('.row-search-not-found');
        if ($rows.length === 0) return 0;

        const cleanQuery = (query || '').toLowerCase().trim();
        // แยกคำค้นหาด้วยช่องว่าง เพื่อให้ค้นหาหลายคำพร้อมกันได้ (AND logic เช่น "สมชาย 66")
        const terms = cleanQuery ? cleanQuery.split(/\s+/).filter(Boolean) : [];

        let visibleCount = 0;

        // 3. วนลูปกรองแถวข้อมูล
        $rows.each(function () {
            const $row = $(this);
            const rowText = $row.text().toLowerCase();

            let isMatch = true;
            if (terms.length > 0) {
                for (let i = 0; i < terms.length; i++) {
                    if (rowText.indexOf(terms[i]) === -1) {
                        isMatch = false;
                        break;
                    }
                }
            }

            if (isMatch) {
                $row.show();
                visibleCount++;
            } else {
                $row.hide();
            }
        });

        // 4. จัดการไฮไลต์คำค้นหา (ถ้าผู้ใช้ติ๊ก Checkbox เปิดไว้ หรือส่ง highlight: true มา)
        const isHighlightChecked = options.highlightToggle 
            ? $(options.highlightToggle).is(':checked') 
            : (options.highlight === true);
        if (isHighlightChecked && terms.length > 0) {
            $rows.each(function () {
                if ($(this).is(':visible')) {
                    highlightInNode(this, terms);
                }
            });
        }

        // 5. แสดงข้อความแจ้งเตือนเมื่อค้นหาแล้วไม่พบข้อมูล (สไตล์ DataTables zeroRecords)
        if (visibleCount === 0 && cleanQuery !== '') {
            const colCount = $table.find('thead th').length || $table.find('tr:first td').length || 8;
            const safeQueryHtml = $('<div>').text(cleanQuery).html();
            const notFoundRow = '' +
                '<tr class="row-search-not-found">' +
                    '<td colspan="' + colCount + '" class="text-center py-5 text-muted">' +
                        '<div class="mb-2"><i class="fas fa-search fa-2x text-secondary opacity-50"></i></div>' +
                        '<div class="fw-semibold text-dark fs-6">' + options.noResultText + ' "' + safeQueryHtml + '"</div>' +
                        '<div class="small text-muted mt-1">' + options.noResultSubText + '</div>' +
                    '</td>' +
                '</tr>';
            $tbody.append(notFoundRow);
        }

        return visibleCount;
    }

    /**
     * กรองกล่องการ์ดหรืออิลิเมนต์ทั่วไป (Cards / Grid Items) ตามคำค้นหา พร้อมจัดการไฮไลต์
     * @param {string|jQuery} containerSelector - โหนดแม่ (เช่น #projectsGrid)
     * @param {string} itemSelector - โหนดการ์ดลูก (เช่น .project-card-item)
     * @param {string} query - คำค้นหา
     * @param {Object} [options] - ตัวเลือกเสริม
     * @returns {number} จำนวนการ์ดที่ค้นพบ
     */
    function filterCardItems(containerSelector, itemSelector, query, options) {
        options = $.extend({
            noResultText: 'ไม่พบข้อมูลที่ตรงกับคำค้นหา',
            noResultSubText: 'ลองตรวจสอบตัวสะกด หรือกดปุ่มล้างคำค้นหาเพื่อดูข้อมูลทั้งหมด',
            highlightToggle: null,
            extraFilter: null,
            excludeSearchSelector: '',
            notFoundId: 'searchNotFoundCardBox'
        }, options || {});

        const $container = $(containerSelector);
        if ($container.length === 0) return 0;

        // 1. ล้างไฮไลต์เดิมในคอนเทนเนอร์ออกทั้งหมด
        removeHighlight($container[0]);

        // 2. ลบกล่องแจ้งเตือนไม่พบข้อมูลเดิมออกก่อน
        $container.find('#' + options.notFoundId).remove();

        const $items = $container.find(itemSelector);
        if ($items.length === 0) return 0;

        const cleanQuery = (query || '').toLowerCase().trim();
        const terms = cleanQuery ? cleanQuery.split(/\s+/).filter(Boolean) : [];

        let visibleCount = 0;

        // 3. วนลูปกรองการ์ด
        $items.each(function () {
            const item = this;
            const $item = $(this);
            let itemText = '';
            if (options.excludeSearchSelector) {
                const $clone = $item.clone();
                $clone.find(options.excludeSearchSelector).remove();
                itemText = $clone.text().toLowerCase();
            } else {
                itemText = $item.text().toLowerCase();
            }

            // เงื่อนไขตัวกรองเสริมภายนอก (เช่น บทบาทอาจารย์)
            let matchesExtra = true;
            if (typeof options.extraFilter === 'function') {
                matchesExtra = options.extraFilter(item);
            }

            // เงื่อนไขคำค้นหา
            let matchesQuery = true;
            if (terms.length > 0) {
                for (let i = 0; i < terms.length; i++) {
                    if (itemText.indexOf(terms[i]) === -1) {
                        matchesQuery = false;
                        break;
                    }
                }
            }

            if (matchesExtra && matchesQuery) {
                $item.show();
                visibleCount++;
            } else {
                $item.hide();
            }
        });

        // 4. ไฮไลต์คำค้นหาในการ์ดที่แสดงผล
        const isHighlightChecked = options.highlightToggle
            ? $(options.highlightToggle).is(':checked')
            : (options.highlight === true);

        if (isHighlightChecked && terms.length > 0) {
            $items.each(function () {
                if ($(this).is(':visible')) {
                    highlightInNode(this, terms, options.excludeSearchSelector);
                }
            });
        }

        // 5. แสดงกล่องแจ้งเตือนเมื่อไม่พบข้อมูล
        if (visibleCount === 0 && (cleanQuery !== '' || typeof options.extraFilter === 'function')) {
            const safeQueryHtml = $('<div>').text(cleanQuery).html();
            const notFoundCard = '' +
                '<div id="' + options.notFoundId + '" class="col-12 text-center py-5">' +
                    '<div class="text-muted mb-2"><i class="fas fa-search fa-2x opacity-50"></i></div>' +
                    '<div class="fw-semibold text-dark fs-6">' + options.noResultText + (cleanQuery ? ' "' + safeQueryHtml + '"' : '') + '</div>' +
                    '<div class="small text-muted mt-1">' + options.noResultSubText + '</div>' +
                '</div>';
            $container.append(notFoundCard);
        }

        return visibleCount;
    }

    /**
     * ติดตั้ง CSS กล่องค้นหาแบบรวมชิ้นเดียว (Unified Search Box Style) อัตโนมัติในส่วนหัวของเอกสาร
     */
    function ensureUnifiedSearchStyles() {
        if (document.getElementById('searchbox-unified-styles')) return;
        const style = document.createElement('style');
        style.id = 'searchbox-unified-styles';
        style.textContent = `
            .unified-search-box {
                width: 300px;
                max-width: 100%;
                height: 38px;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }
            .unified-search-box:focus-within {
                border-color: #3b82f6 !important;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
            }
            @media (max-width: 767.98px) {
                .unified-search-box {
                    width: 100% !important;
                    min-height: 42px;
                    height: auto !important;
                }
                .unified-search-box input {
                    font-size: 16px !important;
                }
            }
        `;
        document.head.appendChild(style);
    }

    /**
     * ปรับโครงสร้างกล่องค้นหาและตัวเลือกไฮไลต์ให้รวมเป็นก้อนเดียวกันอัตโนมัติ (Auto-Unify Capsule)
     * @param {jQuery} $input - ช่องพิมพ์คำค้นหา
     * @param {jQuery} $clearBtn - ปุ่มกากบาทล้างคำ
     * @param {jQuery} $highlight - ช่องเช็กบ็อกซ์ไฮไลต์
     */
    function autoUnifySearchBox($input, $clearBtn, $highlight) {
        if (!$input || $input.length === 0) return;
        ensureUnifiedSearchStyles();

        // หากอยู่ในกล่อง .unified-search-box อยู่แล้ว ไม่ต้องทำซ้ำ
        if ($input.closest('.unified-search-box').length > 0) return;

        const $inputContainer = $input.parent();
        const $highlightLabel = $highlight ? $highlight.closest('label') : null;

        if ($highlightLabel && $highlightLabel.length > 0 && $inputContainer.length > 0) {
            const $unified = $('<div class="unified-search-box d-flex align-items-center bg-white border rounded-3 shadow-sm" style="border-color: #cbd5e1 !important;"></div>');

            $inputContainer.addClass('flex-grow-1 h-100 d-flex align-items-center position-relative').css({ 'width': '', 'min-width': '0' });
            $input.removeClass('rounded-3 shadow-none bg-white').addClass('border-0 shadow-none bg-transparent ps-4 pe-4 h-100').css({
                'height': '',
                'border-color': '',
                'font-size': '13.5px',
                'padding-left': '28px',
                'padding-right': '30px'
            });
            $inputContainer.find('i.fa-search').css('left', '10px');

            const $divider = $('<div style="width: 1px; height: 18px; background-color: #cbd5e1; flex-shrink: 0;"></div>');

            $highlightLabel.removeClass('border px-3 rounded-3 shadow-sm').addClass('d-flex align-items-center user-select-none mb-0 bg-light bg-opacity-50 text-nowrap h-100').css({
                'cursor': 'pointer',
                'padding-left': '8px',
                'padding-right': '8px',
                'gap': '6px',
                'border-color': '',
                'border-top-right-radius': '0.5rem',
                'border-bottom-right-radius': '0.5rem'
            });
            $highlightLabel.find('span').css('font-size', '11.5px');
            $highlightLabel.find('input[type="checkbox"]').css({
                'width': '1.05em',
                'height': '1.05em'
            });

            $inputContainer.before($unified);
            $unified.append($inputContainer).append($divider).append($highlightLabel);
        }
    }

    /**
     * ผูกกล่องค้นหากับ Input, ปุ่มล้าง และ Checkbox ไฮไลต์อัตโนมัติ (Zero-Boilerplate Binder)
     * @param {Object} config - { input, clearBtn, highlight, onSearch, autoUnify }
     * @returns {Object} { trigger: function } สำหรับสั่งให้ค้นหาซ้ำแบบ Manual
     */
    function bindSearch(config) {
        config = config || {};
        const $input = $(config.input);
        const $clearBtn = config.clearBtn ? $(config.clearBtn) : null;
        const $highlight = config.highlight ? $(config.highlight) : null;

        // รวมกรอบช่องค้นหากับไฮไลต์เป็นชิ้นเดียว (Unified Capsule) อัตโนมัติทุกหน้าที่เรียกใช้
        if (config.autoUnify !== false) {
            autoUnifySearchBox($input, $clearBtn, $highlight);
        }

        function run() {
            const query = $input.val() || '';
            if ($clearBtn && $clearBtn.length > 0) {
                if (query.trim().length > 0) {
                    $clearBtn.removeClass('d-none');
                } else {
                    $clearBtn.addClass('d-none');
                }
            }
            if (typeof config.onSearch === 'function') {
                config.onSearch(query);
            }
        }

        if ($input.length > 0) {
            $input.on('input', run);
        }
        if ($highlight && $highlight.length > 0) {
            $highlight.on('change', run);
        }
        if ($clearBtn && $clearBtn.length > 0) {
            $clearBtn.on('click', function () {
                $input.val('');
                run();
                $input.focus();
            });
        }

        return {
            trigger: run
        };
    }

    // ส่งออกเป็น Global Object (window.SearchBox)
    window.SearchBox = {
        filterTable: filterTableRows,
        filterCards: filterCardItems,
        bind: bindSearch,
        highlight: highlightInNode,
        removeHighlight: removeHighlight
    };

})(window, window.jQuery);
