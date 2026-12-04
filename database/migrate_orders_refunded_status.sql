-- migrate_orders_refunded_status.sql
--
-- Run this once on an EXISTING database that was created before the
-- 'refunded' payment status was added. Fresh installs from setup.sql already
-- include it, so this file is only needed when upgrading an old database.
--
--   phpMyAdmin: select the database -> Import -> choose this file -> Go
--   CLI       : mysql -u root shoe_store_db < database/migrate_orders_refunded_status.sql
--
-- Without this, admin/orders.php cannot persist payment_status = 'refunded':
-- MySQL strict mode rejects the value, so a successful Khalti refund would
-- not be recorded.

ALTER TABLE orders
    MODIFY payment_status ENUM('pending','completed','failed','refunded') DEFAULT 'pending';
