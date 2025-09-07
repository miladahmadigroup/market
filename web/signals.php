<?php
/**
 * Trading Signals Page
 * صفحه سیگنال‌های معاملاتی
 */

// Mock signals data
$activeSignals = [
    ['id' => 1, 'asset' => 'BTC', 'signal' => 'BUY', 'entry_price' => 110000, 'current_price' => 110500, 'confidence' => 89, 'profit' => 500, 'status' => 'ACTIVE', 'created' => '2 ساعت پیش'],
    ['id' => 2, 'asset' => 'ETH', 'signal' => 'HOLD', 'entry_price' => 4200, 'current_price' => 4256, 'confidence' => 75, 'profit' => 56, 'status' => 'ACTIVE', 'created' => '1 ساعت پیش'],
    ['id' => 3, 'asset' => 'SOL', 'signal' => 'BUY', 'entry_price' => 195, 'current_price' => 202, 'confidence' => 92, 'profit' => 7, 'status' => 'ACTIVE', 'created' => '30 دقیقه پیش']
];

$recentSignals = [
    ['asset' => 'XRP', 'signal' => 'SELL', 'confidence' => 78, 'created' => '5 دقیقه پیش', 'status' => 'NEW'],
    ['asset' => 'DOGE', 'signal' => 'BUY', 'confidence' => 65, 'created' => '15 دقیقه پیش', 'status' => 'NEW'],
    ['asset' => 'XAU', 'signal' => 'HOLD', 'confidence' => 71, 'created' => '25 دقیقه پیش', 'status' => 'PENDING']
];

$signalPerformance = [
    'total_signals' => 47,
    'profitable' => 32,
    'win_rate' => 68.1,
    'avg_profit' => 3.2,
    'best_signal' => 15.8,
    'worst_signal' => -2.1
];
?>

<div class="grid grid-4">
    <!-- Total Signals -->
    <div class="stats-card">
        <div class="stats-value"><?= $signalPerformance['total_signals'] ?></div>
        <div class="stats-label">کل سیگنال‌ها</div>
        <div class="stats-change">این ماه</div>
    </div>
    
    <!-- Win Rate -->
    <div class="stats-card">
        <div class="stats-value"><?= $signalPerformance['win_rate'] ?>%</div>
        <div class="stats-label">نرخ موفقیت</div>
        <div class="stats-change">
            <span class="positive">+2.1%</span>
        </div>
    </div>
    
    <!-- Average Profit -->
    <div class="stats-card">
        <div class="stats-value"><?= $signalPerformance['avg_profit'] ?>%</div>
        <div class="stats-label">متوسط سود</div>
        <div class="stats-change">
            <span class="positive">+0.5%</span>
        </div>
    </div>
    
    <!-- Active Signals -->
    <div class="stats-card">
        <div class="stats-value"><?= count($activeSignals) ?></div>
        <div class="stats-label">سیگنال‌های فعال</div>
        <div class="stats-change">در حال اجرا</div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Active Signals -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">سیگنال‌های فعال</div>
            <button class="btn btn-primary btn-sm" onclick="refreshSignals()">🔄 به‌روزرسانی</button>
        </div>
        
        <div id="activeSignalsList">
            <?php foreach($activeSignals as $signal): ?>
            <div class="signal-card" style="padding: 15px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 10px; background: #f8f9fa;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <strong style="font-size: 16px;"><?= $signal['asset'] ?></strong>
                        <span class="badge" style="padding: 4px 8px; border-radius: 12px; color: white; font-size: 12px;
                              background: <?= $signal['signal'] === 'BUY' ? '#4CAF50' : ($signal['signal'] === 'SELL' ? '#f44336' : '#ff9800') ?>;">
                            <?= $signal['signal'] ?>
                        </span>
                    </div>
                    <span style="background: #667eea; color: white; padding: 3px 8px; border-radius: 8px; font-size: 12px;">
                        <?= $signal['confidence'] ?>%
                    </span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 13px;">
                    <div>
                        <span style="color: #666;">قیمت ورود:</span><br>
                        <strong>$<?= number_format($signal['entry_price']) ?></strong>
                    </div>
                    <div>
                        <span style="color: #666;">قیمت فعلی:</span><br>
                        <strong>$<?= number_format($signal['current_price']) ?></strong>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px solid #ddd;">
                    <div>
                        <span style="color: #666; font-size: 12px;">سود/زیان: </span>
                        <span class="<?= $signal['profit'] >= 0 ? 'positive' : 'negative' ?>" style="font-weight: 600;">
                            <?= $signal['profit'] >= 0 ? '+' : '' ?>$<?= number_format($signal['profit']) ?>
                        </span>
                    </div>
                    <div style="font-size: 12px; color: #666;">
                        <?= $signal['created'] ?>
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 10px;">
                    <button class="btn btn-sm btn-success" onclick="executeSignal(<?= $signal['id'] ?>)">اجرا</button>
                    <button class="btn btn-sm btn-danger" onclick="closeSignal(<?= $signal['id'] ?>)">بستن</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Recent Signals -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">سیگنال‌های جدید</div>
            <button class="btn btn-secondary btn-sm" onclick="generateNewSignals()">🎯 تولید سیگنال</button>
        </div>
        
        <div id="recentSignalsList">
            <?php foreach($recentSignals as $signal): ?>
            <div class="signal-item" style="padding: 12px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                        <strong><?= $signal['asset'] ?></strong>
                        <span class="badge" style="padding: 2px 6px; border-radius: 8px; color: white; font-size: 11px;
                              background: <?= $signal['signal'] === 'BUY' ? '#4CAF50' : ($signal['signal'] === 'SELL' ? '#f44336' : '#ff9800') ?>;">
                            <?= $signal['signal'] ?>
                        </span>
                        <span style="background: #e9ecef; color: #666; padding: 2px 6px; border-radius: 8px; font-size: 10px;">
                            <?= $signal['status'] ?>
                        </span>
                    </div>
                    <div style="font-size: 12px; color: #666;">
                        اطمینان: <?= $signal['confidence'] ?>% • <?= $signal['created'] ?>
                    </div>
                </div>
                <button class="btn btn-sm btn-primary" onclick="viewSignalDetails('<?= $signal['asset'] ?>')">جزئیات</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Signal Performance Chart -->
