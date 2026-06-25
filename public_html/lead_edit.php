<?php
// =====================================================================
//  問い合わせ 新規登録 / 編集
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

$campuses = fetch_campuses();
if (!$campuses) {
    // 校舎が無いと登録できない
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['flash'] = 'まず校舎を1つ以上登録してください。';
    header('Location: campuses.php');
    exit;
}

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

// 編集フィールド一覧
$fields = [
    'campus_id', 'inquiry_date', 'student_name', 'student_kana', 'school_name',
    'phone', 'grade', 'media', 'term', 'contact_status', 'trial_date', 'trial_done',
    'proposal_date', 'self_ok', 'close_date', 'result', 'guardian_name',
    'postal_code', 'address', 'notes',
];

// --- 保存処理 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [];
    foreach ($fields as $f) {
        $data[$f] = post($f);
    }

    // バリデーション
    if ($data['student_name'] === '') {
        $errors[] = '生徒氏名は必須です。';
    }
    if (!ctype_digit($data['campus_id']) || (int)$data['campus_id'] <= 0) {
        $errors[] = '校舎を選択してください。';
    }

    // 日付の正規化
    foreach (['inquiry_date', 'trial_date', 'proposal_date', 'close_date'] as $df) {
        $data[$df] = normalize_date($data[$df]);
    }

    if (!$errors) {
        if ($id > 0) {
            $sql = 'UPDATE leads SET
                campus_id=:campus_id, inquiry_date=:inquiry_date, student_name=:student_name,
                student_kana=:student_kana, school_name=:school_name, phone=:phone, grade=:grade,
                media=:media, term=:term, contact_status=:contact_status, trial_date=:trial_date,
                trial_done=:trial_done, proposal_date=:proposal_date, self_ok=:self_ok,
                close_date=:close_date, result=:result, guardian_name=:guardian_name,
                postal_code=:postal_code, address=:address, notes=:notes
                WHERE id=:id';
            $params = $data;
            $params['id'] = $id;
            db()->prepare($sql)->execute($params);
            $msg = '問い合わせを更新しました。';
        } else {
            $sql = 'INSERT INTO leads
                (campus_id, inquiry_date, student_name, student_kana, school_name, phone, grade,
                 media, term, contact_status, trial_date, trial_done, proposal_date, self_ok,
                 close_date, result, guardian_name, postal_code, address, notes)
                VALUES
                (:campus_id, :inquiry_date, :student_name, :student_kana, :school_name, :phone, :grade,
                 :media, :term, :contact_status, :trial_date, :trial_done, :proposal_date, :self_ok,
                 :close_date, :result, :guardian_name, :postal_code, :address, :notes)';
            db()->prepare($sql)->execute($data);
            $msg = '問い合わせを登録しました。';
        }
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['flash'] = $msg;
        header('Location: index.php');
        exit;
    }

    // エラー時は入力値を保持
    $row = $data;
} elseif ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM leads WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit('指定の問い合わせが見つかりません。');
    }
} else {
    // 新規初期値
    $row = array_fill_keys($fields, '');
    $row['campus_id'] = $campuses[0]['id'];
}

// 値取得ヘルパー
$v = function (string $k) use ($row): string {
    return isset($row[$k]) ? (string)$row[$k] : '';
};

$page_title = $id > 0 ? '問い合わせ編集' : '問い合わせ新規登録';
$active = $id > 0 ? 'list' : 'new';
require __DIR__ . '/includes/header.php';
?>

<h1><?= $id > 0 ? '問い合わせ編集' : '問い合わせ新規登録' ?></h1>

