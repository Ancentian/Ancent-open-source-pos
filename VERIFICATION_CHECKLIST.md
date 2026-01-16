# Payment System Implementation - Verification Checklist

## Pre-Migration Checklist

- [ ] Back up database
- [ ] Verify CI4 application is running
- [ ] Confirm PHP version ^8.1
- [ ] Confirm MySQL/MariaDB is accessible
- [ ] Check disk space (estimate: 10MB for new tables + indexes)

## Running Migrations

```bash
# Navigate to project root
cd /home/ancent/Projects/pos/kids

# Run all pending migrations
php spark migrate

# Expected output:
# [DEBUG] Running all new migrations...
# [INFO] Database (default) migrating...
# [INFO] Migration batch 1 completed.
```

## Post-Migration Verification

### 1. Verify New Tables Created

```sql
-- Connect to your database
mysql -u [username] -p [database_name]

-- List new tables
SHOW TABLES LIKE 'ospos_%payment%';
SHOW TABLES LIKE 'ospos_%mpesa%';

-- Expected result:
-- ospos_mpesa_transactions
-- ospos_payment_audit_trail
-- ospos_payment_reconciliation
```

### 2. Verify Table Structure

```sql
-- Check M-Pesa table
DESC ospos_mpesa_transactions;

-- Expected columns:
-- mpesa_transaction_id, sale_id, mpesa_reference, phone_number,
-- amount, status, response_code, response_message, transaction_date,
-- completed_date, created_at, updated_at

-- Check audit trail table
DESC ospos_payment_audit_trail;

-- Expected columns:
-- audit_id, sale_id, payment_type, action, previous_amount,
-- new_amount, modified_by_employee_id, reason, ip_address,
-- user_agent, created_at

-- Check reconciliation table
DESC ospos_payment_reconciliation;

-- Expected columns:
-- reconciliation_id, reconciliation_date, payment_type, system_total,
-- expected_total, discrepancy_amount, status, transaction_count,
-- reconciled_by_employee_id, reconciliation_notes
```

### 3. Verify Indexes Created

```sql
-- Check sales table indexes
SHOW INDEX FROM ospos_sales;

-- Expected new indexes:
-- idx_sales_payment_type
-- idx_sales_employee_date
-- idx_sales_customer_date
-- idx_sales_sale_time

-- Check sales_payments table indexes
SHOW INDEX FROM ospos_sales_payments;

-- Expected new indexes:
-- idx_payments_type_amount
-- idx_payments_payment_type
```

### 4. Verify Index Performance

```sql
-- Test performance improvement
-- This should now be very fast (< 0.1 seconds)
SELECT * FROM ospos_sales_payments 
WHERE payment_type = 'MPESA' 
LIMIT 10;

-- Check index usage
EXPLAIN SELECT * FROM ospos_sales_payments 
WHERE payment_type = 'MPESA';

-- Should show "idx_payments_payment_type" in "key" column
```

## Code Verification

### 1. Verify Models Exist

```bash
# Check model files
ls -la app/Models/Mpesa_transaction.php
ls -la app/Models/Payment_audit_trail.php
ls -la app/Models/Payment_reconciliation.php

# Expected: All three files exist and are readable
```

### 2. Verify Library Exists

```bash
# Check library file
ls -la app/Libraries/Payment_lib.php

# Expected: File exists and is readable
```

### 3. Verify Controller Exists

```bash
# Check controller file
ls -la app/Controllers/Payments.php

# Expected: File exists and is readable
```

### 4. Verify Views Exist

```bash
# Check view files
ls -la app/Views/payment/reconciliation.php
ls -la app/Views/payment/audit_trail.php
ls -la app/Views/payment/mpesa_log.php

# Expected: All three files exist and are readable
```

### 5. Verify Language Strings

```php
// In a CodeIgniter command or shell
// Verify language strings are loaded
echo lang('Reports.payment_reconciliation');
// Expected: "Payment Reconciliation"

echo lang('Reports.mpesa_transactions');
// Expected: "M-Pesa Transactions"
```

## Functional Testing

### 1. Test M-Pesa Model

