<?php
/**
 * Asset Allocator
 * تخصیص‌دهنده دارایی‌ها
 */

require_once '../api/grok_ai.php';
require_once 'manager.php';

class AssetAllocator {
    private $portfolioManager;
    private $grokAI;
    private $riskProfiles;
    
    public function __construct($userId = 1) {
        $this->portfolioManager = new PortfolioManager($userId);
        $this->grokAI = new GrokAI();
        $this->initializeRiskProfiles();
    }
    
    private function initializeRiskProfiles() {
        $this->riskProfiles = [
            'conservative' => [
                'max_risk_per_asset' => 10,
                'max_portfolio_risk' => 15,
                'preferred_assets' => ['XAU', 'XAG', 'BTC'],
                'asset_limits' => ['crypto' => 30, 'commodities' => 70]
            ],
            'moderate' => [
                'max_risk_per_asset' => 15,
                'max_portfolio_risk' => 25,
                'preferred_assets' => ['BTC', 'ETH', 'XAU', 'SOL'],
                'asset_limits' => ['crypto' => 60, 'commodities' => 40]
            ],
            'aggressive' => [
                'max_risk_per_asset' => 25,
                'max_portfolio_risk' => 40,
                'preferred_assets' => ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'],
                'asset_limits' => ['crypto' => 80, 'commodities' => 20]
            ]
        ];
    }
    
    public function generateOptimalAllocation($availableCapital, $riskTolerance = 'moderate', $marketData = []) {
        $riskProfile = $this->riskProfiles[$riskTolerance];
        $currentPortfolio = $this->portfolioManager->getPortfolioOverview();
        
        // Get AI recommendations
        $aiRecommendations = $this->getAIAllocationRecommendations($availableCapital, $riskTolerance, $marketData);
        
        // Combine traditional allocation with AI insights
        $allocation = $this->calculateOptimalAllocation($availableCapital, $riskProfile, $aiRecommendations, $marketData);
        
        // Validate allocation against risk constraints
        $validatedAllocation = $this->validateAndAdjustAllocation($allocation, $riskProfile);
        
        return [
            'recommended_allocation' => $validatedAllocation,
            'allocation_rationale' => $this->generateAllocationRationale($validatedAllocation, $aiRecommendations),
            'risk_metrics' => $this->calculateAllocationRisk($validatedAllocation),
            'expected_return' => $this->estimateExpectedReturn($validatedAllocation),
            'rebalancing_needed' => $this->checkRebalancingNeeds($currentPortfolio, $validatedAllocation)
        ];
    }
    
    private function getAIAllocationRecommendations($capital, $riskTolerance, $marketData) {
        try {
            $portfolioData = [
                'available_capital' => $capital,
                'risk_tolerance' => $riskTolerance,
                'current_portfolio' => $this->portfolioManager->getAssetAllocation(),
                'market_conditions' => $marketData
            ];
            
            $marketConditions = [
                'market_sentiment' => $this->analyzeMarketSentiment($marketData),
                'volatility_index' => $this->calculateMarketVolatility($marketData),
                'trend_analysis' => $this->analyzeMarketTrends($marketData)
            ];
            
            return $this->grokAI->optimizePortfolio($portfolioData, $marketConditions, $riskTolerance);
            
        } catch (Exception $e) {
            error_log("AI Allocation Error: " . $e->getMessage());
            return $this->getFallbackAllocation($riskTolerance);
        }
    }
    
    private function calculateOptimalAllocation($capital, $riskProfile, $aiRecommendations, $marketData) {
        $allocation = [];
        
        // Start with AI recommendations if available
        if ($aiRecommendations && isset($aiRecommendations['recommended_allocation'])) {
            $allocation = $this->parseAIAllocation($aiRecommendations['recommended_allocation']);
        } else {
            $allocation = $this->getDefaultAllocation($riskProfile);
        }
        
        // Apply market condition adjustments
        $allocation = $this->adjustForMarketConditions($allocation, $marketData);
        
        // Apply risk profile constraints
        $allocation = $this->applyRiskConstraints($allocation, $riskProfile);
        
        // Calculate actual dollar amounts
        $allocation = $this->calculateDollarAmounts($allocation, $capital);
        
        return $allocation;
    }
    
