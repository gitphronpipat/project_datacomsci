# คู่มือขั้นตอนการอัปขึ้นเซิร์ฟเวอร์จริง (CS-DocProject — Production)

เอกสารนี้สรุปขั้นตอนทั้งหมดตั้งแต่เตรียมโค้ดบนเครื่องตัวเอง → ติดตั้งครั้งแรกบนเซิร์ฟเวอร์ → อัปเดตโค้ดรอบถัดไป และวิธีแก้ปัญหาฉุกเฉิน

---

## ส่วนที่ 1: บนเครื่องตัวเอง (Push โค้ดขึ้น GitHub สาขา `main`)

*(ทำในโฟลเดอร์โปรเจกต์ `datacomsci@mju664956` ก่อนอัปขึ้นเซิร์ฟเวอร์ทุกครั้ง)*

```powershell
git status
git add .
git commit -m "update: describe your changes here"
git push origin main
```

> **ข้อควรระวัง:** ห้ามใส่รหัสผ่านจริง (เช่น รหัสผ่าน SSH หรือ `MAIL_PASSWORD`) ลงในไฟล์ `.env.production.example` ก่อน Push ขึ้น GitHub

---

## ส่วนที่ 2: เข้าสู่เซิร์ฟเวอร์ผ่าน SSH

เปิด PowerShell บน Windows แล้วเชื่อมต่อไปยังเซิร์ฟเวอร์:

```powershell
ssh <USER>@<SERVER_IP>
```

* ถ้าเข้าครั้งแรกแล้วระบบถาม `yes/no` → พิมพ์ **`yes`** แล้วกด Enter
* **เปลี่ยนรหัสผ่านเริ่มต้นทันที (ทำครั้งแรก):**
  ```bash
  passwd
  ```

---

## ส่วนที่ 3: ติดตั้งครั้งแรกบนเซิร์ฟเวอร์ (ทำครั้งเดียว)

### 3.1 ดึงโค้ดและสร้างไฟล์ `.env`
```bash
git clone -b main https://github.com/gitphronpipat/project_datacomsci.git
cd project_datacomsci
git config core.fileMode false
cp .env.production.example .env
nano .env
```
* ใน `nano .env` แก้ค่า SMTP อีเมลจริง:
  * `MAIL_USERNAME=...`
  * `MAIL_PASSWORD=...`
  * `MAIL_FROM_ADDRESS="..."`
* ตรวจสอบค่าสำคัญ:
  * `APP_URL=https://projects.csmju.com`
  * `COLLABORA_URL=https://collabora.csmju.com`
  * `WOPI_HOST=https://projects.csmju.com`
  * `COLLABORA_INTERNAL_URL=http://collabora-online:9980`
  * `SESSION_DRIVER=file` และ `CACHE_STORE=file`
  * `SESSION_LIFETIME=10080` (7 วัน)
* บันทึกใน `nano`: กด **`Ctrl + O`** → **`Enter`** → **`Ctrl + X`**

### 3.2 ตั้งค่า `docker-compose.yml` สำหรับ Production
ใน `docker-compose.yml` เปิดส่วน `web:` และตั้งค่า Bind Mount (`.env`, `storage`, `document`, `profile_image`) ไว้เรียบร้อยแล้ว เหลือแค่สลับพอร์ตเฉพาะของเครื่อง Server 3 จุดด้วยคำสั่งนี้ (หรือแก้ผ่าน `nano docker-compose.yml` ก็ได้):
```bash
sed -i 's/- "9980:9980"/- "4011:9980"/' docker-compose.yml
sed -i 's/ssl.termination=false/ssl.termination=true/' docker-compose.yml
sed -i 's/- "5432:5432"/- "5435:5432"/' docker-compose.yml
docker compose config --quiet && echo "YAML OK"
```
*(เช็กให้ขึ้นคำว่า `YAML OK` ก่อนไปขั้นถัดไป)*

