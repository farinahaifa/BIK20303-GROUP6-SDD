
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

$statuses = [
    'Pending',
    'Preparing',
    'Ready',
    'Completed'
];

$current_status = $order['status'];

$current_index = array_search(
    $current_status,
    $statuses,
    true
);

if ($current_index === false) {
    $current_index = 0;
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Track Order | Sofia Seafood</title>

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

.card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(20,45,38,.07);
}

h1 {
    font-family: 'Playfair Display', serif;
    color: #102e2b;
}

.order-info {
    background: #f5f1e8;
    padding: 18px;
    border-radius: 10px;
    line-height: 1.9;
    margin: 22px 0;
}

.status-list {
    margin-top: 30px;
}

.status {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 17px 0;
    border-bottom: 1px solid #eee;
    color: #a0aaa3;
}

.circle {
    width: 34px;
    height: 34px;
    min-width: 34px;
    border-radius: 50%;
    background: #e8e8e8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.status.done {
    color: #183d38;
    font-weight: 700;
}

.status.done .circle {
    background: #183d38;
    color: white;
}

.status.current .circle {
    background: #c69b55;
    color: white;
}

.payment {
    margin-top: 25px;
    padding: 17px;
    background: #f5f1e8;
    border-radius: 10px;
    line-height: 1.8;
}

.notification {
    display: none;
    background: #e5f3e8;
    color: #183d38;
    padding: 15px;
    border-radius: 9px;
    margin: 20px 0;
    font-weight: 600;
}

.refresh {
    color: #7b8982;
    font-size: 12px;
    margin-top: 20px;
    text-align: center;
}

.back {
    text-align: center;
    margin-top: 25px;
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

    <div class="card">

        <h1>Track Your Order</h1>

        <p>Thank you for ordering with Sofia Seafood!</p>

        <div class="order-info">

            <strong>Order #<?php echo (int)$order['id']; ?></strong><br>

            Table Number:
            <?php echo e($order['table_no']); ?><br>

            Total:
            RM <?php echo number_format((float)$order['total_amount'], 2); ?>

        </div>

        <div
            id="notification"
            class="notification"
            role="status"
            aria-live="polite"
        ></div>

        <h3>Food Preparation Status</h3>

        <div class="status-list" id="status-list">

            <?php foreach ($statuses as $index => $status): ?>

                <?php
                $done = $index <= $current_index;
                $current = $index === $current_index;
                ?>

                <div class="status <?php echo $done ? 'done' : ''; ?> <?php echo $current ? 'current' : ''; ?>">

                    <div class="circle">
                        <?php echo $done ? '✓' : ($index + 1); ?>
                    </div>

                    <div>

                        <?php echo e($status); ?>

                        <?php if ($current): ?>
                            <div style="font-size:12px;font-weight:400;">
                                Current order status
                            </div>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <div style="text-align:center;margin:18px 0;">
            <a href="receipt.php?order_id=<?php echo (int)$order_id; ?>" style="display:inline-block;background:#102e2b;color:#fff;padding:12px 18px;border-radius:8px;text-decoration:none;font-weight:700;">View / Print Digital Receipt</a>
        </div>

        <div class="payment">

            <strong>Payment Details</strong><br>

            Payment Method:
            <span id="payment-method">
                <?php echo e($order['payment_method'] ?? 'Not selected'); ?>
            </span>
            <br>

            Payment Status:
            <strong id="payment-status">
                <?php echo e($order['payment_status'] ?? 'Unpaid'); ?>
            </strong>

        </div>

        <p class="refresh">
            Your order status is checked automatically every 3 seconds. Keep this page open to receive live updates.
        </p>

        <div class="back">
            <a href="index.php">← Back to Homepage</a>
        </div>

    </div>

</div>

<script>
const orderId = <?php echo (int)$order_id; ?>;

let previousStatus = <?php
    echo json_encode(
        $current_status,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    );
?>;

const statuses = [
    'Pending',
    'Preparing',
    'Ready',
    'Completed'
];

let previousPaymentStatus = document.getElementById('payment-status').textContent.trim();

function showNotification(message) {

    const box = document.getElementById('notification');

    box.textContent = message;
    box.style.display = 'block';
}

function updateStatus(status) {

    const container = document.getElementById('status-list');

    if (!statuses.includes(status)) {
        return;
    }

    const currentIndex = statuses.indexOf(status);

    container.innerHTML = statuses.map((item, index) => {

        const done = index <= currentIndex;
        const current = index === currentIndex;

        return `
            <div class="status ${done ? 'done' : ''} ${current ? 'current' : ''}">

                <div class="circle">
                    ${done ? '✓' : index + 1}
                </div>

                <div>
                    ${item}

                    ${current
                        ? '<div style="font-size:12px;font-weight:400;">Current order status</div>'
                        : ''
                    }
                </div>

            </div>
        `;

    }).join('');
}

async function checkOrderStatus() {

    try {

        const response = await fetch(
            'get_status.php?id=' + orderId,
            { cache: 'no-store' }
        );

        if (!response.ok) {
            return;
        }

        const data = await response.json();

        if (!statuses.includes(data.status)) {
            return;
        }

        if (data.status !== previousStatus) {
            const message = 'Your order status has changed to: ' + data.status;
            showNotification(message);
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Sofia Seafood - Order Update', { body: message });
            }
            previousStatus = data.status;
        }

        updateStatus(data.status);

        const newPaymentStatus = data.payment_status || 'Unpaid';
        if (newPaymentStatus !== previousPaymentStatus) {
            showNotification('Payment status updated: ' + newPaymentStatus);
            previousPaymentStatus = newPaymentStatus;
        }
        document.getElementById('payment-status').textContent = newPaymentStatus;
        document.getElementById('payment-method').textContent = data.payment_method || 'Not selected';

    } catch (error) {

        console.error('Unable to retrieve order status.');

    }
}

checkOrderStatus();

setInterval(checkOrderStatus, 3000);

// Browser notifications are optional and require the customer's permission.
if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission().catch(() => {});
}
</script>

</body>
</html>

