<!--  da el access check : admin bs y2dr yst3ml el report_top_customers page -->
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

// el sql de hena msh mestnya input , de bt3ml run automatic w tegeb el top 5 customer(aktr nas df3t) f akher 3 months mn enhrda
$sql = "SELECT customer.customer_id, customer.first_name, customer.last_name,
               SUM(Sale_Item.quantity * Sale_Item.unit_price) AS total_purchases
        FROM customer
        JOIN Sale ON Sale.customer_id = customer.customer_id
        JOIN Sale_Item ON Sale_Item.sale_id = Sale.sale_id
        WHERE Sale.sale_date >= CURDATE() - INTERVAL 3 MONTH
        GROUP BY customer.customer_id, customer.first_name, customer.last_name
        ORDER BY total_purchases DESC
        LIMIT 5";
$result = mysqli_query($conn, $sql);
?>

<h2>Top 5 Customers (Last 3 Months)</h2>

<?php if (mysqli_num_rows($result) == 0) { ?>
    <p>No sales in the last 3 months.</p>
<?php } else { ?>
    <table border="1" cellpadding="6">
        <tr>
            <th>Rank</th>
            <th>Customer ID</th>
            <th>Name</th>
            <th>Total Purchases</th>
        </tr>
        <?php $rank = 1; ?>
        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?= $rank++ ?></td>
                <td><?= htmlspecialchars($row['customer_id']) ?></td>
                <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= htmlspecialchars(number_format($row['total_purchases'], 2)) ?></td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>