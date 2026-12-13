<?php
require 'includes/init.php';
$user = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        if (mb_strlen($name) < 3 || !preg_match('/^[a-zA-Z0-9_.]{3,20}$/', $username)
            || strlen($password) < 4 || !isset(ROLES[$role])) {
            flash('Please check the fields (password must be at least 4 characters).', 'error');
        } else {
            $err = update_json('users', function (array &$users) use ($name, $username, $password, $role) {
                foreach ($users as $u) {
                    if (strtolower($u['username']) === strtolower($username)) return 'This username is taken.';
                }
                $users[] = make_user(new_id(), $name, $username, $password, $role);
                return null;
            });
            $err ? flash($err, 'error') : flash('User added.');
        }
    }

    if ($action === 'toggle') {
        $id = $_POST['id'];
        if ($id === $user['id']) {
            flash('You can\'t disable your own account.', 'error');
        } else {
            update_json('users', function (array &$users) use ($id) {
                foreach ($users as &$u) {
                    if ($u['id'] === $id) $u['active'] = !$u['active'];
                }
            });
            flash('User updated.');
        }
    }

    if ($action === 'password') {
        $id = $_POST['id'];
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 4) {
            flash('Password must be at least 4 characters.', 'error');
        } else {
            update_json('users', function (array &$users) use ($id, $newPass) {
                foreach ($users as &$u) {
                    if ($u['id'] === $id) $u['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
                }
            });
            flash('Password changed.');
        }
    }

    redirect('users.php');
}

$users = read_json('users');
$title = 'Users';
require 'includes/header.php';
?>

<div class="page-head"><h1>Users</h1></div>

<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <h2>Add User</h2>
    <div class="grid-4">
        <label>Full name <input name="name" required></label>
        <label>Username <input name="username" required></label>
        <label>Password <input type="password" name="password" minlength="4" required></label>
        <label>Role
            <select name="role">
                <?php foreach (ROLES as $key => $label): ?>
                    <option value="<?= $key ?>"><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <button class="btn">Add User</button>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead>
        <tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Change password</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr class="<?= $u['active'] ? '' : 'disabled' ?>">
                <td><?= e($u['name']) ?></td>
                <td><code><?= e($u['username']) ?></code></td>
                <td><?= ROLES[$u['role']] ?></td>
                <td><?= $u['active'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-gray">Disabled</span>' ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <input type="password" name="new_password" placeholder="New password" class="mid-input" minlength="4" required>
                        <button class="btn btn-small btn-light">Save</button>
                    </form>
                </td>
                <td>
                    <?php if ($u['id'] !== $user['id']): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-small <?= $u['active'] ? 'btn-danger' : '' ?>"><?= $u['active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>
