USE volunteer_tracker;

CREATE TABLE IF NOT EXISTS users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    role         ENUM('admin', 'volunteer') DEFAULT 'volunteer',
    volunteer_id INT DEFAULT NULL,           -- links to volunteers table if role=volunteer
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_volunteer FOREIGN KEY (volunteer_id)
        REFERENCES volunteers(volunteer_id) ON DELETE SET NULL
);

-- Default admin account
-- Password: password (already hashed below)
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@volunteer.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');