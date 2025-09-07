<?php
/**
 * Grok AI API Handler
 * کنترل‌کننده API هوش مصنوعی Grok
 */

class GrokAI {
    private $apiKey;
    private $baseUrl;
    private $model;
    private $timeout;
    private $maxTokens;
    
    public function __construct() {
        $config = require_once '../config/api_keys.php';
        $this->apiKey = $config['grok']['api_key'];
        $this->baseUrl = $config['grok']['base_url'];
        $this->model = $config['grok']['model'];
        $this->timeout = $config['grok']['timeout'];
        $this->maxTokens = $config['grok']['max_tokens'];
    }
    
    private function makeRequest($messages, $temperature = 0.3, $stream = false) {
        $url = $this->baseUrl . '/chat/completions';
        
        $data = [
            'messages' => $messages,
            'model' => $this->model,
            'stream' => $stream,
            'temperature' => $temperature,
            'max_tokens' => $this->maxTokens
        ];
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Curl error: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP error: " . $httpCode);
        }
        
        $decodedResponse = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON decode error: " . json_last_error_msg());
        }
        
        return $decodedResponse;
    }
    
    public function analyzeMarketData($marketData, $timeframe = '1d') {
        $systemPrompt = "You are an expert financial analyst and trader with deep knowledge of technical analysis, market patterns, and cryptocurrency/commodity trading. Analyze the provided market data and give precise trading insights.";
        
        $userPrompt = "Analyze this market data for {$timeframe} timeframe:\n" . json_encode($marketData, JSON_PRETTY_PRINT) . "\n\nProvide:\n1. Market trend analysis\n2. Key support/resistance levels\n3. Trading signals (buy/sell/hold)\n4. Risk assessment\n5. Price targets\n\nFormat response as JSON.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.1);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Analysis Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function generateTradingSignals($priceData, $indicators) {
        $systemPrompt = "You are a professional trading signal generator. Generate accurate buy/sell/hold signals based on price data and technical indicators.";
        
        $userPrompt = "Based on this data:\nPrice Data: " . json_encode($priceData) . "\nTechnical Indicators: " . json_encode($indicators) . "\n\nGenerate trading signals with:\n1. Signal type (BUY/SELL/HOLD)\n2. Confidence level (0-100)\n3. Entry price\n4. Stop loss\n5. Take profit targets\n6. Risk/reward ratio\n\nReturn as JSON array.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.2);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Signals Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function optimizePortfolio($currentPortfolio, $marketConditions, $riskTolerance = 'medium') {
        $systemPrompt = "You are a portfolio optimization expert. Optimize portfolio allocation based on current holdings, market conditions, and risk tolerance.";
        
        $userPrompt = "Current Portfolio: " . json_encode($currentPortfolio) . "\nMarket Conditions: " . json_encode($marketConditions) . "\nRisk Tolerance: {$riskTolerance}\n\nProvide optimized allocation with:\n1. Recommended asset allocation percentages\n2. Assets to buy/sell\n3. Rebalancing strategy\n4. Risk management recommendations\n5. Expected returns\n\nReturn as JSON.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.3);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Portfolio Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function predictPriceMovement($historicalData, $timeHorizon = '24h') {
        $systemPrompt = "You are a quantitative analyst specializing in price prediction using historical data patterns.";
        
        $userPrompt = "Predict price movement for the next {$timeHorizon} based on this historical data:\n" . json_encode($historicalData) . "\n\nProvide:\n1. Price direction (UP/DOWN/SIDEWAYS)\n2. Confidence percentage\n3. Expected price range\n4. Key factors influencing prediction\n5. Probability of different scenarios\n\nReturn as JSON.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.4);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Prediction Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function analyzeRisk($portfolioData, $marketVolatility) {
        $systemPrompt = "You are a risk management specialist. Analyze portfolio risk and provide risk mitigation strategies.";
        
        $userPrompt = "Portfolio: " . json_encode($portfolioData) . "\nMarket Volatility: " . json_encode($marketVolatility) . "\n\nAnalyze:\n1. Overall portfolio risk score (0-100)\n2. Individual asset risks\n3. Correlation risks\n4. Market risk exposure\n5. Risk mitigation recommendations\n\nReturn as JSON.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.2);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Risk Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function getMarketSentiment($newsData, $socialData = []) {
        $systemPrompt = "You are a sentiment analysis expert. Analyze market sentiment from news and social media data.";
        
        $userPrompt = "News Data: " . json_encode($newsData) . "\nSocial Data: " . json_encode($socialData) . "\n\nProvide sentiment analysis:\n1. Overall sentiment (BULLISH/BEARISH/NEUTRAL)\n2. Sentiment score (-100 to +100)\n3. Key sentiment drivers\n4. Sentiment trend\n5. Impact on different assets\n\nReturn as JSON.";
        
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];
        
        try {
            $response = $this->makeRequest($messages, 0.3);
            return $this->extractContent($response);
        } catch (Exception $e) {
            error_log("Grok AI Sentiment Error: " . $e->getMessage());
            return null;
        }
    }
    
    private function extractContent($response) {
        if (isset($response['choices'][0]['message']['content'])) {
            $content = $response['choices'][0]['message']['content'];
            
            // Try to extract JSON from the response
            if (preg_match('/\{.*\}/s', $content, $matches)) {
                $jsonData = json_decode($matches[0], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $jsonData;
                }
            }
            
            return ['raw_response' => $content];
        }
        
        return null;
    }
    
    public function testConnection() {
        $messages = [
            ['role' => 'system', 'content' => 'You are a test assistant.'],
            ['role' => 'user', 'content' => 'Testing. Just say hi and hello world and nothing else.']
        ];
        
        try {
            $response = $this->makeRequest($messages, 0);
            return $this->extractContent($response);
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
?>