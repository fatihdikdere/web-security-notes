<?php
/**
 * Type Juggling — auth bypass demo
 * Çalıştır:  php type_juggling.php
 *
 * Zafiyet: login kodunun `==` (loose) kullanması. PHP<8'de string→int cast
 * yüzünden beklenmedik eşitlikler çıkar. `===` (strict) bunu kapatır.
 */

// --- Zafiyetli kontrol ---
function login_vuln($user_input_pin) {
    $real_pin = 0;                       // sunucuda saklanan PIN sayı olarak tutuluyor
    if ($user_input_pin == $real_pin) {  // LOOSE: "abc" == 0  → PHP<8'de true
        return "ACCESS GRANTED";
    }
    return "denied";
}

// --- Güvenli kontrol ---
function login_safe($user_input_pin) {
    $real_pin = 0;
    if ($user_input_pin === $real_pin) { // STRICT: tip de kontrol edilir
        return "ACCESS GRANTED";
    }
    return "denied";
}

echo "PHP sürümü: " . PHP_VERSION . "\n\n";

$payloads = ["abc", "0e1", "", "1234", 0];
foreach ($payloads as $p) {
    printf("input=%-6s | vuln(==): %-15s | safe(===): %s\n",
        var_export($p, true), login_vuln($p), login_safe($p));
}

/*
 * Beklenen (PHP 7): input="abc" → vuln ACCESS GRANTED (bypass!), safe denied.
 * PHP 8+: string→int juggling düzeltildi, "abc" artık bypass etmez.
 * Ders: auth'ta ASLA ==; === + sabit-zaman karşılaştırma kullan.
 */
