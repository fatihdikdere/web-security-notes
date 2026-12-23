<?php
/**
 * Vulnerable "server" — PHP Object Injection via session cookie.
 * Çalıştır: php -S localhost:8000 (bu klasörde)
 *
 * Zafiyet: `session` cookie'si base64 decode edilip doğrudan unserialize()
 * ediliyor; allowed_classes kısıtlaması veya input validation yok.
 */

class Session {
    public $username = "guest";
    public $logfile = "session.log";
    public $data = "";

    public function __destruct() {
        file_put_contents($this->logfile, $this->data);
    }
}

$cookie_session = $_COOKIE['session'] ?? null;

if (isset($cookie_session)) {
    $object_base64_decoded = base64_decode($cookie_session);
    $object = unserialize($object_base64_decoded);
}
