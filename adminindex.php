<?php
require_once __DIR__ . '/auth-guard.php';
gallery_require_admin();
header('Location: index.php');
exit;
