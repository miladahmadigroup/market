<?php
/**
 * Portfolio Page
 * صفحه مدیریت سبد سرمایه
 */

// Mock portfolio data
$portfolioOverview = [
    'total_value' => 12547.85,
    'available_cash' => 1250.00,
    'invested_amount' => 11297.85,
    'total_return' => 2547.85,
    'total_return_percent' => 25.48,
    'daily_change' => 247.30,
    'daily_change_percent' => 2.01
];

$holdings = [
    ['symbol' => 'BTC', 'name' => 'Bitcoin', 'quantity' => 0.05, 'avg_price' => 98000, 'current_price' => 110064, 'value' => 5503.20, 'pnl' => 603.20, 'pnl_percent' => 12.3],
    ['symbol' => 'ETH', 'name' => 'Ethereum', 'quantity' => 0.8, 'avg_price' => 3800, 'current_price' => 4256, 'value' => 3404.80, 'pnl' => 364.80, 'pnl_percent' => 12.0],
    ['symbol' => 'XAU', 'name' => 'Gold', 'quantity' => 0.75, 'avg_price' => 3400, 'current_price' => 3607, 'value' => 2705.25, 'pnl' => 155.25, 'pnl_percent' => 6.1],
    ['symbol' => 'SOL', 'name' => 'Solana', 'quantity' => 5, 'avg_price' => 180, 'current_price' => 202, 'value' => 1010.00, 'pnl' => 110.00, 'pnl_percent' => 12.2]
];
?>

<div class="grid grid-3">
    <!-- Total Value -->
    <div class="stats-card">
        <div class="stats-value">$<?= number_format($portfolioOverview['total_value'], 2) ?></div>
        <div class="stats-label">کل ارزش سبد</div>
        <div class="stats-change">
            <span class="<?= $portfolioOverview['daily_change'] >= 0 ? 'positive' : 'negative' ?>">
                <?= $portfolioOverview['daily_change'] >= 0 ? '+' : '' ?><?= number_format($portfolioOverview['daily_change'], 2) ?> 
                (<?= number_format($portfolioOverview['daily_change_percent'], 2) ?>%)
            </span>
        </div>
    </div>
    
    <!-- Total Return -->
    <div class="stats-card">
        <div class="stats-value">$<?= number_format($portfolioOverview['total_return'], 2) ?></div>
        <div class="stats-label">سود کل</div>
        <div class="stats-change">
            <span class="positive">+<?= number_format($portfolioOverview['total_return_percent'], 2) ?>%</span>
        </div>
    </div>
    
    <!-- Available Cash -->
    <div class="stats-card">
        <div class="stats-value">$<?= number_format($portfolioOverview['available_cash'], 2) ?></div>
        <div class="stats-label">نقد در دسترس</div>
        <div class="stats-change">
            <?= number_format(($portfolioOverview['available_cash'] / $portfolioOverview['total_value']) * 100, 1) ?>% از سبد
        </div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Portfolio Allocation -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تخصیص دارایی‌ها</div>
        </div>
        <canvas id="portfolioAllocationChart" width="400" height="200"></canvas>
        <div id="allocationLegend" class="mt-3"></div>
    </div>
    
    <!-- Performance Chart -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">عملکرد سبد</div>
                <div class="card-subtitle">30 روز گذشته</div>
            </div>
            <select class="form-select" style="width: auto;" onchange="updatePerformanceChart(this.value)">
                <option value="30d">30 روز</option>
                <option value="90d">90 روز</option>
                <option value="1y">1 سال</option>
            </select>
        </div>
        <canvas id="portfolioPerformanceChart" width="400" height="200"></canvas>
    </div>
</div>

