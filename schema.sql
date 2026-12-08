-- Asset Manager demo: database structure (MySQL / MariaDB, utf8mb4)
-- In phpMyAdmin: select your (empty) database, open the SQL tab, paste this, Go.
-- Then do the same with demo-data.sql.

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE departments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_departments_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE people (
  id VARCHAR(20) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  job VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_people_full_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE materials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(100) NOT NULL,
  serial_number VARCHAR(100) NULL,
  department_id INT UNSIGNED NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'ok',
  PRIMARY KEY (id),
  UNIQUE KEY uq_materials_serial (serial_number),
  KEY idx_materials_department (department_id),
  CONSTRAINT fk_materials_department FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assignments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  material_serial VARCHAR(100) NOT NULL,
  person_id VARCHAR(20) NOT NULL,
  given_at DATE NOT NULL,
  returned_at DATE NULL,
  PRIMARY KEY (id),
  KEY idx_assign_material (material_serial),
  KEY idx_assign_person (person_id, returned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempts (username, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE item_checks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serial_number VARCHAR(100) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  problem VARCHAR(20) NULL,
  note VARCHAR(200) NULL,
  username VARCHAR(100) NULL,
  created_at VARCHAR(19) NOT NULL,
  solved_at VARCHAR(19) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
