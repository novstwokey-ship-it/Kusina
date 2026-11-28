<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_perm('packages.view');
$manage = can('packages.manage');
$errors = [];

if ($manage && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'add') {
        $n = trim($_POST['name'] ?? ''); $t = trim($_POST['event_type'] ?? ''); $d = trim($_POST['description'] ?? '');
        $pr = $_POST['price_per_pax'] ?? ''; $m = $_POST['min_pax'] ?? '';
        if ($n === '' || $t === '' || !is_numeric($pr) || $pr <= 0 || !ctype_digit((string)$m) || $m < 1) {
            flash('Fill in the name, event type, a valid price and minimum guests.', 'err');
        } else {
            db()->prepare('INSERT INTO packages (name, event_type, description, price_per_pax, min_pax) VALUES (?,?,?,?,?)')->execute([$n, $t, $d, $pr, (int)$m]);
            flash('Package added.');
        }
    } elseif ($act === 'toggle') {
        db()->prepare('UPDATE packages SET active = 1 - active WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('Package availability updated.');
    }
    redirect('modules/packages.php');
}
$rows = db()->query('SELECT * FROM packages ' . ($manage ? '' : 'WHERE active = 1 ') . 'ORDER BY event_type, name')->fetchAll();
page_start('Packages');
?>
<div class="pk">
<?php foreach ($rows as $p): ?>
  <div class="c">
    <div class="ic"><?= pkg_icon($p['event_type']) ?></div>
    <small class="muted"><?= e($p['event_type']) ?><?= $p['active'] ? '' : ' · Unavailable' ?></small>
    <h3><?= e($p['name']) ?></h3>
    <p class="muted"><?= e($p['description']) ?></p>
    <div class="price"><?= peso($p['price_per_pax']) ?> <small class="muted">/ pax · min <?= (int)$p['min_pax'] ?></small></div>
    <?php if (can('bookings.create') && $u['role'] === 'customer' && $p['active']): ?><p><a class="btn btn-sm" href="<?= url('modules/booking_new.php?package=' . (int)$p['id']) ?>">Book this package</a></p><?php endif; ?>
    <?php if ($manage): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-o"><?= $p['active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php if ($manage): ?>
<div class="panel" style="margin-top:20px"><h3>Add Package</h3><div class="pad"><form class="form" method="post">
  <?= csrf_field() ?><input type="hidden" name="act" value="add">
  <div class="row"><div class="fg"><label>Package Name</label><input name="name" required></div><div class="fg"><label>Event Type</label><input name="event_type" required></div></div>
  <div class="fg"><label>Description</label><textarea name="description" rows="2"></textarea></div>
  <div class="row"><div class="fg"><label>Price per Pax (₱)</label><input type="number" step="0.01" min="1" name="price_per_pax" required></div><div class="fg"><label>Minimum Guests</label><input type="number" min="1" name="min_pax" value="20" required></div></div>
  <button class="btn">Add Package</button>
</form></div></div>
<?php endif;
page_end();
