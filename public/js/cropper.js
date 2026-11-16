
    // =========================================================
    //  ระบบอัปโหลดและตัดรูปโปรไฟล์ (Dropzone + Cropper 2-in-1)
    // =========================================================
    let cropper = null;
    let currentInputFile = null;
    let currentPreviewEl = null;
    let currentPlaceholderEl = null;
    let isOriginFromAccountSettings = false;
    let isCroppingApplied = false;

    // เคลียร์ค่า input file เพื่อให้สามารถเลือกรูปเดิมซ้ำได้เสมอ (เช่น เมื่อผู้ใช้กดผิดแล้วต้องการเลือกรูปเดิมอีกครั้ง)
    function clearFileInput() {
        const fileInput = currentInputFile || document.getElementById('profile_picture');
        if (fileInput) {
            fileInput.value = '';
        }
    }

    // ฟังก์ชันรีเซ็ตกลับไปหน้าต่าง Dropzone (เลือก/ลากวางรูป)
    function resetToDropzone() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        $('#dropzoneArea').show();
        $('#cropperArea').hide();
        $('#btnCropApply').hide();
        const cropImageEl = document.getElementById('cropImageSource');
        if (cropImageEl) {
            cropImageEl.src = '';
            cropImageEl.removeAttribute('src');
        }
    }

    // ฟังก์ชันเมื่อได้รับรูปภาพ (จากไฟล์ในเครื่อง, ลากวางจาก Google, หรือ Paste)
    function loadAndStartCropper(imageSource) {
        $('#dropzoneArea').hide();
        $('#cropperArea').show();
        $('#btnCropApply').show();

        const cropImageEl = document.getElementById('cropImageSource');
        cropImageEl.crossOrigin = 'anonymous'; // ป้องกันปัญหา CORS กรณีรูปจากภายนอก
        cropImageEl.src = imageSource;

        if (cropper) {
            cropper.destroy();
        }

        cropper = new Cropper(cropImageEl, {
            aspectRatio: 1, // บังคับสัดส่วน 1:1 (จัตุรัส/วงกลม)
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.95,
            restore: false,
            guides: true,
            center: true,
            highlight: false,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: false,
            checkCrossOrigin: true,
        });
    }

    // [บล็อก 1: เมื่อคลิกปุ่มกล้องถ่ายรูป -> เปิด Modal ขึ้นมาที่หน้า Dropzone ลากวางรูป]
    // ก่อนหน้า: ผู้ใช้คลิกปุ่มไอคอนกล้อง (ทั้งในหน้าจัดการข้อมูลทั่วไป และหน้าตั้งค่าบัญชีผู้ใช้งาน)
    // ทำงาน: ตรวจสอบว่าเรียกจากฟอร์มไหน กำหนด element เป้าหมาย แล้วสั่งเปิด #modalCropImage
    // ถัดไป: ผู้ใช้เลือกรูปหรือลากวางรูปเพื่อเข้าสู่กระบวนการตัดรูป
    $(document).on('click', '#btnTriggerUpload, #btnEditProfileTriggerUpload', function(e) {
        e.preventDefault();

        // ตรวจสอบบริบทว่าเปิดจาก Modal ตั้งค่าบัญชีส่วนตัว หรือจากหน้าฟอร์มปกติ
        if (this.id === 'btnEditProfileTriggerUpload') {
            isOriginFromAccountSettings = true;
            currentInputFile = document.getElementById('editProfileFileInput');
            currentPreviewEl = document.getElementById('editProfilePreview');
            currentPlaceholderEl = document.getElementById('editProfilePlaceholder');
        } else {
            isOriginFromAccountSettings = false;
            currentInputFile = document.getElementById('profile_picture');
            currentPreviewEl = document.getElementById('imagePreview');
            currentPlaceholderEl = document.getElementById('avatarPlaceholder');
        }

        clearFileInput(); // เคลียร์เพื่อให้พร้อมเลือกรูปใหม่หรือรูปเดิม
        resetToDropzone();

        const cropModalEl = document.getElementById('modalCropImage');
        if (cropModalEl) {
            let modalInstance = bootstrap.Modal.getInstance(cropModalEl);
            if (!modalInstance) {
                modalInstance = new bootstrap.Modal(cropModalEl);
            }
            modalInstance.show();
        }
    });

    // 2. ปุ่ม "เลือกรูปภาพจากเครื่อง" ใน Modal
    $(document).on('click', '#btnSelectLocalFile', function() {
        clearFileInput(); // เคลียร์ค่าก่อนเปิดกล่องเลือกไฟล์ เพื่อให้เลือกไฟล์รูปเดิมได้
        if (currentInputFile) {
            $(currentInputFile).trigger('click');
        } else {
            $('#profile_picture').trigger('click');
        }
    });

    // 3. ปุ่ม "เปลี่ยนรูปใหม่" ในหน้าจอ Cropper
    $(document).on('click', '#btnCropChangeImage', function() {
        clearFileInput(); // เคลียร์ค่ารูปเดิม
        resetToDropzone();
    });

    // ดักฟังการคลิกที่ input file เผื่อเปิดโดยตรง
    $(document).on('click', '#profile_picture, #editProfileFileInput, .image-crop', function() {
        this.value = ''; // รีเซ็ตค่าเสมอเมื่อถูกคลิก
    });

    // 4. ดักฟังการเลือกไฟล์ผ่าน File Dialog ปกติ
    $(document).on('change', '#profile_picture, #editProfileFileInput, .image-crop', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            alert('กรุณาเลือกไฟล์ที่เป็นรูปภาพ');
            clearFileInput();
            return;
        }

        const reader = new FileReader();
        reader.onload = function(event) {
            loadAndStartCropper(event.target.result);
        };
        reader.readAsDataURL(file);
    });

    // 5. ระบบ Drag & Drop: รองรับการลากรูปจาก Google / คอมพิวเตอร์มาวางในกล่อง Dropzone
    $(document).on('dragover dragenter', '#dropzoneArea', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('bg-white border-success shadow');
    });

    $(document).on('dragleave drop', '#dropzoneArea', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('bg-white border-success shadow');
    });

    $(document).on('drop', '#dropzoneArea', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const dt = e.originalEvent.dataTransfer;

        // กรณีที่ 1: ลากไฟล์ภาพมาจากในเครื่องคอมพิวเตอร์
        if (dt.files && dt.files.length > 0) {
            const file = dt.files[0];
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    loadAndStartCropper(event.target.result);
                };
                reader.readAsDataURL(file);
            } else {
                alert('กรุณาวางไฟล์ที่เป็นรูปภาพเท่านั้น');
            }
            return;
        }

        // กรณีที่ 2: ลากรูปภาพมาจากหน้าเว็บ (เช่น ลากรูปจาก Google Images)
        const html = dt.getData('text/html');
        if (html) {
            const regex = /src=["'](.*?)["']/i;
            const match = regex.exec(html);
            if (match && match[1]) {
                loadAndStartCropper(match[1]);
                return;
            }
        }

        // หรือดึงจาก URL ตรงๆ
        const url = dt.getData('text/uri-list') || dt.getData('text/plain');
        if (url && url.match(/\.(jpeg|jpg|gif|png|webp)($|\?)/i)) {
            loadAndStartCropper(url);
            return;
        }

        alert('ไม่สามารถอ่านรูปภาพนี้ได้ กรุณาลากไฟล์รูปภาพ หรือกดปุ่มเลือกรูปภาพจากเครื่องครับ');
    });

    // เมื่อปิด Modal ให้ล้างข้อมูลหน่วยความจำ
    $(document).on('hidden.bs.modal', '#modalCropImage', function () {
        resetToDropzone();
    });

    // ปุ่มควบคุมหมุนและซูม
    $(document).on('click', '#btnCropRotateLeft', function() {
        if (cropper) cropper.rotate(-90);
    });
    $(document).on('click', '#btnCropRotateRight', function() {
        if (cropper) cropper.rotate(90);
    });
    $(document).on('click', '#btnCropZoomIn', function() {
        if (cropper) cropper.zoom(0.1);
    });
    $(document).on('click', '#btnCropZoomOut', function() {
        if (cropper) cropper.zoom(-0.1);
    });
    $(document).on('click', '#btnCropReset', function() {
        if (cropper) cropper.reset();
    });

    // เมื่อกดปุ่ม "ใช้รูปนี้" -> บีบอัดภาพเหลือ 200x200 px (3-5 KB) และผูกไฟล์เข้ากับฟอร์มเพื่อบันทึก
    $(document).on('click', '#btnCropApply', function() {
        if (!cropper) return;

        let canvas;
        try {
            canvas = cropper.getCroppedCanvas({
                width: 200,
                height: 200,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'medium',
            });
        } catch (err) {
            console.error('Error getting cropped canvas:', err);
            alert('ไม่สามารถประมวลผลรูปภาพนี้ได้ (อาจติดระบบรักษาความปลอดภัย CORS ของเว็บต้นทาง) กรุณาบันทึกรูปลงเครื่องแล้วเลือกใหม่อีกครั้งครับ');
            return;
        }

        if (!canvas) {
            alert('เกิดข้อผิดพลาดในการตัดรูปภาพ กรุณาลองใหม่อีกครั้ง');
            return;
        }

        try {
            canvas.toBlob(function(blob) {
                if (!blob) {
                    alert('ไม่สามารถสร้างไฟล์รูปภาพได้ กรุณาลองใหม่อีกครั้ง');
                    return;
                }

                console.log('ขนาดไฟล์รูปหลังบีบอัด:', (blob.size / 1024).toFixed(2) + ' KB');

                const fileName = 'avatar_' + Date.now() + '.jpg';
                const croppedFile = new File([blob], fileName, { type: 'image/jpeg' });

                // ผูกไฟล์รูปที่ตัดแล้วเข้าไปยัง input file ของฟอร์ม เพื่อให้ตอนกด Submit ส่งไปบันทึกลง public/profile_image
                const fileInput = currentInputFile || document.getElementById('profile_picture');

                if (fileInput) {
                    try {
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(croppedFile);
                        fileInput.files = dataTransfer.files;
                        console.log('✅ ผูกไฟล์รูปเข้ากับ input สำเร็จ:', fileInput.files[0].name, (fileInput.files[0].size / 1024).toFixed(2) + ' KB');
                    } catch (dtErr) {
                        console.warn('DataTransfer error:', dtErr);
                    }
                }

                // นำรูปไปแสดงตัวอย่างในวงกลมหน้าฟอร์มทันที
                const previewUrl = canvas.toDataURL('image/jpeg', 0.6);
                const preview = currentPreviewEl || document.getElementById('imagePreview');
                const placeholder = currentPlaceholderEl || document.getElementById('avatarPlaceholder');
                if (preview) {
                    preview.src = previewUrl;
                    preview.style.display = 'block';
                }
                if (placeholder) {
                    placeholder.style.display = 'none';
                }

                // นำรูปไปใส่ในฟอร์มสำเร็จ: ยกเลิกสถานะลบรูป และแสดงปุ่ม "ล้างรูปภาพ"
                const removePicInput = document.getElementById('remove_profile_picture');
                const clearWrap = document.getElementById('clearPictureWrapper');
                if (removePicInput) removePicInput.value = '0';
                if (clearWrap) clearWrap.style.display = 'block';

                // สำหรับ Modal ตั้งค่าบัญชีผู้ใช้งาน (modalEditProfile)
                const editProfileRemovePic = document.getElementById('editProfileRemovePic');
                const editProfileClearPicWrapper = document.getElementById('editProfileClearPicWrapper');
                if (editProfileRemovePic) editProfileRemovePic.value = '0';
                if (editProfileClearPicWrapper) editProfileClearPicWrapper.style.display = 'block';

                // ปิด Modal ตัดรูป
                isCroppingApplied = true;
                const cropModalEl = document.getElementById('modalCropImage');
                if (cropModalEl) {
                    const modalInstance = bootstrap.Modal.getInstance(cropModalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                }
            }, 'image/jpeg', 0.6);
        } catch (toBlobErr) {
            console.error('Error in toBlob:', toBlobErr);
            alert('ไม่สามารถประมวลผลรูปภาพได้ เนื่องจากติดระบบ CORS ของภาพต้นทาง กรุณาบันทึกรูปลงเครื่องก่อนแล้วเลือกไฟล์ครับ');
        }
    });


    // =========================================================
    //  ระบบคลิกดูรูปโปรไฟล์ขนาดใหญ่ (View Full Image)
    // =========================================================
    $(document).on('click', '#avatarContainer, #imagePreview, .view-image-trigger', function(e) {
        // หา URL ของรูปภาพ
        let imgSrc = '';

        if ($(this).is('img')) {
            imgSrc = $(this).attr('src');
        } else if ($(this).find('img').length > 0) {
            imgSrc = $(this).find('img').attr('src');
        } else {
            const preview = document.getElementById('imagePreview');
            if (preview) imgSrc = preview.src;
        }

        // ถ้าไม่มีรูป หรือเป็นค่าว่าง / ค่า placeholder '#' ไม่ต้องเปิด
        if (!imgSrc || imgSrc.includes('#') || imgSrc.trim() === '') {
            return;
        }

        const viewImageEl = document.getElementById('viewImageTarget');
        const viewModalEl = document.getElementById('modalViewImage');

        if (viewImageEl && viewModalEl) {
            viewImageEl.src = imgSrc;
            let viewModal = bootstrap.Modal.getInstance(viewModalEl);
            if (!viewModal) {
                viewModal = new bootstrap.Modal(viewModalEl);
            }
            viewModal.show();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        // ระบบปุ่ม "ล้างรูปภาพ" (ซ่อนรูปบนหน้าจอ และส่งค่าไปลบในตารางตอนกดบันทึกการแก้ไข)
        const btnClearPicture = document.getElementById('btnClearPicture');
        const clearPictureWrapper = document.getElementById('clearPictureWrapper');
        const removePictureInput = document.getElementById('remove_profile_picture');
        const imagePreview = document.getElementById('imagePreview');
        const avatarPlaceholder = document.getElementById('avatarPlaceholder');
        const fileInput = document.getElementById('profile_picture');

        if (btnClearPicture) {
            btnClearPicture.addEventListener('click', function(e) {
                e.preventDefault();

                // ตั้งค่าแจ้งให้ Controller ทราบว่าตอนกดเซฟให้ลบรูปในตารางออก
                if (removePictureInput) removePictureInput.value = '1';
                if (fileInput) fileInput.value = '';

                // สลับ UI บนหน้าจอให้เห็นว่ารูปถูกล้างออกแล้ว
                if (imagePreview) {
                    imagePreview.src = '#';
                    imagePreview.style.display = 'none';
                }
                if (avatarPlaceholder) {
                    avatarPlaceholder.style.display = 'block';
                }
                if (clearPictureWrapper) {
                    clearPictureWrapper.style.display = 'none';
                }
            });
        }

        // [บล็อกล้างรูปภาพสำหรับ Modal ตั้งค่าบัญชีผู้ใช้]
        // ก่อนหน้า: ผู้ใช้เปิด Modal ตั้งค่าบัญชีและมีรูปภาพเดิมอยู่แล้ว
        // ทำงาน: รีเซ็ต preview ซ่อนรูป แสดง placeholder ไอคอนคน และตั้งค่า remove_profile_picture = 1
        // ถัดไป: เมื่อกดยืนยันบันทึกข้อมูล Controller จะทำการลบไฟล์ออกจาก Disk และเซตฟิลด์ใน DB เป็น NULL
        const btnEditProfileClearPic = document.getElementById('btnEditProfileClearPic');
        const editProfileClearPicWrapper = document.getElementById('editProfileClearPicWrapper');
        const editProfileRemovePic = document.getElementById('editProfileRemovePic');
        const editProfilePreview = document.getElementById('editProfilePreview');
        const editProfilePlaceholder = document.getElementById('editProfilePlaceholder');
        const editProfileFileInput = document.getElementById('editProfileFileInput');

        if (btnEditProfileClearPic) {
            btnEditProfileClearPic.addEventListener('click', function(e) {
                e.preventDefault();
                if (editProfileRemovePic) editProfileRemovePic.value = '1';
                if (editProfileFileInput) editProfileFileInput.value = '';
                if (editProfilePreview) {
                    editProfilePreview.src = '#';
                    editProfilePreview.style.display = 'none';
                }
                if (editProfilePlaceholder) {
                    editProfilePlaceholder.style.display = 'flex';
                }
                if (editProfileClearPicWrapper) {
                    editProfileClearPicWrapper.style.display = 'none';
                }
            });
        }

        // [บล็อก 5: จัดการระดับ z-index เมื่อเปิด Modal ซ้อนกัน]
        // ก่อนหน้า: ผู้ใช้คลิกปุ่มกล้องขณะที่หน้าต่าง "ตั้งค่าบัญชีผู้ใช้งาน" เปิดอยู่แล้ว
        // ทำงาน: ยก z-index ของ #modalCropImage และ Backdrop ขึ้นเหนือ Modal เดิม เพื่อให้แสดงผลด้านหน้าชัดเจน
        // ถัดไป: ผู้ใช้สามารถลากวางรูป หรือคลิกเลือกรูปได้โดยไม่โดน Backdrop ทับ
        $('#modalCropImage').on('show.bs.modal', function() {
            if ($('#modalEditProfile').hasClass('show') || isOriginFromAccountSettings) {
                $(this).css('z-index', 1065);
                setTimeout(function() {
                    $('.modal-backdrop:last').css('z-index', 1060);
                }, 10);
            } else {
                $(this).css('z-index', '');
            }
        });

        // [บล็อก 6: เมื่อปิด Modal ตัดรูปภาพ (กดยกเลิก หรือปิดหน้าต่าง)]
        // ก่อนหน้า: ผู้ใช้กดกากบาท ปิดหน้าต่าง หรือยืนยันตัดรูปเสร็จ
        // ทำงาน: ตรวจสอบสถานะรูปภาพ และคืนค่าคลาส modal-open ให้ body เพื่อให้หน้าต่างตั้งค่าบัญชียังเลื่อนและใช้งานได้ปกติ
        // ถัดไป: ผู้ใช้กลับมาทำงานบนหน้าต่างเดิมได้อย่างต่อเนื่อง
        $('#modalCropImage').on('hidden.bs.modal', function() {
            const preview = currentPreviewEl || document.getElementById('imagePreview');
            const hasRealPicture = preview && preview.style.display !== 'none' && preview.src && !preview.src.includes('#');

            // หากเพิ่งกดยืนยันใช้รูปภาพ (isCroppingApplied) ให้คงไฟล์ที่ผูกไว้ใน input ห้ามเคลียร์ทิ้ง
            if (isCroppingApplied) {
                isCroppingApplied = false;
            } else {
                if (!hasRealPicture) {
                    // ไม่มีรูปจริง (เป็นเงาคน) เคลียร์ไฟล์และซ่อนปุ่มล้างรูปภาพ
                    clearFileInput();
                    if (clearPictureWrapper) clearPictureWrapper.style.display = 'none';
                } else {
                    // มีรูปเดิมอยู่แล้ว แต่เปิดมาแล้วกดยกเลิก (ไม่ได้ตัดรูปใหม่)
                    // ให้เคลียร์ input file ชั่วคราวเพื่อไม่ให้อัปโหลดไฟล์ดิบ
                    if (!preview.src.startsWith('data:image')) {
                        clearFileInput();
                    }
                }
            }

            // ถ้าเปิดมาจาก Modal ตั้งค่าบัญชีผู้ใช้งาน ให้คืนค่า scroll ให้ Modal เดิมยังคงทำงานได้ต่อเนื่อง
            if (isOriginFromAccountSettings || $('#modalEditProfile').hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });
    });

