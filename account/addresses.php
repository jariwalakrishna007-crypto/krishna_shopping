<?php
/**
 * Krishna Shopping - Saved Addresses Management
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$pageTitle = 'Saved Addresses';
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $del = $db->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?");
    $del->execute([$delId, $userId]);
    set_flash('success', 'Address deleted successfully.');
    redirect('account/addresses.php');
}

// Handle Set Default
if (isset($_GET['default'])) {
    $defId = (int)$_GET['default'];
    $db->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
    $db->prepare("UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?")->execute([$defId, $userId]);
    set_flash('success', 'Default address updated.');
    redirect('account/addresses.php');
}

// Handle Form Submission (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
    $fullName = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $line1 = sanitize($_POST['address_line1'] ?? '');
    $line2 = sanitize($_POST['address_line2'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $postal = sanitize($_POST['postal_code'] ?? '');
    $type = sanitize($_POST['address_type'] ?? 'Home');
    $isDefault = !empty($_POST['is_default']) ? 1 : 0;

    if (empty($fullName) || empty($phone) || empty($line1) || empty($city) || empty($state) || empty($postal)) {
        set_flash('danger', 'Please fill in all mandatory fields.');
    } else {
        if ($isDefault) {
            $db->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
        }

        if ($editId > 0) {
            $stmt = $db->prepare("
                UPDATE addresses 
                SET full_name = ?, phone = ?, address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, address_type = ?, is_default = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$fullName, $phone, $line1, $line2, $city, $state, $postal, $type, $isDefault, $editId, $userId]);
            set_flash('success', 'Address updated successfully.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO addresses (user_id, full_name, phone, address_line1, address_line2, city, state, postal_code, country, address_type, is_default)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'India', ?, ?)
            ");
            $stmt->execute([$userId, $fullName, $phone, $line1, $line2, $city, $state, $postal, $type, $isDefault]);
            set_flash('success', 'New address added successfully.');
        }
        redirect('account/addresses.php');
    }
}

// Fetch Addresses
$stmt = $db->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

// Check if editing
$editAddress = null;
if (isset($_GET['edit'])) {
    $eId = (int)$_GET['edit'];
    $eStmt = $db->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
    $eStmt->execute([$eId, $userId]);
    $editAddress = $eStmt->fetch();
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item active" aria-current="page">Saved Addresses</li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- Sidebar -->
    <div class="col-12 col-lg-3">
      <?php require_once __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="col-12 col-lg-9">
      
      <!-- Add / Edit Form Card -->
      <div class="card shadow-sm border mb-4">
        <div class="card-header bg-white py-3 border-bottom">
          <h5 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-map-location-dot text-primary me-2"></i>
            <?= $editAddress ? 'Edit Address' : 'Add a New Address' ?>
          </h5>
        </div>
        <div class="card-body p-4">
          <form action="<?= url('account/addresses.php') ?>" method="POST">
            <?php if ($editAddress): ?>
              <input type="hidden" name="edit_id" value="<?= $editAddress['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Full Name *</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($editAddress['full_name'] ?? '') ?>" required>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Mobile Number *</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editAddress['phone'] ?? '') ?>" placeholder="10-digit phone number" required>
              </div>

              <div class="col-12">
                <label class="form-label small fw-bold">Flat, House no., Building *</label>
                <input type="text" name="address_line1" class="form-control" value="<?= htmlspecialchars($editAddress['address_line1'] ?? '') ?>" required>
              </div>

              <div class="col-12">
                <label class="form-label small fw-bold">Area, Street, Sector, Landmark</label>
                <input type="text" name="address_line2" class="form-control" value="<?= htmlspecialchars($editAddress['address_line2'] ?? '') ?>">
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">City / Town *</label>
                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($editAddress['city'] ?? '') ?>" required>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">State *</label>
                <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($editAddress['state'] ?? '') ?>" required>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">PIN Code *</label>
                <input type="text" name="postal_code" class="form-control" value="<?= htmlspecialchars($editAddress['postal_code'] ?? '') ?>" required>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Address Type</label>
                <select name="address_type" class="form-select">
                  <option value="Home" <?= ($editAddress['address_type'] ?? '') === 'Home' ? 'selected' : '' ?>>Home (All-day delivery)</option>
                  <option value="Work" <?= ($editAddress['address_type'] ?? '') === 'Work' ? 'selected' : '' ?>>Work / Office (10 AM - 6 PM)</option>
                  <option value="Other" <?= ($editAddress['address_type'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                </select>
              </div>

              <div class="col-12 col-md-6 d-flex align-items-end">
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDefCheck" <?= !empty($editAddress['is_default']) || empty($addresses) ? 'checked' : '' ?>>
                  <label class="form-check-label small" for="isDefCheck">Set as default delivery address</label>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 mt-4">
              <button type="submit" class="btn btn-warning fw-bold px-4" style="background-color: #ff9900; border-color: #ff9900;">
                <i class="fa-solid fa-floppy-disk me-1"></i> <?= $editAddress ? 'Update Address' : 'Save Address' ?>
              </button>
              <?php if ($editAddress): ?>
                <a href="<?= url('account/addresses.php') ?>" class="btn btn-outline-secondary">Cancel</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <!-- Saved Addresses List -->
      <h5 class="fw-bold mb-3 text-dark">Your Saved Addresses (<?= count($addresses) ?>)</h5>

      <?php if (empty($addresses)): ?>
        <div class="p-4 bg-white rounded shadow-sm text-center border">
          <p class="text-muted mb-0">No saved addresses yet. Use the form above to add your first address.</p>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($addresses as $addr): ?>
            <div class="col-12 col-md-6">
              <div class="card h-100 shadow-sm border <?= $addr['is_default'] ? 'border-primary' : '' ?>">
                <div class="card-body p-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-secondary"><?= htmlspecialchars($addr['address_type']) ?></span>
                    <?php if ($addr['is_default']): ?>
                      <span class="badge bg-primary"><i class="fa-solid fa-check me-1"></i>Default</span>
                    <?php endif; ?>
                  </div>

                  <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($addr['full_name']) ?></h6>
                  <p class="text-secondary small mb-2 leading-relaxed">
                    <?= htmlspecialchars($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . htmlspecialchars($addr['address_line2']) : '' ?><br>
                    <?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['state']) ?> - <?= htmlspecialchars($addr['postal_code']) ?><br>
                    <?= htmlspecialchars($addr['country']) ?>
                  </p>
                  <div class="small fw-semibold text-dark mb-3"><i class="fa-solid fa-phone me-1 text-muted"></i><?= htmlspecialchars($addr['phone']) ?></div>

                  <div class="d-flex gap-2 border-top pt-2 small">
                    <a href="<?= url('account/addresses.php?edit=' . $addr['id']) ?>" class="btn btn-outline-secondary btn-sm flex-fill">Edit</a>
                    <?php if (!$addr['is_default']): ?>
                      <a href="<?= url('account/addresses.php?default=' . $addr['id']) ?>" class="btn btn-outline-primary btn-sm flex-fill">Set Default</a>
                    <?php endif; ?>
                    <a href="<?= url('account/addresses.php?delete=' . $addr['id']) ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this address?');"><i class="fa-regular fa-trash-can"></i></a>
                  </div>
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
