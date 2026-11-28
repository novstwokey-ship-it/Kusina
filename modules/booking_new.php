<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_perm('bookings.create');
$isAdmin = $u['role'] === 'admin';
$packages = db()->query('SELECT * FROM packages WHERE active = 1 ORDER BY name')->fetchAll();
$customers = $isAdmin ? db()->query("SELECT id, full_name FROM users WHERE role='customer' AND status='active' ORDER BY full_name")->fetchAll() : [];
$errors = [];
$v = ['customer_id' => '', 'package_id' => $_GET['package'] ?? '', 'event_date' => '', 'event_time' => '18:00', 'pax' => '', 'venue' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $cid = $isAdmin ? (int)$v['customer_id'] : (int)$u['id'];
    $pkg = null;
    foreach ($packages as $p) if ((int)$p['id'] === (int)$v['package_id']) $pkg = $p;
    if ($isAdmin) {
        $s = db()->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'customer'");
        $s->execute([$cid]);
        if (!$s->fetch()) $errors['customer_id'] = 'Select a customer.';
    }
    if (!$pkg) $errors['package_id'] = 'Select a package.';
    $dt = DateTime::createFromFormat('Y-m-d H:i', $v['event_date'] . ' ' . $v['event_time']);
    if (!$dt || $dt <= new DateTime('+1 day')) $errors['event_date'] = 'Choose a valid event date at least 1 day from today.';
    if (!ctype_digit($v['pax']) || (int)$v['pax'] < 1 || (int)$v['pax'] > 5000) $errors['pax'] = 'Enter the number of guests.';
    elseif ($pkg && (int)$v['pax'] < (int)$pkg['min_pax']) $errors['pax'] = 'This package requires at least ' . (int)$pkg['min_pax'] . ' guests.';
    if (strlen($v['venue']) < 3 || strlen($v['venue']) > 160) $errors['venue'] = 'Enter the event venue.';
    if (strlen($v['notes']) > 500) $errors['notes'] = 'Notes are too long (max 500 characters).';

    if (!$errors) {
        $status = $isAdmin ? 'Confirmed' : 'Pending';
        db()->prepare('INSERT INTO bookings (ref_id, customer_id, package_id, event_date, pax, venue, notes, status) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([next_ref(), $cid, $pkg['id'], $dt->format('Y-m-d H:i:s'), (int)$v['pax'], $v['venue'], $v['notes'], $status]);
        flash($isAdmin ? 'Booking created and confirmed.' : 'Booking request submitted. We will confirm it shortly.');
        redirect($isAdmin ? 'modules/bookings.php' : 'modules/my_bookings.php');
    }
}
function fe2(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : ''; }
page_start('New Booking');
?>
<div class="panel"><div class="pad"><form class="form" method="post" novalidate>
  <?= csrf_field() ?>
  <?php if ($isAdmin): ?>
  <div class="fg"><label>Customer *</label><select name="customer_id"><option value="">Select customer</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$v['customer_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?></option><?php endforeach; ?></select><?= fe2($errors, 'customer_id') ?></div>
  <?php endif; ?>
  <div class="fg"><label>Package *</label><select name="package_id"><option value="">Select package</option><?php foreach ($packages as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$v['package_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['event_type'] . ' · ' . $p['name'] . ' (' . peso($p['price_per_pax']) . '/pax, min ' . $p['min_pax'] . ')') ?></option><?php endforeach; ?></select><?= fe2($errors, 'package_id') ?></div>
  <div class="row">
    <div class="fg"><label>Event Date *</label><input type="date" name="event_date" value="<?= e($v['event_date']) ?>"><?= fe2($errors, 'event_date') ?></div>
    <div class="fg"><label>Event Time *</label><input type="time" name="event_time" value="<?= e($v['event_time']) ?>"></div>
  </div>
  <div class="row">
    <div class="fg"><label>Number of Guests *</label><input type="number" name="pax" value="<?= e($v['pax']) ?>" min="1"><?= fe2($errors, 'pax') ?></div>
    <div class="fg"><label>Venue *</label><input name="venue" value="<?= e($v['venue']) ?>"><?= fe2($errors, 'venue') ?></div>
  </div>
  <div class="fg"><label>Notes</label><textarea name="notes" rows="3"><?= e($v['notes']) ?></textarea><?= fe2($errors, 'notes') ?></div>
  <button class="btn" type="submit"><?= $isAdmin ? 'Create Booking' : 'Submit Booking Request' ?></button>
</form></div></div>
<?php page_end();
