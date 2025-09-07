/**
 * Chart Management for Trading AI
 * مدیریت نمودارها
 */

class ChartManager {
    constructor() {
        this.charts = new Map();
        this.defaultOptions = this.getDefaultChartOptions();
    }
    
    getDefaultChartOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
                }
            },
            scales: {
                x: {
                    display: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                y: {
                    display: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            }
        };
    }
    
    createLineChart(canvasId, data, options = {}) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) {
            console.error(`Canvas ${canvasId} not found`);
            return null;
        }
        
        const config = {
            type: 'line',
            data: data,
            options: {
                ...this.defaultOptions,
                ...options
            }
        };
        
        const chart = new Chart(ctx, config);
        this.charts.set(canvasId, chart);
        return chart;
    }
    
    createDoughnutChart(canvasId, data, options = {}) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) {
            console.error(`Canvas ${canvasId} not found`);
            return null;
        }
        
        const config = {
            type: 'doughnut',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },
                ...options
            }
        };
        
        const chart = new Chart(ctx, config);
        this.charts.set(canvasId, chart);
        return chart;
    }
    
    createBarChart(canvasId, data, options = {}) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) {
            console.error(`Canvas ${canvasId} not found`);
            return null;
        }
        
        const config = {
            type: 'bar',
            data: data,
            options: {
                ...this.defaultOptions,
                ...options
            }
        };
        
        const chart = new Chart(ctx, config);
        this.charts.set(canvasId, chart);
        return chart;
    }
    
    updateChart(canvasId, newData) {
        const chart = this.charts.get(canvasId);
        if (chart) {
            chart.data = newData;
            chart.update('none'); // No animation for real-time updates
        }
    }
    
    destroyChart(canvasId) {
        const chart = this.charts.get(canvasId);
        if (chart) {
            chart.destroy();
            this.charts.delete(canvasId);
        }
    }
    
    destroyAllCharts() {
        this.charts.forEach((chart, id) => {
            chart.destroy();
        });
        this.charts.clear();
    }
}

// Global chart manager instance
const chartManager = new ChartManager();

// Portfolio chart functions
function createPortfolioChart(canvasId, timeframe = '7d') {
    const data = getPortfolioChartData(timeframe);
    
    const options = {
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
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'ارزش سبد: $' + context.parsed.y.toLocaleString();
                    }
                }
            }
        }
    };
    
    return chartManager.createLineChart(canvasId, data, options);
}

function getPortfolioChartData(timeframe) {
    // Sample data - would come from API
    const labels = {
        '7d': ['6 روز پیش', '5 روز پیش', '4 روز پیش', '3 روز پیش', '2 روز پیش', 'دیروز', 'امروز'],
        '30d': Array.from({length: 30}, (_, i) => `${30-i} روز پیش`),
        '90d': Array.from({length: 13}, (_, i) => `${13-i} هفته پیش`),
        '1y': ['12 ماه پیش', '9 ماه پیش', '6 ماه پیش', '3 ماه پیش', 'ماه گذشته', 'این ماه']
    };
    
    const values = {
        '7d': [10000, 10250, 10100, 10800, 11200, 12300, 12547],
        '30d': generateRandomPortfolioData(30, 10000, 12547),
        '90d': generateRandomPortfolioData(13, 10000, 12547),
        '1y': [8000, 8500, 9200, 10500, 11800, 12547]
    };
    
    return {
        labels: labels[timeframe],
        datasets: [{
            label: 'ارزش سبد',
            data: values[timeframe],
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#667eea',
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    };
}

function generateRandomPortfolioData(points, start, end) {
    const data = [];
    const step = (end - start) / points;
    
    for (let i = 0; i < points; i++) {
        const baseValue = start + (step * i);
        const variation = baseValue * 0.1; // 10% variation
        const randomValue = baseValue + (Math.random() - 0.5) * variation;
        data.push(Math.round(randomValue));
    }
    
    return data;
}

// Asset allocation chart
function createAllocationChart(canvasId) {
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
            borderWidth: 0,
            hoverBorderWidth: 3,
            hoverBorderColor: '#fff'
        }]
    };
    
    const options = {
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + '%';
                    }
                }
            }
        }
    };
    
    return chartManager.createDoughnutChart(canvasId, data, options);
}

// Price chart with volume
function createPriceChart(canvasId, symbol = 'BTC', timeframe = '1d') {
    const data = getPriceChartData(symbol, timeframe);
    
    const options = {
        scales: {
            x: {
                type: 'time',
                time: {
                    displayFormats: {
                        hour: 'HH:mm',
                        day: 'MM/DD',
                        week: 'MM/DD',
                        month: 'MMM'
                    }
                }
            },
            y: {
                position: 'right',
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
            },
            tooltip: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    title: function(context) {
                        return new Date(context[0].parsed.x).toLocaleString('fa-IR');
                    },
                    label: function(context) {
                        return 'قیمت: $' + context.parsed.y.toLocaleString();
                    }
                }
            }
        },
        interaction: {
            mode: 'nearest',
            axis: 'x',
            intersect: false
        }
    };
    
    return chartManager.createLineChart(canvasId, data, options);
}

