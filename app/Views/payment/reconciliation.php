<?php
/**
 * @var array $reconciliations
 * @var array $summary
 * @var array $summary_by_type
 * @var array $discrepancies
 * @var string $start_date
 * @var string $end_date
 * @var string $payment_type
 */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<div id="page_title"><?= lang('Reports.payment_reconciliation') ?></div>
<div id="page_subtitle"><?= lang('Reports.reconciliation_summary') . ' - ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date)) ?></div>

<!-- Filter Section -->
<div style="margin: 20px 0; padding: 15px; background: #f5f5f5; border-radius: 4px;">
    <form method="get" class="form-inline">
        <div class="form-group" style="margin-right: 15px;">
            <label><?= lang('Reports.start_date') ?></label>
            <input type="date" name="start_date" value="<?= $start_date ?>" class="form-control" style="margin-left: 5px;">
        </div>
        <div class="form-group" style="margin-right: 15px;">
            <label><?= lang('Reports.end_date') ?></label>
            <input type="date" name="end_date" value="<?= $end_date ?>" class="form-control" style="margin-left: 5px;">
        </div>
        <div class="form-group" style="margin-right: 15px;">
            <label><?= lang('Sales.payment_type') ?></label>
            <input type="text" name="payment_type" value="<?= $payment_type ?>" class="form-control" style="margin-left: 5px;" placeholder="All types">
        </div>
        <button type="submit" class="btn btn-primary"><i class="glyphicon glyphicon-filter"></i> <?= lang('Common.filter') ?></button>
        <a href="<?= site_url('payments/exportReconciliation?start_date=' . $start_date . '&end_date=' . $end_date . '&payment_type=' . $payment_type) ?>" class="btn btn-success" style="margin-left: 10px;">
            <i class="glyphicon glyphicon-download"></i> <?= lang('Common.export') ?>
        </a>
    </form>
</div>

<!-- Summary Cards -->
<div class="row" style="margin-bottom: 20px;">
    <div class="col-md-3">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-folder-open"></span>
                    <?= lang('Reports.total_reconciliations') ?>
                </h4>
            </div>
            <div class="panel-body" style="text-align: center; font-size: 28px; font-weight: bold; color: #0275d8; padding: 20px;">
                <?= $summary['total_reconciliations'] ?? 0 ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-ok-circle"></span>
                    <?= lang('Reports.reconciled') ?>
                </h4>
            </div>
            <div class="panel-body" style="text-align: center; font-size: 28px; font-weight: bold; color: #28a745; padding: 20px;">
                <?= $summary['reconciled_count'] ?? 0 ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-time"></span>
                    <?= lang('Reports.pending') ?>
                </h4>
            </div>
            <div class="panel-body" style="text-align: center; font-size: 28px; font-weight: bold; color: #ffc107; padding: 20px;">
                <?= $summary['pending_count'] ?? 0 ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-danger">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-alert"></span>
                    <?= lang('Reports.discrepancies') ?>
                </h4>
            </div>
            <div class="panel-body" style="text-align: center; font-size: 28px; font-weight: bold; color: #dc3545; padding: 20px;">
                <?= $summary['discrepancy_count'] ?? 0 ?>
            </div>
        </div>
    </div>
</div>

<!-- Summary by Payment Type -->
<div style="margin-bottom: 20px;">
    <h4><?= lang('Reports.summary_by_payment_type') ?></h4>
    <div id="type_table_holder">
        <table id="type_table"></table>
    </div>
</div>

<!-- Detailed Reconciliation Table -->
<div id="table_holder">
    <table id="table"></table>
</div>

<!-- Summary Information -->
<div id="report_summary">
    <div class="summary_row">
        <strong><?= lang('Reports.total_discrepancy_amount') ?>:</strong>
        <span class="<?= ($summary['total_discrepancy'] ?? 0) < 0.01 ? 'text-success' : 'text-danger' ?>">
            <?= to_currency($summary['total_discrepancy'] ?? 0) ?>
        </span>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        <?= view('partial/bootstrap_tables_locale') ?>

        // Summary by Type Table
        $('#type_table')
            .addClass("table-striped")
            .addClass("table-bordered")
            .bootstrapTable({
                columns: [
                    { field: 'payment_type', title: '<?= lang("Sales.payment_type") ?>', sortable: true },
                    { field: 'reconciliation_count', title: '<?= lang("Common.count") ?>', sortable: true, align: 'right' },
                    { field: 'total_system', title: '<?= lang("Common.total") ?> System', sortable: true, align: 'right', formatter: function(value) { return (value || 0).toFixed(2); } },
                    { field: 'total_expected', title: '<?= lang("Common.total") ?> Expected', sortable: true, align: 'right', formatter: function(value) { return value ? value.toFixed(2) : 'N/A'; } },
                    { field: 'total_discrepancy', title: '<?= lang("Reports.discrepancy") ?>', sortable: true, align: 'right', formatter: function(value) { return '<span class="' + (Math.abs(value || 0) < 0.01 ? 'text-success' : 'text-danger') + '">' + (value || 0).toFixed(2) + '</span>'; } }
                ],
                data: <?= json_encode($summary_by_type) ?>,
                pagination: false,
                search: false,
                sortable: true,
                showColumns: false,
                iconSize: 'sm'
            });

        // Main Reconciliation Table
        $('#table')
            .addClass("table-striped")
            .addClass("table-bordered")
            .bootstrapTable({
                columns: [
                    { field: 'reconciliation_date', title: '<?= lang("Reports.reconciliation_date") ?>', sortable: true, width: '12%' },
                    { field: 'payment_type', title: '<?= lang("Sales.payment_type") ?>', sortable: true, width: '12%' },
                    { field: 'system_total', title: '<?= lang("Reports.system_total") ?>', sortable: true, align: 'right', width: '12%', formatter: function(value) { return (value || 0).toFixed(2); } },
                    { field: 'expected_total', title: '<?= lang("Reports.expected_total") ?>', sortable: true, align: 'right', width: '12%', formatter: function(value) { return value ? value.toFixed(2) : 'N/A'; } },
                    { field: 'discrepancy_amount', title: '<?= lang("Reports.discrepancy") ?>', sortable: true, align: 'right', width: '12%', formatter: function(value) { return '<span class="' + (Math.abs(value || 0) < 0.01 ? 'text-success' : 'text-danger') + '">' + (value || 0).toFixed(2) + '</span>'; } },
                    { field: 'transaction_count', title: '<?= lang("Common.count") ?>', sortable: true, align: 'center', width: '8%' },
                    { field: 'status', title: '<?= lang("Common.status") ?>', sortable: true, align: 'center', width: '12%', formatter: function(value) { var labelClass = value === 'reconciled' ? 'success' : (value === 'discrepancy' ? 'danger' : 'warning'); return '<span class="label label-' + labelClass + '">' + value.charAt(0).toUpperCase() + value.slice(1) + '</span>'; } },
                    { field: 'reconciled_by_employee_id', title: '<?= lang("Reports.reconciled_by") ?>', sortable: true, align: 'center', width: '12%', formatter: function(value) { return value || '<em>Pending</em>'; } }
                ],
                data: <?= json_encode($reconciliations) ?>,
                stickyHeader: true,
                pageSize: 25,
                pagination: true,
                sortable: true,
                showColumns: true,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['json', 'xml', 'csv', 'txt', 'excel'],
                search: true,
                iconSize: 'sm',
                paginationVAlign: 'bottom',
                escape: true
            });
    });
</script>

<?= view('partial/footer') ?>
