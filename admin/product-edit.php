<?php
/**
 * Krishna Shopping - Edit Product & Manage Multiple Photos
 */
require_once dirname(__DIR__) . '/config/app.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getConnection();

// Handle Delete Single Gallery Image
if (isset($_GET['del_gal'])) {
    $galId = (int)$_GET['del_gal'];
    $delStmt = $db->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
    $delStmt->execute([$galId, $productId]);
    set_flash('success', 'Gallery photo removed.');
    redirect('admin/product-edit.php?id=' . $productId);
}

// Fetch Product
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('danger', 'Product not found.');
    redirect('admin/products.php');
}

$adminTitle = 'Edit: ' . $product['name'];
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $name = trim(sanitize($_POST['name'] ?? ''));
    $slug = trim(sanitize($_POST['slug'] ?? ''));
    $sku = trim(sanitize($_POST['sku'] ?? ''));
    $price = (float)($_POST['price'] ?? 0);
    $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $stock = (int)($_POST['stock_quantity'] ?? 0);
    $shortDesc = trim(sanitize($_POST['short_description'] ?? ''));
    $desc = trim($_POST['description'] ?? '');

    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
    $isTrending = !empty($_POST['is_trending']) ? 1 : 0;
    $isBestseller = !empty($_POST['is_bestseller']) ? 1 : 0;
    $isActive = !empty($_POST['is_active']) ? 1 : 0;

    if (empty($name) || $categoryId <= 0 || $price <= 0) {
        $error = 'Please fill all mandatory fields: Product Name, Category, and valid Price.';
    } else {
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        }

        $chk = $db->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
        $chk->execute([$slug, $productId]);
        if ($chk->fetch()) {
            $slug .= '-' . rand(100, 999);
        }

        // Handle Main Photo Replacement
        $featuredImage = $product['featured_image'];
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['featured_image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image format. Allowed: JPG, PNG, WEBP, SVG.';
            } else {
                $newFilename = 'prod_' . uniqid() . '.' . $ext;
                $dest = ROOT_PATH . '/uploads/products/' . $newFilename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $featuredImage = $newFilename;
                }
            }
        }

        if (empty($error)) {
            $upStmt = $db->prepare("
                UPDATE products 
                SET category_id = ?, name = ?, slug = ?, short_description = ?, description = ?, 
                    price = ?, discount_price = ?, stock_quantity = ?, sku = ?, featured_image = ?, 
                    is_featured = ?, is_trending = ?, is_bestseller = ?, is_active = ?
                WHERE id = ?
            ");
            $upStmt->execute([
                $categoryId, $name, $slug, $shortDesc, $desc, $price, $discountPrice, $stock, $sku, $featuredImage,
                $isFeatured, $isTrending, $isBestseller, $isActive, $productId
            ]);

            // Handle Additional Gallery Photos Upload
            if (!empty($_FILES['gallery_images']['name'][0])) {
                $count = count($_FILES['gallery_images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if ($_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                        $gExt = strtolower(pathinfo($_FILES['gallery_images']['name'][$i], PATHINFO_EXTENSION));
                        if (in_array($gExt, $allowed)) {
                            $gFilename = 'prod_gal_' . uniqid() . '_' . $i . '.' . $gExt;
                            $gDest = ROOT_PATH . '/uploads/products/' . $gFilename;
                            if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], $gDest)) {
                                $db->prepare("INSERT INTO product_images (product_id, image_url, sort_order) VALUES (?, ?, 2)")
                                   ->execute([$productId, $gFilename]);
                            }
                        }
                    }
                }
            }

            set_flash('success', 'Product "' . htmlspecialchars($name) . '" updated successfully.');
            redirect('admin/products.php');
        }
    }
}

// Fetch Gallery Images
$galleryStmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
$galleryStmt->execute([$productId]);
$galleryImages = $galleryStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Edit Product & Photos</h1>
    <span class="text-muted small">Update product details, pricing, inventory, and manage image gallery</span>
  </div>
  <a href="<?= url('admin/products.php') ?>" class="btn btn-outline-secondary btn-sm">
    <i class="fa-solid fa-arrow-left me-1"></i> Back to Products
  </a>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger py-2 small mb-4">
    <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
  </div>
<?php endif; ?>

