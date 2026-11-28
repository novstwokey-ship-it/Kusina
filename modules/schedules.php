<?php
require_once __DIR__ . '/../includes/functions.php';
require_perm('schedules');
$rows = db()->query("SELECT b.*, u.full_name, u.contact, p.name pkg, p.event_type FROM bookings b JOIN users u ON u.id=b.customer_id JOIN packages p ON p.id=b.package_id WHERE b.status = 'Confirmed' ORDER BY b.event_date")->fetchAll();
$byDay = [];
foreach ($rows as $r) $byDay[date('Y-m-d', strtotime($r['event_date']))][] = $r;
page_start('Event Schedules');
?>
<?php foreach ($byDay as $day => $items): ?>
<div class="panel"><h3><?= e(date('l, F j, Y', strtotime($day))) ?></h3><div class="tw"><table>
  <tr><th>Time</th><th>Ref ID</th><th>Customer</th><th>Event &amp; Package</th><th>Guests</th><th>Venue</th></tr>
  <?php foreach ($items as $r): ?>
  <tr><td><b><?= e(date('h:i A', strtotime($r['event_date']))) ?></b></td><td class="mono"><?= e($r['ref_id']) ?></td><td><?= e($r['full_name']) ?><br><small class="muted"><?= e($r['contact']) ?></small></td><td><?= e($r['event_type']) ?> · <?= e($r['pkg']) ?></td><td><?= (int)$r['pax'] ?></td><td><?= e($r['venue']) ?></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php endforeach; if (!$byDay): ?><div class="panel"><div class="pad muted">No confirmed events scheduled.</div></div><?php endif;
page_end();
