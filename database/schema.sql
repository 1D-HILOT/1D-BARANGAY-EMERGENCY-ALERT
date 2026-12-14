-- ACTIONAGAD database schema. Import into if0_43696139_bea via phpMyAdmin.
SET NAMES utf8mb4;
SET time_zone='+00:00';
CREATE TABLE IF NOT EXISTS users(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(190) DEFAULT NULL,
 mobile VARCHAR(30) NOT NULL,
 barangay VARCHAR(100) NOT NULL,
 emergency_contact_name VARCHAR(120) DEFAULT NULL,
 emergency_contact_mobile VARCHAR(30) DEFAULT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('resident','responder','admin') NOT NULL DEFAULT 'resident',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_users_email(email), UNIQUE KEY uq_users_mobile(mobile), KEY idx_users_role(role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS emergency_reports(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 emergency_type ENUM('medical','fire','police','disaster') NOT NULL,
 severity VARCHAR(40) NOT NULL,
 incident_type VARCHAR(120) NOT NULL,
 description TEXT DEFAULT NULL,
 people_affected SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 location_text VARCHAR(255) NOT NULL,
 latitude DECIMAL(10,7) DEFAULT NULL,
 longitude DECIMAL(10,7) DEFAULT NULL,
 status ENUM('submitted','acknowledged','dispatched','resolved','cancelled') NOT NULL DEFAULT 'submitted',
 responder_notes TEXT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_reports_user(user_id,created_at), KEY idx_reports_status(status,created_at), KEY idx_reports_type(emergency_type),
 CONSTRAINT fk_reports_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS password_resets(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL,
 expires_at DATETIME NOT NULL,
 used_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reset_token(token_hash), KEY idx_reset_user(user_id),
 CONSTRAINT fk_reset_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Promote your own registered account after setup:
-- UPDATE users SET role='admin' WHERE email='your-email@example.com';
