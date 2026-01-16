<?php

namespace App\Libraries;

use App\Models\Mpesa_transaction;
use App\Models\Payment_audit_trail;
use App\Models\Payment_reconciliation;
use App\Models\Sale;

class Payment_lib
{
    private Mpesa_transaction $mpesa_transaction;
    private Payment_audit_trail $payment_audit_trail;
    private Payment_reconciliation $payment_reconciliation;
    private Sale $sale;

    public function __construct()
    {
        $this->mpesa_transaction = model(Mpesa_transaction::class);
        $this->payment_audit_trail = model(Payment_audit_trail::class);
        $this->payment_reconciliation = model(Payment_reconciliation::class);
        $this->sale = model(Sale::class);
    }

    /**
     * Log M-Pesa payment transaction
     */
    public function logMpesaTransaction(
        int $saleId,
        string $phoneNumber,
        float $amount,
        string $mpesaReference = '',
        string $status = 'pending'
    ): int|string {
        return $this->mpesa_transaction->logTransaction([
            'sale_id'         => $saleId,
            'phone_number'    => $phoneNumber,
            'amount'          => $amount,
            'mpesa_reference' => $mpesaReference,
            'status'          => $status,
            'transaction_date' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Update M-Pesa transaction status
     */
    public function updateMpesaStatus(
        int $mpesaTransactionId,
        string $status,
        string $responseCode = '',
        string $responseMessage = ''
    ): bool {
        if ($status === 'completed') {
            return $this->mpesa_transaction->markCompleted($mpesaTransactionId, $responseCode, $responseMessage);
        } elseif ($status === 'failed') {
            return $this->mpesa_transaction->markFailed($mpesaTransactionId, $responseCode, $responseMessage);
        }
        return false;
    }

    /**
     * Log payment addition with audit trail
     */
    public function logPaymentAdded(
        int $saleId,
        string $paymentType,
        float $amount,
        int $employeeId,
        ?string $reason = null
    ): int|string {
        $ipAddress = $this->getClientIpAddress();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        return $this->payment_audit_trail->logPaymentAdded(
            $saleId,
            $paymentType,
            $amount,
            $employeeId,
            $reason,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Log payment update with audit trail
     */
    public function logPaymentUpdated(
        int $saleId,
        string $paymentType,
        float $previousAmount,
        float $newAmount,
        int $employeeId,
        ?string $reason = null
    ): int|string {
        $ipAddress = $this->getClientIpAddress();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        return $this->payment_audit_trail->logPaymentUpdated(
            $saleId,
            $paymentType,
            $previousAmount,
            $newAmount,
            $employeeId,
            $reason,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Log payment deletion with audit trail
     */
    public function logPaymentDeleted(
        int $saleId,
        string $paymentType,
        float $amount,
        int $employeeId,
        ?string $reason = null
    ): int|string {
        $ipAddress = $this->getClientIpAddress();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        return $this->payment_audit_trail->logPaymentDeleted(
            $saleId,
            $paymentType,
            $amount,
            $employeeId,
            $reason,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Create or update payment reconciliation
     */
    public function reconcilePayments(
        string $date,
        string $paymentType,
        float $systemTotal,
        int $transactionCount,
        ?float $expectedTotal = null,
        ?string $notes = null
    ): int|string {
        return $this->payment_reconciliation->createReconciliation(
            $date,
            $paymentType,
            $systemTotal,
            $transactionCount,
            $expectedTotal,
            $notes
        );
    }

    /**
     * Mark reconciliation as complete
     */
    public function markReconciliationComplete(
        int $reconciliationId,
        int $employeeId,
        ?string $notes = null
    ): bool {
        return $this->payment_reconciliation->markReconciled($reconciliationId, $employeeId, $notes);
    }

    /**
     * Get payment audit trail for sale
     */
    public function getPaymentAuditTrail(int $saleId): array
    {
        return $this->payment_audit_trail->getBySaleId($saleId);
    }

    /**
     * Get M-Pesa transactions for sale
     */
    public function getMpesaTransaction(int $saleId): ?object
    {
        return $this->mpesa_transaction->getBySaleId($saleId);
    }

    /**
     * Get payment statistics
     */
    public function getPaymentStatistics(string $startDate, string $endDate, ?string $paymentType = null): array
    {
        // Get payment breakdown by type
        $db = db_connect();
        $config = config('Database');
        $prefix = $config->default['DBPrefix'];
        
        $query = $db->table('sales_payments')
            ->select('payment_type, COUNT(*) as transaction_count, SUM(payment_amount) as total_amount')
            ->where('sale_id IN (SELECT sale_id FROM sales WHERE sale_time BETWEEN ? AND ?)', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if ($paymentType) {
            $query->where('payment_type', $paymentType);
        }

        $payments = $query->groupBy('payment_type')
            ->orderBy('total_amount', 'DESC')
            ->get()
            ->getResultArray();

        // Get M-Pesa statistics
        $mpesaStats = $this->mpesa_transaction->getStatistics($startDate, $endDate);

        // Get audit trail summary
        $auditSummary = [
            'by_action' => $this->payment_audit_trail->getSummaryByAction($startDate, $endDate),
            'by_employee' => $this->payment_audit_trail->getSummaryByEmployee($startDate, $endDate),
            'by_payment_type' => $this->payment_audit_trail->getSummaryByPaymentType($startDate, $endDate),
        ];

        // Get reconciliation summary
        $reconciliationSummary = $this->payment_reconciliation->getSummary($startDate, $endDate);

        return [
            'payments' => $payments,
            'mpesa_stats' => $mpesaStats,
            'audit_summary' => $auditSummary,
            'reconciliation_summary' => $reconciliationSummary,
        ];
    }

    /**
     * Get client IP address
     */
    private function getClientIpAddress(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
    }
}