    private function getDefaultAllocation($riskProfile) {
        switch ($riskProfile) {
            case $this->riskProfiles['conservative']:
                return [
                    'XAU' => 40,  // Gold
                    'XAG' => 20,  // Silver
                    'BTC' => 25,  // Bitcoin
                    'ETH' => 10,  // Ethereum
                    'CASH' => 5   // Cash reserve
                ];
                
            case $this->riskProfiles['moderate']:
                return [
                    'BTC' => 30,  // Bitcoin
                    'ETH' => 20,  // Ethereum
                    'XAU' => 25,  // Gold
                    'SOL' => 15,  // Solana
                    'CASH' => 10  // Cash reserve
                ];
                
            case $this->riskProfiles['aggressive']:
                return [
                    'BTC' => 35,  // Bitcoin
                    'ETH' => 25,  // Ethereum
                    'SOL' => 20,  // Solana
                    'XRP' => 10,  // Ripple
                    'DOGE' => 5,  // Dogecoin
                    'CASH' => 5   // Cash reserve
                ];
                
            default:
                return $this->getDefaultAllocation($this->riskProfiles['moderate']);
        }
    }
    
    private function parseAIAllocation($aiAllocation) {
        $allocation = [];
        
        // Parse AI response format
        if (is_array($aiAllocation)) {
            foreach ($aiAllocation as $asset => $percentage) {
                $allocation[$asset] = $percentage;
            }
        } elseif (is_string($aiAllocation)) {
            // Parse string format allocation
            $lines = explode("\n", $aiAllocation);
            foreach ($lines as $line) {
                if (preg_match('/(\w+):\s*(\d+)%/', $line, $matches)) {
                    $allocation[$matches[1]] = floatval($matches[2]);
                }
            }
        }
        
        return $allocation;
    }
    
    private function adjustForMarketConditions($allocation, $marketData) {
        if (empty($marketData)) {
            return $allocation;
        }
        
        $sentiment = $this->analyzeMarketSentiment($marketData);
        $volatility = $this->calculateMarketVolatility($marketData);
        
        // Adjust based on market sentiment
        if ($sentiment === 'BEARISH') {
            // Increase defensive assets
            $allocation = $this->increaseDefensiveAssets($allocation);
        } elseif ($sentiment === 'BULLISH') {
            // Increase growth assets
            $allocation = $this->increaseGrowthAssets($allocation);
        }
        
        // Adjust based on volatility
        if ($volatility > 0.05) { // High volatility
            $allocation = $this->reduceVolatileAssets($allocation);
        }
        
        return $allocation;
    }
    
    private function increaseDefensiveAssets($allocation) {
        // Increase gold and reduce crypto allocations
        if (isset($allocation['XAU'])) {
            $allocation['XAU'] += 5;
        }
        if (isset($allocation['BTC'])) {
            $allocation['BTC'] -= 3;
        }
        if (isset($allocation['DOGE'])) {
            $allocation['DOGE'] -= 2;
        }
        
        return $this->normalizeAllocation($allocation);
    }
    
    private function increaseGrowthAssets($allocation) {
        // Increase crypto allocations
        if (isset($allocation['BTC'])) {
            $allocation['BTC'] += 3;
        }
        if (isset($allocation['ETH'])) {
            $allocation['ETH'] += 2;
        }
        if (isset($allocation['XAU'])) {
            $allocation['XAU'] -= 5;
        }
        
        return $this->normalizeAllocation($allocation);
    }
    
    private function reduceVolatileAssets($allocation) {
        // Reduce small-cap crypto allocations
        $volatileAssets = ['DOGE', 'SOL', 'XRP'];
        
        foreach ($volatileAssets as $asset) {
            if (isset($allocation[$asset])) {
                $reduction = $allocation[$asset] * 0.2; // Reduce by 20%
                $allocation[$asset] -= $reduction;
                $allocation['CASH'] = ($allocation['CASH'] ?? 0) + $reduction;
            }
        }
        
        return $this->normalizeAllocation($allocation);
    }
    
