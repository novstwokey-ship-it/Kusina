<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('customer');
$s = db()->prepare("SELECT b.*, p.name pkg FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.customer_id = ? ORDER BY b.event_date DESC LIMIT 5");
$s->execute([$u['id']]);
$mine = $s->fetchAll();
$t = db()->prepare("SELECT COUNT(*) total, SUM(status='Pending') pending, SUM(status='Confirmed') confirmed FROM bookings WHERE customer_id = ?");
$t->execute([$u['id']]);
$c = $t->fetch();
page_start('Welcome, ' . explode(' ', $u['full_name'])[0], '<a class="btn" href="' . url('modules/booking_new.php') . '">+ Book an Event</a>');
?>
<?php hero('🎉', 'Let us plan your celebration!', 'Browse our packages, book your date and track every request right here.'); ?>
<div class="stats">
  <div class="stat"><i class="si">📋</i><span>My Bookings</span><b><?= (int)$c['total'] ?></b></div>
  <div class="stat"><i class="si">⏳</i><span>Pending</span><b><?= (int)$c['pending'] ?></b></div>
  <div class="stat"><i class="si">✅</i><span>Confirmed</span><b><?= (int)$c['confirmed'] ?></b></div>
</div>
<div class="panel">
  <h3>My Recent Bookings <a class="btn btn-sm btn-o" href="<?= url('modules/my_bookings.php') ?>">View All</a></h3>
  <div class="tw"><table>
    <tr><th>Ref ID</th><th>Package</th><th>Schedule</th><th>Guests</th><th>Status</th></tr>
    <?php foreach ($mine as $r): ?>
    <tr><td class="mono"><?= e($r['ref_id']) ?></td><td><?= e($r['pkg']) ?></td><td><?= e(date('M d, Y · h:i A', strtotime($r['event_date']))) ?></td><td><?= (int)$r['pax'] ?></td><td><?= badge($r['status']) ?></td></tr>
    <?php endforeach; if (!$mine): ?><tr><td colspan="5" class="muted">You have no bookings yet. Browse our packages and book your first event.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end();
