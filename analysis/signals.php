<?php
/**
 * Trading Signals Generator
 * مولد سیگنال‌های معاملاتی
 */

require_once 'technical.php';
require_once 'patterns.php';
require_once '../api/grok_ai.php';

class SignalGenerator {
    private $technicalAnalysis;
    private $patternRecognition;
    private $grokAI;
    
    public function __construct() {
        $this->technicalAnalysis = new TechnicalAnalysis();
        $this->patternRecognition = new PatternRecognition();
        $this->grokAI = new GrokAI();
    }
    
    public function generateSignals($assetData, $timeframe = '1d') {
        $signals = [
            'timestamp' => date('Y-m-d H:i:s'),
            'asset' => $assetData['symbol'] ?? 'Unknown',
            'timeframe' => $timeframe,
            'current_price' => end($assetData['closes']),
        ];
        
        // Technical Analysis Signals
        $signals['technical'] = $this->generateTechnicalSignals($assetData);
        
        // Pattern Recognition Signals
        $signals['patterns'] = $this->generatePatternSignals($assetData);
        
        // AI Analysis Signals
        $signals['ai_analysis'] = $this->generateAISignals($assetData, $timeframe);
        
        // Combined Signal
        $signals['combined'] = $this->combineSignals($signals);
        
        // Risk Assessment
        $signals['risk'] = $this->assessRisk($assetData, $signals['combined']);
        
        // Trading Recommendations
        $signals['recommendations'] = $this->generateRecommendations($signals);
        
        return $signals;
    }
    
    private function generateTechnicalSignals($assetData) {
        $highs = $assetData['highs'];
        $lows = $assetData['lows'];
        $closes = $assetData['closes'];
        $volumes = $assetData['volumes'] ?? [];
        
        $analysis = $this->technicalAnalysis->generateComprehensiveAnalysis($highs, $lows, $closes, $volumes);
        
        $signals = [];
        
        // RSI Signals
        if (isset($analysis['indicators']['rsi'])) {
            $rsi = $analysis['indicators']['rsi'];
            $signals['rsi'] = [
                'value' => $rsi['current'],
                'signal' => $rsi['signal'],
                'strength' => $this->calculateRSIStrength($rsi['current']),
                'recommendation' => $this->getRSIRecommendation($rsi['current'])
            ];
        }
        
        // MACD Signals
        if (isset($analysis['indicators']['macd'])) {
            $macd = $analysis['indicators']['macd'];
            $signals['macd'] = [
                'macd' => $macd['macd'],
                'signal_line' => $macd['signal'],
                'histogram' => $macd['histogram'],
                'signal' => $macd['trading_signal'],
                'strength' => $this->calculateMACDStrength($macd),
                'recommendation' => $this->getMACDRecommendation($macd['trading_signal'])
            ];
        }
        
        // Bollinger Bands Signals
        if (isset($analysis['indicators']['bollinger'])) {
            $bb = $analysis['indicators']['bollinger'];
            $currentPrice = end($closes);
            $signals['bollinger'] = [
                'upper' => $bb['upper'],
                'middle' => $bb['middle'],
                'lower' => $bb['lower'],
                'position' => $this->getBollingerPosition($currentPrice, $bb),
                'signal' => $bb['signal'],
                'recommendation' => $this->getBollingerRecommendation($bb['signal'])
            ];
        }
        
        // Moving Average Signals
        $sma20 = $this->technicalAnalysis->SMA($closes, 20);
        $sma50 = $this->technicalAnalysis->SMA($closes, 50);
        $ema12 = $this->technicalAnalysis->EMA($closes, 12);
        
        if ($sma20 && $sma50 && $ema12) {
            $signals['moving_averages'] = [
                'sma20' => end($sma20),
                'sma50' => end($sma50),
                'ema12' => end($ema12),
                'price_vs_sma20' => $this->comparePriceToMA(end($closes), end($sma20)),
                'sma20_vs_sma50' => $this->compareMovingAverages(end($sma20), end($sma50)),
                'signal' => $this->getMovingAverageSignal($closes, $sma20, $sma50),
                'recommendation' => $this->getMARecommendation($closes, $sma20, $sma50)
            ];
        }
        
        // Volume Analysis
        if (!empty($volumes)) {
            $signals['volume'] = $this->analyzeVolume($volumes, $closes);
        }
        
        // Overall Technical Signal
        $signals['overall'] = $analysis['overall_signal'];
        $signals['confidence'] = $this->calculateTechnicalConfidence($signals);
        
        return $signals;
    }
    
