<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(home_for($u['role']));
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$back = $_POST['back'] ?? home_for($u['role']);
if (!preg_match('#^[a-z_/]+\.php(\?[a-z0-9=&]*)?$#i', $back)) $back = home_for($u['role']);

$s = db()->prepare('SELECT * FROM bookings WHERE id = ?');
$s->execute([$id]);
$b = $s->fetch();
if (!$b) { flash('Booking not found.', 'err'); redirect($back); }

$allowed = false;
if ($u['role'] === 'admin' && can('bookings.manage') && in_array($status, ['Confirmed', 'Rejected', 'Completed', 'Cancelled'], true)) $allowed = true;
if ($u['role'] === 'staff' && can('bookings.update') && in_array($status, ['Confirmed', 'Completed'], true)) $allowed = true;
if ($u['role'] === 'customer' && can('bookings.own') && (int)$b['customer_id'] === (int)$u['id'] && $status === 'Cancelled' && $b['status'] === 'Pending') $allowed = true;

if (!$allowed) redirect('403.php');
db()->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$status, $id]);
flash($b['ref_id'] . ' marked as ' . $status . '.');
redirect($back);
