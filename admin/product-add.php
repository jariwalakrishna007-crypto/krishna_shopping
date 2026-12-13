<?php
/**
 * Krishna Shopping - Add New Product with Multi-Photo Upload
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Add New Product';
$db = Database::getConnection();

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
        $error = 'Please fill all mandatory fields: Product Name, Category, and a valid Price.';
    } else {
        // Generate slug if empty
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        }

        // Check unique slug
        $chk = $db->prepare("SELECT id FROM products WHERE slug = ?");
        $chk->execute([$slug]);
        if ($chk->fetch()) {
            $slug .= '-' . rand(100, 999);
        }

        // Handle Main Featured Image Upload
        $featuredImage = 'placeholder.svg';
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['featured_image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image file format. Allowed: JPG, PNG, WEBP, SVG.';
            } else {
                $newFilename = 'prod_' . uniqid() . '.' . $ext;
                $dest = ROOT_PATH . '/uploads/products/' . $newFilename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $featuredImage = $newFilename;
                }
            }
        }

        if (empty($error)) {
            $stmt = $db->prepare("
                INSERT INTO products (category_id, name, slug, short_description, description, price, discount_price, stock_quantity, sku, featured_image, is_featured, is_trending, is_bestseller, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $categoryId, $name, $slug, $shortDesc, $desc, $price, $discountPrice, $stock, $sku, $featuredImage, $isFeatured, $isTrending, $isBestseller, $isActive
            ]);
            $newProductId = $db->lastInsertId();

            // Insert primary image into product_images
            $db->prepare("INSERT INTO product_images (product_id, image_url, sort_order) VALUES (?, ?, 1)")
               ->execute([$newProductId, $featuredImage]);

            // Handle Additional Gallery Images Upload
            if (!empty($_FILES['gallery_images']['name'][0])) {
                $count = count($_FILES['gallery_images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if ($_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                        $gExt = strtolower(pathinfo($_FILES['gallery_images']['name'][$i], PATHINFO_EXTENSION));
                        if (in_array($gExt, $allowed)) {
                            $gFilename = 'prod_gal_' . uniqid() . '_' . $i . '.' . $gExt;
                            $gDest = ROOT_PATH . '/uploads/products/' . $gFilename;
                            if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], $gDest)) {
                                $db->prepare("INSERT INTO product_images (product_id, image_url, sort_order) VALUES (?, ?, ?)")
                                   ->execute([$newProductId, $gFilename, $i + 2]);
                            }
                        }
                    }
                }
            }

            set_flash('success', 'Product "' . htmlspecialchars($name) . '" and all images created successfully.');
            redirect('admin/products.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Add New Product</h1>
    <span class="text-muted small">Create and publish a new item with main photo and gallery images</span>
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

<form action="<?= url('admin/product-add.php') ?>" method="POST" enctype="multipart/form-data">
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
            <input type="text" name="name" class="form-control" placeholder="e.g. Apple iPhone 15 Pro Max" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
              <label class="form-label small fw-bold">Category *</label>
              <select name="category_id" class="form-select" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label small fw-bold">SKU Code</label>
              <input type="text" name="sku" class="form-control" placeholder="e.g. IPH15-NAT-256" value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">URL Slug (Optional)</label>
            <input type="text" name="slug" class="form-control" placeholder="Leave empty for auto-generated slug" value="<?= htmlspecialchars($_POST['slug'] ?? '') ?>">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Short Summary</label>
            <textarea name="short_description" rows="2" class="form-control" placeholder="Brief highlights visible on listing and top overview"><?= htmlspecialchars($_POST['short_description'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Full Detailed Description</label>
            <textarea name="description" rows="5" class="form-control" placeholder="Comprehensive product specifications, features and warranty info"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
          </div>

        </div>
      </div>

      <!-- Pricing & Stock -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h5 class="admin-card-title">Pricing & Inventory</h5>
        </div>
        <div class="admin-card-body">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Regular Price (MRP) ₹ *</label>
              <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Discount Price (Offer) ₹</label>
              <input type="number" step="0.01" name="discount_price" class="form-control" placeholder="Optional" value="<?= htmlspecialchars($_POST['discount_price'] ?? '') ?>">
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold">Stock Quantity *</label>
              <input type="number" name="stock_quantity" class="form-control" placeholder="0" value="<?= htmlspecialchars($_POST['stock_quantity'] ?? '10') ?>" required>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Right Column: Media & Badges -->
    <div class="col-12 col-lg-4">
      
      <!-- Primary Featured Image -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title"><i class="fa-solid fa-image text-primary me-2"></i>Primary Photo</h5>
        </div>
        <div class="admin-card-body text-center">
          <div class="image-preview-box mx-auto mb-3" style="width: 140px; height: 140px;">
            <img id="imagePreview" src="<?= asset('images/placeholder.svg') ?>" alt="Preview" style="max-height: 100%;">
          </div>
          <label class="form-label small fw-bold text-start w-100">Select Main Photo</label>
          <input type="file" name="featured_image" class="form-control form-control-sm image-preview-input mb-1" data-preview-target="imagePreview" accept="image/*">
          <div class="form-text small text-start">Accepted: JPG, JPEG, PNG, WEBP, SVG</div>
        </div>
      </div>

      <!-- Additional Gallery Images -->
      <div class="admin-card mb-4">
        <div class="admin-card-header">
          <h5 class="admin-card-title"><i class="fa-solid fa-images text-success me-2"></i>Additional Gallery Photos</h5>
        </div>
        <div class="admin-card-body">
          <label class="form-label small fw-bold">Upload More Images (Multiple)</label>
          <input type="file" name="gallery_images[]" class="form-control form-control-sm" multiple accept="image/*">
          <div class="form-text small mt-2">
            <i class="fa-solid fa-info-circle me-1 text-primary"></i>
            You can select multiple photos at once. They will appear in the interactive thumbnail viewer on the product page.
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
            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeaturedCheck">
            <label class="form-check-label small fw-bold" for="isFeaturedCheck">Featured on Homepage</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_trending" value="1" id="isTrendingCheck">
            <label class="form-check-label small fw-bold" for="isTrendingCheck">Mark as Trending</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_bestseller" value="1" id="isBestsellerCheck">
            <label class="form-check-label small fw-bold" for="isBestsellerCheck">Mark as Best Seller</label>
          </div>
          <hr>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveCheck" checked>
            <label class="form-check-label small fw-bold text-success" for="isActiveCheck">Product is Active & Visible</label>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm">
        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Save Product with Photos
      </button>

    </div>

  </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
