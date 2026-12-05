-- Customer region (one of Ghana's 16 regions) and "Sign in with Google".
-- Run once on the furniture_store database, after 001 to 007.
-- Safe to run more than once.
--
--  * hm_customer.customer_region: chosen when the account is made; the town or
--    area stays in customer_city.
--  * hm_customer.google_id: the Google account linked to this customer, so they
--    can sign in with Google. Empty for accounts that only use a password.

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

CALL hm_add_column('hm_customer', 'customer_region', "VARCHAR(40) NOT NULL DEFAULT '' AFTER customer_country");
CALL hm_add_column('hm_customer', 'google_id', 'VARCHAR(64) DEFAULT NULL AFTER customer_pass');
CALL hm_add_unique('hm_customer', 'uniq_customer_google', 'google_id');
-- Town or area can be longer than 30 characters ("Adum, Kumasi Central").
ALTER TABLE hm_customer MODIFY customer_city VARCHAR(80) NOT NULL DEFAULT '';
-- Accounts made with Google may not have a phone number yet.
ALTER TABLE hm_customer MODIFY customer_contact VARCHAR(15) NOT NULL DEFAULT '';

DROP PROCEDURE IF EXISTS hm_add_column;
DROP PROCEDURE IF EXISTS hm_add_unique;
