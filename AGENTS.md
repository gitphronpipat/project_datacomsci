# AGENTS.md — มาตรฐานกลางและสกิลควบคุมทั้งระบบ (CS-DocProject)

> **สำคัญสำหรับ AI Agent ทุกตัว (Antigravity, Claude Code, Codex, Cursor, Windsurf, Copilot ฯลฯ):**
> ก่อนสร้าง แก้ไข หรือเพิ่ม **หน้าเว็บ, เมนู, ปุ่ม, ฟอนต์, Dropdown, ตาราง, แท็บ, Modal, Toast, แจ้งเตือน, อีเมล, Log, Controller หรือ Route** ใดๆ ในโปรเจกต์นี้ **ต้องอ่านและปฏิบัติตามไฟล์นี้อย่างเคร่งครัดทุกข้อ** เพื่อไม่ให้เกิดโค้ดซ้ำซ้อนหรือหน้าตาเพี้ยนจากระบบหลัก

---

## 1. ภาพรวมเทคโนโลยีหลักของระบบ (Tech Stack)

| ส่วนประกอบ | เทคโนโลยีที่ใช้จริงในระบบ | ข้อห้าม |
| :--- | :--- | :--- |
| **Backend & Rendering** | **Laravel 12 + Blade SSR (`.blade.php`)** | **ห้าม** ใช้ Inertia.js, React, Vue หรือแยก SPA |
| **CSS Framework & UI** | **Bootstrap 5.3 + CSS กลางใน `resources/views/theme/component.blade.php`** | **ห้าม** ใช้ Tailwind CSS ในหน้าเว็บ (แม้จะมีชื่อใน `package.json` ก็ตาม) |
| **ฟอนต์หลัก** | • หน้าเว็บ: **`Sarabun`** (โหลดใน `component.blade.php`)<br>• เอกสาร `.odt`/`.docx`: **`TH Sarabun New`** | ห้ามเปลี่ยนฟอนต์หลักของหน้าเว็บเป็นฟอนต์อื่น |
| **JavaScript Libraries** | jQuery 3.7, Bootstrap 5 Bundle, DataTables 1.13, Cropper.js 1.6, iziToast | ห้ามลง JS Library ใหม่ที่ทำงานซ้ำกับของเดิม |
| **Database** | PostgreSQL 16 (`pc_csmjudb`) | — |
| **Document Editor** | Collabora Online (CODE) ผ่าน Docker (`http://127.0.0.1:9980`) | ใช้ **`.odt`** เป็นฟอร์แมตหลัก และรองรับ **`.docx`** เป็น Fallback |

---

## 2. โครงสร้างโฟลเดอร์และกฎการตั้งชื่อ (Architecture & Naming)

### 2.1 Controllers (`app/Http/Controllers/`)
* **ส่วนกลาง:** `Authcontroller.php`, `Homecontroller.php`, `Boxnotificationcontroller.php`
* **แยกตาม Role:**
  * `app/Http/Controllers/admin/` (`Dashboardcontroller`, `Studentandprojectcontroller`, `Teacherandofficercontroller`, `Info_projectcontroller`, `Info_default_template_wordcontroller`, `Default_template_wordcontroller`, `Collaboracontroller`, `Logcontroller`, `StorageCleanupController`)
  * `app/Http/Controllers/teacher/` (`Dashboardcontroller`, `Collaboracontroller`)
  * `app/Http/Controllers/officer/` (`Dashboardcontroller`, `Collaboracontroller`)
  * `app/Http/Controllers/student/` (`Dashboardcontroller`, `Collaboracontroller`)

### 2.2 Views (`resources/views/`)
* **ส่วนกลาง (`resources/views/theme/`):**
  * `component.blade.php` — โหลด CSS/JS กลางทั้งหมด + สไตล์ปุ่ม/การ์ด/แท็บ/ฟอนต์
  * `navbar.blade.php` — แถบนำทางด้านบน + ปุ่มแจ้งเตือน + โปรไฟล์ + สลับโหมดสวมสิทธิ์
  * `notify.blade.php` — กล่องแจ้งเตือนมุมจอ (iziToast)
  * `alertmodal.blade.php` — Modal ยืนยัน/แจ้งเตือนตรงกลาง (`#modalLogout`, `#modalDel`, `#modalConfirmAction`, `#modalConfirmSaveData`)
  * `modalmixtool.blade.php` — Modal เครื่องมือและฟอร์มที่ใช้หลายหน้า (`#modalCropImage`, `#modalViewImage`, `#modalEditProfile`, `#modalEditProject`, `#modalEditStudent`)
  * `boxnotify.blade.php` — เทมเพลตข้อความแจ้งเตือนกระดิ่ง
  * `massage_send_mail.blade.php` — เทมเพลตอีเมล HTML
