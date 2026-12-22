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

    // ช่วยเลือกวันที่: วันที่ออกต้องหลังวันที่เข้าพักอย่างน้อย 1 วัน
    // ใช้กับช่องที่มี id="check_in" และ id="check_out" (ตรวจซ้ำฝั่งเซิร์ฟเวอร์เสมอ)
    var checkIn = document.getElementById('check_in');
    var checkOut = document.getElementById('check_out');
    if (checkIn && checkOut) {
        var nextDay = function (dateStr) {
            var d = new Date(dateStr + 'T00:00:00');
            d.setDate(d.getDate() + 1);
            return d.getFullYear() + '-' +
                String(d.getMonth() + 1).padStart(2, '0') + '-' +
                String(d.getDate()).padStart(2, '0');
        };
        var syncDates = function () {
            if (!checkIn.value) return;
            var min = nextDay(checkIn.value);
            checkOut.min = min;
            if (checkOut.value && checkOut.value < min) {
                checkOut.value = '';
            }
        };
        checkIn.addEventListener('change', syncDates);
        syncDates();
    }

    // ข้อความแจ้งเตือนแบบสำเร็จ ปิดเองใน 6 วินาที
    document.querySelectorAll('.alert-success').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

});
