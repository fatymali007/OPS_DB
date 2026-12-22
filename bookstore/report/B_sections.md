# Member B: Search, Reports and Pending Orders

## 1. Role and contributions

Member B owns no tables. Every feature is a read-only query on the other members' data, plus the Confirm button on the pending orders screen. B also wrote the sales sample data.

| Deliverable | File | Status |
|---|---|---|
| Search for books (ISBN, title, category, author, publisher) | `search.php` | Done |
| Report a: total sales between two dates | `admin/report_sales.php` | Done |
| Report b: top 5 customers, last 3 months | `admin/report_top_customers.php` | Done |
| Report c: top 3 selling books in a category | `admin/report_top_books.php` | Done |
| Report d: times a book was reordered | `admin/report_book_orders.php` | Done |
| Report e: pending publisher orders and Confirm button | `admin/pending_orders.php` | Done |
| Sales sample data (sales part at the bottom of the shared file) | `db/sample_data.sql` | Done |
| ERD diagram | `report/erd.png` | To add |

## 2. Implemented features

- Search for a book by ISBN, title, category, author or publisher. Every result shows the book details and its availability.
- Admin report a: total number of books sold and total price between a start date and an end date.
- Admin report b: the top 5 customers by purchase amount in the last 3 months.
- Admin report c: the top 3 selling books (by copies sold) in a chosen category.
- Admin report d: how many times a specific book was reordered from its publisher.
- Admin report e: all pending (unconfirmed) publisher orders, with a button to confirm each one.
- Confirming an order adds the ordered quantity to the book's stock automatically, exactly once.

## 3. Logic of each screen

### 3.1 Search for Books (`search.php`)

**Who can use it:** admins and customers.

**What the user does:** chooses a search type from a dropdown (ISBN, Title, Category, Author, Publisher), types one value and clicks Search.

**What the page does:**
1. The form is sent with the GET method, so the search appears in the web address and can be refreshed without resending a form.
2. The page runs a query only after a search is submitted.
3. One shared query is used for all five types. It joins `Book` with `Publisher`, and joins `Book_Author` and `Author` to collect the authors. Only the filter changes:
   - ISBN: `Book.isbn = ?` (exact match)
   - Category: `Book.category = ?` (exact match)
   - Title: `Book.title LIKE ?` (partial match)
   - Publisher: `Publisher.name LIKE ?` (partial match)
   - Author: `HAVING authors LIKE ?` (partial match, applied after grouping)
4. `GROUP_CONCAT` puts all authors of a book into one cell, so a book with several authors appears as one row.
5. `LEFT JOIN` on the author tables keeps books that have no author rows.
6. Availability is computed with `CASE`: "In stock" if the quantity is above 0, otherwise "Out of stock".
7. The user's text is passed through a `?` placeholder (prepared statement), so it cannot change the SQL.

**What it shows:** a table with ISBN, title, authors, publisher, year, price, category, quantity and availability, or "No books found." when nothing matches.

**Tables read:** `Book`, `Publisher`, `Book_Author`, `Author`.

### 3.2 Total Sales in a Period (`admin/report_sales.php`)

**Who can use it:** admin only.

**What the user does:** picks a start date and an end date and clicks Show.

**What the page does:**
1. The form is sent with the GET method, and the two date boxes keep the chosen dates after the click.
2. If the end date is before the start date, the page shows a message and runs no query.
3. Otherwise the query joins `Sale` (which holds the date) with `Sale_Item` (which holds the quantity and the unit price).
4. The number of books sold is `SUM(quantity)`, and the total price is `SUM(quantity * unit_price)`. The unit price is the price stored at the time of purchase, so later price changes do not alter old sales.
5. The filter is `sale_date >= start date` and `sale_date < end date + 1 day`, so every sale made during the end day is included.
6. `COALESCE` turns an empty period into 0 instead of NULL.
7. Both dates go through `?` placeholders.

**What it shows:** one row with the total books sold and the total price (for an empty period, 0 and 0.00).

**Tables read:** `Sale`, `Sale_Item`.

### 3.3 Top 5 Customers, Last 3 Months (`admin/report_top_customers.php`)

**Who can use it:** admin only.

**What the user does:** opens the page. There is no input.

