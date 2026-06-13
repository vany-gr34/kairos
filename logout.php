<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: /kairos/login.php');
exit;
