<!--  da el access check : admin bs y2dr yst3ml el pending_orders page -->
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

// Confirm button: runs when the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'])) {
    $stmt = mysqli_prepare($conn, "UPDATE Publisher_Order SET status = 'Confirmed' WHERE order_id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "i", $_POST['order_id']);
    mysqli_stmt_execute($stmt);
}

// de el sql query el mhtagnha 3shan tgblna el pending publisher orders , w b3den hn3mlhom confirm f ytwhlo ela Confirmed

$sql = "SELECT publisher_order.order_id, publisher_order.isbn, book.title, publisher_order.quantity, publisher_order.order_date
        FROM publisher_order
        JOIN book on publisher_order.isbn = book.isbn
        WHERE publisher_order.status = 'Pending'
        ORDER BY publisher_order.order_date";
$result = mysqli_query($conn, $sql);
?>


<!-- hn3ml table w nhot el output bta3 el query da feha , w gamb kol pending order hykon fe confirmation button , lw dost 3leha s3etha hkon khalet el status confirmed , tekhtfy b3d el query de-->

<h2>Pending Publisher Orders</h2>

<?php if (mysqli_num_rows($result) == 0) { ?>
    <p>No pending orders.</p>
<?php } else { ?>
    <table border="1" cellpadding="6">
        <tr>
            <th>Order ID</th>
            <th>ISBN</th>
            <th>Title</th>
            <th>Quantity</th>
            <th>Order Date</th>
            <th>Action</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?= htmlspecialchars($row['order_id']) ?></td>
                <td><?= htmlspecialchars($row['isbn']) ?></td>
                <td><?= htmlspecialchars($row['title']) ?></td>
                <td><?= htmlspecialchars($row['quantity']) ?></td>
                <td><?= htmlspecialchars($row['order_date']) ?></td>
                <td>
                    <form method="post">
                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($row['order_id']) ?>">
                        <button type="submit">Confirm</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>