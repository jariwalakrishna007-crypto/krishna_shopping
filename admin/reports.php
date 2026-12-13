<?php
/**
 * Krishna Shopping - Admin Sales Reports & Analytics
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Sales Reports';
$db = Database::getConnection();

$range = sanitize($_GET['range'] ?? 'all');
$whereDate = "";
if ($range === 'today') {
    $whereDate = " AND DATE(created_at) = CURDATE()";
} elseif ($range === '7days') {
    $whereDate = " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($range === '30days') {
    $whereDate = " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

// Summary Metrics
$summary = $db->query("
    SELECT 
        COALESCE(SUM(CASE WHEN order_status != 'Cancelled' THEN grand_total ELSE 0 END), 0) as total_revenue,
        COUNT(id) as total_orders,
        COUNT(CASE WHEN order_status = 'Delivered' THEN 1 END) as delivered_orders,
        COUNT(CASE WHEN order_status = 'Cancelled' THEN 1 END) as cancelled_orders,
        COALESCE(AVG(CASE WHEN order_status != 'Cancelled' THEN grand_total ELSE NULL END), 0) as avg_order_val
    FROM orders
    WHERE 1=1 $whereDate
")->fetch();

// Top Selling Products
$topProds = $db->query("
    SELECT p.name, p.featured_image, c.name as category_name,
           SUM(oi.quantity) as total_sold,
           SUM(oi.total_price) as total_revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.order_status != 'Cancelled' $whereDate
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
")->fetchAll();

// Category Performance
$catPerf = $db->query("
    SELECT c.name as category_name,
           COUNT(DISTINCT o.id) as order_count,
           SUM(oi.quantity) as items_sold,
           SUM(oi.total_price) as category_revenue
    FROM categories c
    JOIN products p ON c.id = p.category_id
    JOIN order_items oi ON p.id = oi.product_id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.order_status != 'Cancelled' $whereDate
    GROUP BY c.id
    ORDER BY category_revenue DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Sales & Financial Reports</h1>
    <span class="text-muted small">Real-time revenue performance, conversion insights and inventory movement</span>
  </div>
  
  <div class="btn-group btn-group-sm">
    <a href="<?= url('admin/reports.php?range=all') ?>" class="btn btn-outline-secondary <?= $range === 'all' ? 'active' : '' ?>">All Time</a>
    <a href="<?= url('admin/reports.php?range=today') ?>" class="btn btn-outline-secondary <?= $range === 'today' ? 'active' : '' ?>">Today</a>
    <a href="<?= url('admin/reports.php?range=7days') ?>" class="btn btn-outline-secondary <?= $range === '7days' ? 'active' : '' ?>">Last 7 Days</a>
    <a href="<?= url('admin/reports.php?range=30days') ?>" class="btn btn-outline-secondary <?= $range === '30days' ? 'active' : '' ?>">Last 30 Days</a>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Period Revenue</div>
        <div class="admin-stat-value text-primary"><?= format_price($summary['total_revenue']) ?></div>
      </div>
      <div class="admin-stat-icon icon-sales"><i class="fa-solid fa-sack-dollar"></i></div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Average Order Value</div>
        <div class="admin-stat-value text-dark"><?= format_price($summary['avg_order_val']) ?></div>
      </div>
      <div class="admin-stat-icon icon-orders"><i class="fa-solid fa-chart-line"></i></div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Orders Completed</div>
        <div class="admin-stat-value text-success"><?= $summary['delivered_orders'] ?> / <?= $summary['total_orders'] ?></div>
      </div>
      <div class="admin-stat-icon icon-products"><i class="fa-solid fa-circle-check"></i></div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="admin-stat-card">
      <div>
        <div class="admin-stat-title">Cancelled Rate</div>
        <div class="admin-stat-value text-danger"><?= $summary['total_orders'] > 0 ? round(($summary['cancelled_orders'] / $summary['total_orders']) * 100, 1) : 0 ?>%</div>
      </div>
      <div class="admin-stat-icon icon-pending"><i class="fa-solid fa-ban"></i></div>
    </div>
  </div>
</div>

<!-- Breakdown Sections -->
<div class="row g-4 mb-4">
  
  <!-- Left Column: Top Selling Products -->
  <div class="col-12 col-lg-6">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-ranking-star me-2 text-warning"></i>Top Selling Products</h5>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th class="text-center">Units Sold</th>
                <th class="text-end">Revenue</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($topProds)): ?>
                <tr><td colspan="3" class="text-center py-4 text-muted">No sales recorded for this period.</td></tr>
              <?php else: ?>
                <?php foreach ($topProds as $tp): ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <img src="<?= upload_url('products', $tp['featured_image']) ?>" class="rounded border" style="width: 38px; height: 38px; object-fit: contain;">
                        <div>
                          <div class="fw-bold text-dark text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($tp['name']) ?>">
                            <?= htmlspecialchars($tp['name']) ?>
                          </div>
                          <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($tp['category_name']) ?></span>
                        </div>
                      </div>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-light text-dark border"><?= $tp['total_sold'] ?> units</span>
                    </td>
                    <td class="text-end fw-bold text-primary"><?= format_price($tp['total_revenue']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Right Column: Category Distribution -->
  <div class="col-12 col-lg-6">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-chart-pie me-2 text-primary"></i>Category Performance</h5>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Category</th>
                <th class="text-center">Items Sold</th>
                <th class="text-end">Gross Sales</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($catPerf)): ?>
                <tr><td colspan="3" class="text-center py-4 text-muted">No category data available.</td></tr>
              <?php else: ?>
                <?php foreach ($catPerf as $cp): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= htmlspecialchars($cp['category_name']) ?></div>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-light text-dark border"><?= $cp['items_sold'] ?> units</span>
                    </td>
                    <td class="text-end fw-bold text-success"><?= format_price($cp['category_revenue']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
