<?php
/**
 * Helper Functions
 * توابع کمکی سیستم
 */

class Helpers {
    
    /**
     * Format number for display
     */
    public static function formatNumber($number, $decimals = 2) {
        return number_format($number, $decimals);
    }
    
    /**
     * Format currency
     */
    public static function formatCurrency($amount, $currency = 'USD') {
        return $currency . ' ' . number_format($amount, 2);
    }
    
    /**
     * Format percentage
     */
    public static function formatPercentage($value, $decimals = 2) {
        $sign = $value >= 0 ? '+' : '';
        return $sign . number_format($value, $decimals) . '%';
    }
    
    /**
     * Calculate percentage change
     */
    public static function calculatePercentageChange($oldValue, $newValue) {
        if ($oldValue == 0) return 0;
        return (($newValue - $oldValue) / $oldValue) * 100;
    }
    
    /**
     * Validate API response
     */
    public static function validateApiResponse($response) {
        if (!$response) return false;
        if (!is_array($response)) return false;
        return true;
    }
    
    /**
     * Log message to file
     */
    public static function logMessage($message, $level = 'INFO', $data = null) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}";
        
        if ($data) {
            $logEntry .= " | Data: " . json_encode($data);
        }
        
        $logEntry .= "\n";
        
        $logFile = __DIR__ . '/../storage/logs/system.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Cache data
     */
    public static function cacheSet($key, $data, $expiration = 300) {
        $cacheDir = __DIR__ . '/../storage/cache';
        
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $cacheFile = $cacheDir . '/' . md5($key) . '.cache';
        
        $cacheData = [
            'data' => $data,
            'expires' => time() + $expiration
        ];
        
        file_put_contents($cacheFile, serialize($cacheData), LOCK_EX);
    }
    
    /**
     * Get cached data
     */
    public static function cacheGet($key) {
        $cacheFile = __DIR__ . '/../storage/cache/' . md5($key) . '.cache';
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $cacheData = unserialize(file_get_contents($cacheFile));
        
        if (!$cacheData || $cacheData['expires'] < time()) {
            unlink($cacheFile);
            return null;
        }
        
        return $cacheData['data'];
    }
    
    /**
     * Generate response array
     */
    public static function response($success, $data = null, $message = null) {
        return [
            'success' => $success,
            'data' => $data,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Sanitize input
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate email
     */
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Generate random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Check if value is between range
     */
    public static function isBetween($value, $min, $max) {
        return $value >= $min && $value <= $max;
    }
    
    /**
     * Convert timestamp to Persian date
     */
    public static function toPersianDate($timestamp = null) {
        if ($timestamp === null) {
            $timestamp = time();
        }
        
        $persianMonths = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];
        
        // Simple Persian date conversion (would need proper library for accurate conversion)
        $month = (int)date('n', $timestamp);
        $day = date('j', $timestamp);
        $year = date('Y', $timestamp) - 621; // Approximate conversion
        
        return $day . ' ' . $persianMonths[$month] . ' ' . $year;
    }
    
    /**
     * Get client IP address
     */
    public static function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Check if request is AJAX
     */
    public static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Rate limiting
     */
    public static function checkRateLimit($identifier, $maxRequests = 100, $timeWindow = 3600) {
        $cacheKey = "rate_limit_" . md5($identifier);
        $requests = self::cacheGet($cacheKey) ?: [];
        
        $currentTime = time();
        $windowStart = $currentTime - $timeWindow;
        
        // Remove old requests
        $requests = array_filter($requests, function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        // Check if limit exceeded
        if (count($requests) >= $maxRequests) {
            return false;
        }
        
        // Add current request
        $requests[] = $currentTime;
        self::cacheSet($cacheKey, $requests, $timeWindow);
        
        return true;
    }
    
    /**
     * Encrypt data
     */
    public static function encrypt($data, $key = null) {
        if ($key === null) {
            $config = require_once __DIR__ . '/../config/api_keys.php';
            $key = $config['security']['encryption_key'];
        }
        
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt data
     */
    public static function decrypt($encryptedData, $key = null) {
        if ($key === null) {
            $config = require_once __DIR__ . '/../config/api_keys.php';
            $key = $config['security']['encryption_key'];
        }
        
        $data = base64_decode($encryptedData);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
    
    /**
     * File upload handler
     */
    public static function handleFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Invalid parameters.');
        }
        
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('No file sent.');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('Exceeded filesize limit.');
            default:
                throw new RuntimeException('Unknown errors.');
        }
        
        if ($file['size'] > $maxSize) {
            throw new RuntimeException('Exceeded filesize limit.');
        }
        
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        
        if (!empty($allowedTypes) && !in_array($mimeType, $allowedTypes)) {
            throw new RuntimeException('Invalid file format.');
        }
        
        $uploadDir = __DIR__ . '/../storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filename = sprintf('%s.%s',
            sha1_file($file['tmp_name']),
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );
        
        $destination = $uploadDir . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Failed to move uploaded file.');
        }
        
        return [
            'filename' => $filename,
            'path' => $destination,
            'size' => $file['size'],
            'type' => $mimeType
        ];
    }
    
    /**
     * Calculate standard deviation
     */
    public static function calculateStandardDeviation($data) {
        if (empty($data)) return 0;
        
        $mean = array_sum($data) / count($data);
        $variance = array_sum(array_map(function($x) use ($mean) {
            return pow($x - $mean, 2);
        }, $data)) / count($data);
        
        return sqrt($variance);
    }
    
    /**
     * Calculate correlation coefficient
     */
    public static function calculateCorrelation($x, $y) {
        if (count($x) !== count($y) || empty($x)) return 0;
        
        $n = count($x);
        $sumX = array_sum($x);
        $sumY = array_sum($y);
        $sumXY = 0;
        $sumX2 = 0;
        $sumY2 = 0;
        
        for ($i = 0; $i < $n; $i++) {
            $sumXY += $x[$i] * $y[$i];
            $sumX2 += $x[$i] * $x[$i];
            $sumY2 += $y[$i] * $y[$i];
        }
        
        $denominator = sqrt(($n * $sumX2 - $sumX * $sumX) * ($n * $sumY2 - $sumY * $sumY));
        
        if ($denominator == 0) return 0;
        
        return ($n * $sumXY - $sumX * $sumY) / $denominator;
    }
    
    /**
     * Get system performance metrics
     */
    public static function getSystemMetrics() {
        $metrics = [
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'cpu_load' => function_exists('sys_getloadavg') ? sys_getloadavg()[0] : 0,
            'disk_free' => disk_free_space('.'),
            'disk_total' => disk_total_space('.'),
            'php_version' => PHP_VERSION,
            'timestamp' => time()
        ];
        
        $metrics['memory_usage_mb'] = round($metrics['memory_usage'] / 1024 / 1024, 2);
        $metrics['memory_peak_mb'] = round($metrics['memory_peak'] / 1024 / 1024, 2);
        $metrics['disk_free_gb'] = round($metrics['disk_free'] / 1024 / 1024 / 1024, 2);
        $metrics['disk_total_gb'] = round($metrics['disk_total'] / 1024 / 1024 / 1024, 2);
        $metrics['disk_usage_percent'] = round((1 - $metrics['disk_free'] / $metrics['disk_total']) * 100, 2);
        
        return $metrics;
    }
    
    /**
     * Clean old cache files
     */
    public static function cleanOldCache($maxAge = 86400) {
        $cacheDir = __DIR__ . '/../storage/cache';
        
        if (!is_dir($cacheDir)) return;
        
        $files = glob($cacheDir . '/*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (filemtime($file) < time() - $maxAge) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Clean old log files
     */
    public static function cleanOldLogs($maxAge = 2592000) { // 30 days
        $logDir = __DIR__ . '/../storage/logs';
        
        if (!is_dir($logDir)) return;
        
        $files = glob($logDir . '/*.log');
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (filemtime($file) < time() - $maxAge) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Get file size in human readable format
     */
    public static function formatFileSize($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Database backup
     */
    public static function backupDatabase() {
        try {
            $config = require_once __DIR__ . '/../config/database.php';
            $dbConfig = $config['default'];
            
            $backupDir = __DIR__ . '/../storage/backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $filepath = $backupDir . '/' . $filename;
            
            $command = sprintf(
                'mysqldump --host=%s --user=%s --password=%s %s > %s',
                escapeshellarg($dbConfig['host']),
                escapeshellarg($dbConfig['username']),
                escapeshellarg($dbConfig['password']),
                escapeshellarg($dbConfig['database']),
                escapeshellarg($filepath)
            );
            
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0) {
                return [
                    'success' => true,
                    'filename' => $filename,
                    'filepath' => $filepath,
                    'size' => filesize($filepath)
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Database backup failed'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send email notification
     */
    public static function sendNotification($to, $subject, $message, $type = 'info') {
        // Simple email implementation
        // In production, use a proper email library like PHPMailer or SwiftMailer
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: Trading AI System <noreply@trading-ai.local>',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $htmlMessage = "
        <html>
        <body style='font-family: Arial, sans-serif; direction: rtl;'>
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px;'>
                <h2 style='color: #333; margin-bottom: 20px;'>{$subject}</h2>
                <div style='background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #667eea;'>
                    {$message}
                </div>
                <p style='margin-top: 20px; font-size: 12px; color: #666;'>
                    این پیام از سیستم معاملاتی هوشمند ارسال شده است.
                </p>
            </div>
        </body>
        </html>";
        
        return mail($to, $subject, $htmlMessage, implode("\r\n", $headers));
    }
    
    /**
     * Validate Iranian phone number
     */
    public static function isValidIranianPhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Iranian mobile patterns
        $patterns = [
            '/^09[0-9]{9}$/',           // 09xxxxxxxxx
            '/^(\+98|0098)9[0-9]{9}$/', // +989xxxxxxxxx or 00989xxxxxxxxx
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $phone)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Generate JWT token (simple implementation)
     */
    public static function generateJWT($payload, $secret = null) {
        if ($secret === null) {
            $config = require_once __DIR__ . '/../config/api_keys.php';
            $secret = $config['security']['encryption_key'];
        }
        
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $secret, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Verify JWT token
     */
    public static function verifyJWT($token, $secret = null) {
        if ($secret === null) {
            $config = require_once __DIR__ . '/../config/api_keys.php';
            $secret = $config['security']['encryption_key'];
        }
        
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return false;
        }
        
        list($base64Header, $base64Payload, $base64Signature) = $parts;
        
        $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Signature));
        $expectedSignature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $secret, true);
        
        if (!hash_equals($signature, $expectedSignature)) {
            return false;
        }
        
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Payload)), true);
        
        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }
        
        return $payload;
    }
    
    /**
     * Generate API documentation
     */
    public static function generateApiDocs() {
        $endpoints = [
            'GET /api/status' => 'System status check',
            'GET /api/prices' => 'Get all asset prices',
            'GET /api/prices/crypto' => 'Get cryptocurrency prices',
            'GET /api/gold' => 'Get gold price',
            'POST /api/analyze' => 'Market analysis',
            'POST /api/signals' => 'Generate trading signals',
            'POST /api/optimize' => 'Portfolio optimization',
            'POST /api/predict' => 'Price prediction',
            'POST /api/risk' => 'Risk analysis'
        ];
        
        $html = "
        <html>
        <head>
            <title>Trading AI API Documentation</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                .endpoint { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
                .method { color: white; padding: 3px 8px; border-radius: 3px; font-weight: bold; }
                .get { background: #28a745; }
                .post { background: #007bff; }
            </style>
        </head>
        <body>
            <h1>Trading AI System API Documentation</h1>
            <p>Generated on: " . date('Y-m-d H:i:s') . "</p>
        ";
        
        foreach ($endpoints as $endpoint => $description) {
            list($method, $path) = explode(' ', $endpoint);
            $methodClass = strtolower($method);
            
            $html .= "
            <div class='endpoint'>
                <h3><span class='method {$methodClass}'>{$method}</span> {$path}</h3>
                <p>{$description}</p>
            </div>";
        }
        
        $html .= "</body></html>";
        
        return $html;
    }
}

// Global helper functions for backward compatibility
if (!function_exists('formatNumber')) {
    function formatNumber($number, $decimals = 2) {
        return Helpers::formatNumber($number, $decimals);
    }
}

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount, $currency = 'USD') {
        return Helpers::formatCurrency($amount, $currency);
    }
}

if (!function_exists('logMessage')) {
    function logMessage($message, $level = 'INFO', $data = null) {
        return Helpers::logMessage($message, $level, $data);
    }
}

if (!function_exists('response')) {
    function response($success, $data = null, $message = null) {
        return Helpers::response($success, $data, $message);
    }
}
?>