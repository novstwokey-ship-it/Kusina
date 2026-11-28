<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_perm('bookings.own');
$s = db()->prepare("SELECT b.*, p.name pkg, p.event_type, p.price_per_pax FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.customer_id = ? ORDER BY b.event_date DESC");
$s->execute([$u['id']]);
$rows = $s->fetchAll();
page_start('My Bookings', '<a class="btn" href="' . url('modules/booking_new.php') . '">+ New Booking</a>');
?>
<div class="panel"><div class="tw"><table>
  <tr><th>Ref ID</th><th>Event &amp; Package</th><th>Schedule</th><th>Guests</th><th>Est. Total</th><th>Venue</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td class="mono"><?= e($r['ref_id']) ?></td><td><?= e($r['event_type']) ?> · <?= e($r['pkg']) ?></td><td><?= e(date('M d, Y · h:i A', strtotime($r['event_date']))) ?></td><td><?= (int)$r['pax'] ?></td><td><?= peso($r['pax'] * $r['price_per_pax']) ?></td><td><?= e($r['venue']) ?></td><td><?= badge($r['status']) ?></td>
    <td><?php if ($r['status'] === 'Pending'): ?><form class="inline" method="post" action="<?= url('modules/booking_action.php') ?>" onsubmit="return confirm('Cancel this booking request?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="modules/my_bookings.php"><button class="btn btn-sm btn-d" name="status" value="Cancelled">Cancel</button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted">No bookings yet.</td></tr><?php endif; ?>
</table></div></div>
<?php page_end();
