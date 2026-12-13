<?php
require 'includes/init.php';
$user = require_login();

$id = $_GET['id'] ?? '';
$backUrl = 'service.php?id=' . urlencode($id);

// ---------- form actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    $error = update_json('services', function (array &$records) use ($id, $action, $user) {
        $i = find_index($records, $id);
        if ($i === null) return 'Record not found.';

        $r = &$records[$i];
        $closed = in_array($r['status'], CLOSED_STATUSES);

        // change status
        if ($action === 'status') {
            $to = $_POST['to'] ?? '';
            $note = trim($_POST['note'] ?? '');

            $err = check_transition($r, $to, $user, $note);
            if ($err) return $err;

            // technician takes the record automatically when starting diagnosis
            if ($user['role'] === 'technician' && !$r['technician_id']) {
                $r['technician_id'] = $user['id'];
            }

            $from = $r['status'];
            $r['status'] = $to;
            add_history($r, $user, 'Status changed', $note, $from, $to);
            flash('Status changed to "' . status_label($to) . '".');
            return null;
        }

        if ($action === 'take') {
            if ($user['role'] !== 'technician' || $closed) return 'You can\'t do that.';
            if ($r['technician_id']) return 'This record already has a technician.';

            $r['technician_id'] = $user['id'];
            add_history($r, $user, 'Technician assigned', $user['name'] . ' took the record.');
            flash('You took this record.');
            return null;
        }

        if ($action === 'assign') {
            if ($user['role'] !== 'admin' || $closed) return 'You can\'t do that.';
            $techId = $_POST['technician_id'] ?? '';
            if ($techId && !in_array($techId, array_column(technicians(), 'id'))) return 'Invalid technician.';

            $r['technician_id'] = $techId ?: null;
            add_history($r, $user, 'Technician assigned', $techId ? user_name($techId) . ' assigned.' : 'Technician removed.');
            flash('Technician updated.');
            return null;
        }

        if ($action === 'note') {
            $note = trim($_POST['note'] ?? '');
            if ($closed) return 'Can\'t add notes to a closed record.';
            if (mb_strlen($note) < 3) return 'Note is too short.';

            add_history($r, $user, 'Note added', $note);
            flash('Note added.');
            return null;
        }

        if ($action === 'add_part') {
            if (!can_edit_cost($r, $user)) return 'You can\'t add parts at this step.';

            $qty = (int)($_POST['qty'] ?? 0);
            if ($qty < 1 || $qty > 100) return 'Quantity must be between 1 and 100.';
            $partId = $_POST['part_id'] ?? '';

            if ($partId === 'other') {
                // part that is not in the catalog
                $name = trim($_POST['other_name'] ?? '');
                $price = to_number($_POST['other_price'] ?? 0);
                if (mb_strlen($name) < 2 || $price <= 0) return 'Enter a name and price for the part.';
                $item = ['part_id' => null, 'name' => $name, 'unit_price' => $price];
            } else {
                // from catalog -> check stock and decrease it
                $item = update_json('parts', function (array &$parts) use ($partId, $qty) {
                    foreach ($parts as &$p) {
                        if ($p['id'] !== $partId) continue;
                        if ($p['stock'] < $qty) {
                            return 'Not enough stock for ' . $p['name'] . ' (only ' . $p['stock'] . ' left).';
                        }
                        $p['stock'] -= $qty;
                        return ['part_id' => $p['id'], 'name' => $p['name'], 'unit_price' => (float)$p['price']];
                    }
                    return 'Part not found.';
                });
                if (is_string($item)) return $item;
            }

            $item['id'] = new_id();
            $item['qty'] = $qty;
            $item['added_by'] = $user['name'];
            $item['date'] = now();
            $r['parts'][] = $item;

            add_history($r, $user, 'Part added', $qty . ' x ' . $item['name'] . ' (' . money($qty * $item['unit_price']) . ')');
            flash('Part added.');
            return null;
        }

        if ($action === 'remove_part') {
            if (!can_edit_cost($r, $user)) return 'You can\'t remove parts at this step.';

            foreach ($r['parts'] as $j => $p) {
                if ($p['id'] !== ($_POST['item_id'] ?? '')) continue;

                // put it back to stock
                if ($p['part_id']) {
                    update_json('parts', function (array &$parts) use ($p) {
                        foreach ($parts as &$c) {
                            if ($c['id'] === $p['part_id']) $c['stock'] += $p['qty'];
                        }
                    });
                }
                array_splice($r['parts'], $j, 1);
                add_history($r, $user, 'Part removed', $p['qty'] . ' x ' . $p['name']);
                flash('Part removed.');
                return null;
            }
            return 'Part not found.';
        }

        if ($action === 'add_labor') {
            if (!can_edit_cost($r, $user)) return 'You can\'t add labor at this step.';

            $desc = trim($_POST['description'] ?? '');
            $hours = to_number($_POST['hours'] ?? 0);
            $rate = to_number($_POST['rate'] ?? 0);
            if (mb_strlen($desc) < 3) return 'Write what was done.';
            if ($hours <= 0 || $hours > 100) return 'Hours must be between 0 and 100.';
            if ($rate <= 0) return 'Hourly rate is not valid.';

            $r['labor'][] = [
                'id' => new_id(),
                'description' => $desc,
                'hours' => $hours,
                'rate' => $rate,
                'added_by' => $user['name'],
                'date' => now(),
            ];
            add_history($r, $user, 'Labor added', $desc . ' - ' . $hours . ' h (' . money($hours * $rate) . ')');
            flash('Labor added.');
            return null;
        }

        if ($action === 'remove_labor') {
            if (!can_edit_cost($r, $user)) return 'You can\'t remove labor at this step.';

            foreach ($r['labor'] as $j => $l) {
                if ($l['id'] !== ($_POST['item_id'] ?? '')) continue;
                array_splice($r['labor'], $j, 1);
                add_history($r, $user, 'Labor removed', $l['description']);
                flash('Labor removed.');
                return null;
            }
            return 'Labor item not found.';
        }

        return 'Unknown action.';
    });

    if ($error) {
        flash($error, 'error');
    }
    redirect($backUrl);
}

