
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

auth_role('customer', '../');

$customer_id = (int) $_SESSION['user_id'];

$error = '';
$success = $_SESSION['checkout_success'] ?? '';
unset($_SESSION['checkout_success']);

// Retrieve the books in the customer's cart for display.
$stmt = $conn->prepare("
    SELECT
        Book.isbn,
        Book.title,
        Book.price,
        Book.quantity AS stock,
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

// Process the order when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $card_number = trim($_POST['card_number'] ?? '');
    $expiry_date = trim($_POST['expiry_date'] ?? '');

    // Validate card number.
    // Accept exactly 16 digits, with or without 3 hyphens.
    $is_valid_card =
        preg_match('/\A[0-9]{16}\z/', $card_number) === 1 ||
        preg_match('/\A[0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{4}\z/', $card_number) === 1;

    if (!$is_valid_card) {
        $error = 'Invalid card number. Enter exactly 16 digits, with or without hyphens.';
    }

    // Validate expiry date.
    elseif (!preg_match('/\A[0-9]{4}-(0[1-9]|1[0-2])\z/', $expiry_date)) {
        $error = 'Invalid expiry date.';
    }

    else {
        $expiry_timestamp = strtotime($expiry_date . '-01');
        $current_month = strtotime(date('Y-m-01'));

        if ($expiry_timestamp < $current_month) {
            $error = 'Your card has expired.';
        }
    }

    // Continue only if payment details are valid.
    if ($error === '') {

        $transaction_started = false;

        try {

            // Start the transaction.
            $conn->begin_transaction();
            $transaction_started = true;

            // Lock the customer's cart.
            $stmt = $conn->prepare("
                SELECT cart_id
                FROM Cart
                WHERE customer_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $customer_id);
            $stmt->execute();

            $cart_result = $stmt->get_result();
            $cart = $cart_result->fetch_assoc();

            $stmt->close();

            if (!$cart) {
                throw new Exception('Your cart was not found.');
            }

            $cart_id = (int) $cart['cart_id'];

            // Retrieve and lock the latest cart items and book stock.
            $stmt = $conn->prepare("
                SELECT
                    Book.isbn,
                    Book.title,
                    Book.price,
                    Book.quantity AS stock,
                    Cart_Item.quantity
                FROM Cart_Item
                JOIN Book ON Cart_Item.isbn = Book.isbn
                WHERE Cart_Item.cart_id = ?
                ORDER BY Book.isbn
                FOR UPDATE
            ");

            $stmt->bind_param("i", $cart_id);
            $stmt->execute();

            $locked_result = $stmt->get_result();

            $locked_items = [];

            while ($row = $locked_result->fetch_assoc()) {
                $locked_items[] = $row;
            }

            $stmt->close();

            if (count($locked_items) === 0) {
                throw new Exception('Your cart is empty.');
            }

            // Check the latest available stock.
            foreach ($locked_items as $item) {

                if ($item['quantity'] > $item['stock']) {
                    throw new Exception(
                        'Insufficient stock for: ' . $item['title']
                    );
                }
            }

            // Create the sale record.
            $stmt = $conn->prepare("
                INSERT INTO Sale (customer_id)
                VALUES (?)
            ");

            $stmt->bind_param("i", $customer_id);
            $stmt->execute();

            $sale_id = $conn->insert_id;

            $stmt->close();

            // Save each purchased book and deduct its stock.
            foreach ($locked_items as $item) {

                // Insert the book into Sale_Item.
                $stmt = $conn->prepare("
                    INSERT INTO Sale_Item
                    (sale_id, isbn, quantity, unit_price)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "isid",
                    $sale_id,
                    $item['isbn'],
                    $item['quantity'],
                    $item['price']
                );

                $stmt->execute();
                $stmt->close();

                // Deduct the purchased quantity from Book.
                $stmt = $conn->prepare("
                    UPDATE Book
                    SET quantity = quantity - ?
                    WHERE isbn = ?
                    AND quantity >= ?
                ");

                $stmt->bind_param(
                    "isi",
                    $item['quantity'],
                    $item['isbn'],
                    $item['quantity']
                );

                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception(
                        'Could not update stock for: ' . $item['title']
                    );
                }

                $stmt->close();
            }

            // Clear the customer's cart after successful processing.
            $stmt = $conn->prepare("
                DELETE FROM Cart_Item
                WHERE cart_id = ?
            ");

            $stmt->bind_param("i", $cart_id);
            $stmt->execute();
            $stmt->close();

            // Save all changes permanently.
            $conn->commit();
            $transaction_started = false;

            // Redirect to prevent submitting the same order again.
            $_SESSION['checkout_success'] =
                'Your order was placed successfully! Order ID: ' . $sale_id;

            header('Location: checkout.php');
            exit;

        } catch (Throwable $e) {

            // Undo all changes if something fails.
            if ($transaction_started) {
                $conn->rollback();
            }

            $error = $e->getMessage();
        }
    }
}

$rel_path = '../';
include '../includes/header.php';
?>

<h1>Checkout</h1>

<?php if ($success !== '') { ?>

    <p style="color: green;">
        <?= htmlspecialchars($success) ?>
    </p>

<?php } ?>

<?php if (count($cart_items) === 0) { ?>

    <p>Your shopping cart is empty.</p>
    <a href="../search.php">Continue Shopping</a>

<?php } else { ?>

    <h2>Order Summary</h2>

    <table border="1" cellpadding="10">
        <tr>
            <th>Book Title</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($cart_items as $item) { ?>
            <tr>
                <td><?= htmlspecialchars($item['title']) ?></td>
                <td><?= number_format($item['price'], 2) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= number_format($item['subtotal'], 2) ?></td>
            </tr>
        <?php } ?>

    </table>

    <h2>Grand Total: <?= number_format($grand_total, 2) ?></h2>

    <hr>

    <h2>Payment Details</h2>

    <?php if ($error !== '') { ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php } ?>

    <form method="post" action="checkout.php">

        <label>Card Number:</label>
        <input
            type="text"
            name="card_number"
            placeholder="1234-5678-9012-3456"
            maxlength="19"
            required
        >

        <br><br>

        <label>Expiry Date:</label>
        <input
            type="month"
            name="expiry_date"
            required
        >

        <br><br>

        <button type="submit">Place Order</button>

    </form>

    <br>

    <a href="cart.php">Back to Cart</a>

<?php } ?>

</body>
</html>
