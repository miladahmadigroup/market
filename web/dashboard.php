<?php
/**
 * Dashboard Page
 * صفحه داشبورد اصلی
 */

// Test data for now
$portfolioValue = 12547.85;
$dailyChange = 247.30;
$dailyChangePercent = 2.01;
$totalReturn = 2547.85;
$totalReturnPercent = 25.48;

$topAssets = [
    ['symbol' => 'BTC', 'name' => 'Bitcoin', 'price' => 110064.48, 'change' => -1.37, 'value' => 5500],
    ['symbol' => 'ETH', 'name' => 'Ethereum', 'price' => 4256.23, 'change' => -1.81, 'value' => 3200],
    ['symbol' => 'XAU', 'name' => 'Gold', 'price' => 3606.64, 'change' => 3.4, 'value' => 2800],
    ['symbol' => 'SOL', 'name' => 'Solana', 'price' => 202.34, 'change' => 5.05, 'value' => 1047]
];

$recentSignals = [
    ['asset' => 'BTC', 'signal' => 'BUY', 'confidence' => 85, 'time' => '2 دقیقه پیش'],
    ['asset' => 'ETH', 'signal' => 'HOLD', 'confidence' => 72, 'time' => '15 دقیقه پیش'],
    ['asset' => 'SOL', 'signal' => 'BUY', 'confidence' => 91, 'time' => '1 ساعت پیش']
];
?>

<div class="grid grid-4">
    <!-- Portfolio Value -->
    <div class="stats-card">
        <div class="stats-value">$<?= number_format($portfolioValue, 2) ?></div>
        <div class="stats-label">ارزش کل سبد</div>
        <div class="stats-change">
            <span class="<?= $dailyChange >= 0 ? 'positive' : 'negative' ?>">
                <?= $dailyChange >= 0 ? '+' : '' ?><?= number_format($dailyChange, 2) ?> (<?= number_format($dailyChangePercent, 2) ?>%)
            </span>
        </div>
    </div>
    
    <!-- Total Return -->
    <div class="stats-card">
        <div class="stats-value">$<?= number_format($totalReturn, 2) ?></div>
        <div class="stats-label">سود کل</div>
        <div class="stats-change">
            <span class="positive">+<?= number_format($totalReturnPercent, 2) ?>%</span>
        </div>
    </div>
    
    <!-- Active Signals -->
    <div class="stats-card">
        <div class="stats-value"><?= count($recentSignals) ?></div>
        <div class="stats-label">سیگنال‌های فعال</div>
        <div class="stats-change">آپدیت شده</div>
    </div>
    
    <!-- AI Status -->
    <div class="stats-card">
        <div class="stats-value">🤖</div>
        <div class="stats-label">هوش مصنوعی</div>
        <div class="stats-change" id="aiStatus">در حال تحلیل...</div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Portfolio Chart -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">نمودار عملکرد سبد</div>
                <div class="card-subtitle">7 روز گذشته</div>
            </div>
            <select class="form-select" style="width: auto;" onchange="updatePortfolioChart(this.value)">
                <option value="7d">7 روز</option>
                <option value="30d">30 روز</option>
                <option value="90d">90 روز</option>
                <option value="1y">1 سال</option>
            </select>
        </div>
        <canvas id="portfolioChart" width="400" height="200"></canvas>
    </div>
    
    <!-- Asset Allocation -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تخصیص دارایی‌ها</div>
        </div>
        <canvas id="allocationChart" width="400" height="200"></canvas>
    </div>
</div>

<div class="grid grid-2">
    <!-- Top Assets -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">دارایی‌های برتر</div>
            <button class="btn btn-primary btn-sm" onclick="refreshPrices()">🔄 به‌روزرسانی</button>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>دارایی</th>
                    <th>قیمت</th>
                    <th>تغییر 24ساعته</th>
                    <th>ارزش در سبد</th>
                </tr>
            </thead>
            <tbody id="assetsTable">
                <?php foreach($topAssets as $asset): ?>
                <tr>
                    <td>
                        <strong><?= $asset['symbol'] ?></strong><br>
                        <small><?= $asset['name'] ?></small>
                    </td>
                    <td>$<?= number_format($asset['price'], 2) ?></td>
                    <td>
                        <span class="<?= $asset['change'] >= 0 ? 'positive' : 'negative' ?>">
                            <?= $asset['change'] >= 0 ? '+' : '' ?><?= number_format($asset['change'], 2) ?>%
                        </span>
                    </td>
                    <td>$<?= number_format($asset['value'], 0) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Recent Signals -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">سیگنال‌های اخیر</div>
            <button class="btn btn-primary btn-sm" onclick="generateNewSignals()">🎯 تولید سیگنال</button>
        </div>
        <div id="signalsList">
            <?php foreach($recentSignals as $signal): ?>
            <div class="signal-item" style="padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong><?= $signal['asset'] ?></strong>
                    <span class="badge <?= strtolower($signal['signal']) ?>" style="margin-right: 10px; padding: 4px 8px; border-radius: 12px; font-size: 12px; 
                          background: <?= $signal['signal'] === 'BUY' ? '#4CAF50' : ($signal['signal'] === 'SELL' ? '#f44336' : '#ff9800') ?>; color: white;">
                        <?= $signal['signal'] ?>
                    </span>
                    <br>
                    <small style="color: #666;"><?= $signal['time'] ?></small>
                </div>
                <div>
                    <div style="text-align: center;">
                        <div style="font-weight: 600; color: #333;"><?= $signal['confidence'] ?>%</div>
                        <div style="font-size: 12px; color: #666;">اطمینان</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Market Overview -->
