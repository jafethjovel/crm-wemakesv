<?php
require_once __DIR__ . '/includes/config.php';
sessionStart();
verifyCsrf();
logActivity('logout', 'auth');
session_destroy();
header('Location: ' . APP_URL . '/login.php');
exit;
