<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// Update an order's status.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $allowedStatuses = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];

    if ($orderId > 0 && in_array($status, $allowedStatuses, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
        $message = 'Order status updated successfully.';
    }
}

// Add a menu item.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_menu'])) {
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');

    if ($name !== '' && $price > 0 && $category !== '') {
        $stmt = $pdo->prepare('INSERT INTO menu (name, price, category, image_url) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $price, $category, $imageUrl]);
        $message = 'Menu item added successfully.';
    } else {
        $error = 'Please complete all required menu fields.';
    }
}

// Delete a menu item.
if (isset($_GET['delete_menu'])) {
    $id = (int)$_GET['delete_menu'];

    try {
        $stmt = $pdo->prepare('DELETE FROM menu WHERE id = ?');
        $stmt->execute([$id]);
        $message = 'Menu item deleted.';
    } catch (PDOException $ex) {
        $error = 'This menu item is linked to an existing order and cannot be deleted.';
    }
}

// Add a staff account. The supported roles are admin and kitchen.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kitchen';

    if ($username !== '' && $password !== '' && in_array($role, ['admin', 'kitchen'], true)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $message = 'Staff account created successfully.';
        } catch (PDOException $ex) {
            $error = 'Unable to create staff account. The username may already exist.';
        }
    } else {
        $error = 'Please complete the staff details.';
    }
}

// Delete a staff account, but never the account currently logged in.
if (isset($_GET['delete_staff'])) {
    $id = (int)$_GET['delete_staff'];

    if ($id !== (int)$_SESSION['user_id']) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $message = 'Staff account deleted.';
    } else {
        $error = 'You cannot delete your own account.';
    }
}

// Dashboard totals.
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();

$totalMenu = (int)$pdo->query('SELECT COUNT(*) FROM menu')->fetchColumn();

$totalSales = (float)$pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE LOWER(COALESCE(payment_status, '')) = 'paid'
    AND LOWER(COALESCE(status, '')) <> 'cancelled'
")->fetchColumn();

$activeOrders = (int)$pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE LOWER(COALESCE(status, '')) NOT IN ('completed', 'cancelled')
")->fetchColumn();

