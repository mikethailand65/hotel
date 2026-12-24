-- =====================================================
-- ไฟล์: database.sql
-- ที่เก็บ: โฟลเดอร์รากของโปรเจกต์ (hotel_booking/database.sql)
-- หน้าที่: สร้างฐานข้อมูลและตารางทั้งหมดของระบบจองห้องพักโรงแรม
-- วิธีใช้: phpMyAdmin > Import > เลือกไฟล์นี้ > Go
-- =====================================================

CREATE DATABASE IF NOT EXISTS hotel_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hotel_booking;

-- ลบตารางเก่า (เรียงจากตารางลูกไปตารางแม่) เพื่อให้นำเข้าซ้ำได้
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS room_images;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS room_types;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- 1) users : สมาชิก / ลูกค้า
-- -----------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fullname    VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL,
  phone       VARCHAR(20)  NOT NULL,
  password    VARCHAR(255) NOT NULL,          -- เก็บค่าจาก password_hash()
  address     TEXT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2) admins : ผู้ดูแลระบบ
-- -----------------------------------------------------
CREATE TABLE admins (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL,          -- เก็บค่าจาก password_hash()
  fullname    VARCHAR(100) NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3) room_types : ประเภทห้องพัก (กำหนดราคาที่นี่)
-- -----------------------------------------------------
CREATE TABLE room_types (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name             VARCHAR(50)  NOT NULL,
  description      TEXT NULL,
  price_per_night  DECIMAL(10,2) NOT NULL,
  max_guests       TINYINT UNSIGNED NOT NULL DEFAULT 2,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4) rooms : ห้องพักแต่ละห้อง
-- -----------------------------------------------------
CREATE TABLE rooms (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_number   VARCHAR(10) NOT NULL,
  room_type_id  INT UNSIGNED NOT NULL,
  floor         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  description   TEXT NULL,
  status        ENUM('available','maintenance') NOT NULL DEFAULT 'available',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_number (room_number),
  KEY idx_rooms_type (room_type_id),
  CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id)
    REFERENCES room_types (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5) room_images : รูปภาพห้องพัก (1 ห้องมีได้หลายรูป)