### 3.3 Build และเปิด Container + สร้างตารางฐานข้อมูล
```bash
docker compose up -d --build
```
รอจน Docker ทำงานครบทุกตัว (`docker ps` เห็น `csmju_web`, `collabora`, `pc_csmjudb`, `pgadmin-ui`) แล้วรันคำสั่งตั้งค่าครั้งแรก:
```bash
# 1. สร้างตารางทั้งหมดใน PostgreSQL
docker compose exec -T postgres-db psql -U admin66 -d pc_csmjudb < DB/postgres/create_postgres_tables.sql

# 2. รัน Laravel migration พื้นฐาน + ลิงก์ storage
docker compose exec web php artisan migrate --force
docker compose exec web php artisan storage:link

# 3. ตั้งสิทธิ์เขียนไฟล์ (ใช้ 0:33 บน Rootless Docker เพื่อให้ทั้ง git และ www-data เขียนได้)
docker compose exec web chown -R 0:33 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image
docker compose exec web chmod -R 775 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image

# 4. ล้างแคชและสร้างแคช Production ของ Laravel
docker compose exec web php artisan optimize:clear
docker compose exec web php artisan config:cache
docker compose exec web php artisan view:cache
```

---

## ส่วนที่ 4: เวลาอัปเดตโค้ดรอบถัดไป (บนเซิร์ฟเวอร์)

*(ไฟล์ `.env` และฐานข้อมูลจะอยู่ครบเหมือนเดิม ไม่ต้องตั้งใหม่)*

```bash
cd ~/project_datacomsci && \
git config core.fileMode false && \
git checkout -- docker-compose.yml storage/ && \
git checkout main && \
git pull origin main && \
git log -1 --oneline && \
sed -i 's/- "9980:9980"/- "4011:9980"/' docker-compose.yml && \
sed -i 's/ssl.termination=false/ssl.termination=true/' docker-compose.yml && \
sed -i 's/- "5432:5432"/- "5435:5432"/' docker-compose.yml && \
docker compose up -d --build && \
docker compose exec web chown -R 0:33 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image && \
docker compose exec web chmod -R 775 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image && \
docker compose exec web php artisan optimize:clear && \
docker compose exec web php artisan config:cache && \
docker compose exec web php artisan view:cache
```

> **หมายเหตุ:** การเชื่อมคำสั่งด้วย `&&` ช่วยให้หยุดทันทีหาก `git pull` ล้มเหลว (ป้องกัน Docker ไป Build โค้ดเก่าซ้ำ) และ `git config core.fileMode false` ป้องกัน `chmod -R 775` ทำให้ Git มองว่าไฟล์เปลี่ยนจน `git pull` ชนในรอบถัดไป

---

## ส่วนที่ 5: คำสั่งตรวจสอบและแก้ปัญหาฉุกเฉิน

| อาการ / สิ่งที่ต้องการตรวจ | คำสั่งที่ใช้ |
| :--- | :--- |
| **หน้าจอ `nano` ค้าง กดอะไรไม่ไป** (เผลอกด `Ctrl+S`) | กด **`Ctrl + Q`** เพื่อปลดล็อกหน้าจอ |
| **แก้ไฟล์ใน `nano` ผิดแล้วไม่อยากเซฟ** | กด **`Ctrl + X`** → กด **`N`** (No) |
| **รีเซ็ต `docker-compose.yml` กลับเป็นต้นฉบับ** | `git checkout -- docker-compose.yml` |
| **เช็กว่า Container ตัวไหนทำงานอยู่บ้าง** | `docker ps -a` |
| **ดู Log เว็บ Laravel / Collabora** | `docker compose logs -f web` หรือ `docker compose logs -f collabora-online` |
| **เช็ก PHP Extension `gd` และ `zip` ในเว็บ** | `docker compose exec web php -m \| grep -E "gd\|zip"` |

---

## ส่วนที่ 6: เช็กลิสต์ก่อนเปิดให้นักศึกษาจริงใช้งาน (Go-Live)

