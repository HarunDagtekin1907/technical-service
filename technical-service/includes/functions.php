<?php

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function new_id(): string
{
    return bin2hex(random_bytes(6));
}

function money($amount): string
{
    return number_format((float)$amount, 2, '.', ',') . ' TL';
}

function show_date($date, $withTime = true): string
{
    if (!$date) return '-';
    return date($withTime ? 'd.m.Y H:i' : 'd.m.Y', strtotime($date));
}

// lowercase + remove turkish chars, so "yilmaz" finds "Yılmaz"
function normalize(string $text): string
{
    $text = str_replace(['I', 'İ'], ['ı', 'i'], $text);
    $text = mb_strtolower($text, 'UTF-8');
    return strtr($text, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c']);
}

function digits_only(string $text): string
{
    return preg_replace('/\D+/', '', $text);
}

// accepts both 12.5 and 12,5
function to_number($value): float
{
    $value = str_replace([' ', ','], ['', '.'], (string)$value);
    return is_numeric($value) ? (float)$value : 0;
}

function is_valid_date($date): bool
{
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function get_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function settings(): array
{
    return read_json('settings') + ['hourly_rate' => 750, 'tax_rate' => 20];
}

function find_index(array $records, string $id)
{
    foreach ($records as $i => $r) {
        if ($r['id'] === $id) return $i;
    }
    return null;
}

// tracking code for the customer, like TS-K4P9QX
// (no 0/O or 1/I so people don't mix them up)
function make_tracking_code(array $records): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $used = array_column($records, 'tracking_code');

    do {
        $code = 'TS-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
    } while (in_array($code, $used));

    return $code;
}

// SRV-2026-0001, SRV-2026-0002 ...
function make_record_no(array $records): string
{
    $year = date('Y');
    $max = 0;
    foreach ($records as $r) {
        if (preg_match('/^SRV-' . $year . '-(\d+)$/', $r['record_no'], $m)) {
            $max = max($max, (int)$m[1]);
        }
    }
    return sprintf('SRV-%s-%04d', $year, $max + 1);
}

function calculate_cost(array $record): array
{
    $parts = 0;
    foreach ($record['parts'] as $p) {
        $parts += $p['qty'] * $p['unit_price'];
    }

    $labor = 0;
    foreach ($record['labor'] as $l) {
        $labor += $l['hours'] * $l['rate'];
    }

    $taxRate = $record['tax_rate'] ?? settings()['tax_rate'];
    $subtotal = $parts + $labor;
    $tax = round($subtotal * $taxRate / 100, 2);

    return [
        'parts' => $parts,
        'labor' => $labor,
        'subtotal' => $subtotal,
        'tax_rate' => $taxRate,
        'tax' => $tax,
        'total' => $subtotal + $tax,
    ];
}

function filter_records(array $records, array $f, $user = null): array
{
    $q = normalize(trim($f['q'] ?? ''));
    $serial = normalize(trim($f['serial_no'] ?? ''));
    $phone = digits_only($f['phone'] ?? '');
    $customer = normalize(trim($f['customer'] ?? ''));
    $code = strtoupper(trim($f['tracking_code'] ?? ''));
    $status = $f['status'] ?? '';
    $from = is_valid_date($f['from'] ?? '') ? $f['from'] : '';
    $to = is_valid_date($f['to'] ?? '') ? $f['to'] : '';
    $tech = $f['technician'] ?? '';

    $result = [];
    foreach ($records as $r) {
        if ($q !== '') {
            $all = normalize(implode(' ', [
                $r['record_no'], $r['tracking_code'], $r['customer_name'], $r['phone'],
                $r['serial_no'], $r['plate'], $r['brand'], $r['model'],
            ]));
            $qDigits = digits_only($q);
            $phoneMatch = strlen($qDigits) >= 3 && strpos(digits_only($r['phone']), $qDigits) !== false;
            if (strpos($all, $q) === false && !$phoneMatch) continue;
        }

        if ($serial !== '' && strpos(normalize($r['serial_no']), $serial) === false) continue;
        if ($phone !== '' && strpos(digits_only($r['phone']), $phone) === false) continue;
        if ($customer !== '' && strpos(normalize($r['customer_name']), $customer) === false) continue;
        if ($code !== '' && strpos($r['tracking_code'], $code) === false) continue;

        if ($status === 'open') {
            if (in_array($r['status'], CLOSED_STATUSES)) continue;
        } elseif ($status !== '' && $r['status'] !== $status) {
            continue;
        }

        $day = substr($r['created_at'], 0, 10);
        if ($from !== '' && $day < $from) continue;
        if ($to !== '' && $day > $to) continue;

        if ($tech === 'me' && $user) {
            if ($r['technician_id'] !== $user['id']) continue;
        } elseif ($tech === 'none') {
            if (!empty($r['technician_id'])) continue;
        } elseif ($tech !== '' && $r['technician_id'] !== $tech) {
            continue;
        }

        $result[] = $r;
    }

    // newest first
    usort($result, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });

    return $result;
}

