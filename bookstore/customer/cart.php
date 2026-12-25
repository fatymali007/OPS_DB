
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/auth.php';
require_once '../includes/db.php';

auth_role('customer', '../');

$customer_id = (int) $_SESSION['user_id'];

// Get all books in the customer's cart.
$stmt = $conn->prepare("
    SELECT
        Book.isbn,
        Book.title,
        Book.price,
        Cart_Item.quantity,
        (Book.price * Cart_Item.quantity) AS subtotal
    FROM Cart
    JOIN Cart_Item ON Cart.cart_id = Cart_Item.cart_id
    JOIN Book ON Cart_Item.isbn = Book.isbn
    WHERE Cart.customer_id = ?
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();

$cart_items = [];
$grand_total = 0;

while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
    $grand_total += $row['subtotal'];
}

$stmt->close();
?>

<?php
$rel_path = '../';
include '../includes/header.php';
?>

<h1>Shopping Cart</h1>

<?php if (count($cart_items) === 0) { ?>

    <p>Your shopping cart is empty.</p>
    <a href="../search.php">Continue Shopping</a>

<?php } else { ?>

    <table border="1" cellpadding="10">
        <tr>
            <th>ISBN</th>
            <th>Book Title</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
            <th>Action</th>
        </tr>

        <?php foreach ($cart_items as $item) { ?> <!-- Loop through each item in the cart and display its details in a table row -->
                                 <!--this foreach loop displays the rows already stored in our PHP array-->
            <tr>
                <td><?= htmlspecialchars($item['isbn']) ?></td>

                <td><?= htmlspecialchars($item['title']) ?></td>

                <td><?= number_format($item['price'], 2) ?></td>

                <td><?= (int) $item['quantity'] ?></td>

                <td><?= number_format($item['subtotal'], 2) ?></td>

                <td>
                    <form method="post" action="remove_from_cart.php">
                        <input
                            type="hidden"
                            name="isbn"
                            value="<?= htmlspecialchars($item['isbn']) ?>"
                        >
                        <button type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php } ?>

    </table>

    <h2>Grand Total: <?= number_format($grand_total, 2) ?></h2>

    <a href="../search.php">Continue Shopping</a>

    <a href="checkout.php">
        <button type="button">Proceed to Checkout</button>
    </a>

<?php } ?>
</body>
</html>
