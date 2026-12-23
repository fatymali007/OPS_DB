<?php

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');   // not an admin: go to the login page
    exit;                            // stop here, so nothing below runs
}

require_once __DIR__ . '/includes/db.php';   // db.php gives us $conn, the connection to the database

// If the database reports an error, stop and let us catch it (used in the "try" below)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];

// Starting values of the form in the very first time (get)
$isbn = '';
$title = '';
$year = '';
$price = '';
$category = '';
$quantity = '0';
$threshold = '10';
$publisher_id = '';
$authors = '';

$errors = [];    // the list of problems we find
$success = '';   // the message shown after a successful save

// Get all publishers, to fill the dropdown list
$publishers = [];
$result = mysqli_query($conn, "SELECT publisher_id, name FROM Publisher ORDER BY name");
while ($row = mysqli_fetch_assoc($result)) {
    $publishers[$row['publisher_id']] = $row['name'];
}

// Did the admin press the "Add book" button?
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Take what the admin typed (trim removes extra spaces at the start and end)
    $isbn         = trim($_POST['isbn'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $authors      = trim($_POST['authors'] ?? '');
    $publisher_id = trim($_POST['publisher_id'] ?? '');
    $year         = trim($_POST['year'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $quantity     = trim($_POST['quantity'] ?? '');
    $threshold    = trim($_POST['threshold'] ?? '');

    //Check every field. Each problem is added to the $errors list:

    // ISBN: exactly 13 digits
    if (!preg_match('/^[0-9]{13}$/', $isbn)) {
        $errors[] = 'ISBN must be exactly 13 digits (no hyphens or spaces).';
    }

    // Title: not empty, at most 100 characters
    if ($title == '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be at most 100 characters.';
    }

    // Year: digits only, between 1000 and 2100
    if (!ctype_digit($year) || $year < 1000 || $year > 2100) {
        $errors[] = 'Publication year must be a number between 1000 and 2100.';
    }

    // Price: digits, then optionally a dot and up to 2 decimals. Must be above 0 and below 10000
    if (!preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?$/', $price) || $price <= 0) {
        $errors[] = 'Price must be more than 0 and at most 9999.99.';
    }

    // Category: must be one of the five
    if (!in_array($category, $categories)) {
        $errors[] = 'Choose one of the five categories.';
    }

    // Quantity and threshold: whole numbers, 0 or more
    if (!ctype_digit($quantity)) {
        $errors[] = 'Quantity must be a whole number, 0 or more.';
    }
    if (!ctype_digit($threshold)) {
        $errors[] = 'Threshold must be a whole number, 0 or more.';
    }

    // Publisher: must be one from the list
    if (!isset($publishers[$publisher_id])) {
        $errors[] = 'Choose a publisher from the list.';
    }

    // Authors: the admin types "Name One, Name Two". Split them and clean the list
    $author_names = []; // the clean list we'll save, in original case
    $already_seen = [];     // lowercase versions, just for the duplicate check
    foreach (explode(',', $authors) as $name) {  //explode(',', ...) splits the string on commas.
        $name = trim($name);
        // skip empty names and names we already have (ignoring capital letters)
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

    // If everything is fine so far, make sure this ISBN is not already used
    if (count($errors) == 0) {
        $stmt = mysqli_prepare($conn, "SELECT isbn FROM Book WHERE isbn = ?");
        mysqli_stmt_bind_param($stmt, 's', $isbn);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_fetch_assoc($result)) {
            $errors[] = 'A book with this ISBN already exists.';
        }
    }

    // Save everything in ONE transaction:
    if (count($errors) == 0) {
        try {
            mysqli_begin_transaction($conn);

            // 1) the book itself
            $stmt = mysqli_prepare($conn,
                "INSERT INTO Book (isbn, title, publication_year, price, category, quantity, threshold, publisher_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssissiii',
                $isbn, $title, $year, $price, $category, $quantity, $threshold, $publisher_id);
            mysqli_stmt_execute($stmt);

            // 2) each author: use the existing one, or create it, then link it to the book
            foreach ($author_names as $name) {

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
                //3) insering in the middle table 'Book_Author"
                $stmt = mysqli_prepare($conn, "INSERT INTO Book_Author (isbn, author_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, 'si', $isbn, $author_id);
                mysqli_stmt_execute($stmt);
            }

            mysqli_commit($conn);   // everything worked since begin_transaction(): save it for real

            $success = 'Book added: ' . $title . ' (' . $isbn . ')';

            // Empty the form for the next book
            $isbn = '';
            $title = '';
            $year = '';
            $price = '';
            $category = '';
            $quantity = '0';
            $threshold = '10';
            $publisher_id = '';
            $authors = '';

        } catch (Exception $e) {
            mysqli_rollback($conn);   // something failed: undo everything from this transaction
            $errors[] = 'Could not save the book: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Add New Book</title>
</head>
<body>
<h1>Add New Book</h1>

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

<form method="post" action="add_book.php">
    <p>
        <label>ISBN (13 digits)<br>
        <input type="text" name="isbn" maxlength="13" required value="<?= htmlspecialchars($isbn) ?>"></label>
    </p>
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
    <p><button type="submit">Add book</button></p>
</form>
</body>
</html>