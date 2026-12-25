# Gift Exchange 2027 — PHP + MySQL + CSS + JS

## ติดตั้งบน XAMPP
1. เปิด **Apache** และ **MySQL** ใน XAMPP Control Panel
2. phpMyAdmin → Import → เลือก `database/gift_exchange.sql`
3. ผู้ร่วมงาน: `http://localhost/5556/` · สตาฟ: `http://localhost/5556/admin/`
4. PIN เริ่มต้น แอดมิน `1111`, สตาฟ `2222` — **เปลี่ยนทันที** ที่เมนู "สตาฟ & ตั้งค่า"

ต้องใช้ PHP 8.1+ พร้อม extension `gd`, `pdo_mysql`, `mbstring`
ค่าฐานข้อมูลแก้ได้ใน `config/config.php` (หรือสร้าง `config/config.local.php`)
ถ้าขึ้น "ระบบขัดข้อง" ให้ดูพอร์ต MySQL ใน XAMPP Control Panel ถ้าไม่ใช่ 3306 ให้ใส่ `<?php return ['db_port' => '3307'];` ใน `config/config.local.php`

## หน้าสุ่มสาธารณะ
`public/draw.php` เปิดได้โดยไม่ต้องใส่ PIN และกดได้ทุกปุ่ม **รวมรีเซ็ตและสุ่มแจกทั้งหมด** ใครมีลิงก์ก็ล้างผลได้ (กู้คืนไม่ได้)

## ใช้งานหน้างานจริง
- มือถือต้องเข้าผ่าน IP ของเครื่องเซิร์ฟเวอร์ (วง Wi-Fi เดียวกัน) ไม่ใช่ `localhost`
- **กล้องสแกน QR ในเว็บใช้ได้เฉพาะ HTTPS หรือ localhost** — สแกนบนเครื่องเซิร์ฟเวอร์ (โน้ตบุ๊ก+เว็บแคม),
  เปิด HTTPS ใน XAMPP หรือพิมพ์รหัส `REG-xxx` แทน
- ฟอนต์และไลบรารี QR/พลุ โหลดจาก CDN ต้องมีอินเทอร์เน็ต

## โครงสร้าง
```
public/     หน้าผู้ร่วมงาน (ลงทะเบียน, ตั๋ว QR, ผลสุ่มสด) + api/ css/ js/
admin/      หน้าสตาฟ/แอดมิน (สแกน, สุ่ม, สรุป, สตาฟ, โปสเตอร์, CSV) + api/ css/ js/
includes/   โค้ด PHP ที่ใช้ร่วมกัน
config/     ตั้งค่า
database/   ไฟล์ SQL
assets/     CSS/JS กลาง
uploads/    รูปของขวัญ
tests/      ทดสอบการจับคู่: php tests/draw_test.php
```
`index.html` เป็นเวอร์ชันเดโมเดิม ไม่ได้ใช้ในระบบ PHP
