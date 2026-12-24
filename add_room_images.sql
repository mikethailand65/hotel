-- รูปห้องพัก (รันซ้ำได้ ไม่ลบข้อมูลการจอง)
SET NAMES utf8mb4;
DELETE FROM room_images WHERE image_path LIKE 'assets/images/rooms/%';
UPDATE room_images SET is_cover = 0;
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
