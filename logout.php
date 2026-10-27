<?php
require_once __DIR__ . '/includes/auth.php';
if (isset($_GET['logout'])) {
    logout_user();
}
?>