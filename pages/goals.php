<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Goals';
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action==='create') {
        $stmt = $pdo->prepare('INSERT INTO goals (user_id,name,description,category,target_value,unit,deadline) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([
            $uid,
            trim($_POST['name']),
            trim($_POST['description'] ?? ''),
            $_POST['category'] ?? 'Personal',
            (float)$_POST['target_value'],
            trim($_POST['unit'] ?? 'units'),
            $_POST['deadline'] ?: null,
        ]);
    } elseif ($action==='delete') {
        $stmt = $pdo->prepare('DELETE FROM goals WHERE id=? AND user_id=?');
        $stmt->execute([(int)$_POST['id'], $uid]);
    } elseif ($action==='adjust') {
        $stmt = $pdo->prepare('UPDATE goals SET current_value = GREATEST(0, current_value + ?) WHERE id=? AND user_id=?');
        $stmt->execute([(float)$_POST['delta'], (int)$_POST['id'], $uid]);
    }
    header('Location: /kairos/pages/goals.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM goals WHERE user_id=? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$goals = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h1>Goals</h1>

<div class="card" style="margin-bottom:22px">
  <h3>New Goal</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <div class="row">
      <div style="flex:2"><label>Goal name</label><input type="text" name="name" required placeholder="e.g. Learn NLP"></div>
      <div><label>Category</label><input type="text" name="category" value="Personal"></div>
      <div><label>Target</label><input type="number" step="0.25" name="target_value" required value="100"></div>
      <div><label>Unit</label><input type="text" name="unit" value="hours"></div>
      <div><label>Deadline</label><input type="date" name="deadline"></div>
    </div>
    <div style="margin-top:10px"><label>Description</label><textarea name="description"></textarea></div>
    <button class="btn" style="margin-top:12px" type="submit">Add goal</button>
  </form>
</div>

<div class="grid grid-2">
  <?php if(!$goals): ?>
    <div class="card"><p style="color:var(--muted)">No goals yet. Create one above.</p></div>
  <?php else: foreach($goals as $g):
    $pct = $g['target_value']>0 ? min(100, round($g['current_value']/$g['target_value']*100)) : 0; ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div>
          <h3 style="margin-bottom:4px"><?= e($g['name']) ?></h3>
          <span class="pill cat"><?= e($g['category']) ?></span>
        </div>
        <div class="ring" style="--p:<?= $pct ?>"><span><?= $pct ?>%</span></div>
      </div>
      <?php if($g['description']): ?><p style="color:var(--muted);margin-top:8px"><?= e($g['description']) ?></p><?php endif; ?>
      <div class="progress" style="margin-top:10px"><span style="width:<?= $pct ?>%"></span></div>
      <div class="goal-card" style="margin:0;background:transparent;border:none;padding:8px 0">
        <div class="meta">
          <span><?= e($g['current_value']) ?> / <?= e($g['target_value']) ?> <?= e($g['unit']) ?></span>
          <?php if($g['deadline']): ?><span>📅 <?= e($g['deadline']) ?></span><?php endif; ?>
        </div>
      </div>
      <div class="row" style="margin-top:10px">
        <form method="post" style="display:flex;gap:6px;flex:1">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="adjust">
          <input type="hidden" name="id" value="<?= $g['id'] ?>">
          <input type="number" step="0.25" name="delta" value="1" style="flex:1">
          <button class="btn" type="submit">+ Log</button>
        </form>
        <form method="post" onsubmit="return confirm('Delete this goal?')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $g['id'] ?>">
          <button class="ghost-btn" type="submit">Delete</button>
        </form>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