    private function generatePatternSignals($assetData) {
        $opens = $assetData['opens'];
        $highs = $assetData['highs'];
        $lows = $assetData['lows'];
        $closes = $assetData['closes'];
        
        $patternAnalysis = $this->patternRecognition->generateComprehensivePatternAnalysis($opens, $highs, $lows, $closes);
        
        $signals = [
            'candlestick_patterns' => $patternAnalysis['candlestick_patterns'],
            'chart_patterns' => $patternAnalysis['chart_patterns'],
            'pattern_signals' => $patternAnalysis['pattern_signals'],
            'key_patterns' => $patternAnalysis['key_patterns'],
            'overall_signal' => $patternAnalysis['pattern_signals']['overall_signal'],
            'signal_strength' => $patternAnalysis['pattern_signals']['signal_strength']
        ];
        
        // Recent high-confidence patterns
        $signals['recent_strong_patterns'] = array_filter($patternAnalysis['key_patterns'], function($pattern) {
            return ($pattern['confidence'] ?? 0) >= 80;
        });
        
        return $signals;
    }
    
    private function generateAISignals($assetData, $timeframe) {
        try {
            // Prepare data for AI analysis
            $marketData = [
                'symbol' => $assetData['symbol'] ?? 'Unknown',
                'current_price' => end($assetData['closes']),
                'price_data' => array_slice($assetData['closes'], -50), // Last 50 periods
                'volume_data' => array_slice($assetData['volumes'] ?? [], -50),
                'high_low_range' => [
                    'high_24h' => max(array_slice($assetData['highs'], -24)),
                    'low_24h' => min(array_slice($assetData['lows'], -24))
                ],
                'timeframe' => $timeframe
            ];
            
            // Get AI analysis
            $aiAnalysis = $this->grokAI->analyzeMarketData($marketData, $timeframe);
            
            if ($aiAnalysis) {
                return [
                    'ai_signal' => $aiAnalysis['trading_signal'] ?? 'HOLD',
                    'confidence' => $aiAnalysis['confidence'] ?? 50,
                    'price_targets' => $aiAnalysis['price_targets'] ?? [],
                    'risk_assessment' => $aiAnalysis['risk_assessment'] ?? 'MEDIUM',
                    'market_sentiment' => $aiAnalysis['market_sentiment'] ?? 'NEUTRAL',
                    'key_factors' => $aiAnalysis['key_factors'] ?? [],
                    'recommendations' => $aiAnalysis['recommendations'] ?? []
                ];
            }
        } catch (Exception $e) {
            error_log("AI Signal Generation Error: " . $e->getMessage());
        }
        
        return [
            'ai_signal' => 'UNAVAILABLE',
            'confidence' => 0,
            'error' => 'AI analysis temporarily unavailable'
        ];
    }
    
