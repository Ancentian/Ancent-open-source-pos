<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMpesaTransactionLog extends Migration
{
    /**
     * Perform a migration step.
     * Creates table for tracking M-Pesa transactions
     */
    public function up(): void
    {
        $this->forge->addField([
            'mpesa_transaction_id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sale_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Link to sales table',
            ],
            'mpesa_reference' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'unique'     => true,
                'comment'    => 'M-Pesa transaction reference code',
            ],
            'phone_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'comment'    => 'Customer phone number for M-Pesa',
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'comment'    => 'Transaction amount',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
                'comment'    => 'pending, completed, failed, timeout',
            ],
            'response_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'comment'    => 'M-Pesa API response code',
            ],
            'response_message' => [
                'type'       => 'TEXT',
                'null'       => true,
                'comment'    => 'M-Pesa API response message',
            ],
            'transaction_date' => [
                'type'    => 'DATETIME',
                'null'    => false,
            ],
            'completed_date' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'null'    => false,
            ],
            'updated_at' => [
                'type'    => 'DATETIME',
                'null'    => false,
            ],
        ]);

        $this->forge->addKey('mpesa_transaction_id', true);
        $this->forge->addKey('sale_id');
        // mpesa_reference is already marked as unique in field definition
        $this->forge->addKey('phone_number');
        $this->forge->addKey('status');
        $this->forge->addKey('transaction_date');
        $this->forge->addKey(['status', 'transaction_date']);
        $this->forge->createTable('mpesa_transactions', true);

        error_log('Created mpesa_transactions table');
    }

    /**
     * Revert a migration step.
     */
    public function down(): void
    {
        $this->forge->dropTable('ospos_mpesa_transactions', true);
    }
}
