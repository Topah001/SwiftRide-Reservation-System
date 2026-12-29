-- ============================================================
-- SwiftRide - Online Bus Reservation System
-- University of Embu | TechCentric Group | 2026
--
-- HOW TO IMPORT:
--   1. Open phpMyAdmin at http://localhost/phpmyadmin
--   2. Create a new database named: bus_system
--   3. Select the bus_system database
--   4. Click Import > Choose File > select this file > Go
-- ============================================================

CREATE DATABASE IF NOT EXISTS bus_system;
USE bus_system;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL,
    phone      VARCHAR(20)  DEFAULT NULL,
    password   VARCHAR(255) NOT NULL,
    blocked    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin table
CREATE TABLE IF NOT EXISTS admin (
    id       INT          AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Buses table
CREATE TABLE IF NOT EXISTS buses (
    id          INT          AUTO_INCREMENT PRIMARY KEY,
    bus_name    VARCHAR(100) NOT NULL,
    bus_number  VARCHAR(50)  NOT NULL,
    total_seats INT          NOT NULL,
    bus_type    VARCHAR(50)  DEFAULT 'Standard'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Routes table
CREATE TABLE IF NOT EXISTS routes (
    id             INT           AUTO_INCREMENT PRIMARY KEY,
    origin         VARCHAR(100)  NOT NULL,
    destination    VARCHAR(100)  NOT NULL,
    departure_time TIME          NOT NULL,
    arrival_time   TIME          NOT NULL,
    price          DECIMAL(10,2) NOT NULL,
    bus_id         INT           DEFAULT NULL,
    travel_date    DATE          DEFAULT NULL,
    CONSTRAINT fk_routes_bus FOREIGN KEY (bus_id) REFERENCES buses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seats table
CREATE TABLE IF NOT EXISTS seats (
    id          INT         AUTO_INCREMENT PRIMARY KEY,
    bus_id      INT         DEFAULT NULL,
    seat_number INT         NOT NULL,
    status      VARCHAR(20) DEFAULT 'available',
    CONSTRAINT fk_seats_bus FOREIGN KEY (bus_id) REFERENCES buses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id           INT           AUTO_INCREMENT PRIMARY KEY,
    user_id      INT           DEFAULT NULL,
    route_id     INT           DEFAULT NULL,
    seat_number  INT           DEFAULT NULL,
    total_price  DECIMAL(10,2) DEFAULT NULL,
    booking_date TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status       VARCHAR(20)   DEFAULT 'pending',
    base_price   DECIMAL(10,2) DEFAULT NULL,
    booking_fee  DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount     DECIMAL(10,2) NOT NULL DEFAULT 0,
    promo_code   VARCHAR(20)   DEFAULT NULL,
    travel_date  DATE          DEFAULT NULL,
    INDEX idx_trip (route_id, travel_date, status),
    CONSTRAINT fk_bookings_user  FOREIGN KEY (user_id)  REFERENCES users  (id),
    CONSTRAINT fk_bookings_route FOREIGN KEY (route_id) REFERENCES routes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id             INT           AUTO_INCREMENT PRIMARY KEY,
    booking_id     INT           DEFAULT NULL,
    amount         DECIMAL(10,2) DEFAULT NULL,
    phone_number   VARCHAR(20)   DEFAULT NULL,
    mpesa_code     VARCHAR(50)   DEFAULT NULL,
    payment_status VARCHAR(20)   DEFAULT 'pending',
    payment_date   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id             INT       AUTO_INCREMENT PRIMARY KEY,
    user_id        INT       NOT NULL,
    booking_id     INT       NOT NULL,
    rating         TINYINT   NOT NULL,
    route_rating   TINYINT   DEFAULT NULL,
    driver_rating  TINYINT   DEFAULT NULL,
    comfort_rating TINYINT   DEFAULT NULL,
    review_text    TEXT      DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_booking_review (booking_id),
    CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)    REFERENCES users    (id),
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Promo codes table
CREATE TABLE IF NOT EXISTS promo_codes (
    id             INT           AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20)   NOT NULL,
    discount_type  ENUM('percent','fixed') DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    max_uses       INT           DEFAULT 100,
    used_count     INT           DEFAULT 0,
    valid_until    DATE          DEFAULT NULL,
    active         TINYINT(1)    DEFAULT 1,
    description    VARCHAR(200)  DEFAULT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System settings table
CREATE TABLE IF NOT EXISTS system_settings (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(100) NOT NULL,
    setting_value TEXT         DEFAULT NULL,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Rate limiting table (login attempts)
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT          AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45)  NOT NULL,
    email        VARCHAR(255) DEFAULT NULL,
    attempt_time TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip   (ip_address),
    INDEX idx_time (attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password reset tokens table
CREATE TABLE IF NOT EXISTS auth_tokens (
    id         INT         AUTO_INCREMENT PRIMARY KEY,
    user_id    INT         NOT NULL,
    token      VARCHAR(64) NOT NULL,
    token_type ENUM('password_reset','email_verify') DEFAULT 'password_reset',
    expires_at DATETIME    NOT NULL,
    used_at    DATETIME    DEFAULT NULL,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_token (token),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Security events log table
CREATE TABLE IF NOT EXISTS security_log (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50)  NOT NULL,
    user_id    INT          DEFAULT NULL,
    ip_address VARCHAR(45)  DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    details    TEXT         DEFAULT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event (event_type),
    INDEX idx_ip    (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Admin account
-- Password is 'admin123' stored as bcrypt hash (cost 12)
-- Change this immediately after first login via Settings
INSERT INTO admin (username, password) VALUES
('admin', '$2y$12$HLcjlxAQuWqm0cFnvJwZIeQq724hyZAboPVO2yvTcawZLPEGLcLf2');

-- Sample buses
INSERT INTO buses (bus_name, bus_number, total_seats, bus_type) VALUES
('Nairobi Express',   'KCA 123A', 40, 'Executive'),
('Coast Shuttle',     'KBB 456B', 36, 'Standard'),
('Mountain View Bus', 'KCC 789C', 44, 'Standard'),
('Capital Coach',     'KDD 321D', 40, 'VIP');

-- Sample routes (an empty travel_date means the bus runs every day)
INSERT INTO routes (origin, destination, departure_time, arrival_time, price, bus_id, travel_date) VALUES
('Nairobi', 'Mombasa', '08:00:00', '16:00:00', 1200.00, 1, NULL),
('Nairobi', 'Kisumu',  '07:00:00', '13:00:00',  900.00, 2, NULL),
('Nairobi', 'Nakuru',  '06:00:00', '09:00:00',  500.00, 3, NULL),
('Nairobi', 'Embu',    '09:00:00', '11:30:00',  400.00, 4, NULL),
('Mombasa', 'Nairobi', '20:00:00', '04:00:00', 1200.00, 1, NULL),
('Kisumu',  'Nairobi', '18:00:00', '00:00:00',  900.00, 2, NULL);

-- Auto-generate seats for all buses
INSERT INTO seats (bus_id, seat_number, status)
SELECT b.id, n.num, 'available'
FROM buses b
JOIN (
    SELECT  1 num UNION SELECT  2 UNION SELECT  3 UNION SELECT  4 UNION SELECT  5
    UNION SELECT  6 UNION SELECT  7 UNION SELECT  8 UNION SELECT  9 UNION SELECT 10
    UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
    UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19 UNION SELECT 20
    UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24 UNION SELECT 25
    UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29 UNION SELECT 30
    UNION SELECT 31 UNION SELECT 32 UNION SELECT 33 UNION SELECT 34 UNION SELECT 35
    UNION SELECT 36 UNION SELECT 37 UNION SELECT 38 UNION SELECT 39 UNION SELECT 40
    UNION SELECT 41 UNION SELECT 42 UNION SELECT 43 UNION SELECT 44
) n ON n.num <= b.total_seats;

-- Sample promo codes
INSERT IGNORE INTO promo_codes (code, discount_type, discount_value, max_uses, description, valid_until) VALUES
('JAMBO20',  'percent', 20.00, 500, 'New user welcome discount',  DATE_ADD(CURDATE(), INTERVAL 60 DAY)),
('SAFARI10', 'percent', 10.00, 200, 'Safari season discount',     DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
('EMBU50',   'fixed',   50.00, 100, 'University of Embu student', DATE_ADD(CURDATE(), INTERVAL 90 DAY));

-- System default settings
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('site_name',        'SwiftRide'),
('site_tagline',     'Kenya''s Premier Bus Booking Platform'),
('mpesa_paybill',    '123456'),
('contact_email',    'hello@SwiftRide.co.ke'),
('contact_phone',    '+254 700 123 456'),
('booking_fee',      '0'),
('cancellation_hrs', '2'),
('maintenance_mode', '0');
