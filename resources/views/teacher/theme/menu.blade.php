{{-- resources/views/teacher/theme/menu.blade.php --}}
@php
    $active = $active_menu ?? '';

    $menus = [
        [
            'label' => 'หน้าหลัก',
            'icon' => '<i class="fas fa-th-large"></i>',
            'url' => url('/teacher'),
            'key' => 'dashboard',
            'children' => [],
        ],
        [
            'label' => 'ตรวจเอกสาร',
            'icon' => '<i class="fas fa-file-word"></i>',
            'url' => url('/teacher/document'),
            'key' => 'document',
            'children' => [],
        ],
    ];
@endphp

@include('theme.sidebar', ['menus' => $menus, 'active' => $active])
