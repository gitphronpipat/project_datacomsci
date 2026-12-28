<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'ฐานข้อมูลโครงงานและจัดทำรูปเล่ม' }}</title>
    @include('theme.component')
</head>
<body>

    @include('theme.navbar')
    @include('teacher.theme.menu')

    <div id="main">
        @include($content)
    </div>
    

    @include('theme.modalmixtool')

    <!-- ระบบ Modal ยืนยันการตัดสินใจ (ออกจากระบบ, ลบข้อมูล, ยืนยันเปลี่ยนสถานะ) -->
    @include('theme.alertmodal')
    
    <!-- ระบบแจ้งเตือนกลาง (iziToast Notifications) -->
    @include('theme.notify')

</body>
</html>
