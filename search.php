<?php
/**
 * Krishna Shopping - Search Results
 */
require_once __DIR__ . '/config/app.php';

$query = sanitize($_GET['q'] ?? '');
$categorySlug = sanitize($_GET['category'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'relevance');

$pageTitle = ($query ? 'Search for "' . $query . '"' : 'Search Products');

$db = Database::getConnection();

// Build Query
$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.5) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1
";
$params = [];

if (!empty($query)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.short_description LIKE ?)";
    $like = '%' . $query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($categorySlug)) {
    $sql .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

$sql .= " GROUP BY p.id";

// Sorting
switch ($sort) {
    case 'price_low':
        $sql .= " ORDER BY COALESCE(p.discount_price, p.price) ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY COALESCE(p.discount_price, p.price) DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY avg_rating DESC";
        break;
    case 'newest':
        $sql .= " ORDER BY p.id DESC";
        break;
    default:
        $sql .= " ORDER BY p.id DESC";
        break;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories list for sidebar
$catList = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Search Results</li>
    </ol>
  </nav>

  <div class="row g-4">
    
    <!-- Sidebar Filters -->
    <div class="col-12 col-lg-3">
      <div class="p-3 bg-white rounded shadow-sm border mb-3">
        <h5 class="fw-bold fs-6 mb-3"><i class="fa-solid fa-filter me-2 text-primary"></i>Filter Results</h5>
        
        <!-- Category Filter -->
        <h6 class="fw-semibold small text-muted text-uppercase mb-2">Category</h6>
        <div class="list-group list-group-flush mb-3">
          <a href="<?= url('search.php?q=' . urlencode($query) . '&sort=' . $sort) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-1 border-0 <?= empty($categorySlug) ? 'fw-bold text-primary' : '' ?>">
            All Categories
          </a>
          <?php foreach ($catList as $c): ?>
            <a href="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($c['slug']) . '&sort=' . $sort) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-1 border-0 <?= $categorySlug === $c['slug'] ? 'fw-bold text-primary' : '' ?>">
              <?= htmlspecialchars($c['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>

        <a href="<?= url('search.php?q=' . urlencode($query)) ?>" class="btn btn-outline-secondary btn-sm w-100">
          Clear Filters
        </a>
      </div>
    </div>

    <!-- Product Grid Results -->
    <div class="col-12 col-lg-9">
      
      <!-- Top Search Meta Bar -->
      <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded shadow-sm border mb-3 gap-2">
        <div>
          <span class="text-muted small">Showing results for:</span>
          <span class="fw-bold fs-6 text-dark">"<?= htmlspecialchars($query ?: 'All') ?>"</span>
          <span class="badge bg-secondary ms-2"><?= count($products) ?> items found</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <label class="small text-muted text-nowrap mb-0">Sort By:</label>
          <select class="form-select form-select-sm" style="width: auto;" onchange="location = this.value;">
            <option value="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($categorySlug) . '&sort=relevance') ?>" <?= $sort === 'relevance' ? 'selected' : '' ?>>Relevance</option>
            <option value="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($categorySlug) . '&sort=price_low') ?>" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($categorySlug) . '&sort=price_high') ?>" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($categorySlug) . '&sort=rating') ?>" <?= $sort === 'rating' ? 'selected' : '' ?>>Customer Rating</option>
            <option value="<?= url('search.php?q=' . urlencode($query) . '&category=' . urlencode($categorySlug) . '&sort=newest') ?>" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          </select>
        </div>
      </div>

      <!-- Products Grid -->
      <?php if (empty($products)): ?>
        <div class="bg-white p-5 rounded shadow-sm text-center border">
          <i class="fa-solid fa-magnifying-glass fs-1 text-muted mb-3"></i>
          <h4>No products found matching your search</h4>
          <p class="text-muted">Check your spelling or try more general search terms.</p>
          <a href="<?= url('products/index.php') ?>" class="btn btn-warning fw-bold px-4">Browse All Products</a>
        </div>
      <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
          <?php foreach ($products as $p): ?>
            <?php $discountPct = calc_discount_pct($p['price'], $p['discount_price']); ?>
            <div class="col">
              <div class="ks-product-card">
                <?php if ($discountPct > 0): ?>
                  <span class="ks-card-badge"><?= $discountPct ?>% OFF</span>
                <?php endif; ?>
                
                <a href="<?= url('account/wishlist.php?toggle=' . $p['id']) ?>" class="ks-wishlist-btn <?= is_in_wishlist($p['id']) ? 'active' : '' ?>" title="Add to Wishlist">
                  <i class="fa-<?= is_in_wishlist($p['id']) ? 'solid' : 'regular' ?> fa-heart"></i>
                </a>

                <a href="<?= url('products/detail.php?id=' . $p['id']) ?>" class="ks-product-img-wrap">
                  <img src="<?= upload_url('products', $p['featured_image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="ks-product-img" loading="lazy">
                </a>

                <div class="ks-product-category"><?= htmlspecialchars($p['category_name']) ?></div>
                
                <a href="<?= url('products/detail.php?id=' . $p['id']) ?>">
                  <h3 class="ks-product-title" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></h3>
                </a>

                <div class="d-flex align-items-center mb-2">
                  <div class="ks-stars">
                    <?php
                    $rating = round($p['avg_rating']);
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $rating ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                    }
                    ?>
                  </div>
                  <span class="ks-rating-count">(<?= number_format($p['avg_rating'], 1) ?>)</span>
                </div>

                <div class="ks-price-row">
                  <span class="ks-current-price"><?= format_price($p['discount_price'] ?? $p['price']) ?></span>
                  <?php if (!empty($p['discount_price'])): ?>
                    <span class="ks-original-price"><?= format_price($p['price']) ?></span>
                    <span class="ks-discount-badge"><?= $discountPct ?>% off</span>
                  <?php endif; ?>
                </div>

                <div class="ks-card-actions">
                  <form action="<?= url('cart/add.php') ?>" method="POST" class="w-100 d-flex gap-2 add-to-cart-form">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="ks-btn-cart">
                      <i class="fa-solid fa-cart-plus"></i> Add to Cart
                    </button>
                    <button type="submit" name="buy_now" value="1" class="ks-btn-buy">
                      <i class="fa-solid fa-bolt"></i> Buy Now
                    </button>
                  </form>
                </div>

              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
