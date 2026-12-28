<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งรหัสผ่านใหม่ — CS-DocProject</title>
    <meta name="description" content="ตั้งรหัสผ่านใหม่สำหรับระบบฐานข้อมูลโครงงานและจัดทำรูปเล่ม CS-DocProject มหาวิทยาลัยแม่โจ้">

    {{-- นำเข้าไลบรารีกลางโหมดเบาสำหรับหน้า Auth --}}
    @include('theme.component', ['minimal' => true, 'needBootstrapIcons' => true])

    <style>
        :root {
            --navy-dark:  #07192C;
            --navy-main:  #0A2540;
            --navy-light: #163E66;
            --accent:     #2563EB;
            --paper-bg:   #F8FAFC;
            --border-clr: #E2E8F0;
            --text-main:  #1E293B;
            --text-muted: #64748B;
        }

        * {
            font-family: 'Sarabun', sans-serif;
            box-sizing: border-box;
        }

        body {
            background-color: var(--paper-bg);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            margin: 0;
        }

        /* ── การ์ดตั้งรหัสผ่านใหม่แบบแบ่ง 2 ฝั่ง (Responsive Split Card) ── */
        .reset-card {
            width: 100%;
            max-width: 860px;
            min-height: 520px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--border-clr);
            overflow: hidden;
            box-shadow: 0 10px 40px -10px rgba(10, 37, 64, 0.12);
            display: flex;
        }

        /* ── ฝั่งซ้าย: โทนสี Navy หรูหรา สอดคล้องกับหน้า Login ── */
        .panel-visual {
            flex: 1;
            background: linear-gradient(145deg, var(--navy-dark) 0%, var(--navy-main) 60%, var(--navy-light) 100%);
            color: #ffffff;
            padding: 3.5rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .panel-visual::before {
            content: '';
            position: absolute;
            width: 240px;
            height: 240px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.25) 0%, transparent 70%);
            top: -40px;
            right: -40px;
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .brand-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #ffffff;
        }

        .brand-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .brand-sub {
            font-size: 0.75rem;
            color: #94A3B8;
            margin: 0;
        }

        .visual-content h1 {
            font-size: 1.6rem;
            font-weight: 600;
            line-height: 1.35;
            margin: 0 0 1rem 0;
            letter-spacing: -0.02em;
        }

        .visual-content p {
            color: #cbd5e1;
            font-size: 0.92rem;
            line-height: 1.6;
            margin: 0;
            font-weight: 300;
        }

        .visual-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.85rem;
            background: rgba(37, 99, 235, 0.25);
            border: 1px solid rgba(147, 197, 253, 0.3);
            border-radius: 50px;
            font-size: 0.78rem;
            color: #93c5fd;
            margin-bottom: 1.25rem;
        }

        .panel-footer {
            font-size: 0.75rem;
            color: #64748B;
        }

        /* ── ฝั่งขวา: ฟอร์มตั้งรหัสผ่านใหม่ ── */
        .panel-form {
            flex: 1.15;
            padding: 3rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }

        .form-header {
            margin-bottom: 1.75rem;
        }

        .form-title {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--navy-main);
            margin: 0 0 0.35rem 0;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-subtitle {
            font-size: 0.88rem;
            color: var(--text-muted);
            margin: 0;
        }

        /* กล่องข้อมูลผู้ใช้ที่กำลังตั้งรหัส */
        .user-identity-box {
            background: #f1f5f9;
            border-left: 4px solid var(--accent);
            padding: 0.65rem 0.9rem;
            border-radius: 6px;
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            color: #334155;
        }

        .user-identity-box strong {
            color: var(--navy-main);
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.4rem;
            display: block;
        }

        .input-wrap {
            position: relative;
            margin-bottom: 1.15rem;
        }

        .input-wrap .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 1rem;
            pointer-events: none;
        }

        .form-control-custom {
            width: 100%;
            border-radius: 10px;
            padding: 0.72rem 1rem 0.72rem 2.65rem;
            border: 1.5px solid var(--border-clr);
            font-size: 0.92rem;
            color: var(--text-main);
            transition: all 0.2s ease;
            background: #ffffff;
        }

        .form-control-custom.has-toggle {
            padding-right: 2.75rem;
        }

        .form-control-custom:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
            outline: none;
        }

        .btn-toggle-pw {
            position: absolute;
            right: 0.35rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94A3B8;
            cursor: pointer;
            padding: 0.25rem;
            min-width: 40px;
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            line-height: 1;
            transition: color 0.2s;
        }

        .btn-toggle-pw:hover {
            color: #475569;
        }

        .pw-helper-text {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-top: -0.65rem;
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.35rem;
        }

        .match-status {
            font-size: 0.8rem;
            font-weight: 500;
            margin-top: -0.65rem;
            margin-bottom: 1rem;
            display: none;
        }

        .match-status.match {
            display: block;
            color: #16a34a;
        }

        .match-status.not-match {
            display: block;
            color: #dc2626;
        }

        .btn-submit-reset {
            width: 100%;
            padding: 0.8rem;
            background: linear-gradient(135deg, #1E40AF 0%, #2563EB 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.98rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 0.35rem;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-submit-reset:hover {
            background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 100%);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
            transform: translateY(-1px);
        }

        .btn-submit-reset:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .back-to-login {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.88rem;
        }

        .back-to-login a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: color 0.2s;
        }

        .back-to-login a:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        /* ── รองรับหน้าจอ Mobile และ iPad/Tablet (Rule 6) ── */
        @media (max-width: 860px) {
            body {
                padding: 1rem;
            }

            .reset-card {
                flex-direction: column;
                max-width: 480px;
                min-height: auto;
            }

            .panel-visual {
                padding: 2.25rem 1.75rem;
            }

            .panel-visual::before {
                display: none;
            }

            .visual-content {
                margin: 1.25rem 0;
            }

            .visual-content h1 {
                font-size: 1.35rem;
            }

            .panel-form {
                padding: 2rem 1.75rem;
            }

            .form-control-custom {
                font-size: 16px;
            }
        }

        @media (max-width: 575.98px) {
            .panel-visual {
                padding: 1.5rem 1.25rem;
            }

            .panel-form {
                padding: 1.75rem 1.25rem;
            }
        }
    </style>
