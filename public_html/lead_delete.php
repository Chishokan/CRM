<?php
// =====================================================================
//  問い合わせ削除
// =====================================================================
require_once __DIR__ . '/includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$id    = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$token = $_GET['csrf'] ?? '';

if (!$id || empty($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    http_response_code(400);
    exit('不正なリクエストです。');
}

db()->prepare('DELETE FROM leads WHERE id = ?')->execute([$id]);

$_SESSION['flash'] = '問い合わせを削除しました。';
header('Location: index.php');
exit;
