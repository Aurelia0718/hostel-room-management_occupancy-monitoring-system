CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) UNIQUE NOT NULL,
    capacity INT NOT NULL DEFAULT 1,
    status ENUM('vacant','occupied') DEFAULT 'vacant'
);
