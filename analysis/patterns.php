<?php
/**
 * Pattern Recognition
 * تشخیص الگوهای کندل و چارت
 */

class PatternRecognition {
    
    public function identifyCandlestickPatterns($opens, $highs, $lows, $closes) {
        $patterns = [];
        $length = count($closes);
        
        if ($length < 3) {
            return $patterns;
        }
        
        for ($i = 2; $i < $length; $i++) {
            // Single candle patterns
            $patterns = array_merge($patterns, $this->singleCandlePatterns($opens, $highs, $lows, $closes, $i));
            
            // Two candle patterns
            if ($i >= 2) {
                $patterns = array_merge($patterns, $this->twoCandlePatterns($opens, $highs, $lows, $closes, $i));
            }
            
            // Three candle patterns
            if ($i >= 3) {
                $patterns = array_merge($patterns, $this->threeCandlePatterns($opens, $highs, $lows, $closes, $i));
            }
        }
        
        return $this->filterRecentPatterns($patterns, 10);
    }
    
    private function singleCandlePatterns($opens, $highs, $lows, $closes, $i) {
        $patterns = [];
        $open = $opens[$i];
        $high = $highs[$i];
        $low = $lows[$i];
        $close = $closes[$i];
        
        $bodySize = abs($close - $open);
        $upperShadow = $high - max($open, $close);
        $lowerShadow = min($open, $close) - $low;
        $candleRange = $high - $low;
        
        // Doji
        if ($bodySize <= $candleRange * 0.1) {
            $patterns[] = [
                'name' => 'Doji',
                'type' => 'reversal',
                'signal' => 'neutral',
                'index' => $i,
                'confidence' => 70
            ];
        }
        
        // Hammer
        if ($lowerShadow >= $bodySize * 2 && $upperShadow <= $bodySize * 0.1 && $candleRange > 0) {
            $patterns[] = [
                'name' => 'Hammer',
                'type' => 'reversal',
                'signal' => 'bullish',
                'index' => $i,
                'confidence' => 75
            ];
        }
        
        // Shooting Star
        if ($upperShadow >= $bodySize * 2 && $lowerShadow <= $bodySize * 0.1 && $candleRange > 0) {
            $patterns[] = [
                'name' => 'Shooting Star',
                'type' => 'reversal',
                'signal' => 'bearish',
                'index' => $i,
                'confidence' => 75
            ];
        }
        
        // Spinning Top
        if ($upperShadow >= $bodySize && $lowerShadow >= $bodySize && $bodySize > 0) {
            $patterns[] = [
                'name' => 'Spinning Top',
                'type' => 'indecision',
                'signal' => 'neutral',
                'index' => $i,
                'confidence' => 60
            ];
        }
        
        // Marubozu
        if ($upperShadow <= $candleRange * 0.01 && $lowerShadow <= $candleRange * 0.01 && $bodySize > 0) {
            $signal = $close > $open ? 'bullish' : 'bearish';
            $patterns[] = [
                'name' => 'Marubozu',
                'type' => 'continuation',
                'signal' => $signal,
                'index' => $i,
                'confidence' => 80
            ];
        }
        
        return $patterns;
    }
    
