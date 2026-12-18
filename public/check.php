<?php
header('Content-Type: text/plain');
echo "__DIR__ = " . __DIR__ . "\n\n";
foreach ([
    '../../includes/im_lib.php',
    '../../includes/auth.php',
    '../../includes/header.php',
    '../../includes/footer.php',
    '../../config/database.php',
] as $p) {
    $f = __DIR__ . '/' . $p;
    echo str_pad($p, 32) . (file_exists($f) ? '✅' : '❌ MISSING') . '  ' . (realpath($f) ?: '') . "\n";
}