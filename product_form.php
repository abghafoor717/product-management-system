<?php
require_once 'config.php';
require_login();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$is_edit = $id > 0;
$product = array('name' => '', 'sku' => '', 'brand_id' => '', 'category_id' => '', 'supplier_id' => '', 'description' => '', 'price' => '0.00', 'quantity' => '0');
if ($is_edit) {
    $found = db_one("SELECT * FROM products WHERE id=?", 'i', array($id));
    if (!$found) {
        flash_set('Product not found.', 'error');
        redirect_to('products.php');
    }
    $product = $found;
}
$brands = db_rows("SELECT id,name FROM brands ORDER BY name");
$categories = db_rows("SELECT id,name FROM categories ORDER BY name");
$suppliers = db_rows("SELECT id,name FROM suppliers ORDER BY name");
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $product = array(
        'name' => trim(isset($_POST['name']) ? $_POST['name'] : ''),
        'sku' => trim(isset($_POST['sku']) ? $_POST['sku'] : ''),
        'brand_id' => (isset($_POST['brand_id']) && $_POST['brand_id'] !== '') ? (int)$_POST['brand_id'] : null,
        'category_id' => (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? (int)$_POST['category_id'] : null,
        'supplier_id' => (isset($_POST['supplier_id']) && $_POST['supplier_id'] !== '') ? (int)$_POST['supplier_id'] : null,
        'description' => trim(isset($_POST['description']) ? $_POST['description'] : ''),
        'price' => max(0, (float)(isset($_POST['price']) ? $_POST['price'] : 0)),
        'quantity' => max(0, (int)(isset($_POST['quantity']) ? $_POST['quantity'] : 0))
    );
    if ($product['name'] === '' || $product['sku'] === '') {
        $error = 'Product name and SKU are required.';
    } else {
        $values = array($product['name'], $product['sku'], $product['brand_id'], $product['category_id'], $product['supplier_id'], $product['description'], $product['price'], $product['quantity']);
        if ($is_edit) {
            $values[] = $id;
            $ok = db_exec("UPDATE products SET name=?,sku=?,brand_id=?,category_id=?,supplier_id=?,description=?,price=?,quantity=? WHERE id=?", 'ssiiisdii', $values);
        } else {
            $ok = db_exec("INSERT INTO products(name,sku,brand_id,category_id,supplier_id,description,price,quantity) VALUES(?,?,?,?,?,?,?,?)", 'ssiiisdi', $values);
        }
        if ($ok) {
            flash_set($is_edit ? 'Product updated successfully.' : 'Product added successfully.');
            redirect_to('products.php');
        }
        $error = 'Could not save product. Check whether the SKU is already used.';
    }
}
$page_title = $is_edit ? 'Update Product' : 'Add Product';
require 'header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">CATALOG</div>
        <h1>
            <?= $is_edit ? 'Update product' : 'Add new product' ?>
        </h1>
        <p>
            <?= $is_edit ? 'Change the information for this product.' : 'Enter the details of the product you want to add.' ?>
        </p>
    </div><a class="btn btn-light" href="products.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to
        products</a>
</section>
<section class="panel form-panel">
    <div class="form-title">
        <h2>Product information</h2>
        <p>Fields marked with * are required.</p>
    </div>
    <?php if ($error !== ''): ?>
    <div class="alert error">
        <?= e($error) ?>
    </div>
    <?php endif; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label>Product name *<input name="name" required maxlength="180" value="<?= e($product['name']) ?>"
                placeholder="Enter product name"></label>
        <label>SKU / Product code *<input name="sku" required maxlength="80" value="<?= e($product['sku']) ?>"
                placeholder="e.g. PRD-1001"></label>
        <label>Brand<select name="brand_id">
                <option value="">Select brand</option>
                <?php foreach ($brands as $item): ?>
                <option value="<?= (int)$item['id'] ?>" <?=(string)$product['brand_id']===(string)$item['id']
                    ? 'selected' : '' ?>>
                    <?= e($item['name']) ?>
                </option>
                <?php endforeach; ?>
            </select></label>
        <label>Category<select name="category_id">
                <option value="">Select category</option>
                <?php foreach ($categories as $item): ?>
                <option value="<?= (int)$item['id'] ?>" <?=(string)$product['category_id']===(string)$item['id']
                    ? 'selected' : '' ?>>
                    <?= e($item['name']) ?>
                </option>
                <?php endforeach; ?>
            </select></label>
        <label>Supplier<select name="supplier_id">
                <option value="">Select supplier</option>
                <?php foreach ($suppliers as $item): ?>
                <option value="<?= (int)$item['id'] ?>" <?=(string)$product['supplier_id']===(string)$item['id']
                    ? 'selected' : '' ?>>
                    <?= e($item['name']) ?>
                </option>
                <?php endforeach; ?>
            </select></label>
        <label>Price<input type="number" name="price" min="0" step="0.01" value="<?= e($product['price']) ?>"></label>
        <label>Quantity / Stock<input type="number" name="quantity" min="0" step="1"
                value="<?= e($product['quantity']) ?>"></label>
        <label class="full-width">Description<textarea name="description" rows="4"
                placeholder="Optional product details"><?= e($product['description']) ?></textarea></label>
        <div class="form-actions full-width"><button class="btn btn-primary" type="submit">
                <?= $is_edit ? '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update product' : '<i class="fa-solid fa-plus" aria-hidden="true"></i> Add product' ?>
            </button><a class="btn btn-light" href="products.php">Cancel</a></div>
    </form>
</section>
<?php require 'footer.php'; ?>