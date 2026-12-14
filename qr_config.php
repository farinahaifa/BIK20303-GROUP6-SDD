<?php
// Set this to the address customers can reach on the same Wi-Fi network.
// Example for XAMPP: http://192.168.1.15/restaurant_project
// Leave blank to use the current browser host automatically.
$SITE_BASE_URL = '';

function site_base_url(): string {
    global $SITE_BASE_URL;
    if (!empty($SITE_BASE_URL)) return rtrim($SITE_BASE_URL, '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $folder = rtrim($script, '/');
    return $scheme . '://' . $host . ($folder ? $folder : '');
}
?>