    private function combineSignals($signals) {
        $technicalSignal = $signals['technical']['overall'] ?? 'HOLD';
        $patternSignal = $signals['patterns']['overall_signal'] ?? 'neutral';
        $aiSignal = $signals['ai_analysis']['ai_signal'] ?? 'HOLD';
        
        // Convert pattern signal format
        $patternSignal = strtoupper($patternSignal);
        if ($patternSignal === 'BULLISH') $patternSignal = 'BUY';
        elseif ($patternSignal === 'BEARISH') $patternSignal = 'SELL';
        else $patternSignal = 'HOLD';
        
        // Calculate weighted score
        $scoreWeights = [
            'technical' => 0.4,
            'patterns' => 0.3,
            'ai' => 0.3
        ];
        
        $signalScores = [];
        foreach ([$technicalSignal, $patternSignal, $aiSignal] as $signal) {
            switch ($signal) {
                case 'BUY':
                    $signalScores[] = 1;
                    break;
                case 'SELL':
                    $signalScores[] = -1;
                    break;
                default:
                    $signalScores[] = 0;
                    break;
            }
        }
        
        $weightedScore = 
            $signalScores[0] * $scoreWeights['technical'] +
            $signalScores[1] * $scoreWeights['patterns'] +
            $signalScores[2] * $scoreWeights['ai'];
        
        // Determine combined signal
        $combinedSignal = 'HOLD';
        if ($weightedScore > 0.3) $combinedSignal = 'BUY';
        elseif ($weightedScore < -0.3) $combinedSignal = 'SELL';
        
        // Calculate confidence
        $technicalConf = $signals['technical']['confidence'] ?? 50;
        $patternConf = $signals['patterns']['signal_strength'] ?? 50;
        $aiConf = $signals['ai_analysis']['confidence'] ?? 50;
        
        $combinedConfidence = 
            $technicalConf * $scoreWeights['technical'] +
            $patternConf * $scoreWeights['patterns'] +
            $aiConf * $scoreWeights['ai'];
        
        return [
            'signal' => $combinedSignal,
            'confidence' => round($combinedConfidence, 1),
            'weighted_score' => round($weightedScore, 3),
            'component_signals' => [
                'technical' => $technicalSignal,
                'patterns' => $patternSignal,
                'ai' => $aiSignal
            ],
            'agreement_level' => $this->calculateAgreementLevel([$technicalSignal, $patternSignal, $aiSignal])
        ];
    }
    
    private function assessRisk($assetData, $combinedSignal) {
        $closes = $assetData['closes'];
        $highs = $assetData['highs'];
        $lows = $assetData['lows'];
        
        // Calculate volatility
        $returns = [];
        for ($i = 1; $i < count($closes); $i++) {
            $returns[] = ($closes[$i] - $closes[$i-1]) / $closes[$i-1];
        }
        $volatility = $this->calculateStandardDeviation($returns) * 100;
        
        // Calculate ATR for risk assessment
        $atr = $this->technicalAnalysis->ATR($highs, $lows, $closes);
        $atrPercent = ($atr['current'] / end($closes)) * 100;
        
        // Risk level determination
        $riskLevel = 'MEDIUM';
        if ($volatility > 5 || $atrPercent > 3) $riskLevel = 'HIGH';
        elseif ($volatility < 2 && $atrPercent < 1.5) $riskLevel = 'LOW';
        
        // Calculate suggested position size
        $maxRiskPercent = 2; // 2% max risk per trade
        $stopLossPercent = max($atrPercent * 2, 1); // Minimum 1% stop loss
        $positionSize = $maxRiskPercent / $stopLossPercent;
        
        return [
            'level' => $riskLevel,
            'volatility_percent' => round($volatility, 2),
            'atr_percent' => round($atrPercent, 2),
            'suggested_position_size' => round(min($positionSize, 0.1), 3), // Max 10% of portfolio
            'stop_loss_percent' => round($stopLossPercent, 2),
            'risk_reward_ratio' => $this->calculateRiskRewardRatio($combinedSignal, $stopLossPercent)
        ];
    }
    
