<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password_hash'])) {
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_name'] = $u['full_name'];
        if ($remember) {
            // extend session cookie
            $params = session_get_cookie_params();
            setcookie(session_name(), session_id(), time()+60*60*24*30, $params['path']);
        }
        header('Location: /kairos/pages/dashboard.php');
        exit;
    } else {
        $err = 'Invalid credentials.';
    }
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kairos · Sign in</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/kairos/assets/css/style.css">
</head><body><div class="auth-wrap"><div class="auth-card">
<h1>Kairos</h1>
<p class="sub">Welcome back</p>
<?php if($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Email</label><input type="email" name="email" required></div>
  <div class="field"><label>Password</label><input type="password" name="password" required></div>
  <div class="field"><label><input type="checkbox" name="remember"> Remember me</label></div>
  <button class="btn" type="submit">Sign in</button>
</form>
<p class="alt">New to Kairos? <a href="/kairos/register.php">Create an account</a></p>
</div></div></body></html>