// Load dashboard tables.
$orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$menuItems = $pdo->query('SELECT * FROM menu ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$staff = $pdo->query('SELECT id, username, role FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$occupied = $pdo->query("
    SELECT DISTINCT table_no
    FROM orders
    WHERE table_no BETWEEN 1 AND 20
    AND LOWER(COALESCE(status, '')) NOT IN ('completed', 'cancelled')
")->fetchAll(PDO::FETCH_COLUMN);

$occupied = array_map('intval', $occupied);
$availableCount = max(0, 20 - count($occupied));

// Sales reporting period: daily, weekly or monthly.
$period = $_GET['period'] ?? 'daily';

if (!in_array($period, ['daily', 'weekly', 'monthly'], true)) {
    $period = 'daily';
}

if ($period === 'weekly') {
    $periodSql = "DATE_FORMAT(DATE_SUB(created_at, INTERVAL WEEKDAY(created_at) DAY), '%Y-%m-%d')";
    $periodLabel = 'Week starting';
} elseif ($period === 'monthly') {
    $periodSql = "DATE_FORMAT(created_at, '%Y-%m')";
    $periodLabel = 'Month';
} else {
    $periodSql = "DATE_FORMAT(created_at, '%Y-%m-%d')";
    $periodLabel = 'Date';
}

$salesTrend = [];
$paymentSummary = [];
$bestSellers = [];
$periodRevenue = 0;
$periodOrders = 0;
$analyticsNote = '';

try {
    $trendSql = "SELECT $periodSql AS period_key,
                        COALESCE(SUM(total_amount), 0) AS revenue,
                        COUNT(*) AS order_count
                 FROM orders
                 WHERE LOWER(COALESCE(payment_status, '')) = 'paid'
                 AND LOWER(COALESCE(status, '')) <> 'cancelled'
                 GROUP BY period_key
                 ORDER BY period_key DESC
                 LIMIT 12";

    $salesTrend = array_reverse(
        $pdo->query($trendSql)->fetchAll(PDO::FETCH_ASSOC)
    );

    foreach ($salesTrend as $row) {
        $periodRevenue += (float)$row['revenue'];
        $periodOrders += (int)$row['order_count'];
    }

} catch (PDOException $ex) {
    $analyticsNote = 'Sales trend could not be loaded. Check the orders date and payment columns.';
}

// Group payment totals by payment method when that field exists;
// otherwise group by payment status.
try {
    $orderColumns = $pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_COLUMN);

    $paymentColumn = in_array('payment_method', $orderColumns, true)
        ? 'payment_method'
        : 'payment_status';

    $paymentSql = "SELECT
                        COALESCE(NULLIF(`$paymentColumn`, ''), 'Not specified') AS method,
                        COUNT(*) AS order_count,
                        COALESCE(SUM(
                            CASE
                                WHEN LOWER(COALESCE(payment_status, '')) = 'paid'
                                AND LOWER(COALESCE(status, '')) <> 'cancelled'
                                THEN total_amount
                                ELSE 0
                            END
                        ), 0) AS paid_amount
                   FROM orders
                   GROUP BY method
                   ORDER BY order_count DESC";

    $paymentSummary = $pdo->query($paymentSql)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $ex) {
    $paymentSummary = [];
}

// Best sellers: detect common order_items column names before building the query.
try {
    $hasOrderItems = $pdo->query("SHOW TABLES LIKE 'order_items'")->fetchColumn();

    if ($hasOrderItems) {
        $itemColumns = $pdo->query('SHOW COLUMNS FROM order_items')->fetchAll(PDO::FETCH_COLUMN);

        $quantityColumn = null;

        foreach (['quantity', 'qty'] as $candidate) {
            if (in_array($candidate, $itemColumns, true)) {
                $quantityColumn = $candidate;
                break;
            }
        }

        $menuIdColumn = null;

        foreach (['menu_id', 'menu_item_id', 'item_id'] as $candidate) {
            if (in_array($candidate, $itemColumns, true)) {
                $menuIdColumn = $candidate;
                break;
            }
        }

        $nameColumn = null;

        foreach (['item_name', 'name', 'food_name', 'menu_name'] as $candidate) {
            if (in_array($candidate, $itemColumns, true)) {
                $nameColumn = $candidate;
                break;
            }
        }

        if ($quantityColumn && $menuIdColumn && in_array('order_id', $itemColumns, true)) {
            $bestSql = "SELECT
                            m.name AS item_name,
                            SUM(oi.`$quantityColumn`) AS quantity_sold
                        FROM order_items oi
                        INNER JOIN menu m ON m.id = oi.`$menuIdColumn`
                        INNER JOIN orders o ON o.id = oi.order_id
                        WHERE LOWER(COALESCE(o.payment_status, '')) = 'paid'
                        AND LOWER(COALESCE(o.status, '')) <> 'cancelled'
                        GROUP BY m.id, m.name
                        ORDER BY quantity_sold DESC
                        LIMIT 5";

            $bestSellers = $pdo->query($bestSql)->fetchAll(PDO::FETCH_ASSOC);

        } elseif ($quantityColumn && $nameColumn && in_array('order_id', $itemColumns, true)) {
            $bestSql = "SELECT
                            oi.`$nameColumn` AS item_name,
                            SUM(oi.`$quantityColumn`) AS quantity_sold
                        FROM order_items oi
                        INNER JOIN orders o ON o.id = oi.order_id
                        WHERE LOWER(COALESCE(o.payment_status, '')) = 'paid'
                        AND LOWER(COALESCE(o.status, '')) <> 'cancelled'
                        GROUP BY oi.`$nameColumn`
                        ORDER BY quantity_sold DESC
                        LIMIT 5";

            $bestSellers = $pdo->query($bestSql)->fetchAll(PDO::FETCH_ASSOC);
        }
    }

} catch (PDOException $ex) {
    $bestSellers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | Sofia Seafood</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --dark: #102e2b;
    --dark2: #183d38;
    --cream: #faf7f0;
    --gold: #c69b55;
    --text: #263b36;
    --muted: #7b8982;
    --white: #fff;
    --border: #eeeae2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    scroll-behavior: smooth;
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
    overflow-y: auto;
    z-index: 100;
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

.sidebar-label {
    color: #b5bdb7;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin: 25px 12px 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    margin-bottom: 7px;
    color: #eee9dd;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: var(--dark2);
    color: #e9c78c;
}

.sidebar .logout {
    margin-top: 30px;
    border-top: 1px solid rgba(255,255,255,.15);
    padding-top: 22px;
    border-radius: 0;
}

.main {
    margin-left: 255px;
    padding: 32px 4%;
    min-height: 100vh;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
    flex-wrap: wrap;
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

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 10px 16px;
    border-radius: 30px;
    box-shadow: 0 3px 15px rgba(20,45,38,.04);
}

.profile-icon {
    width: 36px;
    height: 36px;
    background: var(--dark);
    color: #e9c78c;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 700;
}

.profile-name {
    font-size: 13px;
    font-weight: 700;
}

.profile-role {
    font-size: 11px;
    color: var(--muted);
}

.message {
    background: #e6f2e7;
    color: #28613b;
    padding: 15px 18px;
    border-radius: 9px;
    margin-bottom: 20px;
    border-left: 4px solid #4d9562;
    font-size: 13px;
}

.error {
    background: #fff0eb;
    color: #a34430;
    padding: 15px 18px;
    border-radius: 9px;
    margin-bottom: 20px;
    border-left: 4px solid #c66b51;
    font-size: 13px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 18px;
    margin-bottom: 32px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 13px;
    box-shadow: 0 5px 22px rgba(20,45,38,.045);
    border: 1px solid rgba(198,155,85,.12);
    transition: .2s;
}

.card:hover {
    transform: translateY(-3px);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.card-icon {
    width: 39px;
    height: 39px;
    border-radius: 10px;
    background: #f2eadc;
    color: #9d783e;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 18px;
}

.card p {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    color: var(--dark);
}

.panel {
    background: white;
    padding: 27px;
    border-radius: 13px;
    margin-bottom: 28px;
    box-shadow: 0 5px 22px rgba(20,45,38,.045);
    border: 1px solid rgba(198,155,85,.10);
    scroll-margin-top: 25px;
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.panel h2 {
    font-family: 'Playfair Display', serif;
    font-size: 24px;
    color: var(--dark);
}

.panel-description {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
}

.tables {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(105px, 1fr));
    gap: 14px;
}

.table-box {
    padding: 20px 8px;
    text-align: center;
    border-radius: 10px;
    font-weight: 700;
    font-size: 13px;
    border: 1px solid transparent;
    transition: .2s;
}

.table-box:hover {
    transform: translateY(-3px);
}

.available {
    background: #e9f3e9;
    color: #376d46;
    border-color: #d6e8d7;
}

.occupied {
    background: #fff0eb;
    color: #a34d39;
    border-color: #f1d6cd;
}

.table-number {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    margin-bottom: 5px;
}

.small {
    font-size: 11px;
    font-weight: 600;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 680px;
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
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .6px;
    font-weight: 700;
}

td {
    color: #46564f;
}

tbody tr:hover {
    background: #fdfbf7;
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

.status.pending {
    background: #fff1d9;
    color: #936b23;
}

.status.preparing {
    background: #e8efff;
    color: #4565a2;
}

.status.ready {
    background: #e5f3eb;
    color: #35754c;
}

.status.completed {
    background: #e6f2e7;
    color: #28613b;
}

.status.cancelled {
    background: #fff0eb;
    color: #a34430;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 13px;
    align-items: end;
    margin-bottom: 24px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-group label {
    font-size: 11px;
    font-weight: 700;
    color: var(--dark);
}

input, select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #e4e0d8;
    border-radius: 7px;
    background: #fffefa;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    outline: none;
}

input:focus, select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(198,155,85,.12);
}

button {
    background: var(--dark);
    color: white;
    border: none;
    padding: 11px 16px;
    border-radius: 7px;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}

button:hover {
    background: var(--gold);
}

.update-form {
    display: flex;
    align-items: center;
    gap: 7px;
}

.update-form select {
    min-width: 115px;
}

.delete {
    color: #b64e3c;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

.delete:hover {
    color: #7d2419;
    text-decoration: underline;
}

.current-account {
    color: var(--muted);
    font-size: 11px;
    font-style: italic;
}

.add-button {
    white-space: nowrap;
    height: 40px;
}

.legend {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
    font-size: 12px;
    color: var(--muted);
}

.legend span {
    display: flex;
    align-items: center;
    gap: 7px;
}

.legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.green-dot {
    background: #6eaa7b;
}

.red-dot {
    background: #d17a68;
}

.empty-message {
    text-align: center;
    padding: 25px;
    color: var(--muted);
    font-size: 13px;
}

/* SALES ANALYTICS */
.analytics-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.analytics-card {
    background: #fffefa;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 18px;
}

.analytics-card p {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 8px;
}

.analytics-card h3 {
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 23px;
}

.period-filter {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.period-filter a {
    display: inline-block;
    text-decoration: none;
    padding: 9px 14px;
    border-radius: 7px;
    background: #f2eadc;
    color: var(--dark);
    font-size: 11px;
    font-weight: 700;
}

.period-filter a.active,
.period-filter a:hover {
    background: var(--dark);
    color: white;
}

.analytics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
    margin-top: 20px;
}

.analytics-box {
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 18px;
    min-width: 0;
}

.analytics-box h3 {
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    margin-bottom: 16px;
}

.analytics-box table {
    min-width: 0;
}

.analytics-box th,
.analytics-box td {
    padding: 11px 8px;
    font-size: 11px;
}

.chart-row {
    margin-bottom: 15px;
}

.chart-label {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 11px;
    margin-bottom: 6px;
}

.chart-track {
    height: 9px;
    background: #eeeae2;
    border-radius: 20px;
    overflow: hidden;
}

.chart-fill {
    height: 100%;
    background: var(--gold);
    border-radius: 20px;
}

.analytics-empty {
    padding: 18px 5px;
    color: var(--muted);
    font-size: 12px;
    text-align: center;
}

.analytics-note {
    margin-bottom: 15px;
    color: #936b23;
    background: #fff5df;
    padding: 12px;
    border-radius: 7px;
    font-size: 12px;
}

footer {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    padding: 15px 0 5px;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        padding: 18px;
    }

    .brand {
        margin-bottom: 15px;
        padding-bottom: 15px;
    }

    .sidebar-label {
        display: none;
    }

    .sidebar nav {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .sidebar a {
        display: inline-flex;
        padding: 10px;
        margin: 0;
        font-size: 11px;
    }

    .sidebar .logout {
        margin-top: 0;
        border-top: none;
        padding-top: 10px;
    }

    .main {
        margin-left: 0;
        padding: 25px 5%;
    }
}

@media(max-width: 550px) {
    .topbar h1 {
        font-size: 27px;
    }

    .panel {
        padding: 19px;
    }

    .cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .card {
        padding: 17px;
    }

    .card h2 {
        font-size: 22px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">SOFIA SEAFOOD</div>

    <div class="sidebar-label">Main Menu</div>

    <nav>
        <a href="#dashboard" class="active">⌂ &nbsp; Dashboard</a>
        <a href="#tables">▦ &nbsp; Table Management</a>
        <a href="#orders">▤ &nbsp; Order Management</a>
        <a href="#analytics">▥ &nbsp; Sales Reports &amp; Analytics</a>
        <a href="#menu">☷ &nbsp; Menu Management</a>
        <a href="#staff">♙ &nbsp; Staff Management</a>

        <div class="sidebar-label">Quick Access</div>

        <a href="index.php" target="_blank">⌕ &nbsp; Customer Homepage</a>
        <a href="kitchen.php" target="_blank">♨ &nbsp; Kitchen Display</a>
        <a href="staff.php" target="_blank">♙ &nbsp; Staff Order &amp; Payment Desk</a>
        <a href="logout.php" class="logout">↪ &nbsp; Logout</a>
    </nav>
</aside>

<main class="main">

    <div class="topbar" id="dashboard">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Manage your restaurant operations in one place.</p>
        </div>

        <div class="admin-profile">
            <div class="profile-icon">A</div>

            <div>
                <div class="profile-name">
                    <?php echo e($_SESSION['username'] ?? 'Admin'); ?>
                </div>
                <div class="profile-role">Administrator</div>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="message">✓ &nbsp; <?php echo e($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">! &nbsp; <?php echo e($error); ?></div>
    <?php endif; ?>

    <!-- DASHBOARD STATISTICS -->
    <div class="cards">

        <div class="card">
            <div class="card-top">
                <p>Total Orders</p>
                <div class="card-icon">▤</div>
            </div>
            <h2><?php echo $totalOrders; ?></h2>
        </div>

        <div class="card">
            <div class="card-top">
                <p>Paid Sales</p>
                <div class="card-icon">RM</div>
            </div>
            <h2>RM <?php echo number_format($totalSales, 2); ?></h2>
        </div>

        <div class="card">
            <div class="card-top">
                <p>Menu Items</p>
                <div class="card-icon">☷</div>
            </div>
            <h2><?php echo $totalMenu; ?></h2>
        </div>

        <div class="card">
            <div class="card-top">
                <p>Active Orders</p>
                <div class="card-icon">◷</div>
            </div>
            <h2><?php echo $activeOrders; ?></h2>
        </div>

        <div class="card">
            <div class="card-top">
                <p>Available Tables</p>
                <div class="card-icon">▦</div>
            </div>
            <h2><?php echo $availableCount; ?>/20</h2>
        </div>

    </div>

    <!-- TABLE MANAGEMENT -->
    <section class="panel" id="tables">

        <div class="panel-heading">
            <div>
                <h2>Table Management</h2>
                <p class="panel-description">Overview of all 20 restaurant tables.</p>
            </div>
        </div>

        <div class="legend">
            <span>
                <span class="legend-dot green-dot"></span>
                Available
            </span>

            <span>
                <span class="legend-dot red-dot"></span>
                Occupied
            </span>
        </div>

        <div class="tables">
            <?php for ($i = 1; $i <= 20; $i++): ?>
                <div class="table-box <?php echo in_array($i, $occupied, true) ? 'occupied' : 'available'; ?>">
                    <div class="table-number"><?php echo $i; ?></div>
                    <div class="small">
                        <?php echo in_array($i, $occupied, true) ? 'Occupied' : 'Available'; ?>
                    </div>
                </div>
            <?php endfor; ?>
        </div>

    </section>

    <!-- ORDER MANAGEMENT -->
    <section class="panel" id="orders">

        <div class="panel-heading">
            <div>
                <h2>Order Management</h2>
                <p class="panel-description">View customer orders and manage their status.</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Table</th>
                        <th>Total Amount</th>
                        <th>Order Status</th>
                        <th>Payment</th>
                        <th>Update Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" class="empty-message">No orders available yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <?php $statusClass = strtolower($order['status'] ?? ''); ?>

                        <tr>
                            <td><strong>#<?php echo (int)$order['id']; ?></strong></td>
                            <td>Table <?php echo (int)$order['table_no']; ?></td>
                            <td><strong>RM <?php echo number_format((float)$order['total_amount'], 2); ?></strong></td>

                            <td>
                                <span class="status <?php echo e($statusClass); ?>">
                                    <?php echo e($order['status']); ?>
                                </span>
                            </td>

                            <td><?php echo e($order['payment_status'] ?? 'Unpaid'); ?></td>

                            <td>
                                <form method="POST" class="update-form">
                                    <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">

                                    <select name="status">
                                        <?php foreach (['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'] as $status): ?>
                                            <option value="<?php echo e($status); ?>" <?php echo ($order['status'] === $status) ? 'selected' : ''; ?>>
                                                <?php echo e($status); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" name="update_order">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <!-- SALES REPORTS & ANALYTICS -->
    <section class="panel" id="analytics">

        <div class="panel-heading">
            <div>
                <h2>Sales Reports &amp; Analytics</h2>
                <p class="panel-description">Review sales performance, popular food items and payment summaries.</p>
            </div>

            <div class="period-filter">
                <a href="admin.php?period=daily#analytics" class="<?php echo $period === 'daily' ? 'active' : ''; ?>">Daily</a>
                <a href="admin.php?period=weekly#analytics" class="<?php echo $period === 'weekly' ? 'active' : ''; ?>">Weekly</a>
                <a href="admin.php?period=monthly#analytics" class="<?php echo $period === 'monthly' ? 'active' : ''; ?>">Monthly</a>
            </div>
        </div>

        <?php if ($analyticsNote): ?>
            <div class="analytics-note"><?php echo e($analyticsNote); ?></div>
        <?php endif; ?>

        <div class="analytics-summary">

            <div class="analytics-card">
                <p><?php echo e(ucfirst($period)); ?> Paid Revenue (shown periods)</p>
                <h3>RM <?php echo number_format($periodRevenue, 2); ?></h3>
            </div>

            <div class="analytics-card">
                <p>Paid Orders (shown periods)</p>
                <h3><?php echo number_format($periodOrders); ?></h3>
            </div>

            <div class="analytics-card">
                <p>Total Paid Sales</p>
                <h3>RM <?php echo number_format($totalSales, 2); ?></h3>
            </div>

        </div>

        <div class="analytics-grid">

            <!-- SALES TREND -->
            <div class="analytics-box">
                <h3><?php echo e($periodLabel); ?> Sales Trend</h3>

                <?php if (empty($salesTrend)): ?>
                    <div class="analytics-empty">No paid sales records available for this report.</div>
                <?php else: ?>
                    <?php
                    $maxRevenue = max(array_map(fn($r) => (float)$r['revenue'], $salesTrend));
                    foreach ($salesTrend as $sale):
                        $barWidth = $maxRevenue > 0
                            ? ((float)$sale['revenue'] / $maxRevenue) * 100
                            : 0;
                    ?>
                        <div class="chart-row">
                            <div class="chart-label">
                                <span><?php echo e($sale['period_key']); ?></span>
                                <strong>RM <?php echo number_format((float)$sale['revenue'], 2); ?></strong>
                            </div>

                            <div class="chart-track">
                                <div class="chart-fill" style="width: <?php echo $barWidth; ?>%"></div>
                            </div>

                            <div class="panel-description">
                                <?php echo (int)$sale['order_count']; ?> paid order(s)
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- BEST-SELLING FOOD ITEMS -->
            <div class="analytics-box">
                <h3>Best-selling Food Items</h3>

                <?php if (empty($bestSellers)): ?>
                    <div class="analytics-empty">
                        No best-selling item data is available. Check that order_items contains an order ID, item name or menu ID, and quantity.
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Food Item</th>
                                    <th>Quantity Sold</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($bestSellers as $item): ?>
                                    <tr>
                                        <td><?php echo e($item['item_name']); ?></td>
                                        <td><strong><?php echo (int)$item['quantity_sold']; ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PAYMENT SUMMARY -->
            <div class="analytics-box">
                <h3>Payment Summary</h3>

                <?php if (empty($paymentSummary)): ?>
                    <div class="analytics-empty">No payment summary data available.</div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Payment Method / Status</th>
                                    <th>Orders</th>
                                    <th>Paid Amount</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($paymentSummary as $payment): ?>
                                    <tr>
                                        <td><?php echo e($payment['method']); ?></td>
                                        <td><?php echo (int)$payment['order_count']; ?></td>
                                        <td>RM <?php echo number_format((float)$payment['paid_amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </section>

    <!-- MENU MANAGEMENT -->
    <section class="panel" id="menu">

        <div class="panel-heading">
            <div>
                <h2>Menu Management</h2>
                <p class="panel-description">Add and manage your restaurant food items.</p>
            </div>
        </div>

        <form method="POST">
            <div class="form-grid">

                <div class="form-group">
                    <label>Food Name</label>
                    <input type="text" name="name" placeholder="Enter food name" required>
                </div>

                <div class="form-group">
                    <label>Price (RM)</label>
                    <input type="number" name="price" placeholder="0.00" min="0.01" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" placeholder="e.g. Seafood" required>
                </div>

                <div class="form-group">
                    <label>Image URL</label>
                    <input type="text" name="image_url" placeholder="Paste image URL">
                </div>

                <button type="submit" name="add_menu" class="add-button">+ Add Menu Item</button>

            </div>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Food Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($menuItems)): ?>
                    <tr>
                        <td colspan="5" class="empty-message">No menu items available.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menuItems as $item): ?>
                        <tr>
                            <td><?php echo (int)$item['id']; ?></td>
                            <td><strong><?php echo e($item['name']); ?></strong></td>
                            <td><?php echo e($item['category']); ?></td>
                            <td>RM <?php echo number_format((float)$item['price'], 2); ?></td>
                            <td>
                                <a class="delete"
                                   href="admin.php?delete_menu=<?php echo (int)$item['id']; ?>"
                                   onclick="return confirm('Are you sure you want to delete this menu item?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <!-- STAFF MANAGEMENT -->
    <section class="panel" id="staff">

        <div class="panel-heading">
            <div>
                <h2>Staff Management</h2>
                <p class="panel-description">Create and manage restaurant staff accounts.</p>
            </div>
        </div>

        <form method="POST">
            <div class="form-grid">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Enter username" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter password" required>
                </div>

                <div class="form-group">
                    <label>Staff Role</label>
                    <select name="role" required>
                        <option value="kitchen">Kitchen Staff</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>

                <button type="submit" name="add_staff" class="add-button">+ Add Staff</button>

            </div>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($staff)): ?>
                    <tr>
                        <td colspan="4" class="empty-message">No staff accounts available.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staff as $person): ?>
                        <tr>
                            <td><?php echo (int)$person['id']; ?></td>
                            <td><strong><?php echo e($person['username']); ?></strong></td>

                            <td>
                                <span class="status"><?php echo e(ucfirst($person['role'])); ?></span>
                            </td>

                            <td>
                                <?php if ((int)$person['id'] !== (int)$_SESSION['user_id']): ?>
                                    <a class="delete"
                                       href="admin.php?delete_staff=<?php echo (int)$person['id']; ?>"
                                       onclick="return confirm('Are you sure you want to delete this staff account?')">
                                        Delete
                                    </a>
                                <?php else: ?>
                                    <span class="current-account">Current Account</span>
                                <?php endif; ?>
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


