# คู่มือนำเว็บ Moments ขึ้น server

คู่มือนี้พาทำทีละขั้น ตั้งแต่เช่า server จนเว็บเปิดใช้ได้จริงด้วย https
แนะนำให้ใช้ **VPS (Ubuntu 24.04)** เพราะควบคุมได้ครบ ราคาเริ่มประมาณ 200–400 บาท/เดือน
(เช่น DigitalOcean, Vultr, Linode หรือผู้ให้บริการในไทย) ถ้าใช้ shared hosting (cPanel) ดูหัวข้อท้ายคู่มือ

---

## สิ่งที่ต้องมีก่อนเริ่ม

| รายการ | รายละเอียด |
|---|---|
| Server | Ubuntu 24.04, RAM อย่างน้อย 1 GB, พื้นที่ 25 GB ขึ้นไป |
| โดเมน | เช่น `momentsgarden.com` ตั้งค่า DNS ได้ |
| โค้ด | อยู่ที่ GitHub `Mindphotsawee2023/9san` |
| เวลา | ประมาณ 1–2 ชั่วโมงสำหรับครั้งแรก |

ในคู่มือนี้ใช้ตัวอย่างโดเมน `momentsgarden.com` ให้เปลี่ยนเป็นโดเมนจริงทุกจุด

---

## ขั้นที่ 1 ชี้โดเมนมาที่ server

ที่หน้าจัดการ DNS ของโดเมน เพิ่ม record:

| Type | Name | Value |
|---|---|---|
| A | `@` | IP ของ server |
| A | `www` | IP ของ server |

DNS อาจใช้เวลา 5 นาที – 2 ชั่วโมงกว่าจะมีผล ทำขั้นต่อไประหว่างรอได้

---

## ขั้นที่ 2 ติดตั้งโปรแกรมบน server

เข้า server ด้วย SSH (`ssh root@IP-ของ-server`) แล้วรันทีละบล็อก

```bash
# อัปเดตระบบ
apt update && apt upgrade -y

# PHP 8.3 และส่วนเสริมที่เว็บต้องใช้
apt install -y software-properties-common
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath unzip git

# เว็บเซิร์ฟเวอร์ ฐานข้อมูล และใบรับรอง https
apt install -y nginx mysql-server certbot python3-certbot-nginx

# Composer (ตัวติดตั้งไลบรารี PHP)
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer

# Node.js 22 (ใช้สร้างไฟล์ CSS/JS)
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt install -y nodejs
```

ตรวจว่าติดตั้งครบ: `php -v` ต้องขึ้น 8.3, `composer -V`, `node -v` ต้องขึ้น 22

---

## ขั้นที่ 3 สร้างฐานข้อมูล

```bash
mysql
```

ในหน้าจอ mysql พิมพ์ (เปลี่ยน `รหัสที่ยาวและเดายาก` เป็นรหัสจริง และจดเก็บไว้)

```sql
CREATE DATABASE moments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'moments'@'localhost' IDENTIFIED BY 'รหัสที่ยาวและเดายาก';
GRANT ALL PRIVILEGES ON moments.* TO 'moments'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## ขั้นที่ 4 ดึงโค้ดจาก GitHub

```bash
cd /var/www
git clone https://github.com/Mindphotsawee2023/9san.git moments
cd moments
```

> ถ้า repo เป็นแบบ Private ระบบจะถามชื่อผู้ใช้และรหัส ให้ใช้ **Personal Access Token**
> (GitHub → Settings → Developer settings → Personal access tokens → สร้างแบบอ่านอย่างเดียว) แทนรหัสผ่าน

---

## ขั้นที่ 5 ติดตั้งและตั้งค่าเว็บ

```bash
# ไลบรารี PHP (ไม่เอาเครื่องมือสำหรับนักพัฒนา)
composer install --no-dev --optimize-autoloader

