<?php
/**
 * DiaData API Handler
 * کنترل‌کننده API دریافت قیمت‌ها از DiaData
 */

class DiaDataAPI {
    private $baseUrl;
    private $timeout;
    private $rateLimit;
    private $lastRequestTime = 0;
    
    public function __construct() {
        $config = require_once '../config/api_keys.php';
        $this->baseUrl = $config['diadata']['base_url'];
        $this->timeout = $config['diadata']['timeout'];
        $this->rateLimit = $config['diadata']['rate_limit'];
    }
    
    private function makeRequest($endpoint, $params = []) {
        // Rate limiting
        $timeSinceLastRequest = time() - $this->lastRequestTime;
        if ($timeSinceLastRequest < (60 / $this->rateLimit)) {
            usleep((60 / $this->rateLimit - $timeSinceLastRequest) * 1000000);
        }
        
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $context = stream_context_create([
            'http' => [
                'timeout' => $this->timeout,
                'method' => 'GET',
                'header' => [
                    'User-Agent: TradingAI/1.0',
                    'Accept: application/json'
                ]
            ]
        ]);
        
        $this->lastRequestTime = time();
        
        try {
            $response = file_get_contents($url, false, $context);
            if ($response === false) {
                throw new Exception("Failed to fetch data from DiaData API");
            }
            
            return json_decode($response, true);
        } catch (Exception $e) {
            error_log("DiaData API Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getAssetPrice($blockchain, $address) {
        $endpoint = "/assetQuotation/{$blockchain}/{$address}";
        return $this->makeRequest($endpoint);
    }
    
    public function getCommodityPrice($symbol) {
        $endpoint = "/rwa/Commodities/{$symbol}";
        return $this->makeRequest($endpoint);
    }
    
    public function getGoldPrice() {
        return $this->getCommodityPrice('XAU-USD');
    }
    
    public function getBitcoinPrice() {
        return $this->getAssetPrice('Bitcoin', '0x0000000000000000000000000000000000000000');
    }
    
    public function getEthereumPrice() {
        return $this->getAssetPrice('Ethereum', '0x0000000000000000000000000000000000000000');
    }
    
    public function getSolanaPrice() {
        return $this->getAssetPrice('Solana', '0x0000000000000000000000000000000000000000');
    }
    
    public function getXRPPrice() {
        return $this->getAssetPrice('XRPL', '0x0000000000000000000000000000000000000000');
    }
    
    public function getDogecoinPrice() {
        return $this->getAssetPrice('Dogechain', '0x0000000000000000000000000000000000000000');
    }
    
    public function getMultiplePrices($assets) {
        $prices = [];
        foreach ($assets as $asset) {
            $price = $this->getAssetPrice($asset['blockchain'], $asset['address']);
            if ($price) {
                $prices[$asset['symbol']] = $price;
            }
            // Small delay to respect rate limits
            usleep(100000); // 0.1 second
        }
        return $prices;
    }
    
    public function getTopCryptoPrices() {
        $topAssets = [
            ['symbol' => 'BTC', 'blockchain' => 'Bitcoin', 'address' => '0x0000000000000000000000000000000000000000'],
            ['symbol' => 'ETH', 'blockchain' => 'Ethereum', 'address' => '0x0000000000000000000000000000000000000000'],
            ['symbol' => 'SOL', 'blockchain' => 'Solana', 'address' => '0x0000000000000000000000000000000000000000'],
            ['symbol' => 'XRP', 'blockchain' => 'XRPL', 'address' => '0x0000000000000000000000000000000000000000'],
            ['symbol' => 'DOGE', 'blockchain' => 'Dogechain', 'address' => '0x0000000000000000000000000000000000000000']
        ];
        
        return $this->getMultiplePrices($topAssets);
    }
    
    public function getHistoricalData($blockchain, $address, $startTime, $endTime) {
        $endpoint = "/chartPoints/{$blockchain}/{$address}";
        $params = [
            'startTime' => $startTime,
            'endTime' => $endTime
        ];
        return $this->makeRequest($endpoint, $params);
    }
    
    public function formatPriceData($priceData) {
        if (!$priceData || !isset($priceData['Price'])) {
            return null;
        }
        
        return [
            'symbol' => $priceData['Symbol'] ?? 'Unknown',
            'name' => $priceData['Name'] ?? 'Unknown',
            'price' => round($priceData['Price'], 8),
            'price_yesterday' => round($priceData['PriceYesterday'] ?? 0, 8),
            'change_24h' => $this->calculatePercentageChange($priceData['PriceYesterday'] ?? 0, $priceData['Price']),
            'volume_24h' => $priceData['VolumeYesterdayUSD'] ?? 0,
            'timestamp' => $priceData['Time'] ?? date('Y-m-d H:i:s'),
            'blockchain' => $priceData['Blockchain'] ?? 'Unknown'
        ];
    }
    
    private function calculatePercentageChange($oldPrice, $newPrice) {
        if ($oldPrice == 0) return 0;
        return round((($newPrice - $oldPrice) / $oldPrice) * 100, 2);
    }
    
    public function isServiceAvailable() {
        try {
            $response = $this->getBitcoinPrice();
            return $response !== false;
        } catch (Exception $e) {
            return false;
        }
    }
}
?>