    private function normalizeAllocation($allocation) {
        $total = array_sum($allocation);
        
        if ($total != 100) {
            foreach ($allocation as $asset => &$percentage) {
                $percentage = ($percentage / $total) * 100;
            }
        }
        
        return $allocation;
    }
    
    private function applyRiskConstraints($allocation, $riskProfile) {
        $maxRiskPerAsset = $riskProfile['max_risk_per_asset'];
        
        // Ensure no single asset exceeds maximum allocation
        foreach ($allocation as $asset => &$percentage) {
            if ($percentage > $maxRiskPerAsset) {
                $excess = $percentage - $maxRiskPerAsset;
                $percentage = $maxRiskPerAsset;
                
                // Distribute excess to other assets
                $this->redistributeExcess($allocation, $excess, $asset);
            }
        }
        
        // Apply asset type limits
        $this->applyAssetTypeLimits($allocation, $riskProfile['asset_limits']);
        
        return $this->normalizeAllocation($allocation);
    }
    
    private function redistributeExcess($allocation, $excess, $excludeAsset) {
        $eligibleAssets = array_filter(array_keys($allocation), function($asset) use ($excludeAsset) {
            return $asset !== $excludeAsset && $asset !== 'CASH';
        });
        
        if (empty($eligibleAssets)) {
            $allocation['CASH'] = ($allocation['CASH'] ?? 0) + $excess;
            return;
        }
        
        $distributionAmount = $excess / count($eligibleAssets);
        
        foreach ($eligibleAssets as $asset) {
            $allocation[$asset] += $distributionAmount;
        }
    }
    
    private function applyAssetTypeLimits($allocation, $assetLimits) {
        $typeAllocations = $this->calculateTypeAllocations($allocation);
        
        foreach ($assetLimits as $type => $limit) {
            if (isset($typeAllocations[$type]) && $typeAllocations[$type] > $limit) {
                $reduction = $typeAllocations[$type] - $limit;
                $this->reduceAssetTypeAllocation($allocation, $type, $reduction);
            }
        }
    }
    
    private function calculateTypeAllocations($allocation) {
        $typeAllocations = ['crypto' => 0, 'commodities' => 0, 'cash' => 0];
        
        $cryptoAssets = ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'];
        $commodityAssets = ['XAU', 'XAG', 'OIL'];
        
        foreach ($allocation as $asset => $percentage) {
            if (in_array($asset, $cryptoAssets)) {
                $typeAllocations['crypto'] += $percentage;
            } elseif (in_array($asset, $commodityAssets)) {
                $typeAllocations['commodities'] += $percentage;
            } elseif ($asset === 'CASH') {
                $typeAllocations['cash'] += $percentage;
            }
        }
        
        return $typeAllocations;
    }
    
    private function reduceAssetTypeAllocation($allocation, $type, $reduction) {
        $cryptoAssets = ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'];
        $commodityAssets = ['XAU', 'XAG', 'OIL'];
        
        $targetAssets = [];
        if ($type === 'crypto') {
            $targetAssets = array_intersect(array_keys($allocation), $cryptoAssets);
        } elseif ($type === 'commodities') {
            $targetAssets = array_intersect(array_keys($allocation), $commodityAssets);
        }
        
        if (empty($targetAssets)) return;
        
        $totalTypeAllocation = array_sum(array_intersect_key($allocation, array_flip($targetAssets)));
        
        foreach ($targetAssets as $asset) {
            $assetReduction = ($allocation[$asset] / $totalTypeAllocation) * $reduction;
            $allocation[$asset] -= $assetReduction;
            $allocation['CASH'] = ($allocation['CASH'] ?? 0) + $assetReduction;
        }
    }
    
    private function calculateDollarAmounts($allocation, $capital) {
        $dollarAllocation = [];
        
        foreach ($allocation as $asset => $percentage) {
            $dollarAllocation[$asset] = [
                'percentage' => round($percentage, 2),
                'amount' => round(($percentage / 100) * $capital, 2)
            ];
        }
        
        return $dollarAllocation;
    }
    
