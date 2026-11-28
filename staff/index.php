<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('staff');
$c = db()->query("SELECT SUM(status='Pending') pending, SUM(status='Confirmed') confirmed, SUM(status='Completed') completed FROM bookings")->fetch();
$up = db()->query("SELECT b.*, u.full_name, p.name pkg FROM bookings b JOIN users u ON u.id=b.customer_id JOIN packages p ON p.id=b.package_id WHERE b.status IN ('Pending','Confirmed') AND b.event_date >= CURDATE() ORDER BY b.event_date LIMIT 8")->fetchAll();
page_start('Staff Dashboard');
?>
<?php hero('🍳', 'Kumusta, ' . explode(' ', $u['full_name'])[0] . '!', 'Your kitchen and event line-up for the days ahead, all in one place.'); ?>
<div class="stats">
  <div class="stat"><i class="si">⏳</i><span>Awaiting Confirmation</span><b><?= (int)$c['pending'] ?></b></div>
  <div class="stat"><i class="si">✅</i><span>Confirmed Events</span><b><?= (int)$c['confirmed'] ?></b></div>
  <div class="stat"><i class="si">🎉</i><span>Completed Events</span><b><?= (int)$c['completed'] ?></b></div>
</div>
<div class="panel">
  <h3>Upcoming Events <a class="btn btn-sm btn-o" href="<?= url('modules/schedules.php') ?>">Full Schedule</a></h3>
  <div class="tw"><table>
    <tr><th>Ref ID</th><th>Customer</th><th>Package</th><th>Date &amp; Time</th><th>Guests</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($up as $r): ?>
    <tr>
      <td class="mono"><?= e($r['ref_id']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['pkg']) ?></td>
      <td><?= e(date('M d, Y · h:i A', strtotime($r['event_date']))) ?></td><td><?= (int)$r['pax'] ?></td><td><?= badge($r['status']) ?></td>
      <td><form class="inline" method="post" action="<?= url('modules/booking_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="staff/index.php">
        <?php if ($r['status'] === 'Pending'): ?><button class="btn btn-sm" name="status" value="Confirmed">Confirm</button><?php else: ?><button class="btn btn-sm btn-o" name="status" value="Completed">Mark Done</button><?php endif; ?></form></td>
    </tr>
    <?php endforeach; if (!$up): ?><tr><td colspan="7" class="muted">No upcoming events.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end();
