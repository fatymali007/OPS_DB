## Database notes and decisions (Member A)

These are the decisions made while building the schema. **Anyone can edit this file** if the team agrees on a change. If you change something that affects the database (a column name, a rule), tell the group chat too.

### 1. Setup

1. Start **Apache** and **MySQL** in XAMPP.
2. Open phpMyAdmin, go to the **SQL** tab, paste `schema.sql`, click **Go**.
3. Run the other `.sql` files **in this order**:
   - `triggers.sql` (Member A)
   - `sample_data.sql` (Member A: publishers, books, authors, publisher orders)
   - then every other member's files (their tables and sample data). **Name your files differently** (for example `sample_customers.sql`, `sample_sales.sql`) so nobody overwrites `sample_data.sql`.

   Full order: `schema.sql` -> `triggers.sql` -> `sample_data.sql` -> other members' files.

> **Warning:** `schema.sql` starts with `DROP DATABASE IF EXISTS bookstore;`. Re-running it **deletes everything**, including the triggers and other members' tables and data. After any re-run, run all the other files again, in the order above.

`test_triggers.sql` is only a manual test script for the triggers. It is not part of the setup.

Database name: `bookstore`

### 2. Tables owned by Member A

| Table | Columns |
|---|---|
| `Publisher` | publisher_id, name, address, phone |
| `Book` | isbn, title, publication_year, price, category, quantity, threshold, publisher_id |
| `Author` | author_id, name |
| `Book_Author` | isbn, author_id (one row per book-author link) |
| `Publisher_Order` | order_id, isbn, quantity, order_date, status |

Other members create their own tables. If your table has a foreign key to `Book(isbn)`, it must run **after** `schema.sql`.

### 3. Rules enforced by the database

- **ISBN:** exactly 13 digits, no hyphens (example: `9780000000001`). Sample data must follow this.
- **Category:** one of `Science`, `Art`, `Religion`, `History`, `Geography`. Nothing else is accepted.
- **Price:** greater than 0. **Quantity** and **threshold:** 0 or more.
- **Phone:** digits only, optionally starting with `+`, 10 to 13 characters, no spaces (example: `01288738939` or `+201288738939`).
- **Publication year:** between 1000 and 2100.
- **Publisher order status:** `Pending` or `Confirmed`.
- A book's publisher must exist (foreign key). Authors and publishers have unique names.

### 4. Triggers (Member A, in `triggers.sql`)

| # | When | What it does |
|---|---|---|
| 1 | Before a book's quantity is updated | Blocks the update with an error if the new quantity would be negative |
| 2 | After a book's quantity is updated | If stock went from at or above the threshold to below it, creates a `Pending` publisher order of **50** copies. Editing only the threshold never creates an order |
| 3 | After a publisher order's status is updated | Only when the status changes from `Pending` to `Confirmed`, adds the ordered quantity to the book's stock (once) |

How other members use them:

- **Checkout (D):** just `UPDATE Book SET quantity = quantity - ...`. Triggers 1 and 2 fire automatically. Do not create publisher orders yourself.
- **Confirm button (B):** just `UPDATE Publisher_Order SET status = 'Confirmed' WHERE order_id = ...`. Trigger 3 adds the stock. Do not update the book quantity yourself.
- **Errors:** if stock would go negative, the database raises the error `Stock cannot be negative`. Catch it in PHP and show it to the user.
- **Importing `triggers.sql`:** if phpMyAdmin complains about `DELIMITER` when you paste the file in the SQL tab, use the **Import** tab and upload the file instead.

### 5. IMPORTANT: turn on strict mode in `db.php` (everyone must know this)

XAMPP's default mode is forgiving: it silently "fixes" bad data instead of rejecting it. For example, a 70-character name in a 50-character column is **cut off**, and a price that is too large is **clipped** to the maximum. No error appears, and wrong data is saved.

To avoid this, the shared connection file (`db.php`) must run this line **right after connecting**:

```php
// mysqli
mysqli_query($conn, "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

// or PDO
$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
```

Notes:

- It only affects connections made from PHP. Queries typed by hand in phpMyAdmin use the server's default mode.
- For sample data inserted by hand, run `SHOW WARNINGS;` after big inserts, or add `STRICT_TRANS_TABLES` to the `sql_mode=` line in `xampp/mysql/bin/my.ini` and restart MySQL.
- Quick test: insert a publisher with a 60-character name, then run `SELECT LENGTH(name) FROM Publisher;`. If it shows `50`, strict mode is off.

### 6. Rules for sample data

- Use **`INSERT`**, never `UPDATE`, to set initial quantities. Triggers fire on updates, so an `UPDATE` would create unwanted publisher orders.
- Use ISBNs that are exactly 13 digits. The books in `sample_data.sql` use `97810000` + category digit (1 Science, 2 Art, 3 Religion, 4 History, 5 Geography) + `00` + book number 1 to 5 + `0`. Example: `9781000010010` is the first Science book. Use these ISBNs for carts and sales so they match real books.
- Sales dates: use relative dates such as `NOW() - INTERVAL 10 DAY`, so the "last 3 months" report always has rows.

