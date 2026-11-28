<?php
require_once __DIR__ . '/../includes/functions.php';
require_perm('reports');
$status = db()->query('SELECT status, COUNT(*) n FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$total = array_sum($status) ?: 1;
$rev = db()->query("SELECT COALESCE(SUM(b.pax * p.price_per_pax),0) FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.status IN ('Confirmed','Completed')")->fetchColumn();
$pend = db()->query("SELECT COALESCE(SUM(b.pax * p.price_per_pax),0) FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.status = 'Pending'")->fetchColumn();
$byType = db()->query("SELECT p.event_type, COUNT(*) n, COALESCE(SUM(b.pax * p.price_per_pax),0) amt FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.status NOT IN ('Rejected','Cancelled') GROUP BY p.event_type ORDER BY amt DESC")->fetchAll();
page_start('Reports');
?>
<div class="stats">
  <div class="stat"><i class="si">💰</i><span>Confirmed &amp; Completed Revenue</span><b><?= peso($rev) ?></b></div>
  <div class="stat"><i class="si">⏳</i><span>Pending Value</span><b><?= peso($pend) ?></b></div>
  <div class="stat"><i class="si">📋</i><span>Total Bookings</span><b><?= (int)array_sum($status) ?></b></div>
</div>
<div class="panel"><h3>Bookings by Status</h3><div class="pad">
<?php foreach (['Pending', 'Confirmed', 'Completed', 'Rejected', 'Cancelled'] as $s): $n = (int)($status[$s] ?? 0); ?>
  <p><?= badge($s) ?> <b><?= $n ?></b></p><div class="bar"><i style="width:<?= round($n / $total * 100) ?>%"></i></div>
<?php endforeach; ?>
</div></div>
<div class="panel"><h3>Revenue by Event Type</h3><div class="tw"><table>
  <tr><th>Event Type</th><th>Bookings</th><th>Estimated Amount</th></tr>
  <?php foreach ($byType as $r): ?><tr><td><?= e($r['event_type']) ?></td><td><?= (int)$r['n'] ?></td><td><?= peso($r['amt']) ?></td></tr><?php endforeach; ?>
  <?php if (!$byType): ?><tr><td colspan="3" class="muted">No data.</td></tr><?php endif; ?>
</table></div></div>
<?php page_end();
