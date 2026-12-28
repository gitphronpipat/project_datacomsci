{{-- resources/views/student/theme/menu.blade.php --}}
@php
    $active = $active_menu ?? '';

    $menus = [
        [
            'label' => 'หน้าหลัก',
            'icon' => '<i class="fas fa-home"></i>',
            'url' => url('/student'),
            'key' => 'dashboard',
            'children' => [],
        ],
        [
            'label' => 'จัดการเอกสาร',
            'icon' => '<i class="fas fa-file-word"></i>',
            'url' => url('/collabora'),
            'key' => 'page_collabora',
            'children' => [],
        ],
    ];
@endphp

@include('theme.sidebar', ['menus' => $menus, 'active' => $active])
