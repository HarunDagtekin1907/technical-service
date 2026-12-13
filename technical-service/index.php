<?php
require 'includes/init.php';
$user = require_login();

$allRecords = read_json('services');

$filters = [];
foreach (['q', 'serial_no', 'phone', 'customer', 'tracking_code', 'status', 'from', 'to', 'technician'] as $key) {
    $filters[$key] = trim($_GET[$key] ?? '');
}

$records = filter_records($allRecords, $filters, $user);

$sort = $_GET['sort'] ?? 'newest';
if (!isset(SORT_OPTIONS[$sort])) $sort = 'newest';
$records = sort_records($records, $sort);

// 10 records per page
$perPage = 10;
$totalFound = count($records);
$totalPages = max(1, (int)ceil($totalFound / $perPage));
$currentPage = min($totalPages, max(1, (int)($_GET['page'] ?? 1)));
$records = array_slice($records, ($currentPage - 1) * $perPage, $perPage);

// small summary for the admin
$monthRevenue = 0;
$monthDelivered = 0;
$openCount = 0;
foreach ($allRecords as $r) {
    if (!in_array($r['status'], CLOSED_STATUSES)) $openCount++;
    if ($r['status'] === 'delivered' && substr($r['updated_at'], 0, 7) === date('Y-m')) {
        $monthRevenue += calculate_cost($r)['total'];
        $monthDelivered++;
    }
}
$hasFilter = implode('', $filters) !== '';
$showDetails = $filters['serial_no'] . $filters['phone'] . $filters['customer'] . $filters['tracking_code']
    . $filters['from'] . $filters['to'] . $filters['technician'] !== '';

// count per status for the boxes at the top
$counts = array_fill_keys(array_keys(STATUSES), 0);
foreach ($allRecords as $r) {
    $counts[$r['status']]++;
}

$title = 'Services';
require 'includes/header.php';
?>

<div class="page-head">
    <h1>Service Records</h1>
    <?php if ($user['role'] !== 'technician'): ?>
        <a href="new_service.php" class="btn">+ New Service</a>
    <?php endif; ?>
</div>

<?php if ($user['role'] === 'admin'): ?>
    <div class="summary">
        <div><span>Open records</span><strong><?= $openCount ?></strong></div>
        <div><span>Delivered this month</span><strong><?= $monthDelivered ?></strong></div>
        <div><span>Revenue this month</span><strong><?= money($monthRevenue) ?></strong></div>
        <div><span>Total records</span><strong><?= count($allRecords) ?></strong></div>
    </div>
<?php endif; ?>

<div class="counters">
    <?php foreach (STATUSES as $key => $s): ?>
        <a href="?status=<?= $key ?>" class="counter counter-<?= $s['color'] ?> <?= $filters['status'] === $key ? 'selected' : '' ?>">
            <strong><?= $counts[$key] ?></strong>
            <span><?= $s['label'] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<form method="get" class="card filters" id="filterForm">
    <div class="filter-row">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="big"
               placeholder="Search record no, tracking code, customer, phone, serial no, plate...">
        <select name="status">
            <option value="">All statuses</option>
            <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Only open records</option>
            <?php foreach (STATUSES as $key => $s): ?>
                <option value="<?= $key ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= $s['label'] ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort" id="sortSelect" title="Sort">
            <?php foreach (SORT_OPTIONS as $key => $label): ?>
                <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Search</button>
        <?php if ($hasFilter): ?>
            <a href="index.php" class="btn btn-light">Clear</a>
        <?php endif; ?>
    </div>

    <details <?= $showDetails ? 'open' : '' ?>>
        <summary>More filters</summary>
        <div class="grid-4">
            <label>Serial / VIN no <input name="serial_no" value="<?= e($filters['serial_no']) ?>"></label>
            <label>Phone <input name="phone" value="<?= e($filters['phone']) ?>"></label>
            <label>Customer name <input name="customer" value="<?= e($filters['customer']) ?>"></label>
            <label>Tracking code <input name="tracking_code" value="<?= e($filters['tracking_code']) ?>" placeholder="TS-..."></label>
            <label>From <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
            <label>To <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
            <label>Technician
                <select name="technician">
                    <option value="">All</option>
                    <?php if ($user['role'] === 'technician'): ?>
                        <option value="me" <?= $filters['technician'] === 'me' ? 'selected' : '' ?>>Assigned to me</option>
                    <?php endif; ?>
                    <option value="none" <?= $filters['technician'] === 'none' ? 'selected' : '' ?>>Not assigned</option>
                    <?php foreach (technicians() as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $filters['technician'] === $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
    </details>

    <!-- saved filters are kept in localStorage, see app.js -->
    <div class="saved-filters">
        <span id="lastSearch"></span>
        <span id="savedFilters"></span>
        <?php if ($hasFilter): ?>
            <span class="save-filter">
                <input id="filterName" placeholder="Filter name" maxlength="30">
                <button type="button" class="btn btn-small btn-light" id="saveFilterBtn">Save this filter</button>
            </span>
        <?php endif; ?>
    </div>
</form>

<div class="list-head">
    <span><strong><?= $totalFound ?></strong> records found<?= $totalPages > 1 ? ' &middot; page ' . $currentPage . ' of ' . $totalPages : '' ?></span>
    <label class="inline"><input type="checkbox" id="onlyStarred"> Show only starred</label>
</div>

<div class="card table-wrap">
    <table class="table" id="recordTable">
        <thead>
        <tr>
            <th></th>
            <th>Record</th>
            <th>Customer</th>
            <th>Vehicle</th>
            <th>Status</th>
            <th>Technician</th>
            <th class="right">Total</th>
            <th>Date</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($records as $r): ?>
            <?php $cost = calculate_cost($r); ?>
            <tr data-id="<?= $r['id'] ?>">
                <td><button type="button" class="star" data-id="<?= $r['id'] ?>">☆</button></td>
                <td>
                    <a href="service.php?id=<?= $r['id'] ?>"><strong><?= e($r['record_no']) ?></strong></a><br>
                    <code><?= e($r['tracking_code']) ?></code>
                </td>
                <td><?= e($r['customer_name']) ?><br><small class="muted"><?= e($r['phone']) ?></small></td>
                <td>
                    <?= e($r['plate']) ?> - <?= e($r['brand'] . ' ' . $r['model']) ?><br>
                    <small class="muted"><?= e($r['serial_no']) ?></small>
                </td>
                <td><?= status_badge($r['status']) ?></td>
                <td><?= e(user_name($r['technician_id'])) ?></td>
                <td class="right"><?= $cost['total'] > 0 ? money($cost['total']) : '-' ?></td>
                <td>
                    <small><?= show_date($r['created_at']) ?></small><br>
                    <small class="muted"><?= days_in_service($r) ?> day(s)</small>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$allRecords): ?>
            <tr><td colspan="8" class="empty">No service records yet. Click "+ New Service" to add the first one.</td></tr>
        <?php elseif (!$records): ?>
            <tr><td colspan="8" class="empty">No matching records found. Try changing the filters.</td></tr>
        <?php endif; ?>
        <tr id="noStarred" class="hidden"><td colspan="8" class="empty">You have no starred records in this list.</td></tr>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e(page_url(['page' => $currentPage - 1])) ?>">&laquo; Prev</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="<?= e(page_url(['page' => $p])) ?>" class="<?= $p === $currentPage ? 'current' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e(page_url(['page' => $currentPage + 1])) ?>">Next &raquo;</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
