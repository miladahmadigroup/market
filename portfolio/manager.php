<?php
/**
 * Portfolio Manager
 * مدیریت سبد سرمایه‌گذاری
 */

require_once '../config/database.php';
require_once '../utils/helpers.php';

class PortfolioManager {
    private $db;
    private $userId;
    private $totalCapital;
    
    public function __construct($userId = 1) {
        $this->db = Database::getInstance();
        $this->userId = $userId;
        $this->loadPortfolioSettings();
    }
    
    private function loadPortfolioSettings() {
        $settings = require_once '../config/settings.php';
        $this->totalCapital = $settings['trading']['default_capital'];
    }
    
    public function createPortfolio($initialCapital, $riskTolerance = 'medium') {
        $portfolioData = [
            'user_id' => $this->userId,
            'initial_capital' => $initialCapital,
            'current_capital' => $initialCapital,
            'available_cash' => $initialCapital,
            'risk_tolerance' => $riskTolerance,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $portfolioId = $this->db->insert('portfolios', $portfolioData);
        $this->totalCapital = $initialCapital;
        
        return $portfolioId;
    }
    
    public function getPortfolioOverview() {
        $portfolio = $this->db->selectOne(
            "SELECT * FROM portfolios WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [$this->userId]
        );
        
        if (!$portfolio) {
            return null;
        }
        
        $holdings = $this->getHoldings();
        $totalValue = $this->calculateTotalValue($holdings);
        $performance = $this->calculatePerformance($portfolio, $totalValue);
        
        return [
            'portfolio_id' => $portfolio['id'],
            'initial_capital' => $portfolio['initial_capital'],
            'current_value' => $totalValue,
            'available_cash' => $portfolio['available_cash'],
            'invested_amount' => $totalValue - $portfolio['available_cash'],
            'total_return' => $performance['total_return'],
            'total_return_percent' => $performance['total_return_percent'],
            'daily_change' => $performance['daily_change'],
            'daily_change_percent' => $performance['daily_change_percent'],
            'holdings_count' => count($holdings),
            'risk_tolerance' => $portfolio['risk_tolerance'],
            'last_updated' => $portfolio['updated_at']
        ];
    }
    
    public function getHoldings() {
        $holdings = $this->db->select(
            "SELECT h.*, a.name, a.symbol, a.current_price, a.price_change_24h 
             FROM holdings h 
             JOIN assets a ON h.asset_id = a.id 
             WHERE h.user_id = ? AND h.quantity > 0
             ORDER BY h.value DESC",
            [$this->userId]
        );
        
        foreach ($holdings as &$holding) {
            $holding['current_value'] = $holding['quantity'] * $holding['current_price'];
            $holding['unrealized_pnl'] = $holding['current_value'] - ($holding['quantity'] * $holding['avg_price']);
            $holding['unrealized_pnl_percent'] = (($holding['current_price'] - $holding['avg_price']) / $holding['avg_price']) * 100;
        }
        
        return $holdings;
    }
    
    public function addPosition($assetId, $quantity, $price, $type = 'BUY') {
        try {
            $this->db->beginTransaction();
            
            // Check available cash for buy orders
            if ($type === 'BUY') {
                $totalCost = $quantity * $price;
                if (!$this->hasAvailableCash($totalCost)) {
                    throw new Exception("Insufficient funds");
                }
                $this->updateAvailableCash(-$totalCost);
            }
            
            // Check existing holding
            $existingHolding = $this->db->selectOne(
                "SELECT * FROM holdings WHERE user_id = ? AND asset_id = ?",
                [$this->userId, $assetId]
            );
            
            if ($existingHolding) {
                $this->updateExistingPosition($existingHolding, $quantity, $price, $type);
            } else {
                $this->createNewPosition($assetId, $quantity, $price, $type);
            }
            
            // Record transaction
            $this->recordTransaction($assetId, $quantity, $price, $type);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Portfolio Error: " . $e->getMessage());
            return false;
        }
    }
    
    private function updateExistingPosition($holding, $quantity, $price, $type) {
        if ($type === 'BUY') {
            $newQuantity = $holding['quantity'] + $quantity;
            $newAvgPrice = (($holding['quantity'] * $holding['avg_price']) + ($quantity * $price)) / $newQuantity;
            
            $this->db->update('holdings', [
                'quantity' => $newQuantity,
                'avg_price' => $newAvgPrice,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$holding['id']]);
            
        } elseif ($type === 'SELL') {
            if ($holding['quantity'] < $quantity) {
                throw new Exception("Insufficient holdings to sell");
            }
            
            $newQuantity = $holding['quantity'] - $quantity;
            $sellValue = $quantity * $price;
            $this->updateAvailableCash($sellValue);
            
            if ($newQuantity == 0) {
                $this->db->delete('holdings', 'id = ?', [$holding['id']]);
            } else {
                $this->db->update('holdings', [
                    'quantity' => $newQuantity,
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$holding['id']]);
            }
        }
    }
    
    private function createNewPosition($assetId, $quantity, $price, $type) {
        if ($type !== 'BUY') {
            throw new Exception("Cannot sell asset not in portfolio");
        }
        
        $holdingData = [
            'user_id' => $this->userId,
            'asset_id' => $assetId,
            'quantity' => $quantity,
            'avg_price' => $price,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('holdings', $holdingData);
    }
    
    private function recordTransaction($assetId, $quantity, $price, $type) {
        $transactionData = [
            'user_id' => $this->userId,
            'asset_id' => $assetId,
            'type' => $type,
            'quantity' => $quantity,
            'price' => $price,
            'total_amount' => $quantity * $price,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('transactions', $transactionData);
    }
    
    public function getTransactionHistory($limit = 50) {
        return $this->db->select(
            "SELECT t.*, a.symbol, a.name 
             FROM transactions t 
             JOIN assets a ON t.asset_id = a.id 
             WHERE t.user_id = ? 
             ORDER BY t.timestamp DESC 
             LIMIT ?",
            [$this->userId, $limit]
        );
    }
    
    public function calculatePortfolioRisk() {
        $holdings = $this->getHoldings();
        $totalValue = array_sum(array_column($holdings, 'current_value'));
        
        if ($totalValue == 0) {
            return ['risk_score' => 0, 'risk_level' => 'NO_RISK'];
        }
        
        $concentrationRisk = $this->calculateConcentrationRisk($holdings, $totalValue);
        $volatilityRisk = $this->calculateVolatilityRisk($holdings);
        $correlationRisk = $this->calculateCorrelationRisk($holdings);
        
        $overallRisk = ($concentrationRisk + $volatilityRisk + $correlationRisk) / 3;
        
        return [
            'risk_score' => round($overallRisk, 1),
            'risk_level' => $this->getRiskLevel($overallRisk),
            'concentration_risk' => $concentrationRisk,
            'volatility_risk' => $volatilityRisk,
            'correlation_risk' => $correlationRisk,
            'recommendations' => $this->getRiskRecommendations($overallRisk, $holdings)
        ];
    }
    
    private function calculateConcentrationRisk($holdings, $totalValue) {
        $maxPosition = 0;
        $positions = [];
        
        foreach ($holdings as $holding) {
            $percentage = ($holding['current_value'] / $totalValue) * 100;
            $positions[] = $percentage;
            if ($percentage > $maxPosition) {
                $maxPosition = $percentage;
            }
        }
        
        // Higher concentration = higher risk
        if ($maxPosition > 50) return 90;
        if ($maxPosition > 30) return 70;
        if ($maxPosition > 20) return 50;
        if ($maxPosition > 15) return 30;
        return 10;
    }
    
    private function calculateVolatilityRisk($holdings) {
        $totalRisk = 0;
        $totalWeight = 0;
        
        foreach ($holdings as $holding) {
            // Simulate volatility based on asset type and recent performance
            $volatility = abs($holding['price_change_24h'] ?? 0);
            $weight = $holding['current_value'];
            
            $totalRisk += $volatility * $weight;
            $totalWeight += $weight;
        }
        
        $avgVolatility = $totalWeight > 0 ? $totalRisk / $totalWeight : 0;
        
        // Convert volatility to risk score
        return min($avgVolatility * 10, 100);
    }
    
    private function calculateCorrelationRisk($holdings) {
        // Simplified correlation risk based on asset types
        $assetTypes = [];
        foreach ($holdings as $holding) {
            $type = $this->getAssetType($holding['symbol']);
            $assetTypes[$type] = ($assetTypes[$type] ?? 0) + 1;
        }
        
        $diversity = count($assetTypes);
        
        if ($diversity >= 4) return 20;  // Well diversified
        if ($diversity >= 3) return 40;  // Moderately diversified
        if ($diversity >= 2) return 60;  // Limited diversity
        return 80; // Poor diversity
    }
    
    private function getAssetType($symbol) {
        // Categorize assets (this would be enhanced with a proper asset database)
        $cryptos = ['BTC', 'ETH', 'SOL', 'XRP', 'DOGE'];
        $commodities = ['XAU', 'XAG', 'OIL'];
        
        if (in_array($symbol, $cryptos)) return 'CRYPTO';
        if (in_array($symbol, $commodities)) return 'COMMODITY';
        return 'OTHER';
    }
    
    private function getRiskLevel($score) {
        if ($score >= 80) return 'VERY_HIGH';
        if ($score >= 60) return 'HIGH';
        if ($score >= 40) return 'MEDIUM';
        if ($score >= 20) return 'LOW';
        return 'VERY_LOW';
    }
    
    private function getRiskRecommendations($riskScore, $holdings) {
        $recommendations = [];
        
        if ($riskScore > 70) {
            $recommendations[] = "Consider reducing position sizes";
            $recommendations[] = "Diversify across different asset classes";
        }
        
        if (count($holdings) < 5) {
            $recommendations[] = "Add more positions for better diversification";
        }
        
        $totalValue = array_sum(array_column($holdings, 'current_value'));
        foreach ($holdings as $holding) {
            $percentage = ($holding['current_value'] / $totalValue) * 100;
            if ($percentage > 25) {
                $recommendations[] = "Reduce {$holding['symbol']} position (currently {$percentage}%)";
            }
        }
        
        return array_unique($recommendations);
    }
    
    public function getPerformanceMetrics($period = '30d') {
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period}"));
        
        $historicalValues = $this->getHistoricalPortfolioValues($startDate, $endDate);
        
        if (empty($historicalValues)) {
            return null;
        }
        
        $returns = $this->calculateReturns($historicalValues);
        
        return [
            'period' => $period,
            'total_return' => $this->calculateTotalReturn($historicalValues),
            'annualized_return' => $this->calculateAnnualizedReturn($returns),
            'volatility' => $this->calculateVolatility($returns),
            'sharpe_ratio' => $this->calculateSharpeRatio($returns),
            'max_drawdown' => $this->calculateMaxDrawdown($historicalValues),
            'win_rate' => $this->calculateWinRate($returns),
            'best_day' => max($returns),
            'worst_day' => min($returns)
        ];
    }
    
    private function calculateTotalValue($holdings) {
        return array_sum(array_column($holdings, 'current_value'));
    }
    
    private function calculatePerformance($portfolio, $currentValue) {
        $totalReturn = $currentValue - $portfolio['initial_capital'];
        $totalReturnPercent = (($currentValue - $portfolio['initial_capital']) / $portfolio['initial_capital']) * 100;
        
        // Get yesterday's value for daily change calculation
        $yesterdayValue = $this->getPortfolioValueOnDate(date('Y-m-d', strtotime('-1 day')));
        $dailyChange = $currentValue - $yesterdayValue;
        $dailyChangePercent = $yesterdayValue > 0 ? ($dailyChange / $yesterdayValue) * 100 : 0;
        
        return [
            'total_return' => round($totalReturn, 2),
            'total_return_percent' => round($totalReturnPercent, 2),
            'daily_change' => round($dailyChange, 2),
            'daily_change_percent' => round($dailyChangePercent, 2)
        ];
    }
    
    private function hasAvailableCash($amount) {
        $portfolio = $this->db->selectOne(
            "SELECT available_cash FROM portfolios WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [$this->userId]
        );
        
        return $portfolio && $portfolio['available_cash'] >= $amount;
    }
    
    private function updateAvailableCash($amount) {
        $this->db->query(
            "UPDATE portfolios SET available_cash = available_cash + ?, updated_at = ? 
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [$amount, date('Y-m-d H:i:s'), $this->userId]
        );
    }
    
    private function getPortfolioValueOnDate($date) {
        // This would calculate portfolio value based on historical prices
        // For now, return current value as placeholder
        $holdings = $this->getHoldings();
        return $this->calculateTotalValue($holdings);
    }
    
    private function getHistoricalPortfolioValues($startDate, $endDate) {
        // Placeholder - would fetch actual historical portfolio values
        return [];
    }
    
    private function calculateReturns($values) {
        $returns = [];
        for ($i = 1; $i < count($values); $i++) {
            $returns[] = ($values[$i] - $values[$i-1]) / $values[$i-1];
        }
        return $returns;
    }
    
    private function calculateTotalReturn($values) {
        if (count($values) < 2) return 0;
        return (end($values) - $values[0]) / $values[0] * 100;
    }
    
    private function calculateAnnualizedReturn($returns) {
        if (empty($returns)) return 0;
        $avgReturn = array_sum($returns) / count($returns);
        return pow(1 + $avgReturn, 252) - 1; // 252 trading days per year
    }
    
    private function calculateVolatility($returns) {
        if (count($returns) < 2) return 0;
        
        $mean = array_sum($returns) / count($returns);
        $variance = array_sum(array_map(function($r) use ($mean) {
            return pow($r - $mean, 2);
        }, $returns)) / count($returns);
        
        return sqrt($variance * 252); // Annualized volatility
    }
    
    private function calculateSharpeRatio($returns) {
        if (empty($returns)) return 0;
        
        $riskFreeRate = 0.02; // 2% annual risk-free rate
        $avgReturn = array_sum($returns) / count($returns);
        $volatility = $this->calculateVolatility($returns);
        
        if ($volatility == 0) return 0;
        
        $annualizedReturn = $this->calculateAnnualizedReturn($returns);
        return ($annualizedReturn - $riskFreeRate) / $volatility;
    }
    
    private function calculateMaxDrawdown($values) {
        if (count($values) < 2) return 0;
        
        $peak = $values[0];
        $maxDrawdown = 0;
        
        foreach ($values as $value) {
            if ($value > $peak) {
                $peak = $value;
            }
            
            $drawdown = ($peak - $value) / $peak;
            if ($drawdown > $maxDrawdown) {
                $maxDrawdown = $drawdown;
            }
        }
        
        return $maxDrawdown * 100;
    }
    
    private function calculateWinRate($returns) {
        if (empty($returns)) return 0;
        
        $positiveReturns = array_filter($returns, function($r) { return $r > 0; });
        return (count($positiveReturns) / count($returns)) * 100;
    }
    
    public function getAssetAllocation() {
        $holdings = $this->getHoldings();
        $totalValue = $this->calculateTotalValue($holdings);
        
        if ($totalValue == 0) {
            return ['allocations' => [], 'cash_percentage' => 100];
        }
        
        $allocations = [];
        foreach ($holdings as $holding) {
            $percentage = ($holding['current_value'] / $totalValue) * 100;
            $allocations[] = [
                'symbol' => $holding['symbol'],
                'name' => $holding['name'],
                'value' => $holding['current_value'],
                'percentage' => round($percentage, 2),
                'quantity' => $holding['quantity'],
                'avg_price' => $holding['avg_price'],
                'current_price' => $holding['current_price'],
                'unrealized_pnl' => $holding['unrealized_pnl'],
                'unrealized_pnl_percent' => round($holding['unrealized_pnl_percent'], 2)
            ];
        }
        
        // Sort by value descending
        usort($allocations, function($a, $b) {
            return $b['value'] <=> $a['value'];
        });
        
        $portfolio = $this->getPortfolioOverview();
        $cashPercentage = ($portfolio['available_cash'] / ($totalValue + $portfolio['available_cash'])) * 100;
        
        return [
            'allocations' => $allocations,
            'total_invested' => $totalValue,
            'cash_available' => $portfolio['available_cash'],
            'cash_percentage' => round($cashPercentage, 2)
        ];
    }
    
    public function getDiversificationAnalysis() {
        $holdings = $this->getHoldings();
        $totalValue = $this->calculateTotalValue($holdings);
        
        if ($totalValue == 0) {
            return ['score' => 0, 'level' => 'NO_HOLDINGS'];
        }
        
        // Analyze by asset type
        $assetTypes = [];
        $sectorDistribution = [];
        
        foreach ($holdings as $holding) {
            $type = $this->getAssetType($holding['symbol']);
            $assetTypes[$type] = ($assetTypes[$type] ?? 0) + $holding['current_value'];
            
            $sector = $this->getAssetSector($holding['symbol']);
            $sectorDistribution[$sector] = ($sectorDistribution[$sector] ?? 0) + $holding['current_value'];
        }
        
        // Calculate diversification score
        $typeScore = $this->calculateDiversificationScore($assetTypes, $totalValue);
        $sectorScore = $this->calculateDiversificationScore($sectorDistribution, $totalValue);
        $countScore = min(count($holdings) * 10, 100); // 10 points per holding, max 100
        
        $overallScore = ($typeScore + $sectorScore + $countScore) / 3;
        
        return [
            'score' => round($overallScore, 1),
            'level' => $this->getDiversificationLevel($overallScore),
            'asset_types' => $this->formatDistribution($assetTypes, $totalValue),
            'sectors' => $this->formatDistribution($sectorDistribution, $totalValue),
            'holdings_count' => count($holdings),
            'recommendations' => $this->getDiversificationRecommendations($overallScore, $assetTypes, $sectorDistribution, $totalValue)
        ];
    }
    
    private function getAssetSector($symbol) {
        // Enhanced sector classification
        $sectors = [
            'BTC' => 'Digital Currency',
            'ETH' => 'Smart Contracts',
            'SOL' => 'DeFi Platform',
            'XRP' => 'Payment Systems',
            'DOGE' => 'Meme Coins',
            'XAU' => 'Precious Metals',
            'XAG' => 'Precious Metals',
            'OIL' => 'Energy'
        ];
        
        return $sectors[$symbol] ?? 'Other';
    }
    
    private function calculateDiversificationScore($distribution, $total) {
        $concentrations = [];
        foreach ($distribution as $value) {
            $concentrations[] = ($value / $total) * 100;
        }
        
        $maxConcentration = max($concentrations);
        
        // Lower concentration = higher score
        if ($maxConcentration < 20) return 100;
        if ($maxConcentration < 30) return 80;
        if ($maxConcentration < 40) return 60;
        if ($maxConcentration < 60) return 40;
        return 20;
    }
    
    private function getDiversificationLevel($score) {
        if ($score >= 80) return 'EXCELLENT';
        if ($score >= 60) return 'GOOD';
        if ($score >= 40) return 'FAIR';
        if ($score >= 20) return 'POOR';
        return 'VERY_POOR';
    }
    
    private function formatDistribution($distribution, $total) {
        $formatted = [];
        foreach ($distribution as $key => $value) {
            $formatted[] = [
                'category' => $key,
                'value' => round($value, 2),
                'percentage' => round(($value / $total) * 100, 2)
            ];
        }
        
        // Sort by value descending
        usort($formatted, function($a, $b) {
            return $b['value'] <=> $a['value'];
        });
        
        return $formatted;
    }
    
    private function getDiversificationRecommendations($score, $assetTypes, $sectors, $total) {
        $recommendations = [];
        
        if ($score < 60) {
            $recommendations[] = "Portfolio needs better diversification";
        }
        
        // Check asset type concentration
        foreach ($assetTypes as $type => $value) {
            $percentage = ($value / $total) * 100;
            if ($percentage > 70) {
                $recommendations[] = "Reduce {$type} allocation (currently {$percentage}%)";
            }
        }
        
        // Check sector concentration
        foreach ($sectors as $sector => $value) {
            $percentage = ($value / $total) * 100;
            if ($percentage > 50) {
                $recommendations[] = "Consider diversifying beyond {$sector}";
            }
        }
        
        if (count($assetTypes) < 3) {
            $recommendations[] = "Add assets from different categories";
        }
        
        return $recommendations;
    }
    
    public function generatePortfolioReport() {
        $overview = $this->getPortfolioOverview();
        $holdings = $this->getHoldings();
        $allocation = $this->getAssetAllocation();
        $risk = $this->calculatePortfolioRisk();
        $diversification = $this->getDiversificationAnalysis();
        $performance = $this->getPerformanceMetrics();
        $recentTransactions = $this->getTransactionHistory(10);
        
        return [
            'generated_at' => date('Y-m-d H:i:s'),
            'overview' => $overview,
            'allocation' => $allocation,
            'risk_analysis' => $risk,
            'diversification' => $diversification,
            'performance' => $performance,
            'top_performers' => $this->getTopPerformers($holdings),
            'worst_performers' => $this->getWorstPerformers($holdings),
            'recent_transactions' => $recentTransactions,
            'recommendations' => $this->generateOverallRecommendations($risk, $diversification, $performance)
        ];
    }
    
    private function getTopPerformers($holdings, $limit = 3) {
        $performers = array_filter($holdings, function($h) {
            return $h['unrealized_pnl_percent'] > 0;
        });
        
        usort($performers, function($a, $b) {
            return $b['unrealized_pnl_percent'] <=> $a['unrealized_pnl_percent'];
        });
        
        return array_slice($performers, 0, $limit);
    }
    
    private function getWorstPerformers($holdings, $limit = 3) {
        $performers = array_filter($holdings, function($h) {
            return $h['unrealized_pnl_percent'] < 0;
        });
        
        usort($performers, function($a, $b) {
            return $a['unrealized_pnl_percent'] <=> $b['unrealized_pnl_percent'];
        });
        
        return array_slice($performers, 0, $limit);
    }
    
    private function generateOverallRecommendations($risk, $diversification, $performance) {
        $recommendations = [];
        
        // Risk-based recommendations
        if ($risk['risk_level'] === 'VERY_HIGH' || $risk['risk_level'] === 'HIGH') {
            $recommendations[] = [
                'type' => 'RISK',
                'priority' => 'HIGH',
                'message' => 'Portfolio risk is too high - consider reducing position sizes'
            ];
        }
        
        // Diversification recommendations
        if ($diversification['level'] === 'POOR' || $diversification['level'] === 'VERY_POOR') {
            $recommendations[] = [
                'type' => 'DIVERSIFICATION',
                'priority' => 'HIGH',
                'message' => 'Portfolio lacks diversification - add assets from different sectors'
            ];
        }
        
        // Performance recommendations
        if ($performance && $performance['sharpe_ratio'] < 0.5) {
            $recommendations[] = [
                'type' => 'PERFORMANCE',
                'priority' => 'MEDIUM',
                'message' => 'Risk-adjusted returns are low - review investment strategy'
            ];
        }
        
        // Cash allocation recommendation
        $cashPercentage = $this->getPortfolioOverview()['available_cash'] / $this->getPortfolioOverview()['current_value'] * 100;
        if ($cashPercentage > 30) {
            $recommendations[] = [
                'type' => 'ALLOCATION',
                'priority' => 'LOW',
                'message' => 'High cash percentage - consider investing more capital'
            ];
        }
        
        return $recommendations;
    }
    
    public function exportPortfolioData($format = 'json') {
        $report = $this->generatePortfolioReport();
        
        switch ($format) {
            case 'csv':
                return $this->exportToCSV($report);
            case 'json':
            default:
                return json_encode($report, JSON_PRETTY_PRINT);
        }
    }
    
    private function exportToCSV($report) {
        $csv = "Symbol,Name,Quantity,Avg Price,Current Price,Value,Unrealized PnL,PnL %\n";
        
        foreach ($report['allocation']['allocations'] as $allocation) {
            $csv .= "{$allocation['symbol']},{$allocation['name']},{$allocation['quantity']},";
            $csv .= "{$allocation['avg_price']},{$allocation['current_price']},{$allocation['value']},";
            $csv .= "{$allocation['unrealized_pnl']},{$allocation['unrealized_pnl_percent']}\n";
        }
        
        return $csv;
    }
}
?>