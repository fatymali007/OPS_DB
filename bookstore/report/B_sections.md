# Member B: Search, Reports and Pending Orders

## 1. Role and contributions

Member B owns no tables. Every feature is a read-only query on the other members' data, plus the Confirm button on the pending orders screen.

| Deliverable | File | Status |
|---|---|---|
| Search for books (ISBN, title, category, author, publisher) | `search.php` | Done |
| Report d: times a book was reordered | `admin/report_book_orders.php` | Done |
| Report e: pending publisher orders and Confirm button | `admin/pending_orders.php` | Done |
| Report a: total sales between two dates | `admin/report_sales.php` | To add |
| Report b: top 5 customers, last 3 months | `admin/report_top_customers.php` | To add |
| Report c: top 3 selling books in a category | `admin/report_top_books.php` | To add |
| Sales sample data | `db/sales_data.sql` | To add |
| ERD diagram | `report/erd.png` | To add |
| All queries, tested in phpMyAdmin first | `db/b_queries.sql` | In progress |

## 2. Implemented features

- Search for a book by ISBN, title, category, author or publisher. Every result shows the book details and its availability.
- Admin report: how many times a specific book was reordered from its publisher.
- Admin report: all pending (unconfirmed) publisher orders, with a button to confirm each one.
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

### 3.2 Times a Book Was Reordered (`admin/report_book_orders.php`)

**Who can use it:** admin only.

**What the user does:** types an ISBN and clicks Show.

**What the page does:**
1. Every replenishment order is one row in `Publisher_Order` (created by the auto-order trigger), so the number of rows for an ISBN is the number of times the book was reordered.
2. The query starts from `Book` and uses a `LEFT JOIN` to `Publisher_Order`, then `COUNT(Publisher_Order.order_id)` grouped by book. A book that was never reordered still appears, with a count of 0.
3. Pending and Confirmed orders are both counted, because the report asks how many times orders were placed.
4. The ISBN goes through a `?` placeholder.

**What it shows:** the book title, its ISBN and the number of times it was reordered, or "Book not found." if the ISBN does not exist.

**Tables read:** `Book`, `Publisher_Order`.

### 3.3 Pending Publisher Orders (`admin/pending_orders.php`)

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

### 3.4 Total Sales in a Period (`admin/report_sales.php`)

To be added when the Sale tables are available.

### 3.5 Top 5 Customers, Last 3 Months (`admin/report_top_customers.php`)

To be added when the Sale and Customer tables are available.

### 3.6 Top 3 Selling Books in a Category (`admin/report_top_books.php`)

To be added when the Sale tables are available.

## 4. Sample data

- `db/sales_data.sql` (to be added): sales rows with relative dates (`NOW() - INTERVAL x DAY`), so the last-3-months report always returns rows.

## 5. ERD

To be added: `report/erd.png`, drawn from the final schema.