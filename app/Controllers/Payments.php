<?php

namespace App\Controllers;

use App\Libraries\Payment_lib;
use App\Models\Mpesa_transaction;
use App\Models\Payment_audit_trail;
use App\Models\Payment_reconciliation;
use App\Models\Sale;

class Payments extends Secure_Controller
{
    protected $helpers = [];
    private Payment_lib $payment_lib;
    private Mpesa_transaction $mpesa_transaction;
    private Payment_audit_trail $payment_audit_trail;
    private Payment_reconciliation $payment_reconciliation;
    private Sale $sale;

    public function __construct()
    {
        parent::__construct('reports_sales');

        $this->session = session();
        $this->payment_lib = new Payment_lib();
        $this->mpesa_transaction = model(Mpesa_transaction::class);
        $this->payment_audit_trail = model(Payment_audit_trail::class);
        $this->payment_reconciliation = model(Payment_reconciliation::class);
        $this->sale = model(Sale::class);
    }

    /**
     * Display payment reconciliation dashboard
     */
    public function reconciliation(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');
        $paymentType = $this->request->getGet('payment_type') ?? '';

        $data['start_date'] = $startDate;
        $data['end_date'] = $endDate;
        $data['payment_type'] = $paymentType;
        $data['reconciliations'] = $this->payment_reconciliation->getByDateRange($startDate, $endDate, $paymentType ?: null);
        $data['summary'] = $this->payment_reconciliation->getSummary($startDate, $endDate);
        $data['summary_by_type'] = $this->payment_reconciliation->getSummaryByPaymentType($startDate, $endDate);
        $data['discrepancies'] = $this->payment_reconciliation->getDiscrepancies();

        echo view('payment/reconciliation', $data);
    }

    /**
     * Display payment audit trail
     */
    public function auditTrail(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');
        $paymentType = $this->request->getGet('payment_type') ?? '';
        $action = $this->request->getGet('action') ?? '';
        $employeeId = $this->request->getGet('employee_id') ?? '';

        $auditTrails = $this->payment_audit_trail->getByDateRange($startDate, $endDate, $paymentType ?: null);

        // Filter by action if specified
        if ($action) {
            $auditTrails = array_filter($auditTrails, fn ($trail) => $trail->action === $action);
        }

        // Filter by employee if specified
        if ($employeeId) {
            $auditTrails = array_filter($auditTrails, fn ($trail) => $trail->modified_by_employee_id === (int) $employeeId);
        }

        $data['start_date'] = $startDate;
        $data['end_date'] = $endDate;
        $data['payment_type'] = $paymentType;
        $data['action'] = $action;
        $data['employee_id'] = $employeeId;
        $data['audit_trails'] = $auditTrails;
        $data['summary_by_action'] = $this->payment_audit_trail->getSummaryByAction($startDate, $endDate);
        $data['summary_by_employee'] = $this->payment_audit_trail->getSummaryByEmployee($startDate, $endDate);
        $data['summary_by_type'] = $this->payment_audit_trail->getSummaryByPaymentType($startDate, $endDate);

        echo view('payment/audit_trail', $data);
    }

    /**
     * Display M-Pesa transaction log
     */
    public function mpesaLog(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');
        $status = $this->request->getGet('status') ?? '';

        $transactions = $this->mpesa_transaction->getByDateRange($startDate, $endDate);

        // Filter by status if specified
        if ($status) {
            $transactions = array_filter($transactions, fn ($t) => $t->status === $status);
        }

        $data['start_date'] = $startDate;
        $data['end_date'] = $endDate;
        $data['status'] = $status;
        $data['transactions'] = $transactions;
        $data['statistics'] = $this->mpesa_transaction->getStatistics($startDate, $endDate);

        echo view('payment/mpesa_log', $data);
    }

