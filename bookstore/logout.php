<?php
session_start();
include 'includes/db.php';

if (isset($_SESSION['role'], $_SESSION['user_id']) && $_SESSION['role'] === 'customer') {
    $id = (int) $_SESSION['user_id'];

    $query = mysqli_query($conn,
        "DELETE FROM Cart_Item WHERE cart_id IN (SELECT cart_id FROM Cart WHERE customer_id = $id)");

    if (!$query) {
        die(mysqli_error($conn));}

}

session_unset();
session_destroy();
header("Location: index.php");
exit;
?>