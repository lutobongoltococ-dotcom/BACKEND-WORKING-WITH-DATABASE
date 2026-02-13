<?php
/**
 * LoanCalculationService
 * Standard amortization formula (Calculator.net verified)
 * P = (r × PV) / (1 - (1 + r)^(-n))
 */

class LoanCalculationService {

    /**
     * Calculate monthly payment
     * @param float $principal     Loan amount (PV)
     * @param float $annualRate    Annual interest rate as percentage (e.g., 10 for 10%)
     * @param int   $termMonths    Loan term in months (n)
     * @return float Monthly payment rounded to 2 decimal places
     */
    public static function calculateMonthlyPayment($principal, $annualRate, $termMonths) {
        if ($termMonths <= 0) {
            throw new InvalidArgumentException("Term must be at least 1 month");
        }

        // Zero interest: simple division
        if ($annualRate <= 0) {
            return round($principal / $termMonths, 2);
        }

        // Convert annual percentage to monthly decimal rate
        $monthlyRate = ($annualRate / 100) / 12;

        // Standard amortization formula
        $payment = ($monthlyRate * $principal) / (1 - pow(1 + $monthlyRate, -$termMonths));

        return round($payment, 2);
    }

    /**
     * Calculate total amount to pay over the life of the loan
     */
    public static function calculateTotalAmountToPay($monthlyPayment, $termMonths) {
        return round($monthlyPayment * $termMonths, 2);
    }

    /**
     * Generate complete amortization schedule
     * @param float  $principal   Loan amount
     * @param float  $annualRate  Annual interest rate (percentage)
     * @param int    $termMonths  Number of months
     * @param string $startDate   Disbursement/approval date (Y-m-d)
     * @return array Array of schedule entries
     */
    public static function generateAmortizationSchedule($principal, $annualRate, $termMonths, $startDate) {
        $monthlyRate   = ($annualRate / 100) / 12;
        $monthlyPayment = self::calculateMonthlyPayment($principal, $annualRate, $termMonths);

        $schedule = [];
        $balance  = $principal;

        for ($i = 1; $i <= $termMonths; $i++) {
            $interestPayment  = round($balance * $monthlyRate, 2);
            $principalPayment = round($monthlyPayment - $interestPayment, 2);

            // Last payment: adjust to zero out the balance exactly
            if ($i === $termMonths) {
                $principalPayment = round($balance, 2);
                $interestPayment  = round($monthlyPayment - $principalPayment, 2);

                // Handle tiny rounding variance
                if ($interestPayment < 0) {
                    $interestPayment = 0.00;
                    $monthlyPaymentAdjusted = $principalPayment;
                } else {
                    $monthlyPaymentAdjusted = $principalPayment + $interestPayment;
                }
            } else {
                $monthlyPaymentAdjusted = $monthlyPayment;
            }

            $endingBalance = round($balance - $principalPayment, 2);
            if ($i === $termMonths) {
                $endingBalance = 0.00;
            }

            // Calculate payment date: startDate + i months
            $paymentDate = date('Y-m-d', strtotime("$startDate + $i months"));

            $schedule[] = [
                'payment_number'    => $i,
                'payment_date'      => $paymentDate,
                'beginning_balance' => round($balance, 2),
                'monthly_payment'   => round($monthlyPaymentAdjusted, 2),
                'principal_payment' => round($principalPayment, 2),
                'interest_payment'  => round($interestPayment, 2),
                'ending_balance'    => $endingBalance,
            ];

            $balance = $endingBalance;
        }

        return $schedule;
    }
}
