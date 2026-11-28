<?php
require_once __DIR__ . '/../includes/functions.php';
require_perm('customers');
$rows = db()->query("SELECT u.*, COUNT(b.id) bookings FROM users u LEFT JOIN bookings b ON b.customer_id = u.id WHERE u.role = 'customer' GROUP BY u.id ORDER BY u.full_name")->fetchAll();
page_start('Customers');
?>
<div class="panel"><div class="tw"><table>
  <tr><th>Name</th><th>Type</th><th>Contact</th><th>Email</th><th>Bookings</th><th>Status</th><th>Registered</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><b><?= e($r['full_name']) ?></b></td><td><?= e($r['customer_type']) ?></td><td><?= e($r['contact']) ?></td><td><?= e($r['email']) ?></td><td><?= (int)$r['bookings'] ?></td><td><?= badge($r['status'] === 'active' ? 'Confirmed' : 'Cancelled') ?></td><td><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">No customers yet.</td></tr><?php endif; ?>
</table></div></div>
<?php page_end();
