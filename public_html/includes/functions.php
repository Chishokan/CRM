<?php
// =====================================================================
//  共通関数・マスタ定数
// =====================================================================
require_once __DIR__ . '/db.php';

// ---- マスタ定数（選択肢） ----------------------------------------------

// 学年
const GRADES = ['小2', '小3', '小4', '小5', '小6', '中1', '中2', '中3', '高1', '高2', '高3'];

// 媒体（流入経路）。datalistの候補として使用（自由入力も可）
const MEDIA_OPTIONS = [
    '友人紹介', '兄弟生', '保護者紹介', '校舎を知っていた',
    'HP', '塾ナビ', 'チラシ', '看板', '門配',
    'コエテコ', 'Ameba塾探し', 'QUREO', 'DOJO',
    '模試', '講習会リピーター', 'DMリスト', 'その他',
];

// 受講期
const TERM_OPTIONS = ['通常', '講習会', '模試', 'その他イベント'];

// 連絡
const CONTACT_OPTIONS = ['済', '不通'];

// 結果
const RESULT_OPTIONS = ['入塾', '講習会申込', '検討中', '見送り', 'クローズ'];

// 〇/空 のフラグ系
const FLAG_OPTIONS = ['〇'];

// 一覧で編集できる列以外に、CSVや表示で使う列の日本語ラベル
const FIELD_LABELS = [
    'inquiry_date'   => '日付',
    'student_name'   => '生徒氏名',
    'student_kana'   => 'フリガナ',
    'school_name'    => '学校名',
    'phone'          => '電話番号',
    'grade'          => '学年',
    'media'          => '媒体',
    'term'           => '受講期',
    'contact_status' => '連絡',
    'trial_date'     => '体験日',
    'trial_done'     => '体験',
    'proposal_date'  => '入塾提案面談日',
    'self_ok'        => '本人OK',
    'close_date'     => 'クローズ予定日',
    'result'         => '結果',
    'notes'          => '備考',
    'guardian_name'  => '保護者名',
    'postal_code'    => '郵便番号',
    'address'        => '住所',
];

// ---- ヘルパー ---------------------------------------------------------

/** HTMLエスケープ */
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** GETパラメータ取得 */
function get(string $key, $default = ''): string
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

/** POSTパラメータ取得 */
function post(string $key, $default = ''): string
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

/** 日付文字列をDATE型用に正規化（不正値はnull） */
function normalize_date(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    // YYYY-MM-DD / YYYY/MM/DD
    $ts = strtotime($value);
    return $ts !== false ? date('Y-m-d', $ts) : null;
}

/** 表示用に日付を整形（null/空は空文字） */
function fmt_date(?string $value): string
{
    if (!$value || $value === '0000-00-00') {
        return '';
    }
    $ts = strtotime($value);
    return $ts !== false ? date('n/j', $ts) : (string)$value;
}

/** 校舎一覧を取得 */
function fetch_campuses(): array
{
    return db()->query('SELECT * FROM campuses ORDER BY sort_order, id')->fetchAll();
}

/** 校舎IDから名称 */
function campus_name(int $id, array $campuses): string
{
    foreach ($campuses as $c) {
        if ((int)$c['id'] === $id) {
            return $c['name'];
        }
    }
    return '';
}

/** CSRF対策トークン */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** CSRFトークン検証 */
function csrf_check(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('不正なリクエストです (CSRF)。ページを再読み込みしてからお試しください。');
    }
}

/** <select>のoptions生成 */
function options_html(array $values, string $selected, bool $blank = true): string
{
    $html = $blank ? '<option value=""></option>' : '';
    foreach ($values as $v) {
        $sel = ($v === $selected) ? ' selected' : '';
        $html .= '<option value="' . h($v) . '"' . $sel . '>' . h($v) . '</option>';
    }
    return $html;
}

/** <datalist>のoptions生成 */
function datalist_html(array $values): string
{
    $html = '';
    foreach ($values as $v) {
        $html .= '<option value="' . h($v) . '">';
    }
    return $html;
}
