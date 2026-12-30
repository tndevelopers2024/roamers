-- Tables for the "Complete Your Booking" flow. Safe to run more than once.
CREATE TABLE IF NOT EXISTS booking_admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  pass_hash VARCHAR(255) NOT NULL,
  failed_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(48) NOT NULL UNIQUE,
  trip_name VARCHAR(150) NOT NULL,
  travel_date DATE NOT NULL,
  travellers TINYINT UNSIGNED NOT NULL,
  total_amount DECIMAL(10,2) NULL,
  paid_amount DECIMAL(10,2) NULL,
  lead_name VARCHAR(100) NOT NULL,
  lead_email VARCHAR(150) NOT NULL,
  lead_phone VARCHAR(15) NOT NULL,
  status ENUM('pending','submitted','changes','confirmed','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(500) NOT NULL DEFAULT '',
  created_by VARCHAR(50) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  submitted_at DATETIME NULL,
  reviewed_by VARCHAR(50) NULL,
  reviewed_at DATETIME NULL,
  ids_deleted_at DATETIME NULL,
  KEY status_date (status, travel_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  method VARCHAR(30) NOT NULL,
  txn_id VARCHAR(100) NOT NULL,
  file VARCHAR(120) NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_participants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(15) NOT NULL,
  whatsapp VARCHAR(15) NOT NULL,
  dob DATE NOT NULL,
  gender VARCHAR(10) NOT NULL,
  coming_from VARCHAR(100) NOT NULL,
  address VARCHAR(300) NOT NULL,
  emergency_name VARCHAR(100) NOT NULL,
  emergency_relation VARCHAR(30) NOT NULL,
  emergency_phone VARCHAR(15) NOT NULL,
  nationality VARCHAR(60) NOT NULL,
  id_type VARCHAR(30) NOT NULL,
  id_number VARCHAR(50) NOT NULL,
  id_file VARCHAR(120) NOT NULL,
  id_file_back VARCHAR(120) NOT NULL DEFAULT '',
  UNIQUE KEY booking_position (booking_id, position),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
