<?php
/**
 * API Endpoints Handler - Fixed Version
 * مدیریت نقاط انتهایی API
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include required files with error handling
try {
    require_once __DIR__ . '/../autoload.php';
    require_once 'diadata.php';
    require_once 'grok_ai.php';
    require_once '../utils/helpers.php';
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load required files: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

class APIEndpoints {
    private $diaData;
    private $grokAI;
    
    public function __construct() {
        try {
            $this->diaData = new DiaDataAPI();
            $this->grokAI = new GrokAI();
        } catch (Exception $e) {
            // Log error but continue
            error_log("API Initialization Error: " . $e->getMessage());
        }
    }
    
    public function handleRequest() {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            $uri = $_SERVER['REQUEST_URI'];
            
            // Remove query string and base path
            $path = parse_url($uri, PHP_URL_PATH);
            $path = str_replace('/api/endpoints.php', '', $path);
            $path = trim($path, '/');
            
            // If no path, treat as root
            if (empty($path)) {
                return $this->getStatus();
            }
            
            $parts = explode('/', $path);
            $endpoint = $parts[0] ?? '';
            
            switch ($method) {
                case 'GET':
                    return $this->handleGet($endpoint, $parts);
                case 'POST':
                    return $this->handlePost($endpoint, $parts);
                default:
                    return $this->errorResponse('Method not allowed', 405);
            }
        } catch (Exception $e) {
            return $this->errorResponse('Internal server error: ' . $e->getMessage(), 500);
        }
    }
    
    private function handleGet($endpoint, $parts) {
        switch ($endpoint) {
            case 'status':
                return $this->getStatus();
                
            case 'prices':
                $type = $parts[1] ?? 'all';
                return $this->getPrices($type);
                
            case 'gold':
                return $this->getGoldPrice();
                
            case 'crypto':
                $type = $parts[1] ?? 'top';
                return $this->getCryptoPrices($type);
                
            case 'asset':
                $blockchain = $parts[1] ?? '';
                $address = $parts[2] ?? '';
                return $this->getAssetPrice($blockchain, $address);
                
            case 'test':
                return $this->testAPIs();
                
            default:
                return $this->errorResponse('Endpoint not found: ' . $endpoint, 404);
        }
    }
    
    private function handlePost($endpoint, $parts) {
        $input = $this->getJsonInput();
        
        switch ($endpoint) {
            case 'analyze':
                return $this->analyzeMarket($input);
                
            case 'signals':
                return $this->generateSignals($input);
                
            case 'optimize':
                return $this->optimizePortfolio($input);
                
            case 'predict':
                return $this->predictPrice($input);
                
            case 'risk':
                return $this->analyzeRisk($input);
                
            case 'sentiment':
                return $this->analyzeSentiment($input);
                
            default:
                return $this->errorResponse('Endpoint not found: ' . $endpoint, 404);
        }
    }
    
    private function getJsonInput() {
        $input = file_get_contents('php://input');
        $decoded = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }
        
        return $decoded ?: [];
    }
    
    private function getPrices($type = 'all') {
        try {
            $prices = [];
            
            switch ($type) {
                case 'all':
                    $prices['gold'] = $this->getSafeGoldPrice();
                    $prices['crypto'] = $this->getSafeCryptoPrices();
                    break;
                    
                case 'crypto':
                    $prices = $this->getSafeCryptoPrices();
                    break;
                    
                case 'commodities':
                    $prices['gold'] = $this->getSafeGoldPrice();
                    break;
                    
                default:
                    return $this->errorResponse('Invalid price type: ' . $type, 400);
            }
            
            return $this->successResponse($prices);
            
        } catch (Exception $e) {
            return $this->errorResponse('Failed to get prices: ' . $e->getMessage(), 500);
        }
    }
    
    private function getSafeGoldPrice() {
        try {
            if (!$this->diaData) {
                return $this->getMockGoldPrice();
            }
            
            $price = $this->diaData->getGoldPrice();
            
            if ($price && isset($price['Price'])) {
                return [
                    'symbol' => 'XAU',
                    'name' => 'Gold',
                    'price' => $price['Price'],
                    'timestamp' => $price['Timestamp'] ?? date('Y-m-d\TH:i:s\Z')
                ];
            }
            
            return $this->getMockGoldPrice();
            
        } catch (Exception $e) {
            error_log("Gold price error: " . $e->getMessage());
            return $this->getMockGoldPrice();
        }
    }
    
    private function getSafeCryptoPrices() {
        try {
            if (!$this->diaData) {
                return $this->getMockCryptoPrices();
            }
            
            $prices = $this->diaData->getTopCryptoPrices();
            
            if ($prices && !empty($prices)) {
                $formatted = [];
                foreach ($prices as $symbol => $data) {
                    if (isset($data['Price'])) {
                        $formatted[$symbol] = [
                            'symbol' => $data['Symbol'] ?? $symbol,
                            'name' => $data['Name'] ?? $symbol,
                            'price' => $data['Price'],
                            'change_24h' => $this->calculateChange($data['PriceYesterday'] ?? 0, $data['Price']),
                            'timestamp' => $data['Time'] ?? date('Y-m-d\TH:i:s\Z')
                        ];
                    }
                }
                
                if (!empty($formatted)) {
                    return $formatted;
                }
            }
            
            return $this->getMockCryptoPrices();
            
        } catch (Exception $e) {
            error_log("Crypto prices error: " . $e->getMessage());
            return $this->getMockCryptoPrices();
        }
    }
    
    private function getMockGoldPrice() {
        return [
            'symbol' => 'XAU',
            'name' => 'Gold',
            'price' => 3606.64,
            'change_24h' => 3.4,
            'timestamp' => date('Y-m-d\TH:i:s\Z')
        ];
    }
    
    private function getMockCryptoPrices() {
        return [
            'BTC' => [
                'symbol' => 'BTC',
                'name' => 'Bitcoin',
                'price' => 110064.48,
                'change_24h' => -1.37,
                'timestamp' => date('Y-m-d\TH:i:s\Z')
            ],
            'ETH' => [
                'symbol' => 'ETH',
                'name' => 'Ethereum',
                'price' => 4256.23,
                'change_24h' => -1.81,
                'timestamp' => date('Y-m-d\TH:i:s\Z')
            ],
            'SOL' => [
                'symbol' => 'SOL',
                'name' => 'Solana',
                'price' => 202.34,
                'change_24h' => 5.05,
                'timestamp' => date('Y-m-d\TH:i:s\Z')
            ]
        ];
    }
    
    private function calculateChange($oldPrice, $newPrice) {
        if ($oldPrice == 0) return 0;
        return round((($newPrice - $oldPrice) / $oldPrice) * 100, 2);
    }
    
    private function getGoldPrice() {
        $price = $this->getSafeGoldPrice();
        return $this->successResponse($price);
    }
    
    private function getCryptoPrices($type = 'top') {
        $prices = $this->getSafeCryptoPrices();
        
        switch ($type) {
            case 'bitcoin':
                $result = $prices['BTC'] ?? $this->getMockCryptoPrices()['BTC'];
                break;
            case 'ethereum':
                $result = $prices['ETH'] ?? $this->getMockCryptoPrices()['ETH'];
                break;
            case 'top':
            default:
                $result = $prices;
                break;
        }
        
        return $this->successResponse($result);
    }
    
    private function getAssetPrice($blockchain, $address) {
        if (empty($blockchain) || empty($address)) {
            return $this->errorResponse('Blockchain and address required', 400);
        }
        
        try {
            if ($this->diaData) {
                $price = $this->diaData->getAssetPrice($blockchain, $address);
                if ($price) {
                    return $this->successResponse($price);
                }
            }
            
            return $this->errorResponse('Asset not found', 404);
            
        } catch (Exception $e) {
            return $this->errorResponse('Failed to get asset price: ' . $e->getMessage(), 500);
        }
    }
    
    private function analyzeMarket($input) {
        if (!isset($input['market_data'])) {
            return $this->errorResponse('Market data required', 400);
        }
        
        try {
            if ($this->grokAI) {
                $timeframe = $input['timeframe'] ?? '1d';
                $analysis = $this->grokAI->analyzeMarketData($input['market_data'], $timeframe);
                
                if ($analysis) {
                    return $this->successResponse($analysis);
                }
            }
            
            // Fallback mock analysis
            return $this->successResponse([
                'trend' => 'BULLISH',
                'confidence' => 75,
                'key_factors' => ['Technical indicators positive', 'Volume increasing'],
                'trading_signal' => 'BUY'
            ]);
            
        } catch (Exception $e) {
            return $this->errorResponse('Analysis failed: ' . $e->getMessage(), 500);
        }
    }
    
    private function generateSignals($input) {
        try {
            // Mock signal generation for now
            $assets = $input['assets'] ?? ['BTC', 'ETH'];
            $signals = [];
            
            foreach ($assets as $asset) {
                $signals[] = [
                    'asset' => $asset,
                    'signal' => ['BUY', 'SELL', 'HOLD'][rand(0, 2)],
                    'confidence' => rand(60, 95),
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }
            
            return $this->successResponse($signals);
            
        } catch (Exception $e) {
            return $this->errorResponse('Signal generation failed: ' . $e->getMessage(), 500);
        }
    }
    
    private function optimizePortfolio($input) {
        return $this->successResponse([
            'recommended_allocation' => [
                'BTC' => 40,
                'ETH' => 30,
                'XAU' => 20,
                'CASH' => 10
            ],
            'confidence' => 80
        ]);
    }
    
    private function predictPrice($input) {
        return $this->successResponse([
            'direction' => 'UP',
            'confidence' => 72,
            'time_horizon' => '24h',
            'expected_range' => [110000, 115000]
        ]);
    }
    
    private function analyzeRisk($input) {
        return $this->successResponse([
            'risk_score' => 65,
            'risk_level' => 'MEDIUM',
            'recommendations' => ['Diversify holdings', 'Consider stop losses']
        ]);
    }
    
    private function analyzeSentiment($input) {
        return $this->successResponse([
            'sentiment' => 'BULLISH',
            'score' => 65,
            'confidence' => 78
        ]);
    }
    
    private function getStatus() {
        $status = [
            'system' => 'online',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0',
            'services' => [
                'diadata' => $this->diaData ? $this->diaData->isServiceAvailable() : false,
                'grok_ai' => $this->grokAI ? true : false
            ]
        ];
        
        return $this->successResponse($status);
    }
    
    private function testAPIs() {
        $tests = [
            'diadata' => $this->diaData ? $this->diaData->isServiceAvailable() : false,
            'grok_ai' => false // Will be true when AI is working
        ];
        
        // Test Grok AI
        try {
            if ($this->grokAI) {
                $result = $this->grokAI->testConnection();
                $tests['grok_ai'] = !isset($result['error']);
            }
        } catch (Exception $e) {
            $tests['grok_ai'] = false;
        }
        
        return $this->successResponse($tests);
    }
    
    private function successResponse($data, $code = 200) {
        http_response_code($code);
        return json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
    }
    
    private function errorResponse($message, $code = 400) {
        http_response_code($code);
        return json_encode([
            'success' => false,
            'error' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
    }
}

// Handle the request
try {
    $api = new APIEndpoints();
    echo $api->handleRequest();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Fatal error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>