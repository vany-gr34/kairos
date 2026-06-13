<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Tasks';
$uid = current_user_id();

// Toggle complete (AJAX)
if (isset($_GET['toggle']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $tid = (int)$_GET['toggle'];
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id=? AND user_id=?');
    $stmt->execute([$tid,$uid]);
    $t = $stmt->fetch();
    if ($t) {
        $newState = $t['completed'] ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE tasks SET completed=?, completed_at=? WHERE id=?');
        $stmt->execute([$newState, $newState?date('Y-m-d H:i:s'):null, $tid]);
        // Update linked goal
        if ($t['goal_id'] && $t['goal_contribution']>0) {
            $delta = $newState ? $t['goal_contribution'] : -$t['goal_contribution'];
            $stmt = $pdo->prepare('UPDATE goals SET current_value = GREATEST(0, current_value + ?) WHERE id=? AND user_id=?');
            $stmt->execute([$delta, $t['goal_id'], $uid]);
        }
    }
    echo 'ok'; exit;
}

// Create/Edit/Delete
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action==='create') {
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id,title,description,category,priority,due_date,estimated_effort,goal_id,goal_contribution) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $uid,
            trim($_POST['title']),
            trim($_POST['description'] ?? ''),
            $_POST['category'] ?? 'Personal',
            $_POST['priority'] ?? 'Medium',
            $_POST['due_date'] ?: null,
            (float)($_POST['estimated_effort'] ?? 0),
            !empty($_POST['goal_id']) ? (int)$_POST['goal_id'] : null,
            (float)($_POST['goal_contribution'] ?? 0),
        ]);
    } elseif ($action==='delete') {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id=? AND user_id=?');
        $stmt->execute([(int)$_POST['id'], $uid]);
    }
    header('Location: /kairos/pages/tasks.php');
    exit;
}

// Filters
$fCat = $_GET['cat'] ?? '';
$fPri = $_GET['pri'] ?? '';
$fQ = trim($_GET['q'] ?? '');

$sql = 'SELECT t.*, g.name AS goal_name FROM tasks t LEFT JOIN goals g ON g.id=t.goal_id WHERE t.user_id=?';
$params = [$uid];
if ($fCat) { $sql .= ' AND t.category=?'; $params[]=$fCat; }
if ($fPri) { $sql .= ' AND t.priority=?'; $params[]=$fPri; }
if ($fQ)   { $sql .= ' AND (t.title LIKE ? OR t.description LIKE ?)'; $params[]="%$fQ%"; $params[]="%$fQ%"; }
$sql .= " ORDER BY t.completed, FIELD(t.priority,'High','Medium','Low'), t.due_date";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$goals = $pdo->prepare('SELECT id,name,unit FROM goals WHERE user_id=? ORDER BY name');
$goals->execute([$uid]);
$goals = $goals->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h1>Tasks</h1>

<div class="card" style="margin-bottom:22px">
  <h3>New Task</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <div class="row">
      <div style="flex:2"><label>Title</label><input type="text" name="title" required></div>
      <div><label>Category</label>
        <select name="category">
          <?php foreach(['Work','Study','Health','Finance','Personal'] as $c): ?>
            <option><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label>Priority</label>
        <select name="priority">
          <?php foreach(['Low','Medium','High'] as $p): ?><option><?= $p ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label>Due</label><input type="date" name="due_date"></div>
      <div><label>Effort (hrs)</label><input type="number" step="0.25" name="estimated_effort" value="0"></div>
    </div>
    <div class="row" style="margin-top:10px">
      <div style="flex:2"><label>Description</label><textarea name="description"></textarea></div>
      <div><label>Link to goal</label>
        <select name="goal_id">
          <option value="">— none —</option>
          <?php foreach($goals as $g): ?><option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label>Contribution</label><input type="number" step="0.25" name="goal_contribution" value="0"></div>
    </div>
    <button class="btn" style="margin-top:12px" type="submit">Add task</button>
  </form>
</div>

<div class="card">
  <form method="get" class="toolbar">
    <input type="text" name="q" placeholder="Search..." value="<?= e($fQ) ?>">
    <select name="cat"><option value="">All categories</option>
      <?php foreach(['Work','Study','Health','Finance','Personal'] as $c): ?>
        <option <?= $fCat===$c?'selected':'' ?>><?= $c ?></option>
      <?php endforeach; ?>
    </select>
    <select name="pri"><option value="">All priorities</option>
      <?php foreach(['Low','Medium','High'] as $p): ?>
        <option <?= $fPri===$p?'selected':'' ?>><?= $p ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit">Filter</button>
    <a class="btn btn-ghost" href="/kairos/pages/tasks.php">Clear</a>
  </form>

  <?php if(!$tasks): ?>
    <p style="color:var(--muted)">No tasks found.</p>
  <?php else: foreach($tasks as $t): ?>
    <div class="task <?= $t['completed']?'done':'' ?>">
      <span class="check <?= $t['completed']?'checked':'' ?>" data-toggle-task="<?= $t['id'] ?>"></span>
      <div style="flex:1">
        <div class="title"><?= e($t['title']) ?></div>
        <?php if($t['description']): ?><div style="font-size:.85rem;color:var(--muted)"><?= e($t['description']) ?></div><?php endif; ?>
        <div class="meta" style="margin-top:6px">
          <span class="pill <?= strtolower($t['priority']) ?>"><?= e($t['priority']) ?></span>
          <span class="pill cat"><?= e($t['category']) ?></span>
          <?php if($t['due_date']): ?><span>📅 <?= e($t['due_date']) ?></span><?php endif; ?>
          <?php if($t['goal_name']): ?><span>🎯 <?= e($t['goal_name']) ?> (+<?= e($t['goal_contribution']) ?>)</span><?php endif; ?>
        </div>
      </div>
      <form method="post" onsubmit="return confirm('Delete this task?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $t['id'] ?>">
        <button class="ghost-btn" type="submit">✕</button>
      </form>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
