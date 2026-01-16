<?php
/**
 * @var array $transactions
 * @var array $statistics
 * @var string $start_date
 * @var string $end_date
 * @var string $status
 */
?>

<?= view('partial/header') ?>

<div id="page_title"><?= lang('Reports.mpesa_transactions') ?></div>
<div id="page_subtitle">
    <?php if (!empty($start_date) || !empty($end_date)): ?>
        <?php 
            $start_label = !empty($start_date) ? date('M d, Y', strtotime($start_date)) : lang('Reports.start_date');
            $end_label = !empty($end_date) ? date('M d, Y', strtotime($end_date)) : lang('Reports.end_date');
        ?>
        <?= $start_label ?> - <?= $end_label ?>
    <?php else: ?>
        <?= lang('Reports.all_transactions') ?>
    <?php endif; ?>
</div>

<!-- Filter Section -->
<div class="panel panel-default">
    <div class="panel-heading"><?= lang('Common.filter') ?></div>
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label><?= lang('Reports.start_date') ?></label>
                <input type="date" name="start_date" value="<?= $start_date ?>" class="form-control">
            </div>
            <div class="form-group">
                <label><?= lang('Reports.end_date') ?></label>
                <input type="date" name="end_date" value="<?= $end_date ?>" class="form-control">
            </div>
            <div class="form-group">
                <label><?= lang('Common.status') ?></label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="timeout" <?= $status === 'timeout' ? 'selected' : '' ?>>Timeout</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= lang('Common.filter') ?></button>
            <a href="<?= base_url('payments/mpesaLog') ?>" class="btn btn-default"><i class="fa fa-refresh"></i> <?= lang('Common.reset') ?></a>
        </form>
    </div>
</div>

<!-- Summary Statistics -->
<div class="row">
    <div class="col-md-3">
        <div class="panel panel-info">
            <div class="panel-heading">
                <i class="fa fa-exchange"></i> <?= lang('Reports.total_transactions') ?>
            </div>
            <div class="panel-body">
                <div style="font-size: 24px; font-weight: bold; color: #17a2b8;">
                    <?= $statistics['total_transactions'] ?? 0 ?>
                </div>
                <div style="font-size: 13px; color: #666; margin-top: 5px;">
                    KES <?= number_format(
                        array_sum(array_column($transactions ?? [], 'amount')), 
                        2
                    ) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-heading">
                <i class="fa fa-check-circle"></i> <?= lang('Reports.completed') ?>
            </div>
            <div class="panel-body">
                <div style="font-size: 24px; font-weight: bold; color: #5cb85c;">
                    <?= $statistics['completed_transactions'] ?? 0 ?>
                </div>
                <div style="font-size: 13px; color: #5cb85c; margin-top: 5px;">
                    KES <?= number_format($statistics['total_completed_amount'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <i class="fa fa-clock-o"></i> <?= lang('Reports.pending') ?>
            </div>
            <div class="panel-body">
                <div style="font-size: 24px; font-weight: bold; color: #f0ad4e;">
                    <?= $statistics['pending_transactions'] ?? 0 ?>
                </div>
                <div style="font-size: 13px; color: #f0ad4e; margin-top: 5px;">
                    KES <?= number_format($statistics['total_pending_amount'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-danger">
            <div class="panel-heading">
                <i class="fa fa-times-circle"></i> <?= lang('Reports.failed') ?>
            </div>
            <div class="panel-body">
                <div style="font-size: 24px; font-weight: bold; color: #d9534f;">
                    <?= $statistics['failed_transactions'] ?? 0 ?>
                </div>
                <div style="font-size: 13px; color: #d9534f; margin-top: 5px;">
                    KES <?= number_format($statistics['total_failed_amount'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transactions Table -->
<div class="panel panel-default">
    <div class="panel-heading">
        <?= lang('Reports.transaction_details') ?>
        <a href="<?= base_url('payments/exportMpesa?start_date=' . $start_date . '&end_date=' . $end_date) ?>" class="btn btn-sm btn-default pull-right">
            <i class="fa fa-download"></i> <?= lang('Common.export_csv') ?>
        </a>
    </div>
    <div class="panel-body">
        <table 
            id="table"
            class="table table-striped table-hover"
            data-toggle="table"
            data-pagination="true"
            data-page-size="25"
            data-search="true">
            <thead>
                <tr>
                    <th data-field="mpesa_reference" data-sortable="true"><?= lang('Reports.mpesa_reference') ?></th>
                    <th data-field="sale_id" data-sortable="true"><?= lang('Sales.sale') ?></th>
                    <th data-field="phone_number" data-sortable="true"><?= lang('Reports.phone_number') ?></th>
                    <th data-field="amount" data-sortable="true" data-formatter="amountFormatter"><?= lang('Sales.amount_due') ?></th>
                    <th data-field="status" data-sortable="true" data-formatter="statusFormatter"><?= lang('Common.status') ?></th>
                    <th data-field="response_code" data-sortable="true"><?= lang('Reports.response_code') ?></th>
                    <th data-field="transaction_date" data-sortable="true" data-formatter="dateFormatter"><?= lang('Reports.transaction_date') ?></th>
                    <th data-field="completed_date" data-sortable="true" data-formatter="dateFormatter"><?= lang('Reports.completed_date') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transactions)): ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><?= htmlspecialchars($tx->mpesa_reference ?? '') ?></td>
                            <td><?= htmlspecialchars($tx->sale_id ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($tx->phone_number ?? '') ?></td>
                            <td><?= number_format($tx->amount, 2) ?></td>
                            <td>
                                <?php
                                    $status_class = $tx->status === 'completed' ? 'label-success' : 
                                                   ($tx->status === 'pending' ? 'label-warning' : 'label-danger');
                                ?>
                                <span class="label <?= $status_class ?>"><?= ucfirst($tx->status ?? 'unknown') ?></span>
                            </td>
                            <td><?= htmlspecialchars($tx->response_code ?? '-') ?></td>
                            <td><?= !empty($tx->transaction_date) ? date('M d, Y H:i', strtotime($tx->transaction_date)) : '-' ?></td>
                            <td><?= !empty($tx->completed_date) ? date('M d, Y H:i', strtotime($tx->completed_date)) : 'Pending' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center"><?= lang('Common.no_data') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script type="text/javascript">
    function amountFormatter(value) {
        return 'KES ' + parseFloat(value).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
    
    function statusFormatter(value) {
        var statusClass = value === 'completed' ? 'label-success' : 
                         (value === 'pending' ? 'label-warning' : 'label-danger');
        return '<span class="label ' + statusClass + '">' + (value || 'Unknown').toUpperCase() + '</span>';
    }
    
    function dateFormatter(value) {
        if (!value) return 'Pending';
        var date = new Date(value);
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    $(document).ready(function() {
        $('#table')
            .addClass("table-striped")
            .addClass("table-bordered")
            .bootstrapTable({
                striped: true,
                pagination: true,
                pageSize: 25,
                pageList: [10, 25, 50, 100],
                search: true,
                showColumns: true,
                showRefresh: true,
                toolbar: '#toolbar'
            });
    });
</script>

<?= view('partial/footer') ?>