    private function generateRecommendations($signals) {
        $combinedSignal = $signals['combined']['signal'];
        $confidence = $signals['combined']['confidence'];
        $risk = $signals['risk'];
        $currentPrice = $signals['current_price'];
        
        $recommendations = [
            'action' => $combinedSignal,
            'confidence_level' => $this->getConfidenceLevel($confidence),
            'entry_price' => $currentPrice,
            'position_size' => $risk['suggested_position_size'] * 100 . '%',
            'timeframe' => $signals['timeframe']
        ];
        
        // Price targets and stop loss
        if ($combinedSignal === 'BUY') {
            $stopLoss = $currentPrice * (1 - $risk['stop_loss_percent'] / 100);
            $takeProfit1 = $currentPrice * (1 + ($risk['stop_loss_percent'] * 1.5) / 100);
            $takeProfit2 = $currentPrice * (1 + ($risk['stop_loss_percent'] * 3) / 100);
            
            $recommendations['stop_loss'] = round($stopLoss, 2);
            $recommendations['take_profit'] = [
                'tp1' => round($takeProfit1, 2),
                'tp2' => round($takeProfit2, 2)
            ];
        } elseif ($combinedSignal === 'SELL') {
            $stopLoss = $currentPrice * (1 + $risk['stop_loss_percent'] / 100);
            $takeProfit1 = $currentPrice * (1 - ($risk['stop_loss_percent'] * 1.5) / 100);
            $takeProfit2 = $currentPrice * (1 - ($risk['stop_loss_percent'] * 3) / 100);
            
            $recommendations['stop_loss'] = round($stopLoss, 2);
            $recommendations['take_profit'] = [
                'tp1' => round($takeProfit1, 2),
                'tp2' => round($takeProfit2, 2)
            ];
        }
        
        // Additional recommendations
        $recommendations['notes'] = $this->generateTradingNotes($signals);
        
        return $recommendations;
    }
    
    // Helper methods
    private function calculateRSIStrength($rsi) {
        if ($rsi > 70 || $rsi < 30) return 'STRONG';
        if ($rsi > 60 || $rsi < 40) return 'MODERATE';
        return 'WEAK';
    }
    
    private function calculateMACDStrength($macd) {
        $histogram = abs($macd['histogram']);
        if ($histogram > 0.05) return 'STRONG';
        if ($histogram > 0.02) return 'MODERATE';
        return 'WEAK';
    }
    
    private function calculateTechnicalConfidence($signals) {
        $scores = [];
        if (isset($signals['rsi']['strength'])) {
            $scores[] = $signals['rsi']['strength'] === 'STRONG' ? 80 : ($signals['rsi']['strength'] === 'MODERATE' ? 60 : 40);
        }
        if (isset($signals['macd']['strength'])) {
            $scores[] = $signals['macd']['strength'] === 'STRONG' ? 80 : ($signals['macd']['strength'] === 'MODERATE' ? 60 : 40);
        }
        
        return empty($scores) ? 50 : array_sum($scores) / count($scores);
    }
    
    private function calculateAgreementLevel($signals) {
        $buyCount = count(array_filter($signals, function($s) { return $s === 'BUY'; }));
        $sellCount = count(array_filter($signals, function($s) { return $s === 'SELL'; }));
        
        if ($buyCount === count($signals) || $sellCount === count($signals)) return 'HIGH';
        if ($buyCount >= 2 || $sellCount >= 2) return 'MEDIUM';
        return 'LOW';
    }
    
    private function calculateStandardDeviation($data) {
        $mean = array_sum($data) / count($data);
        $variance = array_sum(array_map(function($x) use ($mean) { return pow($x - $mean, 2); }, $data)) / count($data);
        return sqrt($variance);
    }
    
    private function getConfidenceLevel($confidence) {
        if ($confidence >= 80) return 'VERY HIGH';
        if ($confidence >= 65) return 'HIGH';
        if ($confidence >= 50) return 'MEDIUM';
        if ($confidence >= 35) return 'LOW';
        return 'VERY LOW';
    }
    
    private function generateTradingNotes($signals) {
        $notes = [];
        
        if ($signals['risk']['level'] === 'HIGH') {
            $notes[] = "⚠️ High volatility detected - consider reducing position size";
        }
        
        if ($signals['combined']['agreement_level'] === 'LOW') {
            $notes[] = "⚡ Mixed signals - wait for clearer confirmation";
        }
        
        if ($signals['combined']['confidence'] < 50) {
            $notes[] = "🔍 Low confidence signal - consider additional analysis";
        }
        
        // Add pattern-specific notes
        if (!empty($signals['patterns']['recent_strong_patterns'])) {
            $pattern = $signals['patterns']['recent_strong_patterns'][0];
            $notes[] = "📊 Strong {$pattern['name']} pattern detected";
        }
        
        return $notes;
    }
    