// ---------- page ----------
$records = read_json('services');
$i = find_index($records, $id);
if ($i === null) {
    flash('Record not found.', 'error');
    redirect('index.php');
}

$r = $records[$i];
$cost = calculate_cost($r);
$actions = available_actions($r, $user);
$canEdit = can_edit_cost($r, $user);
$closed = in_array($r['status'], CLOSED_STATUSES);
$catalog = read_json('parts');
$settings = settings();

$title = $r['record_no'];
require 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= e($r['record_no']) ?> <?= status_badge($r['status']) ?></h1>
        <p class="muted">
            Tracking code: <code class="big-code"><?= e($r['tracking_code']) ?></code>
            &middot; Opened: <?= show_date($r['created_at']) ?>
            &middot; <?= days_in_service($r) ?> day(s) in service
        </p>
    </div>
    <div class="btn-group">
        <button type="button" class="btn btn-light star star-big" data-id="<?= $r['id'] ?>">☆ Star</button>
        <a href="print.php?id=<?= $r['id'] ?>" class="btn btn-light">Print</a>
        <?php if ($user['role'] !== 'technician' && !$closed): ?>
            <a href="edit_service.php?id=<?= $r['id'] ?>" class="btn btn-light">Edit</a>
        <?php endif; ?>
        <?php if ($user['role'] === 'admin'): ?>
            <form method="post" action="delete_service.php" onsubmit="return confirm('Delete this record? This can not be undone.')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="btn btn-danger">Delete</button>
            </form>
        <?php endif; ?>
        <a href="index.php" class="btn btn-light">Back to list</a>
    </div>
</div>

<?php $current = array_search($r['status'], MAIN_FLOW); ?>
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

<?php if ($r['status'] === 'cancelled'): ?>
    <div class="alert alert-error">This service record was cancelled.</div>
<?php endif; ?>

