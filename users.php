<?php
require_once 'config.php';
require_admin();
$page_title = 'Users';
$edit_id = (int)(isset($_GET['edit']) ? $_GET['edit'] : 0);
$current = array('name' => '', 'email' => '', 'role' => 'staff', 'status' => 'active', 'profile_image' => null);
$error = '';
if ($edit_id) {
    $found = db_one("SELECT id,name,email,role,status,profile_image FROM users WHERE id=?", 'i', array($edit_id));
    if (!$found) {
        flash_set('User not found.', 'error');
        redirect_to('users.php');
    }
    $current = $found;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    csrf_check();
    $current = array('name' => trim(isset($_POST['name']) ? $_POST['name'] : ''), 'email' => trim(isset($_POST['email']) ? $_POST['email'] : ''), 'role' => isset($_POST['role']) ? $_POST['role'] : 'staff', 'status' => isset($_POST['status']) ? $_POST['status'] : 'active', 'profile_image' => isset($current['profile_image']) ? $current['profile_image'] : null);
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $image_upload = profile_image_upload();
    if ($current['name'] === '' || !filter_var($current['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a name and a valid email address.';
    } elseif (!$edit_id && strlen($password) < 8) {
        $error = 'New users need a password with at least 8 characters.';
    } elseif ($edit_id && $password !== '' && strlen($password) < 8) {
        $error = 'A new password must have at least 8 characters.';
    } elseif ($image_upload['error'] !== '') {
        $error = $image_upload['error'];
    } else {
        $role = in_array($current['role'], array('admin', 'staff'), true) ? $current['role'] : 'staff';
        $profile_image = $image_upload['uploaded'] ? $image_upload['path'] : (isset($current['profile_image']) ? $current['profile_image'] : null);
        $status = in_array($current['status'], array('active', 'inactive'), true) ? $current['status'] : 'active';
        if ($edit_id) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ok = db_exec("UPDATE users SET name=?,email=?,role=?,status=?,password=?,profile_image=? WHERE id=?", 'ssssssi', array($current['name'], $current['email'], $role, $status, $hash, $profile_image, $edit_id));
            } else {
                $ok = db_exec("UPDATE users SET name=?,email=?,role=?,status=?,profile_image=? WHERE id=?", 'sssssi', array($current['name'], $current['email'], $role, $status, $profile_image, $edit_id));
            }
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ok = db_exec("INSERT INTO users(name,email,password,role,status,profile_image) VALUES(?,?,?,?,?,?)", 'ssssss', array($current['name'], $current['email'], $hash, $role, $status, $profile_image));
        }
        if ($ok) {
            if ($image_upload['uploaded'] && !empty($current['profile_image'])) {
                profile_image_delete($current['profile_image']);
            }
            flash_set($edit_id ? 'User updated successfully.' : 'User added successfully.');
            redirect_to('users.php');
        }
        if ($image_upload['uploaded']) {
            profile_image_delete($image_upload['path']);
        }
        $error = 'Could not save user. The email may already be registered.';
    }
    if ($error !== '' && isset($image_upload) && $image_upload['uploaded']) {
        profile_image_delete($image_upload['path']);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    $delete_id = (int)$_POST['delete_id'];
    if ($delete_id === (int)$_SESSION['user']['id']) {
        $error = 'You cannot delete the account currently signed in.';
    } else {
        $deleted_user = db_one("SELECT profile_image FROM users WHERE id=?", 'i', array($delete_id));
        db_exec("DELETE FROM users WHERE id=?", 'i', array($delete_id));
        if ($deleted_user) {
            profile_image_delete($deleted_user['profile_image']);
        }
        flash_set('User deleted.');
        redirect_to('users.php');
    }
}
$search = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 8;
$where = '';
$params = array();
$types = '';
if ($search !== '') {
    $where = ' WHERE name LIKE ? OR email LIKE ? OR role LIKE ? OR status LIKE ?';
    $like = '%' . $search . '%';
    $params = array_fill(0, 4, $like);
    $types = 'ssss';
}
$total = db_count("SELECT COUNT(*) AS total FROM users" . $where, $types, $params);
$pg = page_data($total, $page, $per);
$rows = db_rows("SELECT id,name,email,role,status,profile_image,created_at FROM users" . $where . " ORDER BY id DESC LIMIT " . $per . " OFFSET " . $pg['offset'], $types, $params);
require 'header.php'; ?>
<section class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>Users</h1>
        <p>Register and manage multiple users and their access permissions.</p>
    </div>
</section>
<div class="management-layout">
    <section class="panel list-panel">
        <div class="list-toolbar">
            <form class="search-form" method="get">
                <i class="fa-solid fa-magnifying-glass search-icon" aria-hidden="true"></i>
                <input name="search" value="<?= e($search) ?>" placeholder="Search name, email, role or status">
                <button class="btn btn-dark">Search</button>
            </form>
            <span class="result-count">
                <?= $total ?> users
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <div class="user-table-cell">
                                <?php if (!empty($r['profile_image'])): ?>
                                <img class="profile-avatar" src="<?= e($r['profile_image']) ?>" alt="Profile image">
                                <?php else: ?>
                                <span class="profile-avatar profile-avatar-fallback"><?= e(strtoupper(substr($r['name'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <strong><?= e($r['name']) ?></strong>
                            </div>
                        </td>
                        <td>
                            <?= e($r['email']) ?>
                        </td>
                        <td><span class="role-pill">
                                <?= e(ucfirst($r['role'])) ?>
                            </span></td>
                        <td><span class="status-pill <?= e($r['status']) ?>">
                                <?= e(ucfirst($r['status'])) ?>
                            </span></td>
                        <td class="actions"><a class="action-edit" href="users.php?edit=<?= (int)$r['id'] ?>"><i
                                    class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit</a>
                            <?php if ((int)$r['id'] !== (int)$_SESSION['user']['id']): ?>
                            <form method="post" class="inline-form" data-confirm="Delete this user?">
                                <?= csrf_field() ?><input type="hidden" name="delete_id"
                                    value="<?= (int)$r['id'] ?>"><button class="action-delete"><i
                                        class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?>
                    <tr>
                        <td colspan="5" class="empty-state">No users found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php pagination_links($pg['page'], $pg['pages'], $search); ?>
    </section>
    <section class="panel editor-panel">
        <div class="form-title">
            <h2>
                <?= $edit_id ? 'Update user' : 'Add user' ?>
            </h2>
            <p>
                <?= $edit_id ? 'Update the selected user account.' : 'Register another user for this system.' ?>
            </p>
        </div>
        <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
        <?php endif; ?>
        <form method="post" class="form-stack" enctype="multipart/form-data">
            <?= csrf_field() ?><input type="hidden" name="save_record" value="1"><label>Full name *<input name="name"
                    required value="<?= e($current['name']) ?>"></label><label>Email address *<input type="email"
                    name="email" required value="<?= e($current['email']) ?>"></label><label>Role<select name="role">
                    <option value="staff" <?=$current['role']==='staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?=$current['role']==='admin' ? 'selected' : '' ?>>Administrator</option>
                </select></label><label>Status<select name="status">
                    <option value="active" <?=$current['status']==='active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?=$current['status']==='inactive' ? 'selected' : '' ?>>Inactive</option>
                </select></label><label>Password
                <?= $edit_id ? '(leave blank to keep current)' : '*' ?><input type="password" name="password"
                    <?=$edit_id ? '' : 'required minlength="8"' ?> placeholder="
                <?= $edit_id ? 'Leave blank to keep current password' : 'At least 8 characters' ?>">
            </label><label>Profile image (optional)<input type="file" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
            <?php if (!empty($current['profile_image'])): ?>
            <div class="profile-image-preview"><img class="profile-avatar profile-avatar-large" src="<?= e($current['profile_image']) ?>" alt="Current profile image"><span>Current profile image</span></div>
            <?php endif; ?>
            <button class="btn btn-primary">
                <?= $edit_id ? '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update user' : '<i class="fa-solid fa-plus" aria-hidden="true"></i> Add user' ?>
            </button>
            <?php if ($edit_id): ?><a class="btn btn-light" href="users.php">Cancel editing</a>
            <?php endif; ?>
        </form>
    </section>
</div>
<?php require 'footer.php'; ?>