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




-- Report a: total sales in a period 
SELECT COALESCE(SUM(Sale_Item.quantity), 0) AS total_books_sold,
       COALESCE(SUM(Sale_Item.quantity * Sale_Item.unit_price), 0) AS total_price
FROM Sale
JOIN Sale_Item ON Sale_Item.sale_id = Sale.sale_id
WHERE Sale.sale_date >= CURDATE() - INTERVAL 90 DAY
  AND Sale.sale_date < CURDATE() + INTERVAL 1 DAY;




  -- Report b: top 5 customers in the last 3 months
SELECT customer.customer_id, customer.first_name, customer.last_name,
       SUM(Sale_Item.quantity * Sale_Item.unit_price) AS total_purchases
FROM customer
JOIN Sale ON Sale.customer_id = customer.customer_id
JOIN Sale_Item ON Sale_Item.sale_id = Sale.sale_id
WHERE Sale.sale_date >= NOW() - INTERVAL 3 MONTH
GROUP BY customer.customer_id, customer.first_name, customer.last_name
ORDER BY total_purchases DESC
LIMIT 5;




-- Report c: top 3 selling books in a category 
SELECT Book.isbn, Book.title, SUM(Sale_Item.quantity) AS copies_sold
FROM Book
JOIN Sale_Item ON Sale_Item.isbn = Book.isbn
WHERE Book.category = 'Science'
GROUP BY Book.isbn, Book.title
ORDER BY copies_sold DESC, Book.title
LIMIT 3;

