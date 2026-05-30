<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

clear_remember_cookie();
logout_user();

header('Location: ' . base_url('index.php'));
exit;
