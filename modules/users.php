<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_perm('users');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'create') {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
        $contact = trim($_POST['contact'] ?? ''); $role = $_POST['role'] ?? ''; $pass = $_POST['password'] ?? '';
        $s = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $s->execute([$email]);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+\- ]{7,20}$/', $contact) || !in_array($role, ['admin', 'staff', 'customer'], true) || strlen($pass) < 6) {
            flash('Complete all fields correctly (password at least 6 characters).', 'err');
        } elseif ($s->fetch()) {
            flash('That email is already in use.', 'err');
        } else {
            db()->prepare('INSERT INTO users (full_name, email, contact, password_hash, role) VALUES (?,?,?,?,?)')->execute([$name, $email, $contact, password_hash($pass, PASSWORD_DEFAULT), $role]);
            flash('Account created.');
        }
    } elseif ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$me['id']) flash('You cannot deactivate your own account.', 'err');
        else { db()->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]); flash('Account status updated.'); }
    } elseif ($act === 'reset') {
        $id = (int)($_POST['id'] ?? 0); $pass = $_POST['password'] ?? '';
        if (strlen($pass) < 6) flash('New password must be at least 6 characters.', 'err');
        else { db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]); flash('Password reset.'); }
    }
    redirect('modules/users.php');
}
$rows = db()->query('SELECT * FROM users ORDER BY FIELD(role,"admin","staff","customer"), full_name')->fetchAll();
page_start('User Accounts');
?>
<div class="panel"><div class="tw"><table>
  <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Reset Password</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><b><?= e($r['full_name']) ?></b></td><td><?= e($r['email']) ?></td><td><?= e(ucfirst($r['role'])) ?></td><td><?= badge($r['status'] === 'active' ? 'Confirmed' : 'Cancelled') ?></td>
    <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="password" name="password" placeholder="New password" style="width:130px;padding:5px 8px"> <button class="btn btn-sm btn-o">Set</button></form></td>
    <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-o"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
  <?php endforeach; ?>
</table></div></div>
<div class="panel"><h3>Create Account</h3><div class="pad"><form class="form" method="post">
  <?= csrf_field() ?><input type="hidden" name="act" value="create">
  <div class="row"><div class="fg"><label>Full Name</label><input name="full_name" required></div><div class="fg"><label>Email</label><input type="email" name="email" required></div></div>
  <div class="row"><div class="fg"><label>Contact Number</label><input name="contact" required></div><div class="fg"><label>Role</label><select name="role"><option value="staff">Staff</option><option value="admin">Admin</option><option value="customer">Customer</option></select></div></div>
  <div class="fg"><label>Temporary Password</label><input type="password" name="password" required></div>
  <button class="btn">Create Account</button>
</form></div></div>
<?php page_end();
