<?php
/**
 * Capstone zinciri — AŞAMA 1: Auth bypass (type juggling / magic hash)
 *
 * Zafiyet: admin parolasının md5'i `==` (loose) ile karşılaştırılıyor. Saklanan hash
 * bir "magic hash" (0e... + hepsi rakam). Saldırgan admin'in parolasını bilmeden,
 * md5'i de 0e... olan BAŞKA bir string göndererek (0==0) giriş yapar.
 */
session_start();

// Admin'in gerçek parolası "QNKCDZO" (saldırgan bilmiyor); md5'i magic hash:
$ADMIN_HASH = "0e830400451993494058024219903391";   // md5("QNKCDZO")

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if (md5($pw) == $ADMIN_HASH) {        // VULNERABLE: == yerine === olmalı
        $_SESSION['admin'] = true;
        echo "Login successful";
    } else {
        http_response_code(403);
        echo "Login failed";
    }
    exit;
}
echo '<form method="post"><input name="password"><button>Login</button></form>';