-- ============================================================
--  HOTEL MANAGEMENT SYSTEM  -  DATABASE SCHEMA (structure only)
--  Database : hotel_management_system      Engine: InnoDB, utf8mb4
--  Tables (9): users, customers, staff, rooms, bookings, payments,
--              services, booking_services, reviews
--
--  SAFE TO RUN: contains no DROP, no TRUNCATE, no INSERT (no sample data).
--  Every statement is CREATE ... IF NOT EXISTS, so running it on your
--  existing database changes nothing that already exists.
--  Use it to (a) document the schema, or (b) build an EMPTY database
--  on another computer. Your sample users/rooms/bookings are NOT here.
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