* **แยกตาม Role (`resources/views/{admin,teacher,officer,student}/`):**
  * Layout หลัก: `{role}/index.blade.php` (ทุกหน้าต้องเรนเดอร์ผ่าน Layout นี้ ไม่สร้าง HTML `<head>/<body>` ใหม่เอง)
  * เมนู Sidebar: `{role}/theme/menu.blade.php`
  * หน้าย่อยทั้งหมดต้องขึ้นต้นด้วย `page_*.blade.php`

### 2.3 JavaScript (`public/js/`)
* **สคริปต์กลาง (`public/js/`):** `table.js`, `deleteinfotable.js`, `cropper.js`, `custom_select.js`, `eyepass.js`, `steppage.js`, `paging.js`, `searchbox.js`, `log_table.js`, `backtoedit_and_commentdoc.js`, `turtle_stepper.js`
* **สคริปต์เฉพาะแอดมิน (`public/js/admin/`):** `modal_edit_studentandproject.js`, `page_preview_info_add_studentandproject.js`, `page_student_table_and_card.js`, `student_verify_add.js`

### 2.4 การตั้งชื่อไฟล์รูปโปรไฟล์และเอกสาร
* **รูปโปรไฟล์นักศึกษา:** `{student_id}_{Y}_{m}_{d}.{ext}` (ใน `public/profile_image/student/{year}/`)
* **รูปโปรไฟล์บุคลากร/แอดมิน:** `{id}_{Y}_{m}_{d}.{ext}` (ใน `public/profile_image/teacherandofficer/` หรือโฟลเดอร์ role)
* **เอกสารโครงงาน:** ไฟล์หลักใน `public/document/student/{type}/{year}/{groupFolder}/` และ Snapshot ใน `versions/`

---

## 3. กฎเหล็ก "1 หน้า vs หลายหน้า" (Single-Page vs Shared Rule)

1. **เช็กของเดิมก่อนสร้างเสมอ:** ก่อนเขียน CSS, ปุ่ม, Dropdown, Modal, Toast หรือ JS ใหม่ ต้องตรวจสอบใน `resources/views/theme/` และ `public/js/` ก่อนทุกครั้ง
2. **ถ้าใช้แค่ 1 หน้า:** ให้เขียน Modal / CSS / JS เฉพาะหน้านั้นไว้ภายในไฟล์ `page_*.blade.php` ของหน้านั้นเลย **ห้ามนำไปยัดในไฟล์กลาง (`modalmixtool`, `alertmodal`, `component`)**
3. **ถ้าใช้ 2 หน้าขึ้นไป (หรือรู้ว่าจะต้องใช้ร่วมกันหลายหน้า):**
   * ต้องแจ้งผู้ใช้ก่อนว่า *"ส่วนนี้ใช้หลายหน้า จะแยกไปไว้ในไฟล์กลาง..."*
   * แล้วค่อยย้ายเข้าไฟล์กลางตามหมวดหมู่:
     * **CSS / ปุ่ม / การ์ด / Layout กลาง** → `resources/views/theme/component.blade.php`
     * **กล่องยืนยัน / ลบ / แจ้งเตือนตรงกลาง** → `resources/views/theme/alertmodal.blade.php`
     * **Modal เครื่องมือ / ฟอร์มที่ใช้หลายหน้า** → `resources/views/theme/modalmixtool.blade.php` (หรือแยกไฟล์ย่อยใน `resources/views/theme/modals/`)
     * **สคริปต์ JS ที่ใช้หลายหน้า** → `public/js/`

---

## 4. คู่มือบังคับเมื่อเพิ่มส่วนประกอบใหม่ (Mandatory Checklist)

