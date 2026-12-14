<?php
require_once 'db.php';
$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId <= 0) { http_response_code(400); exit('Invalid order ID.'); }
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) { http_response_code(404); exit('Order not found.'); }
$itemStmt = $pdo->prepare('SELECT m.name, oi.quantity, oi.price FROM order_items oi LEFT JOIN menu m ON m.id = oi.menu_id WHERE oi.order_id = ?');
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
$paymentStatus = $order['payment_status'] ?: 'Unpaid';
$paymentMethod = $order['payment_method'] ?: 'Not selected';
function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Receipt #<?= (int)$orderId?> | Sofia Seafood</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f2ec;color:#263b36;font-family:Arial,sans-serif}.receipt{width:min(680px,calc(100% - 30px));margin:35px auto;background:#fff;padding:38px;border-radius:14px;box-shadow:0 8px 30px #0000000d}.brand{text-align:center;color:#102e2b;font-size:26px;font-weight:800;letter-spacing:1px}.sub{text-align:center;color:#78837c;margin:6px 0 25px}.status{text-align:center;padding:10px;border-radius:8px;background:<?=$paymentStatus==='Paid'?'#e5f3e8':'#fff2dc'?>;font-weight:bold;margin:18px 0}.line{display:flex;justify-content:space-between;gap:15px;padding:11px 0;border-bottom:1px dashed #ddd}.muted{color:#7a857f;font-size:13px}.total{font-size:21px;font-weight:800;border-top:2px solid #102e2b;margin-top:12px;padding-top:15px}.actions{display:flex;gap:10px;justify-content:center;margin-top:25px}.actions a,.actions button{padding:11px 17px;border:0;border-radius:7px;text-decoration:none;background:#102e2b;color:#fff;cursor:pointer}.actions a{background:#c69b55;color:#102e2b}@media print{body{background:#fff}.receipt{box-shadow:none;margin:0 auto}.actions{display:none}}
</style></head><body><main class="receipt"><div class="brand">SOFIA SEAFOOD</div><div class="sub">Digital Order Receipt</div><div class="status">PAYMENT: <?=e(strtoupper($paymentStatus))?></div><div class="line"><span class="muted">Receipt / Order No.</span><b>#<?= (int)$order['id']?></b></div><div class="line"><span class="muted">Table Number</span><b><?=e($order['table_no'])?></b></div><div class="line"><span class="muted">Date &amp; Time</span><b><?=e(date('d M Y, h:i A',strtotime($order['created_at'])))?></b></div><div class="line"><span class="muted">Order Status</span><b><?=e($order['status'])?></b></div><div class="line"><span class="muted">Payment Method</span><b><?=e($paymentMethod)?></b></div><h3>Order Summary</h3><?php foreach($items as $item):?><div class="line"><span><?=e($item['name'] ?? 'Unavailable item')?> × <?= (int)$item['quantity']?></span><b>RM <?=number_format((float)$item['price']*(int)$item['quantity'],2)?></b></div><?php endforeach;?><div class="line total"><span>Total Amount</span><span>RM <?=number_format((float)$order['total_amount'],2)?></span></div><p class="muted" style="text-align:center;margin-top:22px">Thank you for dining with Sofia Seafood.</p><div class="actions"><button onclick="window.print()">Print Receipt</button><a href="track.php?order_id=<?=(int)$order['id']?>">Track Order</a></div></main></body></html>
