<?php
require_once __DIR__ . '/includes/functions.php';
http_response_code(403);
$u = user();
auth_start('Access denied');
?>
<p>Your account role does not have permission to open this page.</p>
<a class="btn" href="<?= url($u ? home_for($u['role']) : 'login.php') ?>">Back to my dashboard</a>
<?php auth_end();
