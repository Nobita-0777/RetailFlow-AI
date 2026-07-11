<?php
// Auto-detect the base URL path
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// Get the directory path relative to web root
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$base_path = '';

// If we're in /pages/ folder, go up one level
if (strpos($script_dir, '/pages') !== false) {
    $base_path = dirname($script_dir); // This gives us /RetailFlow%20AI
} else {
    $base_path = $script_dir;
}

// Ensure base_path starts with /
if (empty($base_path) || $base_path == '\\' || $base_path == '/') {
    $base_path = '';
}

define('BASE_URL', $protocol . '://' . $host . $base_path);
define('ASSETS_URL', BASE_URL . '/assets');
define('INCLUDES_PATH', __DIR__); // Physical path for PHP includes
?>