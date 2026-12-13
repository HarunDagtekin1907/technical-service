<?php
require 'includes/init.php';
$user = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
check_csrf();

$id = $_POST['id'] ?? '';

$deleted = update_json('services', function (array &$records) use ($id) {
    $i = find_index($records, $id);
    if ($i === null) return null;

    $r = $records[$i];

// Bu kodda araç teslim edilmedi, bu yüzden parçalar rafa geri rafa gidiyor
    if ($r['status'] !== 'delivered') {
        foreach ($r['parts'] as $p) {
            if (!$p['part_id']) continue;
            update_json('parts', function (array &$parts) use ($p) {
                foreach ($parts as &$c) {
                    if ($c['id'] === $p['part_id']) $c['stock'] += $p['qty'];
                }
            });
        }
    }

    array_splice($records, $i, 1);
    return $r;
});

if ($deleted) {
    flash('Record ' . $deleted['record_no'] . ' deleted.');
} else {
    flash('Record not found, nothing was deleted.', 'error');
}
redirect('index.php');