<div class="two-cols">
    <div>
        <section class="card">
            <h2>Customer & Vehicle</h2>
            <dl class="info">
                <dt>Customer</dt><dd><?= e($r['customer_name']) ?></dd>
                <dt>Phone</dt><dd><?= e($r['phone']) ?></dd>
                <?php if ($r['email']): ?><dt>Email</dt><dd><?= e($r['email']) ?></dd><?php endif; ?>
                <dt>Vehicle</dt><dd><?= e($r['plate']) ?> - <?= e($r['brand'] . ' ' . $r['model']) ?></dd>
                <dt>Serial / VIN</dt><dd><code><?= e($r['serial_no']) ?></code></dd>
                <dt>Km</dt><dd><?= number_format($r['km']) ?></dd>
                <dt>Complaint</dt><dd><?= nl2br(e($r['complaint'])) ?></dd>
                <dt>Opened by</dt><dd><?= e(user_name($r['created_by'])) ?></dd>
                <dt>Technician</dt>
                <dd>
                    <?= e(user_name($r['technician_id'])) ?>

                    <?php if ($user['role'] === 'technician' && !$r['technician_id'] && !$closed): ?>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="take">
                            <button class="btn btn-small">Take this record</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($user['role'] === 'admin' && !$closed): ?>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="assign">
                            <select name="technician_id">
                                <option value="">-- none --</option>
                                <?php foreach (technicians() as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= $r['technician_id'] === $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-small btn-light">Assign</button>
                        </form>
                    <?php endif; ?>
                </dd>
            </dl>
        </section>

        <section class="card">
            <h2>Parts & Labor</h2>
            <?php if (!$canEdit && !$closed): ?>
                <p class="muted small">Parts and labor can only be changed in <b>Diagnosis</b> and <b>In Repair</b> steps,
                    by the assigned technician or the admin.</p>
            <?php endif; ?>

            <h3>Parts</h3>
            <table class="table">
                <thead>
                <tr>
                    <th>Part</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Total</th>
                    <?php if ($canEdit): ?><th></th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($r['parts'] as $p): ?>
                    <tr>
                        <td>
                            <?= e($p['name']) ?> <?= $p['part_id'] ? '' : '<small class="muted">(not in catalog)</small>' ?><br>
                            <small class="muted"><?= e($p['added_by']) ?>, <?= show_date($p['date']) ?></small>
                        </td>
                        <td class="right"><?= $p['qty'] ?></td>
                        <td class="right"><?= money($p['unit_price']) ?></td>
                        <td class="right"><?= money($p['qty'] * $p['unit_price']) ?></td>
                        <?php if ($canEdit): ?>
                            <td>
                                <form method="post" onsubmit="return confirm('Remove this part?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_part">
                                    <input type="hidden" name="item_id" value="<?= $p['id'] ?>">
                                    <button class="btn-x" title="Remove">&times;</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$r['parts']): ?>
                    <tr><td colspan="5" class="empty">No parts yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if ($canEdit): ?>
                <form method="post" class="add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_part">
                    <select name="part_id" id="partSelect" required>
                        <option value="">Choose a part...</option>
                        <?php foreach ($catalog as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>
                                <?= e($p['code'] . ' - ' . $p['name']) ?> - <?= money($p['price']) ?> (stock: <?= $p['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                        <option value="other">Other (not in catalog)</option>
                    </select>
                    <input name="other_name" id="otherName" placeholder="Part name" class="hidden">
                    <input name="other_price" id="otherPrice" placeholder="Price" class="hidden">
                    <input type="number" name="qty" value="1" min="1" max="100" class="small-input">
                    <button class="btn btn-small">Add part</button>
                </form>
            <?php endif; ?>

            <h3>Labor</h3>
            <table class="table">
                <thead>
                <tr>
                    <th>Work done</th><th class="right">Hours</th><th class="right">Rate</th><th class="right">Total</th>
                    <?php if ($canEdit): ?><th></th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($r['labor'] as $l): ?>
                    <tr>
                        <td>
                            <?= e($l['description']) ?><br>
                            <small class="muted"><?= e($l['added_by']) ?>, <?= show_date($l['date']) ?></small>
                        </td>
                        <td class="right"><?= $l['hours'] ?></td>
                        <td class="right"><?= money($l['rate']) ?></td>
                        <td class="right"><?= money($l['hours'] * $l['rate']) ?></td>
                        <?php if ($canEdit): ?>
                            <td>
                                <form method="post" onsubmit="return confirm('Remove this labor item?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_labor">
                                    <input type="hidden" name="item_id" value="<?= $l['id'] ?>">
                                    <button class="btn-x" title="Remove">&times;</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$r['labor']): ?>
                    <tr><td colspan="5" class="empty">No labor yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if ($canEdit): ?>
                <form method="post" class="add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_labor">
                    <input name="description" placeholder="What was done" required class="wide">
                    <input name="hours" placeholder="Hours" required class="small-input">
                    <input name="rate" value="<?= e($settings['hourly_rate']) ?>" required class="mid-input" title="Hourly rate">
                    <button class="btn btn-small">Add labor</button>
                </form>
            <?php endif; ?>

            <table class="table totals">
                <tr><td>Parts</td><td class="right"><?= money($cost['parts']) ?></td></tr>
                <tr><td>Labor</td><td class="right"><?= money($cost['labor']) ?></td></tr>
                <tr><td>Subtotal</td><td class="right"><?= money($cost['subtotal']) ?></td></tr>
                <tr><td>Tax (<?= $cost['tax_rate'] ?>%)</td><td class="right"><?= money($cost['tax']) ?></td></tr>
                <tr class="grand"><td>TOTAL</td><td class="right"><?= money($cost['total']) ?></td></tr>
            </table>
        </section>
    </div>

    <div>
        <section class="card highlight">
            <h2>Next Step</h2>

            <?php if ($closed): ?>
                <p class="muted">This record is closed.</p>
            <?php elseif (!$actions): ?>
                <p class="muted">
                    There is nothing you can do at this step.
                    <?php if ($user['role'] === 'technician' && $r['technician_id'] && $r['technician_id'] !== $user['id']): ?>
                        (Assigned to <?= e(user_name($r['technician_id'])) ?>.)
                    <?php elseif ($user['role'] === 'technician' && !$r['technician_id']): ?>
                        Take the record first.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <label>Note * <small class="muted">(saved with the date and your name)</small>
                        <textarea name="note" rows="3" required minlength="3" placeholder="e.g. Front pads are worn out, need to be changed."></textarea>
                    </label>
                    <div class="step-buttons">
                        <?php foreach ($actions as $to => $label): ?>
                            <?php if ($to === 'cancelled'): ?>
                                <button name="to" value="cancelled" class="btn btn-danger"
                                        onclick="return confirm('Cancel this record? You can\'t undo this.')"><?= e($label) ?></button>
                            <?php else: ?>
                                <button name="to" value="<?= $to ?>" class="btn"><?= e($label) ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <?php if (!$closed): ?>
            <section class="card">
                <h2>Add Note</h2>
                <form method="post" class="add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="note">
                    <input name="note" placeholder="Add a note without changing the status" required class="wide">
                    <button class="btn btn-small btn-light">Add</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2>History</h2>
            <ul class="timeline">
                <?php foreach (array_reverse($r['history']) as $h): ?>
                    <li class="<?= $h['to'] ? 'status-row' : '' ?>">
                        <div class="tl-head">
                            <strong><?= e($h['action']) ?></strong>
                            <?php if ($h['to']): ?>
                                <?= $h['from'] ? status_badge($h['from']) . ' &rarr; ' : '' ?><?= status_badge($h['to']) ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($h['note']): ?><p><?= nl2br(e($h['note'])) ?></p><?php endif; ?>
                        <small class="muted"><?= show_date($h['date']) ?> - <?= e($h['user']) ?> (<?= ROLES[$h['role']] ?? $h['role'] ?>)</small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