    private function twoCandlePatterns($opens, $highs, $lows, $closes, $i) {
        $patterns = [];
        
        // Current and previous candle
        $curr_open = $opens[$i];
        $curr_high = $highs[$i];
        $curr_low = $lows[$i];
        $curr_close = $closes[$i];
        
        $prev_open = $opens[$i-1];
        $prev_high = $highs[$i-1];
        $prev_low = $lows[$i-1];
        $prev_close = $closes[$i-1];
        
        // Bullish Engulfing
        if ($prev_close < $prev_open && // Previous red candle
            $curr_close > $curr_open && // Current green candle
            $curr_open < $prev_close && // Current opens below previous close
            $curr_close > $prev_open) { // Current closes above previous open
            
            $patterns[] = [
                'name' => 'Bullish Engulfing',
                'type' => 'reversal',
                'signal' => 'bullish',
                'index' => $i,
                'confidence' => 85
            ];
        }
        
        // Bearish Engulfing
        if ($prev_close > $prev_open && // Previous green candle
            $curr_close < $curr_open && // Current red candle
            $curr_open > $prev_close && // Current opens above previous close
            $curr_close < $prev_open) { // Current closes below previous open
            
            $patterns[] = [
                'name' => 'Bearish Engulfing',
                'type' => 'reversal',
                'signal' => 'bearish',
                'index' => $i,
                'confidence' => 85
            ];
        }
        
        // Piercing Pattern
        if ($prev_close < $prev_open && // Previous red candle
            $curr_close > $curr_open && // Current green candle
            $curr_open < $prev_low && // Current opens below previous low
            $curr_close > ($prev_open + $prev_close) / 2) { // Current closes above midpoint
            
            $patterns[] = [
                'name' => 'Piercing Pattern',
                'type' => 'reversal',
                'signal' => 'bullish',
                'index' => $i,
                'confidence' => 80
            ];
        }
        
        // Dark Cloud Cover
        if ($prev_close > $prev_open && // Previous green candle
            $curr_close < $curr_open && // Current red candle
            $curr_open > $prev_high && // Current opens above previous high
            $curr_close < ($prev_open + $prev_close) / 2) { // Current closes below midpoint
            
            $patterns[] = [
                'name' => 'Dark Cloud Cover',
                'type' => 'reversal',
                'signal' => 'bearish',
                'index' => $i,
                'confidence' => 80
            ];
        }
        
        return $patterns;
    }
    
    private function threeCandlePatterns($opens, $highs, $lows, $closes, $i) {
        $patterns = [];
        
        // Three candles
        $candle1_open = $opens[$i-2];
        $candle1_close = $closes[$i-2];
        
        $candle2_open = $opens[$i-1];
        $candle2_close = $closes[$i-1];
        
        $candle3_open = $opens[$i];
        $candle3_close = $closes[$i];
        
        // Morning Star
        if ($candle1_close < $candle1_open && // First candle is red
            abs($candle2_close - $candle2_open) <= abs($candle1_close - $candle1_open) * 0.3 && // Second is small
            $candle3_close > $candle3_open && // Third is green
            $candle3_close > ($candle1_open + $candle1_close) / 2) { // Third closes above first midpoint
            
            $patterns[] = [
                'name' => 'Morning Star',
                'type' => 'reversal',
                'signal' => 'bullish',
                'index' => $i,
                'confidence' => 90
            ];
        }
        
        // Evening Star
        if ($candle1_close > $candle1_open && // First candle is green
            abs($candle2_close - $candle2_open) <= abs($candle1_close - $candle1_open) * 0.3 && // Second is small
            $candle3_close < $candle3_open && // Third is red
            $candle3_close < ($candle1_open + $candle1_close) / 2) { // Third closes below first midpoint
            
            $patterns[] = [
                'name' => 'Evening Star',
                'type' => 'reversal',
                'signal' => 'bearish',
                'index' => $i,
                'confidence' => 90
            ];
        }
        
        // Three White Soldiers
        if ($candle1_close > $candle1_open && // All three are green
            $candle2_close > $candle2_open &&
            $candle3_close > $candle3_open &&
            $candle2_close > $candle1_close && // Each closes higher
            $candle3_close > $candle2_close) {
            
            $patterns[] = [
                'name' => 'Three White Soldiers',
                'type' => 'continuation',
                'signal' => 'bullish',
                'index' => $i,
                'confidence' => 85
            ];
        }
        
        // Three Black Crows
        if ($candle1_close < $candle1_open && // All three are red
            $candle2_close < $candle2_open &&
            $candle3_close < $candle3_open &&
            $candle2_close < $candle1_close && // Each closes lower
            $candle3_close < $candle2_close) {
            
            $patterns[] = [
                'name' => 'Three Black Crows',
                'type' => 'continuation',
                'signal' => 'bearish',
                'index' => $i,
                'confidence' => 85
            ];
        }
        
        return $patterns;
    }
    
