<?php
// =====================================================================
//  CSV取込（インポート）
//   - エクスポートと同じ列構成のCSVを取り込めます
//   - 1行目はヘッダー（日本語ラベル）
//   - 「校舎」列が既存校舎名と一致すればその校舎へ、
//     一致しなければ下で選んだ「取込先校舎」へ登録します
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$campuses = fetch_campuses();
$result_msg = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $default_campus = (int)post('default_campus');
    if ($default_campus <= 0) {
        $errors[] = '取込先の校舎を選択してください。';
    }
    if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
        $errors[] = 'CSVファイルを選択してください。';
    }

    if (!$errors) {
        // 校舎名 → id のマップ
        $campus_by_name = [];
        foreach ($campuses as $c) {
            $campus_by_name[trim($c['name'])] = (int)$c['id'];
        }

        $fh = fopen($_FILES['csv']['tmp_name'], 'r');
        // 先頭にBOMがあれば読み飛ばす
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }

        $header = fgetcsv($fh);
        if (!$header) {
            $errors[] = 'CSVのヘッダー行が読み取れませんでした。';
        } else {
            // ラベル → 列index
            $header = array_map(fn($x) => trim((string)$x), $header);
            $idx = [];
            foreach ($header as $i => $label) {
                $idx[$label] = $i;
            }

            $date_fields = ['inquiry_date', 'trial_date', 'proposal_date', 'close_date'];

            $cols = array_keys(FIELD_LABELS); // DBカラム
            $insert = db()->prepare(
                'INSERT INTO leads
                (campus_id, inquiry_date, student_name, student_kana, school_name, phone, grade,
                 media, term, contact_status, trial_date, trial_done, proposal_date, self_ok,
                 close_date, result, guardian_name, postal_code, address, notes)
                 VALUES
                (:campus_id, :inquiry_date, :student_name, :student_kana, :school_name, :phone, :grade,
                 :media, :term, :contact_status, :trial_date, :trial_done, :proposal_date, :self_ok,
                 :close_date, :result, :guardian_name, :postal_code, :address, :notes)'
            );

            $imported = 0;
            $skipped = 0;

            while (($r = fgetcsv($fh)) !== false) {
                // 空行スキップ
                if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) {
                    continue;
                }

                $get = function (string $label) use ($r, $idx) {
                    return isset($idx[$label], $r[$idx[$label]]) ? trim((string)$r[$idx[$label]]) : '';
                };

                $data = [];
                foreach ($cols as $col) {
                    $label = FIELD_LABELS[$col];
                    $val = $get($label);
                    if (in_array($col, $date_fields, true)) {
                        $val = normalize_date($val);
                    }
                    $data[$col] = $val;
                }

                // 必須: 生徒氏名
                if (($data['student_name'] ?? '') === '') {
                    $skipped++;
                    continue;
                }

                // 校舎決定
                $campus_label = $get('校舎');
                $cid = $campus_by_name[$campus_label] ?? $default_campus;
                $data['campus_id'] = $cid;

                $insert->execute($data);
                $imported++;
            }

            $result_msg = "取込完了：{$imported}件を登録、{$skipped}件をスキップ（氏名なし等）しました。";
        }
        fclose($fh);
    }
}

$page_title = 'CSV取込';
$active = 'csv';
require __DIR__ . '/includes/header.php';
?>

<h1>CSV取込</h1>

<?php if ($result_msg): ?>
  <div class="flash"><?= h($result_msg) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
  <div class="flash" style="background:#fef2f2;border-color:#fecaca;color:#991b1b">
    <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" action="import.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="formrow" style="margin-bottom:14px">
      <label>CSVファイル（UTF-8）</label>
      <input type="file" name="csv" accept=".csv" required>
    </div>
    <div class="formrow" style="margin-bottom:14px; max-width:320px">
      <label>取込先の校舎（「校舎」列が一致しない行の登録先）</label>
      <select name="default_campus" required>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn" type="submit">取り込む</button>
  </form>
</div>

<div class="card">
  <h2 style="margin-top:0">CSVの形式について</h2>
  <ul class="muted" style="line-height:1.8">
    <li>1行目はヘッダー行。次の列名（日本語）に対応します（過不足・順不同OK）。</li>
    <li><strong>校舎, <?= h(implode(', ', array_values(FIELD_LABELS))) ?></strong></li>
    <li>「CSVダウンロード」で出力したファイルをそのまま取り込めます。</li>
    <li>日付列（日付・体験日・入塾提案面談日・クローズ予定日）は <code>2026-06-25</code> や <code>2026/6/25</code> 形式を推奨。解釈できない値は空欄として取り込みます。</li>
    <li>「生徒氏名」が空の行はスキップします。</li>
    <li>Googleスプレッドシートからは「ファイル → ダウンロード → カンマ区切り（.csv）」で各シートを書き出せます。</li>
  </ul>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