<form action="<?= url('admin/product-edit.php?id=' . $productId) ?>" method="POST" enctype="multipart/form-data">
  <div class="row g-4">
    
    <!-- Left Column: Details -->
    <div class="col-12 col-lg-8">
      
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title">General Information</h5>
        </div>
        <div class="admin-card-body">
          
          <div class="mb-3">
            <label class="form-label small fw-bold">Product Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $product['name']) ?>" required>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
              <label class="form-label small fw-bold">Category *</label>
              <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? $product['category_id']) == $cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label small fw-bold">SKU Code</label>
              <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($_POST['sku'] ?? $product['sku']) ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">URL Slug</label>
            <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($_POST['slug'] ?? $product['slug']) ?>">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Short Summary</label>
            <textarea name="short_description" rows="2" class="form-control"><?= htmlspecialchars($_POST['short_description'] ?? $product['short_description']) ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Full Detailed Description</label>
            <textarea name="description" rows="5" class="form-control"><?= htmlspecialchars($_POST['description'] ?? $product['description']) ?></textarea>
          </div>

        </div>
      </div>

      <!-- Pricing & Stock -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title">Pricing & Inventory</h5>
        </div>
        <div class="admin-card-body">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Regular Price (MRP) ₹ *</label>
              <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($_POST['price'] ?? $product['price']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Discount Price (Offer) ₹</label>
              <input type="number" step="0.01" name="discount_price" class="form-control" value="<?= htmlspecialchars($_POST['discount_price'] ?? $product['discount_price']) ?>">
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Stock Quantity *</label>
              <input type="number" name="stock_quantity" class="form-control" value="<?= htmlspecialchars($_POST['stock_quantity'] ?? $product['stock_quantity']) ?>" required>
            </div>
          </div>
        </div>
      </div>

      <!-- Existing Gallery Photos Grid -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h5 class="admin-card-title"><i class="fa-solid fa-images text-primary me-2"></i>Current Product Gallery (<?= count($galleryImages) ?> photos)</h5>
        </div>
        <div class="admin-card-body">
          <?php if (empty($galleryImages)): ?>
            <p class="text-muted small mb-0">No gallery photos uploaded yet. Use the upload field on the right to add photos.</p>
          <?php else: ?>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($galleryImages as $img): ?>
                <div class="position-relative p-1 border rounded bg-white text-center" style="width: 100px;">
                  <img src="<?= upload_url('products', $img['image_url']) ?>" class="rounded" style="width: 90px; height: 90px; object-fit: contain;">
                  <?php if ($img['image_url'] === $product['featured_image']): ?>
                    <span class="badge bg-primary position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">Main</span>
                  <?php else: ?>
                    <a href="<?= url('admin/product-edit.php?id=' . $productId . '&del_gal=' . $img['id']) ?>" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 p-0 rounded-circle d-flex align-items-center justify-content-center" style="width: 22px; height: 22px;" title="Delete Photo" onclick="return confirm('Delete this gallery photo?');">
                      &times;
                    </a>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- Right Column: Media Upload & Badges -->
    <div class="col-12 col-lg-4">
      
      <!-- Primary Featured Image -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title"><i class="fa-solid fa-image text-primary me-2"></i>Primary Photo</h5>
        </div>
        <div class="admin-card-body text-center">
          <div class="image-preview-box mx-auto mb-3" style="width: 140px; height: 140px;">
            <img id="imagePreview" src="<?= upload_url('products', $product['featured_image']) ?>" alt="Preview" style="max-height: 100%;">
          </div>
          <label class="form-label small fw-bold text-start w-100">Replace Main Photo</label>
          <input type="file" name="featured_image" class="form-control form-control-sm image-preview-input mb-1" data-preview-target="imagePreview" accept="image/*">
          <div class="form-text small text-start">Leave empty to keep existing photo.</div>
        </div>
      </div>

      <!-- Additional Gallery Images Upload -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title"><i class="fa-solid fa-folder-plus text-success me-2"></i>Add More Photos</h5>
        </div>
        <div class="admin-card-body">
          <label class="form-label small fw-bold">Upload Gallery Photos (Multiple)</label>
          <input type="file" name="gallery_images[]" class="form-control form-control-sm" multiple accept="image/*">
          <div class="form-text small mt-2">
            You can select multiple photos from your computer to add to this product's gallery.
          </div>
        </div>
      </div>

      <!-- Badges and Status -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title">Promotional Badges</h5>
        </div>
        <div class="admin-card-body">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeaturedCheck" <?= $product['is_featured'] ? 'checked' : '' ?>>
            <label class="form-check-label small fw-bold" for="isFeaturedCheck">Featured on Homepage</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_trending" value="1" id="isTrendingCheck" <?= $product['is_trending'] ? 'checked' : '' ?>>
            <label class="form-check-label small fw-bold" for="isTrendingCheck">Mark as Trending</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_bestseller" value="1" id="isBestsellerCheck" <?= $product['is_bestseller'] ? 'checked' : '' ?>>
            <label class="form-check-label small fw-bold" for="isBestsellerCheck">Mark as Best Seller</label>
          </div>
          <hr>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveCheck" <?= $product['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label small fw-bold text-success" for="isActiveCheck">Product is Active & Visible</label>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm">
        <i class="fa-solid fa-floppy-disk me-1"></i> Update Product & Photos
      </button>

    </div>

  </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
