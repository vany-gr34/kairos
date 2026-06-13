<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Calendar';
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (($_POST['action'] ?? '')==='create') {
        $stmt = $pdo->prepare('INSERT INTO calendar_events (user_id,title,event_date,notes) VALUES (?,?,?,?)');
        $stmt->execute([$uid, trim($_POST['title']), $_POST['event_date'], trim($_POST['notes'] ?? '')]);
    } elseif (($_POST['action'] ?? '')==='delete') {
        $stmt = $pdo->prepare('DELETE FROM calendar_events WHERE id=? AND user_id=?');
        $stmt->execute([(int)$_POST['id'], $uid]);
    }
    header('Location: /kairos/pages/calendar.php?m='.($_POST['m']??date('Y-m')));
    exit;
}

$m = $_GET['m'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/',$m)) $m = date('Y-m');
[$Y,$M] = array_map('intval', explode('-',$m));
$first = mktime(0,0,0,$M,1,$Y);
$daysInMonth = (int)date('t',$first);
$startDow = (int)date('N',$first); // 1=Mon..7=Sun

$prev = date('Y-m', strtotime("$m-01 -1 month"));
$next = date('Y-m', strtotime("$m-01 +1 month"));

// Events
$start = "$m-01";
$end = date('Y-m-d', strtotime("$start +1 month"));
$stmt = $pdo->prepare('SELECT * FROM calendar_events WHERE user_id=? AND event_date>=? AND event_date<? ORDER BY event_date');
$stmt->execute([$uid,$start,$end]);
$events = [];
foreach($stmt->fetchAll() as $ev) { $events[$ev['event_date']][] = $ev; }

// Task deadlines this month
$stmt = $pdo->prepare('SELECT id,title,due_date,completed FROM tasks WHERE user_id=? AND due_date>=? AND due_date<?');
$stmt->execute([$uid,$start,$end]);
$tasksByDay = [];
foreach($stmt->fetchAll() as $tk) { $tasksByDay[$tk['due_date']][] = $tk; }

include __DIR__ . '/../includes/header.php';
?>
<div class="cal-head">
  <h1 style="margin:0"><?= date('F Y', $first) ?></h1>
  <div>
    <a class="btn btn-ghost" href="?m=<?= $prev ?>">← Prev</a>
    <a class="btn btn-ghost" href="?m=<?= date('Y-m') ?>">Today</a>
    <a class="btn btn-ghost" href="?m=<?= $next ?>">Next →</a>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <table class="cal">
      <thead><tr><?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?><th><?= $d ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php
        $cell = 0;
        echo '<tr>';
        for ($i=1; $i<$startDow; $i++) { echo '<td class="empty"></td>'; $cell++; }
        for ($d=1; $d<=$daysInMonth; $d++) {
            $date = sprintf('%04d-%02d-%02d',$Y,$M,$d);
            $isToday = $date===date('Y-m-d');
            echo '<td class="'.($isToday?'today':'').'" onclick="document.getElementById(\'ev_date\').value=\''.$date.'\';window.scrollTo({top:document.getElementById(\'evform\').offsetTop-80,behavior:\'smooth\'})">';
            echo '<strong>'.$d.'</strong><br>';
            if (!empty($events[$date])) foreach($events[$date] as $ev) echo '<div><span class="dot"></span>'.e($ev['title']).'</div>';
            if (!empty($tasksByDay[$date])) foreach($tasksByDay[$date] as $tk) echo '<div style="color:var(--muted);font-size:.7rem">📌 '.e($tk['title']).'</div>';
            echo '</td>';
            $cell++;
            if ($cell%7===0 && $d<$daysInMonth) echo '</tr><tr>';
        }
        while ($cell%7!==0) { echo '<td class="empty"></td>'; $cell++; }
        echo '</tr>';
        ?>
      </tbody>
    </table>
  </div>

  <div class="card" id="evform">
    <h3>Add Event</h3>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="m" value="<?= e($m) ?>">
      <div class="field"><label>Title</label><input type="text" name="title" required></div>
      <div class="field"><label>Date</label><input id="ev_date" type="date" name="event_date" value="<?= date('Y-m-d') ?>" required></div>
      <div class="field"><label>Notes</label><textarea name="notes"></textarea></div>
      <button class="btn" type="submit">Add event</button>
    </form>

    <h3 style="margin-top:22px">Events this month</h3>
    <?php if(!$events): ?><p style="color:var(--muted)">No events.</p>
    <?php else: foreach($events as $date=>$evs): foreach($evs as $ev): ?>
      <div class="task">
        <div style="flex:1">
          <div class="title"><?= e($ev['title']) ?></div>
          <div class="meta"><span><?= e($ev['event_date']) ?></span><?php if($ev['notes']): ?><span><?= e($ev['notes']) ?></span><?php endif; ?></div>
        </div>
        <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $ev['id'] ?>"><input type="hidden" name="m" value="<?= e($m) ?>"><button class="ghost-btn">✕</button></form>
      </div>
    <?php endforeach; endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
