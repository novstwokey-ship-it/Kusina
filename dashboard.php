<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
redirect(home_for($u['role']));