1. ทดสอบเปิดเว็บ `https://projects.csmju.com` และเปิดแก้ไขไฟล์ `.odt` ใน Collabora (`https://collabora.csmju.com`)
2. ทดสอบส่งอีเมลตั้งรหัสผ่าน / ลืมรหัสผ่าน (เช็กค่า `MAIL_*` ใน `.env`)
3. **สำคัญ:** ในไฟล์ `app/Http/Controllers/admin/Studentandprojectcontroller.php` อย่าลืมสลับรหัสผ่านนักศึกษาเริ่มต้นจาก `Hash::make($studentId)` กลับไปใช้ `Hash::make(Str::random(40))` เพื่อให้นักศึกษาตั้งรหัสผ่านเองผ่านลิงก์ในอีเมลอย่างปลอดภัย
4. **สำคัญ:** ในไฟล์ `app/Http/Controllers/admin/StorageCleanupController.php` อย่าลืมเปิดคอมเมนต์ `[PRODUCTION - เปิดกลับก่อนใช้งานจริง]` ทั้ง 4 จุด เพื่อจำกัดการล้างไฟล์เก่าและรูปโปรไฟล์เฉพาะโครงงาน/นักศึกษาที่จบหรือยกเลิกแล้วเท่านั้น

---

## ส่วนที่ 7: สรุปการตั้งค่า Production และสิ่งที่ปรับปรุงแล้ว

| หมวด | รายละเอียดที่ตั้งค่าไว้ | เหตุผล / ข้อควรรู้ |
| :--- | :--- | :--- |
| **PHP OPcache** (`Dockerfile`) | `opcache.enable=1`, `memory_consumption=128`, `interned_strings_buffer=16`, `max_accelerated_files=10000`, `validate_timestamps=0` | โหลดโค้ด Laravel เร็วขึ้น 3–5 เท่า และประหยัด RAM รวมเมื่อมีผู้ใช้พร้อมกันหลายคน |
| **Apache KeepAlive** (`Dockerfile`) | `KeepAlive On`, `KeepAliveTimeout 75`, `MaxKeepAliveRequests 0` | ป้องกัน Apache ตัดท่อก่อน Cloudflare Tunnel (แก้ `ERR_HTTP2_PROTOCOL_ERROR` เวลากดเปลี่ยนหน้าถี่ๆ) |
| **PHP Limits & รูปภาพ** (`Dockerfile` + `Collaboracontroller`) | `upload_max_filesize=100M`, `post_max_size=110M`, `memory_limit=512M`, `max_execution_time=120`, `max:102400` | รับไฟล์ `.odt` ได้สูงสุด **100 MB** ตามเพดาน Cloudflare Free Plan และย่อรูปภาพข้างในเป็น Full HD (`1920px`) อัตโนมัติ |
| **Session & Cache** (`.env`) | `SESSION_DRIVER=file`, `CACHE_STORE=file` | ประหยัด RAM (ไม่ค้างใน RAM), ไม่เพิ่มภาระ Query ให้ PostgreSQL (เหมาะกับ Server 1 เครื่อง) |
| **Docker Bind Mounts** (`docker-compose.yml`) | Mount `.env`, `public/document`, `public/profile_image`, `storage/app`, `storage/logs` | ป้องกันไฟล์ `.env`, เอกสาร และรูปโปรไฟล์หายเมื่อสั่ง `--build` ใหม่ |
| **PostgreSQL Schema & ความปลอดภัย** | ซิงก์คอลัมน์ `admins.is_admin`, `documents.wopi_epoch`, `projects.former_members` ใน `DB/postgres/*.sql` และเพิ่ม `/DB/serverpostgres/` ใน `.gitignore` | โครงสร้างตารางตรงกับโค้ดล่าสุด และกันไม่ให้เผลอ push ไฟล์ SQL ที่มีรหัสผ่านขึ้น GitHub |
| **ประหยัด RAM บน Server** | `docker compose stop pgadmin` (เมื่อไม่ได้ใช้งาน) | คืน RAM ~150–300 MB ให้ Collabora Online รองรับการแก้เอกสารพร้อมกันได้มากขึ้น |