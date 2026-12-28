/**
 * ==============================================================================
 * ไฟล์: student_verify_add.js
 * ที่ตั้ง: public/js/student/student_verify_add.js
 * หน้าที่: โมดูลเครื่องยนต์ตรวจสอบความถูกต้องของข้อมูลนักศึกษาและโครงงาน (Verification Engine)
 *         แยกตรรกะตรวจจับข้อมูลผิดปกติออกจากไฟล์แสดงผล (DOM Renderer)
 *         ตรวจจับทั้ง:
 *           1. รหัสนักศึกษาซ้ำในไฟล์ (Duplicate ID)
 *           2. รหัสไม่ครบ 10 หลัก (Invalid Length)
 *           3. รหัสไม่ใช่สาขา 04101 (Not CS Major)
 *           4. ไม่มีชื่อหัวข้อโครงงาน (Missing Title - ต้องมีไทยหรืออังกฤษอย่างน้อย 1 ภาษา)
 *           5. สหกิจศึกษาไม่ระบุสถานที่ฝึกงาน/บริษัท (Coop Missing Company)
 *           6. ไม่พบชื่ออาจารย์ที่ปรึกษา/กรรมการในระบบ (Unmatched Teacher/Officer)
 *           7. กลุ่มโครงงานที่มีสมาชิกข้อมูลผิดปกติ
 * ==============================================================================
 */

