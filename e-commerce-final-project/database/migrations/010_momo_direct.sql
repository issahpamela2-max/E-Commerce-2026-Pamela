-- Pay with MoMo directly (shop orders).
-- Run once on the furniture_store database, after 001 to 009.
-- Safe to run more than once.
--
--  * hm_orders.payment_method: 'paystack' (the usual checkout) or 'momo'
--    (the customer sends money to the shop's MoMo number and the admin
--    confirms it arrived).
--  * hm_orders.momo_txn_id / momo_payer_phone / momo_submitted_at: what the
--    customer entered after paying, so the admin can match it to the MoMo SMS.
--    A transaction ID can only be used on one order.
--  * payment_status for MoMo orders: 'pending' (not paid yet), 'submitted'
--    (customer says paid, admin to check), then 'paid' or 'failed'.

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DROP PROCEDURE IF EXISTS hm_add_unique $$
CREATE PROCEDURE hm_add_unique(IN tbl VARCHAR(64), IN idx VARCHAR(64), IN col VARCHAR(64))
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = tbl AND index_name = idx
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD UNIQUE KEY `', idx, '` (`', col, '`)');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CALL hm_add_column('hm_orders', 'payment_method', "VARCHAR(20) NOT NULL DEFAULT 'paystack'");
CALL hm_add_column('hm_orders', 'momo_txn_id', 'VARCHAR(40) NULL DEFAULT NULL');
CALL hm_add_column('hm_orders', 'momo_payer_phone', 'VARCHAR(20) NULL DEFAULT NULL');
CALL hm_add_column('hm_orders', 'momo_submitted_at', 'DATETIME NULL DEFAULT NULL');
CALL hm_add_unique('hm_orders', 'uniq_orders_momo_txn', 'momo_txn_id');

DROP PROCEDURE IF EXISTS hm_add_column;
DROP PROCEDURE IF EXISTS hm_add_unique;
