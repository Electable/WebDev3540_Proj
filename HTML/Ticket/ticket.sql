CREATE DATABASE IF NOT EXISTS eventhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventhub;

-- EventHub ticketing module ONLY: exactly the five tables owned by this team member.
-- User/customer tables are intentionally not created here. Integrate their IDs through config.php.

CREATE TABLE events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attached_event VARCHAR(160) NULL,
  category VARCHAR(100) NOT NULL,
  record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NOT NULL,
  INDEX idx_events_category (category)
) ENGINE=InnoDB;

CREATE TABLE event_details (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id BIGINT UNSIGNED NOT NULL,
  event_name VARCHAR(180) NOT NULL,
  details TEXT NULL,
  event_datetime DATETIME NOT NULL,
  tickets INT UNSIGNED NOT NULL DEFAULT 0,
  seats INT UNSIGNED NOT NULL DEFAULT 0,
  income DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NOT NULL,
  CONSTRAINT fk_event_details_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  UNIQUE KEY uq_event_details_event (event_id),
  INDEX idx_event_details_datetime (event_datetime)
) ENGINE=InnoDB;

CREATE TABLE tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  attached_event BIGINT UNSIGNED NOT NULL,
  description VARCHAR(255) NULL,
  record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NOT NULL,
  CONSTRAINT fk_tickets_event FOREIGN KEY (attached_event) REFERENCES events(id) ON DELETE CASCADE,
  INDEX idx_tickets_event (attached_event)
) ENGINE=InnoDB;

CREATE TABLE seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_id VARCHAR(30) NOT NULL,
  availability ENUM('available','reserved','sold','unavailable') NOT NULL DEFAULT 'available',
  ticket_id BIGINT UNSIGNED NULL,
  seat_num VARCHAR(12) NOT NULL,
  record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NOT NULL,
  CONSTRAINT fk_seats_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL,
  UNIQUE KEY uq_seat_ticket_number (ticket_id, seat_num)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  total_cost DECIMAL(12,2) NOT NULL,
  contents LONGTEXT NOT NULL COMMENT 'JSON array of purchased ticket and seat details',
  attached_customer BIGINT UNSIGNED NOT NULL COMMENT 'References the customer/user ID in the shared group Users table',
  record_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NOT NULL COMMENT 'References the creator ID in the shared group Users table',
  INDEX idx_orders_customer (attached_customer)
) ENGINE=InnoDB;

-- After merging with the group's shared Users table, add foreign keys if its
-- primary key is Users.id and both ID columns use the same integer type:
-- ALTER TABLE events ADD CONSTRAINT fk_events_created_by FOREIGN KEY (created_by) REFERENCES users(id);
-- ALTER TABLE event_details ADD CONSTRAINT fk_event_details_created_by FOREIGN KEY (created_by) REFERENCES users(id);
-- ALTER TABLE tickets ADD CONSTRAINT fk_tickets_created_by FOREIGN KEY (created_by) REFERENCES users(id);
-- ALTER TABLE seats ADD CONSTRAINT fk_seats_created_by FOREIGN KEY (created_by) REFERENCES users(id);
-- ALTER TABLE orders ADD CONSTRAINT fk_orders_created_by FOREIGN KEY (created_by) REFERENCES users(id);
-- ALTER TABLE orders ADD CONSTRAINT fk_orders_customer FOREIGN KEY (attached_customer) REFERENCES users(id);