    private function validateAndAdjustAllocation($allocation, $riskProfile) {
        // Ensure minimum cash reserve
        $minCashPercent = 5;
        if (!isset($allocation['CASH']) || $allocation['CASH']['percentage'] < $minCashPercent) {
            $this->adjustForMinimumCash($allocation, $minCashPercent);
        }
        
        // Remove zero or negative allocations
        $allocation = array_filter($allocation, function($data) {
            return $data['amount'] > 0;
        });
        
        return $allocation;
    }
    
    private function adjustForMinimumCash($allocation, $minCashPercent) {
        $currentCash = $allocation['CASH']['percentage'] ?? 0;
        $needed = $minCashPercent - $currentCash;
        
        if ($needed <= 0) return;
        
        // Reduce other allocations proportionally
        $nonCashAssets = array_filter(array_keys($allocation), function($asset) {
            return $asset !== 'CASH';
        });
        
        $totalNonCash = array_sum(array_map(function($asset) use ($allocation) {
            return $allocation[$asset]['percentage'];
        }, $nonCashAssets));
        
        foreach ($nonCashAssets as $asset) {
            $reduction = ($allocation[$asset]['percentage'] / $totalNonCash) * $needed;
            $allocation[$asset]['percentage'] -= $reduction;
            $allocation[$asset]['amount'] = ($allocation[$asset]['percentage'] / 100) * array_sum(array_column($allocation, 'amount'));
        }
        
        $allocation['CASH'] = [
            'percentage' => $minCashPercent,
            'amount' => ($minCashPercent / 100) * array_sum(array_column($allocation, 'amount'))
        ];
    }
    
    private function generateAllocationRationale($allocation, $aiRecommendations) {
        $rationale = [
            'strategy' => $this->determineAllocationStrategy($allocation),
            'key_factors' => $this->identifyKeyFactors($allocation, $aiRecommendations),
            'risk_considerations' => $this->analyzeRiskConsiderations($allocation),
            'market_outlook' => $this->assessMarketOutlook($allocation)
        ];
        
        return $rationale;
    }
    
    private function determineAllocationStrategy($allocation) {
        $cryptoWeight = $this->calculateCryptoWeight($allocation);
        $commodityWeight = $this->calculateCommodityWeight($allocation);
        
        if ($cryptoWeight > 60) {
            return 'Growth-focused with heavy crypto allocation';
        } elseif ($commodityWeight > 50) {
            return 'Conservative with defensive asset focus';
        } else {
            return 'Balanced approach across asset classes';
        }
    }
    
    private function calculateCryptoWeight($allocation) {
        $cryptoAssets = ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'];
        $totalCrypto = 0;
        
        foreach ($cryptoAssets as $asset) {
            if (isset($allocation[$asset])) {
                $totalCrypto += $allocation[$asset]['percentage'];
            }
        }
        
        return $totalCrypto;
    }
    
    private function calculateCommodityWeight($allocation) {
        $commodityAssets = ['XAU', 'XAG', 'OIL'];
        $totalCommodity = 0;
        
        foreach ($commodityAssets as $asset) {
            if (isset($allocation[$asset])) {
                $totalCommodity += $allocation[$asset]['percentage'];
            }
        }
        
        return $totalCommodity;
    }
    
    private function identifyKeyFactors($allocation, $aiRecommendations) {
        $factors = [];
        
        // Analyze allocation concentration
        $maxAllocation = max(array_column($allocation, 'percentage'));
        if ($maxAllocation > 30) {
            $factors[] = "Concentrated position strategy";
        } else {
            $factors[] = "Diversified allocation approach";
        }
        
        // AI insights
        if ($aiRecommendations && isset($aiRecommendations['key_factors'])) {
            $factors = array_merge($factors, $aiRecommendations['key_factors']);
        }
        
        // Market condition factors
        $factors[] = "Current market volatility considerations";
        $factors[] = "Risk-adjusted return optimization";
        
        return array_slice($factors, 0, 4);
    }
    
    private function analyzeRiskConsiderations($allocation) {
        $considerations = [];
        
        $cryptoWeight = $this->calculateCryptoWeight($allocation);
        if ($cryptoWeight > 70) {
            $considerations[] = "High cryptocurrency exposure increases volatility risk";
        }
        
        $cashWeight = $allocation['CASH']['percentage'] ?? 0;
        if ($cashWeight < 5) {
            $considerations[] = "Low cash reserves may limit flexibility";
        }
        
        $considerations[] = "Diversification across asset classes reduces correlation risk";
        
        return $considerations;
    }
    