    // Additional helper methods would be implemented here...
    private function getRSIRecommendation($rsi) {
        if ($rsi > 70) return 'Consider selling - overbought';
        if ($rsi < 30) return 'Consider buying - oversold';
        return 'Monitor for breakout';
    }
    
    private function getMACDRecommendation($signal) {
        switch ($signal) {
            case 'BUY': return 'Bullish momentum confirmed';
            case 'SELL': return 'Bearish momentum confirmed';
            default: return 'Wait for clearer signal';
        }
    }
    
    private function getBollingerRecommendation($signal) {
        switch ($signal) {
            case 'OVERBOUGHT': return 'Price near upper band - potential reversal';
            case 'OVERSOLD': return 'Price near lower band - potential bounce';
            default: return 'Price in normal range';
        }
    }
    
    private function getBollingerPosition($price, $bb) {
        if ($price > $bb['upper']) return 'ABOVE_UPPER';
        if ($price < $bb['lower']) return 'BELOW_LOWER';
        if ($price > $bb['middle']) return 'ABOVE_MIDDLE';
        return 'BELOW_MIDDLE';
    }
    
    private function comparePriceToMA($price, $ma) {
        $diff = (($price - $ma) / $ma) * 100;
        return round($diff, 2);
    }
    
    private function compareMovingAverages($ma1, $ma2) {
        return $ma1 > $ma2 ? 'BULLISH' : 'BEARISH';
    }
    
    private function getMovingAverageSignal($closes, $sma20, $sma50) {
        $currentPrice = end($closes);
        $currentSMA20 = end($sma20);
        $currentSMA50 = end($sma50);
        
        if ($currentPrice > $currentSMA20 && $currentSMA20 > $currentSMA50) {
            return 'STRONG_BUY';
        } elseif ($currentPrice > $currentSMA20) {
            return 'BUY';
        } elseif ($currentPrice < $currentSMA20 && $currentSMA20 < $currentSMA50) {
            return 'STRONG_SELL';
        } elseif ($currentPrice < $currentSMA20) {
            return 'SELL';
        }
        
        return 'HOLD';
    }
    
    private function getMARecommendation($closes, $sma20, $sma50) {
        $signal = $this->getMovingAverageSignal($closes, $sma20, $sma50);
        
        switch ($signal) {
            case 'STRONG_BUY':
                return 'Strong uptrend - price above both MAs';
            case 'BUY':
                return 'Bullish - price above short-term MA';
            case 'STRONG_SELL':
                return 'Strong downtrend - price below both MAs';
            case 'SELL':
                return 'Bearish - price below short-term MA';
            default:
                return 'Sideways movement - no clear trend';
        }
    }
    
    private function analyzeVolume($volumes, $closes) {
        if (count($volumes) < 20) {
            return ['status' => 'insufficient_data'];
        }
        
        $recentVolumes = array_slice($volumes, -20);
        $averageVolume = array_sum($recentVolumes) / count($recentVolumes);
        $currentVolume = end($volumes);
        
        $volumeRatio = $currentVolume / $averageVolume;
        
        // Price-Volume Analysis
        $priceChange = end($closes) - $closes[count($closes) - 2];
        $volumeSignal = 'NEUTRAL';
        
        if ($volumeRatio > 1.5) {
            if ($priceChange > 0) {
                $volumeSignal = 'BULLISH_BREAKOUT';
            } else {
                $volumeSignal = 'BEARISH_BREAKDOWN';
            }
        } elseif ($volumeRatio < 0.5) {
            $volumeSignal = 'LOW_CONVICTION';
        }
        
        return [
            'current_volume' => $currentVolume,
            'average_volume' => round($averageVolume, 2),
            'volume_ratio' => round($volumeRatio, 2),
            'volume_signal' => $volumeSignal,
            'interpretation' => $this->getVolumeInterpretation($volumeSignal)
        ];
    }
    
