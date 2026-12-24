# Aurum Hotel - ระบบจองห้องพัก (PHP + MySQL)

## ติดตั้งด้วย XAMPP
1. วางโปรเจกต์ไว้ที่ `htdocs/hotel_booking` (ถ้าใช้ชื่อโฟลเดอร์อื่น ให้แก้ `BASE_URL` ใน `config/database.php`)
2. เปิด Apache และ MySQL
3. phpMyAdmin > Import > `database.sql` (คำเตือน: จะลบตารางเดิมแล้วสร้างใหม่)
4. หน้าลูกค้า: http://localhost/hotel_booking/
5. หลังบ้าน: http://localhost/hotel_booking/admin/login.php

บัญชีทดสอบ: แอดมิน `admin` / `Admin@1234`, ลูกค้า `somchai@example.com` / `User@1234`

## ก่อนใช้งานจริง
- เปลี่ยนรหัสผ่านตัวอย่างทั้งหมด (ยังไม่มีหน้าเปลี่ยนรหัสแอดมิน ต้องแก้ hash ในฐานข้อมูล)
- แก้เลขบัญชีรับโอนใน `payment.php` และข้อมูลติดต่อใน `includes/footer.php`
- ตั้งรหัสผ่านฐานข้อมูลใน `config/database.php`
