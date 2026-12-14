<?php
require_once 'db.php';

// Allow both Admin and Kitchen Staff
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = strtolower($_SESSION['role'] ?? '');

if (!in_array($role, ['admin', 'kitchen'], true)) {
    header("Location: login.php");
    exit;
}

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    $allowed_status = [
        'Pending',
        'Preparing',
        'Ready',
        'Completed'
    ];

    if ($order_id > 0 && in_array($new_status, $allowed_status, true)) {

        $stmt = $pdo->prepare("
            UPDATE orders
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([$new_status, $order_id]);
    }

    header("Location: kitchen.php");
    exit;
}

// Retrieve orders and their items
$stmt = $pdo->query("
    SELECT
        o.id,
        o.table_no,
        o.total_amount,
        o.status,
        o.payment_status,
        o.created_at,
        oi.quantity,
        oi.price,
        m.name AS menu_name
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN menu m ON oi.menu_id = m.id
    WHERE o.status IN ('Pending', 'Preparing', 'Ready')
    ORDER BY o.created_at ASC, o.id ASC
");

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group items by order
$orders = [];

foreach ($results as $row) {

    $id = $row['id'];

    if (!isset($orders[$id])) {

        $orders[$id] = [
            'id' => $row['id'],
            'table_no' => $row['table_no'],
            'total_amount' => $row['total_amount'],
            'status' => $row['status'],
            'payment_status' => $row['payment_status'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }

    if ($row['menu_name'] !== null) {

        $orders[$id]['items'][] = [
            'name' => $row['menu_name'],
            'quantity' => $row['quantity'],
            'price' => $row['price']
        ];
    }
}

// Count orders by status
$pendingCount = 0;
$preparingCount = 0;
$readyCount = 0;

foreach ($orders as $order) {

    if ($order['status'] === 'Pending') {
        $pendingCount++;
    }

    if ($order['status'] === 'Preparing') {
        $preparingCount++;
    }

    if ($order['status'] === 'Ready') {
        $readyCount++;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kitchen Display | Sofia Seafood</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>

:root {
    --dark: #102e2b;
    --dark2: #183d38;
    --cream: #faf7f0;
    --gold: #c69b55;
    --white: #ffffff;
    --text: #263b36;
    --muted: #89948d;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
}

/* HEADER */

.header {
    background: var(--dark);
    color: white;
    padding: 22px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.brand {
    font-family: 'Playfair Display', serif;
    color: #e6c58d;
    font-size: 24px;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.header-right span {
    font-size: 12px;
    color: #eee9dd;
}

.header a {
    color: #e6c58d;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

.header a:hover {
    color: white;
}

/* MAIN */

.container {
    max-width: 1450px;
    margin: auto;
    padding: 35px 4%;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.page-heading h1 {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    color: var(--dark);
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 6px;
}

/* SUMMARY */

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    border: 1px solid #eee9df;
    box-shadow: 0 4px 15px rgba(0,0,0,.03);
}

.summary-card p {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 10px;
}

.summary-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    color: var(--dark);
}

/* KANBAN */

.kanban {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    align-items: start;
}

.column {
    background: #f0ede5;
    border-radius: 13px;
    padding: 17px;
    min-height: 300px;
}

.column-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.column-heading h2 {
    font-size: 15px;
    color: var(--dark);
}

.count {
    background: var(--dark);
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
}

/* ORDER CARD */

.order-card {
    background: white;
    border-radius: 11px;
    padding: 18px;
    margin-bottom: 15px;
    border: 1px solid #eee9df;
    box-shadow: 0 3px 12px rgba(0,0,0,.03);
}

.order-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.order-number {
    font-size: 15px;
    font-weight: 700;
    color: var(--dark);
}

.table-number {
    background: #f2eadc;
    color: #916e37;
    padding: 6px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.order-time {
    font-size: 11px;
    color: var(--muted);
    margin-bottom: 14px;
}

.items-title {
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 9px;
    color: var(--dark);
}

.item {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    padding: 7px 0;
    border-bottom: 1px solid #f0ede5;
}

.item:last-child {
    border-bottom: none;
}

.item-quantity {
    color: var(--gold);
    font-weight: 700;
}

.order-total {
    display: flex;
    justify-content: space-between;
    padding-top: 13px;
    margin-top: 10px;
    border-top: 1px solid #eee9df;
    font-size: 12px;
    font-weight: 700;
}

.payment {
    font-size: 10px;
    color: var(--muted);
    margin-top: 7px;
}

/* BUTTONS */

.update-form {
    margin-top: 15px;
}

.update-form select {
    width: 100%;
    padding: 10px;
    border: 1px solid #e5e0d6;
    border-radius: 7px;
    margin-bottom: 9px;
    font-family: inherit;
    font-size: 12px;
    background: white;
}

.update-form button {
    width: 100%;
    background: var(--dark);
    color: white;
    border: none;
    padding: 11px;
    border-radius: 7px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 700;
    font-size: 12px;
}

.update-form button:hover {
    background: var(--gold);
}

.empty {
    text-align: center;
    color: var(--muted);
    font-size: 12px;
    padding: 30px 10px;
}

/* FOOTER */

footer {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    padding: 25px;
}

/* RESPONSIVE */

@media (max-width: 900px) {

    .kanban {
        grid-template-columns: 1fr;
    }

    .summary {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<header class="header">

    <div class="brand">
        SOFIA SEAFOOD
    </div>

    <div class="header-right">

        <span>
            Welcome, <?php echo e($_SESSION['username'] ?? 'Staff'); ?>
            (<?php echo e(ucfirst($role)); ?>)
        </span>

        <a href="staff.php">STAFF ORDER &amp; PAYMENT</a>

        <?php if ($role === 'admin'): ?>
            <a href="admin.php">ADMIN DASHBOARD</a>
        <?php endif; ?>

        <a href="logout.php">
            LOGOUT
        </a>

    </div>

</header>

<main class="container">

    <div class="page-heading">

        <div>
            <h1>Kitchen Display</h1>
            <p>Manage and monitor restaurant orders.</p>
        </div>

        <p>Last updated: <?php echo date('d M Y, h:i A'); ?></p>

    </div>

    <!-- SUMMARY -->

    <section class="summary">

        <div class="summary-card">
            <p>Pending Orders</p>
            <h2><?php echo $pendingCount; ?></h2>
        </div>

        <div class="summary-card">
            <p>Preparing Orders</p>
            <h2><?php echo $preparingCount; ?></h2>
        </div>

        <div class="summary-card">
            <p>Ready Orders</p>
            <h2><?php echo $readyCount; ?></h2>
        </div>

    </section>

    <!-- KANBAN BOARD -->

    <section class="kanban">

        <!-- PENDING -->

        <div class="column">

            <div class="column-heading">
                <h2>Pending</h2>
                <span class="count"><?php echo $pendingCount; ?></span>
            </div>

            <?php
            $found = false;

            foreach ($orders as $order):

                if ($order['status'] !== 'Pending') {
                    continue;
                }

                $found = true;
            ?>

                <div class="order-card">

                    <div class="order-top">

                        <div class="order-number">
                            Order #<?php echo (int)$order['id']; ?>
                        </div>

                        <div class="table-number">
                            Table <?php echo e($order['table_no']); ?>
                        </div>

                    </div>

                    <div class="order-time">
                        <?php echo e($order['created_at']); ?>
                    </div>

                    <div class="items-title">ORDER ITEMS</div>

                    <?php foreach ($order['items'] as $item): ?>

                        <div class="item">

                            <span><?php echo e($item['name']); ?></span>

                            <span class="item-quantity">
                                x <?php echo (int)$item['quantity']; ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                    <div class="order-total">
                        <span>Total</span>
                        <span>RM <?php echo number_format((float)$order['total_amount'], 2); ?></span>
                    </div>

                    <div class="payment">
                        Payment: <?php echo e($order['payment_status']); ?>
                    </div>

                    <form method="POST" class="update-form">

                        <input type="hidden" name="order_id"
                               value="<?php echo (int)$order['id']; ?>">

                        <select name="status" required>
                            <option value="Preparing">Start Preparing</option>
                            <option value="Ready">Mark as Ready</option>
                            <option value="Completed">Complete Order</option>
                        </select>

                        <button type="submit" name="update_status">
                            UPDATE ORDER
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

            <?php if (!$found): ?>
                <div class="empty">No pending orders.</div>
            <?php endif; ?>

        </div>

        <!-- PREPARING -->

        <div class="column">

            <div class="column-heading">
                <h2>Preparing</h2>
                <span class="count"><?php echo $preparingCount; ?></span>
            </div>

            <?php
            $found = false;

            foreach ($orders as $order):

                if ($order['status'] !== 'Preparing') {
                    continue;
                }

                $found = true;
            ?>

                <div class="order-card">

                    <div class="order-top">

                        <div class="order-number">
                            Order #<?php echo (int)$order['id']; ?>
                        </div>

                        <div class="table-number">
                            Table <?php echo e($order['table_no']); ?>
                        </div>

                    </div>

                    <div class="order-time">
                        <?php echo e($order['created_at']); ?>
                    </div>

                    <div class="items-title">ORDER ITEMS</div>

                    <?php foreach ($order['items'] as $item): ?>

                        <div class="item">

                            <span><?php echo e($item['name']); ?></span>

                            <span class="item-quantity">
                                x <?php echo (int)$item['quantity']; ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                    <div class="order-total">
                        <span>Total</span>
                        <span>RM <?php echo number_format((float)$order['total_amount'], 2); ?></span>
                    </div>

                    <div class="payment">
                        Payment: <?php echo e($order['payment_status']); ?>
                    </div>

                    <form method="POST" class="update-form">

                        <input type="hidden" name="order_id"
                               value="<?php echo (int)$order['id']; ?>">

                        <select name="status" required>
                            <option value="Ready">Mark as Ready</option>
                            <option value="Completed">Complete Order</option>
                        </select>

                        <button type="submit" name="update_status">
                            UPDATE ORDER
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

            <?php if (!$found): ?>
                <div class="empty">No orders being prepared.</div>
            <?php endif; ?>

        </div>

        <!-- READY -->

        <div class="column">

            <div class="column-heading">
                <h2>Ready</h2>
                <span class="count"><?php echo $readyCount; ?></span>
            </div>

            <?php
            $found = false;

            foreach ($orders as $order):

                if ($order['status'] !== 'Ready') {
                    continue;
                }

                $found = true;
            ?>

                <div class="order-card">

                    <div class="order-top">

                        <div class="order-number">
                            Order #<?php echo (int)$order['id']; ?>
                        </div>

                        <div class="table-number">
                            Table <?php echo e($order['table_no']); ?>
                        </div>

                    </div>

                    <div class="order-time">
                        <?php echo e($order['created_at']); ?>
                    </div>

                    <div class="items-title">ORDER ITEMS</div>

                    <?php foreach ($order['items'] as $item): ?>

                        <div class="item">

                            <span><?php echo e($item['name']); ?></span>

                            <span class="item-quantity">
                                x <?php echo (int)$item['quantity']; ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                    <div class="order-total">
                        <span>Total</span>
                        <span>RM <?php echo number_format((float)$order['total_amount'], 2); ?></span>
                    </div>

                    <div class="payment">
                        Payment: <?php echo e($order['payment_status']); ?>
                    </div>

                    <form method="POST" class="update-form">

                        <input type="hidden" name="order_id"
                               value="<?php echo (int)$order['id']; ?>">

                        <input type="hidden" name="status" value="Completed">

                        <button type="submit" name="update_status">
                            COMPLETE ORDER
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

            <?php if (!$found): ?>
                <div class="empty">No ready orders.</div>
            <?php endif; ?>

        </div>

    </section>

</main>

<footer>
    © <?php echo date('Y'); ?> Sofia Seafood. All Rights Reserved.
</footer>

<!-- Refresh display every 10 seconds -->

<script>
    setTimeout(function() {
        window.location.reload();
    }, 10000);
</script>

</body>
</html>

