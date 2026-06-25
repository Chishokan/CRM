<?php
// =====================================================================
//  校舎管理（追加・名称変更・並び替え・削除）
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --- 削除（CSRFトークン付きGET） ---
if (isset($_GET['del'])) {
    $token = $_GET['csrf'] ?? '';
    $cid = ctype_digit((string)$_GET['del']) ? (int)$_GET['del'] : 0;
    if (!$cid || empty($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('不正なリクエストです。');
    }
    $cnt = (int)db()->query('SELECT COUNT(*) FROM leads WHERE campus_id = ' . $cid)->fetchColumn();
    db()->prepare('DELETE FROM campuses WHERE id = ?')->execute([$cid]);
    $_SESSION['flash'] = "校舎を削除しました（紐づく問い合わせ {$cnt} 件も削除されました）。";
    header('Location: campuses.php');
    exit;
}

// --- 追加・更新（POST） ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'add') {
        $name = post('name');
        if ($name !== '') {
            $max = (int)db()->query('SELECT COALESCE(MAX(sort_order),0) FROM campuses')->fetchColumn();
            db()->prepare('INSERT INTO campuses (name, sort_order) VALUES (?, ?)')->execute([$name, $max + 1]);
            $_SESSION['flash'] = '校舎を追加しました。';
        }
    } elseif ($action === 'update') {
        $names  = $_POST['name'] ?? [];
        $orders = $_POST['sort_order'] ?? [];
        if (is_array($names)) {
            $stmt = db()->prepare('UPDATE campuses SET name = ?, sort_order = ? WHERE id = ?');
            foreach ($names as $cid => $name) {
                $cid   = (int)$cid;
                $name  = trim((string)$name);
                $order = isset($orders[$cid]) ? (int)$orders[$cid] : 0;
                if ($cid > 0 && $name !== '') {
                    $stmt->execute([$name, $order, $cid]);
                }
            }
            $_SESSION['flash'] = '校舎情報を更新しました。';
        }
    }

    header('Location: campuses.php');
    exit;
}

$campuses = fetch_campuses();
$counts = [];
foreach (db()->query('SELECT campus_id, COUNT(*) c FROM leads GROUP BY campus_id') as $r) {
    $counts[(int)$r['campus_id']] = (int)$r['c'];
}

$page_title = '校舎管理';
$active = 'campus';
require __DIR__ . '/includes/header.php';
$csrf = csrf_token();
?>

<h1>校舎管理</h1>

<div class="card">
  <h2 style="margin-top:0">校舎を追加</h2>
  <form method="post" action="campuses.php" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="add">
    <div class="formrow" style="flex:1; min-width:220px">
      <label>校舎名</label>
      <input type="text" name="name" placeholder="例: 相浦校" required>
    </div>
    <button class="btn" type="submit">追加</button>
  </form>
</div>

<div class="card">
  <h2 style="margin-top:0">登録済みの校舎</h2>
  <?php if (!$campuses): ?>
    <p class="empty">校舎がありません。上のフォームから追加してください。</p>
  <?php else: ?>
  <form method="post" action="campuses.php">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="update">
    <div class="table-wrap">
      <table class="grid">
        <thead><tr><th>並び順</th><th>校舎名</th><th>問い合わせ件数</th><th>削除</th></tr></thead>
        <tbody>
          <?php foreach ($campuses as $c): $cid = (int)$c['id']; ?>
            <tr>
              <td style="width:90px"><input type="number" name="sort_order[<?= $cid ?>]" value="<?= (int)$c['sort_order'] ?>" style="width:70px"></td>
              <td><input type="text" name="name[<?= $cid ?>]" value="<?= h($c['name']) ?>" style="width:100%; min-width:200px"></td>
              <td class="num"><?= $counts[$cid] ?? 0 ?> 件</td>
              <td>
                <a class="btn btn-danger btn-sm" href="campuses.php?del=<?= $cid ?>&csrf=<?= h($csrf) ?>"
                   onclick="return confirm('「<?= h($c['name']) ?>」を削除します。紐づく問い合わせも全て削除されます。よろしいですか？');">削除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">名称・並び順を保存</button>
    </div>
  </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
