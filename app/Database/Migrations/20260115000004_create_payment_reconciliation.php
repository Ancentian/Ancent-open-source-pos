<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentReconciliation extends Migration
{
    /**
     * Perform a migration step.
     * Creates table for payment reconciliation tracking
     */
    public function up(): void
    {
        $this->forge->addField([
            'reconciliation_id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'reconciliation_date' => [
                'type'    => 'DATE',
                'comment' => 'Date of reconciliation',
            ],
            'payment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'comment'    => 'Payment method',
            ],
            'system_total' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'comment'    => 'Total from POS system',
            ],
            'expected_total' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
                'comment'    => 'Expected total from external source',
            ],
            'discrepancy_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'comment'    => 'Difference between system and expected',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
                'comment'    => 'pending, reconciled, discrepancy, resolved',
            ],
            'transaction_count' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'comment'    => 'Number of transactions for this payment type',
            ],
            'reconciled_by_employee_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Employee who reconciled',
            ],
            'reconciliation_notes' => [
                'type'       => 'TEXT',
                'null'       => true,
                'comment'    => 'Notes about reconciliation',
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'null'    => false,
            ],
            'reconciled_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('reconciliation_id', true);
        $this->forge->addKey('reconciliation_date');
        $this->forge->addKey('payment_type');
        $this->forge->addKey('status');
        $this->forge->addKey(['reconciliation_date', 'payment_type']);
        $this->forge->addKey(['status', 'reconciliation_date']);
        $this->forge->createTable('payment_reconciliation', true);

        error_log('Created payment_reconciliation table');
    }

    /**
     * Revert a migration step.
     */
    public function down(): void
    {
        $this->forge->dropTable('ospos_payment_reconciliation', true);
    }
}
