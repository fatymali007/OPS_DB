<?php
// edit_book.php - admin page: find a book by ISBN, then change it or record copies sold (Member A)
// TODO: when Member C's login is ready, let only admins open this page.

require_once __DIR__ . '/includes/db.php';   // gives us $conn, the connection to the database

// If the database reports an error, stop and let us catch it (used in the "try" blocks below)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// The five categories allowed by the project
$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];

// A small helper: how many Pending publisher orders does this book have?
// (we use it to tell the admin when a sale created a new order)
function count_pending_orders($conn, $isbn) {
    $stmt = mysqli_prepare($conn,
        "SELECT COUNT(*) AS total FROM Publisher_Order WHERE isbn = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, 's', $isbn);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row['total'];
}

$errors = [];            // the list of problems we find
$success = '';           // the message shown after a successful action
$book_found = false;     // did we find the book the admin asked for?
$show_typed = false;     // true = after a failed save, show what the admin typed instead of the saved values

// Values of the edit form (filled below)
$title = '';
$year = '';
$price = '';
$category = '';
$quantity = '';
$threshold = '';
$publisher_id = '';
$authors = '';
$stock = '';             // the real quantity in stock now

// Get all publishers, to fill the dropdown list
$publishers = [];
$result = mysqli_query($conn, "SELECT publisher_id, name FROM Publisher ORDER BY name");
while ($row = mysqli_fetch_assoc($result)) {
    $publishers[$row['publisher_id']] = $row['name'];
}

// Which book are we working on? It comes from the search form (GET) or from the hidden field (POST)
$isbn = trim($_POST['isbn'] ?? $_GET['isbn'] ?? '');

// Step 1: look for the book 
if ($isbn != '') {  //user has typed something (not the first open of the page)
    if (!preg_match('/^[0-9]{13}$/', $isbn)) {
        $errors[] = 'ISBN must be exactly 13 digits.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT isbn FROM Book WHERE isbn = ?");
        mysqli_stmt_bind_param($stmt, 's', $isbn);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($row) {
            $book_found = true;
        } else {
            $errors[] = 'No book found with this ISBN.';
        }
    }
}

// Step 2: did the admin press one of the two buttons?
if ($book_found && $_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'] ?? '';

    // Button 1: "Record sale" - take sold copies out of the stock 
    if ($action == 'sell') {

        $copies = trim($_POST['copies'] ?? '');

        if (!ctype_digit($copies) || $copies < 1) {
            $errors[] = 'Copies sold must be a whole number, 1 or more.';
        } else {
            try {
                $before = count_pending_orders($conn, $isbn);

                // Subtract in one statement. The triggers run by THEMSELVES:
                // trigger 1 refuses a negative stock, trigger 2 creates an order if we fall below the threshold
                $stmt = mysqli_prepare($conn, "UPDATE Book SET quantity = quantity - ? WHERE isbn = ?");
                mysqli_stmt_bind_param($stmt, 'is', $copies, $isbn);
                mysqli_stmt_execute($stmt);

                $after = count_pending_orders($conn, $isbn);  //to check whether  the trigger was fired or not

                $success = 'Sale recorded: ' . $copies . ' copy(ies) taken out of the stock.';
                if ($after > $before) {
                    $success .= ' The stock is now below the threshold, so an order for the publisher was created automatically.';
                }
            } catch (Exception $e) {
                $errors[] = 'Could not record the sale: ' . $e->getMessage();
            }
        }
    }

    // Button 2: "Save changes" - update the details of the book 
    if ($action == 'save') {

        // Take what the admin typed
        $title        = trim($_POST['title'] ?? '');
        $authors      = trim($_POST['authors'] ?? '');
        $publisher_id = trim($_POST['publisher_id'] ?? '');
        $year         = trim($_POST['year'] ?? '');
        $price        = trim($_POST['price'] ?? '');
        $category     = trim($_POST['category'] ?? '');
        $quantity     = trim($_POST['quantity'] ?? '');
        $threshold    = trim($_POST['threshold'] ?? '');

        // Check every field (the same rules as the add page)
        if ($title == '' || mb_strlen($title) > 100) {
            $errors[] = 'Title is required and must be at most 100 characters.';
        }
        if (!ctype_digit($year) || $year < 1000 || $year > 2100) {
            $errors[] = 'Publication year must be a number between 1000 and 2100.';
        }
        if (!preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?$/', $price) || $price <= 0) {
            $errors[] = 'Price must be more than 0 and at most 9999.99.';
        }
        if (!in_array($category, $categories)) {
            $errors[] = 'Choose one of the five categories.';
        }
        if (!ctype_digit($quantity)) {
            $errors[] = 'Quantity must be a whole number, 0 or more.';
        }
        if (!ctype_digit($threshold)) {
            $errors[] = 'Threshold must be a whole number, 0 or more.';
        }
        if (!isset($publishers[$publisher_id])) {
            $errors[] = 'Choose a publisher from the list.';
        }

        // Authors: split "Name One, Name Two" and clean the list
        $author_names = [];
        $already_seen = [];
        foreach (explode(',', $authors) as $name) {
            $name = trim($name);
            if ($name != '' && !in_array(mb_strtolower($name), $already_seen)) {
                $author_names[] = $name;
                $already_seen[] = mb_strtolower($name);
            }
        }
        if (count($author_names) == 0) {
            $errors[] = 'Enter at least one author (separate several authors with commas).';
        }
        foreach ($author_names as $name) {
            if (mb_strlen($name) > 50) {
                $errors[] = 'Each author name must be at most 50 characters.';
                break;
            }
        }

        if (count($errors) > 0) {
            $show_typed = true;     // keep what the admin typed, so he can fix it
        } else {
            try {
                mysqli_begin_transaction($conn);

                // 1) update the book (the ISBN itself never changes)
                $stmt = mysqli_prepare($conn,
                    "UPDATE Book SET title = ?, publication_year = ?, price = ?, category = ?,
                                     quantity = ?, threshold = ?, publisher_id = ?
                     WHERE isbn = ?");
                mysqli_stmt_bind_param($stmt, 'sissiiis',
                    $title, $year, $price, $category, $quantity, $threshold, $publisher_id, $isbn);
                mysqli_stmt_execute($stmt);

                // 2) authors: delete the old links of this book, then add the new ones
                $stmt = mysqli_prepare($conn, "DELETE FROM Book_Author WHERE isbn = ?");
                mysqli_stmt_bind_param($stmt, 's', $isbn);
                mysqli_stmt_execute($stmt);

                foreach ($author_names as $name) {  //each author: use the existing one, or create it, then link it to the book

                    $stmt = mysqli_prepare($conn, "SELECT author_id FROM Author WHERE name = ?");
                    mysqli_stmt_bind_param($stmt, 's', $name);
                    mysqli_stmt_execute($stmt);
                    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                    if ($row) {
                        $author_id = $row['author_id'];            // this author already exists
                    } else {
                        $stmt = mysqli_prepare($conn, "INSERT INTO Author (name) VALUES (?)");
                        mysqli_stmt_bind_param($stmt, 's', $name);
                        mysqli_stmt_execute($stmt);
                        $author_id = mysqli_insert_id($conn);      // the id MySQL just gave to the new author
                    }

                    $stmt = mysqli_prepare($conn, "INSERT INTO Book_Author (isbn, author_id) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt, 'si', $isbn, $author_id);
                    mysqli_stmt_execute($stmt);
                }

                mysqli_commit($conn);   // everything worked: save it for real
                $success = 'Book updated.';

            } catch (Exception $e) {
                mysqli_rollback($conn);   // something failed: undo everything from this transaction
                $errors[] = 'Could not update the book: ' . $e->getMessage();
                $show_typed = true;
            }
        }
    }
}

// Step 3: load the book from the database, to fill the forms:
if ($book_found) {

    $stmt = mysqli_prepare($conn,
        "SELECT title, publication_year, price, category, quantity, threshold, publisher_id
         FROM Book WHERE isbn = ?");
    mysqli_stmt_bind_param($stmt, 's', $isbn);
    mysqli_stmt_execute($stmt);
    $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $stock = $book['quantity'];   // the real stock, always shown next to the "sold" form

    // The names of the authors of this book
    $stmt = mysqli_prepare($conn,
        "SELECT a.name FROM Author a
         JOIN Book_Author ba ON ba.author_id = a.author_id
         WHERE ba.isbn = ?
         ORDER BY a.name");
    mysqli_stmt_bind_param($stmt, 's', $isbn);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $names = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $names[] = $row['name'];
    }

    // Fill the edit form with the saved values (unless we keep what the admin typed)
    if (!$show_typed) {
        $title        = $book['title'];
        $year         = $book['publication_year'];
        $price        = $book['price'];
        $category     = $book['category'];
        $quantity     = $book['quantity'];
        $threshold    = $book['threshold'];
        $publisher_id = $book['publisher_id'];
        $authors      = implode(', ', $names);    // glue the names together: "Name One, Name Two"
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Book</title>
</head>
<body>
<h1>Edit Book</h1>

<?php if ($success != ''): ?>
    <p style="color: green;"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<?php if (count($errors) > 0): ?>
    <ul style="color: red;">
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- Search form: the admin types an ISBN -->
<form method="get" action="edit_book.php">
    <p>
        <label>Find a book by ISBN<br>
        <input type="text" name="isbn" maxlength="13" required value="<?= htmlspecialchars($isbn) ?>"></label>
        <button type="submit">Search</button>
    </p>
</form>

<?php if ($book_found): ?>

    <hr>
    <h2>Book <?= htmlspecialchars($isbn) ?></h2>

    <!-- Form 1: copies sold -->
    <h3>Record a sale</h3>
    <p>Copies in stock now: <strong><?= htmlspecialchars($stock) ?></strong></p>
    <form method="post" action="edit_book.php">
        <input type="hidden" name="isbn" value="<?= htmlspecialchars($isbn) ?>">
        <input type="hidden" name="action" value="sell">
        <label>Copies sold
        <input type="number" name="copies" min="1" required></label>
        <button type="submit">Record sale</button>
    </form>

    <!-- Form 2: change the details -->
    <h3>Change the details</h3>
    <form method="post" action="edit_book.php">
        <input type="hidden" name="isbn" value="<?= htmlspecialchars($isbn) ?>">
        <input type="hidden" name="action" value="save">
        <p>
            <label>Title<br>
            <input type="text" name="title" maxlength="100" required value="<?= htmlspecialchars($title) ?>"></label>
        </p>
        <p>
            <label>Author(s), separated by commas<br>
            <input type="text" name="authors" required value="<?= htmlspecialchars($authors) ?>"></label>
        </p>
        <p>
            <label>Publisher<br>
            <select name="publisher_id" required>
                <option value="">-- choose --</option>
                <?php foreach ($publishers as $id => $name): ?>
                    <option value="<?= $id ?>" <?= ($id == $publisher_id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($name) ?>
                    </option>
                <?php endforeach; ?>
            </select></label>
        </p>
        <p>
            <label>Publication year<br>
            <input type="number" name="year" min="1000" max="2100" required value="<?= htmlspecialchars($year) ?>"></label>
        </p>
        <p>
            <label>Selling price<br>
            <input type="number" name="price" step="0.01" min="0.01" max="9999.99" required value="<?= htmlspecialchars($price) ?>"></label>
        </p>
        <p>
            <label>Category<br>
            <select name="category" required>
                <option value="">-- choose --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>" <?= ($cat == $category) ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select></label>
        </p>
        <p>
            <label>Quantity in stock<br>
            <input type="number" name="quantity" min="0" required value="<?= htmlspecialchars($quantity) ?>"></label>
        </p>
        <p>
            <label>Threshold (the minimum quantity to keep in stock)<br>
            <input type="number" name="threshold" min="0" required value="<?= htmlspecialchars($threshold) ?>"></label>
        </p>
        <p><button type="submit">Save changes</button></p>
    </form>

<?php endif; ?>
</body>
</html>