    public function identifyChartPatterns($highs, $lows, $closes, $lookback = 50) {
        $patterns = [];
        
        if (count($closes) < $lookback) {
            return $patterns;
        }
        
        $recentData = [
            'highs' => array_slice($highs, -$lookback),
            'lows' => array_slice($lows, -$lookback),
            'closes' => array_slice($closes, -$lookback)
        ];
        
        // Head and Shoulders
        $headShoulders = $this->detectHeadAndShoulders($recentData['highs'], $recentData['lows']);
        if ($headShoulders) {
            $patterns[] = $headShoulders;
        }
        
        // Double Top/Bottom
        $doublePattern = $this->detectDoubleTopBottom($recentData['highs'], $recentData['lows']);
        if ($doublePattern) {
            $patterns[] = $doublePattern;
        }
        
        // Triangle Patterns
        $trianglePattern = $this->detectTriangles($recentData['highs'], $recentData['lows']);
        if ($trianglePattern) {
            $patterns[] = $trianglePattern;
        }
        
        // Support and Resistance
        $supportResistance = $this->detectSupportResistance($recentData['highs'], $recentData['lows'], $recentData['closes']);
        if ($supportResistance) {
            $patterns = array_merge($patterns, $supportResistance);
        }
        
        return $patterns;
    }
    
    private function detectHeadAndShoulders($highs, $lows) {
        $peaks = $this->findPeaks($highs, 5);
        $troughs = $this->findTroughs($lows, 5);
        
        if (count($peaks) >= 3 && count($troughs) >= 2) {
            $lastThreePeaks = array_slice($peaks, -3);
            
            // Check if middle peak is highest (head) and others are similar (shoulders)
            if ($lastThreePeaks[1]['value'] > $lastThreePeaks[0]['value'] &&
                $lastThreePeaks[1]['value'] > $lastThreePeaks[2]['value'] &&
                abs($lastThreePeaks[0]['value'] - $lastThreePeaks[2]['value']) <= $lastThreePeaks[1]['value'] * 0.05) {
                
                return [
                    'name' => 'Head and Shoulders',
                    'type' => 'reversal',
                    'signal' => 'bearish',
                    'confidence' => 85,
                    'neckline' => min($troughs[count($troughs)-2]['value'], end($troughs)['value'])
                ];
            }
        }
        
        return null;
    }
    
    private function detectDoubleTopBottom($highs, $lows) {
        $peaks = $this->findPeaks($highs, 5);
        $troughs = $this->findTroughs($lows, 5);
        
        // Double Top
        if (count($peaks) >= 2) {
            $lastTwoPeaks = array_slice($peaks, -2);
            if (abs($lastTwoPeaks[0]['value'] - $lastTwoPeaks[1]['value']) <= $lastTwoPeaks[0]['value'] * 0.03) {
                return [
                    'name' => 'Double Top',
                    'type' => 'reversal',
                    'signal' => 'bearish',
                    'confidence' => 80
                ];
            }
        }
        
        // Double Bottom
        if (count($troughs) >= 2) {
            $lastTwoTroughs = array_slice($troughs, -2);
            if (abs($lastTwoTroughs[0]['value'] - $lastTwoTroughs[1]['value']) <= $lastTwoTroughs[0]['value'] * 0.03) {
                return [
                    'name' => 'Double Bottom',
                    'type' => 'reversal',
                    'signal' => 'bullish',
                    'confidence' => 80
                ];
            }
        }
        
        return null;
    }
    
    private function detectTriangles($highs, $lows) {
        $recentHighs = array_slice($highs, -20);
        $recentLows = array_slice($lows, -20);
        
        $highTrend = $this->calculateTrendLine($recentHighs);
        $lowTrend = $this->calculateTrendLine($recentLows);
        
        // Ascending Triangle
        if (abs($highTrend) <= 0.001 && $lowTrend > 0) {
            return [
                'name' => 'Ascending Triangle',
                'type' => 'continuation',
                'signal' => 'bullish',
                'confidence' => 75
            ];
        }
        
        // Descending Triangle
        if (abs($lowTrend) <= 0.001 && $highTrend < 0) {
            return [
                'name' => 'Descending Triangle',
                'type' => 'continuation',
                'signal' => 'bearish',
                'confidence' => 75
            ];
        }
        
        // Symmetrical Triangle
        if ($highTrend < 0 && $lowTrend > 0) {
            return [
                'name' => 'Symmetrical Triangle',
                'type' => 'continuation',
                'signal' => 'neutral',
                'confidence' => 70
            ];
        }
        
        return null;
    }
    