### 7. Quick test that the schema works

Each of these should **fail**. If one succeeds, tell Member A.

```sql
INSERT INTO Publisher (name, address, phone) VALUES ('P1', 'Cairo', '01000000000');  -- this one should work

INSERT INTO Book (isbn, title, publication_year, price, category, publisher_id)
VALUES ('9780000000001', 'Test', 2020, 100, 'Novel', 1);   -- bad category
INSERT INTO Book (isbn, title, publication_year, price, category, publisher_id)
VALUES ('9780000000002', 'Test', 2020, 0, 'Art', 1);       -- price 0
INSERT INTO Book (isbn, title, publication_year, price, category, publisher_id)
VALUES ('9780000000003', 'Test', 2020, 100, 'Art', 999);   -- publisher does not exist
INSERT INTO Book (isbn, title, publication_year, price, category, publisher_id)
VALUES ('abc', 'Test', 2020, 100, 'Art', 1);               -- bad ISBN
```

### 8. Open points (decide as a team)

- Fixed replenishment quantity is currently **50**.
- Threshold rule is currently "was at or above the threshold, now below it". Check with the TA if the exact wording of the brief matters here.
- Real submission deadline: confirm with the TA.

---

## Database notes and implementation (Member D)

### 9. Tables used by Member D

Member D implemented the Shopping Cart and Checkout functionality using the following database tables:

| **Table** | **Purpose** |
|---|---|
| `Cart` | Stores each customer's shopping cart. Each customer can have at most one cart. |
| `Cart_Item` | Stores the books and quantities currently in each cart. |
| `Sale` | Stores completed customer purchases. |
| `Sale_Item` | Stores the books included in each sale, their purchased quantities, and their purchase-time prices. |

These tables are defined in `schema.sql`.

### 10. PHP files implemented by Member D

| **File** | **Responsibility** |
|---|---|
| `customer/add_to_cart.php` | Adds a selected book to the customer's cart. If the book already exists, its quantity is increased. |
| `customer/cart.php` | Displays cart items, book information, quantities, subtotals, and the grand total. |
| `customer/remove_from_cart.php` | Removes a selected book from the customer's cart. |
| `customer/checkout.php` | Validates checkout information, checks stock, creates sales records, deducts inventory, and clears the cart after a successful purchase. |
| `search.php` | Integrates an Add to Cart form into the search results for logged-in customers. |

### 11. Shopping Cart Operations

- Customers can add books directly from the search results.
- If a book is already in the cart, adding it again increases its existing quantity.
- The cart displays each book's title, current price, quantity, and subtotal.
- Customers can remove individual books from their carts.
- Each customer's cart is associated with their account through `customer_id`.

### 12. Checkout Rules

Before completing a purchase, the system:

1. Validates the card number. It must contain exactly 16 digits, either continuously or separated into four groups using hyphens.
2. Validates the card expiry date and rejects expired cards.
3. Checks whether sufficient stock is available for every selected book.
4. Creates one record in `Sale` for the purchase.
5. Creates a separate `Sale_Item` record for each purchased book.
6. Stores the purchase-time price in `Sale_Item.unit_price`.
7. Deducts the purchased quantities from `Book.quantity`.
8. Clears the customer's cart items after successful checkout.

The payment process is simulated for the project. No real payment gateway is connected, and card details are not stored in the database.

### 13. Transaction Management

Checkout operations are executed inside a MySQL transaction.

- `START TRANSACTION` begins the purchase process.
- Stock is checked and relevant records are created.
- `COMMIT` saves all changes if the purchase succeeds.
- `ROLLBACK` cancels the database changes if an error occurs.

This prevents partial purchases and helps maintain database consistency.

### 14. Integration with Member A's Triggers

Member D's checkout implementation follows the inventory rules defined by Member A.

- Checkout updates `Book.quantity` to deduct purchased stock.
- The negative-stock trigger prevents inventory from becoming negative.
- The automatic replenishment trigger creates a pending publisher order when stock crosses below its threshold.
- Member D does not manually create publisher orders; the database handles this automatically.

### 15. Testing Performed by Member D

| **Test** | **Expected Result** | **Result** |
|---|---|---|
| Add a book to cart | Book appears in cart | Passed |
| Add the same book again | Existing quantity increases | Passed |
| Invalid card number | Checkout is rejected | Passed |
| Expired card | Checkout is rejected | Passed |
| Insufficient stock | Purchase is rejected | Passed |
| Successful checkout | Sale and Sale_Item records are created | Passed |
| Successful checkout | Book stock decreases | Passed |
| Successful checkout | Cart items are cleared | Passed |
| Stock crosses threshold | Pending publisher order is created automatically | Passed |