<!-- Holdings Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title">موجودی دارایی‌ها</div>
        <div style="display: flex; gap: 10px;">
            <button class="btn btn-primary btn-sm" onclick="showAddAssetModal()">+ افزودن دارایی</button>
            <button class="btn btn-secondary btn-sm" onclick="showRebalanceModal()">⚖️ تعادل مجدد</button>
        </div>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>دارایی</th>
                <th>مقدار</th>
                <th>قیمت متوسط</th>
                <th>قیمت فعلی</th>
                <th>ارزش</th>
                <th>سود/زیان</th>
                <th>درصد سود</th>
                <th>عملیات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($holdings as $holding): ?>
            <tr>
                <td>
                    <strong><?= $holding['symbol'] ?></strong><br>
                    <small style="color: #666;"><?= $holding['name'] ?></small>
                </td>
                <td><?= number_format($holding['quantity'], 4) ?></td>
                <td>$<?= number_format($holding['avg_price'], 2) ?></td>
                <td>$<?= number_format($holding['current_price'], 2) ?></td>
                <td>$<?= number_format($holding['value'], 2) ?></td>
                <td>
                    <span class="<?= $holding['pnl'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $holding['pnl'] >= 0 ? '+' : '' ?>$<?= number_format($holding['pnl'], 2) ?>
                    </span>
                </td>
                <td>
                    <span class="<?= $holding['pnl_percent'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $holding['pnl_percent'] >= 0 ? '+' : '' ?><?= number_format($holding['pnl_percent'], 2) ?>%
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-success" onclick="sellAsset('<?= $holding['symbol'] ?>')">فروش</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Risk Analysis -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">تحلیل ریسک</div>
        </div>
        <div id="riskMetrics">
            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span>ریسک کلی:</span>
                <span style="font-weight: 600; color: #ff9800;">متوسط (65/100)</span>
            </div>
            <div class="progress">
                <div class="progress-bar" style="width: 65%; background: #ff9800;"></div>
            </div>
            
            <div style="margin-top: 20px;">
                <h4 style="font-size: 16px; margin-bottom: 15px;">توزیع ریسک:</h4>
                <div style="margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>ریسک تمرکز:</span>
                        <span style="color: #4CAF50;">کم</span>
                    </div>
                    <div class="progress" style="height: 6px; margin-top: 5px;">
                        <div class="progress-bar" style="width: 30%; background: #4CAF50;"></div>
                    </div>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>ریسک نوسان:</span>
                        <span style="color: #ff9800;">متوسط</span>
                    </div>
                    <div class="progress" style="height: 6px; margin-top: 5px;">
                        <div class="progress-bar" style="width: 70%; background: #ff9800;"></div>
                    </div>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>ریسک نقدینگی:</span>
                        <span style="color: #4CAF50;">کم</span>
                    </div>
                    <div class="progress" style="height: 6px; margin-top: 5px;">
                        <div class="progress-bar" style="width: 25%; background: #4CAF50;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div class="card-title">پیشنهادات بهینه‌سازی</div>
        </div>
        <div id="optimizationSuggestions">
            <div style="padding: 15px; border-left: 4px solid #4CAF50; background: rgba(76, 175, 80, 0.1); margin-bottom: 15px; border-radius: 0 8px 8px 0;">
                <h5 style="margin: 0 0 5px 0; color: #4CAF50;">✅ نقاط قوت</h5>
                <p style="margin: 0; font-size: 14px;">تنوع مناسب در دارایی‌ها</p>
            </div>
            
            <div style="padding: 15px; border-left: 4px solid #ff9800; background: rgba(255, 152, 0, 0.1); margin-bottom: 15px; border-radius: 0 8px 8px 0;">
                <h5 style="margin: 0 0 5px 0; color: #ff9800;">⚠️ پیشنهادات</h5>
                <ul style="margin: 5px 0 0 20px; font-size: 14px;">
                    <li>کاهش وزن Bitcoin به 40%</li>
                    <li>افزایش نقد به 10%</li>
                </ul>
            </div>
            
            <button class="btn btn-primary" onclick="applyOptimization()" style="width: 100%;">
                🤖 اعمال بهینه‌سازی هوشمند
            </button>
        </div>
    </div>
</div>

<script>
function initPortfolio() {
    loadPortfolioCharts();
    updatePortfolioData();
}

function loadPortfolioCharts() {
    // Portfolio Allocation Chart
    const allocationData = {
        labels: <?= json_encode(array_column($holdings, 'symbol')) ?>,
        datasets: [{
            data: <?= json_encode(array_map(function($h) use ($portfolioOverview) { 
                return round(($h['value'] / $portfolioOverview['total_value']) * 100, 1); 
            }, $holdings)) ?>,
            backgroundColor: ['#f7931a', '#627eea', '#ffd700', '#14f195', '#ff6b6b'],
            borderWidth: 0
        }]
    };
    
    if (typeof createAllocationChart === 'function') {
        createAllocationChart('portfolioAllocationChart');
    } else if (typeof Chart !== 'undefined') {
        const ctx = document.getElementById('portfolioAllocationChart');
        new Chart(ctx, {
            type: 'doughnut',
            data: allocationData,
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
    
    // Performance Chart
    loadPerformanceChart();
}

function loadPerformanceChart() {
    const performanceData = {
        labels: Array.from({length: 30}, (_, i) => `${30-i} روز پیش`),
        datasets: [{
            label: 'ارزش سبد',
            data: generatePortfolioPerformanceData(),
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true
        }]
    };
    
    const ctx = document.getElementById('portfolioPerformanceChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: performanceData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
}

function generatePortfolioPerformanceData() {
    const currentValue = <?= $portfolioOverview['total_value'] ?>;
    const data = [];
    let value = currentValue * 0.8; // Start 20% lower
    
    for (let i = 0; i < 30; i++) {
        value += (Math.random() - 0.4) * 200; // Random walk with upward bias
        data.push(Math.round(value));
    }
    
    data[29] = currentValue; // Ensure current value is correct
    return data;
}

function updatePerformanceChart(period) {
    console.log('Updating performance chart for period:', period);
    if (typeof window.showToast === 'function') {
        window.showToast(`نمودار عملکرد برای ${period} به‌روزرسانی شد`, 'info');
    }
}

function showAddAssetModal() {
    if (typeof window.showToast === 'function') {
        window.showToast('فرم افزودن دارایی در نسخه بعدی اضافه خواهد شد', 'info');
    }
}

function showRebalanceModal() {
    if (typeof window.showToast === 'function') {
        window.showToast('در حال محاسبه تعادل مجدد...', 'info');
    }
    
    setTimeout(() => {
        if (typeof window.showToast === 'function') {
            window.showToast('پیشنهاد تعادل مجدد آماده شد', 'success');
        }
    }, 2000);
}

function sellAsset(symbol) {
    if (confirm(`آیا مطمئن هستید که می‌خواهید ${symbol} را بفروشید؟`)) {
        if (typeof window.showToast === 'function') {
            window.showToast(`دستور فروش ${symbol} ثبت شد`, 'success');
        }
    }
}

function applyOptimization() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('بهینه‌سازی با موفقیت اعمال شد', 'success');
        }
    }, 3000);
}

function updatePortfolioData() {
    // This would be called by real-time updates
    console.log('Portfolio data updated');
}

function refreshPortfolio() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('داده‌های سبد به‌روزرسانی شد', 'success');
        }
        updatePortfolioData();
    }, 1500);
}

// Auto-refresh every 30 seconds
setInterval(updatePortfolioData, 30000);
</script>