
<?php
require_once 'db.php';

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.php');
    exit;
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// DAILY SALES
$dailySales = (float)$pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE payment_status = 'Paid'
    AND DATE(created_at) = CURDATE()
")->fetchColumn();

// WEEKLY SALES
$weeklySales = (float)$pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE payment_status = 'Paid'
    AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
")->fetchColumn();

// MONTHLY SALES
$monthlySales = (float)$pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE payment_status = 'Paid'
    AND YEAR(created_at) = YEAR(CURDATE())
    AND MONTH(created_at) = MONTH(CURDATE())
")->fetchColumn();

// TOTAL PAID REVENUE
$totalRevenue = (float)$pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE payment_status = 'Paid'
")->fetchColumn();

// TOTAL ORDERS
$totalOrders = (int)$pdo->query("
    SELECT COUNT(*)
    FROM orders
")->fetchColumn();

// BEST-SELLING FOOD ITEMS
$bestSelling = $pdo->query("
    SELECT
        m.name,
        SUM(oi.quantity) AS total_sold,
        SUM(oi.quantity * oi.price) AS item_revenue

    FROM order_items oi

    INNER JOIN menu m
        ON oi.menu_id = m.id

    INNER JOIN orders o
        ON oi.order_id = o.id

    WHERE o.payment_status = 'Paid'
    AND o.status != 'Cancelled'

    GROUP BY m.id, m.name

    ORDER BY total_sold DESC

    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// PAYMENT METHOD SUMMARY
$paymentSummary = $pdo->query("
    SELECT
        payment_method,
        COUNT(*) AS total_transactions,
        SUM(total_amount) AS total_amount

    FROM orders

    WHERE payment_status = 'Paid'

    GROUP BY payment_method

    ORDER BY total_amount DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ORDER STATUS SUMMARY
$orderSummary = $pdo->query("
    SELECT
        status,
        COUNT(*) AS total

    FROM orders

    GROUP BY status

    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

// RECENT ORDERS
$recentOrders = $pdo->query("
    SELECT
        id,
        table_no,
        total_amount,
        status,
        payment_method,
        payment_status,
        created_at

    FROM orders

    ORDER BY created_at DESC

    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales Reports | Sofia Seafood</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>

:root {
    --dark: #102e2b;
    --dark2: #183d38;
    --cream: #faf7f0;
    --gold: #c69b55;
    --text: #263b36;
    --muted: #7b8982;
    --white: #ffffff;
    --border: #eeeae2;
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

.sidebar {
    width: 255px;
    background: var(--dark);
    color: white;
    position: fixed;
    height: 100vh;
    padding: 30px 20px;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    color: #e6c58d;
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 1px solid rgba(255,255,255,.15);
    margin-bottom: 28px;
}

.sidebar a {
    display: block;
    padding: 13px 14px;
    margin-bottom: 7px;
    color: #eee9dd;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
}

.sidebar a:hover,
.sidebar a.active {
    background: var(--dark2);
    color: #e9c78c;
}

.main {
    margin-left: 255px;
    padding: 32px 4%;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    color: var(--dark);
}

.topbar p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 5px;
}

.back-button {
    background: var(--dark);
    color: white;
    padding: 12px 18px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 13px;
    border: 1px solid rgba(198,155,85,.12);
    box-shadow: 0 5px 22px rgba(20,45,38,.045);
}

.card p {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 14px;
}

.card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    color: var(--dark);
}

.panel {
    background: white;
    padding: 27px;
    border-radius: 13px;
    margin-bottom: 28px;
    box-shadow: 0 5px 22px rgba(20,45,38,.045);
}

.panel h2 {
    font-family: 'Playfair Display', serif;
    color: var(--dark);
    font-size: 23px;
    margin-bottom: 7px;
}

.description {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 22px;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th, td {
    padding: 15px 13px;
    text-align: left;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
}

th {
    background: #f8f5ee;
    color: var(--dark);
    text-transform: uppercase;
    font-size: 11px;
}

td {
    color: #46564f;
}

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    background: #f1eadc;
    color: #89672e;
}

.status.completed {
    background: #e6f2e7;
    color: #28613b;
}

.status.preparing {
    background: #e8efff;
    color: #4565a2;
}

.status.ready {
    background: #e5f3eb;
    color: #35754c;
}

.status.pending {
    background: #fff1d9;
    color: #936b23;
}

.empty {
    text-align: center;
    padding: 25px;
    color: var(--muted);
}

footer {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    padding: 15px;
}

@media(max-width: 900px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 18px;
    }

    .brand {
        margin-bottom: 15px;
        padding-bottom: 15px;
    }

    .main {
        margin-left: 0;
        padding: 25px 5%;
    }
}

@media(max-width: 550px) {

    .topbar h1 {
        font-size: 26px;
    }

    .panel {
        padding: 18px;
    }

}

</style>

</head>

<body>

<aside class="sidebar">

    <div class="brand">SOFIA SEAFOOD</div>

    <a href="admin.php">⌂ &nbsp; Admin Dashboard</a>

    <a href="sales_reports.php" class="active">
        ▤ &nbsp; Sales Reports
    </a>

    <a href="admin.php#orders">
        ▣ &nbsp; Order Management
    </a>

    <a href="admin.php#menu">
        ☷ &nbsp; Menu Management
    </a>

    <a href="admin.php#staff">
        ♙ &nbsp; Staff Management
    </a>

    <a href="index.php" target="_blank">
        ⌕ &nbsp; Customer Homepage
    </a>

    <a href="logout.php">
        ↪ &nbsp; Logout
    </a>

</aside>

<main class="main">

    <div class="topbar">

        <div>
            <h1>Sales Reports & Analytics</h1>

            <p>
                Monitor restaurant revenue, popular food items
                and payment transactions.
            </p>
        </div>

        <a href="admin.php" class="back-button">
            ← Back to Dashboard
        </a>

    </div>

    <!-- SALES SUMMARY -->

    <div class="cards">

        <div class="card">
            <p>Daily Sales</p>

            <h2>
                RM <?php echo number_format($dailySales, 2); ?>
            </h2>
        </div>

        <div class="card">
            <p>Weekly Sales</p>

            <h2>
                RM <?php echo number_format($weeklySales, 2); ?>
            </h2>
        </div>

        <div class="card">
            <p>Monthly Sales</p>

            <h2>
                RM <?php echo number_format($monthlySales, 2); ?>
            </h2>
        </div>

        <div class="card">
            <p>Total Revenue</p>

            <h2>
                RM <?php echo number_format($totalRevenue, 2); ?>
            </h2>
        </div>

        <div class="card">
            <p>Total Orders</p>

            <h2>
                <?php echo $totalOrders; ?>
            </h2>
        </div>

    </div>

    <!-- BEST SELLING ITEMS -->

    <section class="panel">

        <h2>Best-Selling Food Items</h2>

        <p class="description">
            Top 10 food items based on the quantity sold in paid orders.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Food Name</th>
                        <th>Quantity Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($bestSelling)): ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No sales data available.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($bestSelling as $item): ?>

                        <tr>

                            <td>
                                <strong><?php echo e($item['name']); ?></strong>
                            </td>

                            <td>
                                <?php echo (int)$item['total_sold']; ?>
                            </td>

                            <td>
                                RM <?php echo number_format(
                                    (float)$item['item_revenue'], 2
                                ); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- PAYMENT SUMMARY -->

    <section class="panel">

        <h2>Payment Summary</h2>

        <p class="description">
            Overview of successful payments according to payment method.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th>Transactions</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($paymentSummary)): ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No payment records available.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($paymentSummary as $payment): ?>

                        <tr>

                            <td>
                                <?php echo e($payment['payment_method'] ?: 'Unknown'); ?>
                            </td>

                            <td>
                                <?php echo (int)$payment['total_transactions']; ?>
                            </td>

                            <td>
                                RM <?php echo number_format(
                                    (float)$payment['total_amount'], 2
                                ); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- ORDER STATISTICS -->

    <section class="panel">

        <h2>Order Statistics</h2>

        <p class="description">
            Total orders according to their current preparation status.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Order Status</th>
                        <th>Total Orders</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($orderSummary as $summary): ?>

                    <tr>

                        <td>
                            <span class="status <?php echo e(strtolower($summary['status'])); ?>">
                                <?php echo e($summary['status']); ?>
                            </span>
                        </td>

                        <td>
                            <?php echo (int)$summary['total']; ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- RECENT ORDERS -->

    <section class="panel">

        <h2>Recent Orders</h2>

        <p class="description">
            Latest restaurant transactions and order information.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Table</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($recentOrders)): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No orders available.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($recentOrders as $order): ?>

                        <tr>

                            <td>
                                #<?php echo (int)$order['id']; ?>
                            </td>

                            <td>
                                <?php echo e($order['table_no']); ?>
                            </td>

                            <td>
                                RM <?php echo number_format(
                                    (float)$order['total_amount'], 2
                                ); ?>
                            </td>

                            <td>
                                <?php echo e($order['status']); ?>
                            </td>

                            <td>
                                <?php echo e($order['payment_status']); ?>
                            </td>

                            <td>
                                <?php echo e($order['created_at']); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer>
        © <?php echo date('Y'); ?> Sofia Seafood. All Rights Reserved.
    </footer>

</main>

</body>
</html>
