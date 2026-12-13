<?php
// müşteri sayfası, giriş yapılması gerekmez
// müşteri, takip kodunu ve telefon numarasının son 4 hanesini girer
require 'includes/init.php';
$user = current_user();

$code = strtoupper(trim($_GET['code'] ?? ''));
$last4 = digits_only($_GET['phone'] ?? '');
$r = null;
$error = '';

if ($code !== '') {
    if (strlen($last4) !== 4) {
        $error = 'Please enter the last 4 digits of your phone number.';
    } else {
        foreach (read_json('services') as $item) {
            if ($item['tracking_code'] === $code && substr($item['phone'], -4) === $last4) {
                $r = $item;
                break;
            }
        }
        if (!$r) {
            $error = 'No service record found with this information.';
        }
    }
}

$title = 'Track My Car';
require 'includes/header.php';
?>

<div class="card track-box">
    <h1>Where is my car?</h1>
    <p class="muted">Enter the tracking code you got from the service and the last 4 digits of your phone.</p>

    <form method="get" class="track-form" id="trackForm">
        <input name="code" id="trackCode" value="<?= e($code) ?>" placeholder="TS-XXXXXX" maxlength="9" required autocomplete="off">
        <input name="phone" value="<?= e($last4) ?>" placeholder="Last 4 digits" maxlength="4" class="short" required>
        <button class="btn">Check</button>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
</div>

<?php if ($r): ?>
    <?php
    $cost = calculate_cost($r);
    $current = array_search($r['status'], MAIN_FLOW);
    ?>
    <div class="card">
        <div class="page-head">
            <div>
                <h2><?= e($r['plate']) ?> - <?= e($r['brand'] . ' ' . $r['model']) ?></h2>
                <p class="muted">
                    Dear <?= e($r['customer_name']) ?> &middot; Record <?= e($r['record_no']) ?>
                    &middot; Received <?= show_date($r['created_at']) ?>
                </p>
            </div>
            <?= status_badge($r['status']) ?>
        </div>

        <ol class="steps">
            <?php foreach (MAIN_FLOW as $n => $step): ?>
                <?php
                $class = '';
                if ($r['status'] !== 'cancelled') {
                    if ($n < $current) $class = 'done';
                    if ($n === $current) $class = 'current';
                }
                ?>
                <li class="<?= $class ?>"><span><?= $n + 1 ?></span><?= status_label($step) ?></li>
            <?php endforeach; ?>
        </ol>

        <?php if ($r['status'] === 'waiting_approval'): ?>
            <div class="alert alert-info"><b>We are waiting for your approval.</b> Please check the cost below and call us to approve it.</div>
        <?php elseif ($r['status'] === 'ready'): ?>
            <div class="alert alert-success"><b>Your car is ready!</b> You can come and pick it up.</div>
        <?php elseif ($r['status'] === 'cancelled'): ?>
            <div class="alert alert-error">This service record was cancelled.</div>
        <?php endif; ?>
    </div>

    <div class="two-cols">
        <section class="card">
            <h2>Cost</h2>
            <?php if ($cost['total'] <= 0): ?>
                <p class="muted">The cost will be shown here after the diagnosis.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Item</th><th class="right">Amount</th><th class="right">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($r['parts'] as $p): ?>
                        <tr>
                            <td><?= e($p['name']) ?></td>
                            <td class="right"><?= $p['qty'] ?> x <?= money($p['unit_price']) ?></td>
                            <td class="right"><?= money($p['qty'] * $p['unit_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($r['labor'] as $l): ?>
                        <tr>
                            <td>Labor: <?= e($l['description']) ?></td>
                            <td class="right"><?= $l['hours'] ?> h x <?= money($l['rate']) ?></td>
                            <td class="right"><?= money($l['hours'] * $l['rate']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <table class="table totals">
                    <tr><td>Parts</td><td class="right"><?= money($cost['parts']) ?></td></tr>
                    <tr><td>Labor</td><td class="right"><?= money($cost['labor']) ?></td></tr>
                    <tr><td>Tax (<?= $cost['tax_rate'] ?>%)</td><td class="right"><?= money($cost['tax']) ?></td></tr>
                    <tr class="grand"><td>TOTAL</td><td class="right"><?= money($cost['total']) ?></td></tr>
                </table>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>History</h2>
            <ul class="timeline">
                <?php foreach (array_reverse($r['history']) as $h): ?>
                    <?php if (!$h['to']) continue; ?>
                    <li class="status-row">
                        <div class="tl-head"><?= status_badge($h['to']) ?></div>
                        <?php if ($h['note']): ?><p><?= nl2br(e($h['note'])) ?></p><?php endif; ?>
                        <small class="muted"><?= show_date($h['date']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
