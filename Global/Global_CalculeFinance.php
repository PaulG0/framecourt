<?php
namespace Global;

use Exception; // Assurez-vous d'inclure Exception si vous l'utilisez


class Global_CalculeFinance
{
    static private $z_scores = [
            90 => 1.645,
            95 => 1.96,
            99 => 2.33
        ];
     public static function calculateCreditAmount($monthlyPayment, $interestRate, $durationMonths) {
        // Calcul du montant du crédit avec intérêts
        $interestFactor = pow(1 + ($interestRate / 100), $durationMonths);
        $creditAmount = $monthlyPayment * ((1 - 1 / $interestFactor) / ($interestRate / 100));
        return $creditAmount;
    }
    
    public static function calculateMonthlyPayment($creditAmount, $interestRate, $durationMonths) {
        // Calcul de la mensualité du crédit
        $interestFactor = pow(1 + ($interestRate / 100), $durationMonths);
        $monthlyPayment = $creditAmount * ($interestRate / 100) * $interestFactor / ($interestFactor - 1);
        return $monthlyPayment;
    }
     public static function calculateTotalCost($monthlyPayment, $durationMonths) {
        return $monthlyPayment * $durationMonths;
    }
     public static function calculateDurationMonths($creditAmount, $monthlyPayment, $interestRate) {
        // Calcul de la durée en mois nécessaire pour rembourser le crédit
        $interestFactor = ($monthlyPayment / ($monthlyPayment - ($creditAmount * ($interestRate / 100))));
        $durationMonths = log($interestFactor) / log(1 + ($interestRate / 100));
        return $durationMonths;
    }
    public static function calculateAnnualInterestRate($creditAmount, $monthlyPayment, $durationMonths) {
        $tolerance = 0.0001; // Tolérance pour la précision du calcul
        $lowerBound = 0.0;   // Limite inférieure du taux d'intérêt
        $upperBound = 100.0; // Limite supérieure du taux d'intérêt (peut être ajustée selon le besoin)

        // Méthode de recherche par dichotomie pour trouver le taux d'intérêt annuel
        while ($lowerBound <= $upperBound) {
            $interestRate = ($lowerBound + $upperBound) / 2;

            // Calcul du facteur d'intérêt
            $interestFactor = pow(1 + ($interestRate / 100), $durationMonths);

            // Calcul de la mensualité attendue avec ce taux
            $expectedMonthlyPayment = $creditAmount * ($interestRate / 100) * $interestFactor / ($interestFactor - 1);

            // Comparaison avec la mensualité réelle
            $difference = $expectedMonthlyPayment - $monthlyPayment;

            // Vérification de la précision
            if (abs($difference) <= $tolerance) {
                // Si la précision est suffisante, retourner le taux d'intérêt annuel trouvé
                return $interestRate;
            } elseif ($difference < 0) {
                // Si la mensualité attendue est inférieure à la mensualité réelle, ajuster la limite inférieure
                $lowerBound = $interestRate + $tolerance;
            } else {
                // Sinon, ajuster la limite supérieure
                $upperBound = $interestRate - $tolerance;
            }
        }

        // Si aucune valeur n'est trouvée dans les limites données, retourner null ou une indication appropriée
        return null;
    }
    public static function calculatePriceHT($priceTTC, $taxRate) {
        // Calcul du prix hors taxe (HT)
        $priceHT = $priceTTC / (1 + ($taxRate / 100));
        return $priceHT;
    }
     public static function calculatePriceTTC($priceHT, $taxRate) {
        // Calcul du prix toutes taxes comprises (TTC)
        $priceTTC = $priceHT * (1 + ($taxRate / 100));
        return $priceTTC;
    }
    public static function calculateVAT($priceTTC, $taxRate) {
        // Calcul du montant de la TVA
        $VAT = $priceTTC - ($priceTTC / (1 + ($taxRate / 100)));
        return $VAT;
    }
    public static function calculateTaxRate($priceHT, $priceTTC) {
        // Calcul du taux de TVA
        if ($priceHT != 0) {
            $taxRate = (($priceTTC - $priceHT) / $priceHT) * 100;
        } else {
            $taxRate = 0; // Prix HT égal à zéro
        }
        return $taxRate;
    }

    public static function calculateVaR($portfolioValue, $confidenceLevel, $volatility) {
        // Calcul de la Value at Risk (VaR)
        $z_score = self::getZScore($confidenceLevel);
        $var = $portfolioValue * $z_score * $volatility;
        return $var;
    }

    // Fonction auxiliaire pour obtenir le score Z pour un niveau de confiance donné
    private static function getZScore($confidenceLevel) {
         if (isset(self::$z_scores[$confidenceLevel])) {
            return self::$z_scores[$confidenceLevel];
        } else {
            throw new Exception('Niveau de confiance non pris en charge pour le calcul de la VaR.');
        }
    }

