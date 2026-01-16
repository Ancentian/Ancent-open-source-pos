<?php

namespace App\Models;

use CodeIgniter\Model;

class Payment_reconciliation extends Model
{
    protected $table            = 'payment_reconciliation';
    protected $primaryKey       = 'reconciliation_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'reconciliation_date',
        'payment_type',
        'system_total',
        'expected_total',
        'discrepancy_amount',
        'status',
        'transaction_count',
        'reconciled_by_employee_id',
        'reconciliation_notes',
        'reconciled_at',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';

    /**
     * Get reconciliation by date and payment type
     */
    public function getByDateAndType(string $date, string $paymentType): ?object
    {
        return $this->where('reconciliation_date', $date)
            ->where('payment_type', $paymentType)
            ->first();
    }

    /**
     * Get reconciliation for date range
     */
    public function getByDateRange(string $startDate, string $endDate, ?string $paymentType = null): array
    {
        $query = $this->where('reconciliation_date >=', $startDate)
            ->where('reconciliation_date <=', $endDate);

        if ($paymentType) {
            $query->where('payment_type', $paymentType);
        }

        return $query->orderBy('reconciliation_date', 'DESC')->findAll();
    }

    /**
     * Get pending reconciliations
     */
    public function getPending(int $limit = 100): array
    {
        return $this->where('status', 'pending')
            ->orderBy('reconciliation_date', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get reconciliations with discrepancies
     */
    public function getDiscrepancies(int $limit = 100): array
    {
        return $this->where('status', 'discrepancy')
            ->orWhere('ABS(discrepancy_amount) >', 0)
            ->orderBy('discrepancy_amount', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get reconciliation by status
     */
    public function getByStatus(string $status, int $limit = 100): array
    {
        return $this->where('status', $status)
            ->orderBy('reconciliation_date', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Create or update reconciliation record
     */
    public function createReconciliation(
        string $date,
        string $paymentType,
        float $systemTotal,
        int $transactionCount,
        ?float $expectedTotal = null,
        ?string $notes = null
    ): int|string {
        $discrepancyAmount = 0;
        $status = 'pending';

        if ($expectedTotal !== null) {
            $discrepancyAmount = $systemTotal - $expectedTotal;
            $status = abs($discrepancyAmount) < 0.01 ? 'reconciled' : 'discrepancy';
        }

        $existing = $this->getByDateAndType($date, $paymentType);

        if ($existing) {
            $this->update($existing->reconciliation_id, [
                'system_total'        => $systemTotal,
                'expected_total'      => $expectedTotal,
                'discrepancy_amount'  => $discrepancyAmount,
                'status'              => $status,
                'transaction_count'   => $transactionCount,
                'reconciliation_notes' => $notes,
            ]);
            return $existing->reconciliation_id;
        } else {
            return $this->insert([
                'reconciliation_date'  => $date,
                'payment_type'         => $paymentType,
                'system_total'         => $systemTotal,
                'expected_total'       => $expectedTotal,
                'discrepancy_amount'   => $discrepancyAmount,
                'status'               => $status,
                'transaction_count'    => $transactionCount,
                'reconciliation_notes' => $notes,
            ]) ? $this->getInsertID() : 0;
        }
    }

    /**
     * Mark reconciliation as reconciled
     */
    public function markReconciled(
        int $reconciliationId,
        int $employeeId,
        ?string $notes = null
    ): bool {
        return $this->update($reconciliationId, [
            'status'                      => 'reconciled',
            'reconciled_by_employee_id'   => $employeeId,
            'reconciliation_notes'        => $notes,
            'reconciled_at'               => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get reconciliation summary for dashboard
     */
    public function getSummary(string $startDate, string $endDate): array
    {
        return [
            'total_reconciliations' => $this->where('reconciliation_date >=', $startDate)
                ->where('reconciliation_date <=', $endDate)
                ->countAllResults(false),
            'reconciled_count' => $this->where('status', 'reconciled')
                ->where('reconciliation_date >=', $startDate)
                ->where('reconciliation_date <=', $endDate)
                ->countAllResults(false),
            'pending_count' => $this->where('status', 'pending')
                ->where('reconciliation_date >=', $startDate)
                ->where('reconciliation_date <=', $endDate)
                ->countAllResults(false),
            'discrepancy_count' => $this->where('status', 'discrepancy')
                ->where('reconciliation_date >=', $startDate)
                ->where('reconciliation_date <=', $endDate)
                ->countAllResults(false),
            'total_discrepancy' => $this->selectSum('discrepancy_amount')
                ->where('reconciliation_date >=', $startDate)
                ->where('reconciliation_date <=', $endDate)
                ->first()
                ->discrepancy_amount ?? 0,
        ];
    }

    /**
     * Get reconciliation by payment type summary
     */
    public function getSummaryByPaymentType(string $startDate, string $endDate): array
    {
        return $this->db->table($this->table)
            ->select('payment_type, COUNT(*) as reconciliation_count, SUM(system_total) as total_system, SUM(expected_total) as total_expected, SUM(discrepancy_amount) as total_discrepancy')
            ->where('reconciliation_date >=', $startDate)
            ->where('reconciliation_date <=', $endDate)
            ->groupBy('payment_type')
            ->orderBy('total_discrepancy', 'DESC')
            ->get()
            ->getResultArray();
    }
}
