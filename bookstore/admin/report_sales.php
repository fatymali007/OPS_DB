<!--  da el access check : admin bs y2dr yst3ml el report_sales page -->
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
$error = "";
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';

//bn3ml validate nt2kd en input msh fady , w b3dha net2kd en el end date akbr mn el start date
//b3dha el sql de troh tgeb el total books and their total price fe el duration de

if ($start_date != '' && $end_date != '') {
    if ($end_date < $start_date) {
        $error = "The end date must not be before the start date.";
    } else {
        $sql = "SELECT COALESCE(SUM(Sale_Item.quantity), 0) AS total_books_sold,
                       COALESCE(SUM(Sale_Item.quantity * Sale_Item.unit_price), 0) AS total_price
                FROM Sale
                JOIN Sale_Item ON Sale_Item.sale_id = Sale.sale_id
                WHERE Sale.sale_date >= ?
                  AND Sale.sale_date < DATE_ADD(?, INTERVAL 1 DAY)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
    }
}
?>

<h2>Total Sales in a Period</h2>

<!-- de el boxes el hktb feha start date w end data-->
<form method="get">
    Start date: <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required>
    End date: <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required>
    <button type="submit">Show</button>
</form>

<?php if ($error != "") { ?>
    <p><?= htmlspecialchars($error) ?></p>
<?php } elseif ($row !== null) { ?>
    <table border="1" cellpadding="6">
        <tr>
            <th>Total Books Sold</th>
            <th>Total Price</th>
        </tr>
        <tr>
            <td><?= htmlspecialchars($row['total_books_sold']) ?></td>
            <td><?= htmlspecialchars(number_format($row['total_price'], 2)) ?></td>
        </tr>
    </table>
<?php } ?>