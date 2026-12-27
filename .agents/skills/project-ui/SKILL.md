---
name: project-ui
description: Shared UI standards for CS-DocProject (Laravel Blade SSR, Bootstrap 5.3, Sarabun, stat card 2-column badge grid, shared modals/toasts/JS helpers). Check before creating or editing any Blade view or UI CSS/JS.
---

# CS-DocProject UI Standards (`project-ui`)

## Core Stack
- **Rendering:** Laravel 12 + Blade SSR (`resources/views/{admin,teacher,officer,student}/page_*.blade.php`). No Inertia/React/Vue.
- **Styling:** Bootstrap 5.3 + shared CSS in `resources/views/theme/component.blade.php`. Never use Tailwind CSS.
- **Fonts:** `Sarabun` for web UI; `TH Sarabun New` for `.odt`/`.docx` documents.
- **Shared JS (`public/js/`):** `table.js`, `deleteinfotable.js`, `steppage.js`, `custom_select.js`, `cropper.js`, `eyepass.js`, `searchbox.js`, `paging.js`, `log_table.js`.

## Stat Card Badge Grid Standard
Always render status/count badges inside summary stat cards using the global 2-column grid defined in `resources/views/theme/component.blade.php`:
- Container: `.stat-badge-grid` (2 equal columns, `gap: 6px`, top-aligned right below header). Add `.stat-badge-grid-1col` for narrow cards that stack vertically in 1 column.
- Labels wrap cleanly (`white-space: normal; word-break: break-word`) — never clip with `text-overflow: ellipsis` or collide with `.stat-badge-val`.
- Omit top border/spacing when already separated by a sub-header: add `.stat-badge-grid-compact`.
- Each badge uses `.badge.stat-pill-*` with left label and right bold value:
  ```html
  <div class="stat-badge-grid">
      <span class="badge stat-pill-warning">
          <span class="stat-badge-label"><i class="fas fa-clock me-1"></i>ดำเนินการ</span>
          <span class="stat-badge-val">{{ number_format($count) }}</span>
      </span>
      <span class="badge stat-pill-danger stat-badge-span-2">
          <span class="stat-badge-label"><i class="fas fa-times-circle me-1"></i>ยกเลิก</span>
          <span class="stat-badge-val">{{ number_format($cancelCount) }}</span>
      </span>
  </div>
  ```
- Use `.stat-badge-span-2` on the final item when the total count is odd or the label is long (e.g., `ขาดการติดต่อ/พ้นสภาพ`).
- Keep JS updates (e.g., `page_student_table_and_card.js`) preserving `.stat-badge-label` and `.stat-badge-val`.

## Other Shared UI Rules
- **Single-page vs shared:** Keep 1-page CSS/JS/Modal inside that `page_*.blade.php`; promote shared pieces (2+ pages) to `resources/views/theme/` or `public/js/`.
- **Confirmations & Toasts:** Always use `window.showConfirmActionModal(...)` / `#modalDel` (`alertmodal.blade.php`) and `window.showNotify(type, title, message)` (`notify.blade.php`). Never use browser `alert()` / `confirm()`.
- **Tables, Tabs, Dropdowns:** Use `.dataTable` + `table.js`, `.step-tabs`/`.step-btn`/`.step-pane` + `steppage.js`, and `.custom-select-smooth` + `custom_select.js`.
- **Responsive:** Verify layouts across Desktop, iPad/Tablet, and Mobile.
