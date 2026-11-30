<?php
require_once 'config.php';
require_login();

$page_title = 'Categories';
$edit_id = (int)(isset($_GET['edit']) ? $_GET['edit'] : 0);
$current = array('name' => '', 'description' => '');
$error = '';

if ($edit_id) {
    $found = db_one("SELECT * FROM categories WHERE id=?", 'i', array($edit_id));
    if (!$found) {
        flash_set('Category not found.', 'error');
        redirect_to('categories.php');
    }
    $current = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    csrf_check();
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    if ($name === '') {
        $error = 'Category name is required.';
        $current['name'] = $name;
        $current['description'] = $description;
    } else {
        $ok = $edit_id ? db_exec("UPDATE categories SET name=?,description=? WHERE id=?", 'ssi', array($name, $description, $edit_id)) : db_exec("INSERT INTO categories(name,description) VALUES(?,?)", 'ss', array($name, $description));
        if ($ok) {
            flash_set($edit_id ? 'Category updated successfully.' : 'Category added successfully.');
            redirect_to('categories.php');
        }
        $error = 'Could not save category. The name may already exist.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    db_exec("DELETE FROM categories WHERE id=?", 'i', array((int)$_POST['delete_id']));
    flash_set('Category deleted. Products using it are kept with no category.');
    redirect_to('categories.php');
}

$search = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 8;
$where = '';
$params = array();
$types = '';

if ($search !== '') {
    $where = ' WHERE name LIKE ? OR description LIKE ?';
    $like = '%' . $search . '%';
    $params = array($like, $like);
    $types = 'ss';
}

$total = db_count("SELECT COUNT(*) AS total FROM categories" . $where, $types, $params);
$pg = page_data($total, $page, $per);
$rows = db_rows("SELECT * FROM categories" . $where . " ORDER BY id DESC LIMIT " . $per . " OFFSET " . $pg['offset'], $types, $params);

// Html Section
require 'header.php'; ?>
<section class="page-heading">
    <div>
        <div class="eyebrow">CATALOG SETTINGS</div>
        <h1>Categories</h1>
        <p>Organize products by category. Categories are independent from brands.</p>
    </div>
</section>

<div class="management-layout">
    <section class="panel list-panel">
        <div class="list-toolbar">
            <form class="search-form" method="get">
                <i class="fa-solid fa-magnifying-glass search-icon" aria-hidden="true"></i>
                <input name="search" value="<?= e($search) ?>" placeholder="Search categories...">
                <button class="btn btn-dark">Search</button>
            </form>
            <span class="result-count"><?= $total ?> categories</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Category name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($rows as $r): ?><tr>
                            <td>
                                <strong><?= e($r['name']) ?></strong>
                            </td>
                            <td><?= e($r['description']) ?></td>
                            <td class="actions">
                                <a class="action-edit" href="categories.php?edit=<?= (int)$r['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> 
                                    Edit
                                </a>
                                <form method="post" class="inline-form" data-confirm="Delete this category?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
                                    <button class="action-delete">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                            <td colspan="3" class="empty-state">No categories found.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div><?php pagination_links($pg['page'], $pg['pages'], $search); ?>
    </section>

    <section class="panel editor-panel">
        <div class="form-title">
            <h2><?= $edit_id ? 'Update category' : 'Add category' ?></h2>
            <p><?= $edit_id ? 'Edit the selected category.' : 'Create a new product category.' ?></p>
        </div>
        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>

            <?php endif; ?>
            <form method="post" class="form-stack"><?= csrf_field() ?>
            <input type="hidden" name="save_record" value="1">
            <label>Category name *
                <input name="name" required value="<?= e($current['name']) ?>" placeholder="e.g. Electronics">
            </label>
            <label>Description
                <textarea name="description" rows="4"><?= e($current['description']) ?></textarea>
            </label>
            <button class="btn btn-primary">
                <?= $edit_id ? '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> 
                Update category' : '<i class="fa-solid fa-plus" aria-hidden="true"></i> 
                Add category' ?>
            </button>
            <?php if ($edit_id): ?>
                <a class="btn btn-light" href="categories.php">Cancel editing</a>
                <?php endif; ?>
            </form>
    </section>
</div>
<?php require 'footer.php'; ?>