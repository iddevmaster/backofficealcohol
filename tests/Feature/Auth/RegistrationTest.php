<?php

// ปิดการสมัครสมาชิกเอง (BUG-031): ผู้ดูแลเป็นผู้สร้างบัญชี
test('registration is closed', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});
