CREATE DATABASE IF NOT EXISTS eventhub_mvp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventhub_mvp;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mail_logs;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','organizer') NOT NULL DEFAULT 'organizer',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,
  label VARCHAR(100) NOT NULL,
  color VARCHAR(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  event_date DATETIME NOT NULL,
  location VARCHAR(180) NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  category VARCHAR(50) NOT NULL,
  organizer_email VARCHAR(255) NOT NULL,
  alert_sent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL,
  token VARCHAR(64) NOT NULL UNIQUE,
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_registration (event_id, email),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mail_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(50) NOT NULL,
  recipient VARCHAR(255) NOT NULL,
  error_message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_events_date_category ON events (event_date, category);

INSERT INTO categories (slug,label,color) VALUES
('tech','Tech','#2563EB'),('design','Design','#7C3AED'),('business','Business','#EA580C'),('science','Science','#16A34A');

INSERT INTO users (name,email,password_hash,role) VALUES
('Admin ENSA','admin@ensa.ma','$2y$10$example','admin'),
('Walid Bouarifi','walid.bouarifi@gmail.com','$2y$10$example','organizer'),
('Sara Amrani','sara@example.ma','$2y$10$example','organizer'),
('Youssef Alaoui','youssef@example.ma','$2y$10$example','organizer'),
('Nora Bennani','nora@example.ma','$2y$10$example','organizer');

INSERT INTO events (title,description,event_date,location,capacity,category,organizer_email) VALUES
('DevFest Marrakech 2026','Conférence tech avec talks, ateliers et networking.','2026-06-20 09:00:00','ENSA Marrakech',200,'tech','walid.bouarifi@gmail.com'),
('UX Design Workshop','Atelier intensif UX, prototypage et tests utilisateurs.','2026-07-12 14:00:00','Marrakech Design Lab',30,'design','walid.bouarifi@gmail.com'),
('Startup Weekend Marrakech','54h pour lancer une startup avec mentors et jury.','2026-08-30 18:00:00','Université Cadi Ayyad',60,'business','walid.bouarifi@gmail.com');

INSERT INTO registrations (event_id,name,email,token,registered_at) VALUES
(1,'Ali Mansouri','ali@example.ma','aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',NOW()),
(1,'Imane El Fassi','imane@example.ma','bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',NOW()),
(2,'Karim Idrissi','karim@example.ma','cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc',NOW()),
(2,'Hiba Raji','hiba@example.ma','dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd',NOW()),
(3,'Mehdi Najjar','mehdi@example.ma','eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee',NOW());
