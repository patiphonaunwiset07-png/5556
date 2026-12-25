<?php
// ขอรหัสยืนยัน (CSRF) ใหม่ เมื่อหน้าที่เปิดค้างไว้หมดอายุ — เว็บอื่นอ่านคำตอบนี้ไม่ได้ (ไม่มี CORS)
require __DIR__ . '/../../includes/bootstrap.php';
json_out(['csrf' => csrf_token()]);
