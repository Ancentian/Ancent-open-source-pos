<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentAuditTrail extends Migration
{
    /**
     * Perform a migration step.
     * Creates table for tracking payment changes and audit trail
     */
    public function up(): void
    {
        $this->forge->addField([
            'audit_id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sale_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'comment'    => 'Link to sales table',
            ],
            'payment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'comment'    => 'Payment method used',
            ],
            'action' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'comment'    => 'added, updated, deleted, reconciled',
            ],
            'previous_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
                'comment'    => 'Previous payment amount (for updates)',
            ],
            'new_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
                'comment'    => 'New payment amount',
            ],
            'previous_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'comment'    => 'Previous payment status',
            ],
            'new_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'comment'    => 'New payment status',
            ],
            'modified_by_employee_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'comment'    => 'Employee who made the change',
            ],
            'reason' => [
                'type'       => 'TEXT',
                'null'       => true,
                'comment'    => 'Reason for change',
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'comment'    => 'IP address of the modifier',
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'comment'    => 'Browser user agent',
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'null'    => false,
            ],
        ]);

        $this->forge->addKey('audit_id', true);
        $this->forge->addKey('sale_id');
        $this->forge->addKey('payment_type');
        $this->forge->addKey('action');
        $this->forge->addKey('modified_by_employee_id');
        $this->forge->addKey('created_at');
        $this->forge->addKey(['sale_id', 'created_at']);
        $this->forge->addKey(['payment_type', 'created_at']);
        $this->forge->createTable('payment_audit_trail', true);

        error_log('Created payment_audit_trail table');
    }

    /**
     * Revert a migration step.
     */
    public function down(): void
    {
        $this->forge->dropTable('ospos_payment_audit_trail', true);
    }
}
