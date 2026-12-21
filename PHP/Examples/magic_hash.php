<?php
/**
 * Magic Hash — "0e" hash collision ile auth bypass demo
 * Çalıştır:  php magic_hash.php
 *
 * Zafiyet: hash'ler `==` ile karşılaştırılıyor. "0e" + sadece rakam içeren
 * hash'ler bilimsel gösterimde 0'a eşit sayılır → iki farklı girdinin hash'i
 * `==` ile eşit çıkar.
 */

// md5'i 0e+rakam olan klasik magic string'ler
$magic = ["240610708", "QNKCDZO", "aabg7XSs", "0e1137126905"];

echo "PHP sürümü: " . PHP_VERSION . "\n\n";
foreach ($magic as $m) {
    echo str_pad($m, 14) . " => md5 = " . md5($m) . "\n";
}

echo "\n--- Karşılaştırma ---\n";
$a = "240610708";   // md5 = 0e462097431906509019562988736854
$b = "QNKCDZO";     // md5 = 0e830400451993494058024219903391

var_dump(md5($a) == md5($b));   // LOOSE  → true  (0 == 0)  BYPASS
var_dump(md5($a) === md5($b));  // STRICT → false (string farklı)
var_dump(hash_equals(md5($a), md5($b))); // güvenli → false

/*
 * Senaryo: if (md5($_GET['token']) == $stored_hash) {...}
 *   $stored_hash de 0e... ise, saldırgan herhangi bir magic string ile geçer.
 * Fix: === veya hash_equals(); mümkünse hash'i ham karşılaştırma.
 */
