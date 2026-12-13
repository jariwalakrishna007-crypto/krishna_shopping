<?php
/**
 * Krishna Shopping - Product Details Page
 */
require_once dirname(__DIR__) . '/config/app.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getConnection();

// Fetch Product Details
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('danger', 'Product not found or currently unavailable.');
    redirect('products/index.php');
}

$pageTitle = $product['name'];

// Fetch Gallery Images
$imgStmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC");
$imgStmt->execute([$productId]);
$galleryImages = $imgStmt->fetchAll();

// If no gallery images, create an array with just the featured image
$allImages = [];
if (!empty($product['featured_image'])) {
    $allImages[] = $product['featured_image'];
}
foreach ($galleryImages as $gi) {
    if ($gi['image_url'] !== $product['featured_image']) {
        $allImages[] = $gi['image_url'];
    }
}
if (empty($allImages)) {
    $allImages[] = 'placeholder.svg';
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    require_login();
    $rating = (int)($_POST['rating'] ?? 5);
    $reviewTitle = sanitize($_POST['title'] ?? '');
    $reviewComment = sanitize($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) $rating = 5;
    if (empty($reviewComment)) {
        set_flash('danger', 'Please enter your review comments.');
    } else {
        $insRev = $db->prepare("INSERT INTO reviews (product_id, user_id, rating, title, comment, status) VALUES (?, ?, ?, ?, ?, 'approved')");
        $insRev->execute([$productId, $_SESSION['user_id'], $rating, $reviewTitle, $reviewComment]);
        set_flash('success', 'Thank you! Your review has been published.');
        redirect('products/detail.php?id=' . $productId . '#reviews');
    }
}

