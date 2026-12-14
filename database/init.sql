
CREATE DATABASE IF NOT EXISTS sqli_lab
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE sqli_lab;

-- 1. Table des étudiants
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    department VARCHAR(100) NOT NULL
);

INSERT INTO students (name, email, department) VALUES
('Ahmed Benali', 'ahmed@example.test', 'Cybersecurity'),
('Sara Mansouri', 'sara@example.test', 'Software Engineering'),
('Yacine Bouziane', 'yacine@example.test', 'Cybersecurity');

-- 2. Table des utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'student'
);

INSERT INTO users (username, password, role)
VALUES
('admin', 'Admin123!', 'admin'),
('student', 'Student123!', 'student');

-- Comptes fictifs en clair pour ce laboratoire local uniquement.

-- 3. Table des produits
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category_id INT NOT NULL
);

INSERT INTO products (name, description, price, category_id) VALUES
('Laptop Demo', 'Ordinateur fictif', 850.00, 1),
('Keyboard Demo', 'Clavier fictif', 45.00, 1),
('Mouse Demo', 'Souris fictive', 20.00, 1),
('Monitor Demo', 'Ecran fictif', 180.00, 2),
('Webcam Demo', 'Camera fictive', 65.00, 2);

-- 4. Historique pédagogique
CREATE TABLE IF NOT EXISTS test_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scenario VARCHAR(50) NOT NULL,
    mode VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(30) NOT NULL
);

-- Vérification initiale
SELECT * FROM students;
SELECT * FROM products;
