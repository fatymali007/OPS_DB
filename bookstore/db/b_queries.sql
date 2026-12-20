-- report e : pending publisher_orders 

SELECT publisher_order.order_id, publisher_order.isbn, book.title, publisher_order.quantity, publisher_order.order_date
FROM publisher_order
JOIN book on publisher_order.isbn = book.isbn
WHERE publisher_order.status = 'Pending'
ORDER BY publisher_order.order_date;