<div class="card">
    <div class="card-header">
        <div class="card-title">نمای کلی بازار</div>
        <div class="header-actions">
            <button class="btn btn-secondary btn-sm" onclick="toggleTimeframe()">تایم فریم: <span id="currentTimeframe">1D</span></button>
        </div>
    </div>
    <div class="grid grid-4" id="marketOverview">
        <div class="market-item" style="text-align: center; padding: 20px;">
            <div style="font-size: 18px; font-weight: 600; color: #333;">BTC/USD</div>
            <div style="font-size: 24px; font-weight: 700; margin: 10px 0;" id="btcPrice">$110,064</div>
            <div class="negative" id="btcChange">-1.37%</div>
        </div>
        <div class="market-item" style="text-align: center; padding: 20px;">
            <div style="font-size: 18px; font-weight: 600; color: #333;">ETH/USD</div>
            <div style="font-size: 24px; font-weight: 700; margin: 10px 0;" id="ethPrice">$4,256</div>
            <div class="negative" id="ethChange">-1.81%</div>
        </div>
        <div class="market-item" style="text-align: center; padding: 20px;">
            <div style="font-size: 18px; font-weight: 600; color: #333;">XAU/USD</div>
            <div style="font-size: 24px; font-weight: 700; margin: 10px 0;" id="goldPrice">$3,607</div>
            <div class="positive" id="goldChange">+3.40%</div>
        </div>
        <div class="market-item" style="text-align: center; padding: 20px;">
            <div style="font-size: 18px; font-weight: 600; color: #333;">Market Fear</div>
            <div style="font-size: 24px; font-weight: 700; margin: 10px 0;" id="fearIndex">42</div>
            <div style="color: #ff9800;">خنثی</div>
        </div>
    </div>
</div>

<script>
// Dashboard specific JavaScript
function initDashboard() {
    loadPortfolioChart();
    loadAllocationChart();
    updatePricesRealTime();
    checkAIStatus();
}

