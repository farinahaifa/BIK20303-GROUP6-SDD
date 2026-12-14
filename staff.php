<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'kitchen'], true)) {
    header('Location: login.php');
    exit;
}

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($orderId > 0 && $action === 'settle_cash') {
        $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'Paid' WHERE id = ? AND payment_method = 'Cash' AND payment_status <> 'Paid'");
        $stmt->execute([$orderId]);
        $message = $stmt->rowCount() ? "Payment for Order #{$orderId} has been settled." : "No unpaid cash payment was found for Order #{$orderId}.";
    } elseif ($orderId > 0 && $action === 'complete_order') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Completed' WHERE id = ? AND status = 'Ready' AND payment_status = 'Paid'");
        $stmt->execute([$orderId]);
        $message = $stmt->rowCount() ? "Order #{$orderId} has been confirmed as completed." : "Order can only be completed when it is Ready and payment is Paid.";
        if (!$stmt->rowCount()) $error = $message;
    } else {
        $error = 'Invalid staff action.';
    }
}

$filter = $_GET['payment'] ?? 'All';
if (!in_array($filter, ['All', 'Paid', 'Unpaid'], true)) $filter = 'All';
$sql = "SELECT o.* FROM orders o";
$params = [];
if ($filter !== 'All') { $sql .= " WHERE o.payment_status = ?"; $params[] = $filter; }
$sql .= " ORDER BY FIELD(o.status,'Pending','Preparing','Ready','Completed'), o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Order & Payment Desk | Sofia Seafood</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f7f5ef;color:#243a34;font-family:Arial,sans-serif}.top{background:#102e2b;color:#f1d5a3;padding:20px 4%;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}.top a{color:#f1d5a3;text-decoration:none;margin-left:16px}.wrap{max-width:1250px;margin:32px auto;padding:0 18px}.card{border:0;border-radius:14px;box-shadow:0 5px 20px #183d3810}.pill{display:inline-block;padding:5px 10px;border-radius:20px;background:#eee;font-size:12px;font-weight:700}.paid{background:#dff2e4;color:#21613a}.unpaid{background:#fff0d9;color:#895a13}.items{font-size:14px;color:#65736d}.btn-darkgreen{background:#102e2b;color:#fff}.btn-darkgreen:hover{background:#c69b55;color:#102e2b}.smallmuted{font-size:13px;color:#748078}
</style></head><body>
<header class="top"><div><strong>SOFIA SEAFOOD</strong><div class="smallmuted" style="color:#d7ded9">Staff Order &amp; Payment Desk</div></div><div>Welcome, <?=e($_SESSION['username'] ?? 'Staff')?> <a href="kitchen.php">Kitchen Display</a><a href="admin.php">Admin</a><a href="logout.php">Logout</a></div></header>
<main class="wrap"><div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4"><div><h2 class="fw-bold">Staff Interface</h2><p class="text-secondary mb-0">Review customer orders, check bills, settle cash payments and confirm completed orders.</p></div><form method="get" class="d-flex gap-2"><select name="payment" class="form-select"><option <?= $filter==='All'?'selected':'' ?>>All</option><option <?= $filter==='Paid'?'selected':'' ?>>Paid</option><option <?= $filter==='Unpaid'?'selected':'' ?>>Unpaid</option></select><button class="btn btn-darkgreen">Filter</button><a href="staff.php" class="btn btn-outline-secondary">Refresh</a></form></div>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<?php if(!$orders):?><div class="card p-4 text-center">No orders found.</div><?php endif;?>
<?php foreach($orders as $order): $itemStmt=$pdo->prepare("SELECT m.name, oi.quantity, oi.price FROM order_items oi LEFT JOIN menu m ON m.id=oi.menu_id WHERE oi.order_id=?");$itemStmt->execute([$order['id']]);$items=$itemStmt->fetchAll(PDO::FETCH_ASSOC);?>
<section class="card p-4 mb-3"><div class="d-flex justify-content-between flex-wrap gap-2"><div><h5 class="fw-bold mb-1">Order #<?= (int)$order['id']?> <span class="pill ms-1"><?=e($order['status'])?></span></h5><div class="smallmuted">Table <?=e($order['table_no'])?> · <?=e(date('d M Y, h:i A',strtotime($order['created_at'])))?></div></div><div class="text-end"><div class="smallmuted">Total bill</div><div class="fs-4 fw-bold">RM <?=number_format((float)$order['total_amount'],2)?></div></div></div>
<hr><div class="row g-3"><div class="col-md-7"><strong>Ordered Items</strong><div class="items mt-2"><?php foreach($items as $item):?><div class="d-flex justify-content-between py-1"><span><?=e($item['name'] ?? 'Unavailable item')?> × <?= (int)$item['quantity']?></span><span>RM <?=number_format((float)$item['price']*(int)$item['quantity'],2)?></span></div><?php endforeach;?></div></div><div class="col-md-5"><strong>Payment Details</strong><div class="mt-2">Method: <b><?=e($order['payment_method'] ?: 'Not selected')?></b></div><div class="mt-1">Status: <span class="pill <?=$order['payment_status']==='Paid'?'paid':'unpaid'?>"><?=e($order['payment_status'] ?: 'Unpaid')?></span></div><div class="d-flex flex-wrap gap-2 mt-3"><a class="btn btn-outline-secondary btn-sm" href="receipt.php?order_id=<?=(int)$order['id']?>" target="_blank">View Receipt</a>
<?php if($order['payment_method']==='Cash' && $order['payment_status']!=='Paid'):?><form method="post"><input type="hidden" name="order_id" value="<?=(int)$order['id']?>"><input type="hidden" name="action" value="settle_cash"><button class="btn btn-success btn-sm">Confirm Cash Received</button></form><?php endif;?>
<?php if($order['status']==='Ready' && $order['payment_status']==='Paid'):?><form method="post" onsubmit="return confirm('Confirm this order is completed?')"><input type="hidden" name="order_id" value="<?=(int)$order['id']?>"><input type="hidden" name="action" value="complete_order"><button class="btn btn-darkgreen btn-sm">Confirm Order Completed</button></form><?php endif;?></div></div></div></section>
<?php endforeach;?></main></body></html>