# ไฟล์ตั้งค่า
cp .env.example .env
php artisan key:generate
nano .env
```

แก้ค่าใน `.env` ตามนี้ (บรรทัดอื่นไม่ต้องแตะ) แล้วกด `Ctrl+O` `Enter` `Ctrl+X` เพื่อบันทึก

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://momentsgarden.com

DB_DATABASE=moments
DB_USERNAME=moments
DB_PASSWORD=รหัสที่ยาวและเดายาก

SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

> **สำคัญ:** `APP_DEBUG` ต้องเป็น `false` เสมอบนเว็บจริง ไม่อย่างนั้นถ้าเกิดข้อผิดพลาด
> หน้าเว็บจะแสดงรหัสฐานข้อมูลและข้อมูลภายในให้คนทั่วไปเห็น

```bash
# สร้างตารางและข้อมูลเริ่มต้น (พื้นที่ รอบเวลา ข้อความหน้าแรก ฯลฯ)
php artisan migrate --force
php artisan db:seed --force

# ให้รูปที่อัปโหลดเปิดดูได้จากหน้าเว็บ
php artisan storage:link

# สร้างไฟล์ CSS/JS
npm ci
npm run build

# เร่งความเร็ว
php artisan optimize
php artisan filament:optimize

# ให้เว็บเขียนไฟล์ได้เฉพาะโฟลเดอร์ที่จำเป็น
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

## ขั้นที่ 6 สร้างบัญชีเจ้าของสวน

```bash
php artisan moments:owner admin
```

ระบบจะถามชื่อที่แสดงและรหัสผ่าน (รหัสต้องยาว 8 ตัวขึ้นไป มีทั้งตัวอักษรและตัวเลข และใช้ 1234 ไม่ได้)
คำสั่งเดียวกันนี้ใช้ **ตั้งรหัสใหม่** ได้ด้วย ถ้าวันหนึ่งลืมรหัสเจ้าของสวน

---

## ขั้นที่ 7 ตั้งค่า Nginx

```bash
nano /etc/nginx/sites-available/moments
```

วางข้อความนี้ (เปลี่ยนโดเมน)

```nginx
server {
    listen 80;
    server_name momentsgarden.com www.momentsgarden.com;
    root /var/www/moments/public;
    index index.php;

    # ไฟล์ที่ใหญ่ที่สุดในระบบคือไฟล์คอร์ส 10 MB
    client_max_body_size 20M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

เปิดใช้และทดสอบ

```bash
ln -s /etc/nginx/sites-available/moments /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

ให้ PHP รับไฟล์ใหญ่ได้ตรงกัน: แก้ `/etc/php/8.3/fpm/php.ini` ให้
`upload_max_filesize = 12M` และ `post_max_size = 20M` แล้ว `systemctl restart php8.3-fpm`

---

## ขั้นที่ 8 เปิด https (ฟรี)

```bash
certbot --nginx -d momentsgarden.com -d www.momentsgarden.com
```

ตอบอีเมลสำหรับแจ้งเตือน และเลือกให้ redirect ไป https
ใบรับรองต่ออายุเองอัตโนมัติ

เปิดไฟร์วอลล์ให้เฉพาะ SSH และเว็บ

```bash
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw enable
```

---

## ขั้นที่ 9 ตรวจว่าใช้งานได้

1. เปิด `https://momentsgarden.com` → หน้าแรกขึ้น มีรูปและตัวเลขผู้เข้าชม
2. เปิด `https://momentsgarden.com/admin` → ล็อกอินด้วยบัญชีจากขั้นที่ 6
3. ลองจองพื้นที่จากหน้าเว็บ 1 รายการ → ต้องเห็นในหน้า "การจองพื้นที่" ของแอดมิน
4. ลองอัปโหลดรูปในเมนู "รูปแกลเลอรี" → รูปต้องขึ้นในหน้า "บริเวณสวน"
5. ใส่ข้อมูลติดต่อ (เบอร์โทร LINE แผนที่) ที่เมนู "ข้อมูลติดต่อ"
6. เพิ่มบัญชีพนักงานที่เมนู "ผู้ใช้และสิทธิ์"

ถ้าหน้าเว็บขึ้น "500 Server Error" ให้ดูสาเหตุที่ `storage/logs/laravel.log`

---

## สำรองข้อมูล (ทำทันทีหลังเปิดเว็บ)

ข้อมูลที่ต้องสำรองมี 2 ส่วน: **ฐานข้อมูล** และ **ไฟล์ที่อัปโหลด** (รูป สลิป)

สร้างไฟล์ `/root/backup-moments.sh`