| สิ่งที่จะเพิ่ม/แก้ไข | ต้องทำอะไรบ้าง (ห้ามข้าม!) |
| :--- | :--- |
| **เพิ่มเมนูใหม่** | 1. เพิ่มรายการเมนูใน `resources/views/{role}/theme/menu.blade.php` ใช้ไอคอน + โครงสร้างคลาสเดิม<br>2. ส่งค่า `'active_menu' => '...'` จาก Controller ให้ตรงกัน<br>3. เพิ่ม Route ใน `routes/web.php` ภายใต้ Middleware ของ Role นั้น |
| **เพิ่มหน้าเว็บใหม่** | 1. ตั้งชื่อไฟล์ `resources/views/{role}/page_<name>.blade.php`<br>2. เรียกผ่าน `return view('{role}/index', ['title' => ..., 'content' => '{role}/page_<name>', 'active_menu' => '...']);`<br>3. ใช้ `.page-card` จาก `component.blade.php` และ **ต้องตรวจสอบ Responsive ทั้ง Desktop, iPad และ Mobile** |
| **เพิ่มการ์ดสรุปสถิติ (Stat Cards)** | ใช้ `.stat-badge-grid` + `.stat-badge-label` + `.stat-badge-val` (และ `.stat-badge-span-2` สำหรับป้ายสุดท้ายที่จำนวนเป็นเลขคี่หรือข้อความยาว) จาก `resources/views/theme/component.blade.php` — ชิดบน 2 คอลัมน์เท่ากัน ชื่อซ้าย-เลขขวา (ใช้ `.stat-badge-grid-compact` เมื่อไม่มีเส้นคั่นบน) **ห้าม** ใช้ `.stat-footer-bar` แบบ flex-wrap เปล่าๆ กับการ์ดป้ายสถานะใหม่ |
| **เพิ่มตารางข้อมูล** | 1. ใช้คลาส `.dataTable` ร่วมกับ `public/js/table.js`<br>2. กรณีเลือกแถวเพื่อลบ/จัดการ ใช้ `window.setupSingleRowToolbar` และ `public/js/deleteinfotable.js` (ปุ่มลบ/จัดการให้ตรงทรงมาตรฐานระบบ) |
| **เพิ่มแท็บ / Step** | ใช้ `.step-tabs` + `.step-btn` + `.step-pane` ที่มี `data-step="1"`, `data-step="2"` ร่วมกับ `public/js/steppage.js` (ห้ามเขียนโค้ดสลับแท็บเองใหม่) |
| **เพิ่ม Dropdown** | ใช้คลาส `.custom-select-smooth` ร่วมกับ `public/js/custom_select.js` (แทน `<select>` ดิบๆ ในฟอร์มมาตรฐาน) |
| **เพิ่มกล่องถามยืนยัน / ลบ** | เรียก **`window.showConfirmActionModal({ ... })`** หรือ `#modalDel` ใน `alertmodal.blade.php` — **ห้ามใช้ `alert()` / `confirm()` ของเบราว์เซอร์เด็ดขาด** |
| **เพิ่มแจ้งเตือนมุมจอ (Toast)** | เรียก **`window.showNotify(type, title, message)`** ใน `notify.blade.php` — **ห้ามสร้าง Bootstrap Toast หรือ Toast Library ใหม่** |
| **เพิ่มแจ้งเตือนกระดิ่ง / อีเมล** | เพิ่ม Template ใหม่เข้า `resources/views/theme/boxnotify.blade.php` และ `resources/views/theme/massage_send_mail.blade.php` |
| **เพิ่ม Action สำคัญฝั่ง Backend** | เรียก `SystemLogmodel::record($action, $detail)` และเพิ่ม Label/Badge ภาษาไทยใน `app/Http/Controllers/admin/Logcontroller.php` |
| **แก้ไขระบบเอกสาร Collabora** | ยึด `.odt` เป็นหลัก (`Pictures/`), ระบบย่อภาพ Full HD (`1920px`) ทำงานอัตโนมัติใน `student/Collaboracontroller::putFile()` (ห้ามนำการเตือน/บล็อก 5MB กลับมา) |

---

## 5. ทะเบียน Component และสคริปต์กลางทั้งหมด (Registry)

