<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_perm('bookings.view');
$f = $_GET['status'] ?? 'All';
$statuses = ['All', 'Pending', 'Confirmed', 'Completed', 'Rejected', 'Cancelled'];
if (!in_array($f, $statuses, true)) $f = 'All';
$sql = "SELECT b.*, u.full_name, u.contact, p.name pkg, p.event_type, p.price_per_pax FROM bookings b JOIN users u ON u.id=b.customer_id JOIN packages p ON p.id=b.package_id";
$args = [];
if ($f !== 'All') { $sql .= ' WHERE b.status = ?'; $args[] = $f; }
$s = db()->prepare($sql . ' ORDER BY b.event_date DESC');
$s->execute($args);
$rows = $s->fetchAll();
page_start('Bookings', can('bookings.create') ? '<a class="btn" href="' . url('modules/booking_new.php') . '">+ New Booking</a>' : '');
?>
<div class="filters"><?php foreach ($statuses as $st): ?><a class="<?= $st === $f ? 'on' : '' ?>" href="?status=<?= $st ?>"><?= $st ?></a><?php endforeach; ?></div>
<div class="panel"><div class="tw"><table>
  <tr><th>Ref ID</th><th>Customer</th><th>Event &amp; Package</th><th>Schedule</th><th>Guests</th><th>Est. Total</th><th>Venue</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="mono"><?= e($r['ref_id']) ?></td><td><b><?= e($r['full_name']) ?></b><br><small class="muted"><?= e($r['contact']) ?></small></td>
    <td><?= e($r['event_type']) ?> · <?= e($r['pkg']) ?></td><td><?= e(date('Y-m-d · h:i A', strtotime($r['event_date']))) ?></td>
    <td><?= (int)$r['pax'] ?></td><td><?= peso($r['pax'] * $r['price_per_pax']) ?></td><td><?= e($r['venue']) ?></td><td><?= badge($r['status']) ?></td>
    <td><form class="inline" method="post" action="<?= url('modules/booking_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="modules/bookings.php?status=<?= e($f) ?>">
      <?php if (in_array($r['status'], ['Pending'], true)): ?><button class="btn btn-sm" name="status" value="Confirmed">Confirm</button> <?php endif; ?>
      <?php if ($r['status'] === 'Pending' && can('bookings.manage')): ?><button class="btn btn-sm btn-o" name="status" value="Rejected">Reject</button><?php endif; ?>
      <?php if ($r['status'] === 'Confirmed'): ?><button class="btn btn-sm btn-o" name="status" value="Completed">Mark Completed</button><?php endif; ?>
      <?php if ($r['status'] === 'Confirmed' && can('bookings.manage')): ?><button class="btn btn-sm btn-d" name="status" value="Cancelled">Cancel</button><?php endif; ?>
    </form></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="muted">No bookings found.</td></tr><?php endif; ?>
</table></div></div>
<?php page_end();
