<style>
    /* ========================================================
     * บล็อกการจัดรูปแบบ: ป้ายหน้าที่เจ้าหน้าที่ (ดึงโทนสีคู่เดียวกับการ์ดสถิติในหน้าจัดกลุ่มโครงงาน)
     * • โครงงาน: พื้นฟ้าอ่อน #eff6ff, ขอบ #dbeafe, ตัวหนังสือ #334155, ไอคอนน้ำเงิน #2563eb
     * • สหกิจ: พื้นเขียวอ่อน #f0fdf4, ขอบ #bbf7d0, ตัวหนังสือ #334155, ไอคอนเขียว #16a34a
     * ======================================================== */
    .badge-duty-proj {
        background-color: #eff6ff !important;
        border: 1px solid #dbeafe !important;
        color: #334155 !important;
        font-size: 0.72rem !important;
        font-weight: 500 !important;
        padding: 0.35rem 0.55rem !important;
        border-radius: 6px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        line-height: 1 !important;
        margin-top: 3px !important;
    }
    .badge-duty-proj i {
        color: #2563eb !important;
        font-size: 0.78rem !important;
    }

    .badge-duty-coop {
        background-color: #f0fdf4 !important;
        border: 1px solid #bbf7d0 !important;
        color: #334155 !important;
        font-size: 0.72rem !important;
        font-weight: 500 !important;
        padding: 0.35rem 0.55rem !important;
        border-radius: 6px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        line-height: 1 !important;
        margin-top: 3px !important;
    }
    .badge-duty-coop i {
        color: #16a34a !important;
        font-size: 0.78rem !important;
    }
</style>

