<html>
<head>
    <title>Bookstore</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<nav>
    <?php if (isset($_SESSION['username'])): ?>
        <a href="logout.php">Log out</a>
    <?php else: ?>
        <a href="login.php">Log in</a>
        <a href="signup.php">Sign up</a>
    <?php endif; ?>
</nav>