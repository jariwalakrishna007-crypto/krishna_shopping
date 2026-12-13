<?php
/**
 * Krishna Shopping - Admin Customers Management
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Manage Customers';
$db = Database::getConnection();

// Handle Status Toggle
if (isset($_GET['toggle_status'])) {
    $uId = (int)$_GET['toggle_status'];
    $stmt = $db->prepare("SELECT status FROM users WHERE id = ?");
    $stmt->execute([$uId]);
    $u = $stmt->fetch();
    if ($u) {
        $newStatus = ($u['status'] === 'active') ? 'blocked' : 'active';
        $up = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        $up->execute([$newStatus, $uId]);
        set_flash('success', 'Customer status updated to ' . $newStatus . '.');
    }
    redirect('admin/customers.php');
}

$search = sanitize($_GET['q'] ?? '');

$sql = "
    SELECT u.*, 
           COUNT(o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.grand_total ELSE 0 END), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Registered Customers</h1>
    <span class="text-muted small">Total <?= count($customers) ?> customer accounts</span>
  </div>
</div>

<!-- Search Form -->
<div class="card shadow-sm border mb-4">
  <div class="card-body p-3">
    <form action="<?= url('admin/customers.php') ?>" method="GET" class="row g-2 align-items-center">
      <div class="col-12 col-md-8">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search by customer name, email or phone..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-12 col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Search</button>
        <?php if (!empty($search)): ?>
          <a href="<?= url('admin/customers.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Customer Name</th>
            <th>Contact Details</th>
            <th class="text-center">Orders</th>
            <th>Total Spent</th>
            <th>Joined Date</th>
            <th>Status</th>
            <th class="text-end" style="width: 120px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($customers)): ?>
            <tr><td colspan="8" class="text-center py-4 text-muted">No customers found.</td></tr>
          <?php else: ?>
            <?php foreach ($customers as $c): ?>
              <tr>
                <td>#<?= $c['id'] ?></td>
                <td>
                  <div class="fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></div>
                </td>
                <td>
                  <div><i class="fa-regular fa-envelope me-1 text-muted"></i><?= htmlspecialchars($c['email']) ?></div>
                  <?php if (!empty($c['phone'])): ?>
                    <span class="text-muted" style="font-size: 0.75rem;"><i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($c['phone']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <span class="badge bg-light text-dark border"><?= $c['total_orders'] ?> orders</span>
                </td>
                <td class="fw-bold text-primary"><?= format_price($c['total_spent']) ?></td>
                <td class="text-muted"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                <td>
                  <span class="badge-status <?= $c['status'] === 'active' ? 'badge-active' : 'badge-blocked' ?>">
                    <?= ucfirst($c['status']) ?>
                  </span>
                </td>
                <td class="text-end">
                  <?php if ($c['status'] === 'active'): ?>
                    <a href="<?= url('admin/customers.php?toggle_status=' . $c['id']) ?>" class="btn btn-outline-danger btn-sm" title="Deactivate/Block User" onclick="return confirm('Block this customer from logging in?');">
                      Block
                    </a>
                  <?php else: ?>
                    <a href="<?= url('admin/customers.php?toggle_status=' . $c['id']) ?>" class="btn btn-outline-success btn-sm" title="Reactivate User">
                      Unblock
                    </a>
                  <?php endif; ?>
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
