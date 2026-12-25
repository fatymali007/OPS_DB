
<?php
//  da el access check : user aw admin y2dro yst3mlo el search page 3ady   
$rel_path = '';
require 'includes/auth.php';
logged_in($rel_path);
require 'includes/db.php';
include 'includes/header.php';

$result = null;


// hena da el filter el 3la hasab el h3ml search b eih mn khamsa (ISBN,title,category,publisher,author) -> connected 3la el sql
if (isset($_GET['value'])) {
    $type  = $_GET['type'];
    $value = $_GET['value'];

    $where  = "";
    $having = "";

    if ($type == "isbn") {
        $where = "WHERE Book.isbn = ?";
    } elseif ($type == "title") {
        $where = "WHERE Book.title LIKE ?";
        $value = "%" . $value . "%";
    } elseif ($type == "category") {
        $where = "WHERE Book.category = ?";
    } elseif ($type == "publisher") {
        $where = "WHERE Publisher.name LIKE ?";
        $value = "%" . $value . "%";
    } elseif ($type == "author") {
        $having = "HAVING authors LIKE ?";
        $value = "%" . $value . "%";
    }

    //hena el sql bt3na

    $sql = "SELECT Book.isbn, Book.title,
                   GROUP_CONCAT(Author.name SEPARATOR ', ') AS authors,
                   Publisher.name AS publisher,
                   Book.publication_year, Book.price, Book.category, Book.quantity,
                   CASE WHEN Book.quantity > 0 THEN 'In stock' ELSE 'Out of stock' END AS availability
            FROM Book
            JOIN Publisher ON Publisher.publisher_id = Book.publisher_id
            LEFT JOIN Book_Author ON Book_Author.isbn = Book.isbn
            LEFT JOIN Author ON Author.author_id = Book_Author.author_id
            $where
            GROUP BY Book.isbn, Publisher.name
            $having";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $value);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}
?>


<!-- da el hy3mlk el drop down menu el 3la asasha btkhtar enta ht3ml search b eih mn el 5   -->
<h2>Search for Books</h2>

<form method="get">
    <select name="type">
        <option value="isbn">ISBN</option>
        <option value="title">Title</option>
        <option value="category">Category</option>
        <option value="author">Author</option>
        <option value="publisher">Publisher</option>
    </select>
    <input type="text" name="value" required>
    <button type="submit">Search</button>
</form>


<!--  mn awl hena da el hytba3 el result gowa table b3d m3ml el search , w lw ml2ash haga hytb3 no books found   -->
<?php if ($result !== null) { ?>
    <?php if (mysqli_num_rows($result) == 0) { ?>
        <p>No books found.</p>
    <?php } else { ?>
        <table border="1" cellpadding="6">
            <tr>
                <th>ISBN</th>
                <th>Title</th>
                <th>Authors</th>
                <th>Publisher</th>
                <th>Year</th>
                <th>Price</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Availability</th>

                <?php if ($_SESSION['role'] === 'customer') { ?>
                    <th>Action</th>  <!--Both Admin and Customer can search, but only customers should be able to add books to their carts-->
                <?php } ?>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?= htmlspecialchars($row['isbn']) ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars($row['authors'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['publisher']) ?></td>
                    <td><?= htmlspecialchars($row['publication_year']) ?></td>
                    <td><?= htmlspecialchars($row['price']) ?></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td><?= htmlspecialchars($row['quantity']) ?></td>
                    <td><?= htmlspecialchars($row['availability']) ?></td>

                    <?php if ($_SESSION['role'] === 'customer') { ?>
                        <td>
                            <form method="post" action="customer/add_to_cart.php">
                                <input type="hidden" name="isbn"
                                       value="<?= htmlspecialchars($row['isbn']) ?>">

                                <input type="number" name="quantity"
                                       value="1" min="1" required>

                                <button type="submit">Add to Cart</button>
                            </form>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php } ?>