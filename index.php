<?php
/**
 * Krishna Shopping - Homepage
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Online Shopping for Electronics, Fashion, Mobiles & More';
$db = Database::getConnection();

// Fetch Categories
$catStmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $catStmt->fetchAll();

// Fetch Deals of the Day (high discount products)
$dealsStmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.8) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1 AND p.discount_price IS NOT NULL
    GROUP BY p.id
    ORDER BY (p.price - p.discount_price) DESC
    LIMIT 4
");
$dealProducts = $dealsStmt->fetchAll();

// Fetch Trending Products
$trendStmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.7) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1 AND p.is_trending = 1
    GROUP BY p.id
    ORDER BY p.id DESC
    LIMIT 4
");
$trendingProducts = $trendStmt->fetchAll();

// Fetch Best Selling Products
$bestStmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.9) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1 AND p.is_bestseller = 1
    GROUP BY p.id
    ORDER BY p.id ASC
    LIMIT 4
");
$bestSellerProducts = $bestStmt->fetchAll();

// Fetch New Arrivals
$newStmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 4.6) as avg_rating, COUNT(r.id) as review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.is_active = 1
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 4
");
$newArrivals = $newStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container-fluid px-lg-4 mt-3">

  <!-- Hero Banner Slider -->
  <div id="heroCarousel" class="carousel slide ks-hero-carousel" data-bs-ride="carousel" data-bs-interval="4500">
    <div class="carousel-indicators">
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
    </div>
    <div class="carousel-inner">
      <div class="carousel-item active">
        <a href="<?= url('products/index.php?category=smartphones-accessories') ?>">
          <img src="<?= asset('images/banners/banner1.svg') ?>" class="d-block w-100" alt="Electronics Festival">
        </a>
      </div>
      <div class="carousel-item">
        <a href="<?= url('products/index.php?category=fashion-apparel') ?>">
          <img src="<?= asset('images/banners/banner2.svg') ?>" class="d-block w-100" alt="Fashion Carnival">
        </a>
      </div>
      <div class="carousel-item">
        <a href="<?= url('products/index.php?category=audio-headphones') ?>">
          <img src="<?= asset('images/banners/banner3.svg') ?>" class="d-block w-100" alt="Audio & Smart Living">
        </a>
      </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Next</span>
    </button>
  </div>

  <!-- Category Icon Strip -->
  <div class="ks-cat-strip mb-4">
    <div class="row row-cols-2 row-cols-sm-4 row-cols-md-8 g-2 justify-content-center">
      <?php foreach ($categories as $cat): ?>
        <div class="col">
          <a href="<?= url('products/index.php?category=' . urlencode($cat['slug'])) ?>" class="ks-cat-item">
            <div class="ks-cat-icon-wrap">
              <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i>
            </div>
            <span class="ks-cat-title"><?= htmlspecialchars($cat['name']) ?></span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Trust Value Strip -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="p-3 bg-white rounded shadow-sm d-flex align-items-center gap-3">
        <i class="fa-solid fa-truck-fast fs-2 text-primary"></i>
        <div>
          <div class="fw-bold small">Free Fast Delivery</div>
          <div class="text-muted small">On orders above ₹499</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="p-3 bg-white rounded shadow-sm d-flex align-items-center gap-3">
        <i class="fa-solid fa-arrow-rotate-left fs-2 text-warning"></i>
        <div>
          <div class="fw-bold small">7-Day Easy Returns</div>
          <div class="text-muted small">Hassle-free guarantee</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="p-3 bg-white rounded shadow-sm d-flex align-items-center gap-3">
        <i class="fa-solid fa-shield-halved fs-2 text-success"></i>
        <div>
          <div class="fw-bold small">100% Authentic</div>
          <div class="text-muted small">Direct brand warranty</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="p-3 bg-white rounded shadow-sm d-flex align-items-center gap-3">
        <i class="fa-solid fa-headset fs-2 text-info"></i>
        <div>
          <div class="fw-bold small">24x7 Help Center</div>
          <div class="text-muted small">Dedicated support</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Section 1: Deals of the Day -->
  <div class="ks-deal-box mb-4">
    <div class="ks-section-header">
      <h2 class="ks-section-title">
        <i class="fa-solid fa-bolt text-warning"></i> Deals of the Day
        <span class="badge bg-danger ms-2 small">Special Discounts</span>
      </h2>
      <a href="<?= url('products/index.php?filter=deals') ?>" class="ks-view-all-btn">
        View All Deals <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
      <?php foreach ($dealProducts as $p): ?>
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
  </div>

  <!-- Promotional Dual Banners -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
      <a href="<?= url('products/index.php?category=smartphones-accessories') ?>" class="ks-promo-card d-block">
        <img src="<?= asset('images/banners/promo_sub1.svg') ?>" class="img-fluid rounded" alt="Smartphone Blockbuster">
      </a>
    </div>
    <div class="col-12 col-md-6">
      <a href="<?= url('products/index.php?category=audio-headphones') ?>" class="ks-promo-card d-block">
        <img src="<?= asset('images/banners/promo_sub2.svg') ?>" class="img-fluid rounded" alt="Best of Audio">
      </a>
    </div>
  </div>

  <!-- Section 2: Trending Products -->
  <div class="ks-deal-box mb-4">
    <div class="ks-section-header">
      <h2 class="ks-section-title">
        <i class="fa-solid fa-fire text-danger"></i> Trending Right Now
      </h2>
      <a href="<?= url('products/index.php?filter=trending') ?>" class="ks-view-all-btn">
        View All <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
      <?php foreach ($trendingProducts as $p): ?>
        <?php $discountPct = calc_discount_pct($p['price'], $p['discount_price']); ?>
        <div class="col">
          <div class="ks-product-card">
            <span class="ks-card-badge trending">Trending</span>
            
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
  </div>

  <!-- Section 3: Best Sellers -->
  <div class="ks-deal-box mb-4">
    <div class="ks-section-header">
      <h2 class="ks-section-title">
        <i class="fa-solid fa-award text-success"></i> Customer Favorites & Best Sellers
      </h2>
      <a href="<?= url('products/index.php?filter=bestseller') ?>" class="ks-view-all-btn">
        View All <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
      <?php foreach ($bestSellerProducts as $p): ?>
        <?php $discountPct = calc_discount_pct($p['price'], $p['discount_price']); ?>
        <div class="col">
          <div class="ks-product-card">
            <span class="ks-card-badge bestseller">Best Seller</span>
            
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
  </div>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
