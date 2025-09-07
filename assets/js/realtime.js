/**
 * Real-time Updates for Trading AI
 * به‌روزرسانی‌های زنده سیستم
 */

class RealTimeManager {
    constructor() {
        this.updateInterval = null;
        this.priceInterval = null;
        this.isActive = false;
        this.updateFrequency = 10000; // 10 seconds
        this.priceFrequency = 5000;   // 5 seconds
        this.subscribers = new Map();
        this.lastPrices = new Map();
    }
    
    start() {
        if (this.isActive) return;
        
        this.isActive = true;
        console.log('🔄 Real-time updates started');
        
        // Start price updates
        this.startPriceUpdates();
        
        // Start general updates
        this.startGeneralUpdates();
        
        // Listen for visibility changes
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pause();
            } else {
                this.resume();
            }
        });
    }
    
    stop() {
        this.isActive = false;
        
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
        
        if (this.priceInterval) {
            clearInterval(this.priceInterval);
            this.priceInterval = null;
        }
        
        console.log('⏹️ Real-time updates stopped');
    }
    
    pause() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
        
        if (this.priceInterval) {
            clearInterval(this.priceInterval);
            this.priceInterval = null;
        }
        
        console.log('⏸️ Real-time updates paused');
    }
    
    resume() {
        if (!this.isActive) return;
        
        this.startPriceUpdates();
        this.startGeneralUpdates();
        
        console.log('▶️ Real-time updates resumed');
    }
    
    startPriceUpdates() {
        if (this.priceInterval) return;
        
        this.priceInterval = setInterval(() => {
            this.updatePrices();
        }, this.priceFrequency);
        
        // Initial update
        this.updatePrices();
    }
    
    startGeneralUpdates() {
        if (this.updateInterval) return;
        
        this.updateInterval = setInterval(() => {
            this.updatePortfolioData();
            this.updateSignals();
            this.notifySubscribers('general_update');
        }, this.updateFrequency);
    }
    
    async updatePrices() {
        try {
            const response = await fetch('api/endpoints.php/prices/all');
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success && data.data) {
                this.processPriceUpdates(data.data);
                this.notifySubscribers('price_update', data.data);
            }
            
        } catch (error) {
            console.error('Price update failed:', error);
            this.handleUpdateError('price');
        }
    }
    
    processPriceUpdates(priceData) {
        // Update BTC
        if (priceData.crypto?.BTC) {
            this.updatePriceElement('btcPrice', priceData.crypto.BTC.price);
            this.updateChangeElement('btcChange', priceData.crypto.BTC.change_24h);
            this.checkPriceAlert('BTC', priceData.crypto.BTC.price);
        }
        
        // Update ETH
        if (priceData.crypto?.ETH) {
            this.updatePriceElement('ethPrice', priceData.crypto.ETH.price);
            this.updateChangeElement('ethChange', priceData.crypto.ETH.change_24h);
            this.checkPriceAlert('ETH', priceData.crypto.ETH.price);
        }
        
        // Update Gold
        if (priceData.gold) {
            this.updatePriceElement('goldPrice', priceData.gold.price || priceData.gold.Price);
            this.checkPriceAlert('XAU', priceData.gold.price || priceData.gold.Price);
        }
        
        // Update charts if available
        this.updateChartsWithNewPrices(priceData);
        
        // Update last update time
        this.updateLastUpdateTime();
    }
    
    updatePriceElement(elementId, price) {
        const element = document.getElementById(elementId);
        if (element && price !== undefined) {
            const oldPrice = parseFloat(element.textContent.replace(/[$,]/g, ''));
            const newPrice = parseFloat(price);
            
            // Format and update price
            element.textContent = '$' + newPrice.toLocaleString('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });
            
            // Add visual feedback for price changes
            if (!isNaN(oldPrice) && oldPrice !== newPrice) {
                this.addPriceChangeAnimation(element, newPrice > oldPrice);
            }
        }
    }
    
    updateChangeElement(elementId, changeValue) {
        const element = document.getElementById(elementId);
        if (element && changeValue !== undefined) {
            const formatted = (changeValue >= 0 ? '+' : '') + changeValue.toFixed(2) + '%';
            element.textContent = formatted;
            element.className = changeValue >= 0 ? 'positive' : 'negative';
        }
    }
    
    addPriceChangeAnimation(element, isIncrease) {
        // Remove existing animation classes
        element.classList.remove('price-up', 'price-down');
        
        // Add appropriate animation class
        const animationClass = isIncrease ? 'price-up' : 'price-down';
        element.classList.add(animationClass);
        
        // Remove animation class after animation completes
        setTimeout(() => {
            element.classList.remove(animationClass);
        }, 1000);
    }
    
    checkPriceAlert(symbol, currentPrice) {
        const lastPrice = this.lastPrices.get(symbol);
        this.lastPrices.set(symbol, currentPrice);
        
        if (lastPrice && lastPrice !== currentPrice) {
            const changePercent = ((currentPrice - lastPrice) / lastPrice) * 100;
            
            // Alert for significant changes (>5%)
            if (Math.abs(changePercent) > 5) {
                this.showPriceAlert(symbol, changePercent);
            }
        }
    }
    
    showPriceAlert(symbol, changePercent) {
        const direction = changePercent > 0 ? 'افزایش' : 'کاهش';
        const message = `${symbol}: ${direction} ${Math.abs(changePercent).toFixed(2)}%`;
        
        if (window.showToast) {
            const type = changePercent > 0 ? 'success' : 'warning';
            window.showToast(message, type, 3000);
        }
    }
    
    updateChartsWithNewPrices(priceData) {
        // Update portfolio chart if available
        if (window.chartManager && priceData.crypto) {
            Object.entries(priceData.crypto).forEach(([symbol, data]) => {
                if (typeof window.updatePriceChart === 'function') {
                    window.updatePriceChart(`${symbol.toLowerCase()}Chart`, data.price);
                }
            });
        }
    }
    
    async updatePortfolioData() {
        try {
            // This would fetch portfolio data from API
            const portfolioData = await this.fetchPortfolioData();
            
            if (portfolioData) {
                this.updatePortfolioDisplay(portfolioData);
                this.notifySubscribers('portfolio_update', portfolioData);
            }
            
        } catch (error) {
            console.error('Portfolio update failed:', error);
            this.handleUpdateError('portfolio');
        }
    }
    
    async fetchPortfolioData() {
        // Mock portfolio data for now
        return {
            totalValue: 12547.85 + (Math.random() - 0.5) * 100,
            dailyChange: 247.30 + (Math.random() - 0.5) * 50,
            totalReturn: 2547.85 + (Math.random() - 0.5) * 100
        };
    }
    
    updatePortfolioDisplay(data) {
        // Update portfolio value
        const valueElement = document.querySelector('.stats-value');
        if (valueElement && data.totalValue) {
            valueElement.textContent = ' + data.totalValue.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
        
        // Update daily change
        const changeElements = document.querySelectorAll('.stats-change span');
        if (changeElements.length > 0 && data.dailyChange !== undefined) {
            const changePercent = (data.dailyChange / (data.totalValue - data.dailyChange)) * 100;
            const formatted = (data.dailyChange >= 0 ? '+' : '') + 
                             data.dailyChange.toFixed(2) + ' (' + 
                             (changePercent >= 0 ? '+' : '') + changePercent.toFixed(2) + '%)';
            
            changeElements[0].textContent = formatted;
            changeElements[0].className = data.dailyChange >= 0 ? 'positive' : 'negative';
        }
    }
    
    async updateSignals() {
        try {
            // Mock signal update for now
            const signals = await this.fetchLatestSignals();
            
            if (signals && signals.length > 0) {
                this.updateSignalsDisplay(signals);
                this.notifySubscribers('signals_update', signals);
            }
            
        } catch (error) {
            console.error('Signals update failed:', error);
            this.handleUpdateError('signals');
        }
    }
    
    async fetchLatestSignals() {
        // Mock signals data
        const assets = ['BTC', 'ETH', 'SOL', 'XRP'];
        const signals = ['BUY', 'SELL', 'HOLD'];
        
        return assets.slice(0, 3).map(asset => ({
            asset: asset,
            signal: signals[Math.floor(Math.random() * signals.length)],
            confidence: Math.floor(Math.random() * 40) + 60, // 60-100%
            time: 'همین الان'
        }));
    }
    
    updateSignalsDisplay(signals) {
        const signalsList = document.getElementById('signalsList');
        if (!signalsList) return;
        
        // Update existing signals or add new ones
        signals.forEach((signal, index) => {
            const existingSignal = signalsList.children[index];
            if (existingSignal) {
                this.updateSignalElement(existingSignal, signal);
            }
        });
    }
    
    updateSignalElement(element, signal) {
        const assetElement = element.querySelector('strong');
        const badgeElement = element.querySelector('.badge');
        const confidenceElement = element.querySelector('div[style*="font-weight: 600"]');
        
        if (assetElement) assetElement.textContent = signal.asset;
        if (badgeElement) {
            badgeElement.textContent = signal.signal;
            const signalColor = signal.signal === 'BUY' ? '#4CAF50' : 
                               signal.signal === 'SELL' ? '#f44336' : '#ff9800';
            badgeElement.style.background = signalColor;
        }
        if (confidenceElement) confidenceElement.textContent = signal.confidence + '%';
    }
    
    updateLastUpdateTime() {
        const lastUpdateElement = document.getElementById('lastUpdate');
        if (lastUpdateElement) {
            const now = new Date();
            const timeString = now.toLocaleTimeString('fa-IR');
            lastUpdateElement.textContent = `آخرین به‌روزرسانی: ${timeString}`;
        }
    }
    
    handleUpdateError(type) {
        console.warn(`${type} update failed - using cached data`);
        
        // Update connection status to show issues
        const statusIndicator = document.getElementById('connectionStatus');
        if (statusIndicator) {
            const statusText = statusIndicator.querySelector('span:last-child');
            if (statusText) {
                statusText.textContent = 'مشکل در اتصال';
                statusText.style.color = '#ff9800';
            }
        }
        
        // Reset status after 30 seconds
        setTimeout(() => {
            if (statusIndicator) {
                const statusText = statusIndicator.querySelector('span:last-child');
                if (statusText && statusText.textContent === 'مشکل در اتصال') {
                    statusText.textContent = 'آنلاین';
                    statusText.style.color = '';
                }
            }
        }, 30000);
    }
    
    // Subscription system for real-time updates
    subscribe(eventType, callback) {
        if (!this.subscribers.has(eventType)) {
            this.subscribers.set(eventType, new Set());
        }
        this.subscribers.get(eventType).add(callback);
    }
    
    unsubscribe(eventType, callback) {
        if (this.subscribers.has(eventType)) {
            this.subscribers.get(eventType).delete(callback);
        }
    }
    
    notifySubscribers(eventType, data = null) {
        if (this.subscribers.has(eventType)) {
            this.subscribers.get(eventType).forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error('Subscriber callback error:', error);
                }
            });
        }
    }
    
    // WebSocket connection (for future implementation)
    initWebSocket() {
        // This would establish WebSocket connection for real-time data
        // For now, we use polling
        console.log('WebSocket support planned for future version');
    }
    
    // Performance monitoring
    getPerformanceMetrics() {
        return {
            updateFrequency: this.updateFrequency,
            priceFrequency: this.priceFrequency,
            isActive: this.isActive,
            subscriberCount: Array.from(this.subscribers.values())
                .reduce((total, set) => total + set.size, 0),
            lastPricesCount: this.lastPrices.size
        };
    }
}

