<?php
require_once __DIR__ . '/includes/functions.php';
if ($u = user()) redirect(home_for($u['role']));

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $_SESSION['fails'] = $_SESSION['fails'] ?? 0;
    $_SESSION['lock'] = $_SESSION['lock'] ?? 0;

    if ($_SESSION['lock'] > time()) {
        $error = 'Too many failed attempts. Try again in ' . ($_SESSION['lock'] - time()) . ' seconds.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Enter a valid email address and your password.';
    } else {
        $s = db()->prepare('SELECT id, password_hash, status, role FROM users WHERE email = ?');
        $s->execute([$email]);
        $row = $s->fetch();
        $ok = $row && password_verify($pass, $row['password_hash']);
        if ($ok && $row['status'] !== 'active') {
            $error = 'This account is deactivated. Contact the administrator.';
        } elseif ($ok) {
            session_regenerate_id(true);
            $_SESSION = ['uid' => (int)$row['id']];
            redirect(home_for($row['role']));
        } else {
            $_SESSION['fails']++;
            if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
            $error = 'Invalid email or password.';
        }
    }
}
auth_start('Sign in to your account');
if ($error) echo '<div class="alert alert-err">' . e($error) . '</div>';
?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <div class="fg"><label for="email">Email Address *</label><input id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="elena.v@email.com" required></div>
  <div class="fg"><label for="password">Password *</label><input id="password" type="password" name="password" placeholder="Enter your password" required></div>
  <button class="btn" type="submit">Sign In</button>
</form>
<div class="link">New customer? <a href="<?= url('register.php') ?>">Create an account</a></div>
<?php auth_end();
