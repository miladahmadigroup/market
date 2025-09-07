/**
 * Trading AI System - Main JavaScript
 * فایل جاوا اسکریپت اصلی سیستم
 */

// Global variables
let isOnline = false;
let lastUpdateTime = null;
let priceUpdateInterval = null;

// Initialize application
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Trading AI System Starting...');
    
    // Check initial connectivity
    checkConnectivity();
    
    // Setup event listeners
    setupEventListeners();
    
    // Start auto-updates
    startAutoUpdates();
    
    console.log('✅ Trading AI System Ready!');
});

// Connectivity check
async function checkConnectivity() {
    try {
        const response = await fetch('api/endpoints.php/status', {
            method: 'GET',
            cache: 'no-cache'
        });
        
        const data = await response.json();
        
        if (data.success && data.data.system === 'online') {
            setOnlineStatus(true);
            
            // Check individual services
            checkServiceStatus(data.data.services);
            
        } else {
            setOnlineStatus(false);
        }
        
        updateLastUpdateTime();
        
    } catch (error) {
        console.error('❌ Connectivity check failed:', error);
        setOnlineStatus(false);
        showToast('خطا در اتصال به سرور', 'error');
    }
}

// Set online/offline status
function setOnlineStatus(online) {
    isOnline = online;
    
    const statusIndicator = document.getElementById('connectionStatus');
    const statusDot = statusIndicator?.querySelector('.status-dot');
    const statusText = statusIndicator?.querySelector('span:last-child');
    
    if (statusDot && statusText) {
        if (online) {
            statusDot.className = 'status-dot online';
            statusText.textContent = 'آنلاین';
        } else {
            statusDot.className = 'status-dot offline';
            statusText.textContent = 'آفلاین';
        }
    }
}

// Check individual service status
function checkServiceStatus(services) {
    if (services) {
        // Log service status for debugging
        console.log('📊 Service Status:', services);
        
        // You can add specific UI updates for each service here
        if (!services.diadata) {
            console.warn('⚠️ DiaData API offline');
        }
        
        if (!services.grok_ai) {
            console.warn('⚠️ Grok AI offline');
        }
    }
}

// Update last update time
function updateLastUpdateTime() {
    lastUpdateTime = new Date();
    const lastUpdateElement = document.getElementById('lastUpdate');
    
    if (lastUpdateElement) {
        const timeString = lastUpdateTime.toLocaleTimeString('fa-IR');
        lastUpdateElement.textContent = `آخرین به‌روزرسانی: ${timeString}`;
    }
}

// Setup event listeners
function setupEventListeners() {
    // Handle window focus/blur for auto-updates
    window.addEventListener('focus', function() {
        console.log('🔍 Window focused - resuming updates');
        startAutoUpdates();
    });
    
    window.addEventListener('blur', function() {
        console.log('💤 Window blurred - pausing updates');
        pauseAutoUpdates();
    });
    
    // Handle online/offline events
    window.addEventListener('online', function() {
        console.log('🌐 Connection restored');
        showToast('اتصال اینترنت برقرار شد', 'success');
        checkConnectivity();
    });
    
    window.addEventListener('offline', function() {
        console.log('📡 Connection lost');
        setOnlineStatus(false);
        showToast('اتصال اینترنت قطع شد', 'error');
    });
    
    // Handle keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + R for refresh
        if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
            e.preventDefault();
            refreshData();
        }
        
        // F5 for full refresh
        if (e.key === 'F5') {
            e.preventDefault();
            location.reload();
        }
    });
}

// Start auto-updates
function startAutoUpdates() {
    // Clear existing intervals
    if (priceUpdateInterval) {
        clearInterval(priceUpdateInterval);
    }
    
    // Check connectivity every 30 seconds
    setInterval(checkConnectivity, 30000);
    
    // Update prices every 10 seconds if online
    priceUpdateInterval = setInterval(() => {
        if (isOnline && document.visibilityState === 'visible') {
            updateRealTimeData();
        }
    }, 10000);
    
    console.log('⏰ Auto-updates started');
}

// Pause auto-updates
function pauseAutoUpdates() {
    if (priceUpdateInterval) {
        clearInterval(priceUpdateInterval);
        priceUpdateInterval = null;
    }
    console.log('⏸️ Auto-updates paused');
}

// Update real-time data
async function updateRealTimeData() {
    try {
        // Update prices silently
        const response = await fetch('api/endpoints.php/prices/all');
        const data = await response.json();
        
        if (data.success) {
            updatePriceDisplays(data.data);
            updateLastUpdateTime();
        }
        
    } catch (error) {
        console.error('Error updating real-time data:', error);
        // Don't show toast for silent updates
    }
}

