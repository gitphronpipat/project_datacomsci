{{-- resources/views/admin/theme/menu.blade.php --}}
@php
    $active = $active_menu ?? '';

    $menus = [
        [
            'label' => 'หน้าหลัก',
            'icon' => '<i class="fas fa-chart-pie"></i>',
            'url' => url('/pc-csmju/admin/dashboard'),
            'key' => 'page_admin_dashboard',
            'children' => [],
        ],
        [
            'label' => 'จัดการข้อมูล',
            'icon' => '<i class="fas fa-user-plus"></i>',
            'url' => '',
            'key' => 'manage_data',
            'children' => [
                [
                    'icon' => '<i class="fas fa-chalkboard-teacher"></i>',
                    'label' => 'อาจารย์และเจ้าหน้าที่',
                    'url' => url('/pc-csmju'),
                    'key' => 'page_teacherandofficer',
                ],
                [
                    'icon' => '<i class="fas fa-user-graduate"></i>',
                    'label' => 'โครงงานและนักศึกษา',
                    'url' => url('/pc-csmju/admin/student'),
                    'key' => 'page_student',
                ],
            ],
        ],
        [
            'label' => 'จัดการ template  ',
            'icon' => '<i class="fas fa-file-word"></i>',
            'url' => '',
            'key' => 'manage_template_word',
            'children' => [
                [
                    'icon' => '<i class="fas fa-info-circle"></i>',
                    'label' => 'รายละเอียด template',
                    'url' => url('/pc-csmju/admin/infoword'),
                    'key' => 'page_template_info',
                ],
                [
                    'icon' => '<i class="fas fa-edit"></i>',
                    'label' => 'template',
                    'url' => url('/pc-csmju/admin/document'),
                    'key' => 'page_template_editor',
                ],
            ],
        ],
        [
            'label' => 'จัดการโครงงานอาจารย์และเจ้าหน้าที่',
            'icon' => '<i class="fas fa-tasks"></i>',
            'url' => '',
            'key' => 'manage_admin_projects',
            'children' => [
                [
                    'icon' => '<i class="fas fa-info-circle"></i>',
                    'label' => 'รายละเอียดโครงงาน',
                    'url' => url('/pc-csmju/admin/projects'),
                    'key' => 'page_admin_projects_info',
                ],
                [
                    'icon' => '<i class="fas fa-file-word"></i>',
                    'label' => 'ตรวจสอบเอกสารโครงงาน',
                    'url' => url('/pc-csmju/admin/projects/document'),
                    'key' => 'page_admin_collabora',
                ],
            ],
        ],
        [
            'label' => 'บันทึกประวัติการใช้งาน',
            'icon' => '<i class="fas fa-history"></i>',
            'url' => url('/pc-csmju/admin/logs'),
            'key' => 'page_log_info',
            'children' => [],
        ],
        [
            'label' => 'จัดการพื้นที่และล้างแคช',
            'icon' => '<i class="fas fa-broom"></i>',
            'url' => url('/pc-csmju/admin/storage'),
            'key' => 'page_storage_cleanup',
            'children' => [],
        ],
    ];
@endphp

@include('theme.sidebar', ['menus' => $menus, 'active' => $active])
