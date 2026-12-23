-- sample_data.sql (Member A)
-- Run after schema.sql and triggers.sql.
-- Note: re-running this file alone fails with duplicate-key errors.
-- To reset: schema.sql -> triggers.sql -> this file.
--
-- Everything here is INSERT only (no UPDATEs), so no triggers fire.
-- ISBNs are fake: 97810000 + category digit + 00 + book number + 0
-- (1 Science, 2 Art, 3 Religion, 4 History, 5 Geography).
-- Titles/authors are real; publishers, ISBNs, prices (EGP) and stock are made up.

USE bookstore;

-- ---------------------------------------------------------------- Publishers
INSERT INTO Publisher (publisher_id, name, address, phone) VALUES
(1, 'Nile Academic Press',     '12 Tahrir Street, Cairo',              '0227654321'),
(2, 'Delta Books',             '45 El Gomhoria Street, Mansoura',      '01012345671'),
(3, 'Pharos Publishing',       '8 Corniche Road, Alexandria',          '0345566778'),
(4, 'Sphinx Editions',         '21 Pyramids Avenue, Giza',             '01123456782'),
(5, 'Mediterranean House',     '30 Saad Zaghloul Street, Alexandria',  '+201234567893');

-- ---------------------------------------------------------------- Authors
INSERT INTO Author (author_id, name) VALUES
(1,  'Stephen Hawking'),
(2,  'Leonard Mlodinow'),
(3,  'Carl Sagan'),
(4,  'Richard Dawkins'),
(5,  'Raymond A. Serway'),
(6,  'John W. Jewett'),
(7,  'E. H. Gombrich'),
(8,  'John Berger'),
(9,  'Betty Edwards'),
(10, 'Scott McCloud'),
(11, 'Alex W. White'),
(12, 'Huston Smith'),
(13, 'Karen Armstrong'),
(14, 'C. S. Lewis'),
(15, 'Rudolf Otto'),
(16, 'Yuval Noah Harari'),
(17, 'Jared Diamond'),
(18, 'Herodotus'),
(19, 'Howard Zinn'),
(20, 'Toby Wilkinson'),
(21, 'Tim Marshall'),
(22, 'Robert D. Kaplan'),
(23, 'Judith Schalansky'),
(24, 'Tom L. McKnight'),
(25, 'Darrel Hess'),
(26, 'Alan Moorehead');

-- ---------------------------------------------------------------- Books (5 per category)
-- A few are just above threshold so one sale triggers an auto-order:
--   A Brief History of Time 12/10, Sapiens 11/10,
--   Drawing on the Right Side of the Brain 6/5, Prisoners of Geography 9/8
-- A few are already below threshold and have a Pending order (Mere Christianity,
--   Understanding Comics, The Idea of the Holy which is out of stock).
INSERT INTO Book (isbn, title, publication_year, price, category, quantity, threshold, publisher_id) VALUES
-- Science
('9781000010010', 'A Brief History of Time',                              1988,  220.00, 'Science',   12, 10, 1),
('9781000010020', 'The Grand Design',                                     2010,  240.00, 'Science',   30, 10, 1),
('9781000010030', 'Cosmos',                                               1980,  260.00, 'Science',   25, 10, 2),
('9781000010040', 'The Selfish Gene',                                     1976,  230.00, 'Science',   18, 10, 3),
('9781000010050', 'Physics for Scientists and Engineers',                 2018, 1450.00, 'Science',   15,  5, 1),
-- Art
('9781000020010', 'The Story of Art',                                     1950,  480.00, 'Art',       20,  8, 3),
('9781000020020', 'Ways of Seeing',                                       1972,  150.00, 'Art',       28, 10, 3),
('9781000020030', 'Drawing on the Right Side of the Brain',               1979,  300.00, 'Art',        6,  5, 4),
('9781000020040', 'Understanding Comics',                                 1993,  280.00, 'Art',        4,  6, 4),
('9781000020050', 'The Elements of Graphic Design',                       2011,  420.00, 'Art',       14,  5, 5),
-- Religion
('9781000030010', 'The World''s Religions',                               1958,  270.00, 'Religion',  22, 10, 2),
('9781000030020', 'A History of God',                                     1993,  310.00, 'Religion',  16, 10, 2),
('9781000030030', 'The Case for God',                                     2009,  290.00, 'Religion',  19, 10, 2),
('9781000030040', 'Mere Christianity',                                    1952,  180.00, 'Religion',   3, 10, 5),
('9781000030050', 'The Idea of the Holy',                                 1917,  200.00, 'Religion',   0,  5, 4),
-- History
('9781000040010', 'Sapiens: A Brief History of Humankind',                2014,  350.00, 'History',   11, 10, 5),
('9781000040020', 'Guns, Germs, and Steel',                               1997,  380.00, 'History',   24, 10, 1),
('9781000040030', 'The Histories',                                        2008,  250.00, 'History',   17,  8, 3),
('9781000040040', 'A People''s History of the United States',             1980,  400.00, 'History',   21, 10, 5),
('9781000040050', 'The Rise and Fall of Ancient Egypt',                   2010,  450.00, 'History',   13,  6, 4),
-- Geography
('9781000050010', 'Prisoners of Geography',                               2015,  210.00, 'Geography',  9,  8, 2),
('9781000050020', 'The Revenge of Geography',                             2012,  330.00, 'Geography', 27, 10, 1),
('9781000050030', 'Atlas of Remote Islands',                              2010,  520.00, 'Geography', 12,  5, 5),
('9781000050040', 'Physical Geography: A Landscape Appreciation',         2014, 1100.00, 'Geography', 10,  5, 1),
('9781000050050', 'The White Nile',                                       1960,  190.00, 'Geography', 23, 10, 3);

