<?php

// de el report page el b3d ma el admin y3ml login w ydos 3la el Reports button mn el tab , de bt3ml redirect le el 5 reports el tba3 el admin

$rel_path = '../';
require '../includes/auth.php';
auth_role('admin', $rel_path);
include '../includes/header.php';
?>

<style>
.report-button {
    display: block;
    width: 300px;
    margin: 12px auto;
    padding: 14px;
    background: #2c3e50;
    color: white;
    text-align: center;
    text-decoration: none;
    border-radius: 6px;
}
.report-button:hover {
    background: #46627f;
}
</style>

<h1>Reports</h1>
<a class="report-button" href="report_sales.php">Total sales between two dates</a>
<a class="report-button" href="report_top_customers.php">Top 5 customers</a>
<a class="report-button" href="report_top_books.php">Top 3 books in a category</a>
<a class="report-button" href="report_book_orders.php">Times a book was reordered</a>
<a class="report-button" href="pending_orders.php">Pending orders</a>