<?php
require_once __DIR__ . '/../layout/header.php';
$initialRole = $_GET['role'] ?? 'customer';
?>

<div style="min-height: calc(100vh - 200px); display: flex; align-items: center; justify-content: center; padding: 3rem 1.5rem; background: linear-gradient(135deg, var(--color-earth-bg) 0%, var(--color-surface-subtle) 100%);">
  <div class="card" style="max-width: 620px; width: 100%; box-shadow: var(--shadow-xl); border: 1px solid var(--color-border); padding: 2.5rem;">
    <!-- Title -->
    <div style="text-align: center; margin-bottom: 1.5rem;">
      <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--color-text-main);">
        Join the AGRIVA Community
      </h2>
      <p style="font-size: 0.9rem; color: var(--color-text-muted);">
        Direct agricultural marketplace connecting families and farmers.
      </p>
    </div>

    <!-- Registration Role Tabs -->
    <div style="display: flex; gap: 0.5rem; background: var(--color-surface-subtle); padding: 0.35rem; border-radius: var(--radius-md); margin-bottom: 2rem;">
      <button type="button" class="btn btn-sm <?= $initialRole !== 'farmer' ? 'btn-primary' : 'btn-outline' ?>" style="flex: 1;" id="tab-cust" onclick="switchTab('customer')">
        <i class="fa-solid fa-basket-shopping"></i> Customer Account
      </button>
      <button type="button" class="btn btn-sm <?= $initialRole === 'farmer' ? 'btn-primary' : 'btn-outline' ?>" style="flex: 1;" id="tab-frm" onclick="switchTab('farmer')">
        <i class="fa-solid fa-tractor"></i> Farmer Producer
      </button>
    </div>

    <!-- 1. Customer Form -->
    <form id="form-customer" style="<?= $initialRole === 'farmer' ? 'display: none;' : '' ?>" onsubmit="submitCustomer(event)">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-control" placeholder="e.g. Anitha Ramanathan" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="anitha@gmail.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control" placeholder="+91 9876543210" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Create Password</label>
        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
      </div>

      <div class="form-group">
        <label class="form-label">Default Delivery Address</label>
        <input type="text" name="address" class="form-control" placeholder="Apartment / Door No, Street Area" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">City / Town</label>
          <input type="text" name="city" class="form-control" value="Coimbatore" required>
        </div>
        <div class="form-group">
          <label class="form-label">Pincode</label>
          <input type="text" name="pincode" class="form-control" value="641018" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.5rem;" id="btn-reg-cust">
        <i class="fa-solid fa-user-plus"></i> Create Customer Account
      </button>
    </form>

    <!-- 2. Farmer Form -->
    <form id="form-farmer" style="<?= $initialRole !== 'farmer' ? 'display: none;' : '' ?>" onsubmit="submitFarmer(event)">
      <div class="form-group">
        <label class="form-label">Farmer Full Name</label>
        <input type="text" name="full_name" class="form-control" placeholder="e.g. Selvakumar Palanisamy" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" placeholder="selvam@farm.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" placeholder="+91 9876543210" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Create Password</label>
        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
      </div>

      <div class="form-group">
        <label class="form-label">Farm / Orchard Name</label>
        <input type="text" name="farm_name" class="form-control" placeholder="e.g. Selvam Organic Groves & Farm" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">District in Tamil Nadu</label>
          <select name="district" class="form-control" required>
            <option value="Coimbatore">Coimbatore (கோயம்புத்தூர்)</option>
            <option value="Salem">Salem (சேலம்)</option>
            <option value="Dindigul">Dindigul (திண்டுக்கல்)</option>
            <option value="Thanjavur">Thanjavur (தஞ்சாவூர்)</option>
            <option value="Madurai">Madurai (மதுரை)</option>
            <option value="Erode">Erode (ஈரோடு)</option>
            <option value="Tiruppur">Tiruppur (திருப்பூர்)</option>
            <option value="Nilgiris">Nilgiris (நீலகிரி)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Payout UPI ID</label>
          <input type="text" name="upi_id" class="form-control" placeholder="farmer@okhdfcbank">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Farm Address & Landmark</label>
        <input type="text" name="farm_address" class="form-control" placeholder="Survey No, Village, Main Road" required>
      </div>

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
          <input type="checkbox" name="is_organic_certified" value="1" checked>
          <span>Practicing Certified Organic / Natural Zero-Chemical Farming</span>
        </label>
      </div>

      <button type="submit" class="btn btn-accent btn-lg" style="width: 100%;" id="btn-reg-frm">
        <i class="fa-solid fa-tractor"></i> Register Farm for Producer Review
      </button>
    </form>

    <div style="text-align: center; margin-top: 1.75rem; font-size: 0.9rem; color: var(--color-text-muted);">
      Already have an account? 
      <a href="/login" style="font-weight: 700; color: var(--color-primary);">Sign In</a>
    </div>
  </div>
</div>

<script>
function switchTab(role) {
  const custForm = document.getElementById('form-customer');
  const frmForm = document.getElementById('form-farmer');
  const tabCust = document.getElementById('tab-cust');
  const tabFrm = document.getElementById('tab-frm');

  if (role === 'customer') {
    custForm.style.display = 'block';
    frmForm.style.display = 'none';
    tabCust.className = 'btn btn-sm btn-primary';
    tabFrm.className = 'btn btn-sm btn-outline';
  } else {
    custForm.style.display = 'none';
    frmForm.style.display = 'block';
    tabCust.className = 'btn btn-sm btn-outline';
    tabFrm.className = 'btn btn-sm btn-primary';
  }
}

async function submitCustomer(e) {
  e.preventDefault();
  const btn = document.getElementById('btn-reg-cust');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Registering...';

  const formData = new FormData(document.getElementById('form-customer'));

  try {
    const res = await fetch('/api/auth/register-customer', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      AgrivaApp.showToast('success', 'Account Created!', data.message);
      setTimeout(() => {
        window.location.href = data.redirect || '/customer/dashboard';
      }, 700);
    } else {
      AgrivaApp.showToast('error', 'Registration Failed', data.message);
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Create Customer Account';
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Create Customer Account';
  }
}

async function submitFarmer(e) {
  e.preventDefault();
  const btn = document.getElementById('btn-reg-frm');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting Application...';

  const formData = new FormData(document.getElementById('form-farmer'));

  try {
    const res = await fetch('/api/auth/register-farmer', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      AgrivaApp.showToast('success', 'Farmer Registered!', data.message);
      setTimeout(() => {
        window.location.href = data.redirect || '/farmer/dashboard';
      }, 700);
    } else {
      AgrivaApp.showToast('error', 'Registration Failed', data.message);
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-tractor"></i> Register Farm for Producer Review';
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-tractor"></i> Register Farm for Producer Review';
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