    private function assessMarketOutlook($allocation) {
        $cryptoWeight = $this->calculateCryptoWeight($allocation);
        $commodityWeight = $this->calculateCommodityWeight($allocation);
        
        if ($cryptoWeight > $commodityWeight) {
            return "Positioned for growth markets with digital asset focus";
        } else {
            return "Conservative positioning for uncertain market conditions";
        }
    }
    
    private function calculateAllocationRisk($allocation) {
        $riskMetrics = [
            'portfolio_volatility' => $this->estimatePortfolioVolatility($allocation),
            'concentration_risk' => $this->calculateConcentrationRisk($allocation),
            'correlation_risk' => $this->assessCorrelationRisk($allocation),
            'liquidity_risk' => $this->evaluateLiquidityRisk($allocation)
        ];
        
        $overallRisk = array_sum($riskMetrics) / count($riskMetrics);
        $riskMetrics['overall_risk_score'] = round($overallRisk, 1);
        $riskMetrics['risk_level'] = $this->getRiskLevel($overallRisk);
        
        return $riskMetrics;
    }
    
    private function estimatePortfolioVolatility($allocation) {
        $assetVolatilities = [
            'BTC' => 0.04,   // 4% daily volatility
            'ETH' => 0.045,
            'SOL' => 0.06,
            'XRP' => 0.05,
            'DOGE' => 0.08,
            'XAU' => 0.015,  // 1.5% daily volatility
            'XAG' => 0.025,
            'CASH' => 0.001
        ];
        
        $weightedVolatility = 0;
        foreach ($allocation as $asset => $data) {
            $volatility = $assetVolatilities[$asset] ?? 0.03;
            $weight = $data['percentage'] / 100;
            $weightedVolatility += $weight * $volatility;
        }
        
        return round($weightedVolatility * 100, 2); // Convert to percentage
    }
    
    private function calculateConcentrationRisk($allocation) {
        $maxPosition = max(array_column($allocation, 'percentage'));
        
        if ($maxPosition > 50) return 90;
        if ($maxPosition > 35) return 70;
        if ($maxPosition > 25) return 50;
        if ($maxPosition > 15) return 30;
        return 10;
    }
    
