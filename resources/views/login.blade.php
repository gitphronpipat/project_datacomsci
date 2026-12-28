<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ — ระบบฐานข้อมูลโครงงาน CS-DocProject MJU</title>
    <meta name="description" content="เข้าสู่ระบบฐานข้อมูลโครงงานและจัดทำรูปเล่ม สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้ (CS-DocProject)">

    {{-- นำเข้าไลบรารีกลางโหมดเบาสำหรับหน้า Auth (คง Bootstrap JS สำหรับ Modal ลืมรหัสผ่าน และ Bootstrap Icons) --}}
    @include('theme.component', ['minimal' => true, 'needBootstrapJs' => true, 'needBootstrapIcons' => true])

    <style>
        :root {
            --navy-dark:  #07192C;
            --navy-main:  #0A2540;
            --navy-light: #163E66;
            --accent:     #2563EB;
            --paper-bg:   #F8FAFC;
            --border-clr: #E2E8F0;
            --text-main:  #1E293B;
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

        /* ── กล่องการ์ดเข้าสู่ระบบแบบแบ่ง 2 ฝั่ง (Split Card) ── */
        .login-card {
            width: 100%;
            max-width: 880px;
            min-height: 520px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--border-clr);
            overflow: hidden;
            box-shadow: 0 10px 40px -10px rgba(10, 37, 64, 0.12);
            display: flex;
        }

        /* ── ฝั่งซ้าย: แถบสี Navy แสดงข้อมูลระบบและภาพลักษณ์ ── */
        .panel-visual {
            flex: 1.05;
            background: linear-gradient(145deg, var(--navy-dark) 0%, var(--navy-main) 60%, var(--navy-light) 100%);
            color: #ffffff;
            padding: 3.5rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .panel-visual::before {
            content: '';
            position: absolute;
            width: 260px;
            height: 260px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.22) 0%, transparent 70%);
            top: -40px;
            right: -40px;
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .brand-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            color: #ffffff;
        }

        .brand-name {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            margin: 0;
            line-height: 1.2;
            color: #ffffff;
        }

        .brand-sub {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.65);
            margin: 0;
        }

        .visual-content {
            margin: auto 0;
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .visual-content h1 {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.5;
            margin-bottom: 0;
            color: #ffffff;
        }

        .visual-content p {
            font-size: 0.92rem;
            color: rgba(255, 255, 255, 0.75);
            line-height: 1.6;
            margin: 0;
            font-weight: 300;
        }

        .visual-footer {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.55);
        }

        .visual-footer i {
            color: #38BDF8;
            font-size: 1rem;
        }

        /* ── ฝั่งขวา: ฟอร์มกรอกข้อมูลล็อกอิน ── */
        .panel-form {
            flex: 1;
            padding: 3.5rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }

        .badge-portal {
            display: inline-block;
            align-self: flex-start;
            background: #EFF6FF;
            color: #2563EB;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.3rem 0.75rem;
            border-radius: 20px;
            margin-bottom: 0.75rem;
            border: 1px solid #DBEAFE;
        }

        .form-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--navy-main);
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .form-subtitle {
            font-size: 0.88rem;
            color: #64748B;
            margin-bottom: 2rem;
        }

        .panel-form label {
            font-size: 0.85rem;
            color: var(--text-main);
            font-weight: 500;
            margin-bottom: 0.4rem;
            display: block;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 1.05rem;
            pointer-events: none;
        }

        .panel-form .form-control {
            border-radius: 10px;
            padding: 0.7rem 1rem;
            border: 1.5px solid var(--border-clr);
            font-size: 0.92rem;
            padding-left: 2.75rem;
            color: var(--text-main);
            transition: all 0.2s ease;
            width: 100%;
        }

        .panel-form .form-control.has-toggle {
            padding-right: 2.75rem;
        }

        .panel-form .form-control:focus {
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

        .btn-user-login {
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
            margin-top: 0.5rem;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .btn-user-login:hover {
            background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 100%);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
            transform: translateY(-1px);
        }

        .btn-user-login:active {
            transform: translateY(0);
        }

        /* ── Responsive Mobile/Tablet ── */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .login-card {
                flex-direction: column;
                max-width: 440px;
                min-height: auto;
            }

            .panel-visual {
                padding: 2.25rem 1.75rem;
            }

            .visual-content {
                margin: 1.25rem 0;
            }

            .visual-content h1 {
                font-size: 1.35rem;
            }

            .panel-form {
                padding: 2.25rem 1.75rem;
            }

            .panel-form .form-control,
            #inputForgotIdentifier {
                font-size: 16px !important;
            }
        }

        @media (max-width: 575.98px) {
            .panel-visual {
                padding: 1.5rem 1.25rem;
            }

            .panel-form {
                padding: 1.75rem 1.25rem;
            }

            .form-title {
                font-size: 1.4rem;
                margin-bottom: 1.15rem;
            }

            #modalForgotPasswordStep1 .modal-footer .btn {
                flex: 1 1 auto;
                justify-content: center;
            }
        }
    </style>
