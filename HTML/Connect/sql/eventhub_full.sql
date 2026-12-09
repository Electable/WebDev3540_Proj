-- ======================================================================
-- EventHub: ONE merged database script  (database name: eventhub)
-- COMP 3540, Thompson Rivers University.
--
-- This is the only SQL file of the project that you need to run. It merges:
--   PART A  the teammate's Accts SQL (his original is kept below as comments, and
--           his original file Accts/schema.sql is untouched)
--   PART B  Moses's SQL, split by user group:
--             B1 Organiser   B2 Customer (Public pages)   B3 Admin
--
-- HOW TO RUN : phpMyAdmin > Import > choose this file > Go.
-- WARNING    : the first lines DROP any existing `eventhub` database and rebuild it.
-- LOGINS     : every sample user has the password EventHub123!  (hashed below)
--              Admin mia@untitled.test | Organiser hello@kamloopslive.test
--              Customer ava.martin@mail.test
--
-- CONTENTS (every table, who owns it, who uses it)
--   PART A  teammate (Accts) .... users*, customers, event_organizers, password_resets
--   PART B1 Organiser ........... events, ticket_types, event_speakers, organiser_preferences
--   PART B2 Customer ............ orders, seats
--   PART B3 Admin ............... event_approvals, payouts, reports, audit_log, admin_settings
--   (* users is ONE shared table: the teammate's Users table and Moses's users table were
--      the same thing, and MySQL on Windows treats Users and users as the same name.)
--
-- NAMING NOTE: the teammate's original used PascalCase (Users, UserID, Role 'Organizer') and
--   INT ids. The merged tables use snake_case and text ids (C001, O001, EV101 ...). Role
--   spelling in the database is 'Organiser'; the Accts PHP code maps it to 'Organizer'.
-- EVERY TABLE has: a text primary key, record_datetime (when the row was made) and
--   created_by (user id of who made it).
-- ======================================================================


DROP DATABASE IF EXISTS eventhub;
CREATE DATABASE eventhub CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE eventhub;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;   -- switched back on at the very end, so table order does not matter


-- ======================================================================
-- PART A - TEAMMATE (Accts section)
-- Owner: teammate. Pages: Accts/eventhub_signup.php, eventhub_signIn.php, eventhub_profile.php,
-- eventhub_passReset.php (all read Accts/config.php).
--
-- A1. His ORIGINAL SQL, exactly as he wrote it (Accts/schema.sql). It is commented out here on purpose:
--     it is not run, it is only kept for comparison. The tables below (A2) are the same tables merged
--     into the one shared database.
-- ======================================================================

-- | -- ==============================================================
-- | -- FILE: schema.sql
-- | -- EventHub database schema (MySQL 5.7+ / MariaDB 10.3+)
-- | -- Run once to create the database and all tables.
-- | -- Search tags used below: SECTION:, TABLE:, COLUMNS:, FK:
-- | -- ==============================================================
-- |
-- | -- ==============================================================
-- | -- SECTION: DATABASE SETUP
-- | -- Create the database (utf8mb4 so emoji / accents work) and select it
-- | -- ==============================================================
-- | CREATE DATABASE IF NOT EXISTS eventhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- | USE eventhub;
-- |
-- | -- ==============================================================
-- | -- TABLE: Users
-- | -- Common table for everyone (customers, organizers, admins).
-- | -- Role-specific details live in Customers / EventOrganizers.
-- | -- ==============================================================
-- | CREATE TABLE IF NOT EXISTS Users (
-- |   -- --- COLUMNS: identity ---
-- |   UserID           INT AUTO_INCREMENT PRIMARY KEY,
-- |   Username         VARCHAR(50)  NOT NULL UNIQUE,
-- |   Email            VARCHAR(255) NOT NULL UNIQUE,
-- |   -- --- COLUMNS: credentials (never store plain passwords - this is a password_hash() value) ---
-- |   PasswordHash     VARCHAR(255) NOT NULL,
-- |   -- --- COLUMNS: optional profile details (editable on the profile page) ---
-- |   Phone            VARCHAR(20)  NULL,
-- |   City             VARCHAR(100) NULL,
-- |   ProfileImg       VARCHAR(255) NULL,
-- |   -- --- COLUMNS: preferences, role and status ---
-- |   NotificationType ENUM('Email','Disabled','Order Updates','Promotional Updates','All Updates') NOT NULL DEFAULT 'Email',
-- |   Role             ENUM('Customer','Organizer','Admin') NOT NULL,
-- |   IsActive         BOOLEAN      NOT NULL DEFAULT TRUE,
-- |   -- --- COLUMNS: audit trail (when the row was created / by whom) ---
-- |   RecordDateTime   DATETIME     NOT NULL,
-- |   CreatedBy        INT          NULL,
-- |   -- --- FK: CreatedBy points back at Users (self-reference); set to NULL if that user is deleted ---
-- |   CONSTRAINT fk_users_createdby FOREIGN KEY (CreatedBy) REFERENCES Users(UserID) ON DELETE SET NULL
-- | ) ENGINE=InnoDB;
-- |
-- | -- ==============================================================
-- | -- TABLE: Customers
-- | -- One row per Customer user: billing details and purchase count
-- | -- ==============================================================
-- | CREATE TABLE IF NOT EXISTS Customers (
-- |   CustomerID      INT AUTO_INCREMENT PRIMARY KEY,
-- |   UserID          INT NOT NULL UNIQUE,
-- |   BillingAddress  VARCHAR(255) NULL,
-- |   PostalCode      VARCHAR(20)  NULL,
-- |   TotalPurchases  INT NOT NULL DEFAULT 0,
-- |   RecordDateTime  DATETIME NOT NULL,
-- |   CreatedBy       INT NULL,
-- |   -- --- FK: deleting the user deletes their Customers row (CASCADE) ---
-- |   CONSTRAINT fk_customers_user    FOREIGN KEY (UserID)    REFERENCES Users(UserID) ON DELETE CASCADE,
-- |   CONSTRAINT fk_customers_creator FOREIGN KEY (CreatedBy) REFERENCES Users(UserID) ON DELETE SET NULL
-- | ) ENGINE=InnoDB;
-- |
-- | -- ==============================================================
-- | -- TABLE: EventOrganizers
-- | -- One row per Organizer user: business details and verification state
-- | -- ==============================================================
-- | CREATE TABLE IF NOT EXISTS EventOrganizers (
-- |   OrganizerID        INT AUTO_INCREMENT PRIMARY KEY,
-- |   UserID             INT NOT NULL UNIQUE,
-- |   OrganizationName   VARCHAR(150) NULL,
-- |   BusinessEmail      VARCHAR(255) NULL,
-- |   BusinessPhone      VARCHAR(20)  NULL,
-- |   Description        TEXT NULL,
-- |   VerificationStatus ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
-- |   RecordDateTime     DATETIME NOT NULL,
-- |   CreatedBy          INT NULL,
-- |   -- --- FK: deleting the user deletes their EventOrganizers row (CASCADE) ---
-- |   CONSTRAINT fk_orgs_user    FOREIGN KEY (UserID)    REFERENCES Users(UserID) ON DELETE CASCADE,
-- |   CONSTRAINT fk_orgs_creator FOREIGN KEY (CreatedBy) REFERENCES Users(UserID) ON DELETE SET NULL
-- | ) ENGINE=InnoDB;
-- |
-- | -- ==============================================================
-- | -- TABLE: PasswordResets
-- | -- Supports the Reset Password page.
-- | -- The new password only applies once the emailed link is clicked (token is stored hashed).
-- | -- ==============================================================
-- | CREATE TABLE IF NOT EXISTS PasswordResets (
-- |   ResetID         INT AUTO_INCREMENT PRIMARY KEY,
-- |   UserID          INT NOT NULL,
-- |   TokenHash       CHAR(64) NOT NULL UNIQUE,
-- |   NewPasswordHash VARCHAR(255) NOT NULL,
-- |   ExpiresAt       DATETIME NOT NULL,
-- |   UsedAt          DATETIME NULL,
-- |   RecordDateTime  DATETIME NOT NULL,
-- |   CONSTRAINT fk_resets_user FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE
-- | ) ENGINE=InnoDB;


-- ======================================================================
-- A2. The same tables as they run in the merged database
-- users: shared by everyone. Teammate's columns: username, profile_img, notification_type (and phone, city).
--        Moses's columns: user_id, name, user_type, status, record_datetime, created_by.
-- customers / event_organizers / password_resets: the teammate's role-detail and reset tables.
-- ======================================================================


-- ---- TABLE: users ----
-- Group   : Shared (teammate + Moses)
-- Purpose : One row for every person: customer, organiser or admin. Holds the sign-in details.
-- Used by : Accts sign in / sign up / profile; Admin Users, User detail; Organiser Profile; every page (session)
-- Columns : user_id, name, email, password_hash, username, phone, city, profile_img, notification_type, user_type, status, record_datetime, created_by

