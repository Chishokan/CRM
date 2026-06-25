<?php
// =====================================================================
//  CSVエクスポート（一覧の絞り込み条件を引き継いで出力）
//  Excelで開けるよう UTF-8 BOM 付き
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

$where  = [];
$params = [];

$f_campus = get('campus');
$f_grade  = get('grade');
$f_media  = get('media');
$f_result = get('result');
$f_q      = get('q');

if ($f_campus !== '' && ctype_digit($f_campus)) { $where[] = 'l.campus_id = ?'; $params[] = (int)$f_campus; }
if ($f_grade !== '')  { $where[] = 'l.grade = ?';  $params[] = $f_grade; }
if ($f_media !== '')  { $where[] = 'l.media = ?';  $params[] = $f_media; }
if ($f_result !== '') {
    if ($f_result === '__none__') { $where[] = "(l.result IS NULL OR l.result = '')"; }
    else { $where[] = 'l.result = ?'; $params[] = $f_result; }
}
if ($f_q !== '') {
    $where[] = '(l.student_name LIKE ? OR l.student_kana LIKE ? OR l.guardian_name LIKE ? OR l.phone LIKE ? OR l.school_name LIKE ? OR l.notes LIKE ?)';
    $like = '%' . $f_q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

$sql = 'SELECT c.name AS campus_name, l.* FROM leads l JOIN campuses c ON c.id = l.campus_id';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY l.campus_id, l.inquiry_date, l.id';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'leads_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// Excel互換のためBOM
fwrite($out, "\xEF\xBB\xBF");

// ヘッダー行
$header = ['校舎'];
foreach (FIELD_LABELS as $label) { $header[] = $label; }
fputcsv($out, $header);

foreach ($rows as $r) {
    $line = [$r['campus_name']];
    foreach (array_keys(FIELD_LABELS) as $col) {
        $val = $r[$col] ?? '';
        // 日付列はそのままYYYY-MM-DD
        $line[] = $val;
    }
    fputcsv($out, $line);
}
fclose($out);
exit;
