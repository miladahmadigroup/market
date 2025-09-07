<?php
/**
 * Technical Analysis Indicators
 * اندیکاتورهای تحلیل فنی
 */

class TechnicalAnalysis {
    
    public function RSI($prices, $period = 14) {
        if (count($prices) < $period + 1) {
            return null;
        }
        
        $gains = [];
        $losses = [];
        
        for ($i = 1; $i < count($prices); $i++) {
            $change = $prices[$i] - $prices[$i - 1];
            $gains[] = $change > 0 ? $change : 0;
            $losses[] = $change < 0 ? abs($change) : 0;
        }
        
        $avgGain = array_sum(array_slice($gains, 0, $period)) / $period;
        $avgLoss = array_sum(array_slice($losses, 0, $period)) / $period;
        
        $rsiValues = [];
        
        for ($i = $period; $i < count($gains); $i++) {
            if ($avgLoss == 0) {
                $rsi = 100;
            } else {
                $rs = $avgGain / $avgLoss;
                $rsi = 100 - (100 / (1 + $rs));
            }
            
            $rsiValues[] = round($rsi, 2);
            
            // Update averages for next calculation
            $avgGain = (($avgGain * ($period - 1)) + $gains[$i]) / $period;
            $avgLoss = (($avgLoss * ($period - 1)) + $losses[$i]) / $period;
        }
        
        return [
            'current' => end($rsiValues),
            'values' => $rsiValues,
            'signal' => $this->getRSISignal(end($rsiValues))
        ];
    }
    
    public function MACD($prices, $fastPeriod = 12, $slowPeriod = 26, $signalPeriod = 9) {
        $fastEMA = $this->EMA($prices, $fastPeriod);
        $slowEMA = $this->EMA($prices, $slowPeriod);
        
        if (!$fastEMA || !$slowEMA) {
            return null;
        }
        
        $macdLine = [];
        $minLength = min(count($fastEMA), count($slowEMA));
        
        for ($i = 0; $i < $minLength; $i++) {
            $macdLine[] = $fastEMA[$i] - $slowEMA[$i];
        }
        
        $signalLine = $this->EMA($macdLine, $signalPeriod);
        $histogram = [];
        
        if ($signalLine) {
            $minHistLength = min(count($macdLine), count($signalLine));
            for ($i = 0; $i < $minHistLength; $i++) {
                $histogram[] = $macdLine[$i] - $signalLine[$i];
            }
        }
        
        return [
            'macd' => end($macdLine),
            'signal' => $signalLine ? end($signalLine) : 0,
            'histogram' => $histogram ? end($histogram) : 0,
            'macd_line' => $macdLine,
            'signal_line' => $signalLine,
            'histogram_values' => $histogram,
            'trading_signal' => $this->getMACDSignal($macdLine, $signalLine, $histogram)
        ];
    }
    
    public function EMA($prices, $period) {
        if (count($prices) < $period) {
            return null;
        }
        
        $multiplier = 2 / ($period + 1);
        $ema = [array_sum(array_slice($prices, 0, $period)) / $period];
        
        for ($i = $period; $i < count($prices); $i++) {
            $ema[] = (($prices[$i] - $ema[count($ema) - 1]) * $multiplier) + $ema[count($ema) - 1];
        }
        
        return $ema;
    }
    
    public function SMA($prices, $period) {
        if (count($prices) < $period) {
            return null;
        }
        
        $sma = [];
        for ($i = $period - 1; $i < count($prices); $i++) {
            $sum = 0;
            for ($j = $i - $period + 1; $j <= $i; $j++) {
                $sum += $prices[$j];
            }
            $sma[] = $sum / $period;
        }
        
        return $sma;
    }
    
