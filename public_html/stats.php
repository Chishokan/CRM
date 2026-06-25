<?php
// =====================================================================
//  集計ダッシュボード
//   - 学年別 転換率（問合 → 体験 → 入塾）
//   - 媒体別 問合・入塾
//   - 校舎別 サマリー
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

$campuses = fetch_campuses();
$f_campus = get('campus');

// データ取得
$where = [];
$params = [];
if ($f_campus !== '' && ctype_digit($f_campus)) {
    $where[] = 'campus_id = ?';
    $params[] = (int)$f_campus;
}
$sql = 'SELECT campus_id, grade, media, trial_done, result FROM leads';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$stmt = db()->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

// --- 集計用ヘルパー ---
function is_trial(array $l): bool { return ($l['trial_done'] ?? '') === '〇'; }
function is_enroll(array $l): bool { return ($l['result'] ?? '') === '入塾'; }

function rate(int $num, int $den): string
{
    if ($den === 0) return '—';
    return number_format($num / $den * 100, 1) . '%';
}

// 学年別集計
$by_grade = [];
foreach (GRADES as $g) {
    $by_grade[$g] = ['inq' => 0, 'trial' => 0, 'enroll' => 0, 'consider' => 0, 'pass' => 0];
}
$by_grade['（学年未設定）'] = ['inq' => 0, 'trial' => 0, 'enroll' => 0, 'consider' => 0, 'pass' => 0];

// 媒体別集計
$by_media = [];
// 校舎別集計
$by_campus = [];

$tot = ['inq' => 0, 'trial' => 0, 'enroll' => 0, 'consider' => 0, 'pass' => 0];

foreach ($leads as $l) {
    $g = $l['grade'] ?? '';
    if (!isset($by_grade[$g])) {
        $g = '（学年未設定）';
    }
    $by_grade[$g]['inq']++;
    $tot['inq']++;
    if (is_trial($l))  { $by_grade[$g]['trial']++;  $tot['trial']++; }
    if (is_enroll($l)) { $by_grade[$g]['enroll']++; $tot['enroll']++; }
    if (($l['result'] ?? '') === '検討中') { $by_grade[$g]['consider']++; $tot['consider']++; }
    if (($l['result'] ?? '') === '見送り') { $by_grade[$g]['pass']++; $tot['pass']++; }

    // 媒体
    $m = ($l['media'] ?? '') !== '' ? $l['media'] : '（未設定）';
    if (!isset($by_media[$m])) $by_media[$m] = ['inq' => 0, 'trial' => 0, 'enroll' => 0];
    $by_media[$m]['inq']++;
    if (is_trial($l))  $by_media[$m]['trial']++;
    if (is_enroll($l)) $by_media[$m]['enroll']++;

    // 校舎
    $cid = (int)$l['campus_id'];
    if (!isset($by_campus[$cid])) $by_campus[$cid] = ['inq' => 0, 'trial' => 0, 'enroll' => 0];
    $by_campus[$cid]['inq']++;
    if (is_trial($l))  $by_campus[$cid]['trial']++;
    if (is_enroll($l)) $by_campus[$cid]['enroll']++;
}

// 媒体は問合数の多い順
uasort($by_media, fn($a, $b) => $b['inq'] <=> $a['inq']);

$page_title = '集計';
$active = 'stats';
require __DIR__ . '/includes/header.php';
?>

<h1>集計ダッシュボード</h1>

