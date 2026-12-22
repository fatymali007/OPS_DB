<!--  da el access check : admin bs y2dr yst3ml el report_book_orders page -->
<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
?>

<?php
// Temporary connection - later replace with: require '../includes/db.php';
$conn = mysqli_connect("localhost", "root", "", "bookstore");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$row = null;
$searched = false;

// de el sql btroh tshof el book el 3ndo isbn b rakam mo3yn et3mlo reorder kam mara w tdwr 3leh be el given isbn gowa el publisher_order // lw isbn ghlt aw msg mwgod t2ol not found
if (isset($_GET['isbn'])) {
    $searched = true;

    $sql = "SELECT Book.isbn, Book.title, COUNT(Publisher_Order.order_id) AS times_ordered
            FROM Book
            LEFT JOIN Publisher_Order ON Publisher_Order.isbn = Book.isbn
            WHERE Book.isbn = ?
            GROUP BY Book.isbn, Book.title";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $_GET['isbn']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
}
?>

<h2>Times a Book Was Reordered</h2>

<form method="get">
    <input type="text" name="isbn" placeholder="Enter ISBN" required>
    <button type="submit">Show</button>
</form>

<?php if ($searched) { ?>
    <?php if ($row === null) { ?>
        <p>Book not found.</p>
    <?php } else { ?>
        <p>
            <strong><?= htmlspecialchars($row['title']) ?></strong>
            (ISBN <?= htmlspecialchars($row['isbn']) ?>)
            was reordered <strong><?= htmlspecialchars($row['times_ordered']) ?></strong> time(s).
        </p>
    <?php } ?>
<?php } ?>