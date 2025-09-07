<?php
/**
 * API Keys Configuration
 * مدیریت کلیدهای API
 */

return [
    // Grok AI Configuration
    'grok' => [
        'api_key' => '',
        'base_url' => 'https://api.x.ai/v1',
        'model' => 'grok-4-latest',
        'timeout' => 30,
        'max_tokens' => 4000
    ],
    
    // DiaData API Configuration
    'diadata' => [
        'base_url' => 'https://api.diadata.org/v1',
        'timeout' => 15,
        'rate_limit' => 100, // requests per minute
        'endpoints' => [
            'asset_quotation' => '/assetQuotation',
            'commodities' => '/rwa/Commodities',
            'historical' => '/chartPoints'
        ]
    ],
    
    // Third-party APIs (optional)
    'external' => [
        'alpha_vantage' => '',
        'finnhub' => '',
        'twelve_data' => ''
    ],
    
    // Security Settings
    'security' => [
        'encryption_key' => 'your-encryption-key-here',
        'hash_algo' => 'sha256',
        'api_rate_limit' => 1000 // per hour
    ]
];
?>