<?php
// printable job card / receipt for one service record
require 'includes/init.php';
$user = require_login();

$records = read_json('services');
$i = find_index($records, $_GET['id'] ?? '');
if ($i === null) {
    flash('Record not found.', 'error');
    redirect('index.php');
}

$r = $records[$i];
$cost = calculate_cost($r);
?>
<!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
    <meta charset="UTF-8">
    <title><?= e($r['record_no']) ?> - Service Receipt</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" href="assets/logo.svg">
</head>
<body class="print-page">

<div class="print-actions">
    <a href="service.php?id=<?= e($r['id']) ?>" class="btn btn-light">Back</a>
    <button class="btn" onclick="window.print()">Print</button>
</div>

<div class="receipt">
    <div class="receipt-head">
        <div class="brand">
            <img src="assets/logo.svg" alt="" width="40" height="40">
            <div>
                <strong><?= APP_NAME ?></strong>
                <span>Car Repair &amp; Maintenance</span>
            </div>
        </div>
        <div class="receipt-no">
            <strong>SERVICE RECEIPT</strong>
            <span><?= e($r['record_no']) ?></span>
            <span>Tracking: <?= e($r['tracking_code']) ?></span>
        </div>
    </div>

    <table class="receipt-info">
        <tr>
            <td>
                <h4>Customer</h4>
                <?= e($r['customer_name']) ?><br>
                <?= e($r['phone']) ?><br>
                <?= e($r['email']) ?>
            </td>
            <td>
                <h4>Vehicle</h4>
                <?= e($r['plate']) ?> - <?= e($r['brand'] . ' ' . $r['model']) ?><br>
                VIN: <?= e($r['serial_no']) ?><br>
                Km: <?= number_format($r['km']) ?>
            </td>
            <td>
                <h4>Service</h4>
                Received: <?= show_date($r['created_at']) ?><br>
                Status: <?= status_label($r['status']) ?><br>
                Technician: <?= e(user_name($r['technician_id'])) ?>
            </td>
        </tr>
    </table>

    <p><b>Complaint:</b> <?= e($r['complaint']) ?></p>

    <table class="table receipt-items">
        <thead>
        <tr><th>Description</th><th class="right">Qty / Hours</th><th class="right">Unit Price</th><th class="right">Amount</th></tr>
        </thead>
        <tbody>
        <?php foreach ($r['parts'] as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td class="right"><?= $p['qty'] ?></td>
                <td class="right"><?= money($p['unit_price']) ?></td>
                <td class="right"><?= money($p['qty'] * $p['unit_price']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php foreach ($r['labor'] as $l): ?>
            <tr>
                <td>Labor: <?= e($l['description']) ?></td>
                <td class="right"><?= $l['hours'] ?> h</td>
                <td class="right"><?= money($l['rate']) ?></td>
                <td class="right"><?= money($l['hours'] * $l['rate']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$r['parts'] && !$r['labor']): ?>
            <tr><td colspan="4" class="empty">No parts or labor added yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <table class="table totals">
        <tr><td>Parts</td><td class="right"><?= money($cost['parts']) ?></td></tr>
        <tr><td>Labor</td><td class="right"><?= money($cost['labor']) ?></td></tr>
        <tr><td>Subtotal</td><td class="right"><?= money($cost['subtotal']) ?></td></tr>
        <tr><td>Tax (<?= $cost['tax_rate'] ?>%)</td><td class="right"><?= money($cost['tax']) ?></td></tr>
        <tr class="grand"><td>TOTAL</td><td class="right"><?= money($cost['total']) ?></td></tr>
    </table>

    <div class="signatures">
        <div>Customer signature</div>
        <div>Service signature</div>
    </div>

    <p class="receipt-foot">
        You can follow your car online with the tracking code <b><?= e($r['tracking_code']) ?></b>.
        Printed on <?= date('d.m.Y H:i') ?> by <?= e($user['name']) ?>.
    </p>
</div>

</body>
</html>
