<?php
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
<html>
<head>
    <title>Bookstore</title>
    <link rel="stylesheet" href="<?= $rel_path ?>style.css">
</head>
<body>
<nav>
    <a href="<?= $rel_path ?>index.php">Home</a>
    <a href="<?= $rel_path ?>search.php">Search</a>

    <?php if(isset($_SESSION['role'])&&$_SESSION['role']=='customer') { ?>
        <a href="<?= $rel_path?>customer/cart.php">Cart</a>
        <a href="<?= $rel_path?>past_orders.php">Past orders</a>
        <a href="<?= $rel_path?>profile.php">Edit profile</a>
    <?php } ?>

    <?php if(isset($_SESSION['role'])&&$_SESSION['role']=='admin'){?>
        <a href="<?= $rel_path ?>admin/add_book.php">Add book</a>
        <a href="<?= $rel_path ?>admin/edit_book.php">Edit book</a>
        <a href="<?= $rel_path ?>admin/reports.php">Reports</a>
        <a href="<?= $rel_path ?>admin/pending_orders.php">Pending orders</a>
    <?php } ?>

    <?php if(isset($_SESSION['role'])){?>
        <a href="<?= $rel_path ?>logout.php">Log out</a>
    <?php }
        else{ ?>
        <a href="<?= $rel_path ?>login.php">Log in</a>
        <a href="<?= $rel_path ?>signup.php">Sign up</a>
    <?php } ?>
</nav>