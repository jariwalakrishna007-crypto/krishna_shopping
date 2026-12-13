<?php
/**
 * Krishna Shopping - Admin Categories Management
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Manage Categories';
$db = Database::getConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $del = $db->prepare("DELETE FROM categories WHERE id = ?");
    $del->execute([$delId]);
    set_flash('success', 'Category deleted successfully.');
    redirect('admin/categories.php');
}

// Handle Form Submission (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
    $name = trim(sanitize($_POST['name'] ?? ''));
    $slug = trim(sanitize($_POST['slug'] ?? ''));
    $icon = trim(sanitize($_POST['icon'] ?? 'fa-tags'));
    $desc = trim(sanitize($_POST['description'] ?? ''));
    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;

    if (empty($name)) {
        set_flash('danger', 'Category name cannot be empty.');
    } else {
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        }

        if ($editId > 0) {
            $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, icon = ?, description = ?, is_featured = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $icon, $desc, $isFeatured, $editId]);
            set_flash('success', 'Category "' . htmlspecialchars($name) . '" updated successfully.');
        } else {
            $stmt = $db->prepare("INSERT INTO categories (name, slug, icon, description, is_featured) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $icon, $desc, $isFeatured]);
            set_flash('success', 'Category "' . htmlspecialchars($name) . '" added successfully.');
        }
        redirect('admin/categories.php');
    }
}

// Fetch all categories with product count
$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.id ASC
")->fetchAll();

// Check if editing
$editCat = null;
if (isset($_GET['edit'])) {
    $eId = (int)$_GET['edit'];
    $eStmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $eStmt->execute([$eId]);
    $editCat = $eStmt->fetch();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Product Categories</h1>
    <span class="text-muted small">Organize your store catalog into browseable sections</span>
  </div>
</div>

<div class="row g-4">
  
  <!-- Left Column: Add / Edit Category Form -->
  <div class="col-12 col-lg-4">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><?= $editCat ? 'Edit Category' : 'Add New Category' ?></h5>
      </div>
      <div class="admin-card-body">
        <form action="<?= url('admin/categories.php') ?>" method="POST">
          <?php if ($editCat): ?>
            <input type="hidden" name="edit_id" value="<?= $editCat['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label small fw-bold">Category Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Smart Watches" value="<?= htmlspecialchars($editCat['name'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">URL Slug (Optional)</label>
            <input type="text" name="slug" class="form-control" placeholder="auto-generated if empty" value="<?= htmlspecialchars($editCat['slug'] ?? '') ?>">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Font Awesome Icon Class</label>
            <div class="input-group">
              <span class="input-group-text bg-light"><i class="fa-solid <?= htmlspecialchars($editCat['icon'] ?? 'fa-tags') ?>"></i></span>
              <input type="text" name="icon" class="form-control" placeholder="e.g. fa-laptop, fa-mobile-screen" value="<?= htmlspecialchars($editCat['icon'] ?? 'fa-tags') ?>">
            </div>
            <div class="form-text small">Examples: fa-laptop, fa-mobile-screen, fa-headphones, fa-shirt</div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Description</label>
            <textarea name="description" rows="2" class="form-control" placeholder="Brief category summary"><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
          </div>

          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatCheck" <?= !empty($editCat['is_featured']) || !$editCat ? 'checked' : '' ?>>
            <label class="form-check-label small fw-bold" for="isFeatCheck">Show in Navbar & Top Strip</label>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary fw-bold flex-grow-1">
              <i class="fa-solid fa-floppy-disk me-1"></i> <?= $editCat ? 'Update Category' : 'Create Category' ?>
            </button>
            <?php if ($editCat): ?>
              <a href="<?= url('admin/categories.php') ?>" class="btn btn-outline-secondary">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column: Categories List -->
  <div class="col-12 col-lg-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title">Existing Categories (<?= count($categories) ?>)</h5>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th style="width: 50px;">Icon</th>
                <th>Category Name</th>
                <th>Slug</th>
                <th class="text-center">Products</th>
                <th class="text-center">Featured</th>
                <th class="text-end" style="width: 100px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $cat): ?>
                <tr>
                  <td class="text-center fs-5 text-primary">
                    <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i>
                  </td>
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($cat['name']) ?></div>
                    <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($cat['description'] ?? '') ?></span>
                  </td>
                  <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                  <td class="text-center">
                    <span class="badge bg-light text-dark border"><?= $cat['product_count'] ?> items</span>
                  </td>
                  <td class="text-center">
                    <span class="badge <?= $cat['is_featured'] ? 'bg-success' : 'bg-secondary' ?>">
                      <?= $cat['is_featured'] ? 'Yes' : 'No' ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <a href="<?= url('admin/categories.php?edit=' . $cat['id']) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                      <i class="fa-regular fa-pen-to-square"></i>
                    </a>
                    <a href="<?= url('admin/categories.php?delete=' . $cat['id']) ?>" class="btn btn-outline-danger btn-sm btn-confirm-delete" title="Delete">
                      <i class="fa-regular fa-trash-can"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
