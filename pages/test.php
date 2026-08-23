<?php
echo "<h1>PHP is working!</h1>";
echo "<p>Current file: " . __FILE__ . "</p>";
echo "<p>Current folder: " . __DIR__ . "</p>";
echo "<h2>All PHP files in this folder:</h2><pre>";
$files = glob(__DIR__ . '/*.php');
foreach ($files as $f) {
    echo basename($f) . "\n";
}
echo "</pre>";
?>