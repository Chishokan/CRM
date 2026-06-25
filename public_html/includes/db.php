<?php
// =====================================================================
//  DB接続 (PDO)
// =====================================================================
require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8">';
        echo '<div style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:24px;border:1px solid #e0b4b4;background:#fff6f6;border-radius:8px;color:#9f3a38">';
        echo '<h2>データベースに接続できません</h2>';
        echo '<p><code>public_html/config.php</code> の接続情報（DB名・ユーザー・パスワード・ホスト）が正しいかご確認ください。</p>';
        echo '</div>';
        exit;
    }

    return $pdo;
}