<div class="card">
    <div class="card-header">
        <div class="card-title">عملکرد سیگنال‌ها</div>
        <select class="form-select" style="width: auto;" onchange="updatePerformanceChart(this.value)">
            <option value="7d">7 روز</option>
            <option value="30d">30 روز</option>
            <option value="3m">3 ماه</option>
        </select>
    </div>
    <div style="height: 300px;">
        <canvas id="signalPerformanceChart"></canvas>
    </div>
</div>

<!-- Signal Settings -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">تنظیمات سیگنال</div>
        </div>
        <div id="signalSettings">
            <div class="form-group">
                <label class="form-label">حداقل اطمینان برای نمایش:</label>
                <input type="range" class="form-range" min="50" max="95" value="70" 
                       onchange="updateConfidenceThreshold(this.value)" style="width: 100%;">
                <div style="display: flex; justify-content: space-between; font-size: 12px; color: #666;">
                    <span>50%</span>
                    <span id="confidenceValue">70%</span>
                    <span>95%</span>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">دارایی‌های موردنظر:</label>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> BTC
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> ETH
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> SOL
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> XRP
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> XAU
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">تایم فریم‌های تحلیل:</label>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button class="btn btn-sm btn-secondary">1H</button>
                    <button class="btn btn-sm btn-primary">4H</button>
                    <button class="btn btn-sm btn-primary">1D</button>
                    <button class="btn btn-sm btn-secondary">1W</button>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">نوع سیگنال:</label>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> تحلیل فنی
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> تشخیص الگو
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> هوش مصنوعی
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> ترکیبی
                    </label>
                </div>
            </div>
            
            <button class="btn btn-primary" onclick="saveSignalSettings()" style="width: 100%;">
                💾 ذخیره تنظیمات
            </button>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div class="card-title">اعلان‌های سیگنال</div>
        </div>
        <div id="signalNotifications">
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                    <input type="checkbox" checked>
                    <span>فعال‌سازی اعلان‌ها</span>
                </label>
            </div>
            
            <div class="form-group">
                <label class="form-label">روش اعلان:</label>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> اعلان مرورگر
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> ایمیل
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> SMS
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">اعلان برای سیگنال‌های:</label>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> خرید قوی (اطمینان > 85%)
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> فروش قوی (اطمینان > 85%)
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> همه سیگنال‌ها
                    </label>
                </div>
            </div>
            
            <div style="background: #e8f5e8; padding: 12px; border-radius: 8px; border-left: 4px solid #4CAF50; margin-top: 15px;">
                <strong style="color: #4CAF50; font-size: 14px;">✅ وضعیت اعلان‌ها:</strong>
                <p style="margin: 5px 0 0 0; font-size: 13px; color: #333;">
                    فعال - آخرین اعلان 2 ساعت پیش
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Signal History -->
<div class="card">
    <div class="card-header">
        <div class="card-title">تاریخچه سیگنال‌ها</div>
        <div style="display: flex; gap: 10px;">
            <select class="form-select" style="width: auto;">
                <option>همه دارایی‌ها</option>
                <option>BTC</option>
                <option>ETH</option>
                <option>SOL</option>
            </select>
            <button class="btn btn-secondary btn-sm" onclick="exportSignalHistory()">📊 خروجی Excel</button>
        </div>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>دارایی</th>
                <th>سیگنال</th>
                <th>اطمینان</th>
                <th>قیمت ورود</th>
                <th>قیمت خروج</th>
                <th>سود/زیان</th>
                <th>تاریخ</th>
                <th>وضعیت</th>
            </tr>
        </thead>
        <tbody id="signalHistoryTable">
            <tr>
                <td><strong>BTC</strong></td>
                <td><span class="badge" style="background: #4CAF50; color: white; padding: 4px 8px; border-radius: 8px;">BUY</span></td>
                <td>89%</td>
                <td>$108,500</td>
                <td>$110,200</td>
                <td><span class="positive">+1.57%</span></td>
                <td>دیروز</td>
                <td><span style="color: #4CAF50;">بسته شده</span></td>
            </tr>
            <tr>
                <td><strong>ETH</strong></td>
                <td><span class="badge" style="background: #f44336; color: white; padding: 4px 8px; border-radius: 8px;">SELL</span></td>
                <td>76%</td>
                <td>$4,300</td>
                <td>$4,180</td>
                <td><span class="positive">+2.79%</span></td>
                <td>2 روز پیش</td>
                <td><span style="color: #4CAF50;">بسته شده</span></td>
            </tr>
            <tr>
                <td><strong>SOL</strong></td>
                <td><span class="badge" style="background: #4CAF50; color: white; padding: 4px 8px; border-radius: 8px;">BUY</span></td>
                <td>94%</td>
                <td>$180</td>
                <td>-</td>
                <td><span class="positive">+12.22%</span></td>
                <td>امروز</td>
                <td><span style="color: #ff9800;">فعال</span></td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function initSignals() {
    loadSignalCharts();
    setupNotifications();
}

