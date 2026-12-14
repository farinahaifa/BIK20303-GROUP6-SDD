<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { header("Location: login.php"); exit; }

$success = '';
$edit_item = null;

// 1. HANDLE DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM menu WHERE id = ?")->execute([$id]);
    $success = "Item deleted successfully!";
}

// 2. HANDLE EDIT (Fetch data to fill the form)
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ?");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
}

// 3. HANDLE ADD NEW ITEM
if (isset($_POST['add_item'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $image = $_POST['image_url'];
    
    $stmt = $pdo->prepare("INSERT INTO menu (name, price, category, image_url) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $price, $category, $image]);
    $success = "New item added to menu!";
}

// 4. HANDLE UPDATE EXISTING ITEM
if (isset($_POST['update_item'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $image = $_POST['image_url'];
    
    $stmt = $pdo->prepare("UPDATE menu SET name = ?, price = ?, category = ?, image_url = ? WHERE id = ?");
    $stmt->execute([$name, $price, $category, $image, $id]);
    $success = "Item updated successfully!";
    
    // Redirect to clear the edit mode
    header("Location: admin_menu.php?success=1");
    exit;
}

// If redirected after update, set success message
if (isset($_GET['success'])) {
    $success = "Item updated successfully!";
}

$menu = $pdo->query("SELECT * FROM menu")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Menu Manager - Sofia Seafood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f6f9; overflow-x: hidden; }
        .sidebar { background: #1e1e2d; min-height: 100vh; color: white; padding: 20px; }
        .sidebar h4 { color: #fff; font-weight: 600; margin-bottom: 30px; }
        .sidebar a { color: #a0a0b5; text-decoration: none; display: block; padding: 12px; border-radius: 8px; margin-bottom: 5px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #ff4757; color: white; }
        .food-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
        .edit-mode { border: 2px solid #0dcaf0; box-shadow: 0 0 15px rgba(13, 202, 240, 0.2); }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar" style="width: 250px; flex-shrink: 0;">
        <h4><i class="fas fa-utensils text-danger"></i> Sofia Seafood Admin</h4>
        <a href="admin.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a>
        <a href="admin_add_order.php"><i class="fas fa-plus-circle me-2"></i> Add New Order</a>
        <a href="admin_menu.php" class="active"><i class="fas fa-hamburger me-2"></i> Menu Manager</a>
        <a href="admin_orders.php"><i class="fas fa-receipt me-2"></i> Orders</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Menu Manager</h3>
            <a href="admin.php" class="btn btn-outline-secondary fw-bold" style="border-radius: 8px;">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="row">
            <!-- Add / Edit Form -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 mb-4 <?php echo $edit_item ? 'edit-mode' : ''; ?>" style="border-radius: 15px; transition: 0.3s;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3 <?php echo $edit_item ? 'text-info' : ''; ?>">
                            <?php echo $edit_item ? '<i class="fas fa-edit me-2"></i> Edit Item' : '<i class="fas fa-plus me-2"></i> Add New Item'; ?>
                        </h5>
                        
                        <form method="POST">
                            <?php if($edit_item): ?>
                                <!-- Hidden ID for updating -->
                                <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label">Food Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo $edit_item ? htmlspecialchars($edit_item['name']) : ''; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Price (RM)</label>
                                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $edit_item ? $edit_item['price'] : ''; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <input type="text" name="category" class="form-control" value="<?php echo $edit_item ? htmlspecialchars($edit_item['category']) : ''; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Image URL</label>
                                <input type="url" name="image_url" class="form-control" value="<?php echo $edit_item ? htmlspecialchars($edit_item['image_url']) : 'https://images.unsplash.com/photo-1559742811-822873691df8?w=400'; ?>" required>
                            </div>
                            
                            <?php if($edit_item): ?>
                                <button type="submit" name="update_item" class="btn btn-info text-white w-100 mb-2 fw-bold">Update Item</button>
                                <a href="admin_menu.php" class="btn btn-outline-secondary w-100">Cancel Edit</a>
                            <?php else: ?>
                                <button type="submit" name="add_item" class="btn btn-danger w-100 fw-bold">Add to Menu</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Menu List -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Current Menu</h5>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>Price</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($menu as $item): ?>
                                    <tr>
                                        <td><img src="<?php echo $item['image_url']; ?>" class="food-img" alt="food"></td>
                                        <td class="fw-bold"><?php echo $item['name']; ?></td>
                                        <td class="text-danger fw-bold">RM <?php echo number_format($item['price'], 2); ?></td>
                                        <td>
                                            <!-- EDIT BUTTON -->
                                            <a href="admin_menu.php?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-info" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <!-- DELETE BUTTON -->
                                            <a href="admin_menu.php?delete=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this item?');" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>