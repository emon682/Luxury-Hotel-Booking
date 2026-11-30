-- ============================================================
--  HOTEL MANAGEMENT SYSTEM  -  FULL DATABASE (structure + sample data)
--  Database : hotel_management_system      Engine: InnoDB, utf8mb4
--  Tables (9): users, customers, staff, rooms, bookings, payments,
--              services, booking_services, reviews
--  Sample accounts: admin, staff, nadia, tanvir, customer, michael,
--                   aisha, david, priya, omar   (password: Password@123)
--
--  HOW TO USE (phpMyAdmin > Import tab > choose this file > Go)
--    * For a NEW / EMPTY MySQL server (another computer, submission demo).
--    * This file contains NO DROP statement. If the tables already hold
--      data (like your working XAMPP database) the import simply stops
--      with a duplicate-key error and changes nothing - so do NOT import
--      it over your working database; it is not needed there.
-- ============================================================

CREATE DATABASE IF NOT EXISTS hotel_management_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_management_system;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- USERS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  user_id     INT AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL,              -- password_hash() output
  email       VARCHAR(100) NOT NULL,
  role        VARCHAR(20)  NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_username UNIQUE (username),
  CONSTRAINT uq_users_email    UNIQUE (email),
  CONSTRAINT chk_users_role    CHECK (role IN ('admin','staff','customer'))
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CUSTOMERS  (USERS 1 : 1 CUSTOMERS)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
  customer_id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id                INT          NOT NULL,
  full_name              VARCHAR(100) NOT NULL,
  phone                  VARCHAR(20)  NOT NULL,
  email                  VARCHAR(100) NOT NULL,
  address                VARCHAR(255) NOT NULL,
  identification_number  VARCHAR(50)  NOT NULL,
  CONSTRAINT uq_customers_user  UNIQUE (user_id),
  CONSTRAINT uq_customers_email UNIQUE (email),
  CONSTRAINT uq_customers_idnum UNIQUE (identification_number),
  CONSTRAINT fk_customers_user FOREIGN KEY (user_id)
      REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- STAFF  (USERS 1 : 1 STAFF)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff (
  staff_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT          NOT NULL,
  full_name  VARCHAR(100) NOT NULL,
  phone      VARCHAR(20)  NOT NULL,
  email      VARCHAR(100) NOT NULL,
  position   VARCHAR(50)  NOT NULL,
  hire_date  DATE         NOT NULL,
  CONSTRAINT uq_staff_user  UNIQUE (user_id),
  CONSTRAINT uq_staff_email UNIQUE (email),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id)
      REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ROOMS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rooms (
  room_id          INT AUTO_INCREMENT PRIMARY KEY,
  room_number      VARCHAR(20)   NOT NULL,
  room_type        VARCHAR(50)   NOT NULL,
  price_per_night  DECIMAL(10,2) NOT NULL,
  capacity         INT           NOT NULL,
  status           VARCHAR(20)   NOT NULL DEFAULT 'Available',
  description      TEXT          NOT NULL,
  CONSTRAINT uq_rooms_number UNIQUE (room_number),
  CONSTRAINT chk_rooms_price    CHECK (price_per_night > 0),
  CONSTRAINT chk_rooms_capacity CHECK (capacity > 0),
  CONSTRAINT chk_rooms_status   CHECK (status IN ('Available','Occupied','Maintenance')),
  INDEX idx_rooms_type (room_type),
  INDEX idx_rooms_status (status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BOOKINGS
--   CUSTOMERS 1:N BOOKINGS, ROOMS 1:N BOOKINGS, STAFF 1:N BOOKINGS
--   staff_id may be NULL until a staff member is assigned
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
  booking_id        INT AUTO_INCREMENT PRIMARY KEY,
  customer_id       INT           NOT NULL,
  room_id           INT           NOT NULL,
  staff_id          INT           NULL,
  check_in_date     DATE          NOT NULL,
  check_out_date    DATE          NOT NULL,
  booking_date      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  number_of_guests  INT           NOT NULL,
  booking_status    VARCHAR(20)   NOT NULL DEFAULT 'Pending',
  total_amount      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT chk_bookings_dates  CHECK (check_out_date > check_in_date),
  CONSTRAINT chk_bookings_guests CHECK (number_of_guests > 0),
  CONSTRAINT chk_bookings_total  CHECK (total_amount >= 0),
  CONSTRAINT chk_bookings_status CHECK (booking_status IN
      ('Pending','Confirmed','Checked-in','Checked-out','Cancelled')),
  CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_id)
      REFERENCES customers(customer_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id)
      REFERENCES rooms(room_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_staff FOREIGN KEY (staff_id)
      REFERENCES staff(staff_id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_bookings_room_dates (room_id, check_in_date, check_out_date),
  INDEX idx_bookings_customer (customer_id),
  INDEX idx_bookings_staff (staff_id),
  INDEX idx_bookings_status (booking_status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PAYMENTS  (BOOKINGS 1 : N PAYMENTS)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
  payment_id             INT AUTO_INCREMENT PRIMARY KEY,
  booking_id             INT           NOT NULL,
  payment_date           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  amount                 DECIMAL(10,2) NOT NULL,
  payment_method         VARCHAR(30)   NOT NULL,
  payment_status         VARCHAR(20)   NOT NULL,
  transaction_reference  VARCHAR(100)  NOT NULL,
  CONSTRAINT uq_payments_reference UNIQUE (transaction_reference),
  CONSTRAINT chk_payments_amount CHECK (amount > 0),
  CONSTRAINT chk_payments_method CHECK (payment_method IN ('Cash','Card','Bank Transfer')),
  CONSTRAINT chk_payments_status CHECK (payment_status IN ('Paid','Pending','Failed','Refunded')),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id)
      REFERENCES bookings(booking_id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_payments_booking (booking_id),
  INDEX idx_payments_date (payment_date)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SERVICES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
  service_id           INT AUTO_INCREMENT PRIMARY KEY,
  service_name         VARCHAR(100)  NOT NULL,
  description          TEXT          NOT NULL,
  price                DECIMAL(10,2) NOT NULL,
  availability_status  VARCHAR(20)   NOT NULL DEFAULT 'Available',
  CONSTRAINT uq_services_name UNIQUE (service_name),
  CONSTRAINT chk_services_price CHECK (price >= 0),
  CONSTRAINT chk_services_avail CHECK (availability_status IN ('Available','Unavailable'))
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BOOKING_SERVICES  (junction: BOOKINGS M : N SERVICES)
-- service_price is a snapshot of the price when the service was added
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking_services (
  booking_service_id  INT AUTO_INCREMENT PRIMARY KEY,
  booking_id          INT           NOT NULL,
  service_id          INT           NOT NULL,
  quantity            INT           NOT NULL,
  service_price       DECIMAL(10,2) NOT NULL,
  subtotal            DECIMAL(10,2) NOT NULL,
  CONSTRAINT chk_bs_quantity CHECK (quantity > 0),
  CONSTRAINT chk_bs_subtotal CHECK (subtotal >= 0),
  CONSTRAINT fk_bs_booking FOREIGN KEY (booking_id)
      REFERENCES bookings(booking_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bs_service FOREIGN KEY (service_id)
      REFERENCES services(service_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_bs_booking (booking_id),
  INDEX idx_bs_service (service_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- REVIEWS  (added in the upgrade)
--   CUSTOMERS 1:N REVIEWS, ROOMS 1:N REVIEWS, BOOKINGS 1:1 REVIEWS
--   (one review per booking - enforced by UNIQUE on booking_id)
--   The website also creates this table automatically if it is missing.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
  review_id   INT AUTO_INCREMENT PRIMARY KEY,
  booking_id  INT           NOT NULL,
  customer_id INT           NOT NULL,
  room_id     INT           NOT NULL,
  rating      TINYINT       NOT NULL,
  comment     VARCHAR(1000) NULL,
  is_visible  TINYINT(1)    NOT NULL DEFAULT 1,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reviews_booking (booking_id),
  KEY idx_reviews_room (room_id),
  KEY idx_reviews_customer (customer_id),
  CONSTRAINT fk_reviews_booking  FOREIGN KEY (booking_id)  REFERENCES bookings(booking_id)   ON DELETE CASCADE,
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_room     FOREIGN KEY (room_id)     REFERENCES rooms(room_id)         ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  SAMPLE DATA  (the reviews table starts empty - guests add reviews
--  from the website after check-out)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO users (user_id, username, password, email, role, created_at) VALUES
(1,  'admin',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'admin@grandcrest.com',    'admin',    '2026-01-05 09:00:00'),
(2,  'staff',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'rahim.uddin@grandcrest.com', 'staff',   '2026-01-10 09:00:00'),
(3,  'nadia',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'nadia.karim@grandcrest.com', 'staff',   '2026-01-10 09:05:00'),
(4,  'tanvir',   '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'tanvir.ahmed@grandcrest.com','staff',   '2026-02-01 09:00:00'),
(5,  'customer', '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'sarah.johnson@example.com', 'customer', '2026-03-12 14:20:00'),
(6,  'michael',  '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'michael.chen@example.com',  'customer', '2026-03-20 10:10:00'),
(7,  'aisha',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'aisha.rahman@example.com',  'customer', '2026-04-02 11:45:00'),
(8,  'david',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'david.miller@example.com',  'customer', '2026-04-18 16:30:00'),
(9,  'priya',    '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'priya.sharma@example.com',  'customer', '2026-05-07 09:15:00'),
(10, 'omar',     '$2y$10$mTuW0Y6UygYU1eH5bIji/e6HLV.AWhT14KJ0UMEm.ZIaNE6A53mse', 'omar.farooq@example.com',   'customer', '2026-05-25 13:00:00');

INSERT INTO customers (customer_id, user_id, full_name, phone, email, address, identification_number) VALUES
(1, 5,  'Sarah Johnson', '+1-555-0142',    'sarah.johnson@example.com', '221 Maple Street, Boston, MA, USA',        'US-P-48201937'),
(2, 6,  'Michael Chen',  '+65-8123-4567',  'michael.chen@example.com',  '18 Orchard Road, Singapore',               'SG-NRIC-S8812345A'),
(3, 7,  'Aisha Rahman',  '+880-1711-223344','aisha.rahman@example.com', 'House 12, Road 5, Dhanmondi, Dhaka',       'BD-NID-1987654321'),
(4, 8,  'David Miller',  '+44-7700-900123','david.miller@example.com',  '45 Kings Road, London, UK',                'UK-P-554433221'),
(5, 9,  'Priya Sharma',  '+91-98765-43210','priya.sharma@example.com',  '7 MG Road, Bengaluru, India',              'IN-AAD-9988776655'),
(6, 10, 'Omar Farooq',   '+971-50-123-4567','omar.farooq@example.com',  'Marina Walk 21, Dubai, UAE',               'AE-EID-784199012345');

INSERT INTO staff (staff_id, user_id, full_name, phone, email, position, hire_date) VALUES
(1, 2, 'Rahim Uddin', '+880-1811-100200', 'rahim.uddin@grandcrest.com',  'Front Desk Manager', '2024-03-01'),
(2, 3, 'Nadia Karim', '+880-1811-100201', 'nadia.karim@grandcrest.com',  'Reservations Officer','2024-07-15'),
(3, 4, 'Tanvir Ahmed','+880-1811-100202', 'tanvir.ahmed@grandcrest.com', 'Guest Relations',    '2025-02-10');

INSERT INTO rooms (room_id, room_number, room_type, price_per_night, capacity, status, description) VALUES
(1,  '101', 'Single',             60.00, 1, 'Available',   'Cozy single room with a work desk, fast Wi-Fi and a city-facing window.'),
(2,  '102', 'Single',             60.00, 1, 'Available',   'Quiet single room with a queen bed, rain shower and complimentary tea set.'),
(3,  '201', 'Double',             95.00, 2, 'Available',   'Bright double room with a king bed, smart TV and a small seating area.'),
(4,  '202', 'Double',             95.00, 2, 'Available',   'Comfortable double room with twin or king bed configuration and garden view.'),
(5,  '203', 'Double',            100.00, 2, 'Occupied',    'Corner double room with extra natural light, mini fridge and balcony access.'),
(6,  '301', 'Deluxe',            150.00, 3, 'Available',   'Spacious deluxe room with a king bed, sofa, bathtub and panoramic city view.'),
(7,  '302', 'Deluxe',            150.00, 3, 'Available',   'Elegant deluxe room featuring premium bedding, espresso machine and workspace.'),
(8,  '303', 'Deluxe',            160.00, 3, 'Occupied',    'Top-floor deluxe room with a private balcony and skyline views.'),
(9,  '401', 'Suite',             260.00, 4, 'Available',   'Two-room suite with a separate living area, dining nook and luxury bathroom.'),
(10, '402', 'Suite',             280.00, 4, 'Available',   'Executive suite with lounge access, jacuzzi tub and complimentary breakfast.'),
(11, '501', 'Presidential Suite',520.00, 6, 'Available',   'Our finest accommodation: three bedrooms, private terrace, butler service and panoramic views.'),
(12, '103', 'Family Room',       180.00, 5, 'Maintenance', 'Large family room with two queen beds and a kids corner. Currently under renovation.');

INSERT INTO services (service_id, service_name, description, price, availability_status) VALUES
(1, 'Room Service',   'In-room dining from our 24-hour menu, delivered to your door.',          15.00, 'Available'),
(2, 'Laundry',        'Same-day laundry and pressing, price per bag.',                          12.00, 'Available'),
(3, 'Restaurant Dining','Chef tasting menu at the Crest Restaurant, price per person.',          35.00, 'Available'),
(4, 'Spa Treatment',  'Sixty-minute signature massage at the Serenity Spa.',                    80.00, 'Available'),
(5, 'Airport Pickup', 'Private chauffeur transfer from the airport to the hotel.',               40.00, 'Available'),
(6, 'Extra Bed',      'Additional bed with premium linen, price per night.',                    25.00, 'Available'),
(7, 'Mini Bar Refill','Complete refill of the in-room mini bar.',                               20.00, 'Available'),
(8, 'City Tour',      'Guided half-day city sightseeing tour. Seasonally suspended.',           60.00, 'Unavailable');

INSERT INTO bookings (booking_id, customer_id, room_id, staff_id, check_in_date, check_out_date, booking_date, number_of_guests, booking_status, total_amount) VALUES
(1,  1, 3,  1,    '2026-06-10', '2026-06-13', '2026-06-01 10:00:00', 2, 'Checked-out',  285.00),
(2,  2, 6,  2,    '2026-07-05', '2026-07-09', '2026-06-25 15:30:00', 2, 'Checked-out',  624.00),
(3,  3, 9,  1,    '2026-08-14', '2026-08-17', '2026-08-01 09:10:00', 3, 'Checked-out',  900.00),
(4,  4, 1,  3,    '2026-09-02', '2026-09-04', '2026-08-28 18:45:00', 1, 'Checked-out',  120.00),
(5,  5, 4,  2,    '2026-09-20', '2026-09-23', '2026-09-10 12:00:00', 2, 'Checked-out',  315.00),
(6,  6, 7,  1,    '2026-10-10', '2026-10-14', '2026-10-02 08:20:00', 3, 'Checked-out',  670.00),
(7,  1, 10, 2,    '2026-10-25', '2026-10-29', '2026-10-12 19:00:00', 4, 'Checked-out', 1320.00),
(8,  2, 5,  3,    '2026-11-03', '2026-11-07', '2026-10-28 11:25:00', 2, 'Checked-in',   415.00),
(9,  3, 8,  1,    '2026-11-04', '2026-11-08', '2026-10-30 14:40:00', 2, 'Checked-in',   640.00),
(10, 4, 11, 2,    '2026-11-20', '2026-11-23', '2026-11-02 16:05:00', 4, 'Confirmed',   1560.00),
(11, 5, 2,  NULL, '2026-11-15', '2026-11-17', '2026-11-04 20:15:00', 1, 'Pending',      120.00),
(12, 6, 6,  3,    '2026-12-20', '2026-12-27', '2026-11-03 10:30:00', 3, 'Confirmed',   1050.00),
(13, 1, 3,  NULL, '2026-11-10', '2026-11-12', '2026-11-01 09:00:00', 2, 'Cancelled',    190.00);

INSERT INTO booking_services (booking_service_id, booking_id, service_id, quantity, service_price, subtotal) VALUES
(1, 2, 2, 2, 12.00,  24.00),
(2, 3, 4, 1, 80.00,  80.00),
(3, 3, 5, 1, 40.00,  40.00),
(4, 5, 1, 2, 15.00,  30.00),
(5, 6, 3, 2, 35.00,  70.00),
(6, 7, 4, 2, 80.00, 160.00),
(7, 7, 5, 1, 40.00,  40.00),
(8, 8, 1, 1, 15.00,  15.00);

INSERT INTO payments (payment_id, booking_id, payment_date, amount, payment_method, payment_status, transaction_reference) VALUES
(1,  1,  '2026-06-13 11:05:00',  285.00, 'Card',          'Paid',    'TXN-20260613-0001'),
(2,  2,  '2026-07-09 10:40:00',  624.00, 'Bank Transfer', 'Paid',    'TXN-20260709-0002'),
(3,  3,  '2026-08-17 12:15:00',  900.00, 'Card',          'Paid',    'TXN-20260817-0003'),
(4,  4,  '2026-09-04 09:50:00',  120.00, 'Cash',          'Paid',    'TXN-20260904-0004'),
(5,  5,  '2026-09-23 11:30:00',  315.00, 'Cash',          'Paid',    'TXN-20260923-0005'),
(6,  6,  '2026-10-14 10:10:00',  670.00, 'Card',          'Paid',    'TXN-20261014-0006'),
(7,  7,  '2026-10-29 11:55:00', 1320.00, 'Bank Transfer', 'Paid',    'TXN-20261029-0007'),
(8,  8,  '2026-11-03 14:10:00',  200.00, 'Card',          'Paid',    'TXN-20261103-0008'),
(9,  9,  '2026-11-04 15:20:00',  300.00, 'Cash',          'Paid',    'TXN-20261104-0009'),
(10, 10, '2026-11-05 09:30:00',  500.00, 'Card',          'Paid',    'TXN-20261105-0010'),
(11, 12, '2026-11-04 17:00:00',  500.00, 'Bank Transfer', 'Pending', 'TXN-20261104-0011');

SET FOREIGN_KEY_CHECKS = 1;
