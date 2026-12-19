-- Live personnel presence and seat operations.
-- Run after schema.sql. All state is sourced from authenticated staff activity.
CREATE TABLE IF NOT EXISTS staff_presence (
  staff_id INT UNSIGNED NOT NULL,
  online_status TINYINT(1) NOT NULL DEFAULT 0,
  last_activity_at DATETIME NULL,
  last_ip VARCHAR(45) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (staff_id),
  CONSTRAINT fk_presence_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
  KEY idx_presence_activity (online_status, last_activity_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_service_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_id INT UNSIGNED NOT NULL,
  appointment_id BIGINT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  service_id INT UNSIGNED NULL,
  seat_id INT UNSIGNED NULL,
  started_at DATETIME NOT NULL,
  expected_end_at DATETIME NULL,
  ended_at DATETIME NULL,
  status ENUM('ACTIVE','COMPLETED','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_live_session_staff (staff_id, status, started_at),
  KEY idx_live_session_appointment (appointment_id),
  CONSTRAINT fk_live_session_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
  CONSTRAINT fk_live_session_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_live_session_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_live_session_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operational_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_id INT UNSIGNED NULL,
  event_type VARCHAR(40) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id BIGINT UNSIGNED NULL,
  payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ops_events_created (created_at),
  KEY idx_ops_events_staff (staff_id, created_at),
  CONSTRAINT fk_ops_event_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional physical seats. Existing resources remain available for booking.
CREATE TABLE IF NOT EXISTS seats (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id INT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_seat_branch_code (branch_id, code),
  KEY idx_seat_branch_active (branch_id, active),
  CONSTRAINT fk_seat_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seat_assignments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  seat_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  appointment_id BIGINT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  service_id INT UNSIGNED NULL,
  status ENUM('OCCUPIED','AVAILABLE','RELEASED') NOT NULL DEFAULT 'OCCUPIED',
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at DATETIME NULL,
  PRIMARY KEY (id), KEY idx_seat_assignment_live (seat_id, status),
  CONSTRAINT fk_sa_seat FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE,
  CONSTRAINT fk_sa_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
  CONSTRAINT fk_sa_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_breaks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_id INT UNSIGNED NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at DATETIME NULL,
  reason VARCHAR(120) NULL,
  PRIMARY KEY (id), KEY idx_break_staff_live (staff_id, ended_at),
  CONSTRAINT fk_break_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operational_alerts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  alert_key VARCHAR(180) NOT NULL,
  type VARCHAR(40) NOT NULL,
  severity ENUM('INFO','WARNING','DANGER') NOT NULL DEFAULT 'WARNING',
  title VARCHAR(180) NOT NULL,
  body VARCHAR(500) NOT NULL,
  staff_id INT UNSIGNED NULL,
  status ENUM('OPEN','ACKNOWLEDGED','RESOLVED') NOT NULL DEFAULT 'OPEN',
  first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  -- PRIMARY KEY جا افتاده بود و چون ستون id مقدار AUTO_INCREMENT دارد،
  -- MySQL کل دستور را با خطای ۱۰۷۵ رد می‌کرد؛ یعنی این جدول هرگز روی یک
  -- پایگاه داده تازه ساخته نمی‌شد و همه دستورهای بعدی همین فایل هم اجرا
  -- نمی‌شدند.
  PRIMARY KEY (id),
  UNIQUE KEY uq_operational_alert (alert_key), KEY idx_alert_status (status, last_seen_at),
  CONSTRAINT fk_alert_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operational_alert_actions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  alert_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  action ENUM('ACKNOWLEDGED','RESOLVED') NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_alert_actions_alert (alert_id, created_at),
  CONSTRAINT fk_alert_action_alert FOREIGN KEY (alert_id) REFERENCES operational_alerts(id) ON DELETE CASCADE,
  CONSTRAINT fk_alert_action_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_contracts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_id INT UNSIGNED NOT NULL,
  contract_number VARCHAR(80) NULL,
  contract_type VARCHAR(60) NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NULL,
  status ENUM('ACTIVE','EXPIRED','TERMINATED') NOT NULL DEFAULT 'ACTIVE',
  document_id BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_contract_expiry (ends_on,status),
  CONSTRAINT fk_contract_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