</head>

<body>

    <main class="reset-card">

        <!-- ── Left Visual Panel: ฝั่งซ้ายแสดงข้อมูลความปลอดภัย ── -->
        <div class="panel-visual">

            <!-- Brand Header -->
            <div class="brand-header">
                <div class="brand-icon-box">
                    <i class="bi bi-key-fill"></i>
                </div>
                <div>
                    <h2 class="brand-name">CS-DocProject</h2>
                    <p class="brand-sub">Maejo University</p>
                </div>
            </div>

            <!-- Main Visual Message -->
            <div class="visual-content">
                <div class="visual-badge">
                    <i class="fas fa-shield-alt"></i> การตั้งรหัสผ่านใหม่
                </div>
                <h1>กำหนดรหัสผ่านใหม่<br>เพื่อความปลอดภัย</h1>
                <p>กรุณาระบุรหัสผ่านใหม่ที่คาดเดาได้ยาก และไม่ควรใช้รหัสผ่านซ้ำกับบริการอื่นเพื่อความปลอดภัยของข้อมูลโครงงาน</p>
            </div>

            <!-- Panel Footer -->
            <div class="panel-footer">
                &copy; {{ date('Y') + 543 }} สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้
            </div>

        </div>

        <!-- ── Right Form Panel: ฟอร์มตั้งรหัสผ่านใหม่ ── -->
        <div class="panel-form">

            <div class="form-header">
                <h3 class="form-title">
                    <i class="bi bi-shield-lock text-primary"></i> ตั้งรหัสผ่านใหม่
                </h3>
                <p class="form-subtitle">กรอกรหัสผ่านใหม่และยืนยันรหัสผ่านอีกครั้ง</p>
            </div>

            <!-- บล็อกแสดงข้อมูลบัญชีผู้ใช้ที่ยืนยันตัวตนผ่าน Token -->
            <div class="user-identity-box">
                <div><i class="fas fa-user-circle text-primary me-1"></i> สำหรับบัญชี: <strong>{{ $name ?? 'ผู้ใช้งาน' }}</strong></div>
                @if(!empty($studentId))
                    <div class="mt-1"><i class="fas fa-id-card text-muted me-1"></i> รหัสนักศึกษา: <strong>{{ $studentId }}</strong></div>
                @endif
                <div class="mt-1 text-muted text-break" style="font-size: 0.8rem;">
                    <i class="fas fa-envelope me-1"></i> {{ $email }}
                </div>
            </div>

            <!-- ฟอร์มส่งข้อมูลไปยัง Authcontroller@handleResetPassword -->
            <form id="resetPasswordForm" method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <!-- รหัสผ่านใหม่ -->
                <div>
                    <label class="form-label" for="new_password">รหัสผ่านใหม่</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock input-icon"></i>
                        <input type="password"
                               id="new_password"
                               name="password"
                               class="form-control-custom has-toggle"
                               minlength="8"
                               required
                               autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" onclick="toggleResetPasswordVisibility('new_password', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="pw-helper-text mt-2">
                        <div class="d-flex align-items-center gap-1 text-muted mb-1" style="font-size: 12px;">
                            <i class="fas fa-shield-alt text-primary"></i> <strong>เงื่อนไขความปลอดภัย:</strong>
                        </div>
                        <div class="d-flex flex-wrap gap-2" style="font-size: 11.5px;">
                            <span id="resetCritLength" class="badge bg-light text-secondary border fw-normal">
                                <i class="far fa-circle me-1"></i>8 ตัวขึ้นไป
                            </span>
                            <span id="resetCritNumber" class="badge bg-light text-secondary border fw-normal">
                                <i class="far fa-circle me-1"></i>มีตัวเลข (0-9)
                            </span>
                            <span id="resetCritSpecial" class="badge bg-light text-secondary border fw-normal">
                                <i class="far fa-circle me-1"></i>มีอักขระพิเศษ (เช่น @, #, $, !)
                            </span>
                        </div>
                    </div>
                </div>

                <!-- ยืนยันรหัสผ่านใหม่ -->
                <div>
                    <label class="form-label" for="password_confirmation">ยืนยันรหัสผ่านใหม่อีกครั้ง</label>
                    <div class="input-wrap">
                        <i class="bi bi-shield-check input-icon"></i>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               class="form-control-custom has-toggle"
                               required
                               autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" onclick="toggleResetPasswordVisibility('password_confirmation', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div id="matchNotice" class="match-status"></div>
                </div>

                <!-- ปุ่มยืนยัน -->
                <button type="submit" id="btnSubmitReset" class="btn-submit-reset">
                    <i class="fas fa-check-circle"></i> บันทึกรหัสผ่านใหม่
                </button>
            </form>

            <div class="back-to-login">
                <a href="{{ route('login') }}">
                    <i class="fas fa-arrow-left"></i> ย้อนกลับไปหน้าเข้าสู่ระบบ
                </a>
            </div>

        </div>

    </main>

    <!-- สคริปต์ตรวจสอบรหัสผ่านและการแสดงผล -->
    <script>
        // ฟังก์ชันสลับการมองเห็นรหัสผ่าน (ตั้งชื่อเฉพาะเพื่อไม่ให้ชนกับ eyepass.js)
        function toggleResetPasswordVisibility(fieldId, btnEl) {
            const field = document.getElementById(fieldId);
            if (!field) return;

            const icon = btnEl.querySelector('i');
            if (field.type === 'password') {
                field.type = 'text';
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            } else {
                field.type = 'password';
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            }
        }

        // ตรวจสอบความถูกต้องและตรงกันของรหัสผ่านแบบ Real-time
        const passInput = document.getElementById('new_password');
        const confirmInput = document.getElementById('password_confirmation');
        const matchNotice = document.getElementById('matchNotice');
        const submitBtn = document.getElementById('btnSubmitReset');
        const rBadgeLength = document.getElementById('resetCritLength');
        const rBadgeNumber = document.getElementById('resetCritNumber');
        const rBadgeSpecial = document.getElementById('resetCritSpecial');

        function updateResetBadge(badge, isValid) {
            if (!badge) return;
            const icon = badge.querySelector('i');
            if (isValid) {
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle fw-medium';
                if (icon) { icon.className = 'fas fa-check-circle me-1'; }
            } else {
                badge.className = 'badge bg-light text-secondary border fw-normal';
                if (icon) { icon.className = 'far fa-circle me-1'; }
            }
        }

        function checkPasswordMatch() {
            const p1 = passInput.value;
            const p2 = confirmInput.value;

            // ตรวจสอบเงื่อนไข 3 ข้อแบบ Real-time
            updateResetBadge(rBadgeLength, p1.length >= 8);
            updateResetBadge(rBadgeNumber, /[0-9]/.test(p1));
            updateResetBadge(rBadgeSpecial, /[\W_]/.test(p1));

            if (p2.length === 0) {
                matchNotice.className = 'match-status';
                matchNotice.innerText = '';
                return;
            }

            if (p1 === p2) {
                matchNotice.className = 'match-status match';
                matchNotice.innerHTML = '<i class="fas fa-check-circle me-1"></i>รหัสผ่านตรงกันแล้ว';
            } else {
                matchNotice.className = 'match-status not-match';
                matchNotice.innerHTML = '<i class="fas fa-times-circle me-1"></i>รหัสผ่านทั้งสองช่องยังไม่ตรงกัน';
            }
        }

        passInput.addEventListener('input', checkPasswordMatch);
        confirmInput.addEventListener('input', checkPasswordMatch);

        // ดักจับการส่งฟอร์มเพื่อตรวจสอบขั้นสุดท้าย
        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            const p1 = passInput.value;
            const p2 = confirmInput.value;

            if (p1.length < 8) {
                e.preventDefault();
                if (typeof window.showNotify === 'function') {
                    window.showNotify('warning', 'กรุณากำหนดรหัสผ่านอย่างน้อย 8 ตัวอักษร', 'รหัสผ่านสั้นเกินไป');
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.warning({
                        title: 'รหัสผ่านสั้นเกินไป',
                        message: 'กรุณากำหนดรหัสผ่านอย่างน้อย 8 ตัวอักษร',
                        position: 'topRight'
                    });
                } else {
                    alert('กรุณากำหนดรหัสผ่านอย่างน้อย 8 ตัวอักษร');
                }
                passInput.focus();
                return;
            }

            if (!/[0-9]/.test(p1) || !/[\W_]/.test(p1)) {
                e.preventDefault();
                if (typeof window.showNotify === 'function') {
                    window.showNotify('warning', 'รหัสผ่านต้องมีทั้งตัวเลข (0-9) และอักขระพิเศษ (เช่น @, #, $, !)', 'เงื่อนไขความปลอดภัยไม่ครบ');
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.warning({
                        title: 'เงื่อนไขความปลอดภัยไม่ครบ',
                        message: 'รหัสผ่านต้องมีทั้งตัวเลข (0-9) และอักขระพิเศษ (เช่น @, #, $, !)',
                        position: 'topRight'
                    });
                } else {
                    alert('รหัสผ่านต้องมีทั้งตัวเลข (0-9) และอักขระพิเศษ (เช่น @, #, $, !)');
                }
                passInput.focus();
                return;
            }

            if (p1 !== p2) {
                e.preventDefault();
                if (typeof window.showNotify === 'function') {
                    window.showNotify('error', 'กรุณากรอกรหัสผ่านใหม่และการยืนยันให้ตรงกัน', 'รหัสผ่านไม่ตรงกัน');
                } else if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: 'รหัสผ่านไม่ตรงกัน',
                        message: 'กรุณากรอกรหัสผ่านใหม่และการยืนยันให้ตรงกัน',
                        position: 'topRight'
                    });
                } else {
                    alert('รหัสผ่านและการยืนยันไม่ตรงกัน');
                }
                confirmInput.focus();
                return;
            }

            // เมื่อทุกอย่างถูกต้อง ให้แสดงสถานะกำลังบันทึก
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>กำลังบันทึกรหัสผ่านใหม่...';
        });
    </script>

    <!-- ระบบแจ้งเตือนกลาง (iziToast Notifications) -->
    @include('theme.notify')

</body>
</html>

