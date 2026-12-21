<?php
/**
 * strcmp() array bypass demo
 * Çalıştır:  php strcmp_bypass.php
 *
 * Zafiyet: strcmp'ye string yerine ARRAY verilince PHP<8'de NULL döner
 * (+warning). `strcmp(...) == 0` kontrolü NULL==0 → true → bypass.
 * Web'de: ?password[]=  gibi dizi parametresiyle tetiklenir.
 */

error_reporting(E_ALL & ~E_WARNING);   // demo çıktısını temiz tut

function check_vuln($input, $secret) {
    // yaygın hatalı kalıp
    try {
        if (strcmp($input, $secret) == 0) {   // PHP<8: strcmp(array,..)=NULL, NULL==0 → true
            return "ACCESS GRANTED";
        }
        return "denied";
    } catch (TypeError $e) {
        return "TypeError (PHP8 bypass'i kapatti, ama kod coker)";
    }
}

$secret = "s3cr3t";

echo "PHP sürümü: " . PHP_VERSION . "\n\n";
echo "normal yanlış:  " . check_vuln("wrong", $secret) . "\n";
echo "dogru parola:   " . check_vuln("s3cr3t", $secret) . "\n";
echo "ARRAY bypass:   " . check_vuln([], $secret) . "\n";   // ?password[]=

/*
 * Beklenen (PHP 7): ARRAY bypass → ACCESS GRANTED.
 * PHP 8: strcmp(array,...) TypeError fırlatır → bypass kapanır (ama kod çöker).
 * Fix: tipi doğrula (is_string), === kullan, strcmp dönüşünü === 0 ile kontrol et.
 */
