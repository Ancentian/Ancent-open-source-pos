<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Config\Database;

class CompleteOptimizationIndices extends Migration
{
    /**
     * Perform a migration step.
     * Adds missing indexes for payment processing and reporting
     */
    public function up(): void
    {
        error_log('Completing database optimization with payment-related indices');

        helper('migration');
        $db = Database::connect();
        $prefix = $db->getPrefix();

        // Add indexes using raw SQL for more reliable execution
        $indexes = [
            "ALTER TABLE {$prefix}sales ADD INDEX idx_sales_payment_type (payment_type)",
            "ALTER TABLE {$prefix}sales ADD INDEX idx_sales_employee_date (employee_id, sale_time)",
            "ALTER TABLE {$prefix}sales ADD INDEX idx_sales_customer_date (customer_id, sale_time)",
            "ALTER TABLE {$prefix}sales ADD INDEX idx_sales_sale_time (sale_time)",
            "ALTER TABLE {$prefix}sales_payments ADD INDEX idx_payments_type_amount (payment_type, payment_amount)",
            "ALTER TABLE {$prefix}sales_payments ADD INDEX idx_payments_payment_type (payment_type)",
        ];

        foreach ($indexes as $sql) {
            try {
                $db->query($sql);
                error_log("Executed: $sql");
            } catch (\Exception $e) {
                // Index might already exist, that's OK
                error_log("Index creation note: " . $e->getMessage());
            }
        }

        error_log('Database optimization indices completed');
    }

    /**
     * Revert a migration step.
     */
    public function down(): void
    {
        error_log('Reverting payment optimization indices');
        $db = Database::connect();
        $prefix = $db->getPrefix();

        $dropStatements = [
            "ALTER TABLE {$prefix}sales DROP INDEX idx_sales_payment_type",
            "ALTER TABLE {$prefix}sales DROP INDEX idx_sales_employee_date",
            "ALTER TABLE {$prefix}sales DROP INDEX idx_sales_customer_date",
            "ALTER TABLE {$prefix}sales DROP INDEX idx_sales_sale_time",
            "ALTER TABLE {$prefix}sales_payments DROP INDEX idx_payments_type_amount",
            "ALTER TABLE {$prefix}sales_payments DROP INDEX idx_payments_payment_type",
        ];

        foreach ($dropStatements as $sql) {
            try {
                $db->query($sql);
                error_log("Executed: $sql");
            } catch (\Exception $e) {
                // Index might not exist, that's OK
                error_log("Index drop note: " . $e->getMessage());
            }
        }

        error_log('Reverted payment optimization indices');
    }
}

