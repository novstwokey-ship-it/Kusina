<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('admin');
$c = db()->query("SELECT COUNT(*) total, SUM(status='Pending') pending, SUM(status='Confirmed') confirmed, SUM(status='Completed') completed FROM bookings")->fetch();
$cust = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$recent = db()->query("SELECT b.*, u.full_name, p.name pkg, p.event_type FROM bookings b JOIN users u ON u.id=b.customer_id JOIN packages p ON p.id=b.package_id ORDER BY b.created_at DESC, b.id DESC LIMIT 8")->fetchAll();
page_start('Dashboard Overview', '<a class="btn" href="' . url('modules/booking_new.php') . '">+ New Booking</a>');
?>
<?php hero('👨‍🍳', 'Mabuhay, ' . explode(' ', $u['full_name'])[0] . '!', 'Here is what is cooking today: new requests, confirmed feasts and everything in between.'); ?>
<div class="stats">
  <div class="stat"><i class="si">📋</i><span>Total Bookings</span><b><?= (int)$c['total'] ?></b></div>
  <div class="stat"><i class="si">⏳</i><span>Pending Bookings</span><b><?= (int)$c['pending'] ?></b></div>
  <div class="stat"><i class="si">✅</i><span>Confirmed Bookings</span><b><?= (int)$c['confirmed'] ?></b></div>
  <div class="stat"><i class="si">🎉</i><span>Completed Events</span><b><?= (int)$c['completed'] ?></b></div>
  <div class="stat"><i class="si">👥</i><span>Registered Customers</span><b><?= $cust ?></b></div>
</div>
<div class="panel">
  <h3>Recent Booking Requests <a class="btn btn-sm btn-o" href="<?= url('modules/bookings.php') ?>">Manage All</a></h3>
  <div class="tw"><table>
    <tr><th>Ref ID</th><th>Customer</th><th>Event &amp; Package</th><th>Schedule</th><th>Status</th><th>Quick Action</th></tr>
    <?php foreach ($recent as $r): ?>
    <tr>
      <td class="mono"><?= e($r['ref_id']) ?></td><td><b><?= e($r['full_name']) ?></b></td>
      <td><?= e($r['event_type']) ?> · <?= e($r['pkg']) ?></td>
      <td><?= e(date('Y-m-d · h:i A', strtotime($r['event_date']))) ?></td><td><?= badge($r['status']) ?></td>
      <td><?php if ($r['status'] === 'Pending'): ?>
        <form class="inline" method="post" action="<?= url('modules/booking_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="admin/index.php"><button class="btn btn-sm" name="status" value="Confirmed">Approve</button> <button class="btn btn-sm btn-o" name="status" value="Rejected">Reject</button></form>
      <?php else: ?><span class="muted">Reviewed</span><?php endif; ?></td>
    </tr>
    <?php endforeach; if (!$recent): ?><tr><td colspan="6" class="muted">No bookings yet.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end();
