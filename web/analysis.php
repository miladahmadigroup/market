<?php
/**
 * Analysis Page
 * صفحه تحلیل بازار
 */

$selectedAsset = $_GET['asset'] ?? 'BTC';
$selectedTimeframe = $_GET['timeframe'] ?? '1d';

$assets = [
    'BTC' => 'Bitcoin',
    'ETH' => 'Ethereum', 
    'SOL' => 'Solana',
    'XRP' => 'Ripple',
    'XAU' => 'Gold'
];

$timeframes = ['1h', '4h', '1d', '1w', '1M'];

// Mock technical indicators
$technicalIndicators = [
    'RSI' => ['value' => 67.5, 'signal' => 'NEUTRAL', 'color' => '#ff9800'],
    'MACD' => ['value' => 125.3, 'signal' => 'BUY', 'color' => '#4CAF50'],
    'Bollinger' => ['position' => 'UPPER', 'signal' => 'OVERBOUGHT', 'color' => '#f44336'],
    'SMA20' => ['value' => 108500, 'signal' => 'BULLISH', 'color' => '#4CAF50'],
    'EMA12' => ['value' => 109200, 'signal' => 'BULLISH', 'color' => '#4CAF50']
];

// Mock pattern recognition
$patterns = [
    ['name' => 'Hammer', 'type' => 'Bullish Reversal', 'confidence' => 85, 'timeframe' => '1d'],
    ['name' => 'Rising Wedge', 'type' => 'Bearish', 'confidence' => 72, 'timeframe' => '4h'],
    ['name' => 'Support Level', 'type' => 'Support', 'confidence' => 90, 'price' => 107500]
];
?>

