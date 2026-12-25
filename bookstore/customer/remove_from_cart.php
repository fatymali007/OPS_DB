
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

auth_role('customer', '../');

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// Get and validate the ISBN.
$isbn = trim($_POST['isbn'] ?? '');

if ($isbn === '' || strlen($isbn) !== 13) {
    header('Location: cart.php');
    exit;
}

// Identify the logged-in customer.
$customer_id = (int) $_SESSION['user_id'];

// Delete this book only from this customer's cart.
$stmt = $conn->prepare("
    DELETE FROM Cart_Item
    WHERE isbn = ?
    AND cart_id = (
        SELECT cart_id
        FROM Cart
        WHERE customer_id = ?
    )
");

$stmt->bind_param("si", $isbn, $customer_id);
$stmt->execute();
$stmt->close();

// Return to the shopping cart.
header('Location: cart.php');
exit;
?>
