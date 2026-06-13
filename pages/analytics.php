<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Analytics';
$uid = current_user_id();

// Last 7 days completion
$days = [];
for ($i=6; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id=? AND completed=1 AND DATE(completed_at)=?');
    $stmt->execute([$uid,$d]);
    $days[] = ['date'=>$d,'count'=>(int)$stmt->fetchColumn()];
}
$max = max(1, max(array_column($days,'count')));

// Category breakdown
$stmt = $pdo->prepare('SELECT category, COUNT(*) c, SUM(completed) done FROM tasks WHERE user_id=? GROUP BY category');
$stmt->execute([$uid]);
$cats = $stmt->fetchAll();

// Goals
$stmt = $pdo->prepare('SELECT name, current_value, target_value FROM goals WHERE user_id=?');
$stmt->execute([$uid]);
$goals = $stmt->fetchAll();

$today = date('Y-m-d');
$stmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id=? AND completed=1 AND DATE(completed_at)=?');
$stmt->execute([$uid,$today]); $doneToday=(int)$stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id=? AND completed=0 AND due_date<?');
$stmt->execute([$uid,$today]); $overdue=(int)$stmt->fetchColumn();
$weekDone = array_sum(array_column($days,'count'));
$score = min(100, max(0, $doneToday*15 + $weekDone*3 - $overdue*5));

include __DIR__ . '/../includes/header.php';
?>
<h1>Analytics</h1>

<div class="grid grid-3">
  <div class="card" style="text-align:center">
    <h3>Productivity Score</h3>
    <div class="ring" style="--p:<?= $score ?>;margin:10px auto"><span><?= $score ?></span></div>
    <p style="color:var(--muted)">Today</p>
  </div>
  <div class="card" style="text-align:center">
    <h3>This Week</h3>
    <div style="font-family:'Playfair Display',serif;font-size:3rem;color:var(--primary-dark)"><?= $weekDone ?></div>
    <p style="color:var(--muted)">tasks completed</p>
  </div>
  <div class="card" style="text-align:center">
    <h3>Overdue</h3>
    <div style="font-family:'Playfair Display',serif;font-size:3rem;color:#c44"><?= $overdue ?></div>
    <p style="color:var(--muted)">tasks need attention</p>
  </div>
</div>

<div class="card" style="margin-top:22px">
  <h3>Last 7 Days</h3>
  <div class="chart">
    <?php foreach($days as $d): $h = round($d['count']/$max*100); ?>
      <div class="bar" style="height:<?= max(4,$h) ?>%;" title="<?= $d['count'] ?> tasks"><span><?= date('D', strtotime($d['date'])) ?></span></div>
    <?php endforeach; ?>
  </div>
  <div class="chart-legend">
    <span>0</span><span>Tasks completed per day</span><span><?= $max ?></span>
  </div>
</div>

<div class="grid grid-2" style="margin-top:22px">
  <div class="card">
    <h3>By Category</h3>
    <?php if(!$cats): ?><p style="color:var(--muted)">No tasks yet.</p>
    <?php else: foreach($cats as $c): $pct = $c['c']>0?round($c['done']/$c['c']*100):0; ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:.9rem"><span><?= e($c['category']) ?></span><span><?= (int)$c['done'] ?> / <?= (int)$c['c'] ?> (<?= $pct ?>%)</span></div>
        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <div class="card">
    <h3>Goal Progress</h3>
    <?php if(!$goals): ?><p style="color:var(--muted)">No goals yet.</p>
    <?php else: foreach($goals as $g): $pct = $g['target_value']>0?min(100,round($g['current_value']/$g['target_value']*100)):0; ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:.9rem"><span><?= e($g['name']) ?></span><span><?= $pct ?>%</span></div>
        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