<!-- Asset and Timeframe Selection -->
<div class="card">
    <div class="card-header">
        <div class="card-title">انتخاب دارایی و تایم فریم</div>
    </div>
    <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
        <div>
            <label class="form-label">دارایی:</label>
            <select class="form-select" onchange="changeAsset(this.value)" style="width: 150px;">
                <?php foreach($assets as $symbol => $name): ?>
                <option value="<?= $symbol ?>" <?= $selectedAsset === $symbol ? 'selected' : '' ?>>
                    <?= $name ?> (<?= $symbol ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <label class="form-label">تایم فریم:</label>
            <div style="display: flex; gap: 5px;">
                <?php foreach($timeframes as $tf): ?>
                <button class="btn btn-sm <?= $selectedTimeframe === $tf ? 'btn-primary' : 'btn-secondary' ?>" 
                        onclick="changeTimeframe('<?= $tf ?>')">
                    <?= $tf ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
        
        <button class="btn btn-primary" onclick="runAnalysis()">🔍 تحلیل مجدد</button>
    </div>
</div>

<div class="grid grid-2">
    <!-- Price Chart -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <div class="card-title">نمودار قیمت <?= $assets[$selectedAsset] ?></div>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-sm btn-secondary" onclick="toggleChartType()">📊 نوع نمودار</button>
                <button class="btn btn-sm btn-secondary" onclick="addIndicator()">📈 اندیکاتور</button>
            </div>
        </div>
        <div style="height: 400px; position: relative;">
            <canvas id="priceAnalysisChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-3">
    <!-- Technical Indicators -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">اندیکاتورهای فنی</div>
        </div>
        <div id="technicalIndicators">
            <?php foreach($technicalIndicators as $indicator => $data): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee;">
                <div>
                    <strong><?= $indicator ?></strong>
                    <br>
                    <small style="color: #666;">
                        <?= isset($data['value']) ? number_format($data['value'], 2) : $data['position'] ?>
                    </small>
                </div>
                <div style="text-align: center;">
                    <span style="background: <?= $data['color'] ?>; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                        <?= $data['signal'] ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 15px; text-align: center;">
            <strong>سیگنال کلی: </strong>
            <span style="background: #4CAF50; color: white; padding: 5px 12px; border-radius: 15px; font-weight: 600;">
                خرید متوسط
            </span>
        </div>
    </div>
    
    <!-- Pattern Recognition -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تشخیص الگو</div>
        </div>
        <div id="patternRecognition">
            <?php foreach($patterns as $pattern): ?>
            <div style="padding: 12px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 8px; background: #f8f9fa;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                    <strong style="color: #333;"><?= $pattern['name'] ?></strong>
                    <span style="font-size: 12px; background: #667eea; color: white; padding: 2px 6px; border-radius: 8px;">
                        <?= $pattern['confidence'] ?>%
                    </span>
                </div>
                <div style="font-size: 13px; color: #666;">
                    نوع: <?= $pattern['type'] ?>
                </div>
                <?php if(isset($pattern['price'])): ?>
                <div style="font-size: 13px; color: #666;">
                    قیمت: $<?= number_format($pattern['price']) ?>
                </div>
                <?php endif; ?>
                <div style="font-size: 12px; color: #999; margin-top: 5px;">
                    تایم فریم: <?= $pattern['timeframe'] ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- AI Analysis -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🤖 تحلیل هوشمند</div>
        </div>
        <div id="aiAnalysis">
            <div style="text-align: center; margin-bottom: 15px;">
                <div style="font-size: 24px; font-weight: 700; color: #4CAF50;">85%</div>
                <div style="font-size: 14px; color: #666;">اطمینان خرید</div>
            </div>
            
            <div style="margin-bottom: 15px;">
                <h5 style="font-size: 14px; margin-bottom: 8px;">عوامل کلیدی:</h5>
                <ul style="font-size: 13px; margin: 0; padding-right: 15px; color: #555;">
                    <li>روند صعودی قوی</li>
                    <li>حجم معاملات بالا</li>
                    <li>پیش‌شکن سطح مقاومت</li>
                    <li>تایید اندیکاتورها</li>
                </ul>
            </div>
            
            <div style="background: #e8f5e8; padding: 12px; border-radius: 8px; border-left: 4px solid #4CAF50;">
                <strong style="color: #4CAF50; font-size: 14px;">💡 توصیه AI:</strong>
                <p style="margin: 5px 0 0 0; font-size: 13px; color: #333;">
                    خرید در قیمت فعلی با stop loss در $105,000 و target $115,000
                </p>
            </div>
            
            <button class="btn btn-primary" onclick="getDetailedAIAnalysis()" style="width: 100%; margin-top: 15px;">
                📊 تحلیل تفصیلی
            </button>
        </div>
    </div>
</div>

<!-- Support & Resistance Levels -->
<div class="card">
    <div class="card-header">
        <div class="card-title">سطوح حمایت و مقاومت</div>
    </div>
    <div class="grid grid-2">
        <div>
            <h4 style="font-size: 16px; margin-bottom: 15px; color: #4CAF50;">🟢 سطوح حمایت</h4>
            <div style="space-y: 10px;">
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #f0f8f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>حمایت قوی</span>
                    <strong>$107,500</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #f0f8f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>حمایت متوسط</span>
                    <strong>$105,000</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #f0f8f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>حمایت ضعیف</span>
                    <strong>$102,000</strong>
                </div>
            </div>
        </div>
        
        <div>
            <h4 style="font-size: 16px; margin-bottom: 15px; color: #f44336;">🔴 سطوح مقاومت</h4>
            <div>
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #fff0f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>مقاومت ضعیف</span>
                    <strong>$112,000</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #fff0f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>مقاومت متوسط</span>
                    <strong>$115,000</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: #fff0f0; border-radius: 6px; margin-bottom: 8px;">
                    <span>مقاومت قوی</span>
                    <strong>$118,500</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Volume Analysis -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">تحلیل حجم</div>
        </div>
        <canvas id="volumeChart" height="200"></canvas>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div class="card-title">آمار بازار</div>
        </div>
        <div id="marketStats">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #333;">2.5M</div>
                    <div style="font-size: 12px; color: #666;">حجم 24 ساعته (BTC)</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #333;">$2.1T</div>
                    <div style="font-size: 12px; color: #666;">کل بازار کریپتو</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #4CAF50;">52.3%</div>
                    <div style="font-size: 12px; color: #666;">دامیننس بیت‌کوین</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #ff9800;">42</div>
                    <div style="font-size: 12px; color: #666;">شاخص ترس و طمع</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function initAnalysis() {
    loadAnalysisCharts();
    runAnalysis();
}

function loadAnalysisCharts() {
    // Price Analysis Chart
    const ctx = document.getElementById('priceAnalysisChart');
    if (ctx && typeof Chart !== 'undefined') {
        const data = {
            labels: generateTimeLabels(),
            datasets: [{
                label: 'قیمت',
                data: generatePriceData(),
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.1,
                fill: true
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
                        ticks: {
                            callback: function(value) {
                                return '
    ' + value.toLocaleString();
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
    
    // Volume Chart
    const volumeCtx = document.getElementById('volumeChart');
    if (volumeCtx && typeof Chart !== 'undefined') {
        const volumeData = {
            labels: generateTimeLabels().slice(-10),
            datasets: [{
                label: 'حجم',
                data: generateVolumeData(),
                backgroundColor: '#667eea',
                borderWidth: 0
            }]
        };
        
        new Chart(volumeCtx, {
            type: 'bar',
            data: volumeData,
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

function generateTimeLabels() {
    const labels = [];
    const now = new Date();
    for (let i = 50; i >= 0; i--) {
        const time = new Date(now.getTime() - (i * 60 * 60 * 1000));
        labels.push(time.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' }));
    }
    return labels;
}

function generatePriceData() {
    const data = [];
    let price = 110000;
    for (let i = 0; i < 51; i++) {
        price += (Math.random() - 0.5) * 1000;
        data.push(Math.round(price));
    }
    return data;
}

function generateVolumeData() {
    return Array.from({length: 10}, () => Math.floor(Math.random() * 500000) + 100000);
}

function changeAsset(asset) {
    window.location.href = `?page=analysis&asset=${asset}&timeframe=<?= $selectedTimeframe ?>`;
}

function changeTimeframe(timeframe) {
    window.location.href = `?page=analysis&asset=<?= $selectedAsset ?>&timeframe=${timeframe}`;
}

function runAnalysis() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تحلیل جدید <?= $assets[$selectedAsset] ?> آماده شد', 'success');
        }
        updateAnalysisData();
    }, 2000);
}

function updateAnalysisData() {
    // Update technical indicators with new values
    const indicators = document.querySelectorAll('#technicalIndicators > div');
    indicators.forEach(indicator => {
        const signalSpan = indicator.querySelector('span');
        if (signalSpan && Math.random() > 0.8) {
            // 20% chance to update signal
            const signals = ['BUY', 'SELL', 'HOLD'];
            const colors = ['#4CAF50', '#f44336', '#ff9800'];
            const randomIndex = Math.floor(Math.random() * 3);
            
            signalSpan.textContent = signals[randomIndex];
            signalSpan.style.background = colors[randomIndex];
        }
    });
}

function toggleChartType() {
    if (typeof window.showToast === 'function') {
        window.showToast('تغییر نوع نمودار در نسخه بعدی', 'info');
    }
}

function addIndicator() {
    if (typeof window.showToast === 'function') {
        window.showToast('افزودن اندیکاتور در نسخه بعدی', 'info');
    }
}

function getDetailedAIAnalysis() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تحلیل تفصیلی AI آماده شد', 'success');
        }
    }, 3000);
}

function refreshAnalysis() {
    runAnalysis();
}

// Auto-refresh analysis every 60 seconds
setInterval(updateAnalysisData, 60000);
</script>
    '