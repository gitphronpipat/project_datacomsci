{{-- 
  =============================================================================
  ไฟล์: resources/views/theme/massage_send_mail.blade.php
  คำอธิบาย: เทมเพลตกลางสำหรับส่งอีเมลแจ้งเตือนทุกประเภท (Modular Mail Blocks)
  รูปแบบการใช้งาน:
    - ส่ง $mailType หรือ $type เพื่อเลือกบล็อกการทำงาน:
      1. 'submission' : นักศึกษาส่งเล่มให้อาจารย์ตรวจ (สีน้ำเงิน)
      2. 'revision'   : อาจารย์/เจ้าหน้าที่ส่งเล่มกลับไปให้นักศึกษาแก้ไข (สีแดง)
      3. 'approved'   : อาจารย์อนุมัติเล่มโครงงาน (สีเขียว)
      4. 'forwarded'  : ส่งต่อเล่มให้เจ้าหน้าที่ตรวจรับ (สีส้ม)
      5. 'passed_100' : โครงงานผ่านสมบูรณ์ 100% (สีเขียวมรกต)
  =============================================================================
--}}

@php
    // ก่อนหน้า: รับค่าตัวแปรจาก Controller (เช่น Studentandprojectcontroller หรือ Mail notification)
    // ทำงาน: กำหนดค่าเริ่มต้นประเภทอีเมล ชื่อโครงงาน และลิงก์ปลายทาง โดยให้สิทธิ์ $targetUrl ก่อน $reviewUrl และ $url
    // ถัดไป: นำตัวแปรเหล่านี้ไปแสดงผลในเนื้อหาอีเมลและปุ่มลิงก์ด้านล่าง
    $currentType = $mailType ?? ($type ?? 'submission');
    $pTitle      = $projectTitle ?? '-';
    $targetUrl   = $targetUrl ?? ($reviewUrl ?? ($url ?? '#'));
@endphp

<style>
    @media only screen and (max-width: 480px) {
        .mail-shell { padding: 12px !important; border-radius: 8px !important; }
        .mail-body-card { padding: 14px !important; }
    }