    /**
     * Generate payment reconciliation report (JSON)
     */
    public function generateReconciliationReport(): void
    {
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        $paymentType = $this->request->getPost('payment_type') ?? '';

        $reconciliations = $this->payment_reconciliation->getByDateRange($startDate, $endDate, $paymentType ?: null);
        $summary = $this->payment_reconciliation->getSummary($startDate, $endDate);

        $response = [
            'success' => true,
            'data' => [
                'reconciliations' => $reconciliations,
                'summary' => $summary,
                'generated_at' => date('Y-m-d H:i:s'),
            ],
        ];

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    /**
     * Generate audit trail report (JSON)
     */
    public function generateAuditReport(): void
    {
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        $paymentType = $this->request->getPost('payment_type') ?? '';

        $auditTrails = $this->payment_audit_trail->getByDateRange($startDate, $endDate, $paymentType ?: null);
        $summary = [
            'by_action' => $this->payment_audit_trail->getSummaryByAction($startDate, $endDate),
            'by_employee' => $this->payment_audit_trail->getSummaryByEmployee($startDate, $endDate),
            'by_type' => $this->payment_audit_trail->getSummaryByPaymentType($startDate, $endDate),
        ];

        $response = [
            'success' => true,
            'data' => [
                'audit_trails' => $auditTrails,
                'summary' => $summary,
                'generated_at' => date('Y-m-d H:i:s'),
            ],
        ];

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    /**
     * Generate M-Pesa report (JSON)
     */
    public function generateMpesaReport(): void
    {
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');

        $transactions = $this->mpesa_transaction->getByDateRange($startDate, $endDate);
        $statistics = $this->mpesa_transaction->getStatistics($startDate, $endDate);

        $response = [
            'success' => true,
            'data' => [
                'transactions' => $transactions,
                'statistics' => $statistics,
                'generated_at' => date('Y-m-d H:i:s'),
            ],
        ];

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    /**
     * Export reconciliation report to CSV
     */
    public function exportReconciliation(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');
        $paymentType = $this->request->getGet('payment_type') ?? '';

        $reconciliations = $this->payment_reconciliation->getByDateRange($startDate, $endDate, $paymentType ?: null);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=payment_reconciliation_' . date('Y-m-d_His') . '.csv');

        $output = fopen('php://output', 'w');

        // Write header
        fputcsv($output, [
            'Reconciliation Date',
            'Payment Type',
            'System Total',
            'Expected Total',
            'Discrepancy',
            'Transaction Count',
            'Status',
            'Reconciled By',
            'Reconciled At',
        ]);

        // Write data
        foreach ($reconciliations as $rec) {
            fputcsv($output, [
                $rec->reconciliation_date,
                $rec->payment_type,
                number_format($rec->system_total, 2),
                $rec->expected_total ? number_format($rec->expected_total, 2) : 'N/A',
                number_format($rec->discrepancy_amount, 2),
                $rec->transaction_count,
                $rec->status,
                $rec->reconciled_by_employee_id ?? 'N/A',
                $rec->reconciled_at ?? 'N/A',
            ]);
        }

        fclose($output);
        exit();
    }

    /**
     * Export audit trail to CSV
     */
    public function exportAuditTrail(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');

        $auditTrails = $this->payment_audit_trail->getByDateRange($startDate, $endDate);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=payment_audit_trail_' . date('Y-m-d_His') . '.csv');

        $output = fopen('php://output', 'w');

        // Write header
        fputcsv($output, [
            'Sale ID',
            'Payment Type',
            'Action',
            'Previous Amount',
            'New Amount',
            'Modified By',
            'Reason',
            'IP Address',
            'Timestamp',
        ]);

        // Write data
        foreach ($auditTrails as $trail) {
            fputcsv($output, [
                $trail->sale_id,
                $trail->payment_type,
                $trail->action,
                $trail->previous_amount ? number_format($trail->previous_amount, 2) : 'N/A',
                $trail->new_amount ? number_format($trail->new_amount, 2) : 'N/A',
                $trail->modified_by_employee_id,
                $trail->reason ?? 'N/A',
                $trail->ip_address ?? 'N/A',
                $trail->created_at,
            ]);
        }

        fclose($output);
        exit();
    }

    /**
     * Export M-Pesa log to CSV
     */
    public function exportMpesa(): void
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');

        $transactions = $this->mpesa_transaction->getByDateRange($startDate, $endDate);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=mpesa_log_' . date('Y-m-d_His') . '.csv');

        $output = fopen('php://output', 'w');

        // Write header
        fputcsv($output, [
            'M-Pesa Reference',
            'Sale ID',
            'Phone Number',
            'Amount',
            'Status',
            'Response Code',
            'Transaction Date',
            'Completed Date',
        ]);

        // Write data
        foreach ($transactions as $tx) {
            fputcsv($output, [
                $tx->mpesa_reference,
                $tx->sale_id ?? 'N/A',
                $tx->phone_number,
                number_format($tx->amount, 2),
                $tx->status,
                $tx->response_code ?? 'N/A',
                $tx->transaction_date,
                $tx->completed_date ?? 'N/A',
            ]);
        }

        fclose($output);
        exit();
    }
}
