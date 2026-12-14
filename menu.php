
<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Table number
$table_no = isset($_GET['table'])
    ? (int) $_GET['table']
    : (int) ($_SESSION['table_no'] ?? 1);

if ($table_no < 1) {
    $table_no = 1;
}

$_SESSION['table_no'] = $table_no;

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Add item
    if ($action === 'add') {
        $item_id = (int) ($_POST['menu_id'] ?? 0);

        $stmt = $pdo->prepare("SELECT id FROM menu WHERE id = ?");
        $stmt->execute([$item_id]);

        if ($stmt->fetch()) {
            if (!isset($_SESSION['cart'][$item_id])) {
                $_SESSION['cart'][$item_id] = 0;
            }

            $_SESSION['cart'][$item_id]++;
        }

        header("Location: menu.php?table=" . $table_no);
        exit;
    }

    // Update quantity
    if ($action === 'update') {
        $item_id = (int) ($_POST['menu_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$item_id]);
        } else {
            $_SESSION['cart'][$item_id] = min($quantity, 99);
        }

        header("Location: menu.php?table=" . $table_no);
        exit;
    }

    // Remove item
    if ($action === 'remove') {
        $item_id = (int) ($_POST['menu_id'] ?? 0);
        unset($_SESSION['cart'][$item_id]);

        header("Location: menu.php?table=" . $table_no);
        exit;
    }

    // Checkout
    if ($action === 'checkout') {

        if (empty($_SESSION['cart'])) {
            $message = "Your cart is empty.";
        } else {
            try {
                $pdo->beginTransaction();

                $total = 0;
                $cart_items = [];

                $stmt = $pdo->prepare(
                    "SELECT id, name, price FROM menu WHERE id = ?"
                );

                foreach ($_SESSION['cart'] as $id => $quantity) {
                    $stmt->execute([(int) $id]);
                    $item = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$item) {
                        throw new Exception("A menu item is no longer available.");
                    }

                    $quantity = (int) $quantity;
                    $price = (float) $item['price'];

                    $total += $price * $quantity;

                    $cart_items[] = [
                        'id' => (int) $item['id'],
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }

                $user_id = $_SESSION['user_id'] ?? 1;

                $order_stmt = $pdo->prepare("
                    INSERT INTO orders
                    (user_id, table_no, total_amount, status)
                    VALUES (?, ?, ?, 'Pending')
                ");

                $order_stmt->execute([
                    $user_id,
                    $table_no,
                    $total
                ]);

                $order_id = $pdo->lastInsertId();

                $item_stmt = $pdo->prepare("
                    INSERT INTO order_items
                    (order_id, menu_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");

                foreach ($cart_items as $item) {
                    $item_stmt->execute([
                        $order_id,
                        $item['id'],
                        $item['quantity'],
                        $item['price']
                    ]);
                }

                $pdo->commit();

                $_SESSION['cart'] = [];

                header("Location: payment.php?order_id=" . $order_id);
                exit;

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "Unable to place your order: " . $e->getMessage();

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Retrieve menu items
$stmt = $pdo->query("SELECT * FROM menu ORDER BY category, name");
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retrieve cart details
$cart_details = [];
$cart_total = 0;
$cart_count = 0;

if (!empty($_SESSION['cart'])) {
    $cart_stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ?");

    foreach ($_SESSION['cart'] as $id => $quantity) {
        $cart_stmt->execute([(int) $id]);
        $item = $cart_stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            $item['quantity'] = (int) $quantity;
            $item['subtotal'] = (float) $item['price'] * $item['quantity'];

            $cart_details[] = $item;
            $cart_total += $item['subtotal'];
            $cart_count += $item['quantity'];
        }
    }
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sofia Seafood | Menu</title>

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
header {
    background: var(--dark);
    color: white;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    color: #e6c58d;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 22px;
    font-size: 14px;
    color: #eee5d6;
}

/* BACK TO HOME BUTTON */
.back-home {
    color: #e6c58d;
    text-decoration: none;
    border: 1px solid var(--gold);
    padding: 9px 15px;
    border-radius: 7px;
    transition: .2s;
    white-space: nowrap;
}

.back-home:hover {
    background: var(--gold);
    color: white;
}

/* HERO */
.hero {
    background:
        linear-gradient(120deg, rgba(10,38,34,.88), rgba(16,46,43,.65)),
        url('https://images.unsplash.com/photo-1515003197210-e0cd7184f8b5?auto=format&fit=crop&w=1600&q=85');
    background-size: cover;
    background-position: center;
    padding: 85px 7%;
    color: white;
    min-height: 330px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(38px, 6vw, 58px);
    margin-bottom: 12px;
}

.hero span {
    color: #e8d9c0;
    font-size: 16px;
}

/* MAIN CONTENT */
.container {
    width: 86%;
    max-width: 1250px;
    margin: 45px auto;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    color: var(--dark);
}

.table-label {
    background: #e9e0d0;
    color: var(--dark);
    padding: 10px 17px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
}

.message {
    background: #fff0e8;
    border: 1px solid #efc5b0;
    color: #9b4428;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

/* MENU CARDS */
.menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(245px, 1fr));
    gap: 25px;
}

.menu-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 25px rgba(20,45,38,.07);
    transition: .25s;
}

.menu-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(20,45,38,.12);
}

.menu-image {
    height: 190px;
    background: #e9e5dc;
    overflow: hidden;
}

.menu-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #8a958d;
    font-size: 14px;
}

.menu-info {
    padding: 20px;
}

.category {
    color: var(--gold);
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 1.5px;
    font-weight: 700;
}

.menu-info h3 {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    margin: 9px 0;
    color: var(--dark);
}

.menu-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 18px;
}

.price {
    color: var(--dark);
    font-weight: 700;
    font-size: 18px;
}

.add-btn {
    background: var(--dark);
    color: white;
    border: none;
    padding: 10px 17px;
    border-radius: 7px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 600;
}

.add-btn:hover {
    background: var(--gold);
}

/* CART */
.cart-section {
    margin-top: 60px;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(20,45,38,.06);
}

.cart-section h2 {
    font-family: 'Playfair Display', serif;
    color: var(--dark);
    font-size: 28px;
    margin-bottom: 20px;
}

.cart-empty {
    color: var(--muted);
    padding: 15px 0;
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 17px 0;
    border-bottom: 1px solid #eeeae2;
}

.cart-name {
    font-weight: 600;
}

.cart-sub {
    color: var(--muted);
    font-size: 13px;
    margin-top: 5px;
}

.cart-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-actions input {
    width: 55px;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

.small-btn {
    border: none;
    padding: 8px 11px;
    border-radius: 6px;
    cursor: pointer;
    font-family: inherit;
}

.update-btn {
    background: #e9e0d0;
    color: var(--dark);
}

.remove-btn {
    background: #fbe9e5;
    color: #a34430;
}

.cart-total {
    display: flex;
    justify-content: space-between;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eeeae2;
    font-size: 19px;
    font-weight: 700;
}

.checkout-btn {
    width: 100%;
    margin-top: 22px;
    padding: 15px;
    border: none;
    background: var(--dark);
    color: white;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}

.checkout-btn:hover {
    background: var(--gold);
}

/* FOOTER */
footer {
    background: var(--dark);
    color: #ddd5c6;
    text-align: center;
    padding: 25px;
    margin-top: 70px;
    font-size: 13px;
}

/* MOBILE */
@media (max-width: 600px) {
    header {
        padding: 18px 5%;
        flex-wrap: wrap;
    }

    .header-right {
        flex-wrap: wrap;
        gap: 10px;
        font-size: 12px;
    }

    .container {
        width: 90%;
    }

    .hero {
        padding: 55px 6%;
        min-height: 280px;
    }

    .section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .cart-section {
        padding: 20px;
    }

    .cart-item {
        align-items: flex-start;
        flex-direction: column;
    }

    .cart-actions {
        flex-wrap: wrap;
    }
}
</style>
</head>

<body>

<header>

    <div class="logo">Sofia Seafood</div>

    <div class="header-right">

        <a href="index.php" class="back-home">
            ← Back to Home
        </a>

        <span>
            Table <?php echo e($table_no); ?>
            &nbsp; | &nbsp;
            Cart (<?php echo $cart_count; ?>)
        </span>

    </div>

</header>

<!-- HERO -->
<section class="hero">
    <h1>Discover Our Menu</h1>
    <span>Delicious seafood, prepared with love.</span>
</section>

<main class="container">

    <div class="section-heading">
        <h2>Our Menu</h2>

        <div class="table-label">
            Your Table: <?php echo e($table_no); ?>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message"><?php echo e($message); ?></div>
    <?php endif; ?>

    <!-- MENU ITEMS -->
    <div class="menu-grid">

        <?php if (empty($menu_items)): ?>

            <p>No menu items available at the moment.</p>

        <?php else: ?>

            <?php foreach ($menu_items as $item): ?>

                <div class="menu-card">

                    <div class="menu-image">

                        <?php if (!empty($item['image_url'])): ?>

                            <img
                                src="<?php echo e($item['image_url']); ?>"
                                alt="<?php echo e($item['name']); ?>"
                                onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'no-image\'>Image unavailable</div>';"
                            >

                        <?php else: ?>

                            <div class="no-image">Sofia Seafood</div>

                        <?php endif; ?>

                    </div>

                    <div class="menu-info">

                        <div class="category">
                            <?php echo e($item['category'] ?? 'Seafood'); ?>
                        </div>

                        <h3><?php echo e($item['name']); ?></h3>

                        <div class="menu-bottom">

                            <div class="price">
                                RM <?php echo number_format((float) $item['price'], 2); ?>
                            </div>

                            <form method="POST" action="menu.php?table=<?php echo e($table_no); ?>">

                                <input type="hidden" name="action" value="add">

                                <input type="hidden"
                                       name="menu_id"
                                       value="<?php echo (int) $item['id']; ?>">

                                <button type="submit" class="add-btn">
                                    + Add
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- SHOPPING CART -->
    <section class="cart-section" id="cart">

        <h2>Your Order</h2>

        <?php if (empty($cart_details)): ?>

            <p class="cart-empty">
                Your cart is currently empty. Add something delicious!
            </p>

        <?php else: ?>

            <?php foreach ($cart_details as $item): ?>

                <div class="cart-item">

                    <div>
                        <div class="cart-name">
                            <?php echo e($item['name']); ?>
                        </div>

                        <div class="cart-sub">
                            RM <?php echo number_format((float) $item['price'], 2); ?>
                            each
                        </div>
                    </div>

                    <div class="cart-actions">

                        <form method="POST" action="menu.php?table=<?php echo e($table_no); ?>">

                            <input type="hidden" name="action" value="update">

                            <input type="hidden"
                                   name="menu_id"
                                   value="<?php echo (int) $item['id']; ?>">

                            <input
                                type="number"
                                name="quantity"
                                min="0"
                                max="99"
                                value="<?php echo (int) $item['quantity']; ?>"
                            >

                            <button type="submit" class="small-btn update-btn">
                                Update
                            </button>

                        </form>

                        <form method="POST" action="menu.php?table=<?php echo e($table_no); ?>">

                            <input type="hidden" name="action" value="remove">

                            <input type="hidden"
                                   name="menu_id"
                                   value="<?php echo (int) $item['id']; ?>">

                            <button type="submit" class="small-btn remove-btn">
                                Remove
                            </button>

                        </form>

                        <strong>
                            RM <?php echo number_format($item['subtotal'], 2); ?>
                        </strong>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="cart-total">
                <span>Total Amount</span>
                <span>RM <?php echo number_format($cart_total, 2); ?></span>
            </div>

            <form method="POST" action="menu.php?table=<?php echo e($table_no); ?>">

                <input type="hidden" name="action" value="checkout">

                <button type="submit" class="checkout-btn">
                    Proceed to Payment
                </button>

            </form>

        <?php endif; ?>

    </section>

</main>

<footer>
    © <?php echo date('Y'); ?> Sofia Seafood. All Rights Reserved.
</footer>

</body>
</html>