function loadSignalCharts() {
    // Signal Performance Chart
    const ctx = document.getElementById('signalPerformanceChart');
    if (ctx && typeof Chart !== 'undefined') {
        const data = {
            labels: Array.from({length: 7}, (_, i) => {
                const date = new Date();
                date.setDate(date.getDate() - (6 - i));
                return date.toLocaleDateString('fa-IR');
            }),
            datasets: [{
                label: 'سود تجمعی (%)',
                data: [0, 1.2, 0.8, 2.1, 3.5, 2.9, 4.2],
                borderColor: '#4CAF50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'تعداد سیگنال‌ها',
                data: [0, 2, 1, 3, 2, 4, 1],
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                yAxisID: 'y1'
            }]
        };
        
        new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        }
                    }
                }
            }
        });
    }
}

function setupNotifications() {
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

function refreshSignals() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('سیگنال‌ها به‌روزرسانی شد', 'success');
        }
        updateActiveSignals();
    }, 1500);
}

function generateNewSignals() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('3 سیگنال جدید تولید شد', 'success');
        }
        addNewSignals();
    }, 3000);
}

function updateActiveSignals() {
    // Simulate price updates for active signals
    const signalCards = document.querySelectorAll('.signal-card');
    signalCards.forEach((card, index) => {
        const currentPriceElement = card.querySelector('strong:last-of-type');
        if (currentPriceElement) {
            const currentPrice = parseFloat(currentPriceElement.textContent.replace(/[$,]/g, ''));
            const newPrice = currentPrice + (Math.random() - 0.5) * 100;
            currentPriceElement.textContent = ' + Math.round(newPrice).toLocaleString();
        }
    });
}

