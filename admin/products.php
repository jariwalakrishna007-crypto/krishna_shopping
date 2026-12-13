<?php
/**
 * Krishna Shopping - Admin Products Management
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Manage Products';
$db = Database::getConnection();

$search = sanitize($_GET['q'] ?? '');
$catId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

$sql = "
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.sku LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
}

if ($catId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $catId;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Manage Products Catalog</h1>
    <span class="text-muted small">Total <?= count($products) ?> products in inventory</span>
  </div>
  <a href="<?= url('admin/product-add.php') ?>" class="btn btn-primary fw-bold">
    <i class="fa-solid fa-plus me-1"></i> Add New Product
  </a>
</div>

<!-- Search & Category Filter Card -->
<div class="card shadow-sm border mb-4">
  <div class="card-body p-3">
    <form action="<?= url('admin/products.php') ?>" method="GET" class="row g-2 align-items-center">
      <div class="col-12 col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search by name, SKU..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-12 col-md-4">
        <select name="category_id" class="form-select form-select-sm">
          <option value="0">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $catId === $cat['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Filter</button>
        <?php if (!empty($search) || $catId > 0): ?>
          <a href="<?= url('admin/products.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Products Table -->
<div class="admin-card">
  <div class="admin-card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th style="width: 60px;">Image</th>
            <th>Product Name & SKU</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Badges</th>
            <th>Status</th>
            <th class="text-end" style="width: 120px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
            <tr><td colspan="8" class="text-center py-4 text-muted">No products found matching your search.</td></tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <img src="<?= upload_url('products', $p['featured_image']) ?>" class="rounded border" style="width: 48px; height: 48px; object-fit: contain;">
                </td>
                <td>
                  <div class="fw-bold text-dark text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($p['name']) ?>">
                    <?= htmlspecialchars($p['name']) ?>
                  </div>
                  <span class="text-muted" style="font-size: 0.75rem;">SKU: <?= htmlspecialchars($p['sku'] ?? 'N/A') ?></span>
                </td>
                <td>
                  <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['category_name']) ?></span>
                </td>
                <td>
                  <div class="fw-bold"><?= format_price($p['discount_price'] ?? $p['price']) ?></div>
                  <?php if (!empty($p['discount_price'])): ?>
                    <span class="text-muted text-decoration-line-through small"><?= format_price($p['price']) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($p['stock_quantity'] <= 5): ?>
                    <span class="badge bg-danger"><?= $p['stock_quantity'] ?> units</span>
                  <?php elseif ($p['stock_quantity'] <= 15): ?>
                    <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?> units</span>
                  <?php else: ?>
                    <span class="badge bg-success"><?= $p['stock_quantity'] ?> in stock</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($p['is_featured']): ?><span class="badge bg-primary">Featured</span><?php endif; ?>
                  <?php if ($p['is_trending']): ?><span class="badge bg-info text-dark">Trending</span><?php endif; ?>
                  <?php if ($p['is_bestseller']): ?><span class="badge bg-warning text-dark">Bestseller</span><?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= $p['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
                <td class="text-end">
                  <a href="<?= url('products/detail.php?id=' . $p['id']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="View in Store">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                  </a>
                  <a href="<?= url('admin/product-edit.php?id=' . $p['id']) ?>" class="btn btn-outline-primary btn-sm" title="Edit Product">
                    <i class="fa-regular fa-pen-to-square"></i>
                  </a>
                  <a href="<?= url('admin/product-delete.php?id=' . $p['id']) ?>" class="btn btn-outline-danger btn-sm btn-confirm-delete" title="Delete Product">
                    <i class="fa-regular fa-trash-can"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
