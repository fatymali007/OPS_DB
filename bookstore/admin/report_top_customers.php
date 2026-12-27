<?php
// da el access check : admin bs y2dr yst3ml el report_top_customers page 
$rel_path = '../';
require '../includes/auth.php';
auth_role('admin', $rel_path);
require '../includes/db.php';
include '../includes/header.php';

// el sql de hena msh mestnya input , de bt3ml run automatic w tegeb el top 5 customer(aktr nas df3t) f akher 3 months mn enhrda

//customer hya el nas el df3t, sale de el feha el date, sale_item feha el quantity w el price , lazm n3mlhom join
//WHERE htgeb el date el mn awl enhrda (CURDATE()) lhd ablo b 3 months
//GROUP BY hya 3shan ngeb kol customer f row lwahdo
//ORDER BY hya 3shan ngeb el aktr hd df3 f awl row
//LIMIT 5 hya 3shan ngeb aktr 5 df3o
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

<!-- lw mfesh ay rows tl3t yb2a mgalesh sales f akher 3 months, else ha3ml el table w hot fe el gatly mn el sql, , w hahot fe rank counter byzed b 1 m3 kol row  -->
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