function addNewSignals() {
    const newSignals = [
        { asset: 'ADA', signal: 'BUY', confidence: 82 },
        { asset: 'DOT', signal: 'SELL', confidence: 71 },
        { asset: 'MATIC', signal: 'HOLD', confidence: 68 }
    ];
    
    const recentList = document.getElementById('recentSignalsList');
    
    newSignals.forEach(signal => {
        const signalElement = document.createElement('div');
        signalElement.className = 'signal-item';
        signalElement.style.cssText = 'padding: 12px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;';
        
        const signalColor = signal.signal === 'BUY' ? '#4CAF50' : signal.signal === 'SELL' ? '#f44336' : '#ff9800';
        
        signalElement.innerHTML = `
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                    <strong>${signal.asset}</strong>
                    <span class="badge" style="padding: 2px 6px; border-radius: 8px; color: white; font-size: 11px; background: ${signalColor};">
                        ${signal.signal}
                    </span>
                    <span style="background: #28a745; color: white; padding: 2px 6px; border-radius: 8px; font-size: 10px;">
                        NEW
                    </span>
                </div>
                <div style="font-size: 12px; color: #666;">
                    اطمینان: ${signal.confidence}% • همین الان
                </div>
            </div>
            <button class="btn btn-sm btn-primary" onclick="viewSignalDetails('${signal.asset}')">جزئیات</button>
        `;
        
        recentList.insertBefore(signalElement, recentList.firstChild);
    });
}

function executeSignal(signalId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این سیگنال را اجرا کنید؟')) {
        if (typeof window.showToast === 'function') {
            window.showToast(`سیگنال #${signalId} اجرا شد`, 'success');
        }
    }
}

function closeSignal(signalId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این سیگنال را ببندید؟')) {
        if (typeof window.showToast === 'function') {
            window.showToast(`سیگنال #${signalId} بسته شد`, 'info');
        }
    }
}

function viewSignalDetails(asset) {
    if (typeof window.showToast === 'function') {
        window.showToast(`نمایش جزئیات سیگنال ${asset}`, 'info');
    }
}

function updateConfidenceThreshold(value) {
    document.getElementById('confidenceValue').textContent = value + '%';
    
    // Filter signals based on confidence
    const signalItems = document.querySelectorAll('.signal-item');
    signalItems.forEach(item => {
        const confidenceText = item.querySelector('div:last-child').textContent;
        const confidence = parseInt(confidenceText.match(/(\d+)%/)[1]);
        
        if (confidence >= parseInt(value)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

function saveSignalSettings() {
    if (typeof window.showToast === 'function') {
        window.showToast('تنظیمات سیگنال ذخیره شد', 'success');
    }
}

function updatePerformanceChart(period) {
    console.log('Updating performance chart for:', period);
    if (typeof window.showToast === 'function') {
        window.showToast(`نمودار عملکرد برای ${period} به‌روزرسانی شد`, 'info');
    }
}

function exportSignalHistory() {
    if (typeof window.showToast === 'function') {
        window.showToast('خروجی Excel در حال آماده‌سازی...', 'info');
    }
    
    setTimeout(() => {
        if (typeof window.showToast === 'function') {
            window.showToast('فایل Excel آماده دانلود است', 'success');
        }
    }, 2000);
}

function refreshSignalsPage() {
    refreshSignals();
}

// Auto-refresh signals every 60 seconds
setInterval(updateActiveSignals, 60000);

// Simulate new signal notifications
setInterval(() => {
    if (Math.random() > 0.95) { // 5% chance every minute
        showSignalNotification();
    }
}, 60000);

function showSignalNotification() {
    if ('Notification' in window && Notification.permission === 'granted') {
        const assets = ['BTC', 'ETH', 'SOL', 'XRP'];
        const signals = ['BUY', 'SELL'];
        const asset = assets[Math.floor(Math.random() * assets.length)];
        const signal = signals[Math.floor(Math.random() * signals.length)];
        
        new Notification(`سیگنال جدید: ${asset}`, {
            body: `سیگنال ${signal} با اطمینان بالا تولید شد`,
            icon: '/favicon.ico'
        });
    }
    
    if (typeof window.showToast === 'function') {
        window.showToast('سیگنال جدید دریافت شد!', 'success');
    }
}
</script>