    private function detectSupportResistance($highs, $lows, $closes) {
        $patterns = [];
        
        // Find support levels
        $supportLevels = $this->findSupportLevels($lows, $closes);
        foreach ($supportLevels as $level) {
            $patterns[] = [
                'name' => 'Support Level',
                'type' => 'support',
                'signal' => 'bullish',
                'level' => $level['price'],
                'strength' => $level['strength'],
                'confidence' => $level['confidence']
            ];
        }
        
        // Find resistance levels
        $resistanceLevels = $this->findResistanceLevels($highs, $closes);
        foreach ($resistanceLevels as $level) {
            $patterns[] = [
                'name' => 'Resistance Level',
                'type' => 'resistance',
                'signal' => 'bearish',
                'level' => $level['price'],
                'strength' => $level['strength'],
                'confidence' => $level['confidence']
            ];
        }
        
        return $patterns;
    }
    
    private function findPeaks($data, $minDistance = 3) {
        $peaks = [];
        $length = count($data);
        
        for ($i = $minDistance; $i < $length - $minDistance; $i++) {
            $isPeak = true;
            
            for ($j = $i - $minDistance; $j <= $i + $minDistance; $j++) {
                if ($j != $i && $data[$j] >= $data[$i]) {
                    $isPeak = false;
                    break;
                }
            }
            
            if ($isPeak) {
                $peaks[] = ['index' => $i, 'value' => $data[$i]];
            }
        }
        
        return $peaks;
    }
    
    private function findTroughs($data, $minDistance = 3) {
        $troughs = [];
        $length = count($data);
        
        for ($i = $minDistance; $i < $length - $minDistance; $i++) {
            $isTrough = true;
            
            for ($j = $i - $minDistance; $j <= $i + $minDistance; $j++) {
                if ($j != $i && $data[$j] <= $data[$i]) {
                    $isTrough = false;
                    break;
                }
            }
            
            if ($isTrough) {
                $troughs[] = ['index' => $i, 'value' => $data[$i]];
            }
        }
        
        return $troughs;
    }
    
    private function calculateTrendLine($data) {
        $n = count($data);
        if ($n < 2) return 0;
        
        $sumX = 0;
        $sumY = 0;
        $sumXY = 0;
        $sumX2 = 0;
        
        for ($i = 0; $i < $n; $i++) {
            $sumX += $i;
            $sumY += $data[$i];
            $sumXY += $i * $data[$i];
            $sumX2 += $i * $i;
        }
        
        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        return $slope;
    }
    
