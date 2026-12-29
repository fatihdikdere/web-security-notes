<?php
/**
 * Capstone 2 — zafiyetli hedef: PostgreSQL SQLi → credential → RCE
 * Çalıştır: php -S localhost:8000   (PostgreSQL ayakta olmalı; bkz. README)
 *
 * Zafiyet: $_GET['q'] doğrudan sorguya concat ediliyor (SQLi). Uygulama native
 * pg_query() kullanıyor (simple protocol → STACKED query çalışır) ve DB'ye
 * SUPERUSER ile bağlanıyor → COPY FROM PROGRAM ile RCE.
 */
$conn = pg_connect("host=127.0.0.1 port=5432 dbname=shop user=appuser password=apppass");
$q = $_GET['q'] ?? '';
$sql = "SELECT name, price FROM products WHERE name ILIKE '%$q%'";   // VULNERABLE concat
$res = @pg_query($conn, $sql);                                       // stacked query (;) çalışır
if ($res) {
    while ($row = pg_fetch_assoc($res)) {
        echo htmlspecialchars($row['name']) . " - $" . $row['price'] . "<br>\n";
    }
} else {
    http_response_code(500);
    echo "DB error";
}
