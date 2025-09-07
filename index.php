<?php
/**
 * Trading AI System - Main Entry Point
 * نقطه ورود اصلی سیستم معاملاتی هوشمند
 */

require_once 'autoload.php';

// Simple routing
$page = $_GET['page'] ?? 'dashboard';

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سیستم معاملاتی هوشمند</title>
    <link href="assets/css/main.css" rel="stylesheet">
    <link href="assets/css/charts.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.4.0/axios.min.js"></script>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2>🤖 AI Trading</h2>
            </div>
            
            <ul class="sidebar-menu">
                <li class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                    <a href="?page=dashboard">📊 داشبورد</a>
                </li>
                <li class="<?= $page === 'portfolio' ? 'active' : '' ?>">
                    <a href="?page=portfolio">💼 سبد سرمایه</a>
                </li>
                <li class="<?= $page === 'analysis' ? 'active' : '' ?>">
                    <a href="?page=analysis">📈 تحلیل</a>
                </li>
                <li class="<?= $page === 'signals' ? 'active' : '' ?>">
                    <a href="?page=signals">🎯 سیگنال‌ها</a>
                </li>
                <li class="<?= $page === 'settings' ? 'active' : '' ?>">
                    <a href="?page=settings">⚙️ تنظیمات</a>
                </li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <h1>
                        <?php
                        $titles = [
                            'dashboard' => 'داشبورد اصلی',
                            'portfolio' => 'مدیریت سبد سرمایه',
                            'analysis' => 'تحلیل بازار',
                            'signals' => 'سیگنال‌های معاملاتی',
                            'settings' => 'تنظیمات سیستم'
                        ];
                        echo $titles[$page] ?? 'صفحه نامشخص';
                        ?>
                    </h1>
                </div>
                
                <div class="header-right">
                    <div class="status-indicator" id="connectionStatus">
                        <span class="status-dot offline"></span>
                        <span>در حال اتصال...</span>
                    </div>
                    <div class="last-update" id="lastUpdate">
                        آخرین به‌روزرسانی: --
                    </div>
                </div>
            </header>
            
            <div class="content-area">
                <?php
                $allowedPages = ['dashboard', 'portfolio', 'analysis', 'signals', 'settings'];
                
                if (in_array($page, $allowedPages)) {
                    $pageFile = "web/{$page}.php";
                    if (file_exists($pageFile)) {
                        include $pageFile;
                    } else {
                        echo "<div class='error-message'>صفحه مورد نظر یافت نشد.</div>";
                    }
                } else {
                    echo "<div class='error-message'>صفحه نامعتبر است.</div>";
                }
                ?>
            </div>
        </main>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay" style="display: none;">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>در حال پردازش...</p>
        </div>
    </div>
    
    <!-- Toast Notifications -->
    <div class="toast-container" id="toastContainer"></div>
    
    <script src="assets/js/app.js"></script>
    <script src="assets/js/charts.js"></script>
    <script src="assets/js/realtime.js"></script>
    
    <script>
        // Initialize the application
        document.addEventListener('DOMContentLoaded', function() {
            // Check API connectivity
            checkAPIStatus();
            
            // Start real-time updates
            if (typeof startRealTimeUpdates === 'function') {
                startRealTimeUpdates();
            }
            
            // Initialize page-specific functionality
            const currentPage = '<?= $page ?>';
            if (typeof window['init' + currentPage.charAt(0).toUpperCase() + currentPage.slice(1)] === 'function') {
                window['init' + currentPage.charAt(0).toUpperCase() + currentPage.slice(1)]();
            }
        });
        
        async function checkAPIStatus() {
            try {
                const response = await fetch('api/endpoints.php/status');
                const data = await response.json();
                
                const statusElement = document.getElementById('connectionStatus');
                const statusDot = statusElement.querySelector('.status-dot');
                const statusText = statusElement.querySelector('span:last-child');
                
                if (data.success && data.data.system === 'online') {
                    statusDot.className = 'status-dot online';
                    statusText.textContent = 'آنلاین';
                } else {
                    statusDot.className = 'status-dot offline';
                    statusText.textContent = 'آفلاین';
                }
                
                // Update last update time
                document.getElementById('lastUpdate').textContent = 
                    'آخرین به‌روزرسانی: ' + new Date().toLocaleTimeString('fa-IR');
                    
            } catch (error) {
                console.error('Error checking API status:', error);
                const statusElement = document.getElementById('connectionStatus');
                const statusDot = statusElement.querySelector('.status-dot');
                const statusText = statusElement.querySelector('span:last-child');
                
                statusDot.className = 'status-dot offline';
                statusText.textContent = 'خطا در اتصال';
            }
        }
        
        // Global utility functions
        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }
        
        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }
        
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <span>${message}</span>
                <button onclick="this.parentElement.remove()">×</button>
            `;
            
            document.getElementById('toastContainer').appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 5000);
        }
        
        // Format numbers for display
        function formatNumber(num, decimals = 2) {
            return new Intl.NumberFormat('fa-IR', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }).format(num);
        }
        
        function formatCurrency(amount, currency = 'USD') {
            return new Intl.NumberFormat('fa-IR', {
                style: 'currency',
                currency: currency,
                minimumFractionDigits: 2
            }).format(amount);
        }
        
        function formatPercentage(value) {
            const formatted = formatNumber(Math.abs(value), 2);
            const sign = value >= 0 ? '+' : '-';
            const colorClass = value >= 0 ? 'positive' : 'negative';
            return `<span class="${colorClass}">${sign}${formatted}%</span>`;
        }
    </script>
</body>
</html>