<form class="filterbar" method="get" action="stats.php">
  <div class="field">
    <label>校舎</label>
    <select name="campus" onchange="this.form.submit()">
      <option value="">すべての校舎</option>
      <?php foreach ($campuses as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ($f_campus !== '' && (int)$f_campus === (int)$c['id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field"><button class="btn" type="submit">表示</button></div>
</form>

<!-- サマリーカード -->
<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:12px; margin-bottom:20px">
  <div class="card" style="margin:0"><div class="muted">問合総数</div><div style="font-size:28px;font-weight:700"><?= $tot['inq'] ?></div></div>
  <div class="card" style="margin:0"><div class="muted">体験数</div><div style="font-size:28px;font-weight:700"><?= $tot['trial'] ?></div></div>
  <div class="card" style="margin:0"><div class="muted">入塾数</div><div style="font-size:28px;font-weight:700;color:var(--green)"><?= $tot['enroll'] ?></div></div>
  <div class="card" style="margin:0"><div class="muted">問→入率</div><div style="font-size:28px;font-weight:700;color:var(--blue)"><?= rate($tot['enroll'], $tot['inq']) ?></div></div>
  <div class="card" style="margin:0"><div class="muted">検討中</div><div style="font-size:28px;font-weight:700;color:var(--amber)"><?= $tot['consider'] ?></div></div>
</div>

<!-- 学年別 -->
<h2>学年別 転換率</h2>
<div class="table-wrap">
  <table class="stat">
    <thead>
      <tr>
        <th>学年</th><th>問合</th><th>体験</th><th>入塾</th>
        <th>検討中</th><th>見送り</th>
        <th>問→体率</th><th>問→入率</th><th>体→入率</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($by_grade as $g => $s): ?>
        <?php if ($s['inq'] === 0) continue; ?>
        <tr>
          <td class="rowhead"><?= h($g) ?></td>
          <td><?= $s['inq'] ?></td>
          <td><?= $s['trial'] ?></td>
          <td><?= $s['enroll'] ?></td>
          <td><?= $s['consider'] ?></td>
          <td><?= $s['pass'] ?></td>
          <td class="rate"><?= rate($s['trial'], $s['inq']) ?></td>
          <td class="rate"><?= rate($s['enroll'], $s['inq']) ?></td>
          <td class="rate"><?= rate($s['enroll'], $s['trial']) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr style="font-weight:700; background:#f0f9ff">
        <td class="rowhead">合計</td>
        <td><?= $tot['inq'] ?></td>
        <td><?= $tot['trial'] ?></td>
        <td><?= $tot['enroll'] ?></td>
        <td><?= $tot['consider'] ?></td>
        <td><?= $tot['pass'] ?></td>
        <td class="rate"><?= rate($tot['trial'], $tot['inq']) ?></td>
        <td class="rate"><?= rate($tot['enroll'], $tot['inq']) ?></td>
        <td class="rate"><?= rate($tot['enroll'], $tot['trial']) ?></td>
      </tr>
    </tbody>
  </table>
</div>

<!-- 媒体別 -->
<h2>媒体別 集計</h2>
<?php if (!$by_media): ?>
  <div class="card empty">データがありません。</div>
<?php else: ?>
<div class="table-wrap">
  <table class="stat">
    <thead><tr><th>媒体</th><th>問合</th><th>体験</th><th>入塾</th><th>問→入率</th><th>構成比</th></tr></thead>
    <tbody>
      <?php foreach ($by_media as $m => $s): ?>
        <tr>
          <td class="rowhead"><?= h($m) ?></td>
          <td><?= $s['inq'] ?></td>
          <td><?= $s['trial'] ?></td>
          <td><?= $s['enroll'] ?></td>
          <td class="rate"><?= rate($s['enroll'], $s['inq']) ?></td>
          <td class="rate"><?= rate($s['inq'], $tot['inq']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- 校舎別 -->
<?php if ($f_campus === '' && count($campuses) > 1): ?>
<h2>校舎別 サマリー</h2>
<div class="table-wrap">
  <table class="stat">
    <thead><tr><th>校舎</th><th>問合</th><th>体験</th><th>入塾</th><th>問→入率</th></tr></thead>
    <tbody>
      <?php foreach ($campuses as $c): $cid = (int)$c['id']; $s = $by_campus[$cid] ?? ['inq'=>0,'trial'=>0,'enroll'=>0]; ?>
        <tr>
          <td class="rowhead"><?= h($c['name']) ?></td>
          <td><?= $s['inq'] ?></td>
          <td><?= $s['trial'] ?></td>
          <td><?= $s['enroll'] ?></td>
          <td class="rate"><?= rate($s['enroll'], $s['inq']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<p class="muted" style="margin-top:16px; font-size:12px">
  ※ 体験 = 「体験実施」が〇の件数 ／ 入塾 = 「結果」が入塾の件数。集計の定義は運用に合わせて調整できます。
</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
