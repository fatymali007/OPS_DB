<?php
session_start();
include 'includes/header.php';
?>
<h1>WELCOME!</h1>
<p style="text-align:center">
<?php
if (isset($_SESSION['username'])) {
    echo "Hello, ".htmlspecialchars($_SESSION['username'])."!";
} else {
    echo "Please log in or sign up to start shopping.";
}
?>
</p>

</body>
</html>
