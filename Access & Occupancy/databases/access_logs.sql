CREATE TABLE access_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    room_id INT,
    access_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('granted','denied') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
);
