
<?php
require_once 'db.php';

$order_id = (int)($_GET['order_id'] ?? 0);

if ($order_id <= 0) {
    die("Invalid order ID.");
}

$stmt = $pdo->prepare("
    SELECT * FROM orders WHERE id = ?
");

$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

$message = '';

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payment_method = $_POST['payment_method'] ?? '';

    $allowed_methods = [
        'Cash',
        'DuitNow QR',
        'Card'
    ];

    if ($order['payment_status'] === 'Paid') {

        $message = "This order has already been paid.";

    } elseif (!in_array($payment_method, $allowed_methods, true)) {

        $message = "Please select a valid payment method.";

    } else {

        // Prototype payment simulation only.
        // Cash is unpaid until collected.
        // Other methods are simulated as paid.

        $payment_status =
            ($payment_method === 'Cash') ? 'Unpaid' : 'Paid';

        $update = $pdo->prepare("
            UPDATE orders
            SET payment_method = ?,
                payment_status = ?
            WHERE id = ?
            AND payment_status != 'Paid'
        ");

        $update->execute([
            $payment_method,
            $payment_status,
            $order_id
        ]);

        header(
            "Location: receipt.php?order_id=" . $order_id
        );
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment | Sofia Seafood</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background: #faf7f0;
    color: #263b36;
}

header {
    background: #102e2b;
    color: #e6c58d;
    padding: 22px 7%;
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

.container {
    max-width: 650px;
    margin: 50px auto;
    padding: 0 20px;
}

h1 {
    font-family: 'Playfair Display', serif;
    color: #102e2b;
    font-size: 36px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(20,45,38,.07);
}

.order-info {
    background: #f5f1e8;
    padding: 18px;
    border-radius: 10px;
    margin-bottom: 25px;
    line-height: 1.9;
}

.method {
    display: block;
    border: 1px solid #ddd9d0;
    border-radius: 10px;
    padding: 17px;
    margin: 12px 0;
    cursor: pointer;
}

.method:hover {
    border-color: #c69b55;
    background: #fdfbf6;
}

.method input {
    margin-right: 10px;
    accent-color: #102e2b;
}

button {
    width: 100%;
    padding: 15px;
    border: 0;
    border-radius: 8px;
    background: #102e2b;
    color: white;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 20px;
}

button:hover {
    background: #c69b55;
}

.notice {
    background: #fff2e8;
    padding: 13px;
    border-radius: 8px;
    font-size: 13px;
    color: #80502e;
    margin-top: 18px;
    line-height: 1.6;
}

.error {
    color: #a33d2d;
    background: #fff0ef;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.success {
    color: #28613b;
    background: #e6f2e7;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.back {
    text-align: center;
    margin-top: 20px;
}

.back a {
    color: #9a7541;
    text-decoration: none;
}
</style>
</head>

<body>

<header>Sofia Seafood</header>

<div class="container">

    <h1>Payment</h1>

    <p>Choose your preferred payment method to complete your order.</p>

    <div class="card">

        <div class="order-info">

            <strong>Order #<?php echo e($order['id']); ?></strong><br>

            Table Number:
            <?php echo e($order['table_no']); ?><br>

            Total Amount:
            <strong>
                RM <?php echo number_format((float)$order['total_amount'], 2); ?>
            </strong><br>

            Order Status:
            <?php echo e($order['status']); ?><br>

            Payment Status:
            <strong><?php echo e($order['payment_status']); ?></strong>

        </div>

        <?php if ($message): ?>
            <div class="error">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($order['payment_status'] === 'Paid'): ?>

            <div class="success">
                This order has already been paid.
            </div>

            <p class="back">
                <a href="receipt.php?order_id=<?php echo (int)$order_id; ?>">
                    View Digital Receipt
                </a>
            </p>

        <?php else: ?>

            <form method="POST">

                <h3>Select Payment Method</h3>

                <label class="method">
                    <input
                        type="radio"
                        name="payment_method"
                        value="Cash"
                        required
                    >
                    💵 Cash at Counter
                </label>

                <label class="method">
                    <input
                        type="radio"
                        name="payment_method"
                        value="DuitNow QR"
                        required
                    >
                    📱 DuitNow QR
                </label>

                <label class="method">
                    <input
                        type="radio"
                        name="payment_method"
                        value="Card"
                        required
                    >
                    💳 Debit / Credit Card
                </label>

                <button type="submit">
                    Confirm Payment
                </button>

            </form>

        <?php endif; ?>

        <div class="notice">
            This is a prototype payment simulation.
            No actual bank, card or DuitNow transaction is processed.
        </div>

    </div>

</div>

</body>
</html>