### 5.1 Modal ส่วนกลาง (`resources/views/theme/`)
| ไฟล์ | ID ของ Modal | หน้าที่ | ใช้ที่ไหนบ้าง |
| :--- | :--- | :--- | :--- |
| `alertmodal.blade.php` | `#modalLogout` | ยืนยันออกจากระบบ | ทุกหน้า (Navbar) |
| `alertmodal.blade.php` | `#modalDel` | ยืนยันการลบข้อมูล | หลายหน้า (เชื่อมกับ `deleteinfotable.js`) |
| `alertmodal.blade.php` | `#modalConfirmAction` | ยืนยันการทำงานทั่วไป (`showConfirmActionModal`) | หลายหน้า (Admin/Teacher/Officer/Student) |
| `alertmodal.blade.php` | `#modalConfirmSaveData` | ยืนยันบันทึกนำเข้าข้อมูล | *รอตรวจสอบ: ใช้เฉพาะหน้าพรีวิว CSV/Excel* |
| `modalmixtool.blade.php` | `#modalCropImage` | ครอบรูปโปรไฟล์ (Cropper.js) | หลายหน้า (เชื่อมกับ `cropper.js`) |
| `modalmixtool.blade.php` | `#modalViewImage` | ดูรูปภาพขยายใหญ่ | หลายหน้า (เชื่อมกับ `cropper.js`) |
| `modalmixtool.blade.php` | `#modalEditProfile` | แก้ไขข้อมูลส่วนตัวและรหัสผ่าน | ทุก Role (Navbar) |
| `modalmixtool.blade.php` | `#modalEditProject` | แก้ไขข้อมูลโครงงาน | *รอตรวจสอบ: ใช้เฉพาะหน้าแอดมิน* |
| `modalmixtool.blade.php` | `#modalEditStudent` | แก้ไขข้อมูลนักศึกษา | *รอตรวจสอบ: ใช้เฉพาะหน้าแอดมิน* |

### 5.2 สคริปต์กลาง (`public/js/`)
| ไฟล์ JS | หน้าที่หลัก |
| :--- | :--- |
| `table.js` | ตั้งค่า DataTables ภาษาไทย + `window.setupSingleRowToolbar` |
| `deleteinfotable.js` | ผูก `#modalDel` กับปุ่มลบในตาราง |
| `steppage.js` | สลับแท็บ `.step-tabs` / `.step-pane` (`data-step`) |
| `custom_select.js` | แปลง Dropdown `.custom-select-smooth` (`window.initCustomSelectSmooth`) |
| `cropper.js` | จัดการ `#modalCropImage` และ `#modalViewImage` |
| `eyepass.js` | สลับแสดง/ซ่อนรหัสผ่าน |
| `searchbox.js` / `paging.js` | ค้นหาและแบ่งหน้าการ์ด |
| `log_table.js` | ตารางและตัวกรองหน้า System Log |

---

## 6. จุดที่ตรวจพบว่ายังไม่ตรงมาตรฐานในระบบปัจจุบัน (รอการตัดสินใจ)

1. **Modal ที่เขียนซ้ำหลายหน้า (กลุ่มที่ 2):** `#modalTeacherApprovals` (ซ้ำใน Admin & Teacher), `#modalConfirmRevokeApproval` (ซ้ำใน Admin & Officer), `#modalSelectThisVersion` / `#modalSelectVersion` (ซ้ำใน Template Editor & Info)
2. **Modal ในไฟล์กลางที่ใช้จริงแค่หน้าเดียว:** `#modalEditProject`, `#modalEditStudent` (ใน `modalmixtool.blade.php`) และ `#modalConfirmSaveData` (ใน `alertmodal.blade.php`)
3. **Modal คู่มือ Collabora (`#modalCollaboraGuide`):** ตอนนี้มีเฉพาะหน้านักศึกษา ยังไม่ได้แชร์ให้ฝั่งอาจารย์/เจ้าหน้าที่/แอดมิน
4. **การแจ้งเตือน Error บางจุด:** เช่น `page_collabora_template.blade.php` ยังใช้ `alert()` ของเบราว์เซอร์แทน `window.showNotify()`
5. **ไฟล์แม่แบบ `.odt`:** ปัจจุบันโค้ดบางจุดยังผูกชื่อไฟล์ตายตัวว่า `testtemplate.odt` (แทนที่จะสแกนไฟล์ `.odt` หลักใน `public/document/template/` อัตโนมัติ)
