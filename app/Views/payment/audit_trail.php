<?php
/**
 * @var array $audit_trails
 * @var array $summary_by_action
 * @var array $summary_by_employee
 * @var array $summary_by_type
 * @var string $start_date
 * @var string $end_date
 * @var string $payment_type
 * @var string $action
 * @var string $employee_id
 */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<div id="page_title"><?= lang('Reports.audit_trail') ?></div>
<div id="page_subtitle"><?= lang('Reports.payment_changes') . ' - ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date)) ?></div>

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
        <div class="form-group" style="margin-right: 15px;">
            <label><?= lang('Common.action') ?></label>
            <select name="action" class="form-control" style="margin-left: 5px;">
                <option value="">All Actions</option>
                <option value="added" <?= $action === 'added' ? 'selected' : '' ?>>Added</option>
                <option value="updated" <?= $action === 'updated' ? 'selected' : '' ?>>Updated</option>
                <option value="deleted" <?= $action === 'deleted' ? 'selected' : '' ?>>Deleted</option>
                <option value="reconciled" <?= $action === 'reconciled' ? 'selected' : '' ?>>Reconciled</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="glyphicon glyphicon-filter"></i> <?= lang('Common.filter') ?></button>
        <a href="<?= site_url('payments/exportAuditTrail?start_date=' . $start_date . '&end_date=' . $end_date . '&payment_type=' . $payment_type . '&action=' . $action) ?>" class="btn btn-success" style="margin-left: 10px;">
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
                    <span class="glyphicon glyphicon-list-alt"></span>
                    <?= lang('Reports.total_changes') ?>
                </h4>
            </div>
            <div class="panel-body" style="text-align: center; font-size: 28px; font-weight: bold; color: #0275d8; padding: 20px;">
                <?= count($audit_trails) ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-tasks"></span>
                    <?= lang('Reports.by_action') ?>
                </h4>
            </div>
            <div class="panel-body">
                <ul style="list-style: none; padding: 0; font-size: 13px;">
                    <?php foreach ($summary_by_action as $summary): ?>
                        <li style="padding: 3px 0;"><strong><?= ucfirst($summary['action']) ?>:</strong> <span class="badge badge-primary"><?= $summary['total_actions'] ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-credit"></span>
                    <?= lang('Reports.by_payment_type') ?>
                </h4>
            </div>
            <div class="panel-body">
                <ul style="list-style: none; padding: 0; font-size: 13px;">
                    <?php foreach ($summary_by_type as $summary): ?>
                        <li style="padding: 3px 0;"><strong><?= $summary['payment_type'] ?>:</strong> <span class="badge badge-warning"><?= $summary['total_changes'] ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <span class="glyphicon glyphicon-user"></span>
                    <?= lang('Reports.by_employee') ?>
                </h4>
            </div>
            <div class="panel-body">
                <ul style="list-style: none; padding: 0; font-size: 12px;">
                    <?php foreach (array_slice($summary_by_employee, 0, 5) as $summary): ?>
                        <li style="padding: 2px 0;"><strong>Emp #<?= $summary['modified_by_employee_id'] ?>:</strong> <span class="badge badge-success"><?= $summary['total_changes'] ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Audit Trail Table -->
<div id="table_holder">
    <table id="table"></table>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        <?= view('partial/bootstrap_tables_locale') ?>

        // Main Audit Trail Table
        $('#table')
            .addClass("table-striped")
            .addClass("table-bordered")
            .bootstrapTable({
                columns: [
                    { field: 'created_at', title: '<?= lang("Common.timestamp") ?>', sortable: true, width: '15%' },
                    { field: 'sale_id', title: '<?= lang("Sales.sale") ?>', sortable: true, align: 'center', width: '10%' },
                    { field: 'payment_type', title: '<?= lang("Sales.payment_type") ?>', sortable: true, width: '12%' },
                    { field: 'action', title: '<?= lang("Common.action") ?>', sortable: true, align: 'center', width: '10%', formatter: function(value) { var labelClass = value === 'added' ? 'success' : (value === 'updated' ? 'info' : (value === 'deleted' ? 'danger' : 'warning')); return '<span class="label label-' + labelClass + '">' + value.charAt(0).toUpperCase() + value.slice(1) + '</span>'; } },
                    { field: 'previous_amount', title: '<?= lang("Reports.previous_amount") ?>', sortable: true, align: 'right', width: '12%', formatter: function(value) { return value ? parseFloat(value).toFixed(2) : '-'; } },
                    { field: 'new_amount', title: '<?= lang("Reports.new_amount") ?>', sortable: true, align: 'right', width: '12%', formatter: function(value) { return value ? parseFloat(value).toFixed(2) : '-'; } },
                    { field: 'modified_by_employee_id', title: '<?= lang("Reports.modified_by") ?>', sortable: true, align: 'center', width: '10%' },
                    { field: 'reason', title: '<?= lang("Reports.reason") ?>', sortable: true, width: '15%', formatter: function(value) { return value ? value.substring(0, 30) + (value.length > 30 ? '...' : '') : 'N/A'; } }
                ],
                data: <?= json_encode($audit_trails) ?>,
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
