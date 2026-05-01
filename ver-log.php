<?php
$log_files = [
    '/var/log/apache2/error.log',
    ini_get('error_log'),
    __DIR__ . '/error_log',
    __DIR__ . '/../logs/error_log'
];

foreach ($log_files as $file) {
    if (file_exists($file)) {
        echo "<h3>Archivo: $file</h3>";
        echo "<pre>" . htmlspecialchars(shell_exec("tail -100 $file")) . "</pre>";
        break;
    }
}
?>