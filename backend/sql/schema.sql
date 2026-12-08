-- LankaBus Finder schema (MySQL / MariaDB): import schema.sql, then seed.sql
CREATE DATABASE IF NOT EXISTS lankabus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lankabus;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_log, suggestions, timetables, route_stops, routes, stops, operators, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE operators (
  operator_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  type        ENUM('CTB','private') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE stops (
  stop_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(120) NOT NULL,
  town      VARCHAR(120) NOT NULL DEFAULT '',
  latitude  DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  INDEX idx_stops_name (name)
) ENGINE=InnoDB;

CREATE TABLE routes (
  route_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_no      VARCHAR(20)  NOT NULL,
  name          VARCHAR(150) NOT NULL,  -- e.g. "Colombo Fort - Kandy" (one record PER DIRECTION)
  operator_id   INT UNSIGNED NOT NULL,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_verified DATE NULL,
  FOREIGN KEY (operator_id) REFERENCES operators(operator_id) ON DELETE RESTRICT,
  INDEX idx_routes_no (route_no)
) ENGINE=InnoDB;

-- Many-to-many routes <-> stops. stop_order gives the direction of travel.
CREATE TABLE route_stops (
  route_id           INT UNSIGNED NOT NULL,
  stop_order         SMALLINT UNSIGNED NOT NULL,
  stop_id            INT UNSIGNED NOT NULL,
  minutes_from_start SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (route_id, stop_order),
  UNIQUE KEY uq_route_stop (route_id, stop_id),
  INDEX idx_rs_stop_route (stop_id, route_id),
  FOREIGN KEY (route_id) REFERENCES routes(route_id) ON DELETE CASCADE,
  FOREIGN KEY (stop_id)  REFERENCES stops(stop_id)   ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE timetables (
  timetable_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id        INT UNSIGNED NOT NULL,
  day_type        ENUM('weekday','saturday','sunday') NOT NULL,
  first_departure TIME NOT NULL,  -- departure from the FIRST stop of the route
  last_departure  TIME NOT NULL,
  frequency_min   SMALLINT UNSIGNED NOT NULL,
  is_approx       TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_route_day (route_id, day_type),
  FOREIGN KEY (route_id) REFERENCES routes(route_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE suggestions (
  suggestion_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  route_id       INT UNSIGNED NULL,
  type           ENUM('timetable','add_stop','remove_stop','new_route','other') NOT NULL,
  proposed_value TEXT NOT NULL,  -- JSON payload (see includes/suggestions.php)
  status         ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note     VARCHAR(500) NULL,
  reviewed_by    INT UNSIGNED NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at    TIMESTAMP NULL,
  FOREIGN KEY (user_id)     REFERENCES users(user_id)    ON DELETE CASCADE,
  FOREIGN KEY (route_id)    REFERENCES routes(route_id)  ON DELETE SET NULL,
  FOREIGN KEY (reviewed_by) REFERENCES users(user_id)    ON DELETE SET NULL,
  INDEX idx_sug_status (status, created_at),
  INDEX idx_sug_user (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  audit_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  table_name VARCHAR(50) NOT NULL,
  record_id  VARCHAR(50) NOT NULL,
  action     VARCHAR(30) NOT NULL,
  details    VARCHAR(500) NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_audit_time (changed_at)
) ENGINE=InnoDB;
