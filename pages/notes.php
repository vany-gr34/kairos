<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
$page = 'Notes';
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action==='create') {
        $stmt = $pdo->prepare('INSERT INTO notes (user_id,title,body) VALUES (?,?,?)');
        $stmt->execute([$uid, trim($_POST['title']), trim($_POST['body'])]);
    } elseif ($action==='update') {
        $stmt = $pdo->prepare('UPDATE notes SET title=?, body=? WHERE id=? AND user_id=?');
        $stmt->execute([trim($_POST['title']), trim($_POST['body']), (int)$_POST['id'], $uid]);
    } elseif ($action==='delete') {
        $stmt = $pdo->prepare('DELETE FROM notes WHERE id=? AND user_id=?');
        $stmt->execute([(int)$_POST['id'], $uid]);
    }
    header('Location: /kairos/pages/notes.php');
    exit;
}

$fQ = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM notes WHERE user_id=?';
$params = [$uid];
if ($fQ) { $sql .= ' AND (title LIKE ? OR body LIKE ?)'; $params[]="%$fQ%"; $params[]="%$fQ%"; }
$sql .= ' ORDER BY updated_at DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$notes = $stmt->fetchAll();

$editing = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id=? AND user_id=?');
    $stmt->execute([(int)$_GET['edit'], $uid]);
    $editing = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
?>
<h1>Notes & Journal</h1>

<div class="card" style="margin-bottom:22px">
  <h3><?= $editing ? 'Edit note' : 'New note' ?></h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $editing?'update':'create' ?>">
    <?php if($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
    <div class="field"><label>Title</label><input type="text" name="title" required value="<?= $editing?e($editing['title']):'' ?>"></div>
    <div class="field"><label>Body</label><textarea name="body" style="min-height:160px" required><?= $editing?e($editing['body']):'' ?></textarea></div>
    <button class="btn" type="submit"><?= $editing?'Save':'Add note' ?></button>
    <?php if($editing): ?><a class="ghost-btn" href="/kairos/pages/notes.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <form method="get" class="toolbar">
    <input type="text" name="q" placeholder="Search notes..." value="<?= e($fQ) ?>">
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>

  <?php if(!$notes): ?><p style="color:var(--muted)">No notes yet.</p>
  <?php else: foreach($notes as $n): ?>
    <div class="note">
      <h4><?= e($n['title']) ?></h4>
      <div class="date"><?= e($n['updated_at']) ?></div>
      <p style="white-space:pre-wrap;margin:8px 0 0"><?= e($n['body']) ?></p>
      <div class="actions">
        <a class="ghost-btn" href="?edit=<?= $n['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="ghost-btn">Delete</button></form>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