</head>

<body>

    <main class="login-card">

        <!-- ── Left Visual Panel: ฝั่งซ้ายแสดงข้อมูลระบบและแบรนด์ ── -->
        <div class="panel-visual">

            <!-- Brand Header -->
            <div class="brand-header">
                <div class="brand-icon-box">
                    <i class="bi bi-shield-lock"></i>
                </div>
                <div>
                    <h2 class="brand-name">CS-DocProject</h2>
                    <p class="brand-sub">Maejo University</p>
                </div>
            </div>

            <!-- Main Visual Message -->
            <div class="visual-content">
                <h1>ระบบฐานข้อมูลโครงงานและจัดทำรูปเล่ม</h1>
            </div>

        </div>

        <!-- ── Right Form Panel: ฝั่งขวาฟอร์มเข้าสู่ระบบ ── -->
        <div class="panel-form">

            <h2 class="form-title">เข้าสู่ระบบ</h2>
            

            <!-- ฟอร์มเข้าสู่ระบบ (นักศึกษา, อาจารย์, เจ้าหน้าที่) -->
            <form action="{{ route('login.post') }}" method="POST" id="userLoginForm">
                @csrf

                <!-- Username, Email, or Student ID -->
                <div class="mb-3">
                    <label for="username">ชื่อผู้ใช้งาน (Username / Email / รหัสนักศึกษา)</label>
                    <div class="input-wrap">
                        <i class="bi bi-person input-icon"></i>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               class="form-control" 
                               autocomplete="username"
                               value="{{ old('username', Cookie::get('user_remember_username')) }}"
                               required 
                               autofocus>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password">รหัสผ่าน (Password)</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock input-icon"></i>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-control has-toggle" 
                               autocomplete="current-password"
                               value="{{ old('password', Cookie::get('user_remember_password')) }}"
                               required>
                        <button type="button" 
                                class="btn-toggle-pw" 
                                onclick="togglePasswordVisibility('password', 'eyeIcon')" 
                                aria-label="แสดง/ซ่อนรหัสผ่าน"
                                title="แสดง/ซ่อนรหัสผ่าน">
                            <i class="fa-solid fa-eye-slash" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember me & Forgot Password Link -->
                <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="form-check m-0">
                        <input type="checkbox" 
                               name="remember" 
                               id="remember" 
                               class="form-check-input" 
                               style="cursor: pointer;"
                               {{ old('remember') || Cookie::has('user_remember_username') || Cookie::has('user_remember_password') ? 'checked' : '' }}>
                        <label class="form-check-label small text-muted" for="remember" style="cursor: pointer; user-select: none;">
                            จำการเข้าสู่ระบบ
                        </label>
                    </div>
                    <a href="javascript:void(0)" 
                       class="text-decoration-none small text-primary fw-medium d-inline-flex align-items-center gap-1" 
                       onclick="openForgotPasswordModal()"
                       style="font-size: 0.86rem; transition: color 0.2s;"
                       title="คลิกเพื่อขอตั้งรหัสผ่านใหม่">
                        <i class="bi bi-question-circle"></i>
                        <span>ลืมรหัสผ่าน?</span>
                    </a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-user-login" id="btnLogin">
                    <i class="bi bi-box-arrow-in-right me-1"></i> เข้าสู่ระบบ
                </button>

            </form>

        </div>

    </main>

    {{-- ========================================================================= --}}
    {{-- Modal ขั้นตอนที่ 1: ยืนยันการลืมรหัสผ่าน (#modalForgotPasswordStep1) --}}
    {{-- ========================================================================= --}}
    <div class="modal fade" id="modalForgotPasswordStep1" tabindex="-1" aria-labelledby="modalForgotStep1Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 440px;">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-key-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0" id="modalForgotStep1Label">ยืนยันการลืมรหัสผ่าน</h6>
                            <small class="text-muted" style="font-size: 11.5px;">ระบบจะดึงอีเมลจากฐานข้อมูลเพื่อเตรียมส่งข้อมูล</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <p class="small text-secondary mb-3" style="font-size: 13px; line-height: 1.5;">
                        กรุณาระบุ <strong>รหัสนักศึกษา</strong> ของคุณเพื่อดึงข้อมูลอีเมลจากฐานข้อมูล
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">รหัสนักศึกษา หรือ อีเมล</label>
                        <div class="input-wrap position-relative">
                            <i class="bi bi-person position-absolute text-muted" style="left: 1rem; top: 50%; transform: translateY(-50%); font-size: 1.05rem;"></i>
                            <input type="text" 
                                   id="inputForgotIdentifier" 
                                   class="form-control rounded-3 ps-5 py-2" 
                                   style="font-size: 13.5px;"
                                   onkeydown="if(event.key === 'Enter'){ event.preventDefault(); submitForgotPasswordStep1(); }">
                        </div>
                        <div id="forgotInputError" class="text-danger small mt-1.5 d-none" style="font-size: 12px;">
                            <i class="bi bi-exclamation-circle me-1"></i><span id="forgotErrorText">กรุณากรอกรหัสนักศึกษา</span>
                        </div>
                    </div>
                    <div class="alert alert-primary bg-primary-subtle border-0 rounded-3 p-2.5 mb-0 d-flex align-items-start gap-2">
                        <i class="bi bi-shield-check text-primary fs-5 mt-0.5"></i>
                        <span class="small text-secondary" style="font-size: 11.5px; line-height: 1.4;">
                            เพื่อความปลอดภัย ลิงก์ตั้งรหัสผ่านใหม่จะมีระยะเวลาใช้งาน 3 วัน และใช้งานได้เพียงครั้งเดียวเท่านั้น
                        </span>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal" style="font-size: 12.5px;">
                        ยกเลิก
                    </button>
                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5" id="btnConfirmForgot" onclick="submitForgotPasswordStep1()" style="font-size: 12.5px;">
                        <span>ยืนยันส่งคำขอ</span>
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- Modal แจ้งผลส่งอีเมลรีเซ็ตรหัสผ่าน (#modalForgotPasswordStep2) --}}
    {{-- ========================================================================= --}}
    <div class="modal fade" id="modalForgotPasswordStep2" tabindex="-1" aria-labelledby="modalForgotStep2Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 440px;">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-body p-4 text-center">
                    <div class="my-2">
                        <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3 shadow-xs" style="width: 58px; height: 58px;">
                            <i class="bi bi-envelope-check-fill fs-2"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1" id="modalForgotStep2Label">ส่งลิงก์รีเซ็ตรหัสผ่านแล้ว</h5>
                        <p class="text-muted small mb-3" style="font-size: 13px;">
                            ระบบได้ส่งข้อมูลการตั้งรหัสผ่านใหม่ไปยังอีเมลของคุณเรียบร้อยแล้ว
                        </p>
                    </div>

                    {{-- กล่องแสดงอีเมลจริงที่ดึงมาจากฐานข้อมูล student --}}
                    <div class="p-3 rounded-3 bg-light border border-dashed my-2 text-center w-100">
                        <div class="text-secondary small mb-1" style="font-size: 12px;">
                            <i class="bi bi-person-circle me-1 text-primary"></i><span id="targetStudentName">ผู้ใช้งาน</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-envelope-at text-success fs-5"></i>
                            <span id="targetEmailDisplay" class="fw-bold text-dark font-monospace text-break" style="font-size: 14.5px;">user@gmail.com</span>
                        </div>
                    </div>

                    <p class="text-muted small mt-3 mb-1" style="font-size: 12px; line-height: 1.5;">
                        กรุณาตรวจสอบกล่องจดหมายของคุณ (รวมถึงโฟลเดอร์ <strong>จดหมายขยะ / Spam</strong>)<br>
                        <span class="text-secondary" style="font-size: 11px;">*ลิงก์มีอายุการใช้งาน 3 วัน และสามารถใช้งานได้เพียงครั้งเดียว</span>
                    </p>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-center">
                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-5 shadow-sm" data-bs-dismiss="modal" style="font-size: 13px;">
                        ตกลง
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- สคริปต์ควบคุมการทำงานของระบบลืมรหัสผ่าน -->
    <script>
        /*
        |--------------------------------------------------------------------------
        | บล็อก 1: เปิด Modal ขั้นตอนที่ 1 (ยืนยันลืมรหัสผ่าน)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ผู้ใช้คลิกลิงก์ "ลืมรหัสผ่าน?"
        | • ทำงาน: ดึงค่า username จากช่องล็อกอินมาใส่ให้อัตโนมัติ และแสดง Modal 1
        | • ถัดไป: รอผู้ใช้พิมพ์หรือแก้ไขข้อมูลแล้วกดปุ่ม "ยืนยันส่งคำขอ"
        */
        function openForgotPasswordModal() {
            const currentLoginVal = document.getElementById('username')?.value?.trim() || '';
            const inputForgot = document.getElementById('inputForgotIdentifier');
            const errDiv = document.getElementById('forgotInputError');
            
            if (inputForgot) {
                inputForgot.value = currentLoginVal;
            }
            if (errDiv) {
                errDiv.classList.add('d-none');
            }

            const modal1El = document.getElementById('modalForgotPasswordStep1');
            const modal1 = bootstrap.Modal.getOrCreateInstance(modal1El);
            modal1.show();
        }

        /*
        |--------------------------------------------------------------------------
        | บล็อก 2: กดยืนยันส่งคำขอใน Modal 1 -> ยิง AJAX ดึงอีเมลจริงจากตาราง student -> เปิด Modal 2
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ผู้ใช้คลิกปุ่ม "ยืนยันส่งคำขอ"
        | • ทำงาน: ส่ง POST AJAX ไปยัง route('forgot.password.check') เพื่อค้นหาในตาราง student และส่งอีเมลพร้อมลิงก์ Token
        | • ถัดไป: เมื่อส่งสำเร็จ นำอีเมลและชื่อนักศึกษามาแสดงใน Modal 2 เพื่อแจ้งผลแก่ผู้ใช้
        */
        function submitForgotPasswordStep1() {
            const inputForgot = document.getElementById('inputForgotIdentifier');
            const val = inputForgot ? inputForgot.value.trim() : '';
            const errDiv = document.getElementById('forgotInputError');
            const errText = document.getElementById('forgotErrorText');
            const btnConfirm = document.getElementById('btnConfirmForgot');

            if (!val) {
                if (errText) errText.innerText = 'กรุณากรอกรหัสนักศึกษา หรือ อีเมล';
                if (errDiv) errDiv.classList.remove('d-none');
                if (inputForgot) inputForgot.focus();
                return;
            }
            if (errDiv) errDiv.classList.add('d-none');

            // เปลี่ยนสถานะปุ่มเป็นกำลังตรวจสอบ
            const origBtnText = btnConfirm.innerHTML;
            btnConfirm.disabled = true;
            btnConfirm.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>กำลังค้นหาในฐานข้อมูล...';

            fetch('{{ route("forgot.password.check") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    identifier: val
                })
            })
            .then(async function(response) {
                const res = await response.json().catch(function() { return {}; });
                btnConfirm.disabled = false;
                btnConfirm.innerHTML = origBtnText;

                if (response.ok && res.success) {
                    // ปิด Modal 1
                    const modalEl1 = document.getElementById('modalForgotPasswordStep1');
                    const modalInstance1 = bootstrap.Modal.getInstance(modalEl1);
                    if (modalInstance1) modalInstance1.hide();

                    // นำอีเมลและชื่อที่ดึงได้จากตารางมาแสดงใน Modal 2
                    const emailDisplayEl = document.getElementById('targetEmailDisplay');
                    if (emailDisplayEl) {
                        emailDisplayEl.innerText = res.email || '';
                    }

                    const studentNameEl = document.getElementById('targetStudentName');
                    if (studentNameEl) {
                        studentNameEl.innerText = `${res.name} (${res.student_id || val})`;
                    }

                    // เปิด Modal 2 แจ้งผล
                    const modal2El = document.getElementById('modalForgotPasswordStep2');
                    const modal2 = bootstrap.Modal.getOrCreateInstance(modal2El);
                    modal2.show();
                } else {
                    const msg = res.message || 'ไม่พบข้อมูลในระบบ กรุณาตรวจสอบข้อมูลอีกครั้ง';
                    if (errText) errText.innerText = msg;
                    if (errDiv) errDiv.classList.remove('d-none');
                    if (inputForgot) inputForgot.focus();
                }
            })
            .catch(function() {
                btnConfirm.disabled = false;
                btnConfirm.innerHTML = origBtnText;
                if (errText) errText.innerText = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง';
                if (errDiv) errDiv.classList.remove('d-none');
                if (inputForgot) inputForgot.focus();
            });
        }
    </script>

    <!-- ระบบแจ้งเตือนกลาง (iziToast Notifications) -->
    @include('theme.notify')

</body>
</html>
