<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: /kairos/pages/dashboard.php');
} else {
    header('Location: /kairos/login.php');
}
exit;