    public static function calculateAmortization($principal, $annualInterestRate, $years) {
        // Calcul de l'amortissement pour un prêt amortissable
        $monthlyInterestRate = $annualInterestRate / 12 / 100;
        $months = $years * 12;
        
        $amortization = ($principal * $monthlyInterestRate) / (1 - pow(1 + $monthlyInterestRate, -$months));
        
        return $amortization;
    }

    public static function calculateMonthlyPayments($principal, $annualInterestRate, $years) {
        // Calcul du nombre de paiements mensuels pour un prêt amortissable
        $monthlyInterestRate = $annualInterestRate / 12 / 100;
        $months = $years * 12;
        
        $monthlyPayment = $principal * ($monthlyInterestRate * pow(1 + $monthlyInterestRate, $months)) / (pow(1 + $monthlyInterestRate, $months) - 1);
        
        return $monthlyPayment;
    }

    public static function calculateFutureValue($initialInvestment, $annualInterestRate, $years) {
        // Calcul du montant futur (Future Value) d'un investissement
        $futureValue = $initialInvestment * pow(1 + ($annualInterestRate / 100), $years);
        
        return $futureValue;
    }

    public static function calculatePresentValue($futureValue, $annualInterestRate, $years) {
        // Calcul du montant présent (Present Value) d'un investissement futur
        $presentValue = $futureValue / pow(1 + ($annualInterestRate / 100), $years);
        
        return $presentValue;
    }

     public static function calculateCAGR($beginningValue, $endingValue, $years) {
        // Calcul du rendement annuel composé (CAGR)
        $cagr = pow(($endingValue / $beginningValue), (1 / $years)) - 1;
        $cagr = $cagr * 100; // Conversion en pourcentage
        
        return $cagr;
    }
    public static function calculateEAY($nominalInterestRate, $compoundingFrequency) {
        // Calcul du rendement annuel effectif (EAY)
        $eay = pow(1 + ($nominalInterestRate / $compoundingFrequency), $compoundingFrequency) - 1;
        $eay = $eay * 100; // Conversion en pourcentage
        
        return $eay;
    }
    public static function calculateNetReturn($grossReturn, $taxRate) {
        // Calcul du rendement net après impôt
        $netReturn = $grossReturn * (1 - ($taxRate / 100));
        
        return $netReturn;
    }
    public static function calculateBondPrice($couponPayment, $discountRate, $yearsToMaturity, $faceValue) {
        // Calcul du prix d'une obligation
        $bondPrice = ($couponPayment * (1 - (1 / pow(1 + ($discountRate / 100), $yearsToMaturity)))) + ($faceValue / pow(1 + ($discountRate / 100), $yearsToMaturity));
        
        return $bondPrice;
    }
    public static function calculateICR($earningsBeforeInterestTaxes, $interestExpense) {
        // Calcul du ratio de couverture des intérêts (ICR)
        $icr = $earningsBeforeInterestTaxes / $interestExpense;
        
        return $icr;
    }
    public static function calculateLiquidityRatio($currentAssets, $currentLiabilities) {
        // Calcul du ratio de liquidité
        $liquidityRatio = $currentAssets / $currentLiabilities;
        
        return $liquidityRatio;
    }
     public static function calculateMonthlyLeasePayment($assetCost, $residualValue, $leaseTermMonths, $annualInterestRate) {
        // Calcul des paiements mensuels pour un leasing
        $monthlyInterestRate = $annualInterestRate / 12 / 100;
        $loanAmount = $assetCost - $residualValue;
        
        $monthlyPayment = ($loanAmount + $loanAmount * $monthlyInterestRate) / $leaseTermMonths;
        
        return $monthlyPayment;
    }
     public static function calculateTotalLeaseCost($monthlyPayment, $leaseTermMonths) {
        // Calcul du coût total du leasing
        $totalCost = $monthlyPayment * $leaseTermMonths;
        
        return $totalCost;
    }
     public static function calculateTotalInterestPaid($monthlyPayment, $leaseTermMonths, $assetCost, $residualValue) {
        // Calcul du montant total des intérêts payés pour un leasing
        $totalLeaseCost = self::calculateTotalLeaseCost($monthlyPayment, $leaseTermMonths);
        $totalInterestPaid = $totalLeaseCost - ($assetCost - $residualValue);
        
        return $totalInterestPaid;
    }
     public static function calculateLinearDepreciation($initialValue, $residualValue, $usefulLife) {
        // Calcul de l'amortissement linéaire pour un actif
        $depreciationPerYear = ($initialValue - $residualValue) / $usefulLife;
        
        return $depreciationPerYear;
    }
     public static function calculateAcceleratedDepreciation($initialValue, $residualValue, $usefulLife, $accelerationFactor) {
        // Calcul de l'amortissement accéléré pour un actif
        $depreciationPerYear = (($initialValue - $residualValue) / $usefulLife) * $accelerationFactor;
        
        return $depreciationPerYear;
    }
    public static function calculateRealRateOfReturn($nominalRate, $inflationRate) {
        // Calcul du rendement annuel composé ajusté pour l'inflation
        $realRateOfReturn = ((1 + ($nominalRate / 100)) / (1 + ($inflationRate / 100)) - 1) * 100;
        
        return $realRateOfReturn;
    }
     public static function calculateCoefficientOfVariation($returnsArray) {
        // Calcul du coefficient de variation pour mesurer la volatilité
        $meanReturn = array_sum($returnsArray) / count($returnsArray);
        
        $sumSquaredDeviations = 0;
        foreach ($returnsArray as $return) {
            $sumSquaredDeviations += pow($return - $meanReturn, 2);
        }
        
        $standardDeviation = sqrt($sumSquaredDeviations / count($returnsArray));
        
        $coefficientOfVariation = ($standardDeviation / $meanReturn) * 100;
        
        return $coefficientOfVariation;
    }
    public static function calculateCAGRFromArray($valuesArray) {
        // Calcul du taux de croissance annuel moyen (CAGR) pour un tableau de valeurs
        $beginningValue = $valuesArray[0];
        $endingValue = end($valuesArray);
        $years = count($valuesArray) - 1;
        
        $cagr = pow(($endingValue / $beginningValue), (1 / $years)) - 1;
        $cagr = $cagr * 100; // Conversion en pourcentage
        
        return $cagr;
    }
     public static function calculateBeta($assetReturns, $marketReturns) {
        // Calcul du coefficient beta
        $covariance = self::calculateCovariance($assetReturns, $marketReturns);
        $marketVariance = self::calculateVariance($marketReturns);

        $beta = $covariance / $marketVariance;

        return $beta;
    }
    private static function calculateCovariance($array1, $array2) {
        // Calcul de la covariance entre deux tableaux de valeurs
        $mean1 = array_sum($array1) / count($array1);
        $mean2 = array_sum($array2) / count($array2);

        $covariance = 0;
        $n = count($array1);

        for ($i = 0; $i < $n; $i++) {
            $covariance += ($array1[$i] - $mean1) * ($array2[$i] - $mean2);
        }

        $covariance /= $n;

        return $covariance;
    }