    public function BollingerBands($prices, $period = 20, $stdDev = 2) {
        $sma = $this->SMA($prices, $period);
        if (!$sma) {
            return null;
        }
        
        $upperBand = [];
        $lowerBand = [];
        
        for ($i = $period - 1; $i < count($prices); $i++) {
            $slice = array_slice($prices, $i - $period + 1, $period);
            $mean = array_sum($slice) / $period;
            
            $variance = 0;
            foreach ($slice as $value) {
                $variance += pow($value - $mean, 2);
            }
            $standardDeviation = sqrt($variance / $period);
            
            $smaIndex = $i - $period + 1;
            $upperBand[] = $sma[$smaIndex] + ($stdDev * $standardDeviation);
            $lowerBand[] = $sma[$smaIndex] - ($stdDev * $standardDeviation);
        }
        
        return [
            'upper' => end($upperBand),
            'middle' => end($sma),
            'lower' => end($lowerBand),
            'upper_band' => $upperBand,
            'middle_band' => $sma,
            'lower_band' => $lowerBand,
            'signal' => $this->getBollingerSignal($prices, $upperBand, $lowerBand, $sma)
        ];
    }
    
    public function StochasticOscillator($highs, $lows, $closes, $kPeriod = 14, $dPeriod = 3) {
        if (count($highs) < $kPeriod || count($lows) < $kPeriod || count($closes) < $kPeriod) {
            return null;
        }
        
        $kValues = [];
        
        for ($i = $kPeriod - 1; $i < count($closes); $i++) {
            $highestHigh = max(array_slice($highs, $i - $kPeriod + 1, $kPeriod));
            $lowestLow = min(array_slice($lows, $i - $kPeriod + 1, $kPeriod));
            
            if ($highestHigh == $lowestLow) {
                $kValues[] = 50;
            } else {
                $kValues[] = (($closes[$i] - $lowestLow) / ($highestHigh - $lowestLow)) * 100;
            }
        }
        
        $dValues = $this->SMA($kValues, $dPeriod);
        
        return [
            'k' => end($kValues),
            'd' => $dValues ? end($dValues) : 0,
            'k_values' => $kValues,
            'd_values' => $dValues,
            'signal' => $this->getStochasticSignal($kValues, $dValues)
        ];
    }
    
    public function Williams($highs, $lows, $closes, $period = 14) {
        if (count($highs) < $period || count($lows) < $period || count($closes) < $period) {
            return null;
        }
        
        $williamValues = [];
        
        for ($i = $period - 1; $i < count($closes); $i++) {
            $highestHigh = max(array_slice($highs, $i - $period + 1, $period));
            $lowestLow = min(array_slice($lows, $i - $period + 1, $period));
            
            if ($highestHigh == $lowestLow) {
                $williamValues[] = -50;
            } else {
                $williamValues[] = (($highestHigh - $closes[$i]) / ($highestHigh - $lowestLow)) * -100;
            }
        }
        
        return [
            'current' => end($williamValues),
            'values' => $williamValues,
            'signal' => $this->getWilliamsSignal(end($williamValues))
        ];
    }
    
    public function ATR($highs, $lows, $closes, $period = 14) {
        if (count($highs) < $period + 1 || count($lows) < $period + 1 || count($closes) < $period + 1) {
            return null;
        }
        
        $trueRanges = [];
        
        for ($i = 1; $i < count($closes); $i++) {
            $tr1 = $highs[$i] - $lows[$i];
            $tr2 = abs($highs[$i] - $closes[$i - 1]);
            $tr3 = abs($lows[$i] - $closes[$i - 1]);
            
            $trueRanges[] = max($tr1, $tr2, $tr3);
        }
        
        $atr = $this->SMA($trueRanges, $period);
        
        return [
            'current' => end($atr),
            'values' => $atr,
            'volatility_level' => $this->getVolatilityLevel(end($atr), $closes)
        ];
    }
    
    // Signal interpretation methods
    private function getRSISignal($rsi) {
        if ($rsi > 70) return 'OVERBOUGHT';
        if ($rsi < 30) return 'OVERSOLD';
        if ($rsi > 50) return 'BULLISH';
        return 'BEARISH';
    }
    
    private function getMACDSignal($macdLine, $signalLine, $histogram) {
        if (!$macdLine || !$signalLine || !$histogram) return 'NEUTRAL';
        
        $macd = end($macdLine);
        $signal = end($signalLine);
        $hist = end($histogram);
        
        if ($macd > $signal && $hist > 0) return 'BUY';
        if ($macd < $signal && $hist < 0) return 'SELL';
        return 'NEUTRAL';
    }
    
