<?php
/**
 * Krishna Shopping - Admin Dashboard
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Executive Dashboard';
$db = Database::getConnection();

// Metrics
$totalSales = $db->query("SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE order_status != 'Cancelled'")->fetchColumn();
$totalOrders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $db->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Pending'")->fetchColumn();
$totalProducts = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCategories = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Low Stock Count
$lowStockCount = $db->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 15 AND is_active = 1")->fetchColumn();

// Recent Orders
$ordersStmt = $db->query("
    SELECT o.*, u.name as customer_name, u.email as customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 6
");
$recentOrders = $ordersStmt->fetchAll();

// Low Stock Products
$lowStockStmt = $db->query("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.stock_quantity <= 15 AND p.is_active = 1
    ORDER BY p.stock_quantity ASC
    LIMIT 5
");
$lowStockProducts = $lowStockStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Store Overview Dashboard</h1>
    <span class="text-muted small">Welcome back, <?= htmlspecialchars(current_admin()['full_name']) ?>! Here is your business at a glance.</span>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('admin/product-add.php') ?>" class="btn btn-primary btn-sm fw-bold">
      <i class="fa-solid fa-plus me-1"></i> Add Product
    </a>
    <a href="<?= url('admin/reports.php') ?>" class="btn btn-outline-secondary btn-sm">
      <i class="fa-solid fa-chart-pie me-1"></i> Reports
    </a>
  </div>
</div>

<!-- Stat KPI Cards Grid -->
<div class="row g-3 mb-4">
  <!-- Revenue -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Total Sales Revenue</div>
        <div class="admin-stat-value text-primary"><?= format_price($totalSales) ?></div>
        <div class="small text-muted mt-1"><i class="fa-solid fa-arrow-trend-up text-success me-1"></i>Delivered & Active</div>
      </div>
      <div class="admin-stat-icon icon-sales">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>
  </div>

  <!-- Total Orders -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Total Orders Placed</div>
        <div class="admin-stat-value text-dark"><?= number_format($totalOrders) ?></div>
        <div class="small text-muted mt-1">Lifetime customer orders</div>
      </div>
      <div class="admin-stat-icon icon-orders">
        <i class="fa-solid fa-cart-shopping"></i>
      </div>
    </div>
  </div>

  <!-- Pending Orders -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Pending Orders</div>
        <div class="admin-stat-value text-danger"><?= number_format($pendingOrders) ?></div>
        <div class="small text-muted mt-1">Requires dispatch & packing</div>
      </div>
      <div class="admin-stat-icon icon-pending">
        <i class="fa-solid fa-clock-rotate-left"></i>
      </div>
    </div>
  </div>

  <!-- Total Products -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Active Products</div>
        <div class="admin-stat-value text-dark"><?= number_format($totalProducts) ?></div>
        <div class="small text-muted mt-1">In <?= $totalCategories ?> categories</div>
      </div>
      <div class="admin-stat-icon icon-products">
        <i class="fa-solid fa-boxes-stacked"></i>
      </div>
    </div>
  </div>

  <!-- Total Customers -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Registered Customers</div>
        <div class="admin-stat-value text-dark"><?= number_format($totalUsers) ?></div>
        <div class="small text-muted mt-1">Verified buyer accounts</div>
      </div>
      <div class="admin-stat-icon icon-users">
        <i class="fa-solid fa-users"></i>
      </div>
    </div>
  </div>

  <!-- Low Stock Alert -->
  <div class="col-12 col-sm-6 col-xl-4">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Low Stock Alert</div>
        <div class="admin-stat-value text-warning"><?= number_format($lowStockCount) ?></div>
        <div class="small text-muted mt-1">Items with &le; 15 units remaining</div>
      </div>
      <div class="admin-stat-icon" style="background: #fef3c7; color: #d97706;">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
    </div>
  </div>
</div>

<!-- Two Column Layout: Recent Orders & Low Stock -->
<div class="row g-4 mb-4">
  
  <!-- Left Column: Recent Orders -->
  <div class="col-12 col-xl-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Recent Orders</h5>
        <a href="<?= url('admin/orders.php') ?>" class="btn btn-outline-primary btn-sm">View All Orders</a>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Date</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentOrders)): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">No orders placed yet.</td></tr>
              <?php else: ?>
                <?php foreach ($recentOrders as $ord): ?>
                  <?php
                  $badgeCls = [
                      'Pending' => 'badge-pending',
                      'Processing' => 'badge-processing',
                      'Shipped' => 'badge-shipped',
                      'Delivered' => 'badge-delivered',
                      'Cancelled' => 'badge-cancelled'
                  ][$ord['order_status']] ?? 'bg-secondary';
                  ?>
                  <tr>
                    <td>
                      <a href="<?= url('admin/order-detail.php?id=' . $ord['id']) ?>" class="fw-bold text-primary">
                        <?= htmlspecialchars($ord['order_number']) ?>
                      </a>
                    </td>
                    <td>
                      <div class="fw-semibold text-dark"><?= htmlspecialchars($ord['customer_name'] ?? 'Guest') ?></div>
                      <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($ord['customer_email'] ?? '') ?></span>
                    </td>
                    <td class="fw-bold"><?= format_price($ord['grand_total']) ?></td>
                    <td>
                      <span class="badge bg-light text-dark border"><?= htmlspecialchars($ord['payment_method']) ?></span>
                    </td>
                    <td>
                      <span class="badge-status <?= $badgeCls ?>"><?= htmlspecialchars($ord['order_status']) ?></span>
                    </td>
                    <td class="text-muted"><?= date('d M, h:i A', strtotime($ord['created_at'])) ?></td>
                    <td class="text-end">
                      <a href="<?= url('admin/order-detail.php?id=' . $ord['id']) ?>" class="btn btn-outline-secondary btn-sm" title="View & Update Status">
                        <i class="fa-regular fa-eye"></i>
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
  </div>

  <!-- Right Column: Low Stock Alerts -->
  <div class="col-12 col-xl-4">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title text-warning"><i class="fa-solid fa-bell me-2"></i>Inventory Low Stock</h5>
        <a href="<?= url('admin/products.php') ?>" class="btn btn-outline-secondary btn-sm">All Inventory</a>
      </div>
      <div class="admin-card-body p-3">
        <?php if (empty($lowStockProducts)): ?>
          <div class="text-center text-muted py-4">All products have healthy inventory!</div>
        <?php else: ?>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($lowStockProducts as $p): ?>
              <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                <div class="d-flex align-items-center gap-2" style="max-width: 65%;">
                  <img src="<?= upload_url('products', $p['featured_image']) ?>" class="rounded border" style="width: 38px; height: 38px; object-fit: contain;">
                  <div class="text-truncate small">
                    <div class="fw-bold text-dark text-truncate" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></div>
                    <span class="text-muted"><?= htmlspecialchars($p['category_name']) ?></span>
                  </div>
                </div>
                <div class="text-end">
                  <span class="badge bg-danger mb-1"><?= $p['stock_quantity'] ?> left</span>
                  <div><a href="<?= url('admin/product-edit.php?id=' . $p['id']) ?>" class="small text-primary fw-semibold">Restock</a></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