// Update price displays throughout the app
function updatePriceDisplays(priceData) {
    // Update any price elements on the current page
    updateElementIfExists('btcPrice', formatPrice(priceData.crypto?.BTC?.price));
    updateElementIfExists('ethPrice', formatPrice(priceData.crypto?.ETH?.price));
    updateElementIfExists('goldPrice', formatPrice(priceData.gold?.Price));
    
    // Update change percentages
    if (priceData.crypto?.BTC) {
        updateChangeElement('btcChange', priceData.crypto.BTC.change_24h);
    }
    
    if (priceData.crypto?.ETH) {
        updateChangeElement('ethChange', priceData.crypto.ETH.change_24h);
    }
    
    // Dispatch custom event for other components to listen
    window.dispatchEvent(new CustomEvent('pricesUpdated', {
        detail: priceData
    }));
}

// Helper function to update element if it exists
function updateElementIfExists(elementId, value) {
    const element = document.getElementById(elementId);
    if (element && value !== undefined) {
        element.textContent = value;
    }
}

// Helper function to update change elements
function updateChangeElement(elementId, changeValue) {
    const element = document.getElementById(elementId);
    if (element && changeValue !== undefined) {
        const formatted = (changeValue >= 0 ? '+' : '') + changeValue.toFixed(2) + '%';
        element.textContent = formatted;
        element.className = changeValue >= 0 ? 'positive' : 'negative';
    }
}

// Format price for display
function formatPrice(price) {
    if (price === undefined || price === null) return '';
    return '$' + Number(price).toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });
}

// Manual refresh function
async function refreshData() {
    showLoading();
    
    try {
        console.log('🔄 Manual refresh triggered');
        
        // Check connectivity first
        await checkConnectivity();
        
        // Update real-time data
        await updateRealTimeData();
        
        // Call page-specific refresh if available
        const currentPage = getCurrentPage();
        const refreshFunction = window['refresh' + currentPage];
        
        if (typeof refreshFunction === 'function') {
            await refreshFunction();
        }
        
        showToast('داده‌ها با موفقیت به‌روزرسانی شد', 'success');
        
    } catch (error) {
        console.error('Error during manual refresh:', error);
        showToast('خطا در به‌روزرسانی داده‌ها', 'error');
    } finally {
        hideLoading();
    }
}

// Get current page name
function getCurrentPage() {
    const urlParams = new URLSearchParams(window.location.search);
    const page = urlParams.get('page') || 'dashboard';
    return page.charAt(0).toUpperCase() + page.slice(1);
}

// API helper functions
async function apiCall(endpoint, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    try {
        const response = await fetch(`api/endpoints.php/${endpoint}`, finalOptions);
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${data.error || 'Unknown error'}`);
        }
        
        return data;
        
    } catch (error) {
        console.error(`API call failed for ${endpoint}:`, error);
        throw error;
    }
}

// Wrapper for GET requests
async function apiGet(endpoint) {
    return apiCall(endpoint);
}

// Wrapper for POST requests
async function apiPost(endpoint, data) {
    return apiCall(endpoint, {
        method: 'POST',
        body: JSON.stringify(data)
    });
}

// Utility functions for loading and toasts
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
    }
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
}

function showToast(message, type = 'info', duration = 5000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const icon = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    }[type] || 'ℹ️';
    
    toast.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 16px;">${icon}</span>
            <span>${message}</span>
        </div>
        <button onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; font-size: 18px; padding: 0; margin-left: 10px;">×</button>
    `;
    
    container.appendChild(toast);
    
    // Auto remove
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-100%)';
            setTimeout(() => toast.remove(), 300);
        }
    }, duration);
}

// Format numbers for Persian display
function formatNumberPersian(num, decimals = 2) {
    return new Intl.NumberFormat('fa-IR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(num);
}

// Format currency
function formatCurrency(amount, currency = 'USD') {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 2
    }).format(amount);
}

// Format percentage with color
function formatPercentageWithColor(value, elementId = null) {
    const formatted = formatNumberPersian(Math.abs(value), 2);
    const sign = value >= 0 ? '+' : '-';
    const colorClass = value >= 0 ? 'positive' : 'negative';
    const html = `<span class="${colorClass}">${sign}${formatted}%</span>`;
    
    if (elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = html;
        }
    }
    
    return html;
}

// Debug helper
function debugLog(message, data = null) {
    if (console && typeof console.log === 'function') {
        const timestamp = new Date().toLocaleTimeString('fa-IR');
        console.log(`[${timestamp}] ${message}`, data || '');
    }
}

// Export global functions for use in other scripts
window.TradingAI = {
    apiGet,
    apiPost,
    showLoading,
    hideLoading,
    showToast,
    formatCurrency,
    formatNumberPersian,
    formatPercentageWithColor,
    refreshData,
    checkConnectivity,
    debugLog
};

// Handle unhandled promise rejections
window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled promise rejection:', event.reason);
    
    // Only show user-facing error if it's a network issue
    if (event.reason?.message?.includes('fetch')) {
        showToast('خطا در اتصال به سرور', 'error');
    }
    
    // Prevent default browser error handling
    event.preventDefault();
});

console.log('📱 Trading AI App.js loaded successfully');