```php
// From CodeIgniter tinker or CLI
$model = model('App\Models\Mpesa_transaction');

// Test insert
$id = $model->insert([
    'sale_id' => 1,
    'phone_number' => '+254712345678',
    'amount' => 1000.00,
    'mpesa_reference' => 'TEST123',
    'status' => 'completed'
]);
echo "Inserted ID: $id\n";

// Test query
$transaction = $model->where('mpesa_reference', 'TEST123')->first();
echo "Found: " . json_encode($transaction) . "\n";

// Clean up
$model->delete($id);
echo "Deleted test record\n";
```

### 2. Test Audit Trail Model

```php
$model = model('App\Models\Payment_audit_trail');

// Test insert
$id = $model->insert([
    'sale_id' => 1,
    'payment_type' => 'MPESA',
    'action' => 'added',
    'new_amount' => 1000.00,
    'modified_by_employee_id' => 1
]);
echo "Inserted audit ID: $id\n";

// Test query
$trails = $model->where('sale_id', 1)->findAll();
echo "Found " . count($trails) . " audit entries\n";

// Clean up
$model->delete($id);
```

### 3. Test Reconciliation Model

```php
$model = model('App\Models\Payment_reconciliation');

// Test insert
$id = $model->insert([
    'reconciliation_date' => date('Y-m-d'),
    'payment_type' => 'MPESA',
    'system_total' => 5000.00,
    'discrepancy_amount' => 0.00,
    'status' => 'pending',
    'transaction_count' => 5
]);
echo "Inserted reconciliation ID: $id\n";

// Test query
$recon = $model->find($id);
echo "Found: " . json_encode($recon) . "\n";

// Clean up
$model->delete($id);
```

### 4. Test Payment_lib Service

```php
use App\Libraries\Payment_lib;

$lib = new Payment_lib();

// Test M-Pesa logging
$mpesa_id = $lib->logMpesaTransaction(
    saleId: 1,
    phoneNumber: '+254712345678',
    amount: 2500.00,
    mpesaReference: 'SVC123',
    status: 'pending'
);
echo "M-Pesa logged: $mpesa_id\n";

// Test audit trail
$audit_id = $lib->logPaymentAdded(
    saleId: 1,
    paymentType: 'MPESA',
    amount: 2500.00,
    employeeId: 1,
    reason: 'Test payment'
);
echo "Audit logged: $audit_id\n";

// Test reconciliation
$recon_id = $lib->reconcilePayments(
    date: date('Y-m-d'),
    paymentType: 'MPESA',
    systemTotal: 2500.00,
    transactionCount: 1,
    expectedTotal: 2500.00,
    notes: 'Test reconciliation'
);
echo "Reconciliation created: $recon_id\n";
```

## Web Interface Testing

### 1. Access Payment Reports

```bash
# Visit in browser
http://your-app.local/payments/reconciliation
http://your-app.local/payments/auditTrail
http://your-app.local/payments/mpesaLog

# Expected: Dashboard loads with filters and empty data
```

### 2. Test Report Filters

- [ ] Date range filter works
- [ ] Payment type filter works
- [ ] Status filter works
- [ ] Results update correctly

### 3. Test Export Functions

```bash
# Test CSV exports
http://your-app.local/payments/exportReconciliation
http://your-app.local/payments/exportAuditTrail
http://your-app.local/payments/exportMpesa

# Expected: CSV files download to browser
```

## Performance Testing

### 1. Test Query Performance

```sql
-- Measure query time
SET @start = NOW(6);

SELECT * FROM ospos_sales_payments 
WHERE payment_type = 'MPESA' 
AND sale_id IN (
    SELECT sale_id FROM ospos_sales 
    WHERE sale_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
);

SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL TIMESTAMPDIFF(MICROSECOND, @start, NOW(6)) MICROSECOND), '%i:%s.%f');

-- Expected: Less than 0.1 seconds
```

### 2. Load Test (Optional)

```bash
# Create test data
for i in {1..1000}; do
  mysql -e "INSERT INTO ospos_mpesa_transactions 
    (sale_id, phone_number, amount, status) 
    VALUES ($i, '+254712345678', 1000.00, 'completed');"
done

# Test query speed with large dataset
time mysql -e "SELECT COUNT(*) FROM ospos_mpesa_transactions WHERE status = 'completed';"

# Should still be fast (< 0.1 seconds)
```

