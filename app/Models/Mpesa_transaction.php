<?php

namespace App\Models;

use CodeIgniter\Model;

class Mpesa_transaction extends Model
{
    protected $table            = 'mpesa_transactions';
    protected $primaryKey       = 'mpesa_transaction_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'sale_id',
        'mpesa_reference',
        'phone_number',
        'amount',
        'status',
        'response_code',
        'response_message',
        'transaction_date',
        'completed_date',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get M-Pesa transaction by reference
     */
    public function getByReference(string $reference): ?object
    {
        return $this->where('mpesa_reference', $reference)->first();
    }

    /**
     * Get M-Pesa transaction by sale ID
     */
    public function getBySaleId(int $saleId): ?object
    {
        return $this->where('sale_id', $saleId)->first();
    }

    /**
     * Get pending M-Pesa transactions
     */
    public function getPending(int $limit = 50): array
    {
        return $this->where('status', 'pending')
            ->orderBy('transaction_date', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get M-Pesa transactions by status
     */
    public function getByStatus(string $status, int $limit = 100): array
    {
        return $this->where('status', $status)
            ->orderBy('transaction_date', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get M-Pesa transactions for date range
     */
    public function getByDateRange(string $startDate, string $endDate): array
    {
        return $this->where('transaction_date >=', $startDate)
            ->where('transaction_date <=', $endDate)
            ->orderBy('transaction_date', 'DESC')
            ->findAll();
    }

    /**
     * Get total M-Pesa amount by status
     */
    public function getTotalByStatus(string $status, ?string $startDate = null, ?string $endDate = null): float
    {
        $query = $this->selectSum('amount')->where('status', $status);

        if ($startDate && $endDate) {
            $query->where('transaction_date >=', $startDate)
                ->where('transaction_date <=', $endDate);
        }

        $result = $query->first();
        return (float) ($result->amount ?? 0);
    }

    /**
     * Mark transaction as completed
     */
    public function markCompleted(int $mpesaTransactionId, string $responseCode = '', string $responseMessage = ''): bool
    {
        return $this->update($mpesaTransactionId, [
            'status'            => 'completed',
            'response_code'     => $responseCode,
            'response_message'  => $responseMessage,
            'completed_date'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mark transaction as failed
     */
    public function markFailed(int $mpesaTransactionId, string $responseCode = '', string $responseMessage = ''): bool
    {
        return $this->update($mpesaTransactionId, [
            'status'           => 'failed',
            'response_code'    => $responseCode,
            'response_message' => $responseMessage,
        ]);
    }

    /**
     * Log M-Pesa transaction
     */
    public function logTransaction(array $data): int|string
    {
        return $this->insert([
            'sale_id'         => $data['sale_id'] ?? null,
            'mpesa_reference' => $data['mpesa_reference'] ?? '',
            'phone_number'    => $data['phone_number'] ?? '',
            'amount'          => $data['amount'] ?? 0,
            'status'          => $data['status'] ?? 'pending',
            'response_code'   => $data['response_code'] ?? null,
            'response_message' => $data['response_message'] ?? null,
            'transaction_date' => $data['transaction_date'] ?? date('Y-m-d H:i:s'),
        ]) ? $this->getInsertID() : 0;
    }

    /**
     * Get statistics for M-Pesa transactions
     */
    public function getStatistics(string $startDate, string $endDate): array
    {
        return [
            'total_transactions' => $this->where('transaction_date >=', $startDate)
                ->where('transaction_date <=', $endDate)
                ->countAllResults(false),
            'completed_transactions' => $this->where('status', 'completed')
                ->where('transaction_date >=', $startDate)
                ->where('transaction_date <=', $endDate)
                ->countAllResults(false),
            'failed_transactions' => $this->where('status', 'failed')
                ->where('transaction_date >=', $startDate)
                ->where('transaction_date <=', $endDate)
                ->countAllResults(false),
            'pending_transactions' => $this->where('status', 'pending')
                ->where('transaction_date >=', $startDate)
                ->where('transaction_date <=', $endDate)
                ->countAllResults(false),
            'total_completed_amount' => $this->getTotalByStatus('completed', $startDate, $endDate),
            'total_pending_amount' => $this->getTotalByStatus('pending', $startDate, $endDate),
            'total_failed_amount' => $this->getTotalByStatus('failed', $startDate, $endDate),
        ];
    }
}