// Global real-time manager instance
const realTimeManager = new RealTimeManager();

// Start real-time updates when page loads
function startRealTimeUpdates() {
    realTimeManager.start();
}

// Stop real-time updates
function stopRealTimeUpdates() {
    realTimeManager.stop();
}

// Manual refresh function
async function refreshAllData() {
    if (window.showLoading) window.showLoading();
    
    try {
        await realTimeManager.updatePrices();
        await realTimeManager.updatePortfolioData();
        await realTimeManager.updateSignals();
        
        if (window.showToast) {
            window.showToast('همه داده‌ها به‌روزرسانی شد', 'success');
        }
    } catch (error) {
        console.error('Manual refresh failed:', error);
        if (window.showToast) {
            window.showToast('خطا در به‌روزرسانی', 'error');
        }
    } finally {
        if (window.hideLoading) window.hideLoading();
    }
}

// Add CSS for price change animations
const priceAnimationCSS = `
    .price-up {
        animation: priceUpAnimation 1s ease-out;
    }
    
    .price-down {
        animation: priceDownAnimation 1s ease-out;
    }
    
    @keyframes priceUpAnimation {
        0% { background-color: rgba(76, 175, 80, 0.3); }
        100% { background-color: transparent; }
    }
    
    @keyframes priceDownAnimation {
        0% { background-color: rgba(244, 67, 54, 0.3); }
        100% { background-color: transparent; }
    }
`;

// Inject CSS into page
const styleSheet = document.createElement('style');
styleSheet.textContent = priceAnimationCSS;
document.head.appendChild(styleSheet);

// Export for global use
window.RealTimeManager = RealTimeManager;
window.realTimeManager = realTimeManager;
window.startRealTimeUpdates = startRealTimeUpdates;
window.stopRealTimeUpdates = stopRealTimeUpdates;
window.refreshAllData = refreshAllData;

// Listen for page visibility changes
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        console.log('🛌 Page hidden - reducing update frequency');
    } else {
        console.log('👀 Page visible - resuming normal updates');
    }
});

console.log('⚡ RealTime.js loaded successfully');