    private function getBollingerSignal($prices, $upperBand, $lowerBand, $sma) {
        if (!$prices || !$upperBand || !$lowerBand || !$sma) return 'NEUTRAL';
        
        $currentPrice = end($prices);
        $upper = end($upperBand);
        $lower = end($lowerBand);
        $middle = end($sma);
        
        if ($currentPrice > $upper) return 'OVERBOUGHT';
        if ($currentPrice < $lower) return 'OVERSOLD';
        if ($currentPrice > $middle) return 'BULLISH';
        return 'BEARISH';
    }
    
    private function getStochasticSignal($kValues, $dValues) {
        if (!$kValues || !$dValues) return 'NEUTRAL';
        
        $k = end($kValues);
        $d = end($dValues);
        
        if ($k > 80 && $d > 80) return 'OVERBOUGHT';
        if ($k < 20 && $d < 20) return 'OVERSOLD';
        if ($k > $d) return 'BULLISH';
        return 'BEARISH';
    }
    
    private function getWilliamsSignal($williams) {
        if ($williams > -20) return 'OVERBOUGHT';
        if ($williams < -80) return 'OVERSOLD';
        if ($williams > -50) return 'BULLISH';
        return 'BEARISH';
    }
    
    private function getVolatilityLevel($atr, $prices) {
        $averagePrice = array_sum(array_slice($prices, -20)) / 20;
        $atrPercentage = ($atr / $averagePrice) * 100;
        
        if ($atrPercentage > 5) return 'HIGH';
        if ($atrPercentage > 2) return 'MEDIUM';
        return 'LOW';
    }
    
    public function generateComprehensiveAnalysis($highs, $lows, $closes, $volumes = []) {
        $analysis = [
            'timestamp' => date('Y-m-d H:i:s'),
            'price_data' => [
                'current' => end($closes),
                'high_24h' => max(array_slice($highs, -24)),
                'low_24h' => min(array_slice($lows, -24)),
                'change_24h' => $this->calculatePercentageChange($closes[count($closes) - 25] ?? $closes[0], end($closes))
            ]
        ];
        
        // Technical Indicators
        $analysis['indicators'] = [
            'rsi' => $this->RSI($closes),
            'macd' => $this->MACD($closes),
            'bollinger' => $this->BollingerBands($closes),
            'stochastic' => $this->StochasticOscillator($highs, $lows, $closes),
            'williams' => $this->Williams($highs, $lows, $closes),
            'atr' => $this->ATR($highs, $lows, $closes)
        ];
        
        // Support and Resistance
        $analysis['levels'] = $this->calculateSupportResistance($highs, $lows, $closes);
        
        // Overall Signal
        $analysis['overall_signal'] = $this->calculateOverallSignal($analysis['indicators']);
        
        return $analysis;
    }
    
    private function calculateSupportResistance($highs, $lows, $closes) {
        $recentHighs = array_slice($highs, -50);
        $recentLows = array_slice($lows, -50);
        
        $resistance = max($recentHighs);
        $support = min($recentLows);
        
        return [
            'resistance' => $resistance,
            'support' => $support,
            'current_price' => end($closes),
            'distance_to_resistance' => (($resistance - end($closes)) / end($closes)) * 100,
            'distance_to_support' => ((end($closes) - $support) / end($closes)) * 100
        ];
    }
    
    private function calculateOverallSignal($indicators) {
        $signals = [];
        
        foreach ($indicators as $indicator => $data) {
            if (isset($data['signal'])) {
                $signals[] = $data['signal'];
            } elseif (isset($data['trading_signal'])) {
                $signals[] = $data['trading_signal'];
            }
        }
        
        $buySignals = count(array_filter($signals, function($s) { return in_array($s, ['BUY', 'BULLISH', 'OVERSOLD']); }));
        $sellSignals = count(array_filter($signals, function($s) { return in_array($s, ['SELL', 'BEARISH', 'OVERBOUGHT']); }));
        
        if ($buySignals > $sellSignals) return 'BUY';
        if ($sellSignals > $buySignals) return 'SELL';
        return 'HOLD';
    }
    
    private function calculatePercentageChange($oldValue, $newValue) {
        if ($oldValue == 0) return 0;
        return round((($newValue - $oldValue) / $oldValue) * 100, 2);
    }
}
?>