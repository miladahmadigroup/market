<?php
/**
 * General Settings Configuration
 * تنظیمات عمومی سیستم
 */

return [
    // Application Settings
    'app' => [
        'name' => 'AI Trading System',
        'version' => '1.0.0',
        'timezone' => 'Asia/Tehran',
        'debug' => true,
        'log_level' => 'info'
    ],
    
    // Trading Settings
    'trading' => [
        'default_capital' => 10000, // USD
        'max_risk_per_trade' => 2, // percentage
        'max_portfolio_risk' => 10, // percentage
        'rebalance_frequency' => 'weekly', // daily, weekly, monthly
        'min_trade_amount' => 100,
        'max_positions' => 20
    ],
    
    // Analysis Settings
    'analysis' => [
        'timeframes' => ['1h', '4h', '1d', '1w', '1M'],
        'default_timeframe' => '1d',
        'technical_indicators' => [
            'rsi_period' => 14,
            'macd_fast' => 12,
            'macd_slow' => 26,
            'macd_signal' => 9,
            'bollinger_period' => 20,
            'sma_periods' => [20, 50, 200]
        ],
        'ai_confidence_threshold' => 0.7
    ],
    
    // Data Settings
    'data' => [
        'cache_duration' => 300, // seconds
        'max_historical_days' => 365,
        'update_frequency' => 60, // seconds
        'backup_frequency' => 'daily'
    ],
    
    // Performance Settings
    'performance' => [
        'memory_limit' => '512M',
        'execution_time' => 300,
        'max_concurrent_requests' => 10
    ],
    
    // Notification Settings
    'notifications' => [
        'enabled' => true,
        'email' => 'your-email@example.com',
        'signal_alerts' => true,
        'portfolio_alerts' => true,
        'risk_alerts' => true
    ]
];
?>