    private static function calculateVariance($array) {
        // Calcul de la variance d'un tableau de valeurs
        $mean = array_sum($array) / count($array);
        $variance = 0;
        $n = count($array);

        for ($i = 0; $i < $n; $i++) {
            $variance += pow($array[$i] - $mean, 2);
        }

        $variance /= $n;

        return $variance;
    }
     public static function calculateDebtToEquityRatio($totalDebt, $totalEquity) {
        // Calcul du ratio d'endettement (Debt-to-Equity Ratio)
        $debtToEquityRatio = $totalDebt / $totalEquity;
        
        return $debtToEquityRatio;
    }
    public static function calculateCorrelationCoefficient($array1, $array2) {
        // Calcul du coefficient de corrélation
        $mean1 = array_sum($array1) / count($array1);
        $mean2 = array_sum($array2) / count($array2);

        $covariance = self::calculateCovariance($array1, $array2);
        $stdDeviation1 = sqrt(self::calculateVariance($array1));
        $stdDeviation2 = sqrt(self::calculateVariance($array2));

        $correlationCoefficient = $covariance / ($stdDeviation1 * $stdDeviation2);

        return $correlationCoefficient;
    }



    public static function calculateStandardDeviation($valuesArray) {
        // Calcul de l'écart-type
        $mean = array_sum($valuesArray) / count($valuesArray);
        $sumSquaredDeviations = 0;

        foreach ($valuesArray as $value) {
            $sumSquaredDeviations += pow($value - $mean, 2);
        }

        $standardDeviation = sqrt($sumSquaredDeviations / count($valuesArray));

        return $standardDeviation;
    }

     public static function calculateIRR($cashflowsArray) {
        // Calcul du taux de rendement interne (IRR) avec la méthode de Newton-Raphson
        $epsilon = 0.00001;
        $maxIterations = 1000;

        $irr = 0.1; // Estimation initiale
        $result = 0.0;

        for ($i = 0; $i < $maxIterations; $i++) {
            $npv = 0.0;
            $dnpv = 0.0;

            foreach ($cashflowsArray as $index => $cashflow) {
                $npv += $cashflow / pow(1 + $irr, $index);
                $dnpv -= $index * $cashflow / pow(1 + $irr, $index + 1);
            }

            $irr -= $npv / $dnpv;

            if (abs($result - $irr) < $epsilon) {
                break;
            }

            $result = $irr;
        }

        return $irr * 100; // Conversion en pourcentage
    }
    
}