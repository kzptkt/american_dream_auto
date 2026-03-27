-- American Dream Auto Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS american_dream_auto;
USE american_dream_auto;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    phone VARCHAR(50) NULL,
    city_country VARCHAR(255) NULL,
    preferred_contact ENUM('email', 'phone', 'whatsapp') DEFAULT 'email',
    shipping_destination VARCHAR(255) NULL,
    bio TEXT NULL,
    profile_image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cars table
CREATE TABLE cars (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    year INT NOT NULL,
    mileage INT NOT NULL,
    fuel_type VARCHAR(50) NOT NULL,
    transmission VARCHAR(50) NOT NULL,
    engine VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) NULL,
    description TEXT,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Inquiries table
CREATE TABLE inquiries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    car_id INT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_review', 'answered', 'closed') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE SET NULL
);

-- Reviews table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    title VARCHAR(120) NOT NULL,
    content TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_at TIMESTAMP NULL DEFAULT NULL,
    approved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert sample cars data
INSERT INTO cars (brand, model, year, mileage, fuel_type, transmission, engine, price, image, description, is_featured) VALUES
('Ford', 'Mustang', 2010, 65000, 'Бензин', 'Автоматична', '5.0L V8', 31000.00, 'OIP.jpg', 'Класически американски мускулен автомобил с агресивен дизайн и върхови характеристики. Идеален за шофьори, търсещи мощност, стил и неповторимо изживяване.', TRUE),
('Chevrolet', 'Camaro', 2012, 58000, 'Бензин', 'Автоматична', '6.2L V8', 37000.00, '21.webp', 'Мощният Camaro предлага невероятна производителност и стил. Със своя 6.2L V8 двигател и спортна динамика, това е автомобил за истинските ентусиасти.', TRUE),
('Jeep', 'Wrangler', 2016, 45000, 'Бензин', 'Автоматична', '3.6L V6', 40000.00, 'jeep-wrangler-3-6-v6-sahara-auto-4wd-euro-5-2dr-euro-5-838980409-1.webp', 'Легендарният Jeep Wrangler е символ на свобода и приключения. С 4x4 задвижване и отлични офроуд възможности, той е готов за всяко предизвикателство.', TRUE),
('Tesla', 'Model 3', 2020, 15000, 'Електрически', 'Автоматична', 'Електрически', 55000.00, 'tesla 3.jpg.jpg', 'Бъдещето на мобилността е тук. Tesla Model 3 предлага изключителна ефективност, нулеви емисии и невероятно ускорение с електрическо задвижване.', FALSE),
('Chevrolet', 'Corvette', 2018, 25000, 'Бензин', 'Автоматична', '6.2L V8', 65000.00, 'Used-2015-Chevrolet-Corvette-Z06-1627218137.jpg', 'Corvette е американска икона на спортните автомобили. Със своя мощен V8 двигател и аеродинамичен дизайн, той предлага ненадмината производителност.', FALSE),
('Dodge', 'Charger', 2017, 42000, 'Бензин', 'Автоматична', '5.7L V8 HEMI', 41000.00, 'Used-2018-Dodge-CHARGER-RT-392-SCAT-PACK-NAV-BEATS-SUNROOF-BREMBO-REARVIEW-1638890001.jpg', 'Dodge Charger с легендарния HEMI V8 двигател предлага мощност и комфорт. Идеален за ежедневно шофиране с мускулен характер.', FALSE);