    private function getVolumeInterpretation($volumeSignal) {
        switch ($volumeSignal) {
            case 'BULLISH_BREAKOUT':
                return 'High volume confirms bullish move';
            case 'BEARISH_BREAKDOWN':
                return 'High volume confirms bearish move';
            case 'LOW_CONVICTION':
                return 'Low volume suggests weak move';
            default:
                return 'Normal volume activity';
        }
    }
    
    private function calculateRiskRewardRatio($combinedSignal, $stopLossPercent) {
        if ($combinedSignal['signal'] === 'HOLD') {
            return 1;
        }
        
        // Default risk-reward calculation
        $targetPercent = $stopLossPercent * 2; // 2:1 risk-reward
        return round($targetPercent / $stopLossPercent, 1);
    }
    
    public function getSignalSummary($signals) {
        return [
            'action' => $signals['combined']['signal'],
            'confidence' => $signals['combined']['confidence'],
            'risk_level' => $signals['risk']['level'],
            'key_factors' => $this->extractKeyFactors($signals),
            'summary' => $this->generateSignalSummary($signals)
        ];
    }
    
    private function extractKeyFactors($signals) {
        $factors = [];
        
        // Technical factors
        if (isset($signals['technical']['rsi']['signal'])) {
            $factors[] = "RSI: " . $signals['technical']['rsi']['signal'];
        }
        
        if (isset($signals['technical']['macd']['signal'])) {
            $factors[] = "MACD: " . $signals['technical']['macd']['signal'];
        }
        
        // Pattern factors
        if (!empty($signals['patterns']['key_patterns'])) {
            $pattern = $signals['patterns']['key_patterns'][0];
            $factors[] = "Pattern: " . $pattern['name'];
        }
        
        // AI factors
        if (isset($signals['ai_analysis']['market_sentiment'])) {
            $factors[] = "AI Sentiment: " . $signals['ai_analysis']['market_sentiment'];
        }
        
        return array_slice($factors, 0, 4); // Top 4 factors
    }
    
    private function generateSignalSummary($signals) {
        $signal = $signals['combined']['signal'];
        $confidence = $signals['combined']['confidence'];
        $agreement = $signals['combined']['agreement_level'];
        
        $summary = "Signal: {$signal} with {$confidence}% confidence. ";
        $summary .= "Agreement level among indicators: {$agreement}. ";
        
        if ($signals['risk']['level'] === 'HIGH') {
            $summary .= "⚠️ High risk environment detected.";
        }
        
        return $summary;
    }
    
    public function generateMultiTimeframeSignals($assetData, $timeframes = ['1h', '4h', '1d']) {
        $multiSignals = [
            'asset' => $assetData['symbol'] ?? 'Unknown',
            'timestamp' => date('Y-m-d H:i:s'),
            'timeframes' => []
        ];
        
        foreach ($timeframes as $timeframe) {
            $signals = $this->generateSignals($assetData, $timeframe);
            $multiSignals['timeframes'][$timeframe] = [
                'signal' => $signals['combined']['signal'],
                'confidence' => $signals['combined']['confidence'],
                'risk_level' => $signals['risk']['level']
            ];
        }
        
        // Overall multi-timeframe analysis
        $multiSignals['consensus'] = $this->analyzeTimeframeConsensus($multiSignals['timeframes']);
        
        return $multiSignals;
    }
    
