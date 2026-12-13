/**
 * Krishna Shopping - Frontend JavaScript Interactions
 */

document.addEventListener('DOMContentLoaded', function () {

  // Auto-dismiss alerts after 5 seconds
  const alerts = document.querySelectorAll('.alert-dismissible');
  alerts.forEach(function (alert) {
    setTimeout(function () {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      if (bsAlert) bsAlert.close();
    }, 5000);
  });

  // Product Gallery Thumbnail Click Switcher
  const mainImage = document.getElementById('mainGalleryImage');
  const thumbs = document.querySelectorAll('.ks-thumb-item');
  if (mainImage && thumbs.length > 0) {
    thumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        thumbs.forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        const newSrc = this.getAttribute('data-img-src');
        if (newSrc) {
          mainImage.style.opacity = '0.4';
          setTimeout(() => {
            mainImage.src = newSrc;
            mainImage.style.opacity = '1';
          }, 150);
        }
      });
    });
  }

  // Live Toast Creator
  window.showToast = function (message, type = 'success') {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      container.style.zIndex = '3000';
      document.body.appendChild(container);
    }

    const toastId = 'toast_' + Date.now();
    const bgClass = type === 'success' ? 'bg-success text-white' : (type === 'danger' ? 'bg-danger text-white' : 'bg-dark text-white');
    const icon = type === 'success' ? '<i class="fa-solid fa-check-circle me-2"></i>' : (type === 'danger' ? '<i class="fa-solid fa-triangle-exclamation me-2"></i>' : '<i class="fa-solid fa-info-circle me-2"></i>');

    const toastEl = document.createElement('div');
    toastEl.id = toastId;
    toastEl.className = `toast align-items-center ${bgClass} border-0 shadow-lg`;
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');
    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center">
          ${icon} <span>${message}</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    `;

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
    toast.show();

    toastEl.addEventListener('hidden.bs.toast', () => {
      toastEl.remove();
    });
  };

  // Add to Cart via AJAX / Form Handling
  document.querySelectorAll('.add-to-cart-form').forEach(form => {
    form.addEventListener('submit', function (e) {
      // If user wants normal form submit, fallback works
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Adding...';
        setTimeout(() => {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalText;
        }, 1200);
      }
    });
  });

  // Quantity adjusters in Cart
  document.querySelectorAll('.btn-qty-minus').forEach(btn => {
    btn.addEventListener('click', function () {
      const input = this.closest('.ks-qty-group').querySelector('.ks-qty-input');
      let val = parseInt(input.value) || 1;
      if (val > 1) {
        input.value = val - 1;
        input.form.submit();
      }
    });
  });

  document.querySelectorAll('.btn-qty-plus').forEach(btn => {
    btn.addEventListener('click', function () {
      const input = this.closest('.ks-qty-group').querySelector('.ks-qty-input');
      let val = parseInt(input.value) || 1;
      const max = parseInt(input.getAttribute('max')) || 99;
      if (val < max) {
        input.value = val + 1;
        input.form.submit();
      }
    });
  });

});
