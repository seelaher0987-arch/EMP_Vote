CREATE DATABASE IF NOT EXISTS employee_feedback CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE employee_feedback;

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  role VARCHAR(150),
  avatar_path VARCHAR(255) DEFAULT 'image/david.png',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  score TINYINT NOT NULL,
  comment TEXT,
  tags VARCHAR(255),
  client_name VARCHAR(100) DEFAULT 'Anonymous Customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

-- Explicit IDs so they match what's already live in phpMyAdmin.
-- Safe to combine with AUTO_INCREMENT: MySQL just won't reuse these numbers later.
INSERT INTO employees (id, name, role, avatar_path) VALUES
  (1, 'David',           'Customer Service-Cotton',  'image/david.png'),
  (2, 'Sarah Jenkins',   'Technical Support',        'image/sarah.png'),
  (3, 'Michael Chang',   'Sales Representative',     'image/michael.png'),
  (4, 'Emily Rodriguez', 'Operations Specialist',    'image/emily.png'),
  (5, 'James Wilson',    'Marketing Coordinator',    'image/james.png'),
  (6, 'Aaliyah Patel',   'Human Resources',          'image/aaliyah.png')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO reviews (employee_id, score, comment, tags, client_name, created_at) VALUES
(1, 5, 'Exceptional system logic setup! Very easy to use.', 'Friendly,Professional', 'James R.', NOW() - INTERVAL 2 HOUR),
(1, 4, 'Fast deployment and excellent clean application structure.', 'Fast,Helpful', 'Maria K.', NOW() - INTERVAL 1 DAY),
(1, 3, 'Good service delivery.', 'Professional', 'Robert S.', NOW() - INTERVAL 3 DAY);