<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$name || !$email || !$pass) $err = 'All fields are required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Invalid email.';
    elseif (strlen($pass) < 6) $err = 'Password must be at least 6 characters.';
    else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $err = 'Email already registered.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name,email,password_hash) VALUES (?,?,?)');
            $stmt->execute([$name, $email, $hash]);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            header('Location: /kairos/pages/dashboard.php');
            exit;
        }
    }
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kairos · Sign up</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/kairos/assets/css/style.css">
</head><body><div class="auth-wrap"><div class="auth-card">
<h1>Kairos</h1>
<p class="sub">Begin your gentle planning journey</p>
<?php if($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Full name</label><input type="text" name="full_name" required></div>
  <div class="field"><label>Email</label><input type="email" name="email" required></div>
  <div class="field"><label>Password</label><input type="password" name="password" required minlength="6"></div>
  <button class="btn" type="submit">Create account</button>
</form>
<p class="alt">Already have an account? <a href="/kairos/login.php">Sign in</a></p>
</div></div></body></html>