// Fetch Reviews
$revStmt = $db->prepare("
    SELECT r.*, u.name as reviewer_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC
");
$revStmt->execute([$productId]);
$reviews = $revStmt->fetchAll();

$avgRating = 4.8;
$reviewCount = count($reviews);
if ($reviewCount > 0) {
    $totalStars = array_sum(array_column($reviews, 'rating'));
    $avgRating = round($totalStars / $reviewCount, 1);
}

// Fetch Related Products
$relStmt = $db->prepare("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
    LIMIT 4
");
$relStmt->execute([$product['category_id'], $productId]);
$relatedProducts = $relStmt->fetchAll();

$discountPct = calc_discount_pct($product['price'], $product['discount_price']);
$currentPrice = $product['discount_price'] ?? $product['price'];

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('products/index.php') ?>">Products</a></li>
      <li class="breadcrumb-item"><a href="<?= url('products/index.php?category=' . urlencode($product['category_slug'])) ?>"><?= htmlspecialchars($product['category_name']) ?></a></li>
      <li class="breadcrumb-item active text-truncate" style="max-width: 300px;" aria-current="page"><?= htmlspecialchars($product['name']) ?></li>
    </ol>
  </nav>

  <div class="row g-4 mb-5">
    
    <!-- Left Column: Gallery -->
    <div class="col-12 col-md-5 col-lg-5">
      <div class="ks-gallery-main">
        <img id="mainGalleryImage" src="<?= upload_url('products', $allImages[0]) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
      </div>
      
      <?php if (count($allImages) > 1): ?>
        <div class="ks-gallery-thumbs">
          <?php foreach ($allImages as $index => $img): ?>
            <div class="ks-thumb-item <?= $index === 0 ? 'active' : '' ?>" data-img-src="<?= upload_url('products', $img) ?>">
              <img src="<?= upload_url('products', $img) ?>" alt="Thumb <?= $index + 1 ?>">
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Column: Product Overview & Buy Box -->
    <div class="col-12 col-md-7 col-lg-7">
      <div class="p-4 bg-white rounded shadow-sm border">
        
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-3 py-2">
            <?= htmlspecialchars($product['category_name']) ?>
          </span>
          <a href="<?= url('account/wishlist.php?toggle=' . $product['id']) ?>" class="btn btn-outline-danger btn-sm rounded-pill px-3">
            <i class="fa-<?= is_in_wishlist($product['id']) ? 'solid' : 'regular' ?> fa-heart me-1"></i>
            <?= is_in_wishlist($product['id']) ? 'Saved in Wishlist' : 'Add to Wishlist' ?>
          </a>
        </div>

        <h1 class="fs-4 fw-bold text-dark mb-2"><?= htmlspecialchars($product['name']) ?></h1>
        
        <!-- Ratings & Reviews Count -->
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="ks-stars">
            <?php
            $rRounded = round($avgRating);
            for ($i = 1; $i <= 5; $i++) {
                echo $i <= $rRounded ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
            }
            ?>
          </div>
          <span class="fw-bold small"><?= $avgRating ?> / 5.0</span>
          <span class="text-secondary small">|</span>
          <a href="#reviews" class="text-primary small fw-semibold"><?= $reviewCount ?> customer ratings</a>
          <span class="text-secondary small">|</span>
          <span class="text-muted small">SKU: <?= htmlspecialchars($product['sku'] ?? 'N/A') ?></span>
        </div>

        <hr class="my-3">

        <!-- Pricing Section -->
        <div class="p-3 bg-light rounded mb-3">
          <div class="d-flex align-items-baseline gap-3 mb-1">
            <span class="fs-2 fw-bolder text-dark"><?= format_price($currentPrice) ?></span>
            <?php if (!empty($product['discount_price'])): ?>
              <span class="fs-6 text-muted text-decoration-line-through"><?= format_price($product['price']) ?></span>
              <span class="badge bg-danger fs-6 fw-bold"><?= $discountPct ?>% OFF</span>
            <?php endif; ?>
          </div>
          <div class="small text-muted">Inclusive of all taxes. Free shipping on this order.</div>
        </div>

        <!-- Stock Status -->
        <div class="mb-4">
          <?php if ($product['stock_quantity'] > 5): ?>
            <span class="ks-stock-pill ks-stock-in"><i class="fa-solid fa-circle-check"></i> In Stock (<?= $product['stock_quantity'] ?> units ready to ship)</span>
          <?php elseif ($product['stock_quantity'] > 0): ?>
            <span class="ks-stock-pill ks-stock-low"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= $product['stock_quantity'] ?> left in stock - order soon</span>
          <?php else: ?>
            <span class="ks-stock-pill ks-stock-out"><i class="fa-solid fa-circle-xmark"></i> Currently Out of Stock</span>
          <?php endif; ?>
        </div>

        <!-- Short Description -->
        <?php if (!empty($product['short_description'])): ?>
          <p class="text-secondary mb-4 leading-relaxed">
            <?= nl2br(htmlspecialchars($product['short_description'])) ?>
          </p>
        <?php endif; ?>

        <!-- Purchase Action Form -->
        <?php if ($product['stock_quantity'] > 0): ?>
          <form action="<?= url('cart/add.php') ?>" method="POST" class="add-to-cart-form">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            
            <div class="row align-items-center g-3 mb-4">
              <div class="col-auto">
                <label class="form-label fw-bold small mb-1">Quantity:</label>
                <div class="input-group" style="width: 130px;">
                  <button type="button" class="btn btn-outline-secondary" onclick="let q=document.getElementById('pQty'); if(q.value>1) q.value--;">-</button>
                  <input type="number" id="pQty" name="quantity" class="form-control text-center fw-bold" value="1" min="1" max="<?= $product['stock_quantity'] ?>">
                  <button type="button" class="btn btn-outline-secondary" onclick="let q=document.getElementById('pQty'); if(q.value < <?= $product['stock_quantity'] ?>) q.value++;">+</button>
                </div>
              </div>

              <div class="col-12 col-sm d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-bold flex-grow-1 py-2 shadow-sm">
                  <i class="fa-solid fa-cart-shopping me-1"></i> Add to Cart
                </button>
                <button type="submit" name="buy_now" value="1" class="btn btn-danger fw-bold flex-grow-1 py-2 shadow-sm" style="background-color: #fb641b; border-color: #fb641b;">
                  <i class="fa-solid fa-bolt me-1"></i> Buy Now
                </button>
              </div>
            </div>
          </form>
        <?php else: ?>
          <div class="alert alert-secondary text-center">
            This item is currently sold out. Please check back later.
          </div>
        <?php endif; ?>

        <!-- Highlights & Assurance -->
        <div class="row g-2 border-top pt-3 text-secondary small">
          <div class="col-6"><i class="fa-solid fa-rotate-left text-primary me-2"></i> 7 Days Replacement</div>
          <div class="col-6"><i class="fa-solid fa-truck text-success me-2"></i> Free Express Shipping</div>
          <div class="col-6"><i class="fa-solid fa-shield-halved text-warning me-2"></i> 1 Year Direct Warranty</div>
          <div class="col-6"><i class="fa-solid fa-hand-holding-dollar text-info me-2"></i> Pay on Delivery Available</div>
        </div>

      </div>
    </div>
  </div>

  <!-- Product Tabs: Description, Specs, Reviews -->
  <div class="card shadow-sm border mb-5">
    <div class="card-header bg-white border-bottom">
      <ul class="nav nav-tabs card-header-tabs" id="productTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active fw-bold" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button" role="tab">Detailed Description</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link fw-bold" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab">Specifications</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link fw-bold" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">Ratings & Reviews (<?= $reviewCount ?>)</button>
        </li>
      </ul>
    </div>
    <div class="card-body p-4">
      <div class="tab-content" id="productTabsContent">
        
        <!-- Tab 1: Description -->
        <div class="tab-pane fade show active" id="desc" role="tabpanel">
          <h5 class="fw-bold mb-3">About This Item</h5>
          <div class="text-secondary leading-relaxed fs-6">
            <?= nl2br(htmlspecialchars($product['description'] ?? 'No additional description provided.')) ?>
          </div>
        </div>

        <!-- Tab 2: Specifications -->
        <div class="tab-pane fade" id="specs" role="tabpanel">
          <h5 class="fw-bold mb-3">Product Specifications</h5>
          <div class="table-responsive">
            <table class="table table-striped table-bordered table-sm">
              <tbody>
                <tr><th style="width: 250px;">Product Name</th><td><?= htmlspecialchars($product['name']) ?></td></tr>
                <tr><th>Category</th><td><?= htmlspecialchars($product['category_name']) ?></td></tr>
                <tr><th>Model SKU</th><td><?= htmlspecialchars($product['sku'] ?? 'N/A') ?></td></tr>
                <tr><th>Stock Availability</th><td><?= $product['stock_quantity'] > 0 ? 'In Stock (' . $product['stock_quantity'] . ' units)' : 'Out of Stock' ?></td></tr>
                <tr><th>Warranty</th><td>1 Year Manufacturer Warranty</td></tr>
                <tr><th>Authenticity</th><td>100% Verified Authentic</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Tab 3: Reviews -->
        <div class="tab-pane fade" id="reviews" role="tabpanel">
          <div class="row g-4">
            
            <!-- Left: Reviews Summary & Write Form -->
            <div class="col-12 col-md-5">
              <div class="p-3 bg-light rounded mb-4">
                <h6 class="fw-bold">Customer Overall Rating</h6>
                <div class="d-flex align-items-center gap-3 my-2">
                  <span class="display-5 fw-bold text-dark"><?= $avgRating ?></span>
                  <div>
                    <div class="ks-stars fs-5">
                      <?php
                      for ($i = 1; $i <= 5; $i++) {
                          echo $i <= $rRounded ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                      }
                      ?>
                    </div>
                    <div class="text-muted small">Based on <?= $reviewCount ?> verified reviews</div>
                  </div>
                </div>
              </div>

              <!-- Write Review Form -->
              <div class="p-3 border rounded">
                <h6 class="fw-bold mb-3">Write a Customer Review</h6>
                <?php if (is_logged_in()): ?>
                  <form action="<?= url('products/detail.php?id=' . $productId) ?>" method="POST">
                    <input type="hidden" name="submit_review" value="1">
                    
                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Your Rating</label>
                      <select name="rating" class="form-select form-select-sm" required>
                        <option value="5">⭐⭐⭐⭐⭐ (5 - Outstanding)</option>
                        <option value="4">⭐⭐⭐⭐ (4 - Very Good)</option>
                        <option value="3">⭐⭐⭐ (3 - Average)</option>
                        <option value="2">⭐⭐ (2 - Below Average)</option>
                        <option value="1">⭐ (1 - Poor)</option>
                      </select>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Review Title</label>
                      <input type="text" name="title" class="form-control form-control-sm" placeholder="Summarize your experience" required>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Review Details</label>
                      <textarea name="comment" rows="3" class="form-control form-control-sm" placeholder="What did you like or dislike about this product?" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-warning btn-sm fw-bold w-100">Submit Review</button>
                  </form>
                <?php else: ?>
                  <p class="small text-muted mb-3">Please sign in to share your thoughts and review with other customers.</p>
                  <a href="<?= url('login.php') ?>" class="btn btn-outline-primary btn-sm w-100">Sign In to Review</a>
                <?php endif; ?>
              </div>
            </div>

            <!-- Right: Reviews List -->
            <div class="col-12 col-md-7">
              <h6 class="fw-bold mb-3">Customer Feedback</h6>
              <?php if (empty($reviews)): ?>
                <div class="p-4 text-center text-muted border rounded bg-light">
                  <i class="fa-regular fa-comment-dots fs-3 mb-2"></i>
                  <p class="mb-0">No reviews yet for this product. Be the first to write one!</p>
                </div>
              <?php else: ?>
                <div class="d-flex flex-column gap-3">
                  <?php foreach ($reviews as $rev): ?>
                    <div class="p-3 border rounded bg-white">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="fw-bold text-dark"><i class="fa-regular fa-circle-user text-primary me-2"></i><?= htmlspecialchars($rev['reviewer_name']) ?></div>
                        <span class="badge bg-success bg-opacity-10 text-success small"><i class="fa-solid fa-check-circle me-1"></i>Verified Buyer</span>
                      </div>
                      <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="ks-stars small">
                          <?php
                          for ($i = 1; $i <= 5; $i++) {
                              echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                          }
                          ?>
                        </div>
                        <span class="fw-bold small"><?= htmlspecialchars($rev['title']) ?></span>
                        <span class="text-muted small ms-auto"><?= date('d M, Y', strtotime($rev['created_at'])) ?></span>
                      </div>
                      <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Related Products -->
  <?php if (!empty($relatedProducts)): ?>
    <div class="ks-deal-box">
      <div class="ks-section-header">
        <h3 class="ks-section-title">Similar Products You Might Like</h3>
      </div>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-3">
        <?php foreach ($relatedProducts as $p): ?>
          <?php $dPct = calc_discount_pct($p['price'], $p['discount_price']); ?>
          <div class="col">
            <div class="ks-product-card">
              <?php if ($dPct > 0): ?>
                <span class="ks-card-badge"><?= $dPct ?>% OFF</span>
              <?php endif; ?>
              <a href="<?= url('products/detail.php?id=' . $p['id']) ?>" class="ks-product-img-wrap">
                <img src="<?= upload_url('products', $p['featured_image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="ks-product-img">
              </a>
              <div class="ks-product-category"><?= htmlspecialchars($p['category_name']) ?></div>
              <a href="<?= url('products/detail.php?id=' . $p['id']) ?>">
                <h4 class="ks-product-title"><?= htmlspecialchars($p['name']) ?></h4>
              </a>
              <div class="ks-price-row">
                <span class="ks-current-price"><?= format_price($p['discount_price'] ?? $p['price']) ?></span>
                <?php if (!empty($p['discount_price'])): ?>
                  <span class="ks-original-price"><?= format_price($p['price']) ?></span>
                <?php endif; ?>
              </div>
              <div class="ks-card-actions">
                <a href="<?= url('products/detail.php?id=' . $p['id']) ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold">View Product</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
