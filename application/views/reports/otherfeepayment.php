<style>
    .cell-right {
        text-align: right;
    }

    .payment-summary {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    /* Soft package-type row colors */
    tr.pkg-monthly > td { background-color: #eaf6ff !important; }
    tr.pkg-quarterly > td { background-color: #fff6e8 !important; }
    tr.pkg-yearly > td { background-color: #eefaf0 !important; }
    tr.pkg-once > td { background-color: #f5effa !important; }
    tr.pkg-other > td { background-color: #f3f4f6 !important; }
    tr.pkg-empty > td { background-color: #ffffff !important; color: #adb5bd; }

    .pkg-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 18px;
        margin-top: 8px;
    }
    .pkg-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        color: #6c757d;
    }
    .pkg-legend-swatch {
        width: 14px;
        height: 14px;
        border-radius: 3px;
        border: 1px solid rgba(0,0,0,.08);
        display: inline-block;
    }
    .pkg-legend-swatch.monthly { background: #eaf6ff; }
    .pkg-legend-swatch.quarterly { background: #fff6e8; }
    .pkg-legend-swatch.yearly { background: #eefaf0; }
    .pkg-legend-swatch.once { background: #f5effa; }
</style>
<div class="card-body">
    <div class="row mb-4">
        <div class="col-md-12">
            <h4>Other Fee Payment</h4>
            <p class="text-muted mb-2">Review month-wise other fee and upcoming auto-debits</p>
            <div class="pkg-legend">
                <span class="pkg-legend-item"><span class="pkg-legend-swatch monthly"></span> Monthly</span>
                <span class="pkg-legend-item"><span class="pkg-legend-swatch quarterly"></span> Quarterly</span>
                <span class="pkg-legend-item"><span class="pkg-legend-swatch yearly"></span> Yearly</span>
                <span class="pkg-legend-item"><span class="pkg-legend-swatch once"></span> Once</span>
            </div>
        </div>
    </div>

    <?php if (!empty($other_fee_months)) { ?>
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <?php
                        $total_all_other = 0;
                        $total_all_subtotal = 0;
                        $total_all_gst = 0;
                        $total_all_sum = 0;
                        $total_all_paid = 0;
                        $total_all_balance = 0;
                        $has_pending = false;
                        ?>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Service</th>
                                <th>Type</th>
                                <th class="cell-right">Other Fee</th>
                                <th class="cell-right">Subtotal</th>
                                <th class="cell-right">GST</th>
                                <th class="cell-right">Total</th>
                                <th class="cell-right">Paid</th>
                                <th class="cell-right">Balance</th>
                                <th>Due Date</th>
                                <th>Delay in Days</th>
                                <th class="text-center">Auto Debit Status</th>
                                <th class="text-center">Action / Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($other_fee_months as $row) {
                                $status = $row['status'] ?? 'None';
                                $amount = (float)($row['amount'] ?? 0);
                                $gst = (float)($row['gst'] ?? 0);
                                $total = (float)($row['total'] ?? 0);
                                $is_empty = ($status === 'None' || $amount <= 0);
                                $is_paid = ($status === 'Paid');
                                $is_scheduled = ($status === 'Scheduled' || !empty($row['is_schedule']));
                                $is_due = ($status === 'Due');
                                $is_pending = ($status === 'Pending');

                                $display_paid = $is_paid ? $total : 0;
                                $display_balance = ($is_paid || $is_empty) ? 0 : $total;

                                // Delay days for due/pending only
                                $show_days = 0;
                                if (($is_due || $is_pending) && !empty($row['due_date']) && $row['due_date'] !== '--') {
                                    $due_ts = strtotime(str_replace('/', '-', $row['due_date']));
                                    if ($due_ts) {
                                        $diff = (int)floor((time() - $due_ts) / 86400);
                                        $show_days = $diff > 0 ? $diff : 0;
                                    }
                                }

                                if ($is_pending || $is_due) {
                                    $has_pending = true;
                                }

                                if (!$is_empty && !$is_scheduled) {
                                    $total_all_other += $amount;
                                    $total_all_subtotal += $amount;
                                    $total_all_gst += $gst;
                                    $total_all_sum += $total;
                                    $total_all_paid += $display_paid;
                                    $total_all_balance += $display_balance;
                                }

                                if ($is_paid) {
                                    $status_label = '<span class="badge bg-success">Confirmed</span>';
                                    $paid_fmt = !empty($row['paid_date']) ? $row['paid_date'] : (!empty($row['due_date']) ? $row['due_date'] : '');
                                    $action_date = '<span class="text-success font-weight-bold"><i class="fa fa-check-circle"></i> Confirmed'
                                        . (!empty($paid_fmt) ? '<br><small>' . htmlspecialchars($paid_fmt) . '</small>' : '')
                                        . '</span>';
                                } elseif ($is_scheduled) {
                                    $status_label = '<span class="badge bg-danger">Scheduled</span>';
                                    $action_date = '<span class="text-danger"><i class="fa fa-calendar"></i> Next auto-debit'
                                        . (!empty($row['due_date']) && $row['due_date'] !== '--'
                                            ? '<br><small>' . htmlspecialchars($row['due_date']) . '</small>'
                                            : '')
                                        . '</span>';
                                } elseif ($is_due) {
                                    $status_label = '<span class="badge bg-danger">Due</span>';
                                    $action_date = '<a href="' . base_url('package/') . '" class="text-primary"><i class="fa fa-external-link"></i> Pay from My Package</a>';
                                } elseif ($is_pending) {
                                    $status_label = '<span class="badge bg-warning text-dark">Pending</span>';
                                    $action_date = '<a href="' . base_url('package/') . '" class="text-primary"><i class="fa fa-external-link"></i> Pay from My Package</a>';
                                } else {
                                    $status_label = '--';
                                    $action_date = '--';
                                }

                                $pkg_type = $row['package_type'] ?? '--';
                                $month_label = $row['month'] ?? '';
                                if (!$is_empty && !empty($pkg_type) && $pkg_type !== '--') {
                                    $month_label .= ' <small class="text-muted">(' . htmlspecialchars($pkg_type) . ')</small>';
                                }

                                $pkg_class = 'pkg-empty';
                                if (!$is_empty) {
                                    $pkg_key = strtolower(trim((string)$pkg_type));
                                    if ($pkg_key === 'monthly') {
                                        $pkg_class = 'pkg-monthly';
                                    } elseif ($pkg_key === 'quarterly') {
                                        $pkg_class = 'pkg-quarterly';
                                    } elseif ($pkg_key === 'yearly') {
                                        $pkg_class = 'pkg-yearly';
                                    } elseif ($pkg_key === 'once') {
                                        $pkg_class = 'pkg-once';
                                    } else {
                                        $pkg_class = 'pkg-other';
                                    }
                                }
                            ?>
                                <tr class="<?= $pkg_class; ?>">
                                    <td><?= $month_label; ?></td>
                                    <td><?= (!$is_empty && !empty($row['service']) && $row['service'] !== '--') ? htmlspecialchars($row['service']) : '--'; ?></td>
                                    <td><?= (!$is_empty && !empty($pkg_type) && $pkg_type !== '--') ? htmlspecialchars($pkg_type) : '--'; ?></td>
                                    <td class="cell-right">
                                        <?php if ($amount > 0) { ?>
                                            <span class="text-primary"><?= $this->amount->toDecimal($amount, false); ?></span>
                                        <?php } else { ?>
                                            --
                                        <?php } ?>
                                    </td>
                                    <td class="cell-right"><?= $amount > 0 ? $this->amount->toDecimal($amount, false) : '--'; ?></td>
                                    <td class="cell-right">
                                        <?php if ($gst > 0) { ?>
                                            <span class="<?= $is_paid ? 'text-success' : 'text-info'; ?>"><?= $this->amount->toDecimal($gst, false); ?></span>
                                        <?php } else { ?>
                                            --
                                        <?php } ?>
                                    </td>
                                    <td class="cell-right">
                                        <?php if ($total > 0) { ?>
                                            <strong><?= $this->amount->toDecimal($total, false); ?></strong>
                                        <?php } else { ?>
                                            --
                                        <?php } ?>
                                    </td>
                                    <td class="cell-right">
                                        <?php if ($display_paid > 0) { ?>
                                            <span class="badge bg-success"><?= $this->amount->toDecimal($display_paid, false); ?></span>
                                        <?php } elseif ($is_empty || $is_scheduled) { ?>
                                            --
                                        <?php } else { ?>
                                            <?= $this->amount->toDecimal(0, false); ?>
                                        <?php } ?>
                                    </td>
                                    <td class="cell-right">
                                        <?php if ($is_scheduled) { ?>
                                            <span class="badge bg-danger">Next due</span>
                                        <?php } elseif ($is_empty) { ?>
                                            --
                                        <?php } else { ?>
                                            <strong><?= $this->amount->toDecimal($display_balance, false); ?></strong>
                                        <?php } ?>
                                    </td>
                                    <td><?= (!empty($row['due_date']) && $row['due_date'] !== '--') ? htmlspecialchars($row['due_date']) : '--'; ?></td>
                                    <td>
                                        <?php if ($is_empty || $is_scheduled) { ?>
                                            --
                                        <?php } elseif ($show_days > 0) { ?>
                                            <span class="<?= $is_paid ? 'text-warning' : 'text-danger'; ?> fw-bold"><?= $show_days; ?> days</span>
                                        <?php } else { ?>
                                            0
                                        <?php } ?>
                                    </td>
                                    <td class="text-center"><?= $status_label; ?></td>
                                    <td class="text-center"><?= $action_date; ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <th>Total</th>
                                <th>--</th>
                                <th>--</th>
                                <th class="cell-right"><?= $total_all_other > 0 ? $this->amount->toDecimal($total_all_other, false) : '--'; ?></th>
                                <th class="cell-right"><?= $total_all_subtotal > 0 ? $this->amount->toDecimal($total_all_subtotal, false) : '--'; ?></th>
                                <th class="cell-right"><?= $total_all_gst > 0 ? $this->amount->toDecimal($total_all_gst, false) : '--'; ?></th>
                                <th class="cell-right"><?= $total_all_sum > 0 ? $this->amount->toDecimal($total_all_sum, false) : '--'; ?></th>
                                <th class="cell-right">
                                    <?php if ($total_all_paid > 0) { ?>
                                        <span class="badge bg-success"><?= $this->amount->toDecimal($total_all_paid, false); ?></span>
                                    <?php } else { ?>
                                        --
                                    <?php } ?>
                                </th>
                                <th class="cell-right"><?= $this->amount->toDecimal($total_all_balance, false); ?></th>
                                <th>--</th>
                                <th>0</th>
                                <th></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <?php if (!empty($has_pending)) { ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Pending / due other fees can be paid from
                        <a href="<?= base_url('package/'); ?>" class="alert-link">My Package</a>.
                    </div>
                <?php } else { ?>
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle"></i> All other fee payments are up to date! Upcoming auto-debits are shown as Scheduled.
                    </div>
                <?php } ?>
                <a href="<?= base_url('reports/payment/'); ?>" class="btn btn-primary">Back to Accounting Pay</a>
            </div>
        </div>
    <?php } else { ?>
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> No other fee records found.
                </div>
                <a href="<?= base_url('reports/payment/'); ?>" class="btn btn-primary">Back to Accounting Pay</a>
            </div>
        </div>
    <?php } ?>
</div>