    private function findSupportLevels($lows, $closes) {
        $levels = [];
        $currentPrice = end($closes);
        
        // Find recent lows that acted as support
        $recentLows = array_slice($lows, -30);
        $lowGroups = [];
        
        foreach ($recentLows as $index => $low) {
            $found = false;
            foreach ($lowGroups as &$group) {
                if (abs($low - $group['price']) <= $group['price'] * 0.02) {
                    $group['touches']++;
                    $group['price'] = ($group['price'] * ($group['touches'] - 1) + $low) / $group['touches'];
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                $lowGroups[] = [
                    'price' => $low,
                    'touches' => 1,
                    'last_touch' => $index
                ];
            }
        }
        
        // Filter and score support levels
        foreach ($lowGroups as $group) {
            if ($group['touches'] >= 2 && $group['price'] < $currentPrice) {
                $strength = min($group['touches'] * 10, 100);
                $confidence = min(50 + $group['touches'] * 15, 95);
                
                $levels[] = [
                    'price' => round($group['price'], 2),
                    'strength' => $strength,
                    'confidence' => $confidence,
                    'touches' => $group['touches']
                ];
            }
        }
        
        return $levels;
    }
    
    private function findResistanceLevels($highs, $closes) {
        $levels = [];
        $currentPrice = end($closes);
        
        // Find recent highs that acted as resistance
        $recentHighs = array_slice($highs, -30);
        $highGroups = [];
        
        foreach ($recentHighs as $index => $high) {
            $found = false;
            foreach ($highGroups as &$group) {
                if (abs($high - $group['price']) <= $group['price'] * 0.02) {
                    $group['touches']++;
                    $group['price'] = ($group['price'] * ($group['touches'] - 1) + $high) / $group['touches'];
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                $highGroups[] = [
                    'price' => $high,
                    'touches' => 1,
                    'last_touch' => $index
                ];
            }
        }
        
        // Filter and score resistance levels
        foreach ($highGroups as $group) {
            if ($group['touches'] >= 2 && $group['price'] > $currentPrice) {
                $strength = min($group['touches'] * 10, 100);
                $confidence = min(50 + $group['touches'] * 15, 95);
                
                $levels[] = [
                    'price' => round($group['price'], 2),
                    'strength' => $strength,
                    'confidence' => $confidence,
                    'touches' => $group['touches']
                ];
            }
        }
        
        return $levels;
    }
    
    private function filterRecentPatterns($patterns, $maxPatterns = 10) {
        // Sort by index (most recent first) and confidence
        usort($patterns, function($a, $b) {
            if ($a['index'] == $b['index']) {
                return $b['confidence'] - $a['confidence'];
            }
            return $b['index'] - $a['index'];
        });
        
        return array_slice($patterns, 0, $maxPatterns);
    }
    
    public function analyzePatternSignals($patterns) {
        $bullishCount = 0;
        $bearishCount = 0;
        $neutralCount = 0;
        $totalConfidence = 0;
        $weightedBullish = 0;
        $weightedBearish = 0;
        
        foreach ($patterns as $pattern) {
            $confidence = $pattern['confidence'] ?? 50;
            $totalConfidence += $confidence;
            
            switch ($pattern['signal']) {
                case 'bullish':
                    $bullishCount++;
                    $weightedBullish += $confidence;
                    break;
                case 'bearish':
                    $bearishCount++;
                    $weightedBearish += $confidence;
                    break;
                default:
                    $neutralCount++;
                    break;
            }
        }
        
        $overallSignal = 'neutral';
        $signalStrength = 0;
        
        if ($weightedBullish > $weightedBearish) {
            $overallSignal = 'bullish';
            $signalStrength = min(($weightedBullish / max($totalConfidence, 1)) * 100, 100);
        } elseif ($weightedBearish > $weightedBullish) {
            $overallSignal = 'bearish';
            $signalStrength = min(($weightedBearish / max($totalConfidence, 1)) * 100, 100);
        }
        
        return [
            'overall_signal' => $overallSignal,
            'signal_strength' => round($signalStrength, 1),
            'pattern_count' => [
                'bullish' => $bullishCount,
                'bearish' => $bearishCount,
                'neutral' => $neutralCount,
                'total' => count($patterns)
            ],
            'confidence_weighted' => [
                'bullish' => round($weightedBullish, 1),
                'bearish' => round($weightedBearish, 1),
                'total' => round($totalConfidence, 1)
            ]
        ];
    }
    
    public function generateComprehensivePatternAnalysis($opens, $highs, $lows, $closes) {
        $analysis = [
            'timestamp' => date('Y-m-d H:i:s'),
            'data_points' => count($closes)
        ];
        
        // Candlestick patterns
        $candlePatterns = $this->identifyCandlestickPatterns($opens, $highs, $lows, $closes);
        $analysis['candlestick_patterns'] = $candlePatterns;
        
        // Chart patterns
        $chartPatterns = $this->identifyChartPatterns($highs, $lows, $closes);
        $analysis['chart_patterns'] = $chartPatterns;
        
        // Combined pattern analysis
        $allPatterns = array_merge($candlePatterns, $chartPatterns);
        $analysis['pattern_signals'] = $this->analyzePatternSignals($allPatterns);
        
        // Most significant patterns
        $analysis['key_patterns'] = array_slice(
            array_filter($allPatterns, function($p) { return ($p['confidence'] ?? 0) >= 75; }),
            0,
            5
        );
        
        return $analysis;
    }
}
?>