**What the page does:**
1. The query joins `customer`, `Sale` and `Sale_Item`.
2. It keeps only sales from the last 3 months: `sale_date >= CURDATE() - INTERVAL 3 MONTH`.
3. `GROUP BY` customer collapses each customer's sales into one row, and `SUM(quantity * unit_price)` gives the total purchase amount.
4. The rows are sorted by that total in descending order, and `LIMIT 5` keeps the top five.
5. The rank (1 to 5) is a counter in the page and is not stored in the database.

**What it shows:** a table with rank, customer ID, full name and total purchases, or "No sales in the last 3 months." when there are none.

**Tables read:** `customer`, `Sale`, `Sale_Item`.

### 3.4 Top 3 Selling Books in a Category (`admin/report_top_books.php`)

**Who can use it:** admin only.

**What the user does:** chooses a category from a dropdown (Science, Art, Religion, History, Geography) and clicks Show.

**What the page does:**
1. The form is sent with the GET method, and the dropdown keeps the chosen category.
2. The query joins `Book` with `Sale_Item` on the ISBN and keeps only books of the chosen category: `Book.category = ?`.
3. `SUM(quantity)` per book gives the number of copies sold, and `GROUP BY` book collapses all its sale rows.
4. The rows are sorted by copies sold in descending order, then by title so that books with the same count always appear in the same order. `LIMIT 3` keeps the top three.
5. Books that never sold are not listed, so a category may show fewer than three rows.
6. The category goes through a `?` placeholder. The rank is a counter in the page.

**What it shows:** a table with rank, ISBN, title and copies sold, or "No sales found for this category."

**Tables read:** `Book`, `Sale_Item`.

### 3.5 Times a Book Was Reordered (`admin/report_book_orders.php`)

**Who can use it:** admin only.

**What the user does:** types an ISBN and clicks Show.

**What the page does:**
1. Every replenishment order is one row in `Publisher_Order` (created by the auto-order trigger), so the number of rows for an ISBN is the number of times the book was reordered.
2. The query starts from `Book` and uses a `LEFT JOIN` to `Publisher_Order`, then `COUNT(Publisher_Order.order_id)` grouped by book. A book that was never reordered still appears, with a count of 0.
3. Pending and Confirmed orders are both counted, because the report asks how many times orders were placed.
4. The ISBN goes through a `?` placeholder.

**What it shows:** the book title, its ISBN and the number of times it was reordered, or "Book not found." if the ISBN does not exist.

**Tables read:** `Book`, `Publisher_Order`.

### 3.6 Pending Publisher Orders (`admin/pending_orders.php`)

**Who can use it:** admin only.

**What the user does:** views the list of unconfirmed orders and clicks Confirm on an order when the books arrive from the publisher.

**What the page does:**
1. The list query reads `Publisher_Order` where `status = 'Pending'`, joins `Book` to get the title, and sorts by order date, oldest first.
2. Each row has a small form with a hidden field holding the order ID and a Confirm button (POST method).
3. When the form is submitted, the page runs a prepared statement: `UPDATE Publisher_Order SET status = 'Confirmed' WHERE order_id = ? AND status = 'Pending'`.
4. The database trigger on `Publisher_Order` fires on the change from Pending to Confirmed and adds the ordered quantity to the book's stock. The page never updates `Book` itself.
5. The `AND status = 'Pending'` condition means a second click or a page refresh matches no rows, so the stock cannot be added twice.
6. The list is read after the update, so the confirmed order disappears from the screen immediately.

**What it shows:** a table with order ID, ISBN, title, quantity, order date and a Confirm button, or "No pending orders." when the list is empty.

**Tables read:** `Publisher_Order`, `Book`. **Table changed (through the form):** `Publisher_Order`; the trigger then updates `Book`.

## 4. Sample data

The sales part at the bottom of `db/sample_data.sql` (written by B) fills the `Sale` and `Sale_Item` tables so that every report can be demonstrated:

- 30 sales for customers 1 to 10, with 43 sale items across all five categories.
- Dates are relative (`NOW() - INTERVAL x DAY`). Sales 1 to 21 fall within the last 90 days, and sales 22 to 30 are older, so the last-3-months report always has rows and also shows that older sales are excluded.
- `unit_price` is copied from `Book.price`, so prices match the book data.
- The file only inserts rows. It does not change `Book.quantity`, so stock levels and triggers are not affected.
- Import order: `schema.sql`, `triggers.sql`, then `sample_data.sql`. The sales part comes after the customers and books it refers to.

## 5. ERD

To be added: `report/erd.png`, drawn from the final schema.