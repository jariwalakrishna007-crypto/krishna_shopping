/**
 * Krishna Shopping - Admin Dashboard JavaScript Interactions
 */

document.addEventListener('DOMContentLoaded', function () {
  // Sidebar Toggle
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.admin-sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('show');
    });
  }

  // Image Preview on File Input Change
  const imageInputs = document.querySelectorAll('.image-preview-input');
  imageInputs.forEach(input => {
    input.addEventListener('change', function () {
      const targetPreviewId = this.getAttribute('data-preview-target');
      const previewImg = document.getElementById(targetPreviewId);
      if (previewImg && this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
          previewImg.src = e.target.result;
          previewImg.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
      }
    });
  });

  // Confirm Delete Actions
  document.querySelectorAll('.btn-confirm-delete').forEach(btn => {
    btn.addEventListener('click', function (e) {
      if (!confirm('Are you sure you want to permanently delete this item? This action cannot be undone.')) {
        e.preventDefault();
      }
    });
  });
});
