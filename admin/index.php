<?php
/**
 * Denvonbay - Admin Router / Entrypoint
 * Always directs to login screen to require credential authentication.
 */
require_once __DIR__ . '/../includes/auth.php';
logout_admin();
header('Location: login.php');
exit;