<section>
    <div class="container-fluid">
        <div class="row">
            <div class="page-heading mb-3 py-2">
                <div class="row align-items-center">
                    <div class="col-12 col-md-7 mb-2 mb-md-0">
                        <h3 class="m-0"><i class="fas fa-user-shield me-2"></i>จัดการข้อมูลอาจารย์และเจ้าหน้าที่</h3>
                        <p class="m-0 mt-1">จัดการบัญชีผู้ใช้ กำหนดสิทธิ์หน้าที่ และสถานะการใช้งานของอาจารย์และเจ้าหน้าที่ในระบบ</p>
                    </div>
                    <div class="col-12 col-md-5 text-md-end text-start">
                        <a href="{{ url('pc-csmju/admin/create') }}" class="btn btn-primary">
                            <i class="fas fa-plus"></i> เพิ่มข้อมูลอาจารย์&เจ้าหน้าที่
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">

            <form action="{{ url('admin') }}" method="post">
                @csrf
                <div class="card shadow-sm">
                    <div class="card-body px-2 px-md-4">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover align-middle dataTable">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="text-center" width="5%">ลำดับ</th>
                                        <th scope="col" class="text-center" width="8%">รูปภาพ</th>
                                        <th scope="col" class="text-center">ชื่อ-นามสกุล</th>
                                        <th scope="col" class="text-center">ชื่อผู้ใช้</th>
                                        <th scope="col" class="text-center">อีเมล / เบอร์โทร</th>
                                        <th scope="col" class="text-center" width="12%">สิทธิ์</th>
                                        <th scope="col" class="text-center" width="12%">สถานะ</th>
                                        <th scope="col" class="text-center" width="12%">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (!empty($admins) && count($admins) > 0)
                                        @foreach ($admins as $i => $a)
                                            @php
                                                // รองรับทั้งแบบ Eloquent Object และ Array ป้องกันข้อผิดพลาด
                                                $id = is_object($a) ? $a->id : $a['id'];
                                                $name = is_object($a) ? $a->name ?? '-' : $a['name'] ?? '-';
                                                $username = is_object($a) ? $a->username : $a['username'];
                                                $email = is_object($a) ? $a->email ?? '-' : $a['email'] ?? '-';
                                                $phone = is_object($a) ? $a->phone ?? '-' : $a['phone'] ?? '-';
                                                $role = is_object($a) ? $a->role : $a['role'];
                                                $status = is_object($a) ? $a->status : $a['status'];
                                                $duty = is_object($a) ? ($a->officer_duty ?? 'none') : ($a['officer_duty'] ?? 'none');
                                                $isTeacherAdmin = is_object($a) ? !empty($a->is_admin) : !empty($a['is_admin']);
                                                $profile_picture = is_object($a)
                                                    ? $a->profile_picture ?? null
                                                    : $a['profile_picture'] ?? null;

                                                if ($profile_picture && !str_contains($profile_picture, 'teacherandofficer')) { //ถ้ารูปมันมีคำว่า teacherandofficer ให้ยัด 'profile_image/teacherandofficer/ เข้าไป
                                                    $profile_picture = str_replace('profile_image/', 'profile_image/teacherandofficer/', $profile_picture);
                                                }
                                            @endphp
                                            <tr class="{{ $status == '0' ? 'table-row-inactive' : '' }}">
                                                <td class="text-center">{{ $i + 1 }}</td>
                                                <td class="text-center">
                                                    @if (!empty($profile_picture))
                                                        <img src="{{ asset($profile_picture) }}" alt="Profile"
                                                            class="rounded-circle view-image-trigger shadow-sm" width="40" height="40"
                                                            style="object-fit: cover; cursor: pointer;" title="คลิกเพื่อดูรูปขนาดใหญ่">
                                                    @else

                                                        <div class="rounded-circle bg-light d-inline-flex justify-content-center align-items-center text-muted"
                                                            style="width: 40px; height: 40px; border: 1px solid #dee2e6;">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <strong>{{ $name }}</strong>
                                                </td>
                                                <td>
                                                    <code>{{ $username }}</code>
                                                </td>
                                                <td>
                                                    <div><i class="far fa-envelope text-muted me-1"></i>
                                                        {{ $email }}</div>
                                                    <div><small class="text-muted"><i
                                                                class="fas fa-phone text-muted me-1"></i>
                                                            {{ $phone }}</small></div>
                                                </td>
                                                <td class="text-center" data-order="{{ $role }}_{{ $duty }}">
                                                    @if ($role === 'admin')
                                                        ผู้ดูแลระบบ
                                                    @elseif ($role === 'teacher')
                                                        {{ $isTeacherAdmin ? 'อาจารย์ (แอดมิน)' : 'อาจารย์' }}
                                                    @elseif ($role === 'officer')
                                                        <div>{{ $isTeacherAdmin ? 'เจ้าหน้าที่ (แอดมิน)' : 'เจ้าหน้าที่' }}</div>
                                                        @if ($duty === 'project')
                                                            <span class="badge-duty-proj">
                                                                <i class="fas fa-project-diagram"></i>การเรียนรู้อิสระ
                                                            </span>
                                                        @elseif ($duty === 'coop')
                                                            <span class="badge-duty-coop">
                                                                <i class="fas fa-building"></i>สหกิจศึกษา
                                                            </span>
                                                        @endif
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="text-center" data-order="{{ $status }}" data-search="{{ $status == '1' ? 'ใช้งานปกติ' : 'ปิดใช้งาน' }}">
                                                    {{-- อิงตามตาราง admins: 1 = ใช้งานปกติ, 0 = ปิดใช้งาน พร้อมแจ้งเตือนยืนยันก่อนเปลี่ยน --}}
                                                    @if ($status == '1')
                                                        <a href="javascript:void(0)"
                                                            class="btn btn-sm btn-outline-success"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalConfirmAction"
                                                            data-title="ยืนยันการปิดใช้งาน?"
                                                            data-message="คุณต้องการปิดการใช้งานบัญชี <b style='font-size: 18px;' >'{{ $name }}'</b>  <br>ผู้ใช้จะไม่สามารถเข้าสู่ระบบได้ชั่วคราว"
                                                            data-url="{{ url('pc-csmju/admin/status/' . $id . '/0') }}"
                                                            data-btn-text="ปิดใช้งาน"
                                                            data-btn-class="btn-danger"
                                                            data-icon="fas fa-ban"
                                                            data-icon-box="bg-danger-subtle text-danger"
                                                            title="คลิกเพื่อปิดใช้งาน">
                                                            <i class="fas fa-check-circle me-1"></i> ใช้งานปกติ
                                                        </a>
                                                    @else
                                                        <a href="javascript:void(0)"
                                                            class="btn btn-sm btn-outline-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalConfirmAction"
                                                            data-title="ยืนยันการเปิดใช้งาน?"
                                                            data-message="คุณต้องการเปิดใช้งานบัญชี <b style='font-size: 18px;' >'{{ $name }}'</b>"
                                                            data-url="{{ url('pc-csmju/admin/status/' . $id . '/1') }}"
                                                            data-btn-text="เปิดใช้งาน"
                                                            data-btn-class="btn-success"
                                                            data-icon="fas fa-check-circle"
                                                            data-icon-box="bg-success-subtle text-success"
                                                            title="คลิกเพื่อเปิดใช้งาน">
                                                            <i class="fas fa-ban me-1"></i> ปิดใช้งาน
                                                        </a>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <div class="btn-group" role="group">
                                                        {{-- บัญชีแอดมิน และเจ้าหน้าที่ทั่วไป (ไม่มีสิทธิ์) จะไม่มีปุ่มสวมสิทธิ์เข้าสู่ระบบ --}}
                                                        @if($id != session('id') && $role !== 'admin' && !($role === 'officer' && ($duty === 'none' || empty($duty))))
                                                            {{-- ก่อนหน้า: ปุ่มสวมสิทธิ์เข้าใช้งานในฐานะอาจารย์/เจ้าหน้าที่ --}}
                                                            {{-- ทำงาน: เปลี่ยนไอคอนเป็นรูปคนสวมสิทธิ์ (fa-user-secret) --}}
                                                            <a href="{{ route('admin.impersonate', ['type' => 'admin_user', 'id' => $id]) }}"
                                                                class="btn btn-tranfrom btn-sm" 
                                                                title="เข้าใช้งานในฐานะ {{ $name }}">
                                                                <i class="fas fa-user-secret"></i>
                                                            </a>
                                                        @endif
                                                        <a href="{{ url('pc-csmju/admin/edit/' . $id) }}"
                                                            class="btn btn-warning btn-sm" title="แก้ไข">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="#" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalDel" 
                                                            data-url="{{ url('pc-csmju/admin/del/' . $id) }}" 
                                                            data-name="{{ $name }}" 
                                                            class="btn btn-danger btn-sm" title="ลบ">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>



