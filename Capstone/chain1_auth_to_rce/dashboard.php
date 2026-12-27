<?php
/**
 * Capstone zinciri — AŞAMA 2: Authenticated RCE (PHP object injection)
 *
 * Sadece giriş yapmış admin erişebilir (AŞAMA 1 ile elde edilen session gerekir).
 * Zafiyet: `profile` cookie'si base64-decode + unserialize ediliyor. Avatar class'ının
 * __destruct'ı attacker-kontrollü path/data ile file_put_contents çağırıyor → webshell.
 */
session_start();
if (empty($_SESSION['admin'])) {
    http_response_code(401);
    echo "Unauthorized — login first";
    exit;
}

class Avatar {
    public $path = "default.png";
    public $data = "";
    public function __destruct() {
        file_put_contents($this->path, $this->data);   // SINK (sabit, sunucuda)
    }
}

if (isset($_COOKIE['profile'])) {
    unserialize(base64_decode($_COOKIE['profile']));    // VULNERABLE: POI
}

echo "Welcome to the admin dashboard";