## Troubleshooting Checklist

### Issue: Tables not created
- [ ] Check `writable/logs/` for error messages
- [ ] Verify database permissions
- [ ] Confirm MySQL connection details
- [ ] Try running individual migrations:
  ```bash
  php spark migrate --name=complete_optimization_indices
  ```

### Issue: Models not loading
- [ ] Verify namespace spelling (App\Models)
- [ ] Check file locations and naming
- [ ] Clear CI4 cache:
  ```bash
  php spark cache:clear
  ```

### Issue: Routes not working
- [ ] Verify routes file (routes/web.php or routes/api.php)
- [ ] Add routes if using traditional routing
- [ ] Check controller exists and is readable

### Issue: Views not rendering
- [ ] Verify view paths
- [ ] Check language file has required strings
- [ ] Verify user has `reports_sales` permission

### Issue: Slow queries
- [ ] Run ANALYZE TABLE:
  ```sql
  ANALYZE TABLE ospos_sales;
  ANALYZE TABLE ospos_sales_payments;
  ```
- [ ] Verify indexes were created
- [ ] Check MySQL query cache settings

## Data Integrity Checks

```sql
-- Verify referential integrity
-- Check no orphaned payment audit records
SELECT a.* FROM ospos_payment_audit_trail a
LEFT JOIN ospos_sales s ON a.sale_id = s.sale_id
WHERE s.sale_id IS NULL;

-- Should return empty result

-- Check no orphaned mpesa records
SELECT m.* FROM ospos_mpesa_transactions m
LEFT JOIN ospos_sales s ON m.sale_id = s.sale_id
WHERE m.sale_id IS NOT NULL AND s.sale_id IS NULL;

-- Should return empty result
```

## Final Verification Script

```bash
#!/bin/bash
# Run in project root directory

echo "=== Payment System Verification ==="
echo ""

echo "1. Checking migrations..."
php spark migrate --version
echo "✓ CodeIgniter running"

echo ""
echo "2. Checking tables..."
mysql -e "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.TABLES 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN 
  ('ospos_mpesa_transactions', 'ospos_payment_audit_trail', 'ospos_payment_reconciliation');"

echo ""
echo "3. Checking files..."
[ -f "app/Models/Mpesa_transaction.php" ] && echo "✓ Mpesa_transaction model" || echo "✗ Missing Mpesa_transaction"
[ -f "app/Models/Payment_audit_trail.php" ] && echo "✓ Payment_audit_trail model" || echo "✗ Missing Payment_audit_trail"
[ -f "app/Models/Payment_reconciliation.php" ] && echo "✓ Payment_reconciliation model" || echo "✗ Missing Payment_reconciliation"
[ -f "app/Libraries/Payment_lib.php" ] && echo "✓ Payment_lib library" || echo "✗ Missing Payment_lib"
[ -f "app/Controllers/Payments.php" ] && echo "✓ Payments controller" || echo "✗ Missing Payments controller"

echo ""
echo "=== Verification Complete ==="
```

## Sign-Off Checklist

- [ ] All tables created successfully
- [ ] All indexes created successfully
- [ ] All models functional
- [ ] Library loads without errors
- [ ] Controller responds to requests
- [ ] Views render correctly
- [ ] Language strings display
- [ ] Reports generate data
- [ ] CSV exports work
- [ ] Performance is improved
- [ ] No errors in logs

## Next Steps After Verification

1. **Integrate into Sales Controller**
   - Add Payment_lib injection
   - Add logging calls for payments

2. **Set Up Scheduled Jobs**
   - Daily reconciliation command
   - M-Pesa status check command

3. **Configure Permissions**
   - Ensure staff have `reports_sales` permission
   - Set up reconciliation approval workflow

4. **Train Staff**
   - Show how to access reports
   - Explain reconciliation process
   - Document M-Pesa payment flow

---

**Verification Date:** [Your Date]  
**Verified By:** [Your Name]  
**Status:** ✅ Ready for Production
