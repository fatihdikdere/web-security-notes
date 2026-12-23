<?php

$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

file_put_contents(__DIR__ . '/access.log', $user_agent . "\n", FILE_APPEND);

$page = $_GET['page'] ?? 'home.php';

echo "<h1>Welcome to the LFI to RCE Lab</h1>";
echo "<p>Loading page: " . htmlspecialchars($page) . "</p><hr>";

include($page);