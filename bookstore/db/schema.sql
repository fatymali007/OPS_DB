DROP DATABASE IF EXISTS bookstore;  -- Warning: It removes all prev. progress if rerunned
CREATE DATABASE bookstore;
USE bookstore;

CREATE TABLE Publisher (
    publisher_id INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(50) NOT NULL UNIQUE,
    address      VARCHAR(100) NOT NULL,
    phone        VARCHAR(13)  NOT NULL CHECK (phone REGEXP '^[+]?[0-9]{10,13}$') -- ex:01288738939 or +201288738939
);

CREATE TABLE Book (
    isbn             VARCHAR(13) PRIMARY KEY CHECK (isbn REGEXP '^[0-9]{13}$'), -- must be digits
    title            VARCHAR(100) NOT NULL,
    publication_year INT NOT NULL CHECK (publication_year BETWEEN 1000 AND 2100),
    price            DECIMAL(6,2) NOT NULL CHECK (price > 0),
    category ENUM('Science','Art','Religion','History','Geography') NOT NULL
         CHECK (category IN ('Science','Art','Religion','History','Geography')), -- if xampp is non-strict mode
    quantity         INT NOT NULL DEFAULT 0 CHECK (quantity >= 0),  -- the check is for safe inserting
    threshold        INT NOT NULL DEFAULT 10 CHECK (threshold >= 0),
    publisher_id     INT NOT NULL,

    FOREIGN KEY (publisher_id) REFERENCES Publisher(publisher_id)
);

CREATE TABLE Author (
    author_id INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(50) NOT NULL UNIQUE
);

-- middle table to solve apply many to many relation, Each row is one link: "this book was written by this author"
CREATE TABLE Book_Author (  
    isbn      VARCHAR(13) NOT NULL,
    author_id INT NOT NULL,

    PRIMARY KEY (isbn, author_id),
    FOREIGN KEY (isbn)      REFERENCES Book(isbn)     ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES Author(author_id)    -- no cascade here doesn't make sense!
);

-- to-do list table of "books we ordered from the publisher but haven't received yet"
CREATE TABLE Publisher_Order (
    order_id   INT AUTO_INCREMENT PRIMARY KEY,
    isbn       VARCHAR(13) NOT NULL,
    quantity   INT NOT NULL CHECK (quantity > 0),   -- the quantity we want to order not books' quantity
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status     ENUM('Pending','Confirmed') NOT NULL DEFAULT 'Pending',

    FOREIGN KEY (isbn) REFERENCES Book(isbn)
);

create table customer (
  customer_id int auto_increment primary key,
  username varchar(50) not null unique,
  password varchar(255) not null,
  first_name varchar(50) not null,
  last_name varchar(50) not null,
  email varchar(100) not null unique,
  phone varchar(13) not null check (phone regexp '^[+]?[0-9]+$' and char_length(phone) >= 10),
  shipping_address varchar(255) not null);
  
create table admin (
  admin_id int auto_increment primary key,
  username varchar(50) not null unique,
  password varchar(255) not null);




CREATE TABLE Sale (
    sale_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    sale_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
);

CREATE TABLE Sale_Item (
    sale_id    INT NOT NULL,
    isbn       VARCHAR(13) NOT NULL,
    quantity   INT NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(6,2) NOT NULL CHECK (unit_price > 0),

    PRIMARY KEY (sale_id, isbn),
    FOREIGN KEY (sale_id) REFERENCES Sale(sale_id) ON DELETE CASCADE,
    FOREIGN KEY (isbn)    REFERENCES Book(isbn)
);



CREATE TABLE Cart (
    cart_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL UNIQUE,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE CASCADE
);

CREATE TABLE Cart_Item (
    cart_id  INT NOT NULL,
    isbn     VARCHAR(13) NOT NULL,
    quantity INT NOT NULL DEFAULT 1 CHECK (quantity > 0),

    PRIMARY KEY (cart_id, isbn),
    FOREIGN KEY (cart_id) REFERENCES Cart(cart_id) ON DELETE CASCADE,
    FOREIGN KEY (isbn)    REFERENCES Book(isbn)
);
