<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { header("Location: login.php"); exit; }

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $table_no = $_POST['table_no'];
    $quantities = $_POST['qty']; 
    $total = 0;

    foreach ($quantities as $menu_id => $qty) {
        if ($qty > 0) {
            $stmt = $pdo->prepare("SELECT price FROM menu WHERE id = ?");
            $stmt->execute([$menu_id]);
            $price = $stmt->fetch()['price'];
            $total += ($price * $qty);
        }
    }

    if ($total > 0) {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, table_no, total_amount, status) VALUES (1, ?, ?, 'Pending')");
        $stmt->execute([$table_no, $total]);
        $order_id = $pdo->lastInsertId();

        foreach ($quantities as $menu_id => $qty) {
            if ($qty > 0) {
                $stmt = $pdo->prepare("SELECT price FROM menu WHERE id = ?");
                $stmt->execute([$menu_id]);
                $price = $stmt->fetch()['price'];
                
                $pdo->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price) VALUES (?, ?, ?, ?)")
                    ->execute([$order_id, $menu_id, $qty, $price]);
            }
        }
        $success = "Successfully created Order #$order_id for Table $table_no!";
    } else {
        $error = "Please select at least one item to order.";
    }
}

$menu = $pdo->query("SELECT * FROM menu")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Order - Sofia Seafood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f6f9; overflow-x: hidden; }
        .sidebar { background: #1e1e2d; min-height: 100vh; color: white; padding: 20px; }
        .sidebar h4 { color: #fff; font-weight: 600; margin-bottom: 30px; }
        .sidebar a { color: #a0a0b5; text-decoration: none; display: block; padding: 12px; border-radius: 8px; margin-bottom: 5px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #ff4757; color: white; }
        .food-img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar" style="width: 250px; flex-shrink: 0;">
        <h4><i class="fas fa-utensils text-danger"></i> Sofia Seafood Admin</h4>
        <a href="admin.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a>
        <a href="admin_add_order.php" class="active"><i class="fas fa-plus-circle me-2"></i> Add New Order</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <!-- BACK BUTTON ADDED HERE -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Create Manual Order</h3>
            <a href="admin.php" class="btn btn-outline-secondary fw-bold" style="border-radius: 8px;">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0" style="border-radius: 15px;">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Table Number</label>
                            <input type="number" name="table_no" class="form-control" value="12" min="1" required>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-3 border-bottom pb-2">Select Items</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th>Price</th>
                                    <th style="width: 150px;">Quantity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($menu as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $item['image_url']; ?>" class="food-img me-3">
                                            <span class="fw-bold"><?php echo $item['name']; ?></span>
                                        </div>
                                    </td>
                                    <td class="text-danger fw-bold">RM <?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <input type="number" name="qty[<?php echo $item['id']; ?>]" class="form-control" value="0" min="0">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-danger btn-lg px-5" style="border-radius: 10px;">
                            <i class="fas fa-paper-plane me-2"></i> Send Order to Kitchen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>