-- sales_data.sql (Member B)
-- Run LAST: after schema.sql, triggers.sql and sample_data.sql.
-- Plain INSERTs only: Book.quantity is not touched, so no triggers fire.
-- Dates are relative to NOW(), so the "last 3 months" report always has rows.
-- Sales 1-21 are within the last 90 days; sales 22-30 are older (outside the 3-month window).
-- Safe to re-run: it clears the sales tables first (this wipes any sales made through checkout on your local copy).

USE bookstore;

DELETE FROM Sale_Item;
DELETE FROM Sale;

-- ------------------------------------------------------------
-- Sales (sale_id, customer_id, sale_date)
-- ------------------------------------------------------------
INSERT INTO Sale (sale_id, customer_id, sale_date) VALUES
(1,  1,  NOW() - INTERVAL 3 DAY),
(2,  2,  NOW() - INTERVAL 5 DAY),
(3,  3,  NOW() - INTERVAL 8 DAY),
(4,  1,  NOW() - INTERVAL 12 DAY),
(5,  4,  NOW() - INTERVAL 15 DAY),
(6,  5,  NOW() - INTERVAL 18 DAY),
(7,  1,  NOW() - INTERVAL 22 DAY),
(8,  6,  NOW() - INTERVAL 25 DAY),
(9,  2,  NOW() - INTERVAL 30 DAY),
(10, 7,  NOW() - INTERVAL 33 DAY),
(11, 3,  NOW() - INTERVAL 38 DAY),
(12, 8,  NOW() - INTERVAL 41 DAY),
(13, 1,  NOW() - INTERVAL 45 DAY),
(14, 9,  NOW() - INTERVAL 50 DAY),
(15, 4,  NOW() - INTERVAL 55 DAY),
(16, 2,  NOW() - INTERVAL 60 DAY),
(17, 10, NOW() - INTERVAL 64 DAY),
(18, 5,  NOW() - INTERVAL 70 DAY),
(19, 6,  NOW() - INTERVAL 75 DAY),
(20, 3,  NOW() - INTERVAL 80 DAY),
(21, 7,  NOW() - INTERVAL 85 DAY),
(22, 1,  NOW() - INTERVAL 100 DAY),
(23, 8,  NOW() - INTERVAL 110 DAY),
(24, 9,  NOW() - INTERVAL 120 DAY),
(25, 10, NOW() - INTERVAL 130 DAY),
(26, 4,  NOW() - INTERVAL 140 DAY),
(27, 2,  NOW() - INTERVAL 150 DAY),
(28, 5,  NOW() - INTERVAL 160 DAY),
(29, 6,  NOW() - INTERVAL 170 DAY),
(30, 3,  NOW() - INTERVAL 180 DAY);

-- ------------------------------------------------------------
-- Sale items (sale_id, isbn, quantity); unit_price is copied from Book.price
-- ------------------------------------------------------------
INSERT INTO Sale_Item (sale_id, isbn, quantity, unit_price)
SELECT sale_lines.sale_id, sale_lines.isbn, sale_lines.quantity, Book.price
FROM (
    SELECT 1 AS sale_id, '9781000010010' AS isbn, 2 AS quantity
    UNION ALL SELECT 1,  '9781000020020', 1
    UNION ALL SELECT 2,  '9781000040010', 1
    UNION ALL SELECT 2,  '9781000040020', 1
    UNION ALL SELECT 3,  '9781000030010', 1
    UNION ALL SELECT 4,  '9781000010020', 1
    UNION ALL SELECT 4,  '9781000050020', 2
    UNION ALL SELECT 5,  '9781000020010', 1
    UNION ALL SELECT 6,  '9781000030020', 2
    UNION ALL SELECT 6,  '9781000010030', 1
    UNION ALL SELECT 7,  '9781000040040', 1
    UNION ALL SELECT 7,  '9781000010010', 1
    UNION ALL SELECT 8,  '9781000050040', 1
    UNION ALL SELECT 9,  '9781000010040', 2
    UNION ALL SELECT 10, '9781000020030', 1
    UNION ALL SELECT 10, '9781000040010', 2
    UNION ALL SELECT 11, '9781000030040', 1
    UNION ALL SELECT 12, '9781000010010', 3
    UNION ALL SELECT 13, '9781000010050', 1
    UNION ALL SELECT 13, '9781000020050', 1
    UNION ALL SELECT 14, '9781000040020', 2
    UNION ALL SELECT 15, '9781000050020', 1
    UNION ALL SELECT 15, '9781000030050', 1
    UNION ALL SELECT 16, '9781000010030', 2
    UNION ALL SELECT 17, '9781000020040', 1
    UNION ALL SELECT 17, '9781000040040', 1
    UNION ALL SELECT 18, '9781000010010', 1
    UNION ALL SELECT 18, '9781000010020', 1
    UNION ALL SELECT 19, '9781000030010', 2
    UNION ALL SELECT 20, '9781000050040', 1
    UNION ALL SELECT 20, '9781000040010', 1
    UNION ALL SELECT 21, '9781000010040', 1
    UNION ALL SELECT 21, '9781000020020', 2
    UNION ALL SELECT 22, '9781000010010', 2
    UNION ALL SELECT 23, '9781000040020', 1
    UNION ALL SELECT 24, '9781000020010', 1
    UNION ALL SELECT 24, '9781000030020', 1
    UNION ALL SELECT 25, '9781000050020', 1
    UNION ALL SELECT 26, '9781000010020', 2
    UNION ALL SELECT 27, '9781000030040', 1
    UNION ALL SELECT 28, '9781000040040', 1
    UNION ALL SELECT 29, '9781000010030', 1
    UNION ALL SELECT 30, '9781000020050', 1
) AS sale_lines
JOIN Book ON Book.isbn = sale_lines.isbn;