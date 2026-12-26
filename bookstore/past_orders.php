<?php
include 'includes/auth.php';
include 'includes/db.php';
auth_role('customer');
$id = (int) $_SESSION['user_id'];

$query=mysqli_query($conn,"SELECT * FROM Sale WHERE customer_id=$id ORDER BY sale_date DESC");
if (!$query) {
    die(mysqli_error($conn));}

include 'includes/header.php'; ?>

<h1>Past Orders</h1>
<?php
if (mysqli_num_rows($query) == 0) {
    echo "<p align='center'>You have no orders yet.</p>";
}

while ($order=mysqli_fetch_assoc($query)) {
    $sale_id=$order['sale_id'];
    $items=mysqli_query($conn,"SELECT Sale_Item.isbn, title, Sale_Item.quantity, unit_price FROM Sale_Item JOIN Book ON Sale_Item.isbn = Book.isbn WHERE sale_id=$sale_id");
    if (!$items) {
        die(mysqli_error($conn));
    }
    $total = 0;
?>
    <h3 align="center">Order #<?= $sale_id ?>-<?= $order['sale_date'] ?></h3>
    <table border="1" cellspacing="0" cellpadding="5" align="center">
        <tr><th>ISBN</th><th>Book name</th><th>Quantity</th><th>Price</th></tr>
<?php
    while ($item = mysqli_fetch_assoc($items)) {
        $total+= $item['unit_price']*$item['quantity'];
        $book_title=htmlspecialchars($item['title']);
        echo"<tr><td>{$item['isbn']}</td><td>$book_title</td><td>{$item['quantity']}</td><td>{$item['unit_price']}</td></tr>";
    }
?>
        <tr><td colspan="3">Total</td><td><?= number_format($total, 2) ?></td></tr>
    </table>
<?php
}
?>
</body>
</html>