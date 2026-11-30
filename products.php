<?php
require_once 'config.php';
require_login();
$page_title = 'Products';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    $id = (int)$_POST['delete_id'];
    db_exec("DELETE FROM products WHERE id=?", 'i', array($id));
    flash_set('Product deleted.');
    redirect_to('products.php');
}
$search = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per_page = 8;
$where = '';
$params = array();
$types = '';
if ($search !== '') {
    $where = " WHERE p.name LIKE ? OR p.sku LIKE ? OR b.name LIKE ? OR c.name LIKE ? OR s.name LIKE ?";
    $like = '%' . $search . '%';
    $params = array($like, $like, $like, $like, $like);
    $types = 'sssss';
}
$total = db_count("SELECT COUNT(*) AS total FROM products p LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN suppliers s ON s.id=p.supplier_id" . $where, $types, $params);
$pg = page_data($total, $page, $per_page);
$sql = "SELECT p.*,b.name AS brand_name,c.name AS category_name,s.name AS supplier_name
        FROM products p LEFT JOIN brands b ON b.id=p.brand_id
        LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN suppliers s ON s.id=p.supplier_id"
    . $where . " ORDER BY p.id DESC LIMIT " . (int)$per_page . " OFFSET " . (int)$pg['offset'];
$rows = db_rows($sql, $types, $params);
require 'header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">CATALOG</div>
        <h1>Products</h1>
        <p>Manage products, prices, stock and product details.</p>
    </div><a class="btn btn-primary" href="product_form.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add
        product</a>
</section>
<section class="panel">
    <div class="list-toolbar">
        <form class="search-form" method="get"><i class="fa-solid fa-magnifying-glass search-icon"
                aria-hidden="true"></i><input name="search" value="<?= e($search) ?>"
                placeholder="Search product, SKU, brand, category or supplier"><button
                class="btn btn-dark">Search</button>
            <?php if ($search !== ''): ?><a class="clear-link" href="products.php">Clear</a>
            <?php endif; ?>
        </form><span class="result-count">
            <?= $total ?> products
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Supplier</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong>
                            <?= e($row['name']) ?>
                        </strong><small class="cell-sub">
                            <?= e($row['description']) ?>
                        </small></td>
                    <td><span class="code-tag">
                            <?= e($row['sku']) ?>
                        </span></td>
                    <td>
                        <?= e($row['brand_name'] ? $row['brand_name'] : '—') ?>
                    </td>
                    <td>
                        <?= e($row['category_name'] ? $row['category_name'] : '—') ?>
                    </td>
                    <td>
                        <?= e($row['supplier_name'] ? $row['supplier_name'] : '—') ?>
                    </td>
                    <td>
                        <?= number_format((float)$row['price'], 2) ?>
                    </td>
                    <td><span class="stock-pill">
                            <?= (int)$row['quantity'] ?>
                        </span></td>
                    <td class="actions"><a class="action-edit" href="product_form.php?id=<?= (int)$row['id'] ?>"><i
                                class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit</a>
                        <form method="post" class="inline-form" data-confirm="Delete this product?">
                            <?= csrf_field() ?><input type="hidden" name="delete_id"
                                value="<?= (int)$row['id'] ?>"><button class="action-delete" type="submit"><i
                                    class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="8" class="empty-state">No products found. Try another search or add a product.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($pg['page'], $pg['pages'], $search); ?>
</section>
<?php require 'footer.php'; ?>
