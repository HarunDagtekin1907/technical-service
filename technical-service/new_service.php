<?php
require 'includes/init.php';
$user = require_login(['staff', 'admin']);

$form = array_fill_keys(['customer_name', 'phone', 'email', 'plate', 'brand', 'model', 'serial_no', 'km', 'complaint', 'note'], '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$form, $errors] = validate_service_form($_POST);
    $phone = $form['phone_clean'];

    if (!$errors) {
        $new = update_json('services', function (array &$records) use ($form, $phone, $user) {
            $r = [
                'id' => new_id(),
                'record_no' => make_record_no($records),
                'tracking_code' => make_tracking_code($records),
                'customer_name' => $form['customer_name'],
                'phone' => $phone,
                'email' => $form['email'],
                'plate' => $form['plate'],
                'brand' => $form['brand'],
                'model' => $form['model'],
                'serial_no' => $form['serial_no'],
                'km' => (int)$form['km'],
                'complaint' => $form['complaint'],
                'status' => 'received',
                'technician_id' => null,
                'created_by' => $user['id'],
                'tax_rate' => settings()['tax_rate'],
                'created_at' => now(),
                'updated_at' => now(),
                'parts' => [],
                'labor' => [],
                'history' => [],
            ];
            add_history($r, $user, 'Record opened', $form['note'] ?: 'Car received.', null, 'received');
            $records[] = $r;
            return $r;
        });

        flash('Record ' . $new['record_no'] . ' created. Tracking code for the customer: ' . $new['tracking_code']);
        redirect('service.php?id=' . $new['id']);
    }
}

$title = 'New Service';
require 'includes/header.php';
?>

<div class="page-head">
    <h1>New Service Record</h1>
    <a href="index.php" class="btn btn-light">Back</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="card">
    <?= csrf_field() ?>

    <h2>Customer</h2>
    <div class="grid-3">
        <label>Full name * <input name="customer_name" value="<?= e($form['customer_name']) ?>" required></label>
        <label>Phone * <input name="phone" value="<?= e($form['phone']) ?>" placeholder="05XX XXX XX XX" required></label>
        <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>"></label>
    </div>

    <h2>Vehicle</h2>
    <div class="grid-3">
        <label>Plate * <input name="plate" value="<?= e($form['plate']) ?>" placeholder="35 ABC 123" required></label>
        <label>Brand * <input name="brand" value="<?= e($form['brand']) ?>" required></label>
        <label>Model * <input name="model" value="<?= e($form['model']) ?>" required></label>
        <label>Serial / VIN no * <input name="serial_no" value="<?= e($form['serial_no']) ?>" required></label>
        <label>Km <input name="km" value="<?= e($form['km']) ?>"></label>
    </div>

    <h2>Complaint</h2>
    <label>What is the problem? *
        <textarea name="complaint" rows="3" required><?= e($form['complaint']) ?></textarea>
    </label>
    <label>Note (damage on the car, items inside etc.)
        <textarea name="note" rows="2"><?= e($form['note']) ?></textarea>
    </label>

    <button class="btn">Create Record</button>
</form>

<?php require 'includes/footer.php'; ?>