function all_users(): array
{
    static $users = null;
    if ($users === null) {
        $users = read_json('users');
    }
    return $users;
}

function user_name($id): string
{
    if (!$id) return '-';
    foreach (all_users() as $u) {
        if ($u['id'] === $id) return $u['name'];
    }
    return 'Deleted user';
}

function technicians(): array
{
    $list = [];
    foreach (all_users() as $u) {
        if ($u['role'] === 'technician' && $u['active']) $list[] = $u;
    }
    return $list;
}

// used by both new_service.php and edit_service.php
function validate_service_form(array $post): array
{
    $form = [];
    foreach (['customer_name', 'phone', 'email', 'plate', 'brand', 'model', 'serial_no', 'km', 'complaint', 'note'] as $f) {
        $form[$f] = trim($post[$f] ?? '');
    }
    $form['plate'] = mb_strtoupper($form['plate']);
    $form['serial_no'] = strtoupper(str_replace(' ', '', $form['serial_no']));

    $errors = [];
    $phone = digits_only($form['phone']);

    if ($form['customer_name'] === '') $errors[] = 'Customer name is required.';
    elseif (mb_strlen($form['customer_name']) < 3) $errors[] = 'Customer name must be at least 3 characters.';

    if ($form['phone'] === '') $errors[] = 'Phone is required.';
    elseif (!preg_match('/^0?5\d{9}$/', $phone)) $errors[] = 'Phone number should look like 05XX XXX XX XX.';

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
    if ($form['plate'] === '') $errors[] = 'Plate is required.';
    if ($form['brand'] === '') $errors[] = 'Brand is required.';
    if ($form['model'] === '') $errors[] = 'Model is required.';
    if (strlen($form['serial_no']) < 5) $errors[] = 'Serial / VIN no must be at least 5 characters.';

    if ($form['km'] !== '') {
        if (!ctype_digit($form['km'])) $errors[] = 'Km must be a whole number (no letters, no minus).';
        elseif ((int)$form['km'] > 2000000) $errors[] = 'Km looks too high.';
    }

    if (mb_strlen($form['complaint']) < 5) $errors[] = 'Please write the customer complaint (at least 5 characters).';

    if (!$errors && $phone[0] !== '0') {
        $phone = '0' . $phone;
    }
    $form['phone_clean'] = $phone;

    return [$form, $errors];
}

const SORT_OPTIONS = [
    'newest' => 'Newest first',
    'oldest' => 'Oldest first',
    'updated' => 'Last updated',
    'customer' => 'Customer name (A-Z)',
    'total' => 'Highest total',
];

function sort_records(array $records, string $sort): array
{
    usort($records, function ($a, $b) use ($sort) {
        switch ($sort) {
            case 'oldest':
                return strcmp($a['created_at'], $b['created_at']);
            case 'updated':
                return strcmp($b['updated_at'], $a['updated_at']);
            case 'customer':
                return strcmp(normalize($a['customer_name']), normalize($b['customer_name']));
            case 'total':
                return calculate_cost($b)['total'] <=> calculate_cost($a)['total'];
            default:
                return strcmp($b['created_at'], $a['created_at']);
        }
    });
    return $records;
}

// how many days the car has been in the service
function days_in_service(array $r): int
{
    $end = in_array($r['status'], CLOSED_STATUSES) ? strtotime($r['updated_at']) : time();
    return max(0, (int)floor(($end - strtotime($r['created_at'])) / 86400));
}

// keeps the current filters in the link, only changes the given values
function page_url(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return '?' . http_build_query($params);
}
