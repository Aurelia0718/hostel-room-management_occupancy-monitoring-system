CREATE TABLE alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT,
    alert_type ENUM('intrusion','forced_entry','tampering') NOT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
);
