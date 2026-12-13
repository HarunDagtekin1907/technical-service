<?php
// service statuses and the rules for moving between them

const STATUSES = [
    'received'         => ['label' => 'Received',          'color' => 'gray'],
    'diagnosis'        => ['label' => 'Diagnosis',         'color' => 'blue'],
    'waiting_approval' => ['label' => 'Waiting Approval',  'color' => 'orange'],
    'in_repair'        => ['label' => 'In Repair',         'color' => 'purple'],
    'testing'          => ['label' => 'Testing',           'color' => 'teal'],
    'ready'            => ['label' => 'Ready for Pickup',  'color' => 'green'],
    'delivered'        => ['label' => 'Delivered',         'color' => 'dark'],
    'cancelled'        => ['label' => 'Cancelled',         'color' => 'red'],
];

// normal path, used for the progress bar
const MAIN_FLOW = ['received', 'diagnosis', 'waiting_approval', 'in_repair', 'testing', 'ready', 'delivered'];

// record is locked after these
const CLOSED_STATUSES = ['delivered', 'cancelled'];

// parts/labor can only be changed in these steps
const EDITABLE_STATUSES = ['diagnosis', 'in_repair'];

// current status => [next status => button text + who can do it]
const TRANSITIONS = [
    'received' => [
        'diagnosis' => ['label' => 'Start diagnosis', 'roles' => ['technician', 'admin']],
    ],
    'diagnosis' => [
        'waiting_approval' => ['label' => 'Send cost to customer', 'roles' => ['technician', 'admin']],
    ],
    'waiting_approval' => [
        'in_repair' => ['label' => 'Customer approved, start repair', 'roles' => ['staff', 'admin']],
        'diagnosis' => ['label' => 'Back to diagnosis', 'roles' => ['technician', 'admin']],
        'cancelled' => ['label' => 'Customer rejected, cancel', 'roles' => ['staff', 'admin']],
    ],
    'in_repair' => [
        'testing' => ['label' => 'Repair done, send to test', 'roles' => ['technician', 'admin']],
    ],
    'testing' => [
        'ready' => ['label' => 'Test passed, ready for pickup', 'roles' => ['technician', 'admin']],
        'in_repair' => ['label' => 'Test failed, back to repair', 'roles' => ['technician', 'admin']],
    ],
    'ready' => [
        'delivered' => ['label' => 'Deliver to customer', 'roles' => ['staff', 'admin']],
    ],
];

function status_label(string $status): string
{
    return STATUSES[$status]['label'] ?? $status;
}

function status_badge(string $status): string
{
    $color = STATUSES[$status]['color'] ?? 'gray';
    return '<span class="badge badge-' . $color . '">' . e(status_label($status)) . '</span>';
}

// returns an error message, or null if the move is allowed
function check_transition(array $r, string $to, array $user, string $note, bool $skipCostCheck = false)
{
    if (in_array($r['status'], CLOSED_STATUSES)) {
        return 'This record is closed and can not be changed.';
    }

    $rule = TRANSITIONS[$r['status']][$to] ?? null;
    $adminCancel = ($to === 'cancelled' && $user['role'] === 'admin');

    if (!$rule && !$adminCancel) {
        return 'Can not go from "' . status_label($r['status']) . '" to "' . status_label($to) . '".';
    }
    if (!$adminCancel && !in_array($user['role'], $rule['roles'])) {
        return 'You are not allowed to do this step.';
    }

    // technicians can only work on their own records
    if ($user['role'] === 'technician') {
        if ($r['technician_id'] && $r['technician_id'] !== $user['id']) {
            return 'This record is assigned to another technician.';
        }
        if (!$r['technician_id'] && $r['status'] !== 'received') {
            return 'You need to take this record first.';
        }
    }

    if (mb_strlen(trim($note)) < 3) {
        return 'Please write a note (at least 3 characters) for this step.';
    }

    if ($to === 'waiting_approval' && !$skipCostCheck && calculate_cost($r)['total'] <= 0) {
        return 'Add at least one part or labor item before sending it to the customer.';
    }

    return null;
}

// buttons the current user can see on this record
function available_actions(array $r, array $user): array
{
    if (in_array($r['status'], CLOSED_STATUSES)) return [];

    $list = [];
    foreach (TRANSITIONS[$r['status']] ?? [] as $to => $rule) {
        if (check_transition($r, $to, $user, 'xxx', true) === null) {
            $list[$to] = $rule['label'];
        }
    }

    if ($user['role'] === 'admin' && !isset($list['cancelled'])) {
        $list['cancelled'] = 'Cancel record';
    }
    return $list;
}

function can_edit_cost(array $r, array $user): bool
{
    if (!in_array($r['status'], EDITABLE_STATUSES)) return false;
    if ($user['role'] === 'admin') return true;
    return $user['role'] === 'technician' && $r['technician_id'] === $user['id'];
}

// every action is saved with date + who did it + note
function add_history(array &$r, array $user, string $action, string $note = '', $from = null, $to = null): void
{
    $r['history'][] = [
        'date' => now(),
        'user_id' => $user['id'],
        'user' => $user['name'],
        'role' => $user['role'],
        'action' => $action,
        'from' => $from,
        'to' => $to,
        'note' => $note,
    ];
    $r['updated_at'] = now();
}
