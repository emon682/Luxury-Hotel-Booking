-- OPTIONAL. The website creates this table automatically the first time reviews are used,
-- so you normally do NOT need to run this file.
-- It only ADDS a new table. It never drops, alters or deletes anything that already exists.
-- To run by hand: phpMyAdmin > hotel_management_system > SQL tab > paste > Go.

USE hotel_management_system;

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
