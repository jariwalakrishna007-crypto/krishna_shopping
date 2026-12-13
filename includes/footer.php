</main>

<!-- Footer -->
<footer class="ks-footer-top">
  <!-- Back to Top button -->
  <div class="text-center py-2 mb-4" style="background: rgba(255,255,255,0.05);">
    <a href="#" class="text-light text-decoration-none small fw-semibold" onclick="window.scrollTo({top: 0, behavior: 'smooth'}); return false;">
      <i class="fa-solid fa-angle-up me-1"></i> Back to top
    </a>
  </div>

  <div class="container-fluid px-lg-5">
    <div class="row g-4 mb-4">
      
      <!-- Column 1: About -->
      <div class="col-12 col-md-6 col-lg-3">
        <h6 class="ks-footer-heading"><i class="fa-solid fa-bag-shopping text-warning me-2"></i><?= APP_NAME ?></h6>
        <p class="text-secondary small leading-relaxed">
          Krishna Shopping is your trusted one-stop e-commerce destination inspired by top platforms. Explore genuine electronics, flagship smartphones, designer fashion, and home essentials with verified quality and express delivery.
        </p>
        <div class="d-flex gap-3 text-secondary fs-5 mt-3">
          <a href="#" class="text-secondary hover-accent"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="#" class="text-secondary hover-accent"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="#" class="text-secondary hover-accent"><i class="fa-brands fa-instagram"></i></a>
          <a href="#" class="text-secondary hover-accent"><i class="fa-brands fa-youtube"></i></a>
        </div>
      </div>

      <!-- Column 2: Customer Service -->
      <div class="col-6 col-md-6 col-lg-3">
        <h6 class="ks-footer-heading">Customer Service</h6>
        <ul class="ks-footer-links">
          <li><a href="<?= url('orders/tracking.php') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Track Your Order</a></li>
          <li><a href="<?= url('account/orders.php') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Returns & Replacements</a></li>
          <li><a href="<?= url('account/profile.php') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Account Settings</a></li>
          <li><a href="<?= url('cart/index.php') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Shopping Cart & Wishlist</a></li>
          <li><a href="#"><i class="fa-solid fa-angle-right me-1 small"></i> Shipping Rates & Policies</a></li>
          <li><a href="#"><i class="fa-solid fa-angle-right me-1 small"></i> Help & 24x7 Customer Support</a></li>
        </ul>
      </div>

      <!-- Column 3: Top Categories -->
      <div class="col-6 col-md-6 col-lg-3">
        <h6 class="ks-footer-heading">Popular Categories</h6>
        <ul class="ks-footer-links">
          <li><a href="<?= url('products/index.php?category=smartphones-accessories') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> 5G Smartphones & Gear</a></li>
          <li><a href="<?= url('products/index.php?category=laptops-computers') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Laptops & Apple MacBooks</a></li>
          <li><a href="<?= url('products/index.php?category=audio-headphones') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Noise Cancelling Audio</a></li>
          <li><a href="<?= url('products/index.php?category=fashion-apparel') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Men & Women Fashion</a></li>
          <li><a href="<?= url('products/index.php?category=smart-watches') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Smart Watches & Fitness</a></li>
          <li><a href="<?= url('products/index.php?category=home-kitchen') ?>"><i class="fa-solid fa-angle-right me-1 small"></i> Smart Home Appliances</a></li>
        </ul>
      </div>

      <!-- Column 4: Newsletter & Guarantee -->
      <div class="col-12 col-md-6 col-lg-3">
        <h6 class="ks-footer-heading">Special Offers & Updates</h6>
        <p class="text-secondary small">Subscribe to get instant discount alerts, festival coupons, and secret member deals.</p>
        <form class="mb-3" onsubmit="event.preventDefault(); showToast('Subscribed successfully! Use coupon KRISHNA10 for 10% off.', 'success');">
          <div class="input-group">
            <input type="email" class="form-control form-control-sm" placeholder="Enter your email" required>
            <button class="btn btn-warning btn-sm fw-bold px-3" type="submit">Join</button>
          </div>
        </form>
        <div class="p-2 rounded bg-dark border border-secondary border-opacity-25 text-secondary small">
          <i class="fa-solid fa-shield-halved text-success me-1"></i> <strong>100% Purchase Protection</strong> with easy returns and verified authentic products.
        </div>
      </div>

    </div>

    <!-- Payment Badges & Trust Icons -->
    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3 text-secondary small">
        <span class="text-light fw-bold">Accepted Payment Methods:</span>
        <span class="badge bg-light text-dark px-2 py-1"><i class="fa-brands fa-cc-visa text-primary me-1"></i> Visa</span>
        <span class="badge bg-light text-dark px-2 py-1"><i class="fa-brands fa-cc-mastercard text-danger me-1"></i> Mastercard</span>
        <span class="badge bg-light text-dark px-2 py-1"><i class="fa-solid fa-credit-card text-success me-1"></i> RuPay</span>
        <span class="badge bg-light text-dark px-2 py-1"><i class="fa-solid fa-mobile-screen text-warning me-1"></i> UPI & NetBanking</span>
        <span class="badge bg-light text-dark px-2 py-1"><i class="fa-solid fa-hand-holding-dollar text-info me-1"></i> Cash on Delivery</span>
      </div>
      <div class="text-secondary small">
        <span>ISO 27001 Certified & PCI-DSS Compliant</span>
      </div>
    </div>
  </div>
</footer>

<div class="ks-footer-bottom text-center">
  <div class="container">
    <p class="mb-1">&copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong>. All rights reserved. Designed for excellence.</p>
    <p class="small mb-0 text-muted">A complete full-stack e-commerce experience built with PHP PDO, MySQL, Bootstrap 5 & JavaScript.</p>
  </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Custom App JS -->
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
