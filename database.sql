SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  contact VARCHAR(20) NOT NULL,
  customer_type ENUM('Individual','Corporate') NOT NULL DEFAULT 'Individual',
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  description TEXT,
  price_per_pax DECIMAL(10,2) NOT NULL,
  min_pax INT UNSIGNED NOT NULL DEFAULT 20,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ref_id VARCHAR(20) NOT NULL UNIQUE,
  customer_id INT UNSIGNED NOT NULL,
  package_id INT UNSIGNED NOT NULL,
  event_date DATETIME NOT NULL,
  pax INT UNSIGNED NOT NULL,
  venue VARCHAR(160) NOT NULL,
  notes TEXT,
  status ENUM('Pending','Confirmed','Completed','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (package_id) REFERENCES packages(id)
) ENGINE=InnoDB;

INSERT INTO users (full_name,email,contact,customer_type,password_hash,role) VALUES
('Kuya Jay Mendoza','admin@kusinajay.com','0917-555-0100','Individual','$2b$12$GmT4HmkcNe0abu0IN9kHDegKfBeNOb.iTJhqoR/NIrsXm6gfyQekC','admin'),
('Maria Santos','staff@kusinajay.com','0917-555-0101','Individual','$2b$12$jO5edETVYwnHZcW4IUuaP.BBLOVpVC7IXwtfA43MZ57WkOQxr/rOG','staff'),
('Elena Villanueva','elena.v@email.com','0917-555-0192','Individual','$2b$12$UYBVfErP9PXEK8RPzBUBJO/xTPgotcWJGbiM18lbjTUThh3O62diC','customer'),
('Marco Reyes','marco.reyes@email.com','0917-555-0193','Corporate','$2b$12$51h1.G7.STHsurT1YiO8FOXp9Us4WmAVtD1D8gILUDvZp2gYMmg9C','customer');

INSERT INTO packages (name,event_type,description,price_per_pax,min_pax) VALUES
('Royal Wedding Banquet','Wedding','Five-course banquet with carving station, dessert buffet and bridal table setup.',1450.00,100),
('Corporate Executive Buffet','Corporate Event','Premium buffet with hot and cold stations, beverages and service staff.',850.00,30),
('Fiesta Birthday Feast','Birthday','Classic Filipino fiesta spread with lechon, pancit and desserts.',650.00,30),
('Family Reunion Handaan','Reunion','Home-style family platters, rice and drinks for large gatherings.',550.00,25);

INSERT INTO bookings (ref_id,customer_id,package_id,event_date,pax,venue,notes,status) VALUES
('BK-2026-001',3,1,'2026-12-12 18:00:00',120,'Grand Ballroom, Mabuhay','Garden theme','Confirmed'),
('BK-2026-002',4,2,'2026-12-15 13:00:00',50,'Corporate Office, Makati','Vegetarian options for 5 guests','Pending');