function loadPortfolioChart() {
    const ctx = document.getElementById('portfolioChart').getContext('2d');
    
    // Sample data - would come from API
    const data = {
        labels: ['6 روز پیش', '5 روز پیش', '4 روز پیش', '3 روز پیش', '2 روز پیش', 'دیروز', 'امروز'],
        datasets: [{
            label: 'ارزش سبد',
            data: [10000, 10250, 10100, 10800, 11200, 12300, 12547],
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true
        }]
    };
    
    new Chart(ctx, {
        type: 'line',
        data: data,
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: false,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}

function loadAllocationChart() {
    const ctx = document.getElementById('allocationChart').getContext('2d');
    
    const data = {
        labels: ['Bitcoin', 'Ethereum', 'Gold', 'Solana', 'نقد'],
        datasets: [{
            data: [44, 25, 22, 8, 1],
            backgroundColor: [
                '#f7931a',
                '#627eea',
                '#ffd700',
                '#14f195',
                '#6c757d'
            ],
            borderWidth: 0
        }]
    };
    
    new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

async function refreshPrices() {
    showLoading();
    
    try {
        const response = await fetch('api/endpoints.php/prices/crypto');
        const data = await response.json();
        
        if (data.success) {
            updatePriceTable(data.data);
            showToast('قیمت‌ها با موفقیت به‌روزرسانی شد', 'success');
        } else {
            showToast('خطا در دریافت قیمت‌ها', 'error');
        }
    } catch (error) {
        console.error('Error refreshing prices:', error);
        showToast('خطا در اتصال به سرور', 'error');
    } finally {
        hideLoading();
    }
}

function updatePriceTable(priceData) {
    // Update table with new prices
    // Implementation would update the table rows
    console.log('Updating prices:', priceData);
}

async function generateNewSignals() {
    showLoading();
    
    try {
        const response = await fetch('api/endpoints.php/signals', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                assets: ['BTC', 'ETH', 'SOL', 'XRP'],
                timeframe: '1d'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateSignalsList(data.data);
            showToast('سیگنال‌های جدید تولید شد', 'success');
        } else {
            showToast('خطا در تولید سیگنال‌ها', 'error');
        }
    } catch (error) {
        console.error('Error generating signals:', error);
        showToast('خطا در اتصال به سرور', 'error');
    } finally {
        hideLoading();
    }
}

function updateSignalsList(signals) {
    const signalsList = document.getElementById('signalsList');
    signalsList.innerHTML = '';
    
    signals.forEach(signal => {
        const signalItem = document.createElement('div');
        signalItem.className = 'signal-item';
        signalItem.style.cssText = 'padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;';
        
        const signalColor = signal.signal === 'BUY' ? '#4CAF50' : (signal.signal === 'SELL' ? '#f44336' : '#ff9800');
        
        signalItem.innerHTML = `
            <div>
                <strong>${signal.asset}</strong>
                <span class="badge" style="margin-right: 10px; padding: 4px 8px; border-radius: 12px; font-size: 12px; background: ${signalColor}; color: white;">
                    ${signal.signal}
                </span>
                <br>
                <small style="color: #666;">همین الان</small>
            </div>
            <div style="text-align: center;">
                <div style="font-weight: 600; color: #333;">${signal.confidence}%</div>
                <div style="font-size: 12px; color: #666;">اطمینان</div>
            </div>
        `;
        
        signalsList.appendChild(signalItem);
    });
}

function updatePortfolioChart(period) {
    // Update chart based on selected period
    console.log('Updating chart for period:', period);
    showToast(`نمودار برای ${period} به‌روزرسانی شد`, 'info');
}

function toggleTimeframe() {
    const currentElement = document.getElementById('currentTimeframe');
    const timeframes = ['1D', '1W', '1M', '3M'];
    const currentIndex = timeframes.indexOf(currentElement.textContent);
    const nextIndex = (currentIndex + 1) % timeframes.length;
    currentElement.textContent = timeframes[nextIndex];
    
    showToast(`تایم فریم تغییر کرد به ${timeframes[nextIndex]}`, 'info');
}

async function updatePricesRealTime() {
    try {
        const response = await fetch('api/endpoints.php/prices/all');
        const data = await response.json();
        
        if (data.success && data.data) {
            // Update BTC price
            if (data.data.crypto && data.data.crypto.BTC) {
                const btc = data.data.crypto.BTC;
                document.getElementById('btcPrice').textContent = ' + Number(btc.price).toLocaleString();
                document.getElementById('btcChange').textContent = (btc.change_24h >= 0 ? '+' : '') + btc.change_24h.toFixed(2) + '%';
                document.getElementById('btcChange').className = btc.change_24h >= 0 ? 'positive' : 'negative';
            }
            
            // Update ETH price
            if (data.data.crypto && data.data.crypto.ETH) {
                const eth = data.data.crypto.ETH;
                document.getElementById('ethPrice').textContent = ' + Number(eth.price).toLocaleString();
                document.getElementById('ethChange').textContent = (eth.change_24h >= 0 ? '+' : '') + eth.change_24h.toFixed(2) + '%';
                document.getElementById('ethChange').className = eth.change_24h >= 0 ? 'positive' : 'negative';
            }
            
            // Update Gold price
            if (data.data.gold) {
                const gold = data.data.gold;
                document.getElementById('goldPrice').textContent = ' + Number(gold.Price).toLocaleString();
            }
        }
    } catch (error) {
        console.error('Error updating real-time prices:', error);
    }
}

async function checkAIStatus() {
    try {
        const response = await fetch('api/endpoints.php/test');
        const data = await response.json();
        
        const statusElement = document.getElementById('aiStatus');
        
        if (data.success && data.data.grok_ai) {
            statusElement.textContent = '✅ آماده';
            statusElement.style.color = '#4CAF50';
        } else {
            statusElement.textContent = '❌ غیرفعال';
            statusElement.style.color = '#f44336';
        }
    } catch (error) {
        console.error('Error checking AI status:', error);
        document.getElementById('aiStatus').textContent = '⚠️ خطا';
        document.getElementById('aiStatus').style.color = '#ff9800';
    }
}

// Auto-refresh prices every 30 seconds
setInterval(updatePricesRealTime, 30000);
</script>