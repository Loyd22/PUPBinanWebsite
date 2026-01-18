-- Freedom Wall Posts Table for Moderation System
-- Created: 2026-01-04

CREATE TABLE IF NOT EXISTS freedom_wall_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    posted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_flagged BOOLEAN DEFAULT FALSE,
    flagged_reason VARCHAR(255),
    deleted_by_admin INT,
    deleted_at TIMESTAMP NULL,
    admin_notes TEXT,
    is_approved BOOLEAN DEFAULT TRUE,
    INDEX idx_posted_at (posted_at DESC),
    INDEX idx_is_flagged (is_flagged),
    INDEX idx_deleted_at (deleted_at),
    FOREIGN KEY (deleted_by_admin) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