<?php if ($errors): ?>
  <div class="flash" style="background:#fef2f2;border-color:#fecaca;color:#991b1b">
    <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="lead_edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" class="card">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

  <div class="formgrid">
    <div class="formrow">
      <label>校舎 <span style="color:var(--red)">*</span></label>
      <select name="campus_id" required>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= ((int)$v('campus_id') === (int)$c['id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="formrow">
      <label>問い合わせ日付</label>
      <input type="date" name="inquiry_date" value="<?= h($v('inquiry_date')) ?>">
    </div>

    <div class="formrow">
      <label>生徒氏名 <span style="color:var(--red)">*</span></label>
      <input type="text" name="student_name" value="<?= h($v('student_name')) ?>" required>
    </div>
    <div class="formrow">
      <label>フリガナ</label>
      <input type="text" name="student_kana" value="<?= h($v('student_kana')) ?>">
    </div>

    <div class="formrow">
      <label>学校名</label>
      <input type="text" name="school_name" value="<?= h($v('school_name')) ?>">
    </div>
    <div class="formrow">
      <label>学年</label>
      <select name="grade"><?= options_html(GRADES, $v('grade')) ?></select>
    </div>

    <div class="formrow">
      <label>電話番号</label>
      <input type="text" name="phone" value="<?= h($v('phone')) ?>">
    </div>
    <div class="formrow">
      <label>媒体</label>
      <input type="text" name="media" value="<?= h($v('media')) ?>" list="media_list">
      <datalist id="media_list"><?= datalist_html(MEDIA_OPTIONS) ?></datalist>
    </div>

    <div class="formrow">
      <label>受講期</label>
      <input type="text" name="term" value="<?= h($v('term')) ?>" list="term_list">
      <datalist id="term_list"><?= datalist_html(TERM_OPTIONS) ?></datalist>
    </div>
    <div class="formrow">
      <label>連絡</label>
      <select name="contact_status"><?= options_html(CONTACT_OPTIONS, $v('contact_status')) ?></select>
    </div>

    <div class="formrow">
      <label>体験日</label>
      <input type="date" name="trial_date" value="<?= h($v('trial_date')) ?>">
    </div>
    <div class="formrow">
      <label>体験実施</label>
      <select name="trial_done"><?= options_html(FLAG_OPTIONS, $v('trial_done')) ?></select>
    </div>

    <div class="formrow">
      <label>入塾/講習会 提案面談日</label>
      <input type="date" name="proposal_date" value="<?= h($v('proposal_date')) ?>">
    </div>
    <div class="formrow">
      <label>本人OK</label>
      <select name="self_ok"><?= options_html(FLAG_OPTIONS, $v('self_ok')) ?></select>
    </div>

    <div class="formrow">
      <label>クローズ予定日</label>
      <input type="date" name="close_date" value="<?= h($v('close_date')) ?>">
    </div>
    <div class="formrow">
      <label>結果</label>
      <select name="result"><?= options_html(RESULT_OPTIONS, $v('result')) ?></select>
    </div>

    <div class="formrow">
      <label>保護者名</label>
      <input type="text" name="guardian_name" value="<?= h($v('guardian_name')) ?>">
    </div>
    <div class="formrow">
      <label>郵便番号</label>
      <input type="text" name="postal_code" value="<?= h($v('postal_code')) ?>" placeholder="例: 857-0000">
    </div>

    <div class="formrow full">
      <label>住所</label>
      <input type="text" name="address" value="<?= h($v('address')) ?>">
    </div>

    <div class="formrow full">
      <label>備考（架電日時・検討中理由・見送り理由・補足事項）</label>
      <textarea name="notes" rows="5"><?= h($v('notes')) ?></textarea>
    </div>
  </div>

  <div class="form-actions">
    <button class="btn" type="submit"><?= $id > 0 ? '更新する' : '登録する' ?></button>
    <a class="btn btn-sub" href="index.php">キャンセル</a>
    <?php if ($id > 0): ?>
      <span style="flex:1"></span>
      <a class="btn btn-danger" href="lead_delete.php?id=<?= $id ?>&csrf=<?= h(csrf_token()) ?>"
         onclick="return confirm('この問い合わせを削除します。よろしいですか？');">削除</a>
    <?php endif; ?>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
