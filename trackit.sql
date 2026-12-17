-- TrackIt database for XAMPP / phpMyAdmin.
-- Import this file in phpMyAdmin to create the database and sample records.
-- Re-importing drops and recreates these tables inside `trackit` only.

CREATE DATABASE IF NOT EXISTS trackit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trackit;

DROP TABLE IF EXISTS delivery_events;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    role ENUM('dispatcher', 'rider') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tracking_code VARCHAR(10) NOT NULL UNIQUE,
    sender_name VARCHAR(80) NOT NULL,
    sender_phone VARCHAR(20) NOT NULL,
    recipient_name VARCHAR(80) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    pickup_address VARCHAR(255) NOT NULL,
    dropoff_address VARCHAR(255) NOT NULL,
    parcel_description VARCHAR(255) NOT NULL,
    status ENUM('pending', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered') NOT NULL DEFAULT 'pending',
    rider_id INT NULL,
    pin_hash VARCHAR(255) NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    delivered_at DATETIME NULL,
    FOREIGN KEY (rider_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE delivery_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id INT NOT NULL,
    status ENUM('pending', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered') NOT NULL,
    note VARCHAR(255) NOT NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Demo accounts: all passwords are Passw0rd!
INSERT INTO users (id, full_name, email, phone, role, password_hash) VALUES
(1, 'Amina Yusuf', 'dispatcher@trackit.test', '+254712000111', 'dispatcher', '$2y$10$nqwGahwVwPTYUesRTQMxdOiOrUvpmW2NEM/dN4NYBmlocA.9GRf4S'),
(2, 'Brian Otieno', 'brian@trackit.test', '+254712000222', 'rider', '$2y$10$nqwGahwVwPTYUesRTQMxdOiOrUvpmW2NEM/dN4NYBmlocA.9GRf4S'),
(3, 'Faith Wanjiru', 'faith@trackit.test', '+254712000333', 'rider', '$2y$10$nqwGahwVwPTYUesRTQMxdOiOrUvpmW2NEM/dN4NYBmlocA.9GRf4S');

-- Demo PIN for all sample deliveries: 1234
INSERT INTO deliveries
(id, tracking_code, sender_name, sender_phone, recipient_name, recipient_phone,
 pickup_address, dropoff_address, parcel_description, status, rider_id,
 pin_hash, created_by, created_at, updated_at, delivered_at) VALUES
(1, 'TRK-4KD9PM', 'Wanjiku Collections', '0711223344', 'Mary Wambui', '0722334455',
 'Shop 4, Ngong Road, Nairobi', 'Wood Avenue, Kilimani, Nairobi', 'Small box - shoes', 'out_for_delivery', 2,
 '$2y$10$KHoGDpwyegUhkqzMaa6gb.ZOCz/xzQ1hy4OT6or6SY3dF4xBN2eoW', 1, '2026-11-25 11:00:00', '2026-11-25 12:43:00', NULL),
(2, 'TRK-7MT2QX', 'Brian Kariuki', '0722445566', 'Peter Kimani', '0733556677',
 'Kimathi Street, Nairobi', 'Mombasa Road, Nairobi', 'Envelope', 'in_transit', 3,
 '$2y$10$KHoGDpwyegUhkqzMaa6gb.ZOCz/xzQ1hy4OT6or6SY3dF4xBN2eoW', 1, '2026-11-25 10:30:00', '2026-11-25 11:49:00', NULL),
(3, 'TRK-9PLR4C', 'Faith Beauty Shop', '0733667788', 'Grace Achieng', '0744778899',
 'River Road, Nairobi', 'Ngara, Nairobi', 'Cosmetics pouch', 'assigned', 2,
 '$2y$10$KHoGDpwyegUhkqzMaa6gb.ZOCz/xzQ1hy4OT6or6SY3dF4xBN2eoW', 1, '2026-11-25 11:55:00', '2026-11-25 12:17:00', NULL),
(4, 'TRK-3JQ8WZ', 'Peter Mwangi', '0744889900', 'Samuel Mutua', '0755990011',
 'Thika Road, Nairobi', 'Kasarani, Nairobi', 'Phone charger', 'pending', NULL,
 '$2y$10$KHoGDpwyegUhkqzMaa6gb.ZOCz/xzQ1hy4OT6or6SY3dF4xBN2eoW', 1, '2026-11-25 12:10:00', '2026-11-25 12:10:00', NULL),
(5, 'TRK-2WD7YB', 'Alex Mwenda', '0766223344', 'James Ouma', '0777334455',
 'Yaya Centre, Nairobi', 'South B, Nairobi', 'Laptop bag', 'delivered', 2,
 '$2y$10$KHoGDpwyegUhkqzMaa6gb.ZOCz/xzQ1hy4OT6or6SY3dF4xBN2eoW', 1, '2026-11-24 06:20:00', '2026-11-24 08:15:00', '2026-11-24 08:15:00');

INSERT INTO delivery_events (delivery_id, status, note, created_by, created_at) VALUES
(1, 'pending', 'Delivery booked.', NULL, '2026-11-25 11:00:00'),
(1, 'assigned', 'A rider has been assigned.', 1, '2026-11-25 11:22:00'),
(1, 'picked_up', 'Parcel picked up from the sender.', 2, '2026-11-25 11:48:00'),
(1, 'in_transit', 'Parcel is on the way.', 2, '2026-11-25 12:19:00'),
(1, 'out_for_delivery', 'Rider is delivering the parcel.', 2, '2026-11-25 12:43:00'),
(2, 'pending', 'Delivery booked.', NULL, '2026-11-25 10:30:00'),
(2, 'assigned', 'A rider has been assigned.', 1, '2026-11-25 10:52:00'),
(2, 'picked_up', 'Parcel picked up from the sender.', 3, '2026-11-25 11:18:00'),
(2, 'in_transit', 'Parcel is on the way.', 3, '2026-11-25 11:49:00'),
(3, 'pending', 'Delivery booked.', NULL, '2026-11-25 11:55:00'),
(3, 'assigned', 'A rider has been assigned.', 1, '2026-11-25 12:17:00'),
(4, 'pending', 'Delivery booked.', NULL, '2026-11-25 12:10:00'),
(5, 'pending', 'Delivery booked.', NULL, '2026-11-24 06:20:00'),
(5, 'assigned', 'A rider has been assigned.', 1, '2026-11-24 06:42:00'),
(5, 'picked_up', 'Parcel picked up from the sender.', 2, '2026-11-24 07:08:00'),
(5, 'in_transit', 'Parcel is on the way.', 2, '2026-11-24 07:39:00'),
(5, 'out_for_delivery', 'Rider is delivering the parcel.', 2, '2026-11-24 08:03:00'),
(5, 'delivered', 'Parcel handed over with the customer PIN.', 2, '2026-11-24 08:15:00');
