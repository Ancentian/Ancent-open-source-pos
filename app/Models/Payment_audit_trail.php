<?php

namespace App\Models;

use CodeIgniter\Model;

class Payment_audit_trail extends Model
{
    protected $table            = 'payment_audit_trail';
    protected $primaryKey       = 'audit_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'sale_id',
        'payment_type',
        'action',
        'previous_amount',
        'new_amount',
        'previous_status',
        'new_status',
        'modified_by_employee_id',
        'reason',
        'ip_address',
        'user_agent',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';

    /**
     * Get audit trail for a sale
     */
    public function getBySaleId(int $saleId): array
    {
        return $this->where('sale_id', $saleId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    /**
     * Get audit trail for a payment type
     */
    public function getByPaymentType(string $paymentType, int $limit = 100): array
    {
        return $this->where('payment_type', $paymentType)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get audit trail by action
     */
    public function getByAction(string $action, int $limit = 100): array
    {
        return $this->where('action', $action)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get audit trail for date range
     */
    public function getByDateRange(string $startDate, string $endDate, ?string $paymentType = null): array
    {
        $query = $this->where('created_at >=', $startDate . ' 00:00:00')
            ->where('created_at <=', $endDate . ' 23:59:59');

        if ($paymentType) {
            $query->where('payment_type', $paymentType);
        }

        return $query->orderBy('created_at', 'DESC')->findAll();
    }

    /**
     * Get audit trail by employee
     */
    public function getByEmployee(int $employeeId, int $limit = 100): array
    {
        return $this->where('modified_by_employee_id', $employeeId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Log payment addition
     */
    public function logPaymentAdded(
        int $saleId,
        string $paymentType,
        float $amount,
        int $modifiedByEmployeeId,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): int|string {
        return $this->insert([
            'sale_id'                 => $saleId,
            'payment_type'            => $paymentType,
            'action'                  => 'added',
            'new_amount'              => $amount,
            'modified_by_employee_id' => $modifiedByEmployeeId,
            'reason'                  => $reason,
            'ip_address'              => $ipAddress,
            'user_agent'              => $userAgent,
        ]) ? $this->getInsertID() : 0;
    }

    /**
     * Log payment update
     */
    public function logPaymentUpdated(
        int $saleId,
        string $paymentType,
        float $previousAmount,
        float $newAmount,
        int $modifiedByEmployeeId,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): int|string {
        return $this->insert([
            'sale_id'                 => $saleId,
            'payment_type'            => $paymentType,
            'action'                  => 'updated',
            'previous_amount'         => $previousAmount,
            'new_amount'              => $newAmount,
            'modified_by_employee_id' => $modifiedByEmployeeId,
            'reason'                  => $reason,
            'ip_address'              => $ipAddress,
            'user_agent'              => $userAgent,
        ]) ? $this->getInsertID() : 0;
    }

    /**
     * Log payment deletion
     */
    public function logPaymentDeleted(
        int $saleId,
        string $paymentType,
        float $amount,
        int $modifiedByEmployeeId,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): int|string {
        return $this->insert([
            'sale_id'                 => $saleId,
            'payment_type'            => $paymentType,
            'action'                  => 'deleted',
            'previous_amount'         => $amount,
            'modified_by_employee_id' => $modifiedByEmployeeId,
            'reason'                  => $reason,
            'ip_address'              => $ipAddress,
            'user_agent'              => $userAgent,
        ]) ? $this->getInsertID() : 0;
    }

    /**
     * Log payment reconciliation
     */
    public function logPaymentReconciled(
        int $saleId,
        string $paymentType,
        float $amount,
        int $modifiedByEmployeeId,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): int|string {
        return $this->insert([
            'sale_id'                 => $saleId,
            'payment_type'            => $paymentType,
            'action'                  => 'reconciled',
            'new_amount'              => $amount,
            'modified_by_employee_id' => $modifiedByEmployeeId,
            'reason'                  => $reason,
            'ip_address'              => $ipAddress,
            'user_agent'              => $userAgent,
        ]) ? $this->getInsertID() : 0;
    }

    /**
     * Get summary of changes by employee
     */
    public function getSummaryByEmployee(string $startDate, string $endDate): array
    {
        return $this->db->table($this->table)
            ->select('modified_by_employee_id, COUNT(*) as total_changes, COUNT(DISTINCT sale_id) as sales_affected')
            ->where('created_at >=', $startDate . ' 00:00:00')
            ->where('created_at <=', $endDate . ' 23:59:59')
            ->groupBy('modified_by_employee_id')
            ->orderBy('total_changes', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get summary of changes by action
     */
    public function getSummaryByAction(string $startDate, string $endDate): array
    {
        return $this->db->table($this->table)
            ->select('action, COUNT(*) as total_actions, SUM(ABS(COALESCE(new_amount, 0) - COALESCE(previous_amount, 0))) as total_amount_affected')
            ->where('created_at >=', $startDate . ' 00:00:00')
            ->where('created_at <=', $endDate . ' 23:59:59')
            ->groupBy('action')
            ->get()
            ->getResultArray();
    }

    /**
     * Get summary of changes by payment type
     */
    public function getSummaryByPaymentType(string $startDate, string $endDate): array
    {
        return $this->db->table($this->table)
            ->select('payment_type, COUNT(*) as total_changes, SUM(ABS(COALESCE(new_amount, 0) - COALESCE(previous_amount, 0))) as total_amount_affected')
            ->where('created_at >=', $startDate . ' 00:00:00')
            ->where('created_at <=', $endDate . ' 23:59:59')
            ->groupBy('payment_type')
            ->orderBy('total_changes', 'DESC')
            ->get()
            ->getResultArray();
    }
}