(function (window) {
    'use strict';

    const StudentVerify = {
        /**
         * ค้นหาอาจารย์/เจ้าหน้าที่จากฐานข้อมูลในระบบ (window.TEACHERS_LIST)
         * @param {string} name - ชื่อที่ต้องการค้นหา
         * @param {string|null} roleFilter - กรองเฉพาะบทบาท เช่น 'teacher', 'officer' หรือ null (เอาทั้งหมด)
         * @returns {Object|null}
         */
        findTeacher: function (name, roleFilter) {
            if (!name || !window.TEACHERS_LIST || !Array.isArray(window.TEACHERS_LIST)) return null;
            const clean = String(name).replace(/\s+/g, ' ').trim().toLowerCase();
            if (!clean || clean === '-' || clean === 'ไม่มี') return null;

            // ตรวจสอบบทบาท (รองรับทั้ง string เดียว หรือ array)
            const matchesRole = function (t) {
                if (!roleFilter) return true;
                if (Array.isArray(roleFilter)) return roleFilter.includes(t.role);
                return t.role === roleFilter;
            };

            // ฟังก์ชันตัดคำนำหน้า เช่น ผศ.ดร., ดร., อาจารย์, นาย, นาง, นางสาว
            const stripPrefix = function (str) {
                return str.replace(/^(ผศ\.ดร\.|รศ\.ดร\.|ศ\.ดร\.|ผศ\.|รศ\.|ศ\.|ดร\.|อ\.|อาจารย์|นาย|นาง|นางสาว|น\.ส\.)\s*/i, '').trim();
            };

            const cleanNoPrefix = stripPrefix(clean);

            // 1. ค้นหาแบบชื่อตรงกัน 100%
            let found = window.TEACHERS_LIST.find(function (t) {
                if (!matchesRole(t)) return false;
                const tName = (t.name || '').replace(/\s+/g, ' ').trim().toLowerCase();
                return tName === clean;
            });
            if (found) return found;

            // 2. ค้นหาแบบตัดคำนำหน้าออก
            if (cleanNoPrefix.length >= 3) {
                found = window.TEACHERS_LIST.find(function (t) {
                    if (!matchesRole(t)) return false;
                    const tNoPrefix = stripPrefix((t.name || '').toLowerCase());
                    return tNoPrefix === cleanNoPrefix || tNoPrefix.includes(cleanNoPrefix) || cleanNoPrefix.includes(tNoPrefix);
                });
                if (found) return found;
            }

            return null;
        },

        /**
         * 1. ตรวจสอบว่าเป็นรหัสนักศึกษาสาขาวิทยาการคอมพิวเตอร์ (รหัสสาขา 04101) หรือไม่
         * โครงสร้างรหัส ม.แม่โจ้ 10 หลัก: [ปี 2 หลัก][รหัสสาขา 5 หลัก '04101'][ลำดับ 3 หลัก]
         * ตัวอย่าง: 6604101356 -> 66 + 04101 + 356
         * @param {string|number} studentId
         * @returns {boolean}
         */
        isCsMajor: function (studentId) {
            if (!studentId) return false;
            const sid = String(studentId).trim();
            if (sid.length !== 10) return false;
            return sid.substring(2, 7) === '04101';
        },

        /**
         * 2. ตรวจสอบความถูกต้องของรูปแบบรหัสนักศึกษา (ต้องเป็นตัวเลข 10 หลัก)
         * @param {string|number} studentId
         * @returns {boolean}
         */
        isValidIdFormat: function (studentId) {
            if (!studentId) return false;
            const sid = String(studentId).trim();
            return /^\d{10}$/.test(sid);
        },

        /**
         * 3. ตรวจสอบความผิดปกติของนักศึกษาเป็นรายบุคคล (Single Student Verification)
         * แยกเป็น 2 ระดับ:
         * - severity: 'critical' (ข้อมูลสูญหาย/ผิดพลาดร้ายแรง — ห้ามอัปโหลด)
         * - severity: 'warning'  (ผิดปกติเล็กน้อย — ยังบันทึกได้)
         * @param {Object} student - ออบเจ็กต์ข้อมูลนักศึกษา { student_id, name, email, ... }
         * @returns {Array} รายการปัญหาที่พบ (ถ้าไม่มีปัญหาจะได้อาเรย์ว่าง)
         */
        verifyStudent: function (student) {
            if (!student) return [];
            const sid = String(student.student_id || '').trim();
            const sName = String(student.name || '').trim();
            const sEmail = String(student.email || '').trim();
            const issues = [];

            // 3.1 ตรวจรหัสนักศึกษาว่างเปล่า (Critical — ห้ามนำเข้า)
            if (!sid) {
                issues.push({
                    code: 'missing_student_id',
                    severity: 'critical',
                    badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-ban me-1"></i>ไม่มีรหัสนักศึกษา</span>',
                    desc: 'ไม่พบรหัสนักศึกษาในแถวข้อมูลนี้ (ข้อมูลสูญหาย — ไม่สามารถอัปโหลดได้)'
                });
            } else if (!this.isValidIdFormat(sid)) {
                // 3.2 ตรวจรูปแบบรหัส 10 หลัก (Critical — ห้ามนำเข้า)
                const len = sid.length;
                issues.push({
                    code: 'invalid_format',
                    severity: 'critical',
                    badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-exclamation-triangle me-1"></i>รหัสไม่ครบ 10 หลัก</span>',
                    desc: 'รหัสตรวจพบ ' + len + ' หลัก "' + sid + '" (ต้องเป็นตัวเลข 10 หลัก)'
                });
            } else if (!this.isCsMajor(sid)) {
                // 3.3 ตรวจรหัสสาขาวิชา 04101 (Warning — ยังบันทึกได้ เผื่อรหัสพิเศษ/ต่างสาขา)
                const detectedCode = sid.length >= 7 ? sid.substring(2, 7) : sid;
                issues.push({
                    code: 'major_mismatch',
                    severity: 'warning',
                    badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-exclamation-circle me-1"></i>ไม่ใช่สาขา 04101</span>',
                    desc: 'รหัสสาขาเป็น <strong class="text-warning-emphasis">"' + detectedCode + '"</strong> (ปกติเป็น 04101 วท.บ. วิทยาการคอมพิวเตอร์)'
                });
            }

            // 3.4 ตรวจชื่อ-นามสกุลนักศึกษาว่างเปล่า (Critical — ห้ามนำเข้า)
            if (!sName) {
                issues.push({
                    code: 'missing_student_name',
                    severity: 'critical',
                    badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-user-times me-1"></i>ไม่มีชื่อ-นามสกุล</span>',
                    desc: 'ชื่อ-นามสกุลนักศึกษาว่างเปล่า (ข้อมูลสูญหาย — ไม่สามารถอัปโหลดได้)'
                });
            }

            // 3.5 ตรวจรูปแบบอีเมลเมื่อมีการระบุไว้ (Warning — ยังบันทึกได้)
            if (sEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(sEmail)) {
                issues.push({
                    code: 'invalid_email',
                    severity: 'warning',
                    badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-envelope me-1"></i>รูปแบบอีเมลไม่ถูกต้อง</span>',
                    desc: 'อีเมล "' + sEmail + '" ไม่ถูกต้องตามรูปแบบมาตรฐาน'
                });
            }

            return issues;
        },

        /**
         * 4. ตรวจสอบความผิดปกติของกลุ่มโครงงาน (Project Verification)
         * @param {Object} project - ออบเจ็กต์กลุ่มโครงงาน
         * @param {number} idx - Index ลำดับกลุ่ม
         * @param {string|number|null} defaultYear - ปีการศึกษาค่าเริ่มต้นของไฟล์ (ถ้ามี)
         * @returns {Object} { hasAnomaly: boolean, hasCritical: boolean, issues: Array }
         */
        verifyProject: function (project, idx, defaultYear) {
            if (!project) return { hasAnomaly: false, hasCritical: false, issues: [] };
            const self = this;
            const issues = [];
            const isCoop = (project.type === 'coop');

            // 4.1 ตรวจสอบชื่อโครงงาน: ต้องมีภาษาไทย (title_th) หรือภาษาอังกฤษ (title_en) อย่างน้อย 1 ภาษา (Critical)
            const titleTh = (project.title_th || '').trim();
            const titleEn = (project.title_en || '').trim();
            if (!titleTh && !titleEn) {
                issues.push({
                    code: 'missing_title',
                    severity: 'critical',
                    badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-heading me-1"></i>ไม่มีชื่อโครงงาน</span>',
                    desc: 'ยังไม่ได้ระบุชื่อโครงงานทั้งภาษาไทยและอังกฤษ (ไม่สามารถอัปโหลดได้)'
                });
            }

            // 4.2 ตรวจสอบปีการศึกษาเมื่อมีการระบุในออบเจ็กต์หรือระดับไฟล์ (Critical)
            if (project.project_year !== undefined || (defaultYear !== undefined && defaultYear !== null && String(defaultYear).trim() !== '')) {
                const yr = String(project.project_year !== undefined ? project.project_year : defaultYear).trim();
                if (!/^25\d{2}$/.test(yr)) {
                    issues.push({
                        code: 'invalid_project_year',
                        severity: 'critical',
                        badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-calendar-times me-1"></i>ปีการศึกษาไม่ถูกต้อง</span>',
                        desc: 'ปีการศึกษา "' + (yr || 'ว่างเปล่า') + '" ไม่ใช่ พ.ศ. 4 หลัก (เช่น 2569)'
                    });
                }
            }

            // 4.3 ตรวจสอบสมาชิกกลุ่มโครงงาน: ต้องมีสมาชิกอย่างน้อย 1 คน (Critical)
            if (Array.isArray(project.members) && project.members.length === 0) {
                issues.push({
                    code: 'empty_members',
                    severity: 'critical',
                    badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-users-slash me-1"></i>ไม่มีสมาชิกในกลุ่ม</span>',
                    desc: 'กลุ่มโครงงานนี้ไม่มีรายชื่อนักศึกษาสมาชิกอยู่เลย (0 คน)'
                });
            }

            // 4.4 ตรวจสอบสหกิจศึกษา: ต้องระบุสถานที่ฝึกงาน/บริษัท (Warning)
            if (isCoop) {
                const company = (project.company_name || '').trim();
                if (!company) {
                    issues.push({
                        code: 'coop_missing_company',
                        severity: 'warning',
                        badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-building me-1"></i>ไม่ระบุสถานที่ฝึกงาน</span>',
                        desc: 'เป็นวิชาสหกิจศึกษา แต่ยังไม่ได้ระบุชื่อบริษัทหรือสถานที่ฝึกงาน'
                    });
                }
            }

            // 4.5 ตรวจสอบอาจารย์ที่ปรึกษาประธาน (Warning — ยังบันทึกได้แล้วไปกำหนดเพิ่มภายหลัง)
            const presName = (project.advisor_president || '').trim();
            if (!presName || presName === '-') {
                issues.push({
                    code: 'missing_president',
                    severity: 'warning',
                    badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-user-times me-1"></i>ไม่มีประธานที่ปรึกษา</span>',
                    desc: 'ยังไม่ได้ระบุประธานอาจารย์ที่ปรึกษาของกลุ่มโครงงานนี้'
                });
            } else {
                const foundPres = self.findTeacher(presName, 'teacher');
                if (!foundPres) {
                    issues.push({
                        code: 'unmatched_president',
                        severity: 'warning',
                        badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-user-slash me-1"></i>ไม่พบอาจารย์ประธานในระบบ</span>',
                        desc: 'ชื่อ <strong class="text-warning-emphasis">"' + presName + '"</strong> ไม่ตรงกับรายชื่ออาจารย์ในฐานข้อมูล'
                    });
                }
            }

            // 4.6 ตรวจสอบกรรมการ 1 (Warning)
            const com1Name = (project.advisor_committee_1 || '').trim();
            if (com1Name && com1Name !== '-') {
                const foundCom1 = self.findTeacher(com1Name, 'teacher');
                if (!foundCom1) {
                    issues.push({
                        code: 'unmatched_committee_1',
                        severity: 'warning',
                        badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-user-slash me-1"></i>ไม่พบกรรมการ 1 ในระบบ</span>',
                        desc: 'ชื่อ <strong class="text-warning-emphasis">"' + com1Name + '"</strong> ไม่ตรงกับรายชื่ออาจารย์ในฐานข้อมูล'
                    });
                }
            }

            // 4.7 ตรวจสอบกรรมการ 2 (Warning)
            const com2Name = (project.advisor_committee_2 || '').trim();
            if (com2Name && com2Name !== '-') {
                const foundCom2 = self.findTeacher(com2Name, 'teacher');
                if (!foundCom2) {
                    issues.push({
                        code: 'unmatched_committee_2',
                        severity: 'warning',
                        badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-user-slash me-1"></i>ไม่พบกรรมการ 2 ในระบบ</span>',
                        desc: 'ชื่อ <strong class="text-warning-emphasis">"' + com2Name + '"</strong> ไม่ตรงกับรายชื่ออาจารย์ในฐานข้อมูล'
                    });
                }
            }

            return {
                hasAnomaly: issues.length > 0,
                hasCritical: issues.some(function (i) { return i.severity === 'critical'; }),
                issues: issues
            };
        },

        /**
         * 5. สแกนตรวจสอบข้อมูลทั้งหมด (Full Data Scan)
         * แยกผลลัพธ์เป็น 2 กลุ่ม:
         * - warningList  (anomaliesList): ผิดปกติเล็กน้อย — ยังบันทึกได้
         * - criticalList: ข้อมูลสูญหาย / ผิดพลาดร้ายแรง — ห้ามนำเข้า
         * @param {Object} data - ข้อมูลภาพรวม { students, projects, summary, ... }
         * @returns {Object}
         */
        scanAll: function (data) {
            const self = this;
            const warningList = [];
            const criticalList = [];
            const duplicateMap = {};
            let studentCount = 0;
            let projectCount = 0;

            if (!data) {
                return {
                    anomaliesList: [],
                    warningList: [],
                    criticalList: [],
                    totalCount: 0,
                    warningCount: 0,
                    criticalCount: 0,
                    studentCount: 0,
                    projectCount: 0
                };
            }

            const defaultYear = data.academic_year || (data.summary && data.summary.academic_year) || null;

            // ------------------------------------------------------------------
            // 5.1 สแกนความผิดปกติระดับ "กลุ่มโครงงาน" (Project-level)
            // ------------------------------------------------------------------
            if (data.projects && data.projects.length > 0) {
                data.projects.forEach(function (p, pIdx) {
                    const pVerify = self.verifyProject(p, pIdx, defaultYear);
                    if (pVerify.hasAnomaly) {
                        const isCoop = (p.type === 'coop');
                        const projTitle = (p.title_th || p.title_en || '').trim() || '<span class="text-danger fst-italic">ไม่มีชื่อโครงงาน</span>';
                        const projNo = p.project_no !== undefined && p.project_no !== null ? p.project_no : (pIdx + 1);
                        const warnIssues = pVerify.issues.filter(function (i) { return i.severity !== 'critical'; });
                        const critIssues = pVerify.issues.filter(function (i) { return i.severity === 'critical'; });

                        if (warnIssues.length > 0) {
                            projectCount++;
                            warningList.push({
                                target_type: 'project',
                                project_idx: pIdx,
                                project_no: projNo,
                                project_type: p.type,
                                project_type_label: isCoop ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ',
                                title: projTitle,
                                issues: warnIssues
                            });
                        }
                        if (critIssues.length > 0) {
                            criticalList.push({
                                target_type: 'project',
                                project_idx: pIdx,
                                project_no: projNo,
                                project_type: p.type,
                                project_type_label: isCoop ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ',
                                title: projTitle,
                                issues: critIssues
                            });
                        }
                    }
                });
            }

            // ------------------------------------------------------------------
            // 5.2 สแกนความผิดปกติระดับ "นักศึกษา" (Student-level)
            // ------------------------------------------------------------------
            const existingHistoryMap = {};
            if (Array.isArray(data.existing_history)) {
                data.existing_history.forEach(function (h) {
                    if (h && h.student_id) {
                        existingHistoryMap[String(h.student_id).trim()] = h;
                    }
                });
            }

            const studentsList = Array.isArray(data.students)
                ? data.students
                : Object.values(data.students || {});

            studentsList.forEach(function (s, sIdx) {
                const sid = String(s.student_id || '').trim();
                const studentIssues = self.verifyStudent(s);

                // แจ้งเตือนนักศึกษาที่ถูกนำเข้ากลุ่มใหม่และมีประวัติโครงงานเดิมในระบบ (ระดับ warning — ยังนำเข้าได้)
                const hasProjectInCsv = (s.status_student !== 'no_project' && !!s.project_no);
                const hist = sid ? existingHistoryMap[sid] : null;
                if (hasProjectInCsv && hist) {
                    const oldTitles = Array.isArray(hist.projects) && hist.projects.length > 0
                        ? hist.projects.map(function (pr) { return pr.title_th || pr.title_en || 'โครงงานเดิม'; }).join(', ')
                        : 'โครงงานเดิมในระบบ';
                    let histDesc = '';
                    if (hist.action_category === 'active_will_cancel') {
                        histDesc = 'มีโครงงานเดิมค้างอยู่ (' + oldTitles + ') — หากนำเข้า โครงงานเดิมจะถูกปรับเป็นยกเลิก และย้ายนักศึกษาไปโครงงานใหม่ (ปลดชื่อออกจากโครงงานเดิม)';
                    } else if (hist.action_category === 'completed_keep') {
                        histDesc = 'เคยผ่านการเรียนรู้อิสระ/สหกิจศึกษาเดิมแล้ว (' + oldTitles + ') — เพิ่มเข้าโครงงานใหม่โดยไม่กระทบโครงงานเดิม';
                    } else {
                        histDesc = 'ย้ายจากโครงงานเดิม (' + oldTitles + ') มาเข้าโครงงานใหม่นี้ (โครงงานเดิมจะบันทึกว่าถูกปลดออก)';
                    }
                    studentIssues.push({
                        code: 'existing_project_history',
                        severity: 'warning',
                        badge: '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5"><i class="fas fa-history me-1"></i>เคยมีโครงงานในระบบ</span>',
                        desc: histDesc
                    });
                }

                // ตรวจสอบรหัสนักศึกษาซ้ำในไฟล์ (Critical — ห้ามนำเข้าซ้ำ/ทับกัน)
                if (sid) {
                    if (!duplicateMap[sid]) {
                        duplicateMap[sid] = 1;
                    } else {
                        duplicateMap[sid]++;
                        studentIssues.push({
                            code: 'duplicate_id',
                            severity: 'critical',
                            badge: '<span class="badge bg-danger text-white px-2 py-0.5"><i class="fas fa-copy me-1"></i>รหัสซ้ำในไฟล์</span>',
                            desc: 'พบรหัสนักศึกษา "' + sid + '" ซ้ำกันในไฟล์ (ไม่สามารถอัปโหลดทับกันได้)'
                        });
                    }
                }

                const warnIssues = studentIssues.filter(function (i) { return i.severity !== 'critical'; });
                const critIssues = studentIssues.filter(function (i) { return i.severity === 'critical'; });
                const groupLabel = (s.status_student === 'no_project' || !s.project_no)
                    ? 'ยังไม่มีกลุ่ม'
                    : (s.type === 'coop' ? 'สหกิจศึกษา' : 'การเรียนรู้อิสระ');

                if (warnIssues.length > 0) {
                    studentCount++;
                    warningList.push({
                        target_type: 'student',
                        student_idx: sIdx,
                        student_id: s.student_id || '',
                        nickname: s.nickname || '',
                        name: s.name || '',
                        group: groupLabel,
                        issues: warnIssues
                    });
                }
                if (critIssues.length > 0) {
                    criticalList.push({
                        target_type: 'student',
                        student_idx: sIdx,
                        student_id: s.student_id || '',
                        nickname: s.nickname || '',
                        name: s.name || '',
                        group: groupLabel,
                        issues: critIssues
                    });
                }
            });

            return {
                anomaliesList: warningList,
                warningList: warningList,
                criticalList: criticalList,
                totalCount: warningList.length + criticalList.length,
                warningCount: warningList.length,
                criticalCount: criticalList.length,
                studentCount: studentCount,
                projectCount: projectCount
            };
        }
    };

    // ส่งออกเป็น Global Object
    window.StudentVerify = StudentVerify;
    window.isComputerScienceMajor = function (sid) {
        return StudentVerify.isCsMajor(sid);
    };

})(window);