function getPriceChartData(symbol, timeframe) {
    // Sample price data - would come from API
    const now = new Date();
    const labels = [];
    const prices = [];
    
    const intervals = {
        '1h': 60, // 60 minutes
        '4h': 240, // 4 hours
        '1d': 1440, // 24 hours
        '1w': 10080, // 7 days
        '1M': 43200 // 30 days
    };
    
    const interval = intervals[timeframe] || 1440;
    const points = 50;
    
    for (let i = points; i >= 0; i--) {
        const time = new Date(now.getTime() - (i * interval * 60 * 1000));
        labels.push(time);
        
        // Generate realistic price movement
        const basePrice = symbol === 'BTC' ? 110000 : symbol === 'ETH' ? 4200 : 3600;
        const variation = basePrice * 0.02; // 2% variation
        const price = basePrice + (Math.random() - 0.5) * variation;
        prices.push(price);
    }
    
    return {
        labels: labels,
        datasets: [{
            label: symbol + ' Price',
            data: labels.map((label, index) => ({
                x: label,
                y: prices[index]
            })),
            borderColor: symbol === 'BTC' ? '#f7931a' : symbol === 'ETH' ? '#627eea' : '#ffd700',
            backgroundColor: 'rgba(0,0,0,0)',
            tension: 0.1,
            pointRadius: 0,
            pointHoverRadius: 4
        }]
    };
}

// Performance comparison chart
function createComparisonChart(canvasId, assets = ['BTC', 'ETH', 'XAU']) {
    const data = {
        labels: Array.from({length: 30}, (_, i) => `${30-i} روز پیش`),
        datasets: assets.map((asset, index) => {
            const colors = ['#f7931a', '#627eea', '#ffd700', '#14f195', '#ff6b6b'];
            return {
                label: asset,
                data: generateRandomPerformanceData(30),
                borderColor: colors[index],
                backgroundColor: 'rgba(0,0,0,0)',
                tension: 0.4,
                pointRadius: 0
            };
        })
    };
    
    const options = {
        scales: {
            y: {
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y.toFixed(2) + '%';
                    }
                }
            }
        }
    };
    
    return chartManager.createLineChart(canvasId, data, options);
}

function generateRandomPerformanceData(points) {
    const data = [];
    let currentValue = 0;
    
    for (let i = 0; i < points; i++) {
        currentValue += (Math.random() - 0.5) * 5; // Random walk
        data.push(currentValue);
    }
    
    return data;
}

// Risk analysis radar chart
function createRiskChart(canvasId) {
    const data = {
        labels: ['نوسان', 'تمرکز', 'نقدینگی', 'همبستگی', 'بازار'],
        datasets: [{
            label: 'ریسک فعلی',
            data: [65, 45, 80, 30, 55],
            borderColor: '#f44336',
            backgroundColor: 'rgba(244, 67, 54, 0.2)',
            pointBackgroundColor: '#f44336'
        }, {
            label: 'ریسک مطلوب',
            data: [40, 30, 90, 20, 35],
            borderColor: '#4CAF50',
            backgroundColor: 'rgba(76, 175, 80, 0.2)',
            pointBackgroundColor: '#4CAF50'
        }]
    };
    
    const options = {
        type: 'radar',
        scales: {
            r: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    stepSize: 20
                }
            }
        }
    };
    
    const ctx = document.getElementById(canvasId);
    if (ctx) {
        const chart = new Chart(ctx, {
            type: 'radar',
            data: data,
            options: options
        });
        chartManager.charts.set(canvasId, chart);
        return chart;
    }
}

// Update chart functions
function updatePortfolioChart(timeframe) {
    const data = getPortfolioChartData(timeframe);
    chartManager.updateChart('portfolioChart', data);
}

function updatePriceChart(canvasId, newPrice) {
    const chart = chartManager.charts.get(canvasId);
    if (chart && chart.data.datasets[0]) {
        const dataset = chart.data.datasets[0];
        const now = new Date();
        
        // Add new data point
        dataset.data.push({
            x: now,
            y: newPrice
        });
        
        // Remove old data points (keep last 50)
        if (dataset.data.length > 50) {
            dataset.data.shift();
        }
        
        chart.update('none');
    }
}

// Chart utility functions
function formatChartValue(value, type = 'currency') {
    switch (type) {
        case 'currency':
            return '$' + value.toLocaleString();
        case 'percentage':
            return value.toFixed(2) + '%';
        case 'number':
            return value.toLocaleString();
        default:
            return value;
    }
}

function getChartColors(count = 5) {
    const colors = [
        '#667eea', '#f093fb', '#4facfe', '#43e97b',
        '#fa709a', '#ffecd2', '#ff9a9e', '#a8edea',
        '#d299c2', '#fef9d7', '#667eea', '#764ba2'
    ];
    
    return colors.slice(0, count);
}

// Export for global use
window.ChartManager = ChartManager;
window.chartManager = chartManager;
window.createPortfolioChart = createPortfolioChart;
window.createAllocationChart = createAllocationChart;
window.createPriceChart = createPriceChart;
window.updatePortfolioChart = updatePortfolioChart;
window.updatePriceChart = updatePriceChart;

console.log('📊 Charts.js loaded successfully');