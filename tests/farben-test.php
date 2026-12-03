<?php
// Farbregel: kein gold/braun/dunkelgrün in eigenen Dateien
$bad = array('#d6b36b','#7b4b00','#c77700','#fff4df','#fff5e5','#116b3b','#397b59','#172c28','#315f50','#203e36','#cddcd5');
$dir = __DIR__ . '/../mgd-wordpress-mcp/assets';
foreach (array_merge(glob($dir . '/*.css'), glob($dir . '/*.svg'), glob($dir . '/branding/*.svg')) as $f) {
    $s = strtolower(file_get_contents($f));
    foreach ($bad as $c) {
        if (false !== strpos($s, $c)) { fwrite(STDERR, "FAIL $c in " . basename($f) . "\n"); exit(1); }
    }
}
echo "OK Farben\n";
