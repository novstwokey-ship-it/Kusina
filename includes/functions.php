<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('Database connection failed. Check config.php.');
        }
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(419);
        exit('Invalid or expired form. Go back and try again.');
    }
}

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

const PERMISSIONS = [
    'admin' => ['dashboard', 'bookings.view', 'bookings.manage', 'bookings.create', 'customers', 'packages.view', 'packages.manage', 'schedules', 'reports', 'users'],
    'staff' => ['dashboard', 'bookings.view', 'bookings.update', 'schedules', 'packages.view'],
    'customer' => ['dashboard', 'packages.view', 'bookings.create', 'bookings.own'],
];

function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $u = false;
    if ($u === false) {
        $s = db()->prepare('SELECT id, full_name, email, contact, customer_type, role, status FROM users WHERE id = ?');
        $s->execute([$_SESSION['uid']]);
        $u = $s->fetch() ?: null;
        if (!$u || $u['status'] !== 'active') { $_SESSION = []; $u = null; }
    }
    return $u;
}
function can(string $perm): bool {
    $u = user();
    return $u && in_array($perm, PERMISSIONS[$u['role']] ?? [], true);
}
function home_for(string $role): string { return $role . '/index.php'; }
function require_login(): array {
    $u = user();
    if (!$u) { flash('Please sign in to continue.', 'err'); redirect('login.php'); }
    return $u;
}
function require_perm(string $perm): array {
    $u = require_login();
    if (!can($perm)) redirect('403.php');
    return $u;
}
function require_role(string $role): array {
    $u = require_login();
    if ($u['role'] !== $role) redirect('403.php');
    return $u;
}

function pkg_icon(string $type): string {
    $t = strtolower($type);
    foreach (['wedding' => '💒', 'corporate' => '💼', 'birthday' => '🎂', 'reunion' => '👨‍👩‍👧‍👦', 'debut' => '👗', 'christening' => '🕊️', 'baptism' => '🕊️', 'anniversary' => '🥂'] as $k => $i) if (strpos($t, $k) !== false) return $i;
    return '🍽️';
}
function hero(string $emoji, string $title, string $text): void {
    echo '<div class="hero"><h2>' . e($title) . '</h2><p>' . e($text) . '</p><span class="em">' . $emoji . '</span><span class="em2">✨</span><span class="em3">🍴</span></div>';
}
function peso($n): string { return '₱' . number_format((float)$n, 2); }
function badge(string $s): string {
    $c = ['Confirmed' => 'b-ok', 'Pending' => 'b-wait', 'Completed' => 'b-done', 'Rejected' => 'b-bad', 'Cancelled' => 'b-bad'][$s] ?? 'b-wait';
    return '<span class="badge ' . $c . '">' . e($s) . '</span>';
}
function next_ref(): string {
    $n = (int)db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn() + 1;
    do {
        $ref = sprintf('BK-%s-%03d', date('Y'), $n++);
        $s = db()->prepare('SELECT 1 FROM bookings WHERE ref_id = ?');
        $s->execute([$ref]);
    } while ($s->fetch());
    return $ref;
}

function nav_items(string $role): array {
    $all = [
        'admin' => [['Overview', 'admin/index.php', 'dashboard'], ['Bookings', 'modules/bookings.php', 'bookings.view'], ['Customers', 'modules/customers.php', 'customers'], ['Packages', 'modules/packages.php', 'packages.view'], ['Schedules', 'modules/schedules.php', 'schedules'], ['Reports', 'modules/reports.php', 'reports'], ['User Accounts', 'modules/users.php', 'users']],
        'staff' => [['Overview', 'staff/index.php', 'dashboard'], ['Bookings', 'modules/bookings.php', 'bookings.view'], ['Packages', 'modules/packages.php', 'packages.view'], ['Schedules', 'modules/schedules.php', 'schedules']],
        'customer' => [['Overview', 'customer/index.php', 'dashboard'], ['Packages', 'modules/packages.php', 'packages.view'], ['New Booking', 'modules/booking_new.php', 'bookings.create'], ['My Bookings', 'modules/my_bookings.php', 'bookings.own']],
    ];
    return $all[$role];
}

function page_start(string $title, string $action = ''): void {
    $u = require_login();
    $cur = basename($_SERVER['SCRIPT_NAME']);
    $roleLabel = ['admin' => 'Administrator', 'staff' => 'Staff', 'customer' => 'Customer'][$u['role']];
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lato:wght@400;700&display=swap">
<link rel="stylesheet" href="<?= url('assets/style.css') ?>"><script src="<?= url('assets/app.js') ?>" defer></script></head><body>
<div class="deco"><span style="left:6%;top:14%;font-size:54px">🍲</span><span style="right:8%;top:22%;font-size:46px;animation-delay:1s">🥘</span><span style="left:42%;bottom:10%;font-size:50px;animation-delay:2s">🍰</span><span style="right:22%;bottom:18%;font-size:44px;animation-delay:3s">🍗</span><span style="left:70%;top:60%;font-size:40px;animation-delay:1.5s">🥂</span></div>
<div class="shell">
<aside class="side">
  <div class="brand"><span class="logo">🍴</span><div><b><?= e(APP_NAME) ?></b><small>Mabuhay, <?= e($roleLabel) ?></small></div></div>
  <nav><?php foreach (nav_items($u['role']) as [$label, $path, $perm]): if (!can($perm)) continue; ?>
    <a href="<?= url($path) ?>" class="<?= basename($path) === $cur ? 'active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?></nav>
  <div class="me"><span class="av"><?= e(strtoupper(substr($u['full_name'], 0, 1))) ?></span><div><b><?= e($u['full_name']) ?></b><small><?= e($roleLabel) ?></small></div>
    <a class="out" href="<?= url('logout.php') ?>" title="Sign out">⎋</a></div>
</aside>
<main class="main">
<header class="top"><h1><?= e($title) ?></h1><?= $action ?></header>
<section class="content">
<?php if ($f = flash()): ?><div class="alert <?= $f[1] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($f[0]) ?></div><?php endif;
}

function page_end(): void { ?></section></main></div></body></html><?php }

function auth_start(string $subtitle): void { ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lato:wght@400;700&display=swap">
<link rel="stylesheet" href="<?= url('assets/style.css') ?>"><script src="<?= url('assets/app.js') ?>" defer></script></head><body class="auth-bg">
<div class="floaters"><?php foreach (['🍲','🍗','🥘','🍰','🍤','🍛','🧁','🥂','🍢','🍜'] as $i => $em): ?><span style="--x:<?= 4 + $i * 10 ?>%;--s:<?= 28 + ($i % 4) * 10 ?>px;--d:<?= 11 + ($i % 5) * 3 ?>s;--l:-<?= $i * 1.7 ?>s"><?= $em ?></span><?php endforeach; ?></div>
<div class="auth-card">
<div class="auth-head"><span class="logo big">🍴</span><h2><?= e(APP_NAME) ?></h2><p><?= e($subtitle) ?></p><span class="tag">Handaan para sa bawat okasyon</span></div>
<div class="auth-body">
<?php if ($f = flash()): ?><div class="alert <?= $f[1] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($f[0]) ?></div><?php endif;
}
function auth_end(): void { ?></div></div></body></html><?php }
