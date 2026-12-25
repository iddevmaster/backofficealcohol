<?php

// ปิดหน้าลืมรหัสผ่าน (BUG-031): ฐานข้อมูลผู้ใช้ไม่มีอีเมล ผู้ดูแลเป็นผู้ตั้งรหัสผ่านใหม่
test('password reset pages are closed', function () {
    $this->get('/forgot-password')->assertNotFound();
    $this->post('/forgot-password', [])->assertNotFound();
    $this->get('/reset-password/token')->assertNotFound();
});
