<?php
require_once 'config.php';
require_login();

$page_title = 'Dashboard';
$counts = array(
    'products' => db_count("SELECT COUNT(*) AS total FROM products"),
    'categories' => db_count("SELECT COUNT(*) AS total FROM categories"),
    'brands' => db_count("SELECT COUNT(*) AS total FROM brands"),
    'suppliers' => db_count("SELECT COUNT(*) AS total FROM suppliers")
);

$recent = db_rows("SELECT p.id,p.name,p.sku,p.price,p.quantity,b.name AS brand_name,c.name AS category_name
                   FROM products p
                   LEFT JOIN brands b ON b.id=p.brand_id
                   LEFT JOIN categories c ON c.id=p.category_id
                   ORDER BY p.id DESC LIMIT 6");

$quick_search = trim(isset($_GET['search']) ? $_GET['search'] : '');

// Html Section
require 'header.php';?>

<section class="page-heading">
    <div>
        <div class="eyebrow">OVERVIEW</div>
        <h1>Dashboard</h1>
        <p>Here is what's happening in your product workspace.</p>
    </div>

    <a class="btn btn-primary" href="product_form.php">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> 
        Add product
    </a>
</section>

<form class="global-search" method="get" action="products.php">
    <i class="fa-solid fa-magnifying-glass search-icon" aria-hidden="true"></i>
    <input name="search" value="<?= e($quick_search) ?>" placeholder="Quick search products by name or SKU...">
    <button class="btn btn-dark">Search products</button>
</form>

<div class="stat-grid">
    <article class="stat-card">
        <div class="stat-icon purple">
            <i class="fa-solid fa-box" aria-hidden="true"></i>
        </div>
        <div>
            <span>Total products</span>
            <strong><?= $counts['products'] ?></strong>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon blue">
            <i class="fa-solid fa-tags" aria-hidden="true"></i>
        </div>
        <div>
            <span>Total brands</span>
            <strong><?= $counts['brands'] ?></strong>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon orange">
            <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
        </div>
        <div>
            <span>Total categories</span>
            <strong><?= $counts['categories'] ?></strong></div>
    </article>

    <article class="stat-card">
        <div class="stat-icon green">
            <i class="fa-solid fa-truck" aria-hidden="true"></i>
        </div>
        <div>
            <span>Total suppliers</span>
            <strong><?= $counts['suppliers'] ?></strong>
        </div>
    </article>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Recently added products</h2>
            <p>Latest items saved in your catalog.</p>
        </div>
        <a class="text-link" href="products.php">
            View all products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
    
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $row): ?><tr>
                        <td><strong><?= e($row['name']) ?></strong></td>
                        <td><span class="code-tag"><?= e($row['sku']) ?></span></td>
                        <td><?= e($row['brand_name'] ? $row['brand_name'] : '—') ?></td>
                        <td><?= e($row['category_name'] ? $row['category_name'] : '—') ?></td>
                        <td><?= number_format((float)$row['price'], 2) ?></td>
                        <td><?= (int)$row['quantity'] ?></td>
                    </tr><?php endforeach; ?>
                <?php if (!$recent): ?><tr>
                        <td colspan="6" class="empty-state">No products yet. Add your first product to get started.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>