-- ---------------------------------------------------------------- Book_Author
-- A few books have two authors (The Grand Design, Physics for Scientists and Engineers,
-- Physical Geography). Hawking and Karen Armstrong each have two books.
INSERT INTO Book_Author (isbn, author_id) VALUES
-- Science
('9781000010010', 1),
('9781000010020', 1), ('9781000010020', 2),
('9781000010030', 3),
('9781000010040', 4),
('9781000010050', 5), ('9781000010050', 6),
-- Art
('9781000020010', 7),
('9781000020020', 8),
('9781000020030', 9),
('9781000020040', 10),
('9781000020050', 11),
-- Religion
('9781000030010', 12),
('9781000030020', 13),
('9781000030030', 13),
('9781000030040', 14),
('9781000030050', 15),
-- History
('9781000040010', 16),
('9781000040020', 17),
('9781000040030', 18),
('9781000040040', 19),
('9781000040050', 20),
-- Geography
('9781000050010', 21),
('9781000050020', 22),
('9781000050030', 23),
('9781000050040', 24), ('9781000050040', 25),
('9781000050050', 26);

-- ---------------------------------------------------------------- Publisher orders
-- Quantity is always 50 (same fixed amount the auto-order trigger uses).
-- Confirmed rows here are just history — inserting a Confirmed row does NOT
-- add stock, because the confirm trigger only fires on UPDATE.
-- The 3 Pending orders match books currently below their threshold.
-- Dates are relative to when this file is run, so the "last 3 months" report always works.
-- Order counts: Brief History 2, Mere Christianity 2, The Idea of the Holy 2,
--   Sapiens 1, Understanding Comics 1.
INSERT INTO Publisher_Order (order_id, isbn, quantity, order_date, status) VALUES
(1, '9781000010010', 50, NOW() - INTERVAL 60 DAY, 'Confirmed'),
(2, '9781000010010', 50, NOW() - INTERVAL 25 DAY, 'Confirmed'),
(3, '9781000040010', 50, NOW() - INTERVAL 45 DAY, 'Confirmed'),
(4, '9781000030040', 50, NOW() - INTERVAL 70 DAY, 'Confirmed'),
(5, '9781000030050', 50, NOW() - INTERVAL 90 DAY, 'Confirmed'),
(6, '9781000030050', 50, NOW() - INTERVAL 4 DAY,  'Pending'),
(7, '9781000030040', 50, NOW() - INTERVAL 6 DAY,  'Pending'),
(8, '9781000020040', 50, NOW() - INTERVAL 2 DAY,  'Pending');

-- Quick sanity checks (paste these into the SQL tab one at a time):
-- SELECT COUNT(*) FROM Publisher;        -- 5
-- SELECT COUNT(*) FROM Author;           -- 26
-- SELECT COUNT(*) FROM Book;             -- 25
-- SELECT COUNT(*) FROM Book_Author;      -- 27
-- SELECT COUNT(*) FROM Publisher_Order;  -- 8
-- SELECT category, COUNT(*) FROM Book GROUP BY category;   -- 5 each
-- SELECT * FROM Publisher_Order WHERE status = 'Pending';  -- order_ids 6, 7, 8

INSERT INTO admin (username, password) VALUES
('admin',  'admin111'),
('admin2', 'admin222'),
('admin3', 'admin333'),
('admin4', 'admin444');

INSERT INTO customer (username, password, first_name, last_name, email, phone, shipping_address) VALUES
('sara','sara1234','Sara','Ali','sara@mail.com','01028473915','Alexandria'),
('omar','omar5678','Omar','Hassan','omar@mail.com','01159306284','Alexandria'),
('mona','mona2468','Mona','Adel','mona@mail.com','01274619053','Alexandria'),
('youssef','joe13579','Youssef','Samir','youssef@mail.com','01537820461','Alexandria'),
('nour','nour2026','Nour','Khaled','nour@mail.com','01093157628','Alexandria'),
('karim','karim321','Karim','Fathy','karim@mail.com','01146092837','Alexandria'),
('ahmed','ahmed987','Ahmed','Mostafa','ahmed@mail.com','01285730196','Cairo'),
('salma','salma456','Salma','Ibrahim','salma@mail.com','01062948370','Giza'),
('hassan','hassan741','Hassan','Mahmoud','hassan@mail.com','01513486729','Mansoura'),
('farida','farida852','Farida','Nabil','farida@mail.com','01207815643','Tanta'),
('tarek','tarek963','Tarek','Sayed','tarek@mail.com','01175264908','Port Said'),
('heba','heba1122','Heba','Gamal','heba@mail.com','01039571286','Ismailia'),
('mahmoud','mahmoud55','Mahmoud','Reda','mahmoud@mail.com','01248063517','Assiut'),
('yasmin','yasmin777','Yasmin','Fouad','yasmin@mail.com','01582639074','Aswan');





-- person B: sales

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