-- -----------------------------------------------------
CREATE TABLE room_images (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id     INT UNSIGNED NOT NULL,
  image_path  VARCHAR(255) NOT NULL,          -- เช่น uploads/rooms/abc123.jpg
  is_cover    TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = รูปปก
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_images_room (room_id),
  CONSTRAINT fk_images_room FOREIGN KEY (room_id)
    REFERENCES rooms (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6) bookings : รายการจอง
-- -----------------------------------------------------
CREATE TABLE bookings (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_code     VARCHAR(20) NOT NULL,       -- เช่น BK20261214001
  user_id          INT UNSIGNED NOT NULL,
  room_id          INT UNSIGNED NOT NULL,
  check_in         DATE NOT NULL,
  check_out        DATE NOT NULL,
  nights           SMALLINT UNSIGNED NOT NULL,
  guests           TINYINT UNSIGNED NOT NULL,
  total_price      DECIMAL(10,2) NOT NULL,
  special_request  TEXT NULL,
  status           ENUM('pending','confirmed','checked_in','checked_out','cancelled','rejected')
                   NOT NULL DEFAULT 'pending',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_code (booking_code),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_room_dates (room_id, check_in, check_out),   -- ใช้ตรวจห้องว่าง
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id)
    REFERENCES rooms (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_bookings_dates CHECK (check_out > check_in)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7) payments : หลักฐานการชำระเงิน
-- -----------------------------------------------------
CREATE TABLE payments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id  INT UNSIGNED NOT NULL,
  amount      DECIMAL(10,2) NOT NULL,
  method      VARCHAR(30) NOT NULL DEFAULT 'bank_transfer',
  slip_image  VARCHAR(255) NOT NULL,           -- เช่น uploads/slips/xyz.jpg
  status      ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  admin_note  VARCHAR(255) NULL,
  paid_at     DATETIME NULL,                   -- วันเวลาที่ลูกค้าโอน
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payments_booking (booking_id),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id)
    REFERENCES bookings (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ข้อมูลตัวอย่าง
-- =====================================================

-- ผู้ดูแลระบบ  ->  username: admin  /  password: Admin@1234
INSERT INTO admins (username, password, fullname) VALUES
('admin', '$2y$10$BNihFAHZ2w75DiezInvfc.Op4DQ2vvxnodpaRZaMKl2xDoMdu.BV.', 'ผู้ดูแลระบบหลัก');

-- สมาชิกทดสอบ  ->  email: somchai@example.com  /  password: User@1234
INSERT INTO users (fullname, email, phone, password, address) VALUES
('สมชาย ใจดี', 'somchai@example.com', '0812345678',
 '$2y$10$8q8mk2hdBM3dnmrImC4wqOe.tmNHDUH.jUTNh5hNL6cgdZCgX/XUK',
 '123 ถ.มิตรภาพ ต.มุกดาหาร อ.เมือง จ.มุกดาหาร');

-- ประเภทห้องพัก
INSERT INTO room_types (name, description, price_per_night, max_guests) VALUES
('Standard', 'ห้องพักมาตรฐาน เตียงคู่ขนาด Queen Size เหมาะสำหรับ 1-2 ท่าน พร้อมสิ่งอำนวยความสะดวกครบครัน', 1200.00, 2),
('Deluxe',   'ห้องพักกว้างขวางพร้อมระเบียงส่วนตัว เตียง King Size ตกแต่งอบอุ่นด้วยโทนไม้',            2200.00, 2),
('Twin',     'ห้องเตียงเดี่ยวสองเตียง เหมาะสำหรับเพื่อนหรือเพื่อนร่วมงาน',                           1800.00, 2),
('Family',   'ห้องพักสำหรับครอบครัว พื้นที่กว้าง เตียงใหญ่และเตียงเสริม รองรับสูงสุด 4 ท่าน',        3500.00, 4);

-- ห้องพัก
INSERT INTO rooms (room_number, room_type_id, floor, description, status) VALUES
('101', 1, 1, 'ห้อง Standard ชั้น 1 ใกล้ล็อบบี้', 'available'),
('102', 1, 1, 'ห้อง Standard ชั้น 1 วิวสวน',      'available'),
('103', 1, 1, 'ห้อง Standard ชั้น 1',             'available'),
('201', 2, 2, 'ห้อง Deluxe ชั้น 2 วิวสระว่ายน้ำ', 'available'),
('202', 2, 2, 'ห้อง Deluxe ชั้น 2 วิวสวน',        'available'),
('203', 2, 2, 'ห้อง Deluxe ชั้น 2',               'maintenance'),
('301', 3, 3, 'ห้อง Twin ชั้น 3',                 'available'),
('302', 3, 3, 'ห้อง Twin ชั้น 3 วิวเมือง',        'available'),
('401', 4, 4, 'ห้อง Family ชั้น 4 พื้นที่กว้าง',  'available'),
('402', 4, 4, 'ห้อง Family ชั้น 4 มีระเบียง',     'available');

-- รูปห้องพัก
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room101.jpg', 1 FROM rooms WHERE room_number = '101';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room102.jpg', 1 FROM rooms WHERE room_number = '102';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room103.jpg', 1 FROM rooms WHERE room_number = '103';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room201.jpg', 1 FROM rooms WHERE room_number = '201';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room202.jpg', 1 FROM rooms WHERE room_number = '202';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room203.jpg', 1 FROM rooms WHERE room_number = '203';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room301.jpg', 1 FROM rooms WHERE room_number = '301';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room302.jpg', 1 FROM rooms WHERE room_number = '302';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room401.jpg', 1 FROM rooms WHERE room_number = '401';
INSERT INTO room_images (room_id, image_path, is_cover) SELECT id, 'assets/images/rooms/room402.jpg', 1 FROM rooms WHERE room_number = '402';
