<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Dashboard';
$uid = current_user_id();

// Today's tasks
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id=? AND (due_date=? OR (completed=0 AND due_date<=?)) ORDER BY completed, FIELD(priority,'High','Medium','Low'), due_date LIMIT 8");
$stmt->execute([$uid, $today, $today]);
$todayTasks = $stmt->fetchAll();

// Goals
$stmt = $pdo->prepare('SELECT * FROM goals WHERE user_id=? ORDER BY created_at DESC LIMIT 4');
$stmt->execute([$uid]);
$goals = $stmt->fetchAll();

// Stats
$stmt = $pdo->prepare('SELECT COUNT(*) c FROM tasks WHERE user_id=? AND completed=1 AND DATE(completed_at)=?');
$stmt->execute([$uid, $today]);
$doneToday = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) c FROM tasks WHERE user_id=? AND completed=0 AND due_date<?');
$stmt->execute([$uid, $today]);
$overdue = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) c FROM tasks WHERE user_id=? AND completed=1 AND completed_at >= DATE_SUB(?, INTERVAL 7 DAY)');
$stmt->execute([$uid, $today]);
$weekDone = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) c FROM tasks WHERE user_id=? AND created_at >= DATE_SUB(?, INTERVAL 7 DAY)');
$stmt->execute([$uid, $today]);
$weekTotal = max(1,(int)$stmt->fetchColumn());

$score = min(100, max(0, (int)round(($doneToday*15) + ($weekDone*3) - ($overdue*5))));

include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
  <h1>Good day, <?= e(current_user_name()) ?> ✿</h1>
  <p>Today is <?= date('l, F j, Y') ?>. Here is your gentle plan.</p>
  <div class="score"><div class="num"><?= $score ?>%</div><div class="lbl">Productivity</div></div>
</section>

<div class="grid grid-3">
  <div class="card">
    <h3>Today's To-Do</h3>
    <?php if(!$todayTasks): ?>
      <p style="color:var(--muted)">No tasks for today. <a href="/kairos/pages/tasks.php">Add one →</a></p>
    <?php else: foreach($todayTasks as $t): ?>
      <div class="task <?= $t['completed']?'done':'' ?>">
        <span class="check <?= $t['completed']?'checked':'' ?>" data-toggle-task="<?= $t['id'] ?>"></span>
        <div style="flex:1">
          <div class="title"><?= e($t['title']) ?></div>
          <div class="meta">
            <span class="pill <?= strtolower($t['priority']) ?>"><?= e($t['priority']) ?></span>
            <span class="pill cat"><?= e($t['category']) ?></span>
            <?php if($t['due_date']): ?><span><?= e($t['due_date']) ?></span><?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
    <a href="/kairos/pages/tasks.php" class="btn btn-ghost" style="margin-top:10px;display:inline-block">View all tasks</a>
  </div>

  <div class="card">
    <h3>Goals & Progress</h3>
    <?php if(!$goals): ?>
      <p style="color:var(--muted)">No goals yet. <a href="/kairos/pages/goals.php">Create your first →</a></p>
    <?php else: foreach($goals as $g):
      $pct = $g['target_value']>0 ? min(100, round($g['current_value']/$g['target_value']*100)) : 0; ?>
      <div class="goal-card">
        <h4><?= e($g['name']) ?></h4>
        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
        <div class="meta"><span><?= e($g['current_value']) ?> / <?= e($g['target_value']) ?> <?= e($g['unit']) ?></span><span><?= $pct ?>%</span></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card motiv">
    <h3>Motivation</h3>
    <p>You completed <strong><?= $weekDone ?></strong> tasks this week.</p>
    <div class="streak"><?= $doneToday ?> today</div>
    <p style="margin-top:10px;font-style:italic">"Small steps every day make beautiful journeys."</p>
    <hr style="border:none;border-top:1px solid rgba(255,255,255,.4);margin:14px 0">
    <p style="margin:0"><strong><?= count($goals) ?></strong> active goals · <strong><?= $overdue ?></strong> overdue</p>
  </div>
</div>

<div class="grid grid-2" style="margin-top:22px">
  <div class="card">
    <h3>Quick Actions</h3>
    <div class="row">
      <a class="btn" href="/kairos/pages/tasks.php">+ New Task</a>
      <a class="btn btn-pink" href="/kairos/pages/goals.php">+ New Goal</a>
      <a class="btn btn-ghost" href="/kairos/pages/notes.php">+ Note</a>
      <a class="btn btn-ghost" href="/kairos/pages/planner.php">Weekly Planner</a>
    </div>
  </div>
  <div class="card">
    <h3>This Week</h3>
    <div class="row">
      <div style="text-align:center">
        <div class="ring" style="--p:<?= min(100, round($weekDone/$weekTotal*100)) ?>"><span><?= round($weekDone/$weekTotal*100) ?>%</span></div>
        <p style="font-size:.8rem;color:var(--muted)">Completion</p>
      </div>
      <div style="flex:2">
        <p><strong><?= $weekDone ?></strong> tasks completed</p>
        <p><strong><?= count($goals) ?></strong> goals in progress</p>
        <p><strong><?= $overdue ?></strong> overdue</p>
        <a href="/kairos/pages/analytics.php" class="btn btn-ghost">View analytics</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
