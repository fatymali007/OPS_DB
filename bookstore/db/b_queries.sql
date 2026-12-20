-- report e : pending publisher_orders 

SELECT publisher_order.order_id, publisher_order.isbn, book.title, publisher_order.quantity, publisher_order.order_date
FROM publisher_order
JOIN book on publisher_order.isbn = book.isbn
WHERE publisher_order.status = 'Pending'
ORDER BY publisher_order.order_date;






-- search queries:


-- 1) Search by ISBN
SELECT Book.isbn, Book.title,
       GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
       Publisher.name AS publisher,
       Book.publication_year, Book.price, Book.category, Book.quantity,
       CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
FROM Book
JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
LEFT JOIN Author ON Author.author_id = Book_Author.author_id
WHERE Book.isbn = '9781000010010'
GROUP BY Book.isbn, Publisher.name;

-- 2) Search by title
SELECT Book.isbn, Book.title,
       GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
       Publisher.name AS publisher,
       Book.publication_year, Book.price, Book.category, Book.quantity,
       CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
FROM Book
JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
LEFT JOIN Author ON Author.author_id = Book_Author.author_id
WHERE Book.title LIKE '%History%'
GROUP BY Book.isbn, Publisher.name;

-- 3) Search by category
SELECT Book.isbn, Book.title,
       GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
       Publisher.name AS publisher,
       Book.publication_year, Book.price, Book.category, Book.quantity,
       CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
FROM Book
JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
LEFT JOIN Author ON Author.author_id = Book_Author.author_id
WHERE Book.category = 'Science'
GROUP BY Book.isbn, Publisher.name;

-- 4) Search by author
SELECT Book.isbn, Book.title,
       GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
       Publisher.name AS publisher,
       Book.publication_year, Book.price, Book.category, Book.quantity,
       CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
FROM Book
JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
LEFT JOIN Author ON Author.author_id = Book_Author.author_id
GROUP BY Book.isbn, Publisher.name
HAVING authors LIKE '%Hawking%';

-- 5) Search by publisher
SELECT Book.isbn, Book.title,
       GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
       Publisher.name AS publisher,
       Book.publication_year, Book.price, Book.category, Book.quantity,
       CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
FROM Book
JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
LEFT JOIN Author ON Author.author_id = Book_Author.author_id
WHERE Publisher.name LIKE '%Nile%'
GROUP BY Book.isbn, Publisher.name;






-- Report d: how many times a specific book was reordered
SELECT Book.isbn, Book.title, COUNT(Publisher_Order.order_id) AS times_ordered
FROM Book
LEFT JOIN Publisher_Order ON Publisher_Order.isbn = Book.isbn
WHERE Book.isbn = '9781000010010'
GROUP BY Book.isbn, Book.title;






