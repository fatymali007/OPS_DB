USE bookstore;

-- Trigger 1: stock can never become negative (runs BEFORE the update happens)
DROP TRIGGER IF EXISTS trg_book_no_negative_stock;
DELIMITER $$
CREATE TRIGGER trg_book_no_negative_stock
BEFORE UPDATE ON Book
FOR EACH ROW
BEGIN
    IF NEW.quantity < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock cannot be negative';
    END IF;
END$$
DELIMITER ;

-- Trigger 2: when stock crosses from at/above the threshold to below it,
-- create a Pending publisher order of a fixed quantity (50)
DROP TRIGGER IF EXISTS trg_book_auto_order;
DELIMITER $$
CREATE TRIGGER trg_book_auto_order
AFTER UPDATE ON Book
FOR EACH ROW
BEGIN   -- NEW.threshold is used on both sides so that editing only the threshold (quantity unchanged) never creates an order.
    IF OLD.quantity >= NEW.threshold AND NEW.quantity < NEW.threshold THEN 
        INSERT INTO Publisher_Order (isbn, quantity)
        VALUES (NEW.isbn, 50);
    END IF;
END$$
DELIMITER ;

-- Trigger 3: confirming an order (Pending -> Confirmed) adds its quantity to stock, once
DROP TRIGGER IF EXISTS trg_order_confirm;
DELIMITER $$
CREATE TRIGGER trg_order_confirm
AFTER UPDATE ON Publisher_Order
FOR EACH ROW
BEGIN
    IF OLD.status = 'Pending' AND NEW.status = 'Confirmed' THEN
        UPDATE Book
        SET quantity = quantity + NEW.quantity
        WHERE isbn = NEW.isbn;
    END IF;
END$$
DELIMITER ;