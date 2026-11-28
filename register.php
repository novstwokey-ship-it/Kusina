<?php
require_once __DIR__ . '/includes/functions.php';
if ($u = user()) redirect(home_for($u['role']));

$errors = [];
$v = ['full_name' => '', 'contact' => '', 'customer_type' => 'Individual', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $v['email'] = strtolower($v['email']);
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (!preg_match("/^[\p{L}][\p{L} .,'-]{1,98}$/u", $v['full_name'])) $errors['full_name'] = 'Enter your full name (letters only, at least 2 characters).';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $v['contact'])) $errors['contact'] = 'Enter a valid contact number.';
    if (!in_array($v['customer_type'], ['Individual', 'Corporate'], true)) $errors['customer_type'] = 'Choose a customer type.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $errors['email'] = 'Enter a valid email address.';
    if (strlen($pass) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    if ($pass !== $confirm) $errors['confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $s = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $s->execute([$v['email']]);
        if ($s->fetch()) {
            $errors['email'] = 'That email is already registered.';
        } else {
            $s = db()->prepare("INSERT INTO users (full_name, email, contact, customer_type, password_hash, role) VALUES (?, ?, ?, ?, ?, 'customer')");
            $s->execute([$v['full_name'], $v['email'], $v['contact'], $v['customer_type'], password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Account created. You can now sign in.');
            redirect('login.php');
        }
    }
}
function fe(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : ''; }
auth_start('Create your customer account');
?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <div class="fg"><label>Full Name *</label><input name="full_name" value="<?= e($v['full_name']) ?>" placeholder="Juan Dela Cruz" required><?= fe($errors, 'full_name') ?></div>
  <div class="row">
    <div class="fg"><label>Contact Number *</label><input name="contact" value="<?= e($v['contact']) ?>" placeholder="0917-555-0192" required><?= fe($errors, 'contact') ?></div>
    <div class="fg"><label>Type</label><select name="customer_type"><?php foreach (['Individual', 'Corporate'] as $t): ?><option <?= $v['customer_type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="fg"><label>Email Address *</label><input type="email" name="email" value="<?= e($v['email']) ?>" placeholder="juan.delacruz@email.com" required><?= fe($errors, 'email') ?></div>
  <div class="row">
    <div class="fg"><label>Password *</label><input type="password" name="password" placeholder="Min. 6 chars" required><?= fe($errors, 'password') ?></div>
    <div class="fg"><label>Confirm *</label><input type="password" name="confirm" placeholder="Repeat password" required><?= fe($errors, 'confirm') ?></div>
  </div>
  <button class="btn" type="submit">Create Account</button>
</form>
<div class="link">Already registered? <a href="<?= url('login.php') ?>">Sign in</a></div>
<?php auth_end();
