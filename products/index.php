<?php
/**
 * Krishna Shopping - Product Catalog (Listing)
 */
require_once dirname(__DIR__) . '/config/app.php';

$db = Database::getConnection();

$categorySlug = sanitize($_GET['category'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$sort = sanitize($_GET['sort'] ?? 'newest');

$pageTitle = 'All Products';
if ($categorySlug) {
    $catRowStmt = $db->prepare("SELECT name FROM categories WHERE slug = ?");
    $catRowStmt->execute([$categorySlug]);
    $catRow = $catRowStmt->fetch();
    if ($catRow) {
        $pageTitle = $catRow['name'];
    }
} elseif ($filter === 'deals') {
    $pageTitle = "Today's Deals";
} elseif ($filter === 'trending') {
    $pageTitle = "Trending Products";
} elseif ($filter === 'bestseller') {
    $pageTitle = "Best Selling Products";
}

// Build Query
$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.7) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1
";
$params = [];

if ($categorySlug) {
    $sql .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

if ($filter === 'deals') {
    $sql .= " AND p.discount_price IS NOT NULL AND p.discount_price < p.price";
} elseif ($filter === 'trending') {
    $sql .= " AND p.is_trending = 1";
} elseif ($filter === 'bestseller') {
    $sql .= " AND p.is_bestseller = 1";
}

if ($minPrice > 0) {
    $sql .= " AND COALESCE(p.discount_price, p.price) >= ?";
    $params[] = $minPrice;
}
if ($maxPrice > 0) {
    $sql .= " AND COALESCE(p.discount_price, p.price) <= ?";
    $params[] = $maxPrice;
}

$sql .= " GROUP BY p.id";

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
    case 'popular':
        $sql .= " ORDER BY p.is_bestseller DESC, p.is_trending DESC";
        break;
    default:
        $sql .= " ORDER BY p.id DESC";
        break;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// All categories for sidebar
$allCats = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 GROUP BY c.id ORDER BY c.name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('products/index.php') ?>">Products</a></li>
      <?php if ($categorySlug): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($pageTitle) ?></li>
      <?php endif; ?>
    </ol>
  </nav>

  <div class="row g-4">
    
    <!-- Filter Sidebar -->
    <div class="col-12 col-lg-3">
      <div class="p-3 bg-white rounded shadow-sm border mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold fs-6 mb-0"><i class="fa-solid fa-sliders me-2 text-primary"></i>Filters</h5>
          <a href="<?= url('products/index.php') ?>" class="text-danger small fw-semibold">Reset</a>
        </div>

        <!-- Categories List -->
        <h6 class="fw-bold small text-muted text-uppercase mb-2">Categories</h6>
        <div class="list-group list-group-flush mb-4">
          <a href="<?= url('products/index.php' . ($filter ? '?filter=' . urlencode($filter) : '')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-1 border-0 <?= empty($categorySlug) ? 'fw-bold text-primary' : '' ?>">
            <span>All Categories</span>
          </a>
          <?php foreach ($allCats as $cat): ?>
            <a href="<?= url('products/index.php?category=' . urlencode($cat['slug']) . ($filter ? '&filter=' . urlencode($filter) : '')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-1 border-0 <?= $categorySlug === $cat['slug'] ? 'fw-bold text-primary' : '' ?>">
              <span><i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> me-2 text-secondary small"></i><?= htmlspecialchars($cat['name']) ?></span>
              <span class="badge bg-light text-muted border"><?= $cat['product_count'] ?></span>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- Quick Filter Links -->
        <h6 class="fw-bold small text-muted text-uppercase mb-2">Special Collections</h6>
        <div class="list-group list-group-flush mb-4">
          <a href="<?= url('products/index.php?filter=deals' . ($categorySlug ? '&category=' . urlencode($categorySlug) : '')) ?>" class="list-group-item list-group-item-action py-2 px-1 border-0 <?= $filter === 'deals' ? 'fw-bold text-danger' : '' ?>">
            <i class="fa-solid fa-bolt text-danger me-2"></i> Today's Deals
          </a>
          <a href="<?= url('products/index.php?filter=trending' . ($categorySlug ? '&category=' . urlencode($categorySlug) : '')) ?>" class="list-group-item list-group-item-action py-2 px-1 border-0 <?= $filter === 'trending' ? 'fw-bold text-primary' : '' ?>">
            <i class="fa-solid fa-fire text-warning me-2"></i> Trending Items
          </a>
          <a href="<?= url('products/index.php?filter=bestseller' . ($categorySlug ? '&category=' . urlencode($categorySlug) : '')) ?>" class="list-group-item list-group-item-action py-2 px-1 border-0 <?= $filter === 'bestseller' ? 'fw-bold text-success' : '' ?>">
            <i class="fa-solid fa-award text-success me-2"></i> Best Sellers
          </a>
        </div>

        <!-- Price Range Filter Form -->
        <h6 class="fw-bold small text-muted text-uppercase mb-2">Price Range (₹)</h6>
        <form action="<?= url('products/index.php') ?>" method="GET" class="mb-3">
          <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?= htmlspecialchars($categorySlug) ?>"><?php endif; ?>
          <?php if ($filter): ?><input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"><?php endif; ?>
          <?php if ($sort): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>
          
          <div class="row g-2 mb-2">
            <div class="col-6">
              <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" value="<?= $minPrice ?: '' ?>">
            </div>
            <div class="col-6">
              <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" value="<?= $maxPrice ?: '' ?>">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm w-100">Apply Price Filter</button>
        </form>

      </div>
    </div>

    <!-- Products Column -->
    <div class="col-12 col-lg-9">
      
      <!-- Top Bar -->
      <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded shadow-sm border mb-3 gap-2">
        <div>
          <h1 class="fs-5 fw-bold mb-0 text-dark"><?= htmlspecialchars($pageTitle) ?></h1>
          <span class="small text-muted"><?= count($products) ?> products available</span>
        </div>
        
        <!-- Sorting -->
        <div class="d-flex align-items-center gap-2">
          <label class="small text-muted text-nowrap mb-0">Sort By:</label>
          <select class="form-select form-select-sm" style="width: auto;" onchange="location = this.value;">
            <?php
            $baseParams = [];
            if ($categorySlug) $baseParams['category'] = $categorySlug;
            if ($filter) $baseParams['filter'] = $filter;
            if ($minPrice) $baseParams['min_price'] = $minPrice;
            if ($maxPrice) $baseParams['max_price'] = $maxPrice;

            $makeSortUrl = function($s) use ($baseParams) {
                $p = $baseParams;
                $p['sort'] = $s;
                return url('products/index.php?' . http_build_query($p));
            };
            ?>
            <option value="<?= $makeSortUrl('newest') ?>" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
            <option value="<?= $makeSortUrl('popular') ?>" <?= $sort === 'popular' ? 'selected' : '' ?>>Popularity</option>
            <option value="<?= $makeSortUrl('price_low') ?>" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="<?= $makeSortUrl('price_high') ?>" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="<?= $makeSortUrl('rating') ?>" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          </select>
        </div>
      </div>

      <!-- Products Grid -->
      <?php if (empty($products)): ?>
        <div class="bg-white p-5 rounded shadow-sm text-center border">
          <i class="fa-solid fa-box-open fs-1 text-muted mb-3"></i>
          <h4>No products found</h4>
          <p class="text-muted">Try adjusting your filters or price ranges.</p>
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
                <?php elseif ($p['is_bestseller']): ?>
                  <span class="ks-card-badge bestseller">Best Seller</span>
                <?php elseif ($p['is_trending']): ?>
                  <span class="ks-card-badge trending">Trending</span>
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