    private function assessCorrelationRisk($allocation) {
        $cryptoCount = 0;
        $commodityCount = 0;
        
        foreach ($allocation as $asset => $data) {
            if (in_array($asset, ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'])) {
                $cryptoCount++;
            } elseif (in_array($asset, ['XAU', 'XAG', 'OIL'])) {
                $commodityCount++;
            }
        }
        
        $diversity = ($cryptoCount > 0 ? 1 : 0) + ($commodityCount > 0 ? 1 : 0);
        
        if ($diversity >= 2) return 30;  // Good diversity
        return 70; // Poor diversity
    }
    
    private function evaluateLiquidityRisk($allocation) {
        $liquidityScores = [
            'BTC' => 95,   // Highly liquid
            'ETH' => 90,
            'XAU' => 85,
            'SOL' => 75,
            'XRP' => 70,
            'XAG' => 65,
            'DOGE' => 60,
            'CASH' => 100
        ];
        
        $weightedLiquidity = 0;
        foreach ($allocation as $asset => $data) {
            $liquidity = $liquidityScores[$asset] ?? 50;
            $weight = $data['percentage'] / 100;
            $weightedLiquidity += $weight * $liquidity;
        }
        
        return 100 - $weightedLiquidity; // Convert to risk score (lower liquidity = higher risk)
    }
    
    private function getRiskLevel($score) {
        if ($score >= 80) return 'VERY_HIGH';
        if ($score >= 60) return 'HIGH';
        if ($score >= 40) return 'MEDIUM';
        if ($score >= 20) return 'LOW';
        return 'VERY_LOW';
    }
    
    private function estimateExpectedReturn($allocation) {
        $expectedReturns = [
            'BTC' => 0.15,   // 15% annual expected return
            'ETH' => 0.12,
            'SOL' => 0.18,
            'XRP' => 0.10,
            'DOGE' => 0.08,
            'XAU' => 0.06,
            'XAG' => 0.05,
            'CASH' => 0.02
        ];
        
        $weightedReturn = 0;
        foreach ($allocation as $asset => $data) {
            $expectedReturn = $expectedReturns[$asset] ?? 0.05;
            $weight = $data['percentage'] / 100;
            $weightedReturn += $weight * $expectedReturn;
        }
        
        return [
            'annual_return' => round($weightedReturn * 100, 2),
            'risk_adjusted_return' => round($weightedReturn / ($this->estimatePortfolioVolatility($allocation) / 100), 2),
            'confidence_level' => $this->calculateReturnConfidence($allocation)
        ];
    }
    
    private function calculateReturnConfidence($allocation) {
        $diversityScore = count($allocation) * 10; // 10 points per asset
        $balanceScore = 100 - $this->calculateConcentrationRisk($allocation);
        
        return min(($diversityScore + $balanceScore) / 2, 95);
    }
    
    private function checkRebalancingNeeds($currentPortfolio, $targetAllocation) {
        if (!$currentPortfolio || empty($currentPortfolio)) {
            return ['needed' => false, 'reason' => 'No current portfolio'];
        }
        
        $currentAllocations = $this->getCurrentAllocationPercentages($currentPortfolio);
        $rebalancingNeeds = [];
        $totalDeviation = 0;
        
        foreach ($targetAllocation as $asset => $targetData) {
            $currentPercent = $currentAllocations[$asset] ?? 0;
            $targetPercent = $targetData['percentage'];
            $deviation = abs($currentPercent - $targetPercent);
            
            if ($deviation > 5) { // 5% threshold
                $rebalancingNeeds[] = [
                    'asset' => $asset,
                    'current' => $currentPercent,
                    'target' => $targetPercent,
                    'deviation' => round($deviation, 2),
                    'action' => $currentPercent > $targetPercent ? 'REDUCE' : 'INCREASE'
                ];
            }
            
            $totalDeviation += $deviation;
        }
        
        return [
            'needed' => !empty($rebalancingNeeds),
            'total_deviation' => round($totalDeviation, 2),
            'adjustments_needed' => $rebalancingNeeds,
            'rebalancing_urgency' => $this->getRebalancingUrgency($totalDeviation)
        ];
    }
    
    private function getCurrentAllocationPercentages($portfolio) {
        $allocations = [];
        $totalValue = $portfolio['current_value'] ?? 0;
        
        if ($totalValue == 0) return $allocations;
        
        $holdings = $this->portfolioManager->getHoldings();
        foreach ($holdings as $holding) {
            $percentage = ($holding['current_value'] / $totalValue) * 100;
            $allocations[$holding['symbol']] = round($percentage, 2);
        }
        
        // Add cash allocation
        $cashPercent = (($portfolio['available_cash'] ?? 0) / $totalValue) * 100;
        if ($cashPercent > 0) {
            $allocations['CASH'] = round($cashPercent, 2);
        }
        
        return $allocations;
    }
    
    private function getRebalancingUrgency($totalDeviation) {
        if ($totalDeviation > 30) return 'HIGH';
        if ($totalDeviation > 15) return 'MEDIUM';
        if ($totalDeviation > 5) return 'LOW';
        return 'NONE';
    }
    
    // Market analysis helper methods
    private function analyzeMarketSentiment($marketData) {
        if (empty($marketData)) return 'NEUTRAL';
        
        $positiveCount = 0;
        $negativeCount = 0;
        
        foreach ($marketData as $asset => $data) {
            if (isset($data['change_24h'])) {
                if ($data['change_24h'] > 0) $positiveCount++;
                else $negativeCount++;
            }
        }
        
        if ($positiveCount > $negativeCount * 1.5) return 'BULLISH';
        if ($negativeCount > $positiveCount * 1.5) return 'BEARISH';
        return 'NEUTRAL';
    }
    
    private function calculateMarketVolatility($marketData) {
        if (empty($marketData)) return 0.03; // Default 3%
        
        $volatilities = [];
        foreach ($marketData as $asset => $data) {
            if (isset($data['change_24h'])) {
                $volatilities[] = abs($data['change_24h'] / 100);
            }
        }
        
        return empty($volatilities) ? 0.03 : array_sum($volatilities) / count($volatilities);
    }
    
    private function analyzeMarketTrends($marketData) {
        $trends = [];
        
        foreach ($marketData as $asset => $data) {
            if (isset($data['change_24h'])) {
                if ($data['change_24h'] > 5) {
                    $trends[$asset] = 'STRONG_UP';
                } elseif ($data['change_24h'] > 0) {
                    $trends[$asset] = 'UP';
                } elseif ($data['change_24h'] < -5) {
                    $trends[$asset] = 'STRONG_DOWN';
                } else {
                    $trends[$asset] = 'DOWN';
                }
            }
        }
        
        return $trends;
    }
    
    private function getFallbackAllocation($riskTolerance) {
        // Simple fallback when AI is unavailable
        return [
            'recommended_allocation' => $this->getDefaultAllocation($this->riskProfiles[$riskTolerance]),
            'confidence' => 60,
            'note' => 'Fallback allocation - AI analysis unavailable'
        ];
    }
    
    public function generateAllocationReport($availableCapital, $riskTolerance = 'moderate') {
        $marketData = $this->getLatestMarketData();
        $allocation = $this->generateOptimalAllocation($availableCapital, $riskTolerance, $marketData);
        
        return [
            'generated_at' => date('Y-m-d H:i:s'),
            'input_parameters' => [
                'capital' => $availableCapital,
                'risk_tolerance' => $riskTolerance
            ],
            'market_conditions' => [
                'sentiment' => $this->analyzeMarketSentiment($marketData),
                'volatility' => $this->calculateMarketVolatility($marketData)
            ],
            'allocation_details' => $allocation,
            'implementation_steps' => $this->generateImplementationSteps($allocation),
            'monitoring_guidelines' => $this->generateMonitoringGuidelines($allocation)
        ];
    }
    
    private function getLatestMarketData() {
        // This would integrate with the DiaData API to get current market data
        // For now, return placeholder data
        return [
            'BTC' => ['price' => 110000, 'change_24h' => -1.5],
            'ETH' => ['price' => 4250, 'change_24h' => -2.1],
            'XAU' => ['price' => 3600, 'change_24h' => 1.2],
            'SOL' => ['price' => 200, 'change_24h' => 3.5]
        ];
    }
    
    private function generateImplementationSteps($allocation) {
        $steps = [];
        $stepNumber = 1;
        
        foreach ($allocation['recommended_allocation'] as $asset => $data) {
            if ($asset !== 'CASH' && $data['amount'] > 0) {
                $steps[] = [
                    'step' => $stepNumber++,
                    'action' => "Purchase {$asset}",
                    'amount' => $data['amount'],
                    'percentage' => $data['percentage'],
                    'priority' => $this->getImplementationPriority($asset, $data['percentage'])
                ];
            }
        }
        
        // Sort by priority
        usort($steps, function($a, $b) {
            $priorityOrder = ['HIGH' => 1, 'MEDIUM' => 2, 'LOW' => 3];
            return $priorityOrder[$a['priority']] <=> $priorityOrder[$b['priority']];
        });
        
        return $steps;
    }
    
    private function getImplementationPriority($asset, $percentage) {
        if ($percentage > 25) return 'HIGH';
        if ($percentage > 15) return 'MEDIUM';
        return 'LOW';
    }
    
    private function generateMonitoringGuidelines($allocation) {
        return [
            'rebalance_frequency' => 'Monthly or when deviation exceeds 5%',
            'key_metrics_to_watch' => [
                'Individual asset performance vs benchmark',
                'Portfolio correlation changes',
                'Risk metrics deviation',
                'Market condition changes'
            ],
            'trigger_events' => [
                'Any single asset exceeds 35% of portfolio',
                'Portfolio volatility increases by 50%',
                'Major market sentiment shift',
                'Significant news affecting core holdings'
            ],
            'review_schedule' => [
                'Daily: Price monitoring',
                'Weekly: Risk assessment',
                'Monthly: Rebalancing review',
                'Quarterly: Strategy evaluation'
            ]
        ];
    }
}
?>