CREATE TABLE `users` (
  `user_id` varchar(10) NOT NULL,
  `name` varchar(50) NOT NULL,
  `email` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `city` varchar(40) DEFAULT NULL,
  `profile_img` varchar(255) DEFAULT NULL,
  `notification_type` enum('Email','Disabled','Order Updates','Promotional Updates','All Updates') NOT NULL DEFAULT 'Email',
  `user_type` enum('Organiser','Customer','Admin') NOT NULL,
  `status` enum('Active','Flagged','Suspended') NOT NULL DEFAULT 'Active',
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: users (11 rows)
INSERT INTO `users` (`user_id`,`name`,`email`,`password_hash`,`username`,`phone`,`city`,`profile_img`,`notification_type`,`user_type`,`status`,`record_datetime`,`created_by`) VALUES
  ('A001','Mia Tremblay','mia@untitled.test','$2y$10$hZVoOGZlrhPXo7kuUaexoOuwTh3w7RhKzf.RRZzWYKHL7tGqn2SzO','mia','250-555-0100','Kamloops',NULL,'Email','Admin','Active','2026-11-24 09:10:45','A001'),
  ('C001','Ava Martin','ava.martin@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','ava.martin','250-555-0101','Kamloops',NULL,'Email','Customer','Active','2026-11-24 09:10:45','C001'),
  ('C002','Liam Chen','liam.chen@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','liam.chen',NULL,'Vancouver',NULL,'Email','Customer','Active','2026-11-28 12:10:15','A001'),
  ('C003','Sofia Rossi','sofia.rossi@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','sofia.rossi',NULL,'Kelowna',NULL,'Email','Customer','Flagged','2026-11-28 12:10:15','A001'),
  ('C004','Noah Singh','noah.singh@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','noah.singh',NULL,'Kamloops',NULL,'Email','Customer','Active','2026-11-28 12:10:15','A001'),
  ('C005','Emma Okafor','emma.okafor@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','emma.okafor',NULL,'Kamloops',NULL,'Email','Customer','Active','2026-11-28 12:10:15','A001'),
  ('C006','Kofi Mensah','kofi.mensah@mail.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','kofi.mensah',NULL,'Calgary',NULL,'Email','Customer','Suspended','2026-11-28 12:10:15','A001'),
  ('C007','audittest','audit.test@mail.test','$2y$10$suU3WSaBoy3vOFYdXPCUt.LADfaJELt6pXsgBsKCiFsBGW9yxiv3u','audittest',NULL,NULL,NULL,'Email','Customer','Active','2026-12-03 22:21:03','C007'),
  ('O001','Kamloops Live','hello@kamloopslive.test','$2y$10$hZVoOGZlrhPXo7kuUaexoOuwTh3w7RhKzf.RRZzWYKHL7tGqn2SzO','hello','250-555-0142','Kamloops',NULL,'Email','Organiser','Active','2026-11-24 09:10:45','A001'),
  ('O002','Riverside Arts','team@riversidearts.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','team','250-555-0188','Kamloops',NULL,'Email','Organiser','Active','2026-11-28 12:10:15','A001'),
  ('O003','North Shore Sports','info@northshore.test','$2y$10$nbtroirMyKAefmluMNSBmujtD07oXLRy0ha9C3jG2dVvK5QbI5HPy','info','250-555-0123','Kamloops',NULL,'Email','Organiser','Active','2026-11-28 12:10:15','A001');


-- ---- TABLE: customers ----
-- Group   : Teammate (Accts)
-- Purpose : Extra details for Customer users: billing address and purchase count.
-- Used by : Accts profile page; Public checkout
-- Columns : customer_id, user_id, billing_address, postal_code, total_purchases, record_datetime, created_by

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(10) NOT NULL,
  `billing_address` varchar(255) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `total_purchases` int(11) NOT NULL DEFAULT 0,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `customers_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: customers (7 rows)
INSERT INTO `customers` (`customer_id`,`user_id`,`billing_address`,`postal_code`,`total_purchases`,`record_datetime`,`created_by`) VALUES
  ('1','C001','12 Test Street','V2C 1A1','0','2026-12-03 22:18:12','C001'),
  ('2','C002',NULL,NULL,'0','2026-12-03 22:18:12','A001'),
  ('3','C003',NULL,NULL,'0','2026-12-03 22:18:12','A001'),
  ('4','C004',NULL,NULL,'0','2026-12-03 22:18:12','A001'),
  ('5','C005',NULL,NULL,'0','2026-12-03 22:18:12','A001'),
  ('6','C006',NULL,NULL,'0','2026-12-03 22:18:12','A001'),
  ('9','C007',NULL,NULL,'0','2026-12-03 22:21:03','C007');


-- ---- TABLE: event_organizers ----
-- Group   : Teammate (Accts)
-- Purpose : Extra details for Organiser users: organisation name, business contact, verification state.
-- Used by : Accts profile page; Organiser Profile; Public event page (organiser name)
-- Columns : organizer_id, user_id, organization_name, business_email, business_phone, description, verification_status, record_datetime, created_by

CREATE TABLE `event_organizers` (
  `organizer_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(10) NOT NULL,
  `organization_name` varchar(150) DEFAULT NULL,
  `business_email` varchar(255) DEFAULT NULL,
  `business_phone` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`organizer_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `event_organizers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `event_organizers_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: event_organizers (3 rows)
INSERT INTO `event_organizers` (`organizer_id`,`user_id`,`organization_name`,`business_email`,`business_phone`,`description`,`verification_status`,`record_datetime`,`created_by`) VALUES
  ('1','O001','Kamloops Live','hello@kamloopslive.test','250-555-0142',NULL,'Verified','2026-12-03 22:18:12','A001'),
  ('2','O002','Riverside Arts','team@riversidearts.test','250-555-0188',NULL,'Verified','2026-12-03 22:18:12','A001'),
  ('3','O003','North Shore Sports','info@northshore.test','250-555-0123',NULL,'Verified','2026-12-03 22:18:12','A001');


-- ---- TABLE: password_resets ----
-- Group   : Teammate (Accts)
-- Purpose : Reset-password requests: the emailed token is stored hashed and expires.
-- Used by : Accts eventhub_passReset.php
-- Columns : reset_id, user_id, token_hash, new_password_hash, expires_at, used_at, record_datetime, created_by

CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(10) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `new_password_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL DEFAULT 'system',   -- ADDED by Moses: every table needs created_by (project requirement); default so the teammate's INSERT still works
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: none (reset requests are temporary and not shipped)


-- ======================================================================
-- PART B - MOSES (Organiser, Customer and Admin sections)
-- Split by user group. Each group lists its tables, what they hold and which pages use them.
-- ======================================================================


-- ======================================================================
-- B1. ORGANISER tables
-- Pages: Organiser/controller_organiser.php (My Events, Create event, Dashboard, Ticket types, Seats, Profile, Settings).
-- The same event data is read by the Public pages and the landing page.
-- ======================================================================


-- ---- TABLE: events ----
-- Group   : Organiser
-- Purpose : Every event an organiser creates: title, category, date, venue, capacity, status (Draft, Pending, Published, Rejected, Cancelled), page design (headline, tagline, colours).
-- Used by : Organiser My Events, Create event, Dashboard; Public events and event page; Admin Events, Overview; landing page
-- Columns : event_id, organiser_id, title, headline, tagline, lineup_title, theme_main, theme_dark, category, description, event_date, start_time, venue, capacity, seats_per_row, status, record_datetime, created_by

CREATE TABLE `events` (
  `event_id` varchar(10) NOT NULL,
  `organiser_id` varchar(10) NOT NULL,
  `title` varchar(80) NOT NULL,
  `headline` varchar(80) DEFAULT NULL,
  `tagline` varchar(120) DEFAULT NULL,
  `lineup_title` varchar(60) DEFAULT NULL,
  `theme_main` char(7) NOT NULL DEFAULT '#ed626b',
  `theme_dark` char(7) NOT NULL DEFAULT '#171615',
  `category` varchar(20) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `venue` varchar(80) DEFAULT NULL,
  `capacity` int(11) NOT NULL,
  `seats_per_row` tinyint(3) unsigned NOT NULL DEFAULT 10,   -- ADDED by Moses: columns of the seat map (rows = capacity / seats_per_row, rounded up)
  `status` enum('Draft','Pending','Published','Rejected','Cancelled') NOT NULL DEFAULT 'Draft',
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`event_id`),
  KEY `organiser_id` (`organiser_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`organiser_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: events (20 rows)
INSERT INTO `events` (`event_id`,`organiser_id`,`title`,`headline`,`tagline`,`lineup_title`,`theme_main`,`theme_dark`,`category`,`description`,`event_date`,`start_time`,`venue`,`capacity`,`status`,`record_datetime`,`created_by`) VALUES
  ('EV101','O001','Neon Pulse Festival','Lose yourself in the lights','Two stages. Twelve DJs. One long neon night.','The lineup','#a77bff','#1a1030','Festival','Vancouver biggest laser-and-bass night. Two stages, twelve DJs, a full light rig and a crowd that does not stop until sunrise.','2026-12-12','20:00:00','Pacific Coliseum, Vancouver','5000','Published','2026-12-04 00:01:28','O001'),
  ('EV102','O001','Midnight Jazz Sessions','Where the night slows down','Smoky room, a grand piano and four hours of live jazz.','The musicians','#ff8a3d','#2a1208','Concert','A late-night jazz club evening with a live quartet, candle-lit tables and a bar that stays open until the last note.','2026-12-10','21:00:00','The Blue Note Room, Kamloops','180','Published','2026-12-04 00:01:28','O001'),
  ('EV103','O002','Warehouse Frequency NYE','Ring in the year underground','Techno, lasers and a countdown inside an old harbour warehouse.','The lineup','#3aa6ff','#0b1b33','Concert','Ring in the new year inside a converted harbour warehouse. Heavy techno, a full laser rig and a midnight countdown on the dock.','2026-12-31','22:00:00','Pier 9 Warehouse, Victoria','1200','Published','2026-12-04 00:01:28','O002'),
  ('EV104','O001','Lanterns and Folk','Folk music under a thousand lights','An outdoor evening of acoustic folk, hot cider and string lights.','Playing tonight','#4cd08a','#0e2219','Concert','Wrap up warm for an outdoor night of acoustic folk under hanging lanterns, with hot cider and fire pits around the lawn.','2026-12-17','18:30:00','Riverside Park Stage, Kelowna','600','Published','2026-12-04 00:01:28','O001'),
  ('EV105','O003','Ice Wars: Hockey Showdown','The rivalry returns','Two rival teams, one sold-out arena, no mercy.','','#3aa6ff','#0b1b33','Sport','The big regional rivalry game. Loud crowd, fast ice and a post-game fan fest outside the arena doors.','2026-12-13','19:00:00','Scotiabank Saddledome, Calgary','9000','Published','2026-12-04 00:01:28','O003'),
  ('EV106','O003','Sunrise City Marathon','Run the city at sunrise','10K, half and full marathon through the seawall.','','#ff8a3d','#2a1208','Sport','Run the Vancouver seawall at sunrise. Pick the 10K, the half or the full marathon. Chip timing, medals and a finish line party included.','2027-01-10','07:00:00','Stanley Park Start Line, Vancouver','3000','Published','2026-12-04 00:01:28','O003'),
  ('EV107','O001','Courtside Finals Night','Winner takes the title','The championship game, live and loud.','','#c6f432','#14101f','Sport','The championship game of the season. Walk-up music, a halftime show and a crowd on its feet from tip-off to the final buzzer.','2027-01-23','18:00:00','Save-On-Foods Memorial Centre, Victoria','7000','Published','2026-12-04 00:01:28','O001'),
  ('EV108','O001','Laugh Track Live','A night of proper stand-up','Three comics, one microphone and a room that is not allowed to stay quiet.','On the bill','#ed626b','#171615','Theatre','Three comics, one mic and a very small room. Expect sharp stand-up, crowd work and a late-night laugh you will repeat for days.','2026-12-11','20:00:00','The Comedy Cellar, Kamloops','220','Published','2026-12-04 00:01:28','O001'),
  ('EV109','O002','The Velvet Curtain: Phantom Tales','Step behind the curtain','A gothic stage production with live orchestra.','Created by','#ed626b','#171615','Theatre','A gothic stage production with a live orchestra, haunting sets and a twist ending. Doors open an hour early for the lobby bar.','2026-12-20','19:30:00','Royal Theatre, Victoria','700','Published','2026-12-04 00:01:28','O002'),
  ('EV110','O001','Dance Unbound','Movement without limits','A contemporary dance showcase from five companies.','Featuring','#ff8a3d','#2a1208','Theatre','Five contemporary dance companies, one stage and a lighting design that follows every movement. An evening of raw, expressive performance.','2027-01-16','19:00:00','Queen Elizabeth Theatre, Vancouver','1300','Published','2026-12-04 00:01:28','O001'),
  ('EV111','O001','Founders and Futures Summit','Where the next companies begin','A full day of talks, workshops and investor meetups.','Speakers','#3aa6ff','#0b1b33','Conference','One day with the founders and investors building tomorrow. Keynotes, hands-on workshops, a pitch stage and a networking evening.','2027-02-04','09:00:00','Calgary TELUS Convention Centre, Calgary','2000','Published','2026-12-04 00:01:28','O001'),
  ('EV112','O001','AI Builders Conference','Build with what is next','Practical talks for people shipping AI products.','Speakers','#a77bff','#1a1030','Conference','Two tracks for people shipping AI products: engineering deep-dives on one side, product and strategy on the other. No fluff.','2027-02-18','09:00:00','MaRS Discovery District, Toronto','1500','Published','2026-12-04 00:01:28','O001'),
  ('EV113','O001','Design Week Talks','Design that moves people','Talks and portfolio reviews from working designers.','Speakers','#4cd08a','#0e2219','Conference','Working designers share how they ship great products. Morning talks, afternoon portfolio reviews and a closing mixer.','2027-03-05','10:00:00','Vancouver Convention Centre, Vancouver','900','Published','2026-12-04 00:01:28','O001'),
  ('EV114','O001','Winter Night Market and Street Food','Eat your way through the night','Forty food stalls, fire pits and live buskers by the river.','','#ff8a3d','#2a1208','Festival','Forty food stalls, hot drinks, fire pits and live buskers by the river. Come hungry and bring a friend.','2026-12-06','17:00:00','Riverside Park, Kamloops','1500','Published','2026-12-04 00:01:28','O001'),
  ('EV115','O001','Under the Stars Cinema','Movies in the snow','A heated outdoor screening with blankets and hot chocolate.','','#a77bff','#1a1030','Other','A heated outdoor screening on the mountain. Blankets, bean bags and hot chocolate, with a classic film under the stars.','2026-12-15','19:00:00','Sun Peaks Resort, Sun Peaks','250','Published','2026-12-04 00:01:28','O001'),
  ('EV116','O002','Runway Noir Fashion Show','Fashion after dark','Twelve designers, one dramatic runway.','Designers','#ed626b','#171615','Other','Twelve emerging designers present on a dramatic black runway, with a live DJ and a champagne reception afterwards.','2027-01-30','19:00:00','Fairmont Pacific Rim, Vancouver','450','Published','2026-12-04 00:01:29','O002'),
  ('EV117','O001','Afro Sunset Fest','Feel the rhythm at golden hour','Afrobeats, amapiano and highlife from sunset until late.','Live on stage','#ff8a3d','#2a1208','Festival','Afrobeats, amapiano and highlife from sunset until late. Food stalls, a dance floor and artists you have only heard on your playlists.','2027-02-13','16:00:00','Fort York Garrison Common, Toronto','4000','Published','2026-12-04 00:01:29','O001'),
  ('EV118','O001','Black Tie Charity Gala','An evening that gives back','Dinner, a live auction and a dance floor for a local cause.','','#ff8a3d','#2a1208','Other','A black-tie dinner with a live auction and a dance floor. All ticket proceeds support youth programs in the community.','2027-02-27','18:30:00','Fairmont Banff Springs, Banff','350','Published','2026-12-04 00:01:29','O001'),
  ('EV119','O001','Reds and Candlelight Wine Evening','Taste the valley by candlelight','Six wines, a long table and a sommelier who loves to talk.','Hosted by','#ed626b','#171615','Other','Six Okanagan reds poured at one long candle-lit table, with cheeses to match and a sommelier who tells the story behind each glass.','2026-12-18','19:00:00','Okanagan Wine Cellar, Kelowna','120','Published','2026-12-04 00:01:29','O001'),
  ('EV120','O001','Gallery Late: New Visions','After hours with the art','A late-night opening of new local work.','Featured artist','#c6f432','#14101f','Other','The gallery opens after hours for new local work, a live set from a local DJ and a bar in the sculpture hall.','2026-12-09','18:00:00','Kamloops Art Gallery, Kamloops','250','Published','2026-12-04 00:01:29','O001');


-- ---- TABLE: ticket_types ----
-- Group   : Organiser
-- Purpose : Ticket tiers of an event: name, price, quantity, how many sold, sales dates, visible or hidden.
-- Used by : Organiser Ticket types, Dashboard; Public seats and checkout
-- Columns : tier_id, event_id, name, price, quantity, sold, sales_start, sales_end, visible, record_datetime, created_by, blurb, perks

CREATE TABLE `ticket_types` (
  `tier_id` varchar(10) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `name` varchar(40) NOT NULL,
  `price` decimal(8,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `sold` int(11) NOT NULL DEFAULT 0,
  `sales_start` date DEFAULT NULL,
  `sales_end` date DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  `blurb` varchar(80) DEFAULT NULL,
  `perks` varchar(400) DEFAULT NULL,
  PRIMARY KEY (`tier_id`),
  KEY `event_id` (`event_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `ticket_types_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `ticket_types_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: ticket_types (49 rows)
INSERT INTO `ticket_types` (`tier_id`,`event_id`,`name`,`price`,`quantity`,`sold`,`sales_start`,`sales_end`,`visible`,`record_datetime`,`created_by`,`blurb`,`perks`) VALUES
  ('T001','EV101','General','69.00','3500','3','2026-11-15','2026-12-12','1','2026-12-04 00:01:28','O001','Stage access all night','Both stages\nFree water refills'),
  ('T002','EV101','Fast Lane','119.00','1200','2','2026-11-15','2026-12-12','1','2026-12-04 00:01:28','O001','Skip the queue','Priority entry\nFree water refills\nCloakroom'),
  ('T003','EV101','VIP Deck','249.00','300','0','2026-11-15','2026-12-12','1','2026-12-04 00:01:28','O001','Raised deck, private bar','Raised viewing deck\nPrivate bar\nCloakroom\nExpress exit'),
  ('T004','EV102','Standing','28.00','80','4','2026-11-15','2026-12-10','1','2026-12-04 00:01:28','O001','Stand near the stage','Welcome drink'),
  ('T005','EV102','Table seat','55.00','100','1','2026-11-15','2026-12-10','1','2026-12-04 00:01:28','O001','Your own candle-lit table','Reserved table\nWelcome drink\nSnack plate'),
  ('T006','EV103','Early entry','39.00','300','2','2026-11-15','2026-12-31','1','2026-12-04 00:01:28','O002','Before midnight only','Entry before 11 pm'),
  ('T007','EV103','General','59.00','700','1','2026-11-15','2026-12-31','1','2026-12-04 00:01:28','O002','The full night','Entry all night\nMidnight toast'),
  ('T008','EV103','Backstage','140.00','100','0','2026-11-15','2026-12-31','1','2026-12-04 00:01:28','O002','Closer to the booth','Backstage lounge\nMidnight toast\nCoat check'),
  ('T009','EV104','Lawn','22.00','450','5','2026-11-15','2026-12-17','1','2026-12-04 00:01:28','O001','Bring a blanket','Hot cider'),
  ('T010','EV104','Front Rows','45.00','150','0','2026-11-15','2026-12-17','1','2026-12-04 00:01:28','O001','Seats close to the stage','Reserved chair\nHot cider\nBlanket'),
  ('T011','EV105','Upper Bowl','35.00','6000','4','2026-11-15','2026-12-13','1','2026-12-04 00:01:28','O003','Great view, great noise','Seat in the upper bowl'),
  ('T012','EV105','Lower Bowl','79.00','2500','5','2026-11-15','2026-12-13','1','2026-12-04 00:01:28','O003','Close to the boards','Lower bowl seat\nFree program'),
  ('T013','EV105','Glass Seats','189.00','300','1','2026-11-15','2026-12-13','1','2026-12-04 00:01:28','O003','Right against the glass','Glass-side seat\nFree program\nLounge access'),
  ('T014','EV106','10K','45.00','1200','0','2026-11-15','2027-01-10','1','2026-12-04 00:01:28','O003','Great for first timers','Race bib\nFinisher medal'),
  ('T015','EV106','Half Marathon','85.00','1200','3','2026-11-15','2027-01-10','1','2026-12-04 00:01:28','O003','21.1 km along the water','Race bib\nChip timing\nFinisher medal'),
  ('T016','EV106','Full Marathon','120.00','600','3','2026-11-15','2027-01-10','1','2026-12-04 00:01:28','O003','The full 42.2 km','Race bib\nChip timing\nFinisher medal\nRace jacket'),
  ('T017','EV107','Upper Level','30.00','5000','3','2026-11-15','2027-01-23','1','2026-12-04 00:01:28','O001','Cheer from above','Seat in the upper level'),
  ('T018','EV107','Courtside','210.00','200','3','2026-11-15','2027-01-23','1','2026-12-04 00:01:28','O001','Sit at the edge of the court','Courtside seat\nFood voucher\nMeet the team'),
  ('T019','EV108','General','20.00','150','3','2026-11-15','2026-12-11','1','2026-12-04 00:01:28','O001','Standing room and stools','One drink included'),
  ('T020','EV108','Front Table','38.00','70','4','2026-11-15','2026-12-11','1','2026-12-04 00:01:28','O001','Front row, close to the action','Reserved table\nTwo drinks included'),
  ('T021','EV109','Balcony','38.00','300','2','2026-11-15','2026-12-20','1','2026-12-04 00:01:28','O002','Seat in the balcony','Programme'),
  ('T022','EV109','Orchestra','68.00','300','1','2026-11-15','2026-12-20','1','2026-12-04 00:01:28','O002','Main floor seats','Programme\nLobby bar discount'),
  ('T023','EV109','Box Seat','120.00','100','5','2026-11-15','2026-12-20','1','2026-12-04 00:01:28','O002','Private box, best sightlines','Private box\nProgramme\nInterval drinks'),
  ('T024','EV110','Balcony','32.00','500','8','2026-11-15','2027-01-16','1','2026-12-04 00:01:28','O001','Great view of the whole stage','Programme'),
  ('T025','EV110','Stalls','58.00','600','1','2026-11-15','2027-01-16','1','2026-12-04 00:01:28','O001','Closer to the dancers','Programme\nMeet the dancers after'),
  ('T026','EV111','Day Pass','149.00','1200','4','2026-11-15','2027-02-04','1','2026-12-04 00:01:28','O001','All sessions, one day','All keynotes\nLunch\nNetworking evening'),
  ('T027','EV111','Full Access','299.00','600','1','2026-11-15','2027-02-04','1','2026-12-04 00:01:28','O001','Workshops and recordings','All keynotes\nWorkshops\nLunch\nSession recordings'),
  ('T028','EV111','Investor Pass','599.00','100','3','2026-11-15','2027-02-04','1','2026-12-04 00:01:28','O001','Meet the founders','Everything in Full Access\nInvestor lounge\nPitch stage seats'),
  ('T029','EV112','General','129.00','900','0','2026-11-15','2027-02-18','1','2026-12-04 00:01:28','O001','Both tracks, one day','Both tracks\nLunch'),
  ('T030','EV112','Workshop Pass','249.00','400','3','2026-11-15','2027-02-18','1','2026-12-04 00:01:28','O001','Plus a hands-on workshop','Both tracks\nWorkshop\nLunch'),
  ('T031','EV112','Team of 5','549.00','40','3','2026-11-15','2027-02-18','1','2026-12-04 00:01:28','O001','Bring your team','Five general passes\nTeam lunch table'),
  ('T032','EV113','Talks only','65.00','600','4','2026-11-15','2027-03-05','1','2026-12-04 00:01:28','O001','The morning talks','All talks'),
  ('T033','EV113','Talks and Reviews','110.00','300','4','2026-11-15','2027-03-05','1','2026-12-04 00:01:28','O001','Plus a portfolio review','All talks\n15 minute portfolio review\nLunch'),
  ('T034','EV114','Entry','5.00','1200','4','2026-11-15','2026-12-06','1','2026-12-04 00:01:28','O001','Come and wander','Entry all evening'),
  ('T035','EV114','Taster Pass','25.00','300','9','2026-11-15','2026-12-06','1','2026-12-04 00:01:28','O001','Six tastings from the stalls','Entry\nSix food tokens\nHot drink'),
  ('T036','EV115','Bean Bag','18.00','180','3','2026-11-15','2026-12-15','1','2026-12-04 00:01:29','O001','Pick your spot','Bean bag seat\nBlanket\nHot chocolate'),
  ('T037','EV115','Couple Pod','42.00','35','7','2026-11-15','2026-12-15','1','2026-12-04 00:01:29','O001','Cosy seating for two','Pod for two\nBlankets\nHot chocolate x2\nPopcorn'),
  ('T038','EV116','Standing','55.00','250','3','2026-11-15','2027-01-30','1','2026-12-04 00:01:29','O002','Along the runway','Champagne reception'),
  ('T039','EV116','Front Row','160.00','100','6','2026-11-15','2027-01-30','1','2026-12-04 00:01:29','O002','Front row seat','Front row seat\nChampagne reception\nGift bag'),
  ('T040','EV116','Backstage Pass','240.00','20','2','2026-11-15','2027-01-30','1','2026-12-04 00:01:29','O002','See it all come together','Backstage tour\nFront row seat\nGift bag'),
  ('T041','EV117','General','55.00','3000','0','2026-11-15','2027-02-13','1','2026-12-04 00:01:29','O001','Full festival access','All stages\nFood court'),
  ('T042','EV117','Gold','110.00','800','7','2026-11-15','2027-02-13','1','2026-12-04 00:01:29','O001','Closer to the main stage','Front section\nFast lane\nFood voucher'),
  ('T043','EV117','Platinum','220.00','200','1','2026-11-15','2027-02-13','1','2026-12-04 00:01:29','O001','Lounge and best view','Lounge\nFront section\nFood and drink vouchers'),
  ('T044','EV118','Single Seat','150.00','250','9','2026-11-15','2027-02-27','1','2026-12-04 00:01:29','O001','One seat at the table','Three-course dinner\nAuction paddle'),
  ('T045','EV118','Table of Eight','1000.00','12','3','2026-11-15','2027-02-27','1','2026-12-04 00:01:29','O001','Bring your friends','Eight seats\nWine on the table\nAuction paddles'),
  ('T046','EV119','Tasting','65.00','90','10','2026-11-15','2026-12-18','1','2026-12-04 00:01:29','O001','Six wines and cheeses','Six pours\nCheese board'),
  ('T047','EV119','Tasting and Bottle','110.00','30','7','2026-11-15','2026-12-18','1','2026-12-04 00:01:29','O001','Take a bottle home','Six pours\nCheese board\nOne bottle to take home'),
  ('T048','EV120','Entry','12.00','200','2','2026-11-15','2026-12-09','1','2026-12-04 00:01:29','O001','Walk the gallery after hours','Gallery entry\nOne drink'),
  ('T049','EV120','Artist Meet','35.00','50','4','2026-11-15','2026-12-09','1','2026-12-04 00:01:29','O001','Meet the artist','Gallery entry\nOne drink\nArtist talk');


-- ---- TABLE: event_speakers ----
-- Group   : Organiser
-- Purpose : Speakers / headliners shown on the public event page (photo file is Images/speakers/<speaker id>.jpg).
-- Used by : Organiser event form; Public event page
-- Columns : speaker_id, event_id, name, role, sort_order, record_datetime, created_by

CREATE TABLE `event_speakers` (
  `speaker_id` varchar(10) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `name` varchar(60) NOT NULL,
  `role` varchar(60) DEFAULT NULL,
  `sort_order` tinyint(4) NOT NULL DEFAULT 0,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL DEFAULT 'system',
  PRIMARY KEY (`speaker_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `event_speakers_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: event_speakers (30 rows)
INSERT INTO `event_speakers` (`speaker_id`,`event_id`,`name`,`role`,`sort_order`) VALUES
  ('SP001','EV101','DJ Aurora','Headliner','0'),
  ('SP002','EV101','Kairo Vance','Live set','1'),
  ('SP003','EV101','Nova Bloom','Opening set','2'),
  ('SP004','EV102','Marcel Dubois','Piano and band leader','0'),
  ('SP005','EV102','Ines Duarte','Vocals','1'),
  ('SP006','EV103','Hexa','Headliner','0'),
  ('SP007','EV103','Lune','Closing set','1'),
  ('SP008','EV104','Willow Hart','Folk singer','0'),
  ('SP009','EV104','Tom Harlan','Guitar and vocals','1'),
  ('SP010','EV108','Dani Okoro','Headliner','0'),
  ('SP011','EV108','Reggie Banks','Host','1'),
  ('SP012','EV108','Mei Tran','Opener','2'),
  ('SP013','EV109','Clara Whitmore','Director','0'),
  ('SP014','EV110','Anya Petrova','Choreographer','0'),
  ('SP015','EV110','Theo Laurent','Lead dancer','1'),
  ('SP016','EV111','Priya Nair','CEO, Northbound Labs','0'),
  ('SP017','EV111','Daniel Okafor','General Partner, Pacific Ventures','1'),
  ('SP018','EV111','Sara Lindqvist','Founder, Loop Health','2'),
  ('SP019','EV111','Miguel Alvarez','CTO, Fieldwork','3'),
  ('SP020','EV112','Dr. Amara Eze','AI Research Lead','0'),
  ('SP021','EV112','Jonas Weber','Staff Engineer','1'),
  ('SP022','EV112','Yuki Tanaka','Founder, Promptly','2'),
  ('SP023','EV113','Elena Rossi','Creative Director','0'),
  ('SP024','EV113','Ben Carter','Product Designer','1'),
  ('SP025','EV113','Hana Kim','Design Lead','2'),
  ('SP026','EV116','Isabelle Laurent','Lead designer','0'),
  ('SP027','EV117','Kwame Boateng','Headliner','0'),
  ('SP028','EV117','Zainab Yusuf','Vocals','1'),
  ('SP029','EV119','Luc Moreau','Head sommelier','0'),
  ('SP030','EV120','Mara Singh','Featured artist','0');
-- each seeded speaker was created by the organiser who owns the event
UPDATE `event_speakers` s JOIN `events` e ON e.event_id = s.event_id SET s.created_by = e.organiser_id;


-- ---- TABLE: organiser_preferences ----
-- Group   : Organiser
-- Purpose : Email notification choices, time zone and default category of one organiser.
-- Used by : Organiser Settings
-- Columns : pref_id, organiser_id, order_emails, status_emails, weekly_summary, timezone, default_category, record_datetime, created_by

CREATE TABLE `organiser_preferences` (
  `pref_id` varchar(10) NOT NULL,
  `organiser_id` varchar(10) NOT NULL,
  `order_emails` tinyint(1) NOT NULL DEFAULT 1,
  `status_emails` tinyint(1) NOT NULL DEFAULT 1,
  `weekly_summary` tinyint(1) NOT NULL DEFAULT 0,
  `timezone` varchar(40) NOT NULL,
  `default_category` varchar(20) DEFAULT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`pref_id`),
  UNIQUE KEY `organiser_id` (`organiser_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `organiser_preferences_ibfk_1` FOREIGN KEY (`organiser_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `organiser_preferences_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: organiser_preferences (2 rows)
INSERT INTO `organiser_preferences` (`pref_id`,`organiser_id`,`order_emails`,`status_emails`,`weekly_summary`,`timezone`,`default_category`,`record_datetime`,`created_by`) VALUES
  ('PR001','O001','1','1','1','America/Vancouver','Concert','2026-11-24 09:10:45','O001'),
  ('PR002','O002','1','1','1','America/Vancouver','Theatre','2026-11-28 12:10:16','O002');


-- ======================================================================
-- B2. CUSTOMER tables (Public pages)
-- Pages: Public/controller_public.php (Events, Event, Seats, Checkout, Confirmation, My tickets).
-- Customer accounts themselves live in users / customers (PART A).
-- ======================================================================


-- ---- TABLE: orders ----
-- Group   : Customer
-- Purpose : One purchase: who bought, which event and tier, quantity, total, status (Paid, Refunded, Dispute).
-- Used by : Public checkout, confirmation, My tickets; Organiser Dashboard; Admin Orders, Refund, Overview, User detail
-- Columns : order_id, event_id, tier_id, customer_id, quantity, total, order_date, status, record_datetime, created_by

CREATE TABLE `orders` (
  `order_id` varchar(12) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `tier_id` varchar(10) NOT NULL,
  `customer_id` varchar(10) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `order_date` date NOT NULL,
  `status` enum('Paid','Refunded','Dispute') NOT NULL DEFAULT 'Paid',
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`order_id`),
  KEY `event_id` (`event_id`),
  KEY `tier_id` (`tier_id`),
  KEY `customer_id` (`customer_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`tier_id`) REFERENCES `ticket_types` (`tier_id`),
  CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `orders_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: orders (81 rows)
INSERT INTO `orders` (`order_id`,`event_id`,`tier_id`,`customer_id`,`quantity`,`total`,`order_date`,`status`,`record_datetime`,`created_by`) VALUES
  ('UNT-48101','EV101','T002','C003','2','238.00','2026-11-21','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48102','EV101','T001','C006','3','207.00','2026-11-30','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48103','EV102','T004','C003','2','56.00','2026-11-27','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48104','EV102','T004','C001','2','56.00','2026-11-26','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48105','EV102','T005','C001','1','55.00','2026-11-18','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48106','EV103','T006','C003','2','78.00','2026-11-29','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48107','EV103','T007','C003','1','59.00','2026-11-21','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48108','EV104','T009','C002','2','44.00','2026-11-26','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48109','EV104','T009','C006','3','66.00','2026-11-18','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48110','EV105','T013','C003','1','189.00','2026-11-26','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48111','EV105','T012','C003','2','158.00','2026-11-22','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48112','EV105','T012','C006','1','79.00','2026-11-21','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48113','EV105','T011','C004','1','35.00','2026-11-18','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48114','EV105','T012','C001','2','158.00','2026-11-24','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48115','EV105','T011','C003','3','105.00','2026-11-30','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48116','EV106','T015','C003','3','255.00','2026-11-27','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48117','EV106','T016','C006','3','360.00','2026-11-25','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48118','EV107','T017','C003','1','30.00','2026-11-23','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48119','EV107','T017','C002','2','60.00','2026-11-21','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48120','EV107','T018','C004','1','210.00','2026-11-21','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48121','EV107','T018','C002','2','420.00','2026-11-19','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48122','EV108','T019','C002','1','20.00','2026-11-27','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48123','EV108','T020','C002','3','114.00','2026-12-03','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48124','EV108','T019','C005','1','20.00','2026-11-20','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48125','EV108','T020','C006','1','38.00','2026-11-29','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48126','EV108','T019','C001','1','20.00','2026-11-30','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48127','EV109','T021','C002','2','76.00','2026-11-30','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48128','EV109','T023','C005','1','120.00','2026-11-30','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48129','EV109','T023','C005','3','360.00','2026-12-03','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48130','EV109','T022','C003','1','68.00','2026-11-22','Paid','2026-12-04 00:01:28','C003'),
  ('UNT-48131','EV109','T023','C001','1','120.00','2026-11-28','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48132','EV110','T025','C004','1','58.00','2026-12-01','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48133','EV110','T024','C002','2','64.00','2026-12-01','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48134','EV110','T024','C004','3','96.00','2026-12-01','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48135','EV110','T024','C005','3','96.00','2026-11-23','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48136','EV111','T026','C006','2','298.00','2026-11-25','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48137','EV111','T026','C006','2','298.00','2026-11-23','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48138','EV111','T028','C006','3','1797.00','2026-11-27','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48139','EV111','T027','C005','1','299.00','2026-11-30','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48140','EV112','T031','C005','3','1647.00','2026-11-24','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48141','EV112','T030','C004','3','747.00','2026-11-28','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48142','EV113','T032','C004','2','130.00','2026-11-24','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48143','EV113','T032','C002','1','65.00','2026-12-03','Paid','2026-12-04 00:01:28','C002'),
  ('UNT-48144','EV113','T033','C001','3','330.00','2026-11-27','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48145','EV113','T032','C001','1','65.00','2026-12-03','Paid','2026-12-04 00:01:28','C001'),
  ('UNT-48146','EV113','T033','C004','1','110.00','2026-11-23','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48147','EV114','T035','C004','3','75.00','2026-11-29','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48148','EV114','T034','C004','3','15.00','2026-11-23','Paid','2026-12-04 00:01:28','C004'),
  ('UNT-48149','EV114','T035','C006','3','75.00','2026-11-30','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48150','EV114','T034','C006','1','5.00','2026-11-25','Paid','2026-12-04 00:01:28','C006'),
  ('UNT-48151','EV114','T035','C005','1','25.00','2026-12-01','Paid','2026-12-04 00:01:28','C005'),
  ('UNT-48152','EV115','T037','C005','3','126.00','2026-11-27','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48153','EV115','T036','C006','2','36.00','2026-11-29','Paid','2026-12-04 00:01:29','C006'),
  ('UNT-48154','EV115','T036','C001','1','18.00','2026-11-18','Paid','2026-12-04 00:01:29','C001'),
  ('UNT-48155','EV115','T037','C002','2','84.00','2026-11-18','Paid','2026-12-04 00:01:29','C002'),
  ('UNT-48156','EV115','T037','C004','2','84.00','2026-11-19','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48157','EV116','T039','C002','2','320.00','2026-12-02','Paid','2026-12-04 00:01:29','C002'),
  ('UNT-48158','EV116','T039','C001','3','480.00','2026-11-18','Paid','2026-12-04 00:01:29','C001'),
  ('UNT-48159','EV116','T039','C001','1','160.00','2026-11-25','Paid','2026-12-04 00:01:29','C001'),
  ('UNT-48160','EV116','T038','C004','2','110.00','2026-11-27','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48161','EV116','T040','C004','2','480.00','2026-11-19','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48162','EV116','T038','C001','1','55.00','2026-11-18','Paid','2026-12-04 00:01:29','C001'),
  ('UNT-48163','EV117','T043','C004','1','220.00','2026-11-23','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48164','EV117','T042','C005','2','220.00','2026-11-18','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48165','EV117','T042','C005','1','110.00','2026-12-02','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48166','EV117','T042','C004','2','220.00','2026-11-30','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48167','EV117','T042','C004','2','220.00','2026-11-22','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48168','EV118','T044','C006','3','450.00','2026-11-24','Paid','2026-12-04 00:01:29','C006'),
  ('UNT-48169','EV118','T044','C002','3','450.00','2026-11-19','Paid','2026-12-04 00:01:29','C002'),
  ('UNT-48170','EV118','T045','C005','1','1000.00','2026-11-25','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48171','EV118','T044','C003','3','450.00','2026-11-30','Paid','2026-12-04 00:01:29','C003'),
  ('UNT-48172','EV118','T045','C001','2','2000.00','2026-11-20','Paid','2026-12-04 00:01:29','C001'),
  ('UNT-48173','EV119','T047','C006','2','220.00','2026-11-23','Paid','2026-12-04 00:01:29','C006'),
  ('UNT-48174','EV119','T046','C004','3','195.00','2026-11-28','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48175','EV119','T046','C005','2','130.00','2026-11-23','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48176','EV119','T046','C004','3','195.00','2026-11-19','Paid','2026-12-04 00:01:29','C004'),
  ('UNT-48177','EV119','T047','C005','3','330.00','2026-11-22','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48178','EV119','T046','C006','2','130.00','2026-11-30','Paid','2026-12-04 00:01:29','C006'),
  ('UNT-48179','EV120','T048','C005','2','24.00','2026-12-02','Paid','2026-12-04 00:01:29','C005'),
  ('UNT-48180','EV120','T049','C003','1','35.00','2026-12-01','Paid','2026-12-04 00:01:29','C003'),
  ('UNT-48181','EV120','T049','C004','3','105.00','2026-11-26','Paid','2026-12-04 00:01:29','C004');


-- ---- TABLE: seats ----
-- Group   : Customer
-- Purpose : One row per taken seat (for example B2) of an order. A refund deletes the rows so the seat can be sold again.
-- Used by : Public seat picker; Admin Refund; Organiser Seats
-- Columns : seat_id, event_id, seat_label, order_id, record_datetime, created_by

CREATE TABLE `seats` (
  `seat_id` varchar(10) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `seat_label` varchar(8) NOT NULL,
  `order_id` varchar(20) NOT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`seat_id`),
  UNIQUE KEY `one_seat` (`event_id`,`seat_label`),
  KEY `order_id` (`order_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `seats_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  CONSTRAINT `seats_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: seats (159 rows)
INSERT INTO `seats` (`seat_id`,`event_id`,`seat_label`,`order_id`,`record_datetime`,`created_by`) VALUES
  ('ST001','EV101','A1','UNT-48101','2026-12-04 00:01:28','C003'),
  ('ST002','EV101','A2','UNT-48101','2026-12-04 00:01:28','C003'),
  ('ST003','EV101','A3','UNT-48102','2026-12-04 00:01:28','C006'),
  ('ST004','EV101','A4','UNT-48102','2026-12-04 00:01:28','C006'),
  ('ST005','EV101','A5','UNT-48102','2026-12-04 00:01:28','C006'),
  ('ST006','EV102','A1','UNT-48103','2026-12-04 00:01:28','C003'),
  ('ST007','EV102','A2','UNT-48103','2026-12-04 00:01:28','C003'),
  ('ST008','EV102','A3','UNT-48104','2026-12-04 00:01:28','C001'),
  ('ST009','EV102','A4','UNT-48104','2026-12-04 00:01:28','C001'),
  ('ST010','EV102','A5','UNT-48105','2026-12-04 00:01:28','C001'),
  ('ST011','EV103','A1','UNT-48106','2026-12-04 00:01:28','C003'),
  ('ST012','EV103','A2','UNT-48106','2026-12-04 00:01:28','C003'),
  ('ST013','EV103','A3','UNT-48107','2026-12-04 00:01:28','C003'),
  ('ST014','EV104','A1','UNT-48108','2026-12-04 00:01:28','C002'),
  ('ST015','EV104','A2','UNT-48108','2026-12-04 00:01:28','C002'),
  ('ST016','EV104','A3','UNT-48109','2026-12-04 00:01:28','C006'),
  ('ST017','EV104','A4','UNT-48109','2026-12-04 00:01:28','C006'),
  ('ST018','EV104','A5','UNT-48109','2026-12-04 00:01:28','C006'),
  ('ST019','EV105','A1','UNT-48110','2026-12-04 00:01:28','C003'),
  ('ST020','EV105','A2','UNT-48111','2026-12-04 00:01:28','C003'),
  ('ST021','EV105','A3','UNT-48111','2026-12-04 00:01:28','C003'),
  ('ST022','EV105','A4','UNT-48112','2026-12-04 00:01:28','C006'),
  ('ST023','EV105','A5','UNT-48113','2026-12-04 00:01:28','C004'),
  ('ST024','EV105','A6','UNT-48114','2026-12-04 00:01:28','C001'),
  ('ST025','EV105','A7','UNT-48114','2026-12-04 00:01:28','C001'),
  ('ST026','EV105','A8','UNT-48115','2026-12-04 00:01:28','C003'),
  ('ST027','EV105','A9','UNT-48115','2026-12-04 00:01:28','C003'),
  ('ST028','EV105','A10','UNT-48115','2026-12-04 00:01:28','C003'),
  ('ST029','EV106','A1','UNT-48116','2026-12-04 00:01:28','C003'),
  ('ST030','EV106','A2','UNT-48116','2026-12-04 00:01:28','C003'),
  ('ST031','EV106','A3','UNT-48116','2026-12-04 00:01:28','C003'),
  ('ST032','EV106','A4','UNT-48117','2026-12-04 00:01:28','C006'),
  ('ST033','EV106','A5','UNT-48117','2026-12-04 00:01:28','C006'),
  ('ST034','EV106','A6','UNT-48117','2026-12-04 00:01:28','C006'),
  ('ST035','EV107','A1','UNT-48118','2026-12-04 00:01:28','C003'),
  ('ST036','EV107','A2','UNT-48119','2026-12-04 00:01:28','C002'),
  ('ST037','EV107','A3','UNT-48119','2026-12-04 00:01:28','C002'),
  ('ST038','EV107','A4','UNT-48120','2026-12-04 00:01:28','C004'),
  ('ST039','EV107','A5','UNT-48121','2026-12-04 00:01:28','C002'),
  ('ST040','EV107','A6','UNT-48121','2026-12-04 00:01:28','C002'),
  ('ST041','EV108','A1','UNT-48122','2026-12-04 00:01:28','C002'),
  ('ST042','EV108','A2','UNT-48123','2026-12-04 00:01:28','C002'),
  ('ST043','EV108','A3','UNT-48123','2026-12-04 00:01:28','C002'),
  ('ST044','EV108','A4','UNT-48123','2026-12-04 00:01:28','C002'),
  ('ST045','EV108','A5','UNT-48124','2026-12-04 00:01:28','C005'),
  ('ST046','EV108','A6','UNT-48125','2026-12-04 00:01:28','C006'),
  ('ST047','EV108','A7','UNT-48126','2026-12-04 00:01:28','C001'),
  ('ST048','EV109','A1','UNT-48127','2026-12-04 00:01:28','C002'),
  ('ST049','EV109','A2','UNT-48127','2026-12-04 00:01:28','C002'),
  ('ST050','EV109','A3','UNT-48128','2026-12-04 00:01:28','C005'),
  ('ST051','EV109','A4','UNT-48129','2026-12-04 00:01:28','C005'),
  ('ST052','EV109','A5','UNT-48129','2026-12-04 00:01:28','C005'),
  ('ST053','EV109','A6','UNT-48129','2026-12-04 00:01:28','C005'),
  ('ST054','EV109','A7','UNT-48130','2026-12-04 00:01:28','C003'),
  ('ST055','EV109','A8','UNT-48131','2026-12-04 00:01:28','C001'),
  ('ST056','EV110','A1','UNT-48132','2026-12-04 00:01:28','C004'),
  ('ST057','EV110','A2','UNT-48133','2026-12-04 00:01:28','C002'),
  ('ST058','EV110','A3','UNT-48133','2026-12-04 00:01:28','C002'),
  ('ST059','EV110','A4','UNT-48134','2026-12-04 00:01:28','C004'),
  ('ST060','EV110','A5','UNT-48134','2026-12-04 00:01:28','C004'),
  ('ST061','EV110','A6','UNT-48134','2026-12-04 00:01:28','C004'),
  ('ST062','EV110','A7','UNT-48135','2026-12-04 00:01:28','C005'),
  ('ST063','EV110','A8','UNT-48135','2026-12-04 00:01:28','C005'),
  ('ST064','EV110','A9','UNT-48135','2026-12-04 00:01:28','C005'),
  ('ST065','EV111','A1','UNT-48136','2026-12-04 00:01:28','C006'),
  ('ST066','EV111','A2','UNT-48136','2026-12-04 00:01:28','C006'),
  ('ST067','EV111','A3','UNT-48137','2026-12-04 00:01:28','C006'),
  ('ST068','EV111','A4','UNT-48137','2026-12-04 00:01:28','C006'),
  ('ST069','EV111','A5','UNT-48138','2026-12-04 00:01:28','C006'),
  ('ST070','EV111','A6','UNT-48138','2026-12-04 00:01:28','C006'),
  ('ST071','EV111','A7','UNT-48138','2026-12-04 00:01:28','C006'),
  ('ST072','EV111','A8','UNT-48139','2026-12-04 00:01:28','C005'),
  ('ST073','EV112','A1','UNT-48140','2026-12-04 00:01:28','C005'),
  ('ST074','EV112','A2','UNT-48140','2026-12-04 00:01:28','C005'),
  ('ST075','EV112','A3','UNT-48140','2026-12-04 00:01:28','C005'),
  ('ST076','EV112','A4','UNT-48141','2026-12-04 00:01:28','C004'),
  ('ST077','EV112','A5','UNT-48141','2026-12-04 00:01:28','C004'),
  ('ST078','EV112','A6','UNT-48141','2026-12-04 00:01:28','C004'),
  ('ST079','EV113','A1','UNT-48142','2026-12-04 00:01:28','C004'),
  ('ST080','EV113','A2','UNT-48142','2026-12-04 00:01:28','C004'),
  ('ST081','EV113','A3','UNT-48143','2026-12-04 00:01:28','C002'),
  ('ST082','EV113','A4','UNT-48144','2026-12-04 00:01:28','C001'),
  ('ST083','EV113','A5','UNT-48144','2026-12-04 00:01:28','C001'),
  ('ST084','EV113','A6','UNT-48144','2026-12-04 00:01:28','C001'),
  ('ST085','EV113','A7','UNT-48145','2026-12-04 00:01:28','C001'),
  ('ST086','EV113','A8','UNT-48146','2026-12-04 00:01:28','C004'),
  ('ST087','EV114','A1','UNT-48147','2026-12-04 00:01:28','C004'),
  ('ST088','EV114','A2','UNT-48147','2026-12-04 00:01:28','C004'),
  ('ST089','EV114','A3','UNT-48147','2026-12-04 00:01:28','C004'),
  ('ST090','EV114','A4','UNT-48148','2026-12-04 00:01:28','C004'),
  ('ST091','EV114','A5','UNT-48148','2026-12-04 00:01:28','C004'),
  ('ST092','EV114','A6','UNT-48148','2026-12-04 00:01:28','C004'),
  ('ST093','EV114','A7','UNT-48149','2026-12-04 00:01:28','C006'),
  ('ST094','EV114','A8','UNT-48149','2026-12-04 00:01:28','C006'),
  ('ST095','EV114','A9','UNT-48149','2026-12-04 00:01:28','C006'),
  ('ST096','EV114','A10','UNT-48150','2026-12-04 00:01:28','C006'),
  ('ST097','EV114','B1','UNT-48151','2026-12-04 00:01:28','C005'),
  ('ST098','EV115','A1','UNT-48152','2026-12-04 00:01:29','C005'),
  ('ST099','EV115','A2','UNT-48152','2026-12-04 00:01:29','C005'),
  ('ST100','EV115','A3','UNT-48152','2026-12-04 00:01:29','C005'),
  ('ST101','EV115','A4','UNT-48153','2026-12-04 00:01:29','C006'),
  ('ST102','EV115','A5','UNT-48153','2026-12-04 00:01:29','C006'),
  ('ST103','EV115','A6','UNT-48154','2026-12-04 00:01:29','C001'),
  ('ST104','EV115','A7','UNT-48155','2026-12-04 00:01:29','C002'),
  ('ST105','EV115','A8','UNT-48155','2026-12-04 00:01:29','C002'),
  ('ST106','EV115','A9','UNT-48156','2026-12-04 00:01:29','C004'),
  ('ST107','EV115','A10','UNT-48156','2026-12-04 00:01:29','C004'),
  ('ST108','EV116','A1','UNT-48157','2026-12-04 00:01:29','C002'),
  ('ST109','EV116','A2','UNT-48157','2026-12-04 00:01:29','C002'),
  ('ST110','EV116','A3','UNT-48158','2026-12-04 00:01:29','C001'),
  ('ST111','EV116','A4','UNT-48158','2026-12-04 00:01:29','C001'),
  ('ST112','EV116','A5','UNT-48158','2026-12-04 00:01:29','C001'),
  ('ST113','EV116','A6','UNT-48159','2026-12-04 00:01:29','C001'),
  ('ST114','EV116','A7','UNT-48160','2026-12-04 00:01:29','C004'),
  ('ST115','EV116','A8','UNT-48160','2026-12-04 00:01:29','C004'),
  ('ST116','EV116','A9','UNT-48161','2026-12-04 00:01:29','C004'),
  ('ST117','EV116','A10','UNT-48161','2026-12-04 00:01:29','C004'),
  ('ST118','EV116','B1','UNT-48162','2026-12-04 00:01:29','C001'),
  ('ST119','EV117','A1','UNT-48163','2026-12-04 00:01:29','C004'),
  ('ST120','EV117','A2','UNT-48164','2026-12-04 00:01:29','C005'),
  ('ST121','EV117','A3','UNT-48164','2026-12-04 00:01:29','C005'),
  ('ST122','EV117','A4','UNT-48165','2026-12-04 00:01:29','C005'),
  ('ST123','EV117','A5','UNT-48166','2026-12-04 00:01:29','C004'),
  ('ST124','EV117','A6','UNT-48166','2026-12-04 00:01:29','C004'),
  ('ST125','EV117','A7','UNT-48167','2026-12-04 00:01:29','C004'),
  ('ST126','EV117','A8','UNT-48167','2026-12-04 00:01:29','C004'),
  ('ST127','EV118','A1','UNT-48168','2026-12-04 00:01:29','C006'),
  ('ST128','EV118','A2','UNT-48168','2026-12-04 00:01:29','C006'),
  ('ST129','EV118','A3','UNT-48168','2026-12-04 00:01:29','C006'),
  ('ST130','EV118','A4','UNT-48169','2026-12-04 00:01:29','C002'),
  ('ST131','EV118','A5','UNT-48169','2026-12-04 00:01:29','C002'),
  ('ST132','EV118','A6','UNT-48169','2026-12-04 00:01:29','C002'),
  ('ST133','EV118','A7','UNT-48170','2026-12-04 00:01:29','C005'),
  ('ST134','EV118','A8','UNT-48171','2026-12-04 00:01:29','C003'),
  ('ST135','EV118','A9','UNT-48171','2026-12-04 00:01:29','C003'),
  ('ST136','EV118','A10','UNT-48171','2026-12-04 00:01:29','C003'),
  ('ST137','EV118','B1','UNT-48172','2026-12-04 00:01:29','C001'),
  ('ST138','EV118','B2','UNT-48172','2026-12-04 00:01:29','C001'),
  ('ST139','EV119','A1','UNT-48173','2026-12-04 00:01:29','C006'),
  ('ST140','EV119','A2','UNT-48173','2026-12-04 00:01:29','C006'),
  ('ST141','EV119','A3','UNT-48174','2026-12-04 00:01:29','C004'),
  ('ST142','EV119','A4','UNT-48174','2026-12-04 00:01:29','C004'),
  ('ST143','EV119','A5','UNT-48174','2026-12-04 00:01:29','C004'),
  ('ST144','EV119','A6','UNT-48175','2026-12-04 00:01:29','C005'),
  ('ST145','EV119','A7','UNT-48175','2026-12-04 00:01:29','C005'),
  ('ST146','EV119','A8','UNT-48176','2026-12-04 00:01:29','C004'),
  ('ST147','EV119','A9','UNT-48176','2026-12-04 00:01:29','C004'),
  ('ST148','EV119','A10','UNT-48176','2026-12-04 00:01:29','C004'),
  ('ST149','EV119','B1','UNT-48177','2026-12-04 00:01:29','C005'),
  ('ST150','EV119','B2','UNT-48177','2026-12-04 00:01:29','C005'),
  ('ST151','EV119','B3','UNT-48177','2026-12-04 00:01:29','C005'),
  ('ST152','EV119','B4','UNT-48178','2026-12-04 00:01:29','C006'),
  ('ST153','EV119','B5','UNT-48178','2026-12-04 00:01:29','C006'),
  ('ST154','EV120','A1','UNT-48179','2026-12-04 00:01:29','C005'),
  ('ST155','EV120','A2','UNT-48179','2026-12-04 00:01:29','C005'),
  ('ST156','EV120','A3','UNT-48180','2026-12-04 00:01:29','C003'),
  ('ST157','EV120','A4','UNT-48181','2026-12-04 00:01:29','C004'),
  ('ST158','EV120','A5','UNT-48181','2026-12-04 00:01:29','C004'),
  ('ST159','EV120','A6','UNT-48181','2026-12-04 00:01:29','C004');


-- ======================================================================
-- B3. ADMIN tables
-- Pages: Admin/controller_admin.php (Overview, Approvals, Events, Orders, Users, Payouts, Reports, Landing, Settings, Audit).
-- Admin also reads users, events and orders from the groups above.
-- ======================================================================


-- ---- TABLE: event_approvals ----
-- Group   : Admin
-- Purpose : Approve / Reject / Unpublish decisions on an event, with the reason shown to the organiser.
-- Used by : Admin Approvals, Events; Organiser Dashboard (rejection reason)
-- Columns : approval_id, event_id, decision, reason, record_datetime, created_by

CREATE TABLE `event_approvals` (
  `approval_id` varchar(10) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `decision` enum('Approved','Rejected','Unpublished') NOT NULL,
  `reason` varchar(200) DEFAULT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`approval_id`),
  KEY `event_id` (`event_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `event_approvals_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `event_approvals_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: event_approvals (0 rows)
-- (no rows)


-- ---- TABLE: payouts ----
-- Group   : Admin
-- Purpose : Money owed to an organiser after an event: amount, bank verified yes/no, status (Held, Ready, Released).
-- Used by : Admin Payouts
-- Columns : payout_id, organiser_id, event_id, amount, bank_verified, status, record_datetime, created_by

CREATE TABLE `payouts` (
  `payout_id` varchar(10) NOT NULL,
  `organiser_id` varchar(10) NOT NULL,
  `event_id` varchar(10) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `bank_verified` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Ready','Held','Released') NOT NULL DEFAULT 'Held',
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`payout_id`),
  KEY `organiser_id` (`organiser_id`),
  KEY `event_id` (`event_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `payouts_ibfk_1` FOREIGN KEY (`organiser_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `payouts_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `payouts_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: payouts (4 rows)
INSERT INTO `payouts` (`payout_id`,`organiser_id`,`event_id`,`amount`,`bank_verified`,`status`,`record_datetime`,`created_by`) VALUES
  ('P001','O001','EV101','420.00','1','Ready','2026-12-04 00:01:29','A001'),
  ('P002','O001','EV102','180.00','1','Ready','2026-12-04 00:01:29','A001'),
  ('P003','O002','EV103','296.00','0','Held','2026-12-04 00:01:29','A001'),
  ('P004','O003','EV105','350.00','1','Ready','2026-12-04 00:01:29','A001');


-- ---- TABLE: reports ----
-- Group   : Admin
-- Purpose : Complaints about a user: reason, status (New, Open, Closed), note.
-- Used by : Admin Reports, User detail, Overview
-- Columns : report_id, reported_user_id, reason, status, note, record_datetime, created_by

CREATE TABLE `reports` (
  `report_id` varchar(10) NOT NULL,
  `reported_user_id` varchar(10) NOT NULL,
  `reason` varchar(60) NOT NULL,
  `status` enum('New','Open','Closed') NOT NULL DEFAULT 'New',
  `note` varchar(200) DEFAULT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`report_id`),
  KEY `reported_user_id` (`reported_user_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: reports (4 rows)
INSERT INTO `reports` (`report_id`,`reported_user_id`,`reason`,`status`,`note`,`record_datetime`,`created_by`) VALUES
  ('R001','C001','Chargebacks','Open','Under review','2026-11-24 09:10:45','A001'),
  ('R002','C006','Chargebacks','New','Two disputed payments this month.','2026-11-28 12:10:15','A001'),
  ('R003','C003','Suspicious refunds','Open',NULL,'2026-11-28 12:10:15','A001'),
  ('R004','C004','Fake reviews','New','Checking the reviews','2026-11-28 12:16:16','A001');


-- ---- TABLE: audit_log ----
-- Group   : Admin
-- Purpose : Written by every action that changes data: who did what and when. Read-only in the Admin pages.
-- Used by : Admin Audit log, Overview
-- Columns : audit_id, action, detail, record_datetime, created_by

CREATE TABLE `audit_log` (
  `audit_id` varchar(10) NOT NULL,
  `action` varchar(60) NOT NULL,
  `detail` varchar(150) DEFAULT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`audit_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: audit_log (48 rows)
INSERT INTO `audit_log` (`audit_id`,`action`,`detail`,`record_datetime`,`created_by`) VALUES
  ('AU001','Updated organiser profile','Kamloops Live','2026-11-24 09:10:45','O001'),
  ('AU002','Approved event','Winter Night Market','2026-11-28 12:10:16','A001'),
  ('AU003','Rejected event','Hockey Fan Fest','2026-11-28 12:10:16','A001'),
  ('AU004','Released payout','P002 for Winter Night Market','2026-11-28 12:10:16','A001'),
  ('AU005','Created event','Browser Test Concert','2026-11-28 12:11:29','O001'),
  ('AU006','Submitted event for review','Browser Test Concert','2026-11-28 12:11:29','O001'),
  ('AU007','Approved event','Browser Test Concert','2026-11-28 12:12:00','A001'),
  ('AU008','Refunded order','UNT-48012','2026-11-28 12:14:52','A001'),
  ('AU009','Set user to Flagged','Noah Singh - Test flag','2026-11-28 12:15:17','A001'),
  ('AU010','Set user to Suspended','Noah Singh','2026-11-28 12:15:35','A001'),
  ('AU011','Set user to Active','Noah Singh','2026-11-28 12:16:00','A001'),
  ('AU012','Set user to Suspended','Noah Singh','2026-11-28 12:16:07','A001'),
  ('AU013','Opened report R004','Noah Singh: Fake reviews','2026-11-28 12:16:16','A001'),
  ('AU014','Report Open','R004','2026-11-28 12:16:25','A001'),
  ('AU015','Report Closed','R004','2026-11-28 12:16:30','A001'),
  ('AU016','Changed bank check','P002','2026-11-28 12:16:46','A001'),
  ('AU017','Created payout P003','Jazz in the Park','2026-11-28 12:17:52','A001'),
  ('AU018','Changed bank check','P003','2026-11-28 12:17:57','A001'),
  ('AU019','Ready payout','P003 for Jazz in the Park','2026-11-28 12:18:00','A001'),
  ('AU020','Released payout','P003 for Jazz in the Park','2026-11-28 12:18:05','A001'),
  ('AU021','Unpublished event','Browser Test Concert','2026-11-28 12:18:22','A001'),
  ('AU022','Cancelled event','Browser Test Concert','2026-11-28 12:18:30','A001'),
  ('AU023','Rejected event','Charity Gala Dinner','2026-11-28 12:18:43','A001'),
  ('AU024','Changed setting','service_fee_percent','2026-11-28 12:18:52','A001'),
  ('AU025','Added setting','maintenance_mode','2026-11-28 12:19:14','A001'),
  ('AU026','Set user to Active','Noah Singh','2026-11-28 12:19:58','A001'),
  ('AU027','Edited event','Charity Gala Dinner','2026-11-28 12:20:54','O001'),
  ('AU028','Submitted event for review','Charity Gala Dinner','2026-11-28 12:20:59','O001'),
  ('AU029','Changed ticket types','Spring Tech Meetup: Early bird','2026-11-28 12:21:15','O001'),
  ('AU030','Changed ticket types','Spring Tech Meetup: Early bird','2026-11-28 12:24:08','O001'),
  ('AU031','Deleted ticket type','Spring Tech Meetup: Early bird','2026-11-28 12:24:12','O001'),
  ('AU032','Updated profile','Kamloops Live','2026-11-28 12:24:31','O001'),
  ('AU033','Held payout','P001 for Riverside Live Night','2026-11-28 12:25:37','A001'),
  ('AU034','Ready payout','P001 for Riverside Live Night','2026-11-28 12:25:41','A001'),
  ('AU035','Report New','R004','2026-11-28 12:25:46','A001'),
  ('AU036','Edited event','Spring Tech Meetup','2026-11-28 12:30:16','O001'),
  ('AU037','Edited landing page','Landing page texts and picture','2026-11-28 12:56:27','A001'),
  ('AU038','Refunded order','UNT-48016','2026-11-28 12:57:09','A001'),
  ('AU039','Cancelled event','Charity Gala Dinner','2026-11-28 13:42:55','O001'),
  ('AU040','Created event','Upload Test Night','2026-11-28 13:44:07','O001'),
  ('AU041','Submitted event for review','Upload Test Night','2026-11-28 13:44:07','O001'),
  ('AU042','Cancelled event','Upload Test Night','2026-11-28 13:47:12','O001'),
  ('AU043','Created event','The Moon','2026-11-28 13:51:16','O001'),
  ('AU044','Published event','The Moon','2026-11-28 13:51:16','O001'),
  ('AU045','Report Open','R003','2026-12-03 22:26:03','A001'),
  ('AU046','Report New','R002','2026-12-03 22:26:06','A001'),
  ('AU047','Edited event','Spring Tech Meetup','2026-12-03 22:53:46','O001'),
  ('AU048','Published event','Spring Tech Meetup','2026-12-03 22:53:46','O001');


-- ---- TABLE: admin_settings ----
-- Group   : Admin
-- Purpose : Key / value platform settings (session timeout, rules) and the landing page texts (group Landing).
-- Used by : Admin Settings, Landing page editor; Connect/auth_check.php; landing page
-- Columns : setting_id, setting_group, setting_key, setting_value, record_datetime, created_by

CREATE TABLE `admin_settings` (
  `setting_id` varchar(10) NOT NULL,
  `setting_group` varchar(30) NOT NULL,
  `setting_key` varchar(40) NOT NULL,
  `setting_value` varchar(100) NOT NULL,
  `record_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(10) NOT NULL,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `admin_settings_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- DATA: admin_settings (24 rows)
INSERT INTO `admin_settings` (`setting_id`,`setting_group`,`setting_key`,`setting_value`,`record_datetime`,`created_by`) VALUES
  ('S001','general','currency','CAD','2026-11-24 09:10:45','A001'),
  ('S002','General','platform_name','EventHub','2026-11-28 12:10:16','A001'),
  ('S003','General','support_email','support@eventhub.test','2026-11-28 12:10:16','A001'),
  ('S004','General','default_timezone','America/Vancouver','2026-11-28 12:10:16','A001'),
  ('S005','Fees','service_fee_percent','6','2026-11-28 12:10:16','A001'),
  ('S006','Fees','fixed_fee_per_ticket','0.50','2026-11-28 12:10:16','A001'),
  ('S007','Payouts','payout_delay_days','5','2026-11-28 12:10:16','A001'),
  ('S008','Approvals','require_approval','Yes','2026-11-28 12:10:16','A001'),
  ('S009','Security','session_timeout_minutes','15','2026-11-28 12:10:16','A001'),
  ('S010','General','maintenance_mode','No','2026-11-28 12:19:14','A001'),
  ('S011','Landing','landing_hero_title','Find your next night out','2026-11-28 12:56:27','A001'),
  ('S012','Landing','landing_hero_text','Concerts, sport, theatre and conferences. One place to browse, book and keep your tickets.','2026-11-28 12:56:27','A001'),
  ('S013','Landing','landing_steps_title','Four steps, no friction','2026-11-28 12:56:27','A001'),
  ('S014','Landing','landing_step1_title','Find your night','2026-11-28 12:56:27','A001'),
  ('S015','Landing','landing_step1_text','Browse by city, date, or type.','2026-11-28 12:56:27','A001'),
  ('S016','Landing','landing_step2_title','Choose','2026-11-28 12:56:27','A001'),
  ('S017','Landing','landing_step2_text','Pick your seats on the seat map.','2026-11-28 12:56:27','A001'),
  ('S018','Landing','landing_step3_title','Pay','2026-11-28 12:56:27','A001'),
  ('S019','Landing','landing_step3_text','One checkout. Keep your receipt and tickets.','2026-11-28 12:56:27','A001'),
  ('S020','Landing','landing_step4_title','Go','2026-11-28 12:56:27','A001'),
  ('S021','Landing','landing_step4_text','Your tickets are in My tickets, ready to scan.','2026-11-28 12:56:27','A001'),
  ('S022','Landing','landing_org_title','Sell out, on your terms.','2026-11-28 12:56:27','A001'),
  ('S023','Landing','landing_org_text','Custom ticket types, live sales and payouts in one dashboard.','2026-11-28 12:56:27','A001'),
  ('S024','Landing','landing_org_button','Start selling','2026-11-28 12:56:27','A001');


-- ---- Tickets sold: recount from the orders that are not refunded so the numbers always match ----
-- (this used to be done by a separate setup script)
UPDATE ticket_types t SET t.sold = (SELECT COALESCE(SUM(o.quantity), 0) FROM orders o WHERE o.tier_id = t.tier_id AND o.status <> 'Refunded');

-- ======================================================================
-- END
-- ======================================================================
SET FOREIGN_KEY_CHECKS = 1;
