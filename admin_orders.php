
<?php
require 'db.php';

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Filter order status
$status = $_GET['status'] ?? 'All';

$allowed = ['All', 'Pending', 'Preparing', 'Ready', 'Completed'];

if (!in_array($status, $allowed)) {
    $status = 'All';
}

// Get orders from database
$sql = "SELECT * FROM orders";

if ($status != 'All') {
    $sql .= " WHERE status = ?";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);

if ($status != 'All') {
    $stmt->execute([$status]);
} else {
    $stmt->execute();
}

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Order Management - Sofia Seafood</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
        }

        .sidebar {
            background: #1e1e2d;
            min-height: 100vh;
            width: 250px;
            padding: 20px;
            flex-shrink: 0;
        }

        .sidebar h4 {
            color: white;
            margin-bottom: 30px;
        }

        .sidebar a {
            color: #a0a0b5;
            text-decoration: none;
            display: block;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #ff4757;
            color: white;
        }

        .order-card {
            border: none;
            border-radius: 15px;
        }

        .order-card:hover {
            transform: translateY(-2px);
            transition: 0.3s;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .layout {
                display: block !important;
            }
        }
    </style>
</head>

<body>

<div class="d-flex layout">

    <!-- SIDEBAR -->
    <div class="sidebar">

        <h4>
            <i class="fas fa-utensils text-danger"></i>
            Sofia Seafood
        </h4>

        <a href="admin.php">
            <i class="fas fa-chart-line me-2"></i>
            Dashboard
        </a>

        <a href="admin_add_order.php">
            <i class="fas fa-plus-circle me-2"></i>
            Add New Order
        </a>

        <a href="admin_menu.php">
            <i class="fas fa-hamburger me-2"></i>
            Menu Manager
        </a>

        <a href="admin_orders.php" class="active">
            <i class="fas fa-receipt me-2"></i>
            Orders
        </a>

        <a href="kitchen.php">
            <i class="fas fa-fire me-2"></i>
            Kitchen Dashboard
        </a>

        <hr class="border-secondary">

        <a href="logout.php">
            <i class="fas fa-sign-out-alt me-2"></i>
            Logout
        </a>

    </div>


    <!-- MAIN CONTENT -->
    <div class="flex-grow-1 p-4">

        <h3 class="fw-bold mb-2">
            Order Management
        </h3>

        <p class="text-muted">
            View and manage all customer orders.
        </p>


        <!-- STATUS FILTER -->
        <div class="card border-0 shadow-sm p-3 mb-4">

            <form method="GET">

                <label class="fw-bold mb-2">
                    Filter Order Status
                </label>

                <select name="status"
                        class="form-select"
                        style="max-width:300px"
                        onchange="this.form.submit()">

                    <?php foreach ($allowed as $option): ?>

                        <option value="<?php echo $option; ?>"
                            <?php echo ($status == $option) ? 'selected' : ''; ?>>

                            <?php echo $option; ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </form>

        </div>


        <!-- ORDER LIST -->

        <?php if (count($orders) > 0): ?>

            <?php foreach ($orders as $order): ?>

                <?php

                // Get food items for each order
                $itemStmt = $pdo->prepare("
                    SELECT menu.name,
                           order_items.quantity,
                           order_items.price

                    FROM order_items

                    JOIN menu
                    ON order_items.menu_id = menu.id

                    WHERE order_items.order_id = ?
                ");

                $itemStmt->execute([$order['id']]);

                $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

                $badge = [
                    'Pending' => 'warning',
                    'Preparing' => 'info',
                    'Ready' => 'primary',
                    'Completed' => 'success'
                ][$order['status']] ?? 'secondary';

                ?>

                <div class="card order-card shadow-sm mb-3">

                    <div class="card-body">

                        <!-- ORDER HEADER -->

                        <div class="d-flex justify-content-between align-items-center flex-wrap">

                            <div>

                                <h5 class="fw-bold">
                                    Order #<?php echo $order['id']; ?>
                                </h5>

                                <p class="text-muted mb-0">
                                    Table <?php echo htmlspecialchars($order['table_no']); ?>
                                </p>

                                <small class="text-muted">
                                    <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                                </small>

                            </div>

                            <span class="badge text-bg-<?php echo $badge; ?> p-2">

                                <?php echo htmlspecialchars($order['status']); ?>

                            </span>

                        </div>

                        <hr>


                        <!-- FOOD ITEMS -->

                        <h6 class="fw-bold">
                            <i class="fas fa-utensils me-2"></i>
                            Ordered Items
                        </h6>

                        <?php if ($items): ?>

                            <?php foreach ($items as $item): ?>

                                <div class="d-flex justify-content-between mb-2">

                                    <span>
                                        <?php echo htmlspecialchars($item['name']); ?>
                                        × <?php echo $item['quantity']; ?>
                                    </span>

                                    <span>
                                        RM <?php echo number_format(
                                            $item['price'] * $item['quantity'], 2
                                        ); ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="text-muted">
                                No food items found.
                            </p>

                        <?php endif; ?>


                        <hr>


                        <!-- PAYMENT DETAILS -->

                        <div class="row">

                            <div class="col-md-6">

                                <p class="mb-1">
                                    <strong>Payment Method:</strong>
                                    <?php echo htmlspecialchars(
                                        $order['payment_method'] ?? 'Not selected'
                                    ); ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Payment Status:</strong>

                                    <?php echo htmlspecialchars(
                                        $order['payment_status'] ?? 'Not recorded'
                                    ); ?>

                                </p>

                            </div>

                            <div class="col-md-6 text-md-end">

                                <h5 class="text-danger fw-bold">

                                    Total: RM
                                    <?php echo number_format(
                                        $order['total_amount'], 2
                                    ); ?>

                                </h5>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="alert alert-info">
                No orders found.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
