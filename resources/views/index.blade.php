<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คลังโครงงานและงานวิจัย — CS-DocProject</title>
    @include('theme.component')
</head>
<body class="bg-light d-flex flex-column min-vh-100" style="background-color: #f8fafc !important;">

    {{-- แถบเมนูด้านบน (Navbar มาตรฐานของระบบเรา) --}}
    @include('theme.navbar')

    {{-- เนื้อหาหน้าแรกของระบบ (ดึง page_home มาแสดงผล) --}}
    <div class="flex-grow-1">
        @include($content ?? 'page_home')
    </div>

    {{-- ระบบ Modal ส่วนกลาง และ Modal แจ้งเตือน --}}
    @include('theme.modalmixtool')
    @include('theme.alertmodal')
    @include('theme.notify')

</body>
</html>