    private function analyzeTimeframeConsensus($timeframeSignals) {
        $buyCount = 0;
        $sellCount = 0;
        $holdCount = 0;
        $totalConfidence = 0;
        $count = 0;
        
        foreach ($timeframeSignals as $tf => $signal) {
            switch ($signal['signal']) {
                case 'BUY':
                    $buyCount++;
                    break;
                case 'SELL':
                    $sellCount++;
                    break;
                default:
                    $holdCount++;
                    break;
            }
            $totalConfidence += $signal['confidence'];
            $count++;
        }
        
        $avgConfidence = $count > 0 ? $totalConfidence / $count : 0;
        
        // Determine consensus
        $consensus = 'MIXED';
        if ($buyCount > $sellCount && $buyCount > $holdCount) {
            $consensus = 'BUY';
        } elseif ($sellCount > $buyCount && $sellCount > $holdCount) {
            $consensus = 'SELL';
        } elseif ($holdCount > $buyCount && $holdCount > $sellCount) {
            $consensus = 'HOLD';
        }
        
        return [
            'signal' => $consensus,
            'confidence' => round($avgConfidence, 1),
            'distribution' => [
                'buy' => $buyCount,
                'sell' => $sellCount,
                'hold' => $holdCount
            ],
            'strength' => $this->getConsensusStrength($buyCount, $sellCount, $holdCount, $count)
        ];
    }
    
    private function getConsensusStrength($buy, $sell, $hold, $total) {
        $maxCount = max($buy, $sell, $hold);
        $strength = ($maxCount / $total) * 100;
        
        if ($strength >= 80) return 'VERY_STRONG';
        if ($strength >= 60) return 'STRONG';
        if ($strength >= 40) return 'MODERATE';
        return 'WEAK';
    }
    
    public function backtestSignals($historicalData, $signalPeriod = 14) {
        $results = [
            'total_signals' => 0,
            'profitable_signals' => 0,
            'win_rate' => 0,
            'average_return' => 0,
            'max_drawdown' => 0,
            'signals' => []
        ];
        
        $dataLength = count($historicalData['closes']);
        if ($dataLength < $signalPeriod * 3) {
            return $results;
        }
        
        $totalReturn = 0;
        $returns = [];
        $peak = 0;
        $maxDrawdown = 0;
        
        for ($i = $signalPeriod * 2; $i < $dataLength - $signalPeriod; $i++) {
            // Get historical data slice
            $slice = [
                'opens' => array_slice($historicalData['opens'], 0, $i),
                'highs' => array_slice($historicalData['highs'], 0, $i),
                'lows' => array_slice($historicalData['lows'], 0, $i),
                'closes' => array_slice($historicalData['closes'], 0, $i),
                'volumes' => array_slice($historicalData['volumes'] ?? [], 0, $i)
            ];
            
            // Generate signal at this point
            $signals = $this->generateSignals($slice);
            $signal = $signals['combined']['signal'];
            
            if ($signal !== 'HOLD') {
                $entryPrice = $historicalData['closes'][$i];
                $exitIndex = min($i + $signalPeriod, $dataLength - 1);
                $exitPrice = $historicalData['closes'][$exitIndex];
                
                $return = 0;
                if ($signal === 'BUY') {
                    $return = ($exitPrice - $entryPrice) / $entryPrice;
                } elseif ($signal === 'SELL') {
                    $return = ($entryPrice - $exitPrice) / $entryPrice;
                }
                
                $returns[] = $return;
                $totalReturn += $return;
                $results['total_signals']++;
                
                if ($return > 0) {
                    $results['profitable_signals']++;
                }
                
                // Track drawdown
                $cumulativeReturn = 1 + array_sum($returns);
                if ($cumulativeReturn > $peak) {
                    $peak = $cumulativeReturn;
                }
                $drawdown = ($peak - $cumulativeReturn) / $peak;
                if ($drawdown > $maxDrawdown) {
                    $maxDrawdown = $drawdown;
                }
                
                $results['signals'][] = [
                    'date' => $i,
                    'signal' => $signal,
                    'entry_price' => $entryPrice,
                    'exit_price' => $exitPrice,
                    'return' => round($return * 100, 2),
                    'confidence' => $signals['combined']['confidence']
                ];
            }
        }
        
        if ($results['total_signals'] > 0) {
            $results['win_rate'] = round(($results['profitable_signals'] / $results['total_signals']) * 100, 1);
            $results['average_return'] = round(($totalReturn / $results['total_signals']) * 100, 2);
        }
        
        $results['max_drawdown'] = round($maxDrawdown * 100, 2);
        
        return $results;
    }
}
?>