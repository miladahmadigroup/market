<?php
/**
 * Autoloader for Trading AI System
 * بارگذاری خودکار کلاس‌ها
 */

spl_autoload_register(function ($className) {
    $directories = [
        'config/',
        'core/',
        'api/',
        'analysis/',
        'portfolio/',
        'ai/',
        'data/',
        'utils/',
        'web/'
    ];
    
    foreach ($directories as $directory) {
        $file = __DIR__ . '/' . $directory . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    
    return false;
});

// Load configuration files
$config = require_once 'config/settings.php';
date_default_timezone_set($config['app']['timezone']);

// Set error reporting based on debug mode
if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set memory and execution limits
ini_set('memory_limit', $config['performance']['memory_limit']);
ini_set('max_execution_time', $config['performance']['execution_time']);
?>