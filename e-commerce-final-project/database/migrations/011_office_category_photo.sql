-- The Office category's photo (home/office-green.jpg) was removed from images/.
-- Use the office desk product photo instead. Only changes it if it is still the old one.
-- Run once on the furniture_store database, after 001 to 010. Safe to run more than once.

UPDATE hm_categories
SET cat_image = 'products/sample-office-desk.jpg'
WHERE cat_image = 'home/office-green.jpg';
