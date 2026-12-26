<?php
/**
 * Vulnerable password reset — predictable (time-seeded) token
 * Çalıştır: php -S localhost:8000   (bu klasörde)
 *
 * Zafiyet: reset token'ı md5(time()) ile üretiliyor — tamamen zamana bağlı,
 * yani tahmin edilebilir. Saldırgan reset'i tetikleyip üretim anını bilince,
 * dar bir zaman penceresinde token'ı yeniden hesaplar.
 *
 * Akışlar:
 *   POST ?action=request   (username)                 -> token üretir, "mail gönderildi" der (token'ı GÖSTERMEZ)
 *   POST ?action=reset     (username, token, password)-> token doğruysa parolayı değiştirir
 */

$STORE = __DIR__ . '/tokens.json';

function load($f) {
    return file_exists($f) ? json_decode(file_get_contents($f), true) : [];
}

function store($f, $d) {
    file_put_contents($f, json_encode($d));
}

$action = $_GET['action'] ?? '';
$tokens = load($STORE);

if ($action === 'request' && isset($_POST['username'])) {
    $u = $_POST['username'];
    // VULNERABLE: seed = current second. md5(time()) -> predictable.
    $token = md5((string)time());
    $tokens[$u] = $token;
    store($STORE, $tokens);
    echo "Password reset link sent to {$u}'s email.";   // token realistik olarak gizli
    exit;
}

if ($action === 'reset' && isset($_POST['username'], $_POST['token'], $_POST['password'])) {
    $u = $_POST['username'];
    if (isset($tokens[$u]) && hash_equals($tokens[$u], (string)$_POST['token'])) {
        echo "SUCCESS: {$u} password changed to " . htmlspecialchars($_POST['password']);
        unset($tokens[$u]);
        store($STORE, $tokens);
    } else {
        http_response_code(403);
        echo "Invalid or expired token";
    }
    exit;
}

echo "Usage: POST ?action=request (username), then POST ?action=reset (username, token, password)";