<?php
require_once 'qr_config.php';
$base = site_base_url();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Table QR Codes - Sofia Seafood</title><style>body{font-family:Arial,sans-serif;margin:25px;color:#222}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px}.item{border:1px solid #ddd;border-radius:12px;padding:15px;text-align:center;break-inside:avoid}.item img{width:170px;height:170px}.muted{color:#666;font-size:13px}@media print{button{display:none}.item{border:1px solid #999}}</style></head><body><h1>Sofia Seafood – Table QR Codes</h1><p class="muted">Print this page and place each QR code on its matching table.</p><button onclick="window.print()">Print QR Codes</button><div class="grid">
<?php for($n=1;$n<=12;$n++): $url=$base.'/menu.php?table='.$n; $qr='https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='.rawurlencode($url); ?>
<div class="item"><h2>Table <?php echo $n; ?></h2><img src="<?php echo htmlspecialchars($qr,ENT_QUOTES); ?>" alt="QR Table <?php echo $n; ?>"><div class="muted">Scan to view menu and order</div></div>
<?php endfor; ?></div></body></html>