</style>
<div class="mail-shell" style="font-family: Arial, sans-serif; width: 100%; max-width: 560px; margin: 0 auto; padding: 20px; box-sizing: border-box; overflow-wrap: break-word; word-wrap: break-word; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
    
    {{-- =========================================================================
         [บล็อกส่วนหัวส่วนกลาง: Header Logo & System Name]
         ========================================================================= --}}
    <div style="text-align: center; margin-bottom: 20px;">
        <h2 style="color: #0A2540; margin: 0; font-size: 22px;">PC-CSMJU</h2>
        <p style="color: #64748b; font-size: 13px; margin: 4px 0 0 0;">ระบบฐานข้อมูลโครงงาน สาขาวิชาวิทยาการคอมพิวเตอร์ มหาวิทยาลัยแม่โจ้</p>
    </div>

    {{-- =========================================================================
         [บล็อกที่ 1: นักศึกษาส่งเล่มโครงงานตรวจ (ส่งหาอาจารย์ที่ปรึกษา) - ธีมสีน้ำเงิน]
         ========================================================================= --}}
    @if($currentType === 'submission')
        <div style="padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
            <h3 style="color: #1e293b; margin: 0 0 12px 0; font-size: 15px;">
                เรียนอาจารย์ {{ $teacherName ?? ($receiverName ?? 'ที่ปรึกษา') }}
            </h3>
            <p style="color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                มีนักศึกษาได้ส่งเล่มเอกสารโครงงานวิจัยเข้ามาในระบบ CS-DocProject เพื่อขอรับการตรวจพิจารณาและลงนามอนุมัติเล่มจากท่าน:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #2563EB; margin: 14px 0; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">
                    ผู้ส่งเล่มตรวจ: {{ $senderName ?? 'นักศึกษาผู้จัดทำ' }}
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #2563EB; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);">
                    เปิดตรวจเล่มโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #2563EB;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 2: อาจารย์/เจ้าหน้าที่ส่งกลับไปแก้ไข (ส่งหานักศึกษา) - ธีมสีแดง]
         ========================================================================= --}}
    @elseif($currentType === 'revision')
        @php
            $isOfficerRev = !empty($isOfficerRevision)
                || (isset($roleLabel) && $roleLabel === 'เจ้าหน้าที่')
                || (isset($teacherName) && str_contains((string) $teacherName, 'เจ้าหน้าที่'));
        @endphp
        <div style="padding: 20px; background: #fff5f5; border-radius: 8px; border: 1px solid #fed7d7;">
            <h3 style="color: #9b2c2c; margin: 0 0 12px 0; font-size: 15px;">
                เรียนคุณ {{ $studentName ?? ($receiverName ?? 'นักศึกษาผู้จัดทำโครงงาน') }}
            </h3>
            <p style="color: #4a5568; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                {{ $isOfficerRev ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา' }}ได้ตรวจพิจารณาเล่มโครงงานแล้ว และมีคำสั่ง<strong>ส่งกลับมาให้ดำเนินการแก้ไข</strong> กรุณาเปิดระบบเพื่อตรวจสอบและแก้ไขเนื้อหา:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #DC2626; margin: 14px 0; border-top: 1px solid #fed7d7; border-right: 1px solid #fed7d7; border-bottom: 1px solid #fed7d7;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #dc2626; margin-top: 4px; font-weight: 600;">
                    {{ $isOfficerRev ? 'เจ้าหน้าที่ผู้สั่งแก้' : 'อาจารย์ผู้สั่งแก้' }}: {{ $teacherName ?? ($senderName ?? ($isOfficerRev ? 'เจ้าหน้าที่' : 'อาจารย์ที่ปรึกษา')) }}
                </div>
                @if(!empty($reason) || !empty($revisionNote))
                    <div style="font-size: 12.5px; color: #4a5568; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #fed7d7;">
                        <strong>ข้อความ/คำแนะนำ:</strong> {{ $reason ?? $revisionNote }}
                    </div>
                @endif
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #DC2626; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(220, 38, 38, 0.25);">
                    เปิดเอกสารเพื่อแก้ไข (Collabora)
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #DC2626;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 3: อาจารย์อนุมัติเล่มโครงงาน (ส่งหานักศึกษา) - ธีมสีเขียว]
         ========================================================================= --}}
    @elseif($currentType === 'approved')
        <div style="padding: 20px; background: #f0fdf4; border-radius: 8px; border: 1px solid #bbf7d0;">
            <h3 style="color: #166534; margin: 0 0 12px 0; font-size: 15px;">
                เรียนคุณ {{ $studentName ?? ($receiverName ?? 'นักศึกษาผู้จัดทำโครงงาน') }}
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                อาจารย์ที่ปรึกษาได้<strong>ลงนามอนุมัติผ่านเล่มโครงงาน</strong>ของกลุ่มท่านเรียบร้อยแล้ว:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #16A34A; margin: 14px 0; border-top: 1px solid #bbf7d0; border-right: 1px solid #bbf7d0; border-bottom: 1px solid #bbf7d0;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #16a34a; margin-top: 4px; font-weight: 600;">
                    อาจารย์ผู้อนุมัติ: {{ $teacherName ?? ($senderName ?? 'คณะกรรมการอาจารย์') }}
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #16A34A; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.25);">
                    ดูสถานะโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #16A34A;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 4: ส่งต่อเจ้าหน้าที่ตรวจรับ (ส่งหาเจ้าหน้าที่) - ธีมสีส้ม/อำพัน]
         ========================================================================= --}}
    @elseif($currentType === 'forwarded')
        <div style="padding: 20px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <h3 style="color: #92400e; margin: 0 0 12px 0; font-size: 15px;">
                เรียนเจ้าหน้าที่หลักสูตรวิทยาการคอมพิวเตอร์
            </h3>
            <p style="color: #4b5563; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                มีเล่มโครงงานที่<strong>ผ่านการอนุมัติจากคณะกรรมการอาจารย์ครบ 100%</strong> และส่งต่อมายังเจ้าหน้าที่เพื่อดำเนินการตรวจรับในระบบ:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #D97706; margin: 14px 0; border-top: 1px solid #fde68a; border-right: 1px solid #fde68a; border-bottom: 1px solid #fde68a;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #6b7280; margin-top: 4px;">
                    สถานะ: ผ่านการตรวจของคณะกรรมการอาจารย์เรียบร้อยแล้ว
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #D97706; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.25);">
                    เปิดตรวจรับเอกสาร
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #D97706;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 4.5: เอกสารผ่านเข้าสู่สถานะรอสอบ (50% / 100% / สหกิจ) - ธีมสีน้ำเงิน]
         ========================================================================= --}}
    @elseif(in_array($currentType, ['waiting_exam_50', 'waiting_exam_100', 'waiting_exam_coop']))
        @php
            $examStageName = $currentType === 'waiting_exam_coop'
                ? 'รอสอบสหกิจศึกษา'
                : ($currentType === 'waiting_exam_50' ? 'รอสอบก้าวหน้า 50%' : 'รอสอบเล่มสมบูรณ์ 100%');
        @endphp
        <div style="padding: 20px; background: #eff6ff; border-radius: 8px; border: 1px solid #bfdbfe;">
            <h3 style="color: #1d4ed8; margin: 0 0 12px 0; font-size: 15px;">
                เอกสารผ่านการตรวจสอบแล้ว ({{ $examStageName }})
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เจ้าหน้าที่หลักสูตรได้ตรวจสอบและอนุมัติเอกสารเรียบร้อยแล้ว ขณะนี้โครงงานเข้าสู่สถานะ <strong>{{ $examStageName }}</strong> กรุณาเตรียมตัวเข้าสอบ (หลังจากสอบเสร็จ เจ้าหน้าที่จะกดยืนยันผลสอบอีกครั้ง):
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #2563eb; margin: 14px 0; border-top: 1px solid #bfdbfe; border-right: 1px solid #bfdbfe; border-bottom: 1px solid #bfdbfe;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #2563eb; margin-top: 4px; font-weight: 600;">
                    สถานะปัจจุบัน: {{ $examStageName }}
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);">
                    ดูรายละเอียดโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #2563eb;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 5: ผ่านการสอบก้าวหน้า 50% (ส่งหานักศึกษา) - ธีมสีฟ้า]
         ========================================================================= --}}
    @elseif($currentType === 'passed_50')
        <div style="padding: 20px; background: #f0f9ff; border-radius: 8px; border: 1px solid #bae6fd;">
            <h3 style="color: #0369a1; margin: 0 0 12px 0; font-size: 15px;">
                ยินดีด้วย! โครงงานผ่านการสอบก้าวหน้า 50% แล้ว
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เจ้าหน้าที่หลักสูตรได้ตรวจรับและลงนามอนุมัติผ่านการสอบก้าวหน้า 50% เรียบร้อยแล้ว กลุ่มของท่านสามารถเริ่มดำเนินงานและจัดทำรอบ 100% ต่อไปได้:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #0284c7; margin: 14px 0; border-top: 1px solid #bae6fd; border-right: 1px solid #bae6fd; border-bottom: 1px solid #bae6fd;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #0284c7; margin-top: 4px; font-weight: 600;">
                    สถานะ: ผ่านการสอบก้าวหน้า (50%) เรียบร้อย
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #0284c7; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);">
                    ดูรายละเอียดโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #0284c7;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 6: ผ่านสมบูรณ์ 100% (ส่งหานักศึกษาและอาจารย์) - ธีมสีเขียวมรกต]
         ========================================================================= --}}
    @elseif($currentType === 'passed_100')
        <div style="padding: 20px; background: #ecfdf5; border-radius: 8px; border: 1px solid #a7f3d0;">
            <h3 style="color: #065f46; margin: 0 0 12px 0; font-size: 15px;">
                ยินดีด้วย! โครงงานผ่านการอนุมัติสมบูรณ์ 100%
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เจ้าหน้าที่หลักสูตรได้ตรวจรับและลงนามอนุมัติผ่านเล่มโครงงานสมบูรณ์ 100% สำเร็จตามกระบวนการหลักสูตรเรียบร้อยแล้ว:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #059669; margin: 14px 0; border-top: 1px solid #a7f3d0; border-right: 1px solid #a7f3d0; border-bottom: 1px solid #a7f3d0;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #059669; margin-top: 4px; font-weight: 600;">
                    สถานะ: สำเร็จการศึกษาตามกระบวนการโครงงาน (100%)
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #059669; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);">
                    ดูเล่มโครงงานสมบูรณ์
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #059669;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 7: เผยแพร่เล่มโครงงานสู่คลังผลงาน (Publish) - ธีมสีน้ำเงินคราม]
         ========================================================================= --}}
    @elseif($currentType === 'publish')
        <div style="padding: 20px; background: #eef2ff; border-radius: 8px; border: 1px solid #c7d2fe;">
            <h3 style="color: #3730a3; margin: 0 0 12px 0; font-size: 15px;">
                เล่มโครงงานของคุณได้รับการเผยแพร่สู่คลังแล้ว
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เล่มเอกสารโครงงานผ่านการตรวจสอบความสมบูรณ์และถูกจัดเก็บเข้าสู่คลังโครงงานวิทยาการคอมพิวเตอร์ เพื่อประโยชน์ทางการศึกษาเรียบร้อยแล้ว:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #4f46e5; margin: 14px 0; border-top: 1px solid #c7d2fe; border-right: 1px solid #c7d2fe; border-bottom: 1px solid #c7d2fe;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                <div style="font-size: 12.5px; color: #4f46e5; margin-top: 4px; font-weight: 600;">
                    สถานะ: เผยแพร่สู่คลังโครงงาน (Publish)
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #4f46e5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25);">
                    เปิดอ่านเล่มในคลังโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #4f46e5;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 7.1: อาจารย์กดอนุมัติเล่มโครงงาน (แจ้งอาจารย์ท่านอื่น & ตัวเอง) - ธีมสีเขียว]
         ========================================================================= --}}
    @elseif($currentType === 'teacher_approved')
        <div style="padding: 20px; background: #f0fdf4; border-radius: 8px; border: 1px solid #bbf7d0;">
            <h3 style="color: #166534; margin: 0 0 12px 0; font-size: 15px;">
                เรียน {{ $teacherName ?? 'อาจารย์ที่ปรึกษา' }}
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                มีการบันทึกการอนุมัติเล่มโครงงานในระบบ โดย <strong>{{ $approverName ?? 'อาจารย์ที่ปรึกษา' }}</strong> ({{ $approverRole ?? 'กรรมการ' }}) — ความคืบหน้าอนุมัติ <strong>{{ $progressText ?? '' }}</strong>:
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #16a34a; margin: 14px 0; border-top: 1px solid #bbf7d0; border-right: 1px solid #bbf7d0; border-bottom: 1px solid #bbf7d0;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #16a34a; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;">
                    เปิดดูเอกสารโครงงาน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #16a34a;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 7.2: ยกเลิกการเผยแพร่โครงงาน (Unpublish) - ธีมสีส้ม]
         ========================================================================= --}}
    @elseif($currentType === 'unpublish')
        <div style="padding: 20px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <h3 style="color: #92400e; margin: 0 0 12px 0; font-size: 15px;">
                แจ้งเตือน: โครงงานถูกยกเลิกการเผยแพร่ชั่วคราว
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เรียน คุณ {{ $studentName ?? 'นักศึกษา' }} — เจ้าหน้าที่/ผู้ดูแลระบบได้ยกเลิกการเผยแพร่โครงงานสู่คลังสาธารณะชั่วคราว (สถานะโครงงานกลับเป็นผ่านสมบูรณ์ 100%):
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #D97706; margin: 14px 0; border-top: 1px solid #fde68a; border-right: 1px solid #fde68a; border-bottom: 1px solid #fde68a;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #D97706; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;">
                    เข้าสู่ระบบเพื่อตรวจสอบ
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #D97706;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 6: แจ้งเตือนเมื่อนักศึกษาเข้าสู่ระบบ (Student Login Notification) - ธีมสีเขียวสดใส]
         ========================================================================= --}}
    @elseif($currentType === 'student_login')
        <div style="padding: 20px; background: #f0fdf4; border-radius: 8px; border: 1px solid #bbf7d0;">
            <h3 style="color: #166534; margin: 0 0 12px 0; font-size: 15px;">
                ยินดีต้อนรับเข้าสู่ระบบ, คุณ {{ $studentName ?? 'นักศึกษา' }}
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                ระบบ CS-DocProject ได้ตรวจพบการเข้าสู่ระบบบัญชีนักศึกษาของคุณเรียบร้อยแล้ว:
            </p>

            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #16a34a; margin: 14px 0; border-top: 1px solid #bbf7d0; border-right: 1px solid #bbf7d0; border-bottom: 1px solid #bbf7d0;">
                <div style="font-size: 13px; color: #1e293b; line-height: 1.6;">
                    <strong>เวลาที่เข้าสู่ระบบ:</strong> {{ $loginTime ?? date('d/m/Y H:i:s') }} น.
                </div>
                <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">
                    <strong>สถานะ:</strong> เข้าสู่ระบบสำเร็จ (Active)
                </div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #16a34a; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.25);">
                    เข้าสู่หน้าโครงงานของฉัน
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #16a34a;">{{ $targetUrl }}</a>
            </p>

            {{-- กล่องข้อความแจ้งเตือนสถานะการใช้งาน (ใช้ข้อความมาตรฐาน ป้องกันการถูกตรวจจับเป็นฟิชชิ่งโดยเมลองค์กร) --}}
            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 6px; border: 1px dashed #cbd5e1; margin-top: 16px; font-size: 11.5px; color: #64748b; line-height: 1.5; text-align: center;">
                การแจ้งเตือนนี้เป็นบริการแจ้งสถานะการเข้าใช้งานระบบอัตโนมัติ<br>
                (สามารถเปิด/ปิดการแจ้งเตือนทางอีเมลได้ที่เมนูข้อมูลส่วนตัวภายในระบบ)
            </div>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 7: แจ้งเตือนให้นักศึกษาตั้งรหัสผ่านเข้าสู่ระบบ (New Student Set Password)]
         ========================================================================= --}}
    @elseif($currentType === 'new_student_set_password')
        <div style="padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
            <h3 style="color: #1e293b; margin: 0 0 12px 0; font-size: 15px;">
                ยินดีต้อนรับเข้าสู่ระบบ, คุณ {{ $studentName ?? 'นักศึกษา' }} (รหัสนักศึกษา: {{ $studentId ?? '-' }})
            </h3>
            <p style="color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 14px 0;">
                บัญชีผู้ใช้งานของคุณได้รับการเพิ่มเข้าสู่ระบบ <strong>CS-DocProject</strong> (ระบบฐานข้อมูลโครงงาน สาขาวิชาวิทยาการคอมพิวเตอร์) เรียบร้อยแล้ว:
            </p>

            @if(!empty($projectTitle))
                <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #2563EB; margin: 14px 0; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                    <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                        โครงงาน: {{ $projectTitle }}
                    </div>
                    <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">
                        สถานะ: ได้รับการเพิ่มเข้าสู่กลุ่มโครงงานแล้ว
                    </div>
                </div>
            @endif

            <p style="color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 16px 0;">
                เพื่อความปลอดภัยและความเป็นส่วนตัวของข้อมูล ระบบไม่มีการกำหนดรหัสผ่านเริ่มต้นไว้ กรุณากดปุ่มด้านล่างเพื่อดำเนินการ <strong>"กำหนดรหัสผ่านเข้าสู่ระบบของคุณ"</strong> ด้วยตนเอง:
            </p>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #2563EB; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);">
                    กำหนดรหัสผ่านเข้าสู่ระบบ
                </a>
            </div>

            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเปิดผ่านลิงก์นี้ในเบราว์เซอร์: <br>
                <a href="{{ $targetUrl }}" target="_blank" style="color: #2563EB;">{{ $targetUrl }}</a>
            </p>

            @php
                $rawLoginUrl = $loginUrl ?? url('/login');
                $safeLoginUrl = (str_contains($rawLoginUrl, 'localhost') || str_contains($rawLoginUrl, '127.0.0.1'))
                    ? 'https://projects.csmju.com/login'
                    : $rawLoginUrl;
            @endphp
            <div style="background: #f1f5f9; padding: 10px 14px; border-radius: 6px; border: 1px dashed #cbd5e1; margin-top: 18px; font-size: 11.5px; color: #64748b; line-height: 1.6; text-align: center;">
                * ลิงก์สำหรับกำหนดรหัสผ่านนี้มีอายุการใช้งาน <strong>30 วัน (1 เดือน)</strong> และใช้งานได้เพียงครั้งเดียว<br>
                หากลิงก์หมดอายุ สามารถเข้าสู่หน้าเว็บ <a href="{{ $safeLoginUrl }}" target="_blank" style="color: #2563EB;">{{ $safeLoginUrl }}</a> แล้วกด <strong>"ลืมรหัสผ่าน"</strong> เพื่อตั้งรหัสผ่านใหม่ได้ด้วยตนเอง
            </div>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 8: ยินดีต้อนรับบัญชีอาจารย์ / เจ้าหน้าที่ใหม่ (Staff Welcome) - ธีมสีเขียว]
         ========================================================================= --}}
    @elseif($currentType === 'staff_welcome')
        <div style="padding: 20px; background: #f0fdf4; border-radius: 8px; border: 1px solid #bbf7d0;">
            <h3 style="color: #166534; margin: 0 0 12px 0; font-size: 15px;">
                ยินดีต้อนรับเข้าสู่ระบบ CS-DocProject, {{ $staffName ?? ($receiverName ?? 'ผู้ใช้งาน') }}
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                ผู้ดูแลระบบได้สร้างบัญชีผู้ใช้งานในระบบ <strong>CS-DocProject</strong> ให้กับท่านเรียบร้อยแล้ว โดยมีรายละเอียดดังนี้:
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #16a34a; margin: 14px 0; border-top: 1px solid #bbf7d0; border-right: 1px solid #bbf7d0; border-bottom: 1px solid #bbf7d0;">
                <div style="font-size: 13px; color: #1e293b; line-height: 1.7;">
                    <strong>สิทธิ์การใช้งาน:</strong> {{ $roleLabel ?? 'อาจารย์/เจ้าหน้าที่' }}<br>
                    <strong>ชื่อผู้ใช้งาน (Username):</strong> {{ $username ?? '-' }}
                </div>
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #16a34a; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.25);">
                    เข้าสู่ระบบ CS-DocProject
                </a>
            </div>
            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #16a34a;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 9: แจ้งเตือนการเปลี่ยนรหัสผ่าน / สิทธิ์การใช้งานบัญชี (Account Security Updated) - ธีมสีส้ม]
         ========================================================================= --}}
    @elseif($currentType === 'account_security_updated')
        <div style="padding: 20px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <h3 style="color: #92400e; margin: 0 0 12px 0; font-size: 15px;">
                แจ้งเตือนการอัปเดตข้อมูลสำคัญของบัญชี, {{ $staffName ?? ($receiverName ?? 'ผู้ใช้งาน') }}
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                ผู้ดูแลระบบ (<strong>{{ $editorName ?? 'ผู้ดูแลระบบ' }}</strong>) ได้ดำเนินการปรับปรุงข้อมูลสำคัญของบัญชีท่านในระบบ CS-DocProject:
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #D97706; margin: 14px 0; border-top: 1px solid #fde68a; border-right: 1px solid #fde68a; border-bottom: 1px solid #fde68a;">
                <div style="font-size: 13px; color: #1e293b; line-height: 1.7;">
                    <strong>รายการที่เปลี่ยนแปลง:</strong> {{ $changeSummary ?? 'รหัสผ่านหรือสิทธิ์การใช้งาน' }}<br>
                    <strong>ชื่อผู้ใช้งาน (Username):</strong> {{ $username ?? '-' }}<br>
                    <strong>เวลาที่ดำเนินการ:</strong> {{ $updatedTime ?? date('d/m/Y H:i:s') }} น.
                </div>
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #D97706; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.25);">
                    เข้าสู่ระบบเพื่อตรวจสอบ
                </a>
            </div>
            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #D97706;">{{ $targetUrl }}</a>
            </p>
            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 6px; border: 1px dashed #cbd5e1; margin-top: 16px; font-size: 11.5px; color: #64748b; line-height: 1.5; text-align: center;">
                หากท่านไม่ได้เป็นผู้ร้องขอการเปลี่ยนแปลงนี้ กรุณาติดต่อผู้ดูแลระบบทันที
            </div>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 10: รีเซ็ตสถานะโครงงานกลับไปเป็นแบบร่าง (Project Reset) - ธีมสีส้ม]
         ========================================================================= --}}
    @elseif($currentType === 'project_reset')
        <div style="padding: 20px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <h3 style="color: #92400e; margin: 0 0 12px 0; font-size: 15px;">
                แจ้งเตือน: โครงงานถูกรีเซ็ตกลับไปเป็นแบบร่าง (Draft)
            </h3>
            <p style="color: #374151; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เรียนคุณ {{ $studentName ?? ($receiverName ?? 'นักศึกษา') }} — เจ้าหน้าที่หลักสูตร (<strong>{{ $senderName ?? 'เจ้าหน้าที่' }}</strong>) ได้ดำเนินการรีเซ็ตสถานะโครงงานของท่านกลับไปเป็นแบบร่างเพื่อให้เริ่มต้นส่งตรวจใหม่:
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #D97706; margin: 14px 0; border-top: 1px solid #fde68a; border-right: 1px solid #fde68a; border-bottom: 1px solid #fde68a;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                @if(!empty($reason))
                    <div style="font-size: 12.5px; color: #92400e; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #fde68a;">
                        <strong>หมายเหตุ/เหตุผล:</strong> {{ $reason }}
                    </div>
                @endif
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #D97706; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.25);">
                    เปิดดูโครงงานของฉัน
                </a>
            </div>
            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #D97706;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 11: ยกเลิกโครงงาน (Project Cancelled) - ธีมสีแดง]
         ========================================================================= --}}
    @elseif($currentType === 'project_cancelled')
        <div style="padding: 20px; background: #fff5f5; border-radius: 8px; border: 1px solid #fed7d7;">
            <h3 style="color: #9b2c2c; margin: 0 0 12px 0; font-size: 15px;">
                แจ้งเตือน: โครงงานของท่านถูกยกเลิกในระบบ
            </h3>
            <p style="color: #4a5568; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                เรียนคุณ {{ $studentName ?? ($receiverName ?? 'นักศึกษา') }} — โครงงานของท่านถูกเปลี่ยนสถานะเป็น<strong>ยกเลิก</strong>โดย <strong>{{ $senderName ?? 'เจ้าหน้าที่/ผู้ดูแลระบบ' }}</strong>:
            </p>
            <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #DC2626; margin: 14px 0; border-top: 1px solid #fed7d7; border-right: 1px solid #fed7d7; border-bottom: 1px solid #fed7d7;">
                <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                    โครงงาน: {{ $pTitle }}
                </div>
                @if(!empty($reason))
                    <div style="font-size: 12.5px; color: #dc2626; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #fed7d7;">
                        <strong>หมายเหตุ/เหตุผล:</strong> {{ $reason }}
                    </div>
                @endif
            </div>
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #DC2626; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(220, 38, 38, 0.25);">
                    เข้าสู่ระบบเพื่อตรวจสอบ
                </a>
            </div>
            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #DC2626;">{{ $targetUrl }}</a>
            </p>
        </div>

    {{-- =========================================================================
         [บล็อกที่ 12: ทั่วไป / ข้อความอิสระ (General Fallback)]
         ========================================================================= --}}
    @else
        <div style="padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
            <h3 style="color: #1e293b; margin: 0 0 12px 0; font-size: 15px;">
                เรียนคุณ {{ $receiverName ?? 'ผู้ใช้งาน' }}
            </h3>
            <p style="color: #475569; font-size: 13.5px; line-height: 1.6; margin: 0 0 12px 0;">
                {{ $bodyMessage ?? 'มีการแจ้งเตือนจากระบบ CS-DocProject กรุณาตรวจสอบรายละเอียดตามลิงก์ด้านล่าง:' }}
            </p>

            @if(!empty($projectTitle))
                <div style="background: #ffffff; padding: 14px; border-radius: 6px; border-left: 4px solid #475569; margin: 14px 0; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                    <div style="font-size: 13.5px; color: #1e293b; font-weight: bold; line-height: 1.5;">
                        โครงงาน: {{ $pTitle }}
                    </div>
                </div>
            @endif

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $targetUrl }}" target="_blank" style="background: #2563EB; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 50px; font-weight: bold; font-size: 14px; display: inline-block;">
                    {{ $actionText ?? 'เปิดดูรายละเอียด' }}
                </a>
            </div>
            <p style="color: #64748b; font-size: 11.5px; word-break: break-all; margin: 12px 0 0 0; text-align: center;">
                หรือเข้าผ่านลิงก์: <a href="{{ $targetUrl }}" target="_blank" style="color: #2563EB;">{{ $targetUrl }}</a>
            </p>
        </div>
    @endif

    {{-- =========================================================================
         [บล็อกส่วนท้ายส่วนกลาง: Footer Note]
         ========================================================================= --}}
    <div style="text-align: center; color: #94a3b8; font-size: 11px; margin-top: 20px; line-height: 1.4;">
        อีเมลนี้ส่งจากระบบอัตโนมัติ กรุณาอย่าตอบกลับ
    </div>
</div>
