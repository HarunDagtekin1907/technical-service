<?php
require 'includes/init.php';
$user = require_login(['staff', 'admin']);

$id = $_GET['id'] ?? '';
$records = read_json('services');
$i = find_index($records, $id);

if ($i === null) {
    flash('Record not found, nothing was changed.', 'error');
    redirect('index.php');
}

$record = $records[$i];
if (in_array($record['status'], CLOSED_STATUSES)) {
    flash('This record is closed, it can not be edited.', 'error');
    redirect('service.php?id=' . $id);
}

$form = $record;
$form['km'] = (string)$record['km'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$form, $errors] = validate_service_form($_POST);

    if (!$errors) {
        $err = update_json('services', function (array &$records) use ($id, $form, $user) {
            $i = find_index($records, $id);
            if ($i === null) return 'Record not found, nothing was changed.';

            $r = &$records[$i];
            if (in_array($r['status'], CLOSED_STATUSES)) return 'This record is closed, it can not be edited.';

            // yalnızca bilgi alanlarını güncelle; id / durum / maliyetler aynı kalır.
            $r['customer_name'] = $form['customer_name'];
            $r['phone'] = $form['phone_clean'];
            $r['email'] = $form['email'];
            $r['plate'] = $form['plate'];
            $r['brand'] = $form['brand'];
            $r['model'] = $form['model'];
            $r['serial_no'] = $form['serial_no'];
            $r['km'] = (int)$form['km'];
            $r['complaint'] = $form['complaint'];

            add_history($r, $user, 'Record updated', 'Customer / vehicle info was edited.');
            return null;
        });

        if ($err) {
            flash($err, 'error');
        } else {
            flash('Record updated.');
        }
        redirect('service.php?id=' . $id);
    }
}

$title = 'Edit ' . $record['record_no'];
require 'includes/header.php';
?>

<div class="page-head">
    <h1>Edit <?= e($record['record_no']) ?></h1>
    <a href="service.php?id=<?= e($id) ?>" class="btn btn-light">Cancel</a>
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
        <label>Phone * <input name="phone" value="<?= e($form['phone']) ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>"></label>
    </div>

    <h2>Vehicle</h2>
    <div class="grid-3">
        <label>Plate * <input name="plate" value="<?= e($form['plate']) ?>" required></label>
        <label>Brand * <input name="brand" value="<?= e($form['brand']) ?>" required></label>
        <label>Model * <input name="model" value="<?= e($form['model']) ?>" required></label>
        <label>Serial / VIN no * <input name="serial_no" value="<?= e($form['serial_no']) ?>" required></label>
        <label>Km <input type="number" name="km" min="0" value="<?= e($form['km']) ?>"></label>
    </div>

    <h2>Complaint</h2>
    <label>What is the problem? *
        <textarea name="complaint" rows="3" required><?= e($form['complaint']) ?></textarea>
    </label>

    <button class="btn">Save Changes</button>
</form>

<?php require 'includes/footer.php'; ?>