```bash
#!/bin/bash
DAY=$(date +%F)
mkdir -p /root/backups
mysqldump --single-transaction moments | gzip > /root/backups/db-$DAY.sql.gz
tar -czf /root/backups/files-$DAY.tar.gz -C /var/www/moments storage/app
# เก็บย้อนหลัง 30 วัน
find /root/backups -type f -mtime +30 -delete
```

```bash
chmod +x /root/backup-moments.sh
crontab -e
```

เพิ่มบรรทัดนี้ (สำรองทุกวันตี 3)

```
0 3 * * * /root/backup-moments.sh
```

> ไฟล์สำรองมีข้อมูลส่วนตัวของผู้จอง (ชื่อ เบอร์โทร สลิป) ควรดาวน์โหลดเก็บไว้นอก server เป็นระยะ
> และเก็บในที่ที่คนอื่นเข้าไม่ได้

---

## อัปเดตเว็บเมื่อมีโค้ดใหม่

เมื่อแก้โค้ดในเครื่องและ push ขึ้น GitHub แล้ว เข้า server แล้วรัน

```bash
cd /var/www/moments
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
php artisan up
```

ระหว่างนั้นผู้เข้าชมจะเห็นหน้า "กำลังปรับปรุง" ประมาณ 1 นาที

---

## ย้ายข้อมูลจากเครื่อง (Laragon) ขึ้น server (ถ้าต้องการ)

ถ้าอยากเอาข้อมูลที่กรอกไว้ในเครื่องขึ้นไปด้วย แทนการเริ่มใหม่:

1. ในเครื่อง: เปิด HeidiSQL ของ Laragon → คลิกขวาฐานข้อมูล `9san` → Export database as SQL → ได้ไฟล์ `.sql`
2. คัดลอกโฟลเดอร์ `storage/app/public` และ `storage/app/private` ของเครื่องขึ้นไปทับที่ server
3. บน server (แทนขั้นที่ 5 ส่วน `migrate` และ `db:seed`):
   ```bash
   mysql moments < 9san.sql
   php artisan migrate --force
   ```
4. บัญชี admin/1234 จากเครื่องจะติดไปด้วย ให้ตั้งรหัสใหม่ทันทีด้วย `php artisan moments:owner admin`

---

## ถ้าใช้ shared hosting (cPanel)

ทำได้ถ้าโฮสต์มีครบ 3 ข้อ: **PHP 8.3**, **SSH** และ **ตั้ง Document Root ได้**

- ตั้ง Document Root ของโดเมนให้ชี้ไปที่โฟลเดอร์ `public` ของโปรเจกต์ (ไม่ใช่โฟลเดอร์หลัก)
- สร้างฐานข้อมูลจากเมนู MySQL Databases ใน cPanel แล้วใส่ชื่อ/รหัสใน `.env`
- โฮสต์ส่วนใหญ่ไม่มี Node.js: ให้รัน `npm run build` ในเครื่องตัวเอง แล้วอัปโหลดโฟลเดอร์ `public/build` ขึ้นไปเอง
- คำสั่ง `php artisan ...` ในคู่มือนี้รันผ่าน SSH ของโฮสต์ได้เหมือนกัน
- เปิด SSL ฟรีจากเมนู SSL/TLS หรือ AutoSSL ของ cPanel

ถ้าโฮสต์ไม่มี SSH หรือเลือก PHP 8.3 ไม่ได้ แนะนำเปลี่ยนเป็น VPS

---

## เช็กลิสต์ก่อนประกาศเปิดเว็บ

- [ ] `APP_DEBUG=false` และ `APP_ENV=production`
- [ ] เปิดเว็บด้วย https ได้ และ http เด้งไป https เอง
- [ ] บัญชีเจ้าของสวนใช้รหัสที่แข็งแรง (ไม่มีแถบสีส้มเตือนในหน้าแอดมิน)
- [ ] ตั้งสำรองข้อมูลอัตโนมัติแล้ว และลองเปิดไฟล์สำรองดูแล้ว 1 ครั้ง
- [ ] ใส่ข้อมูลติดต่อ บัญชีธนาคาร (ถ้ามีคอร์สเก็บเงิน) และเงื่อนไขการยกเลิกครบ
- [ ] ลองจองจากมือถือจริง 1 รายการ แล้วยืนยันจากหน้าแอดมิน
