/* ไฟล์: assets/js/main.js
   หน้าที่: JavaScript กลางของฝั่งผู้ใช้ */

document.addEventListener('DOMContentLoaded', function () {

    // ปุ่มแสดง/ซ่อนรหัสผ่าน
    // วิธีใช้: <button type="button" data-toggle-password="#password"><i class="bi bi-eye"></i></button>
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            var icon = btn.querySelector('i');
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            }
        });
    });

    // ข้อความแจ้งเตือนแบบสำเร็จ ปิดเองใน 6 วินาที
    document.querySelectorAll('.alert-success').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

});
