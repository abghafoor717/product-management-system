<?php
require_once 'config.php';
require_login();
$page_title = 'Suppliers';
$edit_id = (int)(isset($_GET['edit']) ? $_GET['edit'] : 0);
$current = array('name' => '', 'contact_person' => '', 'email' => '', 'phone' => '', 'address' => '');
$error = '';
if ($edit_id) {
    $found = db_one("SELECT * FROM suppliers WHERE id=?", 'i', array($edit_id));
    if (!$found) {
        flash_set('Supplier not found.', 'error');
        redirect_to('suppliers.php');
    }
    $current = $found;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    csrf_check();
    $current = array('name' => trim(isset($_POST['name']) ? $_POST['name'] : ''), 'contact_person' => trim(isset($_POST['contact_person']) ? $_POST['contact_person'] : ''), 'email' => trim(isset($_POST['email']) ? $_POST['email'] : ''), 'phone' => trim(isset($_POST['phone']) ? $_POST['phone'] : ''), 'address' => trim(isset($_POST['address']) ? $_POST['address'] : ''));
    if ($current['name'] === '') {
        $error = 'Supplier name is required.';
    } else {
        $v = array($current['name'], $current['contact_person'], $current['email'], $current['phone'], $current['address']);
        $ok = $edit_id ? db_exec("UPDATE suppliers SET name=?,contact_person=?,email=?,phone=?,address=? WHERE id=?", 'sssssi', array_merge($v, array($edit_id))) : db_exec("INSERT INTO suppliers(name,contact_person,email,phone,address) VALUES(?,?,?,?,?)", 'sssss', $v);
        if ($ok) {
            flash_set($edit_id ? 'Supplier updated successfully.' : 'Supplier added successfully.');
            redirect_to('suppliers.php');
        }
        $error = 'Could not save supplier. Check the information.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    db_exec("DELETE FROM suppliers WHERE id=?", 'i', array((int)$_POST['delete_id']));
    flash_set('Supplier deleted. Related products remain in the catalog.');
    redirect_to('suppliers.php');
}
$search = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 8;
$where = '';
$params = array();
$types = '';
if ($search !== '') {
    $where = ' WHERE name LIKE ? OR contact_person LIKE ? OR email LIKE ? OR phone LIKE ? OR address LIKE ?';
    $like = '%' . $search . '%';
    $params = array_fill(0, 5, $like);
    $types = 'sssss';
}
$total = db_count("SELECT COUNT(*) AS total FROM suppliers" . $where, $types, $params);
$pg = page_data($total, $page, $per);
$rows = db_rows("SELECT * FROM suppliers" . $where . " ORDER BY id DESC LIMIT " . $per . " OFFSET " . $pg['offset'], $types, $params);
require 'header.php'; ?>
<section class="page-heading">
    <div>
        <div class="eyebrow">PARTNERS</div>
        <h1>Suppliers</h1>
        <p>Store vendor and supplier contact information.</p>
    </div>
</section>
<div class="management-layout">
    <section class="panel list-panel">
        <div class="list-toolbar">
            <form class="search-form" method="get"><i class="fa-solid fa-magnifying-glass search-icon"
                    aria-hidden="true"></i><input name="search" value="<?= e($search) ?>"
                    placeholder="Search suppliers, contact, email or phone"><button class="btn btn-dark">Search</button>
            </form><span class="result-count">
                <?= $total ?> suppliers
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact person</th>
                        <th>Email / Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong>
                                <?= e($r['name']) ?>
                            </strong></td>
                        <td>
                            <?= e($r['contact_person']) ?>
                        </td>
                        <td>
                            <?= e($r['email']) ?><small class="cell-sub">
                                <?= e($r['phone']) ?>
                            </small>
                        </td>
                        <td>
                            <?= e($r['address']) ?>
                        </td>
                        <td class="actions"><a class="action-edit" href="suppliers.php?edit=<?= (int)$r['id'] ?>"><i
                                    class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit</a>
                            <form method="post" class="inline-form" data-confirm="Delete this supplier?">
                                <?= csrf_field() ?><input type="hidden" name="delete_id"
                                    value="<?= (int)$r['id'] ?>"><button class="action-delete"><i
                                        class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?>
                    <tr>
                        <td colspan="5" class="empty-state">No suppliers found.</td>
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
                <?= $edit_id ? 'Update supplier' : 'Add supplier' ?>
            </h2>
            <p>
                <?= $edit_id ? 'Edit supplier contact details.' : 'Add a vendor to your records.' ?>
            </p>
        </div>
        <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
        <?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?><input type="hidden" name="save_record" value="1"><label>Supplier name *<input
                    name="name" required value="<?= e($current['name']) ?>"></label><label>Contact person<input
                    name="contact_person" value="<?= e($current['contact_person']) ?>"></label><label>Email<input
                    type="email" name="email" value="<?= e($current['email']) ?>"></label><label>Phone<input
                    name="phone" value="<?= e($current['phone']) ?>"></label><label>Address<textarea name="address"
                    rows="3"><?= e($current['address']) ?></textarea></label><button class="btn btn-primary">
                <?= $edit_id ? '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update supplier' : '<i class="fa-solid fa-plus" aria-hidden="true"></i> Add supplier' ?>
            </button>
            <?php if ($edit_id): ?><a class="btn btn-light" href="suppliers.php">Cancel editing</a>
            <?php endif; ?>
        </form>
    </section>
</div>
<?php require 'footer.php'; ?>