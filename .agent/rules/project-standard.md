# Project Standard Rule (Auto-Loaded)

Before adding or editing any page, menu, CSS, font, dropdown, modal, table, tab, toast, notification, email, log, controller, or route in this repository:

1. **ALWAYS read `AGENTS.md` at the repository root first.**
2. Strictly reuse the existing shared components (`resources/views/theme/*` and `public/js/*`) instead of creating duplicate CSS, modals, toasts, or scripts.
3. Follow the **1-page vs multi-page rule** in `AGENTS.md`: single-page items stay inside that page's Blade file; multi-page items must be placed in `resources/views/theme/` after informing the user.
4. Keep UI consistent across **Desktop, iPad, and Mobile**, and preserve Thai block comments (`ก่อนหน้า / ทำงาน / ถัดไป`) on new functions.
