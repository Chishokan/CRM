<?php
// =====================================================================
//  問い合わせ一覧（検索・絞り込み）
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

$campuses = fetch_campuses();

// --- 絞り込み条件 ---
$f_campus = get('campus');
$f_grade  = get('grade');
$f_media  = get('media');
$f_result = get('result');
$f_q      = get('q');

$where  = [];
$params = [];

if ($f_campus !== '' && ctype_digit($f_campus)) {
    $where[] = 'l.campus_id = ?';
    $params[] = (int)$f_campus;
}
if ($f_grade !== '') {
    $where[] = 'l.grade = ?';
    $params[] = $f_grade;
}
if ($f_media !== '') {
    $where[] = 'l.media = ?';
    $params[] = $f_media;
}
if ($f_result !== '') {
    if ($f_result === '__none__') {
        $where[] = "(l.result IS NULL OR l.result = '')";
    } else {
        $where[] = 'l.result = ?';
        $params[] = $f_result;
    }
}
if ($f_q !== '') {
    $where[] = '(l.student_name LIKE ? OR l.student_kana LIKE ? OR l.guardian_name LIKE ? OR l.phone LIKE ? OR l.school_name LIKE ? OR l.notes LIKE ?)';
    $like = '%' . $f_q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

$sql = 'SELECT l.*, c.name AS campus_name
        FROM leads l
        JOIN campuses c ON c.id = l.campus_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY l.inquiry_date DESC, l.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// 件数
$total = count($rows);

$page_title = '問い合わせ一覧';
$active = 'list';
require __DIR__ . '/includes/header.php';

// 結果バッジの色分け
function result_badge(?string $r): string
{
    $r = (string)$r;
    if ($r === '') return '';
    $cls = 'gray';
    if ($r === '入塾') $cls = 'ok';
    elseif ($r === '講習会申込') $cls = 'info';
    elseif ($r === '検討中') $cls = 'warn';
    elseif ($r === '見送り') $cls = 'ng';
    return '<span class="badge ' . $cls . '">' . h($r) . '</span>';
}
?>

<h1>問い合わせ一覧 <span class="muted" style="font-size:14px">（<?= $total ?>件）</span></h1>

<form class="filterbar" method="get" action="index.php">
  <div class="field">
    <label>校舎</label>
    <select name="campus">
      <option value="">すべて</option>
      <?php foreach ($campuses as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ($f_campus !== '' && (int)$f_campus === (int)$c['id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label>学年</label>
    <select name="grade"><option value="">すべて</option><?= options_html(GRADES, $f_grade, false) ?></select>
  </div>
  <div class="field">
    <label>媒体</label>
    <select name="media"><option value="">すべて</option><?= options_html(MEDIA_OPTIONS, $f_media, false) ?></select>
  </div>
  <div class="field">
    <label>結果</label>
    <select name="result">
      <option value="">すべて</option>
      <option value="__none__" <?= $f_result === '__none__' ? 'selected' : '' ?>>未設定（対応中）</option>
      <?= options_html(RESULT_OPTIONS, $f_result, false) ?>
    </select>
  </div>
  <div class="field" style="flex:1; min-width:200px">
    <label>フリーワード（氏名・電話・学校・備考）</label>
    <input type="search" name="q" value="<?= h($f_q) ?>" placeholder="検索...">
  </div>
  <div class="field">
    <button class="btn" type="submit">絞り込み</button>
  </div>
  <div class="field">
    <a class="btn btn-sub" href="index.php">クリア</a>
  </div>
</form>

<div style="margin-bottom:12px; display:flex; gap:8px; flex-wrap:wrap">
  <a class="btn" href="lead_edit.php">＋ 新規登録</a>
  <a class="btn btn-sub" href="export.php?<?= h(http_build_query(['campus'=>$f_campus,'grade'=>$f_grade,'media'=>$f_media,'result'=>$f_result,'q'=>$f_q])) ?>">CSVダウンロード</a>
</div>

<?php if ($total === 0): ?>
  <div class="card empty">該当する問い合わせはありません。</div>
<?php else: ?>
<div class="table-wrap">
  <table class="grid">
    <thead>
      <tr>
        <th>操作</th>
        <th>校舎</th>
        <th>日付</th>
        <th>生徒氏名</th>
        <th>学年</th>
        <th>学校</th>
        <th>電話番号</th>
        <th>媒体</th>
        <th>受講期</th>
        <th>連絡</th>
        <th>体験日</th>
        <th>体験</th>
        <th>提案面談</th>
        <th>本人OK</th>
        <th>結果</th>
        <th>保護者名</th>
        <th>備考</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><a class="btn btn-sub btn-sm" href="lead_edit.php?id=<?= (int)$r['id'] ?>">編集</a></td>
          <td class="nowrap"><?= h($r['campus_name']) ?></td>
          <td class="nowrap"><?= h(fmt_date($r['inquiry_date'])) ?></td>
          <td class="nowrap"><strong><?= h($r['student_name']) ?></strong><?php if ($r['student_kana']): ?><br><span class="muted" style="font-size:11px"><?= h($r['student_kana']) ?></span><?php endif; ?></td>
          <td class="nowrap"><?= h($r['grade']) ?></td>
          <td class="nowrap"><?= h($r['school_name']) ?></td>
          <td class="nowrap"><?= h($r['phone']) ?></td>
          <td class="nowrap"><?= h($r['media']) ?></td>
          <td class="nowrap"><?= h($r['term']) ?></td>
          <td class="nowrap"><?= h($r['contact_status']) ?></td>
          <td class="nowrap"><?= h(fmt_date($r['trial_date'])) ?></td>
          <td class="nowrap" style="text-align:center"><?= h($r['trial_done']) ?></td>
          <td class="nowrap"><?= h(fmt_date($r['proposal_date'])) ?></td>
          <td class="nowrap" style="text-align:center"><?= h($r['self_ok']) ?></td>
          <td class="nowrap"><?= result_badge($r['result']) ?></td>
          <td class="nowrap"><?= h($r['guardian_name']) ?></td>
          <td class="notes"><?= nl2br(h($r['notes'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
