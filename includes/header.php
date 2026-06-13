<?php
require_once __DIR__ . '/auth.php';
require_login();
$page = $page ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kairos · <?= e($page ?: 'Dashboard') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/kairos/assets/css/style.css">
</head>
<body class="<?= isset($_COOKIE['kairos_dark']) && $_COOKIE['kairos_dark']==='1' ? 'dark' : '' ?>">
<header class="topbar">
  <a href="/kairos/pages/dashboard.php" class="brand">Kairos</a>
  <nav class="nav">
    <a href="/kairos/pages/dashboard.php" class="<?= $page==='Dashboard'?'active':'' ?>">Dashboard</a>
    <a href="/kairos/pages/tasks.php" class="<?= $page==='Tasks'?'active':'' ?>">Tasks</a>
    <a href="/kairos/pages/goals.php" class="<?= $page==='Goals'?'active':'' ?>">Goals</a>
    <a href="/kairos/pages/calendar.php" class="<?= $page==='Calendar'?'active':'' ?>">Calendar</a>
    <a href="/kairos/pages/planner.php" class="<?= $page==='Planner'?'active':'' ?>">Planner</a>
    <a href="/kairos/pages/notes.php" class="<?= $page==='Notes'?'active':'' ?>">Notes</a>
    <a href="/kairos/pages/analytics.php" class="<?= $page==='Analytics'?'active':'' ?>">Analytics</a>
  </nav>
  <div class="topbar-right">
    <button id="darkToggle" class="ghost-btn" title="Toggle dark mode">◐</button>
    <span class="hi">Hi, <?= e(current_user_name()) ?></span>
    <a class="ghost-btn" href="/kairos/logout.php">Logout</a>
  </div>
</header>
<main class="container">
