<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Planner';
$uid = current_user_id();

// Week start (Monday)
$ws = $_GET['w'] ?? date('Y-m-d', strtotime('monday this week'));
$weekStart = date('Y-m-d', strtotime($ws));
if (date('N', strtotime($weekStart)) != 1) {
    $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($weekStart)));
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    for ($d=1; $d<=7; $d++) {
        $content = trim($_POST["day_$d"] ?? '');
        $stmt = $pdo->prepare('INSERT INTO weekly_plans (user_id,week_start,day_of_week,content) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE content=VALUES(content)');
        $stmt->execute([$uid, $weekStart, $d, $content]);
    }
    header('Location: /kairos/pages/planner.php?w='.$weekStart);
    exit;
}

$stmt = $pdo->prepare('SELECT day_of_week, content FROM weekly_plans WHERE user_id=? AND week_start=?');
$stmt->execute([$uid, $weekStart]);
$plans = [];
foreach($stmt->fetchAll() as $r) $plans[$r['day_of_week']] = $r['content'];

$prevW = date('Y-m-d', strtotime("$weekStart -7 days"));
$nextW = date('Y-m-d', strtotime("$weekStart +7 days"));
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

include __DIR__ . '/../includes/header.php';
?>
<div class="cal-head">
  <h1 style="margin:0">Weekly Planner</h1>
  <div>
    <a class="btn btn-ghost" href="?w=<?= $prevW ?>">← Prev</a>
    <a class="btn btn-ghost" href="?w=<?= date('Y-m-d', strtotime('monday this week')) ?>">This week</a>
    <a class="btn btn-ghost" href="?w=<?= $nextW ?>">Next →</a>
  </div>
</div>
<p style="color:var(--muted)">Week of <?= date('F j, Y', strtotime($weekStart)) ?></p>

<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="week-grid">
    <?php for ($d=1; $d<=7; $d++):
      $date = date('M j', strtotime("$weekStart +".($d-1)." days"));
    ?>
      <div class="day-card">
        <h4><?= $days[$d-1] ?> <small style="color:var(--muted);font-weight:400"><?= $date ?></small></h4>
        <textarea name="day_<?= $d ?>" placeholder="Plans, intentions, focus..."><?= e($plans[$d] ?? '') ?></textarea>
      </div>
    <?php endfor; ?>
  </div>
  <button class="btn" style="margin-top:16px" type="submit">Save week</button>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
