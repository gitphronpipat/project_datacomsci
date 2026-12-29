<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คลังโครงงานและงานวิจัย — CS-DocProject</title>
    <meta name="description" content="คลังโครงงานและงานวิจัย สาขาวิชาวิทยาการคอมพิวเตอร์ คณะวิทยาศาสตร์ มหาวิทยาลัยแม่โจ้ (CS-DocProject) ค้นหาและศึกษาโครงงานการเรียนรู้อิสระและสหกิจศึกษา">
    @if (session('logged_in'))
        @include('theme.component')
    @else
        @include('theme.component', ['minimal' => true, 'needCustomSelect' => true, 'needEyepass' => false])
    @endif
</head>
<body class="bg-light d-flex flex-column min-vh-100" style="background-color: #f8fafc !important;">

    {{-- แถบเมนูด้านบน (Navbar มาตรฐานของระบบเรา) --}}
    @include('theme.navbar')

    {{-- เนื้อหาหน้าแรกของระบบ (ดึง page_home มาแสดงผล) --}}
    <div class="flex-grow-1">
        @include($content ?? 'page_home')
    </div>

    {{-- ระบบ Modal ส่วนกลาง (โหลดเฉพาะเมื่อเข้าสู่ระบบแล้วเพื่อลดขนาด DOM หน้าแรกสำหรับผู้เยี่ยมชม) --}}
    @if (session('logged_in'))
        @include('theme.modalmixtool')
        @include('theme.alertmodal')
    @endif
    @include('theme.notify')

</body>
</html>
