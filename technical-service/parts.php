<?php
require 'includes/init.php';
$user = require_login(['technician', 'admin']);
$isAdmin = $user['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$isAdmin) {
        flash('Only admin can do this.', 'error');
        redirect('parts.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code = strtoupper(trim($_POST['code']));
        $name = trim($_POST['name']);
        $price = to_number($_POST['price']);
        $stock = (int)$_POST['stock'];

        if ($code === '' || mb_strlen($name) < 2 || $price <= 0 || $stock < 0) {
            flash('Please fill code, name, price and stock correctly.', 'error');
        } else {
            $err = update_json('parts', function (array &$parts) use ($code, $name, $price, $stock) {
                if (in_array($code, array_column($parts, 'code'))) return 'This part code already exists.';
                $parts[] = ['id' => new_id(), 'code' => $code, 'name' => $name, 'price' => $price, 'stock' => $stock];
                return null;
            });
            $err ? flash($err, 'error') : flash('Part added.');
        }
    }

    if ($action === 'update') {
        $id = $_POST['id'];
        $price = to_number($_POST['price']);
        $stock = (int)$_POST['stock'];

        if ($price <= 0 || $stock < 0) {
            flash('Invalid price or stock.', 'error');
        } else {
            update_json('parts', function (array &$parts) use ($id, $price, $stock) {
                foreach ($parts as &$p) {
                    if ($p['id'] === $id) {
                        $p['price'] = $price;
                        $p['stock'] = $stock;
                    }
                }
            });
            flash('Part updated.');
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id'];
        update_json('parts', function (array &$parts) use ($id) {
            $parts = array_values(array_filter($parts, function ($p) use ($id) {
                return $p['id'] !== $id;
            }));
        });
        flash('Part deleted.');
    }

    if ($action === 'settings') {
        $rate = to_number($_POST['hourly_rate']);
        $tax = to_number($_POST['tax_rate']);
        if ($rate <= 0 || $tax < 0 || $tax > 100) {
            flash('Invalid values.', 'error');
        } else {
            write_json('settings', ['hourly_rate' => $rate, 'tax_rate' => $tax]);
            flash('Settings saved.');
        }
    }

    redirect('parts.php');
}

$parts = read_json('parts');
usort($parts, function ($a, $b) {
    return strcmp($a['code'], $b['code']);
});
$settings = settings();

$title = 'Parts';
require 'includes/header.php';
?>

<div class="page-head"><h1>Parts Catalog</h1></div>

<?php if ($isAdmin): ?>
    <div class="two-cols">
        <form method="post" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <h2>Add Part</h2>
            <div class="grid-2">
                <label>Code <input name="code" required></label>
                <label>Name <input name="name" required></label>
                <label>Price (TL, without tax) <input name="price" required></label>
                <label>Stock <input type="number" name="stock" min="0" value="0" required></label>
            </div>
            <button class="btn">Add</button>
        </form>

        <form method="post" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="settings">
            <h2>Settings</h2>
            <div class="grid-2">
                <label>Default hourly rate (TL) <input name="hourly_rate" value="<?= e($settings['hourly_rate']) ?>" required></label>
                <label>Tax rate (%) <input name="tax_rate" value="<?= e($settings['tax_rate']) ?>" required></label>
            </div>
            <button class="btn btn-light">Save</button>
        </form>
    </div>
<?php else: ?>
    <p class="muted">Default hourly rate: <b><?= money($settings['hourly_rate']) ?></b> &middot; Tax: <?= $settings['tax_rate'] ?>%</p>
<?php endif; ?>

<div class="card table-wrap">
    <table class="table">
        <thead>
        <tr>
            <th>Code</th><th>Name</th>
            <?php if ($isAdmin): ?>
                <th>Price / Stock</th><th></th>
            <?php else: ?>
                <th class="right">Price</th><th class="right">Stock</th>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($parts as $p): ?>
            <tr class="<?= $p['stock'] < 3 ? 'low-stock' : '' ?>">
                <td><code><?= e($p['code']) ?></code></td>
                <td><?= e($p['name']) ?></td>
                <?php if ($isAdmin): ?>
                    <td>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input name="price" value="<?= e($p['price']) ?>" class="mid-input" title="Price">
                            <input type="number" name="stock" value="<?= $p['stock'] ?>" min="0" class="small-input" title="Stock">
                            <button class="btn btn-small btn-light">Update</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" onsubmit="return confirm('Delete this part?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn-x" title="Delete">&times;</button>
                        </form>
                    </td>
                <?php else: ?>
                    <td class="right"><?= money($p['price']) ?></td>
                    <td class="right"><?= $p['stock'] ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>
