<?php
require_once __DIR__ . '/includes/auth.php';
initSession();
logout();
header('Location: index.php');
exit;
