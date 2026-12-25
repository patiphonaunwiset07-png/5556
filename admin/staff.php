<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$me = page_staff(true);
page_head('สตาฟและตั้งค่า', ['css/admin.css']);
admin_header($me, 'staff');
?>
<main class="card body two" data-me="<?= (int) $me['id'] ?>">
    <section>
        <form id="staffForm" class="box">
            <h3 id="formTitle">เพิ่มสตาฟใหม่</h3>
            <input type="hidden" name="id">
            <label>ชื่อสตาฟ<input name="name" required maxlength="100"></label>
            <label>รหัส PIN (ตัวเลข 4–8 หลัก)<input name="pin" inputmode="numeric" pattern="\d{4,8}" autocomplete="off"></label>
            <label>สิทธิ์<select name="role"><option value="staff">STAFF (สแกน/สุ่ม)</option><option value="admin">ADMIN (จัดการได้หมด)</option></select></label>
            <div class="row"><button class="btn dark grow">บันทึกสตาฟ</button><button type="reset" class="btn">ยกเลิก</button></div>
        </form>
        <div class="box info">
            <h3>ข้อมูลทดลอง</h3>
            <p>สร้างรายชื่อจำลอง 50 คน เพื่อทดสอบการสุ่มและค้นหา</p>
            <button id="seed" class="btn primary">เพิ่มข้อมูลทดลอง 50 คน</button>
        </div>
        <div class="box danger">
            <h3>⚠️ โซนอันตราย</h3>
            <div class="row">
                <button id="renumber" class="btn">เรียงเลขสุ่มใหม่จาก 001</button>
                <button id="clearAll" class="btn primary">ล้างรายชื่อทั้งหมด</button>
            </div>
        </div>
    </section>
    <section><h3>รายชื่อสตาฟ</h3><div id="staffList" class="list one"></div></section>
</main>
<?php page_foot(['js/staff.js']);
