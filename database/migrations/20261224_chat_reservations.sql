-- Additive migration: existing bookings and chat messages are preserved.
CREATE TABLE IF NOT EXISTS reservation_chat_workflow (
    reservation_id INT UNSIGNED NOT NULL PRIMARY KEY,
    chat_session_id INT UNSIGNED NOT NULL,
    claim_hash CHAR(64) NULL UNIQUE,
    claim_used_at DATETIME NULL,
    verification_hash VARCHAR(255) NULL,
    verification_expires_at DATETIME NULL,
    verification_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    verification_sent_at DATETIME NULL,
    rejection_reason VARCHAR(255) NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (chat_session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation_action_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    action_name VARCHAR(30) NOT NULL,
    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NOT NULL,
    reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
